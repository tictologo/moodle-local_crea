<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace local_crea\local\syllabus;

use local_crea\local\evidence\act_log;
use local_crea\local\project\project_service;

/**
 * Brings the items admitted in Syllabus into CREA as initiatives to program (D1, DT-4, RF-C01-001).
 *
 * Idempotent by requestitemid, which is unique in local_crea_project: running it twice, or the
 * scheduled and the ad hoc task at once, never creates two projects for one item. The service user
 * named in the settings acts on behalf of CREA; the act records Syllabus as informant and the
 * complete reception as the declared date (RN-017, RN-020).
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class sync_service {
    /** @var string Setting with the last admission cursor kept (contract 1.3.0, D-091 b). */
    public const CURSOR = 'admissioncursor';

    /** @var string Setting with the username of the service user (T1, S4-2). */
    public const SERVICEUSER = 'serviceuser';

    /** @var string Act of an item whose unit no scope serves, or more than one does (DT-4). */
    public const UNMATCHED = 'syllabus_unmatched';

    /** @var array<string, int[]>|null Active scopes by unit, read once per synchronisation. */
    private static ?array $units = null;

    /** @var bool Whether a synchronisation in progress keeps the map of units. */
    private static bool $cached = false;

    /**
     * The gateway in use: the real one unless a test replaced it.
     *
     * @return gateway
     */
    public static function gateway(): gateway {
        return \core\di::get(gateway::class);
    }

    /**
     * The service user, when it is configured, active and holds local/crea:syncsyllabus.
     *
     * Syllabus refuses accounts that are suspended, deleted, guest or with nologin authentication, so
     * CREA refuses them too and says so before calling (contract 1.3.0 §5.4).
     *
     * @return \stdClass|null
     */
    public static function service_user(): ?\stdClass {
        $username = trim((string)get_config('local_crea', self::SERVICEUSER));
        if ($username === '') {
            return null;
        }
        $user = \core_user::get_user_by_username($username);
        if (!$user || $user->deleted || $user->suspended || $user->auth === 'nologin' || isguestuser($user)) {
            return null;
        }
        if (!has_capability('local/crea:syncsyllabus', \context_system::instance(), $user, false)) {
            return null;
        }
        return $user;
    }

    /**
     * Incremental synchronisation from the kept admission cursor (scheduled and ad hoc tasks).
     *
     * @return array status (ok, noserviceuser, incompatible, busy, denied) and counts created, existing, unmatched.
     */
    public static function run(): array {
        return self::locked(function (gateway $gateway, \stdClass $user, array &$result): void {
            $cursor = (int)get_config('local_crea', self::CURSOR);
            do {
                $page = $gateway->admissions($cursor, (int)$user->id);
                $previous = $cursor;
                foreach ($page as $admission) {
                    $result[self::ingest($admission, (int)$user->id)]++;
                    $cursor = max($cursor, $admission->admissioncursor);
                }
                set_config(self::CURSOR, $cursor, 'local_crea');
            } while (count($page) >= $gateway->page_size() && $cursor > $previous);
            // Items left aside wait behind the cursor: try them again, a scope may serve their unit now.
            foreach (self::unmatched() as $act) {
                $data = json_decode((string)$act->payload, true)['admission'] ?? null;
                if (is_array($data) && self::ingest(self::admission_from($data), (int)$user->id) === 'created') {
                    $result['created']++;
                }
            }
        });
    }

    /**
     * Full reconciliation from the first admission (CLI, recovery). Repeating it gives the same result.
     *
     * @return array As {@see self::run()}.
     */
    public static function reconcile(): array {
        return self::locked(function (gateway $gateway, \stdClass $user, array &$result): void {
            $since = 0;
            $afterid = 0;
            do {
                $page = $gateway->admitted($since, $afterid, (int)$user->id);
                $previous = [$since, $afterid];
                foreach ($page as $admission) {
                    $result[self::ingest($admission, (int)$user->id)]++;
                    $since = $admission->timereceived;
                    $afterid = $admission->requestitemid;
                }
            } while (count($page) >= $gateway->page_size() && [$since, $afterid] !== $previous);
        });
    }

    /**
     * Bring one admitted item into CREA.
     *
     * @param admission $admission
     * @param int $serviceuserid
     * @return string created, existing or unmatched.
     */
    public static function ingest(admission $admission, int $serviceuserid): string {
        global $DB;

        if ($DB->record_exists('local_crea_project', ['requestitemid' => $admission->requestitemid])) {
            return 'existing';
        }
        $scopes = self::scopes_for($admission->unitid);
        if (count($scopes) !== 1) {
            self::record_unmatched($admission, $serviceuserid, $scopes ? 'ambiguous' : 'nounit');
            return 'unmatched';
        }
        try {
            $transaction = $DB->start_delegated_transaction();
            try {
                self::insert_project($admission, (int)reset($scopes), $serviceuserid);
                $transaction->allow_commit();
            } catch (\Throwable $e) {
                $transaction->rollback($e);
            }
        } catch (\dml_write_exception $e) {
            // Another run created it between the check and the insert: the unique index kept one.
            if ($DB->record_exists('local_crea_project', ['requestitemid' => $admission->requestitemid])) {
                return 'existing';
            }
            throw $e;
        }
        return 'created';
    }

    /**
     * Admitted items that no scope could take, for the administrator (DT-4).
     *
     * @return \stdClass[] Acts syllabus_unmatched whose item still has no project, keyed by act id.
     */
    public static function unmatched(): array {
        global $DB;

        return $DB->get_records_sql(
            "SELECT a.*
               FROM {local_crea_act} a
              WHERE a.objecttype = :objecttype AND a.action = :action
                    AND NOT EXISTS (SELECT 1 FROM {local_crea_project} p WHERE p.requestitemid = a.objectid)
           ORDER BY a.id ASC",
            ['objecttype' => 'syllabus_item', 'action' => self::UNMATCHED]
        );
    }

    /**
     * Active scopes that declare the unit of Syllabus (DT-4).
     *
     * @param int $unitid
     * @return int[] Scope ids.
     */
    public static function scopes_for(int $unitid): array {
        global $DB;

        if (self::$units === null) {
            self::$units = [];
            foreach ($DB->get_records('local_crea_scope', ['status' => 'active'], 'id ASC', 'id, syllabusunits') as $scope) {
                foreach (array_unique(array_map('trim', preg_split('/[\r\n,]+/', (string)$scope->syllabusunits))) as $unit) {
                    if ($unit !== '') {
                        self::$units[$unit][] = (int)$scope->id;
                    }
                }
            }
        }
        $found = self::$units[(string)$unitid] ?? [];
        if (!self::$cached) {
            self::$units = null;
        }
        return $found;
    }

    /**
     * Run a synchronisation with the service user, the gateway and the lock.
     *
     * @param callable $work function(gateway $gateway, \stdClass $user, array &$result): void
     * @return array
     */
    private static function locked(callable $work): array {
        $result = ['status' => 'ok', 'created' => 0, 'existing' => 0, 'unmatched' => 0];
        $user = self::service_user();
        if (!$user) {
            return ['status' => 'noserviceuser'] + $result;
        }
        $gateway = self::gateway();
        if (!$gateway->compatible()) {
            return ['status' => 'incompatible'] + $result;
        }
        $lock = \core\lock\lock_config::get_lock_factory('local_crea_sync')->get_lock('admissions', 0);
        if (!$lock) {
            return ['status' => 'busy'] + $result;
        }
        self::$cached = true;
        self::$units = null;
        try {
            $work($gateway, $user, $result);
        } catch (\local_syllabus\local\access\access_denied_exception $e) {
            $result['status'] = 'denied';
        } finally {
            self::$cached = false;
            self::$units = null;
            $lock->release();
        }
        return $result;
    }

    /**
     * Insert the initiative of an admitted item and its act.
     *
     * @param admission $admission
     * @param int $scopeid
     * @param int $serviceuserid
     */
    private static function insert_project(admission $admission, int $scopeid, int $serviceuserid): void {
        global $DB;

        $now = time();
        $code = trim($admission->requestcode) !== '' ? trim($admission->requestcode) : 'SYL-' . $admission->requestitemid;
        $project = (object)[
            'scopeid' => $scopeid,
            'code' => \core_text::substr($code, 0, 30),
            // A known datum the leader completes; the name of the subject is read in the record later.
            'title' => get_string('syllabusinitiative', 'local_crea', $admission->subjectcode),
            'origin' => 'syllabus',
            'requestitemid' => $admission->requestitemid,
            'requestcode' => \core_text::substr($admission->requestcode, 0, 100),
            'kind' => in_array($admission->interventiontype, project_service::KINDS, true) ? $admission->interventiontype
                : null,
            'status' => 'initiative',
            'mgmtstate' => 'active',
            'revision' => 0,
            'timestarted' => 0,
            'subjectcode' => \core_text::substr($admission->subjectcode, 0, 20),
            'syllabusunitid' => $admission->unitid,
            'timereceived' => $admission->timereceived,
            'syllabusstate' => 'unconfirmed',
            'nodependencies' => 0,
            'usermodified' => $serviceuserid,
            'timecreated' => $now,
            'timemodified' => $now,
        ];
        $project->id = (int)$DB->insert_record('local_crea_project', $project);
        act_log::record([
            'projectid' => $project->id,
            'scopeid' => $scopeid,
            'objecttype' => 'project',
            'objectid' => $project->id,
            'objectversion' => 0,
            'action' => 'register',
            'func' => 'syllabus',
            'userid' => $serviceuserid,
            'result' => 'initiative',
            'informant' => 'syllabus',
            'timedeclared' => $admission->timereceived,
            'payload' => ['admission' => self::describe($admission)],
        ]);
    }

    /**
     * Record once that no single scope takes the item.
     *
     * @param admission $admission
     * @param int $serviceuserid
     * @param string $reason nounit or ambiguous.
     */
    private static function record_unmatched(admission $admission, int $serviceuserid, string $reason): void {
        global $DB;

        $exists = $DB->record_exists('local_crea_act', ['objecttype' => 'syllabus_item',
            'objectid' => $admission->requestitemid, 'action' => self::UNMATCHED]);
        if ($exists) {
            return;
        }
        act_log::record([
            'objecttype' => 'syllabus_item',
            'objectid' => $admission->requestitemid,
            'action' => self::UNMATCHED,
            'func' => 'syllabus',
            'userid' => $serviceuserid,
            'result' => $reason,
            'informant' => 'syllabus',
            'timedeclared' => $admission->timereceived,
            'payload' => ['admission' => self::describe($admission)],
        ]);
    }

    /**
     * Rebuild an admission kept in an act.
     *
     * @param array $data
     * @return admission
     */
    private static function admission_from(array $data): admission {
        return new admission(
            (int)$data['requestitemid'],
            (string)$data['requestcode'],
            (int)$data['unitid'],
            (string)$data['subjectcode'],
            (string)$data['interventiontype'],
            (int)$data['timereceived'],
            (int)$data['packageversion'],
            (int)$data['admissioncursor']
        );
    }

    /**
     * The admission as an array for an act.
     *
     * @param admission $admission
     * @return array
     */
    private static function describe(admission $admission): array {
        return [
            'requestitemid' => $admission->requestitemid,
            'requestcode' => $admission->requestcode,
            'unitid' => $admission->unitid,
            'subjectcode' => $admission->subjectcode,
            'interventiontype' => $admission->interventiontype,
            'timereceived' => $admission->timereceived,
            'packageversion' => $admission->packageversion,
            'admissioncursor' => $admission->admissioncursor,
            'apiversion' => gateway::CONTRACT,
        ];
    }
}

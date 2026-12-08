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

namespace local_crea\local\validation;

use local_crea\local\access\access_denied;
use local_crea\local\access\grant;
use local_crea\local\access\incompatibility as inc;
use local_crea\local\access\rule_exception;
use local_crea\local\evidence\act_log;
use local_crea\local\project\project_guard;

/**
 * Observations of the design (RF-C03-008, HU-C03-008, RN-028, UI-C03-004, P6).
 *
 * The expert registers disciplinary findings and the designated supervisor pedagogical and communicative
 * ones; the DI attends them with evidence and whoever holds the function of the category verifies the
 * adjustment, or reopens it with a reason. Each observation cites the object and the version observed and
 * has a stable identity: browsing never creates another one. Its history is the insert-only acts observe,
 * attend, verify and reopen; nothing is edited or deleted (RN-010, RN-028).
 *
 * A blocking observation that is not verified is a local block of its object and version (RN-011): no
 * conformity is given on it and the version is not approved, while the other modules and components follow
 * their course and the project is not suspended. A recommendation stays visible and never blocks. When the
 * last block of a version with both conformities current is verified, the version is approved by rule in
 * the same transaction (T1).
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class observation_service {
    /** @var string[] Category => role of the validation it belongs to (P6 obsCats, revR). */
    public const CATEGORIES = ['disc' => 'disc', 'ped' => 'ped', 'com' => 'ped'];

    /** @var string[] Severities: only a blocking one blocks (RN-028). */
    public const SEVERITIES = ['blocking', 'recommendation'];

    /** @var string[] Cycle: action => [status required, status after]. */
    public const CYCLE = ['attend' => ['open', 'attended'], 'verify' => ['attended', 'verified'],
        'reopen' => ['verified', 'open']];

    /** @var int Longest statement, evidence or reason accepted. */
    public const MAXTEXT = 4000;

    /**
     * Action of the access policy that registers an observation of a category: the validation of its role.
     *
     * @param string $category
     * @return string
     */
    public static function register_action(string $category): string {
        return validation_service::ROLES[self::role($category)];
    }

    /**
     * Action of the access policy that verifies or reopens an observation of a category: the expert verifies the
     * disciplinary ones and the designated supervisor the others (P6, T1 «verificar observaciones»).
     *
     * @param string $category
     * @return string
     */
    public static function review_action(string $category): string {
        return self::role($category) === 'disc' ? 'validate_discipline' : 'verify_observation';
    }

    /**
     * Role of a category, or refuse it.
     *
     * @param string $category
     * @return string disc or ped.
     */
    public static function role(string $category): string {
        if (!isset(self::CATEGORIES[$category])) {
            throw new rule_exception('obscategory');
        }
        return self::CATEGORIES[$category];
    }

    /**
     * Register an observation (P6 «+ Registrar observación», RF-C03-008).
     *
     * @param int $projectid
     * @param int $expectedrevision
     * @param string $target Encoded target, see {@see self::resolve()}.
     * @param array $data category, severity, statement, evidence.
     * @return \stdClass The observation.
     */
    public static function register(int $projectid, int $expectedrevision, string $target, array $data): \stdClass {
        $category = (string)($data['category'] ?? '');
        return project_guard::write(
            self::register_action($category),
            $projectid,
            $expectedrevision,
            function (\stdClass $project, grant $grant) use ($target, $data) {
                return self::record($grant, $project, self::resolve((int)$project->id, $target), $data);
            }
        );
    }

    /**
     * Write an observation and its act «observe» inside a guarded write (also used by a return).
     *
     * @param grant $grant Grant of a validation of the role of the category.
     * @param \stdClass $project
     * @param array $target From {@see self::resolve()}.
     * @param array $data category, severity, statement, evidence.
     * @param int|null $returnactid The act return it comes with.
     * @return \stdClass
     */
    public static function record(
        grant $grant,
        \stdClass $project,
        array $target,
        array $data,
        ?int $returnactid = null
    ): \stdClass {
        global $DB;

        $category = (string)($data['category'] ?? '');
        if (self::register_action($category) !== $grant->action) {
            // The category says who verifies: it must be the one of the function used (P6 readObs).
            throw new rule_exception('obscategory');
        }
        $severity = (string)($data['severity'] ?? '');
        if (!in_array($severity, self::SEVERITIES, true)) {
            throw new rule_exception('obsseverity');
        }
        $statement = self::text($data['statement'] ?? '');
        if ($statement === '') {
            throw new rule_exception('obsstatement');
        }
        $evidence = self::text($data['evidence'] ?? '');
        $state = self::target_state($target);
        $number = (int)$DB->get_field_sql(
            'SELECT MAX(obsnumber) FROM {local_crea_observation} WHERE projectid = ?',
            [$project->id]
        ) + 1;
        $now = time();
        $row = (object)[
            'projectid' => (int)$project->id,
            'uuid' => \core\uuid::generate(),
            'obsnumber' => $number,
            'objecttype' => $target['objecttype'],
            'objectid' => $target['objectid'],
            'itemtype' => $target['itemtype'],
            'itemuuid' => $target['itemuuid'],
            'version' => (int)$state['number'],
            'versionid' => $state['version'] && !$state['changed'] ? (int)$state['version']->id : null,
            'category' => $category,
            'severity' => $severity,
            'statement' => $statement,
            'evidence' => $evidence !== '' ? $evidence : null,
            'authorid' => $grant->userid,
            'responsibleid' => self::holder((int)$project->id, inc::DI),
            'reviewerid' => self::holder((int)$project->id, self::role($category) === 'disc' ? inc::EXPERT : inc::SUPERVISOR),
            'status' => 'open',
            'returnactid' => $returnactid,
            'timecreated' => $now,
            'timemodified' => $now,
        ];
        try {
            $row->id = (int)$DB->insert_record('local_crea_observation', $row);
        } catch (\dml_write_exception $e) {
            throw new rule_exception('stale');
        }
        act_log::record($grant->act_fields() + [
            'objecttype' => 'observation',
            'objectid' => $row->id,
            'objectversion' => (int)$row->version,
            'action' => 'observe',
            'result' => 'open',
            'reason' => $evidence,
            'payload' => ['uuid' => $row->uuid, 'object' => $target['objecttype'], 'objectid' => $target['objectid'],
                'item' => $target['itemuuid'], 'category' => $category, 'severity' => $severity, 'statement' => $statement,
                'versionid' => $row->versionid, 'return' => $returnactid],
        ]);
        return $row;
    }

    /**
     * The DI attends an open observation with evidence (P6 «Registrar atención»). The DI is never its reviewer.
     *
     * @param int $projectid
     * @param int $expectedrevision
     * @param string $uuid
     * @param string $evidence
     * @return array observation and approved (null: attending never approves).
     */
    public static function attend(int $projectid, int $expectedrevision, string $uuid, string $evidence): array {
        return self::step('attend', 'edit_design', $projectid, $expectedrevision, $uuid, $evidence);
    }

    /**
     * Whoever holds the function of the category verifies the adjustment (P6 «Verificar ajuste»). The last block
     * of a version with both conformities current approves it by rule in the same transaction (T1).
     *
     * @param int $projectid
     * @param int $expectedrevision
     * @param string $uuid
     * @param string $evidence
     * @return array observation and approved (needs authorised, or null).
     */
    public static function verify(int $projectid, int $expectedrevision, string $uuid, string $evidence): array {
        return self::step(
            'verify',
            self::review_action(self::category_of($projectid, $uuid)),
            $projectid,
            $expectedrevision,
            $uuid,
            $evidence
        );
    }

    /**
     * Whoever holds the function of the category reopens a verified observation with a reason (RN-028).
     *
     * @param int $projectid
     * @param int $expectedrevision
     * @param string $uuid
     * @param string $reason
     * @return array observation and approved (null).
     */
    public static function reopen(int $projectid, int $expectedrevision, string $uuid, string $reason): array {
        return self::step(
            'reopen',
            self::review_action(self::category_of($projectid, $uuid)),
            $projectid,
            $expectedrevision,
            $uuid,
            $reason
        );
    }

    /**
     * One step of the cycle, with its act.
     *
     * @param string $step attend, verify or reopen.
     * @param string $action Action of the access policy.
     * @param int $projectid
     * @param int $expectedrevision
     * @param string $uuid
     * @param string $text Evidence or reason, required (RN-028).
     * @return array
     */
    private static function step(
        string $step,
        string $action,
        int $projectid,
        int $expectedrevision,
        string $uuid,
        string $text
    ): array {
        $text = self::text($text);
        if ($text === '') {
            throw new rule_exception($step === 'reopen' ? 'obsreason' : 'obsevidence');
        }
        return project_guard::write(
            $action,
            $projectid,
            $expectedrevision,
            function (\stdClass $project, grant $grant) use ($step, $uuid, $text) {
                global $DB;

                $obs = $DB->get_record('local_crea_observation', ['uuid' => $uuid, 'projectid' => $project->id]);
                if (!$obs) {
                    throw new access_denied();
                }
                if ($step !== 'attend' && $grant->action !== self::review_action((string)$obs->category)) {
                    throw new access_denied();
                }
                [$from, $to] = self::CYCLE[$step];
                if ($obs->status !== $from) {
                    throw new rule_exception('obsstatus');
                }
                $state = self::object_state($obs);
                $actid = act_log::record($grant->act_fields() + [
                    'objecttype' => 'observation',
                    'objectid' => (int)$obs->id,
                    'objectversion' => $state ? (int)$state['number'] : (int)$obs->version,
                    'action' => $step,
                    'result' => $to,
                    'reason' => $text,
                    'payload' => ['uuid' => $obs->uuid, 'from' => $from, 'to' => $to],
                ]);
                $DB->update_record('local_crea_observation', (object)['id' => $obs->id, 'status' => $to,
                    'timemodified' => time()]);
                $obs->status = $to;
                $approved = null;
                if ($step === 'verify' && $obs->severity === 'blocking' && $state && $state['version'] && !$state['changed']) {
                    $approved = validation_service::approve_if_ready($grant, $state['version'], $actid);
                }
                return ['observation' => $obs, 'approved' => $approved];
            }
        );
    }

    /**
     * Blocking observations of an object that are not verified (RN-011): open, or attended and waiting for the
     * verification. With $openonly, only the open ones (P6 consistency before presenting).
     *
     * @param string $objecttype
     * @param int $objectid
     * @param bool $openonly
     * @return string[] Codes, oldest first.
     */
    public static function blocks(string $objecttype, int $objectid, bool $openonly = false): array {
        global $DB;

        if ($objectid <= 0) {
            return [];
        }
        $statuses = $openonly ? ['open'] : ['open', 'attended'];
        [$in, $params] = $DB->get_in_or_equal($statuses, SQL_PARAMS_NAMED);
        $rows = $DB->get_records_select(
            'local_crea_observation',
            "objecttype = :objecttype AND objectid = :objectid AND severity = 'blocking' AND status $in",
            $params + ['objecttype' => $objecttype, 'objectid' => $objectid],
            'obsnumber ASC'
        );
        if (!$rows) {
            return [];
        }
        // The code of the project, read once for all of them (volume, S20-4).
        $code = (string)$DB->get_field('local_crea_project', 'code', ['id' => (int)reset($rows)->projectid]);
        return array_values(array_map(fn($o) => self::code($o, $code), $rows));
    }

    /**
     * Observations of a project, or of one object, in the order of P6: not verified first, newest first.
     *
     * @param int $projectid
     * @param string|null $objecttype
     * @param int $objectid
     * @return \stdClass[]
     */
    public static function list(int $projectid, ?string $objecttype = null, int $objectid = 0): array {
        global $DB;

        $conditions = ['projectid' => $projectid];
        if ($objecttype !== null) {
            $conditions += ['objecttype' => $objecttype, 'objectid' => $objectid];
        }
        $rows = array_values($DB->get_records('local_crea_observation', $conditions, 'obsnumber DESC'));
        usort($rows, fn($a, $b) => (int)($a->status === 'verified') <=> (int)($b->status === 'verified')
            ?: (int)$b->obsnumber <=> (int)$a->obsnumber);
        return $rows;
    }

    /**
     * Insert-only history of an observation, oldest first.
     *
     * @param \stdClass $obs
     * @return \stdClass[] Acts.
     */
    public static function history(\stdClass $obs): array {
        return self::histories([(int)$obs->id])[(int)$obs->id] ?? [];
    }

    /**
     * Insert-only histories of several observations in one query (volume, S20-4).
     *
     * @param int[] $ids Observation ids.
     * @return array<int, \stdClass[]> Acts of each observation, oldest first.
     */
    public static function histories(array $ids): array {
        global $DB;
        if (!$ids) {
            return [];
        }
        [$in, $params] = $DB->get_in_or_equal(array_values(array_unique($ids)), SQL_PARAMS_NAMED);
        $out = [];
        foreach (
            $DB->get_records_select(
                'local_crea_act',
                "objecttype = 'observation' AND objectid {$in}
                    AND action IN ('observe', 'attend', 'verify', 'reopen', 'remap')",
                $params,
                'id ASC'
            ) as $act
        ) {
            $out[(int)$act->objectid][] = $act;
        }
        return $out;
    }

    /**
     * Code of an observation as P6 shows it: OBS-024-001 (the digits of the code of the project).
     *
     * @param \stdClass $obs
     * @param string|null $projectcode Code of its project when the caller already has it.
     * @return string
     */
    public static function code(\stdClass $obs, ?string $projectcode = null): string {
        global $DB;
        $pid = (int)$obs->projectid;
        $projectcode = $projectcode ?? (string)$DB->get_field('local_crea_project', 'code', ['id' => $pid]);
        $digits = preg_replace('/[^0-9]/', '', $projectcode);
        $code = str_pad($digits !== '' ? $digits : (string)$pid, 3, '0', STR_PAD_LEFT);
        return 'OBS-' . $code . '-' . str_pad((string)$obs->obsnumber, 3, '0', STR_PAD_LEFT);
    }

    /**
     * Resolve an encoded target inside a project: module:UUID, activity:UUID, page:UUID or component:KIND.
     * An activity or a page is observed as part of its module (P6 targetsOf): the module carries the version.
     *
     * @param int $projectid
     * @param string $target
     * @return array objecttype, objectid, itemtype, itemuuid, module (row or null), kind (component or null).
     */
    public static function resolve(int $projectid, string $target): array {
        global $DB;

        [$type, $key] = array_pad(explode(':', $target, 2), 2, '');
        $out = ['objecttype' => 'module', 'objectid' => 0, 'itemtype' => null, 'itemuuid' => null, 'module' => null,
            'kind' => null];
        if ($type === 'component') {
            if (!in_array($key, validation_service::COMPONENTS, true)) {
                throw new access_denied();
            }
            $id = validation_service::component_id($projectid, $key);
            if (!$id) {
                // A component with no row yet (the assessment system) gets its identity with its first record.
                $now = time();
                $id = (int)$DB->insert_record('local_crea_component', (object)['projectid' => $projectid,
                    'uuid' => \core\uuid::generate(), 'kind' => $key, 'content' => null, 'version' => 0,
                    'timecreated' => $now, 'timemodified' => $now]);
            }
            return ['objecttype' => 'component', 'objectid' => $id, 'kind' => $key] + $out;
        }
        $moduleid = 0;
        if ($type === 'module') {
            $moduleid = (int)$DB->get_field('local_crea_module', 'id', ['projectid' => $projectid, 'uuid' => $key,
                'status' => 'active']);
        } else if ($type === 'activity') {
            $moduleid = (int)$DB->get_field_sql(
                "SELECT m.id FROM {local_crea_activity} a JOIN {local_crea_module} m ON m.id = a.moduleid
                  WHERE a.uuid = ? AND a.status = 'active' AND m.projectid = ? AND m.status = 'active'",
                [$key, $projectid]
            );
            $out['itemtype'] = 'activity';
            $out['itemuuid'] = $key;
        } else if ($type === 'page') {
            $moduleid = (int)$DB->get_field_sql(
                "SELECT m.id FROM {local_crea_page} p JOIN {local_crea_activity} a ON a.id = p.activityid
                   JOIN {local_crea_module} m ON m.id = a.moduleid
                  WHERE p.uuid = ? AND p.status = 'active' AND a.status = 'active' AND m.projectid = ? AND m.status = 'active'",
                [$key, $projectid]
            );
            $out['itemtype'] = 'page';
            $out['itemuuid'] = $key;
        }
        if (!$moduleid) {
            throw new access_denied();
        }
        $out['objectid'] = $moduleid;
        $out['module'] = $DB->get_record('local_crea_module', ['id' => $moduleid], '*', MUST_EXIST);
        return $out;
    }

    /**
     * Situation of the versioned object of a target.
     *
     * @param array $target
     * @return array See {@see validation_service::state()}.
     */
    private static function target_state(array $target): array {
        global $DB;

        if ($target['objecttype'] === 'component') {
            $projectid = (int)$DB->get_field('local_crea_component', 'projectid', ['id' => $target['objectid']]);
            return validation_service::component_state($projectid, (string)$target['kind']);
        }
        return validation_service::module_state($target['module']);
    }

    /**
     * Situation of the object an observation is about, or null when it is no longer active (a retired module).
     *
     * @param \stdClass $obs
     * @return array|null
     */
    public static function object_state(\stdClass $obs): ?array {
        global $DB;

        if ($obs->objecttype === 'component') {
            $kind = (string)$DB->get_field('local_crea_component', 'kind', ['id' => $obs->objectid]);
            return $kind !== '' ? validation_service::component_state((int)$obs->projectid, $kind) : null;
        }
        $module = $DB->get_record('local_crea_module', ['id' => $obs->objectid, 'status' => 'active']);
        return $module ? validation_service::module_state($module) : null;
    }

    /**
     * Category of an observation of a project, to choose the action that reviews it; a foreign one is missing.
     *
     * @param int $projectid
     * @param string $uuid
     * @return string
     */
    private static function category_of(int $projectid, string $uuid): string {
        global $DB;
        $category = $DB->get_field('local_crea_observation', 'category', ['uuid' => $uuid, 'projectid' => $projectid]);
        if ($category === false) {
            throw new access_denied();
        }
        return (string)$category;
    }

    /**
     * Current holder of a function in a project, if any.
     *
     * @param int $projectid
     * @param string $func
     * @return int|null
     */
    private static function holder(int $projectid, string $func): ?int {
        global $DB;
        $now = time();
        $rows = $DB->get_records_select(
            'local_crea_assignment',
            'projectid = :projectid AND func = :func AND timestart <= :now1 AND (timeend = 0 OR timeend > :now2)',
            ['projectid' => $projectid, 'func' => $func, 'now1' => $now, 'now2' => $now],
            'id DESC',
            'id, userid',
            0,
            1
        );
        return $rows ? (int)reset($rows)->userid : null;
    }

    /**
     * Plain text of a field, trimmed and bounded.
     *
     * @param mixed $value
     * @return string
     */
    private static function text($value): string {
        $text = trim(clean_param((string)$value, PARAM_TEXT));
        if (\core_text::strlen($text) > self::MAXTEXT) {
            throw new rule_exception('obstoolong');
        }
        return $text;
    }
}

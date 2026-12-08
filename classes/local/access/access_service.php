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

namespace local_crea\local\access;

use local_crea\local\access\incompatibility as inc;

/**
 * Central access policy of CREA (RF-X-001, RN-002 to RN-009, T1 «Capacidades y permisos»).
 *
 * Every page, web service, download and task asks this class before acting. Effective permission
 * = capability + current enablement in the scope + current assignment + management situation and
 * stage + incompatibilities + historical authorship. Capabilities are checked with
 * doanything = false: a site administrator gains no academic authority.
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class access_service {
    /** @var string[] Management situations in which a project accepts acts. */
    private const ACTIVE = ['active'];

    /** @var array|null Rows read at once by {@see self::can_many()}, only while that call runs. */
    private static ?array $batch = null;

    /** @var string[] Stages with an agreed general commitment that is not yet fulfilled (RF-C01-007). */
    public const COMMITTED = ['programmed', 'development', 'construction', 'approved', 'evvalidation', 'adjustments',
        'ready', 'pendingreception'];

    /**
     * Authority matrix. For each action:
     * - by: functions that may perform it, in order of preference;
     * - level: 'project' (needs a project) or 'scope' (needs a scope);
     * - states: admissible management situations (project level);
     * - stages: admissible life-cycle stages, null = any (project level);
     * - validator: true when whoever designed the project can never perform it (RN-009).
     *
     * Stage lists are the minimum of 03 «Datos, estados y versiones»; the sessions that implement
     * each act may narrow them, never widen them without a decision in docs/decisiones.md.
     */
    private const MATRIX = [
        // Consultation: continues after suspension or cancellation (RN-008).
        'consult' => ['by' => [inc::LEADER, inc::DI, inc::EXPERT, inc::SUPERVISOR, inc::EV], 'level' => 'project',
            'states' => ['active', 'suspended', 'cancelled'], 'stages' => null, 'validator' => false],
        // Scope acts of the leader (D5, D6).
        'register' => ['by' => [inc::LEADER], 'level' => 'scope'],
        // Read the portfolio and indicators of the scope in the Centro de dirección (RF-C01-005, RF-C01-006).
        'portfolio' => ['by' => [inc::LEADER], 'level' => 'scope'],
        'template_publish' => ['by' => [inc::LEADER], 'level' => 'scope'],
        'template_withdraw' => ['by' => [inc::LEADER], 'level' => 'scope'],
        'calendar' => ['by' => [inc::LEADER], 'level' => 'scope'],
        // Declared availability of the people of the scope (RF-C01-008, RN-030): a declaration, never a calculation.
        'declare_availability' => ['by' => [inc::LEADER], 'level' => 'scope'],
        'program' => ['by' => [inc::LEADER], 'level' => 'project', 'states' => self::ACTIVE,
            'stages' => ['initiative', 'programmed'], 'validator' => false],
        'prioritize' => ['by' => [inc::LEADER], 'level' => 'project', 'states' => self::ACTIVE,
            'stages' => null, 'validator' => false],
        'assign' => ['by' => [inc::LEADER], 'level' => 'project', 'states' => ['active', 'suspended'],
            'stages' => null, 'validator' => false],
        // Project acts of the designated supervisor (D5).
        // Institutional actions apply to programmed projects up to the reception (P2, S7-2).
        'suspend' => ['by' => [inc::SUPERVISOR], 'level' => 'project', 'states' => self::ACTIVE,
            'stages' => self::COMMITTED, 'validator' => false],
        'resume' => ['by' => [inc::SUPERVISOR], 'level' => 'project', 'states' => ['suspended'],
            'stages' => null, 'validator' => false],
        'cancel' => ['by' => [inc::SUPERVISOR], 'level' => 'project', 'states' => ['active', 'suspended'],
            'stages' => self::COMMITTED, 'validator' => false],
        'reopen' => ['by' => [inc::SUPERVISOR], 'level' => 'project', 'states' => self::ACTIVE,
            'stages' => ['received'], 'validator' => true],
        'authorize_structure' => ['by' => [inc::SUPERVISOR], 'level' => 'project', 'states' => self::ACTIVE,
            'stages' => ['development'], 'validator' => true],
        'authorize_general_date' => ['by' => [inc::SUPERVISOR], 'level' => 'project', 'states' => self::ACTIVE,
            'stages' => self::COMMITTED, 'validator' => true],
        'validate_pedagogy' => ['by' => [inc::SUPERVISOR], 'level' => 'project', 'states' => self::ACTIVE,
            'stages' => ['development'], 'validator' => true],
        'verify_observation' => ['by' => [inc::SUPERVISOR], 'level' => 'project', 'states' => self::ACTIVE,
            'stages' => ['development'], 'validator' => true],
        // Disciplinary validation of the assigned expert.
        'validate_discipline' => ['by' => [inc::EXPERT], 'level' => 'project', 'states' => self::ACTIVE,
            'stages' => ['development'], 'validator' => true],
        // Exclusive acts of the assigned DI (RN-002).
        'start_development' => ['by' => [inc::DI], 'level' => 'project', 'states' => self::ACTIVE,
            'stages' => ['programmed'], 'validator' => false],
        'adopt_source' => ['by' => [inc::DI], 'level' => 'project', 'states' => self::ACTIVE,
            'stages' => ['programmed', 'development'], 'validator' => false],
        'adopt_template' => ['by' => [inc::DI], 'level' => 'project', 'states' => self::ACTIVE,
            'stages' => ['programmed', 'development'], 'validator' => false],
        'edit_design' => ['by' => [inc::DI], 'level' => 'project', 'states' => self::ACTIVE,
            'stages' => ['development'], 'validator' => false],
        'present' => ['by' => [inc::DI], 'level' => 'project', 'states' => self::ACTIVE,
            'stages' => ['development'], 'validator' => false],
        'apply_structure' => ['by' => [inc::DI], 'level' => 'project', 'states' => self::ACTIVE,
            'stages' => ['development'], 'validator' => false],
        // The DI coordinates operational dates within the general commitment and asks to move it (RF-C01-007, S6-3).
        'request_general_date' => ['by' => [inc::DI], 'level' => 'project', 'states' => self::ACTIVE,
            'stages' => self::COMMITTED, 'validator' => false],
        // The DI asks the designated supervisor to suspend or cancel (RF-C01-009, S7-1).
        'request_institutional' => ['by' => [inc::DI], 'level' => 'project', 'states' => self::ACTIVE,
            'stages' => self::COMMITTED, 'validator' => false],
        'operational_date' => ['by' => [inc::DI], 'level' => 'project', 'states' => self::ACTIVE,
            'stages' => self::COMMITTED, 'validator' => false],
    ];

    /**
     * Names of all actions the policy knows.
     *
     * @return string[]
     */
    public static function actions(): array {
        return array_keys(self::MATRIX);
    }

    /**
     * Authorise an action or throw the generic denial.
     *
     * @param string $action One of {@see self::actions()}.
     * @param int $projectid Project for project-level actions.
     * @param int $scopeid Scope for scope-level actions.
     * @param int|null $userid Actor; current user when null.
     * @return grant
     * @throws access_denied
     */
    public static function authorize(string $action, int $projectid = 0, int $scopeid = 0, ?int $userid = null): grant {
        $grant = self::evaluate($action, $projectid, $scopeid, $userid);
        if ($grant === null) {
            throw new access_denied();
        }
        return $grant;
    }

    /**
     * Whether the action is allowed, without throwing.
     *
     * @param string $action
     * @param int $projectid
     * @param int $scopeid
     * @param int|null $userid
     * @return bool
     */
    public static function can(string $action, int $projectid = 0, int $scopeid = 0, ?int $userid = null): bool {
        return self::evaluate($action, $projectid, $scopeid, $userid) !== null;
    }

    /**
     * Whether the action is allowed on each of several projects, with the same policy as {@see self::can()} but
     * reading projects, scopes, assignments and enablements once for all of them (lists that would otherwise ask
     * the policy once per project, Codex F7 H7). Nothing is kept after the call.
     *
     * @param string $action A project-level action.
     * @param int[] $projectids
     * @param int|null $userid
     * @return bool[] projectid => allowed.
     */
    public static function can_many(string $action, array $projectids, ?int $userid = null): array {
        global $DB, $USER;

        $userid = $userid ?? (int)$USER->id;
        $ids = array_values(array_unique(array_filter(array_map('intval', $projectids), fn($id) => $id > 0)));
        $out = array_fill_keys($ids, false);
        if (!$ids) {
            return $out;
        }
        if (self::$batch !== null || (self::MATRIX[$action]['level'] ?? '') !== 'project') {
            foreach ($ids as $id) {
                $out[$id] = self::can($action, $id, 0, $userid);
            }
            return $out;
        }
        [$insql, $params] = $DB->get_in_or_equal($ids, SQL_PARAMS_NAMED, 'bp');
        $projects = $DB->get_records_select('local_crea_project', "id $insql", $params);
        $scopeids = array_values(array_unique(array_map(fn($p) => (int)$p->scopeid, $projects)));
        $now = time();
        $batch = ['userid' => $userid, 'now' => $now, 'projects' => $projects, 'scopes' => [], 'assignments' => [],
            'designed' => [], 'enablements' => []];
        if ($scopeids) {
            $batch['scopes'] = $DB->get_records_list('local_crea_scope', 'id', $scopeids, '', 'id, status');
            [$sinsql, $sparams] = $DB->get_in_or_equal($scopeids, SQL_PARAMS_NAMED, 'bs');
            $batch['enablements'] = $DB->get_records_select(
                'local_crea_enablement',
                "scopeid $sinsql AND userid = :userid AND timerevoked = 0 AND timestart <= :now1
                 AND (timeend = 0 OR timeend > :now2)",
                $sparams + ['userid' => $userid, 'now1' => $now, 'now2' => $now],
                'id ASC'
            );
        }
        $assignments = $DB->get_records_select(
            'local_crea_assignment',
            "projectid $insql AND userid = :userid",
            $params + ['userid' => $userid],
            'id ASC'
        );
        foreach ($assignments as $a) {
            if ($a->func === inc::DI) {
                $batch['designed'][(int)$a->projectid] = true;
            }
            if ((int)$a->timestart <= $now && ((int)$a->timeend === 0 || (int)$a->timeend > $now)) {
                $batch['assignments'][(int)$a->projectid][(int)$a->id] = $a;
            }
        }
        self::$batch = $batch;
        try {
            foreach ($ids as $id) {
                $out[$id] = self::evaluate($action, $id, 0, $userid) !== null;
            }
        } finally {
            self::$batch = null;
        }
        return $out;
    }

    /**
     * Current enablement of a person in a scope for one of the given functions.
     *
     * @param int $scopeid
     * @param int $userid
     * @param string[] $funcs
     * @return \stdClass|null
     */
    public static function current_enablement(int $scopeid, int $userid, array $funcs): ?\stdClass {
        global $DB;

        if (self::$batch !== null && self::$batch['userid'] === $userid && isset(self::$batch['scopes'][$scopeid])) {
            foreach (self::$batch['enablements'] as $enablement) {
                if ((int)$enablement->scopeid === $scopeid && in_array($enablement->func, $funcs, true)) {
                    return $enablement;
                }
            }
            return null;
        }

        [$insql, $params] = $DB->get_in_or_equal($funcs, SQL_PARAMS_NAMED, 'func');
        $now = time();
        $params += ['scopeid' => $scopeid, 'userid' => $userid, 'now1' => $now, 'now2' => $now];
        $records = $DB->get_records_select(
            'local_crea_enablement',
            "scopeid = :scopeid AND userid = :userid AND func $insql AND timerevoked = 0
             AND timestart <= :now1 AND (timeend = 0 OR timeend > :now2)",
            $params,
            'id ASC',
            '*',
            0,
            1
        );
        return $records ? reset($records) : null;
    }

    /**
     * Current assignments of a person in a project.
     *
     * @param int $projectid
     * @param int $userid
     * @return \stdClass[] Keyed by id.
     */
    public static function current_assignments(int $projectid, int $userid): array {
        global $DB;

        if (self::$batch !== null && self::$batch['userid'] === $userid && isset(self::$batch['projects'][$projectid])) {
            return self::$batch['assignments'][$projectid] ?? [];
        }

        return $DB->get_records_select(
            'local_crea_assignment',
            'projectid = :projectid AND userid = :userid AND timestart <= :now1 AND (timeend = 0 OR timeend > :now2)',
            ['projectid' => $projectid, 'userid' => $userid, 'now1' => time(), 'now2' => time()],
            'id ASC'
        );
    }

    /**
     * Whether the person was ever DI of the project, even if the assignment ended (RN-009).
     *
     * @param int $projectid
     * @param int $userid
     * @return bool
     */
    public static function designed(int $projectid, int $userid): bool {
        global $DB;

        if (self::$batch !== null && self::$batch['userid'] === $userid && isset(self::$batch['projects'][$projectid])) {
            return !empty(self::$batch['designed'][$projectid]);
        }

        return $DB->record_exists(
            'local_crea_assignment',
            ['projectid' => $projectid, 'userid' => $userid, 'func' => inc::DI]
        );
    }

    /**
     * Enablement functions that support a project function (a leader may be designated supervisor, D6).
     *
     * @param string $func Project function.
     * @return string[]
     */
    public static function enabling_funcs(string $func): array {
        return $func === inc::SUPERVISOR ? [inc::SUPERVISOR, inc::LEADER] : [$func];
    }

    /**
     * Evaluate the policy.
     *
     * @param string $action
     * @param int $projectid
     * @param int $scopeid
     * @param int|null $userid
     * @return grant|null
     */
    private static function evaluate(string $action, int $projectid, int $scopeid, ?int $userid): ?grant {
        global $DB, $USER;

        $rule = self::MATRIX[$action] ?? null;
        if ($rule === null) {
            throw new \coding_exception('Unknown CREA action: ' . $action);
        }
        $userid = $userid ?? (int)$USER->id;
        if ($userid <= 0 || isguestuser($userid)) {
            return null;
        }
        $inbatch = self::$batch !== null && self::$batch['userid'] === $userid;
        if ($inbatch && isset(self::$batch['person'])) {
            $person = self::$batch['person'];
        } else {
            $user = \core_user::get_user($userid);
            $person = $user && !$user->deleted && !$user->suspended
                && has_capability('local/crea:view', \context_system::instance(), $userid, false);
            if ($inbatch) {
                self::$batch['person'] = $person;
            }
        }
        if (!$person) {
            return null;
        }

        $project = null;
        if ($rule['level'] === 'project') {
            if ($inbatch) {
                $project = self::$batch['projects'][$projectid] ?? false;
            } else {
                $project = $projectid > 0 ? $DB->get_record('local_crea_project', ['id' => $projectid]) : false;
            }
            if (!$project) {
                return null;
            }
            if (!in_array($project->mgmtstate, $rule['states'], true)) {
                return null;
            }
            if ($rule['stages'] !== null && !in_array($project->status, $rule['stages'], true)) {
                return null;
            }
            $scopeid = (int)$project->scopeid;
        }
        // A closed scope stops every act but consultation, which keeps the record readable (RN-008, S2-11).
        if ($inbatch && $project) {
            $scope = self::$batch['scopes'][$scopeid] ?? null;
            $scopeok = $scope && ($action === 'consult' || $scope->status === 'active');
        } else {
            $scopeconditions = ['id' => $scopeid] + ($action === 'consult' ? [] : ['status' => 'active']);
            $scopeok = $scopeid > 0 && $DB->record_exists('local_crea_scope', $scopeconditions);
        }
        if (!$scopeok) {
            return null;
        }

        $current = $project ? self::current_assignments((int)$project->id, $userid) : [];
        if ($current) {
            // Incompatibilities are checked again at execution (RN-005, RN-008).
            $funcs = array_map(fn($a) => $a->func, $current);
            $combined = (bool)array_filter($current, fn($a) => !empty($a->combined) && trim((string)$a->competence) !== '');
            if (inc::check($funcs, $combined) !== null) {
                return null;
            }
        }
        if ($project && !empty($rule['validator']) && self::designed((int)$project->id, $userid)) {
            return null;
        }

        foreach ($rule['by'] as $func) {
            if ($func === inc::LEADER) {
                $enablement = self::current_enablement($scopeid, $userid, [inc::LEADER]);
                if ($enablement) {
                    return new grant(
                        $action,
                        inc::LEADER,
                        $userid,
                        $scopeid,
                        $project ? (int)$project->id : null,
                        null,
                        (int)$enablement->id
                    );
                }
                continue;
            }
            foreach ($current as $assignment) {
                if ($assignment->func !== $func) {
                    continue;
                }
                $enablement = self::current_enablement($scopeid, $userid, self::enabling_funcs($func));
                if ($enablement) {
                    return new grant(
                        $action,
                        $func,
                        $userid,
                        $scopeid,
                        (int)$project->id,
                        (int)$assignment->id,
                        (int)$enablement->id
                    );
                }
            }
        }
        return null;
    }
}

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

namespace local_crea\local\project;

use local_crea\local\access\access_service;
use local_crea\local\access\grant;
use local_crea\local\access\incompatibility as inc;
use local_crea\local\access\rule_exception;
use local_crea\local\evidence\act_log;

/**
 * Initiative and programming of a project (RF-C01-001, RF-C01-002, HU-C01-001, HU-C01-002).
 *
 * An initiative keeps incomplete demand without committing anything: it counts in «Iniciativas por
 * programar», has no real start and opens no operational edition. Programming is a decision of the
 * leader that needs the minimums of RF-C01-002; it never starts development (RF-C01-003 does).
 *
 * The wizard of P1 saves the draft and then programs it: a rejected programming leaves the saved
 * draft as it was (PA-C01-002B).
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class project_service {
    /** @var string[] Priorities of the wizard; empty means «Por definir». */
    public const PRIORITIES = ['high', 'medium', 'low'];

    /** @var string[] Kinds of intervention: the three of P1 and the six of Syllabus (RN-SOL-21), kept as received. */
    public const KINDS = ['virtualization', 'update', 'redesign', 'full', 'support', 'partialupdate', 'technical', 'reuse'];

    /** @var string[] Situation of the syllabus when programming; unconfirmed blocks programming, pending does not. */
    public const SYLLABUS_STATES = ['unconfirmed', 'pending', 'available'];

    /** @var string[] Commitments the wizard records. */
    public const COMMITMENTS = ['requested', 'startplanned', 'general'];

    /** @var string[] Text fields of the project that the wizard writes. */
    private const TEXTS = ['title', 'unitname', 'requester', 'purpose', 'priority', 'priorityreason', 'kind', 'scopenote',
        'syllabusstate', 'assessment'];

    /** @var array<string, string> Data key of each commitment. */
    private const DATEKEYS = ['requested' => 'requesteddate', 'startplanned' => 'startplanned', 'general' => 'generaldate'];

    /**
     * Register an initiative in a scope (RF-C01-001). Only title, unit and purpose are required.
     *
     * The wizard sends an operation key that it keeps across its steps: a retry of the same registration
     * (lost answer, double submission, two connections) returns the initiative it already created, while
     * two different operations with equal data are two demands (S9-9).
     *
     * @param int $scopeid
     * @param array $data See {@see self::clean()}.
     * @param string $operation Operation key of the wizard; '' registers without retry protection.
     * @return int Project id.
     * @throws \local_crea\local\access\access_denied without leader authority in the scope.
     * @throws missing_exception when title, unit or purpose are missing.
     */
    public static function register(int $scopeid, array $data, string $operation = ''): int {
        global $DB;

        $grant = access_service::authorize('register', 0, $scopeid);
        if ($operation !== '' && ($done = self::registered($operation, $grant)) !== null) {
            return $done;
        }
        $clean = self::clean($data);
        $missing = array_filter(['title', 'unitname', 'purpose'], fn($f) => ($clean['fields'][$f] ?? '') === '');
        if ($missing) {
            throw new missing_exception($missing);
        }

        try {
            $transaction = $DB->start_delegated_transaction();
            try {
                $id = self::insert_initiative($grant, $clean);
                if ($operation !== '') {
                    // The unique key makes a concurrent twin fail here and roll back its initiative.
                    $DB->insert_record('local_crea_operation', (object)['operation' => $operation, 'projectid' => $id,
                        'userid' => $grant->userid, 'scopeid' => $grant->scopeid, 'timecreated' => time()]);
                }
            } catch (\Throwable $e) {
                $transaction->rollback($e);
            }
            $transaction->allow_commit();
        } catch (\dml_write_exception $e) {
            if (
                $operation !== '' && !$DB->is_transaction_started()
                    && ($done = self::registered($operation, $grant)) !== null
            ) {
                return $done;
            }
            throw $e;
        }
        return $id;
    }

    /**
     * Initiative already created by an operation key, for the same person and scope.
     *
     * @param string $operation
     * @param grant $grant
     * @return int|null Project id, or null when the operation has not registered anything.
     * @throws rule_exception duplicate when the key belongs to another person or scope.
     */
    private static function registered(string $operation, grant $grant): ?int {
        global $DB;

        $done = $DB->get_record('local_crea_operation', ['operation' => $operation]);
        if (!$done) {
            return null;
        }
        if ((int)$done->userid !== $grant->userid || (int)$done->scopeid !== $grant->scopeid) {
            throw new rule_exception('duplicate');
        }
        return (int)$done->projectid;
    }

    /**
     * Insert a manual initiative with its proposed dates, dependencies and act.
     *
     * @param grant $grant
     * @param array $clean Clean data.
     * @return int
     */
    private static function insert_initiative(grant $grant, array $clean): int {
        global $DB;

        $now = time();
        $record = (object)array_merge([
            'scopeid' => $grant->scopeid,
            'code' => '',
            'origin' => 'manual',
            'status' => 'initiative',
            'mgmtstate' => 'active',
            'revision' => 0,
            'timestarted' => 0,
            'timereceived' => 0,
            'syllabusstate' => 'unconfirmed',
            'nodependencies' => 0,
            'usermodified' => $grant->userid,
            'timecreated' => $now,
            'timemodified' => $now,
        ], $clean['fields']);
        $id = (int)$DB->insert_record('local_crea_project', $record);
        // Manual initiatives take the code INI-nnn of the prototype canon (S4-5).
        $code = sprintf('INI-%03d', $id);
        $DB->set_field('local_crea_project', 'code', $code, ['id' => $id]);
        self::write_commitments($id, $clean['commitments'], $grant->userid);
        if ($clean['dependencies'] !== null) {
            self::write_dependencies($id, $clean['dependencies'], $grant->userid);
        }
        $project = $DB->get_record('local_crea_project', ['id' => $id], '*', MUST_EXIST);
        act_log::record(array_merge($grant->act_fields(), ['projectid' => $id]) + [
            'objecttype' => 'project',
            'objectid' => $id,
            'objectversion' => 0,
            'action' => 'register',
            'result' => 'initiative',
            'payload' => ['after' => self::state($project)],
        ]);
        return $id;
    }

    /**
     * Save the draft of an initiative, complete or not (PA-C01-001A). Only keys present in $data change.
     *
     * @param int $projectid
     * @param int $expectedrevision Revision the leader had open.
     * @param array $data See {@see self::clean()}.
     * @return int New revision.
     */
    public static function save_initiative(int $projectid, int $expectedrevision, array $data): int {
        project_guard::write('program', $projectid, $expectedrevision, function (\stdClass $project, grant $grant) use ($data) {
            global $DB;

            if ($project->status !== 'initiative') {
                // Once programmed, dates and people change by reprogramming and assignment (S6, RF-C01-004).
                throw new rule_exception('notinitiative');
            }
            $clean = self::clean($data);
            if (array_key_exists('title', $clean['fields']) && $clean['fields']['title'] === '') {
                throw new missing_exception(['title']);
            }
            $before = self::state($project);
            if ($clean['fields']) {
                $DB->update_record('local_crea_project', (object)(['id' => $project->id] + $clean['fields']));
            }
            self::write_commitments((int)$project->id, $clean['commitments'], $grant->userid);
            if ($clean['dependencies'] !== null) {
                self::write_dependencies((int)$project->id, $clean['dependencies'], $grant->userid);
            }
            $after = self::state($DB->get_record('local_crea_project', ['id' => $project->id], '*', MUST_EXIST));
            if ($after === $before) {
                throw new rule_exception('unchanged');
            }
            act_log::record($grant->act_fields() + [
                'objecttype' => 'project',
                'objectid' => (int)$project->id,
                'objectversion' => (int)$project->revision + 1,
                'action' => 'initiative_update',
                'payload' => ['before' => $before, 'after' => $after],
            ]);
        });
        return $expectedrevision + 1;
    }

    /**
     * Program an initiative with the minimums of RF-C01-002 (PA-C01-002A). A pending syllabus does
     * not prevent it; it never starts development nor records a real start.
     *
     * @param int $projectid
     * @param int $expectedrevision Revision the leader had open.
     * @return int New revision.
     * @throws missing_exception naming every missing datum; nothing changes (PA-C01-001B, PA-C01-002B).
     */
    public static function program(int $projectid, int $expectedrevision): int {
        project_guard::write('program', $projectid, $expectedrevision, function (\stdClass $project, grant $grant) {
            global $DB;

            if ($project->status !== 'initiative') {
                throw new rule_exception('notinitiative');
            }
            $missing = self::missing($project);
            if ($missing) {
                throw new missing_exception($missing);
            }
            $before = self::state($project);
            $now = time();
            $DB->update_record('local_crea_project', (object)[
                'id' => $project->id,
                'status' => 'programmed',
                'prevstatus' => 'initiative',
            ]);
            // The agreed dates become the original commitment; later changes keep it (RN-020).
            foreach (self::commitments((int)$project->id) as $commitment) {
                if ($commitment->kind === 'requested') {
                    continue;
                }
                $DB->update_record('local_crea_commitment', (object)[
                    'id' => $commitment->id,
                    'dateoriginal' => $commitment->datecurrent,
                    'status' => 'agreed',
                    'usermodified' => $grant->userid,
                    'timemodified' => $now,
                ]);
            }
            $after = self::state($DB->get_record('local_crea_project', ['id' => $project->id], '*', MUST_EXIST));
            act_log::record($grant->act_fields() + [
                'objecttype' => 'project',
                'objectid' => (int)$project->id,
                'objectversion' => (int)$project->revision + 1,
                'action' => 'program',
                'result' => 'programmed',
                'payload' => ['before' => $before, 'after' => $after],
            ]);
        });
        return $expectedrevision + 1;
    }

    /**
     * Minimums of RF-C01-002 still missing, as codes with a string missing_<code>.
     *
     * @param \stdClass $project
     * @return string[]
     */
    public static function missing(\stdClass $project): array {
        global $DB;

        $missing = [];
        foreach (['title', 'unitname', 'requester', 'purpose'] as $field) {
            if (trim((string)$project->{$field}) === '') {
                $missing[] = $field;
            }
        }
        if (!in_array((string)$project->priority, self::PRIORITIES, true) || trim((string)$project->priorityreason) === '') {
            $missing[] = 'priority';
        }
        if (!in_array((string)$project->kind, self::KINDS, true) || trim((string)$project->scopenote) === '') {
            $missing[] = 'scope';
        }
        foreach ([inc::DI, inc::EXPERT] as $func) {
            if (!self::holder((int)$project->id, (int)$project->scopeid, $func)) {
                $missing[] = $func;
            }
        }
        if ($project->syllabusstate === 'unconfirmed' || !in_array($project->syllabusstate, self::SYLLABUS_STATES, true)) {
            $missing[] = 'syllabus';
        }
        $dates = [];
        foreach (self::commitments((int)$project->id) as $commitment) {
            $dates[$commitment->kind] = (int)$commitment->datecurrent;
        }
        if (empty($dates['startplanned']) || empty($dates['general'])) {
            $missing[] = 'dates';
        } else if ($dates['general'] < $dates['startplanned']) {
            $missing[] = 'datesorder';
        }
        if (trim((string)$project->assessment) === '') {
            $missing[] = 'assessment';
        }
        $open = $DB->get_records('local_crea_dependency', ['projectid' => $project->id, 'status' => 'open'], 'id ASC');
        if (!$open && empty($project->nodependencies)) {
            $missing[] = 'dependencies';
        }
        foreach ($open as $dependency) {
            $responsible = trim((string)$dependency->responsiblename) !== '';
            if ((int)$dependency->responsibleid > 0) {
                $person = \core_user::get_user((int)$dependency->responsibleid);
                $responsible = $person && !$person->deleted && !$person->suspended;
            }
            if (!$responsible || trim((string)$dependency->resolvecondition) === '') {
                $missing[] = 'dependencyresponsible';
                break;
            }
        }
        return $missing;
    }

    /**
     * Current requested, planned start and general commitments of a project, keyed by kind.
     * Operational dates are many per project and live in schedule_service (S6).
     *
     * @param int $projectid
     * @return \stdClass[]
     */
    public static function commitments(int $projectid): array {
        global $DB;

        $list = [];
        $records = $DB->get_records_select(
            'local_crea_commitment',
            "projectid = :projectid AND status <> 'void' AND kind <> 'operational'",
            ['projectid' => $projectid],
            'id ASC'
        );
        foreach ($records as $record) {
            $list[$record->kind] = $record;
        }
        return $list;
    }

    /**
     * Clean the data of the wizard.
     *
     * Keys: title, unitname, requester, purpose, priority, priorityreason, kind, scopenote,
     * syllabusstate, assessment (text); academichours (float, hours); requesteddate, startplanned,
     * generaldate (timestamps, 0 = no date); nodependencies (bool); dependencies (list of arrays with
     * statement, responsibleid or responsiblename, resolvecondition, duedate, impediment).
     *
     * @param array $data
     * @return array fields, commitments (kind => date) and dependencies (null when not given).
     */
    private static function clean(array $data): array {
        $fields = [];
        foreach (self::TEXTS as $key) {
            if (array_key_exists($key, $data)) {
                $value = trim(clean_param((string)$data[$key], PARAM_TEXT));
                $fields[$key] = $value;
            }
        }
        foreach (['title' => 255, 'unitname' => 255, 'requester' => 255] as $key => $length) {
            if (isset($fields[$key])) {
                $fields[$key] = \core_text::substr($fields[$key], 0, $length);
            }
        }
        $lists = ['priority' => self::PRIORITIES, 'kind' => self::KINDS, 'syllabusstate' => self::SYLLABUS_STATES];
        foreach ($lists as $key => $allowed) {
            if (isset($fields[$key]) && $fields[$key] !== '' && !in_array($fields[$key], $allowed, true)) {
                throw new \invalid_parameter_exception('Invalid ' . $key);
            }
        }
        if (isset($fields['syllabusstate']) && $fields['syllabusstate'] === '') {
            $fields['syllabusstate'] = 'unconfirmed';
        }
        if (array_key_exists('academichours', $data)) {
            $hours = $data['academichours'];
            $fields['academichours'] = ($hours === null || $hours === '') ? null : (int)round(((float)$hours) * 100);
            if ($fields['academichours'] !== null && $fields['academichours'] < 0) {
                throw new \invalid_parameter_exception('Invalid academichours');
            }
        }
        if (array_key_exists('nodependencies', $data)) {
            $fields['nodependencies'] = empty($data['nodependencies']) ? 0 : 1;
        }
        $commitments = [];
        foreach (self::DATEKEYS as $kind => $key) {
            if (array_key_exists($key, $data)) {
                $commitments[$kind] = max(0, (int)$data[$key]);
            }
        }
        $dependencies = null;
        if (array_key_exists('dependencies', $data)) {
            $dependencies = [];
            foreach ((array)$data['dependencies'] as $dependency) {
                $dependency = (array)$dependency;
                $statement = trim(clean_param((string)($dependency['statement'] ?? ''), PARAM_TEXT));
                if ($statement === '') {
                    continue;
                }
                $dependencies[] = [
                    'statement' => $statement,
                    'responsibleid' => max(0, (int)($dependency['responsibleid'] ?? 0)),
                    'responsiblename' => \core_text::substr(
                        trim(clean_param((string)($dependency['responsiblename'] ?? ''), PARAM_TEXT)),
                        0,
                        255
                    ),
                    'resolvecondition' => trim(clean_param((string)($dependency['resolvecondition'] ?? ''), PARAM_TEXT)),
                    'duedate' => max(0, (int)($dependency['duedate'] ?? 0)),
                    'impediment' => empty($dependency['impediment']) ? 0 : 1,
                ];
            }
        }
        return ['fields' => $fields, 'commitments' => $commitments, 'dependencies' => $dependencies];
    }

    /**
     * Write the proposed commitments of an initiative.
     *
     * @param int $projectid
     * @param int[] $dates Timestamp by kind; 0 removes the date.
     * @param int $userid
     */
    private static function write_commitments(int $projectid, array $dates, int $userid): void {
        global $DB;

        $current = self::commitments($projectid);
        $now = time();
        foreach ($dates as $kind => $date) {
            if (isset($current[$kind])) {
                $DB->update_record('local_crea_commitment', (object)[
                    'id' => $current[$kind]->id,
                    'datecurrent' => $date,
                    'usermodified' => $userid,
                    'timemodified' => $now,
                ]);
            } else if ($date > 0) {
                $DB->insert_record('local_crea_commitment', (object)[
                    'projectid' => $projectid,
                    'kind' => $kind,
                    'dateoriginal' => $kind === 'requested' ? $date : 0,
                    'datecurrent' => $date,
                    'responsibleid' => 0,
                    'status' => 'proposed',
                    'usermodified' => $userid,
                    'timecreated' => $now,
                    'timemodified' => $now,
                ]);
            }
        }
    }

    /**
     * Replace the open dependencies of an initiative. Replaced rows become void, never deleted.
     *
     * @param int $projectid
     * @param array[] $dependencies Clean dependencies.
     * @param int $userid
     */
    private static function write_dependencies(int $projectid, array $dependencies, int $userid): void {
        global $DB;

        $now = time();
        $open = $DB->get_records('local_crea_dependency', ['projectid' => $projectid, 'status' => 'open'], 'id ASC');
        $keep = [];
        foreach ($open as $row) {
            $keep[self::dependency_key((array)$row)] = $row;
        }
        foreach ($dependencies as $dependency) {
            $key = self::dependency_key($dependency);
            if (isset($keep[$key])) {
                unset($keep[$key]);
                continue;
            }
            $DB->insert_record('local_crea_dependency', (object)($dependency + [
                'projectid' => $projectid,
                'status' => 'open',
                'usermodified' => $userid,
                'timecreated' => $now,
                'timemodified' => $now,
            ]));
        }
        foreach ($keep as $row) {
            $DB->update_record('local_crea_dependency', (object)[
                'id' => $row->id,
                'status' => 'void',
                'usermodified' => $userid,
                'timemodified' => $now,
            ]);
        }
    }

    /**
     * Identity of a dependency for comparison.
     *
     * @param array $dependency
     * @return string
     */
    private static function dependency_key(array $dependency): string {
        return implode('|', [
            (string)$dependency['statement'],
            (int)$dependency['responsibleid'],
            (string)($dependency['responsiblename'] ?? ''),
            (string)($dependency['resolvecondition'] ?? ''),
            (int)$dependency['duedate'],
            (int)$dependency['impediment'],
        ]);
    }

    /**
     * Current holder of a single function, assigned and still enabled in the scope.
     *
     * @param int $projectid
     * @param int $scopeid
     * @param string $func
     * @return \stdClass|null The assignment.
     */
    private static function holder(int $projectid, int $scopeid, string $func): ?\stdClass {
        global $DB;

        $now = time();
        $records = $DB->get_records_select(
            'local_crea_assignment',
            'projectid = :projectid AND func = :func AND timestart <= :now1 AND (timeend = 0 OR timeend > :now2)',
            ['projectid' => $projectid, 'func' => $func, 'now1' => $now, 'now2' => $now],
            'id DESC'
        );
        foreach ($records as $record) {
            $user = \core_user::get_user((int)$record->userid);
            if (
                $user && !$user->deleted && !$user->suspended
                && access_service::current_enablement($scopeid, (int)$record->userid, access_service::enabling_funcs($func))
            ) {
                return $record;
            }
        }
        return null;
    }

    /**
     * State of the project that an act keeps before and after (RN-010).
     *
     * @param \stdClass $project
     * @return array
     */
    private static function state(\stdClass $project): array {
        global $DB;

        $state = [];
        foreach (array_merge(['code', 'status'], self::TEXTS) as $field) {
            $state[$field] = $project->{$field} === null ? null : (string)$project->{$field};
        }
        $state['academichours'] = $project->academichours === null ? null : (int)$project->academichours;
        $state['nodependencies'] = (int)$project->nodependencies;
        $state['commitments'] = [];
        foreach (self::commitments((int)$project->id) as $kind => $commitment) {
            $state['commitments'][$kind] = ['dateoriginal' => (int)$commitment->dateoriginal,
                'datecurrent' => (int)$commitment->datecurrent, 'status' => (string)$commitment->status];
        }
        ksort($state['commitments']);
        $state['dependencies'] = [];
        foreach ($DB->get_records('local_crea_dependency', ['projectid' => $project->id, 'status' => 'open'], 'id ASC') as $d) {
            $state['dependencies'][] = ['id' => (int)$d->id, 'statement' => (string)$d->statement,
                'responsibleid' => (int)$d->responsibleid, 'responsiblename' => (string)$d->responsiblename,
                'resolvecondition' => (string)$d->resolvecondition, 'duedate' => (int)$d->duedate,
                'impediment' => (int)$d->impediment];
        }
        $state['assignments'] = [];
        foreach ([inc::DI, inc::EXPERT] as $func) {
            $holder = self::holder((int)$project->id, (int)$project->scopeid, $func);
            $state['assignments'][$func] = $holder ? ['assignmentid' => (int)$holder->id, 'userid' => (int)$holder->userid]
                : null;
        }
        return $state;
    }
}

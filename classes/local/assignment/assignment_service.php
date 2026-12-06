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

namespace local_crea\local\assignment;

use local_crea\local\access\access_denied;
use local_crea\local\access\access_service;
use local_crea\local\access\grant;
use local_crea\local\access\incompatibility as inc;
use local_crea\local\access\rule_exception;
use local_crea\local\evidence\act_log;
use local_crea\local\project\project_guard;

/**
 * Assign, reassign and end functions in a project (RF-C01-004, RN-003 to RN-007, RN-009, D6).
 *
 * A leader enabled in the project scope assigns; nobody assigns themselves. The person must be
 * enabled in the scope for the function. Incompatibilities and historical authorship are checked
 * here and again by access_service at execution. Assignments are ended, never deleted, and every
 * change leaves an act with before, after and reason.
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class assignment_service {
    /** @var string[] Functions held by one person at a time in a project; assigning another replaces. */
    private const SINGLE = [inc::DI, inc::EXPERT, inc::SUPERVISOR];

    /**
     * Assign a person to a function, replacing the current holder of a single function.
     *
     * @param int $projectid
     * @param int $userid Person to assign.
     * @param string $func di, expert, supervisor or ev.
     * @param int $expectedrevision Project revision the leader had open.
     * @param string $reason Mandatory when it replaces someone.
     * @param bool $combined Express expert + supervisor combination (RN-006).
     * @param string $competence Registered competence; mandatory when combined.
     * @param bool $pendingtransfer Whether pending items move to the new holder (RN-007).
     * @return int New assignment id.
     */
    public static function assign(
        int $projectid,
        int $userid,
        string $func,
        int $expectedrevision,
        string $reason = '',
        bool $combined = false,
        string $competence = '',
        bool $pendingtransfer = false
    ): int {
        return project_guard::write(
            'assign',
            $projectid,
            $expectedrevision,
            function (
                \stdClass $project,
                grant $grant
            ) use (
                $projectid,
                $userid,
                $func,
                $reason,
                $combined,
                $competence,
                $pendingtransfer,
                $expectedrevision
            ) {
                global $DB;

                if (!in_array($func, inc::PROJECT_FUNCS, true)) {
                    throw new rule_exception('invalidfunc');
                }
                if ($userid === $grant->userid) {
                    throw new rule_exception('selfassign');
                }
                $user = \core_user::get_user($userid);
                if (!$user || $user->deleted || $user->suspended) {
                    throw new rule_exception('notenabled');
                }
                if (!access_service::current_enablement($grant->scopeid, $userid, access_service::enabling_funcs($func))) {
                    throw new rule_exception('notenabled');
                }
                if (in_array($func, inc::VALIDATOR_FUNCS, true) && access_service::designed($projectid, $userid)) {
                    throw new rule_exception('historicalauthor');
                }

                $current = access_service::current_assignments($projectid, $userid);
                $funcs = array_map(fn($a) => $a->func, $current);
                if (in_array($func, $funcs, true)) {
                    throw new rule_exception('duplicate');
                }
                $competence = trim(clean_param($competence, PARAM_TEXT));
                if ($combined && ($competence === '' || !in_array($func, [inc::EXPERT, inc::SUPERVISOR], true))) {
                    throw new rule_exception('competencerequired');
                }
                $alreadycombined = (bool)array_filter(
                    $current,
                    fn($a) => !empty($a->combined) && trim((string)$a->competence) !== ''
                );
                $conflict = inc::check(array_merge($funcs, [$func]), $combined || $alreadycombined);
                if ($conflict !== null) {
                    throw new rule_exception($conflict);
                }

                $reason = trim(clean_param($reason, PARAM_TEXT));
                $previous = null;
                if (in_array($func, self::SINGLE, true)) {
                    $holders = $DB->get_records_select(
                        'local_crea_assignment',
                        'projectid = :projectid AND func = :func AND (timeend = 0 OR timeend > :now)',
                        ['projectid' => $projectid, 'func' => $func, 'now' => time()],
                        'id ASC'
                    );
                    $previous = $holders ? reset($holders) : null;
                }
                if ($previous && $reason === '') {
                    throw new rule_exception('reasonrequired');
                }

                $now = time();
                if ($previous) {
                    $DB->update_record(
                        'local_crea_assignment',
                        (object)['id' => $previous->id, 'timeend' => $now, 'timemodified' => $now]
                    );
                }
                $id = (int)$DB->insert_record('local_crea_assignment', (object)[
                    'projectid' => $projectid,
                    'userid' => $userid,
                    'func' => $func,
                    'combined' => $combined ? 1 : 0,
                    'competence' => $combined ? $competence : null,
                    'timestart' => $now,
                    'timeend' => 0,
                    'assignedby' => $grant->userid,
                    'reason' => $reason,
                    'replacesid' => $previous ? (int)$previous->id : null,
                    'pendingtransfer' => $pendingtransfer ? 1 : 0,
                    'timecreated' => $now,
                    'timemodified' => $now,
                ]);
                act_log::record($grant->act_fields() + [
                    'objecttype' => 'assignment',
                    'objectid' => $id,
                    'objectversion' => $expectedrevision + 1,
                    'action' => $previous ? 'reassign' : 'assign',
                    'reason' => $reason,
                    'payload' => [
                        'before' => $previous ? ['assignmentid' => (int)$previous->id,
                            'userid' => (int)$previous->userid, 'func' => $func] : null,
                        'after' => ['assignmentid' => $id, 'userid' => $userid, 'func' => $func,
                            'combined' => $combined, 'competence' => $combined ? $competence : null,
                            'pendingtransfer' => $pendingtransfer],
                    ],
                ]);
                return $id;
            }
        );
    }

    /**
     * End a current assignment without replacing it. Access ends at once; authorship stays (RN-007).
     *
     * @param int $assignmentid
     * @param int $expectedrevision Project revision the leader had open.
     * @param string $reason Mandatory.
     */
    public static function end(int $assignmentid, int $expectedrevision, string $reason): void {
        global $DB;

        $projectid = (int)$DB->get_field('local_crea_assignment', 'projectid', ['id' => $assignmentid]);
        project_guard::write(
            'assign',
            $projectid,
            $expectedrevision,
            function (\stdClass $project, grant $grant) use ($assignmentid, $projectid, $reason, $expectedrevision) {
                global $DB;

                $assignment = $DB->get_record('local_crea_assignment', ['id' => $assignmentid, 'projectid' => $projectid]);
                if (!$assignment) {
                    throw new access_denied();
                }
                $now = time();
                if ((int)$assignment->timeend > 0 && (int)$assignment->timeend <= $now) {
                    throw new rule_exception('alreadyended');
                }
                $reason = trim(clean_param($reason, PARAM_TEXT));
                if ($reason === '') {
                    throw new rule_exception('reasonrequired');
                }
                $DB->update_record(
                    'local_crea_assignment',
                    (object)['id' => $assignment->id, 'timeend' => $now, 'timemodified' => $now]
                );
                act_log::record($grant->act_fields() + [
                    'objecttype' => 'assignment',
                    'objectid' => (int)$assignment->id,
                    'objectversion' => $expectedrevision + 1,
                    'action' => 'unassign',
                    'reason' => $reason,
                    'payload' => [
                        'before' => ['userid' => (int)$assignment->userid, 'func' => $assignment->func, 'timeend' => 0],
                        'after' => ['timeend' => $now],
                    ],
                ]);
            }
        );
    }
}

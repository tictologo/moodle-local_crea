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

namespace local_crea\local\inbox;

use local_crea\local\access\incompatibility as inc;
use local_crea\local\calendar\calendar_service as cal;

/**
 * What each act does to the inbox (C07 «Matriz de eventos y destinatarios», S19-2).
 *
 * {@see \local_crea\local\evidence\act_log::record()} calls after_act() right after writing the act, inside
 * the transaction of the business service: the act and its pending items are written or rolled back
 * together, and a retried act that the service refuses opens nothing (RN-012, RN-023). Reading a notice
 * is not an act, so it never resolves anything (PA-C07-001A).
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class pending_rules {
    /** @var string[] Review actions by role of validation (validation_service::ROLES). */
    public const REVIEW = ['disc' => 'validate_disc', 'ped' => 'validate_ped'];

    /** @var string[] Function that validates each role. */
    private const ROLE_FUNC = ['disc' => inc::EXPERT, 'ped' => inc::SUPERVISOR];

    /**
     * Apply the rules of an act.
     *
     * @param \stdClass $act The act just written, with its id.
     */
    public static function after_act(\stdClass $act): void {
        if ((int)get_config('local_crea', 'version') < 2026120803) {
            // During an upgrade from a version without inbox, acts of earlier steps announce nothing.
            return;
        }
        $data = json_decode((string)$act->payload, true) ?: [];
        $method = 'on_' . $act->objecttype . '_' . $act->action;
        if (method_exists(self::class, $method)) {
            self::$method($act, $data);
        }
        if ($act->projectid && $act->objecttype !== 'calendar') {
            self::sweep_decisions($act);
        }
    }

    /**
     * Presenting a version asks the expert and the designated supervisor to validate it; the items about the
     * previous version have no effect any more, and the return the DI was attending is resolved.
     *
     * @param \stdClass $act
     * @param array $data
     */
    private static function on_module_present(\stdClass $act, array $data): void {
        global $DB;

        $module = $DB->get_record('local_crea_module', ['id' => $act->objectid]);
        if (!$module) {
            return;
        }
        $label = self::module_label($module, (int)$act->objectversion);
        pending_service::close(
            $act,
            ['objecttype' => 'module', 'objectid' => (int)$module->id, 'action' => 'attend_return'],
            'resolved',
            'acted'
        );
        foreach (self::REVIEW as $role => $action) {
            $old = $DB->get_records_select('local_crea_pending', "projectid = :p AND objecttype = 'module' AND objectid = :o
                AND action = :a AND status = 'open' AND objectversion < :v", ['p' => $act->projectid, 'o' => $module->id,
                'a' => $action, 'v' => $act->objectversion], 'id ASC', 'id');
            $new = pending_service::open($act, [
                'kind' => 'review', 'action' => $action, 'objecttype' => 'module', 'objectid' => (int)$module->id,
                'objectversion' => (int)$act->objectversion, 'objectlabel' => $label, 'func' => self::ROLE_FUNC[$role],
                'responsibleid' => pending_service::holder((int)$act->projectid, self::ROLE_FUNC[$role]),
                'url' => self::module_url($act, $module),
            ]);
            foreach (array_keys($old) as $id) {
                pending_service::close($act, ['id' => (int)$id], 'void', 'superseded', $new ?: null);
            }
        }
    }

    /**
     * A conformity carried by a change that keeps it resolves the review of that role (S17-3).
     *
     * @param \stdClass $act
     * @param array $data
     */
    private static function on_version_carry(\stdClass $act, array $data): void {
        self::close_review($act, 'resolved', 'carried');
    }

    /**
     * A conformity resolves the review of its role.
     *
     * @param \stdClass $act
     * @param array $data
     */
    private static function on_version_conform(\stdClass $act, array $data): void {
        self::close_review($act, 'resolved', 'acted');
    }

    /**
     * A return resolves the review of whoever returns, and asks the DI to attend it: one item and one message
     * for the findings of the review (PA-C07-002A).
     *
     * @param \stdClass $act
     * @param array $data
     */
    private static function on_version_return(\stdClass $act, array $data): void {
        global $DB;

        $version = self::close_review($act, 'resolved', 'acted');
        if (!$version) {
            return;
        }
        $module = $DB->get_record('local_crea_module', ['id' => $version->objectid], '*', MUST_EXIST);
        pending_service::open($act, [
            'kind' => 'review', 'action' => 'attend_return', 'objecttype' => 'module', 'objectid' => (int)$module->id,
            'objectversion' => (int)$version->version, 'objectlabel' => self::module_label($module, (int)$version->version),
            'func' => inc::DI, 'responsibleid' => pending_service::holder((int)$act->projectid, inc::DI),
            'severity' => 'blocking', 'detail' => ['role' => get_string('val_role_' . $act->result, 'local_crea')],
            'url' => self::module_url($act, $module), 'groupkey' => 'review' . $version->id . $act->result,
        ]);
    }

    /**
     * An observation outside a return asks the DI to attend it. The findings of one review of a version are
     * announced together (PA-C07-002A); a recommendation never escalates (RF-C07-001).
     *
     * @param \stdClass $act
     * @param array $data
     */
    private static function on_observation_observe(\stdClass $act, array $data): void {
        global $DB;

        $obs = $DB->get_record('local_crea_observation', ['id' => $act->objectid]);
        if (!$obs || !empty($data['return'])) {
            // The finding of a return goes with the item of the return.
            return;
        }
        pending_service::open($act, [
            'kind' => 'observation', 'action' => 'attend_obs', 'objecttype' => 'observation', 'objectid' => (int)$obs->id,
            'objectversion' => (int)$obs->version, 'objectlabel' => self::obs_label($obs), 'func' => inc::DI,
            'responsibleid' => pending_service::holder((int)$act->projectid, inc::DI), 'severity' => $obs->severity,
            'url' => self::obs_url($act, $obs),
            'groupkey' => 'review' . $obs->objecttype . $obs->objectid . 'v' . $obs->version . 'u' . $act->userid,
        ]);
    }

    /**
     * The DI attended: the reviewer competent verifies it (P6).
     *
     * @param \stdClass $act
     * @param array $data
     */
    private static function on_observation_attend(\stdClass $act, array $data): void {
        global $DB;

        $obs = $DB->get_record('local_crea_observation', ['id' => $act->objectid]);
        if (!$obs) {
            return;
        }
        pending_service::close(
            $act,
            ['objecttype' => 'observation', 'objectid' => (int)$obs->id, 'action' => 'attend_obs'],
            'resolved',
            'acted'
        );
        $func = \local_crea\local\validation\observation_service::role($obs->category) === 'disc' ? inc::EXPERT : inc::SUPERVISOR;
        pending_service::open($act, [
            'kind' => 'observation', 'action' => 'verify_obs', 'objecttype' => 'observation', 'objectid' => (int)$obs->id,
            'objectversion' => (int)$act->objectversion, 'objectlabel' => self::obs_label($obs), 'func' => $func,
            'responsibleid' => pending_service::holder((int)$act->projectid, $func), 'severity' => $obs->severity,
            'url' => self::obs_url($act, $obs),
        ]);
    }

    /**
     * Verifying closes the observation.
     *
     * @param \stdClass $act
     * @param array $data
     */
    private static function on_observation_verify(\stdClass $act, array $data): void {
        pending_service::close(
            $act,
            ['objecttype' => 'observation', 'objectid' => (int)$act->objectid, 'action' => 'verify_obs'],
            'resolved',
            'acted'
        );
    }

    /**
     * Reopening returns the observation to the DI.
     *
     * @param \stdClass $act
     * @param array $data
     */
    private static function on_observation_reopen(\stdClass $act, array $data): void {
        global $DB;

        $obs = $DB->get_record('local_crea_observation', ['id' => $act->objectid]);
        if (!$obs) {
            return;
        }
        pending_service::close(
            $act,
            ['objecttype' => 'observation', 'objectid' => (int)$obs->id, 'action' => 'verify_obs'],
            'resolved',
            'acted'
        );
        pending_service::open($act, [
            'kind' => 'observation', 'action' => 'attend_obs', 'objecttype' => 'observation', 'objectid' => (int)$obs->id,
            'objectversion' => (int)$act->objectversion, 'objectlabel' => self::obs_label($obs), 'func' => inc::DI,
            'responsibleid' => pending_service::holder((int)$act->projectid, inc::DI), 'severity' => $obs->severity,
            'url' => self::obs_url($act, $obs),
        ]);
    }

    /**
     * A request asks whoever decides it (D5): the designated supervisor, or the leaders of the scope for the
     * link with Syllabus («El paquete no corresponde»), never the person who asked.
     *
     * @param \stdClass $act
     * @param array $data
     */
    private static function on_decision_request(\stdClass $act, array $data): void {
        global $DB;

        $decision = $DB->get_record('local_crea_decision', ['id' => $act->objectid]);
        if (!$decision || $decision->status !== 'pending') {
            return;
        }
        $base = [
            'kind' => 'decision', 'action' => 'decide', 'objecttype' => 'decision', 'objectid' => (int)$decision->id,
            'objectversion' => 0, 'objectlabel' => \local_crea\output\decision_view::code($decision),
            'duedate' => (int)$decision->targetdate > 0 && $decision->kind !== 'general' ? (int)$decision->targetdate : 0,
            'detail' => ['what' => get_string('pend_kind_' . self::decision_kind($decision), 'local_crea')],
            'url' => self::project_url($act, $decision->kind === 'structure' ? ['tab' => 'design', 'show' => 'structure'] : []),
        ];
        if ($decision->kind === 'nomatch') {
            $scopeid = (int)$DB->get_field('local_crea_project', 'scopeid', ['id' => $decision->projectid]);
            foreach (self::leaders($scopeid) as $userid) {
                if ($userid !== (int)$act->userid) {
                    pending_service::open($act, $base + ['func' => inc::LEADER, 'responsibleid' => $userid]);
                }
            }
            return;
        }
        pending_service::open($act, $base + ['func' => inc::SUPERVISOR,
            'responsibleid' => pending_service::holder((int)$act->projectid, inc::SUPERVISOR)]);
    }

    /**
     * Deciding resolves the request; an authorised change of structure asks the DI to apply it.
     *
     * @param \stdClass $act
     * @param array $data
     */
    private static function on_decision_decide(\stdClass $act, array $data): void {
        global $DB;

        pending_service::close(
            $act,
            ['objecttype' => 'decision', 'objectid' => (int)$act->objectid, 'action' => 'decide'],
            'resolved',
            'decided'
        );
        $decision = $DB->get_record('local_crea_decision', ['id' => $act->objectid]);
        if ($decision && $decision->kind === 'structure' && $decision->status === 'authorized') {
            pending_service::open($act, [
                'kind' => 'decision', 'action' => 'apply_structure', 'objecttype' => 'decision',
                'objectid' => (int)$decision->id, 'objectlabel' => \local_crea\local\structure\structure_service::code($decision),
                'func' => inc::DI, 'responsibleid' => pending_service::holder((int)$act->projectid, inc::DI),
                'url' => self::project_url($act, ['tab' => 'design', 'show' => 'structure']),
            ]);
        }
    }

    /**
     * A request sent back to reformulate resolves the decision of the supervisor.
     *
     * @param \stdClass $act
     * @param array $data
     */
    private static function on_decision_reformulate(\stdClass $act, array $data): void {
        self::on_decision_decide($act, $data);
    }

    /**
     * Applying the change of structure asks the DI to check it.
     *
     * @param \stdClass $act
     * @param array $data
     */
    private static function on_decision_apply(\stdClass $act, array $data): void {
        global $DB;

        pending_service::close($act, ['objecttype' => 'decision', 'objectid' => (int)$act->objectid,
            'action' => 'apply_structure'], 'resolved', 'acted');
        $decision = $DB->get_record('local_crea_decision', ['id' => $act->objectid]);
        if ($decision) {
            pending_service::open($act, [
                'kind' => 'decision', 'action' => 'check_structure', 'objecttype' => 'decision',
                'objectid' => (int)$decision->id, 'objectlabel' => \local_crea\local\structure\structure_service::code($decision),
                'func' => inc::DI, 'responsibleid' => pending_service::holder((int)$act->projectid, inc::DI),
                'url' => self::project_url($act, ['tab' => 'design', 'show' => 'structure']),
            ]);
        }
    }

    /**
     * Checking the change of structure closes it.
     *
     * @param \stdClass $act
     * @param array $data
     */
    private static function on_decision_check(\stdClass $act, array $data): void {
        pending_service::close($act, ['objecttype' => 'decision', 'objectid' => (int)$act->objectid,
            'action' => 'check_structure'], 'resolved', 'acted');
    }

    /**
     * Registering an initiative asks the leaders of the scope to complete and program it (P2).
     *
     * @param \stdClass $act
     * @param array $data
     */
    private static function on_project_register(\stdClass $act, array $data): void {
        global $DB;

        $project = $DB->get_record('local_crea_project', ['id' => $act->objectid]);
        if (!$project) {
            return;
        }
        foreach (self::leaders((int)$project->scopeid) as $userid) {
            pending_service::open($act, [
                'kind' => 'start', 'action' => 'program', 'objecttype' => 'project', 'objectid' => (int)$project->id,
                'objectlabel' => get_string('pend_obj_initiative', 'local_crea'), 'func' => inc::LEADER,
                'responsibleid' => $userid, 'projectid' => (int)$project->id,
                'url' => '/local/crea/index.php',
            ]);
        }
    }

    /**
     * Programming resolves the initiative and asks the DI to confirm the conditions and start (P2).
     *
     * @param \stdClass $act
     * @param array $data
     */
    private static function on_project_program(\stdClass $act, array $data): void {
        global $DB;

        pending_service::close(
            $act,
            ['objecttype' => 'project', 'objectid' => (int)$act->objectid, 'action' => 'program'],
            'resolved',
            'acted'
        );
        $start = $DB->get_field('local_crea_commitment', 'datecurrent', ['projectid' => $act->objectid,
            'kind' => 'startplanned', 'status' => 'agreed']);
        pending_service::open($act, [
            'kind' => 'start', 'action' => 'start', 'objecttype' => 'project', 'objectid' => (int)$act->objectid,
            'objectlabel' => get_string('pend_obj_start', 'local_crea'), 'func' => inc::DI,
            'responsibleid' => pending_service::holder((int)$act->projectid, inc::DI), 'duedate' => (int)$start,
            'url' => '/local/crea/index.php?view=mine',
        ]);
    }

    /**
     * Starting development resolves the item of the DI.
     *
     * @param \stdClass $act
     * @param array $data
     */
    private static function on_project_start_development(\stdClass $act, array $data): void {
        pending_service::close(
            $act,
            ['objecttype' => 'project', 'objectid' => (int)$act->objectid, 'action' => 'start'],
            'resolved',
            'acted'
        );
    }

    /**
     * Cancelling stops every item of the project: they stay «Sin efecto» with their history (RF-C07-003).
     *
     * @param \stdClass $act
     * @param array $data
     */
    private static function on_project_cancel(\stdClass $act, array $data): void {
        pending_service::close($act, [], 'void', 'cancelled');
    }

    /**
     * An assignment is announced to the incoming person; a reassignment moves or voids the items of the
     * outgoing one, as the leader chose (RN-007, P2).
     *
     * @param \stdClass $act
     * @param array $data
     */
    private static function on_assignment_assign(\stdClass $act, array $data): void {
        $after = $data['after'] ?? [];
        $userid = (int)($after['userid'] ?? 0);
        if ($userid && $userid !== (int)$act->userid) {
            notice_service::queue(0, $userid, 'assignment', (int)$act->id);
        }
    }

    /**
     * A reassignment.
     *
     * @param \stdClass $act
     * @param array $data
     */
    private static function on_assignment_reassign(\stdClass $act, array $data): void {
        self::on_assignment_assign($act, $data);
        $before = $data['before'] ?? [];
        $after = $data['after'] ?? [];
        if (!empty($before['userid'])) {
            pending_service::reassign(
                $act,
                (int)$before['userid'],
                (string)$before['func'],
                (int)($after['userid'] ?? 0),
                !empty($after['pendingtransfer'])
            );
        }
    }

    /**
     * The end of an assignment voids the items of that person in that function.
     *
     * @param \stdClass $act
     * @param array $data
     */
    private static function on_assignment_unassign(\stdClass $act, array $data): void {
        $before = $data['before'] ?? [];
        if (!empty($before['userid'])) {
            pending_service::reassign($act, (int)$before['userid'], (string)$before['func'], 0, false);
        }
    }

    /**
     * Publishing a non-working day moves no date (RN-021): whoever coordinates each commitment that falls on
     * it must confirm it or ask to move it (PA-C07-004A). The reminders recalculate by themselves.
     *
     * @param \stdClass $act
     * @param array $data
     */
    private static function on_calendar_calendar_publish(\stdClass $act, array $data): void {
        global $DB;

        foreach ($data['affected'] ?? [] as $affected) {
            $commitment = $DB->get_record('local_crea_commitment', ['id' => $affected['commitmentid']]);
            $dated = $commitment && in_array($commitment->kind, ['general', 'operational'], true);
            if (!$dated || $commitment->status !== 'agreed') {
                // The planned start is not a commitment that anybody confirms (S6): only general and operational dates.
                continue;
            }
            $projectid = (int)$commitment->projectid;
            if ($DB->get_field('local_crea_project', 'mgmtstate', ['id' => $projectid]) === 'cancelled') {
                continue;
            }
            $general = $commitment->kind === 'general';
            $func = $general ? inc::SUPERVISOR : inc::DI;
            // The current holder, not whoever registered the date: a new DI coordinates it (RN-007).
            $responsible = pending_service::holder($projectid, $general ? inc::SUPERVISOR : inc::DI);
            $action = $general ? 'confirm_general' : 'confirm_operational';
            $older = array_keys($DB->get_records_select('local_crea_pending', "projectid = :p AND objecttype = 'commitment'
                AND objectid = :o AND action = :a AND status = 'open' AND objectversion < :v", ['p' => $projectid,
                'o' => $commitment->id, 'a' => $action, 'v' => (int)$act->objectversion], 'id ASC', 'id'));
            $day = cal::day_of((int)$commitment->datecurrent);
            $new = pending_service::open($act, [
                'projectid' => $projectid, 'kind' => 'date', 'action' => $action,
                'objecttype' => 'commitment', 'objectid' => (int)$commitment->id, 'objectversion' => (int)$act->objectversion,
                'objectlabel' => self::commitment_label($commitment), 'func' => $func, 'responsibleid' => $responsible,
                'duedate' => (int)$commitment->datecurrent,
                'detail' => ['date' => userdate(
                    (int)$commitment->datecurrent,
                    get_string('strftimedate', 'langconfig'),
                    cal::TIMEZONE
                ), 'version' => (int)$act->objectversion, 'type' => get_string(
                    'cal_kind_' . $act->result,
                    'local_crea'
                ), 'day' => $day],
                'url' => '/local/crea/calendar.php',
            ]);
            foreach ($older as $id) {
                // A newer version of the calendar replaces the warning of the previous one.
                pending_service::close($act, ['id' => (int)$id, 'projectid' => $projectid], 'void', 'superseded', $new ?: null);
            }
        }
    }

    /**
     * Withdrawing a non-working day leaves the warnings about it without effect.
     *
     * @param \stdClass $act
     * @param array $data
     */
    private static function on_calendar_calendar_withdraw(\stdClass $act, array $data): void {
        foreach ($data['affected'] ?? [] as $affected) {
            foreach (['confirm_general', 'confirm_operational'] as $action) {
                pending_service::close($act, ['projectid' => (int)$affected['projectid'], 'objecttype' => 'commitment',
                    'objectid' => (int)$affected['commitmentid'], 'action' => $action], 'void', 'withdrawn');
            }
        }
    }

    /**
     * Confirming or moving a date resolves the warning about it.
     *
     * @param \stdClass $act
     * @param array $data
     */
    private static function on_commitment_confirm_date(\stdClass $act, array $data): void {
        foreach (['confirm_general', 'confirm_operational'] as $action) {
            pending_service::close($act, ['objecttype' => 'commitment', 'objectid' => (int)$act->objectid,
                'action' => $action], 'resolved', 'acted');
        }
    }

    /**
     * Moving a date resolves the warning about it.
     *
     * @param \stdClass $act
     * @param array $data
     */
    private static function on_commitment_reschedule(\stdClass $act, array $data): void {
        self::on_commitment_confirm_date($act, $data);
    }

    /**
     * Requests that stopped being pending by another act (direct action, cancellation, obsolete) stop asking
     * for a decision: they stay «Sin efecto» (PA-C07-001A).
     *
     * @param \stdClass $act
     */
    private static function sweep_decisions(\stdClass $act): void {
        global $DB;

        $sql = "SELECT p.id
                  FROM {local_crea_pending} p
                  JOIN {local_crea_decision} d ON d.id = p.objectid
                 WHERE p.projectid = :projectid AND p.status = 'open' AND p.objecttype = 'decision'
                   AND ((p.action = 'decide' AND d.status <> 'pending')
                    OR (p.action = 'apply_structure' AND d.status <> 'authorized')
                    OR (p.action = 'check_structure' AND d.status <> 'applied'))";
        foreach ($DB->get_fieldset_sql($sql, ['projectid' => $act->projectid]) as $id) {
            pending_service::close($act, ['id' => (int)$id], 'void', 'withdrawn');
        }
    }

    /**
     * Close the review of the role of an act on a version of a module.
     *
     * @param \stdClass $act Act on a version (result = role).
     * @param string $status
     * @param string $cause
     * @return \stdClass|null The version.
     */
    private static function close_review(\stdClass $act, string $status, string $cause): ?\stdClass {
        global $DB;

        $version = $DB->get_record('local_crea_version', ['id' => $act->objectid]);
        if (!$version || $version->objecttype !== 'module' || !isset(self::REVIEW[$act->result])) {
            return null;
        }
        pending_service::close($act, ['objecttype' => 'module', 'objectid' => (int)$version->objectid,
            'objectversion' => (int)$version->version, 'action' => self::REVIEW[$act->result]], $status, $cause);
        return $version;
    }

    /**
     * Leaders currently enabled in a scope.
     *
     * @param int $scopeid
     * @return int[]
     */
    private static function leaders(int $scopeid): array {
        global $DB;

        $now = time();
        return array_map('intval', $DB->get_fieldset_sql(
            "SELECT DISTINCT userid FROM {local_crea_enablement}
              WHERE scopeid = :scopeid AND func = :func AND timestart <= :now1 AND (timeend = 0 OR timeend > :now2)
           ORDER BY userid",
            ['scopeid' => $scopeid, 'func' => inc::LEADER, 'now1' => $now, 'now2' => $now]
        ));
    }

    /**
     * Kind of a decision for its title.
     *
     * @param \stdClass $decision
     * @return string
     */
    private static function decision_kind(\stdClass $decision): string {
        return in_array($decision->kind, ['general', 'suspend', 'cancel', 'structure', 'nomatch'], true)
            ? $decision->kind : 'other';
    }

    /**
     * Label «Módulo N · vX» of a module.
     *
     * @param \stdClass $module
     * @param int $version
     * @return string
     */
    private static function module_label(\stdClass $module, int $version): string {
        return get_string('pend_obj_module', 'local_crea', (object)['n' => (int)$module->sortorder, 'v' => $version]);
    }

    /**
     * Label of an observation.
     *
     * @param \stdClass $obs
     * @return string
     */
    private static function obs_label(\stdClass $obs): string {
        return \local_crea\local\validation\observation_service::code($obs) . ' · v' . (int)$obs->version;
    }

    /**
     * Label of a commitment.
     *
     * @param \stdClass $commitment
     * @return string
     */
    private static function commitment_label(\stdClass $commitment): string {
        $date = userdate((int)$commitment->datecurrent, get_string('strftimedate', 'langconfig'), cal::TIMEZONE);
        if ($commitment->kind === 'operational') {
            return get_string('pend_obj_operational', 'local_crea', (object)['title' => (string)$commitment->title,
                'date' => $date]);
        }
        return get_string('pend_obj_general', 'local_crea', $date);
    }

    /**
     * Path of the ficha of a project.
     *
     * @param \stdClass $act
     * @param array $params
     * @return string
     */
    private static function project_url(\stdClass $act, array $params = []): string {
        return (new \moodle_url('/local/crea/project.php', ['id' => (int)$act->projectid] + $params))->out_as_local_url(false);
    }

    /**
     * Path of the validation of a module.
     *
     * @param \stdClass $act
     * @param \stdClass $module
     * @return string
     */
    private static function module_url(\stdClass $act, \stdClass $module): string {
        return self::project_url($act, ['tab' => 'design', 'm' => $module->uuid, 'stage' => 'review']);
    }

    /**
     * Path of an observation in its object.
     *
     * @param \stdClass $act
     * @param \stdClass $obs
     * @return string
     */
    private static function obs_url(\stdClass $act, \stdClass $obs): string {
        global $DB;

        if ($obs->objecttype === 'module') {
            $uuid = $DB->get_field('local_crea_module', 'uuid', ['id' => $obs->objectid]);
            if ($uuid) {
                return self::project_url($act, ['tab' => 'design', 'm' => $uuid, 'stage' => 'review', 'show' => 'obs',
                    'obs' => $obs->uuid]);
            }
        }
        return self::project_url($act, ['tab' => 'qa']);
    }
}

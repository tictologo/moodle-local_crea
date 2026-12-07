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

namespace local_crea\local\decision;

use local_crea\local\access\access_denied;
use local_crea\local\access\grant;
use local_crea\local\access\rule_exception;
use local_crea\local\evidence\act_log;
use local_crea\local\evidence\file_store;
use local_crea\local\project\project_guard;
use local_crea\local\schedule\schedule_service;

/**
 * Institutional decisions on a project (RF-C01-009, HU-C01-009, UI-C01-002, D5).
 *
 * - The DI asks to suspend or cancel, with reason and optional evidence; one pending request of each
 *   kind at a time (RN-023).
 * - The designated supervisor decides with a reason, or acts directly: suspend, cancel, resume and
 *   reopen a received project for a delimited scope.
 * - Every resolution is a row of local_crea_decision plus an immutable act with before and after.
 *   Nothing is deleted: cancelling keeps the record, its requests stay «Sin efecto» (RN-010, S3-14).
 * - Reading never resolves a request; only a decision with a reason does (RN-012).
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class decision_service {
    /** @var string[] Kinds the DI may request. */
    public const REQUESTABLE = ['suspend', 'cancel'];

    /** @var string[] Requests the leader of the scope decides: «El paquete no corresponde» (P3, S10-6). */
    public const LEADER_KINDS = ['nomatch'];

    /** @var string[] Kinds of institutional decisions handled here. */
    public const INSTITUTIONAL = ['suspend', 'resume', 'cancel', 'reopen'];

    /** @var string[] Scopes a reopening may revise (P2), until the design objects exist (S11+). */
    public const REOPEN_SCOPES = ['module', 'presentation', 'assessment', 'guide', 'resources'];

    /**
     * The DI asks the designated supervisor to suspend or cancel the project.
     *
     * @param int $projectid
     * @param int $expectedrevision
     * @param string $kind suspend or cancel.
     * @param string $reason Reason and impact (required).
     * @param string $proposal What the DI proposes.
     * @param int $draftitemid Draft area with the evidence, 0 when none.
     * @return int Id of the decision.
     */
    public static function request(
        int $projectid,
        int $expectedrevision,
        string $kind,
        string $reason,
        string $proposal = '',
        int $draftitemid = 0
    ): int {
        if (!in_array($kind, self::REQUESTABLE, true)) {
            throw new rule_exception('invalidkind');
        }
        $reason = self::reason($reason);
        $proposal = trim(clean_param($proposal, PARAM_TEXT));
        return project_guard::write(
            'request_institutional',
            $projectid,
            $expectedrevision,
            function (\stdClass $project, grant $grant) use ($kind, $reason, $proposal, $draftitemid) {
                global $DB;

                if (
                    $DB->record_exists('local_crea_decision', ['projectid' => $project->id, 'kind' => $kind,
                        'status' => 'pending'])
                ) {
                    // A repeated request does not create another pending (RN-023).
                    throw new rule_exception('pendinginstitutional');
                }
                $now = time();
                $version = (int)$project->revision + 1;
                $id = (int)$DB->insert_record('local_crea_decision', (object)[
                    'projectid' => $project->id,
                    'kind' => $kind,
                    'proposerid' => $grant->userid,
                    'reason' => $reason,
                    'targetdate' => 0,
                    'status' => 'pending',
                    'decidedby' => 0,
                    'timedecided' => 0,
                    'replacedby' => 0,
                    'baserevision' => (int)$project->revision,
                    'payload' => json_encode(['proposal' => $proposal, 'files' => []]),
                    'usermodified' => $grant->userid,
                    'timecreated' => $now,
                    'timemodified' => $now,
                ]);
                $files = [];
                if ($draftitemid > 0 && self::has_draft($grant->userid, $draftitemid)) {
                    $file = file_store::store_from_draft_area($grant, 'decision', $id, $version, 'evidence', $draftitemid);
                    $files[] = ['id' => (int)$file->id, 'filename' => (string)$file->filename];
                    $DB->set_field('local_crea_decision', 'payload', json_encode(['proposal' => $proposal,
                        'files' => $files]), ['id' => $id]);
                }
                $actid = act_log::record($grant->act_fields() + [
                    'objecttype' => 'decision',
                    'objectid' => $id,
                    'objectversion' => $version,
                    'action' => 'request',
                    'result' => $kind,
                    'reason' => $reason,
                    'payload' => ['kind' => $kind, 'proposal' => $proposal, 'files' => $files],
                ]);
                if ($files) {
                    file_store::cite($grant, $actid, array_column($files, 'id'), ['decision', $id, $version]);
                }
                return $id;
            }
        );
    }

    /**
     * The designated supervisor authorises or rejects a pending request with a reason (D5, RN-012).
     *
     * Requests of a suspended project stay kept and paused: they are decided after resuming.
     *
     * @param int $decisionid
     * @param int $expectedrevision
     * @param bool $authorize
     * @param string $reason
     * @return int New revision.
     */
    public static function decide(int $decisionid, int $expectedrevision, bool $authorize, string $reason): int {
        global $DB;

        $reason = self::reason($reason);
        $decision = $DB->get_record('local_crea_decision', ['id' => $decisionid]);
        if (!$decision || !in_array($decision->kind, array_merge(self::REQUESTABLE, self::LEADER_KINDS), true)) {
            throw new access_denied();
        }
        project_guard::write(
            self::deciding_action($decision),
            (int)$decision->projectid,
            $expectedrevision,
            function (\stdClass $project, grant $grant) use ($decisionid, $authorize, $reason) {
                global $DB;

                $decision = $DB->get_record('local_crea_decision', ['id' => $decisionid], '*', MUST_EXIST);
                if ($decision->status !== 'pending') {
                    throw new rule_exception('notpending');
                }
                if ($project->mgmtstate !== 'active') {
                    throw new rule_exception('paused');
                }
                // Whoever reports a mismatch never decides it, even when also leader of the scope (D6, S10-8).
                if (in_array($decision->kind, self::LEADER_KINDS, true) && (int)$decision->proposerid === $grant->userid) {
                    throw new rule_exception('selfdecide');
                }
                $status = $authorize ? 'authorized' : 'rejected';
                self::close($decision, $status, $grant, $reason);
                act_log::record($grant->act_fields() + [
                    'objecttype' => 'decision',
                    'objectid' => (int)$decision->id,
                    'objectversion' => (int)$project->revision + 1,
                    'action' => 'decide',
                    'result' => $status,
                    'reason' => $reason,
                    'payload' => ['kind' => (string)$decision->kind, 'proposerid' => (int)$decision->proposerid],
                ]);
                if ($authorize && in_array($decision->kind, self::REQUESTABLE, true)) {
                    self::apply($project, $grant, (string)$decision->kind, $reason, (int)$decision->id, []);
                }
            }
        );
        return $expectedrevision + 1;
    }

    /**
     * The designated supervisor suspends the project: consultation stays, acts and reminders stop,
     * dates and pending requests are kept (RN-013, 03 «Suspendido»).
     *
     * @param int $projectid
     * @param int $expectedrevision
     * @param string $reason
     * @return int New revision.
     */
    public static function suspend(int $projectid, int $expectedrevision, string $reason): int {
        return self::direct('suspend', $projectid, $expectedrevision, $reason, []);
    }

    /**
     * The designated supervisor cancels the project: the record is kept in consultation, pending
     * requests stay «Sin efecto» and nothing is deleted.
     *
     * @param int $projectid
     * @param int $expectedrevision
     * @param string $reason
     * @return int New revision.
     */
    public static function cancel(int $projectid, int $expectedrevision, string $reason): int {
        return self::direct('cancel', $projectid, $expectedrevision, $reason, []);
    }

    /**
     * The designated supervisor resumes a suspended project after reviewing the general commitment:
     * keep the date, or register a request to move it, which is decided expressly. Resuming never
     * moves dates nor sends the reminders that fell due meanwhile (P2, T1 avisos).
     *
     * @param int $projectid
     * @param int $expectedrevision
     * @param string $reason
     * @param string $review keep or request.
     * @param int $date New general date when $review is request.
     * @return int New revision.
     */
    public static function resume(int $projectid, int $expectedrevision, string $reason, string $review, int $date = 0): int {
        if (!in_array($review, ['keep', 'request'], true)) {
            throw new rule_exception('reviewrequired');
        }
        return self::direct('resume', $projectid, $expectedrevision, $reason, ['review' => $review, 'date' => $date]);
    }

    /**
     * The designated supervisor reopens a received project for a delimited scope. The previous
     * reception stays intact; the project goes back to final adjustments (03, RN-014).
     *
     * @param int $projectid
     * @param int $expectedrevision
     * @param string $reason
     * @param string $scope One of {@see self::REOPEN_SCOPES}.
     * @param string $detail Free detail of the scope (module, page...).
     * @return int New revision.
     */
    public static function reopen(int $projectid, int $expectedrevision, string $reason, string $scope, string $detail = ''): int {
        if (!in_array($scope, self::REOPEN_SCOPES, true)) {
            throw new rule_exception('scoperequired');
        }
        $detail = trim(clean_param($detail, PARAM_TEXT));
        return self::direct('reopen', $projectid, $expectedrevision, $reason, ['scope' => $scope, 'detail' => $detail]);
    }

    /**
     * Pending decisions of the given projects, oldest first.
     *
     * @param int[] $projectids
     * @return \stdClass[]
     */
    public static function pending(array $projectids): array {
        return self::of($projectids, '= :status', ['status' => 'pending'], 'timecreated ASC, id ASC');
    }

    /**
     * Resolved decisions of the given projects, newest first.
     *
     * @param int[] $projectids
     * @return \stdClass[]
     */
    public static function resolved(array $projectids): array {
        return self::of($projectids, '<> :status', ['status' => 'pending'], 'timedecided DESC, id DESC');
    }

    /**
     * Decisions of projects by status.
     *
     * @param int[] $projectids
     * @param string $condition
     * @param array $params
     * @param string $sort
     * @return \stdClass[]
     */
    private static function of(array $projectids, string $condition, array $params, string $sort): array {
        global $DB;

        if (!$projectids) {
            return [];
        }
        [$insql, $inparams] = $DB->get_in_or_equal(array_map('intval', $projectids), SQL_PARAMS_NAMED, 'pid');
        return $DB->get_records_select(
            'local_crea_decision',
            "projectid $insql AND status $condition",
            $inparams + $params,
            $sort
        );
    }

    /**
     * Action of the access policy that decides a decision.
     *
     * @param \stdClass $decision
     * @return string
     */
    public static function deciding_action(\stdClass $decision): string {
        if ($decision->kind === 'general') {
            return 'authorize_general_date';
        }
        // The leader of the scope reviews the link between the initiative and the admitted item (D5).
        return $decision->kind === 'nomatch' ? 'program' : (string)$decision->kind;
    }

    /**
     * Run a direct institutional action of the designated supervisor.
     *
     * @param string $kind
     * @param int $projectid
     * @param int $expectedrevision
     * @param string $reason
     * @param array $options
     * @return int New revision.
     */
    private static function direct(string $kind, int $projectid, int $expectedrevision, string $reason, array $options): int {
        $reason = self::reason($reason);
        project_guard::write(
            $kind,
            $projectid,
            $expectedrevision,
            function (\stdClass $project, grant $grant) use ($kind, $reason, $options) {
                global $DB;

                $now = time();
                $id = (int)$DB->insert_record('local_crea_decision', (object)[
                    'projectid' => $project->id,
                    'kind' => $kind,
                    'proposerid' => $grant->userid,
                    'reason' => $reason,
                    'targetdate' => 0,
                    'status' => 'applied',
                    'conditions' => $reason,
                    'decidedby' => $grant->userid,
                    'timedecided' => $now,
                    'replacedby' => 0,
                    'baserevision' => (int)$project->revision,
                    'payload' => json_encode($options),
                    'usermodified' => $grant->userid,
                    'timecreated' => $now,
                    'timemodified' => $now,
                ]);
                // A pending request of the same kind is answered by the direct action.
                foreach (
                    $DB->get_records('local_crea_decision', ['projectid' => $project->id, 'kind' => $kind,
                        'status' => 'pending'], 'id ASC') as $pending
                ) {
                    self::close($pending, 'obsolete', $grant, $reason, $id);
                    $options['obsolete'][] = (int)$pending->id;
                }
                self::apply($project, $grant, $kind, $reason, $id, $options);
            }
        );
        return $expectedrevision + 1;
    }

    /**
     * Apply the effect of an authorised or direct decision and record it with before and after.
     *
     * @param \stdClass $project
     * @param grant $grant
     * @param string $kind
     * @param string $reason
     * @param int $decisionid
     * @param array $options
     */
    private static function apply(
        \stdClass $project,
        grant $grant,
        string $kind,
        string $reason,
        int $decisionid,
        array $options
    ): void {
        global $DB;

        $before = self::state($project);
        $record = ['id' => $project->id];
        $effects = !empty($options['obsolete']) ? ['obsolete' => $options['obsolete']] : [];
        switch ($kind) {
            case 'suspend':
                $record += ['mgmtstate' => 'suspended', 'prevstatus' => $project->status];
                break;
            case 'cancel':
                $record += ['mgmtstate' => 'cancelled', 'prevstatus' => $project->status];
                // Pending requests stay with their history, without effect (RN-010).
                foreach (
                    $DB->get_records(
                        'local_crea_decision',
                        ['projectid' => $project->id, 'status' => 'pending'],
                        'id ASC'
                    ) as $pending
                ) {
                    self::close($pending, 'void', $grant, $reason, $decisionid);
                    $effects['void'][] = (int)$pending->id;
                }
                break;
            case 'resume':
                $record += ['mgmtstate' => 'active'];
                $effects['review'] = $options['review'];
                break;
            case 'reopen':
                // The reception act stays intact; a new revision of the scope starts (RN-014).
                $record += ['status' => 'adjustments', 'prevstatus' => $project->status];
                $effects['scope'] = $options['scope'];
                $effects['detail'] = $options['detail'];
                break;
        }
        $DB->update_record('local_crea_project', (object)$record);
        $after = self::state($DB->get_record('local_crea_project', ['id' => $project->id], '*', MUST_EXIST));
        act_log::record($grant->act_fields() + [
            'objecttype' => 'project',
            'objectid' => (int)$project->id,
            'objectversion' => (int)$project->revision + 1,
            'action' => $kind,
            'result' => 'applied',
            'reason' => $reason,
            'payload' => ['before' => $before, 'after' => $after, 'decisionid' => $decisionid] + $effects,
        ]);
        if ($kind === 'resume' && $options['review'] === 'request') {
            self::request_general_after_resume($project, $grant, (int)$options['date'], $reason);
        }
    }

    /**
     * Register the request to move the general commitment decided when resuming. It stays pending
     * until the designated supervisor resolves it expressly; the date in force does not move.
     *
     * @param \stdClass $project
     * @param grant $grant
     * @param int $date
     * @param string $reason
     */
    private static function request_general_after_resume(\stdClass $project, grant $grant, int $date, string $reason): void {
        global $DB;

        if (
            $DB->record_exists('local_crea_decision', ['projectid' => $project->id, 'kind' => 'general',
                'status' => 'pending'])
        ) {
            throw new rule_exception('pendingrequest');
        }
        $general = schedule_service::general((int)$project->id);
        $date = schedule_service::validate_general((int)$project->id, $date, false);
        $now = time();
        $payload = ['commitmentid' => (int)$general->id, 'current' => (int)$general->datecurrent,
            'original' => (int)$general->dateoriginal, 'proposal' => '', 'keptnonworking' => false, 'origin' => 'resume'];
        $id = (int)$DB->insert_record('local_crea_decision', (object)[
            'projectid' => $project->id,
            'kind' => 'general',
            'proposerid' => $grant->userid,
            'reason' => $reason,
            'targetdate' => $date,
            'status' => 'pending',
            'decidedby' => 0,
            'timedecided' => 0,
            'replacedby' => 0,
            'baserevision' => (int)$project->revision,
            'payload' => json_encode($payload),
            'usermodified' => $grant->userid,
            'timecreated' => $now,
            'timemodified' => $now,
        ]);
        act_log::record($grant->act_fields() + [
            'objecttype' => 'decision',
            'objectid' => $id,
            'objectversion' => (int)$project->revision + 1,
            'action' => 'request',
            'result' => 'general',
            'reason' => $reason,
            'payload' => ['kind' => 'general', 'target' => $date] + $payload,
        ]);
    }

    /**
     * Close a decision with a status.
     *
     * @param \stdClass $decision
     * @param string $status
     * @param grant $grant
     * @param string $reason
     * @param int $replacedby
     */
    private static function close(\stdClass $decision, string $status, grant $grant, string $reason, int $replacedby = 0): void {
        global $DB;

        $DB->update_record('local_crea_decision', (object)[
            'id' => $decision->id,
            'status' => $status,
            'conditions' => $reason,
            'decidedby' => $grant->userid,
            'timedecided' => time(),
            'replacedby' => $replacedby,
            'usermodified' => $grant->userid,
            'timemodified' => time(),
        ]);
    }

    /**
     * State of a project recorded before and after an act.
     *
     * @param \stdClass $project
     * @return array
     */
    private static function state(\stdClass $project): array {
        return ['status' => (string)$project->status, 'mgmtstate' => (string)$project->mgmtstate,
            'prevstatus' => (string)($project->prevstatus ?? '')];
    }

    /**
     * Whether the draft area of the actor holds a file.
     *
     * @param int $userid
     * @param int $draftitemid
     * @return bool
     */
    private static function has_draft(int $userid, int $draftitemid): bool {
        $fs = get_file_storage();
        return !$fs->is_area_empty(\context_user::instance($userid)->id, 'user', 'draft', $draftitemid);
    }

    /**
     * Required reason.
     *
     * @param string $reason
     * @return string
     */
    private static function reason(string $reason): string {
        $reason = trim(clean_param($reason, PARAM_TEXT));
        if ($reason === '') {
            throw new rule_exception('reasonrequired');
        }
        return $reason;
    }
}

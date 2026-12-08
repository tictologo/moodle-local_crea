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

namespace local_crea\output;

use local_crea\local\access\access_service;
use local_crea\local\access\incompatibility as inc;
use local_crea\local\schedule\schedule_service;

/**
 * «Consultar» of the view Compromisos: dates of the project and its «Historial de decisiones y
 * compromisos» (UI-C01-003, prototype P1 «Gestión del proyecto», section Historial).
 *
 * Every line comes from an act or a pending request, with author, function and real date (RN-007,
 * RN-020). Approving a new date never means reception by EV.
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class project_history implements \renderable, \templatable {
    /** @var string[] Acts that belong to the history of commitments and decisions. */
    private const ACTIONS = ['program', 'reschedule', 'request', 'decide', 'operational_set', 'confirm_date',
        'start_development', 'suspend', 'resume', 'cancel', 'reopen', 'assign', 'reassign', 'unassign'];

    /** @var \stdClass */
    private \stdClass $project;

    /** @var int Viewer. */
    private int $userid;

    /**
     * Build the history of a project the viewer may consult.
     *
     * @param int $projectid
     * @param int $userid Viewer.
     * @throws \local_crea\local\access\access_denied
     */
    public function __construct(int $projectid, int $userid) {
        global $DB;

        access_service::authorize('consult', $projectid, 0, $userid);
        $this->project = $DB->get_record('local_crea_project', ['id' => $projectid], '*', MUST_EXIST);
        $this->userid = $userid;
    }

    /**
     * Data for local_crea/project_history.
     *
     * @param \renderer_base $output
     * @return array
     */
    public function export_for_template(\renderer_base $output): array {
        global $DB;

        $p = $this->project;
        $pid = (int)$p->id;
        $commitments = [];
        foreach (
            $DB->get_records_select(
                'local_crea_commitment',
                "projectid = :pid AND status <> 'void'",
                ['pid' => $pid],
                'datecurrent ASC, id ASC'
            ) as $c
        ) {
            if ($c->kind === 'operational') {
                $commitments['operational'][] = ['title' => self::plain((string)$c->title),
                    'date' => commitments_view::date((int)$c->datecurrent)];
            } else {
                $commitments[$c->kind] = $c;
            }
        }
        $general = $commitments['general'] ?? null;
        $agreed = $general && $general->status === 'agreed';
        $pending = schedule_service::pending_general($pid);
        $people = $this->people();

        return [
            'projectid' => $pid,
            'revision' => (int)$p->revision,
            'code' => s($p->code),
            'title' => self::plain($p->title),
            'situation' => commitments_view::situation($p),
            'requested' => isset($commitments['requested']) ? commitments_view::date((int)$commitments['requested']->datecurrent)
                : get_string('commitments_nodate', 'local_crea'),
            'current' => $agreed ? commitments_view::date((int)$general->datecurrent)
                : get_string('commitments_toagree', 'local_crea'),
            'original' => $agreed && (int)$general->dateoriginal !== (int)$general->datecurrent
                ? commitments_view::date((int)$general->dateoriginal) : '',
            'start' => isset($commitments['startplanned']) ? commitments_view::date((int)$commitments['startplanned']->datecurrent)
                : get_string('commitments_nodate', 'local_crea'),
            'realstart' => (int)$p->timestarted > 0 ? commitments_view::date((int)$p->timestarted)
                : get_string('commitments_notregistered', 'local_crea'),
            'di' => $people[inc::DI] ?? get_string('commitments_toassign', 'local_crea'),
            'expert' => $people[inc::EXPERT] ?? get_string('commitments_toassign', 'local_crea'),
            'supervisor' => $people[inc::SUPERVISOR] ?? get_string('commitments_todesignate', 'local_crea'),
            'operational' => $commitments['operational'] ?? [],
            'hasoperational' => !empty($commitments['operational']),
            'items' => $this->items($pending),
            'pendingid' => $pending ? (int)$pending->id : 0,
            'canreschedule' => access_service::can('authorize_general_date', $pid, 0, $this->userid),
            'canrequest' => access_service::can('request_general_date', $pid, 0, $this->userid) && !$pending,
            'candecide' => $pending && access_service::can('authorize_general_date', $pid, 0, $this->userid),
            'institutional' => $this->institutional(),
            'caninstitutional' => (bool)array_filter(
                \local_crea\local\decision\decision_service::INSTITUTIONAL,
                fn($a) => access_service::can($a, $pid, 0, $this->userid)
            ),
            'canrequestinst' => access_service::can('request_institutional', $pid, 0, $this->userid),
        ];
    }

    /**
     * Pending requests to suspend or cancel, with who may decide them.
     *
     * @return array
     */
    private function institutional(): array {
        $items = [];
        foreach (\local_crea\local\decision\decision_service::pending([(int)$this->project->id]) as $decision) {
            if ($decision->kind === 'general') {
                continue;
            }
            $items[] = [
                'id' => (int)$decision->id,
                'projectid' => (int)$this->project->id,
                'text' => decision_view::code($decision) . ' · ' . decision_view::title($decision),
                'candecide' => decision_view::can_decide($decision, $this->userid),
            ];
        }
        return $items;
    }

    /**
     * Names of the current DI, expert and supervisor.
     *
     * @return array<string, string>
     */
    private function people(): array {
        global $DB;

        $now = time();
        $names = [];
        foreach (
            $DB->get_records_select(
                'local_crea_assignment',
                'projectid = :pid AND timestart <= :now1 AND (timeend = 0 OR timeend > :now2)',
                ['pid' => $this->project->id, 'now1' => $now, 'now2' => $now],
                'id ASC'
            ) as $a
        ) {
            $user = \core_user::get_user((int)$a->userid);
            if ($user) {
                $names[$a->func] = fullname($user);
            }
        }
        return $names;
    }

    /**
     * Lines of the history, oldest first, then the pending request.
     *
     * @param \stdClass|null $pending
     * @return array[]
     */
    private function items(?\stdClass $pending): array {
        global $DB;

        [$insql, $params] = $DB->get_in_or_equal(self::ACTIONS, SQL_PARAMS_NAMED, 'act');
        $acts = $DB->get_records_select(
            'local_crea_act',
            "projectid = :pid AND action $insql",
            $params + ['pid' => $this->project->id],
            'timecreated ASC, id ASC'
        );
        $items = [];
        foreach ($acts as $act) {
            // The pending request of the general date is shown once, as the pending line below
            // (Antigravity S7, hallazgo 7.1).
            $ispending = $pending && $act->action === 'request' && $act->objecttype === 'decision'
                && (int)$act->objectid === (int)$pending->id;
            if ($ispending) {
                continue;
            }
            $text = $this->text($act);
            if ($text === null) {
                continue;
            }
            $payload = $act->payload ? (json_decode($act->payload, true) ?: []) : [];
            // The evidence cited by a request can be opened from the history too (hallazgo 7.2).
            $files = $act->action === 'request' ? decision_view::file_links($payload['files'] ?? []) : [];
            $items[] = ['text' => $text, 'who' => $this->who((int)$act->userid, (string)$act->func),
                'date' => commitments_view::date((int)$act->timecreated), 'pending' => false,
                'files' => $files, 'hasfiles' => (bool)$files];
        }
        if ($pending) {
            $items[] = [
                'text' => get_string('history_pending', 'local_crea', (object)[
                    'date' => commitments_view::date((int)$pending->targetdate),
                    'reason' => self::plain($pending->reason),
                ]),
                'who' => $this->who((int)$pending->proposerid, inc::DI),
                'date' => commitments_view::date((int)$pending->timecreated),
                'pending' => true,
                'files' => [],
                'hasfiles' => false,
            ];
        }
        return $items;
    }

    /**
     * Text of one act of the history.
     *
     * @param \stdClass $act
     * @return string|null Null when the act says nothing about dates or decisions.
     */
    private function text(\stdClass $act): ?string {
        $payload = $act->payload ? json_decode($act->payload, true) : [];
        $reason = self::plain((string)$act->reason);
        switch ($act->action) {
            case 'program':
                $date = (int)($payload['after']['commitments']['general']['datecurrent'] ?? 0);
                return $date ? get_string('history_program', 'local_crea', commitments_view::date($date)) : null;
            case 'start_development':
                return get_string('history_started', 'local_crea');
            case 'request':
                if ($act->result !== 'general') {
                    return get_string('history_request_' . $act->result, 'local_crea', $reason);
                }
                return get_string('history_request', 'local_crea', (object)[
                    'date' => commitments_view::date((int)($payload['target'] ?? 0)), 'reason' => $reason]);
            case 'decide':
                $kind = (string)($payload['kind'] ?? 'general');
                if ($kind !== 'general') {
                    return get_string('history_decide_' . $kind . '_' . $act->result, 'local_crea', $reason);
                }
                return get_string('history_decide_' . $act->result, 'local_crea', (object)[
                    'date' => commitments_view::date((int)($payload['target'] ?? 0)), 'reason' => $reason]);
            case 'suspend':
            case 'cancel':
                return get_string('history_' . $act->action, 'local_crea', $reason);
            case 'resume':
                return get_string('history_resume_' . ($payload['review'] ?? 'keep'), 'local_crea', $reason);
            case 'reopen':
                return get_string('history_reopen', 'local_crea', (object)[
                    'scope' => get_string('inst_scope_' . ($payload['scope'] ?? 'module'), 'local_crea'),
                    'detail' => self::plain((string)($payload['detail'] ?? '')), 'reason' => $reason]);
            case 'assign':
            case 'reassign':
            case 'unassign':
                $who = $payload['after']['userid'] ?? ($payload['before']['userid'] ?? 0);
                $func = $payload['after']['func'] ?? ($payload['before']['func'] ?? '');
                $user = \core_user::get_user((int)$who);
                if (!$user || $func === '') {
                    return null;
                }
                return get_string('history_' . $act->action, 'local_crea', (object)['name' => fullname($user),
                    'func' => get_string('func_' . $func, 'local_crea'), 'reason' => $reason]);
            case 'operational_set':
                return get_string('history_operational', 'local_crea', (object)[
                    'title' => self::plain((string)($payload['after']['title'] ?? '')),
                    'date' => commitments_view::date((int)($payload['after']['datecurrent'] ?? 0))]);
            case 'confirm_date':
                $key = $act->result === 'general' ? 'history_confirm_general' : 'history_confirm';
                return get_string($key, 'local_crea', (object)[
                    'title' => self::plain((string)($payload['after']['title'] ?? '')),
                    'date' => commitments_view::date((int)($payload['after']['datecurrent'] ?? 0)), 'reason' => $reason]);
            case 'reschedule':
                $a = (object)[
                    'title' => self::plain((string)($payload['after']['title'] ?? '')),
                    'before' => commitments_view::date((int)($payload['before']['datecurrent'] ?? 0)),
                    'after' => commitments_view::date((int)($payload['after']['datecurrent'] ?? 0)),
                    'reason' => $reason,
                ];
                $key = $act->result === 'general' ? 'history_reschedule' : 'history_reschedule_operational';
                $text = get_string($key, 'local_crea', $a);
                if (!empty($payload['keptnonworking'])) {
                    $text .= ' ' . get_string('history_keptnonworking', 'local_crea');
                }
                if (!empty($payload['obsolete'])) {
                    $text .= ' ' . get_string('history_obsolete', 'local_crea');
                }
                if (!empty($payload['operationalafter'])) {
                    $text .= ' ' . get_string('history_operationalafter', 'local_crea', count($payload['operationalafter']));
                }
                return $text;
        }
        return null;
    }

    /**
     * Plain text of a value written by a person; the template escapes it once.
     *
     * @param mixed $text
     * @return string
     */
    private static function plain($text): string {
        return format_string((string)$text, true, ['context' => \context_system::instance(), 'escape' => false]);
    }

    /**
     * Author and function of a line.
     *
     * @param int $userid
     * @param string $func
     * @return string
     */
    private function who(int $userid, string $func): string {
        $user = \core_user::get_user($userid);
        $name = $user ? fullname($user) : get_string('unknownuser');
        return $name . ' · ' . get_string('func_' . $func, 'local_crea');
    }
}

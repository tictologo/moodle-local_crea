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

use local_crea\local\calendar\calendar_service as cal;

/**
 * Notices of CREA: Moodle messages that announce a pending item or an event (RF-C07-002, RF-C07-003).
 *
 * A notice is queued in local_crea_notice_log inside the transaction of the act, so a rolled back act
 * announces nothing, and it is sent after the commit by the ad hoc task send_notices. The unique key
 * (pending item, person, kind, step) makes a retry or a second run choke instead of sending twice
 * (RN-023). Before sending, the item must still be open and the person must still hold the function: an
 * outgoing person or a withdrawn item receives nothing more (PA-C07-001B, PA-C07-002B). Findings of one
 * review reach a person in one message (PA-C07-002A). There is no daily digest and no message about one's
 * own act.
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class notice_service {
    /** @var int Seconds that notices of observations wait so that the findings of one review go together. */
    public const GROUP_WINDOW = 600;

    /** @var string[] Message providers (db/messages.php). */
    public const PROVIDERS = ['assignment', 'review', 'observation', 'decision', 'schedule', 'reminder'];

    /**
     * Queue the notice of an event, inside the transaction of its act.
     *
     * @param int $pendingid Item announced, 0 for an event without one.
     * @param int $userid Recipient.
     * @param string $provider One of PROVIDERS.
     * @param int $actid Act announced.
     * @param string $groupkey Notices of a person with the same key go in one message.
     */
    public static function queue(int $pendingid, int $userid, string $provider, int $actid, string $groupkey = ''): void {
        global $DB;

        if (!in_array($provider, self::PROVIDERS, true) || $userid <= 0) {
            return;
        }
        $key = ['pendingid' => $pendingid, 'userid' => $userid, 'kind' => 'event', 'step' => 'act' . $actid];
        if ($DB->record_exists('local_crea_notice_log', $key)) {
            return;
        }
        $DB->insert_record('local_crea_notice_log', (object)($key + [
            'channel' => $provider,
            'actid' => $actid,
            'groupkey' => $groupkey,
            'result' => 'queued',
            'timecreated' => time(),
            'timesent' => 0,
        ]));
        $task = new \local_crea\task\send_notices();
        $task->set_next_run_time(time() + ($provider === 'observation' ? self::GROUP_WINDOW : 0));
        \core\task\manager::queue_adhoc_task($task, true);
    }

    /**
     * Send the queued notices that are due. Called by the ad hoc task after the commit, and by the hourly task
     * as a safety net.
     *
     * @param int|null $now
     * @return int Messages sent.
     */
    public static function flush(?int $now = null): int {
        return self::locked(fn() => self::do_flush($now ?? time()));
    }

    /**
     * Run a sending inside the lock of the notices: two runs at once (the ad hoc task and the hourly one, or two
     * crons) never read the same queued rows (RN-023). A run that finds the lock taken sends nothing; the other one
     * does it.
     *
     * @param callable $send
     * @return int
     */
    private static function locked(callable $send): int {
        $lock = \core\lock\lock_config::get_lock_factory('local_crea_notices')->get_lock('send', 0);
        if (!$lock) {
            return 0;
        }
        try {
            return $send();
        } finally {
            $lock->release();
        }
    }

    /**
     * Send the queued notices that are due.
     *
     * @param int $now
     * @return int Messages sent.
     */
    private static function do_flush(int $now): int {
        global $DB;

        $rows = $DB->get_records_select(
            'local_crea_notice_log',
            "result = 'queued' AND (channel <> 'observation' OR timecreated <= :limit)",
            ['limit' => $now - self::GROUP_WINDOW],
            'id ASC'
        );
        $groups = [];
        foreach ($rows as $row) {
            $key = $row->groupkey !== '' ? $row->userid . '|' . $row->groupkey : 'id' . $row->id;
            $groups[$key][] = $row;
        }
        $sent = 0;
        // The policy is asked once per project and person in each run.
        $consult = [];
        foreach ($groups as $group) {
            try {
                $sent += self::send_group($group, $now, $consult);
            } catch (\Throwable $e) {
                // One broken notice never holds the others back (S19-10).
                foreach ($group as $row) {
                    $DB->set_field('local_crea_notice_log', 'result', 'failed', ['id' => $row->id]);
                }
                debugging('local_crea notice ' . $group[0]->id . ' failed: ' . $e->getMessage(), DEBUG_DEVELOPER);
            }
        }
        $left = $DB->get_field_sql("SELECT MIN(timecreated) FROM {local_crea_notice_log} WHERE result = 'queued'");
        if ($left) {
            // Notices of observations still inside their window: come back when it ends.
            $task = new \local_crea\task\send_notices();
            $task->set_next_run_time(max($now + 60, (int)$left + self::GROUP_WINDOW));
            \core\task\manager::queue_adhoc_task($task, true);
        }
        return $sent;
    }

    /**
     * Send the reminders and escalations of today (RF-C07-003, hourly task send_reminders). Only the current
     * step of each open item is sent, once; items of a suspended or cancelled project wait (RN-013).
     *
     * @param int|null $now
     * @return int Messages sent.
     */
    public static function reminders(?int $now = null): int {
        return self::locked(fn() => self::do_reminders($now ?? time()));
    }

    /**
     * Send the reminders and escalations of today.
     *
     * @param int $now
     * @return int Messages sent.
     */
    private static function do_reminders(int $now): int {
        global $DB;

        $today = cal::day_of($now);
        $sql = "SELECT p.*
                  FROM {local_crea_pending} p
                  JOIN {local_crea_project} pr ON pr.id = p.projectid
                 WHERE p.status = 'open' AND pr.mgmtstate = 'active'
              ORDER BY p.id ASC";
        $sent = 0;
        $consult = [];
        $recordset = $DB->get_recordset_sql($sql);
        foreach ($recordset as $item) {
            $step = pending_service::current_step($item, $today);
            if (!$step) {
                continue;
            }
            $kind = in_array('supervisor', $step['funcs'], true) ? 'escalation' : 'reminder';
            // The step already sent costs one query, before resolving recipients (S19-10).
            $done = array_map('intval', $DB->get_fieldset_select(
                'local_crea_notice_log',
                'userid',
                'pendingid = :p AND kind = :k AND step = :s',
                ['p' => $item->id, 'k' => $kind, 's' => $step['step']]
            ));
            foreach (pending_service::recipients($item, $step['funcs']) as $userid) {
                if (in_array($userid, $done, true) || !pending_service::pertinent($item, $userid, $consult)) {
                    continue;
                }
                $row = (object)['pendingid' => (int)$item->id, 'userid' => $userid, 'kind' => $kind,
                    'step' => $step['step'], 'channel' => 'reminder', 'actid' => 0, 'groupkey' => '',
                    'result' => 'queued', 'timecreated' => $now, 'timesent' => 0];
                try {
                    $row->id = (int)$DB->insert_record('local_crea_notice_log', $row);
                } catch (\dml_write_exception $e) {
                    // Another run took it first: never twice (RN-023).
                    continue;
                }
                $sent += self::send_group([$row], $now, $consult);
            }
        }
        $recordset->close();
        return $sent;
    }

    /**
     * Send one message for notices of the same person and group.
     *
     * @param \stdClass[] $rows
     * @param int $now
     * @param array $consult Answers of the policy in this run, by project and person.
     * @return int 1 when a message went out.
     */
    private static function send_group(array $rows, int $now, array &$consult): int {
        global $DB;

        $valid = [];
        foreach ($rows as $row) {
            $item = $row->pendingid ? $DB->get_record('local_crea_pending', ['id' => $row->pendingid]) : null;
            $ok = $row->pendingid
                ? ($item && $item->status === 'open' && pending_service::pertinent($item, (int)$row->userid, $consult))
                : self::event_pertinent($row);
            if (
                $ok && $item && $row->kind !== 'event' && $DB->get_field(
                    'local_crea_project',
                    'mgmtstate',
                    ['id' => $item->projectid]
                ) !== 'active'
            ) {
                $ok = false;
            }
            if (!$ok) {
                $DB->update_record('local_crea_notice_log', (object)['id' => $row->id, 'result' => 'skipped', 'timesent' => $now]);
                continue;
            }
            $valid[] = [$row, $item];
        }
        if (!$valid) {
            return 0;
        }
        $user = \core_user::get_user((int)$valid[0][0]->userid);
        if (!$user || $user->deleted || $user->suspended) {
            foreach ($valid as [$row]) {
                $DB->update_record('local_crea_notice_log', (object)['id' => $row->id, 'result' => 'skipped', 'timesent' => $now]);
            }
            return 0;
        }
        $content = self::content($valid, $user);
        $message = new \core\message\message();
        $message->component = 'local_crea';
        $message->name = $valid[0][0]->channel;
        $message->userfrom = \core_user::get_noreply_user();
        $message->userto = $user;
        $message->subject = $content['subject'];
        $message->fullmessage = $content['text'];
        $message->fullmessageformat = FORMAT_PLAIN;
        $message->fullmessagehtml = '';
        $message->smallmessage = $content['subject'];
        $message->notification = 1;
        $message->contexturl = (new \moodle_url('/local/crea/pending.php'))->out(false);
        $message->contexturlname = get_string('pending_title', 'local_crea');
        $messageid = 0;
        try {
            $messageid = (int)message_send($message);
        } catch (\Throwable $e) {
            debugging('local_crea notice failed: ' . $e->getMessage(), DEBUG_DEVELOPER);
        }
        $first = true;
        foreach ($valid as [$row]) {
            $DB->update_record('local_crea_notice_log', (object)['id' => $row->id,
                'result' => $messageid ? ($first ? 'sent' : 'grouped') : 'failed',
                'messageid' => $messageid ?: null, 'timesent' => $now]);
            $first = false;
        }
        return $messageid ? 1 : 0;
    }

    /**
     * Whether an event without pending item still concerns its recipient (assignment still current).
     *
     * @param \stdClass $row
     * @return bool
     */
    private static function event_pertinent(\stdClass $row): bool {
        global $DB;

        $act = $DB->get_record('local_crea_act', ['id' => $row->actid]);
        if (!$act || $act->objecttype !== 'assignment') {
            return false;
        }
        $assignment = $DB->get_record('local_crea_assignment', ['id' => $act->objectid]);
        $now = time();
        // A current assignment and the authority to consult its project (Codex F7 H1).
        return $assignment && (int)$assignment->userid === (int)$row->userid
            && (int)$assignment->timestart <= $now
            && ((int)$assignment->timeend === 0 || (int)$assignment->timeend > $now)
            && \local_crea\local\access\access_service::can('consult', (int)$assignment->projectid, 0, (int)$row->userid);
    }

    /**
     * Subject and text of a message, in the language of the recipient.
     *
     * @param array $valid Pairs [row, item].
     * @param \stdClass $user
     * @return array subject, text.
     */
    private static function content(array $valid, \stdClass $user): array {
        global $DB;

        $sm = get_string_manager();
        $lang = $user->lang ?? null;
        [$row, $item] = $valid[0];
        if (!$item) {
            $act = $DB->get_record('local_crea_act', ['id' => $row->actid], '*', MUST_EXIST);
            $assignment = $DB->get_record('local_crea_assignment', ['id' => $act->objectid], '*', MUST_EXIST);
            $project = $DB->get_record('local_crea_project', ['id' => $assignment->projectid], '*', MUST_EXIST);
            $a = (object)['code' => $project->code, 'name' => format_string($project->title),
                'func' => $sm->get_string('func_' . $assignment->func, 'local_crea', null, $lang)];
            return ['subject' => $sm->get_string('notice_assignment', 'local_crea', $a, $lang),
                'text' => $sm->get_string('notice_assignment_text', 'local_crea', $a, $lang)];
        }
        $project = $DB->get_record('local_crea_project', ['id' => $item->projectid], '*', MUST_EXIST);
        $titles = [];
        foreach ($valid as [, $one]) {
            $detail = pending_service::detail($one);
            $titles[] = $sm->get_string(
                'pend_' . $one->action,
                'local_crea',
                (object)($detail + ['object' => $one->objectlabel]),
                $lang
            );
        }
        $a = (object)['code' => $project->code, 'name' => format_string($project->title), 'title' => $titles[0],
            'count' => count($titles), 'object' => $item->objectlabel];
        if ($row->kind === 'event') {
            $subject = count($titles) > 1 ? $sm->get_string('notice_grouped', 'local_crea', $a, $lang)
                : $sm->get_string('notice_event', 'local_crea', $a, $lang);
        } else {
            $a->step = $sm->get_string('step_' . preg_replace('/\d+$/', '', $row->step), 'local_crea', (object)[
                'n' => (int)preg_replace('/\D/', '', $row->step)], $lang);
            $subject = $sm->get_string('notice_reminder', 'local_crea', $a, $lang);
        }
        $text = implode("\n", array_map(fn($t) => '- ' . $t, $titles)) . "\n\n"
            . $sm->get_string('notice_footer', 'local_crea', null, $lang);
        return ['subject' => $subject, 'text' => $text];
    }
}

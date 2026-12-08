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
 * Inbox of pending items (RF-C07-001, RN-012, T1 «Notificaciones, calendario y tareas»).
 *
 * A pending item says that a person must act on an object and version. It is opened and closed by the act
 * that causes it, inside the same transaction ({@see pending_rules}); reading it only records the reading
 * (PA-C07-001A/B). Nothing is deleted: a replaced or withdrawn item stays «Sin efecto» with its cause.
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class pending_service {
    /** @var string[] Kinds, in the order of the filter «Tipo» of P2. */
    public const KINDS = ['decision', 'review', 'observation', 'date', 'start'];

    /** @var string[] Functions that may hold a pending item. */
    public const FUNCS = [inc::DI, inc::EXPERT, inc::SUPERVISOR, inc::LEADER];

    /** @var string Message provider of each kind (db/messages.php). */
    public const PROVIDERS = ['decision' => 'decision', 'review' => 'review', 'observation' => 'observation',
        'date' => 'schedule', 'start' => 'schedule'];

    /**
     * Open a pending item, inside the transaction of the act that causes it. An item already open for the
     * same person, action, object and version is not duplicated (RN-023): its id is returned.
     *
     * @param \stdClass $act The act (with id) that causes it.
     * @param array $data kind, action, objecttype, objectid, objectversion, objectlabel, func, responsibleid;
     *        optional duedate, severity, detail (array), url, groupkey.
     * @return int Id of the pending item, 0 when there is nobody to hold it.
     */
    public static function open(\stdClass $act, array $data): int {
        global $DB;

        $responsible = (int)($data['responsibleid'] ?? 0);
        if ($responsible <= 0 || !in_array($data['kind'], self::KINDS, true)) {
            return 0;
        }
        $key = [
            'projectid' => (int)($data['projectid'] ?? $act->projectid),
            'action' => (string)$data['action'],
            'objecttype' => (string)$data['objecttype'],
            'objectid' => (int)$data['objectid'],
            'objectversion' => (int)($data['objectversion'] ?? 0),
            'responsibleid' => $responsible,
            'status' => 'open',
        ];
        $existing = $DB->get_records('local_crea_pending', $key, 'id ASC', 'id', 0, 1);
        if ($existing) {
            return (int)reset($existing)->id;
        }
        $now = time();
        $id = (int)$DB->insert_record('local_crea_pending', (object)($key + [
            'kind' => (string)$data['kind'],
            'objectlabel' => \core_text::substr((string)($data['objectlabel'] ?? ''), 0, 255),
            'func' => (string)$data['func'],
            'actid' => (int)$act->id,
            'creatorid' => (int)$act->userid,
            'duedate' => (int)($data['duedate'] ?? 0),
            'severity' => (string)($data['severity'] ?? ''),
            'detail' => json_encode($data['detail'] ?? [], JSON_UNESCAPED_UNICODE),
            'url' => (string)($data['url'] ?? ''),
            'timeread' => 0,
            'timeresolved' => 0,
            'timecreated' => $now,
            'timemodified' => $now,
        ]));
        if ($responsible !== (int)$act->userid) {
            // Nobody is told about their own act (C07, T1).
            notice_service::queue(
                $id,
                $responsible,
                self::PROVIDERS[$data['kind']],
                (int)$act->id,
                (string)($data['groupkey'] ?? '')
            );
        }
        return $id;
    }

    /**
     * Close the open items that match, inside the transaction of the act that closes them.
     *
     * @param \stdClass $act The act that resolves or voids them.
     * @param array $where Conditions on local_crea_pending (projectid is always added).
     * @param string $status resolved or void.
     * @param string $cause acted, superseded, cancelled, unassigned, withdrawn, decided...
     * @param int|null $replacedby Item that replaces them.
     * @return int[] Ids closed.
     */
    public static function close(\stdClass $act, array $where, string $status, string $cause, ?int $replacedby = null): array {
        global $DB;

        $where['projectid'] = (int)($where['projectid'] ?? $act->projectid);
        $where['status'] = 'open';
        $ids = array_map('intval', array_keys($DB->get_records('local_crea_pending', $where, 'id ASC', 'id')));
        $now = time();
        foreach ($ids as $id) {
            if ($replacedby === $id) {
                continue;
            }
            $DB->update_record('local_crea_pending', (object)[
                'id' => $id,
                'status' => $status,
                'closecause' => $cause,
                'resolvedby' => (int)$act->userid,
                'resolvedact' => (int)$act->id,
                'replacedby' => $replacedby,
                'timeresolved' => $now,
                'timemodified' => $now,
            ]);
        }
        return $ids;
    }

    /**
     * Move the open items of a person in a function to whoever takes the function, or void them (RN-007, P2
     * «Reasignar o designar»). The items keep their object, version and history.
     *
     * @param \stdClass $act The act of the reassignment.
     * @param int $from Outgoing person.
     * @param string $func Function reassigned.
     * @param int $to Incoming person, 0 when the function ends.
     * @param bool $transfer Whether the items move.
     * @return int Items moved or voided.
     */
    public static function reassign(\stdClass $act, int $from, string $func, int $to, bool $transfer): int {
        global $DB;

        $items = $DB->get_records('local_crea_pending', ['projectid' => (int)$act->projectid, 'responsibleid' => $from,
            'func' => $func, 'status' => 'open'], 'id ASC');
        foreach ($items as $item) {
            if ($transfer && $to > 0) {
                $copy = clone $item;
                unset($copy->id);
                $copy->responsibleid = $to;
                $copy->actid = (int)$act->id;
                $copy->timeread = 0;
                $copy->timecreated = time();
                $copy->timemodified = time();
                $new = (int)$DB->insert_record('local_crea_pending', $copy);
                self::close($act, ['id' => (int)$item->id], 'void', 'transferred', $new);
                if ($to !== (int)$act->userid) {
                    notice_service::queue($new, $to, self::PROVIDERS[$item->kind], (int)$act->id, '');
                }
            } else {
                self::close($act, ['id' => (int)$item->id], 'void', 'unassigned');
            }
        }
        return count($items);
    }

    /**
     * Record that the person read the notice. It never resolves the item (PA-C07-001A/B).
     *
     * @param int $id
     * @param int $userid
     * @return \stdClass The item.
     */
    public static function mark_read(int $id, int $userid): \stdClass {
        global $DB;

        $item = self::get($id, $userid);
        if ((int)$item->timeread === 0) {
            $item->timeread = time();
            $DB->set_field('local_crea_pending', 'timeread', $item->timeread, ['id' => $item->id]);
        }
        return $item;
    }

    /**
     * An item of a person: nobody reads the items of another (RN-008).
     *
     * @param int $id
     * @param int $userid
     * @return \stdClass
     * @throws \local_crea\local\access\access_denied
     */
    public static function get(int $id, int $userid): \stdClass {
        global $DB;

        $item = $DB->get_record('local_crea_pending', ['id' => $id]);
        if (!$item || (int)$item->responsibleid !== $userid || !self::consultable([(int)$item->projectid], $userid)) {
            throw new \local_crea\local\access\access_denied();
        }
        return $item;
    }

    /**
     * Projects among the given ones that the person may still consult (RN-008, Codex F7 H2): keeping an item of
     * the inbox (DT-6) gives no access to the current data of a project whose authority ended.
     *
     * @param int[] $projectids
     * @param int $userid
     * @return int[] The consultable ones.
     */
    public static function consultable(array $projectids, int $userid): array {
        return array_keys(array_filter(\local_crea\local\access\access_service::can_many('consult', $projectids, $userid)));
    }

    /**
     * Number of items of a person in projects that the person may consult.
     *
     * @param int $userid
     * @param string $where Extra condition on the item.
     * @param array $params
     * @return int
     */
    private static function count_visible(int $userid, string $where, array $params = []): int {
        global $DB;

        $rows = $DB->get_records_sql_menu(
            "SELECT projectid, COUNT(1) FROM {local_crea_pending}
              WHERE responsibleid = :userid AND $where
           GROUP BY projectid",
            ['userid' => $userid] + $params
        );
        $total = 0;
        foreach (self::consultable(array_keys($rows), $userid) as $projectid) {
            $total += (int)$rows[$projectid];
        }
        return $total;
    }

    /**
     * Number of resolved or void items of a person, in projects the person may consult.
     *
     * @param int $userid
     * @return int
     */
    public static function closed_count(int $userid): int {
        return self::count_visible($userid, "status <> 'open'");
    }

    /**
     * Items of a person, newest first.
     *
     * @param int $userid
     * @param bool $open true: open (por atender); false: resolved or void.
     * @param int $limit Most recent items to read, 0 for all.
     * @return \stdClass[]
     */
    public static function for_user(int $userid, bool $open, int $limit = 0): array {
        global $DB;

        $select = 'responsibleid = :userid AND ' . ($open ? "status = 'open'" : "status <> 'open'");
        $params = ['userid' => $userid];
        // Only projects that the person may still consult (Codex F7 H2), filtered in SQL so the limit holds.
        $projects = $DB->get_fieldset_sql(
            "SELECT DISTINCT projectid FROM {local_crea_pending} WHERE $select ORDER BY projectid",
            $params
        );
        $visible = self::consultable(array_map('intval', $projects), $userid);
        if (!$visible) {
            return [];
        }
        [$insql, $inparams] = $DB->get_in_or_equal($visible, SQL_PARAMS_NAMED, 'pj');
        return array_values($DB->get_records_select(
            'local_crea_pending',
            "$select AND projectid $insql",
            $params + $inparams,
            $open ? 'timecreated DESC, id DESC' : 'timeresolved DESC, id DESC',
            '*',
            0,
            $limit
        ));
    }

    /**
     * Open and unread items of a person (badge of the navigation).
     *
     * @param int $userid
     * @return int
     */
    public static function unread(int $userid): int {
        global $DB;

        return self::count_visible($userid, "status = 'open' AND timeread = 0");
    }

    /**
     * Whether the reminders of an item are paused: its project is suspended (RN-013).
     *
     * @param \stdClass $item
     * @return bool
     */
    public static function paused(\stdClass $item): bool {
        global $DB;

        return $DB->get_field('local_crea_project', 'mgmtstate', ['id' => $item->projectid]) === 'suspended';
    }

    /**
     * Steps of the follow-up of an item (RN-022, C07 «Seguimiento temporal»), computed with the published
     * calendar of today: changing the calendar recalculates the future notices and moves no date (RN-021).
     *
     * @param \stdClass $item
     * @param int $count Steps after the due day to list.
     * @return array[] step, day (YYYYMMDD), funcs (responsible, di, supervisor, requester).
     */
    public static function steps(\stdClass $item, int $count = 4): array {
        $cfg = self::settings();
        if ((int)$item->duedate === 0) {
            // Without a date it never falls due: once, the DI and the requester agree a date (RF-C07-003).
            return [['step' => 'nodate', 'day' => cal::add_working_days(
                cal::day_of((int)$item->timecreated),
                $cfg['nodate']
            ), 'funcs' => ['di', 'requester']]];
        }
        $due = cal::day_of((int)$item->duedate);
        $steps = [];
        if ($cfg['before'] > 0) {
            $steps[] = ['step' => 'before', 'day' => cal::add_working_days($due, -$cfg['before']), 'funcs' => ['responsible']];
        }
        $steps[] = ['step' => 'due', 'day' => $due, 'funcs' => ['responsible']];
        if ($item->severity === 'recommendation') {
            // A recommendation never escalates by default (RF-C07-001).
            return $steps;
        }
        $steps[] = ['step' => 'plus' . $cfg['plus1'], 'day' => cal::add_working_days($due, $cfg['plus1']),
            'funcs' => ['responsible', 'di']];
        $n = $cfg['plus3'];
        for ($i = 0; $i < $count - 1; $i++) {
            $steps[] = ['step' => 'plus' . $n, 'day' => cal::add_working_days($due, $n),
                'funcs' => ['responsible', 'di', 'supervisor']];
            $n += $cfg['repeat'];
        }
        return $steps;
    }

    /**
     * The step that is current on a day: the last one whose day has come. Only that one is ever sent, so a
     * pause or a stopped cron never produces a flood of late reminders (PA-C07-003B).
     *
     * @param \stdClass $item
     * @param int $today YYYYMMDD.
     * @return array|null
     */
    public static function current_step(\stdClass $item, int $today): ?array {
        $cfg = self::settings();
        $current = null;
        $steps = self::steps($item, 2);
        foreach ($steps as $step) {
            if ($step['day'] <= $today) {
                $current = $step;
            }
        }
        if ($current && (int)$item->duedate > 0 && $item->severity !== 'recommendation' && $current === end($steps)) {
            // Every three working days after the +3 while it stays open and overdue.
            $n = $cfg['plus3'];
            while (cal::add_working_days(cal::day_of((int)$item->duedate), $n + $cfg['repeat']) <= $today) {
                $n += $cfg['repeat'];
            }
            $current = ['step' => 'plus' . $n, 'day' => cal::add_working_days(cal::day_of((int)$item->duedate), $n),
                'funcs' => ['responsible', 'di', 'supervisor']];
        }
        return $current;
    }

    /**
     * People that a step reaches, without repeating anybody (C07: «deduplicar si coinciden»). The DI and the
     * supervisor are the current holders; when the responsible is the supervisor or the leader, the step
     * reaches them and the DI, never anybody outside the four functions.
     *
     * @param \stdClass $item
     * @param string[] $funcs
     * @return int[]
     */
    public static function recipients(\stdClass $item, array $funcs): array {
        $out = [];
        foreach ($funcs as $func) {
            switch ($func) {
                case 'responsible':
                    $out[] = (int)$item->responsibleid;
                    break;
                case 'requester':
                    $out[] = (int)$item->creatorid;
                    break;
                case 'di':
                case 'supervisor':
                    if ($func === 'supervisor' && in_array($item->func, [inc::SUPERVISOR, inc::LEADER], true)) {
                        break;
                    }
                    $holder = self::holder((int)$item->projectid, $func === 'di' ? inc::DI : inc::SUPERVISOR);
                    if ($holder) {
                        $out[] = $holder;
                    }
                    break;
            }
        }
        return array_values(array_unique(array_filter($out)));
    }

    /**
     * Current holder of a function in a project.
     *
     * @param int $projectid
     * @param string $func
     * @return int|null
     */
    public static function holder(int $projectid, string $func): ?int {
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
     * Whether a person still holds the function of an item: an outgoing person receives nothing more
     * (PA-C07-002B). A leader holds it while enabled as leader of the scope.
     *
     * @param \stdClass $item
     * @param int $userid
     * @param array|null $consult Answers of the policy already asked in the same sending run, by project and person.
     * @return bool
     */
    public static function pertinent(\stdClass $item, int $userid, ?array &$consult = null): bool {
        global $DB;

        // Holding the function is not enough: the person must still be able to consult the project (an
        // assignment whose enablement was revoked, or a person without local/crea:view, receives nothing;
        // Codex F7 H1, RN-007, RN-008).
        $key = (int)$item->projectid . ':' . $userid;
        if ($consult === null || !isset($consult[$key])) {
            $can = \local_crea\local\access\access_service::can('consult', (int)$item->projectid, 0, $userid);
            if ($consult !== null) {
                $consult[$key] = $can;
            }
        }
        if (!($consult[$key] ?? $can)) {
            return false;
        }

        $leader = function () use ($DB, $item, $userid): bool {
            $scopeid = (int)$DB->get_field('local_crea_project', 'scopeid', ['id' => $item->projectid]);
            return (bool)\local_crea\local\access\access_service::current_enablement($scopeid, $userid, [inc::LEADER]);
        };
        $projectid = (int)$item->projectid;
        if ($userid === (int)$item->responsibleid) {
            // The responsible still holds the very function of the item; another function in the project is not
            // enough (an expert who is also supervisor stops receiving disciplinary notices with the first).
            if ($item->func === inc::LEADER) {
                return $leader();
            }
            foreach (\local_crea\local\access\access_service::current_assignments($projectid, $userid) as $assignment) {
                if ($assignment->func === $item->func) {
                    return true;
                }
            }
            return false;
        }
        if (in_array($userid, [self::holder($projectid, inc::DI), self::holder($projectid, inc::SUPERVISOR)], true)) {
            return true;
        }
        // The requester of an item without date may be a leader of the scope (RF-C07-003).
        return $userid === (int)$item->creatorid && ($leader()
            || \local_crea\local\access\access_service::current_assignments($projectid, $userid));
    }

    /**
     * Values of RN-022 (configurable, T1 «configure»).
     *
     * @return array before, plus1, plus3, repeat, nodate (working days).
     */
    public static function settings(): array {
        $out = [];
        foreach (['before' => 1, 'plus1' => 1, 'plus3' => 3, 'repeat' => 3, 'nodate' => 3] as $name => $default) {
            $value = get_config('local_crea', 'reminder_' . $name);
            $out[$name] = ($value === false || $value === '' || (int)$value < 0) ? $default : (int)$value;
        }
        $out['plus1'] = max(1, $out['plus1']);
        $out['plus3'] = max($out['plus1'] + 1, $out['plus3']);
        $out['repeat'] = max(1, $out['repeat']);
        $out['nodate'] = max(1, $out['nodate']);
        return $out;
    }

    /**
     * Decoded detail of an item.
     *
     * @param \stdClass $item
     * @return array
     */
    public static function detail(\stdClass $item): array {
        return json_decode((string)$item->detail, true) ?: [];
    }

    /**
     * Title of an item in the language of the reader.
     *
     * @param \stdClass $item
     * @return string
     */
    public static function title(\stdClass $item): string {
        $detail = self::detail($item);
        $a = (object)($detail + ['object' => $item->objectlabel]);
        return get_string('pend_' . $item->action, 'local_crea', $a);
    }
}

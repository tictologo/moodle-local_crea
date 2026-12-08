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

use local_crea\local\calendar\calendar_service as cal;
use local_crea\local\inbox\pending_service;

/**
 * «Pendientes y avisos» (UI-C07-001, prototype P2): what waits for an act of the person.
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class pending_view implements \renderable, \templatable {
    /** @var int Person. */
    private int $userid;

    /** @var int Resolved or void items read for the second segment. */
    public const CLOSED_LIMIT = 100;

    /** @var string[] Full names already read, by user id. */
    private array $names = [];

    /** @var \stdClass[] Acts that created the listed items, by id. */
    private array $acts = [];

    /** @var array seg, fp, fk, fr, follow. */
    private array $params;

    /**
     * Constructor.
     *
     * @param int $userid
     * @param array $params seg (open or closed), fp (project), fk (kind), fr ('', u, r), follow (item id).
     */
    public function __construct(int $userid, array $params) {
        $this->userid = $userid;
        $this->params = $params + ['seg' => 'open', 'fp' => 0, 'fk' => '', 'fr' => '', 'follow' => 0];
        if (!in_array($this->params['seg'], ['open', 'closed'], true)) {
            $this->params['seg'] = 'open';
        }
    }

    /**
     * URL of the page with the current filters.
     *
     * @param array $extra
     * @return \moodle_url
     */
    public function url(array $extra = []): \moodle_url {
        $params = array_filter([
            'seg' => $this->params['seg'] === 'open' ? '' : $this->params['seg'],
            'fp' => (int)$this->params['fp'] ?: '',
            'fk' => $this->params['fk'],
            'fr' => $this->params['fr'],
        ]);
        return new \moodle_url('/local/crea/pending.php', array_merge($params, $extra));
    }

    /**
     * Context of local_crea/pending_page.
     *
     * @param \renderer_base $output
     * @return array
     */
    public function export_for_template(\renderer_base $output): array {
        global $DB;

        $open = pending_service::for_user($this->userid, true);
        // Nothing is deleted (DT-6): the closed ones are read up to the latest CLOSED_LIMIT (S19-10).
        $closed = pending_service::for_user($this->userid, false, self::CLOSED_LIMIT);
        $closedcount = $DB->count_records_select(
            'local_crea_pending',
            "responsibleid = :u AND status <> 'open'",
            ['u' => $this->userid]
        );
        $all = array_merge($open, $closed);
        $current = $this->params['seg'] === 'open' ? $open : $closed;
        $fp = (int)$this->params['fp'];
        $list = array_values(array_filter($current, fn($i) => (!$fp || (int)$i->projectid === $fp)
            && (!$this->params['fk'] || $i->kind === $this->params['fk'])
            && (!$this->params['fr'] || ($this->params['fr'] === 'u' ? !(int)$i->timeread : (bool)(int)$i->timeread))));
        $projectids = array_values(array_unique(array_map(fn($i) => (int)$i->projectid, $all)));
        $projects = $projectids ? $DB->get_records_list(
            'local_crea_project',
            'id',
            $projectids,
            'code ASC',
            'id, code, title, mgmtstate'
        ) : [];

        $segs = [];
        foreach (['open' => $open, 'closed' => $closed] as $key => $items) {
            $segs[] = ['url' => (new \moodle_url('/local/crea/pending.php', $key === 'open' ? [] : ['seg' => $key]))->out(false),
                'label' => get_string('pending_seg_' . $key, 'local_crea', $key === 'open' ? count($items) : $closedcount),
                'current' => $this->params['seg'] === $key];
        }
        $fproj = [['value' => 0, 'label' => get_string('pending_all', 'local_crea'), 'selected' => !$this->params['fp']]];
        foreach ($projects as $p) {
            $fproj[] = ['value' => (int)$p->id, 'label' => $p->code . ' · ' . format_string($p->title),
                'selected' => (int)$this->params['fp'] === (int)$p->id];
        }
        $fkind = [['value' => '', 'label' => get_string('pending_all', 'local_crea'), 'selected' => !$this->params['fk']]];
        foreach (pending_service::KINDS as $kind) {
            $fkind[] = ['value' => $kind, 'label' => get_string('pend_k_' . $kind, 'local_crea'),
                'selected' => $this->params['fk'] === $kind];
        }
        $fread = [];
        foreach (['' => 'pending_read_all', 'u' => 'pending_read_u', 'r' => 'pending_read_r'] as $value => $label) {
            $fread[] = ['value' => $value, 'label' => get_string($label, 'local_crea'),
                'selected' => $this->params['fr'] === $value];
        }
        // The acts that created the listed items, in one query (volume, S20-4).
        $actids = array_values(array_unique(array_filter(array_map(fn($i) => (int)$i->actid, $list))));
        $fields = 'id, func, userid, objecttype, objectversion';
        $this->acts = $actids ? $DB->get_records_list('local_crea_act', 'id', $actids, '', $fields) : [];
        $items = [];
        foreach ($list as $item) {
            $items[] = $this->item($item, $projects[$item->projectid] ?? null);
        }
        $follow = null;
        if ($this->params['follow']) {
            foreach ($all as $item) {
                if ((int)$item->id === (int)$this->params['follow']) {
                    $follow = $this->followup($item, $projects[$item->projectid] ?? null);
                }
            }
        }
        return [
            'segs' => $segs,
            'seg' => $this->params['seg'],
            'action' => (new \moodle_url('/local/crea/pending.php'))->out(false),
            'fproj' => $fproj,
            'fkind' => $fkind,
            'fread' => $fread,
            'shown' => get_string('pending_shown', 'local_crea', (object)['n' => count($items), 'of' => count($current)]),
            'hasitems' => (bool)$items,
            'items' => $items,
            'emptytitle' => get_string($all ? 'pending_nomatch' : 'pending_empty', 'local_crea'),
            'emptytext' => get_string($all ? 'pending_nomatch_text' : 'pending_empty_text', 'local_crea'),
            'prefs' => (new \moodle_url('/message/notificationpreferences.php'))->out(false),
            'follow' => $follow,
            'sesskey' => sesskey(),
        ];
    }

    /**
     * Context of one item (P2 pending_item).
     *
     * @param \stdClass $item
     * @param \stdClass|null $project
     * @return array
     */
    private function item(\stdClass $item, ?\stdClass $project): array {
        $open = $item->status === 'open';
        $paused = $open && $project && $project->mgmtstate === 'suspended';
        $tags = [['cls' => $item->kind === 'decision' ? 'local-crea-pill-teal' : '',
            'text' => get_string('pend_k_' . $item->kind, 'local_crea')]];
        if ($item->severity) {
            $tags[] = ['cls' => $item->severity === 'blocking' ? 'local-crea-pill-red' : '',
                'text' => get_string('obs_sev_' . $item->severity, 'local_crea')];
        }
        if ($paused) {
            $tags[] = ['cls' => 'local-crea-pill-amber', 'text' => get_string('pending_paused', 'local_crea')];
        } else if ($item->status === 'void') {
            $tags[] = ['cls' => '', 'text' => get_string('pending_void', 'local_crea')];
        } else if ($item->status === 'resolved') {
            $tags[] = ['cls' => 'local-crea-pill-green', 'text' => get_string('pending_resolved', 'local_crea')];
        }
        $today = cal::today();
        $duepill = null;
        if ($open && (int)$item->duedate) {
            $due = cal::day_of((int)$item->duedate);
            if (!cal::is_working_day($due)) {
                $duepill = ['cls' => 'local-crea-pill-amber', 'text' => get_string('pending_nonworking', 'local_crea')];
            } else if ($due < $today) {
                $duepill = ['cls' => 'local-crea-pill-red', 'text' => get_string('pending_overdue', 'local_crea')];
            } else if ($due === $today) {
                $duepill = ['cls' => 'local-crea-pill-amber', 'text' => get_string('pending_duetoday', 'local_crea')];
            }
        }
        $actions = [['primary' => $item->status !== 'void', 'url' => (new \moodle_url(
            '/local/crea/pending.php',
            ['go' => $item->id, 'sesskey' => sesskey()]
        ))->out(false),
            'label' => get_string(
                $open ? 'pending_go' : ($item->status === 'void' ? 'pending_go_void' : 'pending_go_done'),
                'local_crea'
            )]];
        if ($open) {
            $actions[] = ['primary' => false, 'url' => $this->url(['follow' => $item->id])->out(false) . '#local-crea-follow',
                'label' => get_string('pending_follow', 'local_crea')];
        }
        $confirm = $open && !$paused && in_array($item->action, ['confirm_general', 'confirm_operational'], true)
            ? (int)$item->objectid : 0;
        return [
            'id' => (int)$item->id,
            'confirm' => $confirm,
            'unread' => $open && !(int)$item->timeread,
            'canread' => $open && !(int)$item->timeread,
            'tags' => $tags,
            'title' => pending_service::title($item),
            'code' => $project ? $project->code : '',
            'pname' => $project ? format_string($project->title) : '',
            'object' => $item->objectlabel,
            'resp' => $this->person((int)$item->responsibleid, $item->func),
            'created' => $this->date((int)$item->timecreated) . ' · ' . $this->creator($item),
            'due' => (int)$item->duedate ? $this->date((int)$item->duedate) : get_string('pending_nodate', 'local_crea'),
            'duepill' => $duepill,
            'readon' => $open && (int)$item->timeread ? get_string(
                'pending_readon',
                'local_crea',
                $this->date((int)$item->timeread)
            ) : '',
            'why' => $this->why($item),
            'esc' => $open && !$paused ? $this->escalation($item) : '',
            'closed' => $paused ? get_string('pending_pausedtext', 'local_crea') : ($open ? '' : $this->closed($item)),
            'actions' => $actions,
            'channel' => get_string('pending_channel_' . pending_service::PROVIDERS[$item->kind], 'local_crea'),
        ];
    }

    /**
     * Why the item exists, when the kind needs it said (P2 «why»).
     *
     * @param \stdClass $item
     * @return string
     */
    private function why(\stdClass $item): string {
        $detail = pending_service::detail($item);
        switch ($item->action) {
            case 'confirm_general':
            case 'confirm_operational':
                return get_string('pending_why_date', 'local_crea', (object)$detail);
            case 'attend_return':
                return get_string('pending_why_return', 'local_crea');
            case 'verify_obs':
                return get_string('pending_why_verify', 'local_crea');
        }
        return $item->severity === 'recommendation' ? get_string('pending_why_recommendation', 'local_crea') : '';
    }

    /**
     * Situation of the follow-up of an open item (P2 escText).
     *
     * @param \stdClass $item
     * @return string
     */
    private function escalation(\stdClass $item): string {
        if (!(int)$item->duedate) {
            return '';
        }
        $today = cal::today();
        $due = cal::day_of((int)$item->duedate);
        if ($due === $today) {
            return get_string('pending_esc_today', 'local_crea');
        }
        if ($due > $today || $item->severity === 'recommendation') {
            return '';
        }
        $n = 0;
        $day = $due;
        while ($day < $today) {
            $day = cal::add_working_days($day, 1);
            if ($day <= $today) {
                $n++;
            }
        }
        $cfg = pending_service::settings();
        return get_string($n >= $cfg['plus3'] ? 'pending_esc_late3' : 'pending_esc_late1', 'local_crea', $n);
    }

    /**
     * How an item closed.
     *
     * @param \stdClass $item
     * @return string
     */
    private function closed(\stdClass $item): string {
        $a = (object)['date' => $this->date((int)$item->timeresolved),
            'who' => $item->resolvedby ? $this->person((int)$item->resolvedby, '') : ''];
        $cause = in_array($item->closecause, ['acted', 'carried', 'decided', 'superseded', 'cancelled', 'unassigned',
            'transferred', 'withdrawn'], true) ? $item->closecause : 'acted';
        return get_string(($item->status === 'void' ? 'pending_void_' : 'pending_done_') . $cause, 'local_crea', $a);
    }

    /**
     * Follow-up of an item (P2 «Recordatorios y escalamiento»).
     *
     * @param \stdClass $item
     * @param \stdClass|null $project
     * @return array
     */
    private function followup(\stdClass $item, ?\stdClass $project): array {
        global $DB;

        $today = cal::today();
        $open = $item->status === 'open';
        $sent = [];
        foreach ($DB->get_records('local_crea_notice_log', ['pendingid' => $item->id], 'id ASC') as $log) {
            if (in_array($log->result, ['sent', 'grouped'], true)) {
                $sent[$log->step] = true;
            }
        }
        $rows = [];
        $steps = pending_service::steps($item);
        $sup = array_values(array_filter($steps, fn($st) => in_array('supervisor', $st['funcs'], true)));
        $firstsup = $sup[0] ?? null;
        $previous = null;
        foreach ($steps as $step) {
            if ($previous !== null && (int)$item->duedate) {
                // Days that do not count between two steps (P2).
                $day = $previous;
                while (true) {
                    $day = (int)(new \DateTimeImmutable('@' . cal::timestamp_of($day)))
                        ->setTimezone(new \DateTimeZone(cal::TIMEZONE))->modify('+1 day')->format('Ymd');
                    if ($day >= $step['day']) {
                        break;
                    }
                    $why = cal::non_working($day);
                    if ($why && $why !== 'weekend') {
                        $rows[] = ['date' => $this->day($day), 'step' => get_string('cal_kind_' . $why, 'local_crea'),
                            'to' => get_string('follow_notcounted', 'local_crea'), 'state' => get_string(
                                'follow_none',
                                'local_crea'
                            ), 'cls' => ''];
                    }
                }
            }
            $previous = $step['day'];
            $people = pending_service::recipients($item, $step['funcs']);
            $names = array_map(fn($u) => $this->name($u), $people);
            if (!$open && $step['day'] > $today) {
                [$state, $cls] = ['follow_cancelled', 'local-crea-pill-red'];
            } else if (!empty($sent[$step['step']])) {
                [$state, $cls] = ['follow_sent', 'local-crea-pill-green'];
            } else if ($step['day'] === $today) {
                [$state, $cls] = ['follow_today', 'local-crea-pill-amber'];
            } else if ($step['day'] < $today) {
                [$state, $cls] = ['follow_notsent', ''];
            } else {
                [$state, $cls] = ['follow_scheduled', ''];
            }
            $label = preg_replace('/\d+$/', '', $step['step']);
            $rows[] = ['date' => $this->day($step['day']), 'step' => get_string(
                'step_' . $label,
                'local_crea',
                (object)['n' => (int)preg_replace('/\D/', '', $step['step'])]
            ) . (in_array('supervisor', $step['funcs'], true)
                && $label === 'plus' && $step === $firstsup ? ' · ' . get_string('follow_addsup', 'local_crea') : ''),
                'to' => implode(', ', $names), 'dedup' => count($names) < count($step['funcs'])
                && count($step['funcs']) > 1 && $step['step'] !== 'nodate' ? get_string('follow_dedup', 'local_crea') : '',
                'state' => get_string($state, 'local_crea'), 'cls' => $cls];
        }
        $paused = $open && $project && $project->mgmtstate === 'suspended';
        $alerts = [];
        if (!$open) {
            $alerts[] = ['tone' => 'success', 'text' => get_string('follow_closed', 'local_crea')];
        } else if ($paused) {
            $alerts[] = ['tone' => 'warning', 'text' => get_string('pending_pausedtext', 'local_crea')];
        }
        return [
            'title' => pending_service::title($item),
            'sub' => ($project ? $project->code . ' · ' . format_string($project->title) . ' · ' : '') . $item->objectlabel,
            'alerts' => $alerts,
            'intro' => (int)$item->duedate ? get_string('follow_intro', 'local_crea', (object)['date' =>
                $this->date((int)$item->duedate), 'version' => cal::version()]) : get_string('follow_intro_nodate', 'local_crea'),
            'rows' => $rows,
            'close' => $this->url()->out(false),
        ];
    }

    /**
     * «Nombre · función».
     *
     * @param int $userid
     * @param string $func
     * @return string
     */
    private function person(int $userid, string $func): string {
        return $this->name($userid) . ($func ? ' · ' . get_string('func_' . $func, 'local_crea') : '');
    }

    /**
     * Full name of a person.
     *
     * @param int $userid
     * @return string
     */
    private function name(int $userid): string {
        if (!array_key_exists($userid, $this->names)) {
            $user = $userid ? \core_user::get_user($userid) : null;
            $this->names[$userid] = $user ? fullname($user) : '';
        }
        return $this->names[$userid];
    }

    /**
     * Who or what created an item.
     *
     * @param \stdClass $item
     * @return string
     */
    private function creator(\stdClass $item): string {
        global $DB;

        $act = !(int)$item->actid ? null : ($this->acts[(int)$item->actid]
            ?? $DB->get_record('local_crea_act', ['id' => $item->actid], 'id, func, userid, objecttype, objectversion'));
        if ($act && $act->objecttype === 'calendar') {
            return get_string('pending_from_calendar', 'local_crea', (int)$act->objectversion);
        }
        return $act ? $this->person((int)$act->userid, (string)$act->func) : '';
    }

    /**
     * Date of a timestamp in Bogotá.
     *
     * @param int $time
     * @return string
     */
    private function date(int $time): string {
        return userdate($time, get_string('strftimedaydate', 'langconfig'), cal::TIMEZONE);
    }

    /**
     * Date of a day YYYYMMDD.
     *
     * @param int $day
     * @return string
     */
    private function day(int $day): string {
        return $this->date(cal::timestamp_of($day));
    }
}

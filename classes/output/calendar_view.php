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
use local_crea\local\calendar\calendar_service as cal;

/**
 * «Calendario institucional» (UI-C07-002, prototype P2 calendar_page): working days of America/Bogota,
 * holidays and closures published by the leader, the dates that fall on them and the versions. It reads
 * local_crea_commitment and local_crea_holiday; it writes no event in the calendar of Moodle (T1).
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class calendar_view implements \renderable, \templatable {
    /** @var int Person. */
    private int $userid;

    /** @var int Scope whose leader acts, 0 for a reader. */
    private int $scopeid;

    /** @var int First day of the first month shown (YYYYMM01). */
    private int $month;

    /** @var int[]|null Projects the person may consult, read once per view. */
    private ?array $visible = null;

    /**
     * Constructor.
     *
     * @param int $userid
     * @param int $scopeid Scope led by the person, 0 when the person only reads.
     * @param int $month YYYYMM of the first month, 0 for the current one.
     */
    public function __construct(int $userid, int $scopeid, int $month = 0) {
        $this->userid = $userid;
        $this->scopeid = $scopeid;
        $today = cal::today();
        $this->month = $month > 200001 && $month < 210012 && $month % 100 >= 1 && $month % 100 <= 12
            ? $month * 100 + 1 : intdiv($today, 100) * 100 + 1;
    }

    /**
     * Context of local_crea/calendar_page.
     *
     * @param \renderer_base $output
     * @return array
     */
    public function export_for_template(\renderer_base $output): array {
        global $DB;

        $today = cal::today();
        $first = $this->month;
        $second = (int)$this->date($first)->modify('+1 month')->format('Ymd');
        $end = (int)$this->date($second)->modify('last day of this month')->format('Ymd');
        // One reading for the two months and the warnings of the next year (Codex F7 H7, S20-4).
        $yearend = (int)$this->date($today)->modify('+1 year')->format('Ymd');
        $all = $this->dated(min($first, $today), max($end, $yearend));
        $dated = array_values(array_filter($all, fn($r) => $r['day'] >= $first && $r['day'] <= $end));
        $byday = [];
        foreach ($dated as $row) {
            $byday[$row['day']][] = $row;
        }
        $drafts = [];
        foreach (cal::drafts() as $draft) {
            $drafts[(int)$draft->day] = $draft;
        }
        $months = [];
        foreach ([$first, $second] as $start) {
            $months[] = $this->month_context($start, $today, $byday, $drafts);
        }
        $agenda = [];
        foreach ($dated as $row) {
            $why = cal::non_working($row['day']);
            $agenda[] = ['date' => $this->label($row['day']), 'what' => $row['what'], 'code' => $row['code'],
                'who' => $row['who'], 'nonworking' => $why ? get_string('cal_kind_' . $why, 'local_crea') : ''];
        }
        $warned = [];
        foreach ($all as $row) {
            if ($row['day'] >= $today && $row['day'] <= $yearend && $row['kind'] !== 'decision' && cal::non_working($row['day'])) {
                $warned[] = $row;
            }
        }
        // Authority to act is asked only for the dates that need it, in one reading per action.
        $canact = [];
        foreach (['operational' => 'operational_date', 'general' => 'authorize_general_date'] as $kind => $action) {
            $pids = array_map(fn($r) => $r['projectid'], array_filter($warned, fn($r) => $r['kind'] === $kind));
            $canact[$kind] = access_service::can_many($action, $pids, $this->userid);
        }
        $warns = [];
        foreach ($warned as $row) {
            $why = cal::non_working($row['day']);
            $row['canact'] = $canact[$row['kind']][$row['projectid']] ?? false;
            $warns[] = [
                'title' => get_string('cal_warn_title', 'local_crea', (object)['code' => $row['code'],
                    'date' => $this->label($row['day']), 'why' => get_string('cal_kind_' . $why, 'local_crea')]),
                'text' => get_string('cal_warn_text', 'local_crea', (object)['what' => $row['what'], 'who' => $row['who']]),
                'canact' => $row['canact'], 'commitmentid' => $row['commitmentid'],
            ];
        }
        $days = [];
        $records = $DB->get_records_select(
            'local_crea_holiday',
            "status IN ('published', 'draft') AND day >= :from",
            ['from' => (int)$this->date($today)->modify('-1 month')->format('Ymd')],
            'day ASC'
        );
        $published = $this->versions_of(array_keys($records));
        $users = $this->users(array_map(fn($r) => (int)$r->publishedby, $records));
        foreach ($records as $record) {
            $user = $users[(int)$record->publishedby] ?? null;
            $v = $published[(int)$record->id] ?? 0;
            $days[] = ['date' => $this->label((int)$record->day), 'draft' => $record->status === 'draft',
                'type' => get_string('cal_kind_' . $record->kind, 'local_crea'), 'why' => format_string($record->description),
                'by' => $user ? fullname($user) : '',
                'version' => $v ? get_string('cal_version', 'local_crea', $v) : get_string('cal_draft', 'local_crea'),
                'discard' => $record->status === 'draft' && $this->scopeid ? (int)$record->day : 0];
        }
        $version = cal::version();
        $last = $DB->get_records_select(
            'local_crea_act',
            "objecttype = 'calendar'",
            null,
            'id DESC',
            'id, userid, timecreated',
            0,
            1
        );
        $last = $last ? reset($last) : null;
        $lastuser = $last ? \core_user::get_user((int)$last->userid) : null;
        return [
            'canedit' => $this->scopeid > 0,
            'scopeid' => $this->scopeid,
            'version' => $version,
            'published' => $last ? get_string('cal_published_line', 'local_crea', (object)['v' => $version,
                'at' => userdate((int)$last->timecreated, get_string('strftimedatetimeshort', 'langconfig'), cal::TIMEZONE),
                'by' => $lastuser ? fullname($lastuser) : '']) : get_string('cal_noversion', 'local_crea'),
            'hasdraft' => (bool)$drafts,
            'draftline' => get_string('cal_draft_line', 'local_crea', (object)['v' => $version + 1, 'n' => count($drafts)]),
            'months' => $months,
            'agendatitle' => get_string('cal_agenda', 'local_crea', (object)['a' => $months[0]['name'], 'b' => $months[1]['name']]),
            'hasagenda' => (bool)$agenda,
            'agenda' => $agenda,
            'warncount' => count($warns),
            'haswarns' => (bool)$warns,
            'warns' => $warns,
            'hasdays' => (bool)$days,
            'days' => $days,
            'versions' => $this->versions(),
            'prev' => (new \moodle_url('/local/crea/calendar.php', ['month' => (int)$this->date($first)->modify('-1 month')
                ->format('Ym')]))->out(false),
            'next' => (new \moodle_url('/local/crea/calendar.php', ['month' => intdiv($second, 100)]))->out(false),
        ];
    }

    /**
     * Impact of publishing the draft, for the form «Revisar y publicar».
     *
     * @return string HTML.
     */
    public static function impact_html(): string {
        global $DB, $USER;

        $out = '';
        $changes = [];
        $rows = [];
        // The calendar is institutional, the projects are not: only the ones the leader may consult are named;
        // the others are counted without identifying them (Codex F7 H3, RN-008). The notices still go to the
        // people of every affected project.
        $visible = array_flip(\local_crea\output\commitments_view::visible_projects((int)$USER->id));
        $hidden = [];
        foreach (cal::drafts() as $draft) {
            $date = userdate(cal::timestamp_of((int)$draft->day), get_string('strftimedaydate', 'langconfig'), cal::TIMEZONE);
            $changes[] = $date . ' · ' . get_string('cal_kind_' . $draft->kind, 'local_crea') . ' · '
                . format_string($draft->description);
            foreach (cal::impact((int)$draft->day) as $affected) {
                if (!isset($visible[(int)$affected['projectid']])) {
                    $hidden[(int)$affected['projectid']] = true;
                    continue;
                }
                $project = $DB->get_record('local_crea_project', ['id' => $affected['projectid']], 'id, code, title');
                if (!$project) {
                    continue;
                }
                $rows[] = get_string(
                    $affected['kind'] === 'operational' ? 'cal_impact_operational' : 'cal_impact_general',
                    'local_crea',
                    (object)['code' => $project->code, 'name' => format_string($project->title), 'date' => $date]
                );
            }
        }
        $out .= \html_writer::div(
            get_string('cal_changes', 'local_crea', implode('; ', $changes)),
            'alert alert-info',
            ['role' => 'note']
        );
        if ($hidden) {
            $rows[] = get_string('cal_impact_others', 'local_crea', count($hidden));
        }
        $list = $rows ? \html_writer::alist(array_map('s', $rows)) : \html_writer::tag('p', get_string(
            'cal_impact_none',
            'local_crea'
        ));
        $out .= \html_writer::div(
            \html_writer::tag('p', get_string('cal_impact', 'local_crea'), ['class' => 'local-crea-lbl'])
            . $list . \html_writer::tag('p', get_string('cal_impact_note', 'local_crea'), ['class' => 'small mb-0']),
            'card card-body'
        );
        return $out;
    }

    /**
     * Dates of the visible projects between two days (P2 agenda): general commitments (the designated supervisor
     * authorises changes), operational dates (the DI coordinates) and deadlines of pending decisions.
     *
     * @param int $from YYYYMMDD.
     * @param int $to YYYYMMDD.
     * @return array[]
     */
    private function dated(int $from, int $to): array {
        global $DB;

        $ids = $this->visible ??= commitments_view::visible_projects($this->userid);
        if (!$ids) {
            return [];
        }
        [$insql, $params] = $DB->get_in_or_equal($ids, SQL_PARAMS_NAMED, 'pid');
        $params += ['from' => cal::timestamp_of($from), 'to' => cal::timestamp_of($to) + DAYSECS];
        $rows = [];
        $sql = "SELECT c.*, p.code, p.title AS pname, p.mgmtstate
                  FROM {local_crea_commitment} c
                  JOIN {local_crea_project} p ON p.id = c.projectid
                 WHERE c.projectid $insql AND c.status = 'agreed' AND c.kind IN ('general', 'operational')
                   AND p.mgmtstate <> 'cancelled' AND c.datecurrent >= :from AND c.datecurrent < :to
              ORDER BY c.datecurrent ASC, c.id ASC";
        $commitments = $DB->get_records_sql($sql, $params);
        // Holders of every visible project in one reading: the latest current assignment, as pending_service::holder().
        $holders = [];
        if ($commitments) {
            $pids = array_values(array_unique(array_map(fn($c) => (int)$c->projectid, $commitments)));
            [$pinsql, $pparams] = $DB->get_in_or_equal($pids, SQL_PARAMS_NAMED, 'hp');
            $now = time();
            $assignments = $DB->get_records_select(
                'local_crea_assignment',
                "projectid $pinsql AND func IN ('di', 'supervisor') AND timestart <= :now1 AND (timeend = 0 OR timeend > :now2)",
                $pparams + ['now1' => $now, 'now2' => $now],
                'id DESC',
                'id, projectid, func, userid'
            );
            foreach ($assignments as $a) {
                $holders[(int)$a->projectid][$a->func] ??= (int)$a->userid;
            }
        }
        $users = $this->users(array_merge([], ...array_map('array_values', $holders)));
        foreach ($commitments as $c) {
            $operational = $c->kind === 'operational';
            $holder = $holders[(int)$c->projectid][$operational ? 'di' : 'supervisor'] ?? null;
            $user = $holder ? ($users[$holder] ?? null) : null;
            $who = get_string($operational ? 'cal_who_di' : 'cal_who_sup', 'local_crea', $user ? fullname($user) : '—');
            $rows[] = ['day' => cal::day_of((int)$c->datecurrent), 'kind' => $c->kind, 'code' => $c->code,
                'what' => $operational ? get_string('cal_what_operational', 'local_crea', (object)['title' => (string)$c->title,
                    'name' => format_string($c->pname)]) : get_string('cal_what_general', 'local_crea', format_string($c->pname)),
                'who' => $who, 'commitmentid' => (int)$c->id, 'projectid' => (int)$c->projectid, 'canact' => false];
        }
        $sql = "SELECT d.*, p.code, p.title AS pname
                  FROM {local_crea_decision} d
                  JOIN {local_crea_project} p ON p.id = d.projectid
                 WHERE d.projectid $insql AND d.status = 'pending' AND d.kind <> 'general' AND d.targetdate >= :from
                   AND d.targetdate < :to
              ORDER BY d.targetdate ASC";
        foreach ($DB->get_records_sql($sql, $params) as $d) {
            $rows[] = ['day' => cal::day_of((int)$d->targetdate), 'kind' => 'decision', 'code' => $d->code,
                'what' => get_string('cal_what_decision', 'local_crea', decision_view::code($d)),
                'who' => get_string('cal_who_decides', 'local_crea'), 'commitmentid' => 0, 'projectid' => (int)$d->projectid,
                'canact' => false];
        }
        usort($rows, fn($a, $b) => $a['day'] <=> $b['day']);
        return $rows;
    }

    /**
     * One month of the grid.
     *
     * @param int $start YYYYMM01.
     * @param int $today
     * @param array $byday Dated rows by day.
     * @param \stdClass[] $drafts Draft rows by day.
     * @return array
     */
    private function month_context(int $start, int $today, array $byday, array $drafts): array {
        $date = $this->date($start);
        $offset = (int)$date->format('N') - 1;
        $last = (int)$date->format('t');
        $cells = array_fill(0, $offset, ['out' => true]);
        for ($n = 1; $n <= $last; $n++) {
            $day = $start - 1 + $n;
            $why = cal::non_working($day);
            $cls = [];
            if ($why === 'weekend') {
                $cls[] = 'local-crea-we';
            } else if ($why) {
                $cls[] = $why === 'holiday' ? 'local-crea-fest' : 'local-crea-closure';
            }
            if (isset($drafts[$day])) {
                $cls[] = 'local-crea-draft';
            }
            if ($day === $today) {
                $cls[] = 'local-crea-today';
            }
            $marks = [];
            $sr = [];
            foreach ($byday[$day] ?? [] as $row) {
                $marks[] = ['k' => $row['kind'] === 'general' ? 'g' : ($row['kind'] === 'operational' ? 'o' : 'd'),
                    's' => $row['code'], 't' => $row['what']];
                $sr[] = $row['code'] . ': ' . $row['what'];
            }
            if ($why && $why !== 'weekend') {
                array_unshift($sr, get_string('cal_kind_' . $why, 'local_crea'));
            }
            if (isset($drafts[$day])) {
                $sr[] = get_string('cal_draftday', 'local_crea');
            }
            $cells[] = ['n' => $n, 'cls' => implode(' ', $cls), 'marks' => $marks, 'sr' => implode('. ', $sr)];
        }
        while (count($cells) % 7) {
            $cells[] = ['out' => true];
        }
        $weeks = [];
        foreach (array_chunk($cells, 7) as $week) {
            $weeks[] = ['days' => $week];
        }
        $wd = [];
        foreach (['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'] as $key) {
            $wd[] = ['s' => get_string('cal_wd_' . substr($key, 0, 3), 'local_crea'), 'full' => get_string($key, 'calendar')];
        }
        return ['name' => userdate(cal::timestamp_of($start), get_string('cal_monthformat', 'local_crea'), cal::TIMEZONE),
            'wd' => $wd, 'weeks' => $weeks];
    }

    /**
     * Published versions, newest first.
     *
     * @return array[]
     */
    private function versions(): array {
        global $DB;

        $out = [];
        // The latest ten versions, bounded in SQL (Codex F7 H7).
        $where = "objecttype = 'calendar' AND (action = 'calendar_publish' OR action = 'calendar_withdraw')";
        $latest = $DB->get_fieldset_sql(
            "SELECT DISTINCT objectversion FROM {local_crea_act} WHERE $where ORDER BY objectversion DESC",
            [],
            0,
            10
        );
        if (!$latest) {
            return [];
        }
        $acts = $DB->get_records_select(
            'local_crea_act',
            "$where AND objectversion >= :oldest",
            ['oldest' => (int)min($latest)],
            'objectversion DESC, id ASC'
        );
        $users = $this->users(array_map(fn($a) => (int)$a->userid, $acts));
        foreach ($acts as $act) {
            $v = (int)$act->objectversion;
            $data = json_decode((string)$act->payload, true) ?: [];
            $day = (int)($data['after']['day'] ?? 0);
            $text = ($act->action === 'calendar_withdraw' ? get_string('cal_withdrawn', 'local_crea') . ' ' : '')
                . ($day ? $this->label($day) : '') . ' · ' . get_string(
                    'cal_kind_' . ($data['after']['kind'] ?? 'closure'),
                    'local_crea'
                );
            if (!isset($out[$v])) {
                $user = $users[(int)$act->userid] ?? null;
                $out[$v] = ['v' => $v, 'at' => userdate(
                    (int)$act->timecreated,
                    get_string('strftimedatetimeshort', 'langconfig'),
                    cal::TIMEZONE
                ), 'by' => $user ? fullname($user) : '', 'changes' => []];
            }
            $out[$v]['changes'][] = $text;
        }
        return array_values(array_map(fn($r) => $r + ['text' => implode('; ', $r['changes'])], array_slice($out, 0, 10, true)));
    }

    /**
     * Version that published each day, in one reading.
     *
     * @param int[] $holidayids
     * @return int[] Version by holiday id; absent while it is a draft.
     */
    private function versions_of(array $holidayids): array {
        global $DB;

        if (!$holidayids) {
            return [];
        }
        [$insql, $params] = $DB->get_in_or_equal($holidayids, SQL_PARAMS_NAMED, 'hd');
        return array_map('intval', $DB->get_records_sql_menu(
            "SELECT objectid, MAX(objectversion) FROM {local_crea_act}
              WHERE objecttype = 'calendar' AND action = 'calendar_publish' AND objectid $insql
           GROUP BY objectid",
            $params
        ));
    }

    /**
     * Users by id, in one reading.
     *
     * @param int[] $ids
     * @return \stdClass[]
     */
    private function users(array $ids): array {
        global $DB;

        $ids = array_values(array_unique(array_filter($ids)));
        return $ids ? $DB->get_records_list('user', 'id', $ids) : [];
    }

    /**
     * «jueves, 10 de diciembre de 2026».
     *
     * @param int $day
     * @return string
     */
    private function label(int $day): string {
        return userdate(cal::timestamp_of($day), get_string('strftimedaydate', 'langconfig'), cal::TIMEZONE);
    }

    /**
     * Local date of a day.
     *
     * @param int $day
     * @return \DateTimeImmutable
     */
    private function date(int $day): \DateTimeImmutable {
        return (new \DateTimeImmutable('@' . cal::timestamp_of($day)))->setTimezone(new \DateTimeZone(cal::TIMEZONE));
    }
}

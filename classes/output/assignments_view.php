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
use local_crea\local\enablement\availability_service;
use local_crea\local\project\portfolio;

/**
 * View «Asignaciones» of the Centro de dirección (P1, UI-C01-004, RF-C01-008): one full-width card
 * per person with the declared availability (what, who declares, who records, when) and the assigned
 * projects with situation, role and expected reception.
 *
 * Nothing is calculated: no occupation, ranking, percentage or conversion of academic hours, and a
 * person without a declaration shows «No declarado» (PA-C01-008A/B, RN-030). Coinciding general dates
 * are only pointed out.
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class assignments_view {
    /** @var string[] Enabled functions shown as people of the view. */
    private const FUNCS = [inc::DI, inc::EXPERT, inc::SUPERVISOR, inc::EV];

    /**
     * Export for local_crea/assignments_view.
     *
     * @param int $scopeid Scope led by the viewer.
     * @param \stdClass $cut Cut of the Centro.
     * @return array
     */
    public static function export(int $scopeid, \stdClass $cut): array {
        global $DB;

        $projects = portfolio::scope_projects($scopeid);
        $now = time();
        [$insql, $params] = $DB->get_in_or_equal(self::FUNCS, SQL_PARAMS_NAMED, 'func');
        $enabled = $DB->get_records_select(
            'local_crea_enablement',
            "scopeid = :scopeid AND func $insql AND timerevoked = 0 AND timestart <= :now1 AND (timeend = 0 OR timeend > :now2)",
            $params + ['scopeid' => $scopeid, 'now1' => $now, 'now2' => $now],
            'id ASC'
        );
        $people = [];
        foreach ($enabled as $e) {
            $people[(int)$e->userid]['funcs'][$e->func] = true;
        }
        $assignments = [];
        if ($projects) {
            [$pinsql, $pparams] = $DB->get_in_or_equal(array_keys($projects), SQL_PARAMS_NAMED, 'pid');
            $assignments = $DB->get_records_select(
                'local_crea_assignment',
                "projectid $pinsql AND timestart <= :now1 AND (timeend = 0 OR timeend > :now2)",
                $pparams + ['now1' => $now, 'now2' => $now],
                'id ASC'
            );
        }
        foreach ($assignments as $a) {
            $people[(int)$a->userid]['assignments'][] = $a;
            $people[(int)$a->userid]['funcs'] = $people[(int)$a->userid]['funcs'] ?? [];
        }
        $general = portfolio::general_commitments(array_map('intval', array_keys($projects)));

        $cards = [];
        foreach ($people as $userid => $data) {
            $user = \core_user::get_user($userid);
            if (!$user || $user->deleted) {
                continue;
            }
            $cards[] = self::card($user, $scopeid, $data, $projects, $general, $cut);
        }
        usort($cards, fn($a, $b) => strcmp($a['name'], $b['name']));
        return [
            'scopeid' => $scopeid,
            'cards' => $cards,
            'hascards' => (bool)$cards,
            'candeclare' => access_service::can('declare_availability', 0, $scopeid),
        ];
    }

    /**
     * One card.
     *
     * @param \stdClass $user
     * @param int $scopeid
     * @param array $data funcs and assignments.
     * @param \stdClass[] $projects
     * @param \stdClass[] $general General commitments by project.
     * @param \stdClass $cut
     * @return array
     */
    private static function card(
        \stdClass $user,
        int $scopeid,
        array $data,
        array $projects,
        array $general,
        \stdClass $cut
    ): array {
        $byproject = [];
        foreach ($data['assignments'] ?? [] as $a) {
            $byproject[(int)$a->projectid][] = $a;
        }
        $rows = [];
        $active = 0;
        $suspended = 0;
        $dates = [];
        foreach ($byproject as $projectid => $list) {
            $p = $projects[$projectid];
            $situation = portfolio::situation($p);
            $isactive = $p->mgmtstate === 'active' && in_array($p->status, portfolio::ACTIVE_STAGES, true);
            $active += $isactive ? 1 : 0;
            $suspended += $situation === 'suspended' ? 1 : 0;
            $date = isset($general[$projectid]) ? (int)$general[$projectid]->datecurrent : 0;
            if ($isactive && $date) {
                $dates[] = userdate($date, '%Y%m%d', $cut->timezone);
            }
            $funcs = array_map(fn($a) => $a->func, $list);
            $combined = (bool)array_filter($list, fn($a) => !empty($a->combined));
            $role = $combined && in_array(inc::EXPERT, $funcs, true) && in_array(inc::SUPERVISOR, $funcs, true)
                ? get_string('assignments_combined', 'local_crea')
                : implode(' · ', array_map(fn($f) => get_string('func_' . $f, 'local_crea'), $funcs));
            $rows[] = [
                'code' => (string)$p->code,
                'title' => format_string($p->title, true, ['escape' => false]),
                'url' => (new \moodle_url('/local/crea/project.php', ['id' => $projectid]))->out(false),
                'situation' => get_string(project_rows::situation_key($situation), 'local_crea'),
                'role' => $role,
                'reception' => $date ? project_rows::date($date, $cut) : get_string('nodate', 'local_crea'),
                'paused' => $situation === 'suspended' && $date > 0,
            ];
        }
        $declared = availability_service::current($scopeid, (int)$user->id);
        $recorder = $declared ? \core_user::get_user($declared->recordedby) : null;
        $declarer = $declared ? \core_user::get_user($declared->declaredby) : null;
        $initials = '';
        foreach ([$user->firstname, $user->lastname] as $part) {
            $initials .= \core_text::strtoupper(\core_text::substr(trim((string)$part), 0, 1));
        }
        return [
            'userid' => (int)$user->id,
            'name' => fullname($user),
            'initials' => $initials,
            'profile' => implode(' · ', array_map(
                fn($f) => get_string('func_' . $f, 'local_crea'),
                array_keys($data['funcs'] ?? [])
            )),
            'active' => $active,
            'suspended' => $suspended,
            'declared' => $declared !== null,
            'availability' => $declared ? format_string($declared->availability, true, ['escape' => false]) : '',
            'declarer' => $declarer ? fullname($declarer) : '',
            'source' => $declared ? format_string($declared->source, true, ['escape' => false]) : '',
            'recorder' => $recorder ? fullname($recorder) : '',
            'updated' => $declared ? project_rows::date($declared->timedeclared, $cut) : '',
            'samedate' => count($dates) !== count(array_unique($dates)),
            'rows' => $rows,
            'hasrows' => (bool)$rows,
        ];
    }
}

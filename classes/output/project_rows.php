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
use local_crea\local\project\portfolio;
use local_crea\local\project\project_service;

/**
 * Rows of the projects table of P1 (UI-C01-001): situation, people, general commitment, next
 * attention with its blocks, and the actions «Gestionar» / «Programar» and «Abrir proyecto →».
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class project_rows {
    /** @var string[] Pill colour of each situation, as in P1. */
    private const PILLS = ['received' => 'green', 'suspended' => 'amber', 'initiative' => 'amber', 'cancelled' => 'red',
        'programmed' => 'teal'];

    /**
     * Export the rows of a list of projects.
     *
     * @param \stdClass[] $projects
     * @param \stdClass $cut
     * @param string $mode leader (Centro) or mine.
     * @param \moodle_url $returnurl Where «Abrir proyecto» comes back to, with the filters.
     * @param \stdClass|null $data Reading shared with the indicators ({@see portfolio::load()}); loaded when null.
     * @param bool $withgestion Whether to build the data of «Gestión del proyecto» (only its fragment needs it).
     * @return array[]
     */
    public static function export(
        array $projects,
        \stdClass $cut,
        string $mode,
        \moodle_url $returnurl,
        ?\stdClass $data = null,
        bool $withgestion = false
    ): array {
        $data = $data ?? portfolio::load($projects);
        $pending = portfolio::pending_counts($data) ?? [];

        $rows = [];
        foreach ($projects as $project) {
            $id = (int)$project->id;
            $commitments = $data->commitments[$id] ?? [];
            $rows[] = self::row(
                $project,
                $cut,
                $mode,
                $returnurl,
                $data->people[$id] ?? [],
                $data->blocks[$id] ?? [],
                $commitments['general'] ?? null,
                $commitments['requested'] ?? null,
                $commitments['startplanned'] ?? null,
                $pending[$id] ?? 0,
                $withgestion
            );
        }
        return $rows;
    }

    /**
     * Export one row.
     *
     * @param \stdClass $p
     * @param \stdClass $cut
     * @param string $mode
     * @param \moodle_url $returnurl
     * @param \stdClass[] $people Assignment by function.
     * @param \stdClass[] $blocks
     * @param \stdClass|null $general
     * @param \stdClass|null $requested
     * @param \stdClass|null $start
     * @param int $pending Pending formal requests.
     * @param bool $withgestion
     * @return array
     */
    private static function row(
        \stdClass $p,
        \stdClass $cut,
        string $mode,
        \moodle_url $returnurl,
        array $people,
        array $blocks,
        ?\stdClass $general,
        ?\stdClass $requested,
        ?\stdClass $start,
        int $pending,
        bool $withgestion
    ): array {
        $id = (int)$p->id;
        $situation = portfolio::situation($p);
        $initiative = $situation === 'initiative';
        $active = $p->mgmtstate === 'active' && in_array($p->status, portfolio::ACTIVE_STAGES, true);
        $date = fn(int $ts) => self::date($ts, $cut);
        $generaldate = $general ? (int)$general->datecurrent : 0;
        $overdue = $active && $generaldate > 0 && $generaldate < $cut->midnight;
        $duetoday = $active && $generaldate >= $cut->midnight && $generaldate < $cut->midnight + DAYSECS;

        $commitmentnote = '';
        if ($generaldate > 0 && !$overdue && !$duetoday) {
            if ($situation === 'suspended') {
                $commitmentnote = get_string('centre_paused', 'local_crea');
            } else if ($situation === 'received') {
                $commitmentnote = get_string('centre_receptionrecorded', 'local_crea');
            } else {
                $commitmentnote = get_string(
                    'centre_startplanned',
                    'local_crea',
                    $start && (int)$start->datecurrent ? $date((int)$start->datecurrent) : get_string('nodate', 'local_crea')
                );
            }
        }

        $name = fn(string $func) => isset($people[$func]) ? $people[$func]->fullname : '';
        $supervisor = $people[inc::SUPERVISOR] ?? null;
        $combined = $supervisor && !empty($supervisor->combined) && isset($people[inc::EXPERT])
            && (int)$people[inc::EXPERT]->userid === (int)$supervisor->userid;

        $blockrows = [];
        foreach ($blocks as $i => $block) {
            $blockrows[] = [
                'modalid' => 'local-crea-block-' . $id . '-' . $i,
                'kindlabel' => get_string('block_' . $block->kind, 'local_crea'),
                'object' => $block->object,
                'who' => $block->who !== '' ? $block->who : get_string('tobeassigned', 'local_crea'),
                'condition' => $block->condition,
                'scopenote' => get_string('block_' . $block->kind . '_scope', 'local_crea'),
                'project' => $p->title,
                'code' => $p->code,
            ];
        }

        $next = $pending > 0 ? get_string($pending === 1 ? 'next_decisions_one' : 'next_decisions', 'local_crea', $pending)
            : get_string('next_' . $situation, 'local_crea');
        $priority = in_array((string)$p->priority, project_service::PRIORITIES, true) ? (string)$p->priority : 'none';
        $open = new \moodle_url('/local/crea/project.php', ['id' => $id, 'return' => $returnurl->out_as_local_url(false)]);

        return [
            'id' => $id,
            'code' => $p->code,
            'title' => $p->title,
            'unit' => (string)$p->unitname,
            'requester' => (string)$p->requester,
            'initiative' => $initiative,
            'situation' => get_string(self::situation_key($situation), 'local_crea'),
            'pill' => self::PILLS[$situation] ?? '',
            'prevstatus' => $p->mgmtstate !== 'active' ? get_string('stage_' . $p->status, 'local_crea') : '',
            'priority' => get_string('priority_' . $priority, 'local_crea'),
            'di' => $name(inc::DI),
            'expert' => $name(inc::EXPERT),
            'supervisor' => $name(inc::SUPERVISOR),
            'combined' => $combined,
            'hasgeneral' => $generaldate > 0,
            'general' => $generaldate ? $date($generaldate) : '',
            'requested' => $requested && (int)$requested->datecurrent ? $date((int)$requested->datecurrent)
                : get_string('nodate', 'local_crea'),
            'overdue' => $overdue,
            'duetoday' => $duetoday,
            'commitmentnote' => $commitmentnote,
            'next' => $next,
            'blocks' => $blockrows,
            'hasblocks' => (bool)$blockrows,
            'leader' => $mode === 'leader',
            'canprogram' => $mode === 'leader' && $initiative,
            'canmanage' => $mode !== 'ev' && !$initiative,
            // P2 «Revisar condiciones e iniciar»: only the assigned DI of a programmed, active project (RF-C01-003).
            'canstart' => $mode === 'mine' && $p->status === 'programmed' && $p->mgmtstate === 'active'
                && access_service::can('start_development', $id),
            'scopeid' => (int)$p->scopeid,
            'openurl' => $initiative ? null : $open->out(false),
            'gestion' => $withgestion && $mode !== 'ev' && !$initiative ? self::gestion(
                $p,
                $cut,
                $people,
                $blocks,
                $general,
                $requested,
                $start,
                $next,
                $combined
            ) : null,
        ];
    }

    /**
     * Summary and footer of «Gestión del proyecto» (P1, P2); `project_gestion` adds the sections.
     *
     * @param \stdClass $p
     * @param \stdClass $cut
     * @param \stdClass[] $people
     * @param \stdClass[] $blocks
     * @param \stdClass|null $general
     * @param \stdClass|null $requested
     * @param \stdClass|null $start
     * @param string $next
     * @param bool $combined
     * @return array
     */
    private static function gestion(
        \stdClass $p,
        \stdClass $cut,
        array $people,
        array $blocks,
        ?\stdClass $general,
        ?\stdClass $requested,
        ?\stdClass $start,
        string $next,
        bool $combined
    ): array {
        $tobe = get_string('tobeassigned', 'local_crea');
        $name = fn(string $func) => isset($people[$func]) ? $people[$func]->fullname : $tobe;
        $hours = $p->academichours === null ? get_string('wizard_tobedefined', 'local_crea')
            : format_float($p->academichours / 100, -1);
        $date = fn(?\stdClass $c) => $c && (int)$c->datecurrent ? self::date((int)$c->datecurrent, $cut)
            : get_string('nodate', 'local_crea');
        return [
            'modalid' => 'local-crea-gestion-' . (int)$p->id,
            'purpose' => (string)$p->purpose,
            'unit' => trim($p->unitname . ' · ' . $p->requester, ' ·'),
            'scopenote' => (string)$p->scopenote,
            'di' => $name(inc::DI),
            'expert' => $name(inc::EXPERT),
            'supervisor' => $name(inc::SUPERVISOR),
            'combined' => $combined,
            'requested' => $date($requested),
            'general' => $general && (int)$general->datecurrent ? $date($general) : get_string('centre_toagree', 'local_crea'),
            'original' => $general && (int)$general->dateoriginal ? self::date((int)$general->dateoriginal, $cut) : '',
            'start' => $date($start),
            'realstart' => (int)$p->timestarted ? self::date((int)$p->timestarted, $cut)
                : get_string('centre_notrecorded', 'local_crea'),
            'syllabus' => get_string('syllabusstate_' . ($p->syllabusstate ?: 'unconfirmed'), 'local_crea'),
            'priorityreason' => (string)$p->priorityreason,
            'assessment' => (string)$p->assessment,
            'hours' => $hours,
            'next' => $next,
            'blocks' => array_map(fn($b) => ['kindlabel' => get_string('block_' . $b->kind, 'local_crea'),
                'object' => $b->object, 'who' => $b->who], $blocks),
        ] + self::actions($p);
    }

    /**
     * Actions of the footer of «Gestión del proyecto» (P2) the current user may take: each one is
     * checked again by the access policy when its form opens and when it saves (RN-008).
     *
     * @param \stdClass $p
     * @return array
     */
    private static function actions(\stdClass $p): array {
        $id = (int)$p->id;
        $actions = [
            'projectid' => $id,
            'projecttitle' => (string)$p->title,
            'canassign' => access_service::can('assign', $id),
            'canreschedule' => access_service::can('authorize_general_date', $id),
            'caninstitutional' => (bool)\local_crea\form\institutional_form::available($id),
            'canrequestinst' => access_service::can('request_institutional', $id),
            'canrequest' => access_service::can('request_general_date', $id)
                && !\local_crea\local\schedule\schedule_service::pending_general($id),
        ];
        $actions['hasactions'] = $actions['canassign'] || $actions['canreschedule'] || $actions['caninstitutional']
            || $actions['canrequestinst'] || $actions['canrequest'];
        return $actions;
    }

    /**
     * Language key of a situation.
     *
     * @param string $situation
     * @return string
     */
    public static function situation_key(string $situation): string {
        return in_array($situation, ['suspended', 'cancelled'], true) ? 'mgmt_' . $situation : 'stage_' . $situation;
    }

    /**
     * Institutional date (America/Bogota).
     *
     * @param int $timestamp
     * @param \stdClass $cut
     * @return string
     */
    public static function date(int $timestamp, \stdClass $cut): string {
        return userdate($timestamp, get_string('strftimedate', 'langconfig'), $cut->timezone);
    }
}

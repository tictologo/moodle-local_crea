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

use local_crea\local\project\portfolio;

/**
 * Head of a project page (P1 «Abrir proyecto», P3): identity, people, general commitment and tabs.
 *
 * Until the ficha of S11 (UI-C03-001) the tabs are Resumen and Syllabus (S9-5).
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class project_header {
    /** @var string[] Tabs: key => page. */
    private const TABS = ['summary' => '/local/crea/project.php', 'syllabus' => '/local/crea/syllabus.php'];

    /**
     * Context of local_crea/project_summary.
     *
     * @param \stdClass $project
     * @param \moodle_url $backurl
     * @param string $backlabel
     * @param string $tab summary or syllabus.
     * @param string $return Return URL kept by the tabs.
     * @return array
     */
    public static function export(\stdClass $project, \moodle_url $backurl, string $backlabel, string $tab, string $return): array {
        $row = project_rows::export([(int)$project->id => $project], portfolio::cut(), 'mine', $backurl)[0];
        $tabs = [];
        foreach (self::TABS as $key => $path) {
            $params = ['id' => (int)$project->id] + ($return !== '' ? ['return' => $return] : []);
            $tabs[] = ['label' => get_string('project_tab_' . $key, 'local_crea'),
                'url' => (new \moodle_url($path, $params))->out(false), 'current' => $key === $tab];
        }
        return [
            'code' => $row['code'],
            'unit' => $row['unit'],
            'title' => $row['title'],
            'situation' => $row['situation'],
            'pill' => $row['pill'],
            'priority' => $row['priority'],
            'di' => $row['di'] ?: get_string('tobeassigned', 'local_crea'),
            'expert' => $row['expert'] ?: get_string('tobeassigned', 'local_crea'),
            'supervisor' => $row['supervisor'] ?: get_string('tobedesignated', 'local_crea'),
            'general' => $row['general'] ?: get_string('centre_toagree', 'local_crea'),
            'backurl' => $backurl->out(false),
            'backlabel' => $backlabel,
            'hastabs' => true,
            'tabs' => $tabs,
            'shownote' => $tab === 'summary',
        ];
    }
}

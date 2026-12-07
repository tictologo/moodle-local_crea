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

use local_crea\local\access\incompatibility as inc;
use local_crea\local\project\portfolio;

/**
 * Inicio of each function (P1): «Mis proyectos» of the DI and the expert, «Proyectos que superviso»
 * of the supervisor and «Encargos» of Experiencia Virtual, by current assignment (RF-C01-005, RN-004).
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class mine implements \renderable, \templatable {
    /** @var int Person. */
    private int $userid;
    /** @var \stdClass Cut. */
    private \stdClass $cut;
    /** @var bool Whether the person also leads a scope. */
    private bool $leader;

    /**
     * Constructor.
     *
     * @param int $userid
     * @param \stdClass $cut
     * @param bool $leader
     */
    public function __construct(int $userid, \stdClass $cut, bool $leader) {
        $this->userid = $userid;
        $this->cut = $cut;
        $this->leader = $leader;
    }

    /**
     * Export for the template local_crea/mine.
     *
     * @param \renderer_base $output
     * @return array
     */
    public function export_for_template(\renderer_base $output): array {
        $returnurl = new \moodle_url('/local/crea/index.php', ['view' => 'mine']);
        $sections = [];
        $groups = [
            'mine' => [inc::DI, inc::EXPERT],
            'supervised' => [inc::SUPERVISOR],
            'assigned' => [inc::EV],
        ];
        foreach ($groups as $key => $funcs) {
            $projects = portfolio::my_projects($this->userid, $funcs);
            if (!$projects) {
                continue;
            }
            $sections[] = [
                'key' => $key,
                'title' => get_string('mine_' . $key, 'local_crea'),
                'intro' => get_string('mine_' . $key . '_intro', 'local_crea'),
                'rows' => project_rows::export($projects, $this->cut, $key === 'assigned' ? 'ev' : 'mine', $returnurl),
            ];
        }
        // The designated supervisor sees the requests he decides (P1 «Requiere tu decisión», D5).
        $supervised = portfolio::my_projects($this->userid, [inc::SUPERVISOR]);
        $decisions = $supervised ? decisions_block::export($supervised, $this->userid, true) : null;
        return [
            'decisions' => $decisions,
            'sections' => $sections,
            'hassections' => (bool)$sections,
            'leader' => $this->leader,
        ];
    }
}

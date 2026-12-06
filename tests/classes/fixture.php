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

namespace local_crea\tests;

/**
 * Fictitious cast of the prototype canon (P7) used by the access tests.
 *
 * Scope A holds VIR-024 with Laura Méndez (DI), Carlos Ruiz (expert), Andrés Vega (supervisor),
 * Sofía Arango (EV) and Marta Salazar (leader). Scope B has its own leader, Julián Ortiz, and a
 * second project VIR-031. All people and data are fictitious.
 *
 * @package    local_crea
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class fixture {
    /** @var \stdClass Scope A. */
    public \stdClass $scopea;
    /** @var \stdClass Scope B. */
    public \stdClass $scopeb;
    /** @var \stdClass VIR-024 in scope A. */
    public \stdClass $project;
    /** @var \stdClass VIR-031 in scope B. */
    public \stdClass $otherproject;
    /** @var \stdClass[] People by role key: leader, di, expert, supervisor, ev, otherleader, nobody. */
    public array $users = [];
    /** @var \stdClass[] Current assignments by role key. */
    public array $assignments = [];
    /** @var \stdClass[] Enablements by role key. */
    public array $enablements = [];

    /**
     * Build the cast.
     *
     * @param \testing_data_generator $generator
     * @param array $project Overrides for VIR-024.
     */
    public function __construct(\testing_data_generator $generator, array $project = []) {
        /** @var \local_crea_generator $crea */
        $crea = $generator->get_plugin_generator('local_crea');
        $this->scopea = $crea->create_scope(['name' => 'Facultad de Psicología (ficticia)', 'idnumber' => 'FICT-PSI']);
        $this->scopeb = $crea->create_scope(['name' => 'Facultad de Educación (ficticia)', 'idnumber' => 'FICT-EDU']);
        $this->project = $crea->create_project(['scopeid' => $this->scopea->id] + $project);
        $this->otherproject = $crea->create_project(['scopeid' => $this->scopeb->id, 'code' => 'VIR-031',
            'title' => 'Proyecto ficticio de otro ámbito']);

        $people = [
            'leader' => ['Marta', 'Salazar'],
            'di' => ['Laura', 'Méndez'],
            'expert' => ['Carlos', 'Ruiz'],
            'supervisor' => ['Andrés', 'Vega'],
            'ev' => ['Sofía', 'Arango'],
            'otherleader' => ['Julián', 'Ortiz'],
            'nobody' => ['Elena', 'Ríos'],
        ];
        foreach ($people as $key => [$first, $last]) {
            $this->users[$key] = $generator->create_user(['firstname' => $first, 'lastname' => $last . ' (ficticio)']);
        }

        $this->enablements['leader'] = $crea->create_enablement(['scopeid' => $this->scopea->id,
            'userid' => $this->users['leader']->id, 'func' => 'leader']);
        $this->enablements['otherleader'] = $crea->create_enablement(['scopeid' => $this->scopeb->id,
            'userid' => $this->users['otherleader']->id, 'func' => 'leader']);
        foreach (['di', 'expert', 'supervisor', 'ev'] as $func) {
            $this->enablements[$func] = $crea->create_enablement(['scopeid' => $this->scopea->id,
                'userid' => $this->users[$func]->id, 'func' => $func]);
            $this->assignments[$func] = $crea->create_assignment(['projectid' => $this->project->id,
                'userid' => $this->users[$func]->id, 'func' => $func]);
        }
    }

    /**
     * Reload VIR-024 from the database.
     *
     * @return \stdClass
     */
    public function project(): \stdClass {
        global $DB;
        return $DB->get_record('local_crea_project', ['id' => $this->project->id], '*', MUST_EXIST);
    }
}

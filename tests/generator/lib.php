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

/**
 * Data generator for local_crea.
 *
 * Writes fixtures straight to the tables, without the domain services, so tests can build any
 * state (also inconsistent ones, to prove that access_service rejects them). All data is
 * fictitious and marked as such (rule 6 of CLAUDE.md).
 *
 * @package    local_crea
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class local_crea_generator extends component_generator_base {
    /** @var int Counter for unique idnumbers. */
    protected $scopecount = 0;

    /**
     * Reset the counters between tests.
     */
    public function reset() {
        $this->scopecount = 0;
    }

    /**
     * Create a scope.
     *
     * @param array $record
     * @return stdClass
     */
    public function create_scope(array $record = []): stdClass {
        global $DB;

        $this->scopecount++;
        $now = time();
        $record = (object)array_merge([
            'name' => 'Facultad de Psicología (ficticia) ' . $this->scopecount,
            'idnumber' => 'FICT-SCOPE-' . $this->scopecount,
            'description' => 'Ámbito ficticio para pruebas.',
            'syllabusunits' => '',
            'status' => 'active',
            'usermodified' => 0,
            'timecreated' => $now,
            'timemodified' => $now,
        ], $record);
        $record->id = $DB->insert_record('local_crea_scope', $record);
        return $record;
    }

    /**
     * Enable a person in a scope.
     *
     * @param array $record Needs scopeid, userid and func.
     * @return stdClass
     */
    public function create_enablement(array $record): stdClass {
        global $DB;

        $now = time();
        $record = (object)array_merge([
            'timestart' => $now - DAYSECS,
            'timeend' => 0,
            'grantedby' => get_admin()->id,
            'reason' => 'Habilitación ficticia de prueba.',
            'timerevoked' => 0,
            'revokedby' => 0,
            'declaredby' => 0,
            'recordedby' => 0,
            'timedeclared' => 0,
            'timecreated' => $now,
            'timemodified' => $now,
        ], $record);
        $record->id = $DB->insert_record('local_crea_enablement', $record);
        return $record;
    }

    /**
     * Create a project. Defaults to the fictitious VIR-024 of the prototype canon (P7).
     *
     * @param array $record Needs scopeid.
     * @return stdClass
     */
    public function create_project(array $record): stdClass {
        global $DB;

        $now = time();
        $record = (object)array_merge([
            'code' => 'VIR-024',
            'title' => 'Psicología del aprendizaje (ficticio)',
            'origin' => 'manual',
            'status' => 'development',
            'mgmtstate' => 'active',
            'revision' => 0,
            'usermodified' => 0,
            'timecreated' => $now,
            'timemodified' => $now,
        ], $record);
        $record->id = $DB->insert_record('local_crea_project', $record);
        return $record;
    }

    /**
     * Assign a person to a function in a project.
     *
     * @param array $record Needs projectid, userid and func.
     * @return stdClass
     */
    public function create_assignment(array $record): stdClass {
        global $DB;

        $now = time();
        $record = (object)array_merge([
            'combined' => 0,
            'competence' => null,
            'timestart' => $now - DAYSECS,
            'timeend' => 0,
            'assignedby' => get_admin()->id,
            'reason' => 'Asignación ficticia de prueba.',
            'pendingtransfer' => 0,
            'timecreated' => $now,
            'timemodified' => $now,
        ], $record);
        $record->id = $DB->insert_record('local_crea_assignment', $record);
        return $record;
    }

    /**
     * Create a commitment of a project. Dates accept a timestamp or a strtotime() text («## today ##»).
     *
     * @param array $record Needs projectid, kind and datecurrent.
     * @return stdClass
     */
    public function create_commitment(array $record): stdClass {
        global $DB;

        $now = time();
        foreach (['datecurrent', 'dateoriginal'] as $field) {
            if (isset($record[$field]) && !is_numeric($record[$field])) {
                $record[$field] = strtotime($record[$field]);
            }
        }
        $record = (object)array_merge([
            'objecttype' => null,
            'objectid' => null,
            'dateoriginal' => $record['datecurrent'] ?? 0,
            'responsibleid' => 0,
            'status' => 'agreed',
            'usermodified' => 0,
            'timecreated' => $now,
            'timemodified' => $now,
        ], $record);
        $record->id = $DB->insert_record('local_crea_commitment', $record);
        return $record;
    }

    /**
     * Create a dependency of a project.
     *
     * @param array $record Needs projectid and statement.
     * @return stdClass
     */
    public function create_dependency(array $record): stdClass {
        global $DB;

        $now = time();
        $record = (object)array_merge([
            'objecttype' => null,
            'objectid' => null,
            'responsibleid' => 0,
            'responsiblename' => 'Responsable ficticio',
            'resolvecondition' => 'Condición ficticia.',
            'duedate' => 0,
            'impediment' => 0,
            'status' => 'open',
            'usermodified' => 0,
            'timecreated' => $now,
            'timemodified' => $now,
        ], $record);
        $record->id = $DB->insert_record('local_crea_dependency', $record);
        return $record;
    }

    /**
     * Create a decision (pending request by default).
     *
     * @param array $record projectid, kind, proposerid, reason.
     * @return stdClass
     */
    public function create_decision(array $record): stdClass {
        global $DB;

        $now = time();
        $record = (object)array_merge([
            'targetdate' => 0,
            'status' => 'pending',
            'conditions' => null,
            'decidedby' => 0,
            'timedecided' => 0,
            'replacedby' => 0,
            'baserevision' => 0,
            'payload' => json_encode(['proposal' => '', 'files' => []]),
            'usermodified' => 0,
            'timecreated' => $now,
            'timemodified' => $now,
        ], $record);
        $record->id = $DB->insert_record('local_crea_decision', $record);
        return $record;
    }
}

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

namespace local_crea\local\scope;

use local_crea\local\access\rule_exception;
use local_crea\local\evidence\act_log;

/**
 * Departmental scopes (D6, DT-4). Created by whoever holds local/crea:enable.
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class scope_service {
    /**
     * Create a scope.
     *
     * @param string $name Visible name.
     * @param string $idnumber Unique institutional identifier.
     * @param string $description
     * @param string[] $syllabusunits Syllabus units the scope serves (DT-4).
     * @return int Scope id.
     */
    public static function create(string $name, string $idnumber, string $description = '', array $syllabusunits = []): int {
        global $DB, $USER;

        require_capability('local/crea:enable', \context_system::instance());
        $name = trim(clean_param($name, PARAM_TEXT));
        $idnumber = trim(clean_param($idnumber, PARAM_ALPHANUMEXT));
        if ($name === '' || $idnumber === '') {
            throw new \invalid_parameter_exception('Scope name and idnumber are required');
        }
        $units = array_values(array_filter(array_map(fn($u) => trim(clean_param($u, PARAM_TEXT)), $syllabusunits)));

        // The unique index on idnumber protects against a race between both checks.
        if ($DB->record_exists('local_crea_scope', ['idnumber' => $idnumber])) {
            throw new rule_exception('duplicate');
        }
        $now = time();
        $transaction = $DB->start_delegated_transaction();
        try {
            $id = self::insert_scope($name, $idnumber, $description, $units, $now);
        } catch (\dml_write_exception $e) {
            // Two simultaneous creations: the unique index keeps one, the other is a duplicate.
            $transaction->rollback(new rule_exception('duplicate'));
        }
        $transaction->allow_commit();
        return $id;
    }

    /**
     * Insert the scope row and its act.
     *
     * @param string $name
     * @param string $idnumber
     * @param string $description
     * @param string[] $units
     * @param int $now
     * @return int
     */
    private static function insert_scope(string $name, string $idnumber, string $description, array $units, int $now): int {
        global $DB, $USER;

        $id = (int)$DB->insert_record('local_crea_scope', (object)[
            'name' => $name,
            'idnumber' => $idnumber,
            'description' => clean_param($description, PARAM_TEXT),
            'syllabusunits' => implode("\n", $units),
            'status' => 'active',
            'usermodified' => $USER->id,
            'timecreated' => $now,
            'timemodified' => $now,
        ]);
        act_log::record([
            'scopeid' => $id,
            'objecttype' => 'scope',
            'objectid' => $id,
            'action' => 'scope_create',
            'func' => 'admin',
            'userid' => $USER->id,
            'payload' => ['after' => ['name' => $name, 'idnumber' => $idnumber, 'syllabusunits' => $units]],
        ]);
        return $id;
    }
}

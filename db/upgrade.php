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
 * Upgrade steps for local_crea.
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Upgrade local_crea.
 *
 * @param int $oldversion Version installed before the upgrade.
 * @return bool
 */
function xmldb_local_crea_upgrade($oldversion) {
    global $DB;

    $dbman = $DB->get_manager();

    if ($oldversion < 2026120601) {
        // S2: core tables of block 1 (T1): scopes, enablements, projects, assignments and acts.
        $file = __DIR__ . '/install.xml';
        foreach (
            ['local_crea_scope', 'local_crea_enablement', 'local_crea_project', 'local_crea_assignment',
                'local_crea_act'] as $tablename
        ) {
            if (!$dbman->table_exists($tablename)) {
                $dbman->install_one_table_from_xmldb_file($file, $tablename);
            }
        }
        upgrade_plugin_savepoint(true, 2026120601, 'local', 'crea');
    }

    if ($oldversion < 2026120602) {
        // S3: fixed versions and files of block 1 (T1, decision S3-1).
        $file = __DIR__ . '/install.xml';
        foreach (['local_crea_version', 'local_crea_file'] as $tablename) {
            if (!$dbman->table_exists($tablename)) {
                $dbman->install_one_table_from_xmldb_file($file, $tablename);
            }
        }
        upgrade_plugin_savepoint(true, 2026120602, 'local', 'crea');
    }

    return true;
}

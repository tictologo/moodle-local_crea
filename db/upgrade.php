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

    if ($oldversion < 2026120700) {
        // S4: data of the initiative and its programming (RF-C01-001, RF-C01-002; decision S4-3).
        $table = new xmldb_table('local_crea_project');
        $fields = [
            new xmldb_field('subjectcode', XMLDB_TYPE_CHAR, '20', null, null, null, null, 'templateid'),
            new xmldb_field('syllabusunitid', XMLDB_TYPE_INTEGER, '10', null, null, null, null, 'subjectcode'),
            new xmldb_field('timereceived', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'syllabusunitid'),
            new xmldb_field('syllabusstate', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'unconfirmed', 'timereceived'),
            new xmldb_field('academichours', XMLDB_TYPE_INTEGER, '10', null, null, null, null, 'syllabusstate'),
            new xmldb_field('assessment', XMLDB_TYPE_TEXT, null, null, null, null, null, 'academichours'),
            new xmldb_field('nodependencies', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0', 'assessment'),
        ];
        foreach ($fields as $field) {
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }
        }
        $file = __DIR__ . '/install.xml';
        foreach (['local_crea_commitment', 'local_crea_dependency'] as $tablename) {
            if (!$dbman->table_exists($tablename)) {
                $dbman->install_one_table_from_xmldb_file($file, $tablename);
            }
        }
        upgrade_plugin_savepoint(true, 2026120700, 'local', 'crea');
    }

    if ($oldversion < 2026120702) {
        // S6: operational dates, decisions on a project and the institutional calendar (RF-C01-007, RN-021; S6-1).
        $table = new xmldb_table('local_crea_commitment');
        $field = new xmldb_field('title', XMLDB_TYPE_CHAR, '255', null, null, null, null, 'objectid');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        $file = __DIR__ . '/install.xml';
        foreach (['local_crea_decision', 'local_crea_holiday'] as $tablename) {
            if (!$dbman->table_exists($tablename)) {
                $dbman->install_one_table_from_xmldb_file($file, $tablename);
            }
        }
        upgrade_plugin_savepoint(true, 2026120702, 'local', 'crea');
    }

    if ($oldversion < 2026120704) {
        // S8: versions of institutional template families (RF-C02-004, RN-029; S8-1).
        if (!$dbman->table_exists('local_crea_template')) {
            $dbman->install_one_table_from_xmldb_file(__DIR__ . '/install.xml', 'local_crea_template');
        }
        upgrade_plugin_savepoint(true, 2026120704, 'local', 'crea');
    }

    if ($oldversion < 2026120705) {
        // S9: curricular source by version and its objectives (RF-C02-001, RF-C02-002; S9-1).
        foreach (['local_crea_curricular', 'local_crea_objective'] as $tablename) {
            if (!$dbman->table_exists($tablename)) {
                $dbman->install_one_table_from_xmldb_file(__DIR__ . '/install.xml', $tablename);
            }
        }
        upgrade_plugin_savepoint(true, 2026120705, 'local', 'crea');
    }

    if ($oldversion < 2026120706) {
        // S9, review by Codex: operation keys of the registration wizard (S9-9).
        if (!$dbman->table_exists('local_crea_operation')) {
            $dbman->install_one_table_from_xmldb_file(__DIR__ . '/install.xml', 'local_crea_operation');
        }
        upgrade_plugin_savepoint(true, 2026120706, 'local', 'crea');
    }

    if ($oldversion < 2026120707) {
        // S10: reason and scope of a curricular version after the first (RF-C02-003, S10-1).
        $table = new xmldb_table('local_crea_curricular');
        $fields = [
            new xmldb_field('reason', XMLDB_TYPE_TEXT, null, null, null, null, null, 'templateid'),
            new xmldb_field('scopenote', XMLDB_TYPE_TEXT, null, null, null, null, null, 'reason'),
        ];
        foreach ($fields as $field) {
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }
        }
        upgrade_plugin_savepoint(true, 2026120707, 'local', 'crea');
    }

    if ($oldversion < 2026120708) {
        // S11: modules of the design with a stable identity (RF-C03-001, S11-1).
        if (!$dbman->table_exists('local_crea_module')) {
            $dbman->install_one_table_from_xmldb_file(__DIR__ . '/install.xml', 'local_crea_module');
        }
        // Projects that already started keep the modules of the source they adopted (S11-2).
        \local_crea\local\design\module_service::materialize_started();
        upgrade_plugin_savepoint(true, 2026120708, 'local', 'crea');
    }

    if ($oldversion < 2026120709) {
        // S12: lessons, activities and pages of the design with a stable identity (RF-C03-002, S12-1).
        foreach (['local_crea_activity', 'local_crea_page'] as $name) {
            if (!$dbman->table_exists($name)) {
                $dbman->install_one_table_from_xmldb_file(__DIR__ . '/install.xml', $name);
            }
        }
        upgrade_plugin_savepoint(true, 2026120709, 'local', 'crea');
    }

    if ($oldversion < 2026120710) {
        // S13: contribution of each summative activity to the integral matrix (RF-C03-003, RN-016, S13-1).
        if (!$dbman->table_exists('local_crea_contribution')) {
            $dbman->install_one_table_from_xmldb_file(__DIR__ . '/install.xml', 'local_crea_contribution');
        }
        upgrade_plugin_savepoint(true, 2026120710, 'local', 'crea');
    }

    if ($oldversion < 2026120712) {
        // S15: transversal components and general resources without an artificial module (RF-C03-005/006, S15-1).
        foreach (['local_crea_component', 'local_crea_need'] as $name) {
            if (!$dbman->table_exists($name)) {
                $dbman->install_one_table_from_xmldb_file(__DIR__ . '/install.xml', $name);
            }
        }
        upgrade_plugin_savepoint(true, 2026120712, 'local', 'crea');
    }

    if ($oldversion < 2026120800) {
        // S17: observations with their cycle, returns and local blocks (RF-C03-008, RN-028, S17-1).
        if (!$dbman->table_exists('local_crea_observation')) {
            $dbman->install_one_table_from_xmldb_file(__DIR__ . '/install.xml', 'local_crea_observation');
        }
        upgrade_plugin_savepoint(true, 2026120800, 'local', 'crea');
    }

    if ($oldversion < 2026120802) {
        // Codex S16–S18 H7: «number» is a reserved word in Oracle. The numbers and the acts that cite them stay.
        $table = new xmldb_table('local_crea_observation');
        $field = new xmldb_field('number', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null, 'uuid');
        if ($dbman->field_exists($table, $field)) {
            $old = new xmldb_index('projectid_number', XMLDB_INDEX_UNIQUE, ['projectid', 'number']);
            if ($dbman->index_exists($table, $old)) {
                $dbman->drop_index($table, $old);
            }
            $dbman->rename_field($table, $field, 'obsnumber');
        }
        // Outside the rename: a retry after a failure between both changes still creates the index (Codex F7 H5).
        $new = new xmldb_index('projectid_obsnumber', XMLDB_INDEX_UNIQUE, ['projectid', 'obsnumber']);
        if ($dbman->table_exists($table) && !$dbman->index_exists($table, $new)) {
            $dbman->add_index($table, $new);
        }
        upgrade_plugin_savepoint(true, 2026120802, 'local', 'crea');
    }

    if ($oldversion < 2026120803) {
        // S19: inbox of pending items and log of notices (RF-C07-001 a 003, T1 «Avisos», S19-1).
        foreach (['local_crea_pending', 'local_crea_notice_log'] as $name) {
            if (!$dbman->table_exists($name)) {
                $dbman->install_one_table_from_xmldb_file(__DIR__ . '/install.xml', $name);
            }
        }
        upgrade_plugin_savepoint(true, 2026120803, 'local', 'crea');
    }

    return true;
}

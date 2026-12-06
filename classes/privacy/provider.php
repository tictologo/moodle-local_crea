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

namespace local_crea\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;

/**
 * Privacy provider for local_crea (T1 «Privacidad», DT-6).
 *
 * Everything lives in the system context. Export gives the person all their enablements,
 * assignments and acts. Deletion follows DT-6: enablements, assignments and acts are formal
 * evidence that other people need (RN-007, RN-019), so they are kept; the non formal data that
 * DT-6 allows to delete (preferences, read marks, notice log, uncited drafts) arrives with its
 * tables in later sessions and is deleted here then. DT-6 still waits for the legal criterion.
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider {
    /** @var array User fields of each table, as declared in the metadata. */
    private const USERFIELDS = [
        'local_crea_scope' => ['usermodified'],
        'local_crea_enablement' => ['userid', 'grantedby', 'revokedby', 'declaredby', 'recordedby'],
        'local_crea_project' => ['usermodified'],
        'local_crea_assignment' => ['userid', 'assignedby'],
        'local_crea_act' => ['userid'],
    ];

    /**
     * Describe the personal data stored by the plugin.
     *
     * @param collection $collection
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table('local_crea_scope', [
            'usermodified' => 'privacy:metadata:scope:usermodified',
            'timemodified' => 'privacy:metadata:timemodified',
        ], 'privacy:metadata:scope');
        $collection->add_database_table('local_crea_enablement', [
            'userid' => 'privacy:metadata:enablement:userid',
            'func' => 'privacy:metadata:func',
            'timestart' => 'privacy:metadata:timestart',
            'timeend' => 'privacy:metadata:timeend',
            'grantedby' => 'privacy:metadata:enablement:grantedby',
            'reason' => 'privacy:metadata:reason',
            'timerevoked' => 'privacy:metadata:enablement:timerevoked',
            'revokedby' => 'privacy:metadata:enablement:revokedby',
            'availability' => 'privacy:metadata:enablement:availability',
            'declaredby' => 'privacy:metadata:enablement:declaredby',
            'recordedby' => 'privacy:metadata:enablement:recordedby',
            'timedeclared' => 'privacy:metadata:timedeclared',
        ], 'privacy:metadata:enablement');
        $collection->add_database_table('local_crea_project', [
            'usermodified' => 'privacy:metadata:project:usermodified',
            'timemodified' => 'privacy:metadata:timemodified',
        ], 'privacy:metadata:project');
        $collection->add_database_table('local_crea_assignment', [
            'userid' => 'privacy:metadata:assignment:userid',
            'func' => 'privacy:metadata:func',
            'combined' => 'privacy:metadata:assignment:combined',
            'competence' => 'privacy:metadata:assignment:competence',
            'timestart' => 'privacy:metadata:timestart',
            'timeend' => 'privacy:metadata:timeend',
            'assignedby' => 'privacy:metadata:assignment:assignedby',
            'reason' => 'privacy:metadata:reason',
        ], 'privacy:metadata:assignment');
        $collection->add_database_table('local_crea_act', [
            'userid' => 'privacy:metadata:act:userid',
            'func' => 'privacy:metadata:func',
            'action' => 'privacy:metadata:act:action',
            'reason' => 'privacy:metadata:reason',
            'informant' => 'privacy:metadata:act:informant',
            'payload' => 'privacy:metadata:act:payload',
            'timecreated' => 'privacy:metadata:act:timecreated',
        ], 'privacy:metadata:act');
        return $collection;
    }

    /**
     * Contexts with data of the user: the system context when any row mentions them.
     *
     * @param int $userid
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        $contextlist = new contextlist();
        if (self::user_has_data($userid)) {
            $contextlist->add_system_context();
        }
        return $contextlist;
    }

    /**
     * Users with data in a context.
     *
     * @param userlist $userlist
     */
    public static function get_users_in_context(userlist $userlist): void {
        if ($userlist->get_context()->contextlevel != CONTEXT_SYSTEM) {
            return;
        }
        foreach (self::USERFIELDS as $table => $fields) {
            foreach ($fields as $field) {
                $userlist->add_from_sql($field, "SELECT {$field} FROM {{$table}} WHERE {$field} > 0", []);
            }
        }
    }

    /**
     * Export the data of the user.
     *
     * @param approved_contextlist $contextlist
     */
    public static function export_user_data(approved_contextlist $contextlist): void {
        global $DB;

        $userid = (int)$contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            if ($context->contextlevel != CONTEXT_SYSTEM) {
                continue;
            }
            $base = [get_string('pluginname', 'local_crea')];

            $enablements = $DB->get_records_select(
                'local_crea_enablement',
                'userid = :u1 OR grantedby = :u2 OR revokedby = :u3 OR declaredby = :u4 OR recordedby = :u5',
                ['u1' => $userid, 'u2' => $userid, 'u3' => $userid, 'u4' => $userid, 'u5' => $userid],
                'id ASC'
            );
            $data = array_values(array_map(fn($e) => (object)[
                'scopeid' => (int)$e->scopeid,
                'userid' => (int)$e->userid,
                'func' => $e->func,
                'timestart' => \core_privacy\local\request\transform::datetime($e->timestart),
                'timeend' => $e->timeend ? \core_privacy\local\request\transform::datetime($e->timeend) : null,
                'grantedby' => (int)$e->grantedby,
                'reason' => $e->reason,
                'timerevoked' => $e->timerevoked ? \core_privacy\local\request\transform::datetime($e->timerevoked) : null,
                'revokedby' => (int)$e->revokedby,
                'availability' => $e->availability,
            ], $enablements));
            if ($data) {
                writer::with_context($context)->export_data(array_merge($base, [get_string(
                    'privacy:enablements',
                    'local_crea'
                )]), (object)['enablements' => $data]);
            }

            $assignments = $DB->get_records_select(
                'local_crea_assignment',
                'userid = :u1 OR assignedby = :u2',
                ['u1' => $userid, 'u2' => $userid],
                'id ASC'
            );
            $data = array_values(array_map(fn($a) => (object)[
                'projectid' => (int)$a->projectid,
                'userid' => (int)$a->userid,
                'func' => $a->func,
                'combined' => \core_privacy\local\request\transform::yesno($a->combined),
                'competence' => $a->competence,
                'timestart' => \core_privacy\local\request\transform::datetime($a->timestart),
                'timeend' => $a->timeend ? \core_privacy\local\request\transform::datetime($a->timeend) : null,
                'assignedby' => (int)$a->assignedby,
                'reason' => $a->reason,
            ], $assignments));
            if ($data) {
                writer::with_context($context)->export_data(array_merge($base, [get_string(
                    'privacy:assignments',
                    'local_crea'
                )]), (object)['assignments' => $data]);
            }

            $acts = $DB->get_records('local_crea_act', ['userid' => $userid], 'id ASC');
            $data = array_values(array_map(fn($a) => (object)[
                'projectid' => $a->projectid,
                'objecttype' => $a->objecttype,
                'objectid' => (int)$a->objectid,
                'action' => $a->action,
                'func' => $a->func,
                'result' => $a->result,
                'reason' => $a->reason,
                'payload' => $a->payload,
                'sha256' => $a->sha256,
                'timecreated' => \core_privacy\local\request\transform::datetime($a->timecreated),
            ], $acts));
            if ($data) {
                writer::with_context($context)->export_data(array_merge($base, [get_string(
                    'privacy:acts',
                    'local_crea'
                )]), (object)['acts' => $data]);
            }
        }
    }

    /**
     * Delete all data in a context. Formal records are kept (DT-6): nothing to delete yet.
     *
     * @param \context $context
     */
    public static function delete_data_for_all_users_in_context(\context $context): void {
        // DT-6: enablements, assignments and acts are formal evidence and are kept.
    }

    /**
     * Delete the data of one user. Formal records are kept (DT-6): nothing to delete yet.
     *
     * @param approved_contextlist $contextlist
     */
    public static function delete_data_for_user(approved_contextlist $contextlist): void {
        // DT-6: enablements, assignments and acts are formal evidence and are kept.
    }

    /**
     * Delete the data of several users. Formal records are kept (DT-6): nothing to delete yet.
     *
     * @param approved_userlist $userlist
     */
    public static function delete_data_for_users(approved_userlist $userlist): void {
        // DT-6: enablements, assignments and acts are formal evidence and are kept.
    }

    /**
     * Whether any table mentions the user.
     *
     * @param int $userid
     * @return bool
     */
    private static function user_has_data(int $userid): bool {
        global $DB;

        foreach (self::USERFIELDS as $table => $fields) {
            foreach ($fields as $field) {
                if ($DB->record_exists($table, [$field => $userid])) {
                    return true;
                }
            }
        }
        return false;
    }
}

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
 * assignments, acts, presented versions and files. Deletion follows DT-6: enablements, assignments,
 * acts, versions and cited files are formal evidence that other people need (RN-007, RN-019), so
 * they are kept; the person's uncited drafts (draft or withdrawn, never cited) are deleted with their
 * bytes, the only path of CREA that removes a file (S3-4). Preferences, read marks and the notice
 * log arrive with their tables in later sessions. DT-6 still waits for the legal criterion.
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
        'local_crea_version' => ['presentedby'],
        'local_crea_file' => ['userid'],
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
        $collection->add_database_table('local_crea_version', [
            'presentedby' => 'privacy:metadata:version:presentedby',
            'timepresented' => 'privacy:metadata:version:timepresented',
            'snapshot' => 'privacy:metadata:version:snapshot',
        ], 'privacy:metadata:version');
        $collection->add_database_table('local_crea_file', [
            'userid' => 'privacy:metadata:file:userid',
            'purpose' => 'privacy:metadata:file:purpose',
            'filename' => 'privacy:metadata:file:filename',
            'status' => 'privacy:metadata:file:status',
            'timemodified' => 'privacy:metadata:timemodified',
        ], 'privacy:metadata:file');
        $collection->add_subsystem_link('core_files', [], 'privacy:metadata:filearea');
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

            $versions = $DB->get_records('local_crea_version', ['presentedby' => $userid], 'id ASC');
            $data = array_values(array_map(fn($v) => (object)[
                'projectid' => (int)$v->projectid,
                'objecttype' => $v->objecttype,
                'objectid' => (int)$v->objectid,
                'version' => (int)$v->version,
                'sha256' => $v->sha256,
                'changeclass' => $v->changeclass,
                'timepresented' => \core_privacy\local\request\transform::datetime($v->timepresented),
            ], $versions));
            if ($data) {
                writer::with_context($context)->export_data(array_merge($base, [get_string(
                    'privacy:versions',
                    'local_crea'
                )]), (object)['versions' => $data]);
            }

            $files = $DB->get_records('local_crea_file', ['userid' => $userid], 'id ASC');
            $filespath = array_merge($base, [get_string('privacy:files', 'local_crea')]);
            $data = [];
            foreach ($files as $f) {
                $data[] = (object)[
                    'projectid' => (int)$f->projectid,
                    'objecttype' => $f->objecttype,
                    'objectid' => (int)$f->objectid,
                    'purpose' => $f->purpose,
                    'filename' => $f->filename,
                    'sha256' => $f->sha256,
                    'status' => $f->status,
                    'timecreated' => \core_privacy\local\request\transform::datetime($f->timecreated),
                ];
                writer::with_context($context)->export_area_files($filespath, 'local_crea', $f->filearea, (int)$f->id);
            }
            if ($data) {
                writer::with_context($context)->export_data($filespath, (object)['files' => $data]);
            }
        }
    }

    /**
     * Delete all data in a context: every uncited draft (DT-6). Formal records are kept.
     *
     * @param \context $context
     */
    public static function delete_data_for_all_users_in_context(\context $context): void {
        if ($context->contextlevel != CONTEXT_SYSTEM) {
            return;
        }
        self::delete_uncited_drafts(null);
    }

    /**
     * Delete the data of one user: their uncited drafts (DT-6). Formal records are kept.
     *
     * @param approved_contextlist $contextlist
     */
    public static function delete_data_for_user(approved_contextlist $contextlist): void {
        foreach ($contextlist->get_contexts() as $context) {
            if ($context->contextlevel == CONTEXT_SYSTEM) {
                self::delete_uncited_drafts([(int)$contextlist->get_user()->id]);
            }
        }
    }

    /**
     * Delete the data of several users: their uncited drafts (DT-6). Formal records are kept.
     *
     * @param approved_userlist $userlist
     */
    public static function delete_data_for_users(approved_userlist $userlist): void {
        if ($userlist->get_context()->contextlevel != CONTEXT_SYSTEM) {
            return;
        }
        self::delete_uncited_drafts(array_map('intval', $userlist->get_userids()));
    }

    /**
     * Delete drafts that no act ever cited, with their bytes. Cited files are formal evidence and stay.
     *
     * @param int[]|null $userids Authors; null = everyone.
     */
    private static function delete_uncited_drafts(?array $userids): void {
        global $DB;

        if ($userids === []) {
            return;
        }
        $select = 'citedbyact IS NULL AND status <> :cited';
        $params = ['cited' => 'cited'];
        if ($userids !== null) {
            [$insql, $inparams] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED, 'u');
            $select .= " AND userid $insql";
            $params += $inparams;
        }
        foreach ($DB->get_records_select('local_crea_file', $select, $params, 'id ASC', 'id, projectid') as $candidate) {
            self::delete_uncited_draft((int)$candidate->projectid, (int)$candidate->id);
        }
    }

    /**
     * Delete one draft if, read again under the project lock, it is still a draft no act ever cited
     * and no correction replaced. The lock is the one of project_guard::write(): a citation in
     * progress finishes first and the draft then survives (Codex S1–S3 #1).
     *
     * @param int $projectid
     * @param int $fileid
     * @return bool Whether it was deleted.
     */
    public static function delete_uncited_draft(int $projectid, int $fileid): bool {
        return (bool)\local_crea\local\project\project_guard::service($projectid, function () use ($fileid) {
            global $DB;

            $file = $DB->get_record('local_crea_file', ['id' => $fileid]);
            if (!$file || $file->citedbyact !== null || $file->status === 'cited') {
                return false;
            }
            if ($DB->record_exists('local_crea_file', ['replacesid' => $file->id])) {
                return false;
            }
            // Row first, then bytes, both before the lock is released.
            $DB->delete_records('local_crea_file', ['id' => $file->id]);
            get_file_storage()->delete_area_files(
                \context_system::instance()->id,
                'local_crea',
                $file->filearea,
                (int)$file->id
            );
            return true;
        });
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

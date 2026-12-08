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
 * assignments, acts, presented versions and files. Deletion deletes nothing: Alejandro decided on
 * 6 Dec 2026 (DT-6) that all information is kept, because it is part of the contractual record of
 * the employees who work in CREA. No path of CREA removes a file or a formal record.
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
        'local_crea_commitment' => ['responsibleid', 'usermodified'],
        'local_crea_dependency' => ['responsibleid', 'usermodified'],
        'local_crea_decision' => ['proposerid', 'decidedby', 'usermodified'],
        'local_crea_holiday' => ['publishedby', 'usermodified'],
        'local_crea_template' => ['preparedby', 'publishedby', 'withdrawnby', 'usermodified'],
        'local_crea_curricular' => ['adoptedby', 'usermodified'],
        'local_crea_operation' => ['userid'],
        'local_crea_observation' => ['authorid', 'responsibleid', 'reviewerid'],
        'local_crea_pending' => ['responsibleid', 'creatorid', 'resolvedby'],
        'local_crea_notice_log' => ['userid'],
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
        $collection->add_database_table('local_crea_commitment', [
            'responsibleid' => 'privacy:metadata:commitment:responsibleid',
            'usermodified' => 'privacy:metadata:commitment:usermodified',
            'datecurrent' => 'privacy:metadata:commitment:datecurrent',
            'title' => 'privacy:metadata:commitment:title',
            'timemodified' => 'privacy:metadata:timemodified',
        ], 'privacy:metadata:commitment');
        $collection->add_database_table('local_crea_dependency', [
            'responsibleid' => 'privacy:metadata:dependency:responsibleid',
            'usermodified' => 'privacy:metadata:dependency:usermodified',
            'statement' => 'privacy:metadata:dependency:statement',
            'responsiblename' => 'privacy:metadata:dependency:responsiblename',
            'timemodified' => 'privacy:metadata:timemodified',
        ], 'privacy:metadata:dependency');
        $collection->add_database_table('local_crea_decision', [
            'proposerid' => 'privacy:metadata:decision:proposerid',
            'reason' => 'privacy:metadata:reason',
            'targetdate' => 'privacy:metadata:decision:targetdate',
            'conditions' => 'privacy:metadata:decision:conditions',
            'decidedby' => 'privacy:metadata:decision:decidedby',
            'timedecided' => 'privacy:metadata:decision:timedecided',
            'usermodified' => 'privacy:metadata:decision:usermodified',
            'timemodified' => 'privacy:metadata:timemodified',
        ], 'privacy:metadata:decision');
        $collection->add_database_table('local_crea_holiday', [
            'publishedby' => 'privacy:metadata:holiday:publishedby',
            'description' => 'privacy:metadata:holiday:description',
            'usermodified' => 'privacy:metadata:holiday:usermodified',
            'timemodified' => 'privacy:metadata:timemodified',
        ], 'privacy:metadata:holiday');
        $collection->add_database_table('local_crea_template', [
            'preparedby' => 'privacy:metadata:template:preparedby',
            'publishedby' => 'privacy:metadata:template:publishedby',
            'withdrawnby' => 'privacy:metadata:template:withdrawnby',
            'withdrawreason' => 'privacy:metadata:template:withdrawreason',
            'usermodified' => 'privacy:metadata:template:usermodified',
            'timemodified' => 'privacy:metadata:timemodified',
        ], 'privacy:metadata:template');
        $collection->add_database_table('local_crea_curricular', [
            'adoptedby' => 'privacy:metadata:curricular:adoptedby',
            'usermodified' => 'privacy:metadata:curricular:usermodified',
            'reason' => 'privacy:metadata:curricular:reason',
            'timemodified' => 'privacy:metadata:timemodified',
        ], 'privacy:metadata:curricular');
        $collection->add_database_table('local_crea_operation', [
            'userid' => 'privacy:metadata:operation:userid',
            'timecreated' => 'privacy:metadata:operation:timecreated',
        ], 'privacy:metadata:operation');
        $collection->add_database_table('local_crea_observation', [
            'authorid' => 'privacy:metadata:observation:authorid',
            'responsibleid' => 'privacy:metadata:observation:responsibleid',
            'reviewerid' => 'privacy:metadata:observation:reviewerid',
            'statement' => 'privacy:metadata:observation:statement',
            'evidence' => 'privacy:metadata:observation:evidence',
            'timemodified' => 'privacy:metadata:timemodified',
        ], 'privacy:metadata:observation');
        $collection->add_database_table('local_crea_pending', [
            'responsibleid' => 'privacy:metadata:pending:responsibleid',
            'creatorid' => 'privacy:metadata:pending:creatorid',
            'resolvedby' => 'privacy:metadata:pending:resolvedby',
            'timeread' => 'privacy:metadata:pending:timeread',
            'timemodified' => 'privacy:metadata:timemodified',
        ], 'privacy:metadata:pending');
        $collection->add_database_table('local_crea_notice_log', [
            'userid' => 'privacy:metadata:notice_log:userid',
            'step' => 'privacy:metadata:notice_log:step',
            'result' => 'privacy:metadata:notice_log:result',
        ], 'privacy:metadata:notice_log');
        $collection->add_subsystem_link('core_message', [], 'privacy:metadata:messages');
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
                'declaredby' => (int)$e->declaredby,
                'recordedby' => (int)$e->recordedby,
                'timedeclared' => $e->timedeclared ? \core_privacy\local\request\transform::datetime($e->timedeclared) : null,
            ], $enablements));
            if ($data) {
                writer::with_context($context)->export_data(array_merge($base, [get_string(
                    'privacy:enablements',
                    'local_crea'
                )]), (object)['enablements' => $data]);
            }

            // Provenance of the availability declared about the person, also when a leader recorded it (S9-12).
            $own = array_values(array_map(
                fn($e) => (int)$e->id,
                array_filter($enablements, fn($e) => (int)$e->userid === $userid)
            ));
            $declarations = [];
            if ($own) {
                [$insql, $params] = $DB->get_in_or_equal($own, SQL_PARAMS_NAMED);
                $declarations = $DB->get_records_select(
                    'local_crea_act',
                    "objecttype = 'enablement' AND action = 'availability' AND objectid {$insql}",
                    $params,
                    'id ASC'
                );
            }
            $data = array_values(array_map(function ($a) {
                $payload = json_decode((string)$a->payload, true) ?: [];
                return (object)[
                    'availability' => $payload['after']['availability'] ?? null,
                    'declaredby' => (int)($payload['after']['declaredby'] ?? 0),
                    'recordedby' => (int)$a->userid,
                    'source' => $a->informant,
                    'timedeclared' => $a->timedeclared ? \core_privacy\local\request\transform::datetime($a->timedeclared) : null,
                    'timecreated' => \core_privacy\local\request\transform::datetime($a->timecreated),
                ];
            }, $declarations));
            if ($data) {
                writer::with_context($context)->export_data(array_merge($base, [get_string(
                    'privacy:availability',
                    'local_crea'
                )]), (object)['availability' => $data]);
            }

            $operations = $DB->get_records('local_crea_operation', ['userid' => $userid], 'id ASC');
            $data = array_values(array_map(fn($o) => (object)[
                'projectid' => (int)$o->projectid,
                'scopeid' => (int)$o->scopeid,
                'timecreated' => \core_privacy\local\request\transform::datetime($o->timecreated),
            ], $operations));
            if ($data) {
                writer::with_context($context)->export_data(array_merge($base, [get_string(
                    'privacy:operations',
                    'local_crea'
                )]), (object)['operations' => $data]);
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

            $commitments = $DB->get_records_select(
                'local_crea_commitment',
                'responsibleid = :u1 OR usermodified = :u2',
                ['u1' => $userid, 'u2' => $userid],
                'id ASC'
            );
            $data = array_values(array_map(fn($c) => (object)[
                'projectid' => (int)$c->projectid,
                'kind' => $c->kind,
                'title' => $c->title,
                'dateoriginal' => $c->dateoriginal ? \core_privacy\local\request\transform::date($c->dateoriginal) : null,
                'datecurrent' => $c->datecurrent ? \core_privacy\local\request\transform::date($c->datecurrent) : null,
                'responsibleid' => (int)$c->responsibleid,
                'status' => $c->status,
                'timemodified' => \core_privacy\local\request\transform::datetime($c->timemodified),
            ], $commitments));
            if ($data) {
                writer::with_context($context)->export_data(array_merge($base, [get_string(
                    'privacy:commitments',
                    'local_crea'
                )]), (object)['commitments' => $data]);
            }

            $dependencies = $DB->get_records_select(
                'local_crea_dependency',
                'responsibleid = :u1 OR usermodified = :u2',
                ['u1' => $userid, 'u2' => $userid],
                'id ASC'
            );
            $data = array_values(array_map(fn($d) => (object)[
                'projectid' => (int)$d->projectid,
                'statement' => $d->statement,
                'responsibleid' => (int)$d->responsibleid,
                'resolvecondition' => $d->resolvecondition,
                'status' => $d->status,
                'timemodified' => \core_privacy\local\request\transform::datetime($d->timemodified),
            ], $dependencies));
            if ($data) {
                writer::with_context($context)->export_data(array_merge($base, [get_string(
                    'privacy:dependencies',
                    'local_crea'
                )]), (object)['dependencies' => $data]);
            }

            $decisions = $DB->get_records_select(
                'local_crea_decision',
                'proposerid = :u1 OR decidedby = :u2 OR usermodified = :u3',
                ['u1' => $userid, 'u2' => $userid, 'u3' => $userid],
                'id ASC'
            );
            $data = array_values(array_map(fn($d) => (object)[
                'projectid' => (int)$d->projectid,
                'kind' => $d->kind,
                'proposerid' => (int)$d->proposerid,
                'reason' => $d->reason,
                'targetdate' => $d->targetdate ? \core_privacy\local\request\transform::date($d->targetdate) : null,
                'status' => $d->status,
                'conditions' => $d->conditions,
                'decidedby' => (int)$d->decidedby,
                'timedecided' => $d->timedecided ? \core_privacy\local\request\transform::datetime($d->timedecided) : null,
                'timecreated' => \core_privacy\local\request\transform::datetime($d->timecreated),
            ], $decisions));
            if ($data) {
                writer::with_context($context)->export_data(array_merge($base, [get_string(
                    'privacy:decisions',
                    'local_crea'
                )]), (object)['decisions' => $data]);
            }

            $days = $DB->get_records_select(
                'local_crea_holiday',
                'publishedby = :u1 OR usermodified = :u2',
                ['u1' => $userid, 'u2' => $userid],
                'day ASC'
            );
            $data = array_values(array_map(fn($h) => (object)[
                'day' => (int)$h->day,
                'kind' => $h->kind,
                'description' => $h->description,
                'status' => $h->status,
                'publishedby' => (int)$h->publishedby,
                'timemodified' => \core_privacy\local\request\transform::datetime($h->timemodified),
            ], $days));
            if ($data) {
                writer::with_context($context)->export_data(array_merge($base, [get_string(
                    'privacy:calendar',
                    'local_crea'
                )]), (object)['calendar' => $data]);
            }

            $templates = $DB->get_records_select(
                'local_crea_template',
                'preparedby = :u1 OR publishedby = :u2 OR withdrawnby = :u3 OR usermodified = :u4',
                ['u1' => $userid, 'u2' => $userid, 'u3' => $userid, 'u4' => $userid],
                'familyidnumber ASC, version ASC'
            );
            $data = array_values(array_map(fn($t) => (object)[
                'family' => $t->familyidnumber,
                'version' => (int)$t->version,
                'package' => $t->packageref,
                'status' => $t->status,
                'preparedby' => (int)$t->preparedby,
                'publishedby' => (int)$t->publishedby,
                'publishref' => $t->publishref,
                'withdrawnby' => (int)$t->withdrawnby,
                'withdrawreason' => $t->withdrawreason,
                'timemodified' => \core_privacy\local\request\transform::datetime($t->timemodified),
            ], $templates));
            if ($data) {
                writer::with_context($context)->export_data(array_merge($base, [get_string(
                    'privacy:templates',
                    'local_crea'
                )]), (object)['templates' => $data]);
            }

            $sources = $DB->get_records_select(
                'local_crea_curricular',
                'adoptedby = :u1 OR usermodified = :u2',
                ['u1' => $userid, 'u2' => $userid],
                'projectid ASC, version ASC'
            );
            $data = array_values(array_map(fn($c) => (object)[
                'projectid' => (int)$c->projectid,
                'version' => (int)$c->version,
                'origin' => $c->origin,
                'status' => $c->status,
                'docversion' => $c->docversion,
                'adoptedby' => (int)$c->adoptedby,
                'timeadopted' => $c->timeadopted ? \core_privacy\local\request\transform::datetime($c->timeadopted) : null,
                'timemodified' => \core_privacy\local\request\transform::datetime($c->timemodified),
            ], $sources));
            if ($data) {
                writer::with_context($context)->export_data(array_merge($base, [get_string(
                    'privacy:curricular',
                    'local_crea'
                )]), (object)['curricular' => $data]);
            }

            $observations = $DB->get_records_select(
                'local_crea_observation',
                'authorid = :u1 OR responsibleid = :u2 OR reviewerid = :u3',
                ['u1' => $userid, 'u2' => $userid, 'u3' => $userid],
                'projectid ASC, obsnumber ASC'
            );
            // The stable identities of what was observed, so that two observations on different activities of the
            // same version can be told apart (Codex S16–S18 H8).
            $objectuuid = function (\stdClass $o) use ($DB): string {
                $table = $o->objecttype === 'component' ? 'local_crea_component'
                    : ($o->objecttype === 'need' ? 'local_crea_need' : 'local_crea_module');
                return (string)$DB->get_field($table, 'uuid', ['id' => $o->objectid]);
            };
            $data = array_values(array_map(fn($o) => (object)[
                'projectid' => (int)$o->projectid,
                'uuid' => $o->uuid,
                'number' => (int)$o->obsnumber,
                'objecttype' => $o->objecttype,
                'objectid' => (int)$o->objectid,
                'objectuuid' => $objectuuid($o),
                'itemtype' => $o->itemtype,
                'itemuuid' => $o->itemuuid,
                'version' => (int)$o->version,
                'versionid' => $o->versionid !== null ? (int)$o->versionid : null,
                'category' => $o->category,
                'severity' => $o->severity,
                'statement' => $o->statement,
                'evidence' => $o->evidence,
                'authorid' => (int)$o->authorid,
                'responsibleid' => (int)$o->responsibleid,
                'reviewerid' => (int)$o->reviewerid,
                'status' => $o->status,
                'timecreated' => \core_privacy\local\request\transform::datetime($o->timecreated),
            ], $observations));
            if ($data) {
                writer::with_context($context)->export_data(array_merge($base, [get_string(
                    'privacy:observations',
                    'local_crea'
                )]), (object)['observations' => $data]);
            }

            $pending = $DB->get_records_select(
                'local_crea_pending',
                'responsibleid = :u1 OR creatorid = :u2 OR resolvedby = :u3',
                ['u1' => $userid, 'u2' => $userid, 'u3' => $userid],
                'id ASC'
            );
            $data = array_values(array_map(fn($p) => (object)[
                'projectid' => (int)$p->projectid,
                'action' => $p->action,
                'objecttype' => $p->objecttype,
                'objectid' => (int)$p->objectid,
                'objectversion' => (int)$p->objectversion,
                'object' => $p->objectlabel,
                'func' => $p->func,
                'responsibleid' => (int)$p->responsibleid,
                'creatorid' => (int)$p->creatorid,
                'resolvedby' => (int)$p->resolvedby,
                'status' => $p->status,
                'closecause' => $p->closecause,
                'duedate' => $p->duedate ? \core_privacy\local\request\transform::datetime($p->duedate) : null,
                'timeread' => $p->timeread ? \core_privacy\local\request\transform::datetime($p->timeread) : null,
                'timecreated' => \core_privacy\local\request\transform::datetime($p->timecreated),
            ], $pending));
            $notices = $DB->get_records('local_crea_notice_log', ['userid' => $userid], 'id ASC');
            $sent = array_values(array_map(fn($n) => (object)[
                'pendingid' => (int)$n->pendingid,
                'kind' => $n->kind,
                'step' => $n->step,
                'channel' => $n->channel,
                'result' => $n->result,
                'timesent' => $n->timesent ? \core_privacy\local\request\transform::datetime($n->timesent) : null,
            ], $notices));
            if ($data || $sent) {
                writer::with_context($context)->export_data(array_merge($base, [get_string(
                    'privacy:pending',
                    'local_crea'
                )]), (object)['pending' => $data, 'notices' => $sent]);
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
     * Delete all data in a context. Nothing is deleted: everything in CREA is part of the contractual
     * record of the people who work in it (DT-6, decided by Alejandro on 6 Dec 2026).
     *
     * @param \context $context
     */
    public static function delete_data_for_all_users_in_context(\context $context): void {
        // DT-6: all information is kept.
    }

    /**
     * Delete the data of one user. Nothing is deleted (DT-6).
     *
     * @param approved_contextlist $contextlist
     */
    public static function delete_data_for_user(approved_contextlist $contextlist): void {
        // DT-6: all information is kept.
    }

    /**
     * Delete the data of several users. Nothing is deleted (DT-6).
     *
     * @param approved_userlist $userlist
     */
    public static function delete_data_for_users(approved_userlist $userlist): void {
        // DT-6: all information is kept.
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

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

namespace local_crea\local\evidence;

use local_crea\local\access\access_service;
use local_crea\local\project\project_guard;

/**
 * Decides every download of a CREA file (T1 «Archivos», puerta de la etapa 0, S3-6).
 *
 * A file is served only when its row exists, its area and name match the URL, access_service grants
 * «consult» on its project, it is cited (a draft or a withdrawn file is served only to its author)
 * and its bytes still match the recorded SHA-256. Any other case answers the same «not found», so a
 * direct URL reveals neither the project nor the file (RN-008). Altered bytes are never served and
 * leave one act «file_altered» per file, however many times it is requested.
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class file_access {
    /**
     * Resolve a pluginfile request.
     *
     * @param \context $context Context of the URL.
     * @param string $filearea
     * @param array $args itemid, then the path and file name.
     * @param int|null $userid Requester; current user when null.
     * @return \stored_file|null The file to send as a download, or null for «not found».
     */
    public static function resolve(\context $context, string $filearea, array $args, ?int $userid = null): ?\stored_file {
        global $DB, $USER;

        $userid = $userid ?? (int)$USER->id;
        if ($context->contextlevel != CONTEXT_SYSTEM || !in_array($filearea, file_store::areas(), true) || count($args) < 2) {
            return null;
        }
        $itemid = (int)array_shift($args);
        $filename = (string)array_pop($args);
        $filepath = $args ? '/' . implode('/', $args) . '/' : '/';
        $row = $itemid > 0 ? $DB->get_record('local_crea_file', ['id' => $itemid]) : false;
        if (!$row || $row->filearea !== $filearea || $row->filename !== $filename || $filepath !== '/') {
            return null;
        }
        if (!access_service::can('consult', (int)$row->projectid, 0, $userid)) {
            return null;
        }
        // Drafts are personal until an act cites them (S3-6).
        if ($row->status !== 'cited' && (int)$row->userid !== $userid) {
            return null;
        }
        $file = file_store::stored_file($row);
        if (!$file || !file_store::intact($row)) {
            // Missing bytes are an alteration too (Codex S1–S3, question 3).
            self::alert($row, $userid, !$file);
            return null;
        }
        return $file;
    }

    /**
     * Record one «file_altered» per file. Runs as a service write under the project lock, so two
     * downloads at once cannot both record it (Codex S1–S3 #7); the requester's consult authority,
     * already checked, is what lets it run. A busy project simply skips the alert: the next download
     * records it.
     *
     * @param \stdClass $row
     * @param int $userid
     * @param bool $missing
     */
    private static function alert(\stdClass $row, int $userid, bool $missing): void {
        global $DB;

        try {
            project_guard::service((int)$row->projectid, function () use ($DB, $row, $userid, $missing) {
                $known = $DB->record_exists('local_crea_act', ['objecttype' => 'file', 'objectid' => (int)$row->id,
                    'action' => 'file_altered']);
                if ($known) {
                    return;
                }
                act_log::record([
                    'projectid' => (int)$row->projectid,
                    'objecttype' => 'file',
                    'objectid' => (int)$row->id,
                    'objectversion' => (int)$row->objectversion,
                    'action' => 'file_altered',
                    'func' => 'service',
                    'userid' => $userid,
                    'payload' => ['sha256' => $row->sha256, 'status' => $row->status, 'missing' => $missing],
                ]);
            });
        } catch (\local_crea\local\access\rule_exception $e) {
            if ($e->rule !== 'busy') {
                throw $e;
            }
        }
    }
}

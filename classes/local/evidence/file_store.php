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

use local_crea\local\access\grant;
use local_crea\local\access\rule_exception;
use local_crea\local\project\project_guard;

/**
 * Files of CREA with purpose, author, SHA-256 and citation (T1 «Archivos», RF-X-003, RF-X-009).
 *
 * Every file lives in the File API, system context, component local_crea, with itemid = id of its
 * row in local_crea_file (S3-2). States: draft (may be withdrawn by its author), cited (an act cites
 * it; it never changes again) and withdrawn (retired without deleting its bytes). There is no
 * delete and no purge, not even through the Privacy API (DT-6, S3-14).
 *
 * Every write runs inside project_guard (S3-7): the caller passes the grant it received.
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class file_store {
    /** @var string Component of every file. */
    public const COMPONENT = 'local_crea';

    /** @var int 50 MB: documents and evidence (RN-018). */
    private const DOCUMENT_BYTES = 52428800;

    /**
     * Purposes: File API area, initial limit in bytes (0 = internal, no user limit) and accepted
     * core_filetypes groups or extensions (RN-018: by purpose, never executables).
     */
    private const PURPOSES = [
        'snapshot' => ['area' => 'snapshot', 'maxbytes' => 0, 'types' => ['.json']],
        'evidence' => ['area' => 'evidence', 'maxbytes' => self::DOCUMENT_BYTES,
            'types' => ['document', 'spreadsheet', 'presentation', 'image', '.pdf']],
        'curricular_pdf' => ['area' => 'curricular', 'maxbytes' => self::DOCUMENT_BYTES, 'types' => ['.pdf']],
        'curricular_package' => ['area' => 'curricular', 'maxbytes' => self::DOCUMENT_BYTES,
            'types' => ['document', 'spreadsheet', 'presentation', 'image', '.pdf', '.json']],
        'template_package' => ['area' => 'template', 'maxbytes' => self::DOCUMENT_BYTES,
            'types' => ['document', 'spreadsheet', 'presentation', 'image', '.pdf', '.zip']],
    ];

    /**
     * File areas served by local_crea_pluginfile().
     *
     * @return string[]
     */
    public static function areas(): array {
        return array_values(array_unique(array_column(self::PURPOSES, 'area')));
    }

    /**
     * Effective size limit of a purpose: the smallest of CREA, the site and PHP (RN-018).
     *
     * @param string $purpose
     * @return int Bytes; 0 = no user limit (internal snapshots).
     */
    public static function limit(string $purpose): int {
        global $CFG;

        $rule = self::rule($purpose);
        if ($rule['maxbytes'] === 0) {
            return 0;
        }
        $configured = (int)get_config('local_crea', 'maxbytes_' . $purpose);
        $crea = $configured > 0 ? min($configured, $rule['maxbytes']) : $rule['maxbytes'];
        return (int)get_max_upload_file_size((int)($CFG->maxbytes ?? 0), $crea);
    }

    /**
     * Whether a file name is of a type accepted for a purpose (RN-018).
     *
     * @param string $purpose
     * @param string $filename
     * @return bool
     */
    public static function accepts(string $purpose, string $filename): bool {
        self::filelib();
        return file_extension_in_typegroup(clean_param($filename, PARAM_FILE), self::rule($purpose)['types']);
    }

    /**
     * Store a draft file from its bytes.
     *
     * Idempotent (PA-X-003A): if the same bytes with the same name are already stored, not withdrawn,
     * for the same project, object, version and purpose, the existing row is returned and nothing is duplicated.
     * When the client declared a size or a SHA-256, bytes that do not match are rejected as
     * incomplete and nothing is recorded (PA-X-003B).
     *
     * @param grant $grant Grant of the write in progress (project_guard).
     * @param string $objecttype
     * @param int $objectid
     * @param int $objectversion
     * @param string $purpose One of the purposes.
     * @param string $filename
     * @param string $content Bytes.
     * @param array $expected Optional 'sha256' and 'filesize' declared by the client.
     * @return \stdClass Row of local_crea_file.
     */
    public static function store_draft(
        grant $grant,
        string $objecttype,
        int $objectid,
        int $objectversion,
        string $purpose,
        string $filename,
        string $content,
        array $expected = []
    ): \stdClass {
        return self::store($grant, $objecttype, $objectid, $objectversion, $purpose, $filename, $content, $expected, null);
    }

    /**
     * Store a draft file uploaded to the actor's draft area (forms of later sessions).
     *
     * @param grant $grant
     * @param string $objecttype
     * @param int $objectid
     * @param int $objectversion
     * @param string $purpose
     * @param int $draftitemid Draft area of the actor with exactly one file.
     * @param array $expected Optional 'sha256' and 'filesize' declared by the client.
     * @return \stdClass Row of local_crea_file.
     */
    public static function store_from_draft_area(
        grant $grant,
        string $objecttype,
        int $objectid,
        int $objectversion,
        string $purpose,
        int $draftitemid,
        array $expected = []
    ): \stdClass {
        $fs = get_file_storage();
        $usercontext = \context_user::instance($grant->userid);
        $files = $fs->get_area_files($usercontext->id, 'user', 'draft', $draftitemid, 'id', false);
        if (count($files) !== 1) {
            throw new rule_exception('incomplete');
        }
        $draft = reset($files);
        return self::store(
            $grant,
            $objecttype,
            $objectid,
            $objectversion,
            $purpose,
            $draft->get_filename(),
            $draft->get_content(),
            $expected,
            null
        );
    }

    /**
     * Store a file that an act cites from the start (snapshot of a presented version).
     *
     * @param grant $grant
     * @param int $actid Act that cites it.
     * @param string $objecttype
     * @param int $objectid
     * @param int $objectversion
     * @param string $purpose
     * @param string $filename
     * @param string $content
     * @return \stdClass Row of local_crea_file.
     */
    public static function store_cited(
        grant $grant,
        int $actid,
        string $objecttype,
        int $objectid,
        int $objectversion,
        string $purpose,
        string $filename,
        string $content
    ): \stdClass {
        return self::store($grant, $objecttype, $objectid, $objectversion, $purpose, $filename, $content, [], $actid);
    }

    /**
     * Cite drafts from a formal act. All or nothing (PA-X-003B): every file is checked against its
     * fingerprint first; one incomplete, altered, withdrawn or foreign file rejects the whole act.
     *
     * @param grant $grant
     * @param int $actid
     * @param int[] $fileids
     * @param array|null $object When given, [objecttype, objectid, objectversion] every file must belong to.
     */
    public static function cite(grant $grant, int $actid, array $fileids, ?array $object = null): void {
        global $DB;

        self::require_write($grant);
        $rows = [];
        foreach (array_unique(array_map('intval', $fileids)) as $fileid) {
            $row = self::get($grant, $fileid);
            if ($row->status === 'withdrawn') {
                throw new rule_exception('withdrawn');
            }
            $belongs = [$row->objecttype, (int)$row->objectid, (int)$row->objectversion];
            if ($object !== null && $belongs !== [(string)$object[0], (int)$object[1], (int)$object[2]]) {
                throw new rule_exception('otherobject');
            }
            // Every file is checked, also one already cited: an act never cites missing or altered bytes.
            if (!self::intact($row)) {
                throw new rule_exception('incomplete');
            }
            if ($row->status === 'cited') {
                // Already cited by an earlier act: its first citation stays as it is (RN-019).
                continue;
            }
            $rows[] = $row;
        }
        foreach ($rows as $row) {
            $DB->update_record('local_crea_file', (object)[
                'id' => $row->id, 'status' => 'cited', 'citedbyact' => $actid, 'timemodified' => time(),
            ]);
        }
    }

    /**
     * Withdraw a draft that no act cites. Only its author may do it; the bytes are kept (RN-019).
     *
     * @param grant $grant
     * @param int $fileid
     * @param string $reason
     * @return int Id of the withdraw act.
     */
    public static function withdraw(grant $grant, int $fileid, string $reason = ''): int {
        global $DB;

        self::require_write($grant);
        $row = self::get($grant, $fileid);
        if ($row->status === 'cited') {
            throw new rule_exception('cited');
        }
        if ($row->status !== 'draft') {
            throw new rule_exception('withdrawn');
        }
        if ((int)$row->userid !== $grant->userid) {
            throw new rule_exception('notauthor');
        }
        $actid = act_log::record($grant->act_fields() + [
            'objecttype' => 'file',
            'objectid' => (int)$row->id,
            'action' => 'withdraw',
            'reason' => trim($reason),
            'payload' => ['before' => 'draft', 'after' => 'withdrawn', 'sha256' => $row->sha256],
        ]);
        $DB->update_record('local_crea_file', (object)[
            'id' => $row->id, 'status' => 'withdrawn', 'timemodified' => time(),
        ]);
        return $actid;
    }

    /**
     * Correct a cited file: the corrected file is new, cites the old one through replacesid, and an
     * act explains the correction with a reason, before and after. The old file and the act that
     * cited it stay readable and unchanged (PA-X-009A).
     *
     * @param grant $grant
     * @param int $fileid Cited file to correct.
     * @param string $filename
     * @param string $content
     * @param string $reason Required.
     * @return \stdClass New row of local_crea_file, cited by the correction act.
     */
    public static function correct(grant $grant, int $fileid, string $filename, string $content, string $reason): \stdClass {
        global $DB;

        self::require_write($grant);
        if (trim($reason) === '') {
            throw new rule_exception('reasonrequired');
        }
        $old = self::get($grant, $fileid);
        if ($old->status !== 'cited') {
            // A draft is simply withdrawn and stored again; only formal evidence needs a correction.
            throw new rule_exception('notcited');
        }
        $sha = hash('sha256', $content);
        if (hash_equals($old->sha256, $sha)) {
            throw new rule_exception('unchanged');
        }
        // A retry of a correction already confirmed returns it: same antecedent, name and bytes are the
        // same correction (Codex S1–S3 #6). The project lock makes this check and the insert atomic.
        $filename = clean_param($filename, PARAM_FILE);
        $done = $DB->get_records_select(
            'local_crea_file',
            'replacesid = :replacesid AND sha256 = :sha256 AND filename = :filename',
            ['replacesid' => $old->id, 'sha256' => $sha, 'filename' => $filename],
            'id ASC',
            '*',
            0,
            1
        );
        if ($done) {
            return reset($done);
        }
        $actid = act_log::record($grant->act_fields() + [
            'objecttype' => 'file',
            'objectid' => (int)$old->id,
            'objectversion' => (int)$old->objectversion,
            'action' => 'correct',
            'reason' => trim($reason),
            'payload' => ['before' => ['fileid' => (int)$old->id, 'sha256' => $old->sha256,
                'filename' => $old->filename], 'after' => ['sha256' => $sha, 'filename' => $filename]],
        ]);
        return self::store(
            $grant,
            $old->objecttype,
            (int)$old->objectid,
            (int)$old->objectversion,
            $old->purpose,
            $filename,
            $content,
            [],
            $actid,
            (int)$old->id
        );
    }

    /**
     * Row of a file of the granted project; a file of another project is reported as missing.
     *
     * @param grant $grant
     * @param int $fileid
     * @return \stdClass
     */
    public static function get(grant $grant, int $fileid): \stdClass {
        global $DB;

        $row = $DB->get_record('local_crea_file', ['id' => $fileid]);
        if (!$row || (int)$row->projectid !== (int)$grant->projectid) {
            throw new \local_crea\local\access\access_denied();
        }
        return $row;
    }

    /**
     * Stored file of a row.
     *
     * @param \stdClass $row
     * @return \stored_file|null
     */
    public static function stored_file(\stdClass $row): ?\stored_file {
        $file = get_file_storage()->get_file(
            \context_system::instance()->id,
            self::COMPONENT,
            $row->filearea,
            (int)$row->id,
            '/',
            $row->filename
        );
        return $file ?: null;
    }

    /**
     * Whether the stored bytes still match the fingerprint recorded when the file was saved.
     *
     * @param \stdClass $row
     * @return bool
     */
    public static function intact(\stdClass $row): bool {
        $file = self::stored_file($row);
        if (!$file || (int)$file->get_filesize() !== (int)$row->filesize) {
            return false;
        }
        $handle = $file->get_content_file_handle();
        if (!$handle) {
            return false;
        }
        $context = hash_init('sha256');
        hash_update_stream($context, $handle);
        fclose($handle);
        return hash_equals((string)$row->sha256, hash_final($context));
    }

    /**
     * Store bytes as a new file, or return the identical one already stored.
     *
     * The bytes reach the file directory at once; if the transaction of project_guard rolls back, the
     * rows of files and local_crea_file disappear and the orphan blob is removed by Moodle's cron, so
     * nothing of an interrupted attempt is ever served (PA-X-003A).
     *
     * @param grant $grant
     * @param string $objecttype
     * @param int $objectid
     * @param int $objectversion
     * @param string $purpose
     * @param string $filename
     * @param string $content
     * @param array $expected
     * @param int|null $actid Citing act, null for a draft.
     * @param int|null $replacesid
     * @return \stdClass
     */
    private static function store(
        grant $grant,
        string $objecttype,
        int $objectid,
        int $objectversion,
        string $purpose,
        string $filename,
        string $content,
        array $expected,
        ?int $actid,
        ?int $replacesid = null
    ): \stdClass {
        global $DB;

        self::require_write($grant);
        $rule = self::rule($purpose);
        $filename = clean_param($filename, PARAM_FILE);
        if ($filename === '' || $objecttype === '') {
            throw new \coding_exception('File without name or object');
        }
        $size = strlen($content);
        $sha = hash('sha256', $content);
        // Bytes that differ from what the client declared are an interrupted upload (PA-X-003B).
        if (
            (isset($expected['filesize']) && (int)$expected['filesize'] !== $size) ||
            (isset($expected['sha256']) && !hash_equals(strtolower((string)$expected['sha256']), $sha)) ||
            $size === 0
        ) {
            throw new rule_exception('incomplete');
        }
        $limit = self::limit($purpose);
        if ($limit > 0 && $size > $limit) {
            throw new rule_exception('filesize');
        }
        self::filelib();
        if (!file_extension_in_typegroup($filename, $rule['types'])) {
            throw new rule_exception('filetype');
        }

        // A retry finds what an interrupted attempt already stored and completes only the rest.
        if ($actid === null) {
            $existing = $DB->get_records_select(
                'local_crea_file',
                "projectid = :projectid AND objecttype = :objecttype AND objectid = :objectid
                 AND objectversion = :objectversion AND purpose = :purpose AND sha256 = :sha256 AND filename = :filename
                 AND status <> :withdrawn",
                ['projectid' => $grant->projectid, 'objecttype' => $objecttype, 'objectid' => $objectid,
                    'objectversion' => $objectversion, 'purpose' => $purpose, 'sha256' => $sha, 'filename' => $filename,
                    'withdrawn' => 'withdrawn'],
                'id ASC',
                '*',
                0,
                1
            );
            if ($existing) {
                $row = reset($existing);
                if (self::intact($row)) {
                    return $row;
                }
            }
        }

        $now = time();
        $row = (object)[
            'projectid' => (int)$grant->projectid,
            'objecttype' => $objecttype,
            'objectid' => $objectid,
            'objectversion' => $objectversion,
            'purpose' => $purpose,
            'filearea' => $rule['area'],
            'filename' => $filename,
            'contenthash' => sha1($content),
            'sha256' => $sha,
            'filesize' => $size,
            'mimetype' => mimeinfo('type', $filename),
            'userid' => $grant->userid,
            'status' => $actid === null ? 'draft' : 'cited',
            'citedbyact' => $actid,
            'replacesid' => $replacesid,
            'timecreated' => $now,
            'timemodified' => $now,
        ];
        $row->id = (int)$DB->insert_record('local_crea_file', $row);
        $file = get_file_storage()->create_file_from_string([
            'contextid' => \context_system::instance()->id,
            'component' => self::COMPONENT,
            'filearea' => $rule['area'],
            'itemid' => $row->id,
            'filepath' => '/',
            'filename' => $filename,
            'userid' => $grant->userid,
        ], $content);
        if ($file->get_contenthash() !== $row->contenthash) {
            throw new rule_exception('incomplete');
        }
        return $row;
    }

    /**
     * Rule of a purpose.
     *
     * @param string $purpose
     * @return array
     */
    private static function rule(string $purpose): array {
        if (!isset(self::PURPOSES[$purpose])) {
            throw new \coding_exception('Unknown file purpose: ' . $purpose);
        }
        return self::PURPOSES[$purpose];
    }

    /**
     * Writes only happen inside project_guard::write() with this exact grant, and never with the
     * read-only «consult» (S3-7, Codex S1–S3 #4).
     *
     * @param grant $grant
     */
    private static function require_write(grant $grant): void {
        if ($grant->action === 'consult' || !project_guard::is_active($grant)) {
            throw new \coding_exception('CREA files are written only inside project_guard::write()');
        }
    }

    /**
     * Load the File API helpers, also from the command line and tasks, where no page loaded them (S22-3).
     */
    private static function filelib(): void {
        global $CFG;
        require_once($CFG->libdir . '/filelib.php');
    }
}

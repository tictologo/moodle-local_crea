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

namespace local_crea\local\curricular;

use local_crea\local\access\access_service;
use local_crea\local\access\grant;
use local_crea\local\access\rule_exception;
use local_crea\local\evidence\act_log;
use local_crea\local\evidence\canonical_json;
use local_crea\local\evidence\file_store;
use local_crea\local\project\project_guard;
use local_crea\local\syllabus\gateway;
use local_crea\local\syllabus\package_copy;
use local_crea\local\template\template_service;
use local_crea\local\validation\validation_service as val;

/**
 * Curricular source of a project (C02, RF-C02-001, RF-C02-002, UI-C02-001, DT-1).
 *
 * A project from Syllabus adopts a fixed version of its package: CREA keeps the whole copy, its
 * fingerprint and the files it fixed, so the record stays readable if Syllabus does not answer. A
 * manual project transcribes the approved institutional document: the DI may save an incomplete
 * draft at any time, marks what the document does not bring as absent and adopts only with the file,
 * its version and date, the essential data and the declaration of correspondence. CREA never fills
 * a missing datum, never splits hours evenly and never preloads examples (PA-C02-002A/B). Adopting
 * the source fixes, in the same act, the published template version the project will use (RN-029);
 * the expert and the leader do not approve the curriculum again. Only the assigned DI acts (RN-002).
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class curricular_service {
    /**
     * Fields of the manual record (P3), in order. essential: needed to adopt and never absent;
     * the rest must be transcribed or marked absent. list: one entry per line.
     */
    public const FIELDS = [
        'code' => ['essential' => true, 'short' => true, 'list' => false],
        'program' => ['essential' => true, 'short' => true, 'list' => false],
        'hours' => ['essential' => true, 'short' => true, 'list' => false],
        'credits' => ['essential' => false, 'short' => true, 'list' => false],
        'justification' => ['essential' => false, 'short' => false, 'list' => false],
        'general' => ['essential' => true, 'short' => false, 'list' => false],
        'essentials' => ['essential' => true, 'short' => false, 'list' => true],
        'transversals' => ['essential' => false, 'short' => false, 'list' => true],
        'modules' => ['essential' => true, 'short' => false, 'list' => true],
        'modulehours' => ['essential' => false, 'short' => false, 'list' => true],
        'methodology' => ['essential' => false, 'short' => false, 'list' => false],
        'evaluation' => ['essential' => false, 'short' => false, 'list' => false],
        'bibliography' => ['essential' => false, 'short' => false, 'list' => true],
    ];

    /** @var string Separator of the themes of a module in the manual record. */
    public const THEME_SEPARATOR = '·';

    /**
     * Gateway to Syllabus.
     *
     * @return gateway
     */
    private static function gateway(): gateway {
        return \core\di::get(gateway::class);
    }

    /**
     * Current source of a project: the newest version that is not superseded (draft or adopted).
     *
     * @param int $projectid
     * @return \stdClass|null
     */
    public static function current(int $projectid): ?\stdClass {
        global $DB;

        $rows = $DB->get_records_select(
            'local_crea_curricular',
            "projectid = :projectid AND status <> 'superseded'",
            ['projectid' => $projectid],
            'version DESC',
            '*',
            0,
            1
        );
        return $rows ? reset($rows) : null;
    }

    /**
     * Adopted source of a project.
     *
     * @param int $projectid
     * @return \stdClass|null
     */
    public static function adopted(int $projectid): ?\stdClass {
        global $DB;

        return $DB->get_record('local_crea_curricular', ['projectid' => $projectid, 'status' => 'adopted']) ?: null;
    }

    /**
     * Version in preparation of a project: the first manual record, or a new document after an adoption
     * (RF-C02-003). The adopted version rules until the draft is adopted.
     *
     * @param int $projectid
     * @return \stdClass|null
     */
    public static function draft(int $projectid): ?\stdClass {
        global $DB;

        return $DB->get_record('local_crea_curricular', ['projectid' => $projectid, 'status' => 'draft']) ?: null;
    }

    /**
     * Kinds of scope a new institutional document may declare (P3 «Alcance del cambio»).
     */
    public const DOCUMENT_SCOPES = ['module', 'modules', 'course'];

    /**
     * Components a new template version may send to review (P3 «Componentes que requieren revisión»).
     */
    public const TEMPLATE_SCOPES = ['presentation', 'guide', 'all'];

    /**
     * Whether the stored snapshot of an adopted version still matches its fingerprint.
     *
     * @param \stdClass $row
     * @return bool
     */
    public static function intact(\stdClass $row): bool {
        if ($row->sha256 === null || !hash_equals((string)$row->sha256, hash('sha256', (string)$row->snapshot))) {
            return false;
        }
        $snapshot = (array)json_decode((string)$row->snapshot, true);
        if ($row->origin === 'syllabus') {
            // The columns that index the copy must say what the fixed copy says.
            return (int)($snapshot['version'] ?? 0) === (int)$row->packageversion
                && (string)($snapshot['contenthash'] ?? '') === (string)$row->packagehash
                && (int)($snapshot['requestitemid'] ?? 0) === (int)$row->requestitemid;
        }
        return ($snapshot['document'] ?? null) === self::document_of($row);
    }

    /**
     * Identification of the approved document of a manual version, as the snapshot fixes it (RN-010).
     *
     * @param \stdClass $row
     * @return array docversion, docdate, link, fileid and the SHA-256 of the file.
     */
    private static function document_of(\stdClass $row): array {
        global $DB;

        $sha = (int)$row->fileid > 0 ? $DB->get_field('local_crea_file', 'sha256', ['id' => $row->fileid]) : false;
        return [
            'docdate' => (int)$row->docdate,
            'docversion' => (string)$row->docversion,
            'fileid' => (int)$row->fileid,
            'filesha256' => $sha === false ? '' : (string)$sha,
            'link' => (string)($row->link ?? ''),
        ];
    }

    /**
     * Transcribed fields of a manual record: key => ['value' => string, 'absent' => bool]. Empty for a package.
     *
     * @param \stdClass|null $row
     * @return array
     */
    public static function fields(?\stdClass $row): array {
        $stored = $row ? (array)(json_decode((string)$row->snapshot, true)['fields'] ?? []) : [];
        $fields = [];
        foreach (self::FIELDS as $key => $rule) {
            $value = $stored[$key] ?? [];
            $fields[$key] = [
                'value' => (string)($value['value'] ?? ''),
                'absent' => !$rule['essential'] && !empty($value['absent']),
            ];
        }
        return $fields;
    }

    /**
     * What a manual record still lacks to be adopted (P3 «No se puede adoptar todavía»).
     *
     * @param \stdClass|null $row Draft, or null when nothing was saved yet.
     * @return string[] Keys: file, docversion, docdate and the keys of {@see self::FIELDS}.
     */
    public static function missing(?\stdClass $row): array {
        $missing = [];
        if (!$row || (int)$row->fileid <= 0) {
            $missing[] = 'file';
        }
        if (!$row || trim((string)$row->docversion) === '') {
            $missing[] = 'docversion';
        }
        if (!$row || (int)$row->docdate <= 0) {
            $missing[] = 'docdate';
        }
        foreach (self::fields($row) as $key => $field) {
            if (!$field['absent'] && trim($field['value']) === '') {
                $missing[] = $key;
            }
        }
        return $missing;
    }

    /**
     * Save the draft of the manual record. Saving never requires anything (RF-C02-001): the project
     * stays in preparation and cannot start until the DI adopts (PA-C02-001B).
     *
     * @param int $projectid
     * @param int $expectedrevision
     * @param array $data docversion, docdate (timestamp), link, fields (key => value, absent) and draftitemid
     *        (draft area with the approved PDF; null leaves the file as it is, an empty area removes it).
     * @return \stdClass The draft.
     */
    public static function save_draft(int $projectid, int $expectedrevision, array $data): \stdClass {
        $fields = self::clean_fields((array)($data['fields'] ?? []));
        $modulehours = $fields['modulehours'];
        if (!$modulehours['absent'] && $modulehours['value'] !== '' && self::hours_lines($modulehours['value']) === null) {
            throw new rule_exception('modulehoursinvalid');
        }
        $link = trim(clean_param((string)($data['link'] ?? ''), PARAM_URL));
        $docversion = \core_text::substr(trim(clean_param((string)($data['docversion'] ?? ''), PARAM_TEXT)), 0, 255);
        $docdate = max(0, (int)($data['docdate'] ?? 0));
        $draftitemid = isset($data['draftitemid']) ? (int)$data['draftitemid'] : null;

        return project_guard::write(
            'adopt_source',
            $projectid,
            $expectedrevision,
            function (\stdClass $project, grant $grant) use ($fields, $link, $docversion, $docdate, $draftitemid) {
                global $DB;

                if ($project->origin !== 'manual') {
                    throw new rule_exception('notmanual');
                }
                $row = self::draft((int)$project->id);
                if (!$row && self::adopted((int)$project->id)) {
                    // The adopted version is never rewritten: a new document opens a new version first (RF-C02-003).
                    throw new rule_exception('sourceadopted');
                }
                $now = time();
                $before = $row ? self::draft_state($row) : null;
                if (!$row) {
                    $row = (object)[
                        'projectid' => (int)$project->id,
                        'version' => 1,
                        'origin' => 'manual',
                        'requestitemid' => null,
                        'fileid' => 0,
                        'status' => 'draft',
                        'snapshot' => canonical_json::encode(['fields' => $fields]),
                        'usermodified' => $grant->userid,
                        'timecreated' => $now,
                        'timemodified' => $now,
                    ];
                    $row->id = (int)$DB->insert_record('local_crea_curricular', $row);
                }
                $row->docversion = $docversion;
                $row->docdate = $docdate;
                $row->link = $link !== '' ? $link : null;
                $row->snapshot = canonical_json::encode(['fields' => $fields]);
                if ($draftitemid !== null) {
                    $row->fileid = self::draft_file($grant, $row, $draftitemid);
                }
                $row->usermodified = $grant->userid;
                $row->timemodified = $now;
                $DB->update_record('local_crea_curricular', $row);
                act_log::record($grant->act_fields() + [
                    'objecttype' => 'curricular',
                    'objectid' => (int)$row->id,
                    'objectversion' => (int)$row->version,
                    'action' => 'source_draft',
                    'result' => 'draft',
                    'payload' => ['before' => $before, 'after' => self::draft_state($row),
                        'missing' => self::missing($row)],
                ]);
                return $row;
            }
        );
    }

    /**
     * Adopt the manual record as the curricular source, with a published template version.
     *
     * After a first adoption, the draft of a new document (RF-C02-003) is adopted as the next version: the
     * project keeps its template, the previous version is superseded and kept with its file, and the act
     * records the objectives that changed so that only what depends on them is reviewed (RN-011, RN-027).
     *
     * @param int $projectid
     * @param int $expectedrevision
     * @param int $templateid Published template version; ignored for a later version (the template stays).
     * @param bool $correspondence The DI checked the transcription against the approved document.
     * @return \stdClass The adopted version.
     */
    public static function adopt_manual(int $projectid, int $expectedrevision, int $templateid, bool $correspondence): \stdClass {
        if (!$correspondence) {
            throw new rule_exception('correspondencerequired');
        }
        return project_guard::write(
            'adopt_source',
            $projectid,
            $expectedrevision,
            function (\stdClass $project, grant $grant) use ($templateid) {
                global $DB;

                if ($project->origin !== 'manual') {
                    throw new rule_exception('notmanual');
                }
                $previous = self::adopted((int)$project->id);
                $row = self::draft((int)$project->id);
                if ($previous && !$row) {
                    throw new rule_exception('sourceadopted');
                }
                $missing = self::missing($row);
                if ($missing) {
                    // The draft is kept and the project stays in preparation (PA-C02-001B).
                    throw new rule_exception('sourceincomplete', implode(', ', array_map(
                        fn($key) => get_string('cur_field_' . $key, 'local_crea'),
                        $missing
                    )));
                }
                $file = file_store::get($grant, (int)$row->fileid);
                if ($file->status !== 'draft' && $file->status !== 'cited') {
                    throw new rule_exception('sourceincomplete', get_string('cur_field_file', 'local_crea'));
                }
                $template = $previous ? self::kept_template($project) : self::adoptable_template($templateid);
                $fields = self::fields($row);
                $now = time();
                // The fingerprint covers the transcription and the identification of the approved document.
                $row->snapshot = canonical_json::encode(['document' => self::document_of($row), 'fields' => $fields]);
                $row->sha256 = hash('sha256', $row->snapshot);
                $row->status = 'adopted';
                $row->correspondence = 1;
                $row->templateid = (int)$template->id;
                $row->adoptedby = $grant->userid;
                $row->timeadopted = $now;
                $row->usermodified = $grant->userid;
                $row->timemodified = $now;
                $impact = $previous ? self::supersede($previous, $row, self::model_of_fields($fields)) : null;
                $DB->update_record('local_crea_curricular', $row);
                $absent = array_keys(array_filter($fields, fn($f) => $f['absent']));
                $actid = act_log::record($grant->act_fields() + [
                    'objecttype' => 'curricular',
                    'objectid' => (int)$row->id,
                    'objectversion' => (int)$row->version,
                    'action' => 'adopt_source',
                    'result' => 'adopted',
                    'reason' => $previous ? (string)$row->reason : null,
                    'payload' => ['origin' => 'manual', 'sha256' => $row->sha256, 'docversion' => $row->docversion,
                        'docdate' => (int)$row->docdate, 'fileid' => (int)$row->fileid, 'absent' => $absent,
                        'correspondence' => true] + ($impact ?? []),
                ]);
                if ($file->status === 'draft') {
                    file_store::cite($grant, $actid, [(int)$file->id], ['curricular', (int)$row->id, (int)$row->version]);
                }
                self::insert_objectives($row, self::manual_objectives($fields));
                if (!$previous) {
                    self::fix_template($project, $grant, $template, $row);
                } else {
                    val::keep($grant, (int)$project->id, $actid, 'source');
                }
                return $row;
            }
        );
    }

    /**
     * Adopt a fixed version of the Syllabus package as the curricular source, with a published template.
     *
     * Syllabus is read before the project lock and outside any transaction, on behalf of the DI: its
     * own history records the reading (contract 1.3.0). A package that is not intact, or a file whose
     * bytes no longer match, is never adopted.
     *
     * @param int $projectid
     * @param int $expectedrevision
     * @param int $packageversion Version the DI reviewed; it must be the latest when Syllabus is read. A version
     *        fixed later, while this adoption runs, is reviewed and adopted expressly afterwards (S10).
     * @param int $templateid Published template version; ignored for a later version (the template stays).
     * @param bool $correspondence The DI checked that the package corresponds to the course (first adoption).
     * @param string $reason Reason and impact analysis, required to adopt a later version (RF-C02-003).
     * @return \stdClass The adopted version.
     */
    public static function adopt_package(
        int $projectid,
        int $expectedrevision,
        int $packageversion,
        int $templateid,
        bool $correspondence,
        string $reason = ''
    ): \stdClass {
        global $DB, $USER;

        if ($DB->is_transaction_started()) {
            // Syllabus is read before CREA locks anything, never inside someone else's transaction (S9-13).
            throw new \coding_exception('curricular_service::adopt_package() cannot run inside another transaction');
        }
        $grant = access_service::authorize('adopt_source', $projectid);
        $reason = trim(clean_param($reason, PARAM_TEXT));
        if (!self::adopted($projectid) && !$correspondence) {
            throw new rule_exception('correspondencerequired');
        }
        $project = $DB->get_record('local_crea_project', ['id' => $projectid], '*', MUST_EXIST);
        if ($project->origin !== 'syllabus' || (int)$project->requestitemid <= 0) {
            throw new rule_exception('notsyllabus');
        }
        if (self::mismatch_pending($projectid)) {
            // A reported mismatch is decided by the leader before the DI adopts anything (S10-8).
            throw new rule_exception('mismatchpending');
        }
        $requestitemid = (int)$project->requestitemid;
        // The latest version: if Syllabus fixed another one since the DI reviewed it, the DI reviews again.
        $copy = self::read_package($requestitemid, 0, $grant->userid);
        if ($copy->version !== $packageversion) {
            throw new rule_exception('packagestale');
        }
        $bytes = [];
        foreach ($copy->files as $pinned) {
            try {
                $content = self::gateway()->package_file($requestitemid, $copy->version, $pinned, (int)$USER->id);
            } catch (\coding_exception $e) {
                throw $e;
            } catch (\moodle_exception $e) {
                throw new rule_exception('packageunavailable');
            }
            // A file CREA cannot keep is refused before anything is written (S9-4).
            $limit = file_store::limit('curricular_package');
            $accepted = file_store::accepts('curricular_package', (string)$pinned['filename']);
            if (($limit > 0 && strlen($content) > $limit) || !$accepted) {
                throw new rule_exception('packagefilerefused', s((string)$pinned['filename']));
            }
            if (!hash_equals((string)$pinned['contenthash'], sha1($content))) {
                throw new rule_exception('packagealtered');
            }
            $bytes[] = [$pinned, $content];
        }

        return project_guard::write(
            'adopt_source',
            $projectid,
            $expectedrevision,
            function (\stdClass $project, grant $grant) use ($copy, $bytes, $templateid, $requestitemid, $reason) {
                global $DB;

                if ($project->origin !== 'syllabus' || (int)$project->requestitemid !== $requestitemid) {
                    throw new rule_exception('notsyllabus');
                }
                $previous = self::adopted((int)$project->id);
                if ($previous && $copy->version <= (int)$previous->packageversion) {
                    // The same or an older version is never adopted again: it would overwrite nothing new (PA-C02-003B).
                    throw new rule_exception('sourceadopted');
                }
                if ($previous && $reason === '') {
                    throw new rule_exception('reasonrequired');
                }
                $template = $previous ? self::kept_template($project) : self::adoptable_template($templateid);
                $snapshot = canonical_json::encode($copy->to_array());
                $now = time();
                $max = (int)$DB->get_field_sql(
                    'SELECT MAX(version) FROM {local_crea_curricular} WHERE projectid = :projectid',
                    ['projectid' => $project->id]
                );
                $row = (object)[
                    'projectid' => (int)$project->id,
                    'version' => $max + 1,
                    'origin' => 'syllabus',
                    'requestitemid' => $requestitemid,
                    'packageversion' => $copy->version,
                    'syllabusrevid' => $copy->syllabusrevid,
                    'packagehash' => $copy->contenthash,
                    'intact' => 1,
                    'docversion' => \core_text::substr($copy->requestcode . ' · v' . $copy->version, 0, 255),
                    'docdate' => $copy->timecreated,
                    'link' => null,
                    'fileid' => 0,
                    'snapshot' => $snapshot,
                    'sha256' => hash('sha256', $snapshot),
                    'status' => 'adopted',
                    'correspondence' => 1,
                    'templateid' => (int)$template->id,
                    'reason' => $previous ? $reason : null,
                    'adoptedby' => $grant->userid,
                    'timeadopted' => $now,
                    'usermodified' => $grant->userid,
                    'timecreated' => $now,
                    'timemodified' => $now,
                ];
                $impact = null;
                if ($previous) {
                    $row->scopenote = null;
                    $impact = self::supersede($previous, $row, self::package_model($copy->to_array()), 'package');
                }
                $row->id = (int)$DB->insert_record('local_crea_curricular', $row);
                $actid = act_log::record($grant->act_fields() + [
                    'objecttype' => 'curricular',
                    'objectid' => $row->id,
                    'objectversion' => $row->version,
                    'action' => 'adopt_source',
                    'result' => 'adopted',
                    'reason' => $previous ? $reason : null,
                    'payload' => ['origin' => 'syllabus', 'requestitemid' => $requestitemid,
                        'packageversion' => $copy->version, 'packagehash' => $copy->contenthash,
                        'syllabusrevid' => $copy->syllabusrevid, 'sha256' => $row->sha256,
                        'files' => count($bytes), 'correspondence' => true] + ($impact ?? []),
                ]);
                foreach ($bytes as [$pinned, $content]) {
                    file_store::store_cited(
                        $grant,
                        $actid,
                        'curricular',
                        $row->id,
                        $row->version,
                        'curricular_package',
                        (string)$pinned['filename'],
                        $content
                    );
                }
                self::insert_objectives($row, self::package_objectives($copy->to_array()));
                if (!$previous) {
                    self::fix_template($project, $grant, $template, $row);
                } else {
                    val::keep($grant, (int)$project->id, $actid, 'source');
                }
                return $row;
            }
        );
    }

    /**
     * The DI corrects a transcription error of the adopted manual record (RF-C02-003, P3 «Corregir
     * transcripción»). The approved document did not change: the correction is a new adopted version with the
     * same file and identification, the previous one is superseded and kept, and the act keeps the before,
     * the after, the reason and the objectives affected (T1 «Correcciones», RN-010, RN-011).
     *
     * @param int $projectid
     * @param int $expectedrevision
     * @param string $field Key of {@see self::FIELDS} that was transcribed (not absent).
     * @param string $value Corrected text, as the document says it.
     * @param string $reason
     * @return \stdClass The new adopted version.
     */
    public static function correct_transcription(
        int $projectid,
        int $expectedrevision,
        string $field,
        string $value,
        string $reason
    ): \stdClass {
        $reason = trim(clean_param($reason, PARAM_TEXT));
        $value = trim(clean_param($value, PARAM_TEXT));
        if (!isset(self::FIELDS[$field])) {
            throw new rule_exception('fieldnotcorrectable');
        }
        if ($value === '' || $reason === '') {
            throw new rule_exception('correctionincomplete');
        }
        if ($field === 'modulehours' && self::hours_lines($value) === null) {
            throw new rule_exception('modulehoursinvalid');
        }
        return project_guard::write(
            'adopt_source',
            $projectid,
            $expectedrevision,
            function (\stdClass $project, grant $grant) use ($field, $value, $reason) {
                global $DB;

                if ($project->origin !== 'manual') {
                    throw new rule_exception('notmanual');
                }
                $previous = self::adopted((int)$project->id);
                if (!$previous) {
                    throw new rule_exception('notadopted');
                }
                if (self::draft((int)$project->id)) {
                    // A new document in preparation would be adopted over the correction: finish it first.
                    throw new rule_exception('draftopen');
                }
                if (!self::intact($previous)) {
                    throw new rule_exception('sourcedamaged');
                }
                $fields = self::fields($previous);
                if ($fields[$field]['absent']) {
                    throw new rule_exception('fieldnotcorrectable');
                }
                $before = $fields[$field]['value'];
                if ($before === $value) {
                    throw new rule_exception('unchanged');
                }
                $fields[$field]['value'] = $value;
                $now = time();
                $row = clone $previous;
                unset($row->id);
                $row->version = self::next_version((int)$project->id);
                $row->snapshot = canonical_json::encode(['document' => self::document_of($previous), 'fields' => $fields]);
                $row->sha256 = hash('sha256', $row->snapshot);
                $row->status = 'adopted';
                // The template in force, which may have changed since the previous version (S10-8).
                $row->templateid = (int)$project->templateid;
                $row->reason = $reason;
                $row->scopenote = canonical_json::encode(['kind' => 'correction', 'field' => $field]);
                $row->adoptedby = $grant->userid;
                $row->timeadopted = $now;
                $row->usermodified = $grant->userid;
                $row->timecreated = $now;
                $row->timemodified = $now;
                $impact = self::supersede($previous, $row, self::model_of_fields($fields), 'correction');
                $row->id = (int)$DB->insert_record('local_crea_curricular', $row);
                $actid = act_log::record($grant->act_fields() + [
                    'objecttype' => 'curricular',
                    'objectid' => (int)$row->id,
                    'objectversion' => (int)$row->version,
                    'action' => 'correct_source',
                    'result' => 'adopted',
                    'reason' => $reason,
                    'payload' => ['field' => $field, 'before' => $before, 'after' => $value, 'sha256' => $row->sha256,
                        'fileid' => (int)$row->fileid] + $impact,
                ]);
                self::insert_objectives($row, self::manual_objectives($fields));
                val::keep($grant, (int)$project->id, $actid, 'source');
                return $row;
            }
        );
    }

    /**
     * The DI incorporates a new institutional document (RF-C02-003, P3 «Incorporar documento nuevo»): a new
     * version in preparation with its own file, version, date, scope and reason. The adopted version keeps
     * ruling until the new one is transcribed and adopted ({@see self::adopt_manual()}); the transcription
     * starts from the adopted one so that the DI corrects only what the document changes.
     *
     * @param int $projectid
     * @param int $expectedrevision
     * @param array $data docversion, docdate, scope ({@see self::DOCUMENT_SCOPES}), reason and draftitemid (the PDF).
     * @return \stdClass The version in preparation.
     */
    public static function new_document(int $projectid, int $expectedrevision, array $data): \stdClass {
        $docversion = \core_text::substr(trim(clean_param((string)($data['docversion'] ?? ''), PARAM_TEXT)), 0, 255);
        $docdate = max(0, (int)($data['docdate'] ?? 0));
        $scope = (string)($data['scope'] ?? '');
        $reason = trim(clean_param((string)($data['reason'] ?? ''), PARAM_TEXT));
        $draftitemid = (int)($data['draftitemid'] ?? 0);
        if (
            $docversion === '' || $docdate <= 0 || $reason === '' || $draftitemid <= 0
                || !in_array($scope, self::DOCUMENT_SCOPES, true)
        ) {
            throw new rule_exception('newdocumentincomplete');
        }
        return project_guard::write(
            'adopt_source',
            $projectid,
            $expectedrevision,
            function (\stdClass $project, grant $grant) use ($docversion, $docdate, $scope, $reason, $draftitemid) {
                global $DB;

                if ($project->origin !== 'manual') {
                    throw new rule_exception('notmanual');
                }
                $adopted = self::adopted((int)$project->id);
                if (!$adopted) {
                    throw new rule_exception('notadopted');
                }
                if (self::draft((int)$project->id)) {
                    throw new rule_exception('draftopen');
                }
                $now = time();
                $fields = self::fields($adopted);
                $row = (object)[
                    'projectid' => (int)$project->id,
                    'version' => self::next_version((int)$project->id),
                    'origin' => 'manual',
                    'requestitemid' => null,
                    'docversion' => $docversion,
                    'docdate' => $docdate,
                    'link' => null,
                    'fileid' => 0,
                    'status' => 'draft',
                    'snapshot' => canonical_json::encode(['fields' => $fields]),
                    'reason' => $reason,
                    'scopenote' => canonical_json::encode(['kind' => 'document', 'scope' => $scope]),
                    'usermodified' => $grant->userid,
                    'timecreated' => $now,
                    'timemodified' => $now,
                ];
                $row->id = (int)$DB->insert_record('local_crea_curricular', $row);
                $row->fileid = self::draft_file($grant, $row, $draftitemid);
                if ($row->fileid <= 0) {
                    throw new rule_exception('newdocumentincomplete');
                }
                $DB->set_field('local_crea_curricular', 'fileid', $row->fileid, ['id' => $row->id]);
                act_log::record($grant->act_fields() + [
                    'objecttype' => 'curricular',
                    'objectid' => (int)$row->id,
                    'objectversion' => (int)$row->version,
                    'action' => 'source_document',
                    'result' => 'draft',
                    'reason' => $reason,
                    'payload' => ['docversion' => $docversion, 'docdate' => $docdate, 'scope' => $scope,
                        'fileid' => (int)$row->fileid, 'adopted' => (int)$adopted->version],
                ]);
                return $row;
            }
        );
    }

    /**
     * The DI adopts another published template version expressly (RF-C02-005, P3 «Adoptar otra versión de
     * plantilla»). Nothing migrates by itself: the act keeps the previous and the new version, the reason, the
     * components to review and the DI; the curricular source and every content stay (RN-029).
     *
     * @param int $projectid
     * @param int $expectedrevision
     * @param int $templateid Published template version other than the current one.
     * @param string $scope {@see self::TEMPLATE_SCOPES}
     * @param string $reason
     * @return int New revision.
     */
    public static function adopt_other_template(
        int $projectid,
        int $expectedrevision,
        int $templateid,
        string $scope,
        string $reason
    ): int {
        $reason = trim(clean_param($reason, PARAM_TEXT));
        if ($reason === '') {
            throw new rule_exception('reasonrequired');
        }
        if (!in_array($scope, self::TEMPLATE_SCOPES, true)) {
            throw new rule_exception('templatescope');
        }
        project_guard::write(
            'adopt_template',
            $projectid,
            $expectedrevision,
            function (\stdClass $project, grant $grant) use ($templateid, $scope, $reason) {
                global $DB;

                $current = (int)$project->templateid > 0
                    ? $DB->get_record('local_crea_template', ['id' => $project->templateid]) : null;
                if (!$current || !self::adopted((int)$project->id)) {
                    // The first template is fixed with the curricular source (RF-C02-001).
                    throw new rule_exception('notadopted');
                }
                if ((int)$current->id === $templateid) {
                    throw new rule_exception('unchanged');
                }
                $template = self::adoptable_template($templateid);
                $DB->set_field('local_crea_project', 'templateid', (int)$template->id, ['id' => $project->id]);
                $actid = act_log::record($grant->act_fields() + [
                    'objecttype' => 'template',
                    'objectid' => (int)$template->id,
                    'objectversion' => (int)$template->version,
                    'action' => 'adopt_template',
                    'result' => 'adopted',
                    'reason' => $reason,
                    'payload' => ['before' => (int)$current->id, 'beforeversion' => (int)$current->version,
                        'beforefamily' => (string)$current->familyidnumber, 'after' => (int)$template->id,
                        'family' => (string)$template->familyidnumber, 'version' => (int)$template->version,
                        'sha256' => (string)$template->sha256, 'scope' => $scope],
                ]);
                val::keep($grant, (int)$project->id, $actid, 'template');
            }
        );
        return $expectedrevision + 1;
    }

    /**
     * The DI reports that the Syllabus package does not correspond to the course (P3 «El paquete no
     * corresponde»): a pending request to the leader of the scope, who reviews the link between the
     * initiative and the admitted item (D5). Nothing is adopted and the project cannot start meanwhile.
     *
     * @param int $projectid
     * @param int $expectedrevision
     * @param string $reason What does not correspond.
     * @return int Id of the request.
     */
    public static function report_mismatch(int $projectid, int $expectedrevision, string $reason): int {
        $reason = trim(clean_param($reason, PARAM_TEXT));
        if ($reason === '') {
            throw new rule_exception('reasonrequired');
        }
        return project_guard::write(
            'adopt_source',
            $projectid,
            $expectedrevision,
            function (\stdClass $project, grant $grant) use ($reason) {
                global $DB;

                if ($project->origin !== 'syllabus') {
                    throw new rule_exception('notsyllabus');
                }
                if (self::adopted((int)$project->id)) {
                    throw new rule_exception('sourceadopted');
                }
                if (self::mismatch_pending((int)$project->id)) {
                    throw new rule_exception('mismatchpending');
                }
                $now = time();
                $id = (int)$DB->insert_record('local_crea_decision', (object)[
                    'projectid' => (int)$project->id,
                    'kind' => 'nomatch',
                    'proposerid' => $grant->userid,
                    'reason' => $reason,
                    'targetdate' => 0,
                    'status' => 'pending',
                    'decidedby' => 0,
                    'timedecided' => 0,
                    'replacedby' => 0,
                    'baserevision' => (int)$project->revision,
                    'payload' => json_encode(['requestitemid' => (int)$project->requestitemid, 'files' => []]),
                    'usermodified' => $grant->userid,
                    'timecreated' => $now,
                    'timemodified' => $now,
                ]);
                act_log::record($grant->act_fields() + [
                    'objecttype' => 'decision',
                    'objectid' => $id,
                    'objectversion' => (int)$project->revision + 1,
                    'action' => 'request',
                    'result' => 'nomatch',
                    'reason' => $reason,
                    'payload' => ['kind' => 'nomatch', 'requestitemid' => (int)$project->requestitemid],
                ]);
                return $id;
            }
        );
    }

    /**
     * Whether a report «El paquete no corresponde» waits for the leader.
     *
     * @param int $projectid
     * @return bool
     */
    public static function mismatch_pending(int $projectid): bool {
        global $DB;

        return $DB->record_exists('local_crea_decision', ['projectid' => $projectid, 'kind' => 'nomatch',
            'status' => 'pending']);
    }

    /**
     * What changed between the adopted version and a newer reading (P3 «version_compare»).
     *
     * @param \stdClass $adopted
     * @param array $model Newer reading ({@see self::model()}).
     * @return array rows (element, before, after), modules (n, title, changed) and affected (uuids).
     */
    public static function compare(\stdClass $adopted, array $model): array {
        $old = self::model($adopted);
        $rows = [];
        $label = fn(string $key, $a = null) => get_string($key, 'local_crea', $a);
        foreach (['code', 'program', 'hours', 'credits', 'justification', 'general', 'methodology', 'evaluation'] as $key) {
            if ((string)$old[$key] !== (string)$model[$key]) {
                $rows[] = ['element' => $label('cur_field_' . $key), 'before' => (string)$old[$key],
                    'after' => (string)$model[$key]];
            }
        }
        foreach (['transversals', 'bibliography'] as $key) {
            foreach (array_diff($old[$key], $model[$key]) as $line) {
                $rows[] = ['element' => $label('cur_field_' . $key), 'before' => $line, 'after' => ''];
            }
            foreach (array_diff($model[$key], $old[$key]) as $line) {
                $rows[] = ['element' => $label('cur_field_' . $key), 'before' => '', 'after' => $line];
            }
        }
        $before = [];
        foreach ($old['modules'] as $module) {
            $before[$module['uuid']] = $module;
        }
        $modules = [];
        $affected = [];
        $seen = [];
        foreach ($model['modules'] as $i => $module) {
            $uuid = (string)$module['uuid'];
            $seen[$uuid] = true;
            $prev = $before[$uuid] ?? null;
            $changed = false;
            foreach (
                ['statement' => 'cur_cmp_statement', 'title' => 'cur_cmp_title', 'cognitive' => 'cur_cmp_cognitive',
                    'hours' => 'cur_cmp_hours'] as $key => $string
            ) {
                $a = $prev === null ? '' : (string)($prev[$key] ?? '');
                $b = (string)($module[$key] ?? '');
                if ($a !== $b) {
                    $rows[] = ['element' => $label($string, $i + 1), 'before' => $a, 'after' => $b];
                    $changed = true;
                }
            }
            $a = $prev === null ? '' : implode(' · ', (array)$prev['themes']);
            $b = implode(' · ', (array)$module['themes']);
            if ($a !== $b) {
                $rows[] = ['element' => $label('cur_cmp_themes', $i + 1), 'before' => $a, 'after' => $b];
                $changed = true;
            }
            if ($changed) {
                $affected[] = $uuid;
            }
            $modules[] = ['n' => $i + 1, 'title' => (string)($module['title'] ?? ''), 'changed' => $changed];
        }
        foreach ($old['modules'] as $i => $module) {
            if (!isset($seen[$module['uuid']])) {
                $rows[] = ['element' => $label('cur_cmp_statement', $i + 1), 'before' => (string)$module['statement'],
                    'after' => ''];
                $affected[] = (string)$module['uuid'];
                $modules[] = ['n' => $i + 1, 'title' => (string)($module['title'] ?? ''), 'changed' => true,
                    'removed' => true];
            }
        }
        // Explicit flags: a value such as «0» is still a value in Mustache (S10-8).
        $rows = array_map(fn($r) => $r + ['hasbefore' => $r['before'] !== '', 'hasafter' => $r['after'] !== ''], $rows);
        return ['rows' => $rows, 'modules' => $modules, 'affected' => $affected];
    }

    /**
     * Published template versions newer than the one the project uses, of the same family (P3 hint).
     *
     * @param \stdClass $project
     * @return \stdClass[]
     */
    public static function newer_templates(\stdClass $project): array {
        global $DB;

        $current = (int)$project->templateid > 0 ? $DB->get_record('local_crea_template', ['id' => $project->templateid]) : null;
        if (!$current) {
            return [];
        }
        return array_values(array_filter(
            template_service::adoptable(),
            fn($t) => $t->familyidnumber === $current->familyidnumber && (int)$t->version > (int)$current->version
        ));
    }

    /**
     * Next version number of the source of a project.
     *
     * @param int $projectid
     * @return int
     */
    private static function next_version(int $projectid): int {
        global $DB;

        return (int)$DB->get_field_sql(
            'SELECT MAX(version) FROM {local_crea_curricular} WHERE projectid = :projectid',
            ['projectid' => $projectid]
        ) + 1;
    }

    /**
     * Supersede the adopted version by a new one: the old row, its file and its objectives stay as they were
     * (only its status says it no longer rules) and the new row records what it changed (RN-010, RN-027).
     *
     * @param \stdClass $previous Adopted version.
     * @param \stdClass $row New version (its scopenote is completed here).
     * @param array $model Reading of the new version.
     * @param string $kind package, correction or document.
     * @return array Impact for the act: previous (id and version) and affected (objective uuids).
     */
    private static function supersede(\stdClass $previous, \stdClass $row, array $model, string $kind = 'document'): array {
        global $DB;

        $compare = self::compare($previous, $model);
        $note = $row->scopenote ? (array)json_decode((string)$row->scopenote, true) : [];
        $note += ['kind' => $kind];
        $note['previous'] = (int)$previous->version;
        $note['affected'] = $compare['affected'];
        $row->scopenote = canonical_json::encode($note);
        $DB->set_field('local_crea_curricular', 'status', 'superseded', ['id' => $previous->id]);
        return ['previous' => ['id' => (int)$previous->id, 'version' => (int)$previous->version],
            'affected' => $compare['affected']];
    }

    /**
     * The template the project already uses: a later curricular version keeps it, even if it was withdrawn
     * from new adoptions afterwards (RF-C02-005).
     *
     * @param \stdClass $project
     * @return \stdClass
     */
    private static function kept_template(\stdClass $project): \stdClass {
        global $DB;

        $template = (int)$project->templateid > 0 ? $DB->get_record('local_crea_template', ['id' => $project->templateid])
            : null;
        if (!$template) {
            throw new rule_exception('templatenotadoptable');
        }
        return $template;
    }

    /**
     * Latest fixed version of the package of a project, for the DI to review before adopting.
     *
     * @param \stdClass $project
     * @param int $userid
     * @return package_copy|null Null when Syllabus does not serve it (denied, missing or unavailable).
     */
    public static function latest_package(\stdClass $project, int $userid): ?package_copy {
        if ($project->origin !== 'syllabus' || (int)$project->requestitemid <= 0) {
            return null;
        }
        try {
            return self::gateway()->package((int)$project->requestitemid, 0, $userid);
        } catch (\coding_exception $e) {
            throw $e;
        } catch (\moodle_exception $e) {
            return null;
        }
    }

    /**
     * What blocks the start of development on the curricular side (PA-C02-001B): S10 asks it before
     * «Iniciar desarrollo».
     *
     * A fixed copy that no longer matches its fingerprint blocks as much as a missing one: the record is
     * kept and shown with a diagnosis, never regenerated (S9-10).
     *
     * @param int $projectid
     * @return string[] source (no adopted source), sourcedamaged (its copy was altered), template (no
     *         adopted template) and templatedamaged (its manifest was altered).
     */
    public static function start_blockers(int $projectid): array {
        global $DB;

        $blockers = [];
        $adopted = self::adopted($projectid);
        if (!$adopted) {
            $blockers[] = 'source';
        } else if (!self::intact($adopted)) {
            $blockers[] = 'sourcedamaged';
        }
        $templateid = (int)$DB->get_field('local_crea_project', 'templateid', ['id' => $projectid]);
        $template = $templateid > 0 ? $DB->get_record('local_crea_template', ['id' => $templateid]) : null;
        if (!$template) {
            $blockers[] = 'template';
        } else if (!template_service::intact($template)) {
            $blockers[] = 'templatedamaged';
        }
        return $blockers;
    }

    /**
     * Objectives of a version, in order.
     *
     * @param int $curricularid
     * @return \stdClass[]
     */
    public static function objectives(int $curricularid): array {
        global $DB;

        return array_values($DB->get_records(
            'local_crea_objective',
            ['curricularid' => $curricularid],
            'essential DESC, sortorder ASC, id ASC'
        ));
    }

    /**
     * Common reading of a source for the view: a package or a manual record.
     *
     * @param \stdClass|null $row Stored version, or null with $copy.
     * @param package_copy|null $copy Package not yet adopted.
     * @return array origin, code, program, unit, credits, hours, justification, general, methodology,
     *         evaluation, bibliography, transversals, modules (title, statement, cognitive, hours, themes) and
     *         absent (keys of the fields the document does not bring).
     * @throws rule_exception sourcedamaged when a fixed copy no longer matches its fingerprint.
     */
    public static function model(?\stdClass $row, ?package_copy $copy = null): array {
        if ($copy === null && $row && $row->status !== 'draft' && !self::intact($row)) {
            // An altered fixed copy is never read as if it were the adopted source (S9-10).
            throw new rule_exception('sourcedamaged');
        }
        if ($copy !== null || ($row && $row->origin === 'syllabus')) {
            $package = $copy !== null ? $copy->to_array() : (array)json_decode((string)$row->snapshot, true);
            return self::package_model($package);
        }
        return self::model_of_fields(self::fields($row));
    }

    /**
     * Reading of transcribed fields for the view and the comparison.
     *
     * @param array $fields
     * @return array As {@see self::model()}.
     */
    private static function model_of_fields(array $fields): array {
        $value = fn($key) => $fields[$key]['absent'] ? '' : trim($fields[$key]['value']);
        $model = [
            'origin' => 'manual',
            'code' => $value('code'),
            'program' => $value('program'),
            'unit' => '',
            'credits' => $value('credits'),
            'hours' => $value('hours'),
            'justification' => $value('justification'),
            'general' => $value('general'),
            'methodology' => $value('methodology'),
            'evaluation' => $value('evaluation'),
            'bibliography' => self::lines($value('bibliography')),
            'transversals' => self::lines($value('transversals')),
            'modules' => [],
            'absent' => array_keys(array_filter($fields, fn($f) => $f['absent'])),
        ];
        foreach (self::manual_objectives($fields) as $objective) {
            if ($objective['essential']) {
                $model['modules'][] = $objective;
            }
        }
        return $model;
    }

    /**
     * Acts on the source and the template of a project, oldest first.
     *
     * @param int $projectid
     * @return \stdClass[]
     */
    public static function acts(int $projectid): array {
        global $DB;

        return array_values($DB->get_records_select(
            'local_crea_act',
            "projectid = :projectid AND (action IN ('source_draft', 'source_document', 'correct_source', 'adopt_source',
                'adopt_template') OR (action = 'request' AND result = 'nomatch'))",
            ['projectid' => $projectid],
            'timecreated ASC, id ASC'
        ));
    }

    /**
     * Read a version of the package from Syllabus, refusing one that is not intact.
     *
     * @param int $requestitemid
     * @param int $version
     * @param int $userid
     * @return package_copy
     */
    private static function read_package(int $requestitemid, int $version, int $userid): package_copy {
        try {
            $copy = self::gateway()->package($requestitemid, $version, $userid);
        } catch (\coding_exception $e) {
            throw $e;
        } catch (\moodle_exception $e) {
            throw new rule_exception('packageunavailable');
        }
        if (!$copy->intact || $copy->requestitemid !== $requestitemid) {
            throw new rule_exception('packagealtered');
        }
        return $copy;
    }

    /**
     * A template version open to new adoptions (RF-C02-005: a withdrawn one is not offered).
     *
     * @param int $templateid
     * @return \stdClass
     */
    private static function adoptable_template(int $templateid): \stdClass {
        global $DB;

        $template = $DB->get_record('local_crea_template', ['id' => $templateid]);
        if (!$template || $template->status !== 'published' || !template_service::intact($template)) {
            throw new rule_exception('templatenotadoptable');
        }
        return $template;
    }

    /**
     * Fix the template version of the project with its own act (RN-029: no silent migration later).
     *
     * @param \stdClass $project
     * @param grant $grant
     * @param \stdClass $template
     * @param \stdClass $row Source adopted with it.
     */
    private static function fix_template(\stdClass $project, grant $grant, \stdClass $template, \stdClass $row): void {
        global $DB;

        $before = (int)$project->templateid;
        $DB->set_field('local_crea_project', 'templateid', (int)$template->id, ['id' => $project->id]);
        act_log::record($grant->act_fields() + [
            'objecttype' => 'template',
            'objectid' => (int)$template->id,
            'objectversion' => (int)$template->version,
            'action' => 'adopt_template',
            'result' => 'adopted',
            'payload' => ['before' => $before ?: null, 'after' => (int)$template->id,
                'family' => (string)$template->familyidnumber, 'version' => (int)$template->version,
                'sha256' => (string)$template->sha256, 'curricularid' => (int)$row->id],
        ]);
    }

    /**
     * Store the approved PDF of a draft from the actor's draft area and withdraw the one it replaces.
     *
     * @param grant $grant
     * @param \stdClass $row Draft.
     * @param int $draftitemid
     * @return int Id of the file row, 0 when the area is empty.
     */
    private static function draft_file(grant $grant, \stdClass $row, int $draftitemid): int {
        global $DB;

        $files = get_file_storage()->get_area_files(
            \context_user::instance($grant->userid)->id,
            'user',
            'draft',
            $draftitemid,
            'id',
            false
        );
        $old = (int)$row->fileid > 0 ? $DB->get_record('local_crea_file', ['id' => $row->fileid]) : null;
        $new = 0;
        if (count($files) > 1) {
            throw new rule_exception('incomplete');
        }
        if ($files) {
            $new = (int)file_store::store_from_draft_area(
                $grant,
                'curricular',
                (int)$row->id,
                (int)$row->version,
                'curricular_pdf',
                $draftitemid
            )->id;
        }
        if ($old && (int)$old->id !== $new && $old->status === 'draft' && (int)$old->userid === $grant->userid) {
            file_store::withdraw($grant, (int)$old->id, get_string('cur_filereplaced', 'local_crea'));
        }
        return $new;
    }

    /**
     * Normalise the fields sent by the form: only known keys; essential fields are never absent.
     *
     * @param array $fields
     * @return array
     */
    private static function clean_fields(array $fields): array {
        $clean = [];
        foreach (self::FIELDS as $key => $rule) {
            $value = (array)($fields[$key] ?? []);
            $absent = !$rule['essential'] && !empty($value['absent']);
            $text = $absent ? '' : trim(clean_param((string)($value['value'] ?? ''), PARAM_TEXT));
            $clean[$key] = ['value' => $text, 'absent' => $absent];
        }
        return $clean;
    }

    /**
     * Visible state of a draft for the act.
     *
     * @param \stdClass $row
     * @return array
     */
    private static function draft_state(\stdClass $row): array {
        return ['docversion' => (string)($row->docversion ?? ''), 'docdate' => (int)($row->docdate ?? 0),
            'link' => (string)($row->link ?? ''), 'fileid' => (int)$row->fileid,
            'sha256' => hash('sha256', (string)$row->snapshot)];
    }

    /**
     * Non-empty lines of a text.
     *
     * @param string $text
     * @return string[]
     */
    private static function lines(string $text): array {
        return array_values(array_filter(array_map('trim', preg_split('/\R/u', $text)), fn($l) => $l !== ''));
    }

    /**
     * Hours per module as integers, or null when a line is not a whole number.
     *
     * @param string $text
     * @return int[]|null
     */
    private static function hours_lines(string $text): ?array {
        $hours = [];
        foreach (self::lines($text) as $line) {
            if (!preg_match('/^\d{1,4}$/', $line)) {
                return null;
            }
            $hours[] = (int)$line;
        }
        return $hours;
    }

    /**
     * Objectives of a manual record: one module per essential objective, the transversal ones apart.
     * Hours come only from the document; without them they stay empty (PA-C02-002A).
     *
     * @param array $fields
     * @return array[] uuid, essential, statement, title, themes, cognitive, hours, sortorder, provenance.
     */
    private static function manual_objectives(array $fields): array {
        $text = fn($key) => $fields[$key]['absent'] ? '' : $fields[$key]['value'];
        $modules = self::lines($text('modules'));
        $hours = $fields['modulehours']['absent'] ? [] : (self::hours_lines($text('modulehours')) ?? []);
        $objectives = [];
        foreach (self::lines($text('essentials')) as $i => $statement) {
            $parts = isset($modules[$i]) ? array_values(array_filter(array_map(
                'trim',
                explode(self::THEME_SEPARATOR, $modules[$i])
            ), fn($p) => $p !== '')) : [];
            $objectives[] = [
                'uuid' => 'm' . ($i + 1),
                'essential' => true,
                'statement' => $statement,
                'title' => $parts ? array_shift($parts) : null,
                'themes' => $parts,
                'cognitive' => null,
                'hours' => $hours[$i] ?? null,
                'sortorder' => $i + 1,
                'provenance' => 'transcribed',
            ];
        }
        foreach (self::lines($text('transversals')) as $i => $statement) {
            $objectives[] = ['uuid' => 't' . ($i + 1), 'essential' => false, 'statement' => $statement, 'title' => null,
                'themes' => [], 'cognitive' => null, 'hours' => null, 'sortorder' => $i + 1, 'provenance' => 'transcribed'];
        }
        return $objectives;
    }

    /**
     * Objectives of a package: the logical keys of Syllabus are their identity; each essential one is a
     * module whose title and themes are the topics linked to it. The package brings no hours per module.
     *
     * @param array $package Copy as an array.
     * @return array[]
     */
    private static function package_objectives(array $package): array {
        $topics = (array)($package['blocks']['relations']['topics'] ?? []);
        $objectives = [];
        $order = 0;
        $list = (array)($package['blocks']['syllabus']['objectives'] ?? []);
        usort($list, fn($a, $b) => [(int)($a['sortorder'] ?? 0), (string)$a['logicalkey']]
            <=> [(int)($b['sortorder'] ?? 0), (string)$b['logicalkey']]);
        foreach ($list as $objective) {
            $key = (string)$objective['logicalkey'];
            $title = null;
            $themes = [];
            foreach ($topics as $topic) {
                if (empty($topic['parent']) && in_array($key, (array)($topic['objectives'] ?? []), true)) {
                    $title = $title ?? (string)$topic['title'];
                    foreach ($topics as $child) {
                        if (($child['parent'] ?? null) === $topic['logicalkey']) {
                            $themes[] = (string)$child['title'];
                        }
                    }
                }
            }
            $objectives[] = [
                'uuid' => $key,
                'essential' => ($objective['objectivetype'] ?? '') === 'essential',
                'statement' => (string)$objective['statement'],
                'title' => $title,
                'themes' => $themes,
                'cognitive' => $objective['cognitivelevel'] ?? null,
                'hours' => null,
                'sortorder' => ++$order,
                'provenance' => 'package',
            ];
        }
        return $objectives;
    }

    /**
     * Reading of a package for the view.
     *
     * @param array $package
     * @return array
     */
    private static function package_model(array $package): array {
        $syllabus = (array)($package['blocks']['syllabus'] ?? []);
        $context = (array)($package['blocks']['context'] ?? []);
        $program = (array)($context['contexts'][0]['program'] ?? []);
        $model = [
            'origin' => 'syllabus',
            'code' => (string)($syllabus['code'] ?? ''),
            'program' => (string)($program['name'] ?? ''),
            'unit' => (string)($context['ownerunit']['name'] ?? ''),
            'credits' => isset($syllabus['credits']) ? (string)$syllabus['credits'] : '',
            'hours' => isset($syllabus['totalhours']) ? (string)$syllabus['totalhours'] : '',
            'justification' => (string)($syllabus['justification'] ?? ''),
            'general' => '',
            'methodology' => (string)($syllabus['methodology'] ?? ''),
            'evaluation' => (string)($package['blocks']['evaluation']['horizon'] ?? ''),
            'bibliography' => array_values(array_map(
                fn($s) => (string)$s['description'],
                (array)($package['blocks']['relations']['sources'] ?? [])
            )),
            'transversals' => [],
            'modules' => [],
            'absent' => [],
        ];
        foreach (self::package_objectives($package) as $objective) {
            if ($objective['essential']) {
                $model['modules'][] = $objective;
            } else {
                $model['transversals'][] = $objective['statement'];
            }
        }
        return $model;
    }

    /**
     * Insert the objectives of an adopted version.
     *
     * @param \stdClass $row
     * @param array[] $objectives
     */
    private static function insert_objectives(\stdClass $row, array $objectives): void {
        global $DB;

        foreach ($objectives as $objective) {
            $DB->insert_record('local_crea_objective', (object)[
                'curricularid' => (int)$row->id,
                'uuid' => \core_text::substr((string)$objective['uuid'], 0, 64),
                'essential' => $objective['essential'] ? 1 : 0,
                'statement' => (string)$objective['statement'],
                'title' => $objective['title'] !== null ? \core_text::substr((string)$objective['title'], 0, 255) : null,
                'themes' => $objective['themes'] ? json_encode($objective['themes'], JSON_UNESCAPED_UNICODE) : null,
                'cognitive' => $objective['cognitive'] !== null ? \core_text::substr((string)$objective['cognitive'], 0, 100)
                    : null,
                'hours' => $objective['hours'],
                'sortorder' => (int)$objective['sortorder'],
                'provenance' => (string)$objective['provenance'],
            ]);
        }
    }
}

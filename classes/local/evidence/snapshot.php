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
 * Fixed versions of modules and cross-cutting components (T1 «Versiones y evidencias inmutables»,
 * DT-2, RF-X-002, RN-010, RN-023, RN-027).
 *
 * Presenting serialises the content as canonical JSON, fingerprints it with SHA-256 and, in the
 * transaction of project_guard, writes the act «present», the version row and the snapshot file
 * cited by that act. No column of a version is updated afterwards except status, and only by an act
 * of a later session (S3-3). Whether a version is current is calculated: it is the last one
 * presented for its object.
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class snapshot {
    /** @var string[] Objects with their own version (T1: module, each cross-cutting component and, S16-3, each
     * general resource, which P6 validates one by one). */
    public const OBJECTTYPES = ['module', 'component', 'need', 'structure'];

    /** @var array[] Guarded writes that may fix a version, with the act they record and the objects they may fix:
     * the DI presents a module; an expert or a supervisor fixes the copy of a component or general resource that
     * they validate, which has no presentation (S16-2); an editorial change of the DI fixes the next version of its
     * module (S17-3). A validator never fixes a design version of the DI. */
    private const FIXERS = [
        'present' => ['act' => 'present', 'types' => ['module']],
        // An editorial change of the DI fixes the next version at once and carries the conformities (T1, S17-3).
        'edit_design' => ['act' => 'carry', 'types' => ['module']],
        'validate_discipline' => ['act' => 'fix', 'types' => ['component', 'need']],
        'validate_pedagogy' => ['act' => 'fix', 'types' => ['component', 'need']],
        // Applying a change of structure keeps the whole previous structure as a fixed copy (RF-C03-009, S18-3).
        'apply_structure' => ['act' => 'preserve', 'types' => ['structure']],
    ];

    /** @var string[] Change classes (P5): initial, editorial carries conformities, the rest do not. */
    public const CHANGECLASSES = ['initial', 'editorial', 'didactic', 'evaluative', 'tutoring', 'resource', 'structure'];

    /**
     * Present a new version of an object. Runs inside project_guard::write() with action «present», or with a
     * validation when the version is fixed by the first conformity on that content (S16-2): the act is then
     * «fix» instead of «present». The version it replaces becomes «superseded».
     *
     * The caller (the module and component services of S12 to S16) must have checked that the object
     * belongs to the granted project before calling: modules and components do not exist yet in S3.
     * Here only an object that already has versions in another project is refused (S3-3).
     *
     * @param grant $grant Grant of the write in progress.
     * @param string $objecttype module or component.
     * @param int $objectid
     * @param array $content Everything the validators will see: data, activities, pages, contributions,
     *        needs and the curricular and template versions it depends on.
     * @param string $changeclass One of {@see self::CHANGECLASSES}.
     * @return \stdClass The new row of local_crea_version.
     * @throws rule_exception unchanged when the content is identical to the current version (a retry).
     */
    public static function present(
        grant $grant,
        string $objecttype,
        int $objectid,
        array $content,
        string $changeclass = 'initial'
    ): \stdClass {
        global $DB;

        if (!isset(self::FIXERS[$grant->action]) || !project_guard::is_active($grant)) {
            throw new \coding_exception('A version is presented only inside project_guard::write(\'present\')');
        }
        if (!in_array($objecttype, self::OBJECTTYPES, true) || $objectid <= 0) {
            throw new \coding_exception('Unknown versioned object: ' . $objecttype);
        }
        if (!in_array($objecttype, self::FIXERS[$grant->action]['types'], true)) {
            throw new \coding_exception('A ' . $grant->action . ' write cannot fix a ' . $objecttype . ' version');
        }
        if (!in_array($changeclass, self::CHANGECLASSES, true)) {
            throw new \coding_exception('Unknown change class: ' . $changeclass);
        }

        $json = canonical_json::encode($content);
        $sha = hash('sha256', $json);
        $current = self::current($objecttype, $objectid);
        if ($current && (int)$current->projectid !== (int)$grant->projectid) {
            // An object belongs to one project: another project's object is reported as missing.
            throw new \local_crea\local\access\access_denied();
        }
        // The same content twice is a retry or a double click, never a new version (PA-X-002B).
        if ($current && hash_equals($current->sha256, $sha)) {
            throw new rule_exception('unchanged');
        }
        $number = $current ? (int)$current->version + 1 : 1;

        $actid = act_log::record($grant->act_fields() + [
            'objecttype' => $objecttype,
            'objectid' => $objectid,
            'objectversion' => $number,
            'action' => self::FIXERS[$grant->action]['act'],
            'result' => $changeclass,
            'payload' => ['sha256' => $sha, 'previous' => $current ? (int)$current->version : 0],
        ]);
        $version = (object)[
            'projectid' => (int)$grant->projectid,
            'objecttype' => $objecttype,
            'objectid' => $objectid,
            'version' => $number,
            'snapshot' => $json,
            'sha256' => $sha,
            'presentedby' => $grant->userid,
            'timepresented' => time(),
            'status' => 'presented',
            'changeclass' => $changeclass,
            'actid' => $actid,
        ];
        // The unique index (objecttype, objectid, version) is the last barrier against a race.
        try {
            $version->id = (int)$DB->insert_record('local_crea_version', $version);
        } catch (\dml_write_exception $e) {
            throw new rule_exception('stale');
        }
        if ($current && $current->status !== 'superseded') {
            // The only column a later act changes (S3-3): the antecedent keeps its content and its decisions.
            $DB->set_field('local_crea_version', 'status', 'superseded', ['id' => $current->id]);
        }
        file_store::store_cited(
            $grant,
            $actid,
            'version',
            $version->id,
            $number,
            'snapshot',
            "{$objecttype}-{$objectid}-v{$number}.json",
            $json
        );
        return $version;
    }

    /**
     * Current version of an object: the last one presented.
     *
     * @param string $objecttype
     * @param int $objectid
     * @return \stdClass|null
     */
    public static function current(string $objecttype, int $objectid): ?\stdClass {
        global $DB;

        $records = $DB->get_records(
            'local_crea_version',
            ['objecttype' => $objecttype, 'objectid' => $objectid],
            'version DESC',
            '*',
            0,
            1
        );
        return $records ? reset($records) : null;
    }

    /**
     * The version an actor had open, if and only if it is still the current one of its object.
     *
     * Validations and approvals call this inside their project_guard write: an act based on a
     * superseded version is rejected and never validates the new one silently (RN-023, PA-X-002A).
     *
     * @param grant $grant
     * @param int $versionid Version the actor had open.
     * @return \stdClass Row of local_crea_version.
     * @throws rule_exception stale when a newer version exists.
     */
    public static function require_current(grant $grant, int $versionid): \stdClass {
        global $DB;

        $version = $DB->get_record('local_crea_version', ['id' => $versionid]);
        if (!$version || (int)$version->projectid !== (int)$grant->projectid) {
            throw new \local_crea\local\access\access_denied();
        }
        $current = self::current($version->objecttype, (int)$version->objectid);
        if (!$current || (int)$current->id !== (int)$version->id) {
            throw new rule_exception('stale');
        }
        return $version;
    }

    /**
     * Whether a version is intact: its JSON matches its fingerprint and the snapshot file matches both.
     *
     * @param \stdClass $version Row of local_crea_version.
     * @return bool
     */
    public static function verify(\stdClass $version): bool {
        global $DB;

        if (!hash_equals((string)$version->sha256, hash('sha256', (string)$version->snapshot))) {
            return false;
        }
        $files = $DB->get_records('local_crea_file', ['objecttype' => 'version', 'objectid' => $version->id,
            'purpose' => 'snapshot'], 'id ASC');
        if (count($files) !== 1) {
            return false;
        }
        $file = reset($files);
        return hash_equals((string)$version->sha256, (string)$file->sha256) && file_store::intact($file);
    }

    /**
     * Decoded content of a version.
     *
     * @param \stdClass $version
     * @return mixed
     */
    public static function content(\stdClass $version) {
        return json_decode((string)$version->snapshot, true, 512, JSON_THROW_ON_ERROR);
    }
}

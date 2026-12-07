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

namespace local_crea\local\template;

use local_crea\local\access\access_service;
use local_crea\local\access\rule_exception;
use local_crea\local\evidence\act_log;
use local_crea\local\evidence\canonical_json;

/**
 * Versions of institutional template families (RF-C02-004, RN-029, UI-C02-002).
 *
 * Development prepares each version as a package with a fixed manifest (kinds, components and
 * changes); nobody edits it from the interface. A leader of a scope reviews it and publishes it for
 * new adoptions with the reference of the institutional act, or withdraws it from new adoptions with
 * a reason. Publishing or withdrawing never touches a project: each one keeps the version it adopted
 * until its DI adopts another expressly (RF-C02-005, S10). Every change is an act.
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class template_service {
    /** @var string[] Kinds of template a package may cover (RF-C02-004). */
    public const KINDS = ['syllabus', 'design', 'delivery'];

    /** @var int Highest version number a package may carry. */
    private const MAXVERSION = 999999;

    /** @var string Function recorded in the act of preparation: development, outside the project functions. */
    public const DEVELOPMENT = 'development';

    /**
     * Read and normalise a manifest written by development.
     *
     * @param string $json Manifest: family {idnumber, name}, version, package, kinds, components [{key, name}], changes.
     * @return array Normalised manifest.
     * @throws rule_exception manifest when it is incomplete or malformed.
     */
    public static function parse_manifest(string $json): array {
        $data = json_decode($json, true);
        if (!is_array($data)) {
            throw new rule_exception('manifest');
        }
        if (!is_array($data['family'] ?? null)) {
            throw new rule_exception('manifest');
        }
        $idnumber = clean_param((string)($data['family']['idnumber'] ?? ''), PARAM_ALPHANUMEXT);
        $name = trim(clean_param((string)($data['family']['name'] ?? ''), PARAM_TEXT));
        $package = trim(clean_param((string)($data['package'] ?? ''), PARAM_TEXT));
        $version = $data['version'] ?? null;
        foreach (['kinds', 'changes'] as $list) {
            foreach ((array)($data[$list] ?? []) as $item) {
                if (!is_scalar($item)) {
                    throw new rule_exception('manifest');
                }
            }
        }
        foreach ([$data['family']['idnumber'] ?? '', $data['family']['name'] ?? '', $data['package'] ?? ''] as $item) {
            if (!is_scalar($item)) {
                throw new rule_exception('manifest');
            }
        }
        $kinds = array_values(array_unique(array_map('strval', (array)($data['kinds'] ?? []))));
        $components = [];
        foreach ((array)($data['components'] ?? []) as $component) {
            if (!is_array($component) || !is_scalar($component['key'] ?? '') || !is_scalar($component['name'] ?? '')) {
                throw new rule_exception('manifest');
            }
            $key = clean_param((string)($component['key'] ?? ''), PARAM_ALPHANUMEXT);
            $label = trim(clean_param((string)($component['name'] ?? ''), PARAM_TEXT));
            if ($key === '' || $label === '' || isset($components[$key])) {
                throw new rule_exception('manifest');
            }
            $components[$key] = ['key' => $key, 'name' => $label];
        }
        $changes = array_values(array_filter(array_map(
            fn($c) => trim(clean_param((string)$c, PARAM_TEXT)),
            (array)($data['changes'] ?? [])
        ), fn($c) => $c !== ''));
        if (
            $idnumber === '' || \core_text::strlen($idnumber) > 100 || $name === '' || $package === '' ||
            \core_text::strlen($package) > 100 || !is_int($version) || $version < 0 || $version > self::MAXVERSION || !$kinds ||
            array_diff($kinds, self::KINDS) || !$components
        ) {
            throw new rule_exception('manifest');
        }
        return [
            'family' => ['idnumber' => $idnumber, 'name' => \core_text::substr($name, 0, 255)],
            'version' => $version,
            'package' => $package,
            'kinds' => $kinds,
            'components' => array_values($components),
            'changes' => $changes,
        ];
    }

    /**
     * Register a version prepared by development (command line, never the interface: PA-C02-004B).
     *
     * Preparing the same package again returns the version already registered. A different package
     * with the number of a registered version, or an older number, is refused: a new structure needs
     * the next version.
     *
     * @param string $json Manifest.
     * @param int $userid Account that runs the preparation for development.
     * @return \stdClass Row of local_crea_template.
     */
    public static function prepare(string $json, int $userid): \stdClass {
        $manifest = self::parse_manifest($json);
        $content = canonical_json::encode($manifest);
        $sha = hash('sha256', $content);
        $family = $manifest['family']['idnumber'];

        return self::change($family, function () use ($manifest, $content, $sha, $family, $userid) {
            global $DB;

            $existing = $DB->get_record('local_crea_template', ['familyidnumber' => $family,
                'version' => $manifest['version']]);
            if ($existing) {
                if (hash_equals((string)$existing->sha256, $sha)) {
                    return $existing;
                }
                throw new rule_exception('templateimmutable');
            }
            $max = $DB->get_field_sql(
                'SELECT MAX(version) FROM {local_crea_template} WHERE familyidnumber = :family',
                ['family' => $family]
            );
            if ($max !== null && $max !== false && (int)$max >= $manifest['version']) {
                throw new rule_exception('templateorder');
            }
            $now = time();
            $row = (object)[
                'familyidnumber' => $family,
                'familyname' => $manifest['family']['name'],
                'version' => $manifest['version'],
                'packageref' => $manifest['package'],
                'manifest' => $content,
                'sha256' => $sha,
                'status' => 'prepared',
                'preparedby' => $userid,
                'timeprepared' => $now,
                'publishedby' => 0,
                'timepublished' => 0,
                'withdrawnby' => 0,
                'timewithdrawn' => 0,
                'usermodified' => $userid,
                'timecreated' => $now,
                'timemodified' => $now,
            ];
            $row->id = (int)$DB->insert_record('local_crea_template', $row);
            act_log::record([
                'objecttype' => 'template',
                'objectid' => $row->id,
                'objectversion' => $row->version,
                'action' => 'template_prepare',
                'func' => self::DEVELOPMENT,
                'userid' => $userid,
                'result' => 'prepared',
                'payload' => ['before' => null, 'after' => self::state($row)],
            ]);
            return $row;
        });
    }

    /**
     * Publish a prepared version for new adoptions (leader of a scope, D5).
     *
     * @param int $scopeid Scope whose leader acts.
     * @param int $templateid
     * @param string $reference Reference of the institutional act.
     * @param bool $reviewed The leader declares that the package and its identification were reviewed.
     * @return \stdClass Row after the change.
     */
    public static function publish(int $scopeid, int $templateid, string $reference, bool $reviewed): \stdClass {
        access_service::authorize('template_publish', 0, $scopeid);
        $reference = trim(clean_param($reference, PARAM_TEXT));
        if ($reference === '') {
            throw new rule_exception('referencerequired');
        }
        if (!$reviewed) {
            throw new rule_exception('packagereviewed');
        }
        $family = self::family_of($templateid);
        return self::change($family, function () use ($scopeid, $templateid, $reference) {
            global $DB;

            // Authority is checked again under the lock: an enablement may have ended meanwhile (RN-008).
            $grant = access_service::authorize('template_publish', 0, $scopeid);
            $row = $DB->get_record('local_crea_template', ['id' => $templateid], '*', MUST_EXIST);
            if ($row->status !== 'prepared') {
                throw new rule_exception('templatestale');
            }
            if (!self::intact($row)) {
                throw new rule_exception('templatealtered');
            }
            $before = self::state($row);
            $now = time();
            $row->status = 'published';
            $row->publishedby = $grant->userid;
            $row->timepublished = $now;
            $row->publishref = \core_text::substr($reference, 0, 255);
            $row->usermodified = $grant->userid;
            $row->timemodified = $now;
            // Only the columns of the publication: the package itself is never written again.
            $DB->update_record('local_crea_template', (object)['id' => $row->id, 'status' => $row->status,
                'publishedby' => $row->publishedby, 'timepublished' => $row->timepublished, 'publishref' => $row->publishref,
                'usermodified' => $row->usermodified, 'timemodified' => $row->timemodified]);
            act_log::record($grant->act_fields() + [
                'objecttype' => 'template',
                'objectid' => (int)$row->id,
                'objectversion' => (int)$row->version,
                'action' => 'template_publish',
                'result' => 'published',
                'reason' => $reference,
                'payload' => ['before' => $before, 'after' => self::state($row), 'inuse' => self::in_use((int)$row->id)],
            ]);
            return $row;
        });
    }

    /**
     * Withdraw a published version from new adoptions; projects that use it keep it (RF-C02-004).
     *
     * @param int $scopeid Scope whose leader acts.
     * @param int $templateid
     * @param string $reason
     * @return \stdClass Row after the change.
     */
    public static function withdraw(int $scopeid, int $templateid, string $reason): \stdClass {
        access_service::authorize('template_withdraw', 0, $scopeid);
        $reason = trim(clean_param($reason, PARAM_TEXT));
        if ($reason === '') {
            throw new rule_exception('reasonrequired');
        }
        $family = self::family_of($templateid);
        return self::change($family, function () use ($scopeid, $templateid, $reason) {
            global $DB;

            // Authority is checked again under the lock: an enablement may have ended meanwhile (RN-008).
            $grant = access_service::authorize('template_withdraw', 0, $scopeid);
            $row = $DB->get_record('local_crea_template', ['id' => $templateid], '*', MUST_EXIST);
            if ($row->status !== 'published') {
                throw new rule_exception('templatestale');
            }
            $before = self::state($row);
            $now = time();
            $row->status = 'withdrawn';
            $row->withdrawnby = $grant->userid;
            $row->timewithdrawn = $now;
            $row->withdrawreason = $reason;
            $row->usermodified = $grant->userid;
            $row->timemodified = $now;
            // Only the columns of the withdrawal; an altered package can still be withdrawn from new adoptions.
            $DB->update_record('local_crea_template', (object)['id' => $row->id, 'status' => $row->status,
                'withdrawnby' => $row->withdrawnby, 'timewithdrawn' => $row->timewithdrawn,
                'withdrawreason' => $row->withdrawreason, 'usermodified' => $row->usermodified,
                'timemodified' => $row->timemodified]);
            act_log::record($grant->act_fields() + [
                'objecttype' => 'template',
                'objectid' => (int)$row->id,
                'objectversion' => (int)$row->version,
                'action' => 'template_withdraw',
                'result' => 'withdrawn',
                'reason' => $reason,
                'payload' => ['before' => $before, 'after' => self::state($row), 'inuse' => self::in_use((int)$row->id)],
            ]);
            return $row;
        });
    }

    /**
     * Families with their versions, newest version first.
     *
     * @return array[] Keyed by family idnumber: idnumber, name and versions (rows).
     */
    public static function families(): array {
        global $DB;

        $families = [];
        foreach ($DB->get_records('local_crea_template', null, 'familyidnumber ASC, version DESC') as $row) {
            $key = (string)$row->familyidnumber;
            if (!isset($families[$key])) {
                // The newest version names the family.
                $families[$key] = ['idnumber' => $key, 'name' => (string)$row->familyname, 'versions' => []];
            }
            $families[$key]['versions'][] = $row;
        }
        return $families;
    }

    /**
     * Versions offered for new adoptions: only published ones (RF-C02-005).
     *
     * @return \stdClass[] Rows, by family and newest version first.
     */
    public static function adoptable(): array {
        global $DB;

        // A published version whose manifest no longer matches its fingerprint is not offered (S9-10).
        return array_values(array_filter($DB->get_records(
            'local_crea_template',
            ['status' => 'published'],
            'familyidnumber ASC, version DESC'
        ), fn($row) => self::intact($row)));
    }

    /**
     * Every project that keeps a template version, for the table of versions (one query, S9-16).
     *
     * @return \stdClass[] id, code, scopeid and templateid, by code.
     */
    public static function uses(): array {
        global $DB;

        return array_values($DB->get_records_select(
            'local_crea_project',
            'templateid > 0',
            [],
            'code ASC, id ASC',
            'id, code, scopeid, templateid'
        ));
    }

    /**
     * Projects that keep a version (RN-029): it stays readable for them after a withdrawal.
     *
     * @param int $templateid
     * @return int[] Project ids, ascending.
     */
    public static function in_use(int $templateid): array {
        global $DB;

        return array_map('intval', array_values($DB->get_fieldset_sql(
            'SELECT id FROM {local_crea_project} WHERE templateid = :templateid ORDER BY id',
            ['templateid' => $templateid]
        )));
    }

    /**
     * Acts of the life of a family (prepare, publish, withdraw), oldest first, as P3 lists them; the adoptions
     * by projects stay in each project (Antigravity S10, hallazgo 1).
     *
     * @param string $family
     * @return \stdClass[]
     */
    public static function acts(string $family): array {
        global $DB;

        return array_values($DB->get_records_sql(
            "SELECT a.*, t.version AS templateversion
               FROM {local_crea_act} a
               JOIN {local_crea_template} t ON t.id = a.objectid
              WHERE a.objecttype = 'template' AND t.familyidnumber = :family
                    AND a.action IN ('template_prepare', 'template_publish', 'template_withdraw')
           ORDER BY a.timecreated ASC, a.id ASC",
            ['family' => $family]
        ));
    }

    /**
     * Manifest of a version.
     *
     * @param \stdClass $row
     * @return array
     */
    public static function manifest(\stdClass $row): array {
        return (array)json_decode((string)$row->manifest, true);
    }

    /**
     * Whether the stored manifest still matches its fingerprint.
     *
     * @param \stdClass $row
     * @return bool
     */
    public static function intact(\stdClass $row): bool {
        return hash_equals((string)$row->sha256, hash('sha256', (string)$row->manifest));
    }

    /**
     * Family of a version, or the generic refusal when it does not exist.
     *
     * @param int $templateid
     * @return string
     */
    private static function family_of(int $templateid): string {
        global $DB;

        $family = $DB->get_field('local_crea_template', 'familyidnumber', ['id' => $templateid]);
        if ($family === false) {
            throw new rule_exception('templatestale');
        }
        return (string)$family;
    }

    /**
     * Run a change of a family under its own lock, in one transaction.
     *
     * @param string $family
     * @param callable $write
     * @return \stdClass
     */
    private static function change(string $family, callable $write): \stdClass {
        global $DB;

        if ($DB->is_transaction_started()) {
            throw new \coding_exception('A template change cannot run inside another transaction');
        }
        $factory = \core\lock\lock_config::get_lock_factory('local_crea_template');
        $lock = $factory->get_lock('family_' . sha1($family), 10);
        if (!$lock) {
            throw new rule_exception('templatebusy');
        }
        try {
            $transaction = $DB->start_delegated_transaction();
            try {
                $row = $write();
                $transaction->allow_commit();
            } catch (\Throwable $e) {
                $transaction->rollback($e);
            }
        } finally {
            $lock->release();
        }
        return $row;
    }

    /**
     * Comparable state of a version.
     *
     * @param \stdClass $row
     * @return array
     */
    private static function state(\stdClass $row): array {
        return [
            'family' => (string)$row->familyidnumber,
            'version' => (int)$row->version,
            'package' => (string)$row->packageref,
            'sha256' => (string)$row->sha256,
            'status' => (string)$row->status,
            'publishref' => isset($row->publishref) ? (string)$row->publishref : null,
            'withdrawreason' => isset($row->withdrawreason) ? (string)$row->withdrawreason : null,
        ];
    }
}

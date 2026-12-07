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

namespace local_crea\local\design;

use local_crea\local\curricular\curricular_service as cur;
use local_crea\local\access\grant;
use local_crea\local\project\project_guard;

/**
 * Modules of the design (T1, RF-C03-001, D2).
 *
 * When the DI starts the development, each essential objective of the adopted source becomes a module
 * with its own identity (S11-1). Before that, the ficha reads the same objectives as a proposal, without
 * writing anything. Typology and hours are the proposal of the source: the DI fixes them in the design
 * (D2); nothing is split evenly (RN-015).
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class module_service {
    /** @var string[] Typologies of V2.33, in route order. */
    public const TYPOLOGIES = ['foundation', 'immersive', 'active'];

    /** @var string[] Bloom level of the objective => typology proposed (D2, S11-3). */
    private const BY_LEVEL = [
        'remember' => 'foundation', 'understand' => 'foundation',
        'apply' => 'immersive', 'analyze' => 'immersive', 'analyse' => 'immersive',
        'evaluate' => 'active', 'create' => 'active',
    ];

    /**
     * Typology proposed for an objective: by its Bloom level and, without one, by its position as in
     * V2.33 (Fundamentación, Inmersión, Activa); beyond the third, none until the DI fixes it.
     *
     * @param string|null $cognitive
     * @param int $position From 1.
     * @return string|null
     */
    public static function typology_of(?string $cognitive, int $position): ?string {
        $level = \core_text::strtolower(trim((string)$cognitive));
        if (isset(self::BY_LEVEL[$level])) {
            return self::BY_LEVEL[$level];
        }
        return self::TYPOLOGIES[$position - 1] ?? null;
    }

    /**
     * Active modules of a project, in route order.
     *
     * @param int $projectid
     * @return \stdClass[]
     */
    public static function modules(int $projectid): array {
        global $DB;

        return array_values($DB->get_records(
            'local_crea_module',
            ['projectid' => $projectid, 'status' => 'active'],
            'sortorder ASC, id ASC'
        ));
    }

    /**
     * Create the modules of a project from its adopted source, once. Only inside the guarded write of the
     * start of the development (start_service), which holds the project lock, so two starts never both find
     * «no modules» and a failure leaves nothing (S15-8).
     *
     * @param grant $grant The grant of the project_guard::write('start_development') in progress.
     * @return array[] uuid and objectiveuuid of each module, for the act of the start.
     */
    public static function materialize(grant $grant): array {
        if ($grant->action !== 'start_development' || !project_guard::is_active($grant)) {
            throw new \coding_exception('Modules are created only inside project_guard::write(\'start_development\')');
        }
        return self::create_modules((int)$grant->projectid, 0);
    }

    /**
     * Shared core of the materialization: the start (guarded) and the upgrade (no other writer runs).
     *
     * @param int $projectid
     * @param int $curricularid Version of the source to read; 0 = the adopted one.
     * @return array[] uuid and objectiveuuid of each module.
     */
    private static function create_modules(int $projectid, int $curricularid): array {
        global $DB;

        $existing = self::modules($projectid);
        if (!$existing) {
            $adopted = $curricularid ? $DB->get_record('local_crea_curricular', ['id' => $curricularid,
                'projectid' => $projectid]) : cur::adopted($projectid);
            if (!$adopted) {
                return [];
            }
            // All the modules of a project or none: a retry never finds half of them (S11-2).
            $transaction = $DB->start_delegated_transaction();
            $now = time();
            $position = 0;
            foreach (cur::objectives((int)$adopted->id) as $objective) {
                if (!(int)$objective->essential) {
                    continue;
                }
                $position++;
                $DB->insert_record('local_crea_module', (object)[
                    'projectid' => $projectid,
                    'uuid' => \core\uuid::generate(),
                    'objectiveuuid' => (string)$objective->uuid,
                    'sortorder' => $position,
                    'title' => $objective->title,
                    'typology' => self::typology_of($objective->cognitive, $position),
                    'hours' => $objective->hours !== null ? (int)$objective->hours * 100 : null,
                    'status' => 'active',
                    'version' => 0,
                    'timecreated' => $now,
                    'timemodified' => $now,
                ]);
            }
            $transaction->allow_commit();
            $existing = self::modules($projectid);
        }
        return array_map(fn($m) => ['uuid' => (string)$m->uuid, 'objectiveuuid' => (string)$m->objectiveuuid], $existing);
    }

    /**
     * Upgrade to S11: projects that started before the modules existed get the modules of the source
     * named by their act of start, or of the adopted one when there is no act (S11-2). Nothing else changes.
     */
    public static function materialize_started(): void {
        global $CFG, $DB;

        // The upgrade runs with the site in maintenance: no request writes at the same time (S15-8).
        if (empty($CFG->upgraderunning)) {
            throw new \coding_exception('materialize_started() runs only during the upgrade');
        }

        $ids = $DB->get_fieldset_sql(
            "SELECT id FROM {local_crea_project} WHERE status <> 'initiative' AND status <> 'programmed' ORDER BY id"
        );
        foreach ($ids as $id) {
            // The source the DI had adopted when starting, as the act of the start fixed it.
            $payload = $DB->get_field_sql(
                "SELECT payload FROM {local_crea_act} WHERE projectid = ? AND action = 'start_development' ORDER BY id DESC",
                [(int)$id],
                IGNORE_MULTIPLE
            );
            $curricularid = (int)(json_decode((string)$payload, true)['curricularid'] ?? 0);
            self::create_modules((int)$id, $curricularid);
        }
    }

    /**
     * Modules as the ficha reads them: the stored ones once the development started, otherwise the
     * proposal of the adopted source, without writing (S11-1).
     *
     * @param int $projectid
     * @return array[] key, id (0 for a proposal), objective (UUID of the essential objective), n, title, typology,
     *         hours (hundredths or null), statement, themes, cognitive,
     *         stored (bool), version.
     */
    public static function read(int $projectid): array {
        $adopted = cur::adopted($projectid);
        $objectives = [];
        if ($adopted) {
            foreach (cur::objectives((int)$adopted->id) as $objective) {
                $objectives[(string)$objective->uuid] = $objective;
            }
        }
        $out = [];
        $stored = self::modules($projectid);
        if ($stored) {
            foreach ($stored as $i => $module) {
                $objective = $objectives[(string)$module->objectiveuuid] ?? null;
                $out[] = [
                    'key' => (string)$module->uuid,
                    'id' => (int)$module->id,
                    'objective' => (string)$module->objectiveuuid,
                    'n' => $i + 1,
                    'title' => $module->title !== null ? (string)$module->title : null,
                    'typology' => $module->typology !== null ? (string)$module->typology : null,
                    'hours' => $module->hours !== null ? (int)$module->hours : null,
                    'statement' => $objective ? (string)$objective->statement : null,
                    'themes' => $objective && $objective->themes ? (array)json_decode((string)$objective->themes, true) : [],
                    'cognitive' => $objective ? $objective->cognitive : null,
                    'stored' => true,
                    'version' => (int)$module->version,
                ];
            }
            return $out;
        }
        $position = 0;
        foreach ($objectives as $objective) {
            if (!(int)$objective->essential) {
                continue;
            }
            $position++;
            $out[] = [
                'key' => (string)$objective->uuid,
                'id' => 0,
                'objective' => (string)$objective->uuid,
                'n' => $position,
                'title' => $objective->title !== null ? (string)$objective->title : null,
                'typology' => self::typology_of($objective->cognitive, $position),
                'hours' => $objective->hours !== null ? (int)$objective->hours * 100 : null,
                'statement' => (string)$objective->statement,
                'themes' => $objective->themes ? (array)json_decode((string)$objective->themes, true) : [],
                'cognitive' => $objective->cognitive,
                'stored' => false,
                'version' => 0,
            ];
        }
        return $out;
    }
}

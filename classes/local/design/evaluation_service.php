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
use local_crea\local\evidence\act_log;

/**
 * Integral assessment matrix of a course (RF-C03-004, HU-C03-004, UI-C03-003, P5): the contributions of every
 * activity of Comparte and Demuestra to the essential objective of each module and to the transversal
 * objectives of the adopted source, read from the activities of origin, never copied (RN-016).
 *
 * The essential objectives sum 80 and the transversal ones 20, total 100, exactly, in hundredths of a
 * percentage point. No equal split by modules is imposed (RN-015). A difference is explained with its
 * origin and never corrected here (PA-C03-004B): it blocks the conformities that need a consistent matrix
 * ({@see self::conformity_blockers()}, used by the validations of S16).
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class evaluation_service {
    /** @var int Essential objectives, in hundredths of a percentage point (RN-016). */
    public const ESSENTIAL = 8000;

    /** @var int Transversal objectives, in hundredths of a percentage point (RN-016). */
    public const TRANSVERSAL = 2000;

    /** @var int Whole summative grade, in hundredths of a percentage point. */
    public const TOTAL = 10000;

    /** @var int Evaluative changes the record of the component shows: the most recent ones (S15-9). */
    public const LOG_PAGE = 50;

    /** @var string[] Moments whose activities form the matrix (P5: Comparte and Demuestra). */
    public const MOMENTS = ['share', 'demonstrate'];

    /**
     * Columns of the matrix: the essential objective of each active module, in route order («OE n»), then
     * the transversal objectives of the adopted source, in their order («OT k»).
     *
     * A stored module whose essential objective is no longer in the adopted source keeps its column, marked
     * retired: its contributions stay visible as a difference and can only be withdrawn (S14-2, S15-6).
     *
     * @param int $projectid
     * @return array[] uuid, essential (bool), n, statement, retired (bool).
     */
    public static function objectives(int $projectid): array {
        $adopted = cur::adopted($projectid);
        $source = $adopted ? cur::objectives((int)$adopted->id) : [];
        $current = [];
        foreach ($source as $objective) {
            if ((int)$objective->essential) {
                $current[(string)$objective->uuid] = true;
            }
        }
        $out = [];
        foreach (module_service::read($projectid) as $module) {
            if (!$module['stored']) {
                continue;
            }
            $uuid = (string)$module['objective'];
            $out[] = ['uuid' => $uuid, 'essential' => true, 'n' => count($out) + 1,
                'statement' => (string)($module['statement'] ?? $module['title'] ?? ''),
                'retired' => !isset($current[$uuid])];
        }
        $k = 0;
        foreach ($source as $objective) {
            if ((int)$objective->essential) {
                continue;
            }
            $out[] = ['uuid' => (string)$objective->uuid, 'essential' => false, 'n' => ++$k,
                'statement' => (string)$objective->statement, 'retired' => false];
        }
        return $out;
    }

    /**
     * The matrix as it is now, recomputed from its only source on every reading (PA-C03-004A).
     *
     * @param int $projectid
     * @return array objectives (see {@see self::objectives()}), rows (activity, module n and UUID, moment,
     *         weights by objective UUID, total, foreign: weight to an objective that is no longer a column),
     *         sums by objective UUID, ess, tr, total, diffs (code and parameters) and ok.
     */
    public static function state(int $projectid): array {
        global $DB;

        $objectives = self::objectives($projectid);
        $columns = array_column($objectives, 'essential', 'uuid');
        $retired = array_filter(array_column($objectives, 'retired', 'uuid'));
        $numbers = array_column($objectives, 'n', 'uuid');
        $sums = array_fill_keys(array_keys($columns), 0);
        $rows = [];
        $diffs = [];
        $n = 0;
        // All the contributions of the project in one reading, not one per activity (S15-9).
        $all = [];
        $records = $DB->get_recordset_sql(
            "SELECT c.id, c.activityid, c.objectiveuuid, c.weight
               FROM {local_crea_contribution} c
               JOIN {local_crea_activity} a ON a.id = c.activityid
               JOIN {local_crea_module} m ON m.id = a.moduleid
              WHERE m.projectid = ?
           ORDER BY c.activityid, c.objectiveuuid",
            [$projectid]
        );
        foreach ($records as $record) {
            $all[(int)$record->activityid][(string)$record->objectiveuuid] = (int)$record->weight;
        }
        $records->close();
        foreach (module_service::modules($projectid) as $module) {
            $n++;
            foreach (self::MOMENTS as $moment) {
                foreach (activity_service::activities((int)$module->id, $moment) as $activity) {
                    $weights = $all[(int)$activity->id] ?? [];
                    ksort($weights);
                    $row = ['activity' => $activity, 'n' => $n, 'module' => (string)$module->uuid, 'moment' => $moment,
                        'weights' => [], 'total' => 0, 'foreign' => 0];
                    $toretired = [];
                    foreach ($weights as $uuid => $weight) {
                        if (isset($retired[$uuid])) {
                            // Shown in its column, but it no longer counts: the objective left the source.
                            $row['weights'][$uuid] = $weight;
                            $toretired[] = $uuid;
                        } else if (isset($columns[$uuid])) {
                            $row['weights'][$uuid] = $weight;
                            $sums[$uuid] += $weight;
                            $row['total'] += $weight;
                        } else {
                            $row['foreign'] += $weight;
                        }
                    }
                    $where = ['title' => (string)$activity->title, 'n' => $n, 'moment' => $moment];
                    if ($activity->evaluative !== 'summative' && $weights) {
                        $diffs[] = ['code' => 'notsummative', 'a' => $where + ['evaluative' => (string)$activity->evaluative]];
                    }
                    if ($row['foreign'] > 0) {
                        $diffs[] = ['code' => 'foreign', 'a' => $where];
                    }
                    foreach ($toretired as $uuid) {
                        $diffs[] = ['code' => 'retired', 'a' => $where + ['objective' => $numbers[$uuid]]];
                    }
                    $rows[] = $row;
                }
            }
        }
        $ess = 0;
        $tr = 0;
        foreach ($sums as $uuid => $sum) {
            if (isset($retired[$uuid])) {
                continue;
            }
            if ($columns[$uuid]) {
                $ess += $sum;
            } else {
                $tr += $sum;
            }
        }
        if (!$rows) {
            $diffs[] = ['code' => 'norows', 'a' => []];
        } else {
            if ($ess !== self::ESSENTIAL) {
                $diffs[] = ['code' => $ess < self::ESSENTIAL ? 'essless' : 'essmore',
                    'a' => ['sum' => $ess, 'gap' => abs(self::ESSENTIAL - $ess)]];
            }
            if ($tr !== self::TRANSVERSAL) {
                $diffs[] = ['code' => $tr < self::TRANSVERSAL ? 'trless' : 'trmore',
                    'a' => ['sum' => $tr, 'gap' => abs(self::TRANSVERSAL - $tr)]];
            }
            if ($ess + $tr !== self::TOTAL) {
                $diffs[] = ['code' => 'total', 'a' => ['sum' => $ess + $tr]];
            }
            foreach ($objectives as $objective) {
                if (!$objective['retired'] && $sums[$objective['uuid']] <= 0) {
                    $diffs[] = ['code' => $objective['essential'] ? 'noessential' : 'notransversal',
                        'a' => ['n' => $objective['n']]];
                }
            }
        }
        return ['objectives' => $objectives, 'rows' => $rows, 'sums' => $sums, 'ess' => $ess, 'tr' => $tr,
            'total' => $ess + $tr, 'diffs' => $diffs, 'ok' => !$diffs];
    }

    /**
     * Why a conformity that needs a consistent matrix cannot be given now (RF-C03-004, PA-C03-004B): the
     * differences, explained, and none corrected. Empty when the matrix is consistent.
     *
     * @param int $projectid
     * @return string[]
     */
    public static function conformity_blockers(int $projectid): array {
        return array_map([self::class, 'explain'], self::state($projectid)['diffs']);
    }

    /**
     * Text of a difference of the matrix, as P5 lists it under the matrix.
     *
     * @param array $diff code and a.
     * @return string
     */
    public static function explain(array $diff): string {
        $a = (array)$diff['a'];
        foreach (['sum', 'gap'] as $key) {
            if (isset($a[$key])) {
                $a[$key] = self::points((int)$a[$key]);
            }
        }
        if (isset($a['moment'])) {
            $a['moment'] = get_string('stage_m_' . ($a['moment'] === 'demonstrate' ? 'show' : $a['moment']), 'local_crea');
        }
        if (isset($a['evaluative'])) {
            $a['evaluative'] = \core_text::strtolower(get_string('design_evaluative_' . $a['evaluative'], 'local_crea'));
        }
        return get_string('eval_diff_' . $diff['code'], 'local_crea', (object)$a);
    }

    /**
     * Percentage points with two decimals, as the matrix of P5 writes them («25,00»).
     *
     * @param int $hundredths
     * @return string
     */
    public static function points(int $hundredths): string {
        return format_float($hundredths / 100, 2, true, false);
    }

    /**
     * Evaluative changes of the project, newest first: the record of the component «Sistema evaluativo»
     * (P5 «Registro del componente»). Each one is an act whose contributions changed.
     *
     * @param int $projectid
     * @param int $limit Most changes to return, read in batches (S15-9).
     * @return \stdClass[] Acts with the decoded payload in ->data.
     */
    public static function changes(int $projectid, int $limit = self::LOG_PAGE): array {
        $keep = function (\stdClass $act, array $data): ?string {
            if (!array_key_exists('contributionsafter', $data)) {
                return null;
            }
            return (array)($data['contributionsbefore'] ?? []) == (array)$data['contributionsafter'] ? null : 'weights';
        };
        return act_log::scan($projectid, ['module'], ['add_activity', 'edit_activity', 'edit_contributions'], $keep, $limit);
    }
}

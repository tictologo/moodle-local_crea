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

    /** @var string[] Moments whose activities form the matrix (P5: Comparte and Demuestra). */
    public const MOMENTS = ['share', 'demonstrate'];

    /**
     * Columns of the matrix: the essential objective of each active module, in route order («OE n»), then
     * the transversal objectives of the adopted source, in their order («OT k»).
     *
     * @param int $projectid
     * @return array[] uuid, essential (bool), n, statement.
     */
    public static function objectives(int $projectid): array {
        $out = [];
        foreach (module_service::read($projectid) as $module) {
            if (!$module['stored']) {
                continue;
            }
            $out[] = ['uuid' => (string)$module['objective'], 'essential' => true, 'n' => count($out) + 1,
                'statement' => (string)($module['statement'] ?? $module['title'] ?? '')];
        }
        $adopted = cur::adopted($projectid);
        $k = 0;
        foreach ($adopted ? cur::objectives((int)$adopted->id) : [] as $objective) {
            if ((int)$objective->essential) {
                continue;
            }
            $out[] = ['uuid' => (string)$objective->uuid, 'essential' => false, 'n' => ++$k,
                'statement' => (string)$objective->statement];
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
        $sums = array_fill_keys(array_keys($columns), 0);
        $rows = [];
        $diffs = [];
        $n = 0;
        foreach (module_service::modules($projectid) as $module) {
            $n++;
            foreach (self::MOMENTS as $moment) {
                foreach (activity_service::activities((int)$module->id, $moment) as $activity) {
                    $weights = activity_service::contributions((int)$activity->id);
                    $row = ['activity' => $activity, 'n' => $n, 'module' => (string)$module->uuid, 'moment' => $moment,
                        'weights' => [], 'total' => 0, 'foreign' => 0];
                    foreach ($weights as $uuid => $weight) {
                        if (isset($columns[$uuid])) {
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
                    $rows[] = $row;
                }
            }
        }
        $ess = 0;
        $tr = 0;
        foreach ($sums as $uuid => $sum) {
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
                if ($sums[$objective['uuid']] <= 0) {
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
     * @return \stdClass[] Acts with the decoded payload in ->data.
     */
    public static function changes(int $projectid): array {
        global $DB;

        $acts = $DB->get_records_select(
            'local_crea_act',
            "projectid = :projectid AND objecttype = 'module'
                AND action IN ('add_activity', 'edit_activity', 'edit_contributions')",
            ['projectid' => $projectid],
            'timecreated DESC, id DESC'
        );
        $out = [];
        foreach ($acts as $act) {
            $data = json_decode((string)$act->payload, true) ?: [];
            if (!array_key_exists('contributionsafter', $data)) {
                continue;
            }
            if ((array)($data['contributionsbefore'] ?? []) == (array)$data['contributionsafter']) {
                continue;
            }
            $act->data = $data;
            $out[] = $act;
        }
        return $out;
    }
}

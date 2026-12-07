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

namespace local_crea\local\project;

use local_crea\local\access\access_service;
use local_crea\local\access\incompatibility as inc;

/**
 * Portfolio of projects and its four indicators (RF-C01-005, RF-C01-006, HU-C01-005, HU-C01-006).
 *
 * Read only: nothing here writes, so no navigation, filter or render creates business records
 * (PA-C01-006B). Every figure and the list it opens come from one cut, computed once per request:
 * the figure and its detail always agree (exit gate of stage 1).
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class portfolio {
    /** @var string[] Life-cycle stages counted as active: from Programado to Pendiente de recepción conforme. */
    public const ACTIVE_STAGES = ['programmed', 'development', 'construction', 'approved', 'evvalidation', 'adjustments',
        'ready', 'pendingreception'];

    /** @var string[] Situations of the filter, in the order of P1: stages and management situations. */
    public const SITUATIONS = ['initiative', 'programmed', 'development', 'construction', 'approved', 'evvalidation',
        'adjustments', 'ready', 'pendingreception', 'received', 'suspended', 'cancelled'];

    /** @var string[] The four indicators of RF-C01-006, exactly four. */
    public const INDICATORS = ['ini', 'act', 'dec', 'ven'];

    /** @var string[] Block filters of P1. */
    public const BLOCKFILTERS = ['any', 'imp', 'loc'];

    /** @var string Table of formal requests, created by S6 (T1 «decision»). */
    private const DECISIONTABLE = 'local_crea_decision';

    /**
     * Cut of the indicators: the institutional date in America/Bogota, whatever the time zone of the
     * server or of the person (RN-020, S9-14).
     *
     * A general commitment is overdue only after its day ends: the deadline is valid all day.
     *
     * @param int|null $now
     * @return \stdClass now, midnight (start of the cut day) and timezone.
     */
    public static function cut(?int $now = null): \stdClass {
        $now = $now ?? time();
        $timezone = \local_crea\local\calendar\calendar_service::TIMEZONE;
        return (object)['now' => $now, 'midnight' => usergetmidnight($now, $timezone), 'timezone' => $timezone];
    }

    /**
     * Scopes where the person leads now (Centro de dirección, D5).
     *
     * @param int|null $userid
     * @return \stdClass[] Active scopes keyed by id, by name.
     */
    public static function led_scopes(?int $userid = null): array {
        global $DB;

        $scopes = [];
        foreach ($DB->get_records('local_crea_scope', ['status' => 'active'], 'name ASC, id ASC') as $scope) {
            if (access_service::can('portfolio', 0, (int)$scope->id, $userid)) {
                $scopes[$scope->id] = $scope;
            }
        }
        return $scopes;
    }

    /**
     * Whether the person has any current enablement in CREA.
     *
     * @param int $userid
     * @return bool
     */
    public static function enabled(int $userid): bool {
        global $DB;

        $now = time();
        return $DB->record_exists_select(
            'local_crea_enablement',
            'userid = :userid AND timerevoked = 0 AND timestart <= :now1 AND (timeend = 0 OR timeend > :now2)',
            ['userid' => $userid, 'now1' => $now, 'now2' => $now]
        );
    }

    /**
     * Projects of a scope, for its leader. Throws the generic denial without authority.
     *
     * @param int $scopeid
     * @return \stdClass[] Keyed by id.
     */
    public static function scope_projects(int $scopeid): array {
        global $DB;

        access_service::authorize('portfolio', 0, $scopeid);
        return $DB->get_records('local_crea_project', ['scopeid' => $scopeid], 'id ASC');
    }

    /**
     * Projects where the person holds a current assignment and may consult (Mis proyectos, Encargos).
     *
     * @param int $userid
     * @param string[] $funcs Functions to include.
     * @return \stdClass[] Keyed by id.
     */
    public static function my_projects(int $userid, array $funcs): array {
        global $DB;

        if (!$funcs) {
            return [];
        }
        [$insql, $params] = $DB->get_in_or_equal($funcs, SQL_PARAMS_NAMED, 'func');
        $now = time();
        $ids = $DB->get_fieldset_select(
            'local_crea_assignment',
            'DISTINCT projectid',
            "userid = :userid AND func $insql AND timestart <= :now1 AND (timeend = 0 OR timeend > :now2)",
            $params + ['userid' => $userid, 'now1' => $now, 'now2' => $now]
        );
        $projects = [];
        foreach ($ids as $id) {
            if (access_service::can('consult', (int)$id, 0, $userid)) {
                $projects[(int)$id] = $DB->get_record('local_crea_project', ['id' => $id]);
            }
        }
        ksort($projects);
        return $projects;
    }

    /**
     * Situation shown for a project: the management situation when not active, else the stage.
     *
     * @param \stdClass $project
     * @return string
     */
    public static function situation(\stdClass $project): string {
        return $project->mgmtstate === 'active' ? (string)$project->status : (string)$project->mgmtstate;
    }

    /**
     * Whether the decision table of S6 exists. Until then the indicator has no source and shows none.
     *
     * @return bool
     */
    public static function decisions_available(): bool {
        global $DB;
        return $DB->get_manager()->table_exists(self::DECISIONTABLE);
    }

    /**
     * Pending formal requests of active projects, counted by project.
     *
     * Reading does not resolve a request; requests of suspended or cancelled projects stay kept and
     * paused, so they do not count (P1 «Origen de los indicadores»). A request is not a project.
     *
     * @param int[] $projectids
     * @return int[]|null Pending count by project id; null while the source does not exist.
     */
    public static function pending_decisions(array $projectids): ?array {
        global $DB;

        if (!self::decisions_available()) {
            return null;
        }
        if (!$projectids) {
            return [];
        }
        [$insql, $params] = $DB->get_in_or_equal($projectids, SQL_PARAMS_NAMED, 'pid');
        $sql = "SELECT d.projectid, COUNT(1) AS pending
                  FROM {" . self::DECISIONTABLE . "} d
                  JOIN {local_crea_project} p ON p.id = d.projectid
                 WHERE d.projectid $insql AND d.status = :pending AND p.mgmtstate = :active
              GROUP BY d.projectid";
        $counts = [];
        foreach ($DB->get_records_sql($sql, $params + ['pending' => 'pending', 'active' => 'active']) as $row) {
            $counts[(int)$row->projectid] = (int)$row->pending;
        }
        return $counts;
    }

    /**
     * Current general commitment of each project (recepción conforme por EV), 0 when none.
     *
     * @param int[] $projectids
     * @return array<int, \stdClass> Commitment by project id.
     */
    public static function general_commitments(array $projectids): array {
        return self::commitments_of($projectids, 'general');
    }

    /**
     * Current commitment of a kind for each project.
     *
     * @param int[] $projectids
     * @param string $kind
     * @return array<int, \stdClass>
     */
    public static function commitments_of(array $projectids, string $kind): array {
        global $DB;

        if (!$projectids) {
            return [];
        }
        [$insql, $params] = $DB->get_in_or_equal($projectids, SQL_PARAMS_NAMED, 'pid');
        $records = $DB->get_records_select(
            'local_crea_commitment',
            "projectid $insql AND kind = :kind AND status <> :void",
            $params + ['kind' => $kind, 'void' => 'void'],
            'id ASC'
        );
        $list = [];
        foreach ($records as $record) {
            $list[(int)$record->projectid] = $record;
        }
        return $list;
    }

    /**
     * One reading of everything the Centro derives from a set of projects: people, blocks, current
     * commitments and pending and resolved requests. Figures, the ids behind them and the rows of the
     * same answer all come from it, so a write in between cannot make them disagree (F4 gate, S9-15).
     *
     * @param \stdClass[] $projects Keyed by id.
     * @return \stdClass people, blocks, commitments (kind => record, by project), pending (records of
     *         active projects, or null while the source does not exist), pendingall (of every project) and resolved.
     */
    public static function load(array $projects): \stdClass {
        global $DB;

        $ids = array_map('intval', array_keys($projects));
        $data = (object)['people' => self::people($ids), 'blocks' => self::blocks($ids), 'commitments' => [],
            'pending' => null, 'pendingall' => [], 'resolved' => []];
        if ($ids) {
            [$insql, $params] = $DB->get_in_or_equal($ids, SQL_PARAMS_NAMED, 'pid');
            $records = $DB->get_records_select(
                'local_crea_commitment',
                "projectid $insql AND status <> :void",
                $params + ['void' => 'void'],
                'id ASC'
            );
            foreach ($records as $record) {
                $data->commitments[(int)$record->projectid][$record->kind] = $record;
            }
        }
        if (self::decisions_available()) {
            // Every pending request, also of suspended or cancelled projects (Compromisos shows their dates);
            // the figure and the block count only those of active projects.
            $data->pendingall = array_values(\local_crea\local\decision\decision_service::pending($ids));
            $data->pending = array_values(array_filter(
                $data->pendingall,
                fn($d) => isset($projects[$d->projectid]) && $projects[$d->projectid]->mgmtstate === 'active'
            ));
            $data->resolved = array_values(\local_crea\local\decision\decision_service::resolved($ids));
        }
        return $data;
    }

    /**
     * Pending requests counted by project, from a reading of {@see self::load()}.
     *
     * @param \stdClass $data
     * @return int[]|null
     */
    public static function pending_counts(\stdClass $data): ?array {
        if ($data->pending === null) {
            return null;
        }
        $counts = [];
        foreach ($data->pending as $decision) {
            $counts[(int)$decision->projectid] = ($counts[(int)$decision->projectid] ?? 0) + 1;
        }
        ksort($counts);
        return $counts;
    }

    /**
     * The four indicators of a set of projects at one cut (RF-C01-006).
     *
     * - ini: initiatives not programmed (situation Iniciativa por programar);
     * - act: active from Programado to Pendiente de recepción conforme, excluding suspended,
     *   cancelled and received;
     * - dec: pending formal requests of active projects (null while their table does not exist);
     * - ven: active projects whose current general commitment ended before the cut day. Without a
     *   date nothing is overdue.
     *
     * @param \stdClass[] $projects
     * @param \stdClass $cut From {@see self::cut()}.
     * @param \stdClass|null $data Reading of {@see self::load()} shared with the detail; loaded when null.
     * @return array<string, \stdClass> Each with count (int|null), projectids (int[]) and, for dec, projects.
     */
    public static function indicators(array $projects, \stdClass $cut, ?\stdClass $data = null): array {
        $data = $data ?? self::load($projects);
        $ini = [];
        $act = [];
        foreach ($projects as $project) {
            if ($project->mgmtstate !== 'active') {
                continue;
            }
            if ($project->status === 'initiative') {
                $ini[] = (int)$project->id;
            } else if (in_array($project->status, self::ACTIVE_STAGES, true)) {
                $act[] = (int)$project->id;
            }
        }
        $ven = [];
        foreach ($act as $projectid) {
            $commitment = $data->commitments[$projectid]['general'] ?? null;
            if ($commitment && (int)$commitment->datecurrent > 0 && (int)$commitment->datecurrent < $cut->midnight) {
                $ven[] = $projectid;
            }
        }
        sort($ven);
        $pending = self::pending_counts($data);
        $dec = (object)['count' => null, 'projectids' => [], 'projects' => 0];
        if ($pending !== null) {
            $dec = (object)['count' => array_sum($pending), 'projectids' => array_keys($pending), 'projects' => count($pending)];
        }
        return [
            'ini' => (object)['count' => count($ini), 'projectids' => $ini],
            'act' => (object)['count' => count($act), 'projectids' => $act],
            'dec' => $dec,
            'ven' => (object)['count' => count($ven), 'projectids' => $ven],
        ];
    }

    /**
     * People currently assigned to each project, by function.
     *
     * @param int[] $projectids
     * @return array<int, array<string, \stdClass>> assignment (with fullname) by function, by project.
     */
    public static function people(array $projectids): array {
        global $DB;

        if (!$projectids) {
            return [];
        }
        [$insql, $params] = $DB->get_in_or_equal($projectids, SQL_PARAMS_NAMED, 'pid');
        $now = time();
        $userfields = \core_user\fields::for_name()->get_sql('u', false, '', '', false)->selects;
        $sql = "SELECT a.id, a.projectid, a.userid, a.func, a.combined, $userfields
                  FROM {local_crea_assignment} a
                  JOIN {user} u ON u.id = a.userid
                 WHERE a.projectid $insql AND a.timestart <= :now1 AND (a.timeend = 0 OR a.timeend > :now2)
              ORDER BY a.id ASC";
        $people = [];
        foreach ($DB->get_records_sql($sql, $params + ['now1' => $now, 'now2' => $now]) as $row) {
            $row->fullname = fullname($row);
            $people[(int)$row->projectid][$row->func] = $row;
        }
        return $people;
    }

    /**
     * Blocks registered for each project, each with its object (RN-011): a block is detail and
     * filter, never a fifth indicator.
     *
     * Today: open dependencies marked as impediment («Impedimento del proyecto»). Localised blocks
     * by object and version come from blocking observations (S17, decision S5-4).
     *
     * @param int[] $projectids
     * @return array<int, \stdClass[]> kind (impediment|local), object, reason, who, condition, id.
     */
    public static function blocks(array $projectids): array {
        global $DB;

        if (!$projectids) {
            return [];
        }
        [$insql, $params] = $DB->get_in_or_equal($projectids, SQL_PARAMS_NAMED, 'pid');
        $records = $DB->get_records_select(
            'local_crea_dependency',
            "projectid $insql AND status = :open AND impediment = 1",
            $params + ['open' => 'open'],
            'id ASC'
        );
        $blocks = [];
        foreach ($records as $record) {
            $who = trim((string)$record->responsiblename);
            if ((int)$record->responsibleid > 0) {
                $user = \core_user::get_user((int)$record->responsibleid);
                $who = $user ? fullname($user) : $who;
            }
            $blocks[(int)$record->projectid][] = (object)[
                'id' => (int)$record->id,
                'kind' => 'impediment',
                'object' => (string)$record->statement,
                'who' => $who,
                'condition' => (string)$record->resolvecondition,
            ];
        }
        return $blocks;
    }

    /**
     * Apply the filters of the view. Filters never change data (PA-C01-005A).
     *
     * @param \stdClass[] $projects
     * @param array $filters q, sit, pri, blk, kpi.
     * @param array $indicators From {@see self::indicators()}.
     * @param array $people From {@see self::people()}.
     * @param array $blocks From {@see self::blocks()}.
     * @return \stdClass[]
     */
    public static function filter(array $projects, array $filters, array $indicators, array $people, array $blocks): array {
        $q = \core_text::strtolower(trim((string)($filters['q'] ?? '')));
        $sit = (string)($filters['sit'] ?? '');
        $pri = (string)($filters['pri'] ?? '');
        $blk = (string)($filters['blk'] ?? '');
        $kpi = (string)($filters['kpi'] ?? '');
        $kpiids = isset($indicators[$kpi]) ? array_flip($indicators[$kpi]->projectids) : null;

        return array_filter($projects, function (\stdClass $p) use ($q, $sit, $pri, $blk, $kpiids, $people, $blocks) {
            $id = (int)$p->id;
            if ($q !== '') {
                $names = array_map(fn($a) => $a->fullname, $people[$id] ?? []);
                $haystack = \core_text::strtolower(implode(' ', array_merge(
                    [(string)$p->title, (string)$p->code, (string)$p->unitname, (string)$p->requester],
                    $names
                )));
                if (!str_contains($haystack, $q)) {
                    return false;
                }
            }
            if ($sit !== '' && self::situation($p) !== $sit) {
                return false;
            }
            if ($pri !== '' && ($pri === 'none' ? (string)$p->priority !== '' : (string)$p->priority !== $pri)) {
                return false;
            }
            $kinds = array_map(fn($b) => $b->kind, $blocks[$id] ?? []);
            if (
                ($blk === 'any' && !$kinds) || ($blk === 'imp' && !in_array('impediment', $kinds, true))
                || ($blk === 'loc' && !in_array('local', $kinds, true))
            ) {
                return false;
            }
            if ($kpiids !== null && !isset($kpiids[$id])) {
                return false;
            }
            return true;
        });
    }

    /**
     * Clean the filters of a request.
     *
     * @param array $raw
     * @return array q, sit, pri, blk, kpi; unknown values become empty.
     */
    public static function clean_filters(array $raw): array {
        $clean = [
            'q' => \core_text::substr(trim(clean_param((string)($raw['q'] ?? ''), PARAM_TEXT)), 0, 100),
            'sit' => (string)($raw['sit'] ?? ''),
            'pri' => (string)($raw['pri'] ?? ''),
            'blk' => (string)($raw['blk'] ?? ''),
            'kpi' => (string)($raw['kpi'] ?? ''),
        ];
        $allowed = ['sit' => self::SITUATIONS, 'pri' => array_merge(project_service::PRIORITIES, ['none']),
            'blk' => self::BLOCKFILTERS, 'kpi' => self::INDICATORS];
        foreach ($allowed as $key => $values) {
            if (!in_array($clean[$key], $values, true)) {
                $clean[$key] = '';
            }
        }
        return $clean;
    }

    /**
     * Functions whose projects a person sees in «Mis proyectos».
     *
     * @return string[]
     */
    public static function mine_funcs(): array {
        return [inc::DI, inc::EXPERT, inc::SUPERVISOR];
    }
}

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

namespace local_crea\local\syllabus;

use local_crea\local\access\access_service;
use local_crea\local\access\incompatibility as inc;
use local_syllabus\api\dto\project_status;
use local_syllabus\hook\project_access_requested;
use local_syllabus\hook\project_status_requested;

/**
 * What CREA answers to the hooks of Syllabus (T1 «Lo que CREA responde a Syllabus», D4, DT-5).
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class hook_callbacks {
    /** @var string[] Stages in the queue of CREA: state waiting with a position. */
    private const WAITING = ['initiative', 'programmed'];

    /** @var array<string, array{0: string, 1: int}> State and progress by stage, rotulated as stage (DT-5). */
    private const STAGES = [
        'initiative' => ['waiting', 0],
        'programmed' => ['waiting', 0],
        'development' => ['started', 10],
        'construction' => ['publication', 70],
        'approved' => ['validation', 85],
        'evvalidation' => ['validation', 85],
        'adjustments' => ['validation', 85],
        'ready' => ['validation', 85],
        'pendingreception' => ['validation', 85],
        'received' => ['delivered', 100],
    ];

    /**
     * Grant reading of the package to the DI, expert and supervisor assigned and to the leader of
     * the scope of the project (D4, T1). EV does not receive it in the MVP.
     *
     * @param project_access_requested $hook
     */
    public static function project_access(project_access_requested $hook): void {
        global $DB;

        $project = $DB->get_record('local_crea_project', ['requestitemid' => $hook->requestitemid], 'id, scopeid');
        if (!$project || !access_service::can('consult', (int)$project->id, 0, $hook->userid)) {
            return;
        }
        $funcs = array_map(fn($a) => $a->func, access_service::current_assignments((int)$project->id, $hook->userid));
        $assigned = (bool)array_intersect($funcs, [inc::DI, inc::EXPERT, inc::SUPERVISOR]);
        $leader = access_service::current_enablement((int)$project->scopeid, $hook->userid, [inc::LEADER]) !== null;
        if ($assigned || $leader) {
            $hook->grant();
        }
    }

    /**
     * Answer the state of the items that CREA knows, with origin real (DT-5). Items without a
     * project get no answer and Syllabus shows them as not available (D-054).
     *
     * @param project_status_requested $hook
     */
    public static function project_status(project_status_requested $hook): void {
        global $DB;

        $ids = $hook->get_requestitemids();
        if (!$ids) {
            return;
        }
        [$insql, $params] = $DB->get_in_or_equal($ids, SQL_PARAMS_NAMED);
        $projects = $DB->get_records_select('local_crea_project', "requestitemid $insql", $params);
        if (!$projects) {
            return;
        }
        $positions = self::queue_positions(array_unique(array_map(fn($p) => (int)$p->scopeid, $projects)));
        foreach ($projects as $project) {
            if (!isset(self::STAGES[$project->status])) {
                // An unknown stage gets no answer: Syllabus shows «no disponible» and infers nothing.
                continue;
            }
            [$state, $progress] = self::STAGES[$project->status];
            if (
                $state === 'started'
                && $DB->record_exists('local_crea_version', ['projectid' => $project->id])
            ) {
                [$state, $progress] = ['mediation', 40];
            }
            $general = $DB->get_record('local_crea_commitment', ['projectid' => $project->id, 'kind' => 'general',
                'status' => 'agreed'], 'datecurrent', IGNORE_MULTIPLE);
            $hook->set_status((int)$project->requestitemid, new project_status(
                $state,
                $progress,
                project_status::ORIGIN_REAL,
                [],
                $positions[(int)$project->id] ?? null,
                null,
                (int)$project->timestarted > 0 ? (int)$project->timestarted : null,
                $general && (int)$general->datecurrent > 0 ? (int)$general->datecurrent : null
            ));
        }
    }

    /**
     * Position in the queue of each waiting project of the scopes, by complete reception (D-031).
     * A manual initiative counts from its registration.
     *
     * @param int[] $scopeids
     * @return array<int, int> Project id => position from 1.
     */
    private static function queue_positions(array $scopeids): array {
        global $DB;

        [$scopesql, $params] = $DB->get_in_or_equal($scopeids, SQL_PARAMS_NAMED, 'scope');
        [$stagesql, $stageparams] = $DB->get_in_or_equal(self::WAITING, SQL_PARAMS_NAMED, 'stage');
        $records = $DB->get_records_select(
            'local_crea_project',
            "scopeid $scopesql AND status $stagesql AND mgmtstate = :active",
            $params + $stageparams + ['active' => 'active'],
            '',
            'id, scopeid, timereceived, timecreated'
        );
        usort($records, function ($a, $b) {
            $ta = (int)$a->timereceived > 0 ? (int)$a->timereceived : (int)$a->timecreated;
            $tb = (int)$b->timereceived > 0 ? (int)$b->timereceived : (int)$b->timecreated;
            return [(int)$a->scopeid, $ta, (int)$a->id] <=> [(int)$b->scopeid, $tb, (int)$b->id];
        });
        $positions = [];
        $counter = [];
        foreach ($records as $record) {
            $counter[$record->scopeid] = ($counter[$record->scopeid] ?? 0) + 1;
            $positions[(int)$record->id] = $counter[$record->scopeid];
        }
        return $positions;
    }

    /**
     * Bind the gateway to Syllabus in the dependency injection container (T1 «Arquitectura»).
     *
     * @param \core\hook\di_configuration $hook
     */
    public static function di_configuration(\core\hook\di_configuration $hook): void {
        $hook->add_definition(gateway::class, fn(): gateway => new gateway_syllabus());
    }
}

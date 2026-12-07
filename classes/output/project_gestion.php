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

namespace local_crea\output;

use local_crea\local\access\access_service;
use local_crea\local\access\incompatibility as inc;
use local_crea\local\decision\decision_service;
use local_crea\local\enablement\availability_service;
use local_crea\local\project\portfolio;

/**
 * «Gestión del proyecto» complete as in P2 (tpl-project_summary, decision S7-14): data in two columns,
 * Prioridad y condiciones, Próxima atención, Asignaciones with «Reasignar» / «Designar otro», Solicitudes
 * del proyecto and Historial de decisiones, with the footer actions the viewer may take.
 *
 * Loaded on demand as a fragment, only for whoever may consult the project (RN-008). Reading never
 * resolves anything (RN-012); every action opens its own form, checked again by the access policy.
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class project_gestion implements \renderable, \templatable {
    /** @var string[] Functions shown in Asignaciones, as in P2. */
    private const FUNCS = [inc::DI, inc::EXPERT, inc::SUPERVISOR];

    /** @var \stdClass */
    private \stdClass $project;

    /** @var int Viewer. */
    private int $userid;

    /**
     * Build the sheet of a project the viewer may consult.
     *
     * @param int $projectid
     * @param int $userid Viewer.
     * @throws \local_crea\local\access\access_denied
     */
    public function __construct(int $projectid, int $userid) {
        global $DB;

        access_service::authorize('consult', $projectid, 0, $userid);
        $this->project = $DB->get_record('local_crea_project', ['id' => $projectid], '*', MUST_EXIST);
        $this->userid = $userid;
    }

    /**
     * Data for local_crea/project_gestion.
     *
     * @param \renderer_base $output
     * @return array
     */
    public function export_for_template(\renderer_base $output): array {
        $p = $this->project;
        $pid = (int)$p->id;
        $cut = portfolio::cut();
        $leader = isset(portfolio::led_scopes($this->userid)[(int)$p->scopeid]);
        $home = new \moodle_url('/local/crea/index.php');
        $rows = project_rows::export([$pid => $p], $cut, $leader ? 'leader' : 'mine', $home, null, true);
        $row = reset($rows);
        $context = $row['gestion'] ?? [];
        $context['openurl'] = $row['openurl'] ?? null;

        $canassign = access_service::can('assign', $pid, 0, $this->userid);
        $context['roles'] = $this->roles($canassign);
        $cant = $leader ? 'gestion_assign_fixed' : 'gestion_assign_onlyleader';
        $context['cantassign'] = $canassign ? '' : get_string($cant, 'local_crea');
        $context['decisions'] = $this->decisions();
        $context['hasdecisions'] = (bool)$context['decisions'];
        $history = (new project_history($pid, $this->userid))->export_for_template($output);
        $context['items'] = $history['items'];
        $context['hasitems'] = (bool)$history['items'];
        return $context;
    }

    /**
     * Current DI, expert and supervisor with combination, declared availability and who assigned them.
     *
     * @param bool $canassign
     * @return array[]
     */
    private function roles(bool $canassign): array {
        global $DB;

        $now = time();
        $current = [];
        foreach (
            $DB->get_records_select(
                'local_crea_assignment',
                'projectid = :pid AND timestart <= :now1 AND (timeend = 0 OR timeend > :now2)',
                ['pid' => $this->project->id, 'now1' => $now, 'now2' => $now],
                'id ASC'
            ) as $a
        ) {
            $current[$a->func] = $a;
        }
        $roles = [];
        foreach (self::FUNCS as $func) {
            $a = $current[$func] ?? null;
            $user = $a ? \core_user::get_user((int)$a->userid) : null;
            $by = $a && $a->assignedby ? \core_user::get_user((int)$a->assignedby) : null;
            $tobe = $func === inc::SUPERVISOR ? 'commitments_todesignate' : 'commitments_toassign';
            $declared = $user ? availability_service::current((int)$this->project->scopeid, (int)$user->id) : null;
            $roles[] = [
                'func' => $func,
                'funcname' => get_string('func_' . $func, 'local_crea'),
                'person' => $user ? fullname($user) : get_string($tobe, 'local_crea'),
                'combined' => $a && !empty($a->combined) && $func !== inc::DI,
                'declared' => $user ? ($declared ? format_string($declared->availability, true, ['escape' => false])
                    : get_string('gestion_notdeclared', 'local_crea')) : '',
                'by' => $by ? fullname($by) : '',
                'canassign' => $canassign,
                'button' => get_string($func === inc::SUPERVISOR ? 'gestion_designother' : 'gestion_reassign', 'local_crea'),
            ];
        }
        return $roles;
    }

    /**
     * Requests of the project, pending first, with «Revisar decisión» for whoever decides and the
     * sheet in reading for everyone else.
     *
     * @return array[]
     */
    private function decisions(): array {
        $pid = (int)$this->project->id;
        $list = array_merge(decision_service::pending([$pid]), decision_service::resolved([$pid]));
        $items = [];
        foreach ($list as $decision) {
            $sheet = decision_view::export($decision, $this->project);
            $can = $decision->status === 'pending' && decision_view::can_decide($decision, $this->userid);
            $items[] = $sheet + [
                'projectid' => $pid,
                'candecide' => $can,
                'action' => $decision->kind === 'general' ? 'local_crea-decide' : 'local_crea-decideinst',
                'ispending' => $decision->status === 'pending',
            ];
        }
        return $items;
    }
}

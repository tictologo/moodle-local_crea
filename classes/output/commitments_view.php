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
use local_crea\local\calendar\calendar_service as cal;

/**
 * View «Compromisos» of the Centro de dirección (UI-C01-003, RF-C01-007, prototype P1).
 *
 * Requested date, original and current general commitment, planned and real start, situation and a
 * «Consultar» button for the history, in five groups: active with commitment, without agreed
 * commitment, suspended, received and cancelled. Ordered by the expected reception. The view only
 * reads: every change goes through schedule_service.
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class commitments_view implements \renderable, \templatable {
    /** @var string[] Groups in the order of P1. */
    public const GROUPS = ['active', 'nocommitment', 'suspended', 'received', 'cancelled'];

    /** @var int[] Projects to show. */
    private array $projectids;

    /** @var array Filters: q (text), status (stage or mgmt state), priority. */
    private array $filters;

    /** @var \stdClass[]|null Projects already read, keyed by id. */
    private ?array $projects;

    /** @var \stdClass|null Reading shared with the figures of the Centro. */
    private ?\stdClass $data;

    /**
     * Build the view.
     *
     * @param int[] $projectids Projects the viewer may consult (see {@see self::visible_projects()}).
     * @param array $filters Optional filters of the portfolio: q, status, priority, and only (ids that pass the
     *        filters of the Centro).
     * @param \stdClass[]|null $projects Projects already read by the Centro, keyed by id.
     * @param \stdClass|null $data Reading of the Centro ({@see portfolio::load()}) shared with its figures (S9-15).
     */
    public function __construct(array $projectids, array $filters = [], ?array $projects = null, ?\stdClass $data = null) {
        $this->projectids = array_values(array_map('intval', $projectids));
        $this->filters = $filters;
        $this->projects = $projects;
        $this->data = $data;
    }

    /**
     * Projects of the scopes the user leads plus those where the user has a current assignment.
     *
     * @param int $userid
     * @return int[]
     */
    public static function visible_projects(int $userid): array {
        global $DB;

        $ids = [];
        $now = time();
        $scopes = $DB->get_fieldset_select(
            'local_crea_enablement',
            'scopeid',
            "userid = :userid AND func = :func AND timerevoked = 0 AND timestart <= :now1 AND (timeend = 0 OR timeend > :now2)",
            ['userid' => $userid, 'func' => inc::LEADER, 'now1' => $now, 'now2' => $now]
        );
        if ($scopes) {
            [$insql, $params] = $DB->get_in_or_equal(array_unique($scopes), SQL_PARAMS_NAMED, 'scope');
            $ids = $DB->get_fieldset_select('local_crea_project', 'id', "scopeid $insql", $params);
        }
        $assigned = $DB->get_fieldset_select(
            'local_crea_assignment',
            'projectid',
            'userid = :userid AND timestart <= :now1 AND (timeend = 0 OR timeend > :now2)',
            ['userid' => $userid, 'now1' => $now, 'now2' => $now]
        );
        $ids = array_unique(array_map('intval', array_merge($ids, $assigned)));
        // The policy has the last word on each project (RN-008).
        return array_values(array_filter($ids, fn($id) => access_service::can('consult', $id, 0, $userid)));
    }

    /**
     * Data for local_crea/commitments_view.
     *
     * @param \renderer_base $output
     * @return array
     */
    public function export_for_template(\renderer_base $output): array {
        $rows = $this->rows();
        $total = count($rows);
        $rows = array_values(array_filter($rows, fn($r) => $this->matches($r)));
        $groups = [];
        foreach (self::GROUPS as $group) {
            $items = array_values(array_filter($rows, fn($r) => $r['group'] === $group));
            usort($items, fn($a, $b) => [$a['sort'], $a['code']] <=> [$b['sort'], $b['code']]);
            $groups[] = [
                'key' => $group,
                'title' => get_string('commitments_group_' . $group, 'local_crea'),
                'count' => count($items),
                'rows' => array_map(fn($r) => array_diff_key($r, ['sort' => 0, 'group' => 0, 'search' => 0]), $items),
                'hasrows' => (bool)$items,
            ];
        }
        return [
            'countline' => get_string('commitments_count', 'local_crea', (object)['shown' => count($rows), 'total' => $total]),
            'groups' => $groups,
            'empty' => $total === 0,
        ];
    }

    /**
     * Rows of every visible project.
     *
     * @return array[]
     */
    private function rows(): array {
        if (!$this->projectids) {
            return [];
        }
        if ($this->projects !== null && $this->data !== null) {
            [$projects, $bykind, $pending, $diname] = $this->shared();
        } else {
            [$projects, $bykind, $pending, $diname] = $this->read();
        }

        $today = cal::today();
        $rows = [];
        foreach ($projects as $p) {
            $c = $bykind[(int)$p->id] ?? [];
            $general = $c['general'] ?? null;
            $agreed = $general && $general->status === 'agreed';
            $group = self::group($p, $agreed);
            $current = $agreed ? (int)$general->datecurrent : 0;
            $overdue = $group === 'active' && $current > 0 && cal::day_of($current) < $today;
            $start = isset($c['startplanned']) ? (int)$c['startplanned']->datecurrent : 0;
            $di = $diname[(int)$p->id] ?? '';
            $rows[] = [
                'id' => (int)$p->id,
                'code' => (string)$p->code,
                'title' => format_string($p->title, true, ['escape' => false]),
                'di' => $di !== '' ? $di : get_string('commitments_nodi', 'local_crea'),
                'original' => $agreed ? self::date((int)$general->dateoriginal) : self::nodate(),
                'current' => $agreed ? self::date($current) : self::nodate(),
                'pendingrequest' => isset($pending[(int)$p->id]) ? get_string(
                    'commitments_pendingrequest',
                    'local_crea',
                    self::date($pending[(int)$p->id])
                ) : '',
                'start' => $start ? self::date($start) : self::nodate(),
                'realstart' => (int)$p->timestarted > 0
                    ? get_string('commitments_realstart', 'local_crea', self::date((int)$p->timestarted))
                    : get_string('commitments_norealstart', 'local_crea'),
                'requested' => isset($c['requested']) ? self::date((int)$c['requested']->datecurrent) : self::nodate(),
                'situation' => self::situation($p),
                'situationclass' => self::situation_class($p),
                'overdue' => $overdue,
                'group' => $group,
                'sort' => $current ?: PHP_INT_MAX,
                'search' => \core_text::strtolower(implode(' ', [$p->code, $p->title, $di])),
                'status' => (string)$p->status,
                'mgmtstate' => (string)$p->mgmtstate,
                'priority' => (string)$p->priority,
            ];
        }
        return $rows;
    }

    /**
     * Read the visible projects with their commitments, pending general requests and DI.
     *
     * @return array projects, commitments by kind by project, pending target date by project, DI name by project.
     */
    private function read(): array {
        global $DB;

        [$insql, $params] = $DB->get_in_or_equal($this->projectids, SQL_PARAMS_NAMED, 'pid');
        $projects = $DB->get_records_select('local_crea_project', "id $insql", $params);
        $commitments = $DB->get_records_select(
            'local_crea_commitment',
            "projectid $insql AND status <> 'void' AND kind <> 'operational'",
            $params,
            'id ASC'
        );
        $bykind = [];
        foreach ($commitments as $c) {
            $bykind[(int)$c->projectid][$c->kind] = $c;
        }
        $pending = [];
        foreach (
            $DB->get_records_select(
                'local_crea_decision',
                "projectid $insql AND kind = 'general' AND status = 'pending'",
                $params,
                'id ASC'
            ) as $d
        ) {
            $pending[(int)$d->projectid] = (int)$d->targetdate;
        }
        $now = time();
        $dis = $DB->get_records_select(
            'local_crea_assignment',
            "projectid $insql AND func = :func AND timestart <= :now1 AND (timeend = 0 OR timeend > :now2)",
            $params + ['func' => inc::DI, 'now1' => $now, 'now2' => $now],
            'id ASC'
        );
        $diname = [];
        foreach ($dis as $a) {
            $user = \core_user::get_user((int)$a->userid);
            if ($user) {
                $diname[(int)$a->projectid] = fullname($user);
            }
        }

        return [$projects, $bykind, $pending, $diname];
    }

    /**
     * The same data taken from the reading the Centro used for its figures (S9-15).
     *
     * @return array As {@see self::read()}.
     */
    private function shared(): array {
        $projects = array_intersect_key($this->projects, array_flip($this->projectids));
        $bykind = [];
        foreach ($this->data->commitments as $projectid => $kinds) {
            unset($kinds['operational']);
            $bykind[$projectid] = $kinds;
        }
        $pending = [];
        foreach ($this->data->pendingall as $decision) {
            if ($decision->kind === 'general') {
                $pending[(int)$decision->projectid] = (int)$decision->targetdate;
            }
        }
        $diname = [];
        foreach ($this->data->people as $projectid => $funcs) {
            if (isset($funcs[inc::DI])) {
                $diname[(int)$projectid] = $funcs[inc::DI]->fullname;
            }
        }
        return [$projects, $bykind, $pending, $diname];
    }

    /**
     * Group of P1 a project belongs to.
     *
     * @param \stdClass $p
     * @param bool $agreed Whether it has an agreed general commitment.
     * @return string
     */
    private static function group(\stdClass $p, bool $agreed): string {
        if ($p->mgmtstate === 'cancelled') {
            return 'cancelled';
        }
        if ($p->mgmtstate === 'suspended') {
            return 'suspended';
        }
        if ($p->status === 'received') {
            return 'received';
        }
        return $agreed && in_array($p->status, access_service::COMMITTED, true) ? 'active' : 'nocommitment';
    }

    /**
     * Whether a row passes the filters of the portfolio.
     *
     * @param array $row
     * @return bool
     */
    private function matches(array $row): bool {
        if (isset($this->filters['only']) && !in_array($row['id'], $this->filters['only'], true)) {
            return false;
        }
        $q = \core_text::strtolower(trim((string)($this->filters['q'] ?? '')));
        if ($q !== '' && strpos($row['search'], $q) === false) {
            return false;
        }
        $status = (string)($this->filters['status'] ?? '');
        if ($status !== '' && $status !== $row['status'] && $status !== $row['mgmtstate']) {
            return false;
        }
        $priority = (string)($this->filters['priority'] ?? '');
        if ($priority !== '' && $priority !== ($row['priority'] ?: 'none')) {
            return false;
        }
        return true;
    }

    /**
     * Label of the situation of a project.
     *
     * @param \stdClass $p
     * @return string
     */
    public static function situation(\stdClass $p): string {
        if ($p->mgmtstate === 'suspended' || $p->mgmtstate === 'cancelled') {
            return get_string('mgmt_' . $p->mgmtstate, 'local_crea');
        }
        $key = 'stage_' . $p->status;
        return get_string_manager()->string_exists($key, 'local_crea') ? get_string($key, 'local_crea') : s($p->status);
    }

    /**
     * Pill class of the situation.
     *
     * @param \stdClass $p
     * @return string
     */
    private static function situation_class(\stdClass $p): string {
        if ($p->mgmtstate !== 'active') {
            return 'crea-pill-sus';
        }
        return $p->status === 'received' ? 'crea-pill-ok' : '';
    }

    /**
     * A date as the prototype shows it, in America/Bogota.
     *
     * @param int $timestamp
     * @return string
     */
    public static function date(int $timestamp): string {
        return userdate($timestamp, get_string('strftimedate', 'langconfig'), cal::TIMEZONE);
    }

    /**
     * Text for a missing date: «Sin fecha» is not overdue (RN-020).
     *
     * @return string
     */
    private static function nodate(): string {
        return get_string('commitments_nodate', 'local_crea');
    }

    /**
     * Script of the views: «Consultar» (fragment) and the forms of P2 opened from any button with
     * data-action (Compromisos, Gestión del proyecto, Requiere decisión, Asignaciones). Only Moodle
     * modules; each form checks the access policy again on the server.
     *
     * @param \moodle_page $page
     */
    public static function require_js(\moodle_page $page): void {
        $contextid = \context_system::instance()->id;
        $page->requires->js_amd_inline("
require(['core/modal', 'core/fragment', 'core_form/modalform', 'core/toast', 'core/notification', 'core/str'],
function(Modal, Fragment, ModalForm, Toast, Notification, Str) {
" . page::guard_js() . "    var forms = {
        'local_crea-reschedule': ['local_crea\\\\form\\\\reschedule_general', 'schedule_reschedulebutton'],
        'local_crea-request': ['local_crea\\\\form\\\\request_general_date', 'schedule_requesttitle'],
        'local_crea-decide': ['local_crea\\\\form\\\\decide_general', 'schedule_decidetitle'],
        'local_crea-decideinst': ['local_crea\\\\form\\\\decide_institutional', 'dec_decidetitle'],
        'local_crea-institutional': ['local_crea\\\\form\\\\institutional_form', 'inst_button'],
        'local_crea-requestinst': ['local_crea\\\\form\\\\request_institutional', 'instreq_button'],
        'local_crea-assign': ['local_crea\\\\form\\\\assign_form', 'assign_button'],
        'local_crea-availability': ['local_crea\\\\form\\\\availability_form', 'avail_register'],
        'local_crea-confirmdate': ['local_crea\\\\form\\\\confirm_date_form', 'confirm_title'],
        'local_crea-calday': ['local_crea\\\\form\\\\calendar_day_form', 'cal_register'],
        'local_crea-calpublish': ['local_crea\\\\form\\\\calendar_publish_form', 'cal_publish']
    };
    var openForm = function(button) {
        var spec = forms[button.dataset.action];
        var args = {};
        ['projectid', 'decisionid', 'scopeid', 'userid', 'func', 'commitmentid'].forEach(function(key) {
            if (button.dataset[key]) {
                args[key] = button.dataset[key];
            }
        });
        var form = new ModalForm({
            formClass: spec[0],
            args: args,
            modalConfig: {title: Str.get_string(spec[1], 'local_crea'), large: true},
            returnFocus: button
        });
        localCreaGuard(form);
        form.addEventListener(form.events.FORM_SUBMITTED, function(e) {
            Toast.add(e.detail.message);
            window.location.reload();
        });
        // A business rule refused the save (for example, the project changed in another tab): say it
        // inside the form instead of the technical error dialogue (Antigravity S7, hallazgo 2).
        form.addEventListener(form.events.ERROR, function(e) {
            var error = e.detail || {};
            var body = form.modal ? form.modal.getRoot()[0].querySelector('.modal-body') : null;
            if (!body || typeof error.errorcode !== 'string' || error.errorcode.indexOf('rule_') !== 0) {
                return;
            }
            e.preventDefault();
            var alert = body.querySelector('.local-crea-formerror') || document.createElement('div');
            alert.className = 'alert alert-danger local-crea-formerror';
            alert.setAttribute('role', 'alert');
            alert.textContent = error.message || '';
            body.insertBefore(alert, body.firstChild);
            form.enableButtons();
        });
        form.show();
    };
    document.addEventListener('click', function(e) {
        var button = e.target.closest('[data-action]');
        if (!button) {
            return;
        }
        if (forms[button.dataset.action]) {
            e.preventDefault();
            openForm(button);
            return;
        }
        var fragments = {'local_crea-consult': 'project_history', 'local_crea-gestion': 'project_gestion'};
        if (fragments[button.dataset.action]) {
            e.preventDefault();
            var title = document.createElement('span');
            title.textContent = button.dataset.title || '';
            Modal.create({
                title: title.outerHTML,
                body: Fragment.loadFragment('local_crea', fragments[button.dataset.action], {$contextid},
                    {projectid: button.dataset.projectid}),
                large: true,
                show: true,
                removeOnClose: true
            }).catch(Notification.exception);
        }
    });
});");
    }
}

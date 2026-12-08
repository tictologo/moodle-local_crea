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
use local_crea\local\design\activity_service as act;
use local_crea\local\design\module_service;
use local_crea\local\validation\observation_service as obs;
use local_crea\local\validation\validation_service as val;

/**
 * Observations of the design as P6 shows them (UI-C03-004, RF-C03-008): the list of an object with the actions
 * of each function, the history, the local block notice, the targets of a new observation and the consolidated
 * table of «Calidad». The actions shown here are a convenience: the service checks the access policy again.
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class observation_view {
    /** @var \stdClass */
    private \stdClass $project;

    /** @var validation_view */
    private validation_view $view;

    /** @var bool Whether the person attends (the assigned DI). */
    private bool $canattend;

    /** @var bool[] Role => whether the person registers observations of that role. */
    private array $canregister = [];

    /** @var bool[] Role => whether the person verifies and reopens observations of that role. */
    private array $canreview = [];

    /** @var array[]|null Modules of the project, read once. */
    private ?array $modules = null;

    /** @var array<int, string> Full names by user id. */
    private array $names = [];

    /** @var array<int, \stdClass[]> Histories of the listed observations, read in one query. */
    private array $histories = [];

    /** @var array<string, array|null> State of each observed object, read once per view (volume, S20-4). */
    private array $states = [];

    /**
     * Constructor.
     *
     * @param \stdClass $project
     * @param validation_view $view
     * @param int $userid
     */
    public function __construct(\stdClass $project, validation_view $view, int $userid) {
        $this->project = $project;
        $this->view = $view;
        $pid = (int)$project->id;
        $this->canattend = access_service::can('edit_design', $pid, 0, $userid);
        foreach (['disc', 'ped'] as $role) {
            $this->canregister[$role] = access_service::can(val::ROLES[$role], $pid, 0, $userid);
            $this->canreview[$role] = access_service::can(obs::review_action($role), $pid, 0, $userid);
        }
    }

    /**
     * Whether the person registers observations (the expert or the designated supervisor of the project).
     *
     * @return bool
     */
    public function can_register(): bool {
        return $this->canregister['disc'] || $this->canregister['ped'];
    }

    /**
     * Categories the person registers: the function decides who verifies (P6 obsCats).
     *
     * @param string|null $role Only the categories of one role (a return).
     * @return string[] Category => label.
     */
    public function categories(?string $role = null): array {
        $out = [];
        foreach (obs::CATEGORIES as $category => $catrole) {
            if ($this->canregister[$catrole] && ($role === null || $role === $catrole)) {
                $out[$category] = get_string('obs_cat_' . $category, 'local_crea');
            }
        }
        return $out;
    }

    /**
     * Why the person cannot register observations (P6 obsWhy).
     *
     * @return string
     */
    public function why_not(): string {
        return get_string('obs_why', 'local_crea', (object)['ex' => $this->view->who('disc'), 'sup' => $this->view->who('ped')]);
    }

    /**
     * Targets of a new observation (P6 targetsOf): each module, its activities and pages, and the components.
     *
     * @param int $moduleid Only the targets of one module (a return), or 0 for all.
     * @param bool $components Whether the components are targets too.
     * @return string[] Encoded target => label.
     */
    public function targets(int $moduleid = 0, bool $components = true): array {
        $out = [];
        foreach ($this->modules() as $m) {
            if (!$m['id'] || ($moduleid && $m['id'] !== $moduleid)) {
                continue;
            }
            $out['module:' . $m['key']] = $this->module_label($m);
            foreach (act::MOMENTS as $moment) {
                foreach (act::activities((int)$m['id'], $moment) as $a) {
                    $out['activity:' . $a->uuid] = $this->activity_label($m, $a);
                    foreach (act::pages((int)$a->id) as $i => $page) {
                        $out['page:' . $page->uuid] = $this->page_label($m, $a, $i + 1, $page);
                    }
                }
            }
        }
        if ($components) {
            foreach (val::COMPONENTS as $kind) {
                $out['component:' . $kind] = get_string('val_comp_' . $kind, 'local_crea');
            }
        }
        return $out;
    }

    /**
     * Rows of the observations of an object, or of the project (P6 obsRow).
     *
     * @param \moodle_url $base Page the actions come back to (and where the history opens without JavaScript).
     * @param string|null $objecttype
     * @param int $objectid
     * @param string $show Observation whose history is open without JavaScript.
     * @return array[]
     */
    public function rows(\moodle_url $base, ?string $objecttype = null, int $objectid = 0, string $show = ''): array {
        $rows = [];
        $list = obs::list((int)$this->project->id, $objecttype, $objectid);
        // Read again on every list: a view is built for one reading of a request, never reused after a write.
        $this->histories = array_replace(
            $this->histories,
            array_fill_keys(array_map(fn($o) => (int)$o->id, $list), []),
            obs::histories(array_map(fn($o) => (int)$o->id, $list))
        );
        foreach ($list as $o) {
            $rows[] = $this->row($o, $base, $show);
        }
        return $rows;
    }

    /**
     * One observation.
     *
     * @param \stdClass $o
     * @param \moodle_url $base
     * @param string $show
     * @return array
     */
    public function row(\stdClass $o, \moodle_url $base, string $show = ''): array {
        $code = obs::code($o, (string)$this->project->code);
        $state = $this->state($o);
        $cur = $state ? (int)$state['number'] : (int)$o->version;
        $role = obs::role((string)$o->category);
        $acts = [];
        $editable = $this->project->mgmtstate === 'active';
        if ($editable && $o->status === 'open' && $this->canattend) {
            $acts[] = $this->action($o, $code, 'attend', 'btn-primary');
        }
        if ($editable && $o->status === 'attended' && $this->canreview[$role]) {
            $acts[] = $this->action($o, $code, 'verify', 'btn-primary');
        }
        if ($editable && $o->status === 'verified' && $this->canreview[$role]) {
            $acts[] = $this->action($o, $code, 'reopen', 'btn-secondary');
        }
        $histid = 'local-crea-obs-' . $o->obsnumber;
        return [
            'uuid' => $o->uuid,
            'id' => $code,
            'text' => (string)$o->statement,
            'tl' => $this->target_label($o),
            'ver' => (int)$o->version,
            'cur' => $cur,
            'newer' => $cur !== (int)$o->version,
            'cat' => get_string('obs_cat_' . $o->category, 'local_crea'),
            'by' => $this->name((int)$o->authorid) . ' · ' . get_string(
                $role === 'disc' ? 'func_expert' : 'func_supervisor',
                'local_crea'
            ),
            'at' => validation_view::date((int)$o->timecreated),
            'sev' => get_string('obs_sev_' . $o->severity, 'local_crea'),
            'sevcls' => $o->severity === 'blocking' ? 'warn' : '',
            'st' => get_string('obs_st_' . $o->status, 'local_crea'),
            'stcls' => $o->status === 'verified' ? 'ok' : ($o->status === 'attended' ? '' : 'bad'),
            'resp' => $this->view->who_di(),
            'rev' => $this->view->who($role),
            'acts' => $acts,
            'hasacts' => (bool)$acts,
            'histid' => $histid,
            'histurl' => (new \moodle_url($base, ['show' => 'obs', 'obs' => $o->uuid]))->out(false) . '#' . $histid,
            'histtitle' => get_string('obs_hist_title', 'local_crea', $code),
            'showhist' => $show === $o->uuid,
            'hist' => $this->history($o),
            'evidence' => (string)$o->evidence,
        ];
    }

    /**
     * The button of one step of the cycle.
     *
     * @param \stdClass $o
     * @param string $code
     * @param string $step
     * @param string $cls
     * @return array
     */
    private function action(\stdClass $o, string $code, string $step, string $cls): array {
        return ['label' => get_string('obs_act_' . $step, 'local_crea'), 'act' => $step, 'cls' => $cls, 'obs' => $o->uuid,
            'title' => get_string('obs_act_' . $step . '_title', 'local_crea') . ' · ' . $code,
            'save' => get_string('obs_act_' . $step . '_save', 'local_crea')];
    }

    /**
     * Insert-only history of an observation (P6 obs_history).
     *
     * @param \stdClass $o
     * @return array[]
     */
    private function history(\stdClass $o): array {
        $rows = [];
        foreach ($this->histories[(int)$o->id] ?? obs::history($o) as $act) {
            $rows[] = [
                'at' => validation_view::date((int)$act->timecreated),
                'by' => $this->name((int)$act->userid) . ' · ' . get_string('func_' . $act->func, 'local_crea'),
                'act' => get_string('obs_h_' . $act->action, 'local_crea'),
                'ev' => (string)$act->reason !== '' ? (string)$act->reason : get_string('obs_noevidence', 'local_crea'),
                'ver' => 'v' . (int)$act->objectversion,
            ];
        }
        return $rows;
    }

    /**
     * Local block notice of an object (P6 blockMsg): which object and version, what is missing, who resolves it
     * and its scope. Empty without blocks.
     *
     * @param string $objecttype module or component.
     * @param int $objectid
     * @param string $object Name of the object and version.
     * @param bool $approved Whether the version is approved.
     * @param string $anchor Anchor of the observations in the page.
     * @return array[]
     */
    public function block_notice(string $objecttype, int $objectid, string $object, bool $approved, string $anchor): array {
        $open = [];
        $attended = [];
        $who = [];
        foreach (obs::list((int)$this->project->id, $objecttype, $objectid) as $o) {
            if ($o->severity !== 'blocking' || $o->status === 'verified') {
                continue;
            }
            if ($o->status === 'open') {
                $open[] = obs::code($o, (string)$this->project->code);
                $who[$this->view->who_di() . ' ' . get_string('obs_attends', 'local_crea')] = true;
            } else {
                $attended[] = obs::code($o, (string)$this->project->code);
                $who[$this->view->who(obs::role((string)$o->category)) . ' ' . get_string('obs_verifies', 'local_crea')] = true;
            }
        }
        if (!$open && !$attended) {
            return [];
        }
        $what = [];
        if ($open) {
            $what[] = get_string(count($open) === 1 ? 'obs_blk_open1' : 'obs_blk_open', 'local_crea', implode(', ', $open));
        }
        if ($attended) {
            $what[] = get_string(count($attended) === 1 ? 'obs_blk_att1' : 'obs_blk_att', 'local_crea', implode(', ', $attended));
        }
        $what[] = get_string($approved ? 'obs_blk_approved' : 'obs_blk_pending', 'local_crea');
        if ($objecttype === 'module') {
            $others = [];
            foreach ($this->modules() as $m) {
                if ($m['id'] && $m['id'] !== $objectid) {
                    $others[] = $m['n'];
                }
            }
            $scope = get_string('obs_scope_module', 'local_crea') . ($others ? ' ' . get_string(
                count($others) > 1 ? 'obs_scope_others' : 'obs_scope_other',
                'local_crea',
                implode(get_string('val_and', 'local_crea'), $others)
            ) : '') . ' ' . get_string('obs_scope_nosuspend', 'local_crea');
        } else {
            $scope = get_string('obs_scope_component', 'local_crea');
        }
        return [[
            'kind' => get_string('obs_blk_kind', 'local_crea'),
            'obj' => $object,
            'what' => implode(' ', $what),
            'who' => implode(' · ', array_keys($who)),
            'scope' => $scope,
            'anchor' => $anchor,
            'go' => get_string('obs_blk_go', 'local_crea'),
        ]];
    }

    /**
     * «Requiere atención» of the summary (P6): one entry per object with a local block.
     *
     * @param callable $url Function (\stdClass $o): string with the link to the object.
     * @return array[] title, detail, url.
     */
    public function attention(callable $url): array {
        $out = [];
        foreach (obs::list((int)$this->project->id) as $o) {
            if ($o->severity !== 'blocking' || $o->status === 'verified') {
                continue;
            }
            $state = $this->state($o);
            if (!$state) {
                continue;
            }
            $out[] = ['title' => get_string('obs_attn', 'local_crea', (object)['obj' => $this->target_label($o),
                'v' => (int)$state['number']]), 'detail' => obs::code($o, (string)$this->project->code) . ' · '
                . get_string('obs_st_' . $o->status, 'local_crea')
                . ' · ' . $o->statement, 'url' => $url($o)];
        }
        return $out;
    }

    /**
     * State of the object an observation is on, read once for all its observations: the state of a module
     * reads its whole content (S20-4).
     *
     * @param \stdClass $o
     * @return array|null
     */
    private function state(\stdClass $o): ?array {
        $key = $o->objecttype . ':' . (int)$o->objectid;
        if (!array_key_exists($key, $this->states)) {
            $this->states[$key] = obs::object_state($o);
        }
        return $this->states[$key];
    }

    /**
     * Label of the target of an observation; a module no longer active stays in the record (P6).
     *
     * @param \stdClass $o
     * @return string
     */
    public function target_label(\stdClass $o): string {
        if ($o->objecttype === 'component') {
            global $DB;
            $kind = (string)$DB->get_field('local_crea_component', 'kind', ['id' => $o->objectid]);
            return get_string('val_comp_' . ($kind ?: 'presentation'), 'local_crea');
        }
        $m = null;
        foreach ($this->modules() as $candidate) {
            if ($candidate['id'] === (int)$o->objectid) {
                $m = $candidate;
            }
        }
        if (!$m) {
            // A retired module keeps its identity in the record: its title, its short identity and the item observed
            // (Codex S16–S18, question 3).
            global $DB;
            $row = $DB->get_record('local_crea_module', ['id' => $o->objectid], 'id, uuid, title');
            if (!$row) {
                return get_string('obs_retired', 'local_crea');
            }
            $label = get_string('obs_retired_mod', 'local_crea', (object)['title' => (string)$row->title,
                'id' => structure_view::identity((string)$row->uuid)]);
            if ($o->itemtype === 'activity' || $o->itemtype === 'page') {
                $table = $o->itemtype === 'activity' ? 'local_crea_activity' : 'local_crea_page';
                $title = (string)$DB->get_field($table, 'title', ['uuid' => $o->itemuuid]);
                $label .= $title !== '' ? ' · ' . $title : '';
            }
            return $label;
        }
        if ($o->itemtype === 'activity' || $o->itemtype === 'page') {
            global $DB;
            if ($o->itemtype === 'activity') {
                $a = $DB->get_record('local_crea_activity', ['uuid' => $o->itemuuid]);
                return $a ? $this->activity_label($m, $a) : $this->module_label($m);
            }
            $page = $DB->get_record('local_crea_page', ['uuid' => $o->itemuuid]);
            $a = $page ? $DB->get_record('local_crea_activity', ['id' => $page->activityid]) : null;
            if ($page && $a) {
                $n = 1 + $DB->count_records_select(
                    'local_crea_page',
                    "activityid = ? AND status = 'active' AND sortorder < ?",
                    [$a->id, $page->sortorder]
                );
                return $this->page_label($m, $a, $n, $page);
            }
        }
        return $this->module_label($m);
    }

    /**
     * Module of an observation by id, or null.
     *
     * @param int $moduleid
     * @return array|null
     */
    public function module(int $moduleid): ?array {
        foreach ($this->modules() as $m) {
            if ($m['id'] === $moduleid) {
                return $m;
            }
        }
        return null;
    }

    /**
     * «Módulo 1 · title».
     *
     * @param array $m
     * @return string
     */
    private function module_label(array $m): string {
        return get_string('ficha_module_n', 'local_crea', $m['n']) . ($m['title'] ? ' · ' . $m['title'] : '');
    }

    /**
     * «M1 · Explora · title».
     *
     * @param array $m
     * @param \stdClass $a
     * @return string
     */
    private function activity_label(array $m, \stdClass $a): string {
        return 'M' . $m['n'] . ' · ' . get_string('stage_m_' . ($a->moment === 'demonstrate' ? 'show' : $a->moment), 'local_crea')
            . ' · ' . $a->title;
    }

    /**
     * «M1 · lesson · Página 01 · title».
     *
     * @param array $m
     * @param \stdClass $a
     * @param int $n
     * @param \stdClass $page
     * @return string
     */
    private function page_label(array $m, \stdClass $a, int $n, \stdClass $page): string {
        return 'M' . $m['n'] . ' · ' . $a->title . ' · ' . get_string('obs_page_n', 'local_crea', sprintf('%02d', $n))
            . ' · ' . $page->title;
    }

    /**
     * Modules of the project, read once.
     *
     * @return array[]
     */
    private function modules(): array {
        if ($this->modules === null) {
            $this->modules = module_service::read((int)$this->project->id);
        }
        return $this->modules;
    }

    /**
     * Full name of a user, read once.
     *
     * @param int $userid
     * @return string
     */
    private function name(int $userid): string {
        if (!isset($this->names[$userid])) {
            $user = \core_user::get_user($userid);
            $this->names[$userid] = $user ? fullname($user) : '';
        }
        return $this->names[$userid];
    }
}

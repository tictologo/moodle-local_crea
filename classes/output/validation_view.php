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
use local_crea\local\validation\validation_service as val;

/**
 * Validations of the design as P6 shows them (UI-C03-004, RF-C03-007): the proposal of a module with its
 * fixed copy, the decisions of the expert and the designated supervisor, the validation of each component
 * and general resource, the versions of a module and the decisions of the project.
 *
 * Everything is read from the versions and the acts; who may act is asked to the access policy, and the
 * service checks it again when the act is written (RN-008).
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class validation_view {
    /** @var string[] Names of the copy of each component (P6). */
    private const COPIES = ['presentation' => 'Presentacion', 'evaluation' => 'Evaluacion', 'guide' => 'Guia'];

    /** @var \stdClass */
    private \stdClass $project;

    /** @var array Row of the project (people and combined assignment). */
    private array $row;

    /** @var bool[] Role => whether the person gives that conformity now. */
    private array $can = [];

    /** @var bool Whether the person presents now (the assigned DI of a project in development). */
    private bool $canpresent;

    /** @var array<int, array> Situation of each module, by id, read once per request. */
    private array $states = [];

    /** @var array<int, string> Full names by user id. */
    private array $names = [];

    /** @var int The person who reads. */
    private int $userid;

    /** @var observation_view|null Observations, built once. */
    private ?observation_view $observations = null;

    /**
     * Constructor.
     *
     * @param \stdClass $project
     * @param array $row Row of the project as {@see project_rows::export()} gives it.
     * @param int $userid
     */
    public function __construct(\stdClass $project, array $row, int $userid) {
        $this->project = $project;
        $this->row = $row;
        $this->userid = $userid;
        foreach (val::ROLES as $role => $action) {
            $this->can[$role] = access_service::can($action, (int)$project->id, 0, $userid);
        }
        $this->canpresent = access_service::can('present', (int)$project->id, 0, $userid);
    }

    /**
     * Situation of a module of the ficha, read once.
     *
     * @param array $m Module as {@see \local_crea\local\design\module_service::read()} gives it.
     * @return array|null See {@see val::state()}; null for a proposal that is not stored.
     */
    public function module_state(array $m): ?array {
        global $DB;
        if (!$m['id']) {
            return null;
        }
        if (!isset($this->states[$m['id']])) {
            $module = $DB->get_record('local_crea_module', ['id' => $m['id']], '*', MUST_EXIST);
            $this->states[$m['id']] = val::module_state($module) + ['row' => $module];
        }
        return $this->states[$m['id']];
    }

    /**
     * Class of the chip of a design state: approved in green, not started without colour, the rest pending.
     *
     * @param string $state One of {@see self::design_state()}.
     * @return string
     */
    public static function state_class(string $state): string {
        return $state === 'ok' ? 'ok' : ($state === 'none' ? '' : 'warn');
    }

    /**
     * State of the design of a module (P6 MED): none, dev, rev (presented, in review), ret (returned with
     * observations), chg (changed after a version, requires revision) or ok (approved).
     *
     * @param array $m
     * @return string
     */
    public function design_state(array $m): string {
        $state = $this->module_state($m);
        if ($state && $state['status'] === 'approved') {
            return 'ok';
        }
        if ($state && $state['status'] === 'returned') {
            // The current copy was returned with observations: the DI attends them (Antigravity F7, hallazgo 3).
            return 'ret';
        }
        if ($state && $state['status'] === 'presented') {
            return 'rev';
        }
        if ($state && $state['status'] === 'changed' && $state['version']) {
            return 'chg';
        }
        return $m['id'] && act::count((int)$m['id']) > 0 ? 'dev' : 'none';
    }

    /**
     * «Validaciones y observaciones» of a module (P6 module_review).
     *
     * @param array $m
     * @param string $title Name of the module.
     * @param \moodle_url $base URL of the review of the module.
     * @param string $show Region shown without JavaScript: consist, versions or obs.
     * @param string $showobs Observation whose history is open without JavaScript.
     * @return array
     */
    public function module_review(array $m, string $title, \moodle_url $base, string $show, string $showobs = ''): array {
        $state = $this->module_state($m);
        $number = $state ? (int)$state['number'] : 1;
        $design = $this->design_state($m);
        $labels = ['ok' => ['val_st_approved', 'ok'], 'chg' => ['val_st_changed', 'warn'], 'rev' => ['val_st_review', 'warn'],
            'ret' => ['val_st_returned', 'warn'], 'dev' => ['val_st_design', 'warn'], 'none' => ['val_st_none', '']];
        $copy = null;
        $version = $state['version'] ?? null;
        if ($version) {
            $copy = ['v' => (int)$version->version, 'name' => $this->copy_name('module', $m['n'], (int)$version->version),
                'line' => get_string('val_copy_line', 'local_crea', (object)['hash' => self::short((string)$version->sha256),
                    'by' => $this->name((int)$version->presentedby), 'at' => self::date((int)$version->timepresented)]),
                'old' => $state['changed'], 'cur' => $number];
        }
        $why = '';
        $blocks = $m['id'] ? \local_crea\local\validation\observation_service::blocks('module', (int)$m['id'], true) : [];
        $presentable = $state && in_array($state['status'], ['none', 'changed'], true) && !$blocks;
        if ($this->canpresent && $state) {
            if ($state['status'] === 'presented' || $state['status'] === 'returned') {
                $why = get_string('val_why_presented', 'local_crea', (object)['v' => $number, 'next' => $number + 1]);
            } else if ($state['status'] === 'approved') {
                $why = get_string('val_why_approved', 'local_crea', $number);
            } else if ($blocks) {
                $why = get_string('val_why_blocks', 'local_crea');
            }
        }
        $conf = [];
        foreach (val::ROLES as $role => $action) {
            $conf[] = $this->conf_row($m, $state, $role, $number);
        }
        $counts = $state ? $this->counts($state['row']) : ['explore' => 0, 'share' => 0, 'demonstrate' => 0, 'needs' => 0,
            'sum' => 0];
        $hours = $m['hours'] !== null ? ficha::hours($m['hours']) : '—';
        $obsview = $this->observations();
        $obs = $m['id'] ? $obsview->rows($base, 'module', (int)$m['id'], $show === 'obs' ? $showobs : '') : [];
        $canobs = $obsview->can_register() && $this->project->mgmtstate === 'active' && $m['id'];
        return [
            'version' => $number,
            'key' => $m['key'],
            'st' => get_string($labels[$design][0], 'local_crea'),
            'stcls' => $labels[$design][1],
            'summary' => implode(' · ', [
                self::count_label($counts['explore'], 'lesson'),
                self::count_label($counts['share'], 'share'),
                self::count_label($counts['demonstrate'], 'evidence'),
                ficha::hours($counts['sum']) . '/' . $hours . ' h',
                self::count_label($counts['needs'], 'need'),
            ]) . '.',
            'copy' => $copy,
            'hascopy' => (bool)$copy,
            'canpresent' => $this->canpresent && $presentable,
            'showpresent' => $this->canpresent || !$this->can['disc'] && !$this->can['ped'],
            'presentwhy' => $why,
            'conf' => $conf,
            'consist' => $state ? $this->consistency($state['row']) : [],
            'needs' => $needs = ($state ? $this->needs($state['row']) : []),
            'hasneeds' => (bool)$needs,
            'consisturl' => (new \moodle_url($base, ['show' => 'consist']))->out(false) . '#local-crea-consist',
            'showconsist' => $show === 'consist',
            'versions' => $m['id'] ? $this->versions($m, $title) : ['rows' => [], 'hasrows' => false],
            'versionsurl' => (new \moodle_url($base, ['show' => 'versions']))->out(false) . '#local-crea-versions',
            'showversions' => $show === 'versions',
            'consisttitle' => get_string('val_consist_title', 'local_crea', $m['n']),
            'presenttitle' => get_string('val_present_title_n', 'local_crea', $m['n']),
            'versionstitle' => get_string('val_versions_title', 'local_crea', $m['n']),
            'obs' => $obs,
            'hasobs' => (bool)$obs,
            'canobs' => (bool)$canobs,
            'obstarget' => 'module:' . $m['key'],
            'obsnewtitle' => get_string('obs_new_title', 'local_crea'),
            'blocks' => $m['id'] ? $obsview->block_notice('module', (int)$m['id'], get_string(
                'obs_blk_obj_module',
                'local_crea',
                (object)['n' => $m['n'], 'v' => $number]
            ), $design === 'ok', '#local-crea-obslist') : [],
        ];
    }

    /**
     * One row of «Conformidades» of a module (P6 confRow).
     *
     * @param array $m
     * @param array|null $state
     * @param string $role
     * @param int $number
     * @return array
     */
    private function conf_row(array $m, ?array $state, string $role, int $number): array {
        $who = $this->who($role);
        $label = get_string('ficha_m_conf_' . $role, 'local_crea');
        $what = get_string('val_conf_' . $role . '_d', 'local_crea');
        $current = $state['conf'][$role] ?? null;
        $previous = $state['previous'][$role] ?? null;
        $returned = $state && $state['version'] && !$state['changed'] && !$current
            ? $this->returned((int)$state['version']->id, $role) : null;
        if ($current) {
            // Who gave the conformity is the author of the original act, never who carried it (Codex S16–S18 H5).
            $root = val::root($current);
            $carried = '';
            if ($current->action === 'carry') {
                $payload = json_decode((string)$current->payload, true) ?: [];
                $carried = ' · ' . get_string('val_carried_' . ($payload['class'] ?? 'editorial'), 'local_crea')
                    . ' ' . get_string('val_carried_by', 'local_crea', (object)['by' => $this->name((int)$current->userid),
                    'at' => self::date((int)$current->timecreated)]);
            }
            $row = ['st' => get_string('val_conforme', 'local_crea'), 'd' => get_string('val_conf_done', 'local_crea', (object)[
                'by' => $this->name((int)$root->userid), 'at' => self::date((int)$root->timecreated),
                'v' => (int)$current->objectversion, 'copy' => $this->copy_name('module', $m['n'], (int)$current->objectversion),
                'note' => (string)$current->reason]) . $carried, 'ic' => '✓', 'icls' => ''];
        } else if ($returned) {
            $row = ['st' => get_string('val_res_returned', 'local_crea'), 'd' => get_string(
                'val_conf_returned',
                'local_crea',
                (object)['by' => $this->name((int)$returned->userid), 'at' => self::date((int)$returned->timecreated),
                'v' => (int)$returned->objectversion,
                'note' => (string)$returned->reason,
                'what' => $what]
            ),
                'ic' => '!', 'icls' => 'no'];
        } else if ($previous) {
            $row = ['st' => get_string('val_st_changed', 'local_crea'),
                'd' => get_string('val_conf_previous', 'local_crea', (object)[
                'by' => $this->name((int)val::root($previous)->userid), 'at' => self::date((int)val::root($previous)->timecreated),
                'v' => (int)$previous->vnumber, 'cur' => $number, 'who' => $who]), 'ic' => '!', 'icls' => 'no'];
        } else {
            $row = ['st' => get_string('ficha_m_conf_pending', 'local_crea'),
                'd' => $what . ' ' . get_string('val_corresponds', 'local_crea', $who), 'ic' => '·', 'icls' => 'na'];
        }
        $guard = '';
        if (!$state || !$state['version']) {
            $guard = get_string('val_guard_notpresented', 'local_crea', $m['n']);
        } else if ($state['changed']) {
            $guard = get_string('val_guard_superseded', 'local_crea', (object)['v' => $number,
                'old' => (int)$state['version']->version]);
        } else if ($state['damaged']) {
            $guard = get_string('rule_copydamaged', 'local_crea');
        } else if ($blocks = val::blocks('module', (int)$m['id'])) {
            $guard = get_string('val_guard_blocks', 'local_crea', implode(', ', $blocks));
        }
        $mine = $this->can[$role] && !$current;
        return $row + [
            'role' => $role,
            'l' => $label,
            'btn' => $mine,
            'enabled' => $mine && $guard === '',
            'versionid' => $state['version']->id ?? 0,
            'hint' => $mine ? $guard : '',
            'title' => get_string('val_decide_title', 'local_crea', (object)['role' => \core_text::strtolower($label),
                'n' => $m['n']]),
        ];
    }

    /**
     * The last return of a role on a version, if no conformity of that role followed it.
     *
     * @param int $versionid
     * @param string $role
     * @return \stdClass|null
     */
    private function returned(int $versionid, string $role): ?\stdClass {
        global $DB;
        $acts = $DB->get_records_select(
            'local_crea_act',
            "objecttype = 'version' AND objectid = :id AND result = :role AND action IN ('return', 'conform', 'carry')",
            ['id' => $versionid, 'role' => $role],
            'id DESC',
            '*',
            0,
            1
        );
        $act = $acts ? reset($acts) : null;
        return $act && $act->action === 'return' ? $act : null;
    }

    /**
     * Lessons, activities, evidences, hours and needs of a module.
     *
     * @param \stdClass $module
     * @return int[]
     */
    private function counts(\stdClass $module): array {
        $out = ['sum' => array_sum(act::route((int)$module->id)), 'needs' => count(val::module_needs((int)$module->id))];
        foreach (act::MOMENTS as $moment) {
            $out[$moment] = count(act::activities((int)$module->id, $moment));
        }
        return $out;
    }

    /**
     * Consistency of a module as P6 lists it (present_form items).
     *
     * @param \stdClass $module
     * @return array[]
     */
    public function consistency(\stdClass $module): array {
        $items = [];
        foreach (val::consistency($module) as $item) {
            $detail = '';
            $a = null;
            switch ($item['code']) {
                case 'hours':
                    $a = (object)['sum' => ficha::hours($item['a']['sum']),
                        'hours' => $item['a']['hours'] !== null ? ficha::hours($item['a']['hours']) : '—'];
                    $detail = $item['ok'] ? '' : get_string('val_check_hours_d', 'local_crea');
                    break;
                case 'moments':
                    $detail = $item['ok'] ? '' : get_string('val_check_missing', 'local_crea', implode(', ', array_map(
                        fn($m) => get_string('stage_m_' . ($m === 'demonstrate' ? 'show' : $m), 'local_crea'),
                        $item['detail']
                    )));
                    break;
                case 'pages':
                    $detail = $item['ok'] ? '' : ($item['a']['lessons'] ? get_string(
                        'val_check_pages_d',
                        'local_crea',
                        implode('; ', $item['detail'])
                    ) : get_string('val_check_nolessons', 'local_crea'));
                    break;
                case 'specs':
                    $detail = $item['ok'] ? '' : get_string('val_check_specs_d', 'local_crea', implode('; ', array_map(
                        fn($x) => get_string('stage_m_' . ($x[0] === 'demonstrate' ? 'show' : $x[0]), 'local_crea') . ' · '
                            . ($x[1] !== '' ? $x[1] : get_string('val_untitled', 'local_crea')),
                        $item['detail']
                    )));
                    break;
                case 'needs':
                    $detail = $item['ok'] ? '' : get_string('val_check_needs_d', 'local_crea', implode(', ', $item['detail']));
                    break;
                default:
                    $detail = $item['ok'] ? '' : get_string('val_check_blocks_d', 'local_crea', implode(', ', $item['detail']));
            }
            $items[] = ['ok' => $item['ok'], 'l' => get_string('val_check_' . $item['code'], 'local_crea', $a), 'd' => $detail,
                'ic' => $item['ok'] ? '✓' : '✗', 'icls' => $item['ok'] ? '' : 'no'];
        }
        return $items;
    }

    /**
     * Needs of production a module includes (P6 present_form).
     *
     * @param \stdClass $module
     * @return array[]
     */
    public function needs(\stdClass $module): array {
        $out = [];
        foreach (val::module_needs((int)$module->id) as $need) {
            if ($need->origin !== 'own') {
                continue;
            }
            if ($need->status === 'authorized') {
                $st = get_string('res_status_authorized', 'local_crea');
            } else {
                $st = get_string(
                    trim((string)$need->characterization) !== '' ? 'val_need_characterised' : 'val_need_raw',
                    'local_crea'
                );
            }
            $out[] = ['id' => substr((string)$need->uuid, 0, 8), 'name' => $need->title,
                'type' => get_string('res_type_' . $need->typology, 'local_crea'), 'st' => $st];
        }
        return $out;
    }

    /**
     * Versions and fixed copies of a module (P6 versions).
     *
     * @param array $m
     * @param string $title
     * @return array
     */
    private function versions(array $m, string $title): array {
        $state = $this->module_state($m);
        $rows = [];
        foreach (val::versions('module', (int)$m['id']) as $entry) {
            $version = $entry['version'];
            $decisions = [];
            foreach ($entry['decisions'] as $act) {
                if ($act->action === 'conform') {
                    $decisions[] = get_string('ficha_m_conf_' . $act->result, 'local_crea') . ' · '
                        . get_string('val_conforme', 'local_crea') . ' · ' . $this->name((int)$act->userid) . ' · '
                        . self::date((int)$act->timecreated);
                } else if ($act->action === 'carry') {
                    $decisions[] = get_string('ficha_m_conf_' . $act->result, 'local_crea') . ' · '
                        . get_string('val_res_carried', 'local_crea') . ' · '
                        . get_string('val_carried_root', 'local_crea', $this->name((int)val::root($act)->userid)) . ' · '
                        . self::date((int)$act->timecreated);
                } else if ($act->action === 'keep') {
                    $decisions[] = get_string('val_res_kept_' . $act->result, 'local_crea') . ' · '
                        . self::date((int)$act->timecreated);
                } else if ($act->action === 'return') {
                    $decisions[] = get_string('ficha_m_conf_' . $act->result, 'local_crea') . ' · '
                        . get_string('val_res_returned', 'local_crea') . ' · ' . $this->name((int)$act->userid) . ' · '
                        . self::date((int)$act->timecreated);
                } else if ($act->action === 'approve') {
                    $decisions[] = get_string('val_fn_result', 'local_crea') . ' · ' . get_string('val_res_approved', 'local_crea')
                        . ' · ' . get_string('val_by_rule', 'local_crea') . ' · ' . self::date((int)$act->timecreated);
                }
            }
            $current = $state && $state['version'] && (int)$state['version']->id === (int)$version->id && !$state['changed'];
            if ($current) {
                [$st, $cls] = $version->status === 'approved' ? ['val_v_approved', 'ok']
                    : ($version->status === 'returned' ? ['val_v_returned', 'warn'] : ['val_v_review', 'warn']);
            } else {
                [$st, $cls] = ['val_v_superseded', ''];
            }
            $rows[] = [
                'v' => (int)$version->version,
                'name' => $this->copy_name('module', $m['n'], (int)$version->version),
                'hash' => self::short((string)$version->sha256),
                'at' => self::date((int)$version->timepresented),
                'by' => $this->name((int)$version->presentedby),
                'decs' => $decisions,
                'hasdecs' => (bool)$decisions,
                'url' => $entry['file'] ? \moodle_url::make_pluginfile_url(
                    \context_system::instance()->id,
                    'local_crea',
                    'snapshot',
                    (int)$entry['file']->id,
                    '/',
                    $entry['file']->filename
                )->out(false) : '',
                // DT-2: the PDF is generated at download from the same fixed copy (S16-6).
                'pdf' => $entry['file'] ? (new \moodle_url('/local/crea/copy.php', ['id' => (int)$entry['file']->id]))->out(false)
                    : '',
                'st' => get_string($st, 'local_crea'),
                'cls' => $cls,
            ];
        }
        $curst = '';
        if ($state) {
            $curst = get_string('val_cur_' . $state['status'], 'local_crea');
        }
        return ['title' => $title, 'cur' => 'v' . ($state ? (int)$state['number'] : 1), 'curst' => $curst, 'rows' => $rows,
            'hasrows' => (bool)$rows];
    }

    /**
     * «Validación progresiva del componente» of a component (P6 trans_validation): a button per conformity,
     * enabled only for the person who gives it, when the component is complete and has no block; a given
     * conformity shows who and on which version; one on an older version is an antecedent.
     *
     * @param string $kind presentation, evaluation or guide.
     * @param string $missinghint Language key of the hint while the component is incomplete ({$a} = who).
     * @param \moodle_url|null $base Page of the component, for its observations (S17).
     * @param string $showobs Observation whose history is open without JavaScript.
     * @return array vals, prev, number and the observations.
     */
    public function component(string $kind, string $missinghint, ?\moodle_url $base = null, string $showobs = ''): array {
        $projectid = (int)$this->project->id;
        $state = val::component_state($projectid, $kind);
        $missing = val::component_missing($projectid, $kind);
        $blocks = val::blocks('component', val::component_id($projectid, $kind));
        $vals = [];
        foreach (val::ROLES as $role => $action) {
            $vals[] = $this->val_button($role, $state, $missing, $blocks, $missinghint, ['kind' => $kind]);
        }
        $out = ['vals' => $vals, 'prev' => $this->antecedent($state), 'number' => (int)$state['number'],
            'approved' => $state['status'] === 'approved'];
        if ($base) {
            $obsview = $this->observations();
            $id = val::component_id($projectid, $kind);
            $out['obs'] = $id ? $obsview->rows($base, 'component', $id, $showobs) : [];
            $out['hasobs'] = (bool)$out['obs'];
            $out['canobs'] = $obsview->can_register() && $this->project->mgmtstate === 'active';
            $out['obswhy'] = $out['canobs'] ? '' : $obsview->why_not();
            $out['obstarget'] = 'component:' . $kind;
            $out['obsnewtitle'] = get_string('obs_new_title', 'local_crea');
            $out['blocks'] = $id ? $obsview->block_notice(
                'component',
                $id,
                get_string(
                    'obs_blk_obj_component',
                    'local_crea',
                    (object)['name' => get_string('val_comp_' . $kind, 'local_crea'), 'v' => (int)$state['number']]
                ),
                $state['status'] === 'approved',
                '#local-crea-obslist'
            ) : [];
        }
        return $out;
    }

    /**
     * Conformities of a general resource (P6 trans_gen): one cell per role.
     *
     * @param \stdClass $need
     * @return array[]
     */
    public function resource(\stdClass $need): array {
        $state = val::need_state($need);
        $vals = [];
        foreach (val::ROLES as $role => $action) {
            $vals[] = $this->val_button($role, $state, false, val::blocks('need', (int)$need->id), '', ['need' => $need->uuid,
                'title' => $need->title]);
        }
        return $vals;
    }

    /**
     * One conformity of a component or resource.
     *
     * @param string $role
     * @param array $state
     * @param bool $missing
     * @param string[] $blocks
     * @param string $missinghint
     * @param array $data kind or need for the form.
     * @return array
     */
    private function val_button(string $role, array $state, bool $missing, array $blocks, string $missinghint, array $data): array {
        $who = $this->who($role);
        $current = $state['conf'][$role] ?? null;
        $label = get_string('eval_validate_' . $role, 'local_crea');
        if ($current) {
            return ['role' => $role, 'done' => true, 'label' => get_string('val_conformity_' . $role, 'local_crea'),
                'who' => get_string('val_done_who', 'local_crea', (object)['by' => $this->name((int)$current->userid),
                    'at' => self::date((int)$current->timecreated), 'v' => (int)$current->objectversion])];
        }
        $can = $this->can[$role];
        $hint = '';
        if ($blocks && $can) {
            $hint = get_string('val_guard_blocks', 'local_crea', implode(', ', $blocks));
        } else if ($missing) {
            $hint = get_string($missinghint, 'local_crea', $who);
        } else if (!$can) {
            $hint = get_string('val_corresponds', 'local_crea', $who);
        }
        $enabled = $can && !$missing && !$blocks;
        return ['role' => $role, 'done' => false, 'label' => $label, 'cls' => $enabled ? 'btn-primary' : 'btn-secondary',
            'enabled' => $enabled, 'hint' => $hint, 'why' => $hint, 'review' => $missing,
            'kind' => $data['kind'] ?? '', 'need' => $data['need'] ?? '',
            'title' => get_string('val_conf_title_' . $role, 'local_crea')];
    }

    /**
     * Antecedent of a component: the conformities on a version that is no longer the current one.
     *
     * @param array $state
     * @return string
     */
    private function antecedent(array $state): string {
        $parts = [];
        foreach ($state['previous'] as $role => $act) {
            $parts[] = get_string('val_prev_' . $role, 'local_crea', (object)['by' => $this->name((int)$act->userid),
                'v' => (int)$act->vnumber, 'at' => self::date((int)$act->timecreated)]);
        }
        return $parts ? get_string('val_prev', 'local_crea', implode(get_string('val_and', 'local_crea'), $parts)) : '';
    }

    /**
     * Label of a component in Resumen and its state (P6 compLabel).
     *
     * @param string $kind
     * @return string
     */
    public function component_label(string $kind): string {
        $projectid = (int)$this->project->id;
        $state = val::component_state($projectid, $kind);
        if ($state['status'] === 'approved') {
            return get_string('val_comp_approved', 'local_crea');
        }
        if ($state['previous'] && !$state['conf']) {
            return get_string('val_st_changed', 'local_crea');
        }
        return get_string(val::component_missing($projectid, $kind) ? 'val_comp_incomplete' : 'val_comp_tovalidate', 'local_crea');
    }

    /**
     * «Decisiones de validación» of the project (P6 decisions), newest first.
     *
     * @param array[] $modules Modules of the ficha (for their number and name).
     * @return array
     */
    public function decisions(array $modules): array {
        global $DB;
        $projectid = (int)$this->project->id;
        $bymodule = [];
        foreach ($modules as $m) {
            if ($m['id']) {
                $bymodule[(int)$m['id']] = $m;
            }
        }
        $components = $DB->get_records_menu('local_crea_component', ['projectid' => $projectid], '', 'id, kind');
        $needs = $DB->get_records_menu('local_crea_need', ['projectid' => $projectid], '', 'id, title');
        $rows = [];
        foreach (val::decisions($projectid) as $act) {
            $type = (string)$act->vtype;
            $objectid = (int)$act->vobject;
            $number = (int)$act->vnumber;
            if ($type === 'module') {
                $m = $bymodule[$objectid] ?? null;
                // A module retired by a change of structure keeps its decisions in the record (RF-C03-009).
                $obj = $m ? get_string('ficha_module_n', 'local_crea', $m['n']) . ($m['title'] ? ' · ' . $m['title'] : '')
                    : get_string('struct_retired_mod', 'local_crea', (string)$DB->get_field(
                        'local_crea_module',
                        'title',
                        ['id' => $objectid]
                    ));
                $copy = $this->copy_name('module', $m ? $m['n'] : 0, $number);
            } else if ($type === 'component') {
                $kind = $components[$objectid] ?? 'presentation';
                $obj = get_string('val_comp_' . $kind, 'local_crea');
                $copy = $this->copy_name($kind, 0, $number);
            } else {
                $obj = get_string('val_comp_resource', 'local_crea', $needs[$objectid] ?? '');
                $copy = $this->copy_name('need', $objectid, $number);
            }
            if ($act->action === 'present') {
                [$fn, $res, $cls] = ['val_fn_present', 'val_res_presented', ''];
            } else if ($act->action === 'carry' && $act->objecttype !== 'version') {
                [$fn, $res, $cls] = ['val_fn_editorial', 'val_res_recorded', ''];
            } else if ($act->action === 'carry') {
                [$fn, $res, $cls] = ['ficha_m_conf_' . $act->result, 'val_res_carried', 'ok'];
            } else if ($act->action === 'return') {
                [$fn, $res, $cls] = ['ficha_m_conf_' . $act->result, 'val_res_returned', 'warn'];
            } else if ($act->action === 'fix') {
                [$fn, $res, $cls] = ['val_fn_copy', 'val_res_fixed', ''];
            } else if ($act->action === 'approve') {
                [$fn, $res, $cls] = ['val_fn_result', 'val_res_approved', 'ok'];
            } else {
                [$fn, $res, $cls] = ['ficha_m_conf_' . $act->result, 'val_conforme', 'ok'];
            }
            $note = (string)$act->reason;
            if ($act->action === 'carry' && $act->objecttype !== 'version') {
                $note = get_string('val_editorial_keeps', 'local_crea');
            } else if ($act->action === 'carry') {
                $note = get_string('val_carried_root', 'local_crea', $this->name((int)val::root($act)->userid));
            } else if ($act->action === 'return') {
                $code = $DB->get_record('local_crea_observation', ['returnactid' => $act->id]);
                $note = ($code ? \local_crea\local\validation\observation_service::code($code) : '')
                    . ($note !== '' ? ' · ' . $note : '');
            }
            if ($act->action === 'approve') {
                $payload = json_decode((string)$act->payload, true) ?: [];
                $note = !empty($payload['needs']) ? get_string('val_needs_authorised', 'local_crea', count($payload['needs']))
                    : get_string('val_needs_none', 'local_crea');
            }
            $rows[] = [
                'sort' => (int)$act->id,
                'at' => self::date((int)$act->timecreated),
                'obj' => $obj,
                'ver' => $number,
                'fn' => get_string($fn, 'local_crea'),
                'by' => $act->action === 'approve' ? get_string('val_by_rule', 'local_crea')
                    : $this->name((int)$act->userid) . ' · ' . get_string('func_' . $act->func, 'local_crea'),
                'res' => get_string($res, 'local_crea'),
                'cls' => $cls,
                'note' => $note,
                'ev' => $copy . ' · ' . get_string('val_hash', 'local_crea', self::short((string)$act->vsha)),
            ];
        }
        // Proposals, decisions, applications and checks of the structure, in the same list (P6 decisions).
        $rows = array_merge($rows, $this->structure_rows());
        usort($rows, fn($a, $b) => $b['sort'] <=> $a['sort']);
        $rows = array_slice($rows, 0, val::DECISIONS_PAGE);
        $combined = '';
        if (!empty($this->row['combined'])) {
            $assignment = $DB->get_record_select('local_crea_assignment', "projectid = :p AND func = 'supervisor' AND combined = 1
                AND (timeend = 0 OR timeend > :now)", ['p' => $projectid, 'now' => time()], '*', IGNORE_MULTIPLE);
            $combined = get_string('val_combined', 'local_crea', (object)['name' => $this->row['expert'],
                'competence' => $assignment ? (string)$assignment->competence : '']);
        }
        return ['rows' => $rows, 'hasrows' => (bool)$rows, 'combined' => $combined,
            'title' => get_string('ficha_act_validation', 'local_crea')];
    }

    /**
     * Acts on the requests of structure of the project as rows of «Decisiones de validación» (P6 «Estructura»).
     *
     * @return array[]
     */
    private function structure_rows(): array {
        global $DB;
        $acts = $DB->get_records_sql(
            "SELECT a.*
               FROM {local_crea_act} a
               JOIN {local_crea_decision} d ON d.id = a.objectid AND d.kind = :kind
              WHERE a.projectid = :projectid AND a.objecttype = 'decision'
                AND a.action IN ('request', 'decide', 'reformulate', 'apply', 'check')
           ORDER BY a.id DESC",
            ['projectid' => (int)$this->project->id, 'kind' => \local_crea\local\structure\structure_service::KIND],
            0,
            val::DECISIONS_PAGE
        );
        $codes = [];
        $rows = [];
        foreach ($acts as $act) {
            if (!isset($codes[$act->objectid])) {
                $request = $DB->get_record('local_crea_decision', ['id' => $act->objectid], '*', MUST_EXIST);
                $codes[$act->objectid] = \local_crea\local\structure\structure_service::code($request);
            }
            $res = ['request' => 'struct_res_request', 'reformulate' => 'struct_st_reformulate', 'apply' => 'struct_res_apply',
                'check' => 'struct_res_check'][$act->action] ?? 'struct_st_' . $act->result;
            $cls = in_array($act->result, ['rejected', 'reformulate'], true) ? 'bad'
                : (in_array($act->action, ['decide', 'check'], true) ? 'ok' : '');
            $payload = json_decode((string)$act->payload, true) ?: [];
            $ev = (string)$act->reason;
            if ($act->action === 'apply') {
                $ev = get_string('struct_res_copy', 'local_crea', (object)['v' => (int)$act->objectversion - 1,
                    'hash' => self::short((string)($payload['sha256'] ?? ''))]);
            }
            $rows[] = [
                'sort' => (int)$act->id,
                'at' => self::date((int)$act->timecreated),
                'obj' => get_string('ficha_act_structure', 'local_crea'),
                'ver' => (int)$act->objectversion,
                'fn' => get_string('struct_fn', 'local_crea'),
                'by' => $this->name((int)$act->userid) . ' · ' . get_string('func_' . $act->func, 'local_crea'),
                'res' => get_string($res, 'local_crea'),
                'cls' => $cls,
                'note' => $codes[$act->objectid],
                'ev' => $ev,
            ];
        }
        return $rows;
    }

    /**
     * Name of the copy of an object (P6): CODE_M1_Diseno_v2, CODE_Presentacion_v1, CODE_Recurso7_v1.
     *
     * @param string $type module, a component kind or need.
     * @param int $n Number of the module or id of the need.
     * @param int $version
     * @return string
     */
    public function copy_name(string $type, int $n, int $version): string {
        $object = $type === 'module' ? 'M' . $n . '_Diseno' : (self::COPIES[$type] ?? 'Recurso' . $n);
        return val::copy_name((string)$this->project->code, $object, $version);
    }

    /**
     * «Name · Experto» or «Name · Supervisor designado».
     *
     * @param string $role
     * @return string
     */
    public function who(string $role): string {
        return $role === 'disc'
            ? get_string('eval_who_expert', 'local_crea', $this->row['expert'] ?: get_string('tobeassigned', 'local_crea'))
            : get_string('eval_who_supervisor', 'local_crea', $this->row['supervisor']
                ?: get_string('tobedesignated', 'local_crea'));
    }

    /**
     * Observations of the project as P6 shows them.
     *
     * @return observation_view
     */
    public function observations(): observation_view {
        if ($this->observations === null) {
            $this->observations = new observation_view($this->project, $this, $this->userid);
        }
        return $this->observations;
    }

    /**
     * «Name · DI» of the assigned DI, who attends the observations.
     *
     * @return string
     */
    public function who_di(): string {
        return get_string('obs_who_di', 'local_crea', $this->row['di'] ?: get_string('tobeassigned', 'local_crea'));
    }

    /**
     * Whether the person gives a conformity now.
     *
     * @param string $role
     * @return bool
     */
    public function can(string $role): bool {
        return $this->can[$role] ?? false;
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

    /**
     * «2 lecciones», «1 actividad de interacción»...
     *
     * @param int $n
     * @param string $what lesson, share, evidence or need.
     * @return string
     */
    private static function count_label(int $n, string $what): string {
        return get_string('val_n_' . $what . ($n === 1 ? '' : 's'), 'local_crea', $n);
    }

    /**
     * Short fingerprint shown next to a copy.
     *
     * @param string $sha
     * @return string
     */
    public static function short(string $sha): string {
        return substr($sha, 0, 12);
    }

    /**
     * Date and time of an act.
     *
     * @param int $time
     * @return string
     */
    public static function date(int $time): string {
        return userdate($time, get_string('strftimedatetimeshort', 'langconfig'));
    }
}

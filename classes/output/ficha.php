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
use local_crea\local\access\rule_exception;
use local_crea\local\curricular\curricular_service as cur;
use local_crea\local\design\module_service;
use local_crea\local\project\portfolio;

/**
 * Ficha of a project (P4, UI-C03-001, RF-C03-001): identity, people, scope selector and the six tabs.
 *
 * Every tab and every tool of a module reads its data from the object of origin; nothing here has a
 * copy of its own (HU-C03-001). The bar of each module is illustrative: it is not a global progress,
 * it does not measure effort and it never reaches the Centro de dirección (PA-C03-001B, S11-4).
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class ficha {
    /** @var string[] The six original tabs of V2.33: key => icon. */
    public const TABS = ['sum' => 'doc', 'syl' => 'book', 'design' => 'route', 'prod' => 'brief', 'pub' => 'layers',
        'qa' => 'check'];

    /** @var string[] Transversal spaces of the integral design (UI-C03-003). */
    public const SPACES = ['pres', 'eval', 'guide', 'gen'];

    /** @var array Tools of a module by group: group => [key => [icon, colour]]. */
    public const STAGES = [
        'context' => ['info' => ['doc', ''], 'syl' => ['book', '']],
        'moments' => ['explore' => ['doc', ''], 'share' => ['chat', 'or'], 'show' => ['doc', 'gr']],
        'support' => ['res' => ['file', ''], 'prod' => ['brief', 'or'], 'review' => ['check', 'gr'], 'guide' => ['book', '']],
    ];

    /** @var string[] Moments of a module. */
    private const MOMENTS = ['explore', 'share', 'show'];

    /** @var string[] Stages in which the DI edits the design (the rest is consultation). */
    private const EDITABLE = ['development', 'adjustments'];

    /** @var string[] SVG paths of the icons of P4. */
    private const ICONS = [
        'doc' => '<rect x="4" y="4" width="16" height="16" rx="3"/><path d="M8 8h8M8 12h8M8 16h5"/>',
        'book' => '<path d="M5 5.5A2.5 2.5 0 0 1 7.5 3H19v16H7.5A2.5 2.5 0 0 0 5 21z"/><path d="M5 5.5V21"/><path d="M9 7h6"/>',
        'chat' => '<path d="M4 5h16v11H9l-5 4z"/><path d="M8 9h8M8 12h5"/>',
        'file' => '<path d="M6 4h9l3 3v13H6z"/><path d="M15 4v4h4"/>',
        'brief' => '<rect x="3" y="7" width="18" height="12" rx="2"/><path d="M9 7V5.8A1.8 1.8 0 0 1 10.8 4h2.4A1.8 1.8 0 0 1 15 '
            . '5.8V7"/><path d="M3 12h18"/>',
        'check' => '<circle cx="12" cy="12" r="9"/><path d="m8.5 12 2.2 2.3 4.8-5"/>',
        'route' => '<circle cx="6" cy="6" r="2"/><circle cx="18" cy="18" r="2"/><circle cx="18" cy="6" r="2"/><path d="M8 6h8M18 '
            . '8v8M8 7.5 16.5 16"/>',
        'layers' => '<path d="m12 4 8 4-8 4-8-4 8-4z"/><path d="m4 12 8 4 8-4"/><path d="m4 16 8 4 8-4"/>',
    ];

    /** @var \stdClass */
    private \stdClass $project;

    /** @var array Row of the project as the lists export it (people, situation, general commitment). */
    private array $row;

    /** @var array[] Modules as {@see module_service::read()} gives them. */
    private array $modules;

    /** @var string Function with which the person consults. */
    private string $func;

    /** @var bool Whether the person edits the design now (RN-002). */
    private bool $canedit;

    /** @var string Return URL kept by every link of the ficha. */
    private string $return;

    /** @var string Tab of the integral view the person comes from; a module keeps it for the way back. */
    private string $tab = 'sum';

    /**
     * Read the project once for the whole page.
     *
     * @param \stdClass $project
     * @param int $userid Person who consults (already authorised to consult).
     * @param \moodle_url $backurl
     * @param string $return
     */
    public function __construct(\stdClass $project, int $userid, \moodle_url $backurl, string $return) {
        $this->project = $project;
        $this->return = $return;
        $this->row = project_rows::export([(int)$project->id => $project], portfolio::cut(), 'mine', $backurl)[0];
        $this->modules = module_service::read((int)$project->id);
        $this->func = access_service::authorize('consult', (int)$project->id, 0, $userid)->func;
        $this->canedit = access_service::can('edit_design', (int)$project->id, 0, $userid);
    }

    /**
     * Link inside the ficha, keeping the return of the list.
     *
     * @param array $params tab, m, stage or space.
     * @return \moodle_url
     */
    public function url(array $params = []): \moodle_url {
        if (!empty($params['m']) && !isset($params['tab']) && $this->tab !== 'sum') {
            $params['tab'] = $this->tab;
        }
        $base = ['id' => (int)$this->project->id] + ($this->return !== '' ? ['return' => $this->return] : []);
        if (($params['tab'] ?? '') === 'syl') {
            return new \moodle_url('/local/crea/syllabus.php', $base);
        }
        return new \moodle_url('/local/crea/project.php', $base + array_filter($params, fn($v) => $v !== '' && $v !== null));
    }

    /**
     * Tab of the integral view kept while a module is open (PA-C03-001A: the way back keeps the tab).
     *
     * @param string $tab
     */
    public function set_tab(string $tab): void {
        $this->tab = isset(self::TABS[$tab]) && $tab !== 'syl' ? $tab : 'sum';
    }

    /**
     * The module of a key, or null.
     *
     * @param string $key
     * @return array|null
     */
    public function module(string $key): ?array {
        foreach ($this->modules as $module) {
            if ($key !== '' && $module['key'] === $key) {
                return $module;
            }
        }
        return null;
    }

    /**
     * Whether the theme uses Bootstrap 5 (Moodle 5.0+), whose behat run rejects the Bootstrap 4 classes.
     *
     * @return bool
     */
    public static function bs5(): bool {
        global $CFG;
        return (int)$CFG->branch >= 500;
    }

    /**
     * Context of local_crea/ficha: head, scope selector, tabs (only in the integral view) and the panel.
     *
     * @param string $tab One of {@see self::TABS}.
     * @param array|null $module Selected module, or null for the integral view.
     * @param string $body HTML of the panel.
     * @param \moodle_url $backurl
     * @param string $backlabel
     * @return array
     */
    public function export(string $tab, ?array $module, string $body, \moodle_url $backurl, string $backlabel): array {
        $this->set_tab($tab);
        $p = $this->project;
        $count = count($this->modules);
        $sub = array_filter([
            (string)$p->unitname,
            $this->course_hours() !== null ? get_string('ficha_hours', 'local_crea', self::hours($this->course_hours())) : '',
            get_string($count === 1 ? 'ficha_module_one' : 'ficha_modules', 'local_crea', $count),
        ]);
        $received = $p->status === 'received';
        $cards = [['url' => $this->url(['tab' => $this->tab])->out(false),
            'kicker' => get_string('ficha_scope_all_kicker', 'local_crea'), 'title' => get_string('ficha_scope_all', 'local_crea'),
            'bar' => false, 'line' => get_string('ficha_scope_all_line', 'local_crea'), 'current' => $module === null]];
        foreach ($this->modules as $m) {
            $state = $this->design_state($m);
            $cards[] = [
                'url' => $this->url(['m' => $m['key']])->out(false),
                'kicker' => get_string('ficha_module_n', 'local_crea', $m['n'])
                    . ($m['typology'] ? ' · ' . get_string('typology_' . $m['typology'], 'local_crea') : ''),
                'title' => $this->module_title($m),
                'bar' => true,
                'pct' => $this->illustrative($m),
                'line' => $this->module_hours_label($m) . ' · ' . get_string('design_state_' . $state, 'local_crea'),
                'current' => $module !== null && $module['key'] === $m['key'],
            ];
        }
        $tabs = [];
        foreach (self::TABS as $key => $icon) {
            $tabs[] = ['url' => $this->url(['tab' => $key])->out(false), 'label' => get_string('ficha_tab_' . $key, 'local_crea'),
                'icon' => self::ICONS[$icon], 'current' => $key === $tab];
        }
        return [
            'projectid' => (int)$p->id,
            'srclass' => self::bs5() ? 'visually-hidden' : 'sr-only',
            'selectclass' => self::bs5() ? 'form-select' : 'custom-select',
            'code' => $p->code,
            'title' => $p->title,
            'sub' => implode(' · ', $sub),
            'backurl' => $backurl->out(false),
            'backlabel' => $backlabel,
            'situation' => $this->row['situation'],
            'pill' => $this->row['pill'],
            'seed' => get_string('ficha_seed_none', 'local_crea'),
            'others' => $this->others(),
            'switchurl' => (new \moodle_url('/local/crea/project.php'))->out(false),
            'return' => $this->return,
            'people' => [
                ['k' => get_string('ficha_di', 'local_crea'), 'v' => $this->row['di'] ?: get_string('tobeassigned', 'local_crea')],
                ['k' => get_string('ficha_expert', 'local_crea'),
                    'v' => $this->row['expert'] ?: get_string('tobeassigned', 'local_crea')],
                ['k' => get_string('ficha_supervisor', 'local_crea'),
                    'v' => $this->row['supervisor'] ?: get_string('tobedesignated', 'local_crea')],
                ['k' => get_string($received ? 'stage_received' : 'ficha_reception', 'local_crea'),
                    'v' => $this->row['general'] ?: get_string('centre_toagree', 'local_crea')],
            ],
            'cards' => $cards,
            'integral' => $module === null,
            'tabs' => $tabs,
            'regionlabel' => $module ? get_string('ficha_module_n', 'local_crea', $module['n']) . ' · '
                . $this->module_title($module) : get_string('ficha_tab_' . $tab, 'local_crea'),
            'consult' => $this->consult_caption(),
            'notices' => $this->notices(),
            'body' => $body,
        ];
    }

    /**
     * Context of local_crea/ficha_summary (Resumen).
     *
     * @return array
     */
    public function summary(): array {
        $p = $this->project;
        $count = count($this->modules);
        $approved = count(array_filter($this->modules, fn($m) => $this->design_state($m) === 'ok'));
        $adopted = cur::adopted((int)$p->id);
        $routes = [];
        foreach ($this->modules as $m) {
            $state = $this->design_state($m);
            $routes[] = [
                'url' => $this->url(['m' => $m['key']])->out(false),
                'n' => sprintf('%02d', $m['n']),
                'title' => $this->module_title($m),
                'design' => get_string('design_state_' . $state, 'local_crea'),
                'designcls' => ['ok' => 'ok', 'rev' => 'warn', 'dev' => 'warn', 'none' => ''][$state],
                'resources' => '0 / 0',
                'publication' => get_string('ficha_pub_pending', 'local_crea'),
                // The quality of each module is recorded with C06; until then only the project situation is known.
                'quality' => $p->status === 'received' ? $this->row['situation'] : get_string('ficha_qa_pending', 'local_crea'),
            ];
        }
        $spaces = [];
        foreach (self::SPACES as $space) {
            $spaces[] = ['url' => $this->url(['tab' => 'design', 'space' => $space])->out(false),
                'title' => get_string('ficha_space_' . $space, 'local_crea'),
                'design' => get_string('design_state_none', 'local_crea'),
                'publication' => get_string('ficha_qa_pending', 'local_crea')];
        }
        return [
            'source' => $adopted ? get_string('ficha_source_version', 'local_crea', (int)$adopted->version)
                : get_string('ficha_source_none', 'local_crea'),
            'situation' => $this->row['situation'],
            'line' => get_string('ficha_sum_line', 'local_crea', (object)[
                'func' => get_string('func_' . $this->func, 'local_crea'),
                'date' => $this->row['general'] ?: get_string('centre_toagree', 'local_crea'),
            ]),
            'indicators' => [
                ['name' => get_string('ficha_tab_design', 'local_crea'), 'value' => $approved . ' / ' . $count,
                    'desc' => get_string('ficha_ind_design', 'local_crea'),
                    'url' => $this->url(['tab' => 'design'])->out(false), 'text' => false],
                ['name' => get_string('ficha_tab_prod', 'local_crea'), 'value' => '0 / 0',
                    'desc' => get_string('ficha_ind_prod', 'local_crea'),
                    'url' => $this->url(['tab' => 'prod'])->out(false), 'text' => false],
                ['name' => get_string('ficha_tab_pub', 'local_crea'), 'value' => '0 / ' . $count,
                    'desc' => get_string('ficha_ind_pub', 'local_crea'),
                    'url' => $this->url(['tab' => 'pub'])->out(false), 'text' => false],
                ['name' => get_string('ficha_tab_qa', 'local_crea'), 'value' => $this->row['situation'],
                    'desc' => get_string('ficha_ind_qa', 'local_crea'), 'url' => $this->url(['tab' => 'qa'])->out(false),
                    'text' => true],
            ],
            // Observations and restrictions arrive with the validations (S16, S17); until then there are none.
            'attention' => [],
            'hasroutes' => (bool)$routes,
            'routes' => $routes,
            'spaces' => $spaces,
            'syllabusurl' => $this->url(['tab' => 'syl'])->out(false),
        ];
    }

    /**
     * Context of local_crea/ficha_design: the four transversal spaces, read from their origin.
     *
     * @param string $space One of {@see self::SPACES}.
     * @return array
     */
    public function design(string $space): array {
        $items = [];
        foreach (self::SPACES as $key) {
            $items[] = ['url' => $this->url(['tab' => 'design', 'space' => $key])->out(false),
                'label' => get_string('ficha_space_' . $key, 'local_crea'), 'current' => $key === $space];
        }
        $modules = [];
        foreach ($this->modules as $m) {
            $moments = [];
            foreach (self::MOMENTS as $moment) {
                // Activities and their orientation arrive with the design of each moment (S12, S13).
                $moments[] = ['label' => get_string('stage_m_' . $moment, 'local_crea'), 'items' => [],
                    'url' => $this->url(['m' => $m['key'], 'stage' => $moment])->out(false)];
            }
            $modules[] = ['n' => $m['n'], 'title' => $this->module_title($m), 'moments' => $moments];
        }
        return [
            'items' => $items,
            'pres' => $space === 'pres',
            'eval' => $space === 'eval',
            'guide' => $space === 'guide',
            'gen' => $space === 'gen',
            'modules' => $modules,
            'hasmodules' => (bool)$modules,
            'ess' => '0',
            'tr' => '0',
        ];
    }

    /**
     * Context of local_crea/ficha_placeholder: Producción, Publicación and Calidad, outside the MVP.
     *
     * @param string $tab prod, pub or qa.
     * @return array
     */
    public function placeholder(string $tab): array {
        $count = count($this->modules);
        $value = ['prod' => '0 / 0', 'pub' => '0 / ' . $count, 'qa' => $this->row['situation']][$tab];
        return [
            'title' => get_string('ficha_ph_' . $tab, 'local_crea'),
            'text' => get_string('ficha_ph_' . $tab . '_text', 'local_crea'),
            'rows' => [['k' => get_string('ficha_ph_indicator', 'local_crea'),
                'v' => $value . ' · ' . get_string('ficha_ind_' . $tab, 'local_crea')]],
        ];
    }

    /**
     * Context of local_crea/ficha_module: the tools of a module and the selected one.
     *
     * @param array $m Module.
     * @param string $stage Tool of {@see self::STAGES}.
     * @return array
     */
    public function module_view(array $m, string $stage): array {
        $groups = [];
        foreach (self::STAGES as $group => $tools) {
            $items = [];
            foreach ($tools as $key => [$icon, $colour]) {
                $items[] = ['url' => $this->url(['m' => $m['key'], 'stage' => $key])->out(false),
                    'label' => get_string('stage_m_' . $key, 'local_crea'), 'icon' => self::ICONS[$icon],
                    'colour' => $colour, 'current' => $key === $stage];
            }
            $groups[] = ['label' => get_string('stage_g_' . $group, 'local_crea'), 'items' => $items];
        }
        $context = [
            'n' => $m['n'],
            'title' => $this->module_title($m),
            'groups' => $groups,
            'infourl' => $this->url(['m' => $m['key'], 'stage' => 'info'])->out(false),
            'sylurl' => $this->url(['m' => $m['key'], 'stage' => 'syl'])->out(false),
            'stage' => $stage,
        ];
        if ($stage === 'info') {
            $context['info'] = $this->info($m);
        } else if ($stage === 'syl') {
            $context['syl'] = $this->module_syllabus($m);
        } else if (in_array($stage, self::MOMENTS, true)) {
            $context['moment'] = $this->moment($m, $stage);
        } else if ($stage === 'res' || $stage === 'prod') {
            $context['resources'] = [
                'title' => get_string('ficha_m_' . $stage, 'local_crea'),
                'sub' => get_string('ficha_m_' . $stage . '_sub', 'local_crea'),
                'empty' => get_string('ficha_m_' . $stage . '_empty', 'local_crea'),
                'emptytext' => get_string('ficha_m_' . $stage . '_emptytext', 'local_crea'),
                'note' => $stage === 'prod' ? get_string('ficha_m_prod_note', 'local_crea') : '',
                'produrl' => $stage === 'prod' ? $this->url(['tab' => 'prod'])->out(false) : '',
            ];
        } else if ($stage === 'review') {
            $context['review'] = $this->review($m);
        } else {
            $context['guide'] = ['modules' => [$this->design('guide')['modules'][$m['n'] - 1]]];
        }
        return $context;
    }

    /**
     * «Información del módulo».
     *
     * @param array $m
     * @return array
     */
    private function info(array $m): array {
        $state = $this->design_state($m);
        $route = [];
        foreach (self::MOMENTS as $moment) {
            $route[] = ['label' => get_string('stage_m_' . $moment, 'local_crea'), 'hours' => '0',
                'url' => $this->url(['m' => $m['key'], 'stage' => $moment])->out(false)];
        }
        $hours = $m['hours'];
        return [
            'n' => $m['n'],
            'title' => $this->module_title($m),
            'typology' => $m['typology'] ? get_string('typology_' . $m['typology'], 'local_crea')
                : get_string('typology_none', 'local_crea'),
            'state' => get_string('design_state_' . $state, 'local_crea'),
            'statecls' => ['ok' => 'ok', 'rev' => 'warn', 'dev' => 'warn', 'none' => ''][$state],
            'statement' => $m['statement'] ?? get_string('ficha_m_nostatement', 'local_crea'),
            'hashours' => $hours !== null,
            'hours' => $hours !== null ? self::hours($hours) : '',
            'sum' => '0',
            'sumlabel' => $hours !== null ? get_string('ficha_m_missing', 'local_crea', self::hours($hours))
                : get_string('ficha_m_nohours', 'local_crea'),
            'route' => $route,
            'tiles' => [
                ['label' => get_string('ficha_m_t_units', 'local_crea'), 'value' => '0',
                    'action' => get_string('ficha_m_t_units_go', 'local_crea'),
                    'url' => $this->url(['m' => $m['key'], 'stage' => 'explore'])->out(false)],
                ['label' => get_string('ficha_m_t_res', 'local_crea'), 'value' => '0',
                    'action' => get_string('ficha_m_t_res_go', 'local_crea'),
                    'url' => $this->url(['m' => $m['key'], 'stage' => 'res'])->out(false)],
                ['label' => get_string('ficha_m_t_conf', 'local_crea'), 'value' => '0/2',
                    'action' => get_string('ficha_m_t_conf_go', 'local_crea'),
                    'url' => $this->url(['m' => $m['key'], 'stage' => 'review'])->out(false)],
                ['label' => get_string('ficha_m_t_obs', 'local_crea'), 'value' => '0',
                    'action' => get_string('ficha_m_t_obs_go', 'local_crea'),
                    'url' => $this->url(['m' => $m['key'], 'stage' => 'review'])->out(false)],
            ],
            'reviewurl' => $this->url(['m' => $m['key'], 'stage' => 'review'])->out(false),
            'guideurl' => $this->url(['m' => $m['key'], 'stage' => 'guide'])->out(false),
            'matrixurl' => $this->url(['tab' => 'design', 'space' => 'eval'])->out(false),
            'puburl' => $this->url(['tab' => 'pub'])->out(false),
            'qaurl' => $this->url(['tab' => 'qa'])->out(false),
        ];
    }

    /**
     * «Insumos de Syllabus» of a module, read from the adopted source (read only).
     *
     * @param array $m
     * @return array
     */
    private function module_syllabus(array $m): array {
        $adopted = cur::adopted((int)$this->project->id);
        $context = ['title' => $this->module_title($m), 'n' => $m['n'], 'hasmodel' => false,
            'syllabusurl' => $this->url(['tab' => 'syl'])->out(false)];
        if (!$adopted) {
            return $context;
        }
        try {
            $model = cur::model($adopted);
        } catch (rule_exception $e) {
            return $context + ['damaged' => $e->getMessage()];
        }
        $transversals = [];
        foreach ($model['transversals'] as $i => $statement) {
            $transversals[] = ['k' => get_string('ficha_m_ot', 'local_crea', sprintf('%02d', $i + 1)), 'v' => $statement];
        }
        return [
            'hasmodel' => true,
            'source' => get_string('ficha_m_source_' . $model['origin'], 'local_crea', (int)$adopted->version),
            'course' => trim($this->project->title . ' · ' . (string)$this->project->unitname, ' ·'),
            'tiles' => [
                ['k' => get_string('ficha_m_credits', 'local_crea'), 'v' => $model['credits'] !== '' ? $model['credits'] : '—'],
                ['k' => get_string('ficha_m_coursehours', 'local_crea'),
                    'v' => $model['hours'] !== '' ? $model['hours'] . ' h' : '—'],
                ['k' => get_string('ficha_m_modhours', 'local_crea'),
                    'v' => $m['hours'] !== null ? self::hours($m['hours']) . ' h' : '—'],
            ],
            'typology' => $m['typology'] ? get_string('typology_' . $m['typology'], 'local_crea')
                : get_string('typology_none', 'local_crea'),
            'statement' => $m['statement'] ?? get_string('ficha_m_nostatement', 'local_crea'),
            'transversals' => $transversals,
            'hastransversals' => (bool)$transversals,
            'themes' => array_values(array_map('strval', $m['themes'])),
            'hasthemes' => (bool)$m['themes'],
            'bibliography' => array_values($model['bibliography']),
            'hasbibliography' => (bool)$model['bibliography'],
        ] + $context;
    }

    /**
     * Explora, Comparte or Demuestra: nothing is preloaded (PA-C03-001A).
     *
     * @param array $m
     * @param string $moment
     * @return array
     */
    private function moment(array $m, string $moment): array {
        if ($this->project->status === 'programmed' || $this->project->status === 'initiative') {
            $text = get_string('ficha_m_empty_programmed', 'local_crea');
        } else if ($this->canedit) {
            $text = get_string('ficha_m_empty_own', 'local_crea');
        } else {
            $text = get_string('ficha_m_empty_other', 'local_crea', $this->row['di'] ?: get_string('tobeassigned', 'local_crea'));
        }
        return [
            'label' => get_string('stage_m_' . $moment, 'local_crea'),
            'line' => get_string('ficha_m_moment_line', 'local_crea', (object)[
                'count' => get_string($moment === 'explore' ? 'ficha_m_lessons' : 'ficha_m_activities', 'local_crea', 0),
                'hours' => '0',
            ]),
            'emptytext' => $text,
        ];
    }

    /**
     * «Validaciones» of a module, in consultation (the acts arrive in S16 and S17).
     *
     * @param array $m
     * @return array
     */
    private function review(array $m): array {
        $expert = $this->row['expert'] ?: get_string('tobeassigned', 'local_crea');
        $supervisor = $this->row['supervisor'] ?: get_string('tobedesignated', 'local_crea');
        return [
            'version' => (int)$m['version'],
            'summary' => get_string('ficha_m_review_summary', 'local_crea', $m['hours'] !== null ? self::hours($m['hours']) : '—'),
            'conf' => [
                ['label' => get_string('ficha_m_conf_disc', 'local_crea'),
                    'detail' => get_string('ficha_m_conf_disc_d', 'local_crea', $expert)],
                ['label' => get_string('ficha_m_conf_ped', 'local_crea'),
                    'detail' => get_string('ficha_m_conf_ped_d', 'local_crea', $supervisor)],
            ],
        ];
    }

    /**
     * Notices of the situation, with who decides (P4, D5).
     *
     * @return array[]
     */
    private function notices(): array {
        $p = $this->project;
        $supervisor = $this->row['supervisor'] ?: get_string('tobedesignated', 'local_crea');
        $notices = [];
        if ($p->mgmtstate === 'suspended') {
            $notices[] = ['tone' => 'warning', 'title' => get_string('ficha_n_suspended', 'local_crea'),
                'text' => get_string('ficha_n_suspended_text', 'local_crea'),
                'who' => get_string('ficha_n_decides', 'local_crea', $supervisor)];
        } else if ($p->mgmtstate === 'cancelled') {
            $notices[] = ['tone' => 'warning', 'title' => get_string('ficha_n_cancelled', 'local_crea'),
                'text' => get_string('ficha_n_cancelled_text', 'local_crea'),
                'who' => get_string('ficha_n_decides', 'local_crea', $supervisor)];
        } else if ($p->status === 'received') {
            $notices[] = ['tone' => 'info', 'title' => get_string('ficha_n_received', 'local_crea'),
                'text' => get_string('ficha_n_received_text', 'local_crea'), 'who' => ''];
        } else if ($p->status === 'programmed' || $p->status === 'initiative') {
            $notices[] = ['tone' => 'warning', 'title' => get_string('ficha_n_programmed', 'local_crea'),
                'text' => get_string('ficha_n_programmed_text', 'local_crea'),
                'who' => get_string('ficha_n_starts', 'local_crea', $this->row['di'] ?: get_string('tobeassigned', 'local_crea'))];
        }
        return $notices;
    }

    /**
     * Caption of an institutional consultation while the DI edits (RN-002).
     *
     * @return string
     */
    private function consult_caption(): string {
        $p = $this->project;
        if ($this->canedit || $p->mgmtstate !== 'active' || !in_array($p->status, self::EDITABLE, true)) {
            return '';
        }
        return get_string('ficha_consult', 'local_crea', $this->row['di'] ?: get_string('tobeassigned', 'local_crea'));
    }

    /**
     * Other projects the person may open (head «Cambiar proyecto»).
     *
     * @return array[]
     */
    private function others(): array {
        global $USER;

        $projects = portfolio::my_projects((int)$USER->id, portfolio::mine_funcs());
        foreach (array_keys(portfolio::led_scopes()) as $scopeid) {
            $projects += portfolio::scope_projects((int)$scopeid);
        }
        unset($projects[(int)$this->project->id]);
        ksort($projects);
        $out = [];
        foreach ($projects as $project) {
            $out[] = ['id' => (int)$project->id, 'label' => $project->code . ' · ' . $project->title];
        }
        return $out;
    }

    /**
     * State of the design of a module. Until a version is presented (S16) a module has no approved
     * or returned design; with no activities yet (S12) it is «Sin iniciar».
     *
     * @param array $m
     * @return string none, dev, rev or ok.
     */
    private function design_state(array $m): string {
        return 'none';
    }

    /**
     * Illustrative bar of a module: four milestones of 25 (design approved, resources accepted, built,
     * verified). In the MVP only the first can be met (S11-4). It is not a measure of effort.
     *
     * @param array $m
     * @return int
     */
    private function illustrative(array $m): int {
        return $this->design_state($m) === 'ok' ? 25 : 0;
    }

    /**
     * Name of a module, or «Módulo N» while the source gives none.
     *
     * @param array $m
     * @return string
     */
    private function module_title(array $m): string {
        return $m['title'] ?? get_string('ficha_module_n', 'local_crea', $m['n']);
    }

    /**
     * «48 horas académicas» or «Horas por definir».
     *
     * @param array $m
     * @return string
     */
    private function module_hours_label(array $m): string {
        return $m['hours'] !== null ? get_string('ficha_hours', 'local_crea', self::hours($m['hours']))
            : get_string('ficha_hours_none', 'local_crea');
    }

    /**
     * Academic hours of the course in hundredths: the programmed ones, otherwise the sum of the modules
     * when all of them have hours.
     *
     * @return int|null
     */
    private function course_hours(): ?int {
        if ($this->project->academichours !== null && (int)$this->project->academichours > 0) {
            return (int)$this->project->academichours;
        }
        if (!$this->modules || in_array(null, array_column($this->modules, 'hours'), true)) {
            return null;
        }
        return array_sum(array_column($this->modules, 'hours'));
    }

    /**
     * Hours in hundredths as the interface shows them («48», «12,5»).
     *
     * @param int $hundredths
     * @return string
     */
    public static function hours(int $hundredths): string {
        $value = format_float($hundredths / 100, 2, true, true);
        return $value;
    }
    /**
     * Page script: «Qué mide la barra» in a dialogue (P4). Without JavaScript the text is shown in the
     * page. «Cambiar proyecto» keeps its button: changing the list alone does not navigate (RF-X-006, S11-6).
     *
     * @param \moodle_page $page
     */
    public static function require_js(\moodle_page $page): void {
        $title = json_encode(get_string('ficha_barinfo_title', 'local_crea'));
        $close = json_encode(get_string('closebuttontitle'));
        $page->requires->js_amd_inline(<<<JS
require(['core/notification'], function(Notification) {
    var root = document.querySelector('[data-region="local_crea-ficha"]');
    if (!root) {
        return;
    }
    var text = root.querySelector('[data-region="local_crea-barinfo"]');
    text.hidden = true;
    root.addEventListener('click', function(e) {
        var button = e.target.closest('[data-action="local_crea-barinfo"]');
        if (!button) {
            return;
        }
        Notification.alert({$title}, text.textContent, {$close});
    });
});
JS
        );
    }
}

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
use local_crea\local\design\activity_service as act;
use local_crea\local\design\evaluation_service as evaluation;
use local_crea\local\design\transversal_service as transversal;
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

    /** @var string[] Space of «Diseño» => component validated by version (S16). */
    private const SPACE_COMPONENTS = ['pres' => 'presentation', 'eval' => 'evaluation', 'guide' => 'guide'];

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

    /** @var string[]|null Short names of the columns of the matrix, by objective UUID, read once. */
    private ?array $columns = null;

    /** @var validation_view Validations of the design (P6). */
    private validation_view $validation;

    /** @var string Observation whose history is open without JavaScript (P6). */
    private string $showobs = '';

    /** @var bool Whether the decisions of validation are the panel of the page (no second copy in the head). */
    private bool $decisionsshown = false;

    /** @var structure_view|null «Estructura del curso», built once. */
    private ?structure_view $structure = null;

    /** @var int Person who consults. */
    private int $userid;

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
        $this->userid = $userid;
        $this->return = $return;
        $this->row = project_rows::export([(int)$project->id => $project], portfolio::cut(), 'mine', $backurl)[0];
        $this->modules = module_service::read((int)$project->id);
        $this->func = access_service::authorize('consult', (int)$project->id, 0, $userid)->func;
        $this->canedit = access_service::can('edit_design', (int)$project->id, 0, $userid);
        $this->validation = new validation_view($project, $this->row, $userid);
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
     * Observation whose history opens in the page without JavaScript.
     *
     * @param string $uuid
     */
    public function set_showobs(string $uuid): void {
        $this->showobs = $uuid;
    }

    /**
     * Tab being shown.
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
            'revision' => (int)$p->revision,
            'modulekey' => $module !== null ? $module['key'] : '',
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
            'decisionsurl' => $this->url(['show' => 'decisions'])->out(false),
            // The panel «Estructura del curso» opens in the page (P6 struct_panel); its acts are modal forms there.
            'structureurl' => $this->url(['show' => 'structure'])->out(false),
            'structurebadge' => $this->structure_view()->pending_for_me(),
            'badgeclass' => self::bs5() ? 'badge bg-danger' : 'badge badge-danger',
            // In the page itself without JavaScript (show=decisions); in a dialogue with it.
            'decisions' => $this->decisionsshown ? null : $this->decisions(),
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
                'designcls' => ['ok' => 'ok', 'rev' => 'warn', 'chg' => 'warn', 'dev' => 'warn', 'none' => ''][$state],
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
                'design' => isset(self::SPACE_COMPONENTS[$space])
                    ? $this->validation->component_label(self::SPACE_COMPONENTS[$space])
                    : get_string('design_state_none', 'local_crea'),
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
            // Local blocks of the observations (P6 «Requiere atención», RN-011).
            'attention' => $this->validation->observations()->attention(fn($o) => $this->obs_url($o)),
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
     * @param bool $preview Whether the presentation is shown as the student will see it (without JavaScript).
     * @return array
     */
    public function design(string $space, bool $preview = false): array {
        $spaces = [];
        foreach (self::SPACES as $key) {
            $spaces[] = ['url' => $this->url(['tab' => 'design', 'space' => $key])->out(false),
                'label' => get_string('ficha_space_' . $key, 'local_crea'), 'current' => $key === $space];
        }
        $context = [
            'items' => $spaces,
            'pres' => $space === 'pres' && !$preview,
            'eval' => $space === 'eval',
            'guide' => $space === 'guide',
            'gen' => $space === 'gen',
            'previewonly' => $space === 'pres' && $preview,
        ];
        if ($space === 'pres') {
            $context += $this->presentation();
            $context['backurl'] = $this->url(['tab' => 'design', 'space' => 'pres'])->out(false);
        } else if ($space === 'eval') {
            $context += $this->matrix();
        } else if ($space === 'guide') {
            $context += $this->trans_guide();
        } else {
            $context += $this->general_resources();
        }
        return $context;
    }

    /**
     * «Conoce tu ruta de aprendizaje» as P5 shows it (trans_pres, RF-C03-005, HU-C03-005): five pages with
     * their own text, the third with the route read from the activities of origin, the preview as the student
     * sees it, the correspondence in the seed course and the validation of the component.
     *
     * @return array
     */
    private function presentation(): array {
        $projectid = (int)$this->project->id;
        $texts = transversal::pages($projectid);
        $route = $this->route_context(true);
        $pages = [];
        $first = true;
        foreach ($texts as $key => $text) {
            $title = get_string('pres_page_' . $key, 'local_crea');
            $pages[] = [
                'key' => $key,
                'title' => $title,
                'text' => $text,
                'pending' => $text === '',
                'anchor' => $text === '' && $first,
                'can' => $this->canedit,
                'editlabel' => get_string('pres_edit_for', 'local_crea', $title),
                'isroute' => $key === transversal::ROUTE_PAGE,
            ];
            $first = $first && $text !== '';
        }
        $resources = [];
        foreach (transversal::resources($projectid, 'presentation') as $need) {
            $resources[] = ['title' => $need->title, 'typology' => get_string('res_type_' . $need->typology, 'local_crea')];
        }
        $component = transversal::component($projectid, 'presentation');
        return [
            'pages' => $pages,
            'route' => $route,
            'hasroute' => (bool)$route,
            'previewurl' => $this->url(['tab' => 'design', 'space' => 'pres', 'preview' => 1])->out(false),
            'genurl' => $this->url(['tab' => 'design', 'space' => 'gen'])->out(false),
            'preview' => [
                'pages' => array_map(fn($p) => ['title' => $p['title'], 'text' => $p['text'], 'pending' => $p['pending'],
                    'isroute' => $p['isroute']], $pages),
                'route' => $this->route_context(false),
                'resources' => $resources,
                'hasresources' => (bool)$resources,
            ],
            'previewtitle' => get_string('pres_preview_title', 'local_crea'),
            'identity' => $component ? get_string('pres_identity', 'local_crea', substr($component->uuid, 0, 8))
                : get_string('pres_identity_none', 'local_crea'),
            'validation' => $this->component_validation('presentation'),
        ];
    }

    /**
     * The route of activities by module and moment, read from the activities of origin (titles and hours are
     * never copied). In the student preview it carries neither links nor internal data.
     *
     * @param bool $links Whether each activity leads to its origin.
     * @return array[]
     */
    private function route_context(bool $links): array {
        $out = [];
        foreach (transversal::route($this->modules) as $entry) {
            $m = $entry['module'];
            $moments = [];
            foreach (self::MOMENTS as $moment) {
                $items = [];
                foreach ($entry['moments'][self::moment_key($moment)] as $activity) {
                    $items[] = ['title' => $activity->title, 'hours' => self::hours((int)$activity->hours)]
                        + ($links ? ['url' => $this->origin_url($m['key'], $moment, $activity->uuid, 'route'),
                            'originlabel' => get_string('eval_activity_for', 'local_crea', $activity->title)] : []);
                }
                $moments[] = ['label' => get_string('stage_m_' . $moment, 'local_crea'), 'items' => $items,
                    'hasitems' => (bool)$items];
            }
            $out[] = ['title' => $this->module_title($m), 'moments' => $moments];
        }
        return $out;
    }

    /**
     * «Guía de tutorización» of the integral view as P5 shows it (trans_guide, RF-C03-006, HU-C03-006): the
     * general orientation, its only own text, and the guide consolidated from the orientations of each
     * activity, which are edited in their origin (PA-C03-006B). It is internal: the student never sees it.
     *
     * @return array
     */
    private function trans_guide(): array {
        $orientation = transversal::orientation((int)$this->project->id);
        $modules = [];
        $links = [];
        foreach (transversal::route($this->modules) as $entry) {
            $m = $entry['module'];
            $moments = [];
            foreach (self::MOMENTS as $moment) {
                $items = [];
                foreach ($entry['moments'][self::moment_key($moment)] as $activity) {
                    $text = trim((string)$activity->orientation);
                    $items[] = ['title' => $activity->title, 'orientation' => $text, 'pending' => $text === '',
                        'url' => $this->origin_url($m['key'], $moment, $activity->uuid, 'guide')];
                }
                $moments[] = ['label' => get_string('stage_m_' . $moment, 'local_crea'), 'items' => $items,
                    'hasitems' => (bool)$items];
            }
            $modules[] = ['n' => $m['n'], 'title' => $this->module_title($m), 'moments' => $moments];
            $links[] = ['label' => get_string('guide_edit_module', 'local_crea', $m['n']),
                'url' => $this->url(['m' => $m['key'], 'stage' => 'guide'])->out(false)];
        }
        return [
            'orientation' => $orientation,
            'can' => $this->canedit,
            'modules' => $modules,
            'modlinks' => $links,
            'hasmodlinks' => (bool)$links,
            'validation' => $this->component_validation('guide'),
        ];
    }

    /**
     * «Recursos generales» as P5 shows it (trans_gen, RF-C03-006): needs of the whole course with no module.
     * Each one receives its own conformities (P6, S16); authorisation, script and production are C04.
     *
     * @return array
     */
    private function general_resources(): array {
        $rows = [];
        foreach (transversal::resources((int)$this->project->id) as $need) {
            $vals = $this->validation->resource($need);
            $rows[] = [
                'id' => $need->uuid,
                'title' => $need->title,
                'line' => get_string('res_type_' . $need->typology, 'local_crea') . ' · '
                    . get_string('res_origin_' . $need->origin, 'local_crea'),
                'intention' => $need->intention,
                'placement' => get_string('res_use_' . $need->placement, 'local_crea'),
                'state' => get_string('res_status_' . $need->status, 'local_crea'),
                'vals' => $vals,
            ];
        }
        return ['can' => $this->canedit, 'resources' => $rows, 'hasresources' => (bool)$rows];
    }

    /**
     * «Validación progresiva del componente» of the presentation or the guide (P5 trans_validation): the
     * conformities stay inactive while something is missing, with what and who gives each one (PA-C03-005B);
     * the expert and the designated supervisor give them on the version (S16). The record lists the own edits
     * and the changes of the activities the component depends on, with author and date (PA-C03-006A).
     *
     * @param string $kind presentation or guide.
     * @return array
     */
    private function component_validation(string $kind): array {
        global $DB;
        $projectid = (int)$this->project->id;
        $validation = $this->validation->component(
            $kind,
            'trans_hint_missing_' . $kind,
            $this->url(['tab' => 'design', 'space' => $kind === 'presentation' ? 'pres' : 'guide']),
            $this->showobs
        );
        $numbers = [];
        foreach ($this->modules as $m) {
            $numbers[$m['key']] = $m['n'];
        }
        // One more than the page tells whether older changes exist (S15-9).
        $acts = transversal::changes($projectid, $kind, transversal::LOG_PAGE + 1);
        $more = count($acts) > transversal::LOG_PAGE;
        $acts = array_slice($acts, 0, transversal::LOG_PAGE);
        $uuids = array_unique(array_filter(array_map(fn($a) => (string)($a->data['uuid'] ?? ''), $acts)));
        $activities = [];
        if ($uuids) {
            foreach ($DB->get_records_list('local_crea_activity', 'uuid', $uuids, '', 'uuid, title, moment') as $row) {
                $activities[$row->uuid] = $row;
            }
        }
        $users = [];
        $log = [];
        foreach ($acts as $act) {
            $data = $act->data;
            if ($act->change === 'own') {
                $page = $kind === 'presentation' ? get_string('pres_page_' . $data['key'], 'local_crea') : '';
                $key = $kind === 'presentation' ? ($data['before'] === '' ? 'pres_log_completed' : 'pres_log_edited')
                    : 'guide_log_edited';
                $what = get_string($key, 'local_crea', $page);
            } else {
                $activity = $activities[(string)($data['uuid'] ?? '')] ?? null;
                $after = (array)($data['after'] ?? []);
                $moment = (string)($data['moment'] ?? ($activity->moment ?? 'explore'));
                $what = get_string($act->change === 'route' ? 'pres_log_route' : 'guide_log_orientation', 'local_crea', (object)[
                    'n' => $numbers[$data['module'] ?? ''] ?? '?',
                    'moment' => get_string('stage_m_' . ($moment === 'demonstrate' ? 'show' : $moment), 'local_crea'),
                    'title' => (string)($data['title'] ?? ($after['title'] ?? ($activity->title ?? ''))),
                ]);
            }
            $user = $users[(int)$act->userid] ??= \core_user::get_user((int)$act->userid);
            $log[] = ['what' => $what, 'by' => $user ? fullname($user) : '',
                'at' => userdate((int)$act->timecreated, get_string('strftimedatetimeshort', 'langconfig'))];
        }
        return $validation + ['log' => $log, 'haslog' => (bool)$log, 'nlog' => count($log),
            'more' => $more ? get_string('eval_log_more', 'local_crea', count($log)) : ''];
    }

    /**
     * «Sistema evaluativo» as P5 shows it (trans_eval, RF-C03-004, HU-C03-004): one row per activity of
     * Comparte and Demuestra, one column per essential objective of each module and per transversal objective,
     * read from the activities of origin and recomputed on every reading. «Contribuciones» opens the activity's
     * contributions (only the DI), «Actividad» leads to the origin. The differences are listed and never
     * corrected; while there is one, the conformities of the component stay blocked (PA-C03-004B).
     *
     * @return array
     */
    private function matrix(): array {
        $state = evaluation::state((int)$this->project->id);
        $cols = [];
        foreach ($state['objectives'] as $objective) {
            $cols[] = ['key' => self::column_key($objective), 'title' => $objective['retired']
                ? get_string('eval_col_retired', 'local_crea', $objective['statement']) : $objective['statement']];
        }
        $rows = [];
        foreach ($state['rows'] as $row) {
            $activity = $row['activity'];
            $moment = $row['moment'] === 'demonstrate' ? 'show' : $row['moment'];
            $cells = [];
            foreach ($state['objectives'] as $objective) {
                $value = $row['weights'][$objective['uuid']] ?? 0;
                $cells[] = ['v' => evaluation::points($value), 'zero' => !$value];
            }
            $rows[] = [
                'title' => $activity->title,
                'line' => get_string('eval_row_line', 'local_crea', (object)['n' => $row['n'],
                    'moment' => get_string('stage_m_' . $moment, 'local_crea'),
                    'evaluative' => $this->label('design_evaluative_', (string)$activity->evaluative)]),
                'cells' => $cells,
                'total' => evaluation::points($row['total']),
                'can' => $this->canedit,
                'module' => $row['module'],
                'activity' => $activity->uuid,
                'url' => $this->origin_url($row['module'], $moment, $activity->uuid, 'matrix'),
                'contriblabel' => get_string('eval_contrib_for', 'local_crea', $activity->title),
                'originlabel' => get_string('eval_activity_for', 'local_crea', $activity->title),
            ];
        }
        $diffs = array_map([evaluation::class, 'explain'], $state['diffs']);
        $essok = $state['ess'] === evaluation::ESSENTIAL;
        $trok = $state['tr'] === evaluation::TRANSVERSAL;
        return [
            'cols' => $cols,
            'rows' => $rows,
            'hasrows' => (bool)$rows,
            'sums' => array_map(fn($v) => ['v' => evaluation::points($v)], array_values($state['sums'])),
            'total' => evaluation::points($state['total']),
            'ess' => evaluation::points($state['ess']),
            'tr' => evaluation::points($state['tr']),
            'esscls' => $essok ? 'ok' : 'warn',
            'trcls' => $trok ? 'ok' : 'warn',
            'okcls' => $state['ok'] ? 'ok' : 'warn',
            'oklabel' => get_string($state['ok'] ? 'eval_consistent' : 'eval_pending', 'local_crea'),
            'diffs' => $diffs,
            'hasdiffs' => (bool)$diffs,
            'validation' => $this->eval_validation(),
            'srclass' => self::bs5() ? 'visually-hidden' : 'sr-only',
        ];
    }

    /**
     * «Validación progresiva del componente» of the assessment system (P5 trans_validation): the disciplinary
     * and pedagogical conformities stay inactive while the matrix is not consistent, with the reason and who
     * gives each one (PA-C03-004B); the conformities are given on the version (S16); the record of
     * the component lists the evaluative changes with author and date (PA-C03-004A).
     *
     * @return array vals, prev, log, haslog.
     */
    private function eval_validation(): array {
        global $DB;
        $validation = $this->validation->component(
            'evaluation',
            'eval_hint_missing',
            $this->url(['tab' => 'design', 'space' => 'eval']),
            $this->showobs
        );
        $columns = [];
        foreach (evaluation::objectives((int)$this->project->id) as $objective) {
            $columns[$objective['uuid']] = self::column_key($objective);
        }
        $numbers = [];
        foreach ($this->modules as $m) {
            $numbers[$m['key']] = $m['n'];
        }
        $log = [];
        $acts = evaluation::changes((int)$this->project->id, evaluation::LOG_PAGE + 1);
        $more = count($acts) > evaluation::LOG_PAGE;
        $users = [];
        foreach (array_slice($acts, 0, evaluation::LOG_PAGE) as $act) {
            $data = $act->data;
            $before = (array)($data['contributionsbefore'] ?? []);
            $after = (array)$data['contributionsafter'];
            $changes = [];
            foreach (array_unique(array_merge(array_keys($before), array_keys($after))) as $uuid) {
                $old = (int)($before[$uuid] ?? 0);
                $new = (int)($after[$uuid] ?? 0);
                if ($old !== $new) {
                    $changes[] = ($columns[$uuid] ?? get_string('eval_col_gone', 'local_crea')) . ' '
                        . evaluation::points($old) . ' → ' . evaluation::points($new);
                }
            }
            // The title the activity had in the act; older acts without it read the current one.
            $title = isset($data['title']) ? (string)$data['title']
                : $DB->get_field('local_crea_activity', 'title', ['uuid' => (string)($data['uuid'] ?? '')]);
            $moment = ($data['moment'] ?? '') === 'demonstrate' ? 'show' : (string)($data['moment'] ?? 'share');
            $user = $users[(int)$act->userid] ??= \core_user::get_user((int)$act->userid);
            $log[] = [
                'what' => get_string('eval_log_change', 'local_crea', (object)[
                    'n' => $numbers[$data['module'] ?? ''] ?? '?',
                    'moment' => get_string('stage_m_' . $moment, 'local_crea'),
                    'title' => $title !== false ? $title : '',
                    'changes' => implode(', ', $changes),
                    'version' => (int)$act->objectversion,
                ]),
                'by' => $user ? fullname($user) : '',
                'at' => userdate((int)$act->timecreated, get_string('strftimedatetimeshort', 'langconfig')),
            ];
        }
        return $validation + ['log' => $log, 'haslog' => (bool)$log, 'nlog' => count($log),
            'more' => $more ? get_string('eval_log_more', 'local_crea', count($log)) : ''];
    }

    /**
     * Address of an activity of origin from a consolidated view: the activity opens with the section
     * where the data read there is edited, and says so (P4 «Ir al origen»).
     *
     * @param string $module UUID of the module.
     * @param string $moment explore, share or show.
     * @param string $activity UUID of the activity.
     * @param string $from matrix, guide or route.
     * @return string
     */
    private function origin_url(string $module, string $moment, string $activity, string $from): string {
        return $this->url(['m' => $module, 'stage' => $moment, 'open' => $activity,
            'sub' => ['matrix' => 'int', 'guide' => 'ori'][$from] ?? '', 'from' => $from])->out(false)
            . '#local-crea-u-' . $activity;
    }

    /**
     * Link to the object of an observation: the review of its module or the space of its component.
     *
     * @param \stdClass $o
     * @return string
     */
    private function obs_url(\stdClass $o): string {
        if ($o->objecttype === 'component') {
            global $DB;
            $kind = (string)$DB->get_field('local_crea_component', 'kind', ['id' => $o->objectid]);
            $space = array_search($kind, self::SPACE_COMPONENTS, true) ?: 'pres';
            return $this->url(['tab' => 'design', 'space' => $space])->out(false) . '#local-crea-o-' . $o->uuid;
        }
        $m = $this->validation->observations()->module((int)$o->objectid);
        return $m ? $this->url(['m' => $m['key'], 'stage' => 'review'])->out(false) . '#local-crea-o-' . $o->uuid
            : $this->url(['tab' => 'qa'])->out(false);
    }

    /**
     * Context of local_crea/ficha_quality: the consolidated observations of the design (P6 obs_table).
     *
     * @return array
     */
    public function quality(): array {
        global $DB;
        $objects = $DB->get_records(
            'local_crea_observation',
            ['projectid' => $this->project->id],
            '',
            'uuid, objecttype, objectid'
        );
        $rows = $this->validation->observations()->rows($this->url(['tab' => 'qa']));
        foreach ($rows as $i => $row) {
            $rows[$i]['openurl'] = isset($objects[$row['uuid']]) ? $this->obs_url($objects[$row['uuid']]) : '';
        }
        $n = count($rows);
        return ['obs' => $rows, 'hasobs' => (bool)$rows,
            'count' => get_string($n === 1 ? 'qa_count1' : 'qa_count', 'local_crea', $n)];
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
     * @param array $focus After saving or from a consolidated view: open (activity UUID), sub (int, ori, pag, cri),
     *                     hl (page UUID) and from (matrix or guide).
     * @return array
     */
    public function module_view(array $m, string $stage, array $focus = []): array {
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
            $context['moment'] = $this->moment($m, $stage, $focus);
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
            $context['review'] = $this->review($m, (string)($focus['show'] ?? ''), (string)($focus['obs'] ?? ''));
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
        $hours = $m['hours'];
        $hours = $hours !== null && $hours > 0 ? $hours : null;
        $byroute = $m['id'] ? act::route((int)$m['id']) : array_fill_keys(act::MOMENTS, 0);
        $sum = array_sum($byroute);
        $route = [];
        foreach (self::MOMENTS as $moment) {
            $value = $byroute[self::moment_key($moment)];
            $route[] = ['label' => get_string('stage_m_' . $moment, 'local_crea'), 'hours' => self::hours($value),
                'width' => $hours ? min(100, (int)round($value * 100 / $hours)) : 0, 'colour' => $moment,
                'url' => $this->url(['m' => $m['key'], 'stage' => $moment])->out(false)];
        }
        if ($hours === null) {
            [$sumlabel, $sumcls] = [get_string('ficha_m_nohours', 'local_crea'), 'warn'];
        } else if ($sum === $hours) {
            [$sumlabel, $sumcls] = [get_string('ficha_m_complete', 'local_crea'), 'ok'];
        } else if ($sum < $hours) {
            [$sumlabel, $sumcls] = [get_string('ficha_m_missing', 'local_crea', self::hours($hours - $sum)), 'warn'];
        } else {
            [$sumlabel, $sumcls] = [get_string('ficha_m_exceeds', 'local_crea', self::hours($sum - $hours)), 'bad'];
        }
        $fixed = $m['id'] && act::fixed((int)$m['id']);
        return [
            'n' => $m['n'],
            'key' => $m['key'],
            'title' => $this->module_title($m),
            'typology' => $m['typology'] ? get_string('typology_' . $m['typology'], 'local_crea')
                : get_string('typology_none', 'local_crea'),
            'state' => get_string('design_state_' . $state, 'local_crea'),
            'statecls' => ['ok' => 'ok', 'rev' => 'warn', 'chg' => 'warn', 'dev' => 'warn', 'none' => ''][$state],
            'statement' => $m['statement'] ?? get_string('ficha_m_nostatement', 'local_crea'),
            'hashours' => $hours !== null,
            'hours' => $hours !== null ? self::hours($hours) : '',
            'fixed' => $fixed,
            // The DI fixes the proposal (D2) until a version is presented; then it is a change of structure (S18).
            'canfix' => $this->canedit && $m['id'] && (int)$m['version'] === 0,
            'sum' => self::hours($sum),
            'sumlabel' => $sumlabel,
            'sumcls' => $sumcls,
            'route' => $route,
            'tiles' => [
                ['label' => get_string('ficha_m_t_units', 'local_crea'),
                    'value' => (string)($m['id'] ? act::count((int)$m['id']) : 0),
                    'action' => get_string('ficha_m_t_units_go', 'local_crea'),
                    'url' => $this->url(['m' => $m['key'], 'stage' => 'explore'])->out(false)],
                ['label' => get_string('ficha_m_t_res', 'local_crea'), 'value' => '0',
                    'action' => get_string('ficha_m_t_res_go', 'local_crea'),
                    'url' => $this->url(['m' => $m['key'], 'stage' => 'res'])->out(false)],
                ['label' => get_string('ficha_m_t_conf', 'local_crea'),
                    'value' => count($this->validation->module_state($m)['conf'] ?? []) . '/2',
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
     * Explora, Comparte or Demuestra, read from the activities of the module; nothing is preloaded
     * (PA-C03-001A). Lessons start collapsed except the one just saved (RF-C03-002, PA-C03-002A).
     *
     * @param array $m
     * @param string $moment explore, share or show.
     * @param array $focus open, sub, hl and from (see module_view).
     * @return array
     */
    private function moment(array $m, string $moment, array $focus = []): array {
        $lesson = $moment === 'explore';
        $can = $this->canedit && $m['id'];
        $list = $m['id'] ? act::activities((int)$m['id'], self::moment_key($moment)) : [];
        if ($this->project->status === 'programmed' || $this->project->status === 'initiative') {
            $text = get_string('ficha_m_empty_programmed', 'local_crea');
        } else if ($can) {
            $text = get_string($lesson ? 'ficha_m_empty_own_explore' : 'ficha_m_empty_own', 'local_crea');
        } else if ($this->canedit) {
            $text = ' ' . get_string('ficha_why_proposal', 'local_crea') . '.';
        } else {
            $text = get_string('ficha_m_empty_other', 'local_crea', $this->row['di'] ?: get_string('tobeassigned', 'local_crea'));
        }
        $units = [];
        $total = 0;
        foreach ($list as $j => $activity) {
            $total += (int)$activity->hours;
            $pages = [];
            foreach ($lesson ? act::pages((int)$activity->id) : [] as $k => $page) {
                $pages[] = ['uuid' => $page->uuid, 'activity' => $activity->uuid, 'nn' => sprintf('%02d', $k + 1),
                    'title' => $page->title,
                    'intention' => $page->intention, 'hl' => ($focus['hl'] ?? '') === $page->uuid,
                    'theme' => $page->theme !== null ? $page->theme : get_string('design_notheme', 'local_crea')];
            }
            $open = ($focus['open'] ?? '') === $activity->uuid;
            $sub = $open ? (string)($focus['sub'] ?? '') : '';
            $kind = $lesson ? '' : $this->label('design_modkind_', (string)$activity->modkind);
            // The contributions shown are those of the activity of origin, by objective (P5 wLabel, RN-016).
            $weight = $lesson ? '' : $this->contrib_label(act::contributions((int)$activity->id));
            $units[] = [
                'uuid' => $activity->uuid,
                'nn' => sprintf('%02d', $j + 1),
                'title' => $activity->title,
                'meta' => $lesson ? get_string('ficha_u_meta', 'local_crea', (object)['hours' => self::hours((int)$activity->hours),
                    'pages' => count($pages)]) : get_string('ficha_u_meta_act', 'local_crea', (object)[
                    'kind' => \core_text::strtoupper($kind), 'hours' => self::hours((int)$activity->hours)]),
                'kind' => $kind,
                'modality' => $activity->modality !== null ? $this->label('design_modality_', (string)$activity->modality)
                    : get_string('design_undefined', 'local_crea'),
                'evaluative' => $this->label('design_evaluative_', (string)$activity->evaluative),
                'weight' => $weight,
                'criteria' => $moment === 'show' ? ($activity->criteria !== null && $activity->criteria !== ''
                    ? $activity->criteria : get_string('design_criteria_pending', 'local_crea')) : '',
                'subcri' => $sub === 'cri',
                'moment' => $moment,
                'intention' => $activity->intention,
                'orientation' => $activity->orientation !== null && $activity->orientation !== '' ? $activity->orientation
                    : get_string('ficha_u_noorient', 'local_crea'),
                'lesson' => $lesson,
                'open' => $open,
                'subint' => $open && ($sub === '' || $sub === 'int'),
                'subori' => $sub === 'ori',
                'subpag' => $sub === 'pag',
                'pages' => $pages,
                'haspages' => (bool)$pages,
                'npages' => count($pages),
                'can' => $can,
            ];
        }
        $origin = (string)($focus['from'] ?? '');
        return [
            'origin' => in_array($origin, ['matrix', 'guide', 'route'], true) && ($focus['open'] ?? '') !== ''
                ? get_string('design_origin_' . $origin, 'local_crea') : '',
            'moment' => $moment,
            'matrixurl' => $this->url(['tab' => 'design', 'space' => 'eval'])->out(false),
            'label' => get_string('stage_m_' . $moment, 'local_crea'),
            'line' => get_string('ficha_m_moment_line', 'local_crea', (object)[
                'count' => get_string($lesson ? 'ficha_m_lessons' : 'ficha_m_activities', 'local_crea', count($list)),
                'hours' => self::hours($total),
            ]),
            'lesson' => $lesson,
            'can' => $can,
            'why' => $can ? '' : ($this->canedit ? get_string('ficha_why_proposal', 'local_crea') : $this->why_not()),
            'selectclass' => self::bs5() ? 'form-select' : 'custom-select',
            'units' => $units,
            'hasunits' => (bool)$units,
            'emptytext' => $text,
        ];
    }

    /**
     * Short name of a column of the matrix: «OE 1» or «OT 1» (P5).
     *
     * @param array $objective See {@see evaluation::objectives()}.
     * @return string
     */
    private static function column_key(array $objective): string {
        return get_string($objective['essential'] ? 'eval_col_ess' : 'eval_col_tr', 'local_crea', $objective['n']);
    }

    /**
     * Contributions of an activity as P5 writes them in the activity: «OE 1: 25 · OT 1: 5», empty without any.
     *
     * @param int[] $weights Objective UUID => hundredths.
     * @return string
     */
    private function contrib_label(array $weights): string {
        if (!$weights) {
            return '';
        }
        if ($this->columns === null) {
            $this->columns = [];
            foreach (evaluation::objectives((int)$this->project->id) as $objective) {
                $this->columns[$objective['uuid']] = self::column_key($objective);
            }
        }
        $parts = [];
        foreach ($this->columns as $uuid => $key) {
            if (!empty($weights[$uuid])) {
                $parts[] = $key . ': ' . self::percent($weights[$uuid]);
            }
        }
        if (array_diff_key($weights, $this->columns)) {
            $parts[] = get_string('eval_col_gone', 'local_crea');
        }
        return implode(' · ', $parts);
    }

    /**
     * Label of a value of a list of the design, or «Sin definir» for a value it does not know.
     *
     * @param string $prefix Language key prefix.
     * @param string $value
     * @return string
     */
    private function label(string $prefix, string $value): string {
        $manager = get_string_manager();
        return $value !== '' && $manager->string_exists($prefix . $value, 'local_crea')
            ? get_string($prefix . $value, 'local_crea') : get_string('design_undefined', 'local_crea');
    }

    /**
     * A percentage stored in hundredths, as P4 writes it: «26,67» or «40».
     *
     * @param int $hundredths
     * @return string
     */
    public static function percent(int $hundredths): string {
        return format_float($hundredths / 100, 2, true, true);
    }

    /**
     * Why the person does not edit the design here (P4): who edits it, or the situation that stops it.
     *
     * @return string
     */
    private function why_not(): string {
        $p = $this->project;
        if ($p->status === 'programmed' || $p->status === 'initiative') {
            return get_string('ficha_why_programmed', 'local_crea');
        }
        if ($p->mgmtstate === 'suspended') {
            return get_string('ficha_why_suspended', 'local_crea');
        }
        if ($p->mgmtstate === 'cancelled' || $p->status === 'received') {
            return get_string('ficha_why_closed', 'local_crea');
        }
        return get_string('ficha_why_di', 'local_crea', $this->row['di'] ?: get_string('tobeassigned', 'local_crea'));
    }

    /**
     * Moment of the data model for a tool of the ficha (the ficha calls Demuestra «show», T1 «demonstrate»).
     *
     * @param string $moment explore, share or show.
     * @return string
     */
    private static function moment_key(string $moment): string {
        return $moment === 'show' ? 'demonstrate' : $moment;
    }

    /**
     * «Decisiones de validación» of the project (P6 decisions).
     *
     * @param bool $panel Whether they are the panel of the page.
     * @return array
     */
    public function decisions(bool $panel = false): array {
        $this->decisionsshown = $this->decisionsshown || $panel;
        return $this->validation->decisions($this->modules);
    }

    /**
     * «Validaciones y observaciones» of a module (P6 module_review, RF-C03-007).
     *
     * @param array $m
     * @param string $show Region shown without JavaScript: consist, versions or obs.
     * @param string $obs UUID of the observation whose history is shown without JavaScript.
     * @return array
     */
    private function review(array $m, string $show, string $obs = ''): array {
        return $this->validation->module_review(
            $m,
            $this->module_title($m),
            $this->url(['m' => $m['key'], 'stage' => 'review']),
            $show,
            $obs
        );
    }

    /**
     * «Estructura del curso» of the project (P6), built once.
     *
     * @return structure_view
     */
    public function structure_view(): structure_view {
        if ($this->structure === null) {
            $this->structure = new structure_view($this->project, $this->row, $this->validation, $this->userid);
        }
        return $this->structure;
    }

    /**
     * Context of local_crea/structure_panel (P6 struct_panel).
     *
     * @return array
     */
    public function structure(): array {
        return $this->structure_view()->panel($this->modules, $this->url(['show' => 'structurehist']));
    }

    /**
     * Context of local_crea/structure_history (P6 struct_hist).
     *
     * @return array
     */
    public function structure_history(): array {
        return $this->structure_view()->history($this->url(['show' => 'structure']));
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
        // General impediment after a change of structure, until the DI checks the associations (P6 impBlock).
        $impediment = $this->structure_view()->impediment();
        if ($impediment) {
            $notices[] = $impediment;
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
     * State of the design of a module (P6 MED), read from its versions (S16): «Sin iniciar», «En diseño»,
     * «Diseño en revisión», «Requiere revisión» after a change, or «Diseño aprobado».
     *
     * @param array $m
     * @return string none, dev, rev, chg or ok.
     */
    private function design_state(array $m): string {
        return $this->validation->design_state($m);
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
     * Page script: «Qué mide la barra» in a dialogue (P4); in a module, the design forms in modals
     * (core_form/modalform), lessons and activities of Comparte and Demuestra included, and the units
     * collapsed with «Expandir todo» and «Ir a lección» (RF-C03-002, RF-C03-003). Without JavaScript the
     * text of the bar and every unit stay visible. «Cambiar proyecto»
     * keeps its button: changing the list alone does not navigate (RF-X-006, S11-6).
     *
     * @param \moodle_page $page
     */
    public static function require_js(\moodle_page $page): void {
        $str = [];
        foreach (
            ['ficha_barinfo_title' => 'local_crea', 'closebuttontitle' => 'moodle', 'design_expand' => 'local_crea',
                'design_collapse' => 'local_crea', 'design_expandall' => 'local_crea', 'design_collapseall' => 'local_crea',
                'design_module_button' => 'local_crea', 'design_lesson_new' => 'local_crea', 'design_lesson_edit' => 'local_crea',
                'design_orientation_modal' => 'local_crea', 'design_page_new' => 'local_crea', 'design_page_edit' => 'local_crea',
                'design_activity_new' => 'local_crea', 'design_save' => 'local_crea',
                'eval_contrib' => 'local_crea', 'guide_general_modal' => 'local_crea', 'res_modal' => 'local_crea',
                'res_add_button' => 'local_crea', 'val_present_title' => 'local_crea', 'val_present_button' => 'local_crea',
                'val_decide_save' => 'local_crea', 'val_conf_save' => 'local_crea',
                'obs_new_title' => 'local_crea', 'struct_propose' => 'local_crea', 'struct_decide_title' => 'local_crea',
                'struct_apply' => 'local_crea', 'struct_check_title' => 'local_crea', 'struct_send' => 'local_crea',
                'struct_decide_save' => 'local_crea', 'struct_apply_save' => 'local_crea',
                'struct_check_save' => 'local_crea'] as $key => $component
        ) {
            $str[$key] = get_string($key, $component);
        }
        $str = json_encode($str, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
        $guard = page::guard_js();
        $page->requires->js_amd_inline(<<<JS
require(['core/notification', 'core_form/modalform', 'core/toast', 'core/modal'], function(Notification, ModalForm, Toast, Modal) {
{$guard}    var S = {$str};
    var root = document.querySelector('[data-region="local_crea-ficha"]');
    if (!root) {
        return;
    }
    var text = root.querySelector('[data-region="local_crea-barinfo"]');
    if (text) {
        text.hidden = true;
    }
    var units = Array.prototype.slice.call(root.querySelectorAll('[data-unit]'));
    var all = root.querySelector('[data-action="local_crea-toggleall"]');
    var setOpen = function(unit, open) {
        var body = unit.querySelector('.local-crea-ubody');
        var button = unit.querySelector('[data-action="local_crea-toggle"]');
        body.hidden = !open;
        unit.classList.toggle('open', open);
        button.setAttribute('aria-expanded', open ? 'true' : 'false');
        button.textContent = open ? S.design_collapse : S.design_expand;
    };
    var syncAll = function() {
        if (all) {
            all.textContent = units.every(function(u) {
                return u.classList.contains('open');
            }) ? S.design_collapseall : S.design_expandall;
        }
    };
    // Lessons start collapsed, except the one just saved (RF-C03-002, PA-C03-002A).
    units.forEach(function(unit) {
        unit.querySelector('[data-action="local_crea-toggle"]').hidden = false;
        setOpen(unit, unit.dataset.open === '1');
    });
    if (all) {
        all.hidden = false;
        syncAll();
    }
    var saved = root.querySelector('[data-unit][data-open="1"]');
    if (saved) {
        saved.scrollIntoView({block: 'start'});
    }
    var forms = {
        'local_crea-module': ['module_form', 'design_module_button', 'design_module_button'],
        'local_crea-lesson': ['lesson_form', 'design_lesson_new', 'design_lesson_edit'],
        'local_crea-orient': ['orientation_form', 'design_orientation_modal', 'design_orientation_modal'],
        'local_crea-page': ['page_form', 'design_page_new', 'design_page_edit'],
        'local_crea-activity': ['activity_form', 'design_activity_new', 'design_lesson_edit'],
        'local_crea-contrib': ['contributions_form', 'eval_contrib', 'eval_contrib'],
        'local_crea-pres': ['presentation_form', '', ''],
        'local_crea-gori': ['guide_form', 'guide_general_modal', 'guide_general_modal'],
        'local_crea-need': ['need_form', 'res_modal', 'res_modal'],
        'local_crea-present': ['present_form', 'val_present_title', 'val_present_title'],
        'local_crea-decide': ['decide_form', 'val_decide_save', 'val_decide_save'],
        'local_crea-conf': ['conformity_form', 'val_conf_save', 'val_conf_save'],
        'local_crea-obsnew': ['observation_form', 'obs_new_title', 'obs_new_title'],
        'local_crea-obsact': ['observation_act_form', 'obs_new_title', 'obs_new_title'],
        'local_crea-structure': ['structure_form', 'struct_propose', 'struct_propose'],
        'local_crea-sdecide': ['structure_decide_form', 'struct_decide_title', 'struct_decide_title'],
        'local_crea-sapply': ['structure_apply_form', 'struct_apply', 'struct_apply'],
        'local_crea-scheck': ['structure_check_form', 'struct_check_title', 'struct_check_title']
    };
    var saves = {'local_crea-need': 'res_add_button', 'local_crea-present': 'val_present_button',
        'local_crea-decide': 'val_decide_save', 'local_crea-conf': 'val_conf_save', 'local_crea-obsnew': 'obs_new_title',
        'local_crea-structure': 'struct_send', 'local_crea-sdecide': 'struct_decide_save', 'local_crea-sapply': 'struct_apply_save',
        'local_crea-scheck': 'struct_check_save'};
    var escape = function(value) {
        return value.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    };
    var openForm = function(button) {
        var spec = forms[button.dataset.action];
        var isunit = button.dataset.action === 'local_crea-lesson' || button.dataset.action === 'local_crea-activity';
        var editing = !!(button.dataset.activity && isunit) || !!button.dataset.page;
        var title = button.dataset.title ? escape(button.dataset.title) : S[editing ? spec[2] : spec[1]];
        if (button.dataset.action === 'local_crea-contrib') {
            // The title of the activity is user text: escaped, because the modal title is HTML.
            title += ' · ' + escape(button.closest('tr').querySelector('b').textContent);
        }
        var form = new ModalForm({
            formClass: 'local_crea\\\\form\\\\' + spec[0],
            args: {projectid: root.dataset.projectid, revision: root.dataset.revision,
                module: button.dataset.module || root.dataset.module,
                activity: button.dataset.activity || '', page: button.dataset.page || '', moment: button.dataset.moment || '',
                role: button.dataset.role || '', version: button.dataset.version || '', kind: button.dataset.kind || '',
                need: button.dataset.need || '', target: button.dataset.target || '', obs: button.dataset.obs || '',
                act: button.dataset.act || '', request: button.dataset.request || ''},
            modalConfig: {title: title, large: true},
            saveButtonText: button.dataset.save || S[saves[button.dataset.action] || 'design_save'],
            returnFocus: button
        });
        localCreaGuard(form);
        form.addEventListener(form.events.FORM_SUBMITTED, function(ev) {
            Toast.add(ev.detail.message);
            var before = window.location.href.split('#')[0];
            window.location.href = ev.detail.url;
            // Coming back to the same page with only another anchor does not load it again.
            if (ev.detail.url.split('#')[0] === before) {
                window.location.reload();
            }
        });
        form.show();
    };
    root.addEventListener('click', function(e) {
        var button = e.target.closest('[data-action]');
        if (!button) {
            return;
        }
        var action = button.dataset.action;
        if (action === 'local_crea-barinfo' && text) {
            Notification.alert(S.ficha_barinfo_title, text.textContent, S.closebuttontitle);
        } else if (action === 'local_crea-toggle') {
            setOpen(button.closest('[data-unit]'), button.getAttribute('aria-expanded') !== 'true');
            syncAll();
        } else if (action === 'local_crea-toggleall') {
            var open = !units.every(function(u) {
                return u.classList.contains('open');
            });
            units.forEach(function(u) {
                setOpen(u, open);
            });
            syncAll();
            button.focus();
        } else if (forms[action]) {
            e.preventDefault();
            openForm(button);
        } else if (action === 'local_crea-region') {
            // Consistency, versions and decisions in a dialogue (P6); without JavaScript the link opens them in the page.
            var shown = root.querySelector('section[data-region="' + button.dataset.target + '"]');
            if (shown) {
                e.preventDefault();
                // A copy with its own ids, so that the dialogue does not repeat the ids of the hidden region.
                var copy = shown.cloneNode(true);
                copy.querySelectorAll('[id]').forEach(function(node) {
                    node.id += '-dlg';
                });
                ['aria-labelledby', 'aria-describedby', 'for'].forEach(function(attr) {
                    copy.querySelectorAll('[' + attr + ']').forEach(function(node) {
                        node.setAttribute(attr, node.getAttribute(attr).split(' ').map(function(ref) {
                            return ref ? ref + '-dlg' : ref;
                        }).join(' '));
                    });
                });
                Modal.create({title: escape(shown.dataset.title), body: copy.innerHTML, large: true, show: true,
                    removeOnClose: true, returnElement: button});
            }
        } else if (action === 'local_crea-preview') {
            // The student view in a dialogue (P5 preview_pres); without JavaScript the link opens it as a page.
            var region = root.querySelector('[data-region="local_crea-preview"]');
            if (region) {
                e.preventDefault();
                Modal.create({title: escape(region.dataset.title), body: region.innerHTML, large: true, show: true,
                    removeOnClose: true, returnElement: button});
            }
        }
    });
    var jump = root.querySelector('[data-action="local_crea-jump"]');
    if (jump) {
        jump.addEventListener('change', function() {
            var unit = jump.value ? root.querySelector('[data-unit="' + jump.value + '"]') : null;
            if (unit) {
                setOpen(unit, true);
                syncAll();
                unit.scrollIntoView({block: 'start'});
                unit.querySelector('[data-action="local_crea-toggle"]').focus();
            }
        });
    }
});
JS
        );
    }
}

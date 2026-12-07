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
use local_crea\local\project\portfolio;
use local_crea\local\project\project_service;

/**
 * Centro de dirección, view Proyectos (P1, UI-C01-001): four indicators with origin, calculation and
 * cut, tabs, filters and the projects table of one scope.
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class centre implements \renderable, \templatable {
    /** @var string[] Tabs of the Centro. */
    public const TABS = ['projects', 'commitments', 'assignments'];

    /** @var \stdClass Scope shown. */
    private \stdClass $scope;
    /** @var \stdClass[] Scopes the user leads. */
    private array $scopes;
    /** @var array Clean filters. */
    private array $filters;
    /** @var string Tab shown. */
    private string $tab;
    /** @var \stdClass Cut of the indicators. */
    private \stdClass $cut;

    /**
     * Constructor.
     *
     * @param \stdClass $scope Scope led by the current user.
     * @param \stdClass[] $scopes Every scope the user leads.
     * @param array $filters Clean filters.
     * @param string $tab
     * @param \stdClass $cut
     */
    public function __construct(\stdClass $scope, array $scopes, array $filters, string $tab, \stdClass $cut) {
        $this->scope = $scope;
        $this->scopes = $scopes;
        $this->filters = $filters;
        $this->tab = $tab;
        $this->cut = $cut;
    }

    /**
     * URL of the Centro with the given parameters.
     *
     * @param array $params
     * @return \moodle_url
     */
    private function url(array $params = []): \moodle_url {
        $base = ['scope' => (int)$this->scope->id, 'tab' => $this->tab] + array_filter($this->filters, fn($v) => $v !== '');
        return new \moodle_url('/local/crea/index.php', array_filter($params + $base, fn($v) => $v !== '' && $v !== null));
    }

    /**
     * Export for the template local_crea/centre.
     *
     * @param \renderer_base $output
     * @return array
     */
    public function export_for_template(\renderer_base $output): array {
        $projects = portfolio::scope_projects((int)$this->scope->id);
        // One reading for the figures, the ids behind them and every row of this answer (S9-15).
        $data = portfolio::load($projects);
        $indicators = portfolio::indicators($projects, $this->cut, $data);
        $ids = array_map('intval', array_keys($projects));
        $list = portfolio::filter($projects, $this->filters, $indicators, $data->people, $data->blocks);

        $kpis = [];
        foreach (portfolio::INDICATORS as $key) {
            $indicator = $indicators[$key];
            $on = $this->filters['kpi'] === $key;
            // Choosing an indicator clears the table filters to show every record behind the figure. The
            // overdue commitments open in Compromisos, as in P1 (S5-3, S6-6).
            $tab = $key === 'ven' ? 'commitments' : 'projects';
            $target = $on ? ['tab' => $tab] : ['kpi' => $key, 'tab' => $tab];
            $url = new \moodle_url('/local/crea/index.php', ['scope' => (int)$this->scope->id] + $target);
            $sub = get_string('kpi_' . $key . '_sub', 'local_crea');
            if ($key === 'dec' && $indicator->count !== null) {
                $sub = get_string('kpi_dec_sub', 'local_crea', $indicator->projects);
            }
            $kpis[] = [
                'key' => $key,
                'label' => get_string('kpi_' . $key, 'local_crea'),
                'count' => $indicator->count ?? '—',
                'sub' => $indicator->count === null ? get_string('kpi_nosource', 'local_crea') : $sub,
                'calc' => get_string('kpi_' . $key . '_calc', 'local_crea'),
                'url' => $url->out(false),
                'on' => $on,
            ];
        }

        $tabs = [];
        foreach (self::TABS as $tab) {
            $tabs[] = ['key' => $tab, 'label' => get_string('centre_tab_' . $tab, 'local_crea'),
                'url' => $this->url(['tab' => $tab])->out(false), 'selected' => $tab === $this->tab];
        }

        $kpi = $this->filters['kpi'];
        $returnurl = $this->url();
        $context = [
            'scopeid' => (int)$this->scope->id,
            'scopename' => format_string($this->scope->name, true, ['context' => \context_system::instance()]),
            'multiplescopes' => count($this->scopes) > 1,
            'scopes' => array_values(array_map(fn($s) => ['id' => (int)$s->id,
                'name' => format_string($s->name, true, ['context' => \context_system::instance()]),
                'selected' => (int)$s->id === (int)$this->scope->id], $this->scopes)),
            'cut' => get_string('kpi_cut', 'local_crea', (object)['date' => project_rows::date($this->cut->now, $this->cut),
                'timezone' => $this->cut->timezone]),
            'kpis' => $kpis,
            'tabs' => $tabs,
            'tabprojects' => $this->tab === 'projects',
            'tabcommitments' => $this->tab === 'commitments',
            'tabassignments' => $this->tab === 'assignments',
            'filters' => $this->filters_context(),
            'kpilabel' => $kpi !== '' ? get_string('kpi_' . $kpi, 'local_crea') : '',
            'kpiclearurl' => $this->url(['kpi' => null])->out(false),
            'clearurl' => (new \moodle_url('/local/crea/index.php', ['scope' => (int)$this->scope->id,
                'tab' => $this->tab]))->out(false),
            'count' => get_string('centre_count', 'local_crea', (object)['shown' => count($list), 'total' => count($projects)]),
            'rows' => project_rows::export($list, $this->cut, 'leader', $returnurl, $data),
            'hasrows' => (bool)$list,
            'hasprojects' => (bool)$projects,
            'actionurl' => (new \moodle_url('/local/crea/index.php'))->out(false),
            'tab' => $this->tab,
        ];
        if ($this->tab === 'projects') {
            // Same projects and cut as the indicator «Decisiones pendientes» (S7-4).
            global $USER;
            $context['decisions'] = decisions_block::export($projects, (int)$USER->id, false, $data);
        }
        if ($this->tab === 'assignments') {
            $context['assignments'] = assignments_view::export((int)$this->scope->id, $this->cut);
        }
        if ($this->tab === 'commitments') {
            // Same projects and filters as Proyectos, read through the access policy (S6-6).
            $visible = array_values(array_filter($ids, fn($id) => access_service::can('consult', $id)));
            $view = new commitments_view($visible, ['only' => array_map('intval', array_keys($list))], $projects, $data);
            $context['commitmentsview'] = $output->render_from_template(
                'local_crea/commitments_view',
                $view->export_for_template($output)
            );
        }
        return $context;
    }

    /**
     * Options of the filters of P1.
     *
     * @return array
     */
    private function filters_context(): array {
        $option = fn(string $value, string $label, string $current) => ['value' => $value, 'label' => $label,
            'selected' => $value === $current];
        $situations = [$option('', get_string('filter_all', 'local_crea'), $this->filters['sit'])];
        foreach (portfolio::SITUATIONS as $situation) {
            $situations[] = $option(
                $situation,
                get_string(project_rows::situation_key($situation), 'local_crea'),
                $this->filters['sit']
            );
        }
        $priorities = [$option('', get_string('filter_all', 'local_crea'), $this->filters['pri'])];
        foreach (array_merge(['high', 'medium'], array_diff(project_service::PRIORITIES, ['high', 'medium']), ['none']) as $p) {
            $priorities[] = $option($p, get_string('priority_' . $p, 'local_crea'), $this->filters['pri']);
        }
        $blocks = [$option('', get_string('filter_blk_all', 'local_crea'), $this->filters['blk'])];
        foreach (portfolio::BLOCKFILTERS as $b) {
            $blocks[] = $option($b, get_string('filter_blk_' . $b, 'local_crea'), $this->filters['blk']);
        }
        return ['q' => $this->filters['q'], 'situations' => $situations, 'priorities' => $priorities, 'blocks' => $blocks,
            'kpi' => $this->filters['kpi']];
    }
}

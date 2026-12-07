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

use local_crea\local\access\access_denied;
use local_crea\local\access\access_service;
use local_crea\output\centre;
use local_crea\output\decisions_block;
use local_crea\output\mine;
use local_crea\output\project_rows;
use local_crea\tests\fixture;

/**
 * Portfolio of projects and its four indicators (RF-C01-005, RF-C01-006, HU-C01-005, HU-C01-006).
 *
 * Criterios: PA-C01-005A, PA-C01-005B, PA-C01-006A, PA-C01-006B.
 *
 * @package    local_crea
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_crea\local\project\portfolio
 */
#[\PHPUnit\Framework\Attributes\CoversClass(portfolio::class)]
final class portfolio_test extends \advanced_testcase {
    /** @var fixture */
    private fixture $f;

    /** @var \stdClass[] Projects of scope A by code. */
    private array $p = [];

    /** @var \stdClass Cut at noon of a fixed institutional day. */
    private \stdClass $cut;

    /**
     * Build the fictitious portfolio of scope A at a fixed cut.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setTimezone('America/Bogota', 'America/Bogota');
        $this->f = new fixture($this->getDataGenerator(), ['academichours' => 14400]);
        $this->setUser($this->f->users['leader']);
        $this->cut = portfolio::cut(make_timestamp(2026, 12, 7, 12, 0, 0, 'America/Bogota'));
        $day = fn(int $d, int $m = 12) => make_timestamp(2026, $m, $d, 0, 0, 0, 'America/Bogota');

        /** @var \local_crea_generator $crea */
        $crea = $this->getDataGenerator()->get_plugin_generator('local_crea');
        $scope = (int)$this->f->scopea->id;
        $this->p['VIR-024'] = $this->f->project;
        $make = function (string $code, array $record) use ($crea, $scope) {
            $this->p[$code] = $crea->create_project(['scopeid' => $scope, 'code' => $code,
                'title' => 'Proyecto ficticio ' . $code] + $record);
        };
        $make('INI-001', ['status' => 'initiative']);
        $make('CREA-002', ['status' => 'programmed']);
        $make('CREA-003', ['status' => 'development']);
        $make('CREA-004', ['status' => 'development']);
        $make('CREA-006', ['status' => 'development', 'mgmtstate' => 'suspended']);
        $make('CREA-007', ['status' => 'received']);
        $make('VIR-038', ['status' => 'programmed', 'mgmtstate' => 'cancelled']);

        // VIR-024 until 18 Dec; CREA-004 ended on 4 Dec (overdue); CREA-003 ends today (not overdue);
        // CREA-002 has no general date (never overdue); the suspended CREA-006 ended on 1 Dec.
        $crea->create_commitment(['projectid' => $this->p['VIR-024']->id, 'kind' => 'general', 'datecurrent' => $day(18)]);
        $crea->create_commitment(['projectid' => $this->p['CREA-004']->id, 'kind' => 'general', 'datecurrent' => $day(4)]);
        $crea->create_commitment(['projectid' => $this->p['CREA-003']->id, 'kind' => 'general', 'datecurrent' => $day(7)]);
        $crea->create_commitment(['projectid' => $this->p['CREA-006']->id, 'kind' => 'general', 'datecurrent' => $day(1)]);
        $crea->create_commitment(['projectid' => $this->p['CREA-007']->id, 'kind' => 'general', 'datecurrent' => $day(30, 11)]);

        // Two impediments of VIR-024 on different objects (P1: two findings of Psicología in modules).
        $crea->create_dependency(['projectid' => $this->p['VIR-024']->id, 'statement' => 'Módulo 2 · v1 (ficticio)',
            'impediment' => 1]);
        $crea->create_dependency(['projectid' => $this->p['VIR-024']->id, 'statement' => 'Módulo 3 · v1 (ficticio)',
            'impediment' => 1]);
    }

    /**
     * Ids of the given codes, sorted.
     *
     * @param string[] $codes
     * @return int[]
     */
    private function ids(array $codes): array {
        $ids = array_map(fn($c) => (int)$this->p[$c]->id, $codes);
        sort($ids);
        return $ids;
    }

    /**
     * Each figure counts exactly its records at one cut; the detail of each figure is the same list.
     *
     * Criterios: PA-C01-006A.
     *
     * @covers \local_crea\local\project\portfolio::indicators
     * @covers \local_crea\local\project\portfolio::filter
     */
    public function test_indicators_and_their_detail_agree(): void {
        global $DB;

        $projects = portfolio::scope_projects((int)$this->f->scopea->id);
        $this->assertCount(8, $projects);
        $indicators = portfolio::indicators($projects, $this->cut);
        $this->assertSame(portfolio::INDICATORS, array_keys($indicators), 'Exactly four indicators');

        $this->assertSame(1, $indicators['ini']->count);
        $this->assertSame($this->ids(['INI-001']), $indicators['ini']->projectids);
        // Active: programmed and development, not suspended, cancelled, received nor initiatives.
        $this->assertSame(4, $indicators['act']->count);
        $this->assertSame($this->ids(['VIR-024', 'CREA-002', 'CREA-003', 'CREA-004']), $indicators['act']->projectids);
        // Overdue: only CREA-004. The deadline holds all day (CREA-003); no date is not overdue (CREA-002).
        $this->assertSame(1, $indicators['ven']->count);
        $this->assertSame($this->ids(['CREA-004']), $indicators['ven']->projectids);

        if (portfolio::decisions_available()) {
            // Four requests in three projects, one without date; one of a suspended project does not count.
            foreach (['VIR-024', 'VIR-024', 'CREA-002', 'CREA-004', 'CREA-006'] as $code) {
                $DB->insert_record('local_crea_decision', (object)['projectid' => $this->p[$code]->id, 'kind' => 'general',
                    'proposerid' => $this->f->users['di']->id, 'reason' => 'Solicitud ficticia.', 'targetdate' => 0,
                    'status' => 'pending', 'timecreated' => time(), 'timemodified' => time()]);
            }
            $indicators = portfolio::indicators($projects, $this->cut);
            $this->assertSame(4, $indicators['dec']->count);
            $this->assertSame(3, $indicators['dec']->projects);
        } else {
            // Without its source the figure is not invented.
            $this->assertNull($indicators['dec']->count);
        }

        foreach (['ini', 'act', 'ven'] as $key) {
            $detail = portfolio::filter($projects, ['kpi' => $key], $indicators, [], []);
            $ids = array_map('intval', array_keys($detail));
            sort($ids);
            $this->assertSame($indicators[$key]->projectids, $ids, "Detail of $key");
        }
    }

    /**
     * Rendering and navigating never creates business records; blocks keep their identity and a
     * localised block is not a suspension.
     *
     * Criterios: PA-C01-006A, PA-C01-006B.
     *
     * @covers \local_crea\output\centre::export_for_template
     */
    public function test_navigation_creates_no_records(): void {
        global $DB, $PAGE;

        $tables = array_filter($DB->get_tables(false), fn($t) => str_starts_with($t, 'local_crea_'));
        $before = array_map(fn($t) => $DB->count_records($t), array_combine($tables, $tables));
        $output = $PAGE->get_renderer('core');
        $scopes = portfolio::led_scopes();
        $blockids = null;
        for ($i = 0; $i < 30; $i++) {
            $filters = portfolio::clean_filters(['kpi' => ['', 'ini', 'act', 'ven', 'dec'][$i % 5],
                'blk' => $i % 2 ? 'any' : '']);
            $context = (new centre($this->f->scopea, $scopes, $filters, 'projects', $this->cut))->export_for_template($output);
            $output->render_from_template('local_crea/centre', $context);
            $blocks = portfolio::blocks([(int)$this->p['VIR-024']->id]);
            $ids = array_map(fn($b) => $b->id, $blocks[(int)$this->p['VIR-024']->id]);
            $blockids = $blockids ?? $ids;
            $this->assertSame($blockids, $ids, 'The two blocks keep their identity');
        }
        $this->assertCount(2, $blockids);
        $after = array_map(fn($t) => $DB->count_records($t), array_combine($tables, $tables));
        $this->assertSame($before, $after, 'No navigation creates records');

        // A block is detail and filter, never a suspension: VIR-024 stays active and counted.
        $project = $this->f->project();
        $this->assertSame('active', $project->mgmtstate);
        $indicators = portfolio::indicators(portfolio::scope_projects((int)$this->f->scopea->id), $this->cut);
        $this->assertContains((int)$project->id, $indicators['act']->projectids);
        $withblocks = portfolio::filter(
            portfolio::scope_projects((int)$this->f->scopea->id),
            ['blk' => 'imp'],
            $indicators,
            [],
            portfolio::blocks(array_keys(portfolio::scope_projects((int)$this->f->scopea->id)))
        );
        $this->assertSame([(int)$project->id], array_map('intval', array_keys($withblocks)));
        $this->assertSame(0, $DB->count_records('local_crea_act'), 'Reading leaves no act');
    }

    /**
     * Searching by name, code or person finds the project; filters change no data.
     *
     * Criterios: PA-C01-005A.
     *
     * @covers \local_crea\local\project\portfolio::filter
     * @covers \local_crea\local\project\portfolio::clean_filters
     */
    public function test_filters_find_and_change_nothing(): void {
        $projects = portfolio::scope_projects((int)$this->f->scopea->id);
        $before = $this->f->project();
        $ids = array_map('intval', array_keys($projects));
        $people = portfolio::people($ids);
        $indicators = portfolio::indicators($projects, $this->cut);

        $find = fn(array $filters) => array_map('intval', array_keys(portfolio::filter(
            $projects,
            portfolio::clean_filters($filters),
            $indicators,
            $people,
            []
        )));
        $this->assertSame([(int)$before->id], $find(['q' => 'psicología']));
        $this->assertSame([(int)$before->id], $find(['q' => 'VIR-024']));
        $this->assertSame([(int)$before->id], $find(['q' => 'Méndez']), 'By the assigned DI');
        $this->assertSame($this->ids(['CREA-006']), $find(['sit' => 'suspended']));
        $this->assertSame($this->ids(['VIR-024', 'CREA-003', 'CREA-004']), $find(['sit' => 'development']));
        $this->assertCount(8, $find(['sit' => 'nonsense', 'kpi' => 'other']), 'Unknown values are ignored');
        $this->assertEquals($before, $this->f->project());
    }

    /**
     * Knowing the identifier of a project of another scope gives no data (RN-008).
     *
     * Criterios: PA-C01-005B.
     *
     * @covers \local_crea\local\project\portfolio::scope_projects
     * @covers \local_crea\local\project\portfolio::my_projects
     */
    public function test_other_scope_is_denied(): void {
        $this->setUser($this->f->users['otherleader']);
        $this->assertSame([(int)$this->f->scopeb->id], array_keys(portfolio::led_scopes()));
        $this->assertFalse(access_service::can('consult', (int)$this->f->project->id));
        $this->assertSame([], portfolio::my_projects((int)$this->f->users['otherleader']->id, portfolio::mine_funcs()));
        $this->expectException(access_denied::class);
        portfolio::scope_projects((int)$this->f->scopea->id);
    }

    /**
     * Each function sees its own projects by current assignment; nobody without enablement sees any.
     *
     * Criterios: PA-C01-005A, PA-C01-005B.
     *
     * @covers \local_crea\output\mine::export_for_template
     */
    public function test_mine_by_assignment(): void {
        global $PAGE;

        $output = $PAGE->get_renderer('core');
        $sections = function (string $person) use ($output) {
            $this->setUser($this->f->users[$person]);
            $context = (new mine((int)$this->f->users[$person]->id, $this->cut, false))->export_for_template($output);
            $output->render_from_template('local_crea/mine', $context);
            return array_map(fn($s) => [$s['key'], array_column($s['rows'], 'code')], $context['sections']);
        };
        $this->assertSame([['mine', ['VIR-024']]], $sections('di'));
        $this->assertSame([['mine', ['VIR-024']]], $sections('expert'));
        $this->assertSame([['supervised', ['VIR-024']]], $sections('supervisor'));
        $this->assertSame([['assigned', ['VIR-024']]], $sections('ev'));
        $this->assertSame([], $sections('nobody'));
        $this->assertFalse(portfolio::enabled((int)$this->f->users['nobody']->id));
        $this->assertSame([], portfolio::led_scopes((int)$this->f->users['di']->id));
    }

    /**
     * Figures and detail come from one reading: a decision resolved and a date moved after it change
     * neither the figure nor the rows of that answer (F4 gate, S9-15, Codex H5).
     *
     * Criterios: PA-C01-006A, PA-C01-007A.
     *
     * @covers \local_crea\local\project\portfolio::load
     * @covers \local_crea\output\project_rows::export
     * @covers \local_crea\output\decisions_block::export
     */
    public function test_figures_and_detail_share_one_reading(): void {
        global $DB;

        $now = time();
        foreach (['VIR-024', 'CREA-002'] as $code) {
            $DB->insert_record('local_crea_decision', (object)['projectid' => $this->p[$code]->id, 'kind' => 'general',
                'proposerid' => $this->f->users['di']->id, 'reason' => 'Solicitud ficticia.', 'targetdate' => 0,
                'status' => 'pending', 'timecreated' => $now, 'timemodified' => $now]);
        }
        $projects = portfolio::scope_projects((int)$this->f->scopea->id);
        $data = portfolio::load($projects);
        $indicators = portfolio::indicators($projects, $this->cut, $data);

        // Writes that land between the figures and the detail.
        $DB->set_field('local_crea_decision', 'status', 'authorised', ['projectid' => $this->p['VIR-024']->id]);
        $DB->set_field(
            'local_crea_commitment',
            'datecurrent',
            make_timestamp(2027, 1, 29, 0, 0, 0, 'America/Bogota'),
            ['projectid' => $this->p['CREA-004']->id, 'kind' => 'general']
        );

        $block = decisions_block::export($projects, (int)$this->f->users['leader']->id, false, $data);
        $this->assertSame($indicators['dec']->count, count($block['items']), 'Same pending requests');
        $detail = portfolio::filter($projects, ['kpi' => 'ven'], $indicators, $data->people, $data->blocks);
        $rows = project_rows::export($detail, $this->cut, 'leader', new \moodle_url('/local/crea/index.php'), $data);
        $this->assertSame($indicators['ven']->projectids, array_column($rows, 'id'));
        $this->assertTrue($rows[0]['overdue'], 'The row shows the date the figure counted');
    }

    /**
     * The cut and the overdue criterion are those of America/Bogota whatever the time zone of the server:
     * on 11 January at 21:00 in Bogota (02:00 UTC of the 12th) a commitment of the 11th is not overdue in
     * the Centro nor in Compromisos (S9-14, Codex H6).
     *
     * Criterios: PA-C01-007A, PA-C01-007B.
     *
     * @covers \local_crea\local\project\portfolio::cut
     * @covers \local_crea\local\project\portfolio::indicators
     */
    public function test_cut_in_bogota_whatever_the_server(): void {
        global $DB;
        $this->setTimezone('UTC', 'UTC');
        $eleventh = make_timestamp(2027, 1, 11, 0, 0, 0, 'America/Bogota');
        $projects = portfolio::scope_projects((int)$this->f->scopea->id);
        $DB->set_field(
            'local_crea_commitment',
            'datecurrent',
            $eleventh,
            ['projectid' => $this->p['CREA-004']->id, 'kind' => 'general']
        );
        $at = make_timestamp(2027, 1, 12, 2, 0, 0, 'UTC');
        $cut = portfolio::cut($at);
        $this->assertSame('America/Bogota', $cut->timezone);
        $this->assertSame($eleventh, $cut->midnight);
        $this->assertNotContains((int)$this->p['CREA-004']->id, portfolio::indicators($projects, $cut)['ven']->projectids);
        $this->assertSame(20270111, \local_crea\local\calendar\calendar_service::day_of($at));
        $next = portfolio::cut(make_timestamp(2027, 1, 12, 6, 0, 0, 'UTC'));
        $this->assertContains((int)$this->p['CREA-004']->id, portfolio::indicators($projects, $next)['ven']->projectids);
    }
}

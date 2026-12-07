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

use local_crea\form\decide_general;
use local_crea\form\request_general_date;
use local_crea\form\reschedule_general;
use local_crea\local\calendar\calendar_service as cal;
use local_crea\tests\fixture;

/**
 * View «Compromisos», its «Consultar» and the forms of the general commitment (UI-C01-003, P1, P2).
 *
 * Criterios: PA-C01-007A, PA-C01-007B.
 *
 * @package    local_crea
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_crea\output\commitments_view
 */
#[\PHPUnit\Framework\Attributes\CoversClass(commitments_view::class)]
final class commitments_view_test extends \advanced_testcase {
    /** @var fixture */
    private fixture $f;

    /**
     * Load the fixture.
     */
    public static function setUpBeforeClass(): void {
        global $CFG;
        parent::setUpBeforeClass();
        require_once($CFG->dirroot . '/local/crea/tests/classes/fixture.php');
    }

    /**
     * Scope A with VIR-024 in development plus a suspended, a cancelled, a received and an initiative.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->f = new fixture($this->getDataGenerator());
        $crea = $this->getDataGenerator()->get_plugin_generator('local_crea');
        $scope = (int)$this->f->scopea->id;
        $today = cal::today();
        $crea->create_commitment(['projectid' => $this->f->project->id, 'kind' => 'general',
            'datecurrent' => cal::timestamp_of(cal::add_working_days($today, -3))]);
        foreach (
            [['CREA-006', 'development', 'suspended', 20], ['CREA-008', 'development', 'cancelled', 30],
                ['CREA-007', 'received', 'active', -10], ['INI-001', 'initiative', 'active', 0]] as [$code, $status, $mgmt, $days]
        ) {
            $p = $crea->create_project(['scopeid' => $scope, 'code' => $code, 'title' => "Proyecto $code (ficticio)",
                'status' => $status, 'mgmtstate' => $mgmt]);
            if ($days) {
                $crea->create_commitment(['projectid' => $p->id, 'kind' => 'general',
                    'datecurrent' => cal::timestamp_of(cal::add_working_days($today, $days))]);
            }
        }
    }

    /**
     * Export the view for a person.
     *
     * @param string $person
     * @param array $filters
     * @return array
     */
    private function export(string $person, array $filters = []): array {
        global $PAGE;
        $view = new commitments_view(commitments_view::visible_projects((int)$this->f->users[$person]->id), $filters);
        return $view->export_for_template($PAGE->get_renderer('core'));
    }

    /**
     * Build a dynamic form with simulated submitted data.
     *
     * @param string $class
     * @param array $data
     * @return \core_form\dynamic_form
     */
    private function submit(string $class, array $data): \core_form\dynamic_form {
        return new $class(null, null, 'post', '', [], true, $class::mock_ajax_submit($data), true);
    }

    /**
     * Group of the export by key.
     *
     * @param array $data
     * @param string $key
     * @return array
     */
    private function group(array $data, string $key): array {
        foreach ($data['groups'] as $group) {
            if ($group['key'] === $key) {
                return $group;
            }
        }
        $this->fail('No group ' . $key);
    }

    /**
     * The leader sees the five groups of P1, overdue only when the general date has passed, and the
     * pending request under the current date, never as the current date.
     *
     * Criterios: PA-C01-007A, PA-C01-007B.
     *
     * @covers \local_crea\output\commitments_view::export_for_template
     */
    public function test_groups_and_dates(): void {
        global $DB;
        $DB->insert_record('local_crea_decision', (object)['projectid' => $this->f->project->id, 'kind' => 'general',
            'proposerid' => $this->f->users['di']->id, 'reason' => 'Motivo ficticio.',
            'targetdate' => cal::timestamp_of(cal::add_working_days(cal::today(), 9)), 'status' => 'pending',
            'timecreated' => time(), 'timemodified' => time()]);

        $data = $this->export('leader');
        $this->assertFalse($data['empty']);
        $this->assertSame(commitments_view::GROUPS, array_column($data['groups'], 'key'));
        $expected = ['active' => ['VIR-024'], 'nocommitment' => ['INI-001'], 'suspended' => ['CREA-006'],
            'received' => ['CREA-007'], 'cancelled' => ['CREA-008']];
        foreach ($expected as $key => $codes) {
            $this->assertSame($codes, array_column($this->group($data, $key)['rows'], 'code'), $key);
        }
        $row = $this->group($data, 'active')['rows'][0];
        $this->assertTrue($row['overdue']);
        $this->assertNotSame('', $row['pendingrequest']);
        $this->assertSame($row['original'], $row['current'], 'The pending request is not the current date');
        $nodate = get_string('commitments_nodate', 'local_crea');
        $this->assertSame($nodate, $this->group($data, 'nocommitment')['rows'][0]['current']);
        $this->assertFalse($this->group($data, 'suspended')['rows'][0]['overdue']);
        $this->assertSame(get_string('mgmt_suspended', 'local_crea'), $this->group($data, 'suspended')['rows'][0]['situation']);

        // Filters of the portfolio apply to the view (count line keeps the total).
        $data = $this->export('leader', ['q' => 'crea-00', 'status' => 'suspended']);
        $this->assertSame(1, array_sum(array_column($data['groups'], 'count')));
        $this->assertStringContainsString('5', $data['countline']);
    }

    /**
     * Each person sees only what the policy lets them consult.
     *
     * Criterios: PA-C01-007B.
     *
     * @covers \local_crea\output\commitments_view::visible_projects
     */
    public function test_visible_projects(): void {
        $this->assertCount(5, commitments_view::visible_projects((int)$this->f->users['leader']->id));
        $this->assertSame([(int)$this->f->project->id], commitments_view::visible_projects((int)$this->f->users['di']->id));
        $this->assertSame(
            [(int)$this->f->otherproject->id],
            commitments_view::visible_projects((int)$this->f->users['otherleader']->id)
        );
        $this->assertSame([], commitments_view::visible_projects((int)$this->f->users['nobody']->id));
        $this->assertSame([], commitments_view::visible_projects((int)get_admin()->id));
        $this->assertTrue($this->export('nobody')['empty']);
    }

    /**
     * «Consultar» offers each person only the action the policy allows: the supervisor reschedules,
     * the DI requests, the leader only consults (D5).
     *
     * Criterios: PA-C01-007B.
     *
     * @covers \local_crea\output\project_history::export_for_template
     */
    public function test_history_actions(): void {
        global $PAGE;
        $pid = (int)$this->f->project->id;
        $expected = ['leader' => [false, false], 'di' => [false, true], 'supervisor' => [true, false],
            'expert' => [false, false]];
        foreach ($expected as $person => [$reschedule, $request]) {
            $history = new project_history($pid, (int)$this->f->users[$person]->id);
            $data = $history->export_for_template($PAGE->get_renderer('core'));
            $this->assertSame($reschedule, $data['canreschedule'], $person);
            $this->assertSame($request, $data['canrequest'], $person);
            $this->assertFalse($data['candecide'], $person);
        }
        $this->expectException(\local_crea\local\access\access_denied::class);
        new project_history($pid, (int)$this->f->users['otherleader']->id);
    }

    /**
     * The forms check access on submission, validate the date on the server and leave the date alone
     * until the supervisor decides.
     *
     * Criterios: PA-C01-007A, PA-C01-007B.
     *
     * @covers \local_crea\form\request_general_date
     * @covers \local_crea\form\decide_general
     * @covers \local_crea\form\reschedule_general
     */
    public function test_forms(): void {
        global $DB;
        $this->preventResetByRollback();
        $pid = (int)$this->f->project->id;
        $target = cal::timestamp_of(cal::add_working_days(cal::today(), 9));
        $fields = fn(int $date) => ['day' => (int)userdate($date, '%d', cal::TIMEZONE),
            'month' => (int)userdate($date, '%m', cal::TIMEZONE), 'year' => (int)userdate($date, '%Y', cal::TIMEZONE)];

        // The DI may not even open the supervisor's form: access is checked on submission.
        $this->setUser($this->f->users['di']);
        try {
            $this->submit(reschedule_general::class, ['projectid' => $pid, 'revision' => 0, 'date' => $fields($target),
                'reason' => 'Directo.']);
            $this->fail('The DI submitted the supervisor form');
        } catch (\local_crea\local\access\access_denied $e) {
            $this->assertSame(0, $DB->count_records('local_crea_act'));
        }

        // A past date is rejected by the validation of the form.
        $form = $this->submit(request_general_date::class, ['projectid' => $pid, 'revision' => 0,
            'date' => $fields(cal::timestamp_of(cal::add_working_days(cal::today(), -2))), 'reason' => 'Motivo ficticio.']);
        $this->assertNull($form->get_data());

        $form = $this->submit(request_general_date::class, ['projectid' => $pid, 'revision' => 0,
            'date' => $fields($target), 'reason' => 'La revisión tomó más tiempo (ficticio).',
            'proposal' => 'Mover la recepción.']);
        $this->assertNotNull($form->get_data());
        $form->process_dynamic_submission();
        $decision = $DB->get_record('local_crea_decision', ['projectid' => $pid]);
        $this->assertSame('pending', $decision->status);
        $this->assertEquals($target, $decision->targetdate);

        $this->setUser($this->f->users['supervisor']);
        $form = $this->submit(decide_general::class, ['projectid' => $pid, 'revision' => 1, 'decisionid' => $decision->id,
            'result' => 'authorize', 'reason' => 'Autorizada (ficticio).']);
        $this->assertNotNull($form->get_data());
        $form->process_dynamic_submission();
        $this->assertEquals($target, $DB->get_field('local_crea_commitment', 'datecurrent', ['projectid' => $pid,
            'kind' => 'general']));
        $this->assertSame('authorized', $DB->get_field('local_crea_decision', 'status', ['id' => $decision->id]));
    }

    /**
     * Inside the Centro the view uses the reading of the figures and shows the same as when it reads on
     * its own, also the pending request of a suspended project (S9-15).
     *
     * Criterios: PA-C01-007A.
     *
     * @covers \local_crea\output\commitments_view::export_for_template
     * @covers \local_crea\local\project\portfolio::load
     */
    public function test_shared_reading_shows_the_same(): void {
        global $DB, $PAGE;
        $suspended = $DB->get_record('local_crea_project', ['code' => 'CREA-006'], '*', MUST_EXIST);
        foreach ([$this->f->project->id, $suspended->id] as $projectid) {
            $DB->insert_record('local_crea_decision', (object)['projectid' => $projectid, 'kind' => 'general',
                'proposerid' => $this->f->users['di']->id, 'reason' => 'Motivo ficticio.',
                'targetdate' => cal::timestamp_of(cal::add_working_days(cal::today(), 9)), 'status' => 'pending',
                'timecreated' => time(), 'timemodified' => time()]);
        }
        $this->setUser($this->f->users['leader']);
        $ids = commitments_view::visible_projects((int)$this->f->users['leader']->id);
        $projects = \local_crea\local\project\portfolio::scope_projects((int)$this->f->scopea->id);
        $data = \local_crea\local\project\portfolio::load($projects);
        $output = $PAGE->get_renderer('core');
        $own = (new commitments_view($ids))->export_for_template($output);
        $shared = (new commitments_view($ids, [], $projects, $data))->export_for_template($output);
        $this->assertEquals($own, $shared);
        $this->assertNotSame('', $this->group($shared, 'suspended')['rows'][0]['pendingrequest']);
    }
}

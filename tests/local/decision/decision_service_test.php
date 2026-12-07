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

namespace local_crea\local\decision;

use local_crea\local\access\access_denied;
use local_crea\local\access\access_service;
use local_crea\local\access\rule_exception;
use local_crea\local\calendar\calendar_service as cal;
use local_crea\local\evidence\act_log;
use local_crea\local\project\portfolio;
use local_crea\local\schedule\schedule_service;
use local_crea\output\decisions_block;
use local_crea\tests\fixture;

/**
 * Institutional decisions: request, decide, suspend, resume, cancel and reopen (RF-C01-009, HU-C01-009, D5).
 *
 * Criterios: PA-C01-009A, PA-C01-009B.
 *
 * @package    local_crea
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_crea\local\decision\decision_service
 */
#[\PHPUnit\Framework\Attributes\CoversClass(decision_service::class)]
final class decision_service_test extends \advanced_testcase {
    /** @var fixture */
    private fixture $f;

    /** @var \stdClass General commitment of VIR-024. */
    private \stdClass $general;

    /**
     * Load the fixture.
     */
    public static function setUpBeforeClass(): void {
        global $CFG;
        parent::setUpBeforeClass();
        require_once($CFG->dirroot . '/local/crea/tests/classes/fixture.php');
    }

    /**
     * VIR-024 in development with a general commitment ten working days ahead.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->preventResetByRollback();
        $this->f = new fixture($this->getDataGenerator());
        $crea = $this->getDataGenerator()->get_plugin_generator('local_crea');
        $this->general = $crea->create_commitment(['projectid' => $this->f->project->id, 'kind' => 'general',
            'datecurrent' => cal::timestamp_of(cal::add_working_days(cal::today(), 10))]);
    }

    /**
     * Current revision of VIR-024.
     *
     * @return int
     */
    private function revision(): int {
        return (int)$this->f->project()->revision;
    }

    /**
     * Acts of the project with one action.
     *
     * @param string $action
     * @return \stdClass[]
     */
    private function acts(string $action): array {
        global $DB;
        return array_values($DB->get_records(
            'local_crea_act',
            ['projectid' => $this->f->project->id, 'action' => $action],
            'id ASC'
        ));
    }

    /**
     * The DI asks to suspend with evidence; reading the block does not resolve it; the designated
     * supervisor authorises with a reason; the project is suspended with dates and history intact.
     *
     * Criterios: PA-C01-009A.
     *
     * @covers \local_crea\local\decision\decision_service::request
     * @covers \local_crea\local\decision\decision_service::decide
     */
    public function test_request_read_and_authorise(): void {
        global $DB;
        $pid = (int)$this->f->project->id;

        $this->setUser($this->f->users['di']);
        $draftitemid = file_get_unused_draft_itemid();
        get_file_storage()->create_file_from_string([
            'contextid' => \context_user::instance($this->f->users['di']->id)->id, 'component' => 'user',
            'filearea' => 'draft', 'itemid' => $draftitemid, 'filepath' => '/', 'filename' => 'comunicacion.pdf',
        ], '%PDF-1.4 ficticio');
        $id = decision_service::request(
            $pid,
            $this->revision(),
            'suspend',
            'La experta pide esperar un insumo institucional (ficticio).',
            'Suspender y conservar fechas.',
            $draftitemid
        );
        $decision = $DB->get_record('local_crea_decision', ['id' => $id]);
        $this->assertSame('pending', $decision->status);
        $payload = json_decode($decision->payload, true);
        $this->assertCount(1, $payload['files']);
        $this->assertSame('cited', $DB->get_field('local_crea_file', 'status', ['id' => $payload['files'][0]['id']]));

        // Reading does not reduce pending requests (RN-012).
        $this->setUser($this->f->users['leader']);
        $projects = portfolio::scope_projects((int)$this->f->scopea->id);
        $block = decisions_block::export($projects, (int)$this->f->users['leader']->id);
        $this->assertCount(1, $block['items']);
        $this->assertFalse($block['items'][0]['candecide'], 'The leader reads; the supervisor decides (D5)');
        decisions_block::export($projects, (int)$this->f->users['leader']->id);
        $indicators = portfolio::indicators(portfolio::scope_projects((int)$this->f->scopea->id), portfolio::cut());
        $this->assertSame(1, $indicators['dec']->count);
        $this->assertSame('pending', $DB->get_field('local_crea_decision', 'status', ['id' => $id]));

        $this->setUser($this->f->users['supervisor']);
        decision_service::decide($id, $this->revision(), true, 'Se espera el insumo; fechas conservadas (ficticio).');
        $project = $this->f->project();
        $this->assertSame('suspended', $project->mgmtstate);
        $this->assertSame('development', $project->status, 'The stage is kept to resume');
        $this->assertSame('development', $project->prevstatus);
        $decision = $DB->get_record('local_crea_decision', ['id' => $id]);
        $this->assertSame('authorized', $decision->status);
        $this->assertEquals($this->f->users['supervisor']->id, $decision->decidedby);
        $this->assertSame((int)$this->general->datecurrent, (int)$DB->get_field(
            'local_crea_commitment',
            'datecurrent',
            ['id' => $this->general->id]
        ), 'Suspending keeps the commitments');
        [$act] = $this->acts('suspend');
        $this->assertTrue(act_log::verify($act));
        $this->assertSame('supervisor', $act->func);
        $this->assertSame(['mgmtstate' => 'active'], array_intersect_key(
            json_decode($act->payload, true)['before'],
            ['mgmtstate' => 0]
        ));
        $this->assertCount(1, $this->acts('request'));
        $this->assertCount(1, $this->acts('decide'));

        // Once resolved, the indicator no longer counts it.
        $this->setUser($this->f->users['leader']);
        $indicators = portfolio::indicators(portfolio::scope_projects((int)$this->f->scopea->id), portfolio::cut());
        $this->assertSame(0, $indicators['dec']->count);
    }

    /**
     * A decision without a reason, a repeated request and a decision by anyone but the designated
     * supervisor do nothing.
     *
     * Criterios: PA-C01-009B.
     *
     * @covers \local_crea\local\decision\decision_service::decide
     * @covers \local_crea\local\decision\decision_service::request
     */
    public function test_refusals_leave_everything_intact(): void {
        global $DB;
        $pid = (int)$this->f->project->id;

        $this->setUser($this->f->users['di']);
        $id = decision_service::request($pid, $this->revision(), 'cancel', 'La unidad retira el curso (ficticio).');
        try {
            decision_service::request($pid, $this->revision(), 'cancel', 'Otra vez (ficticio).');
            $this->fail('A repeated request creates no second pending (RN-023)');
        } catch (rule_exception $e) {
            $this->assertStringContainsString(get_string('rule_pendinginstitutional', 'local_crea'), $e->getMessage());
        }
        foreach (['di', 'leader', 'expert', 'ev'] as $who) {
            $this->setUser($this->f->users[$who]);
            try {
                decision_service::decide($id, $this->revision(), true, 'Intento (ficticio).');
                $this->fail($who . ' cannot decide');
            } catch (access_denied $e) {
                $this->assertTrue(true);
            }
        }
        $this->setUser($this->f->users['supervisor']);
        $revision = $this->revision();
        try {
            decision_service::decide($id, $revision, true, '   ');
            $this->fail('A decision needs a reason');
        } catch (rule_exception $e) {
            $this->assertStringContainsString(get_string('rule_reasonrequired', 'local_crea'), $e->getMessage());
        }
        $this->assertSame('pending', $DB->get_field('local_crea_decision', 'status', ['id' => $id]));
        $this->assertSame('active', $this->f->project()->mgmtstate);
        $this->assertSame($revision, $this->revision());
        $this->assertCount(0, $this->acts('decide'));

        decision_service::decide($id, $revision, false, 'Se mantiene el curso (ficticio).');
        $this->assertSame('rejected', $DB->get_field('local_crea_decision', 'status', ['id' => $id]));
        $this->assertSame('active', $this->f->project()->mgmtstate, 'Rejecting does not act');
    }

    /**
     * Suspended: consultation stays, every other act is refused, pending requests stay paused; resuming
     * with «keep» returns to the documented situation and the paused request can be decided again.
     *
     * Criterios: PA-C01-009A, PA-C01-009B.
     *
     * @covers \local_crea\local\decision\decision_service::suspend
     * @covers \local_crea\local\decision\decision_service::resume
     */
    public function test_suspend_freezes_and_resume_returns(): void {
        global $DB;
        $pid = (int)$this->f->project->id;
        $target = cal::timestamp_of(cal::add_working_days(cal::today(), 15));

        $this->setUser($this->f->users['di']);
        $general = schedule_service::request_general($pid, $this->revision(), $target, 'Retraso del insumo (ficticio).');

        $this->setUser($this->f->users['supervisor']);
        decision_service::suspend($pid, $this->revision(), 'Pausa institucional (ficticio).');
        $this->assertSame('suspended', $this->f->project()->mgmtstate);
        foreach (['leader', 'di', 'expert', 'supervisor', 'ev'] as $who) {
            $this->assertTrue(access_service::can('consult', $pid, 0, (int)$this->f->users[$who]->id), $who . ' consults');
        }
        $this->assertFalse(access_service::can('edit_design', $pid, 0, (int)$this->f->users['di']->id));
        $this->assertFalse(access_service::can('request_institutional', $pid, 0, (int)$this->f->users['di']->id));
        $this->assertFalse(access_service::can('authorize_general_date', $pid, 0, (int)$this->f->users['supervisor']->id));
        $this->assertFalse(access_service::can('suspend', $pid, 0, (int)$this->f->users['supervisor']->id));
        $this->assertSame(
            'pending',
            $DB->get_field('local_crea_decision', 'status', ['id' => $general]),
            'The pending request is kept and paused'
        );

        try {
            decision_service::resume($pid, $this->revision(), 'Llegó el insumo (ficticio).', '');
            $this->fail('Resuming reviews the commitment first');
        } catch (rule_exception $e) {
            $this->assertSame('suspended', $this->f->project()->mgmtstate);
        }
        decision_service::resume($pid, $this->revision(), 'Llegó el insumo (ficticio).', 'keep');
        $project = $this->f->project();
        $this->assertSame('active', $project->mgmtstate);
        $this->assertSame('development', $project->status);
        $this->assertSame((int)$this->general->datecurrent, (int)$DB->get_field(
            'local_crea_commitment',
            'datecurrent',
            ['id' => $this->general->id]
        ), 'Resuming moves no date');
        $this->assertTrue(access_service::can('authorize_general_date', $pid, 0, (int)$this->f->users['supervisor']->id));
        $this->assertSame(['applied', 'applied'], array_values($DB->get_fieldset_sql(
            "SELECT status FROM {local_crea_decision} WHERE projectid = :pid AND kind IN ('suspend', 'resume') ORDER BY id",
            ['pid' => $pid]
        )));
    }

    /**
     * Resuming with «request» registers a pending request of the general commitment, decided expressly.
     *
     * Criterios: PA-C01-009A.
     *
     * @covers \local_crea\local\decision\decision_service::resume
     */
    public function test_resume_with_request(): void {
        global $DB;
        $pid = (int)$this->f->project->id;
        $target = cal::timestamp_of(cal::add_working_days(cal::today(), 20));

        $this->setUser($this->f->users['supervisor']);
        decision_service::suspend($pid, $this->revision(), 'Pausa (ficticio).');
        decision_service::resume($pid, $this->revision(), 'Se reanuda con fecha nueva (ficticio).', 'request', $target);
        $pending = schedule_service::pending_general($pid);
        $this->assertNotNull($pending);
        $this->assertSame($target, (int)$pending->targetdate);
        $this->assertSame((int)$this->general->datecurrent, (int)$DB->get_field(
            'local_crea_commitment',
            'datecurrent',
            ['id' => $this->general->id]
        ), 'The date in force does not move until decided');
    }

    /**
     * Cancelling keeps the record: the project row, its acts and files stay, pending requests stay
     * «Sin efecto», consultation continues and nothing else is possible.
     *
     * Criterios: PA-C01-009B.
     *
     * @covers \local_crea\local\decision\decision_service::cancel
     */
    public function test_cancel_keeps_the_record(): void {
        global $DB;
        $pid = (int)$this->f->project->id;

        $this->setUser($this->f->users['di']);
        $request = decision_service::request($pid, $this->revision(), 'suspend', 'Pausa pedida (ficticio).');
        $actsbefore = $DB->count_records('local_crea_act', ['projectid' => $pid]);

        $this->setUser($this->f->users['supervisor']);
        decision_service::cancel($pid, $this->revision(), 'La unidad retira el curso (ficticio).');
        $project = $this->f->project();
        $this->assertSame('cancelled', $project->mgmtstate);
        $this->assertSame('void', $DB->get_field('local_crea_decision', 'status', ['id' => $request]));
        $this->assertTrue($DB->record_exists('local_crea_commitment', ['id' => $this->general->id]));
        $this->assertSame($actsbefore + 1, $DB->count_records('local_crea_act', ['projectid' => $pid]));
        $this->assertTrue(access_service::can('consult', $pid, 0, (int)$this->f->users['leader']->id));
        foreach (['resume', 'suspend', 'cancel', 'reopen'] as $action) {
            $this->assertFalse(access_service::can($action, $pid, 0, (int)$this->f->users['supervisor']->id), $action);
        }
    }

    /**
     * A received project is not edited before reopening; reopening needs a scope and a reason, keeps
     * the reception and returns to final adjustments.
     *
     * Criterios: PA-C01-009A, PA-C01-009B.
     *
     * @covers \local_crea\local\decision\decision_service::reopen
     */
    public function test_reopen_received(): void {
        global $DB;
        $pid = (int)$this->f->project->id;
        $DB->set_field('local_crea_project', 'status', 'received', ['id' => $pid]);
        $reception = act_log::record(['projectid' => $pid, 'scopeid' => $this->f->scopea->id, 'objecttype' => 'project',
            'objectid' => $pid, 'action' => 'receive', 'func' => 'ev', 'userid' => $this->f->users['ev']->id]);

        $this->assertFalse(
            access_service::can('edit_design', $pid, 0, (int)$this->f->users['di']->id),
            'No edit before reopening'
        );
        $this->setUser($this->f->users['supervisor']);
        try {
            decision_service::reopen($pid, $this->revision(), 'Ajuste pedido por EV (ficticio).', '');
            $this->fail('Reopening needs a scope');
        } catch (rule_exception $e) {
            $this->assertSame('received', $this->f->project()->status);
        }
        decision_service::reopen($pid, $this->revision(), 'Ajuste pedido por EV (ficticio).', 'module', 'Módulo 2');
        $project = $this->f->project();
        $this->assertSame('adjustments', $project->status);
        $this->assertSame('received', $project->prevstatus);
        $this->assertTrue(
            act_log::verify($DB->get_record('local_crea_act', ['id' => $reception])),
            'The previous reception stays intact'
        );
        [$act] = $this->acts('reopen');
        $this->assertSame('module', json_decode($act->payload, true)['scope']);
    }

    /**
     * A direct suspension answers a pending suspension request: it stays without effect, with history.
     *
     * Criterios: PA-C01-009A.
     *
     * @covers \local_crea\local\decision\decision_service::suspend
     */
    public function test_direct_action_answers_request(): void {
        global $DB;
        $pid = (int)$this->f->project->id;

        $this->setUser($this->f->users['di']);
        $request = decision_service::request($pid, $this->revision(), 'suspend', 'Pausa pedida (ficticio).');
        $this->setUser($this->f->users['supervisor']);
        decision_service::suspend($pid, $this->revision(), 'Pausa directa (ficticio).');
        $record = $DB->get_record('local_crea_decision', ['id' => $request]);
        $this->assertSame('obsolete', $record->status);
        $this->assertGreaterThan(0, (int)$record->replacedby);
        [$act] = $this->acts('suspend');
        $this->assertSame([(int)$request], json_decode($act->payload, true)['obsolete'], 'The act lists what it answered');
    }

    /**
     * A decision taken on a stale revision is refused and changes nothing (concurrency, RN-008).
     *
     * Criterios: PA-C01-009B.
     *
     * @covers \local_crea\local\decision\decision_service::decide
     * @covers \local_crea\local\decision\decision_service::suspend
     */
    public function test_stale_revision(): void {
        global $DB;
        $pid = (int)$this->f->project->id;

        $this->setUser($this->f->users['di']);
        $old = $this->revision();
        $id = decision_service::request($pid, $old, 'suspend', 'Pausa pedida (ficticio).');
        $this->setUser($this->f->users['supervisor']);
        foreach (
            [fn() => decision_service::decide($id, $old, true, 'Con la revisión vieja (ficticio).'),
                fn() => decision_service::suspend($pid, $old, 'Con la revisión vieja (ficticio).')] as $call
        ) {
            try {
                $call();
                $this->fail('A stale revision is refused');
            } catch (rule_exception $e) {
                $this->assertStringContainsString(get_string('rule_stale', 'local_crea'), $e->getMessage());
            }
        }
        $this->assertSame('pending', $DB->get_field('local_crea_decision', 'status', ['id' => $id]));
        $this->assertSame('active', $this->f->project()->mgmtstate);
        $this->assertCount(0, $this->acts('decide'));
    }
}

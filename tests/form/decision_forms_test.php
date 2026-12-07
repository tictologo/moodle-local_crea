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

namespace local_crea\form;

use local_crea\local\access\access_denied;
use local_crea\local\calendar\calendar_service as cal;
use local_crea\local\project\portfolio;
use local_crea\output\decisions_block;
use local_crea\output\project_history;
use local_crea\tests\fixture;

/**
 * Forms of P2 added in S7: actuaciones institucionales, solicitud del DI, decisión, reasignar and
 * declaración de disponibilidad; and the views that open them.
 *
 * Criterios: PA-C01-004A, PA-C01-004B, PA-C01-008A, PA-C01-009A, PA-C01-009B.
 *
 * @package    local_crea
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_crea\form\institutional_form
 */
#[\PHPUnit\Framework\Attributes\CoversClass(institutional_form::class)]
final class decision_forms_test extends \advanced_testcase {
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
     * VIR-024 in development with a general commitment.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->preventResetByRollback();
        $this->f = new fixture($this->getDataGenerator());
        $this->getDataGenerator()->get_plugin_generator('local_crea')->create_commitment(['projectid' => $this->f->project->id,
            'kind' => 'general', 'datecurrent' => cal::timestamp_of(cal::add_working_days(cal::today(), 10))]);
    }

    /**
     * Submitted dynamic form.
     *
     * @param string $class
     * @param array $data
     * @return \core_form\dynamic_form
     */
    private function submit(string $class, array $data): \core_form\dynamic_form {
        return new $class(null, null, 'post', '', [], true, $class::mock_ajax_submit($data), true);
    }

    /**
     * DI asks, the supervisor sees «Revisar decisión», decides and later resumes from the forms; the
     * options of «Actuaciones institucionales» follow the situation.
     *
     * Criterios: PA-C01-009A, PA-C01-009B.
     *
     * @covers \local_crea\form\institutional_form::process_dynamic_submission
     * @covers \local_crea\form\request_institutional::process_dynamic_submission
     * @covers \local_crea\form\decide_institutional::process_dynamic_submission
     */
    public function test_request_decide_and_resume(): void {
        global $DB, $OUTPUT;
        $pid = (int)$this->f->project->id;

        $this->setUser($this->f->users['di']);
        $this->assertSame([], institutional_form::available($pid), 'The DI has no institutional action');
        $form = $this->submit(request_institutional::class, ['projectid' => $pid, 'revision' => 0, 'kind' => 'suspend',
            'reason' => 'Esperar un insumo (ficticio).', 'proposal' => 'Conservar fechas.']);
        $this->assertNotNull($form->get_data());
        $form->process_dynamic_submission();
        $decision = $DB->get_record('local_crea_decision', ['projectid' => $pid, 'kind' => 'suspend']);
        $history = (new project_history($pid, (int)$this->f->users['di']->id))->export_for_template($OUTPUT);
        $this->assertTrue($history['canrequestinst'], 'The DI may still ask for the other kind');
        $this->assertSame([], array_filter($history['institutional'], fn($i) => $i['candecide']));

        $this->setUser($this->f->users['supervisor']);
        $this->assertSame(['suspend', 'cancel'], institutional_form::available($pid));
        $block = decisions_block::export(
            portfolio::my_projects((int)$this->f->users['supervisor']->id, ['supervisor']),
            (int)$this->f->users['supervisor']->id,
            true
        );
        $this->assertSame('local_crea-decideinst', $block['items'][0]['action']);
        $this->assertTrue($block['items'][0]['candecide']);
        $html = $OUTPUT->render_from_template('local_crea/decisions_block', $block);
        $this->assertStringContainsString('data-decisionid="' . $decision->id . '"', $html);

        $form = $this->submit(decide_institutional::class, ['decisionid' => $decision->id, 'projectid' => 0,
            'revision' => 1, 'result' => 'authorize', 'reason' => '']);
        $this->assertNull($form->get_data(), 'A decision without a reason is not saved');
        $form = $this->submit(decide_institutional::class, ['decisionid' => $decision->id, 'projectid' => 0,
            'revision' => 1, 'result' => 'authorize', 'reason' => 'Se espera el insumo (ficticio).']);
        $this->assertNotNull($form->get_data());
        $form->process_dynamic_submission();
        $this->assertSame('suspended', $this->f->project()->mgmtstate);
        $this->assertSame(['resume', 'cancel'], institutional_form::available($pid));

        $form = $this->submit(institutional_form::class, ['projectid' => $pid, 'revision' => 2, 'action' => 'resume',
            'review' => '', 'reason' => 'Llegó el insumo (ficticio).']);
        $this->assertNull($form->get_data(), 'Resuming reviews the commitment first');
        $form = $this->submit(institutional_form::class, ['projectid' => $pid, 'revision' => 2, 'action' => 'resume',
            'review' => 'keep', 'reason' => 'Llegó el insumo (ficticio).']);
        $this->assertNotNull($form->get_data());
        $form->process_dynamic_submission();
        $this->assertSame('active', $this->f->project()->mgmtstate);
        $history = (new project_history($pid, (int)$this->f->users['supervisor']->id))->export_for_template($OUTPUT);
        $texts = implode("\n", array_column($history['items'], 'text'));
        $this->assertStringContainsString(
            get_string('history_request_suspend', 'local_crea', 'Esperar un insumo (ficticio).'),
            $texts
        );
        $this->assertStringContainsString(
            get_string('history_resume_keep', 'local_crea', 'Llegó el insumo (ficticio).'),
            $texts
        );

        $this->setUser($this->f->users['leader']);
        $this->expectException(access_denied::class);
        $this->submit(institutional_form::class, ['projectid' => $pid, 'revision' => 3, 'action' => 'cancel',
            'reason' => 'El líder no actúa (D5).']);
    }

    /**
     * An unknown id and a pending id of a request give the same generic denial to whoever has no
     * authority, so ids cannot be probed (RN-008).
     *
     * Criterios: PA-C01-009B.
     *
     * @covers \local_crea\form\decide_institutional::process_dynamic_submission
     */
    public function test_decide_ids_cannot_be_probed(): void {
        global $DB;
        $pid = (int)$this->f->project->id;
        $this->setUser($this->f->users['di']);
        $id = \local_crea\local\decision\decision_service::request($pid, 0, 'cancel', 'Retiro del curso (ficticio).');

        foreach (['otherleader', 'leader', 'di'] as $who) {
            $this->setUser($this->f->users[$who]);
            foreach ([$id, $id + 1000] as $decisionid) {
                try {
                    $this->submit(decide_institutional::class, ['decisionid' => $decisionid, 'revision' => 1,
                        'result' => 'authorize', 'reason' => 'Manipulado (ficticio).']);
                    $this->fail("$who decided $decisionid");
                } catch (access_denied $e) {
                    $this->assertTrue(true);
                }
            }
        }
        $this->assertSame('pending', $DB->get_field('local_crea_decision', 'status', ['id' => $id]));
    }

    /**
     * Reassigning: the excluded people explain their rule, Marta combines expert and supervisor with
     * competence, and Carlos loses access while his history stays.
     *
     * Criterios: PA-C01-004A, PA-C01-004B.
     *
     * @covers \local_crea\form\assign_form::candidates
     * @covers \local_crea\form\assign_form::process_dynamic_submission
     */
    public function test_assign_form(): void {
        global $DB;
        $pid = (int)$this->f->project->id;
        $crea = $this->getDataGenerator()->get_plugin_generator('local_crea');
        $marta = $this->getDataGenerator()->create_user(['firstname' => 'Marta', 'lastname' => 'Experta (ficticia)']);
        $crea->create_enablement(['scopeid' => $this->f->scopea->id, 'userid' => $marta->id, 'func' => 'leader']);
        $crea->create_enablement(['scopeid' => $this->f->scopea->id, 'userid' => $marta->id, 'func' => 'expert']);
        $crea->create_enablement(['scopeid' => $this->f->scopea->id, 'userid' => $this->f->users['di']->id,
            'func' => 'expert']);

        $this->setUser($this->f->users['leader']);
        $candidates = assign_form::candidates($pid, 'expert', (int)$this->f->users['leader']->id);
        $this->assertSame('historicalauthor', $candidates[(int)$this->f->users['di']->id][1], 'The DI never validates');
        $this->assertSame('duplicate', $candidates[(int)$this->f->users['expert']->id][1]);
        $this->assertNull($candidates[(int)$marta->id][1]);

        $form = $this->submit(assign_form::class, ['projectid' => $pid, 'revision' => 0, 'func' => 'expert',
            'user_expert' => $marta->id, 'combined' => 1, 'competence' => '', 'reason' => 'Cambio (ficticio).']);
        $this->assertNull($form->get_data(), 'Combining needs the competence');
        $form = $this->submit(assign_form::class, ['projectid' => $pid, 'revision' => 0, 'func' => 'expert',
            'user_expert' => $marta->id, 'combined' => 0, 'competence' => '', 'reason' => 'Carlos no puede seguir (ficticio).']);
        $this->assertNotNull($form->get_data());
        $form->process_dynamic_submission();
        $this->assertFalse(\local_crea\local\access\access_service::can(
            'validate_discipline',
            $pid,
            0,
            (int)$this->f->users['expert']->id
        ), 'Carlos loses access');
        $this->assertTrue($DB->record_exists('local_crea_act', ['projectid' => $pid, 'action' => 'reassign']));

        $this->setUser($this->f->users['di']);
        $this->expectException(access_denied::class);
        $this->submit(assign_form::class, ['projectid' => $pid, 'revision' => 1, 'func' => 'expert',
            'user_expert' => $this->f->users['di']->id, 'reason' => 'Manipulado.']);
    }

    /**
     * The leader records a declaration from the form; another leader cannot.
     *
     * Criterios: PA-C01-008A.
     *
     * @covers \local_crea\form\availability_form::process_dynamic_submission
     */
    public function test_availability_form(): void {
        $scopeid = (int)$this->f->scopea->id;
        $userid = (int)$this->f->users['supervisor']->id;
        $now = time();
        $date = ['day' => (int)userdate($now, '%d', cal::TIMEZONE), 'month' => (int)userdate($now, '%m', cal::TIMEZONE),
            'year' => (int)userdate($now, '%Y', cal::TIMEZONE)];

        $this->setUser($this->f->users['leader']);
        $form = $this->submit(availability_form::class, ['scopeid' => $scopeid, 'userid' => $userid,
            'availability' => 'Disponible desde el 10 dic (ficticio).', 'source' => '', 'timedeclared' => $date]);
        $this->assertNull($form->get_data(), 'The source is required');
        $form = $this->submit(availability_form::class, ['scopeid' => $scopeid, 'userid' => $userid,
            'availability' => 'Disponible desde el 10 dic (ficticio).', 'source' => 'Reunión (ficticio)', 'timedeclared' => $date]);
        $this->assertNotNull($form->get_data());
        $form->process_dynamic_submission();
        $current = \local_crea\local\enablement\availability_service::current($scopeid, $userid);
        $this->assertSame('Reunión (ficticio)', $current->source);

        $this->setUser($this->f->users['otherleader']);
        $this->expectException(access_denied::class);
        $this->submit(availability_form::class, ['scopeid' => $scopeid, 'userid' => $userid,
            'availability' => 'X', 'source' => 'Y', 'timedeclared' => $date]);
    }
}

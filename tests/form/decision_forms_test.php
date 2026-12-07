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

    /**
     * Antigravity S7: choosing as supervisor the expert of the project without the express combination
     * is said on the form, not by a technical error; with it and the competence the form passes.
     *
     * Criterios: PA-C01-004A.
     *
     * @covers \local_crea\form\assign_form::validation
     */
    public function test_assign_form_says_the_combination(): void {
        $pid = (int)$this->f->project->id;
        $carlos = (int)$this->f->users['expert']->id;
        $this->getDataGenerator()->get_plugin_generator('local_crea')->create_enablement(['scopeid' => $this->f->scopea->id,
            'userid' => $carlos, 'func' => 'supervisor']);

        $this->setUser($this->f->users['leader']);
        $data = ['projectid' => $pid, 'revision' => 0, 'func' => 'supervisor', 'user_supervisor' => $carlos,
            'combined' => 0, 'competence' => '', 'reason' => 'Cambio de supervisor (ficticio).'];
        $form = $this->submit(assign_form::class, $data);
        $this->assertNull($form->get_data());
        $errors = $form->validation($data, []);
        $this->assertSame(get_string('assign_combinedrequired', 'local_crea'), $errors['combined'] ?? null);

        $data['combined'] = 1;
        $data['competence'] = 'Magíster en pedagogía (ficticio).';
        $form = $this->submit(assign_form::class, $data);
        $this->assertNotNull($form->get_data());
        $this->assertSame([], $form->validation($data, []));
    }

    /**
     * Antigravity S7: a request resolved in another tab is said on the form of the stale tab, and
     * nothing changes.
     *
     * Criterios: PA-X-002B.
     *
     * @covers \local_crea\form\decide_institutional::validation
     */
    public function test_resolved_request_is_said_on_the_form(): void {
        global $DB;
        $pid = (int)$this->f->project->id;
        $this->setUser($this->f->users['di']);
        $id = \local_crea\local\decision\decision_service::request($pid, 0, 'suspend', 'Esperar un insumo (ficticio).');

        $this->setUser($this->f->users['supervisor']);
        $data = ['decisionid' => $id, 'projectid' => 0, 'revision' => 1, 'result' => 'reject',
            'reason' => 'No procede (ficticio).'];
        $form = $this->submit(decide_institutional::class, $data);
        $this->assertNotNull($form->get_data());
        $form->process_dynamic_submission();
        $status = $DB->get_field('local_crea_decision', 'status', ['id' => $id]);

        $data['result'] = 'authorize';
        $form = $this->submit(decide_institutional::class, $data);
        $this->assertNull($form->get_data(), 'The stale tab does not save');
        $this->assertSame(get_string('rule_notpending', 'local_crea'), $form->validation($data, [])['result'] ?? null);
        $this->assertSame($status, $DB->get_field('local_crea_decision', 'status', ['id' => $id]));
        $this->assertSame('active', $this->f->project()->mgmtstate);
    }

    /**
     * Antigravity S7: the history names a pending date request once, and links the evidence of a
     * request to suspend.
     *
     * Criterios: PA-C01-007A, PA-C01-009A.
     *
     * @covers \local_crea\output\project_history::export_for_template
     */
    public function test_history_once_and_with_evidence(): void {
        global $PAGE;
        $output = $PAGE->get_renderer('core');
        $pid = (int)$this->f->project->id;
        $this->setUser($this->f->users['di']);
        $target = cal::timestamp_of(cal::add_working_days(cal::today(), 25));
        \local_crea\local\schedule\schedule_service::request_general($pid, 0, $target, 'Más tiempo (ficticio).');
        $draftitemid = file_get_unused_draft_itemid();
        get_file_storage()->create_file_from_string([
            'contextid' => \context_user::instance($this->f->users['di']->id)->id, 'component' => 'user',
            'filearea' => 'draft', 'itemid' => $draftitemid, 'filepath' => '/', 'filename' => 'evidencia.pdf',
        ], '%PDF-1.4 ficticio');
        \local_crea\local\decision\decision_service::request(
            $pid,
            1,
            'suspend',
            'Esperar un insumo (ficticio).',
            '',
            $draftitemid
        );

        $history = (new project_history($pid, (int)$this->f->users['supervisor']->id))->export_for_template($output);
        $general = array_filter($history['items'], fn($i) => str_contains($i['text'], 'Más tiempo (ficticio).'));
        $this->assertCount(1, $general, 'The pending request appears once');
        $this->assertTrue(reset($general)['pending']);
        $suspend = array_values(array_filter($history['items'], fn($i) => $i['hasfiles']));
        $this->assertCount(1, $suspend);
        $this->assertSame('evidencia.pdf', $suspend[0]['files'][0]['name']);
        $html = $output->render_from_template('local_crea/project_history', $history);
        $this->assertStringContainsString('evidencia.pdf</a>', $html);
    }

    /**
     * «Gestión del proyecto» complete as in P2 (S7-14): Asignaciones with «Reasignar» only for the
     * leader, Solicitudes with «Revisar decisión» only for whoever decides, the history inline, and
     * nothing for a leader of another scope.
     *
     * Criterios: PA-C01-004A, PA-C01-009A.
     *
     * @covers \local_crea\output\project_gestion::export_for_template
     */
    public function test_project_gestion_as_p2(): void {
        global $PAGE;
        $output = $PAGE->get_renderer('core');
        $pid = (int)$this->f->project->id;
        $this->setUser($this->f->users['di']);
        $id = \local_crea\local\decision\decision_service::request($pid, 0, 'suspend', 'Esperar un insumo (ficticio).');

        $this->setUser($this->f->users['leader']);
        $leader = (new \local_crea\output\project_gestion($pid, (int)$this->f->users['leader']->id))
            ->export_for_template($output);
        $this->assertSame(['di', 'expert', 'supervisor'], array_column($leader['roles'], 'func'));
        $this->assertSame([true, true, true], array_column($leader['roles'], 'canassign'));
        $this->assertSame('', $leader['cantassign']);
        $this->assertCount(1, $leader['decisions']);
        $this->assertFalse($leader['decisions'][0]['candecide'], 'The leader reads; the supervisor decides (D5)');
        $this->assertTrue($leader['hasitems']);
        $html = $output->render_from_template('local_crea/project_gestion', $leader);
        $button = 'data-action="local_crea-assign" data-projectid="' . $pid . '" data-func="expert"';
        $this->assertStringContainsString($button, $html);
        $this->assertStringContainsString(get_string('gestion_requests', 'local_crea'), $html);
        $this->assertStringContainsString(get_string('gestion_historytitle', 'local_crea'), $html);

        $this->setUser($this->f->users['supervisor']);
        $sup = (new \local_crea\output\project_gestion($pid, (int)$this->f->users['supervisor']->id))
            ->export_for_template($output);
        $this->assertTrue($sup['decisions'][0]['candecide']);
        $this->assertSame($id, $sup['decisions'][0]['id']);
        $this->assertSame([false, false, false], array_column($sup['roles'], 'canassign'));
        $this->assertSame(get_string('gestion_assign_onlyleader', 'local_crea'), $sup['cantassign']);

        $this->setUser($this->f->users['otherleader']);
        $this->expectException(access_denied::class);
        new \local_crea\output\project_gestion($pid, (int)$this->f->users['otherleader']->id);
    }
}

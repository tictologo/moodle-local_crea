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

use local_crea\form\start_form;
use local_crea\local\access\access_denied;
use local_crea\local\access\rule_exception;
use local_crea\local\curricular\curricular_service;
use local_crea\tests\fixture;

/**
 * Start of development by the assigned DI (RF-C01-003, P2 «Inicio de desarrollo»).
 *
 * Criterios: PA-C01-003A, PA-C01-003B, PA-C02-001B.
 *
 * @package    local_crea
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_crea\local\project\start_service
 * @covers     \local_crea\form\start_form
 */
#[\PHPUnit\Framework\Attributes\CoversClass(start_service::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(start_form::class)]
final class start_service_test extends \advanced_testcase {
    /** @var fixture */
    private fixture $f;

    /** @var \stdClass Published template (fictitious, D7). */
    private \stdClass $template;

    /**
     * Load the fixture.
     */
    public static function setUpBeforeClass(): void {
        global $CFG;
        parent::setUpBeforeClass();
        require_once($CFG->dirroot . '/local/crea/tests/classes/fixture.php');
    }

    /**
     * VIR-024 programmed with every minimum of RF-C01-002; its planned start already passed.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->preventResetByRollback();
        $this->f = new fixture($this->getDataGenerator(), ['status' => 'programmed', 'prevstatus' => 'initiative',
            'unitname' => 'Facultad de Psicología (ficticia)', 'requester' => 'Dirección de programa (ficticia)',
            'purpose' => 'Virtualizar el curso (ficticio).', 'priority' => 'high', 'priorityreason' => 'Ficticia.',
            'kind' => 'virtualization', 'scopenote' => 'Curso completo (ficticio).', 'syllabusstate' => 'available',
            'assessment' => 'Valoración ficticia.', 'nodependencies' => 1]);
        $crea = $this->getDataGenerator()->get_plugin_generator('local_crea');
        $crea->create_commitment(['projectid' => $this->f->project->id, 'kind' => 'startplanned',
            'datecurrent' => time() - 5 * DAYSECS]);
        $crea->create_commitment(['projectid' => $this->f->project->id, 'kind' => 'general',
            'datecurrent' => time() + 60 * DAYSECS]);
        $this->template = $crea->create_template(['version' => 1, 'status' => 'published']);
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
     * The DI adopts a complete manual record with the published template.
     */
    private function adopt(): void {
        global $USER;
        $this->setUser($this->f->users['di']);
        $fields = [];
        foreach (curricular_service::FIELDS as $key => $rule) {
            $fields[$key] = ['value' => $rule['essential'] ? ($key === 'hours' ? '96' : 'Dato ficticio ' . $key) : '',
                'absent' => !$rule['essential']];
        }
        $draftitemid = file_get_unused_draft_itemid();
        get_file_storage()->create_file_from_string(['contextid' => \context_user::instance($USER->id)->id,
            'component' => 'user', 'filearea' => 'draft', 'itemid' => $draftitemid, 'filepath' => '/',
            'filename' => 'Syllabus_ficticio.pdf'], '%PDF-1.4 ficticio');
        $projectid = (int)$this->f->project->id;
        curricular_service::save_draft($projectid, $this->revision(), ['docversion' => 'v1 (ficticia)',
            'docdate' => make_timestamp(2026, 3, 10), 'fields' => $fields, 'draftitemid' => $draftitemid]);
        curricular_service::adopt_manual($projectid, $this->revision(), (int)$this->template->id, true);
    }

    /**
     * Programmed, DI assigned, syllabus adopted, no impediment: the DI confirms and the project is in
     * development with the real start, the DI and the date; no seed course is required.
     *
     * Criterios: PA-C01-003A.
     *
     * @covers \local_crea\local\project\start_service
     */
    public function test_start(): void {
        global $DB;
        $this->adopt();
        $project = $this->f->project();
        $this->assertSame([], start_service::failing($project));
        $before = time();
        start_service::start((int)$project->id, $this->revision());
        $project = $this->f->project();
        $this->assertSame('development', $project->status);
        $this->assertSame('programmed', $project->prevstatus);
        $this->assertGreaterThanOrEqual($before, (int)$project->timestarted);
        $acts = $DB->get_records('local_crea_act', ['projectid' => $project->id, 'action' => 'start_development']);
        $this->assertCount(1, $acts);
        $act = reset($acts);
        $this->assertSame('di', $act->func);
        $this->assertEquals($this->f->users['di']->id, $act->userid);
        $payload = json_decode($act->payload, true);
        $this->assertSame((int)curricular_service::adopted((int)$project->id)->id, $payload['curricularid']);
        $this->assertSame((int)$this->template->id, $payload['templateid']);
        // Design is open now; starting again is refused.
        $this->assertTrue(\local_crea\local\access\access_service::can('edit_design', (int)$project->id));
        try {
            start_service::start((int)$project->id, $this->revision());
            $this->fail('A project in development does not start again');
        } catch (access_denied | rule_exception $e) {
            $this->assertTrue(true);
        }
    }

    /**
     * The leader cannot start; the DI without an adopted file, with an impediment or with a pending
     * «El paquete no corresponde» cannot either; the past planned date starts nothing by itself.
     *
     * Criterios: PA-C01-003B, PA-C02-001B.
     *
     * @covers \local_crea\local\project\start_service
     */
    public function test_start_refusals(): void {
        global $DB;
        $projectid = (int)$this->f->project->id;
        foreach (['leader', 'expert', 'supervisor'] as $who) {
            $this->setUser($this->f->users[$who]);
            try {
                start_service::start($projectid, $this->revision());
                $this->fail($who . ' must not start');
            } catch (access_denied $e) {
                $this->assertInstanceOf(access_denied::class, $e);
            }
        }

        $this->setUser($this->f->users['di']);
        $attempt = function () use ($projectid): string {
            try {
                start_service::start($projectid, $this->revision());
            } catch (rule_exception $e) {
                return $e->rule;
            }
            return 'started';
        };
        $this->assertSame(['source', 'record', 'template'], start_service::failing($this->f->project()));
        $this->assertSame('startblocked', $attempt());

        $this->adopt();
        $dependency = $this->getDataGenerator()->get_plugin_generator('local_crea')->create_dependency([
            'projectid' => $projectid, 'statement' => 'Aprobación ficticia pendiente', 'impediment' => 1]);
        $this->assertSame(['impediment'], start_service::failing($this->f->project()));
        $this->assertSame('startblocked', $attempt());
        $DB->set_field('local_crea_dependency', 'status', 'resolved', ['id' => $dependency->id]);

        // An assignment that ended blocks as well.
        $DB->set_field('local_crea_assignment', 'timeend', time() - 1, ['id' => $this->f->assignments['supervisor']->id]);
        $this->assertSame(['people'], start_service::failing($this->f->project()));
        $DB->set_field('local_crea_assignment', 'timeend', 0, ['id' => $this->f->assignments['supervisor']->id]);

        // A holder whose functions became incompatible does not count (RN-005, S10-8).
        $this->getDataGenerator()->get_plugin_generator('local_crea')->create_assignment(['projectid' => $projectid,
            'userid' => $this->f->users['di']->id, 'func' => 'expert']);
        $conditions = start_service::conditions($this->f->project());
        $this->assertFalse($conditions['people']['pass']);
        $DB->set_field('local_crea_assignment', 'timeend', time() - 1, ['projectid' => $projectid,
            'userid' => $this->f->users['di']->id, 'func' => 'expert']);
        $this->assertSame([], start_service::failing($this->f->project()));

        // Nothing started by itself although the planned start passed.
        $this->assertSame('programmed', $this->f->project()->status);
        $this->assertSame(0, (int)$this->f->project()->timestarted);
        $this->assertSame(0, $DB->count_records('local_crea_act', ['projectid' => $projectid,
            'action' => 'start_development']));

        $old = $this->revision();
        $form = new start_form(null, null, 'post', '', [], true, start_form::mock_ajax_submit([
            'projectid' => $projectid, 'revision' => $old]), true);
        $this->assertTrue($form->is_validated());
        $form->process_dynamic_submission();
        $this->assertSame('development', $this->f->project()->status);
        // A second submission with the same revision changes nothing (RN-008).
        try {
            start_service::start($projectid, $old);
            $this->fail('A repeated start must be refused');
        } catch (access_denied | rule_exception $e) {
            $this->assertTrue(true);
        }
        $this->assertSame(1, $DB->count_records('local_crea_act', ['projectid' => $projectid,
            'action' => 'start_development']));
    }

    /**
     * The form refuses to validate while a condition fails.
     *
     * Criterios: PA-C01-003B.
     *
     * @covers \local_crea\form\start_form
     */
    public function test_form_blocks(): void {
        $this->setUser($this->f->users['di']);
        $projectid = (int)$this->f->project->id;
        $form = new start_form(null, null, 'post', '', [], true, start_form::mock_ajax_submit([
            'projectid' => $projectid, 'revision' => $this->revision()]), true);
        $this->assertFalse($form->is_validated());
        $this->assertSame('programmed', $this->f->project()->status);
    }
}

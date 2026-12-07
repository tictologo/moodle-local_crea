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
use local_crea\tests\fixture;

/**
 * Wizard «Registrar iniciativa» of P1 (RF-C01-001, RF-C01-002, decision S4-9).
 *
 * Criterios: PA-C01-001A, PA-C01-001B, PA-C01-002A, PA-C01-002B.
 *
 * @package    local_crea
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_crea\form\initiative_form
 */
#[\PHPUnit\Framework\Attributes\CoversClass(initiative_form::class)]
final class initiative_form_test extends \advanced_testcase {
    /** @var fixture */
    private fixture $f;

    /**
     * Build the fictitious cast and act as the leader of scope A.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->preventResetByRollback();
        $this->f = new fixture($this->getDataGenerator());
        $this->setUser($this->f->users['leader']);
    }

    /**
     * Submit the wizard as core_form_dynamic_form does.
     *
     * @param array $data Posted values.
     * @return initiative_form
     */
    private function form(array $data): initiative_form {
        initiative_form::mock_ajax_submit($data);
        $data = initiative_form::mock_generate_submit_keys($data);
        $form = new initiative_form(null, null, 'post', '', [], true, $data, true);
        $form->set_data_for_dynamic_submission();
        return $form;
    }

    /**
     * Data of INI-001 of the prototype canon (fictitious), without DI nor dates.
     *
     * @param array $more
     * @return array
     */
    private function initiative(array $more = []): array {
        return $more + [
            'projectid' => 0,
            'scopeid' => $this->f->scopea->id,
            'step' => 1,
            'title' => 'Introducción a la inteligencia artificial (ficticio)',
            'unitname' => 'Facultad de Ingeniería (ficticia)',
            'purpose' => 'Preparar una nueva oferta de formación continua.',
        ];
    }

    /**
     * Saving keeps an incomplete initiative to program, without DI nor date.
     *
     * Criterios: PA-C01-001A.
     *
     * @covers \local_crea\form\initiative_form::process_dynamic_submission
     */
    public function test_save_keeps_incomplete_initiative(): void {
        global $DB;

        $form = $this->form($this->initiative(['wizaction' => 'save']));
        $this->assertTrue($form->is_validated());
        $result = $form->process_dynamic_submission();
        $this->assertSame('saved', $result['result']);
        $project = $DB->get_record('local_crea_project', ['id' => $result['projectid']], '*', MUST_EXIST);
        $this->assertSame('initiative', $project->status);
        $this->assertSame('0', (string)$project->timestarted);
        $this->assertSame(0, $DB->count_records('local_crea_assignment', ['projectid' => $project->id]));
        $this->assertStringStartsWith('INI-', $project->code);
    }

    /**
     * A draft needs a name, a unit and a purpose; nothing is saved without them.
     *
     * Criterios: PA-C01-001B.
     *
     * @covers \local_crea\form\initiative_form::validation
     */
    public function test_draft_needs_name_unit_and_purpose(): void {
        global $DB;

        $form = $this->form($this->initiative(['wizaction' => 'save', 'title' => '', 'purpose' => '']));
        $this->assertFalse($form->is_validated());
        $html = $form->render();
        $this->assertStringContainsString(get_string('missing_title', 'local_crea'), $html);
        $this->assertSame(
            1,
            $DB->count_records('local_crea_project', ['scopeid' => $this->f->scopea->id]),
            'Only VIR-024 exists'
        );
    }

    /**
     * Confirming as Programado without minimums names what is missing, keeps the saved draft and
     * starts nothing.
     *
     * Criterios: PA-C01-001B, PA-C01-002B.
     *
     * @covers \local_crea\form\initiative_form::process_dynamic_submission
     */
    public function test_program_without_minimums_keeps_draft(): void {
        global $DB;

        $form = $this->form($this->initiative(['wizaction' => 'program', 'step' => 4]));
        $this->assertTrue($form->is_validated());
        $result = $form->process_dynamic_submission();
        $this->assertSame('missing', $result['result']);
        foreach (['requester', 'priority', 'scope', 'di', 'expert', 'syllabus', 'dates', 'assessment', 'dependencies'] as $code) {
            $this->assertContains($code, $result['missing']);
        }
        $project = $DB->get_record('local_crea_project', ['id' => $result['projectid']], '*', MUST_EXIST);
        $this->assertSame('initiative', $project->status, 'Still an initiative');
        $this->assertSame('Preparar una nueva oferta de formación continua.', $project->purpose, 'Draft kept');
        $this->assertSame('0', (string)$project->timestarted);

        // Step 4 shows every missing minimum.
        $html = $this->form(['projectid' => $project->id, 'step' => 4, 'missing' => implode(',', $result['missing'])])
            ->render();
        $this->assertStringContainsString(get_string('missing_assessment', 'local_crea'), $html);
        $this->assertStringContainsString(get_string('missing_dependencies', 'local_crea'), $html);
    }

    /**
     * With the DI assessment, a dependency with its responsible and a pending syllabus, the wizard
     * assigns DI and expert and programs; development does not start.
     *
     * Criterios: PA-C01-002A.
     *
     * @covers \local_crea\form\initiative_form::process_dynamic_submission
     */
    public function test_program_with_minimums(): void {
        global $DB;

        $start = make_timestamp(2027, 1, 11, 0, 0, 0, \core_date::get_server_timezone());
        $general = make_timestamp(2027, 3, 19, 0, 0, 0, \core_date::get_server_timezone());
        $form = $this->form($this->initiative([
            'wizaction' => 'program',
            'step' => 4,
            'requester' => 'Dirección de programa (ficticia)',
            'priority' => 'high',
            'priorityreason' => 'Solicitud institucional ficticia.',
            'kind' => 'virtualization',
            'scopenote' => 'Curso nuevo de cuatro módulos.',
            'diid' => $this->f->users['di']->id,
            'expertid' => $this->f->users['expert']->id,
            'syllabusstate' => 'pending',
            'academichours' => '40',
            'depstatement' => 'Confirmar el syllabus aprobado.',
            'depresponsible' => 'Dirección de programa (ficticia)',
            'depcondition' => 'Syllabus aprobado recibido.',
            'startplanned_ts' => $start,
            'generaldate_ts' => $general,
            'assessment' => 'El DI revisó su disponibilidad y la del experto.',
        ]));
        $this->assertTrue($form->is_validated());
        $result = $form->process_dynamic_submission();
        $this->assertSame('programmed', $result['result'], implode(',', $result['missing']));

        $project = $DB->get_record('local_crea_project', ['id' => $result['projectid']], '*', MUST_EXIST);
        $this->assertSame('programmed', $project->status);
        $this->assertSame('pending', $project->syllabusstate);
        $this->assertSame('0', (string)$project->timestarted, 'Programming does not start development');
        $this->assertSame('4000', (string)$project->academichours);
        $holders = $DB->get_records_menu('local_crea_assignment', ['projectid' => $project->id], '', 'func, userid');
        $this->assertEquals(['di' => $this->f->users['di']->id, 'expert' => $this->f->users['expert']->id], $holders);
        $general = $DB->get_record('local_crea_commitment', ['projectid' => $project->id, 'kind' => 'general']);
        $this->assertSame((string)$general->datecurrent, (string)$general->dateoriginal);
        $this->assertTrue($DB->record_exists('local_crea_act', ['projectid' => $project->id, 'action' => 'program',
            'userid' => $this->f->users['leader']->id]));
    }

    /**
     * The DI and the expert cannot be the same person (RN-005).
     *
     * Criterios: PA-C01-002B.
     *
     * @covers \local_crea\form\initiative_form::validation
     */
    public function test_di_and_expert_differ(): void {
        $form = $this->form($this->initiative(['wizaction' => 'save', 'step' => 2,
            'diid' => $this->f->users['di']->id, 'expertid' => $this->f->users['di']->id]));
        $this->assertFalse($form->is_validated());
    }

    /**
     * Only a leader of the scope opens the wizard; a person of another scope is denied.
     *
     * Criterios: PA-X-001B.
     *
     * @covers \local_crea\form\initiative_form::check_access_for_dynamic_submission
     */
    public function test_only_the_leader_of_the_scope(): void {
        $this->setUser($this->f->users['otherleader']);
        $this->expectException(access_denied::class);
        $this->form($this->initiative(['wizaction' => 'save']));
    }

    /**
     * A form opened before another write is stale: the revision travels with it and nothing it carries
     * overwrites the newer draft (RN-023, S9-8, Codex H1).
     *
     * Criterios: PA-C01-001A, PA-C01-002B.
     *
     * @covers \local_crea\form\initiative_form::process_dynamic_submission
     */
    public function test_stale_form_changes_nothing(): void {
        global $DB;

        $result = $this->form($this->initiative(['wizaction' => 'save']))->process_dynamic_submission();
        $projectid = (int)$result['projectid'];
        $opened = (int)$DB->get_field('local_crea_project', 'revision', ['id' => $projectid]);
        // Another leader saves a new title meanwhile.
        \local_crea\local\project\project_service::save_initiative($projectid, $opened, ['title' => 'Título nuevo (ficticio)']);
        $acts = $DB->count_records('local_crea_act', ['projectid' => $projectid]);

        $old = $this->initiative(['wizaction' => 'save', 'projectid' => $projectid, 'revision' => $opened,
            'title' => 'Título anterior (ficticio)', 'diid' => $this->f->users['di']->id]);
        try {
            $this->form($old)->process_dynamic_submission();
            $this->fail('A stale form was saved');
        } catch (\local_crea\local\access\rule_exception $e) {
            $this->assertSame('stale', $e->rule);
        }
        $this->assertSame('Título nuevo (ficticio)', $DB->get_field('local_crea_project', 'title', ['id' => $projectid]));
        $this->assertSame($acts, $DB->count_records('local_crea_act', ['projectid' => $projectid]));
        $this->assertSame(0, $DB->count_records('local_crea_assignment', ['projectid' => $projectid]));
    }

    /**
     * Changing only the DI of a saved initiative assigns them (the unchanged project is not an error),
     * and saving again with nothing changed ends as saved (S9-8, Codex H11).
     *
     * Criterios: PA-C01-001A, PA-C01-004A.
     *
     * @covers \local_crea\form\initiative_form::process_dynamic_submission
     */
    public function test_change_only_the_holder(): void {
        global $DB;

        $result = $this->form($this->initiative(['wizaction' => 'save']))->process_dynamic_submission();
        $projectid = (int)$result['projectid'];
        $revision = (int)$DB->get_field('local_crea_project', 'revision', ['id' => $projectid]);
        $result = $this->form($this->initiative(['wizaction' => 'save', 'projectid' => $projectid,
            'revision' => $revision, 'diid' => $this->f->users['di']->id]))->process_dynamic_submission();
        $this->assertSame('saved', $result['result']);
        $this->assertTrue($DB->record_exists('local_crea_assignment', ['projectid' => $projectid,
            'userid' => $this->f->users['di']->id, 'func' => 'di', 'timeend' => 0]));
        $this->assertSame($revision + 1, (int)$DB->get_field('local_crea_project', 'revision', ['id' => $projectid]));

        $result = $this->form($this->initiative(['wizaction' => 'save', 'projectid' => $projectid,
            'revision' => $revision + 1, 'diid' => $this->f->users['di']->id]))->process_dynamic_submission();
        $this->assertSame('saved', $result['result']);
        $this->assertSame($revision + 1, (int)$DB->get_field('local_crea_project', 'revision', ['id' => $projectid]));
    }

    /**
     * A retry of the same registration returns the initiative already created; another operation with
     * equal data is another demand; a key of someone else is refused (S9-9, Codex H2).
     *
     * Criterios: PA-C01-001A, PA-X-002B.
     *
     * @covers \local_crea\form\initiative_form::process_dynamic_submission
     * @covers \local_crea\local\project\project_service::register
     */
    public function test_retry_returns_the_same_initiative(): void {
        global $DB;

        $key = 'op' . random_string(20);
        $first = $this->form($this->initiative(['wizaction' => 'save', 'operation' => $key]))->process_dynamic_submission();
        $again = $this->form($this->initiative(['wizaction' => 'save', 'operation' => $key]))->process_dynamic_submission();
        $this->assertSame($first['projectid'], $again['projectid']);
        $this->assertSame(1, $DB->count_records('local_crea_act', ['action' => 'register', 'projectid' => $first['projectid']]));
        $this->assertSame(1, $DB->count_records('local_crea_operation', ['operation' => $key]));

        $other = $this->form($this->initiative(['wizaction' => 'save', 'operation' => 'op' . random_string(20)]))
            ->process_dynamic_submission();
        $this->assertNotSame($first['projectid'], $other['projectid'], 'Equal data, another demand');

        // A fresh wizard carries a new key of its own.
        $html = $this->form(['projectid' => 0, 'scopeid' => $this->f->scopea->id])->render();
        $this->assertMatchesRegularExpression('/name="operation"[^>]*value="[A-Za-z0-9]{32}"/', $html);

        $this->setUser($this->f->users['otherleader']);
        $inb = $DB->count_records('local_crea_project', ['scopeid' => $this->f->scopeb->id]);
        try {
            \local_crea\local\project\project_service::register((int)$this->f->scopeb->id, ['title' => 'X (ficticio)',
                'unitname' => 'Y (ficticia)', 'purpose' => 'Z.'], $key);
            $this->fail('Took the operation of someone else');
        } catch (\local_crea\local\access\rule_exception $e) {
            $this->assertSame('duplicate', $e->rule);
        }
        $this->assertSame($inb, $DB->count_records('local_crea_project', ['scopeid' => $this->f->scopeb->id]));
    }
}

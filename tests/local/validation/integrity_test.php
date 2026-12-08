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

namespace local_crea\local\validation;

use local_crea\local\access\access_denied;
use local_crea\local\access\rule_exception;
use local_crea\local\design\activity_service;
use local_crea\local\design\module_service;
use local_crea\local\curricular\curricular_service;
use local_crea\local\design\transversal_service;
use local_crea\local\evidence\snapshot;
use local_crea\output\validation_view;
use local_crea\tests\design_fixture;

/**
 * Integrity and dependencies of the fixed copies (Codex S16–S18 H1–H5): a damaged copy admits no decision and
 * leaves an integrity alert; each copy depends only on what it shows (its objective, the template of its scope,
 * the names of the modules, the activity a need belongs to), so a new source or template that does not touch it
 * keeps it current with an explicit link to the adoption; a carried conformity keeps its author. Every datum is
 * fictitious (D7).
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_crea\local\validation\validation_service
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\local_crea\local\validation\validation_service::class)]
final class integrity_test extends \advanced_testcase {
    /** @var design_fixture */
    private design_fixture $f;

    /** @var \stdClass Lesson of Explora of module 1. */
    private \stdClass $lesson;

    /**
     * Load the fixture.
     */
    public static function setUpBeforeClass(): void {
        global $CFG;
        parent::setUpBeforeClass();
        require_once($CFG->dirroot . '/local/crea/tests/classes/design_fixture.php');
    }

    /**
     * VIR-024 (ficticio) in development; module 1 (48 h) complete: a lesson with a page in Explora, a forum in
     * Comparte and a summative assignment in Demuestra, 16 h each, with intention and orientation.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->preventResetByRollback();
        $this->f = new design_fixture($this->getDataGenerator());
        $this->f->start();
        $this->setUser($this->f->users['di']);
        $id = (int)$this->f->project->id;
        $uuid = $this->module(0)->uuid;
        $this->lesson = activity_service::save_lesson($id, $this->rev(), $uuid, '', ['title' => 'Lección ficticia',
            'intention' => 'Intención ficticia.', 'hours' => 1600, 'orientation' => 'Orientación ficticia.']);
        activity_service::save_page($id, $this->rev(), $this->lesson->uuid, '', ['title' => 'Página ficticia',
            'intention' => 'Propósito ficticio.']);
        activity_service::save_activity($id, $this->rev(), $uuid, 'share', '', ['title' => 'Foro ficticio',
            'intention' => 'Intención ficticia.', 'hours' => 1600, 'modkind' => 'forum', 'modality' => 'collaborative',
            'evaluative' => 'formative', 'orientation' => 'Orientación ficticia.', 'criteria' => '', 'weight' => 0]);
        activity_service::save_activity($id, $this->rev(), $uuid, 'demonstrate', '', ['title' => 'Evidencia ficticia',
            'intention' => 'Intención ficticia.', 'hours' => 1600, 'modkind' => 'assign', 'modality' => 'individual',
            'evaluative' => 'summative', 'orientation' => 'Orientación ficticia.', 'criteria' => 'Criterio ficticio.',
            'weight' => 2667]);
    }

    /**
     * Current revision of VIR-024.
     *
     * @return int
     */
    private function rev(): int {
        return (int)$this->f->project()->revision;
    }

    /**
     * A module by position (0-based), read again.
     *
     * @param int $i
     * @return \stdClass
     */
    private function module(int $i): \stdClass {
        return module_service::modules((int)$this->f->project->id)[$i];
    }

    /**
     * Act as one person of the fixture.
     *
     * @param string $who
     */
    private function as(string $who): void {
        $this->setUser($this->f->users[$who]);
    }

    /**
     * Assert that a call is refused with a rule.
     *
     * @param string $rule
     * @param callable $call
     */
    private function assert_rule(string $rule, callable $call): void {
        try {
            $call();
            $this->fail('Expected rule ' . $rule);
        } catch (rule_exception $e) {
            $this->assertSame($rule, $e->rule);
        }
    }

    /**
     * Assert that a call is refused by the access policy and writes nothing.
     *
     * @param callable $call
     */
    private function assert_denied(callable $call): void {
        global $DB;
        $acts = $DB->count_records('local_crea_act');
        try {
            $call();
            $this->fail('Expected access_denied');
        } catch (access_denied $e) {
            $this->assertSame($acts, $DB->count_records('local_crea_act'));
        }
    }

    /**
     * Present module 1 and give the disciplinary conformity.
     *
     * @return \stdClass The version.
     */
    private function present_and_disc(): \stdClass {
        $id = (int)$this->f->project->id;
        $this->as('di');
        $version = validation_service::present_module($id, $this->rev(), $this->module(0)->uuid);
        $this->as('expert');
        validation_service::conform_module($id, $this->rev(), (int)$version->id, 'disc');
        return $version;
    }

    /**
     * A copy whose JSON or whose file no longer matches its fingerprint admits no conformity, return or approval;
     * nothing is written but one integrity alert, the copy is kept as it is and the state tells it apart from a
     * change of the design.
     *
     * Criterios: PA-C03-007B.
     *
     * @covers \local_crea\local\validation\validation_service::conform_module
     * @covers \local_crea\local\validation\validation_service::return_module
     * @covers \local_crea\local\validation\validation_service::state
     */
    public function test_damaged_copy(): void {
        global $DB;
        $id = (int)$this->f->project->id;
        $version = $this->present_and_disc();

        // The file of the copy is damaged: its fingerprint no longer matches.
        $file = $DB->get_record('local_crea_file', ['objecttype' => 'version', 'objectid' => $version->id,
            'purpose' => 'snapshot']);
        $DB->set_field('local_crea_file', 'sha256', str_repeat('0', 64), ['id' => $file->id]);
        $this->as('supervisor');
        $acts = $DB->count_records('local_crea_act');
        $revision = $this->rev();
        $this->assert_rule('copydamaged', fn() => validation_service::conform_module(
            $id,
            $this->rev(),
            (int)$version->id,
            'ped'
        ));
        $this->assert_rule('copydamaged', fn() => validation_service::return_module(
            $id,
            $this->rev(),
            (int)$version->id,
            'ped',
            'module',
            ['category' => 'ped', 'severity' => 'blocking', 'statement' => 'Hallazgo ficticio.']
        ));
        $this->assertSame('presented', $DB->get_field('local_crea_version', 'status', ['id' => $version->id]));
        $this->assertSame($revision, $this->rev());
        // One alert only, however many times it is refused.
        $this->assertSame($acts + 1, $DB->count_records('local_crea_act'));
        $alert = $DB->get_record('local_crea_act', ['action' => 'version_altered']);
        $this->assertEquals($version->id, $alert->objectid);
        $this->assertSame('service', $alert->func);
        $this->assertFalse($DB->record_exists('local_crea_act', ['action' => 'approve']));
        $DB->set_field('local_crea_file', 'sha256', $file->sha256, ['id' => $file->id]);

        // The JSON of the row is damaged: the state says damaged (not changed) and nothing is decided.
        $DB->set_field('local_crea_version', 'snapshot', '{"altered":true}', ['id' => $version->id]);
        $state = validation_service::module_state($this->module(0));
        $this->assertTrue($state['damaged']);
        $this->assertFalse($state['changed']);
        $this->assert_rule('copydamaged', fn() => validation_service::conform_module(
            $id,
            $this->rev(),
            (int)$version->id,
            'ped'
        ));
        $this->assertSame('{"altered":true}', $DB->get_field('local_crea_version', 'snapshot', ['id' => $version->id]));
        $this->assertSame(1, $DB->count_records('local_crea_act', ['action' => 'conform']));
        $this->assertFalse($DB->record_exists('local_crea_act', ['action' => 'approve']));
    }

    /**
     * A new curricular source that changes only the objective of module 2 keeps module 1 approved, with an act
     * «keep» linked to the adoption; module 2 is reviewed again. A template adopted only for the presentation
     * keeps every module; a template for everything does not.
     *
     * Criterios: PA-C03-007B, PA-C02-003A, PA-C02-005A.
     *
     * @covers \local_crea\local\validation\validation_service::keep
     * @covers \local_crea\local\validation\validation_service::module_content
     * @covers \local_crea\local\validation\validation_service::template_data
     */
    public function test_localized_impact(): void {
        global $DB;
        $id = (int)$this->f->project->id;
        $version = $this->present_and_disc();
        $this->as('supervisor');
        validation_service::conform_module($id, $this->rev(), (int)$version->id, 'ped');
        $this->assertSame('approved', validation_service::module_state($this->module(0))['status']);
        $crea = $this->getDataGenerator()->get_plugin_generator('local_crea');

        // The transcription of the second essential objective is corrected.
        $this->as('di');
        curricular_service::correct_transcription($id, $this->rev(), 'essentials', implode("\n", [
            'Comprender los fundamentos del aprendizaje (ficticio).', 'Aplicar teorías del aprendizaje (corregido, ficticio).',
            'Diseñar una intervención educativa (ficticio).']), 'Errata ficticia.');
        $state = validation_service::module_state($this->module(0));
        $this->assertSame('approved', $state['status']);
        $this->assertSame(['disc', 'ped'], array_keys($state['conf']));
        $keep = $DB->get_record('local_crea_act', ['action' => 'keep', 'objectid' => $version->id]);
        $this->assertSame('source', $keep->result);
        $adoption = $DB->get_record('local_crea_act', ['action' => 'correct_source']);
        $this->assertEquals($adoption->id, json_decode($keep->payload, true)['adoption']);

        // A template only for the presentation keeps the module; one for everything asks for a new review.
        $v2 = $crea->create_template(['version' => 2, 'status' => 'published']);
        $v3 = $crea->create_template(['version' => 3, 'status' => 'published']);
        $before = validation_service::component_content($id, 'presentation');
        curricular_service::adopt_other_template($id, $this->rev(), (int)$v2->id, 'presentation', 'Motivo ficticio.');
        $this->assertSame('approved', validation_service::module_state($this->module(0))['status']);
        $this->assertSame(2, $DB->count_records('local_crea_act', ['action' => 'keep', 'objectid' => $version->id]));
        $this->assertNotEquals($before['template'], validation_service::component_content($id, 'presentation')['template']);
        curricular_service::adopt_other_template($id, $this->rev(), (int)$v3->id, 'all', 'Motivo ficticio.');
        $this->assertSame('changed', validation_service::module_state($this->module(0))['status']);
        $this->assertSame(2, $DB->count_records('local_crea_act', ['action' => 'keep', 'objectid' => $version->id]));

        // The first objective changes: module 1 depends on it.
        $this->assertNotNull(validation_service::objective_data($id, 'm1'));
        $this->assertNull(validation_service::objective_data($id, 'no-such'));
    }

    /**
     * What a component shows is what its copy fixes: the name of a module (presentation, guide) and the statement
     * of an objective (assessment system).
     *
     * Criterios: PA-C03-007B, PA-C03-009A.
     *
     * @covers \local_crea\local\validation\validation_service::component_content
     */
    public function test_component_dependencies(): void {
        global $DB;
        $id = (int)$this->f->project->id;
        $before = [];
        foreach (validation_service::COMPONENTS as $kind) {
            $before[$kind] = validation_service::component_content($id, $kind);
        }
        $DB->set_field('local_crea_module', 'title', 'Fundamentos (renombrado, ficticio)', ['id' => $this->module(0)->id]);
        foreach (['presentation', 'guide', 'evaluation'] as $kind) {
            $this->assertNotEquals($before[$kind], validation_service::component_content($id, $kind), $kind);
        }
        $after = validation_service::component_content($id, 'evaluation');
        $this->as('di');
        curricular_service::correct_transcription(
            $id,
            $this->rev(),
            'transversals',
            'Comunicar con precisión (ficticio).',
            'Errata ficticia.'
        );
        $this->assertNotEquals($after, validation_service::component_content($id, 'evaluation'));
    }

    /**
     * The copy of a module fixes the activity each need belongs to by its identity: moving the need to another
     * activity of the module asks for a new version.
     *
     * Criterios: PA-C03-007B, PA-C03-009A.
     *
     * @covers \local_crea\local\validation\validation_service::module_content
     */
    public function test_need_activity(): void {
        global $DB;
        $id = (int)$this->f->project->id;
        $module = $this->module(0);
        $crea = $this->getDataGenerator()->get_plugin_generator('local_crea');
        $need = $crea->create_need(['projectid' => $id, 'moduleid' => $module->id, 'title' => 'Video ficticio']);
        $DB->set_field('local_crea_need', 'activityid', $this->lesson->id, ['id' => $need->id]);
        $content = validation_service::module_content($module);
        $this->assertSame($this->lesson->uuid, $content['needs'][0]['activity']);
        $forum = $DB->get_record('local_crea_activity', ['moduleid' => $module->id, 'moment' => 'share']);
        $DB->set_field('local_crea_need', 'activityid', $forum->id, ['id' => $need->id]);
        $this->assertSame($forum->uuid, validation_service::module_content($module)['needs'][0]['activity']);
        // An activity of another module is never cited as the use of this need.
        $foreign = $crea->create_activity(['moduleid' => $this->module(1)->id, 'moment' => 'share', 'title' => 'Foro ajeno']);
        $DB->set_field('local_crea_need', 'activityid', $foreign->id, ['id' => $need->id]);
        $this->assertNull(validation_service::module_content($module)['needs'][0]['activity']);
    }

    /**
     * Two editorial changes in a row: both conformities stay attributed to the expert and the supervisor who gave
     * them, never to the DI who carried them; the view shows both.
     *
     * Criterios: PA-C03-007A.
     *
     * @covers \local_crea\local\validation\validation_service::root
     * @covers \local_crea\output\validation_view
     */
    public function test_carry_chain(): void {
        global $DB;
        $id = (int)$this->f->project->id;
        $version = $this->present_and_disc();
        $this->as('supervisor');
        validation_service::conform_module($id, $this->rev(), (int)$version->id, 'ped');
        $this->as('di');
        foreach (['Lección ficticia (redacción)', 'Lección ficticia (redacción 2)'] as $title) {
            activity_service::save_lesson(
                $id,
                $this->rev(),
                $this->module(0)->uuid,
                $this->lesson->uuid,
                ['title' => $title,
                'intention' => 'Intención ficticia.', 'hours' => 1600, 'orientation' => 'Orientación ficticia.'],
                ['class' => 'editorial', 'reason' => 'Errata ficticia.']
            );
        }
        $state = validation_service::module_state($this->module(0));
        $this->assertSame(3, (int)$state['version']->version);
        $expert = (int)$this->f->users['expert']->id;
        $supervisor = (int)$this->f->users['supervisor']->id;
        $this->assertSame($expert, (int)validation_service::root($state['conf']['disc'])->userid);
        $this->assertSame($supervisor, (int)validation_service::root($state['conf']['ped'])->userid);
        $payload = json_decode($state['conf']['disc']->payload, true);
        $this->assertSame($expert, $payload['by']);
        $this->assertSame((int)$this->f->users['di']->id, (int)$state['conf']['disc']->userid);
        $this->assertSame(4, $DB->count_records('local_crea_act', ['action' => 'carry', 'objecttype' => 'version']));
    }

    /**
     * The expert + supervisor combination (RN-006): without competence assigned expressly, the same person decides
     * nothing; with it, each function is a separate act on the same copy and the approval cites both.
     *
     * Criterios: PA-C03-007A, PA-C03-007B.
     *
     * @covers \local_crea\local\validation\validation_service::conform_module
     */
    public function test_combined_functions(): void {
        global $DB;
        $id = (int)$this->f->project->id;
        $crea = $this->getDataGenerator()->get_plugin_generator('local_crea');
        $this->as('di');
        $version = validation_service::present_module($id, $this->rev(), $this->module(0)->uuid);
        $supervisor = $this->f->users['supervisor'];
        $crea->create_enablement(['scopeid' => $this->f->scopea->id, 'userid' => $supervisor->id, 'func' => 'expert']);
        $DB->delete_records('local_crea_assignment', ['projectid' => $id, 'func' => 'expert']);
        $expert = $crea->create_assignment(['projectid' => $id, 'userid' => $supervisor->id, 'func' => 'expert']);
        $this->as('supervisor');
        $this->assert_denied(fn() => validation_service::conform_module($id, $this->rev(), (int)$version->id, 'disc'));
        $this->assert_denied(fn() => validation_service::conform_module($id, $this->rev(), (int)$version->id, 'ped'));

        $DB->update_record('local_crea_assignment', (object)['id' => $expert->id, 'combined' => 1,
            'competence' => 'Competencia disciplinar ficticia.']);
        validation_service::conform_module($id, $this->rev(), (int)$version->id, 'disc');
        $this->assertSame('presented', validation_service::module_state($this->module(0))['status']);
        $second = validation_service::conform_module($id, $this->rev(), (int)$version->id, 'ped');
        $this->assertNotNull($second['approved']);
        $acts = $DB->get_records('local_crea_act', ['action' => 'conform', 'objectid' => $version->id], 'id');
        $this->assertSame(['disc', 'ped'], array_values(array_map(fn($a) => $a->result, $acts)));
        $this->assertSame([(int)$supervisor->id], array_values(array_unique(array_map(fn($a) => (int)$a->userid, $acts))));
        $approve = $DB->get_record('local_crea_act', ['action' => 'approve', 'objectid' => $version->id]);
        $this->assertSame(array_keys($acts), json_decode($approve->payload, true)['conformities']);
    }
}

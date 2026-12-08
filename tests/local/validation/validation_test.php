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

use local_crea\form\conformity_form;
use local_crea\form\decide_form;
use local_crea\form\present_form;
use local_crea\local\access\access_denied;
use local_crea\local\access\rule_exception;
use local_crea\local\design\activity_service;
use local_crea\local\design\module_service;
use local_crea\local\design\transversal_service;
use local_crea\local\evidence\snapshot;
use local_crea\output\ficha;
use local_crea\tests\design_fixture;

/**
 * Presenting and validating the design by version (RF-C03-007, HU-C03-007, UI-C03-004, P6): the DI presents a
 * consistent module with its fixed copy; the expert and the designated supervisor decide on that copy, each
 * with their own function; both current conformities approve by rule and authorise the characterised needs
 * keeping their identity (RN-002, RN-003, RN-006, RN-010, RN-012, RN-027, RN-028). Every datum is fictitious (D7).
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_crea\local\validation\validation_service
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\local_crea\local\validation\validation_service::class)]
final class validation_test extends \advanced_testcase {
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
     * The DI presents a consistent module; the expert gives the disciplinary conformity and then the designated
     * supervisor the pedagogical one on the same copy: the version is approved by rule in the same transaction,
     * and the characterised need of the module is authorised with its identifier. Neither the DI nor another
     * function can present or decide for someone else.
     *
     * Criterios: PA-C03-007A, PA-C03-005A.
     *
     * @covers \local_crea\local\validation\validation_service::present_module
     * @covers \local_crea\local\validation\validation_service::conform_module
     * @covers \local_crea\local\validation\validation_service::consistency
     * @covers \local_crea\local\validation\validation_service::module_state
     * @covers \local_crea\local\evidence\snapshot::present
     */
    public function test_present_conform_and_approve(): void {
        global $DB;
        $id = (int)$this->f->project->id;
        $module = $this->module(0);
        $crea = $this->getDataGenerator()->get_plugin_generator('local_crea');
        $need = $crea->create_need(['projectid' => $id, 'moduleid' => $module->id, 'title' => 'Video ficticio',
            'characterization' => 'Caracterización ficticia.']);
        foreach (validation_service::consistency($module) as $item) {
            $this->assertTrue($item['ok'], $item['code']);
        }
        $this->assertSame('none', validation_service::module_state($module)['status']);

        // Neither the expert nor the supervisor present; the DI does not decide.
        $this->as('expert');
        $this->assert_denied(fn() => validation_service::present_module($id, $this->rev(), $module->uuid));
        $this->as('di');
        $version = validation_service::present_module($id, $this->rev(), $module->uuid);
        $this->assertSame(1, (int)$version->version);
        $this->assertSame('presented', $version->status);
        $this->assertSame(1, (int)$this->module(0)->version);
        $this->assertTrue(snapshot::verify($version));
        $act = $DB->get_record('local_crea_act', ['id' => $version->actid]);
        $this->assertSame('present', $act->action);
        $this->assertSame('di', $act->func);
        $this->assert_denied(fn() => validation_service::conform_module($id, $this->rev(), (int)$version->id, 'disc'));
        // A second presentation of the same content is refused.
        $this->assert_rule('presentunchanged', fn() => validation_service::present_module($id, $this->rev(), $module->uuid));

        // The supervisor cannot give the disciplinary conformity, nor the expert the pedagogical one.
        $this->as('supervisor');
        $this->assert_denied(fn() => validation_service::conform_module($id, $this->rev(), (int)$version->id, 'disc'));
        $this->as('expert');
        $this->assert_denied(fn() => validation_service::conform_module($id, $this->rev(), (int)$version->id, 'ped'));
        $first = validation_service::conform_module($id, $this->rev(), (int)$version->id, 'disc', 'Nota ficticia.');
        $this->assertNull($first['approved']);
        $this->assertSame('presented', $first['version']->status);
        $this->assert_rule('conformitygiven', fn() => validation_service::conform_module(
            $id,
            $this->rev(),
            (int)$version->id,
            'disc'
        ));
        $this->assertSame('projected', $DB->get_field('local_crea_need', 'status', ['id' => $need->id]));

        $this->as('supervisor');
        $second = validation_service::conform_module($id, $this->rev(), (int)$version->id, 'ped');
        $this->assertSame([$need->uuid], $second['approved']['needs']);
        $this->assertSame('approved', $second['version']->status);
        $authorised = $DB->get_record('local_crea_need', ['id' => $need->id]);
        $this->assertSame('authorized', $authorised->status);
        $this->assertSame($need->uuid, $authorised->uuid);
        $approve = $DB->get_record('local_crea_act', ['objecttype' => 'version', 'objectid' => $version->id,
            'action' => 'approve']);
        $this->assertSame('rule', $approve->result);
        $conforms = $DB->get_records('local_crea_act', ['objecttype' => 'version', 'objectid' => $version->id,
            'action' => 'conform'], 'id ASC');
        $this->assertSame(['expert', 'supervisor'], array_values(array_map(fn($a) => $a->func, $conforms)));
        $this->assertSame('Nota ficticia.', reset($conforms)->reason);

        $state = validation_service::module_state($this->module(0));
        $this->assertSame('approved', $state['status']);
        $this->assertSame(['disc', 'ped'], array_keys($state['conf']));
        $this->as('di');
        $this->assert_rule('presentapproved', fn() => validation_service::present_module($id, $this->rev(), $module->uuid));
        $view = (new ficha($this->f->project(), (int)$this->f->users['di']->id, new \moodle_url('/local/crea/index.php'), ''))
            ->decisions();
        $this->assertSame(['val_res_approved', 'val_conforme', 'val_conforme', 'val_res_presented'], array_map(
            fn($r) => array_search($r['res'], [
                'val_res_approved' => get_string('val_res_approved', 'local_crea'),
                'val_conforme' => get_string('val_conforme', 'local_crea'),
                'val_res_presented' => get_string('val_res_presented', 'local_crea'),
            ], true),
            $view['rows']
        ));
    }

    /**
     * Validating without a presentation, on a copy superseded by a change, twice, or with an inconsistent
     * proposal is refused and writes nothing; a conformity on an earlier version is not reused for the next
     * one, which stays as an antecedent.
     *
     * Criterios: PA-C03-007B.
     *
     * @covers \local_crea\local\validation\validation_service::conform_module
     * @covers \local_crea\local\validation\validation_service::present_module
     * @covers \local_crea\local\validation\validation_service::state
     */
    public function test_refusals_and_superseded_copy(): void {
        global $DB;
        $id = (int)$this->f->project->id;
        $module = $this->module(0);
        // Module 2 is empty: inconsistent, never presented.
        $this->assert_rule('presentinconsistent', fn() => validation_service::present_module(
            $id,
            $this->rev(),
            $this->module(1)->uuid
        ));
        $this->assertSame(0, $DB->count_records('local_crea_version'));

        $v1 = validation_service::present_module($id, $this->rev(), $module->uuid);
        $this->as('expert');
        validation_service::conform_module($id, $this->rev(), (int)$v1->id, 'disc');

        // The DI changes the design: the copy v1 no longer matches and cannot be validated.
        $this->as('di');
        activity_service::save_lesson(
            $id,
            $this->rev(),
            $module->uuid,
            $this->lesson->uuid,
            ['title' => 'Lección ficticia',
            'intention' => 'Intención ajustada (ficticia).', 'hours' => 1600, 'orientation' => 'Orientación ficticia.'],
            ['class' => 'didactic', 'reason' => 'Motivo ficticio.']
        );
        $state = validation_service::module_state($this->module(0));
        $this->assertSame('changed', $state['status']);
        $this->assertSame(2, $state['number']);
        $this->assertSame([], $state['conf']);
        $this->assertArrayHasKey('disc', $state['previous']);
        $this->as('supervisor');
        $acts = $DB->count_records('local_crea_act');
        $this->assert_rule('versionsuperseded', fn() => validation_service::conform_module(
            $id,
            $this->rev(),
            (int)$v1->id,
            'ped'
        ));
        $this->assertSame($acts, $DB->count_records('local_crea_act'));

        // Version 2 is presented: v1 is superseded and validating it is stale; the old conformity is not reused.
        $this->as('di');
        $v2 = validation_service::present_module($id, $this->rev(), $module->uuid);
        $this->assertSame(2, (int)$v2->version);
        $this->assertSame('superseded', $DB->get_field('local_crea_version', 'status', ['id' => $v1->id]));
        $this->as('supervisor');
        $this->assert_rule('stale', fn() => validation_service::conform_module($id, $this->rev(), (int)$v1->id, 'ped'));
        $result = validation_service::conform_module($id, $this->rev(), (int)$v2->id, 'ped');
        $this->assertNull($result['approved']);
        $state = validation_service::module_state($this->module(0));
        $this->assertSame(['ped'], array_keys($state['conf']));
        $this->assertSame(1, (int)$state['previous']['disc']->vnumber);

        // An old revision is refused before anything is written.
        $this->as('expert');
        $this->assert_rule('stale', fn() => validation_service::conform_module($id, $this->rev() - 1, (int)$v2->id, 'disc'));
        // A version of another project is reported as missing.
        $this->assert_denied(fn() => validation_service::conform_module($id, $this->rev(), 999999, 'disc'));
    }

    /**
     * The presentation is validated by version once complete: the first conformity fixes its copy, the second
     * one on the same content approves it; a change of a page afterwards leaves both as an antecedent. While a
     * page is pending, nobody validates it.
     *
     * Criterios: PA-C03-005A, PA-C03-005B, PA-C03-004B, PA-C03-007A.
     *
     * @covers \local_crea\local\validation\validation_service::conform_component
     * @covers \local_crea\local\validation\validation_service::component_state
     */
    public function test_component_conformities(): void {
        global $DB, $PAGE;
        $id = (int)$this->f->project->id;
        foreach (['about', 'goals', 'route', 'support'] as $page) {
            transversal_service::save_page($id, $this->rev(), $page, 'Texto ficticio de ' . $page . '.');
        }
        $this->as('expert');
        $this->assert_rule('componentincomplete', fn() => validation_service::conform_component(
            $id,
            $this->rev(),
            'presentation',
            'disc'
        ));
        $this->as('di');
        transversal_service::save_page($id, $this->rev(), 'commitments', 'Compromisos ficticios.');
        $this->assert_denied(fn() => validation_service::conform_component($id, $this->rev(), 'presentation', 'disc'));

        $this->as('expert');
        $first = validation_service::conform_component($id, $this->rev(), 'presentation', 'disc');
        $this->assertSame(1, (int)$first['version']->version);
        $this->assertSame('fix', $DB->get_field('local_crea_act', 'action', ['id' => $first['version']->actid]));
        $this->assertNull($first['approved']);
        $this->as('supervisor');
        $second = validation_service::conform_component($id, $this->rev(), 'presentation', 'ped');
        $this->assertSame((int)$first['version']->id, (int)$second['version']->id);
        $this->assertSame('approved', $second['version']->status);
        $this->assertSame('approved', validation_service::component_state($id, 'presentation')['status']);
        // The approval by rule shows on the component itself, not only in the decisions (Antigravity F7, hallazgo 4).
        $view = (new ficha($this->f->project(), (int)$this->f->users['di']->id, new \moodle_url('/local/crea/index.php'), ''))
            ->design('pres');
        $html = $PAGE->get_renderer('core')->render_from_template('local_crea/ficha_design', $view);
        $this->assertStringContainsString(get_string('val_comp_approved_rule', 'local_crea'), $html);

        // A change of a page: version 2 to validate; the conformities on version 1 are an antecedent.
        $this->as('di');
        transversal_service::save_page($id, $this->rev(), 'about', 'Texto ajustado (ficticio).');
        $state = validation_service::component_state($id, 'presentation');
        $this->assertSame('changed', $state['status']);
        $this->assertSame(2, $state['number']);
        $this->assertSame(['disc', 'ped'], array_keys($state['previous']));

        // The assessment system with differences in its matrix is not validated, and gets no identity (PA-C03-004B).
        $this->as('expert');
        $this->assert_rule('componentincomplete', fn() => validation_service::conform_component(
            $id,
            $this->rev(),
            'evaluation',
            'disc'
        ));
        $this->assertSame(0, validation_service::component_id($id, 'evaluation'));
    }

    /**
     * Whoever was DI of the project never validates it, even after the assignment ended and with the
     * function of expert (RN-003, RN-009); in a suspended project nobody validates. Nothing is written.
     *
     * Criterios: PA-C03-007B.
     *
     * @covers \local_crea\local\validation\validation_service::conform_module
     * @covers \local_crea\local\validation\validation_service::conform_component
     * @covers \local_crea\local\validation\validation_service::conform_need
     */
    public function test_former_designer_and_suspended_project(): void {
        global $DB;
        $id = (int)$this->f->project->id;
        foreach (['about', 'goals', 'route', 'support', 'commitments'] as $page) {
            transversal_service::save_page($id, $this->rev(), $page, 'Texto ficticio de ' . $page . '.');
        }
        $need = transversal_service::add_resource($id, $this->rev(), ['title' => 'Infografía ficticia',
            'intention' => 'Propósito ficticio.', 'typology' => 'infographic', 'origin' => 'own', 'placement' => 'course']);
        $version = validation_service::present_module($id, $this->rev(), $this->module(0)->uuid);

        // The expert was DI of this project in the past (assignment ended).
        $crea = $this->getDataGenerator()->get_plugin_generator('local_crea');
        $crea->create_assignment(['projectid' => $id, 'userid' => $this->f->users['expert']->id, 'func' => 'di',
            'timestart' => time() - 30 * DAYSECS, 'timeend' => time() - 20 * DAYSECS]);
        $this->as('expert');
        $versions = $DB->count_records('local_crea_version');
        $this->assert_denied(fn() => validation_service::conform_module($id, $this->rev(), (int)$version->id, 'disc'));
        $this->assert_denied(fn() => validation_service::conform_component($id, $this->rev(), 'presentation', 'disc'));
        $this->assert_denied(fn() => validation_service::conform_need($id, $this->rev(), $need->uuid, 'disc'));
        $this->assertSame($versions, $DB->count_records('local_crea_version'));

        // The supervisor, never DI, does not validate while the project is suspended.
        $DB->set_field('local_crea_project', 'mgmtstate', 'suspended', ['id' => $id]);
        $this->as('supervisor');
        $this->assert_denied(fn() => validation_service::conform_module($id, $this->rev(), (int)$version->id, 'ped'));
        $this->assert_denied(fn() => validation_service::conform_component($id, $this->rev(), 'presentation', 'ped'));
        $this->assert_denied(fn() => validation_service::conform_need($id, $this->rev(), $need->uuid, 'ped'));
        $this->assertSame($versions, $DB->count_records('local_crea_version'));
    }

    /**
     * A general resource receives its own conformities; with both it is ready for its authorisation in
     * Production (C04), which this act does not do.
     *
     * Criterios: PA-C03-007A.
     *
     * @covers \local_crea\local\validation\validation_service::conform_need
     */
    public function test_general_resource(): void {
        global $DB;
        $id = (int)$this->f->project->id;
        $need = transversal_service::add_resource($id, $this->rev(), ['title' => 'Infografía ficticia',
            'intention' => 'Propósito ficticio.', 'typology' => 'infographic', 'origin' => 'own', 'placement' => 'course']);
        $this->as('expert');
        validation_service::conform_need($id, $this->rev(), $need->uuid, 'disc');
        $this->assert_rule('conformitygiven', fn() => validation_service::conform_need($id, $this->rev(), $need->uuid, 'disc'));
        $this->as('supervisor');
        $result = validation_service::conform_need($id, $this->rev(), $need->uuid, 'ped');
        $this->assertSame([], $result['approved']['needs']);
        $this->assertSame('projected', $DB->get_field('local_crea_need', 'status', ['id' => $need->id]));
        $this->assert_denied(fn() => validation_service::conform_need($id, $this->rev(), 'no-such-need', 'ped'));
    }

    /**
     * The forms: presenting needs the confirmation and a consistent proposal; the decision of the expert is a
     * conformity on the copy (returning arrives with S17); the conformity of a component is refused while it is
     * incomplete. The review of the module shows who decides and when the button is enabled.
     *
     * Criterios: PA-C03-007A, PA-C03-007B.
     *
     * @covers \local_crea\form\present_form
     * @covers \local_crea\form\decide_form
     * @covers \local_crea\form\conformity_form
     * @covers \local_crea\output\validation_view::module_review
     */
    public function test_forms_and_review(): void {
        global $DB;
        $id = (int)$this->f->project->id;
        $module = $this->module(0);
        $args = ['projectid' => $id, 'revision' => $this->rev(), 'module' => $module->uuid];
        $form = new present_form(null, null, 'post', '', [], true, present_form::mock_ajax_submit($args + ['confirm' => 0]), true);
        $this->assertFalse($form->is_validated());
        $this->assertSame(0, $DB->count_records('local_crea_version'));
        $form = new present_form(null, null, 'post', '', [], true, present_form::mock_ajax_submit($args + ['confirm' => 1]), true);
        $this->assertTrue($form->is_validated());
        $result = $form->process_dynamic_submission();
        $this->assertStringContainsString('_M1_Diseno_v1', $result['message']);
        $version = snapshot::current('module', (int)$module->id);

        $ficha = fn(string $who) => new ficha(
            $this->f->project(),
            (int)$this->f->users[$who]->id,
            new \moodle_url('/local/crea/index.php'),
            ''
        );
        $m = $ficha('expert')->module($module->uuid);
        $review = $ficha('expert')->module_view($m, 'review')['review'];
        $this->assertSame(get_string('val_st_review', 'local_crea'), $review['st']);
        $this->assertTrue($review['conf'][0]['btn']);
        $this->assertTrue($review['conf'][0]['enabled']);
        $this->assertFalse($review['conf'][1]['btn']);
        $this->assertFalse($review['canpresent']);
        $this->assertSame(1, count($review['versions']['rows']));

        $this->as('expert');
        $args = ['projectid' => $id, 'revision' => $this->rev(), 'version' => (int)$version->id, 'role' => 'disc'];
        $form = new decide_form(
            null,
            null,
            'post',
            '',
            [],
            true,
            decide_form::mock_ajax_submit($args + ['decision' => 'return']),
            true
        );
        $this->assertFalse($form->is_validated());
        $form = new decide_form(null, null, 'post', '', [], true, decide_form::mock_ajax_submit($args + ['decision' => 'conform',
            'decisionnote' => 'Nota ficticia.']), true);
        $this->assertTrue($form->is_validated());
        $form->process_dynamic_submission();
        $this->assertSame(1, $DB->count_records('local_crea_act', ['action' => 'conform']));

        $args = ['projectid' => $id, 'revision' => $this->rev(), 'kind' => 'guide', 'role' => 'disc'];
        $form = new conformity_form(null, null, 'post', '', [], true, conformity_form::mock_ajax_submit($args), true);
        $this->assertFalse($form->is_validated());
        $this->as('di');
        $this->expectException(access_denied::class);
        $form = new conformity_form(null, null, 'post', '', [], true, conformity_form::mock_ajax_submit($args), true);
        $method = new \ReflectionMethod($form, 'check_access_for_dynamic_submission');
        $method->invoke($form);
    }
}

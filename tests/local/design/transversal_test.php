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

namespace local_crea\local\design;

use local_crea\form\guide_form;
use local_crea\form\need_form;
use local_crea\form\presentation_form;
use local_crea\local\access\access_denied;
use local_crea\local\access\rule_exception;
use local_crea\output\ficha;
use local_crea\tests\design_fixture;

/**
 * Presentation of five pages, tutoring guide and general resources (RF-C03-005, RF-C03-006, HU-C03-005,
 * HU-C03-006, P5): own text only where the component has it, everything else read from the activities of
 * origin; a general resource without an artificial module; the guide never reaches the student (RN-002,
 * RN-008, RN-010, RN-025, RN-027). Every datum is fictitious (D7).
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_crea\local\design\transversal_service
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\local_crea\local\design\transversal_service::class)]
final class transversal_test extends \advanced_testcase {
    /** @var design_fixture */
    private design_fixture $f;

    /** @var \stdClass Lesson of Explora of module 1. */
    private \stdClass $lesson;

    /** @var \stdClass Forum of Comparte of module 2. */
    private \stdClass $forum;

    /**
     * Load the fixture.
     */
    public static function setUpBeforeClass(): void {
        global $CFG;
        parent::setUpBeforeClass();
        require_once($CFG->dirroot . '/local/crea/tests/classes/design_fixture.php');
    }

    /**
     * VIR-024 (ficticio) in development: a lesson in module 1 and a forum of Comparte in module 2, each with
     * its orientation, and four pages of the presentation complete (the fifth pending).
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->preventResetByRollback();
        $this->f = new design_fixture($this->getDataGenerator());
        $this->f->start();
        $this->setUser($this->f->users['di']);
        $id = (int)$this->f->project->id;
        $this->lesson = activity_service::save_lesson($id, $this->rev(), $this->module(0)->uuid, '', [
            'title' => '¿Cómo aprendemos? (ficticia)', 'intention' => 'Intención ficticia.', 'hours' => 400,
            'orientation' => 'Acompaña la lectura (ficticia).']);
        $this->forum = activity_service::save_activity($id, $this->rev(), $this->module(1)->uuid, 'share', '', [
            'title' => 'Foro de contraste (ficticio)', 'intention' => 'Intención ficticia.', 'hours' => 600,
            'modkind' => 'forum', 'modality' => 'collaborative', 'evaluative' => 'formative',
            'orientation' => 'Modera el contraste (ficticio).', 'criteria' => '']);
        foreach (['about', 'goals', 'route', 'support'] as $page) {
            transversal_service::save_page($id, $this->rev(), $page, 'Texto de la página ' . $page . ' (ficticio).');
        }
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
     * A module by position (0-based).
     *
     * @param int $i
     * @return \stdClass
     */
    private function module(int $i): \stdClass {
        return module_service::modules((int)$this->f->project->id)[$i];
    }

    /**
     * The ficha of VIR-024 for one person of the fixture.
     *
     * @param string $who
     * @return ficha
     */
    private function ficha(string $who = 'di'): ficha {
        return new ficha($this->f->project(), (int)$this->f->users[$who]->id, new \moodle_url('/local/crea/index.php'), '');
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
     * The DI completes the fifth page: five pages kept in one component with a stable identity, every save an
     * act with before and after; the route reads the activities of origin (a change of title there enters the
     * record of the presentation); the preview shows the five pages, the route and the presentation resources.
     *
     * Criterios: PA-C03-005A.
     *
     * @covers \local_crea\local\design\transversal_service::save_page
     * @covers \local_crea\local\design\transversal_service::missing
     * @covers \local_crea\local\design\transversal_service::changes
     * @covers \local_crea\output\ficha::design
     */
    public function test_five_pages_route_and_preview(): void {
        global $DB, $PAGE;
        $id = (int)$this->f->project->id;
        $this->assertSame([['code' => 'page', 'page' => 'commitments']], transversal_service::missing($id, 'presentation'));
        $uuid = transversal_service::component($id, 'presentation')->uuid;

        $acts = $DB->count_records('local_crea_act');
        $component = transversal_service::save_page($id, $this->rev(), 'commitments', 'Compromisos del estudiante (ficticio).');
        $this->assertSame($uuid, $component->uuid);
        $this->assertSame(1, $DB->count_records('local_crea_component', ['projectid' => $id, 'kind' => 'presentation']));
        $this->assertSame([], transversal_service::missing($id, 'presentation'));
        $this->assertCount(5, array_filter(transversal_service::pages($id)));
        $this->assertSame($acts + 1, $DB->count_records('local_crea_act'));
        $acts = array_values($DB->get_records('local_crea_act', ['action' => 'edit_presentation'], 'id DESC'));
        $act = $acts[0];
        $payload = json_decode($act->payload, true);
        $this->assertSame(
            [(int)$this->f->users['di']->id, 'component', (int)$component->id, 0],
            [(int)$act->userid, $act->objecttype, (int)$act->objectid, (int)$act->objectversion]
        );
        $this->assertSame(
            ['commitments', '', 'Compromisos del estudiante (ficticio).', $uuid],
            [$payload['key'], $payload['before'], $payload['after'], $payload['uuid']]
        );

        // The route reads the activity of origin: its new title shows and enters the record of the presentation.
        activity_service::save_lesson($id, $this->rev(), $this->module(0)->uuid, $this->lesson->uuid, [
            'title' => '¿Cómo aprendemos hoy? (ficticia)', 'intention' => 'Intención ficticia.', 'hours' => 400,
            'orientation' => 'Acompaña la lectura (ficticia).']);
        $this->getDataGenerator()->get_plugin_generator('local_crea')->create_need(['projectid' => $id,
            'title' => 'Video de bienvenida (ficticio)', 'placement' => 'presentation']);
        $this->getDataGenerator()->get_plugin_generator('local_crea')->create_need(['projectid' => $id,
            'title' => 'Banco de lecturas (ficticio)', 'placement' => 'course']);
        $view = $this->ficha()->design('pres');
        $this->assertSame(transversal_service::PAGES, array_column($view['pages'], 'key'));
        $this->assertSame([false, false, false, false, false], array_column($view['pages'], 'pending'));
        $route = $view['route'][0]['moments'][0]['items'][0];
        $this->assertSame(['¿Cómo aprendemos hoy? (ficticia)', '4'], [$route['title'], $route['hours']]);
        $this->assertStringContainsString('from=route', $route['url']);
        $this->assertSame('Foro de contraste (ficticio)', $view['route'][1]['moments'][1]['items'][0]['title']);
        $this->assertFalse($view['validation']['vals'][0]['review']);
        $log = array_column($view['validation']['log'], 'what');
        $this->assertStringContainsString('¿Cómo aprendemos hoy? (ficticia)', $log[0]);
        $this->assertSame(
            get_string('pres_log_completed', 'local_crea', get_string('pres_page_commitments', 'local_crea')),
            $log[1]
        );

        // Preview: the five pages, the route without links and only the presentation resources.
        $preview = $view['preview'];
        $this->assertCount(5, $preview['pages']);
        $this->assertArrayNotHasKey('url', $preview['route'][0]['moments'][0]['items'][0]);
        $this->assertSame(['Video de bienvenida (ficticio)'], array_column($preview['resources'], 'title'));
        $this->assertStringContainsString('preview=1', $view['previewurl']);
        $only = $this->ficha()->design('pres', true);
        $this->assertTrue($only['previewonly']);
        $this->assertFalse($only['pres']);
        $html = $PAGE->get_renderer('core')->render_from_template('local_crea/ficha_design', $only);
        $this->assertStringContainsString('Compromisos del estudiante (ficticio).', $html);
        $this->assertStringNotContainsString('data-action="local_crea-pres"', $html);
    }

    /**
     * An empty page cannot be saved and keeps the conformities blocked with its reason; an unknown page is not
     * found; the presentation has one identity and a second one cannot exist, so the seed associates it and
     * never duplicates it. Nothing changes on a refusal.
     *
     * Criterios: PA-C03-005B.
     *
     * @covers \local_crea\local\design\transversal_service::save_page
     * @covers \local_crea\form\presentation_form
     * @covers \local_crea\output\ficha::design
     */
    public function test_empty_page_blocks_and_single_identity(): void {
        global $DB;
        $id = (int)$this->f->project->id;
        $before = $DB->get_records('local_crea_component');
        $acts = $DB->count_records('local_crea_act');
        $this->assert_rule('pagerequired', fn() => transversal_service::save_page($id, $this->rev(), 'commitments', '  '));
        $this->assert_rule('designnotfound', fn() => transversal_service::save_page($id, $this->rev(), 'otra', 'Texto.'));
        $this->assert_rule('designunchanged', fn() => transversal_service::save_page(
            $id,
            $this->rev(),
            'about',
            'Texto de la página about (ficticio).'
        ));
        $args = ['projectid' => $id, 'revision' => $this->rev(), 'page' => 'commitments'];
        $form = new presentation_form(null, null, 'post', '', [], true, presentation_form::mock_ajax_submit($args
            + ['text' => '']), true);
        $this->assertFalse($form->is_validated());
        $this->assertEquals($before, $DB->get_records('local_crea_component'));
        $this->assertSame($acts, $DB->count_records('local_crea_act'));

        $view = $this->ficha('expert')->design('pres');
        $this->assertTrue($view['validation']['vals'][0]['review']);
        $this->assertStringContainsString('Expert', $view['validation']['vals'][0]['hint']);
        $this->assertTrue($view['pages'][4]['pending']);
        $this->assertTrue($view['pages'][4]['anchor']);
        $this->assertFalse($view['pages'][0]['can']);
        $component = transversal_service::component($id, 'presentation');
        $this->assertStringContainsString(substr($component->uuid, 0, 8), $view['identity']);

        // One presentation per project: a second row is refused by the database.
        try {
            $DB->insert_record('local_crea_component', (object)['projectid' => $id, 'uuid' => \core\uuid::generate(),
                'kind' => 'presentation', 'content' => '{}', 'version' => 0]);
            $this->fail('A second presentation must not exist');
        } catch (\dml_write_exception $e) {
            $this->assertInstanceOf(\dml_write_exception::class, $e);
        }
        // The form completes the page; the identity stays.
        $form = new presentation_form(null, null, 'post', '', [], true, presentation_form::mock_ajax_submit($args
            + ['text' => 'Compromisos (ficticio).']), true);
        $this->assertTrue($form->is_validated());
        $result = $form->process_dynamic_submission();
        $this->assertStringContainsString('space=pres', $result['url']);
        $this->assertStringContainsString('#local-crea-pg-commitments', $result['url']);
        $this->assertSame($component->uuid, transversal_service::component($id, 'presentation')->uuid);
        $this->assertSame([], transversal_service::missing($id, 'presentation'));
    }

    /**
     * The DI edits the orientation of Comparte in its origin: the consolidated guide reads it at once, the
     * record of the guide shows the change and the presentation and the matrix do not; a general resource is
     * a need without module and no module is created for it.
     *
     * Criterios: PA-C03-006A.
     *
     * @covers \local_crea\local\design\transversal_service::save_orientation
     * @covers \local_crea\local\design\transversal_service::add_resource
     * @covers \local_crea\local\design\transversal_service::changes
     * @covers \local_crea\form\need_form
     * @covers \local_crea\output\ficha::design
     */
    public function test_guide_reads_origin_and_general_resource(): void {
        global $DB;
        $id = (int)$this->f->project->id;
        $modules = $DB->count_records('local_crea_module', ['projectid' => $id]);
        transversal_service::save_orientation($id, $this->rev(), 'Orientación general del curso (ficticia).');
        $args = ['projectid' => $id, 'revision' => $this->rev()];
        $form = new need_form(null, null, 'post', '', [], true, need_form::mock_ajax_submit($args + [
            'title' => 'Guía de estudio (ficticia)', 'typology' => 'document', 'origin' => 'own',
            'intention' => 'Orientar el estudio (ficticio).', 'placement' => 'course']), true);
        $this->assertTrue($form->is_validated());
        $result = $form->process_dynamic_submission();
        $this->assertStringContainsString('space=gen', $result['url']);
        $need = $DB->get_record('local_crea_need', ['projectid' => $id], '*', MUST_EXIST);
        $this->assertNull($need->moduleid);
        $this->assertSame(['projected', 'course'], [$need->status, $need->placement]);
        $this->assertSame($modules, $DB->count_records('local_crea_module', ['projectid' => $id]));
        $act = $DB->get_record('local_crea_act', ['action' => 'add_need'], '*', MUST_EXIST);
        $this->assertSame(['need', (int)$need->id], [$act->objecttype, (int)$act->objectid]);
        $gen = $this->ficha()->design('gen');
        $this->assertSame('Guía de estudio (ficticia)', $gen['resources'][0]['title']);
        $this->assertSame(get_string('res_status_projected', 'local_crea'), $gen['resources'][0]['state']);

        $presbefore = count(transversal_service::changes($id, 'presentation'));
        $sums = fn(array $state) => [$state['ess'], $state['tr'], $state['total'], $state['sums'], $state['diffs']];
        $matrix = $sums(evaluation_service::state($id));
        activity_service::save_orientation($id, $this->rev(), $this->forum->uuid, 'Modera y cierra el contraste (ficticio).');
        $view = $this->ficha()->design('guide');
        $this->assertSame('Orientación general del curso (ficticia).', $view['orientation']);
        $items = $view['modules'][1]['moments'][1]['items'];
        $this->assertSame('Modera y cierra el contraste (ficticio).', $items[0]['orientation']);
        $this->assertStringContainsString('from=guide', $items[0]['url']);
        $this->assertSame('Acompaña la lectura (ficticia).', $view['modules'][0]['moments'][0]['items'][0]['orientation']);
        $this->assertStringContainsString('Foro de contraste (ficticio)', $view['validation']['log'][0]['what']);
        $this->assertSame($presbefore, count(transversal_service::changes($id, 'presentation')));
        $this->assertSame($matrix, $sums(evaluation_service::state($id)));
        // Activities in modules 1 and 2 have orientation; the guide is complete.
        $this->assertSame([], transversal_service::missing($id, 'guide'));
        $this->assertFalse($view['validation']['vals'][1]['review']);
    }

    /**
     * The guide is internal: the student preview carries none of it; the consolidated guide has no field of
     * its own for an activity and leads to the origin; only the DI writes the presentation, the general
     * orientation or a resource, by the service or by a direct link to the form; a stale revision is refused.
     *
     * Criterios: PA-C03-006B.
     *
     * @covers \local_crea\local\design\transversal_service::save_orientation
     * @covers \local_crea\local\design\transversal_service::add_resource
     * @covers \local_crea\form\guide_form
     * @covers \local_crea\form\need_form
     * @covers \local_crea\form\presentation_form
     */
    public function test_guide_internal_and_only_the_di(): void {
        global $DB, $PAGE;
        $id = (int)$this->f->project->id;
        transversal_service::save_orientation($id, $this->rev(), 'Orientación general interna (ficticia).');
        $html = $PAGE->get_renderer('core')->render_from_template(
            'local_crea/ficha_preview',
            $this->ficha()->design('pres')['preview']
        );
        $internals = ['Orientación general interna (ficticia).', 'Acompaña la lectura (ficticia).',
            'Modera el contraste (ficticio).'];
        foreach ($internals as $internal) {
            $this->assertStringNotContainsString($internal, $html);
        }
        $this->assertStringContainsString('¿Cómo aprendemos? (ficticia)', $html);

        $before = [$DB->get_records('local_crea_component'), $DB->get_records('local_crea_need')];
        $acts = $DB->count_records('local_crea_act');
        $calls = [
            fn() => transversal_service::save_page($id, $this->rev(), 'commitments', 'Intento (ficticio).'),
            fn() => transversal_service::save_orientation($id, $this->rev(), 'Intento (ficticio).'),
            fn() => transversal_service::add_resource($id, $this->rev(), ['title' => 'Intento', 'intention' => 'Intento',
                'typology' => 'video', 'origin' => 'own', 'placement' => 'course']),
        ];
        foreach (['expert', 'supervisor', 'leader', 'nobody', 'ev'] as $who) {
            $this->setUser($this->f->users[$who]);
            foreach ($calls as $call) {
                try {
                    $call();
                    $this->fail($who . ' must not write the transversal design');
                } catch (access_denied $e) {
                    $this->assertInstanceOf(access_denied::class, $e);
                }
            }
            foreach ([presentation_form::class, guide_form::class, need_form::class] as $class) {
                try {
                    new $class(null, null, 'post', '', [], true, $class::mock_ajax_submit(['projectid' => $id,
                        'page' => 'commitments']), true);
                    $this->fail($who . ' must not open ' . $class . ' by a direct link');
                } catch (access_denied $e) {
                    $this->assertInstanceOf(access_denied::class, $e);
                }
            }
        }
        $expert = $this->ficha('expert')->design('guide');
        $this->assertFalse($expert['can']);
        $this->assertFalse($this->ficha('expert')->design('gen')['can']);

        $this->setUser($this->f->users['di']);
        $old = $this->rev();
        transversal_service::save_page($id, $old, 'commitments', 'Compromisos (ficticio).');
        $this->assert_rule('stale', fn() => transversal_service::save_orientation($id, $old, 'Otra (ficticia).'));
        $this->assert_rule('resourcerequired', fn() => transversal_service::add_resource($id, $this->rev(), ['title' => '',
            'intention' => 'x', 'typology' => 'video', 'origin' => 'own', 'placement' => 'course']));
        $this->assert_rule('resourceinvalid', fn() => transversal_service::add_resource($id, $this->rev(), ['title' => 'x',
            'intention' => 'x', 'typology' => 'video', 'origin' => 'own', 'placement' => 'students']));
        $this->assertSame($before[1], $DB->get_records('local_crea_need'));
        $this->assertSame($acts + 1, $DB->count_records('local_crea_act'));
    }

    /**
     * Suspension, loss of the DI assignment between opening and sending, and a double send: nothing is written
     * in any of the three services, and a single act per accepted change. Many recent unrelated acts never
     * push the pertinent change out of the record of the presentation (H4 and H6 of Codex S10–S15, S15-9).
     *
     * Criterios: PA-C03-005B, PA-C03-006B, PA-C03-006A.
     *
     * @covers \local_crea\local\design\transversal_service::save_page
     * @covers \local_crea\local\design\transversal_service::save_orientation
     * @covers \local_crea\local\design\transversal_service::add_resource
     * @covers \local_crea\local\design\transversal_service::changes
     * @covers \local_crea\local\evidence\act_log::scan
     * @covers \local_crea\form\presentation_form
     */
    public function test_suspended_revoked_double_and_record_window(): void {
        global $DB;
        $id = (int)$this->f->project->id;
        $this->setUser($this->f->users['di']);
        $snapshot = fn() => [$DB->get_records('local_crea_component'), $DB->get_records('local_crea_need'),
            $DB->count_records('local_crea_act'), $this->rev()];
        $resource = ['title' => 'Video ficticio', 'intention' => 'Presentar (ficticio).', 'typology' => 'video',
            'origin' => 'own', 'placement' => 'course'];

        // The DI opens the form; the assignment ends before sending.
        $form = new presentation_form(null, null, 'post', '', [], true, presentation_form::mock_ajax_submit([
            'projectid' => $id, 'revision' => $this->rev(), 'page' => 'commitments', 'text' => 'Compromisos (ficticio).']), true);
        $DB->set_field('local_crea_assignment', 'timeend', time() - 1, ['id' => $this->f->assignments['di']->id]);
        $before = $snapshot();
        try {
            $form->process_dynamic_submission();
            $this->fail('A DI whose assignment ended no longer writes');
        } catch (access_denied $e) {
            $this->assertEquals($before, $snapshot());
        }
        $DB->set_field('local_crea_assignment', 'timeend', 0, ['id' => $this->f->assignments['di']->id]);

        // A suspended project is consultation only, in the three services.
        $DB->set_field('local_crea_project', 'mgmtstate', 'suspended', ['id' => $id]);
        $before = $snapshot();
        $calls = [
            fn() => transversal_service::save_page($id, $this->rev(), 'commitments', 'Intento (ficticio).'),
            fn() => transversal_service::save_orientation($id, $this->rev(), 'Intento (ficticio).'),
            fn() => transversal_service::add_resource($id, $this->rev(), $resource),
        ];
        foreach ($calls as $call) {
            try {
                $call();
                $this->fail('A suspended project is consultation only');
            } catch (access_denied $e) {
                $this->assertEquals($before, $snapshot());
            }
        }
        $DB->set_field('local_crea_project', 'mgmtstate', 'active', ['id' => $id]);

        // A double send of a page and of a resource: the second one is stale and writes nothing.
        $rev = $this->rev();
        transversal_service::save_page($id, $rev, 'commitments', 'Compromisos (ficticio).');
        $before = $snapshot();
        $this->assert_rule('stale', fn() => transversal_service::save_page($id, $rev, 'commitments', 'Otra (ficticia).'));
        $rev = $this->rev();
        transversal_service::add_resource($id, $rev, $resource);
        $this->assertSame($before[2] + 1, $DB->count_records('local_crea_act'));
        $before = $snapshot();
        $this->assert_rule('stale', fn() => transversal_service::add_resource($id, $rev, $resource));
        $this->assertEquals($before, $snapshot());

        // 210 recent acts that only change criteria do not hide the edit of the page.
        $module = module_service::modules($id)[0];
        for ($k = 0; $k < 210; $k++) {
            \local_crea\local\evidence\act_log::record(['projectid' => $id, 'objecttype' => 'module',
                'objectid' => (int)$module->id, 'action' => 'edit_activity', 'func' => 'di',
                'userid' => (int)$this->f->users['di']->id, 'payload' => ['module' => $module->uuid, 'uuid' => 'x',
                'before' => ['title' => 'A', 'hours' => 100, 'criteria' => 'c' . $k],
                'after' => ['title' => 'A', 'hours' => 100, 'criteria' => 'c' . ($k + 1)]]]);
        }
        $changes = transversal_service::changes($id, 'presentation');
        $this->assertContains('own', array_column($changes, 'change'));
        $this->assertNotContains('route', array_column(array_slice($changes, 0, 1), 'change'));
    }
}

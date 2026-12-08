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

use local_crea\form\lesson_form;
use local_crea\form\module_form;
use local_crea\form\orientation_form;
use local_crea\form\page_form;
use local_crea\local\access\access_denied;
use local_crea\local\access\rule_exception;
use local_crea\tests\design_fixture;

/**
 * Design of a module by its DI: dedication and typology (D2), lessons of Explora with their pages and the
 * orientation for the tutor (RF-C03-002, HU-C03-002). Every datum is fictitious (D7).
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_crea\local\design\activity_service
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\local_crea\local\design\activity_service::class)]
final class activity_service_test extends \advanced_testcase {
    /** @var design_fixture */
    private design_fixture $f;

    /**
     * Load the fixture.
     */
    public static function setUpBeforeClass(): void {
        global $CFG;
        parent::setUpBeforeClass();
        require_once($CFG->dirroot . '/local/crea/tests/classes/design_fixture.php');
    }

    /**
     * Psicología del aprendizaje (ficticio) in development, with its three modules.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->preventResetByRollback();
        $this->f = new design_fixture($this->getDataGenerator());
        $this->f->start();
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
     * UUID of a module by position (0-based).
     *
     * @param int $i
     * @return string
     */
    private function module(int $i): string {
        return (string)module_service::modules((int)$this->f->project->id)[$i]->uuid;
    }

    /**
     * Two lessons with four pages each, as the DI designs them.
     *
     * @return \stdClass[] The lessons.
     */
    private function two_lessons(): array {
        $this->setUser($this->f->users['di']);
        $id = (int)$this->f->project->id;
        $lessons = [];
        foreach (['¿Qué es aprender? (ficticia)', '¿Cómo aprendemos? (ficticia)'] as $l => $title) {
            $lesson = activity_service::save_lesson($id, $this->rev(), $this->module(0), '', ['title' => $title,
                'intention' => 'Intención ficticia ' . $l, 'hours' => 400, 'orientation' => 'Orientación ficticia ' . $l]);
            for ($k = 1; $k <= 4; $k++) {
                activity_service::save_page($id, $this->rev(), $lesson->uuid, '', ['title' => "Página $k de $l (ficticia)",
                    'intention' => "Intención de la página $k", 'theme' => $k === 1 ? 'Conductismo' : '']);
            }
            $lessons[] = $lesson;
        }
        return $lessons;
    }

    /**
     * The DI keeps content, associations and order of pages when editing one page directly; the lesson
     * and its pages are generated as designed, each change with its act and author.
     *
     * Criterios: PA-C03-002A.
     *
     * @covers \local_crea\local\design\activity_service::save_page
     */
    public function test_edit_page_keeps_order_and_content(): void {
        global $DB;
        [$first, $second] = $this->two_lessons();
        $before = activity_service::pages((int)$first->id);
        $this->assertCount(4, $before);
        $this->assertCount(4, activity_service::pages((int)$second->id));
        $this->assertSame('Conductismo', $before[0]->theme);
        $this->assertSame(['lesson', 'lesson'], array_column(
            activity_service::activities((int)$first->moduleid, 'explore'),
            'modkind'
        ));

        $acts = $DB->count_records('local_crea_act', ['action' => 'edit_page']);
        $id = (int)$this->f->project->id;
        activity_service::save_page($id, $this->rev(), $first->uuid, $before[1]->uuid, ['title' => 'Página 2 revisada (ficticia)',
            'intention' => 'Intención revisada', 'theme' => 'Cognitivismo']);
        $after = activity_service::pages((int)$first->id);
        $this->assertSame(array_column($before, 'uuid'), array_column($after, 'uuid'));
        $this->assertSame(array_column($before, 'sortorder'), array_column($after, 'sortorder'));
        $this->assertSame('Página 2 revisada (ficticia)', $after[1]->title);
        $this->assertSame('Cognitivismo', $after[1]->theme);
        foreach ([0, 2, 3] as $k) {
            $this->assertSame($before[$k]->title, $after[$k]->title);
            $this->assertSame($before[$k]->intention, $after[$k]->intention);
        }
        $this->assertSame(array_column(activity_service::pages((int)$second->id), 'title'), ['Página 1 de 1 (ficticia)',
            'Página 2 de 1 (ficticia)', 'Página 3 de 1 (ficticia)', 'Página 4 de 1 (ficticia)']);

        $act = $DB->get_record('local_crea_act', ['action' => 'edit_page'], '*', IGNORE_MULTIPLE);
        $this->assertSame($acts + 1, $DB->count_records('local_crea_act', ['action' => 'edit_page']));
        $this->assertSame((int)$this->f->users['di']->id, (int)$act->userid);
        $this->assertSame('di', $act->func);
        $payload = json_decode($act->payload, true);
        $this->assertSame('Página 2 de 0 (ficticia)', $payload['before']['title']);
        $this->assertSame($before[1]->uuid, $payload['uuid']);

        // A new page goes at the end; the route of the module sums the lessons.
        activity_service::save_page($id, $this->rev(), $first->uuid, '', ['title' => 'Página 5 (ficticia)',
            'intention' => 'Cierre', 'theme' => '']);
        $pages = activity_service::pages((int)$first->id);
        $this->assertSame('Página 5 (ficticia)', end($pages)->title);
        $this->assertSame(['explore' => 800, 'share' => 0, 'demonstrate' => 0], activity_service::route((int)$first->moduleid));
        $this->assertSame(2, activity_service::count((int)$first->moduleid));
    }

    /**
     * The expert, the supervisor and a person without assignment cannot edit a page or add a lesson; a
     * page of another project is not found; nothing changes (RN-002, RN-008).
     *
     * Criterios: PA-C03-002B.
     *
     * @covers \local_crea\local\design\activity_service::save_page
     * @covers \local_crea\form\page_form
     */
    public function test_only_the_di_edits(): void {
        global $DB;
        [$first] = $this->two_lessons();
        $id = (int)$this->f->project->id;
        $page = activity_service::pages((int)$first->id)[1];
        $acts = $DB->count_records('local_crea_act');
        foreach (['expert', 'supervisor', 'leader', 'nobody', 'ev'] as $who) {
            $this->setUser($this->f->users[$who]);
            foreach (
                [
                fn() => activity_service::save_page($id, $this->rev(), $first->uuid, $page->uuid, ['title' => 'Intruso',
                    'intention' => 'x']),
                fn() => activity_service::save_lesson($id, $this->rev(), $this->module(0), '', ['title' => 'Intrusa',
                    'intention' => 'x', 'hours' => 100]),
                fn() => activity_service::fix_module($id, $this->rev(), $this->module(0), 'active', 100),
                ] as $call
            ) {
                try {
                    $call();
                    $this->fail($who . ' must not edit the design');
                } catch (access_denied $e) {
                    $this->assertInstanceOf(access_denied::class, $e);
                }
            }
            try {
                // The constructor of a dynamic form with submitted data checks the access first.
                new page_form(null, null, 'post', '', [], true, page_form::mock_ajax_submit(['projectid' => $id,
                    'module' => $this->module(0), 'activity' => $first->uuid, 'page' => $page->uuid]), true);
                $this->fail($who . ' must not open the page editor by a direct link');
            } catch (access_denied $e) {
                $this->assertInstanceOf(access_denied::class, $e);
            }
        }
        // Every form of the design refuses a direct link of someone who is not the DI.
        foreach (['nobody', 'expert'] as $who) {
            $this->setUser($this->f->users[$who]);
            foreach ([lesson_form::class, orientation_form::class, module_form::class] as $class) {
                try {
                    new $class(null, null, 'post', '', [], true, $class::mock_ajax_submit(['projectid' => $id,
                        'module' => $this->module(0), 'activity' => $first->uuid]), true);
                    $this->fail($who . ' must not open ' . $class);
                } catch (access_denied $e) {
                    $this->assertInstanceOf(access_denied::class, $e);
                }
            }
            try {
                activity_service::save_orientation($id, $this->rev(), $first->uuid, 'Intrusa');
                $this->fail($who . ' must not edit the orientation');
            } catch (access_denied $e) {
                $this->assertInstanceOf(access_denied::class, $e);
            }
        }
        $this->assertSame($page->title, $DB->get_field('local_crea_page', 'title', ['id' => $page->id]));
        $this->assertSame($acts, $DB->count_records('local_crea_act'));
        $this->assertSame(2, activity_service::count((int)$first->moduleid));

        // Explora has only lessons: an activity of another moment is not a lesson with pages.
        $forum = $this->getDataGenerator()->get_plugin_generator('local_crea')->create_activity(['moduleid' => $first->moduleid,
            'moment' => 'share', 'title' => 'Foro ficticio']);
        $this->setUser($this->f->users['di']);
        $this->assert_rule('designnotfound', fn() => activity_service::save_page(
            $id,
            $this->rev(),
            $forum->uuid,
            '',
            ['title' => 'P', 'intention' => 'I']
        ));
        // A lesson of another project is not found inside this one.
        $crea = $this->getDataGenerator()->get_plugin_generator('local_crea');
        $other = $crea->create_module(['projectid' => $this->f->otherproject->id,
            'title' => 'Módulo ajeno (ficticio)']);
        $alien = $this->getDataGenerator()->get_plugin_generator('local_crea')->create_activity(['moduleid' => $other->id,
            'title' => 'Lección ajena']);
        $this->assert_rule('designnotfound', fn() => activity_service::save_page(
            $id,
            $this->rev(),
            $alien->uuid,
            '',
            ['title' => 'P', 'intention' => 'I']
        ));
        $this->assert_rule('designnotfound', fn() => activity_service::save_lesson(
            $id,
            $this->rev(),
            $other->uuid,
            '',
            ['title' => 'P', 'intention' => 'I', 'hours' => 100]
        ));
        $this->assert_rule('designnotfound', fn() => activity_service::save_orientation(
            $id,
            $this->rev(),
            $alien->uuid,
            'Ajena'
        ));
        // A lesson edited through a module that is not its own is not found either.
        $this->assert_rule('designnotfound', fn() => activity_service::save_lesson(
            $id,
            $this->rev(),
            $this->module(1),
            $first->uuid,
            ['title' => 'Movida', 'intention' => 'I', 'hours' => 100]
        ));
        $this->assert_rule('themeinvalid', fn() => activity_service::save_page(
            $id,
            $this->rev(),
            $first->uuid,
            '',
            ['title' => 'P', 'intention' => 'I', 'theme' => 'Tema inventado']
        ));
        $this->assertSame($acts, $DB->count_records('local_crea_act'));
    }

    /**
     * A revision that is no longer the current one is refused (two tabs, double click), and a suspended
     * project leaves the design in consultation (RN-008, RN-023).
     *
     * Criterios: PA-C03-002B.
     *
     * @covers \local_crea\local\design\activity_service::save_lesson
     */
    public function test_stale_and_suspended(): void {
        global $DB;
        $this->setUser($this->f->users['di']);
        $id = (int)$this->f->project->id;
        $rev = $this->rev();
        activity_service::save_lesson($id, $rev, $this->module(0), '', ['title' => 'Una', 'intention' => 'I', 'hours' => 200]);
        $this->assert_rule('stale', fn() => activity_service::save_lesson($id, $rev, $this->module(0), '', ['title' => 'Una',
            'intention' => 'I', 'hours' => 200]));
        $this->assertSame(1, $DB->count_records('local_crea_activity'));

        $DB->set_field('local_crea_project', 'mgmtstate', 'suspended', ['id' => $id]);
        try {
            activity_service::save_lesson($id, $this->rev(), $this->module(0), '', ['title' => 'Dos', 'intention' => 'I',
                'hours' => 200]);
            $this->fail('A suspended project is consultation only');
        } catch (access_denied $e) {
            $this->assertSame(1, $DB->count_records('local_crea_activity'));
        }
    }

    /**
     * The DI fixes the dedication and typology proposed by the source (D2, RN-015); hours are positive
     * quarters; after a version is presented they change only through a change of structure.
     *
     * Criterios: PA-C03-002A.
     *
     * @covers \local_crea\local\design\activity_service::fix_module
     * @covers \local_crea\form\module_form
     */
    public function test_fix_module(): void {
        global $DB;
        $this->setUser($this->f->users['di']);
        $id = (int)$this->f->project->id;
        $uuid = $this->module(1);
        $moduleid = (int)$DB->get_field('local_crea_module', 'id', ['uuid' => $uuid]);
        $this->assertFalse(activity_service::fixed($moduleid));
        $this->assert_rule('hoursinvalid', fn() => activity_service::fix_module($id, $this->rev(), $uuid, 'active', 0));
        $this->assert_rule('hoursinvalid', fn() => activity_service::fix_module($id, $this->rev(), $uuid, 'active', 4810));
        $this->assert_rule('typologyinvalid', fn() => activity_service::fix_module($id, $this->rev(), $uuid, 'other', 4800));

        // Confirming the proposal as it is also fixes it, with its act.
        activity_service::fix_module($id, $this->rev(), $uuid, 'immersive', 4800);
        $this->assertTrue(activity_service::fixed($moduleid));
        $this->assert_rule('designunchanged', fn() => activity_service::fix_module($id, $this->rev(), $uuid, 'immersive', 4800));

        $form = new module_form(null, null, 'post', '', [], true, module_form::mock_ajax_submit(['projectid' => $id,
            'revision' => $this->rev(), 'module' => $uuid, 'activity' => '', 'typology' => 'active', 'hours' => '52,5']), true);
        $this->assertFalse($form->is_validated());
        $form = new module_form(null, null, 'post', '', [], true, module_form::mock_ajax_submit(['projectid' => $id,
            'revision' => $this->rev(), 'module' => $uuid, 'activity' => '', 'typology' => 'active', 'hours' => '52.5']), true);
        $this->assertTrue($form->is_validated());
        $form->process_dynamic_submission();
        $module = $DB->get_record('local_crea_module', ['id' => $moduleid]);
        $this->assertSame('active', $module->typology);
        $this->assertSame(5250, (int)$module->hours);

        $DB->set_field('local_crea_module', 'version', 1, ['id' => $moduleid]);
        $this->assert_rule('modulepresented', fn() => activity_service::fix_module($id, $this->rev(), $uuid, 'foundation', 4800));
    }

    /**
     * The lesson form adds at the end and edits in place; the orientation edited in its origin is the one
     * the guide reads.
     *
     * Criterios: PA-C03-002A.
     *
     * @covers \local_crea\form\lesson_form
     * @covers \local_crea\local\design\activity_service::save_orientation
     */
    public function test_lesson_form_and_orientation(): void {
        global $DB;
        $this->setUser($this->f->users['di']);
        $id = (int)$this->f->project->id;
        $data = ['projectid' => $id, 'revision' => $this->rev(), 'module' => $this->module(2), 'activity' => '',
            'title' => 'Lección ficticia', 'intention' => 'Intención', 'hours' => '3.25', 'orientation' => ''];
        $form = new lesson_form(null, null, 'post', '', [], true, lesson_form::mock_ajax_submit($data), true);
        $this->assertTrue($form->is_validated());
        $result = $form->process_dynamic_submission();
        $lesson = $DB->get_record('local_crea_activity', ['title' => 'Lección ficticia']);
        $this->assertSame(325, (int)$lesson->hours);
        $this->assertNull($lesson->orientation);
        $this->assertStringContainsString('open=' . $lesson->uuid, $result['url']);

        $form = new lesson_form(null, null, 'post', '', [], true, lesson_form::mock_ajax_submit(['hours' => '0'] + $data), true);
        $this->assertFalse($form->is_validated());

        activity_service::save_orientation($id, $this->rev(), $lesson->uuid, 'Orientación ficticia');
        $this->assertSame('Orientación ficticia', $DB->get_field('local_crea_activity', 'orientation', ['id' => $lesson->id]));
        $this->assert_rule('orientationrequired', fn() => activity_service::save_orientation(
            $id,
            $this->rev(),
            $lesson->uuid,
            ' '
        ));
    }

    /**
     * Assert that a call fails with a rule.
     *
     * @param string $rule
     * @param callable $call
     */
    private function assert_rule(string $rule, callable $call): void {
        try {
            $call();
            $this->fail('Expected rule ' . $rule);
        } catch (rule_exception $e) {
            $this->assertSame('rule_' . $rule, $e->errorcode);
        }
    }
}

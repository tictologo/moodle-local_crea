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

use local_crea\form\activity_form;
use local_crea\local\access\access_denied;
use local_crea\local\access\rule_exception;
use local_crea\output\ficha;
use local_crea\tests\design_fixture;

/**
 * Comparte and Demuestra (RF-C03-003, HU-C03-003): a formative forum and a summative assignment of the same
 * module, the activity as the only source of the guide and the matrix, and the contribution only of a
 * summative activity (RN-016). Every datum is fictitious (D7).
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_crea\local\design\activity_service
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\local_crea\local\design\activity_service::class)]
final class share_demonstrate_test extends \advanced_testcase {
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
     * A module by position (0-based).
     *
     * @param int $i
     * @return \stdClass
     */
    private function module(int $i): \stdClass {
        return module_service::modules((int)$this->f->project->id)[$i];
    }

    /**
     * The data of an activity as the DI types it.
     *
     * @param array $over
     * @return array
     */
    private static function data(array $over = []): array {
        return $over + ['title' => 'Actividad ficticia', 'intention' => 'Intención ficticia.', 'hours' => 800,
            'modkind' => 'forum', 'modality' => 'collaborative', 'evaluative' => 'formative',
            'orientation' => 'Orientación ficticia.', 'criteria' => '', 'weight' => 0];
    }

    /**
     * The formative forum of Comparte and the summative assignment of Demuestra of module 1.
     *
     * @return \stdClass[] [forum, assignment]
     */
    private function forum_and_assignment(): array {
        $this->setUser($this->f->users['di']);
        $id = (int)$this->f->project->id;
        $uuid = (string)$this->module(0)->uuid;
        $forum = activity_service::save_activity($id, $this->rev(), $uuid, 'share', '', self::data([
            'title' => 'Socialización de experiencias (ficticia)', 'orientation' => 'Orientar el contraste (ficticio).']));
        $assign = activity_service::save_activity($id, $this->rev(), $uuid, 'demonstrate', '', self::data([
            'title' => 'Evidencia del objetivo esencial (ficticia)', 'modkind' => 'assign', 'modality' => 'individual',
            'evaluative' => 'summative', 'hours' => 1600, 'orientation' => 'Conservar la rúbrica (ficticio).',
            'criteria' => 'Coherencia conceptual; aplicación (ficticios).', 'weight' => 2667]));
        return [$forum, $assign];
    }

    /**
     * The DI specifies a formative forum and a summative assignment with hours, modality, evaluation and
     * criteria; the guide and the matrix read them from the activity of origin and change when it changes.
     *
     * Criterios: PA-C03-003A.
     *
     * @covers \local_crea\local\design\activity_service::save_activity
     * @covers \local_crea\local\design\activity_service::matrix
     * @covers \local_crea\output\ficha::design
     * @covers \local_crea\output\ficha::module_view
     */
    public function test_source_is_the_activity(): void {
        global $DB;
        [$forum, $assign] = $this->forum_and_assignment();
        $module = $this->module(0);
        $this->assertSame(['share', 'forum', 'collaborative', 'formative', 800, null], [$forum->moment, $forum->modkind,
            $forum->modality, $forum->evaluative, (int)$forum->hours, $forum->criteria]);
        $this->assertSame(['demonstrate', 'assign', 'individual', 'summative', 1600], [$assign->moment, $assign->modkind,
            $assign->modality, $assign->evaluative, (int)$assign->hours]);
        $this->assertSame('Coherencia conceptual; aplicación (ficticios).', $assign->criteria);
        $this->assertSame([], activity_service::contributions((int)$forum->id));
        $this->assertSame([(string)$module->objectiveuuid => 2667], activity_service::contributions((int)$assign->id));
        $this->assertSame([0, 800, 1600], array_values(activity_service::route((int)$module->id)));

        // Every write is an act of the DI with the contribution before and after.
        $act = $DB->get_record_sql(
            "SELECT * FROM {local_crea_act} WHERE action = 'add_activity' ORDER BY id DESC",
            null,
            IGNORE_MULTIPLE
        );
        $this->assertSame((int)$this->f->users['di']->id, (int)$act->userid);
        $payload = json_decode($act->payload, true);
        $this->assertSame($assign->uuid, $payload['uuid']);
        $this->assertSame([(string)$module->objectiveuuid => 2667], $payload['contributionsafter']);

        $ficha = new ficha($this->f->project(), (int)$this->f->users['di']->id, new \moodle_url('/local/crea/index.php'), '');
        $m = $ficha->module((string)$module->uuid);
        $show = $ficha->module_view($m, 'show')['moment'];
        $this->assertSame('Assignment', $show['units'][0]['kind']);
        $this->assertSame('Summative', $show['units'][0]['evaluative']);
        $this->assertSame('EO 1: 26.67', $show['units'][0]['weight']);
        $this->assertSame('Coherencia conceptual; aplicación (ficticios).', $show['units'][0]['criteria']);
        $share = $ficha->module_view($m, 'share')['moment'];
        $this->assertSame('', $share['units'][0]['weight']);
        $this->assertSame('', $share['units'][0]['criteria']);

        // The matrix of P5 has a row for each activity of Comparte and Demuestra (S14), in route order.
        $matrix = $ficha->design('eval');
        $this->assertCount(2, $matrix['rows']);
        $this->assertSame('Evidencia del objetivo esencial (ficticia)', $assign->title);
        $this->assertSame($assign->title, $matrix['rows'][1]['title']);
        $this->assertStringContainsString('from=matrix', $matrix['rows'][1]['url']);
        $this->assertStringContainsString('open=' . $assign->uuid, $matrix['rows'][1]['url']);
        $this->assertSame('warn', $matrix['esscls']);
        $guide = $ficha->design('guide')['modules'][0]['moments'];
        $this->assertSame('Orientar el contraste (ficticio).', $guide[1]['items'][0]['orientation']);
        $this->assertSame('Conservar la rúbrica (ficticio).', $guide[2]['items'][0]['orientation']);

        // Editing in the origin changes the reading of the matrix and of the guide; there is no copy.
        activity_service::save_activity(
            (int)$this->f->project->id,
            $this->rev(),
            (string)$module->uuid,
            'demonstrate',
            $assign->uuid,
            self::data(['title' => 'Evidencia revisada (ficticia)', 'modkind' => 'assign',
            'modality' => 'individual', 'evaluative' => 'summative', 'hours' => 1600,
            'orientation' => 'Rúbrica revisada (ficticio).',
            'criteria' => 'Coherencia (ficticio).',
            'weight' => 3000])
        );
        $ficha = new ficha($this->f->project(), (int)$this->f->users['di']->id, new \moodle_url('/local/crea/index.php'), '');
        $this->assertSame('Evidencia revisada (ficticia)', $ficha->design('eval')['rows'][1]['title']);
        $this->assertSame('30.00', $ficha->design('eval')['rows'][1]['cells'][0]['v']);
        $guide = $ficha->design('guide')['modules'][0]['moments'];
        $this->assertSame('Rúbrica revisada (ficticio).', $guide[2]['items'][0]['orientation']);
        $this->assertSame(1, $DB->count_records('local_crea_contribution'));
    }

    /**
     * A contribution to a formative activity is refused with nothing saved; a change of the summative one
     * affects only its own contribution; dropping the summative character takes its contributions with it.
     * A consolidated view has no field of its own and leads to the origin.
     *
     * Criterios: PA-C03-003B.
     *
     * @covers \local_crea\local\design\activity_service::save_activity
     * @covers \local_crea\form\activity_form
     * @covers \local_crea\output\ficha::module_view
     */
    public function test_incompatible_contribution_is_refused(): void {
        global $DB;
        [$forum, $assign] = $this->forum_and_assignment();
        $id = (int)$this->f->project->id;
        $uuid = (string)$this->module(0)->uuid;
        $other = activity_service::save_activity(
            $id,
            $this->rev(),
            (string)$this->module(1)->uuid,
            'demonstrate',
            '',
            self::data(['title' => 'Otra evidencia (ficticia)', 'modkind' => 'quiz', 'evaluative' => 'summative',
            'weight' => 2666])
        );
        $acts = $DB->count_records('local_crea_act');
        $rows = $DB->get_records('local_crea_contribution', null, 'id');
        $forumrow = $DB->get_record('local_crea_activity', ['id' => $forum->id]);

        foreach (['formative', 'diagnostic', 'none'] as $evaluative) {
            $this->assert_rule('weightnotsummative', fn() => activity_service::save_activity(
                $id,
                $this->rev(),
                $uuid,
                'share',
                $forum->uuid,
                self::data(['title' => $forum->title, 'evaluative' => $evaluative, 'weight' => 1000])
            ));
        }
        $this->assert_rule('weightinvalid', fn() => activity_service::save_activity(
            $id,
            $this->rev(),
            $uuid,
            'demonstrate',
            $assign->uuid,
            self::data(['modkind' => 'assign', 'evaluative' => 'summative', 'weight' => 10001])
        ));
        // The legacy entry «weight» refuses before converting: a fraction is never truncated (H2, S15-7).
        foreach ([-1, 12.9, -0.9, 'abc', 10000.9, '12.5', ''] as $weight) {
            $this->assert_rule('weightinvalid', fn() => activity_service::save_activity(
                $id,
                $this->rev(),
                $uuid,
                'demonstrate',
                $assign->uuid,
                self::data(['modkind' => 'assign', 'evaluative' => 'summative', 'weight' => $weight])
            ));
        }
        $this->assert_rule('activityinvalid', fn() => activity_service::save_activity(
            $id,
            $this->rev(),
            $uuid,
            'share',
            '',
            self::data(['modkind' => 'lesson'])
        ));
        $this->assert_rule('designnotfound', fn() => activity_service::save_activity(
            $id,
            $this->rev(),
            $uuid,
            'demonstrate',
            $forum->uuid,
            self::data()
        ));
        $this->assert_rule('designnotfound', fn() => activity_service::save_activity(
            $id,
            $this->rev(),
            $uuid,
            'explore',
            '',
            self::data()
        ));
        $this->assertEquals($forumrow, $DB->get_record('local_crea_activity', ['id' => $forum->id]));
        $this->assertEquals($rows, $DB->get_records('local_crea_contribution', null, 'id'));
        $this->assertSame($acts, $DB->count_records('local_crea_act'));

        // The form says it with the words of P4 and saves nothing.
        $form = new activity_form(null, null, 'post', '', [], true, activity_form::mock_ajax_submit(['projectid' => $id,
            'revision' => $this->rev(), 'module' => $uuid, 'activity' => $forum->uuid, 'moment' => 'share',
            'title' => $forum->title, 'intention' => 'I', 'hours' => '8', 'modkind' => 'forum', 'modality' => 'individual',
            'evaluative' => 'formative', 'w0' => '10', 'orientation' => '']), true);
        $this->assertFalse($form->is_validated());
        $this->assertSame($acts, $DB->count_records('local_crea_act'));

        // Changing the summative contribution touches only its own row.
        $form = new activity_form(null, null, 'post', '', [], true, activity_form::mock_ajax_submit(['projectid' => $id,
            'revision' => $this->rev(), 'module' => $uuid, 'activity' => $assign->uuid, 'moment' => 'show',
            'title' => $assign->title, 'intention' => $assign->intention, 'hours' => '16', 'modkind' => 'assign',
            'modality' => 'individual', 'evaluative' => 'summative', 'w0' => '40', 'orientation' => $assign->orientation,
            'criteria' => $assign->criteria]), true);
        $this->assertTrue($form->is_validated());
        $result = $form->process_dynamic_submission();
        $this->assertStringContainsString('stage=show', $result['url']);
        $this->assertSame([(string)$this->module(0)->objectiveuuid => 4000], activity_service::contributions((int)$assign->id));
        $this->assertSame([(string)$this->module(1)->objectiveuuid => 2666], activity_service::contributions((int)$other->id));
        $this->assertEquals($forumrow, $DB->get_record('local_crea_activity', ['id' => $forum->id]));
        $this->assertSame($acts + 1, $DB->count_records('local_crea_act'));

        // A contribution the matrix reconciles later (a transversal one, S14) stays while the activity is summative...
        $DB->insert_record('local_crea_contribution', (object)['activityid' => $assign->id, 'objectiveuuid' => 'transversal-1',
            'weight' => 500, 'timecreated' => time(), 'timemodified' => time()]);
        activity_service::save_activity($id, $this->rev(), $uuid, 'demonstrate', $assign->uuid, self::data([
            'title' => $assign->title, 'modkind' => 'assign', 'evaluative' => 'summative', 'weight' => 3500]));
        $this->assertEquals(
            ['transversal-1' => 500, (string)$this->module(0)->objectiveuuid => 3500],
            activity_service::contributions((int)$assign->id)
        );
        // ...and goes with the summative character, without touching any other activity.
        activity_service::save_activity($id, $this->rev(), $uuid, 'demonstrate', $assign->uuid, self::data([
            'title' => $assign->title, 'modkind' => 'assign', 'evaluative' => 'formative', 'weight' => 0]));
        $this->assertSame([], activity_service::contributions((int)$assign->id));
        $this->assertSame([(string)$this->module(1)->objectiveuuid => 2666], activity_service::contributions((int)$other->id));
        $this->assert_rule('designunchanged', fn() => activity_service::save_activity(
            $id,
            $this->rev(),
            $uuid,
            'demonstrate',
            $assign->uuid,
            self::data(['title' => $assign->title, 'modkind' => 'assign', 'evaluative' => 'formative'])
        ));

        // Coming from the matrix, the activity opens in its origin and says so; the matrix has no field to edit.
        $ficha = new ficha($this->f->project(), (int)$this->f->users['di']->id, new \moodle_url('/local/crea/index.php'), '');
        $moment = $ficha->module_view($ficha->module((string)$this->module(1)->uuid), 'show', ['open' => $other->uuid,
            'sub' => 'int', 'from' => 'matrix'])['moment'];
        $this->assertSame(get_string('design_origin_matrix', 'local_crea'), $moment['origin']);
        $this->assertTrue($moment['units'][0]['open']);
        $html = $this->render_matrix($ficha);
        $this->assertStringNotContainsString('<input', $html);
        $this->assertStringNotContainsString('<textarea', $html);
        $this->assertStringContainsString('from=matrix', $html);
    }

    /**
     * Only the assigned DI adds or edits an activity of Comparte or Demuestra, by the service or by a
     * direct link to the form; another project's activity is not found (RN-002, RN-008).
     *
     * Criterios: PA-C03-003B.
     *
     * @covers \local_crea\local\design\activity_service::save_activity
     * @covers \local_crea\form\activity_form
     */
    public function test_only_the_di(): void {
        global $DB;
        [$forum] = $this->forum_and_assignment();
        $id = (int)$this->f->project->id;
        $uuid = (string)$this->module(0)->uuid;
        $acts = $DB->count_records('local_crea_act');
        foreach (['expert', 'supervisor', 'leader', 'nobody', 'ev'] as $who) {
            $this->setUser($this->f->users[$who]);
            try {
                activity_service::save_activity($id, $this->rev(), $uuid, 'share', $forum->uuid, self::data([
                    'title' => 'Intrusa']));
                $this->fail($who . ' must not edit the design');
            } catch (access_denied $e) {
                $this->assertInstanceOf(access_denied::class, $e);
            }
            try {
                new activity_form(null, null, 'post', '', [], true, activity_form::mock_ajax_submit(['projectid' => $id,
                    'module' => $uuid, 'activity' => $forum->uuid, 'moment' => 'share']), true);
                $this->fail($who . ' must not open the activity editor by a direct link');
            } catch (access_denied $e) {
                $this->assertInstanceOf(access_denied::class, $e);
            }
        }
        $this->assertSame($acts, $DB->count_records('local_crea_act'));
        $this->assertSame('Socialización de experiencias (ficticia)', $DB->get_field(
            'local_crea_activity',
            'title',
            ['id' => $forum->id]
        ));

        $crea = $this->getDataGenerator()->get_plugin_generator('local_crea');
        $alien = $crea->create_module(['projectid' => $this->f->otherproject->id, 'title' => 'Módulo ajeno (ficticio)']);
        $this->setUser($this->f->users['di']);
        $this->assert_rule('designnotfound', fn() => activity_service::save_activity(
            $id,
            $this->rev(),
            (string)$alien->uuid,
            'share',
            '',
            self::data()
        ));
    }

    /**
     * A revision that is no longer the current one is refused (two tabs, double click), an activity asked
     * through another module is not found, and a suspended project or one not yet in development leaves
     * the design in consultation; nothing changes (RN-008, RN-023).
     *
     * Criterios: PA-C03-003B.
     *
     * @covers \local_crea\local\design\activity_service::save_activity
     */
    public function test_stale_other_module_and_suspended(): void {
        global $DB;
        [$forum, $assign] = $this->forum_and_assignment();
        $id = (int)$this->f->project->id;
        $uuid = (string)$this->module(0)->uuid;
        $old = $this->rev();
        activity_service::save_activity($id, $old, $uuid, 'demonstrate', $assign->uuid, self::data([
            'title' => $assign->title, 'modkind' => 'assign', 'evaluative' => 'summative', 'weight' => 3000]));
        $acts = $DB->count_records('local_crea_act');
        $rows = $DB->get_records('local_crea_contribution', null, 'id');
        $this->assert_rule('stale', fn() => activity_service::save_activity(
            $id,
            $old,
            $uuid,
            'demonstrate',
            $assign->uuid,
            self::data(['title' => $assign->title, 'modkind' => 'assign', 'evaluative' => 'summative', 'weight' => 5000])
        ));
        // The forum of module 1 asked through module 2 is not found, nor moved.
        $this->assert_rule('designnotfound', fn() => activity_service::save_activity(
            $id,
            $this->rev(),
            (string)$this->module(1)->uuid,
            'share',
            $forum->uuid,
            self::data(['title' => 'Movida'])
        ));
        $this->assertSame((int)$this->module(0)->id, (int)$DB->get_field(
            'local_crea_activity',
            'moduleid',
            ['id' => $forum->id]
        ));

        foreach (['mgmtstate' => 'suspended', 'status' => 'programmed'] as $field => $value) {
            $previous = $DB->get_field('local_crea_project', $field, ['id' => $id]);
            $DB->set_field('local_crea_project', $field, $value, ['id' => $id]);
            try {
                activity_service::save_activity($id, $this->rev(), $uuid, 'share', '', self::data(['title' => 'Nueva']));
                $this->fail('The design is consultation only when the project is ' . $value);
            } catch (access_denied $e) {
                $this->assertInstanceOf(access_denied::class, $e);
            }
            $DB->set_field('local_crea_project', $field, $previous, ['id' => $id]);
        }
        $this->assertEquals($rows, $DB->get_records('local_crea_contribution', null, 'id'));
        $this->assertSame($acts, $DB->count_records('local_crea_act'));
        $this->assertSame(2, activity_service::count((int)$this->module(0)->id));
    }

    /**
     * The matrix space rendered as the page shows it.
     *
     * @param ficha $ficha
     * @return string
     */
    private function render_matrix(ficha $ficha): string {
        global $PAGE;
        return $PAGE->get_renderer('core')->render_from_template('local_crea/ficha_design', $ficha->design('eval'));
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

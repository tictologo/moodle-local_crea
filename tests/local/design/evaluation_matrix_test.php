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

use local_crea\form\contributions_form;
use local_crea\local\access\access_denied;
use local_crea\local\access\rule_exception;
use local_crea\output\ficha;
use local_crea\tests\design_fixture;

/**
 * Integral assessment matrix 80/20 (RF-C03-004, HU-C03-004, P5): contributions of the activities to the
 * essential objective of each module and to the transversal objective, recomputed from the activities of
 * origin; differences explained and never corrected; conformities blocked while the matrix is not
 * consistent (RN-015, RN-016, RN-027). Every datum is fictitious (D7).
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_crea\local\design\evaluation_service
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\local_crea\local\design\evaluation_service::class)]
final class evaluation_matrix_test extends \advanced_testcase {
    /** @var design_fixture */
    private design_fixture $f;

    /** @var \stdClass[] Summative evidence of each module, in route order. */
    private array $evidence = [];

    /** @var \stdClass Formative forum of module 1. */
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
     * VIR-024 (ficticio) in development with three modules and one transversal objective; the DI gives
     * 70 essential (25 + 20 + 25) and 20 transversal (10 + 5 + 5): the starting point of PA-C03-004A/B.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->preventResetByRollback();
        $this->f = new design_fixture($this->getDataGenerator());
        $this->f->start();
        $this->setUser($this->f->users['di']);
        $id = (int)$this->f->project->id;
        $this->forum = activity_service::save_activity($id, $this->rev(), $this->module(0)->uuid, 'share', '', self::data([
            'title' => 'Socialización de experiencias (ficticia)']));
        foreach ([[2500, 1000], [2000, 500], [2500, 500]] as $i => [$ess, $tr]) {
            $module = $this->module($i);
            $this->evidence[$i] = activity_service::save_activity($id, $this->rev(), $module->uuid, 'demonstrate', '', self::data([
                'title' => 'Evidencia del objetivo esencial ' . ($i + 1) . ' (ficticia)', 'modkind' => 'assign',
                'evaluative' => 'summative', 'weights' => [(string)$module->objectiveuuid => $ess, 't1' => $tr]]));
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
     * The data of an activity as the DI types it.
     *
     * @param array $over
     * @return array
     */
    private static function data(array $over = []): array {
        return $over + ['title' => 'Actividad ficticia', 'intention' => 'Intención ficticia.', 'hours' => 800,
            'modkind' => 'forum', 'modality' => 'individual', 'evaluative' => 'formative',
            'orientation' => 'Orientación ficticia.', 'criteria' => ''];
    }

    /**
     * Every contribution stored, by activity and objective.
     *
     * @return array
     */
    private function stored(): array {
        global $DB;
        return array_map(
            fn($r) => [(int)$r->activityid, $r->objectiveuuid, (int)$r->weight],
            array_values($DB->get_records('local_crea_contribution', null, 'id'))
        );
    }

    /**
     * The DI raises OE 2 from 20 to 30 in the activity of origin: the matrix, recomputed from its only source,
     * becomes consistent (80 + 20 = 100); the act records the evaluative change with the contributions before
     * and after and the version of the module it affects; the record of the component lists it.
     *
     * Criterios: PA-C03-004A.
     *
     * @covers \local_crea\local\design\evaluation_service::state
     * @covers \local_crea\local\design\evaluation_service::changes
     * @covers \local_crea\local\design\activity_service::save_contributions
     * @covers \local_crea\output\ficha::design
     */
    public function test_adjust_to_80_20(): void {
        global $DB;
        $id = (int)$this->f->project->id;
        $state = evaluation_service::state($id);
        $this->assertSame(['m1', 'm2', 'm3', 't1'], array_column($state['objectives'], 'uuid'));
        $this->assertSame([7000, 2000, 9000, false], [$state['ess'], $state['tr'], $state['total'], $state['ok']]);
        $this->assertSame(['essless', 'total'], array_column($state['diffs'], 'code'));
        $this->assertCount(4, $state['rows']);
        $this->assertSame('Socialización de experiencias (ficticia)', $state['rows'][0]['activity']->title);
        $this->assertSame(0, $state['rows'][0]['total']);

        $module = $this->module(1);
        $acts = $DB->count_records('local_crea_act');
        activity_service::save_contributions($id, $this->rev(), $this->evidence[1]->uuid, ['m2' => 3000]);
        $state = evaluation_service::state($id);
        $this->assertSame([8000, 2000, 10000, true, []], [$state['ess'], $state['tr'], $state['total'], $state['ok'],
            $state['diffs']]);
        $this->assertSame([], evaluation_service::conformity_blockers($id));
        // Only the contribution typed changed: the transversal one of the same activity stays.
        $this->assertSame(['m2' => 3000, 't1' => 500], activity_service::contributions((int)$this->evidence[1]->id));
        $this->assertSame(['m1' => 2500, 't1' => 1000], activity_service::contributions((int)$this->evidence[0]->id));

        $this->assertSame($acts + 1, $DB->count_records('local_crea_act'));
        $act = $DB->get_record('local_crea_act', ['action' => 'edit_contributions'], '*', MUST_EXIST);
        $this->assertSame(
            [(int)$this->f->users['di']->id, 'module', (int)$module->id, (int)$module->version],
            [(int)$act->userid, $act->objecttype, (int)$act->objectid, (int)$act->objectversion]
        );
        $payload = json_decode($act->payload, true);
        $this->assertSame(['m2' => 2000, 't1' => 500], $payload['contributionsbefore']);
        $this->assertSame(['m2' => 3000, 't1' => 500], $payload['contributionsafter']);
        $this->assertSame(['module' => $module->uuid, 'version' => (int)$module->version], $payload['affected']);
        $this->assertSame('evaluation', $payload['component']);
        $this->assertSame((int)$act->id, (int)evaluation_service::changes($id)[0]->id);

        $ficha = new ficha($this->f->project(), (int)$this->f->users['di']->id, new \moodle_url('/local/crea/index.php'), '');
        $view = $ficha->design('eval');
        $this->assertSame(['EO 1', 'EO 2', 'EO 3', 'TO 1'], array_column($view['cols'], 'key'));
        $this->assertSame(['25.00', '30.00', '25.00', '20.00'], array_column($view['sums'], 'v'));
        $this->assertSame(['100.00', 'ok', 'Consistent matrix', false], [$view['total'], $view['okcls'], $view['oklabel'],
            $view['hasdiffs']]);
        $this->assertTrue($view['rows'][2]['can']);
        $this->assertStringContainsString('EO 2 20.00 → 30.00', $view['validation']['log'][0]['what']);
        $this->assertFalse($view['validation']['vals'][0]['review']);
        // A consistent matrix with nothing to change is refused as unchanged.
        $this->expectException(rule_exception::class);
        activity_service::save_contributions($id, $this->rev(), $this->evidence[1]->uuid, ['m2' => 3000]);
    }

    /**
     * 90 % and 110 % are explained with their origin and block the conformities; negative values, more than
     * 100, an objective that is not a column and a contribution to a formative activity are refused and
     * nothing is saved. Nothing is ever corrected or spread automatically.
     *
     * Criterios: PA-C03-004B.
     *
     * @covers \local_crea\local\design\evaluation_service::conformity_blockers
     * @covers \local_crea\local\design\evaluation_service::explain
     * @covers \local_crea\local\design\activity_service::save_contributions
     * @covers \local_crea\form\contributions_form
     * @covers \local_crea\output\ficha::design
     */
    public function test_inconsistent_blocks_and_explains(): void {
        global $DB;
        $id = (int)$this->f->project->id;
        // 90 %: explained, blocked, not corrected.
        $before = $this->stored();
        $this->assertSame([
            'Essential objectives: they sum 70.00; 10.00 points missing to reach 80.',
            'Course total: 90.00 of 100.',
        ], evaluation_service::conformity_blockers($id));
        $this->assertSame($before, $this->stored());
        $ficha = new ficha($this->f->project(), (int)$this->f->users['expert']->id, new \moodle_url('/local/crea/index.php'), '');
        $view = $ficha->design('eval');
        $this->assertTrue($view['hasdiffs']);
        $this->assertSame('warn', $view['okcls']);
        $this->assertTrue($view['validation']['vals'][0]['review']);
        $this->assertStringContainsString('Expert', $view['validation']['vals'][0]['hint']);
        $this->assertFalse($view['rows'][1]['can']);

        // 110 %.
        activity_service::save_contributions($id, $this->rev(), $this->evidence[1]->uuid, ['m2' => 4000]);
        $this->assertSame([
            'Essential objectives: they sum 90.00; 10.00 points over 80.',
            'Course total: 110.00 of 100.',
        ], evaluation_service::conformity_blockers($id));
        $before = $this->stored();
        $acts = $DB->count_records('local_crea_act');

        foreach ([['m2' => -100], ['m2' => 10001], ['m2' => '30']] as $bad) {
            $this->assert_rule('weightinvalid', fn() => activity_service::save_contributions(
                $id,
                $this->rev(),
                $this->evidence[1]->uuid,
                $bad
            ));
        }
        $this->assert_rule('designnotfound', fn() => activity_service::save_contributions(
            $id,
            $this->rev(),
            $this->evidence[1]->uuid,
            ['objetivo-ajeno' => 100]
        ));
        $this->assert_rule('weightnotsummative', fn() => activity_service::save_contributions(
            $id,
            $this->rev(),
            $this->forum->uuid,
            ['t1' => 500]
        ));
        $this->assert_rule('weightnotsummative', fn() => activity_service::save_activity(
            $id,
            $this->rev(),
            $this->module(0)->uuid,
            'share',
            $this->forum->uuid,
            self::data(['title' => $this->forum->title,
            'weights' => ['t1' => 500]])
        ));
        $this->assertSame($before, $this->stored());
        $this->assertSame($acts, $DB->count_records('local_crea_act'));

        // The form of «Contribuciones» says it with the words of P5 and saves nothing.
        $args = ['projectid' => $id, 'revision' => $this->rev(), 'module' => $this->module(1)->uuid,
            'activity' => $this->evidence[1]->uuid];
        foreach (
            ['-5' => 'eval_contrib_negative', '120' => 'rule_weightinvalid', 'diez' => 'rule_weightinvalid',
            '1e1' => 'rule_weightinvalid'] as $v => $key
        ) {
            $form = new contributions_form(null, null, 'post', '', [], true, contributions_form::mock_ajax_submit($args
                + ['w1' => $v]), true);
            $this->assertFalse($form->is_validated());
        }
        $form = new contributions_form(null, null, 'post', '', [], true, contributions_form::mock_ajax_submit([
            'activity' => $this->forum->uuid, 'module' => $this->module(0)->uuid, 'w3' => '5'] + $args), true);
        $this->assertFalse($form->is_validated());
        $this->assertSame($before, $this->stored());
        $this->assertSame($acts, $DB->count_records('local_crea_act'));

        // Back to 30 with the form: consistent, the conformities are no longer blocked by the matrix.
        $form = new contributions_form(null, null, 'post', '', [], true, contributions_form::mock_ajax_submit($args
            + ['w0' => '0', 'w1' => '30', 'w2' => '0', 'w3' => '5']), true);
        $this->assertTrue($form->is_validated());
        $result = $form->process_dynamic_submission();
        $this->assertSame(get_string('eval_saved_ok', 'local_crea'), $result['message']);
        $this->assertStringContainsString('space=eval', $result['url']);
        $this->assertSame([], evaluation_service::conformity_blockers($id));
    }

    /**
     * Only the assigned DI adjusts contributions, by the service or by a direct link to the form; a stale
     * revision or an activity of another project is refused; nothing changes (RN-002, RN-008, RN-023).
     *
     * Criterios: PA-C03-004B.
     *
     * @covers \local_crea\local\design\activity_service::save_contributions
     * @covers \local_crea\form\contributions_form
     */
    public function test_only_the_di_and_current_revision(): void {
        global $DB;
        $id = (int)$this->f->project->id;
        $before = $this->stored();
        $acts = $DB->count_records('local_crea_act');
        foreach (['expert', 'supervisor', 'leader', 'nobody', 'ev'] as $who) {
            $this->setUser($this->f->users[$who]);
            try {
                activity_service::save_contributions($id, $this->rev(), $this->evidence[1]->uuid, ['m2' => 3000]);
                $this->fail($who . ' must not adjust the matrix');
            } catch (access_denied $e) {
                $this->assertInstanceOf(access_denied::class, $e);
            }
            try {
                new contributions_form(null, null, 'post', '', [], true, contributions_form::mock_ajax_submit([
                    'projectid' => $id, 'activity' => $this->evidence[1]->uuid]), true);
                $this->fail($who . ' must not open the contributions by a direct link');
            } catch (access_denied $e) {
                $this->assertInstanceOf(access_denied::class, $e);
            }
        }
        $this->setUser($this->f->users['di']);
        $old = $this->rev();
        activity_service::save_contributions($id, $old, $this->evidence[0]->uuid, ['m1' => 3000]);
        $this->assert_rule('stale', fn() => activity_service::save_contributions(
            $id,
            $old,
            $this->evidence[1]->uuid,
            ['m2' => 3000]
        ));
        // A suspended project is consultation only: nothing changes in the contributions (H6, S15-10).
        $DB->set_field('local_crea_project', 'mgmtstate', 'suspended', ['id' => $id]);
        $stored = $this->stored();
        try {
            activity_service::save_contributions($id, $this->rev(), $this->evidence[1]->uuid, ['m2' => 3000]);
            $this->fail('A suspended project is consultation only');
        } catch (access_denied $e) {
            $this->assertSame($stored, $this->stored());
        }
        $DB->set_field('local_crea_project', 'mgmtstate', 'active', ['id' => $id]);
        $crea = $this->getDataGenerator()->get_plugin_generator('local_crea');
        $alien = $crea->create_module(['projectid' => $this->f->otherproject->id, 'title' => 'Módulo ajeno (ficticio)']);
        $other = $crea->create_activity(['moduleid' => $alien->id, 'moment' => 'demonstrate', 'title' => 'Ajena (ficticia)',
            'evaluative' => 'summative']);
        $this->assert_rule('designnotfound', fn() => activity_service::save_contributions(
            $id,
            $this->rev(),
            $other->uuid,
            ['m1' => 100]
        ));
        $this->assertSame($acts + 1, $DB->count_records('local_crea_act'));
        $this->assertSame(['m2' => 2000, 't1' => 500], activity_service::contributions((int)$this->evidence[1]->id));
        $this->assertNotSame($before, $this->stored());
    }

    /**
     * A contribution to an objective that is no longer in the adopted source is explained as a difference,
     * cannot be raised and is withdrawn by the DI in «Contribuciones»; nothing else of the activity changes.
     *
     * Criterios: PA-C03-004B.
     *
     * @covers \local_crea\local\design\activity_service::save_contributions
     * @covers \local_crea\local\design\evaluation_service::state
     * @covers \local_crea\form\contributions_form
     */
    public function test_foreign_contribution_is_withdrawn(): void {
        global $DB;
        $id = (int)$this->f->project->id;
        $DB->insert_record('local_crea_contribution', (object)['activityid' => $this->evidence[1]->id,
            'objectiveuuid' => 't9', 'weight' => 300, 'timecreated' => time(), 'timemodified' => time()]);
        $this->assertContains('foreign', array_column(evaluation_service::state($id)['diffs'], 'code'));
        $this->assert_rule('designnotfound', fn() => activity_service::save_contributions(
            $id,
            $this->rev(),
            $this->evidence[1]->uuid,
            ['t9' => 500]
        ));
        $args = ['projectid' => $id, 'revision' => $this->rev(), 'module' => $this->module(1)->uuid,
            'activity' => $this->evidence[1]->uuid, 'w0' => '0', 'w1' => '30', 'w2' => '0', 'w3' => '5', 'dropforeign' => 1];
        $form = new contributions_form(null, null, 'post', '', [], true, contributions_form::mock_ajax_submit($args), true);
        $this->assertTrue($form->is_validated());
        $form->process_dynamic_submission();
        $this->assertSame(['m2' => 3000, 't1' => 500], activity_service::contributions((int)$this->evidence[1]->id));
        $this->assertTrue(evaluation_service::state($id)['ok']);
    }

    /**
     * A later source retires the third essential objective (a correction of its transcription) while the
     * started project keeps module 3: its column stays, marked; its contribution is kept, does not count and
     * blocks the conformities as a difference; it cannot be raised, it can stay or be withdrawn with 0 (H1 of
     * Codex S10–S15, S14-2, S15-6).
     *
     * Criterios: PA-C03-004B, PA-C02-003A.
     *
     * @covers \local_crea\local\design\evaluation_service::objectives
     * @covers \local_crea\local\design\evaluation_service::state
     * @covers \local_crea\local\design\activity_service::save_contributions
     * @covers \local_crea\form\contributions_form
     */
    public function test_retired_essential_objective(): void {
        global $DB;
        $id = (int)$this->f->project->id;
        // OE 2 reaches 30: with the retired objective out, the essentials would still sum 80 if it counted.
        activity_service::save_contributions($id, $this->rev(), $this->evidence[1]->uuid, ['m2' => 3000, 't1' => 500]);
        $this->assertTrue(evaluation_service::state($id)['ok']);
        \local_crea\local\curricular\curricular_service::correct_transcription(
            $id,
            $this->rev(),
            'essentials',
            "Comprender los fundamentos del aprendizaje (ficticio).\nAplicar teorías del aprendizaje (ficticio).",
            'Se retira el tercer objetivo esencial (ficticio).'
        );
        $this->assertCount(3, module_service::modules($id));

        $state = evaluation_service::state($id);
        $this->assertSame(['m1', 'm2', 'm3', 't1'], array_column($state['objectives'], 'uuid'));
        $this->assertSame([false, false, true, false], array_column($state['objectives'], 'retired'));
        $this->assertSame(['m3' => 2500, 't1' => 500], $state['rows'][3]['weights']);
        $this->assertSame([5500, 2000, false], [$state['ess'], $state['tr'], $state['ok']]);
        $this->assertSame(['retired', 'essless', 'total'], array_column($state['diffs'], 'code'));
        $this->assertSame(3, $state['diffs'][0]['a']['objective']);
        $this->assertNotEmpty(evaluation_service::conformity_blockers($id));

        // Raising it is refused and changes nothing.
        $before = $this->stored();
        $acts = $DB->count_records('local_crea_act');
        $this->assert_rule('weightretired', fn() => activity_service::save_contributions(
            $id,
            $this->rev(),
            $this->evidence[2]->uuid,
            ['m3' => 3000]
        ));
        $args = ['projectid' => $id, 'revision' => $this->rev(), 'module' => $this->module(2)->uuid,
            'activity' => $this->evidence[2]->uuid, 'w0' => '0', 'w1' => '0', 'w2' => '30', 'w3' => '5'];
        $form = new contributions_form(null, null, 'post', '', [], true, contributions_form::mock_ajax_submit($args), true);
        $this->assertFalse($form->is_validated());
        $this->assertSame($before, $this->stored());
        $this->assertSame($acts, $DB->count_records('local_crea_act'));

        // Keeping it while another column changes is allowed; withdrawing it with 0 clears the difference.
        activity_service::save_contributions($id, $this->rev(), $this->evidence[2]->uuid, ['m3' => 2500, 't1' => 600]);
        $this->assertSame(['m3' => 2500, 't1' => 600], activity_service::contributions((int)$this->evidence[2]->id));
        $args['revision'] = $this->rev();
        $args['w2'] = '0';
        $form = new contributions_form(null, null, 'post', '', [], true, contributions_form::mock_ajax_submit($args), true);
        $this->assertTrue($form->is_validated());
        $form->process_dynamic_submission();
        $this->assertSame(['t1' => 500], activity_service::contributions((int)$this->evidence[2]->id));
        $this->assertNotContains('retired', array_column(evaluation_service::state($id)['diffs'], 'code'));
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

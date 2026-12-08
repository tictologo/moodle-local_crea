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

use local_crea\form\decide_form;
use local_crea\form\observation_act_form;
use local_crea\form\observation_form;
use local_crea\local\access\access_denied;
use local_crea\local\access\rule_exception;
use local_crea\local\design\activity_service;
use local_crea\local\design\module_service;
use local_crea\output\ficha;
use local_crea\tests\design_fixture;

/**
 * Observations, returns and local blocks (RF-C03-008, HU-C03-008, P6): each observation belongs to one object
 * and version, with category, severity and a responsible; the DI attends it with evidence and whoever holds the
 * function of the category verifies or reopens it; a blocking one blocks only its object (RN-011, RN-028). A
 * change of a module that has a copy is recorded with its class (S17). Every datum is fictitious (D7).
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_crea\local\validation\observation_service
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\local_crea\local\validation\observation_service::class)]
final class observation_test extends \advanced_testcase {
    /** @var design_fixture */
    private design_fixture $f;

    /** @var \stdClass Lesson of Explora of module 1. */
    private \stdClass $lesson;

    /** @var \stdClass Page of the lesson. */
    private \stdClass $page;

    /** @var \stdClass Summative assignment of Demuestra of module 1. */
    private \stdClass $assign;

    /** @var array Data of the assignment, as saved. */
    private array $assigndata = ['title' => 'Evidencia ficticia', 'intention' => 'Intención ficticia.', 'hours' => 1600,
        'modkind' => 'assign', 'modality' => 'individual', 'evaluative' => 'summative',
        'orientation' => 'Orientación ficticia.', 'criteria' => 'Criterio ficticio.', 'weight' => 2667];

    /**
     * Load the fixture.
     */
    public static function setUpBeforeClass(): void {
        global $CFG;
        parent::setUpBeforeClass();
        require_once($CFG->dirroot . '/local/crea/tests/classes/design_fixture.php');
    }

    /**
     * VIR-024 (ficticio) in development; module 1 (48 h) complete, as in validation_test.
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
        $this->page = activity_service::save_page($id, $this->rev(), $this->lesson->uuid, '', ['title' => 'Página ficticia',
            'intention' => 'Propósito ficticio.']);
        activity_service::save_activity($id, $this->rev(), $uuid, 'share', '', ['title' => 'Foro ficticio',
            'intention' => 'Intención ficticia.', 'hours' => 1600, 'modkind' => 'forum', 'modality' => 'collaborative',
            'evaluative' => 'formative', 'orientation' => 'Orientación ficticia.', 'criteria' => '', 'weight' => 0]);
        $this->assign = activity_service::save_activity($id, $this->rev(), $uuid, 'demonstrate', '', $this->assigndata);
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
     * Fictitious observation data.
     *
     * @param string $category
     * @param string $severity
     * @return array
     */
    private function obs(string $category, string $severity = 'blocking'): array {
        return ['category' => $category, 'severity' => $severity, 'statement' => 'Observación ficticia.',
            'evidence' => 'Evidencia ficticia.'];
    }

    /**
     * Assert that a call is refused with a rule and writes nothing.
     *
     * @param string $rule
     * @param callable $call
     */
    private function assert_rule(string $rule, callable $call): void {
        global $DB;
        $acts = $DB->count_records('local_crea_act');
        $obs = $DB->count_records('local_crea_observation');
        try {
            $call();
            $this->fail('Expected rule ' . $rule);
        } catch (rule_exception $e) {
            $this->assertSame($rule, $e->rule);
        }
        $this->assertSame($acts, $DB->count_records('local_crea_act'));
        $this->assertSame($obs, $DB->count_records('local_crea_observation'));
    }

    /**
     * Assert that a call is refused by the access policy and writes nothing.
     *
     * @param callable $call
     */
    private function assert_denied(callable $call): void {
        global $DB;
        $acts = $DB->count_records('local_crea_act');
        $obs = $DB->count_records('local_crea_observation');
        try {
            $call();
            $this->fail('Expected access_denied');
        } catch (access_denied $e) {
            $this->assertSame($acts, $DB->count_records('local_crea_act'));
            $this->assertSame($obs, $DB->count_records('local_crea_observation'));
        }
    }

    /**
     * Two blocks in different modules and a recommendation: attending and verifying one resolves only that one,
     * the recommendation never blocks, and reading the lists or the review creates no observation.
     *
     * Criterios: PA-C03-008A.
     *
     * @covers \local_crea\local\validation\observation_service::register
     * @covers \local_crea\local\validation\observation_service::attend
     * @covers \local_crea\local\validation\observation_service::verify
     * @covers \local_crea\local\validation\observation_service::blocks
     * @covers \local_crea\local\validation\observation_service::list
     * @covers \local_crea\local\validation\observation_service::history
     */
    public function test_local_blocks(): void {
        global $DB;
        $id = (int)$this->f->project->id;
        $m1 = $this->module(0);
        $m2 = $this->module(1);
        validation_service::present_module($id, $this->rev(), $m1->uuid);

        $this->as('supervisor');
        $a = observation_service::register($id, $this->rev(), 'activity:' . $this->assign->uuid, $this->obs('ped'));
        $rec = observation_service::register($id, $this->rev(), 'page:' . $this->page->uuid, $this->obs('com', 'recommendation'));
        $this->as('expert');
        $b = observation_service::register($id, $this->rev(), 'module:' . $m2->uuid, $this->obs('disc'));

        $this->assertSame('OBS-024-001', observation_service::code($a));
        $this->assertSame((int)$m1->id, (int)$a->objectid);
        $this->assertSame('activity', $a->itemtype);
        $this->assertSame('page', $rec->itemtype);
        $this->assertSame(1, (int)$a->version);
        $this->assertNotNull($a->versionid);
        $this->assertSame((int)$this->f->users['di']->id, (int)$a->responsibleid);
        $this->assertSame((int)$this->f->users['supervisor']->id, (int)$a->reviewerid);
        $this->assertSame((int)$this->f->users['expert']->id, (int)$b->reviewerid);
        $this->assertSame(['OBS-024-001'], observation_service::blocks('module', (int)$m1->id));
        $this->assertSame(['OBS-024-003'], observation_service::blocks('module', (int)$m2->id));
        $this->assertSame(3, $DB->count_records('local_crea_act', ['action' => 'observe']));

        // Reading creates nothing.
        $count = $DB->count_records('local_crea_observation');
        $ficha = new ficha($this->f->project(), (int)$this->f->users['di']->id, new \moodle_url('/local/crea/index.php'), '');
        $ficha->module_view($ficha->module($m1->uuid), 'review');
        $ficha->quality();
        observation_service::list($id);
        $this->assertSame($count, $DB->count_records('local_crea_observation'));

        // The DI attends the block: it is still a block until it is verified, but no longer an open one.
        $this->as('di');
        $result = observation_service::attend($id, $this->rev(), $a->uuid, 'Ajuste ficticio.');
        $this->assertNull($result['approved']);
        $this->assertSame('attended', $result['observation']->status);
        $this->assertSame(['OBS-024-001'], observation_service::blocks('module', (int)$m1->id));
        $this->assertSame([], observation_service::blocks('module', (int)$m1->id, true));

        $this->as('supervisor');
        observation_service::verify($id, $this->rev(), $a->uuid, 'Verificación ficticia.');
        $this->assertSame([], observation_service::blocks('module', (int)$m1->id));
        $this->assertSame(['OBS-024-003'], observation_service::blocks('module', (int)$m2->id));
        $this->assertSame('open', $DB->get_field('local_crea_observation', 'status', ['id' => $rec->id]));

        $history = observation_service::history($DB->get_record('local_crea_observation', ['id' => $a->id]));
        $this->assertSame(['observe', 'attend', 'verify'], array_map(fn($h) => $h->action, $history));
        $this->assertSame('Ajuste ficticio.', $history[1]->reason);
        // Not verified first, newest first.
        $this->assertSame([(int)$b->id, (int)$rec->id, (int)$a->id], array_map(
            fn($o) => (int)$o->id,
            observation_service::list($id)
        ));
        $this->assertSame([(int)$rec->id, (int)$a->id], array_map(
            fn($o) => (int)$o->id,
            observation_service::list($id, 'module', (int)$m1->id)
        ));
    }

    /**
     * Only the function of the category verifies; the DI never verifies; a reason or evidence is required; the
     * cycle cannot be skipped; nothing is ever deleted. Every refusal writes nothing.
     *
     * Criterios: PA-C03-008B.
     *
     * @covers \local_crea\local\validation\observation_service::register
     * @covers \local_crea\local\validation\observation_service::verify
     * @covers \local_crea\local\validation\observation_service::reopen
     * @covers \local_crea\local\validation\observation_service::resolve
     */
    public function test_refusals(): void {
        global $DB;
        $id = (int)$this->f->project->id;
        $m1 = $this->module(0);
        $target = 'module:' . $m1->uuid;

        // Each function registers only its own categories; the DI registers none.
        $this->as('di');
        $this->assert_denied(fn() => observation_service::register($id, $this->rev(), $target, $this->obs('ped')));
        $this->as('expert');
        $this->assert_denied(fn() => observation_service::register($id, $this->rev(), $target, $this->obs('com')));
        $this->assert_rule('obscategory', fn() => observation_service::register(
            $id,
            $this->rev(),
            $target,
            $this->obs('otra')
        ));
        $this->assert_rule('obsseverity', fn() => observation_service::register(
            $id,
            $this->rev(),
            $target,
            $this->obs('disc', 'grave')
        ));
        $this->assert_rule('obsstatement', fn() => observation_service::register(
            $id,
            $this->rev(),
            $target,
            ['statement' => '  '] + $this->obs('disc')
        ));
        $this->assert_denied(fn() => observation_service::register($id, $this->rev(), 'activity:no-such', $this->obs('disc')));
        $this->assert_denied(fn() => observation_service::register($id, $this->rev(), 'component:other', $this->obs('disc')));
        $this->assert_rule('stale', fn() => observation_service::register($id, $this->rev() - 1, $target, $this->obs('disc')));

        $this->as('supervisor');
        $this->assert_denied(fn() => observation_service::register($id, $this->rev(), $target, $this->obs('disc')));
        $obs = observation_service::register($id, $this->rev(), $target, $this->obs('com'));
        $this->assertSame('ped', observation_service::role('com'));

        // Verifying an open observation skips the cycle; the expert does not verify a communicative one.
        $this->assert_rule('obsstatus', fn() => observation_service::verify($id, $this->rev(), $obs->uuid, 'Ficticio.'));
        $this->as('di');
        $this->assert_rule('obsevidence', fn() => observation_service::attend($id, $this->rev(), $obs->uuid, ' '));
        observation_service::attend($id, $this->rev(), $obs->uuid, 'Ajuste ficticio.');
        $this->assert_rule('obsstatus', fn() => observation_service::attend($id, $this->rev(), $obs->uuid, 'Otra vez.'));
        $this->assert_denied(fn() => observation_service::verify($id, $this->rev(), $obs->uuid, 'Ficticio.'));
        $this->as('expert');
        $this->assert_denied(fn() => observation_service::verify($id, $this->rev(), $obs->uuid, 'Ficticio.'));
        $this->assert_denied(fn() => observation_service::verify($id, $this->rev(), 'no-such-uuid', 'Ficticio.'));

        // The supervisor verifies and reopens with a reason: the block is back.
        $this->as('supervisor');
        observation_service::verify($id, $this->rev(), $obs->uuid, 'Verificación ficticia.');
        $this->assertSame([], observation_service::blocks('module', (int)$m1->id));
        $this->assert_rule('obsreason', fn() => observation_service::reopen($id, $this->rev(), $obs->uuid, ''));
        $result = observation_service::reopen($id, $this->rev(), $obs->uuid, 'Motivo ficticio.');
        $this->assertSame('open', $result['observation']->status);
        $this->assertSame(['OBS-024-001'], observation_service::blocks('module', (int)$m1->id));
        $this->assertSame(4, $DB->count_records('local_crea_act', ['objecttype' => 'observation']));

        // Nothing deletes an observation.
        $this->assertFalse(method_exists(observation_service::class, 'delete'));
        $this->assertSame(1, $DB->count_records('local_crea_observation'));
    }

    /**
     * Returning with a block: the copy is marked returned, the conformity the expert already gave stays, nobody
     * decides while the block is pending, presenting again waits for the attention, and a change of tutoring
     * keeps the disciplinary conformity on the next copy (P6, S17-3). Approval comes with the second conformity.
     *
     * Criterios: PA-C03-007B, PA-C03-008A.
     *
     * @covers \local_crea\local\validation\validation_service::return_module
     * @covers \local_crea\local\validation\validation_service::present_module
     * @covers \local_crea\local\validation\validation_service::change_class
     * @covers \local_crea\local\validation\validation_service::approve_if_ready
     */
    public function test_return_and_tutoring_change(): void {
        global $DB;
        $id = (int)$this->f->project->id;
        $m1 = $this->module(0);
        $v1 = validation_service::present_module($id, $this->rev(), $m1->uuid);
        $this->as('expert');
        validation_service::conform_module($id, $this->rev(), (int)$v1->id, 'disc');

        $this->as('supervisor');
        $target = 'activity:' . $this->assign->uuid;
        $this->assert_denied(fn() => validation_service::return_module(
            $id,
            $this->rev(),
            (int)$v1->id,
            'disc',
            $target,
            $this->obs('disc')
        ));
        $this->assert_rule('obscategory', fn() => validation_service::return_module(
            $id,
            $this->rev(),
            (int)$v1->id,
            'ped',
            $target,
            $this->obs('disc')
        ));
        $this->assert_rule('obstarget', fn() => validation_service::return_module(
            $id,
            $this->rev(),
            (int)$v1->id,
            'ped',
            'module:' . $this->module(1)->uuid,
            $this->obs('ped')
        ));
        $result = validation_service::return_module(
            $id,
            $this->rev(),
            (int)$v1->id,
            'ped',
            $target,
            $this->obs('ped'),
            'Nota ficticia.'
        );
        $this->assertSame('returned', $result['version']->status);
        $this->assertSame((int)$result['actid'], (int)$result['observation']->returnactid);
        $return = $DB->get_record('local_crea_act', ['id' => $result['actid']]);
        $this->assertSame('return', $return->action);
        $this->assertSame('ped', $return->result);
        $state = validation_service::module_state($this->module(0));
        $this->assertSame('returned', $state['status']);
        $this->assertSame(['disc'], array_keys($state['conf']));
        $this->assert_rule('blockpending', fn() => validation_service::conform_module($id, $this->rev(), (int)$v1->id, 'ped'));

        // The DI adjusts the orientation (tutoring); presenting waits while the block is open.
        $this->as('di');
        $this->assert_rule('changerequired', fn() => activity_service::save_orientation(
            $id,
            $this->rev(),
            $this->assign->uuid,
            'Orientación ajustada (ficticia).'
        ));
        activity_service::save_orientation(
            $id,
            $this->rev(),
            $this->assign->uuid,
            'Orientación ajustada (ficticia).',
            ['class' => 'tutoring', 'reason' => 'Atiende OBS-024-001 (ficticio).']
        );
        $this->assert_rule('presentinconsistent', fn() => validation_service::present_module($id, $this->rev(), $m1->uuid));
        observation_service::attend($id, $this->rev(), $result['observation']->uuid, 'Orientación ajustada (ficticia).');
        $v2 = validation_service::present_module($id, $this->rev(), $m1->uuid);
        $this->assertSame('tutoring', $v2->changeclass);
        $this->assertSame('superseded', $DB->get_field('local_crea_version', 'status', ['id' => $v1->id]));
        $state = validation_service::module_state($this->module(0));
        $this->assertSame(['disc'], array_keys($state['conf']));
        $this->assertSame('carry', $state['conf']['disc']->action);

        // The attended block still holds the decision; verifying it does not approve without the second conformity.
        $this->as('supervisor');
        $this->assert_rule('blockpending', fn() => validation_service::conform_module($id, $this->rev(), (int)$v2->id, 'ped'));
        $verified = observation_service::verify($id, $this->rev(), $result['observation']->uuid, 'Verificación ficticia.');
        $this->assertNull($verified['approved']);
        $final = validation_service::conform_module($id, $this->rev(), (int)$v2->id, 'ped');
        $this->assertSame('approved', $final['version']->status);
        $approve = $DB->get_record('local_crea_act', ['objecttype' => 'version', 'objectid' => $v2->id, 'action' => 'approve']);
        $this->assertCount(2, json_decode($approve->payload, true)['conformities']);
    }

    /**
     * Change classes of an edit of a module with a copy: a class is required with a reason and must match what
     * changed; an editorial change fixes a new version at once and keeps the approval and both conformities; a
     * didactic one needs both again; an evaluative one keeps the disciplinary conformity when presenting.
     *
     * Criterios: PA-C03-007B.
     *
     * @covers \local_crea\local\validation\validation_service::after_edit
     * @covers \local_crea\local\validation\validation_service::kinds
     * @covers \local_crea\local\validation\validation_service::change_class
     */
    public function test_change_classes(): void {
        global $DB;
        $id = (int)$this->f->project->id;
        $m1 = $this->module(0);
        $v1 = validation_service::present_module($id, $this->rev(), $m1->uuid);
        $this->as('expert');
        validation_service::conform_module($id, $this->rev(), (int)$v1->id, 'disc');
        $this->as('supervisor');
        validation_service::conform_module($id, $this->rev(), (int)$v1->id, 'ped');

        $this->as('di');
        $lesson = fn(array $data, array $change = []) => activity_service::save_lesson(
            $id,
            $this->rev(),
            $m1->uuid,
            $this->lesson->uuid,
            $data + ['title' => 'Lección ficticia', 'intention' => 'Intención ficticia.',
            'hours' => 1600,
            'orientation' => 'Orientación ficticia.'],
            $change
        );
        $this->assert_rule('changerequired', fn() => $lesson(['title' => 'Lección ficticia (redacción)']));
        $this->assert_rule('changereason', fn() => $lesson(
            ['title' => 'Lección ficticia (redacción)'],
            ['class' => 'editorial', 'reason' => ' ']
        ));
        $this->assert_rule('changeclass', fn() => $lesson(
            ['title' => 'Lección ficticia (redacción)'],
            ['class' => 'evaluative', 'reason' => 'Motivo ficticio.']
        ));
        $this->assert_rule('changeclass', fn() => $lesson(['hours' => 1500], ['class' => 'editorial',
            'reason' => 'Motivo ficticio.']));
        $this->assertSame(1, $DB->count_records('local_crea_version'));

        // Editorial: version 2 at once, still approved, both conformities carried.
        $lesson(['title' => 'Lección ficticia (redacción)'], ['class' => 'editorial', 'reason' => 'Errata ficticia.']);
        $state = validation_service::module_state($this->module(0));
        $this->assertSame(2, (int)$state['version']->version);
        $this->assertSame('editorial', $state['version']->changeclass);
        $this->assertSame('approved', $state['status']);
        $this->assertSame(['disc', 'ped'], array_keys($state['conf']));
        $this->assertSame(['carry', 'carry'], array_values(array_map(fn($a) => $a->action, $state['conf'])));
        $this->assertSame(2, (int)$this->module(0)->version);
        $change = $DB->get_record('local_crea_act', ['action' => 'change']);
        $this->assertSame('editorial', $change->result);
        $this->assertSame('Errata ficticia.', $change->reason);

        // Didactic: the content changes, nothing is carried when presenting.
        $lesson(['intention' => 'Intención ajustada (ficticia).'], ['class' => 'didactic', 'reason' => 'Motivo ficticio.']);
        $this->assertSame('changed', validation_service::module_state($this->module(0))['status']);
        $v3 = validation_service::present_module($id, $this->rev(), $m1->uuid);
        $this->assertSame('didactic', $v3->changeclass);
        $this->assertSame([], validation_service::module_state($this->module(0))['conf']);

        // Evaluative: only the criteria of the assignment; the disciplinary conformity carries to version 4.
        $this->as('expert');
        validation_service::conform_module($id, $this->rev(), (int)$v3->id, 'disc');
        $this->as('di');
        activity_service::save_activity(
            $id,
            $this->rev(),
            $m1->uuid,
            'demonstrate',
            $this->assign->uuid,
            ['criteria' => 'Criterio ajustado (ficticio).'] + $this->assigndata,
            ['class' => 'evaluative', 'reason' => 'Motivo ficticio.']
        );
        $v4 = validation_service::present_module($id, $this->rev(), $m1->uuid);
        $this->assertSame('evaluative', $v4->changeclass);
        $state = validation_service::module_state($this->module(0));
        $this->assertSame(['disc'], array_keys($state['conf']));
        $this->assertSame('evaluative', json_decode($state['conf']['disc']->payload, true)['class']);
    }

    /**
     * The declared class is checked against the content: a change of tutoring with a new need is didactic and
     * carries nothing; editorial is only wording (criteria are not); an editorial change of a returned copy keeps
     * it returned with its observations (S17-7).
     *
     * Criterios: PA-C03-007B.
     *
     * @covers \local_crea\local\validation\validation_service::only_changed
     * @covers \local_crea\local\validation\validation_service::present_module
     * @covers \local_crea\local\validation\validation_service::after_edit
     */
    public function test_class_checked_on_content(): void {
        $id = (int)$this->f->project->id;
        $m1 = $this->module(0);
        $v1 = validation_service::present_module($id, $this->rev(), $m1->uuid);
        $this->as('expert');
        validation_service::conform_module($id, $this->rev(), (int)$v1->id, 'disc');

        // Criteria are not wording: editorial is refused, nothing is fixed.
        $this->as('di');
        $this->assert_rule('changeclass', fn() => activity_service::save_activity(
            $id,
            $this->rev(),
            $m1->uuid,
            'demonstrate',
            $this->assign->uuid,
            ['criteria' => 'Criterio ajustado (ficticio).'] + $this->assigndata,
            ['class' => 'editorial', 'reason' => 'Motivo ficticio.']
        ));

        // The supervisor returns; an editorial change keeps the copy returned and the conformity of the expert.
        $this->as('supervisor');
        validation_service::return_module(
            $id,
            $this->rev(),
            (int)$v1->id,
            'ped',
            'module:' . $m1->uuid,
            $this->obs('com', 'recommendation')
        );
        $this->as('di');
        activity_service::save_page(
            $id,
            $this->rev(),
            $this->lesson->uuid,
            $this->page->uuid,
            ['title' => 'Página ficticia (redacción)', 'intention' => 'Propósito ficticio.'],
            ['class' => 'editorial', 'reason' => 'Errata ficticia.']
        );
        $state = validation_service::module_state($this->module(0));
        $this->assertSame(2, (int)$state['version']->version);
        $this->assertSame('returned', $state['status']);
        $this->assertSame(['disc'], array_keys($state['conf']));

        // A change of tutoring together with a new need of the module is didactic: nothing is carried.
        activity_service::save_orientation(
            $id,
            $this->rev(),
            $this->assign->uuid,
            'Orientación ajustada (ficticia).',
            ['class' => 'tutoring', 'reason' => 'Motivo ficticio.']
        );
        $this->getDataGenerator()->get_plugin_generator('local_crea')->create_need(['projectid' => $id,
            'moduleid' => $m1->id, 'title' => 'Video ficticio', 'characterization' => 'Caracterización ficticia.']);
        $v3 = validation_service::present_module($id, $this->rev(), $m1->uuid);
        $this->assertSame('didactic', $v3->changeclass);
        $this->assertSame([], validation_service::module_state($this->module(0))['conf']);
    }

    /**
     * The forms: registering, attending and returning through the dynamic forms, with the statement and the
     * evidence required; the Calidad tab and the review list the observations.
     *
     * Criterios: PA-C03-008A, PA-C03-008B.
     *
     * @covers \local_crea\form\observation_form
     * @covers \local_crea\form\observation_act_form
     * @covers \local_crea\form\decide_form
     * @covers \local_crea\output\observation_view
     */
    public function test_forms_and_views(): void {
        global $DB;
        $id = (int)$this->f->project->id;
        $m1 = $this->module(0);
        $v1 = validation_service::present_module($id, $this->rev(), $m1->uuid);

        $this->as('supervisor');
        $args = ['projectid' => $id, 'revision' => $this->rev(), 'version' => (int)$v1->id, 'role' => 'ped',
            'decision' => 'return', 'obstarget' => 'activity:' . $this->assign->uuid, 'obscategory' => 'com',
            'obsseverity' => 'blocking'];
        $form = new decide_form(null, null, 'post', '', [], true, decide_form::mock_ajax_submit($args), true);
        $this->assertFalse($form->is_validated());
        $form = new decide_form(null, null, 'post', '', [], true, decide_form::mock_ajax_submit($args
            + ['obsstatement' => 'Observación ficticia.']), true);
        $this->assertTrue($form->is_validated());
        $result = $form->process_dynamic_submission();
        $this->assertStringContainsString('OBS-024-001', $result['message']);
        $this->assertStringContainsString('local-crea-o-', $result['url']);
        $this->assertSame('returned', $DB->get_field('local_crea_version', 'status', ['id' => $v1->id]));

        $args = ['projectid' => $id, 'revision' => $this->rev(), 'target' => 'module:' . $m1->uuid,
            'obstarget' => 'module:' . $m1->uuid, 'obscategory' => 'ped', 'obsseverity' => 'recommendation'];
        $form = new observation_form(null, null, 'post', '', [], true, observation_form::mock_ajax_submit($args), true);
        $this->assertFalse($form->is_validated());
        $form = new observation_form(null, null, 'post', '', [], true, observation_form::mock_ajax_submit($args
            + ['obsstatement' => 'Sugerencia ficticia.']), true);
        $this->assertTrue($form->is_validated());
        $result = $form->process_dynamic_submission();
        $this->assertStringContainsString('OBS-024-002', $result['message']);

        $this->as('di');
        $returned = $DB->get_record('local_crea_observation', ['obsnumber' => 1]);
        $args = ['projectid' => $id, 'revision' => $this->rev(), 'obs' => $returned->uuid, 'act' => 'attend'];
        $form = new observation_act_form(null, null, 'post', '', [], true, observation_act_form::mock_ajax_submit($args), true);
        $this->assertFalse($form->is_validated());
        $form = new observation_act_form(null, null, 'post', '', [], true, observation_act_form::mock_ajax_submit($args
            + ['obstext' => 'Ajuste ficticio.']), true);
        $this->assertTrue($form->is_validated());
        $form->process_dynamic_submission();
        $this->assertSame('attended', $DB->get_field('local_crea_observation', 'status', ['id' => $returned->id]));

        $ficha = new ficha(
            $this->f->project(),
            (int)$this->f->users['supervisor']->id,
            new \moodle_url('/local/crea/index.php'),
            ''
        );
        $quality = $ficha->quality();
        $this->assertCount(2, $quality['obs']);
        $this->assertSame(['OBS-024-002', 'OBS-024-001'], array_column($quality['obs'], 'id'));
        $review = $ficha->module_view($ficha->module($m1->uuid), 'review')['review'];
        $this->assertTrue($review['hasobs']);
        $this->assertTrue($review['canobs']);
        $this->assertCount(2, $review['obs']);
    }
}

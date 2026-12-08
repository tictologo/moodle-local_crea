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

namespace local_crea\local\structure;

use local_crea\local\access\access_denied;
use local_crea\local\access\rule_exception;
use local_crea\local\design\activity_service;
use local_crea\local\design\evaluation_service;
use local_crea\local\design\module_service;
use local_crea\local\evidence\snapshot;
use local_crea\local\validation\observation_service;
use local_crea\local\validation\validation_service;
use local_crea\output\ficha;
use local_crea\tests\design_fixture;

/**
 * Change of structure with content (RF-C03-009, HU-C03-009, UI-C03-004, P6): the DI proposes, the designated
 * supervisor decides, the DI applies only the current authorised proposal and checks the associations. Identities,
 * content, contributions and observations travel with the module, never with its name or position. Every datum is
 * fictitious (D7).
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_crea\local\structure\structure_service
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\local_crea\local\structure\structure_service::class)]
final class structure_test extends \advanced_testcase {
    /** @var design_fixture */
    private design_fixture $f;

    /** @var \stdClass Free essential objective of the adopted source. */
    private \stdClass $objective;

    /** @var \stdClass Summative assignment of Demuestra of module 2. */
    private \stdClass $assign;

    /** @var \stdClass Open blocking observation on module 2. */
    private \stdClass $obs;

    /** @var \stdClass Need of production of module 2. */
    private \stdClass $need;

    /**
     * Load the fixture.
     */
    public static function setUpBeforeClass(): void {
        global $CFG;
        parent::setUpBeforeClass();
        require_once($CFG->dirroot . '/local/crea/tests/classes/design_fixture.php');
    }

    /**
     * VIR-024 (ficticio) in development with three modules of 48 h (144 h in the source). Module 2 has a complete
     * design presented as version 1, a resource, contributions to the matrix and an open blocking observation;
     * module 1 has a lesson. The source has a fourth essential objective without a module.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->preventResetByRollback();
        $this->f = new design_fixture($this->getDataGenerator());
        $this->f->start();
        $id = (int)$this->f->project->id;
        $this->objective = $this->getDataGenerator()->get_plugin_generator('local_crea')->create_objective([
            'projectid' => $id, 'statement' => 'Evaluar una intervención educativa (ficticio).', 'hours' => 48]);
        $this->setUser($this->f->users['di']);
        activity_service::save_lesson($id, $this->rev(), $this->module(0)->uuid, '', ['title' => 'Lección del módulo 1',
            'intention' => 'Intención ficticia.', 'hours' => 1600, 'orientation' => 'Orientación ficticia.']);
        $uuid = $this->module(1)->uuid;
        $lesson = activity_service::save_lesson($id, $this->rev(), $uuid, '', ['title' => 'Lección del módulo 2',
            'intention' => 'Intención ficticia.', 'hours' => 1600, 'orientation' => 'Orientación ficticia.']);
        activity_service::save_page($id, $this->rev(), $lesson->uuid, '', ['title' => 'Página ficticia',
            'intention' => 'Propósito ficticio.']);
        activity_service::save_activity($id, $this->rev(), $uuid, 'share', '', ['title' => 'Foro ficticio',
            'intention' => 'Intención ficticia.', 'hours' => 1600, 'modkind' => 'forum', 'modality' => 'collaborative',
            'evaluative' => 'formative', 'orientation' => 'Orientación ficticia.', 'criteria' => '', 'weight' => 0]);
        $this->assign = activity_service::save_activity($id, $this->rev(), $uuid, 'demonstrate', '', ['title' => 'Evidencia',
            'intention' => 'Intención ficticia.', 'hours' => 1600, 'modkind' => 'assign', 'modality' => 'individual',
            'evaluative' => 'summative', 'orientation' => 'Orientación ficticia.', 'criteria' => 'Criterio ficticio.',
            'weight' => 2667]);
        $this->need = $this->getDataGenerator()->get_plugin_generator('local_crea')->create_need(['projectid' => $id,
            'moduleid' => $this->module(1)->id, 'title' => 'Video ficticio', 'characterization' => 'Caracterización ficticia.']);
        validation_service::present_module($id, $this->rev(), $uuid);
        $this->setUser($this->f->users['supervisor']);
        $this->obs = observation_service::register($id, $this->rev(), 'module:' . $uuid, ['category' => 'ped',
            'severity' => 'blocking', 'statement' => 'Observación ficticia.', 'evidence' => 'Evidencia ficticia.']);
        $this->setUser($this->f->users['di']);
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
     * An active module by position (0-based), read again.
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
     * The proposal of PA-C03-009: module 3 first, a new module second, module 2 third, module 1 retired; 144 h.
     *
     * @return array[]
     */
    private function rows(): array {
        [$m1, $m2, $m3] = module_service::modules((int)$this->f->project->id);
        return [
            ['origin' => $m1->uuid, 'title' => $m1->title, 'hours' => 4800, 'position' => 0, 'retire' => true],
            ['origin' => $m2->uuid, 'title' => $m2->title, 'hours' => 4800, 'position' => 3, 'retire' => false],
            ['origin' => $m3->uuid, 'title' => 'Diseño de la intervención (ficticio)', 'hours' => 4800, 'position' => 1,
                'retire' => false],
            ['origin' => 'new', 'objective' => $this->objective->uuid, 'title' => 'Evaluación de la intervención (ficticio)',
                'hours' => 4800, 'position' => 2],
        ];
    }

    /**
     * Propose the change as the DI.
     *
     * @param array|null $rows
     * @return \stdClass
     */
    private function propose(?array $rows = null): \stdClass {
        $this->as('di');
        return structure_service::propose(
            (int)$this->f->project->id,
            $this->rev(),
            $rows ?? $this->rows(),
            'Motivo ficticio en la versión curricular adoptada.',
            'Inventario ficticio.',
            'Sin impacto ficticio.'
        );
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
        $decisions = $DB->count_records('local_crea_decision');
        try {
            $call();
            $this->fail('Expected rule ' . $rule);
        } catch (rule_exception $e) {
            $this->assertSame($rule, $e->rule);
        }
        $this->assertSame($acts, $DB->count_records('local_crea_act'));
        $this->assertSame($decisions, $DB->count_records('local_crea_decision'));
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
     * Authorise, apply and check: kept content stays with its module, the new module is empty, the retired record can
     * be consulted, the open block is remapped and the affected versions are pending; the check is not an approval.
     *
     * Criterios: PA-C03-009A.
     *
     * @covers \local_crea\local\structure\structure_service::propose
     * @covers \local_crea\local\structure\structure_service::decide
     * @covers \local_crea\local\structure\structure_service::apply
     * @covers \local_crea\local\structure\structure_service::check
     */
    public function test_apply_keeps_identities(): void {
        global $DB;
        $id = (int)$this->f->project->id;
        [$m1, $m2, $m3] = module_service::modules($id);
        $activities = $DB->get_records_menu('local_crea_activity', ['moduleid' => $m2->id], 'id', 'id, uuid');
        $this->assertSame('presented', validation_service::module_state($m2)['status']);

        $request = $this->propose();
        $this->assertSame('pending', $request->status);
        $this->assertSame('EST-024-01', structure_service::code($request));
        $this->assertSame((int)$this->f->users['di']->id, (int)$request->proposerid);
        // Proposing changes nothing in the design and keeps it editable (P6).
        $this->assertSame([$m1->uuid, $m2->uuid, $m3->uuid], array_column(module_service::modules($id), 'uuid'));
        $this->assertNull(structure_service::impediment($id));

        $this->as('supervisor');
        $request = structure_service::decide($id, $this->rev(), (int)$request->id, true, 'Autorizada con condiciones ficticias.');
        $this->assertSame('authorized', $request->status);
        $this->assertSame((int)$this->f->users['supervisor']->id, (int)$request->decidedby);

        $this->as('di');
        $request = structure_service::apply($id, $this->rev(), (int)$request->id, 'Constancia ficticia.');
        $this->assertSame('applied', $request->status);

        // The new order: module 3, the new one, module 2; module 1 retired, never deleted.
        $now = module_service::modules($id);
        $this->assertCount(3, $now);
        $this->assertSame($m3->uuid, $now[0]->uuid);
        $this->assertSame('Diseño de la intervención (ficticio)', $now[0]->title);
        $this->assertSame($this->objective->uuid, $now[1]->objectiveuuid);
        $this->assertSame($m2->uuid, $now[2]->uuid);
        $this->assertSame((int)$m2->id, (int)$now[2]->id);
        $this->assertSame('retired', $DB->get_field('local_crea_module', 'status', ['id' => $m1->id]));
        $this->assertTrue($DB->record_exists('local_crea_activity', ['moduleid' => $m1->id]));
        // Content, resources and contributions stay with module 2 by identity; the new module is empty.
        $this->assertSame($activities, $DB->get_records_menu('local_crea_activity', ['moduleid' => $m2->id], 'id', 'id, uuid'));
        $this->assertSame((int)$m2->id, (int)$DB->get_field('local_crea_need', 'moduleid', ['id' => $this->need->id]));
        $this->assertSame([$m2->objectiveuuid => 2667], activity_service::contributions((int)$this->assign->id));
        $this->assertFalse($DB->record_exists('local_crea_activity', ['moduleid' => $now[1]->id]));
        // The matrix follows the modules by identity: OE 1 is module 3, OE 2 the new one, OE 3 module 2.
        $columns = array_values(array_filter(evaluation_service::objectives($id), fn($o) => $o['essential']));
        $this->assertSame([$m3->objectiveuuid, $this->objective->uuid, $m2->objectiveuuid], array_column($columns, 'uuid'));
        // The open block is remapped: same object, still blocking, with its history.
        $obs = $DB->get_record('local_crea_observation', ['id' => $this->obs->id]);
        $this->assertSame((int)$m2->id, (int)$obs->objectid);
        $this->assertSame('open', $obs->status);
        $this->assertSame(['OBS-024-001'], observation_service::blocks('module', (int)$m2->id));
        $this->assertSame(['observe', 'remap'], array_column(observation_service::history($obs), 'action'));
        // The affected versions are pending: module 2 moved, so its copy no longer matches.
        $this->assertSame('changed', validation_service::module_state($this->module(2))['status']);
        $this->assertSame('structure', validation_service::change_class(
            $this->module(2),
            validation_service::module_state($this->module(2))['version']
        ));
        // The whole previous structure is a fixed copy, consultable with the retired module.
        $this->assertSame(2, structure_service::version($id));
        $history = structure_service::history($id);
        $this->assertCount(1, $history);
        $this->assertTrue(snapshot::verify($history[0]['version']));
        $kept = $history[0]['content']['modules'];
        $this->assertSame([$m1->uuid, $m2->uuid, $m3->uuid], array_column($kept, 'uuid'));
        $this->assertSame([0, 3, 1], array_column($kept, 'destination'));
        $this->assertSame('Lección del módulo 1', $kept[0]['design']['activities'][0]['title']);
        $this->assertSame(['OBS-024-001'], $kept[1]['observations']);
        // A general impediment until the check; the check is not an approval.
        $this->assertSame((int)$request->id, (int)structure_service::impediment($id)->id);
        $request = structure_service::check($id, $this->rev(), (int)$request->id, 'Comprobación ficticia.');
        $this->assertSame('checked', $request->status);
        $this->assertNull(structure_service::impediment($id));
        $this->assertSame('changed', validation_service::module_state($this->module(2))['status']);
        // Every step is an act with person, function, object and version.
        $acts = $DB->get_records('local_crea_act', ['objecttype' => 'decision', 'objectid' => $request->id], 'id');
        $this->assertSame(['request', 'decide', 'apply', 'check'], array_values(array_column($acts, 'action')));
        $this->assertSame(['di', 'supervisor', 'di', 'di'], array_values(array_column($acts, 'func')));
        $this->assertSame(['added', 'changed', 'changed', 'retired'], array_values(array_map(
            fn($a) => $a->result,
            $DB->get_records('local_crea_act', ['action' => 'restructure'], 'result')
        )));
    }

    /**
     * Contents changed after the proposal: deciding or applying marks it for reformulation and applies nothing.
     *
     * Criterios: PA-C03-009B.
     *
     * @covers \local_crea\local\structure\structure_service::decide
     * @covers \local_crea\local\structure\structure_service::apply
     */
    public function test_outdated_proposal(): void {
        global $DB;
        $id = (int)$this->f->project->id;
        $before = $DB->get_records_menu('local_crea_module', ['projectid' => $id], 'id', 'id, sortorder');
        $request = $this->propose();
        activity_service::save_lesson($id, $this->rev(), $this->module(0)->uuid, '', ['title' => 'Otra lección',
            'intention' => 'Intención ficticia.', 'hours' => 800, 'orientation' => 'Orientación ficticia.']);
        $this->as('supervisor');
        $request = structure_service::decide($id, $this->rev(), (int)$request->id, true, 'Autorizada (ficticia).');
        $this->assertSame('reformulate', $request->status);
        $this->assertSame([$this->module(0)->uuid], structure_service::payload($request)['changed']);
        $this->assertSame($before, $DB->get_records_menu('local_crea_module', ['projectid' => $id], 'id', 'id, sortorder'));
        $this->assertTrue($DB->record_exists('local_crea_act', ['objectid' => $request->id, 'action' => 'reformulate',
            'func' => 'supervisor']));

        // A new proposal replaces it; authorised, then the design changes: applying does nothing.
        $request2 = $this->propose();
        $this->assertSame((int)$request2->id, (int)$DB->get_field('local_crea_decision', 'replacedby', ['id' => $request->id]));
        $this->as('supervisor');
        structure_service::decide($id, $this->rev(), (int)$request2->id, true, 'Autorizada (ficticia).');
        $this->as('di');
        activity_service::save_lesson($id, $this->rev(), $this->module(2)->uuid, '', ['title' => 'Lección nueva',
            'intention' => 'Intención ficticia.', 'hours' => 800, 'orientation' => 'Orientación ficticia.']);
        $request2 = structure_service::apply($id, $this->rev(), (int)$request2->id, 'Constancia ficticia.');
        $this->assertSame('reformulate', $request2->status);
        $this->assertSame(1, structure_service::version($id));
        $this->assertSame($before, $DB->get_records_menu('local_crea_module', ['projectid' => $id], 'id', 'id, sortorder'));
        $this->assertSame([], structure_service::history($id));

        // Authorised, then the curricular total changes (a new source): applying does nothing either (RN-015).
        $request3 = $this->propose();
        $this->as('supervisor');
        structure_service::decide($id, $this->rev(), (int)$request3->id, true, 'Autorizada (ficticia).');
        // A new curricular reading states 150 h: the fixed copy is rewritten here only to simulate it.
        $curricular = \local_crea\local\curricular\curricular_service::adopted($id);
        $snapshot = json_decode($curricular->snapshot, true);
        $snapshot['fields']['hours']['value'] = '150';
        $json = json_encode($snapshot);
        $DB->update_record('local_crea_curricular', (object)['id' => $curricular->id, 'snapshot' => $json,
            'sha256' => hash('sha256', $json)]);
        $this->assertSame(15000, structure_service::total($id));
        $this->as('di');
        $request3 = structure_service::apply($id, $this->rev(), (int)$request3->id, 'Constancia ficticia.');
        $this->assertSame('reformulate', $request3->status);
        // The modules only depend on their own objective (Codex S16–S18 H3): none changed, the total did.
        $this->assertSame([], structure_service::payload($request3)['changed']);
        $this->assertSame(15000, structure_service::payload($request3)['lapsedtotal']);
        $this->assertSame(1, structure_service::version($id));
    }

    /**
     * A duplicated origin, a module left out, a total without curricular support, a new module without objective,
     * no change at all or bad positions: refused and nothing is written.
     *
     * Criterios: PA-C03-009B.
     *
     * @covers \local_crea\local\structure\structure_service::check_rows
     */
    public function test_invalid_rows(): void {
        $rows = $this->rows();
        $dup = $rows;
        $dup[0] = ['origin' => $rows[1]['origin'], 'title' => 'Duplicado', 'hours' => 4800, 'position' => 1, 'retire' => false];
        $this->assert_rule('structdup', fn() => $this->propose($dup));
        $this->assert_rule('structmissing', fn() => $this->propose(array_slice($rows, 1)));
        $total = $rows;
        $total[1]['hours'] = 6000;
        $this->assert_rule('structtotal', fn() => $this->propose($total));
        $twice = $rows;
        $twice[0] = ['origin' => $rows[0]['origin'], 'title' => $rows[0]['title'], 'hours' => 0, 'position' => 0,
            'retire' => true];
        $twice[] = ['origin' => 'new', 'objective' => $this->objective->uuid, 'title' => 'Otro nuevo', 'hours' => 4800,
            'position' => 4];
        $this->assert_rule('structobjective', fn() => $this->propose($twice));
        $none = $rows;
        $none[3]['objective'] = $this->module(0)->objectiveuuid;
        $this->assert_rule('structobjective', fn() => $this->propose($none));
        $positions = $rows;
        $positions[2]['position'] = 3;
        $this->assert_rule('structposition', fn() => $this->propose($positions));
        $same = [];
        foreach (module_service::modules((int)$this->f->project->id) as $i => $m) {
            $same[] = ['origin' => $m->uuid, 'title' => $m->title, 'hours' => (int)$m->hours, 'position' => $i + 1];
        }
        $this->assert_rule('structsame', fn() => $this->propose($same));
        $empty = array_map(fn($r) => ['retire' => true] + $r, array_slice($rows, 0, 3));
        $this->assert_rule('structempty', fn() => $this->propose($empty));
    }

    /**
     * Only the DI proposes and applies, only the designated supervisor decides; one open request at a time; a stale
     * revision or a repeated act does nothing.
     *
     * Criterios: PA-C03-009B.
     *
     * @covers \local_crea\local\structure\structure_service::propose
     * @covers \local_crea\local\structure\structure_service::decide
     * @covers \local_crea\local\structure\structure_service::apply
     */
    public function test_permissions_and_concurrency(): void {
        $id = (int)$this->f->project->id;
        foreach (['supervisor', 'expert', 'leader', 'nobody'] as $who) {
            $this->as($who);
            $this->assert_denied(fn() => structure_service::propose($id, $this->rev(), $this->rows(), 'M', 'I', 'C'));
        }
        $request = $this->propose();
        $this->assert_rule('structopen', fn() => $this->propose());
        // The DI who designed never decides; nor do the expert or the leader (D5, RN-003).
        foreach (['di', 'expert', 'leader'] as $who) {
            $this->as($who);
            $this->assert_denied(fn() => structure_service::decide($id, $this->rev(), (int)$request->id, true, 'Motivo.'));
        }
        $this->as('supervisor');
        $this->assert_rule('reasonrequired', fn() => structure_service::decide($id, $this->rev(), (int)$request->id, true, ' '));
        $this->assert_rule('stale', fn() => structure_service::decide($id, $this->rev() - 1, (int)$request->id, true, 'M.'));
        $this->assert_denied(fn() => structure_service::apply($id, $this->rev(), (int)$request->id, 'Constancia.'));
        $this->as('di');
        // Applying a pending proposal is refused.
        $this->assert_rule('notpending', fn() => structure_service::apply($id, $this->rev(), (int)$request->id, 'Constancia.'));
        $this->as('supervisor');
        structure_service::decide($id, $this->rev(), (int)$request->id, true, 'Autorizada (ficticia).');
        $this->assert_rule('notpending', fn() => structure_service::decide($id, $this->rev(), (int)$request->id, false, 'M.'));
        $this->as('di');
        structure_service::apply($id, $this->rev(), (int)$request->id, 'Constancia ficticia.');
        // A double click applies once.
        $this->assert_rule('notpending', fn() => structure_service::apply($id, $this->rev(), (int)$request->id, 'Otra.'));
        $this->assertSame(2, structure_service::version($id));
        // A request of another project is never found.
        $this->assert_denied(fn() => structure_service::check((int)$this->f->otherproject->id, 0, (int)$request->id, 'C.'));
    }

    /**
     * Boundaries of the change of structure (Codex S16–S18 H6 and H9): a damaged curricular source is never replaced
     * by the sum of the modules; a suspended project admits none of the four acts; a former DI now supervisor never
     * decides; a request is never found from another project where the same people have authority.
     *
     * Criterios: PA-C03-009B.
     *
     * @covers \local_crea\local\structure\structure_service::total
     * @covers \local_crea\local\structure\structure_service::propose
     * @covers \local_crea\local\structure\structure_service::decide
     * @covers \local_crea\local\structure\structure_service::apply
     * @covers \local_crea\local\structure\structure_service::check
     */
    public function test_boundaries(): void {
        global $DB;
        $id = (int)$this->f->project->id;
        $crea = $this->getDataGenerator()->get_plugin_generator('local_crea');

        // Another project of the same scope, in development, with the same DI and supervisor.
        $other = $crea->create_project(['scopeid' => $this->f->scopea->id, 'code' => 'VIR-040', 'status' => 'development',
            'title' => 'Otro proyecto ficticio']);
        foreach (['di', 'supervisor'] as $func) {
            $crea->create_assignment(['projectid' => $other->id, 'userid' => $this->f->users[$func]->id, 'func' => $func]);
        }
        $otherrev = fn() => (int)$DB->get_field('local_crea_project', 'revision', ['id' => $other->id]);
        $request = $this->propose();
        $this->as('supervisor');
        $this->assert_denied(fn() => structure_service::decide((int)$other->id, $otherrev(), (int)$request->id, true, 'M.'));
        structure_service::decide($id, $this->rev(), (int)$request->id, true, 'Autorizada (ficticia).');
        $this->as('di');
        $this->assert_denied(fn() => structure_service::apply((int)$other->id, $otherrev(), (int)$request->id, 'C.'));

        // Suspended: nothing is applied, checked or proposed (deciding is covered with the validations).
        $DB->set_field('local_crea_project', 'mgmtstate', 'suspended', ['id' => $id]);
        $this->assert_denied(fn() => structure_service::apply($id, $this->rev(), (int)$request->id, 'C.'));
        $this->assert_denied(fn() => structure_service::propose($id, $this->rev(), $this->rows(), 'M', 'I', 'C'));
        $DB->set_field('local_crea_project', 'mgmtstate', 'active', ['id' => $id]);
        structure_service::apply($id, $this->rev(), (int)$request->id, 'Constancia ficticia.');
        $DB->set_field('local_crea_project', 'mgmtstate', 'suspended', ['id' => $id]);
        $this->assert_denied(fn() => structure_service::check($id, $this->rev(), (int)$request->id, 'C.'));
        $DB->set_field('local_crea_project', 'mgmtstate', 'active', ['id' => $id]);
        structure_service::check($id, $this->rev(), (int)$request->id, 'Comprobado (ficticio).');

        // The supervisor was DI of this project in the past: never decides a structure (RN-003).
        $this->as('di');
        $swap = [];
        foreach (module_service::modules($id) as $i => $m) {
            $swap[] = ['origin' => $m->uuid, 'title' => $m->title, 'hours' => (int)$m->hours,
                'position' => $i === 0 ? 2 : ($i === 1 ? 1 : $i + 1), 'retire' => false];
        }
        $second = structure_service::propose(
            $id,
            $this->rev(),
            $swap,
            'Motivo ficticio.',
            'Inventario ficticio.',
            'Impacto ficticio.'
        );
        $crea->create_assignment(['projectid' => $id, 'userid' => $this->f->users['supervisor']->id, 'func' => 'di',
            'timestart' => time() - 30 * DAYSECS, 'timeend' => time() - 20 * DAYSECS]);
        $this->as('supervisor');
        $this->assert_denied(fn() => structure_service::decide($id, $this->rev(), (int)$second->id, true, 'M.'));
        $DB->delete_records('local_crea_assignment', ['projectid' => $id, 'userid' => $this->f->users['supervisor']->id,
            'func' => 'di']);

        // A damaged source: nothing is authorised nor proposed with a substitute total; a rejection stays possible.
        $curricular = \local_crea\local\curricular\curricular_service::adopted($id);
        $DB->set_field('local_crea_curricular', 'snapshot', '{"altered":true}', ['id' => $curricular->id]);
        $this->assert_rule('sourcedamaged', fn() => structure_service::total($id));
        $this->assert_rule('sourcedamaged', fn() => structure_service::decide(
            $id,
            $this->rev(),
            (int)$second->id,
            true,
            'Autorizada (ficticia).'
        ));
        $rejected = structure_service::decide($id, $this->rev(), (int)$second->id, false, 'Rechazada (ficticia).');
        $this->assertSame('rejected', $rejected->status);
        $this->as('di');
        $this->assert_rule('sourcedamaged', fn() => structure_service::propose($id, $this->rev(), $swap, 'M', 'I', 'C'));
    }

    /**
     * The panel shows each person what they may do (P6 struct_panel) and the history after applying (struct_hist).
     *
     * Criterios: PA-C03-009A.
     *
     * @covers \local_crea\output\structure_view
     */
    public function test_panel(): void {
        $id = (int)$this->f->project->id;
        $panel = fn(string $who) => $this->panel($who);
        $this->assertSame(['local_crea-structure'], array_column($panel('di')['buttons'], 'action'));
        $this->assertSame([], $panel('supervisor')['buttons']);
        $this->assertNotSame('', $panel('leader')['why']);
        $request = $this->propose();
        $this->assertSame([], $panel('di')['buttons']);
        $this->assertSame(['local_crea-sdecide'], array_column($panel('supervisor')['buttons'], 'action'));
        $this->as('supervisor');
        structure_service::decide($id, $this->rev(), (int)$request->id, true, 'Autorizada (ficticia).');
        $this->assertSame(['local_crea-sapply'], array_column($panel('di')['buttons'], 'action'));
        $this->as('di');
        structure_service::apply($id, $this->rev(), (int)$request->id, 'Constancia ficticia.');
        $ctx = $panel('di');
        $this->assertSame(['local_crea-scheck'], array_column($ctx['buttons'], 'action'));
        $this->assertNotNull($ctx['impediment']);
        $this->assertCount(1, $ctx['retired']);
        $this->assertSame(get_string('struct_st_applied', 'local_crea'), $ctx['req']['state']);
        $this->as('leader');
        $ficha = new ficha($this->f->project(), (int)$this->f->users['leader']->id, new \moodle_url('/'), '');
        $hist = $ficha->structure_history();
        $this->assertCount(1, $hist['vers']);
        $this->assertCount(3, $hist['vers'][0]['mods']);
        // The list «Decisiones de validación» shows the acts of the structure with the rest, newest first (P6).
        $rows = array_values(array_filter($ficha->decisions()['rows'], fn($r) => $r['fn'] === get_string(
            'struct_fn',
            'local_crea'
        )));
        $this->assertSame([get_string('struct_res_apply', 'local_crea'), get_string('struct_st_authorized', 'local_crea'),
            get_string('struct_res_request', 'local_crea')], array_column($rows, 'res'));
        $this->assertSame('EST-024-01', $rows[0]['note']);
    }

    /**
     * Context of the panel for one person.
     *
     * @param string $who
     * @return array
     */
    private function panel(string $who): array {
        $this->as($who);
        $ficha = new ficha($this->f->project(), (int)$this->f->users[$who]->id, new \moodle_url('/'), '');
        return $ficha->structure();
    }
}

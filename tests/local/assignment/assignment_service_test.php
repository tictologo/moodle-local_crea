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

namespace local_crea\local\assignment;

use local_crea\local\access\access_denied;
use local_crea\local\access\access_service;
use local_crea\local\access\rule_exception;
use local_crea\local\evidence\act_log;
use local_crea\tests\fixture;

/**
 * Assign, reassign, combine and end functions (RF-C01-004, HU-C01-004, RN-003 to RN-009, D6).
 *
 * Criterios: PA-C01-004A, PA-C01-004B, PA-X-001B, PA-X-002B.
 *
 * @package    local_crea
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_crea\local\assignment\assignment_service
 */
#[\PHPUnit\Framework\Attributes\CoversClass(assignment_service::class)]
final class assignment_service_test extends \advanced_testcase {
    /** @var fixture */
    private fixture $f;

    /**
     * Build the fictitious cast and act as the scope leader.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        // Rejected writes roll back their own transaction.
        $this->preventResetByRollback();
        $this->f = new fixture($this->getDataGenerator());
        $this->setUser($this->f->users['leader']);
    }

    /**
     * Enable a person in scope A.
     *
     * @param int $userid
     * @param string $func
     */
    private function enable(int $userid, string $func): void {
        $this->getDataGenerator()->get_plugin_generator('local_crea')->create_enablement([
            'scopeid' => $this->f->scopea->id, 'userid' => $userid, 'func' => $func]);
    }

    /**
     * Assert that a call is rejected with a rule and changes nothing.
     *
     * @param string $rule
     * @param callable $call
     */
    private function assert_rule(string $rule, callable $call): void {
        global $DB;
        $before = [$DB->count_records('local_crea_assignment'), $DB->count_records('local_crea_act'),
            (int)$this->f->project()->revision];
        try {
            $call();
            $this->fail("Expected rule $rule");
        } catch (rule_exception $e) {
            $this->assertSame($rule, $e->rule);
        }
        $after = [$DB->count_records('local_crea_assignment'), $DB->count_records('local_crea_act'),
            (int)$this->f->project()->revision];
        $this->assertSame($before, $after, 'A rejected assignment leaves no trace');
    }

    /**
     * Marta, leader and competent, is also assigned as expert: Carlos loses access, Marta acts in
     * each function separately with the same visible author, and the history stays intact.
     *
     * Criterios: PA-C01-004A.
     *
     * @covers \local_crea\local\assignment\assignment_service::assign
     */
    public function test_leader_competent_combined_replaces_expert(): void {
        global $DB;
        $pid = (int)$this->f->project->id;
        $marta = (int)$this->f->users['leader']->id;
        $carlos = (int)$this->f->users['expert']->id;
        $andres = (int)$this->f->users['supervisor']->id;

        // Marta cannot assign herself (D6): Andrés, another enabled leader, designates her.
        $this->enable($andres, 'leader');
        $this->enable($marta, 'expert');
        $this->assert_rule('selfassign', fn() => assignment_service::assign(
            $pid,
            $marta,
            'supervisor',
            0,
            'Supervisión directa.'
        ));

        $this->setUser($andres);
        $rev = (int)$this->f->project()->revision;
        // Andrés is the current supervisor; Marta replaces him and then combines expert.
        assignment_service::assign($pid, $marta, 'supervisor', $rev, 'Cambio de supervisión (ficticio).');
        $this->assert_rule('competencerequired', fn() => assignment_service::assign(
            $pid,
            $marta,
            'expert',
            $rev + 1,
            'Experta en la disciplina.'
        ));
        $expertid = assignment_service::assign(
            $pid,
            $marta,
            'expert',
            $rev + 1,
            'Experta en la disciplina.',
            true,
            'Doctora en Psicología Educativa (ficticio).'
        );

        $this->assertFalse(access_service::can('consult', $pid, 0, $carlos));
        $discipline = access_service::authorize('validate_discipline', $pid, 0, $marta);
        $pedagogy = access_service::authorize('validate_pedagogy', $pid, 0, $marta);
        $this->assertSame('expert', $discipline->func);
        $this->assertSame('supervisor', $pedagogy->func);
        $this->assertSame($marta, $discipline->userid);
        $this->assertSame($marta, $pedagogy->userid);

        // History: Carlos's assignment ended, not deleted; the reassign act keeps before and after.
        $old = $DB->get_record('local_crea_assignment', ['id' => $this->f->assignments['expert']->id]);
        $this->assertGreaterThan(0, (int)$old->timeend);
        $this->assertSame($carlos, (int)$old->userid);
        $new = $DB->get_record('local_crea_assignment', ['id' => $expertid]);
        $this->assertSame((int)$old->id, (int)$new->replacesid);
        $act = $DB->get_record('local_crea_act', ['objecttype' => 'assignment', 'objectid' => $expertid]);
        $this->assertSame('reassign', $act->action);
        $this->assertSame('leader', $act->func);
        $this->assertSame($andres, (int)$act->userid);
        $payload = json_decode($act->payload, true);
        $this->assertSame($carlos, $payload['before']['userid']);
        $this->assertSame($marta, $payload['after']['userid']);
        $this->assertTrue($payload['after']['combined']);
        $this->assertTrue(act_log::verify($act));
    }

    /**
     * Assigning the DI as expert, supervisor or EV, or combining EV with expert, is rejected.
     *
     * Criterios: PA-C01-004B.
     *
     * @covers \local_crea\local\assignment\assignment_service::assign
     */
    public function test_incompatible_assignments_are_rejected(): void {
        $pid = (int)$this->f->project->id;
        $laura = (int)$this->f->users['di']->id;
        $sofia = (int)$this->f->users['ev']->id;
        foreach (['expert', 'supervisor', 'ev'] as $func) {
            $this->enable($laura, $func);
        }
        $this->enable($sofia, 'expert');
        $this->enable($sofia, 'supervisor');

        foreach (['expert', 'supervisor', 'ev'] as $func) {
            // The DI holds the design: for validator functions historical authorship answers first.
            $this->assert_rule('historicalauthor', fn() => assignment_service::assign($pid, $laura, $func, 0, 'Motivo.'));
        }
        $this->assert_rule('incompatible', fn() => assignment_service::assign($pid, $sofia, 'expert', 0, 'Motivo.'));
        $this->assert_rule('incompatible', fn() => assignment_service::assign(
            $pid,
            $sofia,
            'supervisor',
            0,
            'Motivo.',
            true,
            'Competencia ficticia.'
        ));
        $carlos = (int)$this->f->users['expert']->id;
        $this->enable($carlos, 'di');
        $this->assert_rule('incompatible', fn() => assignment_service::assign($pid, $carlos, 'di', 0, 'Motivo.'));
    }

    /**
     * Rule rejections of the assignment service.
     *
     * Criterios: PA-C01-004B, PA-X-001B.
     *
     * @covers \local_crea\local\assignment\assignment_service::assign
     */
    public function test_assignment_rules(): void {
        $pid = (int)$this->f->project->id;
        $nobody = (int)$this->f->users['nobody']->id;
        $carlos = (int)$this->f->users['expert']->id;

        $this->assert_rule('notenabled', fn() => assignment_service::assign($pid, $nobody, 'expert', 0, 'Motivo.'));
        $this->assert_rule('invalidfunc', fn() => assignment_service::assign($pid, $nobody, 'leader', 0));
        $this->assert_rule('duplicate', fn() => assignment_service::assign($pid, $carlos, 'expert', 0, 'Motivo.'));
        $this->enable($nobody, 'expert');
        $this->assert_rule('reasonrequired', fn() => assignment_service::assign($pid, $nobody, 'expert', 0, '  '));
        // Enabled only in another scope does not count.
        $this->getDataGenerator()->get_plugin_generator('local_crea')->create_enablement([
            'scopeid' => $this->f->scopeb->id, 'userid' => $nobody, 'func' => 'di']);
        $this->assert_rule('notenabled', fn() => assignment_service::assign($pid, $nobody, 'di', 0, 'Motivo.'));
    }

    /**
     * Only an enabled leader of the project scope assigns; changing the project id does not help.
     *
     * Criterios: PA-X-001B.
     *
     * @covers \local_crea\local\assignment\assignment_service::assign
     */
    public function test_only_scope_leader_assigns(): void {
        global $DB;
        $pid = (int)$this->f->project->id;
        $nobody = (int)$this->f->users['nobody']->id;
        $this->enable($nobody, 'ev');
        $count = $DB->count_records('local_crea_assignment');

        foreach (['di', 'supervisor', 'otherleader', 'nobody'] as $person) {
            $this->setUser($this->f->users[$person]);
            try {
                assignment_service::assign($pid, $nobody, 'ev', 0);
                $this->fail("$person assigned");
            } catch (access_denied $e) {
                $this->assertSame(get_string('accessdenied', 'local_crea'), $e->getMessage());
            }
        }
        $this->setAdminUser();
        $this->expectException(access_denied::class);
        try {
            assignment_service::assign($pid, $nobody, 'ev', 0);
        } finally {
            $this->assertSame($count, $DB->count_records('local_crea_assignment'));
        }
    }

    /**
     * The designer who leaves the DI function can never be assigned to validate or receive (RN-009).
     *
     * Criterios: PA-C01-004B.
     *
     * @covers \local_crea\local\assignment\assignment_service::assign
     */
    public function test_former_designer_cannot_validate(): void {
        $pid = (int)$this->f->project->id;
        $laura = (int)$this->f->users['di']->id;
        $nobody = (int)$this->f->users['nobody']->id;
        $this->enable($nobody, 'di');
        $this->enable($laura, 'supervisor');

        assignment_service::assign($pid, $nobody, 'di', 0, 'Reasignación del diseño (ficticio).', false, '', true);
        $this->assertFalse(access_service::can('edit_design', $pid, 0, $laura));
        $this->assert_rule('historicalauthor', fn() => assignment_service::assign(
            $pid,
            $laura,
            'supervisor',
            1,
            'Motivo.'
        ));
    }

    /**
     * A stale revision is rejected and a repeated click does not duplicate the assignment.
     *
     * Criterios: PA-X-002B.
     *
     * @covers \local_crea\local\assignment\assignment_service::assign
     */
    public function test_stale_revision_and_double_click(): void {
        global $DB;
        $pid = (int)$this->f->project->id;
        $nobody = (int)$this->f->users['nobody']->id;
        $this->enable($nobody, 'ev');

        assignment_service::assign($pid, $nobody, 'ev', 0, 'Encargo ficticio.');
        $this->assertSame(1, (int)$this->f->project()->revision);
        $this->assert_rule('stale', fn() => assignment_service::assign($pid, $nobody, 'ev', 0, 'Encargo ficticio.'));
        $this->assertSame(1, $DB->count_records('local_crea_assignment', ['userid' => $nobody]));
        $this->assertSame(1, $DB->count_records('local_crea_act', ['action' => 'assign', 'projectid' => $pid]));
    }

    /**
     * Ending an assignment withdraws access at once and keeps the row and the act.
     *
     * Criterios: PA-C01-004A, PA-X-001B.
     *
     * @covers \local_crea\local\assignment\assignment_service::end
     */
    public function test_end_assignment(): void {
        global $DB;
        $pid = (int)$this->f->project->id;
        $carlos = (int)$this->f->users['expert']->id;
        $id = (int)$this->f->assignments['expert']->id;

        $this->assert_rule('reasonrequired', fn() => assignment_service::end($id, 0, ''));
        assignment_service::end($id, 0, 'Fin del encargo disciplinar (ficticio).');
        $this->assertFalse(access_service::can('consult', $pid, 0, $carlos));
        $this->assertTrue($DB->record_exists('local_crea_assignment', ['id' => $id]));
        $act = $DB->get_record('local_crea_act', ['objecttype' => 'assignment', 'objectid' => $id, 'action' => 'unassign']);
        $this->assertSame('Fin del encargo disciplinar (ficticio).', $act->reason);
        $this->assert_rule('alreadyended', fn() => assignment_service::end($id, 1, 'Otra vez.'));

        $this->setUser($this->f->users['otherleader']);
        $this->expectException(access_denied::class);
        assignment_service::end((int)$this->f->assignments['di']->id, 2, 'Intento ajeno.');
    }

    /**
     * While another write holds the project lock the leader gets «busy»; someone without authority
     * gets the generic denial and never learns that a write is in progress.
     *
     * Criterios: PA-X-002B, PA-X-001B.
     *
     * @covers \local_crea\local\project\project_guard::write
     */
    public function test_busy_lock_is_not_revealed(): void {
        $pid = (int)$this->f->project->id;
        $nobody = (int)$this->f->users['nobody']->id;
        $this->enable($nobody, 'ev');
        // File locks are not re-entrant inside one process, so a held lock behaves like another request.
        global $CFG;
        $CFG->lock_factory = '\\core\\lock\\file_lock_factory';
        $factory = \core\lock\lock_config::get_lock_factory('local_crea_project');
        $lock = $factory->get_lock('project_' . $pid, 0);
        $this->assertNotFalse($lock);
        try {
            $this->setUser($this->f->users['otherleader']);
            try {
                assignment_service::assign($pid, $nobody, 'ev', 0);
                $this->fail('Denied expected');
            } catch (access_denied $e) {
                $this->assertSame(get_string('accessdenied', 'local_crea'), $e->getMessage());
            }
            $this->setUser($this->f->users['leader']);
            $this->assert_rule('busy', fn() => assignment_service::assign($pid, $nobody, 'ev', 0, 'Encargo.'));
        } finally {
            $lock->release();
        }
        assignment_service::assign($pid, $nobody, 'ev', 0, 'Encargo.');
    }

    /**
     * The guard refuses to run inside another transaction, where its lock would outlive the commit.
     *
     * Criterios: PA-X-002B.
     *
     * @covers \local_crea\local\project\project_guard::write
     */
    public function test_guard_rejects_outer_transaction(): void {
        global $DB;
        $pid = (int)$this->f->project->id;
        $transaction = $DB->start_delegated_transaction();
        try {
            assignment_service::assign($pid, (int)$this->f->users['nobody']->id, 'ev', 0);
            $this->fail('coding_exception expected');
        } catch (\coding_exception $e) {
            $this->assertStringContainsString('inside another transaction', $e->getMessage());
        }
        $transaction->allow_commit();
    }
}

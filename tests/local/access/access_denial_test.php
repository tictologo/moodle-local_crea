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

namespace local_crea\local\access;

use local_crea\tests\fixture;

/**
 * Rejections of access_service with manipulated requests and changed authority (RF-X-001, HU-X-001).
 *
 * Criterios: PA-X-001B (deniega acceso y actuación; no filtra expediente ni modifica otro proyecto),
 * PA-C01-004B (rechazo en la ejecución aunque se manipule la solicitud o cambie después el rol).
 *
 * @package    local_crea
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_crea\local\access\access_service
 */
#[\PHPUnit\Framework\Attributes\CoversClass(access_service::class)]
final class access_denial_test extends \advanced_testcase {
    /**
     * Run a callable and return the exception it threw.
     *
     * @param callable $call
     * @return \Throwable|null
     */
    private function caught(callable $call): ?\Throwable {
        try {
            $call();
        } catch (\Throwable $e) {
            return $e;
        }
        return null;
    }

    /**
     * A missing project, a foreign project and a project without assignment give the same denial.
     *
     * Criterios: PA-X-001B.
     *
     * @covers \local_crea\local\access\access_service::authorize
     */
    public function test_denial_does_not_reveal_existence(): void {
        $this->resetAfterTest();
        $f = new fixture($this->getDataGenerator());
        $di = (int)$f->users['di']->id;

        $missing = $this->caught(fn() => access_service::authorize('consult', (int)$f->otherproject->id + 1000, 0, $di));
        $foreign = $this->caught(fn() => access_service::authorize('consult', (int)$f->otherproject->id, 0, $di));
        $this->assertInstanceOf(access_denied::class, $missing);
        $this->assertInstanceOf(access_denied::class, $foreign);
        $this->assertSame($missing->getMessage(), $foreign->getMessage());
        $this->assertSame(get_string('accessdenied', 'local_crea'), $foreign->getMessage());
        $this->assertFalse(access_service::can('consult', 0, 0, $di));
    }

    /**
     * Changing the project id in a request does not carry authority to another project or scope.
     *
     * Criterios: PA-X-001B.
     *
     * @covers \local_crea\local\access\access_service::can
     */
    public function test_changed_identifiers_are_denied(): void {
        $this->resetAfterTest();
        $f = new fixture($this->getDataGenerator());
        $other = (int)$f->otherproject->id;

        $this->assertFalse(access_service::can('edit_design', $other, 0, (int)$f->users['di']->id));
        $this->assertFalse(access_service::can('validate_discipline', $other, 0, (int)$f->users['expert']->id));
        $this->assertFalse(access_service::can('assign', $other, 0, (int)$f->users['leader']->id));
        $this->assertFalse(access_service::can('consult', (int)$f->project->id, 0, (int)$f->users['otherleader']->id));
        $this->assertFalse(access_service::can('register', 0, (int)$f->scopeb->id, (int)$f->users['leader']->id));
        $this->assertTrue(access_service::can('register', 0, (int)$f->scopeb->id, (int)$f->users['otherleader']->id));
        // A scope-level action with a project id and no scope is not a back door.
        $this->assertFalse(access_service::can('register', (int)$f->project->id, 0, (int)$f->users['leader']->id));
    }

    /**
     * Ended assignments and revoked or expired enablements lose authority at once.
     *
     * Criterios: PA-X-001B.
     *
     * @covers \local_crea\local\access\access_service::can
     */
    public function test_ended_assignment_and_revoked_enablement(): void {
        global $DB;
        $this->resetAfterTest();
        $f = new fixture($this->getDataGenerator());
        $pid = (int)$f->project->id;

        $DB->set_field('local_crea_assignment', 'timeend', time() - 1, ['id' => $f->assignments['expert']->id]);
        $this->assertFalse(access_service::can('consult', $pid, 0, (int)$f->users['expert']->id));

        $DB->set_field('local_crea_enablement', 'timerevoked', time() - 1, ['id' => $f->enablements['di']->id]);
        $this->assertFalse(access_service::can('edit_design', $pid, 0, (int)$f->users['di']->id));

        $DB->set_field('local_crea_enablement', 'timeend', time() - 1, ['id' => $f->enablements['leader']->id]);
        $this->assertFalse(access_service::can('assign', $pid, 0, (int)$f->users['leader']->id));

        $DB->set_field('local_crea_assignment', 'timestart', time() + DAYSECS, ['id' => $f->assignments['ev']->id]);
        $this->assertFalse(access_service::can('consult', $pid, 0, (int)$f->users['ev']->id));

        $DB->set_field('local_crea_scope', 'status', 'closed', ['id' => $f->scopea->id]);
        $this->assertFalse(access_service::can('validate_pedagogy', $pid, 0, (int)$f->users['supervisor']->id));
        // Consultation of the record survives the closing of the scope (S2-11).
        $this->assertTrue(access_service::can('consult', $pid, 0, (int)$f->users['supervisor']->id));
    }

    /**
     * Capabilities never give academic authority: the administrator and a manager without
     * assignment are denied, and an assigned person without local/crea:view is denied too.
     *
     * Criterios: PA-X-001B.
     *
     * @covers \local_crea\local\access\access_service::can
     */
    public function test_capabilities_do_not_grant_authority(): void {
        global $DB;
        $this->resetAfterTest();
        $f = new fixture($this->getDataGenerator());
        $pid = (int)$f->project->id;

        $manager = $this->getDataGenerator()->create_user();
        $managerrole = $DB->get_field('role', 'id', ['shortname' => 'manager']);
        $this->getDataGenerator()->role_assign($managerrole, $manager->id, \context_system::instance()->id);
        foreach ([(int)get_admin()->id, (int)$manager->id] as $userid) {
            foreach (access_service::actions() as $action) {
                $this->assertFalse(access_service::can($action, $pid, (int)$f->scopea->id, $userid), $action);
            }
        }

        $roleid = (int)get_config('core', 'defaultuserroleid');
        assign_capability('local/crea:view', CAP_PROHIBIT, $roleid, \context_system::instance()->id, true);
        accesslib_clear_all_caches_for_unit_testing();
        $this->assertFalse(access_service::can('edit_design', $pid, 0, (int)$f->users['di']->id));
        $this->assertFalse(access_service::can('consult', $pid, 0, (int)$f->users['leader']->id));
    }

    /**
     * Guests, suspended and deleted users are denied.
     *
     * Criterios: PA-X-001B.
     *
     * @covers \local_crea\local\access\access_service::can
     */
    public function test_guest_suspended_deleted(): void {
        global $DB, $CFG;
        $this->resetAfterTest();
        $f = new fixture($this->getDataGenerator());
        $pid = (int)$f->project->id;

        $this->assertFalse(access_service::can('consult', $pid, 0, (int)$CFG->siteguest));
        $this->setUser(0);
        $this->assertFalse(access_service::can('consult', $pid));

        $DB->set_field('user', 'suspended', 1, ['id' => $f->users['di']->id]);
        $this->assertFalse(access_service::can('edit_design', $pid, 0, (int)$f->users['di']->id));
        delete_user($DB->get_record('user', ['id' => $f->users['expert']->id]));
        $this->assertFalse(access_service::can('validate_discipline', $pid, 0, (int)$f->users['expert']->id));
    }

    /**
     * An incompatible state written behind the services (manipulated request, direct database
     * change) is rejected at execution for every act, including consultation.
     *
     * Criterios: PA-C01-004B, PA-X-001B.
     *
     * @covers \local_crea\local\access\access_service::can
     */
    public function test_incompatible_state_is_rejected_at_execution(): void {
        $this->resetAfterTest();
        $f = new fixture($this->getDataGenerator());
        $crea = $this->getDataGenerator()->get_plugin_generator('local_crea');
        $pid = (int)$f->project->id;

        // DI also written as expert.
        $laura = (int)$f->users['di']->id;
        $crea->create_enablement(['scopeid' => $f->scopea->id, 'userid' => $laura, 'func' => 'expert']);
        $crea->create_assignment(['projectid' => $pid, 'userid' => $laura, 'func' => 'expert']);
        $this->assertFalse(access_service::can('edit_design', $pid, 0, $laura));
        $this->assertFalse(access_service::can('validate_discipline', $pid, 0, $laura));
        $this->assertFalse(access_service::can('consult', $pid, 0, $laura));

        // EV also written as expert.
        $sofia = (int)$f->users['ev']->id;
        $crea->create_enablement(['scopeid' => $f->scopea->id, 'userid' => $sofia, 'func' => 'expert']);
        $crea->create_assignment(['projectid' => $pid, 'userid' => $sofia, 'func' => 'expert']);
        $this->assertFalse(access_service::can('consult', $pid, 0, $sofia));
        $this->assertFalse(access_service::can('validate_discipline', $pid, 0, $sofia));
    }

    /**
     * Whoever designed the project can never validate it, even after the DI assignment ends and the
     * person is assigned another function (RN-009).
     *
     * Criterios: PA-C01-004B.
     *
     * @covers \local_crea\local\access\access_service::can
     */
    public function test_historical_designer_cannot_validate(): void {
        global $DB;
        $this->resetAfterTest();
        $f = new fixture($this->getDataGenerator());
        $crea = $this->getDataGenerator()->get_plugin_generator('local_crea');
        $pid = (int)$f->project->id;
        $laura = (int)$f->users['di']->id;

        $DB->set_field('local_crea_assignment', 'timeend', time() - 1, ['id' => $f->assignments['di']->id]);
        $DB->set_field('local_crea_assignment', 'timeend', time() - 1, ['id' => $f->assignments['expert']->id]);
        $crea->create_enablement(['scopeid' => $f->scopea->id, 'userid' => $laura, 'func' => 'expert']);
        $crea->create_assignment(['projectid' => $pid, 'userid' => $laura, 'func' => 'expert']);

        $this->assertFalse(access_service::can('validate_discipline', $pid, 0, $laura));
        $this->assertFalse(access_service::can('edit_design', $pid, 0, $laura));
        // Consultation as current expert stays: it is not a validation.
        $this->assertTrue(access_service::can('consult', $pid, 0, $laura));
    }

    /**
     * An unknown action is a programming error, never a silent allow.
     *
     * Criterios: PA-X-001B.
     *
     * @covers \local_crea\local\access\access_service::can
     */
    public function test_unknown_action(): void {
        $this->resetAfterTest();
        $this->expectException(\coding_exception::class);
        access_service::can('delete_everything', 1, 1, 2);
    }
}

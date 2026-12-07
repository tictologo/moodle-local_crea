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

namespace local_crea\local\syllabus;

use local_crea\local\evidence\act_log;
use local_crea\local\project\project_service;
use local_crea\tests\fixture;
use local_crea\tests\gateway_fake;

/**
 * Admitted items of Syllabus become initiatives to program in the scope of their unit (D1, DT-4).
 *
 * Criterios: PA-C01-001A, PA-X-001B.
 *
 * @package    local_crea
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_crea\local\syllabus\sync_service
 */
#[\PHPUnit\Framework\Attributes\CoversClass(sync_service::class)]
final class sync_service_test extends \advanced_testcase {
    /** @var fixture */
    private fixture $f;

    /** @var gateway_fake */
    private gateway_fake $gateway;

    /** @var \stdClass Service user. */
    private \stdClass $service;

    /**
     * Scope A serves the fictitious unit 7 of Syllabus; the service user is configured.
     */
    protected function setUp(): void {
        global $DB;
        parent::setUp();
        $this->resetAfterTest();
        $this->f = new fixture($this->getDataGenerator());
        $DB->set_field('local_crea_scope', 'syllabusunits', "7\n12", ['id' => $this->f->scopea->id]);
        $DB->set_field('local_crea_scope', 'syllabusunits', '9', ['id' => $this->f->scopeb->id]);

        $this->gateway = new gateway_fake();
        \core\di::set(gateway::class, $this->gateway);

        $this->service = $this->getDataGenerator()->create_user(['username' => 'crea_servicio',
            'firstname' => 'Servicio', 'lastname' => 'CREA (ficticio)']);
        $roleid = $this->getDataGenerator()->create_role(['shortname' => 'creasync']);
        assign_capability('local/crea:syncsyllabus', CAP_ALLOW, $roleid, \context_system::instance()->id);
        role_assign($roleid, $this->service->id, \context_system::instance()->id);
        set_config(sync_service::SERVICEUSER, 'crea_servicio', 'local_crea');
    }

    /**
     * An admitted item arrives once as an initiative to program, with Syllabus as informant.
     *
     * Criterios: PA-C01-001A.
     *
     * @covers \local_crea\local\syllabus\sync_service::run
     * @covers \local_crea\local\syllabus\sync_service::ingest
     */
    public function test_admitted_item_becomes_initiative_once(): void {
        global $DB;
        // The guarded write of the leader opens its own transaction.
        $this->preventResetByRollback();

        $received = make_timestamp(2026, 12, 1, 9, 30);
        $this->gateway->admit(501, 7, $received, '10401');
        $result = sync_service::run();
        $this->assertSame(['status' => 'ok', 'created' => 1, 'existing' => 0, 'unmatched' => 0], $result);

        $project = $DB->get_record('local_crea_project', ['requestitemid' => 501], '*', MUST_EXIST);
        $this->assertSame((int)$this->f->scopea->id, (int)$project->scopeid);
        $this->assertSame('syllabus', $project->origin);
        $this->assertSame('initiative', $project->status);
        $this->assertSame('SOL-FICT-501', $project->code);
        $this->assertSame('10401', $project->subjectcode);
        $this->assertSame('full', $project->kind);
        $this->assertSame($received, (int)$project->timereceived);
        $this->assertSame(0, (int)$project->timestarted);
        $this->assertSame(1, (int)get_config('local_crea', sync_service::CURSOR));

        $act = $DB->get_record('local_crea_act', ['projectid' => $project->id, 'action' => 'register'], '*', MUST_EXIST);
        $this->assertSame('syllabus', $act->func);
        $this->assertSame('syllabus', $act->informant);
        $this->assertSame($received, (int)$act->timedeclared);
        $this->assertSame((int)$this->service->id, (int)$act->userid);
        $this->assertTrue(act_log::verify($act));

        // Running again, or the full reconciliation, creates nothing more.
        $this->assertSame(0, sync_service::run()['created']);
        $this->assertSame(['status' => 'ok', 'created' => 0, 'existing' => 1, 'unmatched' => 0], sync_service::reconcile());
        $this->assertSame(1, $DB->count_records('local_crea_project', ['requestitemid' => 501]));

        // The leader completes it like any initiative; it still needs the minimums to be programmed.
        $this->setUser($this->f->users['leader']);
        project_service::save_initiative((int)$project->id, 0, ['title' => 'Psicología del aprendizaje (ficticio)',
            'unitname' => 'Facultad de Psicología (ficticia)', 'purpose' => 'Virtualizar la asignatura.']);
        $this->assertContains('di', project_service::missing($DB->get_record('local_crea_project', ['id' => $project->id])));
    }

    /**
     * The cursor advances page by page and only asks for what is new.
     *
     * Criterios: PA-C01-001A.
     *
     * @covers \local_crea\local\syllabus\sync_service::run
     */
    public function test_cursor_pages_and_is_kept(): void {
        global $DB;

        $this->gateway->pagesize = 2;
        foreach ([601, 602, 603, 604, 605] as $i => $id) {
            $this->gateway->admit($id, 7, make_timestamp(2026, 12, 1, 8 + $i));
        }
        $this->assertSame(5, sync_service::run()['created']);
        $this->assertSame(5, (int)get_config('local_crea', sync_service::CURSOR));
        $this->assertSame([0, 2, 4], array_column(array_filter($this->gateway->calls, fn($c) => $c[0] === 'admissions'), 1));

        $this->gateway->calls = [];
        $this->gateway->admit(606, 7, make_timestamp(2026, 12, 2));
        $this->assertSame(1, sync_service::run()['created']);
        $this->assertSame(5, $this->gateway->calls[0][1]);
        $this->assertSame((int)$this->service->id, $this->gateway->calls[0][3]);
        $this->assertSame(6, $DB->count_records('local_crea_project', ['origin' => 'syllabus']));
    }

    /**
     * The full reconciliation pages by complete reception and item, also inside one same second.
     *
     * Criterios: PA-C01-001A.
     *
     * @covers \local_crea\local\syllabus\sync_service::reconcile
     */
    public function test_reconcile_pages_by_reception(): void {
        global $DB;

        $this->gateway->pagesize = 2;
        $same = make_timestamp(2026, 12, 1, 9);
        foreach ([1101, 1102, 1103] as $id) {
            $this->gateway->admit($id, 7, $same);
        }
        $this->gateway->admit(1104, 7, $same + 60);
        $this->gateway->admit(1105, 7, $same + 120);
        $this->assertSame(['status' => 'ok', 'created' => 5, 'existing' => 0, 'unmatched' => 0], sync_service::reconcile());
        $calls = array_map(fn($c) => [$c[1], $c[2]], $this->gateway->calls);
        $this->assertSame([[0, 0], [$same, 1102], [$same + 60, 1104]], $calls);
        $this->assertSame(5, $DB->count_records('local_crea_project', ['origin' => 'syllabus']));
        // The reconciliation does not move the incremental cursor.
        $this->assertFalse(get_config('local_crea', sync_service::CURSOR));
    }

    /**
     * An item whose unit no scope serves, or more than one does, waits in the list of the
     * administrator and arrives when a single scope declares it (DT-4).
     *
     * Criterios: PA-C01-001A.
     *
     * @covers \local_crea\local\syllabus\sync_service::unmatched
     * @covers \local_crea\local\syllabus\sync_service::scopes_for
     */
    public function test_unmatched_items_wait_for_a_single_scope(): void {
        global $DB;

        $DB->set_field('local_crea_scope', 'syllabusunits', "9\n12", ['id' => $this->f->scopeb->id]);
        $this->gateway->admit(701, 30, make_timestamp(2026, 12, 1));
        $this->gateway->admit(702, 12, make_timestamp(2026, 12, 1, 10));
        $this->assertSame(['status' => 'ok', 'created' => 0, 'existing' => 0, 'unmatched' => 2], sync_service::run());
        $unmatched = sync_service::unmatched();
        $this->assertSame(['nounit', 'ambiguous'], array_values(array_map(fn($a) => $a->result, $unmatched)));
        $this->assertSame(0, $DB->count_records('local_crea_project', ['origin' => 'syllabus']));

        // Running again records nothing more.
        sync_service::run();
        $this->assertCount(2, sync_service::unmatched());
        $this->assertSame(2, $DB->count_records('local_crea_act', ['action' => sync_service::UNMATCHED]));

        // Once each unit has a single active scope, both items arrive.
        $DB->set_field('local_crea_scope', 'syllabusunits', '9', ['id' => $this->f->scopeb->id]);
        $DB->set_field('local_crea_scope', 'syllabusunits', "7\n12\n30", ['id' => $this->f->scopea->id]);
        $this->assertSame(2, sync_service::run()['created']);
        $this->assertSame([], sync_service::unmatched());
        $this->assertSame(2, $DB->count_records('local_crea_project', ['scopeid' => $this->f->scopea->id,
            'origin' => 'syllabus']));
    }

    /**
     * Without a valid service user, or when Syllabus denies it, nothing is created and the cursor stays.
     *
     * Criterios: PA-X-001B.
     *
     * @covers \local_crea\local\syllabus\sync_service::service_user
     * @covers \local_crea\local\syllabus\sync_service::run
     */
    public function test_service_user_is_required(): void {
        global $DB;

        $this->gateway->admit(801, 7, make_timestamp(2026, 12, 1));
        $cases = [
            'empty' => fn() => set_config(sync_service::SERVICEUSER, '', 'local_crea'),
            'unknown' => fn() => set_config(sync_service::SERVICEUSER, 'nadie', 'local_crea'),
            'nologin' => fn() => $DB->set_field('user', 'auth', 'nologin', ['id' => $this->service->id]),
            'suspended' => fn() => $DB->set_field('user', 'suspended', 1, ['id' => $this->service->id]),
            'nocapability' => fn() => role_unassign_all(['userid' => $this->service->id]),
        ];
        foreach ($cases as $case => $break) {
            set_config(sync_service::SERVICEUSER, 'crea_servicio', 'local_crea');
            $DB->set_field('user', 'auth', 'manual', ['id' => $this->service->id]);
            $DB->set_field('user', 'suspended', 0, ['id' => $this->service->id]);
            $break();
            accesslib_clear_all_caches_for_unit_testing();
            $this->assertSame('noserviceuser', sync_service::run()['status'], $case);
        }
        $this->assertSame([], $this->gateway->calls);
        $this->assertSame(0, $DB->count_records('local_crea_project', ['origin' => 'syllabus']));
    }

    /**
     * A denial of Syllabus or an incompatible contract stops the synchronisation without changes.
     *
     * Criterios: PA-X-001B.
     *
     * @covers \local_crea\local\syllabus\sync_service::run
     */
    public function test_denied_or_incompatible(): void {
        global $DB;

        $this->gateway->admit(901, 7, make_timestamp(2026, 12, 1));
        $this->gateway->deny = true;
        $this->assertSame('denied', sync_service::run()['status']);
        $this->gateway->deny = false;
        $this->gateway->compatible = false;
        $this->assertSame('incompatible', sync_service::run()['status']);
        $this->assertSame(0, $DB->count_records('local_crea_project', ['origin' => 'syllabus']));
        $this->assertFalse(get_config('local_crea', sync_service::CURSOR));
    }

    /**
     * While one synchronisation holds the lock, another one leaves at once.
     *
     * Criterios: PA-X-002B.
     *
     * @covers \local_crea\local\syllabus\sync_service::run
     */
    public function test_concurrent_run_is_busy(): void {
        global $CFG;
        $CFG->lock_factory = '\core\lock\file_lock_factory';
        $this->gateway->admit(951, 7, make_timestamp(2026, 12, 1));
        $lock = \core\lock\lock_config::get_lock_factory('local_crea_sync')->get_lock('admissions', 0);
        $this->assertNotFalse($lock);
        try {
            $this->assertSame('busy', sync_service::run()['status']);
        } finally {
            $lock->release();
        }
        $this->assertSame(1, sync_service::run()['created']);
    }

    /**
     * The event of an admission queues one ad hoc synchronisation; the scheduled task runs the same service.
     *
     * Criterios: PA-C01-001A.
     *
     * @covers \local_crea\local\syllabus\observer::request_admitted
     * @covers \local_crea\task\sync_admissions
     */
    public function test_observer_and_tasks(): void {
        global $DB;

        $event = \local_syllabus\event\request_admitted::create([
            'context' => \context_system::instance(),
            'objectid' => 1,
            'other' => ['requestitemid' => 951, 'unitid' => 7, 'subjectcode' => '10401', 'requestcode' => 'SOL-FICT-951',
                'interventiontype' => 'full', 'status' => 'admitted', 'exception' => 0, 'apiversion' => '1.3.0',
                'timereceived' => time(), 'packageversion' => 1],
        ]);
        observer::request_admitted($event);
        observer::request_admitted($event);
        $this->assertCount(1, \core\task\manager::get_adhoc_tasks(\local_crea\task\sync_admissions_now::class));

        $this->gateway->admit(951, 7, make_timestamp(2026, 12, 1));
        ob_start();
        (new \local_crea\task\sync_admissions())->execute();
        $output = ob_get_clean();
        $this->assertStringContainsString('1', $output);
        $this->assertTrue($DB->record_exists('local_crea_project', ['requestitemid' => 951]));

        // A broken configuration fails the task so the administrator sees it; no configuration yet does not.
        set_config(sync_service::SERVICEUSER, '', 'local_crea');
        ob_start();
        (new \local_crea\task\sync_admissions())->execute();
        ob_end_clean();
        set_config(sync_service::SERVICEUSER, 'nadie', 'local_crea');
        ob_start();
        try {
            (new \local_crea\task\sync_admissions())->execute();
            $this->fail('An invalid service user must fail the task');
        } catch (\moodle_exception $e) {
            $this->assertSame('sync_failed', $e->errorcode);
        } finally {
            ob_end_clean();
        }
    }
}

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

namespace local_crea\local\schedule;

use local_crea\local\access\access_denied;
use local_crea\local\access\rule_exception;
use local_crea\local\calendar\calendar_service as cal;
use local_crea\local\evidence\act_log;
use local_crea\output\project_history;
use local_crea\tests\fixture;

/**
 * Commitments and rescheduling (RF-C01-007, HU-C01-007, RN-020, RN-021, D5).
 *
 * The scenario of the PA is kept relative to today so it never expires: the general commitment
 * («4 dic») is three days overdue and the request («18 dic») is a working day eleven days ahead.
 *
 * Criterios: PA-C01-007A, PA-C01-007B.
 *
 * @package    local_crea
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_crea\local\schedule\schedule_service
 */
#[\PHPUnit\Framework\Attributes\CoversClass(schedule_service::class)]
final class schedule_service_test extends \advanced_testcase {
    /** @var fixture */
    private fixture $f;

    /** @var \stdClass General commitment. */
    private \stdClass $general;

    /** @var int Original general date («4 dic»). */
    private int $original;

    /** @var int Requested date («18 dic»), a working day. */
    private int $target;

    /**
     * Load the fixture.
     */
    public static function setUpBeforeClass(): void {
        global $CFG;
        parent::setUpBeforeClass();
        require_once($CFG->dirroot . '/local/crea/tests/classes/fixture.php');
    }

    /**
     * VIR-024 in development with an overdue general commitment.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->preventResetByRollback();
        $this->f = new fixture($this->getDataGenerator());
        $crea = $this->getDataGenerator()->get_plugin_generator('local_crea');
        $today = cal::today();
        $this->original = cal::timestamp_of(cal::add_working_days($today, -3));
        $this->target = cal::timestamp_of(cal::add_working_days($today, 9));
        $pid = $this->f->project->id;
        $crea->create_commitment(['projectid' => $pid, 'kind' => 'requested', 'datecurrent' => $this->original]);
        $crea->create_commitment(['projectid' => $pid, 'kind' => 'startplanned',
            'datecurrent' => cal::timestamp_of(cal::add_working_days($today, -25))]);
        $this->general = $crea->create_commitment(['projectid' => $pid, 'kind' => 'general', 'datecurrent' => $this->original]);
    }

    /**
     * Revision of VIR-024 now.
     *
     * @return int
     */
    private function revision(): int {
        return (int)$this->f->project()->revision;
    }

    /**
     * Current general commitment.
     *
     * @return \stdClass
     */
    private function general(): \stdClass {
        global $DB;
        return $DB->get_record('local_crea_commitment', ['id' => $this->general->id], '*', MUST_EXIST);
    }

    /**
     * The DI asks, the designated supervisor authorises: every view shows the new date, the original
     * and the decision stay, and the project is not received by EV.
     *
     * Criterios: PA-C01-007A.
     *
     * @covers \local_crea\local\schedule\schedule_service::request_general
     * @covers \local_crea\local\schedule\schedule_service::decide_general
     */
    public function test_request_and_authorise(): void {
        global $DB;
        $pid = (int)$this->f->project->id;

        $this->setUser($this->f->users['di']);
        $decisionid = schedule_service::request_general(
            $pid,
            $this->revision(),
            $this->target + 3 * HOURSECS,
            'La revisión de actividades tomó más tiempo del previsto (ficticio).',
            'Mover la recepción (ficticio).'
        );
        $decision = $DB->get_record('local_crea_decision', ['id' => $decisionid]);
        $this->assertSame('pending', $decision->status);
        $this->assertEquals($this->target, $decision->targetdate);
        $this->assertEquals($this->original, $this->general()->datecurrent, 'A request never moves the date');

        $this->setUser($this->f->users['supervisor']);
        schedule_service::decide_general($decisionid, $this->revision(), true, 'Se autoriza con la consulta de disponibilidad.');

        $general = $this->general();
        $this->assertEquals($this->target, $general->datecurrent);
        $this->assertEquals($this->original, $general->dateoriginal);
        $this->assertSame('agreed', $general->status);
        $decision = $DB->get_record('local_crea_decision', ['id' => $decisionid]);
        $this->assertSame('authorized', $decision->status);
        $this->assertEquals($this->f->users['supervisor']->id, $decision->decidedby);
        $project = $this->f->project();
        $this->assertSame('development', $project->status, 'Approving a date is not reception by EV');
        $this->assertSame(2, (int)$project->revision);

        $acts = array_values($DB->get_records('local_crea_act', ['projectid' => $pid], 'id ASC'));
        $this->assertSame(['request', 'decide', 'reschedule'], array_column($acts, 'action'));
        $this->assertSame(['di', 'supervisor', 'supervisor'], array_column($acts, 'func'));
        $this->assertEquals($this->f->assignments['supervisor']->id, $acts[2]->assignmentid);
        $payload = json_decode($acts[2]->payload, true);
        $this->assertSame($this->original, $payload['before']['datecurrent']);
        $this->assertSame($this->target, $payload['after']['datecurrent']);
        $this->assertSame($this->original, $payload['after']['dateoriginal']);
        $this->assertSame($decisionid, $payload['decisionid']);
        foreach ($acts as $act) {
            $this->assertTrue(act_log::verify($act));
        }

        // The history of every viewer shows the original, the request and the decision.
        foreach (['leader', 'di', 'expert', 'supervisor', 'ev'] as $person) {
            $history = (new project_history($pid, (int)$this->f->users[$person]->id))
                ->export_for_template($GLOBALS['PAGE']->get_renderer('core'));
            $this->assertCount(3, $history['items'], $person);
            $this->assertNotSame('', $history['original'], $person);
            $this->assertSame(0, $history['pendingid']);
        }
    }

    /**
     * Rejecting leaves the current date; the request is kept with its decision.
     *
     * Criterios: PA-C01-007B.
     *
     * @covers \local_crea\local\schedule\schedule_service::decide_general
     */
    public function test_reject_keeps_date(): void {
        global $DB;
        $pid = (int)$this->f->project->id;
        $this->setUser($this->f->users['di']);
        $decisionid = schedule_service::request_general($pid, $this->revision(), $this->target, 'Motivo ficticio.');

        $this->setUser($this->f->users['supervisor']);
        schedule_service::decide_general($decisionid, $this->revision(), false, 'No se justifica (ficticio).');
        $this->assertEquals($this->original, $this->general()->datecurrent);
        $this->assertSame('rejected', $DB->get_field('local_crea_decision', 'status', ['id' => $decisionid]));
        $this->assertSame(0, $DB->count_records('local_crea_act', ['action' => 'reschedule']));
        try {
            schedule_service::decide_general($decisionid, $this->revision(), true, 'Otra vez.');
            $this->fail('Decided twice');
        } catch (rule_exception $e) {
            $this->assertSame('rule_notpending', $e->errorcode);
        }
    }

    /**
     * The DI cannot change the general commitment directly, nor can the leader (D5), the expert or
     * someone else: the date stays and nothing is recorded.
     *
     * Criterios: PA-C01-007B.
     *
     * @covers \local_crea\local\schedule\schedule_service::reschedule_general
     */
    public function test_only_supervisor_moves_general(): void {
        global $DB;
        $pid = (int)$this->f->project->id;
        foreach (['di', 'leader', 'expert', 'ev', 'otherleader', 'nobody'] as $person) {
            $this->setUser($this->f->users[$person]);
            try {
                schedule_service::reschedule_general($pid, $this->revision(), $this->target, 'Cambio directo.');
                $this->fail("$person moved the general commitment");
            } catch (access_denied $e) {
                $this->assertEquals($this->original, $this->general()->datecurrent);
            }
        }
        $this->setAdminUser();
        try {
            schedule_service::reschedule_general($pid, $this->revision(), $this->target, 'Cambio directo.');
            $this->fail('The site administrator moved the general commitment');
        } catch (access_denied $e) {
            $this->assertSame(0, $DB->count_records('local_crea_act'));
        }
        // Only the DI requests; the others cannot even ask.
        $this->setUser($this->f->users['expert']);
        $this->expectException(access_denied::class);
        schedule_service::request_general($pid, $this->revision(), $this->target, 'Motivo.');
    }

    /**
     * The supervisor moves the date directly; a pending request becomes obsolete; the original stays.
     *
     * Criterios: PA-C01-007A.
     *
     * @covers \local_crea\local\schedule\schedule_service::reschedule_general
     */
    public function test_direct_reschedule(): void {
        global $DB;
        $pid = (int)$this->f->project->id;
        $this->setUser($this->f->users['di']);
        $decisionid = schedule_service::request_general($pid, $this->revision(), $this->target, 'Motivo ficticio.');
        try {
            schedule_service::request_general(
                $pid,
                $this->revision(),
                cal::timestamp_of(cal::add_working_days(cal::day_of($this->target), 1)),
                'Otra.'
            );
            $this->fail('Two pending requests');
        } catch (rule_exception $e) {
            $this->assertSame('rule_pendingrequest', $e->errorcode);
        }

        $this->setUser($this->f->users['supervisor']);
        $new = cal::timestamp_of(cal::add_working_days(cal::today(), 12));
        schedule_service::reschedule_general($pid, $this->revision(), $new, 'Reprogramación acordada (ficticia).');
        $this->assertEquals($new, $this->general()->datecurrent);
        $this->assertEquals($this->original, $this->general()->dateoriginal);
        $this->assertSame('obsolete', $DB->get_field('local_crea_decision', 'status', ['id' => $decisionid]));
        $act = $DB->get_record('local_crea_act', ['action' => 'reschedule']);
        $this->assertSame('Reprogramación acordada (ficticia).', $act->reason);
        $this->assertSame([$decisionid], json_decode($act->payload, true)['obsolete']);
    }

    /**
     * Dates: no retroactive date, not the same date, not before the planned start, reason required,
     * and a non-working day only with the explicit choice to keep it.
     *
     * Criterios: PA-C01-007B.
     *
     * @covers \local_crea\local\schedule\schedule_service::validate_general
     */
    public function test_date_rules(): void {
        global $DB;
        $pid = (int)$this->f->project->id;
        $this->setUser($this->f->users['supervisor']);
        $saturday = cal::timestamp_of((int)(new \DateTimeImmutable('@' . $this->target))
            ->setTimezone(new \DateTimeZone(cal::TIMEZONE))->modify('next saturday')->format('Ymd'));
        $cases = [
            [time(), 'Motivo.', 'pastdate'],
            [$this->original, 'Motivo.', 'pastdate'],
            [$this->target, '  ', 'reasonrequired'],
            [$saturday, 'Motivo.', 'nonworking'],
        ];
        foreach ($cases as [$date, $reason, $rule]) {
            try {
                schedule_service::reschedule_general($pid, $this->revision(), $date, $reason);
                $this->fail('Accepted ' . $rule);
            } catch (rule_exception $e) {
                $this->assertSame('rule_' . $rule, $e->errorcode);
            }
        }
        $this->assertEquals($this->original, $this->general()->datecurrent);
        $DB->set_field('local_crea_commitment', 'datecurrent', $this->target, ['projectid' => $pid, 'kind' => 'startplanned']);
        try {
            schedule_service::validate_general($pid, $this->target - DAYSECS, true);
            $this->fail('Accepted a date before the start');
        } catch (rule_exception $e) {
            $this->assertSame('rule_beforestart', $e->errorcode);
        }

        // Kept on purpose, the Saturday is accepted and the act says so.
        schedule_service::reschedule_general($pid, $this->revision(), $saturday, 'Entrega acordada en sábado (ficticio).', true);
        $this->assertEquals($saturday, $this->general()->datecurrent);
        $payload = json_decode($DB->get_field('local_crea_act', 'payload', ['action' => 'reschedule']), true);
        $this->assertTrue($payload['keptnonworking']);
        try {
            schedule_service::validate_general($pid, $saturday, true);
            $this->fail('Accepted the same date');
        } catch (rule_exception $e) {
            $this->assertSame('rule_samedate', $e->errorcode);
        }
    }

    /**
     * A stale revision changes nothing; a suspended project accepts no rescheduling.
     *
     * Criterios: PA-C01-007B.
     *
     * @covers \local_crea\local\schedule\schedule_service::reschedule_general
     */
    public function test_stale_and_suspended(): void {
        global $DB;
        $pid = (int)$this->f->project->id;
        $this->setUser($this->f->users['supervisor']);
        try {
            schedule_service::reschedule_general($pid, $this->revision() + 1, $this->target, 'Motivo.');
            $this->fail('Stale revision accepted');
        } catch (rule_exception $e) {
            $this->assertSame('rule_stale', $e->errorcode);
        }
        $DB->set_field('local_crea_project', 'mgmtstate', 'suspended', ['id' => $pid]);
        try {
            schedule_service::reschedule_general($pid, $this->revision(), $this->target, 'Motivo.');
            $this->fail('Suspended project rescheduled');
        } catch (access_denied $e) {
            $this->assertEquals($this->original, $this->general()->datecurrent);
        }
    }

    /**
     * The DI records, moves and confirms operational dates within the general commitment.
     *
     * Criterios: PA-C01-007A, PA-C01-007B.
     *
     * @covers \local_crea\local\schedule\schedule_service::set_operational
     */
    public function test_operational_dates(): void {
        global $DB;
        $pid = (int)$this->f->project->id;
        $this->setUser($this->f->users['supervisor']);
        schedule_service::reschedule_general($pid, $this->revision(), $this->target, 'Ampliación acordada (ficticia).');

        $this->setUser($this->f->users['expert']);
        try {
            schedule_service::set_operational($pid, $this->revision(), 0, 'Validación disciplinar', $this->target);
            $this->fail('The expert set an operational date');
        } catch (access_denied $e) {
            $this->assertSame(0, $DB->count_records('local_crea_commitment', ['kind' => 'operational']));
        }

        $this->setUser($this->f->users['di']);
        $day = cal::add_working_days(cal::today(), 3);
        $id = schedule_service::set_operational(
            $pid,
            $this->revision(),
            0,
            'Validación disciplinar del Módulo 3',
            cal::timestamp_of($day)
        );
        $op = $DB->get_record('local_crea_commitment', ['id' => $id]);
        $this->assertSame('operational', $op->kind);
        $this->assertEquals($this->f->users['di']->id, $op->responsibleid);
        try {
            schedule_service::set_operational($pid, $this->revision(), $id, '', $this->target + DAYSECS, 'Más tiempo.');
            $this->fail('Operational date beyond the general commitment');
        } catch (rule_exception $e) {
            $this->assertSame('rule_beyondgeneral', $e->errorcode);
        }
        try {
            schedule_service::set_operational($pid, $this->revision(), $id, '', cal::timestamp_of(cal::add_working_days($day, 1)));
            $this->fail('Moved without reason');
        } catch (rule_exception $e) {
            $this->assertSame('rule_reasonrequired', $e->errorcode);
        }
        $moved = cal::timestamp_of(cal::add_working_days($day, 1));
        schedule_service::set_operational($pid, $this->revision(), $id, '', $moved, 'Ajuste con el experto (ficticio).');
        $op = $DB->get_record('local_crea_commitment', ['id' => $id]);
        $this->assertEquals($moved, $op->datecurrent);
        $this->assertEquals(cal::timestamp_of($day), $op->dateoriginal);

        // A closure published later does not move it; the DI confirms it with a reason (P2 «Mantener»).
        $this->setUser($this->f->users['leader']);
        cal::publish_day((int)$this->f->scopea->id, cal::day_of($moved), 'closure', 'Cierre ficticio');
        $this->assertEquals($moved, $DB->get_field('local_crea_commitment', 'datecurrent', ['id' => $id]));
        $this->setUser($this->f->users['di']);
        try {
            schedule_service::set_operational($pid, $this->revision(), $id, '', $moved, 'Se mantiene.');
            $this->fail('Kept a non-working day without choosing to');
        } catch (rule_exception $e) {
            $this->assertSame('rule_nonworking', $e->errorcode);
        }
        schedule_service::set_operational($pid, $this->revision(), $id, '', $moved, 'El experto confirmó el día (ficticio).', true);
        $actions = $DB->get_fieldset_sql(
            "SELECT action FROM {local_crea_act} WHERE objecttype = 'commitment' AND objectid = :id ORDER BY id ASC",
            ['id' => $id]
        );
        $this->assertSame(['operational_set', 'reschedule', 'confirm_date'], array_values($actions));
        // The general commitment stays untouched by operational dates.
        $this->assertEquals($this->target, $this->general()->datecurrent);
    }

    /**
     * Only the DI of the project sets operational dates: supervisor, leader, expert and a DI of
     * another project are refused and nothing is recorded.
     *
     * Criterios: PA-C01-007B.
     *
     * @covers \local_crea\local\schedule\schedule_service::set_operational
     */
    public function test_operational_dates_refused(): void {
        global $DB;
        $pid = (int)$this->f->project->id;
        $date = cal::timestamp_of(cal::add_working_days(cal::today(), 2));
        $crea = $this->getDataGenerator()->get_plugin_generator('local_crea');
        $otherdi = $this->getDataGenerator()->create_user(['firstname' => 'Paula', 'lastname' => 'Ríos (ficticia)']);
        $crea->create_enablement(['scopeid' => $this->f->scopea->id, 'userid' => $otherdi->id, 'func' => 'di']);
        $other = $crea->create_project(['scopeid' => $this->f->scopea->id, 'code' => 'VIR-035']);
        $crea->create_assignment(['projectid' => $other->id, 'userid' => $otherdi->id, 'func' => 'di']);
        foreach (['supervisor', 'leader', 'expert', 'ev', 'nobody'] as $person) {
            $this->setUser($this->f->users[$person]);
            try {
                schedule_service::set_operational($pid, $this->revision(), 0, 'Fecha ficticia', $date);
                $this->fail("$person set an operational date");
            } catch (access_denied $e) {
                $this->assertSame(0, $DB->count_records('local_crea_commitment', ['kind' => 'operational']));
            }
        }
        $this->setUser($otherdi);
        $this->expectException(access_denied::class);
        schedule_service::set_operational($pid, $this->revision(), 0, 'Fecha ficticia', $date);
    }

    /**
     * A request made obsolete by a direct change cannot be decided afterwards (two supervisors' tabs).
     *
     * Criterios: PA-C01-007B.
     *
     * @covers \local_crea\local\schedule\schedule_service::decide_general
     */
    public function test_decide_after_direct_change(): void {
        $pid = (int)$this->f->project->id;
        $this->setUser($this->f->users['di']);
        $decisionid = schedule_service::request_general($pid, $this->revision(), $this->target, 'Motivo ficticio.');
        $this->setUser($this->f->users['supervisor']);
        $open = $this->revision();
        schedule_service::reschedule_general(
            $pid,
            $open,
            cal::timestamp_of(cal::add_working_days(cal::today(), 12)),
            'Cambio directo (ficticio).'
        );
        foreach ([$open, $this->revision()] as $revision) {
            try {
                schedule_service::decide_general($decisionid, $revision, true, 'Autorizo.');
                $this->fail('Decided an obsolete request');
            } catch (rule_exception $e) {
                $this->assertContains($e->errorcode, ['rule_stale', 'rule_notpending']);
            }
        }
    }

    /**
     * Bringing the general commitment forward keeps the operational dates and lists those left after it
     * in the act, so whoever coordinates them can move them (S6-5).
     *
     * Criterios: PA-C01-007A.
     *
     * @covers \local_crea\local\schedule\schedule_service::reschedule_general
     */
    public function test_general_before_operational(): void {
        global $DB;
        $pid = (int)$this->f->project->id;
        $this->setUser($this->f->users['supervisor']);
        schedule_service::reschedule_general($pid, $this->revision(), $this->target, 'Ampliación (ficticia).');
        $this->setUser($this->f->users['di']);
        $late = cal::timestamp_of(cal::add_working_days(cal::day_of($this->target), -1));
        $id = schedule_service::set_operational($pid, $this->revision(), 0, 'Entrega de guiones', $late);

        $this->setUser($this->f->users['supervisor']);
        schedule_service::reschedule_general(
            $pid,
            $this->revision(),
            cal::timestamp_of(cal::add_working_days(cal::today(), 2)),
            'Adelanto acordado (ficticio).'
        );
        $this->assertEquals($late, $DB->get_field('local_crea_commitment', 'datecurrent', ['id' => $id]));
        $act = $DB->get_records('local_crea_act', ['action' => 'reschedule', 'result' => 'general'], 'id DESC', '*', 0, 1);
        $payload = json_decode(reset($act)->payload, true);
        $this->assertSame([$id], $payload['operationalafter']);
    }
}

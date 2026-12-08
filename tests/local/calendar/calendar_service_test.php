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

namespace local_crea\local\calendar;

use local_crea\local\access\access_denied;
use local_crea\local\access\rule_exception;
use local_crea\tests\fixture;

/**
 * Institutional working calendar (RN-020, RN-021, T1 «Notificaciones, calendario y tareas»).
 *
 * Criterios: PA-C01-007B.
 *
 * @package    local_crea
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_crea\local\calendar\calendar_service
 */
#[\PHPUnit\Framework\Attributes\CoversClass(calendar_service::class)]
final class calendar_service_test extends \advanced_testcase {
    /**
     * Load the fixture.
     */
    public static function setUpBeforeClass(): void {
        global $CFG;
        parent::setUpBeforeClass();
        require_once($CFG->dirroot . '/local/crea/tests/classes/fixture.php');
        require_once($CFG->dirroot . '/local/crea/tests/classes/lock_hook.php');
    }

    /**
     * Days are counted in America/Bogota whatever the time zone of the server or the person.
     *
     * Criterios: PA-C01-007B.
     *
     * @covers \local_crea\local\calendar\calendar_service::day_of
     */
    public function test_days_in_bogota(): void {
        $this->resetAfterTest();
        $this->setTimezone('Australia/Perth', 'Europe/London');

        $midnight = calendar_service::timestamp_of(20261218);
        $this->assertSame(20261218, calendar_service::day_of($midnight));
        // 23:30 in Bogota is already the next day in UTC: still 18 Dec for CREA.
        $this->assertSame(20261218, calendar_service::day_of($midnight + 23 * HOURSECS + 30 * MINSECS));
        $this->assertSame($midnight + DAYSECS - 1, calendar_service::end_of_day($midnight + 5 * HOURSECS));
        $this->assertSame(
            (new \DateTimeImmutable('2026-12-18 00:00', new \DateTimeZone('America/Bogota')))->getTimestamp(),
            $midnight
        );
    }

    /**
     * Weekends and published days are not working days; the next working day skips both.
     *
     * Criterios: PA-C01-007B.
     *
     * @covers \local_crea\local\calendar\calendar_service::next_working_day
     */
    public function test_working_days(): void {
        $this->resetAfterTest();
        $this->preventResetByRollback();
        $f = new fixture($this->getDataGenerator());
        $this->setUser($f->users['leader']);
        $scopeid = (int)$f->scopea->id;

        $this->assertSame('weekend', calendar_service::non_working(20261212));
        $this->assertTrue(calendar_service::is_working_day(20261214));
        // Fictitious institutional closure on Monday 14 Dec (P2 canon).
        calendar_service::publish_day($scopeid, 20261214, 'closure', 'Jornada de planeación institucional (ficticia)');
        $this->assertSame('closure', calendar_service::non_working(20261214));
        $this->assertSame(20261215, calendar_service::next_working_day(20261212));
        $this->assertSame(20261211, calendar_service::next_working_day(20261211));
        // Due Friday 11 Dec: +1 working day is Tuesday 15 Dec, -1 is Thursday 10 Dec (PA-C07-003A canon).
        $this->assertSame(20261215, calendar_service::add_working_days(20261211, 1));
        $this->assertSame(20261210, calendar_service::add_working_days(20261211, -1));
        $this->assertSame(20261217, calendar_service::add_working_days(20261211, 3));
    }

    /**
     * Only a leader publishes or withdraws days; each change is a version with its act; nothing is deleted.
     *
     * Criterios: PA-C01-007B.
     *
     * @covers \local_crea\local\calendar\calendar_service::publish_day
     * @covers \local_crea\local\calendar\calendar_service::withdraw_day
     */
    public function test_publish_and_withdraw(): void {
        global $DB;
        $this->resetAfterTest();
        $this->preventResetByRollback();
        $f = new fixture($this->getDataGenerator());
        $scopeid = (int)$f->scopea->id;

        foreach (['di', 'supervisor', 'nobody', 'otherleader'] as $person) {
            $this->setUser($f->users[$person]);
            try {
                calendar_service::publish_day($scopeid, 20261208, 'holiday', 'Inmaculada Concepción');
                $this->fail("$person published a day");
            } catch (access_denied $e) {
                $this->assertSame(0, $DB->count_records('local_crea_holiday'));
            }
        }

        $this->setUser($f->users['leader']);
        $this->assertSame(0, calendar_service::version());
        $this->assertSame(1, calendar_service::publish_day($scopeid, 20261208, 'holiday', 'Inmaculada Concepción'));
        $this->assertFalse(calendar_service::is_working_day(20261208));
        foreach (
            [[20261208, 'holiday', 'x', 'duplicate'], [20261212, 'closure', 'x', 'weekend'],
                [20261340, 'holiday', 'x', 'invalidday'], [20261209, 'vacation', 'x', 'invalidday'],
                [20261209, 'holiday', ' ', 'reasonrequired']] as [$day, $kind, $text, $rule]
        ) {
            try {
                calendar_service::publish_day($scopeid, $day, $kind, $text);
                $this->fail('Accepted ' . $day);
            } catch (rule_exception $e) {
                $this->assertSame('rule_' . $rule, $e->errorcode);
            }
        }

        try {
            calendar_service::withdraw_day($scopeid, 20261208, '');
            $this->fail('Withdrawn without reason');
        } catch (rule_exception $e) {
            $this->assertSame('rule_reasonrequired', $e->errorcode);
        }
        $this->assertSame(2, calendar_service::withdraw_day($scopeid, 20261208, 'Error de digitación (ficticio)'));
        $this->assertTrue(calendar_service::is_working_day(20261208));
        $this->assertSame('withdrawn', $DB->get_field('local_crea_holiday', 'status', ['day' => 20261208]));
        // Published again on the same row: version 3, row kept.
        $this->assertSame(3, calendar_service::publish_day($scopeid, 20261208, 'holiday', 'Inmaculada Concepción'));
        $this->assertSame(1, $DB->count_records('local_crea_holiday'));
        $acts = $DB->get_records('local_crea_act', ['objecttype' => 'calendar'], 'id ASC');
        $this->assertSame(
            ['calendar_publish', 'calendar_withdraw', 'calendar_publish'],
            array_values(array_column($acts, 'action'))
        );
        $this->assertSame(['1', '2', '3'], array_values(array_column($acts, 'objectversion')));
        foreach ($acts as $act) {
            $this->assertSame('leader', $act->func);
            $this->assertEquals($f->users['leader']->id, $act->userid);
        }
        $this->assertCount(1, calendar_service::days(20261201, 20261231));
    }

    /**
     * Publishing a closure on the day of a commitment does not move it; the act lists it (RN-021).
     *
     * Criterios: PA-C01-007B.
     *
     * @covers \local_crea\local\calendar\calendar_service::publish_day
     */
    public function test_calendar_never_moves_commitments(): void {
        global $DB;
        $this->resetAfterTest();
        $this->preventResetByRollback();
        $f = new fixture($this->getDataGenerator());
        $crea = $this->getDataGenerator()->get_plugin_generator('local_crea');
        $date = calendar_service::timestamp_of(20261218);
        $general = $crea->create_commitment(['projectid' => $f->project->id, 'kind' => 'general', 'datecurrent' => $date,
            'dateoriginal' => calendar_service::timestamp_of(20261204)]);

        $this->setUser($f->users['leader']);
        calendar_service::publish_day((int)$f->scopea->id, 20261218, 'closure', 'Cierre institucional ficticio');

        $after = $DB->get_record('local_crea_commitment', ['id' => $general->id]);
        $this->assertEquals($date, $after->datecurrent);
        $this->assertEquals(calendar_service::timestamp_of(20261204), $after->dateoriginal);
        $act = $DB->get_record('local_crea_act', ['objecttype' => 'calendar', 'action' => 'calendar_publish']);
        $payload = json_decode($act->payload, true);
        $this->assertEquals([['commitmentid' => (int)$general->id, 'kind' => 'general', 'projectid' => (int)$f->project->id,
            'responsibleid' => 0]], $payload['affected']);
        $this->assertSame(0, $DB->count_records('local_crea_act', ['action' => 'reschedule']));
    }

    /**
     * Authority that ends while the leader waits for the calendar lock writes nothing: it is decided
     * again once the lock is held (S9-11, review by Codex H7).
     *
     * Criterios: PA-C01-007B, PA-X-001B.
     *
     * @covers \local_crea\local\calendar\calendar_service::publish_day
     * @covers \local_crea\local\calendar\calendar_service::withdraw_day
     */
    public function test_authority_ends_while_waiting(): void {
        global $CFG, $DB;
        $this->resetAfterTest();
        $this->preventResetByRollback();
        $f = new fixture($this->getDataGenerator());
        $scopeid = (int)$f->scopea->id;
        $this->setUser($f->users['leader']);
        $this->assertSame(1, calendar_service::publish_day($scopeid, 20261208, 'holiday', 'Inmaculada Concepción'));
        $acts = $DB->count_records('local_crea_act');

        $CFG->lock_factory = '\\local_crea\\tests\\lock_hook';
        $revoke = function () use ($DB, $f) {
            $DB->set_field('local_crea_enablement', 'timerevoked', time() - 1, ['id' => $f->enablements['leader']->id]);
        };
        try {
            \local_crea\tests\lock_hook::$before = $revoke;
            try {
                calendar_service::publish_day($scopeid, 20261209, 'closure', 'Cierre ficticio');
                $this->fail('Published with an authority that had ended');
            } catch (access_denied $e) {
                $this->assertFalse($DB->record_exists('local_crea_holiday', ['day' => 20261209]));
            }
            $DB->set_field('local_crea_enablement', 'timerevoked', 0, ['id' => $f->enablements['leader']->id]);
            \local_crea\tests\lock_hook::$before = $revoke;
            try {
                calendar_service::withdraw_day($scopeid, 20261208, 'Retiro ficticio');
                $this->fail('Withdrew with an authority that had ended');
            } catch (access_denied $e) {
                $this->assertSame('published', $DB->get_field('local_crea_holiday', 'status', ['day' => 20261208]));
            }
        } finally {
            \local_crea\tests\lock_hook::$before = null;
            unset($CFG->lock_factory);
        }
        $this->assertSame($acts, $DB->count_records('local_crea_act'), 'No act after the authority ended');
        $this->assertSame(1, calendar_service::version());
    }

    /**
     * Discarding a day of the draft waits for the lock of the calendar and only touches a row that is still a
     * draft: when the publication wins the race, the published day stays published (Codex F7 H4, RN-023).
     *
     * Criterios: PA-C01-007B.
     *
     * @covers \local_crea\local\calendar\calendar_service::discard_draft
     * @covers \local_crea\local\calendar\calendar_service::add_draft
     */
    public function test_discard_never_undoes_a_publication(): void {
        global $CFG, $DB;
        $this->resetAfterTest();
        $this->preventResetByRollback();
        $f = new fixture($this->getDataGenerator());
        $scopeid = (int)$f->scopea->id;
        $this->setUser($f->users['leader']);
        $day = (int)(new \DateTimeImmutable('now', new \DateTimeZone(calendar_service::TIMEZONE)))
            ->modify('+14 days')->modify('next tuesday')->format('Ymd');
        calendar_service::add_draft($scopeid, $day, 'closure', 'Cierre ficticio');
        $this->assertSame('draft', $DB->get_field('local_crea_holiday', 'status', ['day' => $day]));

        $CFG->lock_factory = '\\local_crea\\tests\\lock_hook';
        try {
            // The publication takes the lock first; the discard runs right after it.
            \local_crea\tests\lock_hook::$before = fn() => calendar_service::publish_drafts($scopeid, calendar_service::version());
            try {
                calendar_service::discard_draft($scopeid, $day);
                $this->fail('A published day was discarded');
            } catch (rule_exception $e) {
                $this->assertSame('rule_invalidday', $e->errorcode);
            }
        } finally {
            \local_crea\tests\lock_hook::$before = null;
            unset($CFG->lock_factory);
        }
        $this->assertSame('published', $DB->get_field('local_crea_holiday', 'status', ['day' => $day]));
        $this->assertFalse(calendar_service::is_working_day($day));

        // Adding a draft day while another day is published: the check runs after the publication.
        $next = (int)(new \DateTimeImmutable('now', new \DateTimeZone(calendar_service::TIMEZONE)))
            ->modify('+21 days')->modify('next wednesday')->format('Ymd');
        $CFG->lock_factory = '\\local_crea\\tests\\lock_hook';
        try {
            \local_crea\tests\lock_hook::$before = fn() => calendar_service::publish_day(
                $scopeid,
                $next,
                'holiday',
                'Festivo ficticio'
            );
            try {
                calendar_service::add_draft($scopeid, $next, 'closure', 'Cierre ficticio');
                $this->fail('A published day went back to the draft');
            } catch (rule_exception $e) {
                $this->assertSame('rule_duplicate', $e->errorcode);
            }
        } finally {
            \local_crea\tests\lock_hook::$before = null;
            unset($CFG->lock_factory);
        }
        $this->assertSame('published', $DB->get_field('local_crea_holiday', 'status', ['day' => $next]));
        try {
            calendar_service::add_draft($scopeid, $day, 'holiday', 'Otro motivo ficticio');
            $this->fail('A published day went back to the draft');
        } catch (rule_exception $e) {
            $this->assertSame('rule_duplicate', $e->errorcode);
        }
        $this->assertSame('published', $DB->get_field('local_crea_holiday', 'status', ['day' => $day]));
    }
}

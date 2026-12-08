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

namespace local_crea\local\inbox;

use local_crea\local\access\access_denied;
use local_crea\local\access\rule_exception;
use local_crea\local\calendar\calendar_service as cal;
use local_crea\local\schedule\schedule_service;
use local_crea\tests\design_fixture;

/**
 * Calendar of the leader and «Confirmar o reprogramar» (C07, P2 UI-C07-002): a draft changes nothing until it is
 * published as one version; publishing moves no date and asks whoever coordinates each commitment to confirm it
 * or move it; only the designated supervisor confirms the general commitment, with the real date of the act.
 * Every datum is fictitious (D7).
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_crea\local\calendar\calendar_service
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\local_crea\local\calendar\calendar_service::class)]
final class calendar_inbox_test extends \advanced_testcase {
    /** @var design_fixture */
    private design_fixture $f;

    /** @var int A Monday at least two weeks ahead (YYYYMMDD). */
    private int $monday;

    /**
     * Load the fixture.
     */
    public static function setUpBeforeClass(): void {
        global $CFG;
        parent::setUpBeforeClass();
        require_once($CFG->dirroot . '/local/crea/tests/classes/design_fixture.php');
    }

    /**
     * VIR-024 (ficticio) programmed, with its general commitment moved to a Monday two weeks ahead.
     */
    protected function setUp(): void {
        global $DB;
        parent::setUp();
        $this->resetAfterTest();
        $this->preventResetByRollback();
        $this->f = new design_fixture($this->getDataGenerator());
        $date = (new \DateTimeImmutable('now', new \DateTimeZone(cal::TIMEZONE)))->modify('+14 days')->modify('next monday')
            ->setTime(17, 0);
        $this->monday = (int)$date->format('Ymd');
        $DB->set_field('local_crea_commitment', 'datecurrent', $date->getTimestamp(), ['projectid' => $this->f->project->id,
            'kind' => 'general']);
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
     * Assert that a call is refused with a rule.
     *
     * @param string $rule
     * @param callable $call
     */
    private function assert_rule(string $rule, callable $call): void {
        try {
            $call();
            $this->fail('Expected rule ' . $rule);
        } catch (rule_exception $e) {
            $this->assertSame($rule, $e->rule);
        }
    }

    /**
     * The leader registers a closure on the day of the general commitment: the draft changes nothing; publishing
     * keeps the date and asks the supervisor to confirm or move it; the supervisor confirms it, which resolves the
     * warning; the notice goes to the supervisor.
     *
     * Criterios: PA-C07-004A.
     *
     * @covers \local_crea\local\calendar\calendar_service::publish_drafts
     * @covers \local_crea\local\schedule\schedule_service::confirm_general
     */
    public function test_publish_keeps_date_and_asks_to_confirm(): void {
        global $DB;
        $general = schedule_service::general((int)$this->f->project->id);
        $sink = $this->redirectMessages();

        $this->setUser($this->f->users['leader']);
        $scopeid = (int)$this->f->scopea->id;
        $version = cal::version();
        cal::add_draft($scopeid, $this->monday, 'closure', 'Cierre institucional ficticio');
        $this->assertTrue(cal::is_working_day($this->monday), 'A draft changes nothing');
        $this->assertSame([(int)$general->id], array_column(cal::impact($this->monday), 'commitmentid'));
        $this->assertSame(0, $DB->count_records('local_crea_pending', ['action' => 'confirm_general']));

        $this->assertSame($version + 1, cal::publish_drafts($scopeid, $version));
        $this->assertFalse(cal::is_working_day($this->monday));
        $this->assertSame((int)$general->datecurrent, (int)$DB->get_field(
            'local_crea_commitment',
            'datecurrent',
            ['id' => $general->id]
        ), 'No date moves');
        $items = $DB->get_records('local_crea_pending', ['action' => 'confirm_general', 'status' => 'open']);
        $this->assertCount(1, $items);
        $item = reset($items);
        $this->assertSame((int)$this->f->users['supervisor']->id, (int)$item->responsibleid);
        $this->assertSame((int)$general->datecurrent, (int)$item->duedate);
        $this->assertSame($version + 1, (int)$item->objectversion);
        $this->assertSame(0, $DB->count_records('local_crea_pending', ['action' => 'confirm_operational']));

        notice_service::flush();
        $this->assertSame([(int)$this->f->users['supervisor']->id], array_map(
            fn($m) => (int)$m->useridto,
            $sink->get_messages()
        ));

        $this->setUser($this->f->users['supervisor']);
        $before = time();
        schedule_service::confirm_general((int)$this->f->project->id, $this->rev(), 'Se mantiene (ficticio).');
        $item = $DB->get_record('local_crea_pending', ['id' => $item->id]);
        $this->assertSame('resolved', $item->status);
        $act = $DB->get_record('local_crea_act', ['id' => $item->resolvedact]);
        $this->assertSame('confirm_date', $act->action);
        $this->assertSame('general', $act->result);
        $this->assertGreaterThanOrEqual($before, (int)$act->timecreated);
        $this->assertTrue(json_decode($act->payload, true)['keptnonworking']);
    }

    /**
     * Nothing moves by itself: confirming a working day is refused; the DI cannot confirm the general commitment;
     * a leader who reviewed an older version cannot publish; withdrawing the day leaves the warning «Sin efecto».
     *
     * Criterios: PA-C07-004B.
     *
     * @covers \local_crea\local\calendar\calendar_service::withdraw_day
     * @covers \local_crea\local\schedule\schedule_service::confirm_general
     */
    public function test_nothing_moves_without_decision(): void {
        global $DB;
        $id = (int)$this->f->project->id;
        $scopeid = (int)$this->f->scopea->id;

        $this->setUser($this->f->users['supervisor']);
        $this->assert_rule('workingday', fn() => schedule_service::confirm_general($id, $this->rev(), 'Ficticio.'));

        $this->setUser($this->f->users['leader']);
        $version = cal::version();
        cal::add_draft($scopeid, $this->monday, 'holiday', 'Festivo ficticio');
        $this->assert_rule('calendarstale', fn() => cal::publish_drafts($scopeid, $version + 1));
        $this->assert_rule('duplicate', fn() => cal::check_draft($this->monday, 'holiday', 'Otro'));
        cal::publish_drafts($scopeid, $version);

        $this->setUser($this->f->users['di']);
        $acts = $DB->count_records('local_crea_act');
        try {
            schedule_service::confirm_general($id, $this->rev(), 'Ficticio.');
            $this->fail('The DI does not confirm the general commitment');
        } catch (access_denied $e) {
            $this->assertSame($acts, $DB->count_records('local_crea_act'));
        }

        $this->setUser($this->f->users['leader']);
        cal::withdraw_day($scopeid, $this->monday, 'Retiro ficticio.');
        $item = $DB->get_record('local_crea_pending', ['action' => 'confirm_general']);
        $this->assertSame('void', $item->status);
        $this->assertSame('withdrawn', $item->closecause);
    }

    /**
     * The warning about an operational date goes to the current DI; a draft changed after the review refuses; a
     * discarded day stays recorded; a day that became past leaves the draft and nothing else is published.
     *
     * Criterios: PA-C07-004A, PA-C07-004B, PA-C07-002B.
     *
     * @covers \local_crea\local\calendar\calendar_service::publish_drafts
     * @covers \local_crea\local\calendar\calendar_service::discard_draft
     */
    public function test_current_holder_and_draft_integrity(): void {
        global $DB;
        $id = (int)$this->f->project->id;
        $scopeid = (int)$this->f->scopea->id;
        $tuesday = (int)(new \DateTimeImmutable((string)$this->monday, new \DateTimeZone(cal::TIMEZONE)))->modify('-6 days')
            ->format('Ymd');
        $this->setUser($this->f->users['di']);
        $operational = schedule_service::set_operational($id, $this->rev(), 0, 'Entrega ficticia', cal::timestamp_of($tuesday)
            + 17 * HOURSECS);

        // A new DI takes the project before the leader publishes.
        $nueva = $this->getDataGenerator()->create_user(['firstname' => 'Paula', 'lastname' => 'Gómez (ficticia)']);
        $crea = $this->getDataGenerator()->get_plugin_generator('local_crea');
        $crea->create_enablement(['scopeid' => $scopeid, 'userid' => $nueva->id, 'func' => 'di']);
        $this->setUser($this->f->users['leader']);
        \local_crea\local\assignment\assignment_service::assign($id, (int)$nueva->id, 'di', $this->rev(), 'Cambio ficticio.');

        cal::add_draft($scopeid, $tuesday, 'holiday', 'Festivo ficticio');
        $hash = cal::drafts_hash();
        cal::add_draft($scopeid, $this->monday, 'closure', 'Cierre ficticio');
        $this->assert_rule('calendarstale', fn() => cal::publish_drafts($scopeid, cal::version(), $hash));
        cal::discard_draft($scopeid, $this->monday);
        $this->assertSame('discarded', $DB->get_field('local_crea_holiday', 'status', ['day' => $this->monday]));
        $version = cal::publish_drafts($scopeid, cal::version(), cal::drafts_hash());

        $item = $DB->get_record('local_crea_pending', ['action' => 'confirm_operational', 'objectid' => $operational]);
        $this->assertSame((int)$nueva->id, (int)$item->responsibleid);
        $this->assertSame($version, (int)$item->objectversion);

        cal::withdraw_day($scopeid, $tuesday, 'Retiro ficticio.');
        $this->assertSame('void', $DB->get_field('local_crea_pending', 'status', ['id' => $item->id]));

        // A day that became past leaves the draft; the rest is published.
        $DB->insert_record('local_crea_holiday', (object)['day' => (int)date('Ymd', time() - 2 * DAYSECS), 'kind' => 'holiday',
            'description' => 'Pasado ficticio', 'publishedby' => $this->f->users['leader']->id, 'status' => 'draft',
            'usermodified' => 0, 'timecreated' => time(), 'timemodified' => time()]);
        $current = cal::version();
        $this->assertSame($current, cal::publish_drafts($scopeid, $current), 'Nothing left to publish');
        $this->assertSame([], cal::drafts());
        $this->assertSame('discarded', $DB->get_field('local_crea_holiday', 'status', ['description' => 'Pasado ficticio']));
    }
}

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
use local_crea\local\assignment\assignment_service;
use local_crea\local\decision\decision_service;
use local_crea\local\design\activity_service;
use local_crea\local\design\module_service;
use local_crea\local\validation\validation_service;
use local_crea\tests\design_fixture;

/**
 * Inbox, notices and reminders (C07, P2 UI-C07-001): the act opens and closes each pending item; reading only
 * records the reading; a notice goes once to whoever still holds the function; reminders follow the published
 * calendar, send only the current step and wait while the project is suspended. Every datum is fictitious (D7).
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_crea\local\inbox\pending_service
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\local_crea\local\inbox\pending_service::class)]
final class inbox_test extends \advanced_testcase {
    /** @var design_fixture */
    private design_fixture $f;

    /** @var \stdClass Summative assignment of module 1. */
    private \stdClass $assign;

    /**
     * Load the fixture.
     */
    public static function setUpBeforeClass(): void {
        global $CFG;
        parent::setUpBeforeClass();
        require_once($CFG->dirroot . '/local/crea/tests/classes/design_fixture.php');
    }

    /**
     * VIR-024 (ficticio) in development with module 1 complete and ready to present.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->preventResetByRollback();
        $this->f = new design_fixture($this->getDataGenerator());
        $this->f->start();
        $this->setUser($this->f->users['di']);
        $id = (int)$this->f->project->id;
        $uuid = $this->module()->uuid;
        $lesson = activity_service::save_lesson($id, $this->rev(), $uuid, '', ['title' => 'Lección ficticia',
            'intention' => 'Intención ficticia.', 'hours' => 1600, 'orientation' => 'Orientación ficticia.']);
        activity_service::save_page($id, $this->rev(), $lesson->uuid, '', ['title' => 'Página ficticia',
            'intention' => 'Propósito ficticio.']);
        activity_service::save_activity($id, $this->rev(), $uuid, 'share', '', ['title' => 'Foro ficticio',
            'intention' => 'Intención ficticia.', 'hours' => 1600, 'modkind' => 'forum', 'modality' => 'collaborative',
            'evaluative' => 'formative', 'orientation' => 'Orientación ficticia.', 'criteria' => '', 'weight' => 0]);
        $this->assign = activity_service::save_activity($id, $this->rev(), $uuid, 'demonstrate', '', [
            'title' => 'Evidencia ficticia',
            'intention' => 'Intención ficticia.', 'hours' => 1600, 'modkind' => 'assign', 'modality' => 'individual',
            'evaluative' => 'summative', 'orientation' => 'Orientación ficticia.', 'criteria' => 'Criterio ficticio.',
            'weight' => 2667]);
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
     * Module 1, read again.
     *
     * @return \stdClass
     */
    private function module(): \stdClass {
        return module_service::modules((int)$this->f->project->id)[0];
    }

    /**
     * Open items of a person in an action.
     *
     * @param string $who
     * @param string $action
     * @return \stdClass[]
     */
    private function open(string $who, string $action): array {
        global $DB;
        return array_values($DB->get_records('local_crea_pending', ['responsibleid' => $this->f->users[$who]->id,
            'action' => $action, 'status' => 'open']));
    }

    /**
     * Insert an item of the DI with a due date, without act (unit of the follow-up).
     *
     * @param int $due Timestamp.
     * @param string $severity
     * @return \stdClass
     */
    private function item(int $due, string $severity = 'blocking'): \stdClass {
        global $DB;
        $record = (object)['projectid' => $this->f->project->id, 'kind' => 'observation', 'action' => 'attend_obs',
            'objecttype' => 'module', 'objectid' => $this->module()->id, 'objectversion' => 1, 'objectlabel' => 'Módulo 1',
            'func' => 'di', 'responsibleid' => $this->f->users['di']->id, 'actid' => 0,
            'creatorid' => $this->f->users['supervisor']->id, 'duedate' => $due, 'severity' => $severity,
            'detail' => '{}', 'url' => '', 'status' => 'open', 'timeread' => 0, 'timeresolved' => 0,
            'timecreated' => make_timestamp(2026, 12, 1, 9, 0, 0, 'America/Bogota'), 'timemodified' => time()];
        $record->id = $DB->insert_record('local_crea_pending', $record);
        return $record;
    }

    /**
     * Publish a non-working day straight in the table (the calendar service refuses past days).
     *
     * @param int $day
     */
    private function closure(int $day): void {
        global $DB;
        $DB->insert_record('local_crea_holiday', (object)['day' => $day, 'kind' => 'closure', 'description' => 'Cierre ficticio',
            'publishedby' => $this->f->users['leader']->id, 'status' => 'published', 'usermodified' => 0,
            'timecreated' => time(), 'timemodified' => time()]);
        \cache::make_from_params(\cache_store::MODE_REQUEST, 'local_crea', 'calendar')->delete('days');
    }

    /**
     * Noon of a day in Bogotá.
     *
     * @param int $y
     * @param int $m
     * @param int $d
     * @return int
     */
    private function noon(int $y, int $m, int $d): int {
        return make_timestamp($y, $m, $d, 12, 0, 0, 'America/Bogota');
    }

    /**
     * Presenting opens one review for the expert and one for the supervisor; reading keeps them open and nobody
     * reads the items of another; the conformity resolves its own; the return resolves the review and asks the DI to
     * attend it; presenting again resolves that; a cancellation leaves every open item «Sin efecto», still traced.
     *
     * Criterios: PA-C07-001A, PA-C07-001B.
     *
     * @covers \local_crea\local\inbox\pending_rules::after_act
     * @covers \local_crea\local\inbox\pending_service::mark_read
     */
    public function test_act_opens_and_closes_items(): void {
        global $DB;
        $id = (int)$this->f->project->id;
        $v1 = validation_service::present_module($id, $this->rev(), $this->module()->uuid);
        [$disc] = $this->open('expert', 'validate_disc');
        [$ped] = $this->open('supervisor', 'validate_ped');
        $this->assertSame((int)$v1->version, (int)$disc->objectversion);
        $this->assertSame('review', $disc->kind);
        $this->assertSame(0, (int)$disc->duedate);
        $this->assertSame(1, pending_service::unread((int)$this->f->users['expert']->id));

        // Reading records the reading and resolves nothing.
        $read = pending_service::mark_read((int)$disc->id, (int)$this->f->users['expert']->id);
        $this->assertGreaterThan(0, (int)$read->timeread);
        $this->assertSame('open', $DB->get_field('local_crea_pending', 'status', ['id' => $disc->id]));
        $this->assertSame(0, pending_service::unread((int)$this->f->users['expert']->id));
        try {
            pending_service::mark_read((int)$disc->id, (int)$this->f->users['supervisor']->id);
            $this->fail('Nobody reads the items of another');
        } catch (access_denied $e) {
            $this->assertSame(0, (int)$DB->get_field('local_crea_pending', 'timeread', ['id' => $ped->id]));
        }

        // The act resolves it.
        $this->setUser($this->f->users['expert']);
        validation_service::conform_module($id, $this->rev(), (int)$v1->id, 'disc');
        $disc = $DB->get_record('local_crea_pending', ['id' => $disc->id]);
        $this->assertSame('resolved', $disc->status);
        $this->assertSame('acted', $disc->closecause);
        $this->assertSame((int)$this->f->users['expert']->id, (int)$disc->resolvedby);

        // The return resolves the review of the supervisor and asks the DI.
        $this->setUser($this->f->users['supervisor']);
        validation_service::return_module(
            $id,
            $this->rev(),
            (int)$v1->id,
            'ped',
            'activity:' . $this->assign->uuid,
            ['category' => 'ped', 'severity' => 'blocking', 'statement' => 'Observación ficticia.',
            'evidence' => 'Evidencia ficticia.']
        );
        $this->assertSame('resolved', $DB->get_field('local_crea_pending', 'status', ['id' => $ped->id]));
        [$attend] = $this->open('di', 'attend_return');
        $this->assertSame('blocking', $attend->severity);
        $this->assertSame([], $this->open('di', 'attend_obs'), 'Findings of a return go in its one item');

        // Cancelling voids every open item and keeps it.
        decision_service::cancel($id, $this->rev(), 'Cancelación ficticia.');
        $attend = $DB->get_record('local_crea_pending', ['id' => $attend->id]);
        $this->assertSame('void', $attend->status);
        $this->assertSame('cancelled', $attend->closecause);
        $this->assertSame(0, $DB->count_records('local_crea_pending', ['projectid' => $id, 'status' => 'open']));
        $this->assertSame(3, $DB->count_records('local_crea_pending', ['projectid' => $id, 'objecttype' => 'module']));
    }

    /**
     * Presenting a newer version leaves the reviews of the previous one «Sin efecto» with the item that replaces
     * them; a notice about a withdrawn item is never sent.
     *
     * Criterios: PA-C07-001A, PA-C07-001B.
     *
     * @covers \local_crea\local\inbox\pending_rules::after_act
     * @covers \local_crea\local\inbox\notice_service::flush
     */
    public function test_superseded_version_voids_reviews(): void {
        global $DB;
        $id = (int)$this->f->project->id;
        $sink = $this->redirectMessages();
        $v1 = validation_service::present_module($id, $this->rev(), $this->module()->uuid);
        [$old] = $this->open('expert', 'validate_disc');

        // A change of the module while presented, then a new presentation.
        activity_service::save_orientation(
            $id,
            $this->rev(),
            $this->assign->uuid,
            'Orientación ajustada (ficticia).',
            ['class' => 'tutoring', 'reason' => 'Ajuste ficticio.']
        );
        $v2 = validation_service::present_module($id, $this->rev(), $this->module()->uuid);
        $this->assertGreaterThan((int)$v1->version, (int)$v2->version);
        $old = $DB->get_record('local_crea_pending', ['id' => $old->id]);
        $this->assertSame('void', $old->status);
        $this->assertSame('superseded', $old->closecause);
        [$new] = $this->open('expert', 'validate_disc');
        $this->assertSame((int)$new->id, (int)$old->replacedby);
        $this->assertSame((int)$v2->version, (int)$new->objectversion);

        // The queued notice of v1 is skipped, the one of v2 goes.
        notice_service::flush();
        $tothexpert = array_filter($sink->get_messages(), fn($m) => (int)$m->useridto === (int)$this->f->users['expert']->id);
        $this->assertCount(1, $tothexpert);
        $this->assertSame('skipped', $DB->get_field('local_crea_notice_log', 'result', ['pendingid' => $old->id]));
        $this->assertSame('sent', $DB->get_field('local_crea_notice_log', 'result', ['pendingid' => $new->id]));
    }

    /**
     * A presentation announces itself once to the expert and the supervisor and never to the DI who acted; a
     * repeated run sends nothing more; notices of one review to one person go in one message.
     *
     * Criterios: PA-C07-002A.
     *
     * @covers \local_crea\local\inbox\notice_service::queue
     * @covers \local_crea\local\inbox\notice_service::flush
     */
    public function test_notices_once_and_grouped(): void {
        global $DB;
        $id = (int)$this->f->project->id;
        $sink = $this->redirectMessages();
        validation_service::present_module($id, $this->rev(), $this->module()->uuid);
        $this->assertSame(2, notice_service::flush());
        $to = array_map(fn($m) => (int)$m->useridto, $sink->get_messages());
        sort($to);
        $expected = [(int)$this->f->users['expert']->id, (int)$this->f->users['supervisor']->id];
        sort($expected);
        $this->assertSame($expected, $to);
        $this->assertSame('local_crea', $sink->get_messages()[0]->component);
        $sink->clear();
        $this->assertSame(0, notice_service::flush(), 'A second run sends nothing');
        $this->assertCount(0, $sink->get_messages());

        // Three findings of one review for the DI go in one message after the window.
        $a = $this->item(0);
        $b = $this->item(0);
        $c = $this->item(0);
        $di = (int)$this->f->users['di']->id;
        foreach ([$a, $b, $c] as $item) {
            notice_service::queue((int)$item->id, $di, 'observation', 0, 'review-ficticia');
        }
        $this->assertSame(0, notice_service::flush(), 'Observations wait their window');
        $this->assertSame(1, notice_service::flush(time() + notice_service::GROUP_WINDOW + 1));
        $this->assertCount(1, $sink->get_messages());
        $results = $DB->get_fieldset_sql(
            "SELECT result FROM {local_crea_notice_log} WHERE groupkey = ? ORDER BY id",
            ['review-ficticia']
        );
        $this->assertSame(['sent', 'grouped', 'grouped'], $results);
    }

    /**
     * An outgoing person receives nothing more: ending the assignment of the expert voids the review before its
     * notice goes; whoever takes the function inherits it when the leader so chooses.
     *
     * Criterios: PA-C07-002B.
     *
     * @covers \local_crea\local\inbox\pending_service::reassign
     */
    public function test_former_assignee_receives_nothing(): void {
        global $DB;
        $id = (int)$this->f->project->id;
        $sink = $this->redirectMessages();
        validation_service::present_module($id, $this->rev(), $this->module()->uuid);
        [$disc] = $this->open('expert', 'validate_disc');

        $this->setUser($this->f->users['leader']);
        assignment_service::end((int)$this->f->assignments['expert']->id, $this->rev(), 'Salida ficticia.');
        $disc = $DB->get_record('local_crea_pending', ['id' => $disc->id]);
        $this->assertSame('void', $disc->status);
        $this->assertSame('unassigned', $disc->closecause);

        notice_service::flush();
        $expert = (int)$this->f->users['expert']->id;
        $this->assertCount(0, array_filter($sink->get_messages(), fn($m) => (int)$m->useridto === $expert));
        notice_service::reminders($this->noon(2026, 12, 31));
        $this->assertCount(0, array_filter($sink->get_messages(), fn($m) => (int)$m->useridto === $expert));
    }

    /**
     * Revoking the enablement of the expert while the assignment stays in force (Codex F7 H1, H2): the review
     * item stays as history (DT-6), but no notice or reminder goes to the expert, the inbox shows no current datum
     * of that project, the counters leave it out and reading the item is refused. An assignment that has not
     * started yet sends nothing either.
     *
     * Criterios: PA-C07-002B, PA-C07-001B.
     *
     * @covers \local_crea\local\inbox\pending_service::pertinent
     * @covers \local_crea\local\inbox\pending_service::for_user
     * @covers \local_crea\local\inbox\pending_service::closed_count
     * @covers \local_crea\local\inbox\notice_service::flush
     */
    public function test_revoked_enablement_hides_the_project(): void {
        global $DB, $PAGE;
        $id = (int)$this->f->project->id;
        $expert = (int)$this->f->users['expert']->id;
        $sink = $this->redirectMessages();
        validation_service::present_module($id, $this->rev(), $this->module()->uuid);
        [$disc] = $this->open('expert', 'validate_disc');
        $this->assertTrue(pending_service::pertinent($disc, $expert));
        $this->assertSame(1, pending_service::unread($expert));

        $this->setAdminUser();
        \local_crea\local\enablement\enablement_service::revoke((int)$this->f->enablements['expert']->id, 'Motivo ficticio.');
        $this->assertNotEmpty($DB->get_record('local_crea_assignment', ['id' => $this->f->assignments['expert']->id,
            'timeend' => 0]), 'The assignment stays in force');
        $disc = $DB->get_record('local_crea_pending', ['id' => $disc->id]);
        $this->assertSame('open', $disc->status, 'Nothing is deleted (DT-6)');

        $this->assertFalse(pending_service::pertinent($disc, $expert));
        notice_service::flush();
        notice_service::reminders($this->noon(2026, 12, 31));
        $this->assertCount(0, array_filter($sink->get_messages(), fn($m) => (int)$m->useridto === $expert));

        $this->setUser($expert);
        $this->assertSame([], pending_service::for_user($expert, true));
        $this->assertSame(0, pending_service::unread($expert));
        $this->assertSame(0, pending_service::closed_count($expert));
        $output = $PAGE->get_renderer('core');
        $html = $output->render_from_template(
            'local_crea/pending_page',
            (new \local_crea\output\pending_view($expert, ['follow' => (int)$disc->id]))->export_for_template($output)
        );
        $this->assertStringNotContainsString($this->f->project->title, $html);
        $this->assertStringNotContainsString($this->f->project->code, $html);
        try {
            pending_service::get((int)$disc->id, $expert);
            $this->fail('Reading the item of a project that cannot be consulted is refused');
        } catch (access_denied $e) {
            $this->assertInstanceOf(access_denied::class, $e);
        }
    }

    /**
     * A notice of assignment goes only while the assignment is in force and the person may consult the project
     * (Codex F7 H1): an assignment that starts tomorrow sends nothing; one in force does.
     *
     * Criterios: PA-C07-002B.
     *
     * @covers \local_crea\local\inbox\notice_service::flush
     */
    public function test_future_assignment_sends_nothing(): void {
        global $DB;
        $sink = $this->redirectMessages();
        $notice = function (string $func): void {
            global $DB;
            $assignment = $this->f->assignments[$func];
            $actid = $DB->insert_record('local_crea_act', (object)['projectid' => $this->f->project->id,
                'scopeid' => $this->f->project->scopeid, 'objecttype' => 'assignment', 'objectid' => $assignment->id,
                'objectversion' => 1, 'action' => 'assign', 'func' => 'leader', 'userid' => $this->f->users['leader']->id,
                'result' => 'ok', 'timedeclared' => time(), 'payload' => '{}', 'sha256' => str_repeat('0', 64),
                'timecreated' => time()]);
            notice_service::queue(0, (int)$assignment->userid, 'assignment', $actid);
        };
        $DB->set_field('local_crea_assignment', 'timestart', time() + DAYSECS, ['id' => $this->f->assignments['ev']->id]);
        $notice('ev');
        notice_service::flush();
        $this->assertCount(0, $sink->get_messages(), 'An assignment that has not started sends nothing');

        $notice('expert');
        notice_service::flush();
        $this->assertCount(1, $sink->get_messages());
        $this->assertSame((int)$this->f->users['expert']->id, (int)$sink->get_messages()[0]->useridto);
    }

    /**
     * Due Friday 11 Dec 2026 with Monday 14 closed: the notice before is Thursday 10, due Friday 11, +1 Tuesday 15
     * and +3 Thursday 17, then every three working days; a recommendation never escalates; without a date there is
     * no due day, only one call to agree a date. Resolving leaves nothing to send.
     *
     * Criterios: PA-C07-003A.
     *
     * @covers \local_crea\local\inbox\pending_service::steps
     * @covers \local_crea\local\inbox\pending_service::current_step
     */
    public function test_steps_follow_calendar(): void {
        global $DB;
        $this->closure(20261214);
        $item = $this->item($this->noon(2026, 12, 11));
        $steps = pending_service::steps($item);
        $this->assertSame(['before' => 20261210, 'due' => 20261211, 'plus1' => 20261215, 'plus3' => 20261217,
            'plus6' => 20261222, 'plus9' => 20261225], array_combine(array_column($steps, 'step'), array_column($steps, 'day')));
        $this->assertSame(['responsible', 'di'], $steps[2]['funcs']);
        $this->assertSame(['responsible', 'di', 'supervisor'], $steps[3]['funcs']);
        $this->assertSame('plus6', pending_service::current_step($item, 20261223)['step']);
        $this->assertSame('plus12', pending_service::current_step($item, 20261230)['step']);
        $this->assertNull(pending_service::current_step($item, 20261209));

        $recommendation = $this->item($this->noon(2026, 12, 11), 'recommendation');
        $this->assertSame(['before', 'due'], array_column(pending_service::steps($recommendation), 'step'));
        $this->assertSame('due', pending_service::current_step($recommendation, 20261231)['step']);

        // On Tuesday 15 the DI receives the +1 and the due day of the recommendation, once; resolved, nothing else goes.
        $sink = $this->redirectMessages();
        $this->assertSame(2, notice_service::reminders($this->noon(2026, 12, 15)));
        $this->assertSame(0, notice_service::reminders($this->noon(2026, 12, 15)));
        $DB->set_field('local_crea_pending', 'status', 'resolved', ['id' => $item->id]);
        $DB->set_field('local_crea_pending', 'status', 'resolved', ['id' => $recommendation->id]);
        $sink->clear();
        $this->assertSame(0, notice_service::reminders($this->noon(2026, 12, 17)));
        $this->assertCount(0, $sink->get_messages());
    }

    /**
     * An item without date never falls due; a suspended project waits and, when it resumes, only the current
     * step goes, never every step that fell meanwhile.
     *
     * Criterios: PA-C07-003B.
     *
     * @covers \local_crea\local\inbox\notice_service::reminders
     */
    public function test_no_date_and_no_avalanche(): void {
        global $DB;
        $nodate = $this->item(0);
        $steps = pending_service::steps($nodate);
        $this->assertSame(['nodate'], array_column($steps, 'step'));
        $this->assertSame(['di', 'requester'], $steps[0]['funcs']);

        $item = $this->item($this->noon(2026, 12, 11));
        $id = (int)$this->f->project->id;
        $this->setUser($this->f->users['supervisor']);
        decision_service::suspend($id, $this->rev(), 'Suspensión ficticia.');
        $sink = $this->redirectMessages();
        $this->assertSame(0, notice_service::reminders($this->noon(2026, 12, 17)));
        $this->assertTrue(pending_service::paused($item));

        decision_service::resume($id, $this->rev(), 'Reanudación ficticia.', 'keep');
        $DB->delete_records('local_crea_pending', ['id' => $nodate->id]);
        $sink->clear();
        // Once per person for the current step (+9 on 25 Dec), not one per missed step.
        $sent = notice_service::reminders($this->noon(2026, 12, 28));
        $this->assertSame(2, $sent);
        $steps = $DB->get_fieldset_sql("SELECT DISTINCT step FROM {local_crea_notice_log} WHERE pendingid = ?", [$item->id]);
        $this->assertSame(['plus9'], $steps);
        $this->assertSame(0, notice_service::reminders($this->noon(2026, 12, 28)));
    }

    /**
     * Pertinence is per function: a person who holds another function in the project does not keep receiving the
     * notices of the one they left; the DI and the supervisor are reached as current holders.
     *
     * Criterios: PA-C07-002B.
     *
     * @covers \local_crea\local\inbox\pending_service::pertinent
     */
    public function test_pertinence_by_function(): void {
        $supervisor = (int)$this->f->users['supervisor']->id;
        $item = $this->item(0);
        $item->responsibleid = $supervisor;
        $item->func = 'expert';
        $this->assertFalse(pending_service::pertinent($item, $supervisor), 'Supervisor, but not expert any more');
        $item->func = 'supervisor';
        $this->assertTrue(pending_service::pertinent($item, $supervisor));
        $item->func = 'expert';
        $item->responsibleid = (int)$this->f->users['expert']->id;
        $this->assertTrue(pending_service::pertinent($item, (int)$this->f->users['di']->id), 'The DI as holder');
        $this->assertFalse(pending_service::pertinent($item, (int)$this->f->users['nobody']->id));
    }
}

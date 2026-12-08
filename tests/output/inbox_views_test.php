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

namespace local_crea\output;

use local_crea\local\calendar\calendar_service as cal;
use local_crea\local\inbox\notice_service;
use local_crea\tests\design_fixture;

/**
 * «Pendientes y avisos» and «Calendario institucional» of P2 (UI-C07-001, UI-C07-002): what each person reads
 * is theirs; the follow-up shows the dated steps and the notices sent; the calendar shows the draft and the
 * commitments that fall on a non-working day. Every datum is fictitious (D7).
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_crea\output\pending_view
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\local_crea\output\pending_view::class)]
final class inbox_views_test extends \advanced_testcase {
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
     * VIR-024 (ficticio) with its general commitment on a Monday that the leader closes.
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
     * The supervisor reads the warning of the published closure, its follow-up and nothing of others; the DI's
     * inbox stays empty; the leader sees the draft with its impact, then the published day with the warning.
     *
     * Criterios: PA-C07-001A, PA-C07-003A, PA-C07-004A.
     *
     * @covers \local_crea\output\calendar_view
     */
    public function test_inbox_and_calendar_render(): void {
        global $PAGE, $DB;
        $PAGE->set_url('/local/crea/pending.php');
        $OUTPUT = $PAGE->get_renderer('core');
        $scopeid = (int)$this->f->scopea->id;
        $this->setUser($this->f->users['leader']);
        cal::add_draft($scopeid, $this->monday, 'closure', 'Cierre institucional ficticio');
        $month = intdiv($this->monday, 100);
        $view = new calendar_view((int)$this->f->users['leader']->id, $scopeid, $month);
        $html = $OUTPUT->render_from_template('local_crea/calendar_page', $view->export_for_template($OUTPUT));
        $this->assertStringContainsString('Cierre institucional ficticio', $html);
        $this->assertStringContainsString('local_crea-calpublish', $html);
        $this->assertStringContainsString($this->f->project->code, calendar_view::impact_html());

        cal::publish_drafts($scopeid, cal::version());
        notice_service::flush();
        $view = new calendar_view((int)$this->f->users['leader']->id, $scopeid, $month);
        $context = $view->export_for_template($OUTPUT);
        $this->assertNotEmpty($context['warns']);
        $OUTPUT->render_from_template('local_crea/calendar_page', $context);

        $supervisor = (int)$this->f->users['supervisor']->id;
        $this->setUser($supervisor);
        $item = $DB->get_record('local_crea_pending', ['responsibleid' => $supervisor, 'action' => 'confirm_general']);
        $view = new pending_view($supervisor, []);
        $context = $view->export_for_template($OUTPUT);
        $html = $OUTPUT->render_from_template('local_crea/pending_page', $context);
        $this->assertStringContainsString($this->f->project->code, $html);
        $this->assertStringContainsString('local_crea-confirmdate', $html);

        $view = new pending_view($supervisor, ['follow' => (int)$item->id]);
        $html = $OUTPUT->render_from_template('local_crea/pending_page', $view->export_for_template($OUTPUT));
        $this->assertStringContainsString(get_string('step_due', 'local_crea'), $html);

        $di = (int)$this->f->users['di']->id;
        $this->setUser($di);
        $view = new pending_view($di, ['follow' => (int)$item->id]);
        $context = $view->export_for_template($OUTPUT);
        $this->assertSame([], $context['items']);
        $this->assertEmpty($context['follow'] ?? null, 'Nobody follows the items of another');
        $OUTPUT->render_from_template('local_crea/pending_page', $context);
    }

    /**
     * The impact of a draft day names only the projects the leader may consult; a project of another scope is
     * counted without its code or title (Codex F7 H3, RN-008), and its people are still notified on publishing.
     *
     * Criterios: PA-C07-004A, PA-X-001B.
     *
     * @covers \local_crea\output\calendar_view::impact_html
     */
    public function test_impact_hides_other_scopes(): void {
        global $DB;
        $crea = $this->getDataGenerator()->get_plugin_generator('local_crea');
        $other = $crea->create_project(['scopeid' => $this->f->scopeb->id, 'code' => 'VIR-900',
            'title' => 'Proyecto de otro ámbito (ficticio)']);
        $supervisor = $this->getDataGenerator()->create_user();
        $crea->create_assignment(['projectid' => $other->id, 'userid' => $supervisor->id, 'func' => 'supervisor']);
        foreach (['general', 'operational'] as $kind) {
            $crea->create_commitment(['projectid' => $other->id, 'kind' => $kind,
            'datecurrent' => $DB->get_field('local_crea_commitment', 'datecurrent', ['projectid' => $this->f->project->id,
                'kind' => 'general'])]);
        }

        $this->setUser($this->f->users['leader']);
        cal::add_draft((int)$this->f->scopea->id, $this->monday, 'closure', 'Cierre institucional ficticio');
        $html = calendar_view::impact_html();
        $this->assertStringContainsString($this->f->project->code, $html);
        $this->assertStringNotContainsString('VIR-900', $html);
        $this->assertStringNotContainsString('Proyecto de otro ámbito', $html);
        // Two dates of one project: one project counted.
        $this->assertStringContainsString(s(get_string('cal_impact_others', 'local_crea', 1)), $html);

        $this->setUser($this->f->users['otherleader']);
        $html = calendar_view::impact_html();
        $this->assertStringContainsString('VIR-900', $html);
        $this->assertStringNotContainsString($this->f->project->code, $html);
    }
}

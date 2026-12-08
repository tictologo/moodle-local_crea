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

namespace local_crea\form;

use local_crea\local\access\access_denied;
use local_crea\local\calendar\calendar_service as cal;
use local_crea\tests\design_fixture;

/**
 * Forms of the calendar and of «Confirmar o reprogramar» (P2, UI-C07-002): the leader registers a day in the
 * draft and publishes it; the supervisor keeps the general date with a reason; the DI cannot open that form.
 * Every datum is fictitious (D7).
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_crea\form\confirm_date_form
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\local_crea\form\confirm_date_form::class)]
final class inbox_forms_test extends \advanced_testcase {
    /** @var design_fixture */
    private design_fixture $f;

    /** @var \DateTimeImmutable A Monday at least two weeks ahead, 17:00 Bogotá. */
    private \DateTimeImmutable $monday;

    /**
     * Load the fixture.
     */
    public static function setUpBeforeClass(): void {
        global $CFG;
        parent::setUpBeforeClass();
        require_once($CFG->dirroot . '/local/crea/tests/classes/design_fixture.php');
    }

    /**
     * VIR-024 (ficticio) with its general commitment on a Monday ahead.
     */
    protected function setUp(): void {
        global $DB;
        parent::setUp();
        $this->resetAfterTest();
        $this->preventResetByRollback();
        $this->f = new design_fixture($this->getDataGenerator());
        $this->monday = (new \DateTimeImmutable('now', new \DateTimeZone(cal::TIMEZONE)))->modify('+14 days')
            ->modify('next monday')->setTime(17, 0);
        $DB->set_field(
            'local_crea_commitment',
            'datecurrent',
            $this->monday->getTimestamp(),
            ['projectid' => $this->f->project->id, 'kind' => 'general']
        );
    }

    /**
     * Submitted dynamic form.
     *
     * @param string $class
     * @param array $data
     * @return \core_form\dynamic_form
     */
    private function submit(string $class, array $data): \core_form\dynamic_form {
        return new $class(null, null, 'post', '', [], true, $class::mock_ajax_submit($data), true);
    }

    /**
     * The leader drafts and publishes the closure; the supervisor keeps the date from the warning; the DI is refused.
     *
     * Criterios: PA-C07-004A, PA-C07-004B.
     *
     * @covers \local_crea\form\calendar_day_form
     * @covers \local_crea\form\calendar_publish_form
     */
    public function test_calendar_and_confirm_forms(): void {
        global $DB;
        $scopeid = (int)$this->f->scopea->id;
        $this->setUser($this->f->users['leader']);
        $day = $this->submit(calendar_day_form::class, ['scopeid' => $scopeid, 'kind' => 'closure',
            'description' => 'Cierre ficticio', 'day' => ['day' => (int)$this->monday->format('j'),
            'month' => (int)$this->monday->format('n'), 'year' => (int)$this->monday->format('Y')]]);
        $day->set_data_for_dynamic_submission();
        $this->assertTrue($day->is_validated());
        $day->process_dynamic_submission();
        $this->assertCount(1, cal::drafts());

        $publish = $this->submit(calendar_publish_form::class, ['scopeid' => $scopeid, 'version' => cal::version()]);
        $publish->set_data_for_dynamic_submission();
        $this->assertTrue($publish->is_validated());
        $publish->process_dynamic_submission();
        $this->assertFalse(cal::is_working_day((int)$this->monday->format('Ymd')));

        $general = $DB->get_record('local_crea_commitment', ['projectid' => $this->f->project->id, 'kind' => 'general']);
        $data = ['commitmentid' => (int)$general->id, 'revision' => (int)$this->f->project()->revision, 'mode' => 'keep',
            'reason' => 'Se mantiene (ficticio).'];
        $this->setUser($this->f->users['di']);
        try {
            $form = $this->submit(confirm_date_form::class, $data);
            $this->assertTrue($form->is_validated());
            $form->process_dynamic_submission();
            $this->fail('The DI does not confirm the general commitment');
        } catch (access_denied $e) {
            $this->assertTrue(true);
        }

        $this->setUser($this->f->users['supervisor']);
        $form = $this->submit(confirm_date_form::class, $data);
        $this->assertTrue($form->is_validated());
        $form->process_dynamic_submission();
        $this->assertSame('resolved', $DB->get_field('local_crea_pending', 'status', ['action' => 'confirm_general']));
        $this->assertSame($this->monday->getTimestamp(), (int)$DB->get_field(
            'local_crea_commitment',
            'datecurrent',
            ['id' => $general->id]
        ));
    }
}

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

namespace local_crea\local\volume;

use local_crea\local\design\module_service;
use local_crea\local\inbox\notice_service;
use local_crea\output\calendar_view;
use local_crea\output\ficha;
use local_crea\output\pending_view;
use local_crea\tests\design_fixture;

/**
 * Volume per project (S15-10, S18-16, S19-10): the number of database queries of the ficha, the inbox, the
 * calendar and the hourly reminders with a project full of content, observations and pending items. Each
 * reading has a budget recorded in S20-4; a reading that grows with the rows (one query per row) breaks it.
 * Every datum is fictitious (D7).
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_crea\output\ficha
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\local_crea\output\ficha::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_crea\output\observation_view::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_crea\output\pending_view::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_crea\output\calendar_view::class)]
final class volume_test extends \advanced_testcase {
    /** @var int Most queries of one reading of the ficha with a full project (S20-4). */
    private const FICHA_BUDGET = 300;

    /** @var int Most queries a reading of the ficha may add when its project grows (S20-4). */
    private const FICHA_GROWTH = 40;

    /** @var int Most queries of the inbox, the closed items or the calendar, whatever the number of items (S20-4). */
    private const INBOX_BUDGET = 50;

    /** @var int Most queries of the hourly reminders per message sent, core messaging included (S20-4). */
    private const REMINDER_BUDGET = 30;

    /** @var design_fixture */
    private design_fixture $f;

    /**
     * Load the fixture.
     */
    public static function setUpBeforeClass(): void {
        global $CFG;
        parent::setUpBeforeClass();
        require_once($CFG->dirroot . '/local/crea/tests/classes/design_fixture.php');
    }

    /**
     * VIR-024 (ficticio) in development with its three modules.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->preventResetByRollback();
        $this->f = new design_fixture($this->getDataGenerator());
        $this->f->start();
    }

    /**
     * Fill every module: per module $lessons lessons of $pages pages, $share activities in Comparte and two in
     * Demuestra, $obs observations and two needs.
     *
     * @param int $lessons
     * @param int $pages
     * @param int $share
     * @param int $obs
     */
    private function fill(int $lessons, int $pages, int $share, int $obs): void {
        $crea = $this->getDataGenerator()->get_plugin_generator('local_crea');
        $id = (int)$this->f->project->id;
        $expert = (int)$this->f->users['expert']->id;
        foreach (module_service::modules($id) as $module) {
            for ($l = 1; $l <= $lessons; $l++) {
                $lesson = $crea->create_activity(['moduleid' => $module->id, 'moment' => 'explore',
                    'title' => "Lección ficticia {$l}", 'hours' => 2]);
                for ($p = 1; $p <= $pages; $p++) {
                    $crea->create_page(['activityid' => $lesson->id, 'title' => "Página ficticia {$l}.{$p}"]);
                }
            }
            for ($s = 1; $s <= $share; $s++) {
                $crea->create_activity(['moduleid' => $module->id, 'moment' => 'share', 'title' => "Foro ficticio {$s}",
                    'hours' => 2, 'evaluative' => 'formative', 'modality' => 'collaborative']);
            }
            for ($d = 1; $d <= 2; $d++) {
                $crea->create_activity(['moduleid' => $module->id, 'moment' => 'demonstrate', 'modkind' => 'assign',
                    'title' => "Evidencia ficticia {$d}", 'hours' => 4, 'evaluative' => 'summative',
                    'modality' => 'individual', 'criteria' => 'Criterio ficticio.', 'weight' => 10, 'ot1' => 5]);
            }
            for ($o = 1; $o <= $obs; $o++) {
                $crea->create_observation(['moduleid' => $module->id, 'authorid' => $expert,
                    'category' => $o % 2 ? 'disc' : 'ped', 'statement' => "Observación ficticia {$o}",
                    'severity' => $o % 3 ? 'recommendation' : 'blocking']);
            }
            for ($n = 1; $n <= 2; $n++) {
                $crea->create_need(['projectid' => $id, 'moduleid' => $module->id, 'title' => "Recurso ficticio {$n}",
                    'characterization' => 'Caracterización ficticia.']);
            }
        }
    }

    /**
     * Queries of one reading.
     *
     * @param callable $read
     * @return int
     */
    private function queries(callable $read): int {
        global $DB;
        $before = $DB->perf_get_queries();
        $read();
        return $DB->perf_get_queries() - $before;
    }

    /**
     * Queries of every reading of the ficha as the DI opens it: each one builds the ficha and renders one panel,
     * as project.php does.
     *
     * @return int[] reading => queries.
     */
    private function ficha_readings(): array {
        global $PAGE;
        $PAGE->set_url('/local/crea/project.php');
        $output = $PAGE->get_renderer('core');
        $di = (int)$this->f->users['di']->id;
        $this->setUser($this->f->users['di']);
        $back = new \moodle_url('/local/crea/index.php');
        $key = (string)module_service::modules((int)$this->f->project->id)[0]->uuid;
        $readings = [
            'summary' => fn(ficha $f) => $output->render_from_template('local_crea/ficha_summary', $f->summary()),
            'quality' => fn(ficha $f) => $output->render_from_template('local_crea/ficha_quality', $f->quality()),
            'decisions' => fn(ficha $f) => $output->render_from_template(
                'local_crea/validation_decisions',
                $f->decisions(true)
            ),
        ];
        foreach (ficha::SPACES as $space) {
            $readings['design_' . $space] = fn(ficha $f) => $output->render_from_template(
                'local_crea/ficha_design',
                $f->design($space)
            );
        }
        foreach (['explore', 'share', 'show', 'res', 'review'] as $stage) {
            $readings['module_' . $stage] = fn(ficha $f) => $output->render_from_template(
                'local_crea/ficha_module',
                $f->module_view($f->module($key), $stage)
            );
        }
        $out = [];
        foreach ($readings as $name => $read) {
            $out[$name] = $this->queries(fn() => $read(new ficha($this->f->project(), $di, $back, '')));
        }
        return $out;
    }

    /**
     * The ficha does not read one query per row: filling the three modules (from 1 to 4 lessons of 5 pages, from
     * 1 to 4 forums, 2 summative activities and from 2 to 20 observations each) keeps every reading within its
     * budget (S20-4) and grows at most by a fixed margin.
     *
     * Criterios: PA-X-007A.
     *
     * @covers \local_crea\output\ficha
     * @covers \local_crea\output\observation_view
     * @covers \local_crea\local\validation\validation_service::module_content
     */
    public function test_ficha_budget(): void {
        $this->fill(1, 1, 1, 2);
        $small = $this->ficha_readings();
        $this->fill(3, 5, 3, 18);
        $large = $this->ficha_readings();
        foreach ($large as $name => $queries) {
            $this->assertLessThanOrEqual(self::FICHA_BUDGET, $queries, $name . ' ' . json_encode($large));
            $this->assertLessThanOrEqual(self::FICHA_GROWTH, $queries - $small[$name], $name . ' grows with the rows');
        }
    }

    /**
     * The inbox, the follow-up, the calendar and the hourly reminders with 120 open items of one supervisor.
     *
     * Criterios: PA-X-007A.
     *
     * @covers \local_crea\output\pending_view
     * @covers \local_crea\output\calendar_view
     * @covers \local_crea\local\inbox\notice_service::reminders
     */
    public function test_inbox_budget(): void {
        global $PAGE;
        $PAGE->set_url('/local/crea/pending.php');
        $output = $PAGE->get_renderer('core');
        $crea = $this->getDataGenerator()->get_plugin_generator('local_crea');
        $supervisor = (int)$this->f->users['supervisor']->id;
        $sent = 0;
        $measure = function () use ($output, $supervisor, &$sent): array {
            $this->setUser($supervisor);
            return [
                'inbox' => $this->queries(fn() => $output->render_from_template(
                    'local_crea/pending_page',
                    (new pending_view($supervisor, []))->export_for_template($output)
                )),
                'closed' => $this->queries(fn() => $output->render_from_template(
                    'local_crea/pending_page',
                    (new pending_view($supervisor, ['seg' => 'closed']))->export_for_template($output)
                )),
                'calendar' => $this->queries(fn() => $output->render_from_template(
                    'local_crea/calendar_page',
                    (new calendar_view($supervisor, (int)$this->f->scopea->id))->export_for_template($output)
                )),
                'reminders' => $this->queries(function () use (&$sent) {
                    $sent = notice_service::reminders();
                }),
                'sent' => $sent,
            ];
        };
        $add = function (int $n) use ($crea, $supervisor) {
            for ($i = 1; $i <= $n; $i++) {
                $crea->create_pending(['projectid' => $this->f->project->id, 'responsibleid' => $supervisor,
                    'action' => $i % 2 ? 'validate_ped' : 'decide', 'object' => "Objeto ficticio {$i}",
                    'duedate' => time() - ($i % 5) * DAYSECS]);
                $crea->create_pending(['projectid' => $this->f->project->id, 'responsibleid' => $supervisor,
                    'action' => 'validate_ped', 'object' => "Cerrado ficticio {$i}", 'status' => 'closed']);
            }
        };
        $add(5);
        $small = $measure();
        $add(115);
        $large = $measure();
        foreach (['inbox', 'closed', 'calendar'] as $name) {
            $this->assertLessThanOrEqual(self::INBOX_BUDGET, $large[$name], $name . ' ' . json_encode($large));
            $this->assertLessThanOrEqual($small[$name], $large[$name], $name . ' grows with the items');
        }
        $this->assertGreaterThan(100, $large['sent']);
        $this->assertLessThanOrEqual(self::REMINDER_BUDGET * $large['sent'], $large['reminders'], json_encode($large));
    }

    /**
     * The calendar of a leader with commitments of many projects of the scope on published non-working days of
     * the next year and several calendar versions (Codex F7 H7): the holders, the versions and the authority are
     * read in batches, so the reading keeps its budget and does not grow with the projects or the days.
     *
     * Criterios: PA-X-007A.
     *
     * @covers \local_crea\output\calendar_view
     */
    public function test_calendar_budget(): void {
        global $PAGE;
        $PAGE->set_url('/local/crea/calendar.php');
        $output = $PAGE->get_renderer('core');
        $crea = $this->getDataGenerator()->get_plugin_generator('local_crea');
        $scopeid = (int)$this->f->scopea->id;
        $leader = (int)$this->f->users['leader']->id;
        $this->setUser($leader);
        $tz = new \DateTimeZone(\local_crea\local\calendar\calendar_service::TIMEZONE);
        $base = (new \DateTimeImmutable('now', $tz))->modify('+7 days')->modify('next monday')->setTime(17, 0);
        $days = [];
        $publish = function (int $n) use (&$days, $base, $scopeid) {
            for ($i = count($days); $i < $n; $i++) {
                $date = $base->modify('+' . (7 * $i) . ' days');
                $days[] = $date;
                \local_crea\local\calendar\calendar_service::publish_day(
                    $scopeid,
                    (int)$date->format('Ymd'),
                    'closure',
                    "Cierre ficticio {$i}"
                );
            }
        };
        $projects = 0;
        $add = function (int $n) use ($crea, $scopeid, &$days, &$projects) {
            for ($i = $projects; $i < $n; $i++) {
                $project = $crea->create_project(['scopeid' => $scopeid, 'code' => sprintf('VIR-%03d', 500 + $i),
                    'title' => "Proyecto ficticio {$i}"]);
                foreach (['di', 'supervisor'] as $func) {
                    $crea->create_assignment(['projectid' => $project->id, 'userid' => $this->f->users[$func]->id,
                        'func' => $func]);
                }
                foreach (['general', 'operational'] as $k => $kind) {
                    $crea->create_commitment(['projectid' => $project->id, 'kind' => $kind,
                        'datecurrent' => $days[($i + $k) % count($days)]->getTimestamp()]);
                }
            }
            $projects = $n;
        };
        $measure = fn() => $this->queries(fn() => $output->render_from_template(
            'local_crea/calendar_page',
            (new calendar_view($leader, $scopeid))->export_for_template($output)
        ));
        $publish(2);
        $add(2);
        $small = $measure();
        $publish(12);
        $add(40);
        $large = $measure();
        $this->assertLessThanOrEqual(self::INBOX_BUDGET, $large, json_encode([$small, $large]));
        $this->assertLessThanOrEqual($small + 10, $large, 'The calendar grows with the projects ' . json_encode([$small, $large]));
    }
}

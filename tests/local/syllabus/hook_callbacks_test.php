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

use local_crea\tests\fixture;
use local_syllabus\hook\project_access_requested;
use local_syllabus\hook\project_status_requested;

/**
 * What CREA answers to Syllabus: reading of the package (D4) and state of the project (DT-5).
 *
 * Criterios: PA-X-001A, PA-X-001B, PA-C01-001A, PA-C01-002A.
 *
 * @package    local_crea
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_crea\local\syllabus\hook_callbacks
 */
#[\PHPUnit\Framework\Attributes\CoversClass(hook_callbacks::class)]
final class hook_callbacks_test extends \advanced_testcase {
    /** @var fixture */
    private fixture $f;

    /**
     * VIR-024 comes from the fictitious item 401 of Syllabus.
     */
    protected function setUp(): void {
        global $DB;
        parent::setUp();
        $this->resetAfterTest();
        $this->f = new fixture($this->getDataGenerator(), ['origin' => 'syllabus', 'requestitemid' => 401,
            'timereceived' => make_timestamp(2026, 11, 2)]);
        $DB->set_field('local_crea_project', 'requestitemid', 402, ['id' => $this->f->otherproject->id]);
    }

    /**
     * Ask the access hook for a person.
     *
     * @param string $who Key of the fixture.
     * @param int $requestitemid
     * @return bool
     */
    private function access(string $who, int $requestitemid = 401): bool {
        $hook = new project_access_requested((int)$this->f->users[$who]->id, $requestitemid);
        hook_callbacks::project_access($hook);
        return $hook->is_granted();
    }

    /**
     * DI, expert, supervisor and the leader of the scope read the package; EV, another leader and
     * people without assignment do not (D4, D-035).
     *
     * Criterios: PA-X-001A, PA-X-001B.
     *
     * @covers \local_crea\local\syllabus\hook_callbacks::project_access
     */
    public function test_project_access(): void {
        global $DB;

        foreach (['di', 'expert', 'supervisor', 'leader'] as $who) {
            $this->assertTrue($this->access($who), $who);
        }
        foreach (['ev', 'otherleader', 'nobody'] as $who) {
            $this->assertFalse($this->access($who), $who);
        }
        // Another item, or an item CREA does not know, grants nothing.
        $this->assertFalse($this->access('di', 402));
        $this->assertTrue($this->access('otherleader', 402));
        $this->assertFalse($this->access('leader', 999));

        // An ended assignment and a suspended account end the access at once (RN-007, RN-008).
        $DB->set_field('local_crea_assignment', 'timeend', time() - 1, ['id' => $this->f->assignments['expert']->id]);
        $this->assertFalse($this->access('expert'));
        $DB->set_field('user', 'suspended', 1, ['id' => $this->f->users['di']->id]);
        $this->assertFalse($this->access('di'));

        // Consultation continues after suspension (RN-008).
        $DB->set_field('local_crea_project', 'mgmtstate', 'suspended', ['id' => $this->f->project->id]);
        $this->assertTrue($this->access('supervisor'));
    }

    /**
     * State, progress and queue position by stage, with origin real (DT-5).
     *
     * Criterios: PA-C01-001A, PA-C01-002A.
     *
     * @covers \local_crea\local\syllabus\hook_callbacks::project_status
     */
    public function test_project_status(): void {
        global $DB;

        $crea = $this->getDataGenerator()->get_plugin_generator('local_crea');
        $scopeid = (int)$this->f->scopea->id;
        // Two initiatives of scope A: 501 received before 502; a manual one registered later.
        $first = $crea->create_project(['scopeid' => $scopeid, 'code' => 'SOL-501', 'status' => 'initiative',
            'origin' => 'syllabus', 'requestitemid' => 501, 'timereceived' => make_timestamp(2026, 11, 20)]);
        $second = $crea->create_project(['scopeid' => $scopeid, 'code' => 'SOL-502', 'status' => 'programmed',
            'origin' => 'syllabus', 'requestitemid' => 502, 'timereceived' => make_timestamp(2026, 11, 10)]);
        $crea->create_project(['scopeid' => $scopeid, 'code' => 'INI-001', 'status' => 'initiative',
            'timecreated' => make_timestamp(2026, 11, 15)]);
        $DB->insert_record('local_crea_commitment', (object)['projectid' => $second->id, 'kind' => 'general',
            'dateoriginal' => make_timestamp(2027, 3, 12), 'datecurrent' => make_timestamp(2027, 3, 19),
            'status' => 'agreed', 'timecreated' => time(), 'timemodified' => time()]);
        $DB->set_field('local_crea_project', 'timestarted', make_timestamp(2026, 11, 3), ['id' => $this->f->project->id]);

        $hook = new project_status_requested([401, 501, 502, 999]);
        hook_callbacks::project_status($hook);
        $this->assertNull($hook->get_status(999));

        $development = $hook->get_status(401);
        $this->assertSame('started', $development->state);
        $this->assertSame(10, $development->progress);
        $this->assertSame('real', $development->origin);
        $this->assertNull($development->queueposition);
        $this->assertSame(make_timestamp(2026, 11, 3), $development->timestarted);
        $this->assertSame([], $development->novelties);

        // The queue orders by complete reception: 502 (10 nov), manual INI-001 (15 nov), 501 (20 nov).
        $this->assertSame(['waiting', 0, 3], [$hook->get_status(501)->state, $hook->get_status(501)->progress,
            $hook->get_status(501)->queueposition]);
        $programmed = $hook->get_status(502);
        $this->assertSame(['waiting', 0, 1], [$programmed->state, $programmed->progress, $programmed->queueposition]);
        $this->assertSame(make_timestamp(2027, 3, 19), $programmed->timecommitted);
        $this->assertNull($programmed->timestarted);

        // A presented version moves development to mediation.
        $DB->insert_record('local_crea_version', (object)['projectid' => $this->f->project->id, 'objecttype' => 'module',
            'objectid' => 1, 'version' => 1, 'snapshot' => '{}', 'sha256' => str_repeat('0', 64),
            'presentedby' => $this->f->users['di']->id, 'timepresented' => time(), 'status' => 'presented',
            'changeclass' => 'initial']);
        $hook = new project_status_requested([401]);
        hook_callbacks::project_status($hook);
        $this->assertSame(['mediation', 40], [$hook->get_status(401)->state, $hook->get_status(401)->progress]);
    }

    /**
     * The real answer of CREA replaces the simulated one of Syllabus for the same item (S4-6).
     *
     * Criterios: PA-C01-001A.
     *
     * @covers \local_crea\local\syllabus\hook_callbacks::project_status
     */
    public function test_dispatch_through_moodle_gives_real_origin(): void {
        $hook = new project_status_requested([401]);
        \core\di::get(\core\hook\manager::class)->dispatch($hook);
        $this->assertSame('real', $hook->get_status(401)->origin);

        $access = new project_access_requested((int)$this->f->users['di']->id, 401);
        \core\di::get(\core\hook\manager::class)->dispatch($access);
        $this->assertTrue($access->is_granted());
    }
}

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

namespace local_crea\local\design;

use local_crea\tests\design_fixture;

/**
 * Modules of the design: proposal before the start, stable identity after it (S11-1, D2).
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_crea\local\design\module_service
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\local_crea\local\design\module_service::class)]
final class module_service_test extends \advanced_testcase {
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
     * Psicología del aprendizaje (ficticio), programmed.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->preventResetByRollback();
        $this->f = new design_fixture($this->getDataGenerator());
    }

    /**
     * Before the start the ficha reads the adopted objectives as a proposal and writes nothing; the
     * start turns each essential objective into a module with its own identity, once, and the act of
     * the start names them.
     *
     * Criterios: PA-C03-001A.
     *
     * @covers \local_crea\local\design\module_service
     */
    public function test_start_creates_modules(): void {
        global $DB;
        $id = (int)$this->f->project->id;
        $this->assertSame([], module_service::read($id));
        $this->f->adopt();
        $proposal = module_service::read($id);
        $this->assertCount(3, $proposal);
        $this->assertFalse($proposal[0]['stored']);
        $this->assertSame(0, $DB->count_records('local_crea_module', ['projectid' => $id]));
        $this->assertSame(design_fixture::MODULES, array_column($proposal, 'title'));

        $this->f->start();
        $modules = module_service::modules($id);
        $this->assertCount(3, $modules);
        $this->assertSame(['m1', 'm2', 'm3'], array_column($modules, 'objectiveuuid'));
        $this->assertSame(['foundation', 'immersive', 'active'], array_column($modules, 'typology'));
        $this->assertEquals([4800, 4800, 4800], array_column($modules, 'hours'));
        $this->assertCount(3, array_unique(array_column($modules, 'uuid')));

        $read = module_service::read($id);
        $this->assertTrue($read[0]['stored']);
        $this->assertSame((string)$modules[0]->uuid, $read[0]['key']);
        $this->assertSame(['Conductismo', 'Cognitivismo'], $read[0]['themes']);
        $this->assertStringContainsString('fundamentos del aprendizaje', $read[0]['statement']);

        // Outside the guarded start nothing is created again, and the identities stay (S15-8).
        try {
            module_service::materialize(new \local_crea\local\access\grant('start_development', 'di', 2, 1, $id, null, null));
            $this->fail('A grant that is not the one of a write in progress cannot create modules');
        } catch (\coding_exception $e) {
            $this->assertStringContainsString('start_development', $e->getMessage());
        }
        $this->assertSame(array_column($modules, 'uuid'), array_column(module_service::modules($id), 'uuid'));

        $act = $DB->get_record('local_crea_act', ['projectid' => $id, 'action' => 'start_development'], '*', MUST_EXIST);
        $payload = json_decode($act->payload, true);
        $this->assertSame(array_column($modules, 'uuid'), array_column($payload['modules'], 'uuid'));
    }

    /**
     * The typology is the proposal of D2: by Bloom level, by position without one, none beyond the third.
     *
     * Criterios: PA-C03-001A.
     *
     * @covers \local_crea\local\design\module_service::typology_of
     */
    public function test_typology_of(): void {
        $this->assertSame('foundation', module_service::typology_of('understand', 3));
        $this->assertSame('immersive', module_service::typology_of('Apply', 1));
        $this->assertSame('active', module_service::typology_of('create', 1));
        $this->assertSame('immersive', module_service::typology_of(null, 2));
        $this->assertNull(module_service::typology_of(null, 4));
    }

    /**
     * The upgrade gives modules to projects that started before S11 and leaves the programmed ones alone.
     *
     * Criterios: PA-C03-001A.
     *
     * @covers \local_crea\local\design\module_service::materialize_started
     */
    public function test_materialize_started(): void {
        global $CFG, $DB;
        $id = (int)$this->f->project->id;
        $this->f->adopt();
        $DB->set_field('local_crea_project', 'status', 'development', ['id' => $id]);
        // Only the upgrade may call it: no other writer runs then (S15-8).
        try {
            module_service::materialize_started();
            $this->fail('Outside the upgrade it must refuse');
        } catch (\coding_exception $e) {
            $this->assertSame(0, $DB->count_records('local_crea_module', ['projectid' => $id]));
        }
        $DB->set_field('local_crea_project', 'status', 'programmed', ['id' => $id]);
        $CFG->upgraderunning = time();
        module_service::materialize_started();
        $this->assertSame(0, $DB->count_records('local_crea_module', ['projectid' => $id]));
        $DB->set_field('local_crea_project', 'status', 'development', ['id' => $id]);
        module_service::materialize_started();
        $this->assertSame(3, $DB->count_records('local_crea_module', ['projectid' => $id]));
        module_service::materialize_started();
        $this->assertSame(3, $DB->count_records('local_crea_module', ['projectid' => $id]));
    }
}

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

namespace local_crea\local\enablement;

use local_crea\local\access\access_denied;
use local_crea\local\access\rule_exception;
use local_crea\local\evidence\act_log;
use local_crea\local\project\portfolio;
use local_crea\output\assignments_view;
use local_crea\tests\fixture;

/**
 * Declared availability and the view Asignaciones (RF-C01-008, HU-C01-008, UI-C01-004, RN-030).
 *
 * Criterios: PA-C01-008A, PA-C01-008B.
 *
 * @package    local_crea
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_crea\local\enablement\availability_service
 */
#[\PHPUnit\Framework\Attributes\CoversClass(availability_service::class)]
final class availability_service_test extends \advanced_testcase {
    /** @var fixture */
    private fixture $f;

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
     * The DI Laura has two projects of different academic hours.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->preventResetByRollback();
        $this->f = new fixture($this->getDataGenerator(), ['academichours' => 4800]);
        $crea = $this->getDataGenerator()->get_plugin_generator('local_crea');
        $second = $crea->create_project(['scopeid' => $this->f->scopea->id, 'code' => 'CREA-002',
            'title' => 'Comunicación escrita (ficticio)', 'academichours' => 9600]);
        $crea->create_assignment(['projectid' => $second->id, 'userid' => $this->f->users['di']->id, 'func' => 'di']);
    }

    /**
     * Card of one person in the view.
     *
     * @param array $view
     * @param string $who
     * @return array
     */
    private function card(array $view, string $who): array {
        $cards = array_values(array_filter($view['cards'], fn($c) => $c['userid'] === (int)$this->f->users[$who]->id));
        $this->assertCount(1, $cards);
        return $cards[0];
    }

    /**
     * The leader records declaration, source and date; the card shows them with both projects and no
     * calculated figure.
     *
     * Criterios: PA-C01-008A.
     *
     * @covers \local_crea\local\enablement\availability_service::declare
     * @covers \local_crea\output\assignments_view::export
     */
    public function test_declare_and_show(): void {
        global $DB;
        $scopeid = (int)$this->f->scopea->id;
        $di = (int)$this->f->users['di']->id;

        $this->setUser($this->f->users['leader']);
        $declared = strtotime('-2 days');
        $actid = availability_service::declare(
            $scopeid,
            $di,
            'Reuniones de validación martes y jueves (ficticio).',
            'Correo a la dirección (ficticio)',
            $declared
        );
        $act = $DB->get_record('local_crea_act', ['id' => $actid]);
        $this->assertTrue(act_log::verify($act));
        $this->assertSame('Correo a la dirección (ficticio)', $act->informant);
        $this->assertEquals($declared, $act->timedeclared);
        $enablement = $DB->get_record('local_crea_enablement', ['id' => $this->f->enablements['di']->id]);
        $this->assertEquals($di, $enablement->declaredby);
        $this->assertEquals($this->f->users['leader']->id, $enablement->recordedby);

        $view = assignments_view::export($scopeid, portfolio::cut());
        $card = $this->card($view, 'di');
        $this->assertTrue($card['declared']);
        $this->assertSame('Correo a la dirección (ficticio)', $card['source']);
        $this->assertSame(fullname($this->f->users['leader']), $card['recorder']);
        $this->assertSame(fullname($this->f->users['di']), $card['declarer']);
        $this->assertCount(2, $card['rows']);
        $this->assertSame(2, $card['active']);
        $this->assertTrue($view['candeclare']);
        $this->assertStringNotContainsString('%', json_encode($view), 'No percentage of saturation');
        foreach ($card['rows'] as $row) {
            // Academic hours (48 and 96) are not shown as effort.
            $this->assertSame(['code', 'title', 'url', 'situation', 'role', 'reception', 'paused'], array_keys($row));
        }
    }

    /**
     * Nothing declared is «No declarado»: no default maximum, no conversion of hours; only the
     * leader records, with declaration and source.
     *
     * Criterios: PA-C01-008B.
     *
     * @covers \local_crea\local\enablement\availability_service::declare
     * @covers \local_crea\local\enablement\availability_service::current
     */
    public function test_not_declared_and_refusals(): void {
        global $DB;
        $scopeid = (int)$this->f->scopea->id;

        $this->setUser($this->f->users['leader']);
        $view = assignments_view::export($scopeid, portfolio::cut());
        $card = $this->card($view, 'supervisor');
        $this->assertFalse($card['declared']);
        $this->assertSame('', $card['availability']);
        $this->assertNull(availability_service::current($scopeid, (int)$this->f->users['supervisor']->id));

        foreach (['', '   '] as $empty) {
            try {
                availability_service::declare($scopeid, (int)$this->f->users['supervisor']->id, $empty, 'Fuente (ficticio)');
                $this->fail('An empty declaration is not recorded');
            } catch (rule_exception $e) {
                $this->assertTrue(true);
            }
        }
        $this->expectExceptionObject(new rule_exception('sourcerequired'));
        try {
            availability_service::declare($scopeid, (int)$this->f->users['supervisor']->id, 'Disponible (ficticio).', '');
        } finally {
            foreach (['di', 'otherleader'] as $who) {
                $this->setUser($this->f->users[$who]);
                try {
                    availability_service::declare($scopeid, (int)$this->f->users['supervisor']->id, 'X (ficticio).', 'Y');
                    $this->fail($who . ' cannot record');
                } catch (access_denied $e) {
                    $this->assertTrue(true);
                }
            }
            $this->assertSame(0, $DB->count_records('local_crea_act', ['action' => 'availability']));
        }
    }

    /**
     * A leader whose authority ends while waiting for the lock declares nothing (S9-11, Codex H7).
     *
     * Criterios: PA-C01-008B, PA-X-001B.
     *
     * @covers \local_crea\local\enablement\availability_service::declare
     */
    public function test_authority_ends_while_waiting(): void {
        global $CFG, $DB;
        $scopeid = (int)$this->f->scopea->id;
        $this->setUser($this->f->users['leader']);
        $acts = $DB->count_records('local_crea_act');

        $CFG->lock_factory = '\\local_crea\\tests\\lock_hook';
        \local_crea\tests\lock_hook::$before = function () use ($DB) {
            $DB->set_field('local_crea_enablement', 'timeend', time() - 1, ['id' => $this->f->enablements['leader']->id]);
        };
        try {
            availability_service::declare($scopeid, (int)$this->f->users['di']->id, 'Disponible (ficticio).', 'Reunión (ficticia)');
            $this->fail('Declared with an enablement that had ended');
        } catch (\local_crea\local\access\access_denied $e) {
            $this->assertSame('', (string)$DB->get_field(
                'local_crea_enablement',
                'availability',
                ['id' => $this->f->enablements['di']->id]
            ));
        } finally {
            \local_crea\tests\lock_hook::$before = null;
            unset($CFG->lock_factory);
        }
        $this->assertSame($acts, $DB->count_records('local_crea_act'));
    }

    /**
     * The person whose availability a leader recorded receives its whole provenance in the export
     * (S9-12, Codex H9).
     *
     * Criterios: PA-C01-008A.
     *
     * @covers \local_crea\privacy\provider::export_user_data
     */
    public function test_export_carries_provenance(): void {
        $scopeid = (int)$this->f->scopea->id;
        $di = $this->f->users['di'];
        $this->setUser($this->f->users['leader']);
        $declared = strtotime('-1 day');
        $text = 'Disponible en las tardes (ficticio).';
        availability_service::declare($scopeid, (int)$di->id, $text, 'Correo (ficticio)', $declared);

        $context = \context_system::instance();
        $list = new \core_privacy\local\request\approved_contextlist($di, 'local_crea', [$context->id]);
        \local_crea\privacy\provider::export_user_data($list);
        $writer = \core_privacy\local\request\writer::with_context($context);
        $base = get_string('pluginname', 'local_crea');
        $enablements = $writer->get_data([$base, get_string('privacy:enablements', 'local_crea')])->enablements;
        $mine = array_values(array_filter($enablements, fn($e) => $e->userid === (int)$di->id));
        $this->assertSame((int)$di->id, $mine[0]->declaredby);
        $this->assertSame((int)$this->f->users['leader']->id, $mine[0]->recordedby);
        $this->assertNotNull($mine[0]->timedeclared);
        $declarations = $writer->get_data([$base, get_string('privacy:availability', 'local_crea')])->availability;
        $this->assertCount(1, $declarations);
        $this->assertSame('Disponible en las tardes (ficticio).', $declarations[0]->availability);
        $this->assertSame('Correo (ficticio)', $declarations[0]->source);
        $this->assertSame((int)$this->f->users['leader']->id, $declarations[0]->recordedby);
        $this->assertSame(\core_privacy\local\request\transform::datetime($declared), $declarations[0]->timedeclared);
    }
}

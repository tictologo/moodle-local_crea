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

use local_crea\local\access\access_service;
use local_crea\local\access\rule_exception;
use local_crea\local\scope\scope_service;
use local_crea\tests\fixture;

/**
 * Scopes and enablements by scope and function (D6, RF-C01-004, RN-005).
 *
 * Criterios: PA-X-001A, PA-X-001B, PA-X-002B.
 *
 * @package    local_crea
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_crea\local\enablement\enablement_service
 */
#[\PHPUnit\Framework\Attributes\CoversClass(enablement_service::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(scope_service::class)]
final class enablement_service_test extends \advanced_testcase {
    /**
     * The administrator creates a scope and enables a leader; both leave an act.
     *
     * Criterios: PA-X-001A.
     *
     * @covers \local_crea\local\enablement\enablement_service::grant
     * @covers \local_crea\local\scope\scope_service::create
     */
    public function test_admin_creates_scope_and_enables(): void {
        global $DB;
        $this->resetAfterTest();
        // Enablement changes are the outermost transaction (S2-12).
        $this->preventResetByRollback();
        $this->setAdminUser();
        $marta = $this->getDataGenerator()->create_user(['firstname' => 'Marta', 'lastname' => 'Salazar (ficticio)']);

        $scopeid = scope_service::create('Facultad de Psicología (ficticia)', 'FICT-PSI', '', ['PSI', ' ', 'PSI-POS']);
        $this->assertSame("PSI\nPSI-POS", $DB->get_field('local_crea_scope', 'syllabusunits', ['id' => $scopeid]));
        $id = enablement_service::grant($scopeid, (int)$marta->id, 'leader', 'Líder de la facultad (ficticio).');

        $this->assertTrue(access_service::can('register', 0, $scopeid, (int)$marta->id));
        $this->assertSame(1, $DB->count_records('local_crea_act', ['action' => 'scope_create', 'scopeid' => $scopeid]));
        $act = $DB->get_record('local_crea_act', ['action' => 'enable', 'objectid' => $id]);
        $this->assertSame('admin', $act->func);
        $this->assertSame((int)get_admin()->id, (int)$act->userid);

        $this->expectException(rule_exception::class);
        enablement_service::grant($scopeid, (int)$marta->id, 'leader');
    }

    /**
     * Enabling gives no access to a project by itself (RN-005).
     *
     * Criterios: PA-X-001B.
     *
     * @covers \local_crea\local\enablement\enablement_service::grant
     */
    public function test_enablement_alone_gives_no_project_access(): void {
        $this->resetAfterTest();
        // Enablement changes are the outermost transaction (S2-12).
        $this->preventResetByRollback();
        $this->setAdminUser();
        $f = new fixture($this->getDataGenerator());
        $elena = (int)$f->users['nobody']->id;

        foreach (['di', 'expert', 'supervisor', 'ev'] as $func) {
            enablement_service::grant((int)$f->scopea->id, $elena, $func);
        }
        foreach (access_service::actions() as $action) {
            $this->assertFalse(access_service::can($action, (int)$f->project->id, 0, $elena), $action);
        }
    }

    /**
     * Revoking an enablement withdraws the authority of current assignments and keeps the row.
     *
     * Criterios: PA-X-001B.
     *
     * @covers \local_crea\local\enablement\enablement_service::revoke
     */
    public function test_revoke(): void {
        global $DB;
        $this->resetAfterTest();
        // Enablement changes are the outermost transaction (S2-12).
        $this->preventResetByRollback();
        $this->setAdminUser();
        $f = new fixture($this->getDataGenerator());
        $id = (int)$f->enablements['di']->id;

        try {
            enablement_service::revoke($id, ' ');
            $this->fail('Reason required');
        } catch (rule_exception $e) {
            $this->assertSame('reasonrequired', $e->rule);
        }
        enablement_service::revoke($id, 'Retiro de la habilitación (ficticio).');
        $this->assertFalse(access_service::can('edit_design', (int)$f->project->id, 0, (int)$f->users['di']->id));
        $this->assertGreaterThan(0, (int)$DB->get_field('local_crea_enablement', 'timerevoked', ['id' => $id]));
        $this->assertTrue($DB->record_exists('local_crea_act', ['action' => 'revoke', 'objectid' => $id]));

        $this->expectException(rule_exception::class);
        enablement_service::revoke($id, 'Otra vez.');
    }

    /**
     * Only holders of local/crea:enable create scopes and enable people.
     *
     * Criterios: PA-X-001B.
     *
     * @covers \local_crea\local\enablement\enablement_service::grant
     * @covers \local_crea\local\scope\scope_service::create
     */
    public function test_requires_enable_capability(): void {
        global $DB;
        $this->resetAfterTest();
        $f = new fixture($this->getDataGenerator());
        // Even an enabled leader cannot enable people: that is the administrator's act (D6).
        $this->setUser($f->users['leader']);
        $count = $DB->count_records('local_crea_enablement');

        foreach (
            [
            fn() => enablement_service::grant((int)$f->scopea->id, (int)$f->users['nobody']->id, 'di'),
            fn() => enablement_service::revoke((int)$f->enablements['di']->id, 'Intento.'),
            fn() => scope_service::create('Ámbito ficticio', 'FICT-X'),
            ] as $call
        ) {
            try {
                $call();
                $this->fail('Capability required');
            } catch (\required_capability_exception $e) {
                $this->assertSame(get_capability_string('local/crea:enable'), $e->a);
            }
        }
        $this->assertSame($count, $DB->count_records('local_crea_enablement'));
    }

    /**
     * Invalid input is rejected.
     *
     * Criterios: PA-X-001B.
     *
     * @covers \local_crea\local\enablement\enablement_service::grant
     */
    public function test_invalid_input(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $f = new fixture($this->getDataGenerator());

        try {
            enablement_service::grant((int)$f->scopea->id, (int)$f->users['nobody']->id, 'admin');
            $this->fail('Invalid function');
        } catch (rule_exception $e) {
            $this->assertSame('invalidfunc', $e->rule);
        }
        try {
            scope_service::create('Otro', 'FICT-PSI');
            $this->fail('Duplicate idnumber');
        } catch (rule_exception $e) {
            $this->assertSame('duplicate', $e->rule);
        }
        $this->expectException(\dml_missing_record_exception::class);
        enablement_service::grant((int)$f->scopeb->id + 1000, (int)$f->users['nobody']->id, 'di');
    }

    /**
     * Grant and revoke share one lock per person, scope and function and refuse an outer transaction,
     * where the lock would be released before the real commit (S2-12, Codex S1–S3 #2 and #3).
     *
     * Criterios: PA-X-002B.
     *
     * @covers \local_crea\local\enablement\enablement_service::grant
     * @covers \local_crea\local\enablement\enablement_service::revoke
     */
    public function test_grant_and_revoke_are_serialised(): void {
        global $CFG, $DB;
        $this->resetAfterTest();
        $this->preventResetByRollback();
        $this->setAdminUser();
        $f = new fixture($this->getDataGenerator());
        $scopeid = (int)$f->scopea->id;
        $elena = (int)$f->users['nobody']->id;
        $acts = $DB->count_records('local_crea_act');

        $transaction = $DB->start_delegated_transaction();
        try {
            enablement_service::grant($scopeid, $elena, 'ev', 'Dentro de otra transacción.');
            $this->fail('An outer transaction is refused');
        } catch (\coding_exception $e) {
            $this->assertSame($acts, $DB->count_records('local_crea_act'));
        }
        try {
            enablement_service::revoke((int)$f->enablements['di']->id, 'Dentro de otra transacción.');
            $this->fail('An outer transaction is refused');
        } catch (\coding_exception $e) {
            $this->assertSame(0, (int)$DB->get_field('local_crea_enablement', 'timerevoked', ['id' => $f->enablements['di']->id]));
        }
        $transaction->allow_commit();

        // Another request holds the key of Elena as EV in scope A: neither grant nor revoke of that key runs.
        // File locks are not re-entrant inside one process, so a held lock behaves like another request.
        $CFG->lock_factory = '\\core\\lock\\file_lock_factory';
        $lock = \core\lock\lock_config::get_lock_factory('local_crea_enablement')->get_lock("enablement_{$scopeid}_{$elena}_ev", 0);
        $this->assertNotFalse($lock);
        try {
            try {
                enablement_service::grant($scopeid, $elena, 'ev', 'Mientras otra petición escribe.');
                $this->fail('The key is busy');
            } catch (rule_exception $e) {
                $this->assertSame('busy', $e->rule);
            }
        } finally {
            $lock->release();
        }
        $id = enablement_service::grant($scopeid, $elena, 'ev', 'Habilitación (ficticia).');
        try {
            enablement_service::grant($scopeid, $elena, 'ev', 'Repetida.');
            $this->fail('Duplicate');
        } catch (rule_exception $e) {
            $this->assertSame('duplicate', $e->rule);
        }
        $this->assertSame(1, $DB->count_records('local_crea_enablement', ['scopeid' => $scopeid, 'userid' => $elena,
            'func' => 'ev']));
        enablement_service::revoke($id, 'Retiro (ficticio).');
        $this->assertNull(access_service::current_enablement($scopeid, $elena, ['ev']));
    }
}

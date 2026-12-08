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

namespace local_crea\local\scope;

use local_crea\local\access\access_service;
use local_crea\local\access\rule_exception;

/**
 * Tests for the command line administration of scopes and enablements (S22-2).
 *
 * @package    local_crea
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_crea\local\scope\scope_cli
 */
#[\PHPUnit\Framework\Attributes\CoversClass(scope_cli::class)]
final class scope_cli_test extends \advanced_testcase {
    /**
     * Base options as cli_get_params() returns them.
     *
     * @param array $set
     * @return array
     */
    private static function opts(array $set): array {
        return array_merge([
            'list' => false, 'create' => false, 'enable' => false, 'revoke' => false, 'idnumber' => '', 'name' => '',
            'description' => '', 'units' => '', 'scope' => '', 'user' => '', 'func' => '', 'reason' => '', 'until' => '',
            'enablement' => 0,
        ], $set);
    }

    /**
     * The administrator creates a scope, enables a leader, lists and revokes; each change leaves its act.
     *
     * Criterios: PA-X-001A.
     *
     * @covers \local_crea\local\scope\scope_cli::run
     */
    public function test_create_enable_list_revoke(): void {
        global $DB;
        $this->resetAfterTest();
        // Enablement changes are the outermost transaction (S2-12).
        $this->preventResetByRollback();
        $this->setAdminUser();
        $marta = $this->getDataGenerator()->create_user(['username' => 'fict_marta', 'lastname' => 'Salazar (ficticio)']);

        $out = scope_cli::run(self::opts(['create' => true, 'idnumber' => 'FICT-PSI',
            'name' => 'Facultad de Psicología (ficticia)', 'units' => 'PSI, PSI-POS']));
        $this->assertStringContainsString('FICT-PSI', $out);
        $scope = $DB->get_record('local_crea_scope', ['idnumber' => 'FICT-PSI'], '*', MUST_EXIST);
        $this->assertSame("PSI\nPSI-POS", $scope->syllabusunits);

        $out = scope_cli::run(self::opts(['enable' => true, 'scope' => 'FICT-PSI', 'user' => 'FICT_MARTA', 'func' => 'leader',
            'reason' => 'Líder de la facultad (ficticio).', 'until' => '2099-12-31']));
        $enablement = $DB->get_record('local_crea_enablement', ['userid' => $marta->id], '*', MUST_EXIST);
        $this->assertStringContainsString('fict_marta', $out);
        $this->assertSame(make_timestamp(2100, 1, 1, 0, 0, 0, 'America/Bogota'), (int)$enablement->timeend);
        $this->assertTrue(access_service::can('register', 0, (int)$scope->id, (int)$marta->id));

        $list = scope_cli::run(self::opts(['list' => true]));
        $this->assertStringContainsString('FICT-PSI', $list);
        $this->assertStringContainsString('[' . $enablement->id . '] fict_marta', $list);
        $this->assertStringContainsString('2099-12-31', $list);

        scope_cli::run(self::opts(['revoke' => true, 'enablement' => $enablement->id,
            'reason' => 'Cambio de función (ficticio).']));
        $this->assertFalse(access_service::can('register', 0, (int)$scope->id, (int)$marta->id));
        $this->assertStringNotContainsString('fict_marta', scope_cli::run(self::opts(['list' => true])));
        $this->assertSame(1, $DB->count_records('local_crea_enablement', ['userid' => $marta->id]));
        foreach (['scope_create', 'enable', 'revoke'] as $action) {
            $this->assertSame(1, $DB->count_records('local_crea_act', ['action' => $action]), $action);
        }
    }

    /**
     * Wrong or incomplete commands change nothing.
     *
     * Criterios: PA-X-001B.
     *
     * @covers \local_crea\local\scope\scope_cli::run
     */
    public function test_rejections_change_nothing(): void {
        global $DB;
        $this->resetAfterTest();
        $this->preventResetByRollback();
        $this->setAdminUser();
        $this->getDataGenerator()->create_user(['username' => 'fict_laura']);
        scope_cli::run(self::opts(['create' => true, 'idnumber' => 'FICT-PSI', 'name' => 'Facultad (ficticia)']));
        $acts = $DB->count_records('local_crea_act');

        $cases = [
            'two commands' => [['list' => true, 'create' => true], 'cli_scopes_onecommand'],
            'no command' => [[], 'cli_scopes_onecommand'],
            'create without name' => [['create' => true, 'idnumber' => 'FICT-X'], 'cli_scopes_missing'],
            'duplicate scope' => [['create' => true, 'idnumber' => 'FICT-PSI', 'name' => 'Otra (ficticia)'], 'rule_duplicate'],
            'unknown scope' => [['enable' => true, 'scope' => 'FICT-NO', 'user' => 'fict_laura', 'func' => 'di'],
                'cli_scopes_noscope'],
            'unknown user' => [['enable' => true, 'scope' => 'FICT-PSI', 'user' => 'nadie', 'func' => 'di'], 'cli_scopes_nouser'],
            'invalid function' => [['enable' => true, 'scope' => 'FICT-PSI', 'user' => 'fict_laura', 'func' => 'admin'],
                'rule_invalidfunc'],
            'past date' => [['enable' => true, 'scope' => 'FICT-PSI', 'user' => 'fict_laura', 'func' => 'di',
                'until' => '2020-01-01'], 'cli_scopes_baddate'],
            'bad date' => [['enable' => true, 'scope' => 'FICT-PSI', 'user' => 'fict_laura', 'func' => 'di',
                'until' => '2099-02-30'], 'cli_scopes_baddate'],
            'revoke without id' => [['revoke' => true, 'reason' => 'x'], 'cli_scopes_missing'],
            'revoke unknown id' => [['revoke' => true, 'enablement' => 999999, 'reason' => 'x'], 'cli_scopes_noenablement'],
            'idnumber with spaces' => [['create' => true, 'idnumber' => 'FICT PSI', 'name' => 'Otra (ficticia)'],
                'cli_scopes_badidnumber'],
        ];
        foreach ($cases as $label => [$set, $code]) {
            try {
                scope_cli::run(self::opts($set));
                $this->fail($label);
            } catch (\moodle_exception $e) {
                $this->assertSame($code, $e->errorcode, $label);
            }
        }
        scope_cli::run(self::opts(['enable' => true, 'scope' => 'FICT-PSI', 'user' => 'fict_laura', 'func' => 'di']));
        $id = (int)$DB->get_field('local_crea_enablement', 'id', ['func' => 'di'], MUST_EXIST);
        try {
            scope_cli::run(self::opts(['revoke' => true, 'enablement' => $id, 'reason' => ' ']));
            $this->fail('revoke without reason');
        } catch (rule_exception $e) {
            $this->assertSame('reasonrequired', $e->rule);
        }
        $this->assertSame($acts + 1, $DB->count_records('local_crea_act'));
    }

    /**
     * Without local/crea:enable nobody lists, creates or enables (D6).
     *
     * Criterios: PA-X-001B.
     *
     * @covers \local_crea\local\scope\scope_cli::run
     */
    public function test_requires_enable_capability(): void {
        global $DB;
        $this->resetAfterTest();
        $this->preventResetByRollback();
        $this->setAdminUser();
        $laura = $this->getDataGenerator()->create_user(['username' => 'fict_laura']);
        scope_cli::run(self::opts(['create' => true, 'idnumber' => 'FICT-PSI', 'name' => 'Facultad (ficticia)']));
        scope_cli::run(self::opts(['enable' => true, 'scope' => 'FICT-PSI', 'user' => 'fict_laura', 'func' => 'di']));
        $id = (int)$DB->get_field('local_crea_enablement', 'id', ['userid' => $laura->id], MUST_EXIST);
        $acts = $DB->count_records('local_crea_act');

        $this->setUser($this->getDataGenerator()->create_user());
        $sets = [
            ['list' => true],
            ['create' => true, 'idnumber' => 'FICT-OTRA', 'name' => 'Otra (ficticia)'],
            ['enable' => true, 'scope' => 'FICT-PSI', 'user' => 'fict_laura', 'func' => 'expert'],
            ['revoke' => true, 'enablement' => $id, 'reason' => 'Sin capacidad (ficticio).'],
        ];
        foreach ($sets as $set) {
            try {
                scope_cli::run(self::opts($set));
                $this->fail('without capability');
            } catch (\required_capability_exception $e) {
                $this->assertSame('nopermissions', $e->errorcode);
            }
        }
        $this->assertSame(1, $DB->count_records('local_crea_scope'));
        $this->assertSame(1, $DB->count_records('local_crea_enablement', ['timerevoked' => 0]));
        $this->assertSame($acts, $DB->count_records('local_crea_act'));
    }
}

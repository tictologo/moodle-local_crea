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

/**
 * Contract test against the installed local_syllabus (contract 1.3.0, T1 «Adaptador de Syllabus»).
 *
 * Criterios: PA-X-001B.
 *
 * @package    local_crea
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_crea\local\syllabus\gateway_syllabus
 */
#[\PHPUnit\Framework\Attributes\CoversClass(gateway_syllabus::class)]
final class gateway_syllabus_test extends \advanced_testcase {
    /**
     * The container gives the real gateway, the installed Syllabus serves 1.3.0 and its hooks exist.
     *
     * Criterios: PA-X-001B.
     *
     * @covers \local_crea\local\syllabus\gateway_syllabus::compatible
     * @covers \local_crea\local\syllabus\gateway_syllabus::page_size
     */
    public function test_contract_is_served(): void {
        $gateway = sync_service::gateway();
        $this->assertInstanceOf(gateway_syllabus::class, $gateway);
        $this->assertTrue($gateway->compatible());
        $this->assertSame(\local_syllabus\api\request::MAX_ADMITTED, $gateway->page_size());
        $this->assertTrue(\local_syllabus\api\version::is_compatible(gateway::CONTRACT));
        $this->assertTrue(class_exists(\local_syllabus\hook\project_status_requested::class));
        $this->assertTrue(class_exists(\local_syllabus\hook\project_access_requested::class));
        $this->assertTrue(class_exists(\local_syllabus\event\request_admitted::class));
    }

    /**
     * Syllabus serves the admissions only to an active service user with readadmitted, and never
     * to a nologin account (contract 1.3.0 §5.4).
     *
     * Criterios: PA-X-001B.
     *
     * @covers \local_crea\local\syllabus\gateway_syllabus::admissions
     * @covers \local_crea\local\syllabus\gateway_syllabus::admitted
     */
    public function test_service_user_against_syllabus(): void {
        global $DB;
        $this->resetAfterTest();

        $user = $this->getDataGenerator()->create_user(['username' => 'crea_servicio']);
        $gateway = new gateway_syllabus();
        foreach ([fn() => $gateway->admissions(0, (int)$user->id), fn() => $gateway->admitted(0, 0, (int)$user->id)] as $call) {
            try {
                $call();
                $this->fail('Without readadmitted Syllabus must deny');
            } catch (\local_syllabus\local\access\access_denied_exception $e) {
                $this->assertInstanceOf(\moodle_exception::class, $e);
            }
        }

        $roleid = $this->getDataGenerator()->create_role(['shortname' => 'creasync']);
        $context = \context_system::instance();
        assign_capability('local/syllabus:readadmitted', CAP_ALLOW, $roleid, $context->id);
        assign_capability('local/crea:syncsyllabus', CAP_ALLOW, $roleid, $context->id);
        role_assign($roleid, $user->id, $context->id);
        accesslib_clear_all_caches_for_unit_testing();
        $this->assertSame([], $gateway->admissions(0, (int)$user->id));
        $this->assertSame([], $gateway->admitted(0, 0, (int)$user->id));

        // The same synchronisation through CREA works with the configured account.
        set_config(sync_service::SERVICEUSER, 'crea_servicio', 'local_crea');
        $this->assertSame('ok', sync_service::run()['status']);

        // Syllabus refuses nologin accounts; CREA refuses them before calling.
        $DB->set_field('user', 'auth', 'nologin', ['id' => $user->id]);
        $this->assertSame('noserviceuser', sync_service::run()['status']);
    }
}

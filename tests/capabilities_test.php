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

namespace local_crea;

/**
 * Tests for the capability definitions of local_crea (decisions D5, D6 and T1).
 *
 * Criterios: RF-X-001 (base de permisos; la matriz por acto llega en S2).
 *
 * @package    local_crea
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @coversNothing
 */
#[\PHPUnit\Framework\Attributes\CoversNothing]
final class capabilities_test extends \advanced_testcase {
    /**
     * The plugin defines exactly the four system capabilities fixed in T1.
     *
     * @coversNothing
     */
    public function test_capabilities_are_installed(): void {
        global $DB;

        $expected = [
            'local/crea:configure',
            'local/crea:enable',
            'local/crea:syncsyllabus',
            'local/crea:view',
        ];
        $installed = $DB->get_fieldset_select('capabilities', 'name', 'component = ?', ['local_crea']);
        sort($installed);

        $this->assertSame($expected, $installed);
        foreach ($expected as $capname) {
            $this->assertSame(CONTEXT_SYSTEM, (int)get_capability_info($capname)->contextlevel);
        }
    }

    /**
     * A site administrator does not gain CREA authority through doanything.
     *
     * @coversNothing
     */
    public function test_admin_has_no_sync_authority_without_assignment(): void {
        $this->resetAfterTest();
        $this->setAdminUser();

        $context = \context_system::instance();
        $this->assertTrue(has_capability('local/crea:syncsyllabus', $context));
        $this->assertFalse(has_capability('local/crea:syncsyllabus', $context, null, false));
    }

    /**
     * An authenticated user can enter CREA but cannot enable people or configure it.
     *
     * @coversNothing
     */
    public function test_authenticated_user_can_only_view(): void {
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);

        $context = \context_system::instance();
        $this->assertTrue(has_capability('local/crea:view', $context));
        $this->assertFalse(has_capability('local/crea:enable', $context));
        $this->assertFalse(has_capability('local/crea:configure', $context));
        $this->assertFalse(has_capability('local/crea:syncsyllabus', $context));
    }

    /**
     * Without local/crea:view the entry check rejects the user.
     *
     * @coversNothing
     */
    public function test_user_without_view_is_rejected(): void {
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $context = \context_system::instance();
        $roleid = (int)get_config('core', 'defaultuserroleid');
        assign_capability('local/crea:view', CAP_PROHIBIT, $roleid, $context->id, true);
        $this->setUser($user);

        $this->expectException(\required_capability_exception::class);
        require_capability('local/crea:view', $context);
    }
}

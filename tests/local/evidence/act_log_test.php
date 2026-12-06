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

namespace local_crea\local\evidence;

/**
 * Insert-only act log and canonical JSON fingerprints (RN-007, RN-010, T1 «Tabla de actos»).
 *
 * Criterios: PA-X-001A (evidencia de persona, función, objeto y versión de cada actuación).
 *
 * @package    local_crea
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_crea\local\evidence\act_log
 */
#[\PHPUnit\Framework\Attributes\CoversClass(act_log::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(canonical_json::class)]
final class act_log_test extends \advanced_testcase {
    /**
     * Canonical JSON does not depend on key order and keeps unicode readable.
     *
     * Criterios: PA-X-001A.
     *
     * @covers \local_crea\local\evidence\canonical_json::encode
     */
    public function test_canonical_json(): void {
        $a = ['b' => 1, 'a' => ['y' => 'Méndez', 'x' => [3, 1]], 'c' => null];
        $b = ['c' => null, 'a' => ['x' => [3, 1], 'y' => 'Méndez'], 'b' => 1];
        $this->assertSame('{"a":{"x":[3,1],"y":"Méndez"},"b":1,"c":null}', canonical_json::encode($a));
        $this->assertSame(canonical_json::sha256($a), canonical_json::sha256($b));
        // An empty list stays a list and differs from an empty object.
        $this->assertSame('{"a":[]}', canonical_json::encode(['a' => []]));
        $this->assertSame('[]', canonical_json::encode([]));
        $this->assertSame('{"a":{}}', canonical_json::encode(['a' => new \stdClass()]));
    }

    /**
     * A recorded act survives a database read with the same fingerprint, and any change is detected.
     *
     * Criterios: PA-X-001A.
     *
     * @covers \local_crea\local\evidence\act_log::record
     * @covers \local_crea\local\evidence\act_log::verify
     */
    public function test_record_and_verify(): void {
        global $DB;
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();

        $id = act_log::record([
            'objecttype' => 'assignment',
            'objectid' => 7,
            'objectversion' => 2,
            'action' => 'assign',
            'func' => 'leader',
            'userid' => $user->id,
            'reason' => 'Motivo ficticio.',
            'payload' => ['after' => ['userid' => 9, 'func' => 'di']],
        ]);
        $act = $DB->get_record('local_crea_act', ['id' => $id]);
        $this->assertSame(64, strlen($act->sha256));
        $this->assertTrue(act_log::verify($act));
        $this->assertNull($act->projectid);

        $act->reason = 'Motivo alterado.';
        $this->assertFalse(act_log::verify($act));
    }

    /**
     * An act without its essential fields is a programming error.
     *
     * Criterios: PA-X-001A.
     *
     * @covers \local_crea\local\evidence\act_log::record
     */
    public function test_required_fields(): void {
        $this->resetAfterTest();
        $this->expectException(\coding_exception::class);
        act_log::record(['objecttype' => 'project', 'action' => 'assign', 'userid' => 2]);
    }
}

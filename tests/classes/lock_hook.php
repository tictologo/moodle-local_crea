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

namespace local_crea\tests;

/**
 * Lock factory for tests: runs a callback just before a lock is granted, to reproduce what changes
 * while an actor waits for it (authority revoked, enablement ended...).
 *
 * Install with $CFG->lock_factory = '\local_crea\tests\lock_hook' and set {@see self::$before}.
 *
 * @package    local_crea
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class lock_hook extends \core\lock\file_lock_factory {
    /** @var callable|null Runs once, before the next lock is granted; receives the resource. */
    public static $before = null;

    /**
     * Run the pending callback, then grant the lock as the file factory does.
     *
     * @param string $resource
     * @param int $timeout
     * @param int $maxlifetime
     * @return \core\lock\lock|false
     */
    public function get_lock($resource, $timeout, $maxlifetime = 86400) {
        if (self::$before !== null) {
            $callback = self::$before;
            self::$before = null;
            $callback($resource);
        }
        return parent::get_lock($resource, $timeout, $maxlifetime);
    }
}

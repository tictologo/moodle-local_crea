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

/**
 * Minimal stand-in for advanced_testcase::setUser() so that the fixtures of the tests can build the fictitious
 * expediente of the upgrade test from the command line, where PHPUnit is not loaded (S21).
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

if (!class_exists('advanced_testcase', false)) {
    // phpcs:disable
    /**
     * Command line stand-in: only the static setUser() that the fixtures call.
     */
    class advanced_testcase {
        /**
         * Act as a user.
         *
         * @param \stdClass $user
         */
        public static function setUser($user = null): void {
            \core\session\manager::set_user($user);
        }
    }
    // phpcs:enable
}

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
 * Observers of the events of Syllabus (T1 «Llamadas y dónde se usan»).
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class observer {
    /**
     * An item was admitted: synchronise soon, without waiting for the scheduled task. The event
     * carries no authority; the task reads the admission again through the API.
     *
     * @param \local_syllabus\event\request_admitted $event
     */
    public static function request_admitted(\local_syllabus\event\request_admitted $event): void {
        \core\task\manager::queue_adhoc_task(new \local_crea\task\sync_admissions_now(), true);
    }
}

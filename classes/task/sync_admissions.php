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

namespace local_crea\task;

use local_crea\local\syllabus\sync_service;

/**
 * Brings the items admitted in Syllabus into CREA every 15 minutes (D1, T1).
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class sync_admissions extends \core\task\scheduled_task {
    /**
     * Name of the task.
     *
     * @return string
     */
    public function get_name() {
        return get_string('task_sync_admissions', 'local_crea');
    }

    /**
     * Run it.
     */
    public function execute() {
        self::report(sync_service::run());
    }

    /**
     * Write the result to the task log, and fail when the configuration or Syllabus prevents the work.
     *
     * @param array $result Result of sync_service.
     */
    public static function report(array $result): void {
        $message = get_string('sync_result_' . $result['status'], 'local_crea', (object)$result);
        mtrace($message);
        // A broken configuration must show as a failed task; not configured yet and busy are not failures.
        $unconfigured = $result['status'] === 'noserviceuser'
            && trim((string)get_config('local_crea', sync_service::SERVICEUSER)) === '';
        if (!in_array($result['status'], ['ok', 'busy'], true) && !$unconfigured) {
            throw new \moodle_exception('sync_failed', 'local_crea', '', $message);
        }
    }
}

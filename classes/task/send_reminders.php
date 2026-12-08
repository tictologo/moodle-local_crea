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

use local_crea\local\inbox\notice_service;

/**
 * Hourly reminders and escalation in working days of America/Bogota (RF-C07-003, RN-022, T1).
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class send_reminders extends \core\task\scheduled_task {
    /**
     * Name of the task.
     *
     * @return string
     */
    public function get_name() {
        return get_string('task_send_reminders', 'local_crea');
    }

    /**
     * Run it: first the notices left queued, then the step of today of each open item.
     */
    public function execute() {
        $sent = 0;
        try {
            $sent += notice_service::flush();
        } finally {
            // The reminders of today go even when a queued notice failed (S19-10).
            $sent += notice_service::reminders();
        }
        mtrace(get_string('task_sent', 'local_crea', $sent));
    }
}

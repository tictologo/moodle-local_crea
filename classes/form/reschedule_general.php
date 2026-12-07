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

namespace local_crea\form;

use local_crea\local\access\access_service;
use local_crea\local\schedule\schedule_service;

/**
 * «Reprogramar compromiso» of the designated supervisor (P2 repro_form, RF-C01-007, D5).
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class reschedule_general extends schedule_form {
    /**
     * Only the designated supervisor of an active project with an agreed commitment.
     */
    protected function check_access_for_dynamic_submission(): void {
        access_service::authorize('authorize_general_date', $this->projectid());
    }

    /**
     * Fields of P2.
     */
    protected function definition() {
        $this->add_hidden();
        $this->add_date('schedule_newgeneral');
        $this->add_reason('schedule_reasonimpact', 'schedule_calendarnote');
    }

    /**
     * Apply the new date.
     *
     * @return array
     */
    public function process_dynamic_submission() {
        $data = $this->get_data();
        schedule_service::reschedule_general(
            (int)$data->projectid,
            (int)$data->revision,
            (int)$data->date,
            (string)$data->reason,
            !empty($data->keepnonworking)
        );
        return ['message' => get_string('schedule_rescheduled', 'local_crea')];
    }
}

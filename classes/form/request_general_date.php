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
 * «Solicitar cambio del compromiso general» of the DI (P1, RF-C01-007, PA-C01-007B): the request goes
 * to the designated supervisor and the current date stays.
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class request_general_date extends schedule_form {
    /**
     * Only the assigned DI.
     */
    protected function check_access_for_dynamic_submission(): void {
        access_service::authorize('request_general_date', $this->projectid());
    }

    /**
     * Fields of P1 and P2 (request_form).
     */
    protected function definition() {
        $mform = $this->_form;
        $this->add_hidden();
        $mform->addElement('static', 'intro', '', \html_writer::div(
            get_string('schedule_requestintro', 'local_crea'),
            'small text-muted'
        ));
        $this->add_date('schedule_proposeddate');
        $this->add_reason('schedule_reason', 'schedule_requesthelp');
        $mform->addElement('textarea', 'proposal', get_string('schedule_proposal', 'local_crea'), ['rows' => 2]);
        $mform->setType('proposal', PARAM_TEXT);
    }

    /**
     * Record the request.
     *
     * @return array
     */
    public function process_dynamic_submission() {
        $data = $this->get_data();
        schedule_service::request_general(
            (int)$data->projectid,
            (int)$data->revision,
            (int)$data->date,
            (string)$data->reason,
            (string)($data->proposal ?? ''),
            !empty($data->keepnonworking)
        );
        return ['message' => get_string('schedule_requested', 'local_crea')];
    }
}

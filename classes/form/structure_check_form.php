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

use local_crea\local\structure\structure_service as st;

/**
 * «Registrar comprobación de asociaciones» (P6 struct_check, RF-C03-009): the DI records the later inventory, the
 * associations verified and the discrepancies solved. It closes the general impediment; it is not an approved
 * design, nor a built course, nor the final validation (the check against the real course belongs to C05).
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class structure_check_form extends structure_modal_form {
    /** @var string */
    protected const STATE = 'applied';

    /**
     * Form definition.
     */
    protected function definition() {
        $mform = $this->_form;
        $this->add_hidden();
        $mform->addElement('textarea', 'record', get_string('struct_f_check', 'local_crea'), ['rows' => 3]);
        $mform->setType('record', PARAM_TEXT);
        $mform->addElement('advcheckbox', 'confirm', '', get_string('struct_f_check_confirm', 'local_crea'));
        $this->note('struct_f_check_note');
    }

    /**
     * Current data.
     */
    public function set_data_for_dynamic_submission(): void {
        $this->set_data($this->hidden_data() + ['confirm' => 0]);
    }

    /**
     * Validation: the record and its confirmation.
     *
     * @param array $data
     * @param array $files
     * @return array
     */
    public function validation($data, $files): array {
        $errors = parent::validation($data, $files);
        self::required($data, 'record', $errors);
        if (empty($data['confirm'])) {
            $errors['confirm'] = get_string('struct_f_check_confirm_req', 'local_crea');
        }
        return $errors;
    }

    /**
     * Record the check.
     *
     * @return array
     */
    public function process_dynamic_submission() {
        $data = $this->get_data();
        $request = st::check((int)$data->projectid, (int)$data->revision, (int)$data->request, (string)$data->record);
        return $this->back(get_string('struct_done_checked', 'local_crea', st::code($request)));
    }
}

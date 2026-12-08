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
 * «Aplicar estructura autorizada» (P6 struct_apply, RF-C03-009, PA-C03-009A): the DI applies only the current
 * authorised proposal, with a record of the application and of the treatment of the retired content. The previous
 * structure stays whole; Moodle is not changed (RN-025).
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class structure_apply_form extends structure_modal_form {
    /** @var string */
    protected const STATE = 'authorized';

    /**
     * Form definition.
     */
    protected function definition() {
        $mform = $this->_form;
        $this->add_hidden();
        $request = $this->request();
        if (!$request) {
            return;
        }
        $mform->addElement('html', \html_writer::tag('p', s(get_string(
            'struct_apply_intro',
            'local_crea',
            st::version($this->projectid())
        ))));
        $this->add_request($request, false);
        $mform->addElement('textarea', 'record', get_string('struct_f_record', 'local_crea'), ['rows' => 2]);
        $mform->setType('record', PARAM_TEXT);
    }

    /**
     * Current data.
     */
    public function set_data_for_dynamic_submission(): void {
        $this->set_data($this->hidden_data());
    }

    /**
     * Validation: a record.
     *
     * @param array $data
     * @param array $files
     * @return array
     */
    public function validation($data, $files): array {
        $errors = parent::validation($data, $files);
        self::required($data, 'record', $errors);
        return $errors;
    }

    /**
     * Apply.
     *
     * @return array
     */
    public function process_dynamic_submission() {
        $data = $this->get_data();
        $request = st::apply((int)$data->projectid, (int)$data->revision, (int)$data->request, (string)$data->record);
        if ($request->status === 'reformulate') {
            return $this->back(get_string('struct_done_lapsed', 'local_crea', st::code($request)));
        }
        return $this->back(get_string('struct_done_applied', 'local_crea', (object)['id' => st::code($request),
            'v' => st::version((int)$data->projectid)]));
    }
}

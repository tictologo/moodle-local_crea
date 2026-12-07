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

use local_crea\local\design\transversal_service;

/**
 * «Orientaciones generales» of the tutoring guide (P5 text_form, RF-C03-006): its only own text. The
 * orientation of each activity is edited in its origin (PA-C03-006B).
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class guide_form extends transversal_modal_form {
    /**
     * Space of the form.
     *
     * @return string
     */
    protected function space(): string {
        return 'guide';
    }

    /**
     * Form definition.
     */
    protected function definition() {
        $mform = $this->_form;
        $this->add_hidden();
        $mform->addElement('textarea', 'orientation', get_string('guide_orientation', 'local_crea'), ['rows' => 6]);
        $mform->setType('orientation', PARAM_TEXT);
        $mform->addRule('orientation', null, 'required', null, 'client');
        $this->note('guide_orientation_help');
    }

    /**
     * Current data.
     */
    public function set_data_for_dynamic_submission(): void {
        $this->set_data($this->hidden_data() + ['orientation' => transversal_service::orientation($this->projectid())]);
    }

    /**
     * Validation.
     *
     * @param array $data
     * @param array $files
     * @return array
     */
    public function validation($data, $files): array {
        $errors = parent::validation($data, $files);
        if (!isset($errors['stale']) && trim((string)($data['orientation'] ?? '')) === '') {
            $errors['orientation'] = get_string('rule_guiderequired', 'local_crea');
        }
        return $errors;
    }

    /**
     * Save.
     *
     * @return array
     */
    public function process_dynamic_submission() {
        $data = $this->get_data();
        transversal_service::save_orientation((int)$data->projectid, (int)$data->revision, (string)$data->orientation);
        return $this->back_to_space('guide_saved', 'local-crea-missing');
    }
}

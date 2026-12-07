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
use local_crea\local\curricular\curricular_service as cur;

/**
 * «Informar que el paquete no corresponde» (P3 reason_form, S10-6): what does not correspond, sent
 * to the leader of the scope, who reviews the link between the initiative and the admitted item.
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class curricular_nomatch_form extends source_modal_form {
    /**
     * Only the assigned DI of an active project (RN-002, RN-008).
     */
    protected function check_access_for_dynamic_submission(): void {
        access_service::authorize('adopt_source', $this->projectid());
    }

    /**
     * Form definition.
     */
    protected function definition() {
        $mform = $this->_form;
        $this->add_hidden();
        $mform->addElement('static', 'intro', '', get_string('cur_nomatch_intro', 'local_crea'));
        $mform->addElement('textarea', 'reason', get_string('cur_nomatch_what', 'local_crea'), ['rows' => 3,
            'placeholder' => get_string('cur_nomatch_placeholder', 'local_crea')]);
        $mform->setType('reason', PARAM_TEXT);
        $mform->addRule('reason', null, 'required', null, 'client');
        $this->note('cur_nomatch_after');
    }

    /**
     * Current data.
     */
    public function set_data_for_dynamic_submission(): void {
        $this->set_data($this->hidden_data());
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
        if (isset($errors['stale'])) {
            return $errors;
        }
        if (trim((string)($data['reason'] ?? '')) === '') {
            $errors['reason'] = get_string('cur_nomatch_required', 'local_crea');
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
        cur::report_mismatch((int)$data->projectid, (int)$data->revision, (string)$data->reason);
        return $this->done('cur_nomatch_sent');
    }
}

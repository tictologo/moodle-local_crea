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
 * «Revisar impacto y decidir» (P6 struct_decide, RF-C03-009, D5): the designated supervisor authorises or rejects the
 * pending proposal with a reason and conditions. On a design that changed after the proposal nothing is authorised:
 * the proposal requires reformulation (RN-023, PA-C03-009B). Rescheduling dates is a separate act (P2).
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class structure_decide_form extends structure_modal_form {
    /** @var string Only the designated supervisor (D5). */
    protected const ACTION = 'authorize_structure';

    /** @var string */
    protected const STATE = 'pending';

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
        $this->add_request($request, true);
        $mform->addElement('select', 'decision', get_string('struct_f_decision', 'local_crea'), [
            'authorize' => get_string('struct_f_authorize', 'local_crea'),
            'reject' => get_string('struct_f_reject', 'local_crea'),
        ]);
        $mform->addElement('textarea', 'reason', get_string('struct_f_conditions', 'local_crea'), ['rows' => 2]);
        $mform->setType('reason', PARAM_TEXT);
        $this->note('struct_f_conditions_note');
    }

    /**
     * Current data.
     */
    public function set_data_for_dynamic_submission(): void {
        $this->set_data($this->hidden_data() + ['decision' => 'authorize']);
    }

    /**
     * Validation: a reason.
     *
     * @param array $data
     * @param array $files
     * @return array
     */
    public function validation($data, $files): array {
        $errors = parent::validation($data, $files);
        self::required($data, 'reason', $errors);
        return $errors;
    }

    /**
     * Decide.
     *
     * @return array
     */
    public function process_dynamic_submission() {
        $data = $this->get_data();
        $request = st::decide(
            (int)$data->projectid,
            (int)$data->revision,
            (int)$data->request,
            $data->decision === 'authorize',
            (string)$data->reason
        );
        $key = ['authorized' => 'struct_done_authorized', 'rejected' => 'struct_done_rejected',
            'reformulate' => 'struct_done_reformulate'][$request->status];
        return $this->back(get_string($key, 'local_crea', st::code($request)));
    }
}

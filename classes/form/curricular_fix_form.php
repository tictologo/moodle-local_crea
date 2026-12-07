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
 * «Corregir transcripción» (P3 transcription_fix, RF-C02-003): the corrected text as the approved
 * document says it, with the reason. The correction is a new version; the previous one is kept.
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class curricular_fix_form extends source_modal_form {
    /**
     * Only the assigned DI of an active project (RN-002, RN-008).
     */
    protected function check_access_for_dynamic_submission(): void {
        access_service::authorize('adopt_source', $this->projectid());
    }

    /**
     * Field to correct.
     *
     * @return string
     */
    private function field(): string {
        $field = (string)$this->optional_param('field', '', PARAM_ALPHA);
        return isset(cur::FIELDS[$field]) ? $field : '';
    }

    /**
     * Form definition.
     */
    protected function definition() {
        $mform = $this->_form;
        $this->add_hidden();
        $mform->addElement('hidden', 'field');
        $mform->setType('field', PARAM_ALPHA);
        $field = $this->field();
        $adopted = cur::adopted($this->projectid());
        if ($field === '' || !$adopted) {
            $this->alert('danger', get_string('rule_fieldnotcorrectable', 'local_crea'));
            return;
        }
        $current = cur::fields($adopted)[$field]['value'];
        $this->row('cur_fix_field', get_string('cur_field_' . $field, 'local_crea'));
        $mform->addElement(
            'static',
            'before',
            get_string('cur_fix_before', 'local_crea'),
            \html_writer::div(nl2br(s($current)), 'local-crea-comp')
        );
        $mform->addElement('textarea', 'value', get_string('cur_fix_after', 'local_crea'), ['rows' => 3]);
        $mform->setType('value', PARAM_TEXT);
        $mform->addRule('value', null, 'required', null, 'client');
        $mform->addElement('text', 'reason', get_string('cur_reason', 'local_crea'), ['size' => 60]);
        $mform->setType('reason', PARAM_TEXT);
        $mform->addRule('reason', null, 'required', null, 'client');
        $this->note('cur_fix_note');
    }

    /**
     * Current data: the text as it is registered now.
     */
    public function set_data_for_dynamic_submission(): void {
        $adopted = cur::adopted($this->projectid());
        $field = $this->field();
        $this->set_data($this->hidden_data() + ['field' => $field,
            'value' => $adopted && $field !== '' ? cur::fields($adopted)[$field]['value'] : '']);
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
        $adopted = cur::adopted($this->projectid());
        if (trim((string)($data['reason'] ?? '')) === '') {
            $errors['reason'] = get_string('rule_correctionincomplete', 'local_crea');
        }
        if (trim((string)($data['value'] ?? '')) === '') {
            $errors['value'] = get_string('rule_correctionincomplete', 'local_crea');
        } else if (
            $adopted && $this->field() !== ''
                && trim((string)$data['value']) === cur::fields($adopted)[$this->field()]['value']
        ) {
            $errors['value'] = get_string('cur_fix_same', 'local_crea');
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
        cur::correct_transcription(
            (int)$data->projectid,
            (int)$data->revision,
            $this->field(),
            (string)$data->value,
            (string)$data->reason
        );
        return $this->done('cur_fixed');
    }
}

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
 * «Actualizar la fuente curricular» (P3 update_choice, RF-C02-003): the assigned DI says what happened,
 * a transcription error or a new institutional document, and goes on to the form of that path. For an
 * error, the field to correct is chosen here (S10-4).
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class curricular_update_form extends source_modal_form {
    /**
     * Only the assigned DI of an active project (RN-002, RN-008).
     */
    protected function check_access_for_dynamic_submission(): void {
        access_service::authorize('adopt_source', $this->projectid());
    }

    /**
     * Transcribed fields of the adopted record that can be corrected.
     *
     * @return string[] key => label
     */
    private function correctable(): array {
        $adopted = cur::adopted($this->projectid());
        $fields = [];
        foreach (cur::fields($adopted) as $key => $field) {
            if ($adopted && !$field['absent'] && $field['value'] !== '') {
                $fields[$key] = get_string('cur_field_' . $key, 'local_crea');
            }
        }
        return $fields;
    }

    /**
     * Form definition.
     */
    protected function definition() {
        $mform = $this->_form;
        $this->add_hidden();
        $mform->addElement('static', 'what', '', get_string('cur_upd_what', 'local_crea'));
        foreach (['fix', 'newdoc'] as $kind) {
            $mform->addElement('radio', 'kind', '', \html_writer::tag('b', get_string('cur_upd_' . $kind, 'local_crea'))
                . \html_writer::span(get_string('cur_upd_' . $kind . '_help', 'local_crea'), 'd-block small text-muted'), $kind);
        }
        $mform->setType('kind', PARAM_ALPHA);
        $mform->addElement('select', 'field', get_string('cur_fix_field', 'local_crea'), $this->correctable());
        $mform->setType('field', PARAM_ALPHA);
        $mform->hideIf('field', 'kind', 'neq', 'fix');
    }

    /**
     * Current data.
     */
    public function set_data_for_dynamic_submission(): void {
        $this->set_data($this->hidden_data() + ['kind' => 'fix']);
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
        if (($data['kind'] ?? '') === 'fix' && !isset($this->correctable()[$data['field'] ?? ''])) {
            $errors['field'] = get_string('rule_fieldnotcorrectable', 'local_crea');
        }
        return $errors;
    }

    /**
     * Go on to the chosen path: nothing is written here.
     *
     * @return array
     */
    public function process_dynamic_submission() {
        $data = $this->get_data();
        return ['next' => $data->kind === 'newdoc' ? 'newdoc' : 'fix', 'field' => (string)($data->field ?? '')];
    }
}

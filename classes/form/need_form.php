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
 * «Incorporar recurso general» (P5 res_form, RF-C03-006): a need of the whole course, never of a module.
 * It stays projected; the full characterisation and the authorisation are C04.
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class need_form extends transversal_modal_form {
    /**
     * Space of the form.
     *
     * @return string
     */
    protected function space(): string {
        return 'gen';
    }

    /**
     * Options of a list: value => label.
     *
     * @param string[] $values
     * @param string $prefix Language key prefix.
     * @return string[]
     */
    private static function options(array $values, string $prefix): array {
        $out = [];
        foreach ($values as $value) {
            $out[$value] = get_string($prefix . $value, 'local_crea');
        }
        return $out;
    }

    /**
     * Form definition.
     */
    protected function definition() {
        $mform = $this->_form;
        $this->add_hidden();
        $mform->addElement('text', 'title', get_string('res_name', 'local_crea'), ['maxlength' => 255]);
        $mform->setType('title', PARAM_TEXT);
        $mform->addRule('title', null, 'required', null, 'client');
        $mform->addElement(
            'select',
            'typology',
            get_string('res_typology', 'local_crea'),
            self::options(transversal_service::TYPOLOGIES, 'res_type_')
        );
        $mform->addElement(
            'select',
            'origin',
            get_string('res_origin', 'local_crea'),
            self::options(transversal_service::ORIGINS, 'res_origin_')
        );
        $mform->addElement('textarea', 'intention', get_string('res_purpose', 'local_crea'), ['rows' => 2]);
        $mform->setType('intention', PARAM_TEXT);
        $mform->addRule('intention', null, 'required', null, 'client');
        $mform->addElement(
            'select',
            'placement',
            get_string('res_use', 'local_crea'),
            self::options(transversal_service::PLACEMENTS, 'res_use_')
        );
        $mform->addElement('static', 'placementhelp', '', \html_writer::span(
            get_string('res_use_help', 'local_crea'),
            'small text-muted'
        ));
        $this->note('res_form_note');
    }

    /**
     * Current data: a new resource.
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
        foreach (['title', 'intention'] as $field) {
            if (trim((string)($data[$field] ?? '')) === '') {
                $errors[$field] = get_string('rule_resourcerequired', 'local_crea');
            }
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
        $need = transversal_service::add_resource((int)$data->projectid, (int)$data->revision, (array)$data);
        return $this->back_to_space('res_saved', 'local-crea-r-' . $need->uuid, s($need->title));
    }
}

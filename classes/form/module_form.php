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

use local_crea\local\design\activity_service;
use local_crea\local\design\module_service;

/**
 * «Fijar dedicación y tipología» of a module (D2, RN-015): the proposal of the curricular source is a
 * starting point and the DI fixes it explicitly; nothing is split evenly.
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class module_form extends design_modal_form {
    /**
     * Form definition.
     */
    protected function definition() {
        $mform = $this->_form;
        $this->add_hidden();
        $module = $this->module();
        if (!$module) {
            $this->alert('danger', get_string('rule_designnotfound', 'local_crea'));
            return;
        }
        $options = [];
        foreach (module_service::TYPOLOGIES as $typology) {
            $options[$typology] = get_string('typology_' . $typology, 'local_crea');
        }
        $mform->addElement('select', 'typology', get_string('design_typology', 'local_crea'), $options);
        $mform->addElement('float', 'hours', get_string('design_modhours', 'local_crea'));
        $mform->addRule('hours', null, 'required', null, 'client');
        $mform->addHelpButton('hours', 'design_modhours', 'local_crea');
        $this->note('design_module_note');
    }

    /**
     * Current data: what the module has now (the proposal while the DI has not fixed it).
     */
    public function set_data_for_dynamic_submission(): void {
        $module = $this->module();
        $this->set_data($this->hidden_data() + [
            'typology' => $module['typology'] ?? 'foundation',
            'hours' => $module && $module['hours'] !== null ? $module['hours'] / 100 : '',
        ]);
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
        if ($error = self::hours_error($data['hours'] ?? null)) {
            $errors['hours'] = $error;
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
        activity_service::fix_module(
            (int)$data->projectid,
            (int)$data->revision,
            $this->moduleuuid(),
            (string)$data->typology,
            (int)self::hundredths($data->hours)
        );
        return $this->back('design_module_saved', 'info');
    }
}

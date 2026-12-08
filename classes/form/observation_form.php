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

use local_crea\local\access\access_denied;
use local_crea\local\access\access_service;
use local_crea\local\validation\observation_service;
use local_crea\local\validation\validation_service;

/**
 * «Registrar observación» (P6 obs_form, RF-C03-008, RN-028): the expert registers disciplinary findings and the
 * designated supervisor pedagogical and communicative ones, on the exact object and its current version. One
 * record, consulted from the object and from «Calidad»; the DI attends it and whoever holds the function of the
 * category verifies it.
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class observation_form extends validation_modal_form {
    /**
     * Only the expert or the designated supervisor of the project (RN-003, RN-028).
     */
    protected function check_access_for_dynamic_submission(): void {
        foreach (validation_service::ROLES as $action) {
            if (access_service::can($action, $this->projectid())) {
                return;
            }
        }
        throw new access_denied();
    }

    /**
     * Target the form was opened on.
     *
     * @return string
     */
    private function target(): string {
        return (string)$this->optional_param('target', '', PARAM_TEXT);
    }

    /**
     * Page URL: where the observation was registered from.
     *
     * @return \moodle_url
     */
    protected function get_page_url_for_dynamic_submission(): \moodle_url {
        return new \moodle_url('/local/crea/project.php', ['id' => $this->projectid()]);
    }

    /**
     * Form definition.
     */
    protected function definition() {
        $mform = $this->_form;
        $this->add_hidden();
        $mform->addElement('hidden', 'target');
        $mform->setType('target', PARAM_TEXT);
        $obsview = $this->view()->observations();
        $this->_form->addElement('static', 'obsintro', '', \html_writer::span(
            get_string('obs_f_intro', 'local_crea'),
            'small text-muted'
        ));
        $this->add_obs_fields($obsview->targets(), $obsview->categories());
    }

    /**
     * Current data.
     */
    public function set_data_for_dynamic_submission(): void {
        $this->set_data($this->hidden_data() + ['target' => $this->target(), 'obstarget' => $this->target(),
            'obsseverity' => 'blocking']);
    }

    /**
     * Validation: a finding is required (P6 readObs).
     *
     * @param array $data
     * @param array $files
     * @return array
     */
    public function validation($data, $files): array {
        $errors = parent::validation($data, $files);
        if (!isset($errors['stale']) && trim((string)($data['obsstatement'] ?? '')) === '') {
            $errors['obsstatement'] = get_string('rule_obsstatement', 'local_crea');
        }
        return $errors;
    }

    /**
     * Register the observation.
     *
     * @return array
     */
    public function process_dynamic_submission() {
        $data = $this->get_data();
        $obs = observation_service::register(
            (int)$data->projectid,
            (int)$data->revision,
            (string)$data->obstarget,
            self::obs_data($data)
        );
        $a = (object)['id' => observation_service::code($obs),
            'who' => $this->view()->who(observation_service::role((string)$obs->category)), 'di' => $this->view()->who_di()];
        $message = get_string($obs->severity === 'blocking' ? 'obs_saved_blocking' : 'obs_saved_recommendation', 'local_crea', $a);
        return ['message' => $message, 'url' => $this->obs_url($obs)->out(false)];
    }
}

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

use local_crea\local\access\rule_exception;
use local_crea\local\calendar\calendar_service as cal;
use local_crea\local\schedule\schedule_service;

/**
 * Common parts of the forms that change the general commitment (P2 «Reprogramar compromiso»,
 * P1 «Solicitar cambio del compromiso general», P2 decision sheet).
 *
 * Every form checks access again on submission and the service checks it once more inside the
 * project lock (RN-008).
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class schedule_form extends \core_form\dynamic_form {
    /**
     * Context: CREA lives in the system context.
     *
     * @return \context
     */
    protected function get_context_for_dynamic_submission(): \context {
        return \context_system::instance();
    }

    /**
     * URL to return to.
     *
     * @return \moodle_url
     */
    protected function get_page_url_for_dynamic_submission(): \moodle_url {
        return new \moodle_url('/local/crea/commitments.php');
    }

    /**
     * Project the form acts on.
     *
     * @return int
     */
    protected function projectid(): int {
        return (int)$this->optional_param('projectid', 0, PARAM_INT);
    }

    /**
     * Load the revision the person has open.
     */
    public function set_data_for_dynamic_submission(): void {
        global $DB;

        $projectid = $this->projectid();
        $this->set_data([
            'projectid' => $projectid,
            'revision' => (int)$DB->get_field('local_crea_project', 'revision', ['id' => $projectid]),
        ]);
    }

    /**
     * Hidden project and revision.
     */
    protected function add_hidden(): void {
        $mform = $this->_form;
        $mform->addElement('hidden', 'projectid');
        $mform->setType('projectid', PARAM_INT);
        $mform->addElement('hidden', 'revision');
        $mform->setType('revision', PARAM_INT);
    }

    /**
     * Date in America/Bogota, with the warning of a non-working day (RN-021).
     *
     * @param string $label String key of the label.
     */
    protected function add_date(string $label): void {
        $mform = $this->_form;
        $mform->addElement('date_selector', 'date', get_string($label, 'local_crea'), ['timezone' => cal::TIMEZONE]);
        $mform->addRule('date', null, 'required', null, 'client');
        $mform->addElement('advcheckbox', 'keepnonworking', '', get_string('schedule_keepnonworking', 'local_crea'));
    }

    /**
     * Required reason.
     *
     * @param string $label String key of the label.
     * @param string $help String key of the help line.
     */
    protected function add_reason(string $label, string $help): void {
        $mform = $this->_form;
        $mform->addElement('textarea', 'reason', get_string($label, 'local_crea'), ['rows' => 3]);
        $mform->setType('reason', PARAM_TEXT);
        $mform->addRule('reason', get_string('rule_reasonrequired', 'local_crea'), 'required', null, 'client');
        $mform->addElement('static', 'reasonhelp', '', \html_writer::span(get_string($help, 'local_crea'), 'small text-muted'));
    }

    /**
     * Server-side validation of the date and reason.
     *
     * @param array $data
     * @param array $files
     * @return array
     */
    public function validation($data, $files): array {
        $errors = parent::validation($data, $files);
        if (trim((string)($data['reason'] ?? '')) === '') {
            $errors['reason'] = get_string('rule_reasonrequired', 'local_crea');
        }
        if ($this->checks_date($data)) {
            try {
                schedule_service::validate_general((int)$data['projectid'], (int)$data['date'], !empty($data['keepnonworking']));
            } catch (rule_exception $e) {
                $errors['date'] = $e->getMessage();
            }
        }
        return $errors;
    }

    /**
     * Whether the submitted date must be validated.
     *
     * @param array $data
     * @return bool
     */
    protected function checks_date(array $data): bool {
        return true;
    }
}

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
use local_crea\local\access\rule_exception;
use local_crea\local\calendar\calendar_service as cal;
use local_crea\local\enablement\availability_service;

/**
 * «Registrar declaración» of the view Asignaciones (P1, UI-C01-004): the leader records what a person
 * declared, its source and date. No hours, percentages or default maximum (RF-C01-008, RN-030).
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class availability_form extends \core_form\dynamic_form {
    /**
     * Context.
     *
     * @return \context
     */
    protected function get_context_for_dynamic_submission(): \context {
        return \context_system::instance();
    }

    /**
     * Page URL.
     *
     * @return \moodle_url
     */
    protected function get_page_url_for_dynamic_submission(): \moodle_url {
        return new \moodle_url('/local/crea/index.php', ['tab' => 'assignments']);
    }

    /**
     * Only a leader of the scope, for a person enabled in it.
     */
    protected function check_access_for_dynamic_submission(): void {
        $scopeid = (int)$this->optional_param('scopeid', 0, PARAM_INT);
        access_service::authorize('declare_availability', 0, $scopeid);
        if (!availability_service::enablements($scopeid, (int)$this->optional_param('userid', 0, PARAM_INT))) {
            throw new rule_exception('notenabled');
        }
    }

    /**
     * Form definition.
     */
    protected function definition() {
        $mform = $this->_form;
        foreach (['scopeid', 'userid'] as $field) {
            $mform->addElement('hidden', $field);
            $mform->setType($field, PARAM_INT);
        }
        $user = \core_user::get_user((int)$this->optional_param('userid', 0, PARAM_INT));
        if ($user) {
            $mform->addElement('static', 'person', get_string('avail_declares', 'local_crea'), s(fullname($user)));
        }
        $mform->addElement('textarea', 'availability', get_string('avail_text', 'local_crea'), ['rows' => 3]);
        $mform->setType('availability', PARAM_TEXT);
        $mform->addRule('availability', get_string('rule_availabilityrequired', 'local_crea'), 'required', null, 'client');
        $mform->addElement('text', 'source', get_string('avail_source', 'local_crea'), ['size' => 50]);
        $mform->setType('source', PARAM_TEXT);
        $mform->addRule('source', get_string('rule_sourcerequired', 'local_crea'), 'required', null, 'client');
        $mform->addElement(
            'date_selector',
            'timedeclared',
            get_string('avail_date', 'local_crea'),
            ['timezone' => cal::TIMEZONE]
        );
        $mform->addElement('static', 'help', '', \html_writer::span(
            get_string('avail_help', 'local_crea'),
            'small text-muted'
        ));
    }

    /**
     * Current data.
     */
    public function set_data_for_dynamic_submission(): void {
        $scopeid = (int)$this->optional_param('scopeid', 0, PARAM_INT);
        $userid = (int)$this->optional_param('userid', 0, PARAM_INT);
        $current = availability_service::current($scopeid, $userid);
        $this->set_data([
            'scopeid' => $scopeid,
            'userid' => $userid,
            'availability' => $current ? $current->availability : '',
            'source' => '',
            'timedeclared' => time(),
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
        if (trim((string)($data['availability'] ?? '')) === '') {
            $errors['availability'] = get_string('rule_availabilityrequired', 'local_crea');
        }
        if (trim((string)($data['source'] ?? '')) === '') {
            $errors['source'] = get_string('rule_sourcerequired', 'local_crea');
        }
        if ((int)($data['timedeclared'] ?? 0) > time()) {
            $errors['timedeclared'] = get_string('rule_futuredeclaration', 'local_crea');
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
        availability_service::declare(
            (int)$data->scopeid,
            (int)$data->userid,
            (string)$data->availability,
            (string)$data->source,
            min((int)$data->timedeclared, time())
        );
        return ['message' => get_string('avail_done', 'local_crea')];
    }
}

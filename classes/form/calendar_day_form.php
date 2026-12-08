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

/**
 * «Registrar día no hábil» (P2 nonworking_form, UI-C07-002): the leader adds a holiday or closure to the
 * draft of the next version. The draft changes no notice and no date until it is published (S19-5).
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class calendar_day_form extends \core_form\dynamic_form {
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
        return new \moodle_url('/local/crea/calendar.php');
    }

    /**
     * Only a leader (D5).
     */
    protected function check_access_for_dynamic_submission(): void {
        access_service::authorize('calendar', 0, (int)$this->optional_param('scopeid', 0, PARAM_INT));
    }

    /**
     * Fields of P2.
     */
    protected function definition() {
        global $USER;

        $mform = $this->_form;
        $mform->addElement('hidden', 'scopeid');
        $mform->setType('scopeid', PARAM_INT);
        $mform->addElement('date_selector', 'day', get_string('cal_date', 'local_crea'), ['timezone' => cal::TIMEZONE]);
        $mform->addElement('select', 'kind', get_string('cal_type', 'local_crea'), [
            'holiday' => get_string('cal_kind_holiday', 'local_crea'),
            'closure' => get_string('cal_kind_closure', 'local_crea'),
        ]);
        $mform->addElement('textarea', 'description', get_string('cal_reason', 'local_crea'), ['rows' => 2]);
        $mform->setType('description', PARAM_TEXT);
        $mform->addRule('description', get_string('rule_reasonrequired', 'local_crea'), 'required', null, 'client');
        $mform->addElement('static', 'help', '', \html_writer::span(
            get_string('cal_draft_help', 'local_crea', (object)[
            'me' => fullname($USER), 'today' => userdate(time(), get_string('strftimedate', 'langconfig'), cal::TIMEZONE)]),
            'small text-muted'
        ));
    }

    /**
     * Current data.
     */
    public function set_data_for_dynamic_submission(): void {
        $this->set_data(['scopeid' => (int)$this->optional_param('scopeid', 0, PARAM_INT), 'kind' => 'closure',
            'day' => cal::timestamp_of(cal::add_working_days(cal::today(), 1))]);
    }

    /**
     * Validation with the rules of the calendar (P2).
     *
     * @param array $data
     * @param array $files
     * @return array
     */
    public function validation($data, $files): array {
        $errors = parent::validation($data, $files);
        try {
            cal::check_draft(cal::day_of((int)$data['day']), (string)$data['kind'], (string)($data['description'] ?? ''));
        } catch (rule_exception $e) {
            $field = $e->errorcode === 'rule_reasonrequired' ? 'description' : 'day';
            $errors[$field] = $e->getMessage();
        }
        return $errors;
    }

    /**
     * Add the day to the draft.
     *
     * @return array
     */
    public function process_dynamic_submission() {
        $data = $this->get_data();
        cal::add_draft((int)$data->scopeid, cal::day_of((int)$data->day), (string)$data->kind, (string)$data->description);
        return ['message' => get_string('cal_drafted', 'local_crea')];
    }
}

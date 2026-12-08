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
use local_crea\local\schedule\schedule_service;

/**
 * «Confirmar o reprogramar» a date that fell on a non-working day (P2 opdate_form, PA-C07-004A/B). The DI
 * coordinates an operational date within the general commitment; only the designated supervisor keeps or
 * moves the general one (D5). Nothing moves by itself and nothing is back-dated.
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class confirm_date_form extends \core_form\dynamic_form {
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
        return new \moodle_url('/local/crea/pending.php');
    }

    /**
     * The commitment.
     *
     * @return \stdClass
     */
    private function commitment(): \stdClass {
        global $DB;

        $commitment = $DB->get_record('local_crea_commitment', ['id' => (int)$this->optional_param('commitmentid', 0, PARAM_INT),
            'status' => 'agreed']);
        if (!$commitment || !in_array($commitment->kind, ['general', 'operational'], true)) {
            throw new \local_crea\local\access\access_denied();
        }
        return $commitment;
    }

    /**
     * The DI for an operational date, the designated supervisor for the general one.
     */
    protected function check_access_for_dynamic_submission(): void {
        $commitment = $this->commitment();
        access_service::authorize(
            $commitment->kind === 'operational' ? 'operational_date' : 'authorize_general_date',
            (int)$commitment->projectid
        );
    }

    /**
     * Fields of P2.
     */
    protected function definition() {
        $mform = $this->_form;
        foreach (['commitmentid', 'revision'] as $field) {
            $mform->addElement('hidden', $field);
            $mform->setType($field, PARAM_INT);
        }
        $commitment = $this->commitment();
        $date = userdate((int)$commitment->datecurrent, get_string('strftimedaydate', 'langconfig'), cal::TIMEZONE);
        $general = $commitment->kind === 'general';
        $mform->addElement(
            'static',
            'what',
            get_string($general ? 'confirm_general' : 'confirm_operational', 'local_crea'),
            s(($general ? '' : (string)$commitment->title . ' · ') . $date)
        );
        $day = cal::day_of((int)$commitment->datecurrent);
        if (!cal::is_working_day($day)) {
            $mform->addElement('html', \html_writer::div(get_string('confirm_nonworking', 'local_crea', (object)['date' => $date,
                'next' => userdate(
                    cal::timestamp_of(cal::next_working_day($day)),
                    get_string('strftimedaydate', 'langconfig'),
                    cal::TIMEZONE
                )]), 'alert alert-warning', ['role' => 'note']));
        }
        $mform->addElement(
            'radio',
            'mode',
            get_string('confirm_mode', 'local_crea'),
            get_string('confirm_keep', 'local_crea', $date),
            'keep'
        );
        $move = get_string($general ? 'confirm_move_general' : 'confirm_move', 'local_crea');
        $mform->addElement('radio', 'mode', '', $move, 'move');
        $mform->addElement('date_selector', 'date', get_string('confirm_newdate', 'local_crea'), ['timezone' => cal::TIMEZONE]);
        $mform->hideIf('date', 'mode', 'neq', 'move');
        $mform->addElement('advcheckbox', 'keepnonworking', '', get_string('schedule_keepnonworking', 'local_crea'));
        $mform->hideIf('keepnonworking', 'mode', 'neq', 'move');
        $mform->addElement('textarea', 'reason', get_string('confirm_reason', 'local_crea'), ['rows' => 2]);
        $mform->setType('reason', PARAM_TEXT);
        $mform->addRule('reason', get_string('rule_reasonrequired', 'local_crea'), 'required', null, 'client');
        if (!$general) {
            $mform->addElement('static', 'within', '', \html_writer::span(
                get_string('confirm_within', 'local_crea'),
                'small text-muted'
            ));
        }
    }

    /**
     * Current data.
     */
    public function set_data_for_dynamic_submission(): void {
        global $DB;

        $commitment = $this->commitment();
        $this->set_data([
            'commitmentid' => (int)$commitment->id,
            'revision' => (int)$DB->get_field('local_crea_project', 'revision', ['id' => $commitment->projectid]),
            'mode' => 'keep',
            'date' => cal::timestamp_of(cal::next_working_day(cal::day_of((int)$commitment->datecurrent))),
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
        if (trim((string)($data['reason'] ?? '')) === '') {
            $errors['reason'] = get_string('rule_reasonrequired', 'local_crea');
        }
        if (($data['mode'] ?? '') === 'move') {
            $commitment = $this->commitment();
            $day = cal::day_of((int)$data['date']);
            if ($day <= cal::today()) {
                $errors['date'] = get_string('rule_pastdate', 'local_crea');
            } else if ($commitment->kind === 'general') {
                try {
                    schedule_service::validate_general(
                        (int)$commitment->projectid,
                        (int)$data['date'],
                        !empty($data['keepnonworking'])
                    );
                } catch (rule_exception $e) {
                    $errors['date'] = $e->getMessage();
                }
            } else if ((int)$data['date'] > (int)schedule_service::general((int)$commitment->projectid)->datecurrent) {
                $errors['date'] = get_string('rule_beyondgeneral', 'local_crea');
            } else if (!cal::is_working_day($day) && empty($data['keepnonworking'])) {
                $errors['date'] = get_string('rule_nonworking', 'local_crea', userdate(
                    cal::timestamp_of(cal::next_working_day($day)),
                    get_string('strftimedaydate', 'langconfig'),
                    cal::TIMEZONE
                ));
            }
        }
        return $errors;
    }

    /**
     * Keep or move the date.
     *
     * @return array
     */
    public function process_dynamic_submission() {
        $data = $this->get_data();
        $commitment = $this->commitment();
        $projectid = (int)$commitment->projectid;
        $move = $data->mode === 'move';
        if ($commitment->kind === 'general') {
            if ($move) {
                schedule_service::reschedule_general(
                    $projectid,
                    (int)$data->revision,
                    (int)$data->date,
                    (string)$data->reason,
                    !empty($data->keepnonworking)
                );
            } else {
                schedule_service::confirm_general($projectid, (int)$data->revision, (string)$data->reason);
            }
        } else {
            schedule_service::set_operational(
                $projectid,
                (int)$data->revision,
                (int)$commitment->id,
                '',
                $move ? (int)$data->date : (int)$commitment->datecurrent,
                (string)$data->reason,
                $move ? !empty($data->keepnonworking) : true
            );
        }
        return ['message' => get_string($move ? 'confirm_moved' : 'confirm_kept', 'local_crea')];
    }
}

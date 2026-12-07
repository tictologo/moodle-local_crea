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
use local_crea\local\calendar\calendar_service as cal;
use local_crea\local\schedule\schedule_service;
use local_crea\output\commitments_view;

/**
 * Decision of the designated supervisor on a request of the general date (P2 decision sheet, D5,
 * PA-C01-007A). Authorising applies the date in the same act; rejecting changes nothing.
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class decide_general extends schedule_form {
    /**
     * Pending request of the project.
     *
     * @return \stdClass|null
     */
    private function decision(): ?\stdClass {
        return schedule_service::pending_general($this->projectid());
    }

    /**
     * Only the designated supervisor, and only while a request is pending.
     */
    protected function check_access_for_dynamic_submission(): void {
        access_service::authorize('authorize_general_date', $this->projectid());
        // A request already resolved is said on the form by validation() (Antigravity S7, hallazgo 2).
    }

    /**
     * Sheet of the request and the decision.
     */
    protected function definition() {
        global $DB, $OUTPUT;

        $mform = $this->_form;
        $this->add_hidden();
        $mform->addElement('hidden', 'decisionid');
        $mform->setType('decisionid', PARAM_INT);
        $decision = $this->decision();
        if ($decision) {
            $proposer = \core_user::get_user((int)$decision->proposerid);
            $general = $DB->get_record('local_crea_commitment', ['projectid' => $decision->projectid, 'kind' => 'general',
                'status' => 'agreed'], '*', IGNORE_MULTIPLE);
            $payload = json_decode((string)$decision->payload, true) ?: [];
            $sheet = [
                'by' => $proposer ? fullname($proposer) . ' · ' . get_string('func_di', 'local_crea') : '',
                'created' => commitments_view::date((int)$decision->timecreated),
                'reason' => format_string($decision->reason, true, ['escape' => false]),
                'proposal' => format_string((string)($payload['proposal'] ?? ''), true, ['escape' => false]),
                'now' => $general ? commitments_view::date((int)$general->datecurrent) : '',
                'then' => commitments_view::date((int)$decision->targetdate),
                'nonworking' => !cal::is_working_day(cal::day_of((int)$decision->targetdate)),
            ];
            $mform->addElement('html', $OUTPUT->render_from_template('local_crea/decision_sheet', $sheet));
        }
        $mform->addElement('select', 'result', get_string('schedule_decision', 'local_crea'), [
            'authorize' => get_string('schedule_authorize', 'local_crea'),
            'reject' => get_string('schedule_reject', 'local_crea'),
        ]);
        // The authorisation to keep a non-working day only appears when the requested date is one
        // (Antigravity S7, hallazgo 7.4).
        if ($decision && !cal::is_working_day(cal::day_of((int)$decision->targetdate))) {
            $mform->addElement('advcheckbox', 'keepnonworking', '', get_string('schedule_keepnonworkingauth', 'local_crea'));
        }
        $this->add_reason('schedule_decisionreason', 'schedule_decisionhelp');
    }

    /**
     * Load the pending request.
     */
    public function set_data_for_dynamic_submission(): void {
        parent::set_data_for_dynamic_submission();
        $decision = $this->decision();
        $this->set_data(['decisionid' => $decision ? (int)$decision->id : 0]);
    }

    /**
     * Only an authorisation needs the date checked again.
     *
     * @param array $data
     * @return bool
     */
    protected function checks_date(array $data): bool {
        return false;
    }

    /**
     * Validate the date of the request when authorising.
     *
     * @param array $data
     * @param array $files
     * @return array
     */
    public function validation($data, $files): array {
        $errors = parent::validation($data, $files);
        $decision = $this->decision();
        if (!$decision || (int)$decision->id !== (int)($data['decisionid'] ?? 0)) {
            $errors['result'] = get_string('rule_notpending', 'local_crea');
            return $errors;
        }
        if (($data['result'] ?? '') === 'authorize') {
            try {
                schedule_service::validate_general(
                    (int)$data['projectid'],
                    (int)$decision->targetdate,
                    !empty($data['keepnonworking'])
                );
            } catch (\local_crea\local\access\rule_exception $e) {
                $errors['result'] = $e->getMessage();
            }
        }
        return $errors;
    }

    /**
     * Record the decision.
     *
     * @return array
     */
    public function process_dynamic_submission() {
        $data = $this->get_data();
        $authorize = $data->result === 'authorize';
        schedule_service::decide_general(
            (int)$data->decisionid,
            (int)$data->revision,
            $authorize,
            (string)$data->reason,
            !empty($data->keepnonworking)
        );
        return ['message' => get_string($authorize ? 'schedule_authorized' : 'schedule_rejected', 'local_crea')];
    }
}

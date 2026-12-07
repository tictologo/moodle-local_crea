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
use local_crea\local\decision\decision_service;
use local_crea\output\decision_view;

/**
 * The designated supervisor decides a pending request to suspend or cancel (P2 tpl-decision): one
 * reason, Rechazar or Autorizar y registrar. Requests of a suspended project stay paused.
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class decide_institutional extends schedule_form {
    /**
     * Decision named by the form, whatever its status, when it is a request to suspend or cancel.
     *
     * @return \stdClass|null
     */
    private function named(): ?\stdClass {
        global $DB;

        $id = (int)$this->optional_param('decisionid', 0, PARAM_INT);
        $decision = $id > 0 ? $DB->get_record('local_crea_decision', ['id' => $id]) : false;
        $kinds = array_merge(decision_service::REQUESTABLE, decision_service::LEADER_KINDS);
        return $decision && in_array($decision->kind, $kinds, true) ? $decision : null;
    }

    /**
     * Pending decision named by the form.
     *
     * @return \stdClass|null
     */
    private function decision(): ?\stdClass {
        $decision = $this->named();
        return $decision && $decision->status === 'pending' ? $decision : null;
    }

    /**
     * Project of the decision: the form never trusts a project id of its own.
     *
     * @return int
     */
    protected function projectid(): int {
        $decision = $this->named();
        return $decision ? (int)$decision->projectid : 0;
    }

    /**
     * Only the designated supervisor of the project. An unknown, foreign or resolved id gives the
     * same generic denial to whoever has no authority, so nobody can probe ids (RN-008).
     */
    protected function check_access_for_dynamic_submission(): void {
        $decision = $this->named();
        if (!$decision) {
            throw new \local_crea\local\access\access_denied();
        }
        access_service::authorize(decision_service::deciding_action($decision), (int)$decision->projectid);
        // A request already resolved (another tab, another person) is said on the form by validation():
        // only someone with authority gets that far (Antigravity S7, hallazgo 2).
    }

    /**
     * Form definition.
     */
    protected function definition() {
        global $OUTPUT;

        $mform = $this->_form;
        $this->add_hidden();
        $mform->addElement('hidden', 'decisionid');
        $mform->setType('decisionid', PARAM_INT);
        $decision = $this->decision();
        if ($decision) {
            $mform->addElement('html', $OUTPUT->render_from_template(
                'local_crea/decision_card',
                decision_view::export($decision)
            ));
        }
        $nomatch = $decision && $decision->kind === 'nomatch';
        $mform->addElement('select', 'result', get_string('schedule_decision', 'local_crea'), [
            'authorize' => get_string($nomatch ? 'nomatch_confirm' : 'schedule_authorize', 'local_crea'),
            'reject' => get_string($nomatch ? 'nomatch_reject' : 'schedule_reject', 'local_crea'),
        ]);
        $this->add_reason('schedule_decisionreason', 'schedule_decisionhelp');
    }

    /**
     * Data of the form.
     */
    public function set_data_for_dynamic_submission(): void {
        parent::set_data_for_dynamic_submission();
        $decision = $this->decision();
        $this->set_data(['decisionid' => $decision ? (int)$decision->id : 0]);
    }

    /**
     * No date in this form.
     *
     * @param array $data
     * @return bool
     */
    protected function checks_date(array $data): bool {
        return false;
    }

    /**
     * The request must still be pending when saving; the service checks it again in its transaction.
     *
     * @param array $data
     * @param array $files
     * @return array
     */
    public function validation($data, $files): array {
        $errors = parent::validation($data, $files);
        if (!$this->decision()) {
            $errors['result'] = get_string('rule_notpending', 'local_crea');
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
        $authorize = $data->result === 'authorize';
        decision_service::decide((int)$data->decisionid, (int)$data->revision, $authorize, (string)$data->reason);
        return ['message' => get_string($authorize ? 'schedule_authorized' : 'schedule_rejected', 'local_crea')];
    }
}

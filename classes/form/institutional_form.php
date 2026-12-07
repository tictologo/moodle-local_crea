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
use local_crea\local\decision\decision_service;
use local_crea\local\schedule\schedule_service;
use local_crea\output\commitments_view;

/**
 * «Actuaciones institucionales» of the designated supervisor (P2 tpl-institutional_actions, D5):
 * suspend, cancel, resume after reviewing the general commitment, or reopen a received project for
 * a delimited scope. Every option needs a reason; the options offered depend on the situation.
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class institutional_form extends schedule_form {
    /**
     * Actions the current user may take on the project now.
     *
     * @param int $projectid
     * @return string[]
     */
    public static function available(int $projectid): array {
        return array_values(array_filter(decision_service::INSTITUTIONAL, fn($a) => access_service::can($a, $projectid)));
    }

    /**
     * Only a supervisor who may take some action opens or saves the form.
     */
    protected function check_access_for_dynamic_submission(): void {
        if (!self::available($this->projectid())) {
            throw new \local_crea\local\access\access_denied();
        }
    }

    /**
     * Form definition.
     */
    protected function definition() {
        global $DB;

        $mform = $this->_form;
        $this->add_hidden();
        $projectid = $this->projectid();
        $project = $DB->get_record('local_crea_project', ['id' => $projectid]);
        $options = [];
        foreach (self::available($projectid) as $action) {
            $options[$action] = get_string('inst_' . $action, 'local_crea');
        }
        if ($project) {
            $mform->addElement(
                'static',
                'situation',
                get_string('inst_situation', 'local_crea'),
                s(commitments_view::situation($project))
            );
        }
        $mform->addElement('select', 'action', get_string('inst_decision', 'local_crea'), $options);
        foreach (array_keys($options) as $action) {
            $mform->addElement('static', 'desc_' . $action, '', \html_writer::span(
                get_string('inst_' . $action . '_desc', 'local_crea'),
                'small text-muted'
            ));
            $mform->hideIf('desc_' . $action, 'action', 'neq', $action);
        }
        if (isset($options['resume'])) {
            $general = $DB->get_record('local_crea_commitment', ['projectid' => $projectid, 'kind' => 'general',
                'status' => 'agreed'], '*', IGNORE_MULTIPLE);
            $label = $general ? get_string('inst_review', 'local_crea', (object)[
                'date' => commitments_view::date((int)$general->datecurrent),
                'late' => cal::day_of((int)$general->datecurrent) < cal::today()
                    ? get_string('inst_review_late', 'local_crea') : '',
            ]) : get_string('inst_review_nodate', 'local_crea');
            $mform->addElement('select', 'review', $label, [
                '' => get_string('inst_review_choose', 'local_crea'),
                'keep' => get_string('inst_review_keep', 'local_crea'),
                'request' => get_string('inst_review_request', 'local_crea'),
            ]);
            $mform->hideIf('review', 'action', 'neq', 'resume');
            $mform->addElement(
                'date_selector',
                'date',
                get_string('inst_review_date', 'local_crea'),
                ['timezone' => cal::TIMEZONE]
            );
            $mform->hideIf('date', 'action', 'neq', 'resume');
            $mform->hideIf('date', 'review', 'neq', 'request');
            $mform->addElement('static', 'reviewhelp', '', \html_writer::span(
                get_string('inst_review_help', 'local_crea'),
                'small text-muted'
            ));
            $mform->hideIf('reviewhelp', 'action', 'neq', 'resume');
        }
        if (isset($options['reopen'])) {
            $scopes = ['' => get_string('inst_scope_choose', 'local_crea')];
            foreach (decision_service::REOPEN_SCOPES as $scope) {
                $scopes[$scope] = get_string('inst_scope_' . $scope, 'local_crea');
            }
            $mform->addElement('select', 'scope', get_string('inst_scope', 'local_crea'), $scopes);
            $mform->hideIf('scope', 'action', 'neq', 'reopen');
            $mform->addElement('text', 'detail', get_string('inst_scope_detail', 'local_crea'), ['size' => 40]);
            $mform->setType('detail', PARAM_TEXT);
            $mform->hideIf('detail', 'action', 'neq', 'reopen');
        }
        $this->add_reason('inst_reason', 'inst_reasonhelp');
    }

    /**
     * No date check of the parent: the date is checked only when resuming with a request.
     *
     * @param array $data
     * @return bool
     */
    protected function checks_date(array $data): bool {
        return false;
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
        $action = (string)($data['action'] ?? '');
        if ($action === 'resume') {
            $review = (string)($data['review'] ?? '');
            if (!in_array($review, ['keep', 'request'], true)) {
                $errors['review'] = get_string('rule_reviewrequired', 'local_crea');
            } else if ($review === 'request') {
                try {
                    schedule_service::validate_general((int)$data['projectid'], (int)$data['date'], false);
                } catch (rule_exception $e) {
                    $errors['date'] = $e->getMessage();
                }
            }
        }
        if ($action === 'reopen' && !in_array((string)($data['scope'] ?? ''), decision_service::REOPEN_SCOPES, true)) {
            $errors['scope'] = get_string('rule_scoperequired', 'local_crea');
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
        $projectid = (int)$data->projectid;
        $revision = (int)$data->revision;
        $reason = (string)$data->reason;
        switch ($data->action) {
            case 'suspend':
                decision_service::suspend($projectid, $revision, $reason);
                break;
            case 'cancel':
                decision_service::cancel($projectid, $revision, $reason);
                break;
            case 'resume':
                decision_service::resume($projectid, $revision, $reason, (string)$data->review, (int)($data->date ?? 0));
                break;
            case 'reopen':
                decision_service::reopen($projectid, $revision, $reason, (string)$data->scope, (string)($data->detail ?? ''));
                break;
            default:
                throw new \local_crea\local\access\access_denied();
        }
        return ['message' => get_string('inst_done_' . $data->action, 'local_crea')];
    }
}

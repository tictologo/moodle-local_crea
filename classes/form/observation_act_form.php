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

/**
 * One step of the cycle of an observation (P6 obs_act_form, RN-028): the DI registers the attention with evidence;
 * whoever holds the function of the category verifies the adjustment with evidence or reopens it with a reason.
 * What is written stays in the history with name, function, date and version, and is never edited or deleted.
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class observation_act_form extends validation_modal_form {
    /**
     * The step of the request: attend, verify or reopen.
     *
     * @return string
     */
    private function step(): string {
        $step = (string)$this->optional_param('act', '', PARAM_ALPHA);
        if (!isset(observation_service::CYCLE[$step])) {
            throw new access_denied();
        }
        return $step;
    }

    /**
     * The observation of the request inside the project, or null.
     *
     * @return \stdClass|null
     */
    private function observation(): ?\stdClass {
        global $DB;
        return $DB->get_record('local_crea_observation', ['projectid' => $this->projectid(),
            'uuid' => (string)$this->optional_param('obs', '', PARAM_ALPHANUMEXT)]) ?: null;
    }

    /**
     * Only the DI attends; only whoever holds the function of the category verifies or reopens (RN-002, RN-028).
     */
    protected function check_access_for_dynamic_submission(): void {
        $obs = $this->observation();
        if (!$obs) {
            throw new access_denied();
        }
        $action = $this->step() === 'attend' ? 'edit_design' : observation_service::review_action((string)$obs->category);
        access_service::authorize($action, $this->projectid());
    }

    /**
     * Page URL: the object of the observation.
     *
     * @return \moodle_url
     */
    protected function get_page_url_for_dynamic_submission(): \moodle_url {
        $obs = $this->observation();
        return $obs ? $this->obs_url($obs) : new \moodle_url('/local/crea/project.php', ['id' => $this->projectid()]);
    }

    /**
     * Form definition.
     */
    protected function definition() {
        $mform = $this->_form;
        $this->add_hidden();
        foreach (['obs' => PARAM_ALPHANUMEXT, 'act' => PARAM_ALPHA] as $field => $type) {
            $mform->addElement('hidden', $field);
            $mform->setType($field, $type);
        }
        $obs = $this->observation();
        if (!$obs) {
            return;
        }
        $step = $this->step();
        $row = $this->view()->observations()->row($obs, $this->get_page_url_for_dynamic_submission());
        $mform->addElement('html', \html_writer::tag('p', \html_writer::tag('b', s($row['text'])), ['class' => 'mb-1'])
            . \html_writer::tag('p', s($row['id'] . ' · ' . $row['tl'] . ' · ' . get_string('obs_ver', 'local_crea', $row['ver'])
            . ' · ' . get_string('obs_cur', 'local_crea', $row['cur']) . ' · ' . $row['sev']), ['class' => 'small text-muted']));
        $info = get_string('obs_info_' . $step, 'local_crea', $row['rev']);
        $mform->addElement('html', \html_writer::div(s($info), 'alert alert-info', ['role' => 'status']));
        $mform->addElement('textarea', 'obstext', get_string('obs_label_' . $step, 'local_crea'), ['rows' => 3]);
        $mform->setType('obstext', PARAM_TEXT);
        $mform->addRule('obstext', null, 'required', null, 'client');
        $this->note('obs_act_note');
    }

    /**
     * Current data.
     */
    public function set_data_for_dynamic_submission(): void {
        $obs = $this->observation();
        $this->set_data($this->hidden_data() + ['obs' => $obs ? $obs->uuid : '', 'act' => $this->step()]);
    }

    /**
     * Validation: without evidence or reason the status does not change (RN-028).
     *
     * @param array $data
     * @param array $files
     * @return array
     */
    public function validation($data, $files): array {
        $errors = parent::validation($data, $files);
        if (!isset($errors['stale']) && trim((string)($data['obstext'] ?? '')) === '') {
            $errors['obstext'] = get_string($this->step() === 'reopen' ? 'rule_obsreason' : 'rule_obsevidence', 'local_crea');
        }
        return $errors;
    }

    /**
     * Register the step.
     *
     * @return array
     */
    public function process_dynamic_submission() {
        $data = $this->get_data();
        $step = $this->step();
        $obs = $this->observation();
        $result = call_user_func(
            [observation_service::class, $step],
            (int)$data->projectid,
            (int)$data->revision,
            (string)$obs->uuid,
            (string)$data->obstext
        );
        $obs = $result['observation'];
        $a = (object)['id' => observation_service::code($obs),
            'who' => $this->view()->who(observation_service::role((string)$obs->category))];
        $key = 'obs_done_' . $step . ($step !== 'attend' ? '_' . $obs->severity : '');
        $message = get_string($key, 'local_crea', $a);
        if ($result['approved'] !== null) {
            $message .= ' ' . get_string('obs_done_approved', 'local_crea', count($result['approved']['needs']));
        }
        return ['message' => $message, 'url' => $this->obs_url($obs)->out(false)];
    }
}

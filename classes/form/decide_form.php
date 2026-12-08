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
use local_crea\local\access\incompatibility;
use local_crea\local\validation\observation_service;
use local_crea\local\validation\validation_service;

/**
 * Decision of the expert (disciplinary) or of the designated supervisor (pedagogical) on the fixed copy of a
 * module (P6 decide_form, RF-C03-007, PA-C03-007A/B). The decision references the copy; reading, opening or
 * letting a date pass never approves (RN-012). Returning with observations registers the observation on the
 * module or one of its activities or pages and never edits the design: the DI attends it (S17).
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class decide_form extends validation_modal_form {
    /**
     * Only the person who gives this conformity (RN-003, RN-006).
     */
    protected function check_access_for_dynamic_submission(): void {
        access_service::authorize(validation_service::ROLES[$this->role()], $this->projectid());
    }

    /**
     * Version the person had open.
     *
     * @return \stdClass|null
     */
    private function version(): ?\stdClass {
        global $DB;
        $id = (int)$this->optional_param('version', 0, PARAM_INT);
        return $DB->get_record('local_crea_version', ['id' => $id, 'projectid' => $this->projectid(),
            'objecttype' => 'module']) ?: null;
    }

    /**
     * Page URL: the review of the module.
     *
     * @return \moodle_url
     */
    protected function get_page_url_for_dynamic_submission(): \moodle_url {
        $version = $this->version();
        $m = $version ? $this->module_by_id((int)$version->objectid) : null;
        return new \moodle_url('/local/crea/project.php', ['id' => $this->projectid()] + ($m ? ['m' => $m['key'],
            'stage' => 'review'] : []));
    }

    /**
     * Form definition.
     */
    protected function definition() {
        global $USER;

        $mform = $this->_form;
        $this->add_hidden();
        $mform->addElement('hidden', 'version');
        $mform->setType('version', PARAM_INT);
        $version = $this->version();
        $m = $version ? $this->module_by_id((int)$version->objectid) : null;
        if (!$m) {
            return;
        }
        $view = $this->view();
        $role = $this->role();
        $this->meta([
            get_string('val_m_object', 'local_crea') => self::module_label($m),
            get_string('val_m_version', 'local_crea') => get_string('val_version_n', 'local_crea', (int)$version->version),
            get_string('val_m_copy', 'local_crea') => $view->copy_name('module', $m['n'], (int)$version->version) . ' · '
                . get_string('val_hash', 'local_crea', \local_crea\output\validation_view::short((string)$version->sha256)),
            get_string('val_m_function', 'local_crea') => get_string(
                $role === 'disc' ? 'func_expert' : 'func_supervisor',
                'local_crea'
            ),
            get_string('val_m_who', 'local_crea') => $this->actor(),
        ]);
        $funcs = array_map(fn($a) => $a->func, access_service::current_assignments($this->projectid(), (int)$USER->id));
        if (in_array(incompatibility::EXPERT, $funcs, true) && in_array(incompatibility::SUPERVISOR, $funcs, true)) {
            $mform->addElement('html', \html_writer::div(s(get_string(
                'val_combined_mine',
                'local_crea',
                get_string('val_role_' . $role, 'local_crea')
            )), 'alert alert-info', ['role' => 'status']));
        }
        $options = [
            $mform->createElement('radio', 'decision', '', get_string(
                'val_decision_conform',
                'local_crea',
                get_string('val_conflabel_' . $role, 'local_crea')
            ), 'conform'),
            $mform->createElement('radio', 'decision', '', get_string('val_decision_return', 'local_crea'), 'return'),
        ];
        $mform->addGroup($options, 'decisiongroup', get_string('val_decision', 'local_crea'), '<br>', false);
        $mform->addElement('static', 'returnhdr', '', \html_writer::tag('b', get_string('val_return_obs', 'local_crea')));
        $obsview = $view->observations();
        $this->add_obs_fields($obsview->targets((int)$version->objectid, false), $obsview->categories($role));
        foreach (
            ['returnhdr', 'obstarget', 'obstargethelp', 'obscategory', 'obsseverity', 'obsseverityhelp', 'obsstatement',
                'obsevidence', 'obsevidencehelp'] as $field
        ) {
            $mform->hideIf($field, 'decision', 'neq', 'return');
        }
        $this->add_note();
        $this->note('val_decide_note');
    }

    /**
     * Current data.
     */
    public function set_data_for_dynamic_submission(): void {
        $version = $this->version();
        $this->set_data($this->hidden_data() + ['version' => $version ? (int)$version->id : 0, 'decision' => 'conform',
            'obsseverity' => 'blocking']);
    }

    /**
     * Validation: a decision, and the finding when it returns (P6 readObs).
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
        $decision = (string)($data['decision'] ?? '');
        if ($decision !== 'conform' && $decision !== 'return') {
            $errors['decisiongroup'] = get_string('required');
        } else if ($decision === 'return' && trim((string)($data['obsstatement'] ?? '')) === '') {
            $errors['obsstatement'] = get_string('rule_obsstatement', 'local_crea');
        }
        return $errors;
    }

    /**
     * Register the decision.
     *
     * @return array
     */
    public function process_dynamic_submission() {
        $data = $this->get_data();
        $role = $this->role();
        if (($data->decision ?? '') === 'return') {
            $result = validation_service::return_module(
                (int)$data->projectid,
                (int)$data->revision,
                (int)$data->version,
                $role,
                (string)$data->obstarget,
                self::obs_data($data),
                (string)($data->decisionnote ?? '')
            );
            $obs = $result['observation'];
            $m = $this->module_by_id((int)$result['version']->objectid);
            $a = (object)['v' => (int)$result['version']->version, 'id' => observation_service::code($obs),
                'n' => $m ? $m['n'] : '?', 'di' => $this->view()->who_di(), 'who' => $this->view()->who($role)];
            $message = get_string('val_returned', 'local_crea', $a) . ' ' . get_string($obs->severity === 'blocking'
                ? 'val_returned_blocking' : 'val_returned_rec', 'local_crea', $a);
            return ['message' => $message, 'url' => $this->obs_url($obs)->out(false)];
        }
        $result = validation_service::conform_module(
            (int)$data->projectid,
            (int)$data->revision,
            (int)$data->version,
            $role,
            (string)($data->decisionnote ?? '')
        );
        $version = $result['version'];
        $m = $this->module_by_id((int)$version->objectid);
        if (!$m) {
            throw new \local_crea\local\access\access_denied();
        }
        $a = (object)['role' => get_string('val_role_' . $role, 'local_crea'), 'n' => $m['n'], 'v' => (int)$version->version,
            'other' => get_string('val_role_' . ($role === 'disc' ? 'ped' : 'disc'), 'local_crea'),
            'who' => $this->view()->who($role === 'disc' ? 'ped' : 'disc'),
            'needs' => $result['approved'] ? count($result['approved']['needs']) : 0];
        $message = get_string('val_decided', 'local_crea', $a) . ' ' . get_string($result['approved']
            ? ($a->needs ? 'val_decided_approved_needs' : 'val_decided_approved') : 'val_decided_missing', 'local_crea', $a);
        return ['message' => $message, 'url' => $this->get_page_url_for_dynamic_submission()->out(false)];
    }
}

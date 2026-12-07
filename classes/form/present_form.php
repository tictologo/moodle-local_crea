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
use local_crea\local\validation\validation_service;

/**
 * «Presentar propuesta» of a module (P6 present_form, RF-C03-007, PA-C03-007A): the copy of the version is
 * fixed and the expert and the designated supervisor decide on it. Only a consistent proposal is presented;
 * the DI confirms that this is the version that is validated.
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class present_form extends validation_modal_form {
    /**
     * Only the assigned DI presents (RN-002).
     */
    protected function check_access_for_dynamic_submission(): void {
        access_service::authorize('present', $this->projectid());
    }

    /**
     * UUID of the module.
     *
     * @return string
     */
    private function moduleuuid(): string {
        return (string)$this->optional_param('module', '', PARAM_ALPHANUMEXT);
    }

    /**
     * Row of the module, or null when it is not an active module of the project.
     *
     * @return \stdClass|null
     */
    private function module(): ?\stdClass {
        global $DB;
        return $DB->get_record('local_crea_module', ['projectid' => $this->projectid(), 'uuid' => $this->moduleuuid(),
            'status' => 'active']) ?: null;
    }

    /**
     * Page URL: the review of the module.
     *
     * @return \moodle_url
     */
    protected function get_page_url_for_dynamic_submission(): \moodle_url {
        return new \moodle_url('/local/crea/project.php', ['id' => $this->projectid(), 'm' => $this->moduleuuid(),
            'stage' => 'review']);
    }

    /**
     * Form definition.
     */
    protected function definition() {
        global $OUTPUT;

        $mform = $this->_form;
        $this->add_hidden();
        $mform->addElement('hidden', 'module');
        $mform->setType('module', PARAM_ALPHANUMEXT);
        $module = $this->module();
        if (!$module) {
            return;
        }
        $m = $this->module_by_id((int)$module->id);
        if (!$m) {
            throw new \local_crea\local\access\access_denied();
        }
        $state = validation_service::module_state($module);
        $view = $this->view();
        $number = (int)$state['number'];
        $mform->addElement('html', \html_writer::tag('p', s(get_string('val_present_intro', 'local_crea', $number))));
        $this->meta([
            get_string('val_m_object', 'local_crea') => self::module_label($m),
            get_string('val_m_copy', 'local_crea') => get_string(
                'val_m_copy_new',
                'local_crea',
                $view->copy_name('module', $m['n'], $number)
            ),
            get_string('val_m_reviewers', 'local_crea') => get_string('val_m_reviewers_v', 'local_crea', (object)[
                'disc' => $view->who('disc'), 'ped' => $view->who('ped')]),
        ]);
        $needs = $view->needs($module);
        $mform->addElement('html', $OUTPUT->render_from_template('local_crea/validation_consist', [
            'version' => $number, 'consist' => $view->consistency($module), 'needs' => $needs,
            'hasneeds' => (bool)$needs,
        ]));
        $mform->addElement('static', 'consistency', '', '');
        $mform->addElement('advcheckbox', 'confirm', '', get_string('val_present_confirm', 'local_crea'));
    }

    /**
     * Current data.
     */
    public function set_data_for_dynamic_submission(): void {
        $this->set_data($this->hidden_data() + ['module' => $this->moduleuuid(), 'confirm' => 0]);
    }

    /**
     * Validation: a consistent proposal, confirmed, that changed since its last copy (P6 crea-save-present).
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
        $module = $this->module();
        if (!$module) {
            $errors['consistency'] = get_string('rule_stale', 'local_crea');
            return $errors;
        }
        $failing = array_filter(validation_service::consistency($module), fn($item) => !$item['ok']);
        if ($failing) {
            $errors['consistency'] = get_string(
                'val_present_inconsistent',
                'local_crea',
                (int)validation_service::module_state($module)['number']
            );
        } else if (!validation_service::module_state($module)['changed']) {
            $errors['consistency'] = get_string('rule_presentunchanged', 'local_crea');
        }
        if (empty($data['confirm'])) {
            $errors['confirm'] = get_string('val_present_confirm_req', 'local_crea');
        }
        return $errors;
    }

    /**
     * Present.
     *
     * @return array
     */
    public function process_dynamic_submission() {
        $data = $this->get_data();
        $version = validation_service::present_module((int)$data->projectid, (int)$data->revision, (string)$data->module);
        $m = $this->module_by_id((int)$version->objectid);
        if (!$m) {
            throw new \local_crea\local\access\access_denied();
        }
        $url = $this->get_page_url_for_dynamic_submission();
        return ['message' => get_string('val_presented', 'local_crea', (object)['v' => (int)$version->version,
            'n' => $m['n'], 'copy' => $this->view()->copy_name('module', $m['n'], (int)$version->version),
            'hash' => \local_crea\output\validation_view::short((string)$version->sha256),
            'disc' => $this->view()->who('disc'), 'ped' => $this->view()->who('ped')]), 'url' => $url->out(false)];
    }
}

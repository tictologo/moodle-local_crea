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
 * «Emitir conformidad» on a component of the transversal design or on a general resource (P6 conf_form,
 * RF-C03-007): the conformity references the version of the component; the first one on a content fixes its
 * copy (S16-2). Reading or opening the component never approves (RN-012).
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class conformity_form extends validation_modal_form {
    /** @var string[] Component => space of «Diseño». */
    private const SPACES = ['presentation' => 'pres', 'evaluation' => 'eval', 'guide' => 'guide'];

    /**
     * Only the person who gives this conformity (RN-003, RN-006).
     */
    protected function check_access_for_dynamic_submission(): void {
        access_service::authorize(validation_service::ROLES[$this->role()], $this->projectid());
    }

    /**
     * Component of the request, or '' for a general resource.
     *
     * @return string
     */
    private function kind(): string {
        $kind = (string)$this->optional_param('kind', '', PARAM_ALPHA);
        return in_array($kind, validation_service::COMPONENTS, true) ? $kind : '';
    }

    /**
     * General resource of the request.
     *
     * @return \stdClass|null
     */
    private function need(): ?\stdClass {
        global $DB;
        $uuid = (string)$this->optional_param('need', '', PARAM_ALPHANUMEXT);
        if ($uuid === '') {
            return null;
        }
        $need = $DB->get_record('local_crea_need', ['uuid' => $uuid, 'projectid' => $this->projectid()]);
        return $need && $need->moduleid === null ? $need : null;
    }

    /**
     * Page URL: the space of «Diseño».
     *
     * @return \moodle_url
     */
    protected function get_page_url_for_dynamic_submission(): \moodle_url {
        return new \moodle_url('/local/crea/project.php', ['id' => $this->projectid(), 'tab' => 'design',
            'space' => self::SPACES[$this->kind()] ?? 'gen']);
    }

    /**
     * Form definition.
     */
    protected function definition() {
        $mform = $this->_form;
        $this->add_hidden();
        foreach (['kind' => PARAM_ALPHA, 'need' => PARAM_ALPHANUMEXT] as $field => $type) {
            $mform->addElement('hidden', $field);
            $mform->setType($field, $type);
        }
        $role = $this->role();
        $kind = $this->kind();
        $need = $this->need();
        if ($kind === '' && !$need) {
            return;
        }
        $state = $kind !== '' ? validation_service::component_state($this->projectid(), $kind)
            : validation_service::need_state($need);
        $mform->addElement('html', \html_writer::tag('p', s(get_string('val_conf_intro_' . $role, 'local_crea'))));
        $this->meta([
            get_string('val_m_component', 'local_crea') => $kind !== '' ? get_string('val_comp_' . $kind, 'local_crea')
                : get_string('val_comp_resource', 'local_crea', $need->title),
            get_string('val_m_version', 'local_crea') => get_string('val_version_n', 'local_crea', (int)$state['number']),
            get_string('val_m_act', 'local_crea') => get_string('val_conformity_' . $role, 'local_crea'),
            get_string('val_m_who', 'local_crea') => $this->actor(),
        ]);
        $this->add_note();
        $this->note('val_conf_note');
    }

    /**
     * Current data.
     */
    public function set_data_for_dynamic_submission(): void {
        $need = $this->need();
        $this->set_data($this->hidden_data() + ['kind' => $this->kind(), 'need' => $need ? $need->uuid : '']);
    }

    /**
     * Validation: the component is complete (PA-C03-005B, PA-C03-004B).
     *
     * @param array $data
     * @param array $files
     * @return array
     */
    public function validation($data, $files): array {
        $errors = parent::validation($data, $files);
        $kind = $this->kind();
        if (!isset($errors['stale']) && $kind !== '' && validation_service::component_missing($this->projectid(), $kind)) {
            $errors['decisionnote'] = get_string('rule_componentincomplete', 'local_crea');
        }
        return $errors;
    }

    /**
     * Register the conformity.
     *
     * @return array
     */
    public function process_dynamic_submission() {
        $data = $this->get_data();
        $role = $this->role();
        $kind = $this->kind();
        $note = (string)($data->decisionnote ?? '');
        if ($kind !== '') {
            $result = validation_service::conform_component((int)$data->projectid, (int)$data->revision, $kind, $role, $note);
            $object = get_string('val_comp_' . $kind, 'local_crea');
        } else {
            $need = $this->need();
            if (!$need) {
                throw new \local_crea\local\access\access_denied();
            }
            $result = validation_service::conform_need((int)$data->projectid, (int)$data->revision, $need->uuid, $role, $note);
            $object = $need->title;
        }
        $a = (object)['role' => get_string('val_role_' . $role, 'local_crea'), 'object' => $object,
            'v' => (int)$result['version']->version, 'who' => $this->view()->who($role === 'disc' ? 'ped' : 'disc'),
            'other' => get_string('val_role_' . ($role === 'disc' ? 'ped' : 'disc'), 'local_crea')];
        $done = $kind !== '' ? 'val_conf_approved' : 'val_conf_res_ready';
        $message = get_string('val_conf_done_msg', 'local_crea', $a) . ' '
            . get_string($result['approved'] ? $done : 'val_decided_missing', 'local_crea', $a);
        $url = $this->get_page_url_for_dynamic_submission();
        $url->set_anchor($kind !== '' ? 'local-crea-valh' : 'local-crea-r-' . ($need->uuid ?? ''));
        return ['message' => $message, 'url' => $url->out(false)];
    }
}

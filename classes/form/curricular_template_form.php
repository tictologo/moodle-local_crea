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
use local_crea\local\curricular\curricular_service as cur;
use local_crea\local\template\template_service;

/**
 * «Adoptar otra versión de plantilla» (P3 template_adopt_form, RF-C02-005): a published version other
 * than the current one, the components that need review and the reason. Withdrawn versions are not offered.
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class curricular_template_form extends source_modal_form {
    /**
     * Only the assigned DI of an active project (RN-002, RN-008).
     */
    protected function check_access_for_dynamic_submission(): void {
        access_service::authorize('adopt_template', $this->projectid());
    }

    /**
     * Published versions other than the current one.
     *
     * @return \stdClass[]
     */
    private function options(): array {
        $current = (int)$this->project()->templateid;
        return array_values(array_filter(template_service::adoptable(), fn($t) => (int)$t->id !== $current));
    }

    /**
     * Form definition.
     */
    protected function definition() {
        global $DB;

        $mform = $this->_form;
        $this->add_hidden();
        $project = $this->project();
        $current = (int)$project->templateid > 0 ? $DB->get_record('local_crea_template', ['id' => $project->templateid])
            : null;
        $mform->addElement('static', 'current', '', get_string('cur_tpl_current', 'local_crea', $current
            ? $current->familyname . ' · v' . (int)$current->version : get_string('cur_none', 'local_crea')));
        $options = [];
        foreach ($this->options() as $template) {
            $options[] = $mform->createElement('radio', 'templateid', '', get_string(
                'cur_template_option',
                'local_crea',
                (object)['family' => $template->familyname, 'version' => (int)$template->version,
                'package' => $template->packageref]
            ), (int)$template->id);
        }
        if (!$options) {
            $this->alert('warning', get_string('cur_tpl_noother', 'local_crea'));
        } else {
            $mform->addGroup(
                $options,
                'templategroup',
                get_string('cur_template', 'local_crea'),
                \html_writer::empty_tag('br'),
                false
            );
            $mform->setType('templateid', PARAM_INT);
        }
        $withdrawn = $DB->get_records('local_crea_template', ['status' => 'withdrawn'], 'familyidnumber, version');
        foreach ($withdrawn as $template) {
            $mform->addElement('static', 'withdrawn' . $template->id, '', \html_writer::span(get_string(
                'cur_tpl_withdrawn',
                'local_crea',
                (int)$template->version
            ), 'small text-muted'));
        }
        $scopes = [];
        foreach (cur::TEMPLATE_SCOPES as $scope) {
            $scopes[$scope] = get_string('cur_tplscope_' . $scope, 'local_crea');
        }
        $mform->addElement('select', 'scope', get_string('cur_tpl_scope', 'local_crea'), $scopes);
        $mform->addHelpButton('scope', 'cur_tpl_scope', 'local_crea');
        $mform->addElement('textarea', 'reason', get_string('cur_reason', 'local_crea'), ['rows' => 2]);
        $mform->setType('reason', PARAM_TEXT);
        $mform->addRule('reason', null, 'required', null, 'client');
        $this->note('cur_tpl_note');
    }

    /**
     * Current data.
     */
    public function set_data_for_dynamic_submission(): void {
        $options = $this->options();
        $this->set_data($this->hidden_data() + ['templateid' => $options ? (int)end($options)->id : 0,
            'scope' => 'presentation']);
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
        if (isset($errors['stale'])) {
            return $errors;
        }
        if (empty($data['templateid'])) {
            $errors['templategroup'] = get_string('rule_templatenotadoptable', 'local_crea');
        }
        if (trim((string)($data['reason'] ?? '')) === '') {
            $errors['reason'] = get_string('rule_reasonrequired', 'local_crea');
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
        cur::adopt_other_template(
            (int)$data->projectid,
            (int)$data->revision,
            (int)$data->templateid,
            (string)$data->scope,
            (string)$data->reason
        );
        return $this->done('cur_tpl_done');
    }
}

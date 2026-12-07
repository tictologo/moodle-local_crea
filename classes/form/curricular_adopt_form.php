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
use local_crea\local\curricular\curricular_service as cur;
use local_crea\local\template\template_service;

/**
 * «Adoptar fuente curricular y plantilla» (P3, UI-C02-001, RF-C02-001): the assigned DI confirms the
 * correspondence of the package or the transcription and chooses a published template version.
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class curricular_adopt_form extends \core_form\dynamic_form {
    /** @var \stdClass|null Project, read once. */
    private ?\stdClass $project = null;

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
        return new \moodle_url('/local/crea/syllabus.php', ['id' => $this->projectid()]);
    }

    /**
     * Only the assigned DI of an active project (RN-002, RN-008).
     */
    protected function check_access_for_dynamic_submission(): void {
        access_service::authorize('adopt_source', $this->projectid());
    }

    /**
     * Project id of the request.
     *
     * @return int
     */
    private function projectid(): int {
        return (int)$this->optional_param('projectid', 0, PARAM_INT);
    }

    /**
     * The project.
     *
     * @return \stdClass
     */
    private function project(): \stdClass {
        global $DB;
        if ($this->project === null) {
            $this->project = $DB->get_record('local_crea_project', ['id' => $this->projectid()], '*', MUST_EXIST);
        }
        return $this->project;
    }

    /**
     * Form definition.
     */
    protected function definition() {
        global $USER;

        $mform = $this->_form;
        foreach (['projectid', 'packageversion', 'revision'] as $field) {
            $mform->addElement('hidden', $field);
            $mform->setType($field, PARAM_INT);
        }
        $project = $this->project();
        if ($project->origin === 'syllabus') {
            $copy = cur::latest_package($project, (int)$USER->id);
            if (!$copy) {
                $this->alert('warning', get_string('cur_pkg_unavailable', 'local_crea'));
            } else {
                $model = cur::model(null, $copy);
                $this->row('cur_row_package', get_string('cur_row_package_v', 'local_crea', (object)['code' => $copy->requestcode,
                    'version' => $copy->version]));
                $this->row('cur_row_course', trim($model['code'] . ' · ' . $model['program'], ' ·'));
                $this->row('cur_row_project', $project->code . ' · ' . $project->title);
                $this->row('cur_row_modules', get_string('cur_row_modules_n', 'local_crea', count($model['modules'])));
                if ((int)$this->optional_param('packageversion', 0, PARAM_INT) !== $copy->version) {
                    $this->alert('warning', get_string('rule_packagestale', 'local_crea'));
                }
            }
            $check = get_string('cur_check_package', 'local_crea');
        } else {
            $row = cur::current((int)$project->id);
            $missing = cur::missing($row);
            if ($missing) {
                $this->alert('danger', get_string('rule_sourceincomplete', 'local_crea', implode(', ', array_map(
                    fn($key) => get_string('cur_field_' . $key, 'local_crea'),
                    $missing
                ))));
            }
            if ($row) {
                $fields = cur::fields($row);
                $absent = array_map(
                    fn($k) => get_string('cur_field_' . $k, 'local_crea'),
                    array_keys(array_filter($fields, fn($f) => $f['absent']))
                );
                $this->row('cur_row_version', (string)$row->docversion);
                $this->row('cur_row_absent', $absent ? implode(', ', $absent) : get_string('cur_none', 'local_crea'));
            }
            $check = get_string('cur_check_manual', 'local_crea');
        }
        $mform->addElement('advcheckbox', 'correspondence', '', $check);

        $templates = template_service::adoptable();
        if (!$templates) {
            $this->alert('warning', get_string('cur_notemplates', 'local_crea'));
        } else {
            $options = [];
            foreach ($templates as $template) {
                $options[] = $mform->createElement('radio', 'templateid', '', get_string(
                    'cur_template_option',
                    'local_crea',
                    (object)['family' => $template->familyname, 'version' => (int)$template->version,
                    'package' => $template->packageref]
                ), (int)$template->id);
            }
            $mform->addGroup(
                $options,
                'templategroup',
                get_string('cur_template', 'local_crea'),
                \html_writer::empty_tag('br'),
                false
            );
            $mform->setType('templateid', PARAM_INT);
        }
        $mform->addElement('static', 'note', '', \html_writer::span(
            get_string('cur_adopt_note', 'local_crea'),
            'small text-muted'
        ));
    }

    /**
     * A read-only row.
     *
     * @param string $label
     * @param string $value
     */
    private function row(string $label, string $value): void {
        $this->_form->addElement('static', $label, get_string($label, 'local_crea'), s($value));
    }

    /**
     * An alert in the form.
     *
     * @param string $tone
     * @param string $text
     */
    private function alert(string $tone, string $text): void {
        $this->_form->addElement('html', \html_writer::div(s($text), 'alert alert-' . $tone, ['role' => 'alert']));
    }

    /**
     * Current data.
     */
    public function set_data_for_dynamic_submission(): void {
        $templates = template_service::adoptable();
        $this->set_data([
            'projectid' => $this->projectid(),
            'packageversion' => (int)$this->optional_param('packageversion', 0, PARAM_INT),
            'revision' => (int)$this->project()->revision,
            'correspondence' => 0,
            'templateid' => $templates ? (int)reset($templates)->id : 0,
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
        if (empty($data['correspondence'])) {
            $errors['correspondence'] = get_string('rule_correspondencerequired', 'local_crea');
        }
        if (empty($data['templateid'])) {
            $errors['templategroup'] = get_string('rule_templatenotadoptable', 'local_crea');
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
        if ($this->project()->origin === 'syllabus') {
            cur::adopt_package(
                (int)$data->projectid,
                (int)$data->revision,
                (int)$data->packageversion,
                (int)$data->templateid,
                !empty($data->correspondence)
            );
        } else {
            cur::adopt_manual(
                (int)$data->projectid,
                (int)$data->revision,
                (int)$data->templateid,
                !empty($data->correspondence)
            );
        }
        return ['message' => get_string('cur_adopted', 'local_crea'),
            'url' => (new \moodle_url('/local/crea/syllabus.php', ['id' => (int)$data->projectid]))->out(false)];
    }
}

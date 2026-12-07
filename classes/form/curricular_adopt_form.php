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
        $posted = $this->optional_param('revision', null, PARAM_INT);
        if ($posted !== null && (int)$posted !== (int)$project->revision) {
            // The project changed in another tab: say so first (Antigravity S10, 5.3).
            $mform->addElement('static', 'stale', '', '');
        }
        $adopted = cur::adopted((int)$project->id);
        if ($adopted) {
            $mform->addElement('hidden', 'later', 1);
            $mform->setType('later', PARAM_INT);
        }
        if ($project->origin === 'syllabus') {
            $copy = cur::latest_package($project, (int)$USER->id);
            if (!$copy) {
                $this->alert('warning', get_string('cur_pkg_unavailable', 'local_crea'));
            } else if ($adopted) {
                // A later version of the package: compare, then adopt with reason and impact (RF-C02-003).
                $this->compare($adopted, cur::model(null, $copy), (int)$adopted->packageversion, $copy->version);
                if ((int)$this->optional_param('packageversion', 0, PARAM_INT) !== $copy->version) {
                    $this->alert('warning', get_string('rule_packagestale', 'local_crea'));
                }
                $mform->addElement('textarea', 'reason', get_string('cur_newver_reason', 'local_crea'), ['rows' => 3]);
                $mform->setType('reason', PARAM_TEXT);
                $mform->addRule('reason', null, 'required', null, 'client');
                $mform->addElement('static', 'reasonhelp', '', \html_writer::span(
                    get_string('cur_newver_reasonhelp', 'local_crea'),
                    'small text-muted'
                ));
                return;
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
            $row = cur::draft((int)$project->id);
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
                if ($adopted && !$missing) {
                    $this->row('cur_row_reason', (string)$row->reason);
                    $this->compare($adopted, cur::model($row), (int)$adopted->version, (int)$row->version);
                }
            }
            $check = get_string('cur_check_manual', 'local_crea');
        }
        $mform->addElement('advcheckbox', 'correspondence', '', $check);
        if ($adopted) {
            // A later version keeps the template; another one is adopted expressly (RF-C02-005).
            $this->row('cur_row_template', get_string('cur_template_kept', 'local_crea'));
            return;
        }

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
     * Comparison with the adopted version and its effects (P3 «version_compare»).
     *
     * @param \stdClass $adopted
     * @param array $model Newer reading.
     * @param int $old Version shown for the adopted one.
     * @param int $new Version shown for the newer one.
     */
    private function compare(\stdClass $adopted, array $model, int $old, int $new): void {
        global $OUTPUT;

        $compare = cur::compare($adopted, $model);
        $effects = [];
        foreach ($compare['modules'] as $module) {
            $effects[] = ['cls' => $module['changed'] ? 'r' : 'k',
                'object' => get_string('cur_module', 'local_crea', $module['n']) . ($module['title'] !== ''
                    ? ' · ' . $module['title'] : ''),
                'text' => get_string($module['changed'] ? 'cur_fx_review' : 'cur_fx_keep', 'local_crea')];
        }
        $this->_form->addElement('html', $OUTPUT->render_from_template('local_crea/version_compare', [
            'old' => $old,
            'new' => $new,
            'rows' => $compare['rows'],
            'hasrows' => (bool)$compare['rows'],
            'effects' => $effects,
        ]));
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
            'later' => cur::adopted($this->projectid()) ? 1 : 0,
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
        if ((int)($data['revision'] ?? 0) !== (int)$this->project()->revision) {
            return ['stale' => get_string('rule_stale', 'local_crea')];
        }
        $later = (bool)cur::adopted($this->projectid());
        $package = $this->project()->origin === 'syllabus';
        if (empty($data['correspondence']) && !($later && $package)) {
            $errors['correspondence'] = get_string('rule_correspondencerequired', 'local_crea');
        }
        if (empty($data['templateid']) && !$later) {
            $errors['templategroup'] = get_string('rule_templatenotadoptable', 'local_crea');
        }
        if ($later && $package && trim((string)($data['reason'] ?? '')) === '') {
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
        if ($this->project()->origin === 'syllabus') {
            cur::adopt_package(
                (int)$data->projectid,
                (int)$data->revision,
                (int)($data->packageversion ?? 0),
                (int)($data->templateid ?? 0),
                !empty($data->correspondence),
                (string)($data->reason ?? '')
            );
        } else {
            cur::adopt_manual(
                (int)$data->projectid,
                (int)$data->revision,
                (int)($data->templateid ?? 0),
                !empty($data->correspondence)
            );
        }
        return ['message' => get_string('cur_adopted', 'local_crea'),
            'url' => (new \moodle_url('/local/crea/syllabus.php', ['id' => (int)$data->projectid]))->out(false)];
    }
}

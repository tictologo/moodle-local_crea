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

use local_crea\local\design\activity_service;
use local_crea\output\ficha;

/**
 * «Nueva lección» and «Editar especificación» of a lesson of Explora (P4 unit_form, RF-C03-002).
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class lesson_form extends design_modal_form {
    /** @var \stdClass|null|false Lesson being edited: null = not read yet, false = a new one. */
    private $lesson = null;

    /**
     * The lesson of the request, or null to add one.
     *
     * @return \stdClass|null
     */
    private function lesson(): ?\stdClass {
        global $DB;
        if ($this->lesson === null) {
            $this->lesson = false;
            $module = $this->module();
            if ($this->activityuuid() !== '' && $module) {
                $this->lesson = $DB->get_record_sql(
                    "SELECT a.* FROM {local_crea_activity} a JOIN {local_crea_module} m ON m.id = a.moduleid
                      WHERE a.uuid = ? AND m.uuid = ? AND m.projectid = ? AND a.status = 'active' AND a.modkind = 'lesson'",
                    [$this->activityuuid(), $module['key'], $this->projectid()]
                ) ?: false;
            }
        }
        return $this->lesson ?: null;
    }

    /**
     * Form definition.
     */
    protected function definition() {
        global $DB;
        $mform = $this->_form;
        $this->add_hidden();
        $module = $this->module();
        if (!$module || ($this->activityuuid() !== '' && !$this->lesson())) {
            $this->alert('danger', get_string('rule_designnotfound', 'local_crea'));
            return;
        }
        $mform->addElement('text', 'title', get_string('design_lesson_title', 'local_crea'), ['size' => 60]);
        $mform->setType('title', PARAM_TEXT);
        $mform->addRule('title', null, 'required', null, 'client');
        $mform->addRule('title', get_string('maximumchars', '', 255), 'maxlength', 255, 'client');
        $mform->addElement('textarea', 'intention', get_string('design_intention', 'local_crea'), ['rows' => 3]);
        $mform->setType('intention', PARAM_TEXT);
        $mform->addRule('intention', null, 'required', null, 'client');
        $mform->addElement('float', 'hours', get_string('design_hours', 'local_crea'));
        $mform->addRule('hours', null, 'required', null, 'client');
        $moduleid = (int)$module['id'];
        $used = array_sum(activity_service::route($moduleid)) - ($this->lesson() ? (int)$this->lesson()->hours : 0);
        $free = $module['hours'] !== null ? ficha::hours(max(0, (int)$module['hours'] - $used)) : '—';
        $mform->addElement('static', 'free', '', \html_writer::span(
            get_string('design_free', 'local_crea', $free),
            'small text-muted'
        ));
        $mform->addElement('textarea', 'orientation', get_string('design_orientation', 'local_crea'), ['rows' => 3]);
        $mform->setType('orientation', PARAM_TEXT);
        $mform->addElement('static', 'orientnote', '', \html_writer::span(get_string(
            'design_orientation_note',
            'local_crea'
        ), 'small text-muted'));
        if ($this->activityuuid() !== '') {
            $this->add_change_record(['editorial', 'didactic', 'tutoring']);
        } else {
            $this->add_change_record(['didactic']);
        }
    }

    /**
     * Current data.
     */
    public function set_data_for_dynamic_submission(): void {
        $lesson = $this->lesson();
        $this->set_data($this->hidden_data() + ($lesson ? ['title' => $lesson->title, 'intention' => $lesson->intention,
            'hours' => (int)$lesson->hours / 100, 'orientation' => (string)$lesson->orientation] : []));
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
        foreach (['title', 'intention'] as $field) {
            if (trim((string)($data[$field] ?? '')) === '') {
                $errors[$field] = get_string('rule_designincomplete', 'local_crea');
            }
        }
        if ($error = self::hours_error($data['hours'] ?? null)) {
            $errors['hours'] = $error;
        }
        return $this->validate_change($data, $errors);
    }

    /**
     * Save.
     *
     * @return array
     */
    public function process_dynamic_submission() {
        $data = $this->get_data();
        $lesson = activity_service::save_lesson(
            (int)$data->projectid,
            (int)$data->revision,
            $this->moduleuuid(),
            $this->activityuuid(),
            ['title' => $data->title, 'intention' => $data->intention,
            'hours' => self::hundredths($data->hours),
            'orientation' => $data->orientation ?? ''],
            $this->change_data($data)
        );
        return $this->back(
            $this->activityuuid() === '' ? 'design_lesson_added' : 'design_lesson_saved',
            'explore',
            ['open' => $lesson->uuid]
        );
    }
}

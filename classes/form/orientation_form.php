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

/**
 * «Orientación para el tutor» of an activity, edited in its origin (P4, RF-C03-001): the tutoring guide
 * reads this text and has no copy of its own.
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class orientation_form extends design_modal_form {
    /**
     * The activity of the request inside the module and project, or null.
     *
     * @return \stdClass|null
     */
    private function activity(): ?\stdClass {
        global $DB;
        return $DB->get_record_sql(
            "SELECT a.* FROM {local_crea_activity} a JOIN {local_crea_module} m ON m.id = a.moduleid
              WHERE a.uuid = ? AND m.uuid = ? AND m.projectid = ? AND a.status = 'active'",
            [$this->activityuuid(), $this->moduleuuid(), $this->projectid()]
        ) ?: null;
    }

    /**
     * Form definition.
     */
    protected function definition() {
        $mform = $this->_form;
        $this->add_hidden();
        $activity = $this->activity();
        if (!$activity) {
            $this->alert('danger', get_string('rule_designnotfound', 'local_crea'));
            return;
        }
        $mform->addElement('static', 'activitytitle', '', \html_writer::span(s($activity->title), 'small text-muted'));
        $mform->addElement('textarea', 'orientation', get_string('design_orientation_one', 'local_crea'), ['rows' => 4]);
        $mform->setType('orientation', PARAM_TEXT);
        $mform->addRule('orientation', null, 'required', null, 'client');
        $this->note('design_orientation_guide');
        $this->add_change_record(['editorial', 'tutoring']);
    }

    /**
     * Current data.
     */
    public function set_data_for_dynamic_submission(): void {
        $activity = $this->activity();
        $this->set_data($this->hidden_data() + ['orientation' => $activity ? (string)$activity->orientation : '']);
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
        if (!isset($errors['stale']) && trim((string)($data['orientation'] ?? '')) === '') {
            $errors['orientation'] = get_string('rule_orientationrequired', 'local_crea');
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
        $activity = activity_service::save_orientation(
            (int)$data->projectid,
            (int)$data->revision,
            $this->activityuuid(),
            (string)$data->orientation,
            $this->change_data($data)
        );
        return $this->back('design_orientation_saved', $activity->moment === 'explore' ? 'explore'
            : ($activity->moment === 'share' ? 'share' : 'show'), ['open' => $activity->uuid, 'sub' => 'ori']);
    }
}

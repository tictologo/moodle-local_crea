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
use local_crea\local\design\evaluation_service;

/**
 * «Contribuciones» of the integral matrix (P5 contrib_form, RF-C03-004, HU-C03-004): the contribution of an
 * activity of Comparte or Demuestra to each objective of the matrix, written in the activity of origin.
 * The evaluation itself is changed in the activity, never here (RN-016).
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class contributions_form extends design_modal_form {
    /** @var \stdClass|null|false Activity of the request: null = not read yet, false = not found. */
    private $activity = null;

    /**
     * The activity of the request, of Comparte or Demuestra of an active module of the project.
     *
     * @return \stdClass|null With the module number in ->n.
     */
    private function activity(): ?\stdClass {
        global $DB;
        if ($this->activity === null) {
            $this->activity = false;
            if ($this->activityuuid() !== '') {
                $this->activity = $DB->get_record_sql(
                    "SELECT a.*, m.uuid AS moduleuuid, m.sortorder AS msort
                       FROM {local_crea_activity} a JOIN {local_crea_module} m ON m.id = a.moduleid
                      WHERE a.uuid = ? AND m.projectid = ? AND a.status = 'active' AND m.status = 'active'
                            AND a.moment IN ('share', 'demonstrate')",
                    [$this->activityuuid(), $this->projectid()]
                ) ?: false;
            }
            if ($this->activity) {
                // Number of the module in the route, as the matrix shows it.
                $modules = $DB->get_fieldset_sql(
                    "SELECT uuid FROM {local_crea_module} WHERE projectid = ? AND status = 'active' ORDER BY sortorder, id",
                    [$this->projectid()]
                );
                $this->activity->n = (int)array_search($this->activity->moduleuuid, $modules, true) + 1;
            }
        }
        return $this->activity ?: null;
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
        $moment = $activity->moment === 'demonstrate' ? 'show' : 'share';
        $mform->addElement('html', \html_writer::tag('p', get_string('eval_contrib_intro', 'local_crea')));
        $mform->addElement('html', \html_writer::tag('p', get_string('eval_contrib_origin', 'local_crea', (object)[
            'n' => $activity->n, 'moment' => get_string('stage_m_' . $moment, 'local_crea'), 'title' => s($activity->title),
            'evaluative' => get_string('design_evaluative_' . $activity->evaluative, 'local_crea')]), ['class' => 'small']));
        $this->add_weight_fields();
        $foreign = $this->foreign();
        if ($foreign) {
            // A contribution to an objective that is no longer in the adopted source is withdrawn here (S14-2).
            $this->_form->addElement('advcheckbox', 'dropforeign', '', get_string(
                'eval_contrib_dropforeign',
                'local_crea',
                evaluation_service::points(array_sum($foreign))
            ));
        }
    }

    /**
     * Contributions of the activity to objectives that are no longer columns of the matrix.
     *
     * @return int[] Objective UUID => hundredths.
     */
    private function foreign(): array {
        $activity = $this->activity();
        if (!$activity) {
            return [];
        }
        $columns = array_column($this->objectives(), 'uuid', 'uuid');
        return array_diff_key(activity_service::contributions((int)$activity->id), $columns);
    }

    /**
     * Current contributions of the activity.
     */
    public function set_data_for_dynamic_submission(): void {
        $activity = $this->activity();
        $this->set_data($this->hidden_data()
            + ($activity ? $this->weight_data(activity_service::contributions((int)$activity->id)) : []));
    }

    /**
     * Validation as P5 checkW: numbers from 0 to 100 and nothing for an activity that is not summative.
     *
     * @param array $data
     * @param array $files
     * @return array
     */
    public function validation($data, $files): array {
        $errors = parent::validation($data, $files);
        if (isset($errors['stale']) || !$this->activity()) {
            return $errors;
        }
        return $errors + $this->weight_errors(
            $data,
            (string)$this->activity()->evaluative,
            activity_service::contributions((int)$this->activity()->id)
        );
    }

    /**
     * Save in the activity of origin; back to the matrix, which says whether it is consistent now.
     *
     * @return array
     */
    public function process_dynamic_submission() {
        $data = $this->get_data();
        activity_service::save_contributions(
            (int)$data->projectid,
            (int)$data->revision,
            $this->activityuuid(),
            $this->weights_checked($data) + (!empty($data->dropforeign) ? array_map(fn() => 0, $this->foreign()) : [])
        );
        $ok = evaluation_service::state($this->projectid())['ok'];
        return ['message' => get_string($ok ? 'eval_saved_ok' : 'eval_saved_pending', 'local_crea'),
            'url' => (new \moodle_url('/local/crea/project.php', ['id' => $this->projectid(), 'tab' => 'design',
                'space' => 'eval']))->out(false)];
    }
}

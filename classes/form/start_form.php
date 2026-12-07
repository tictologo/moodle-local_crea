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
use local_crea\local\calendar\calendar_service as cal;
use local_crea\local\project\project_service;
use local_crea\local\project\start_service;

/**
 * «Inicio de desarrollo» (P2 start_check, RF-C01-003, PA-C01-003A/B): the assigned DI reviews the entry
 * conditions, each read from its origin, and confirms. Nothing starts while one fails.
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class start_form extends source_modal_form {
    /**
     * Page URL: the projects of the DI.
     *
     * @return \moodle_url
     */
    protected function get_page_url_for_dynamic_submission(): \moodle_url {
        return new \moodle_url('/local/crea/index.php', ['view' => 'mine']);
    }

    /**
     * Only the assigned DI of a programmed project (RN-002, RN-008). The leader gets the generic denial.
     */
    protected function check_access_for_dynamic_submission(): void {
        access_service::authorize('start_development', $this->projectid());
    }

    /**
     * Form definition.
     */
    protected function definition() {
        global $OUTPUT;

        $mform = $this->_form;
        $this->add_hidden();
        $project = $this->project();
        $conds = [];
        foreach (start_service::conditions($project) as $key => $condition) {
            $conds[] = [
                'label' => get_string('start_cond_' . $key, 'local_crea'),
                'detail' => self::detail($key, $condition),
                'pass' => $condition['pass'],
                'fix' => $condition['pass'] ? '' : get_string('start_fix_' . ($condition['why'] ?? $key), 'local_crea'),
            ];
        }
        $start = project_service::commitments((int)$project->id)['startplanned'] ?? null;
        $planned = $start && (int)$start->datecurrent ? userdate(
            (int)$start->datecurrent,
            get_string('strftimedate', 'langconfig'),
            cal::TIMEZONE
        ) : get_string('nodate', 'local_crea');
        $mform->addElement('html', $OUTPUT->render_from_template('local_crea/start_check', [
            'conds' => $conds,
            'blocked' => (bool)array_filter($conds, fn($c) => !$c['pass']),
            'notes' => [get_string('start_note_planned', 'local_crea', $planned), get_string('start_note_record', 'local_crea')],
        ]));
        $mform->addElement('static', 'conditions', '', '');
    }

    /**
     * Detail of a condition.
     *
     * @param string $key
     * @param array $condition
     * @return string
     */
    private static function detail(string $key, array $condition): string {
        $a = $condition['a'] ?? null;
        switch ($key) {
            case 'people':
                return $condition['pass'] ? get_string('start_detail_people', 'local_crea')
                    : get_string('start_detail_people_missing', 'local_crea', $a);
            case 'source':
                return $a ? get_string('start_detail_source', 'local_crea', $a) : get_string('start_detail_nosource', 'local_crea');
            case 'record':
                return !$condition['pass'] ? get_string('start_detail_record_pending', 'local_crea')
                    : ($a !== '' ? get_string('start_detail_absent', 'local_crea', $a)
                    : get_string('start_detail_noabsent', 'local_crea'));
            case 'template':
                return $a ? get_string('start_detail_template', 'local_crea', $a)
                    : get_string('start_detail_notemplate', 'local_crea');
            case 'programming':
                return $condition['pass'] ? get_string('start_detail_programming', 'local_crea') : (string)$a;
            default:
                return $condition['pass'] ? get_string('start_detail_noimpediment', 'local_crea') : (string)$a;
        }
    }

    /**
     * Current data.
     */
    public function set_data_for_dynamic_submission(): void {
        $this->set_data($this->hidden_data());
    }

    /**
     * Validation: nothing starts while a condition fails (PA-C01-003B).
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
        if (start_service::failing($this->project())) {
            $errors['conditions'] = get_string('start_cannot', 'local_crea');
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
        start_service::start((int)$data->projectid, (int)$data->revision);
        return ['message' => get_string('start_done', 'local_crea'),
            'url' => (new \moodle_url('/local/crea/syllabus.php', ['id' => (int)$data->projectid]))->out(false)];
    }
}

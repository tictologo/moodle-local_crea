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
 * «Nueva página» and «Editar página NN» of a lesson (P4 page_form, RF-C03-002): the edition is direct
 * from the row of the page, without a third drop-down. A new page goes at the end; editing never moves it.
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class page_form extends design_modal_form {
    /**
     * UUID of the page of the request; empty to add one.
     *
     * @return string
     */
    private function pageuuid(): string {
        return (string)$this->optional_param('page', '', PARAM_ALPHANUMEXT);
    }

    /**
     * The lesson of the request inside the module and project, or null.
     *
     * @return \stdClass|null
     */
    private function lesson(): ?\stdClass {
        global $DB;
        return $DB->get_record_sql(
            "SELECT a.* FROM {local_crea_activity} a JOIN {local_crea_module} m ON m.id = a.moduleid
              WHERE a.uuid = ? AND m.uuid = ? AND m.projectid = ? AND a.status = 'active' AND a.modkind = 'lesson'",
            [$this->activityuuid(), $this->moduleuuid(), $this->projectid()]
        ) ?: null;
    }

    /**
     * Pages of the lesson and the position of the one edited (0 = a new one).
     *
     * @param \stdClass $lesson
     * @return array [pages, position, page or null]
     */
    private function position(\stdClass $lesson): array {
        $pages = activity_service::pages((int)$lesson->id);
        foreach ($pages as $i => $page) {
            if ($page->uuid === $this->pageuuid()) {
                return [$pages, $i + 1, $page];
            }
        }
        return [$pages, 0, null];
    }

    /**
     * Form definition.
     */
    protected function definition() {
        $mform = $this->_form;
        $this->add_hidden();
        $mform->addElement('hidden', 'page');
        $mform->setType('page', PARAM_ALPHANUMEXT);
        $lesson = $this->lesson();
        [$pages, $position] = $lesson ? $this->position($lesson) : [[], 0];
        if (!$lesson || ($this->pageuuid() !== '' && !$position)) {
            $this->alert('danger', get_string('rule_designnotfound', 'local_crea'));
            return;
        }
        $mform->addElement('text', 'title', get_string('design_page_title', 'local_crea'), ['size' => 60]);
        $mform->setType('title', PARAM_TEXT);
        $mform->addRule('title', null, 'required', null, 'client');
        $mform->addRule('title', get_string('maximumchars', '', 255), 'maxlength', 255, 'client');
        $mform->addElement('textarea', 'intention', get_string('design_page_intention', 'local_crea'), ['rows' => 2]);
        $mform->setType('intention', PARAM_TEXT);
        $mform->addRule('intention', null, 'required', null, 'client');
        $themes = ['' => get_string('design_notheme', 'local_crea')];
        foreach (activity_service::themes($this->projectid(), $this->moduleuuid()) as $theme) {
            $themes[$theme] = $theme;
        }
        // The theme the page already has stays offered even if a later source no longer lists it.
        $current = $position ? (string)$pages[$position - 1]->theme : '';
        if ($current !== '' && !isset($themes[$current])) {
            $themes[$current] = $current;
        }
        $mform->addElement('select', 'theme', get_string('design_theme', 'local_crea'), $themes);
        // Linking resources is characterising needs, which is C04 (after the MVP, S12-5).
        $mform->addElement(
            'static',
            'resource',
            get_string('design_resource', 'local_crea'),
            get_string('design_resource_none', 'local_crea')
        );
        $total = $position ? count($pages) : count($pages) + 1;
        $mform->addElement('static', 'where', '', \html_writer::span(get_string(
            'design_page_where',
            'local_crea',
            (object)['lesson' => s($lesson->title), 'pos' => $position ?: $total, 'total' => $total]
        ), 'small text-muted'));
        $this->add_change_record($this->pageuuid() !== '' ? ['editorial', 'didactic'] : ['didactic']);
    }

    /**
     * Current data.
     */
    public function set_data_for_dynamic_submission(): void {
        $lesson = $this->lesson();
        $page = $lesson ? $this->position($lesson)[2] : null;
        $this->set_data($this->hidden_data() + ['page' => $this->pageuuid()] + ($page ? ['title' => $page->title,
            'intention' => $page->intention, 'theme' => (string)$page->theme] : []));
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
                $errors[$field] = get_string('rule_pageincomplete', 'local_crea');
            }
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
        $page = activity_service::save_page(
            (int)$data->projectid,
            (int)$data->revision,
            $this->activityuuid(),
            $this->pageuuid(),
            ['title' => $data->title, 'intention' => $data->intention, 'theme' => $data->theme ?? ''],
            $this->change_data($data)
        );
        return $this->back(
            $this->pageuuid() === '' ? 'design_page_added' : 'design_page_saved',
            'explore',
            ['open' => $this->activityuuid(), 'sub' => 'pag', 'hl' => $page->uuid]
        );
    }
}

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

use local_crea\local\design\transversal_service;

/**
 * One page of «Conoce tu ruta de aprendizaje» (P5 text_form, RF-C03-005): the text the student will read.
 * A page is never left empty (PA-C03-005B); in the route page the list of activities is read from the modules.
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class presentation_form extends transversal_modal_form {
    /**
     * Space of the form.
     *
     * @return string
     */
    protected function space(): string {
        return 'pres';
    }

    /**
     * Key of the page of the request, or '' when it is not one of the five.
     *
     * @return string
     */
    private function pagekey(): string {
        $page = (string)$this->optional_param('page', '', PARAM_ALPHA);
        return in_array($page, transversal_service::PAGES, true) ? $page : '';
    }

    /**
     * Form definition.
     */
    protected function definition() {
        $mform = $this->_form;
        $this->add_hidden();
        $mform->addElement('hidden', 'page');
        $mform->setType('page', PARAM_ALPHA);
        if ($this->pagekey() === '') {
            $this->alert('danger', get_string('rule_designnotfound', 'local_crea'));
            return;
        }
        $mform->addElement('textarea', 'text', get_string('pres_text', 'local_crea'), ['rows' => 6]);
        $mform->setType('text', PARAM_TEXT);
        $mform->addRule('text', null, 'required', null, 'client');
        $this->note($this->pagekey() === transversal_service::ROUTE_PAGE ? 'pres_text_route_help' : 'pres_text_help');
    }

    /**
     * Current data.
     */
    public function set_data_for_dynamic_submission(): void {
        $pages = transversal_service::pages($this->projectid());
        $this->set_data($this->hidden_data() + ['page' => $this->pagekey(), 'text' => $pages[$this->pagekey()] ?? '']);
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
        if (!isset($errors['stale']) && trim((string)($data['text'] ?? '')) === '') {
            $errors['text'] = get_string('rule_pagerequired', 'local_crea');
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
        transversal_service::save_page((int)$data->projectid, (int)$data->revision, $this->pagekey(), (string)$data->text);
        $missing = count(transversal_service::missing((int)$data->projectid, 'presentation'));
        return $this->back_to_space(
            $missing ? 'pres_saved_missing' : 'pres_saved_complete',
            'local-crea-pg-' . $this->pagekey(),
            (object)['page' => get_string('pres_page_' . $this->pagekey(), 'local_crea'), 'missing' => $missing]
        );
    }
}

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
use local_crea\local\structure\structure_service as st;
use local_crea\output\structure_view;

/**
 * Common parts of the modal forms of «Estructura del curso» (P6 struct_form, struct_decide, struct_apply and
 * struct_check, RF-C03-009): the request the person had open, its impact and the way back to the panel. Each
 * form checks the access policy on every request; the service checks it again inside the project lock.
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class structure_modal_form extends validation_modal_form {
    /** @var string Action of the access policy of the form. */
    protected const ACTION = 'apply_structure';

    /** @var string State the request must have, '' for none. */
    protected const STATE = '';

    /**
     * Only who may perform the act (D5, RN-002).
     */
    protected function check_access_for_dynamic_submission(): void {
        access_service::authorize(static::ACTION, $this->projectid());
    }

    /**
     * Page URL: the panel «Estructura del curso».
     *
     * @return \moodle_url
     */
    protected function get_page_url_for_dynamic_submission(): \moodle_url {
        return new \moodle_url(
            '/local/crea/project.php',
            ['id' => $this->projectid(), 'show' => 'structure'],
            'local-crea-structure'
        );
    }

    /**
     * Id of the request the person had open.
     *
     * @return int
     */
    protected function requestid(): int {
        return (int)$this->optional_param('request', 0, PARAM_INT);
    }

    /**
     * The request the person had open, of this project, or null.
     *
     * @return \stdClass|null
     */
    protected function request(): ?\stdClass {
        global $DB;
        return $DB->get_record('local_crea_decision', ['id' => $this->requestid(), 'projectid' => $this->projectid(),
            'kind' => st::KIND]) ?: null;
    }

    /**
     * View of the structure.
     *
     * @return structure_view
     */
    protected function structure(): structure_view {
        global $USER;
        $project = $this->project();
        $row = \local_crea\output\project_rows::export(
            [(int)$project->id => $project],
            \local_crea\local\project\portfolio::cut(),
            'mine',
            new \moodle_url('/local/crea/index.php')
        )[0];
        return new structure_view($project, $row, $this->view(), (int)$USER->id);
    }

    /**
     * Hidden request.
     */
    protected function add_hidden(): void {
        parent::add_hidden();
        $this->_form->addElement('hidden', 'request');
        $this->_form->setType('request', PARAM_INT);
        $this->_form->addElement('static', 'structerr', '', '');
    }

    /**
     * Data of the hidden fields.
     *
     * @return array
     */
    protected function hidden_data(): array {
        return parent::hidden_data() + ['request' => $this->requestid()];
    }

    /**
     * The data of the request as a list and its expected impact (P6 struct_decide).
     *
     * @param \stdClass $request
     * @param bool $meta Whether to list the reasons too.
     */
    protected function add_request(\stdClass $request, bool $meta): void {
        $view = $this->structure();
        if ($meta) {
            $ctx = $view->request($request);
            $this->meta([
                get_string('struct_m_request', 'local_crea') => $ctx['id'] . ' · ' . $ctx['by'] . ' · ' . $ctx['at'],
                get_string('struct_m_reason', 'local_crea') => $ctx['reason'],
                get_string('struct_m_inventory', 'local_crea') => $ctx['inventory'],
                get_string('struct_m_impact', 'local_crea') => $ctx['impact'],
            ]);
        }
        $items = '';
        foreach ($view->impacts($request) as $text) {
            $items .= \html_writer::tag('li', s($text));
        }
        $this->_form->addElement('html', \html_writer::tag(
            'h3',
            s(get_string('struct_impacts', 'local_crea')),
            ['class' => 'local-crea-h3m']
        ) . \html_writer::tag('ul', $items, ['class' => 'local-crea-comps']));
    }

    /**
     * Validation shared: a stale revision, then a request in the state the act needs.
     *
     * @param array $data
     * @param array $files
     * @return array
     */
    public function validation($data, $files): array {
        $errors = parent::validation($data, $files);
        if (isset($errors['stale']) || static::STATE === '') {
            return $errors;
        }
        $request = $this->request();
        if (!$request || $request->status !== static::STATE) {
            $errors['structerr'] = get_string('rule_notpending', 'local_crea');
        }
        return $errors;
    }

    /**
     * Required text of the form.
     *
     * @param array $data
     * @param string $field
     * @param array $errors
     */
    protected static function required(array $data, string $field, array &$errors): void {
        if (trim((string)($data[$field] ?? '')) === '') {
            $errors[$field] = get_string('required');
        } else if (\core_text::strlen(trim((string)$data[$field])) > st::TEXT_MAX) {
            $errors[$field] = get_string('struct_toolong', 'local_crea', st::TEXT_MAX);
        }
    }

    /**
     * Message of a rule of the service.
     *
     * @param rule_exception $e
     * @return string
     */
    protected static function rule(rule_exception $e): string {
        return $e->getMessage();
    }

    /**
     * Where the page goes after the act.
     *
     * @param string $message
     * @return array
     */
    protected function back(string $message): array {
        return ['message' => $message, 'url' => $this->get_page_url_for_dynamic_submission()->out(false)];
    }
}

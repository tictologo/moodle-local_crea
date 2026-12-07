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
use local_crea\local\template\template_service;

/**
 * «Retirar de nuevas adopciones» (P3, UI-C02-002, RF-C02-004): reason required; the projects that use
 * the version keep it.
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class template_withdraw_form extends \core_form\dynamic_form {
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
        return new \moodle_url('/local/crea/templates.php');
    }

    /**
     * Only a leader of the scope, for a published version.
     */
    protected function check_access_for_dynamic_submission(): void {
        access_service::authorize('template_withdraw', 0, (int)$this->optional_param('scopeid', 0, PARAM_INT));
        if (!$this->row() || $this->row()->status !== 'published') {
            throw new rule_exception('templatestale');
        }
    }

    /**
     * The version being withdrawn.
     *
     * @return \stdClass|null
     */
    private function row(): ?\stdClass {
        global $DB;
        $id = (int)$this->optional_param('templateid', 0, PARAM_INT);
        return $DB->get_record('local_crea_template', ['id' => $id]) ?: null;
    }

    /**
     * Form definition.
     */
    protected function definition() {
        global $DB;

        $mform = $this->_form;
        foreach (['scopeid', 'templateid'] as $field) {
            $mform->addElement('hidden', $field);
            $mform->setType($field, PARAM_INT);
        }
        $row = $this->row();
        if ($row) {
            $others = $DB->count_records_select(
                'local_crea_template',
                'familyidnumber = :family AND status = :status AND id <> :id',
                ['family' => $row->familyidnumber, 'status' => 'published', 'id' => $row->id]
            );
            if ($others === 0) {
                $mform->addElement('html', \html_writer::div(
                    \html_writer::tag('b', get_string('tpl_lastpublished', 'local_crea')) . ' ' .
                    get_string('tpl_lastpublished_text', 'local_crea'),
                    'alert alert-warning',
                    ['role' => 'alert']
                ));
            }
            $count = count(template_service::in_use((int)$row->id));
            $intro = $count ? get_string('tpl_keptby', 'local_crea', $count) : get_string('tpl_keptbynone', 'local_crea');
            // Both texts are language strings.
            $mform->addElement('html', \html_writer::tag('p', $intro . ' ' . get_string('tpl_nomoreoffered', 'local_crea')));
        }
        $mform->addElement('textarea', 'reason', get_string('tpl_reason', 'local_crea'), ['rows' => 3]);
        $mform->setType('reason', PARAM_TEXT);
        $mform->addRule('reason', get_string('rule_reasonrequired', 'local_crea'), 'required', null, 'server');
    }

    /**
     * Current data.
     */
    public function set_data_for_dynamic_submission(): void {
        $this->set_data([
            'scopeid' => (int)$this->optional_param('scopeid', 0, PARAM_INT),
            'templateid' => (int)$this->optional_param('templateid', 0, PARAM_INT),
            'reason' => '',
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
        $row = template_service::withdraw((int)$data->scopeid, (int)$data->templateid, (string)$data->reason);
        return ['message' => get_string('tpl_withdrawn', 'local_crea', (int)$row->version)];
    }
}

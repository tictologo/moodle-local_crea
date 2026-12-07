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
 * «Revisar y publicar» a prepared template version (P3, UI-C02-002, RF-C02-004): the leader reads the
 * package, gives the reference of the institutional act and declares the review.
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class template_publish_form extends \core_form\dynamic_form {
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
     * Only a leader of the scope, for a prepared version.
     */
    protected function check_access_for_dynamic_submission(): void {
        access_service::authorize('template_publish', 0, (int)$this->optional_param('scopeid', 0, PARAM_INT));
        if (!$this->row() || $this->row()->status !== 'prepared') {
            throw new rule_exception('templatestale');
        }
    }

    /**
     * The version being published.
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
        $mform = $this->_form;
        foreach (['scopeid', 'templateid'] as $field) {
            $mform->addElement('hidden', $field);
            $mform->setType($field, PARAM_INT);
        }
        $row = $this->row();
        if ($row) {
            $manifest = template_service::manifest($row);
            $mform->addElement('static', 'family', get_string('tpl_meta_family', 'local_crea'), s($row->familyname));
            $mform->addElement(
                'static',
                'package',
                get_string('tpl_meta_package', 'local_crea'),
                s($row->packageref . ' · v' . $row->version)
            );
            $mform->addElement(
                'static',
                'hash',
                get_string('tpl_meta_hash', 'local_crea'),
                \html_writer::tag('code', s($row->sha256))
            );
            $mform->addElement(
                'static',
                'components',
                get_string('tpl_components', 'local_crea'),
                \html_writer::alist(array_map(fn($c) => s($c['name']), (array)($manifest['components'] ?? [])))
            );
            if (!empty($manifest['changes'])) {
                $mform->addElement(
                    'static',
                    'changes',
                    get_string('tpl_changes', 'local_crea'),
                    \html_writer::alist(array_map('s', (array)$manifest['changes']))
                );
            }
        }
        $mform->addElement('text', 'reference', get_string('tpl_reference', 'local_crea'), ['size' => 60]);
        $mform->setType('reference', PARAM_TEXT);
        $mform->addRule('reference', get_string('rule_referencerequired', 'local_crea'), 'required', null, 'client');
        $mform->addElement('static', 'referencehelp', '', \html_writer::span(
            get_string('tpl_reference_help', 'local_crea'),
            'small text-muted'
        ));
        $mform->addElement('advcheckbox', 'reviewed', '', get_string('tpl_reviewed', 'local_crea'));
        $mform->addElement('static', 'foot', '', \html_writer::span(
            get_string('tpl_publishfoot', 'local_crea'),
            'small text-muted'
        ));
    }

    /**
     * Current data.
     */
    public function set_data_for_dynamic_submission(): void {
        $this->set_data([
            'scopeid' => (int)$this->optional_param('scopeid', 0, PARAM_INT),
            'templateid' => (int)$this->optional_param('templateid', 0, PARAM_INT),
            'reference' => '',
            'reviewed' => 0,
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
        if (trim((string)($data['reference'] ?? '')) === '') {
            $errors['reference'] = get_string('rule_referencerequired', 'local_crea');
        }
        if (empty($data['reviewed'])) {
            $errors['reviewed'] = get_string('rule_packagereviewed', 'local_crea');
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
        $row = template_service::publish(
            (int)$data->scopeid,
            (int)$data->templateid,
            (string)$data->reference,
            !empty($data->reviewed)
        );
        return ['message' => get_string('tpl_published', 'local_crea', (int)$row->version)];
    }
}

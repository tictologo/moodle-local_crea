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

use local_crea\local\curricular\curricular_service as cur;
use local_crea\local\evidence\file_store;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/formslib.php');

/**
 * «Registro del documento institucional» (P3 manual_form, RF-C02-001, RF-C02-002): the assigned DI
 * transcribes the approved document. Nothing is preloaded; a datum the document does not bring is
 * marked absent. Saving the draft requires nothing; adopting is checked by the service.
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class curricular_manual_form extends \moodleform {
    /**
     * Form definition.
     */
    protected function definition() {
        $mform = $this->_form;
        $mform->addElement('hidden', 'id');
        $mform->setType('id', PARAM_INT);
        $mform->addElement('hidden', 'revision');
        $mform->setType('revision', PARAM_INT);
        $mform->addElement('html', \html_writer::tag('h3', get_string('cur_manual_heading', 'local_crea'), ['class' => 'mt-4']));
        $mform->addElement('html', \html_writer::div(get_string('cur_manual_intro', 'local_crea'), 'local-crea-note'));

        $mform->addElement('header', 'documenthdr', get_string('cur_manual_document', 'local_crea'));
        $mform->setExpanded('documenthdr');
        $mform->addElement('filemanager', 'document', get_string('cur_field_file', 'local_crea') . ' *', null, [
            'subdirs' => 0,
            'maxfiles' => 1,
            'maxbytes' => file_store::limit('curricular_pdf'),
            'accepted_types' => ['.pdf'],
        ]);
        $mform->addElement('static', 'documenthelp', '', \html_writer::span(
            get_string('cur_manual_filehelp', 'local_crea'),
            'small text-muted'
        ));
        $mform->addElement('text', 'docversion', get_string('cur_field_docversion', 'local_crea') . ' *', ['size' => 60]);
        $mform->setType('docversion', PARAM_TEXT);
        $mform->addElement(
            'date_selector',
            'docdate',
            get_string('cur_field_docdate', 'local_crea') . ' *',
            ['optional' => true]
        );
        $mform->addElement('text', 'link', get_string('cur_field_link', 'local_crea'), ['size' => 60]);
        $mform->setType('link', PARAM_URL);
        $mform->addElement('static', 'linkhelp', '', \html_writer::span(
            get_string('cur_manual_linkhelp', 'local_crea'),
            'small text-muted'
        ));

        $groups = ['identhdr' => fn($rule) => $rule['short'], 'contenthdr' => fn($rule) => !$rule['short']];
        foreach ($groups as $header => $filter) {
            $mform->addElement('header', $header, get_string('cur_manual_' . $header, 'local_crea'));
            $mform->setExpanded($header);
            foreach (cur::FIELDS as $key => $rule) {
                if (!$filter($rule)) {
                    continue;
                }
                $label = get_string('cur_field_' . $key, 'local_crea') . ($rule['essential'] ? ' *' : '');
                if (!$rule['essential']) {
                    $mform->addGroup(
                        [
                        $mform->createElement('radio', 'st_' . $key, '', get_string('cur_transcribe', 'local_crea'), 'tr'),
                        $mform->createElement('radio', 'st_' . $key, '', get_string('cur_markabsent', 'local_crea'), 'abs'),
                        ],
                        'stgroup_' . $key,
                        get_string('cur_origin_of', 'local_crea', get_string('cur_field_' . $key, 'local_crea')),
                        ' ',
                        false
                    );
                    $mform->setDefault('st_' . $key, 'tr');
                }
                if ($rule['short']) {
                    $mform->addElement('text', 'f_' . $key, $label, ['size' => 40]);
                } else {
                    $mform->addElement('textarea', 'f_' . $key, $label, ['rows' => $rule['list'] ? 3 : 2, 'cols' => 80]);
                }
                $mform->setType('f_' . $key, PARAM_TEXT);
                if (!$rule['essential']) {
                    $mform->disabledIf('f_' . $key, 'st_' . $key, 'eq', 'abs');
                }
                $help = get_string_manager()->string_exists('cur_help_' . $key, 'local_crea');
                if ($help) {
                    $mform->addElement('static', 'help_' . $key, '', \html_writer::span(
                        get_string('cur_help_' . $key, 'local_crea'),
                        'small text-muted'
                    ));
                }
            }
        }

        $mform->addElement('static', 'required', '', \html_writer::span(
            get_string('cur_manual_required', 'local_crea'),
            'small text-muted'
        ));
        $buttons = [
            $mform->createElement(
                'submit',
                'savedraft',
                get_string('cur_savedraft', 'local_crea'),
                ['class' => 'btn-secondary']
            ),
            $mform->createElement('submit', 'adopt', get_string('cur_adopt_source', 'local_crea')),
        ];
        $mform->addGroup($buttons, 'buttonar', '', ' ', false);
        $mform->closeHeaderBefore('required');
    }

    /**
     * Validation: saving requires nothing, but hours per module must be whole numbers.
     *
     * @param array $data
     * @param array $files
     * @return array
     */
    public function validation($data, $files): array {
        $errors = parent::validation($data, $files);
        if (($data['st_modulehours'] ?? 'tr') !== 'abs') {
            foreach (preg_split('/\R/u', (string)($data['f_modulehours'] ?? '')) as $line) {
                if (trim($line) !== '' && !preg_match('/^\d{1,4}$/', trim($line))) {
                    $errors['f_modulehours'] = get_string('rule_modulehoursinvalid', 'local_crea');
                    break;
                }
            }
        }
        return $errors;
    }

    /**
     * Force the revision the next submission carries: after a save in the same request the posted value
     * would otherwise win over set_data() and the retry would be stale (Antigravity S10, hallazgo 3).
     *
     * @param int $revision
     */
    public function force_revision(int $revision): void {
        $this->_form->setConstant('revision', $revision);
    }

    /**
     * Data of a stored draft for the form.
     *
     * @param \stdClass $project
     * @param \stdClass|null $row
     * @return array
     */
    public static function data_of(\stdClass $project, ?\stdClass $row): array {
        $draftitemid = 0;
        file_prepare_draft_area(
            $draftitemid,
            \context_system::instance()->id,
            file_store::COMPONENT,
            'curricular',
            $row && (int)$row->fileid > 0 ? (int)$row->fileid : null,
            ['subdirs' => 0, 'maxfiles' => 1]
        );
        $data = [
            'id' => (int)$project->id,
            'revision' => (int)$project->revision,
            'document' => $draftitemid,
            'docversion' => $row ? (string)$row->docversion : '',
            'docdate' => $row ? (int)$row->docdate : 0,
            'link' => $row ? (string)$row->link : '',
        ];
        foreach (cur::fields($row) as $key => $field) {
            $data['f_' . $key] = $field['value'];
            $data['st_' . $key] = $field['absent'] ? 'abs' : 'tr';
        }
        return $data;
    }

    /**
     * Data for the service from the submitted form.
     *
     * @param \stdClass $data
     * @return array
     */
    public static function to_service(\stdClass $data): array {
        $fields = [];
        foreach (cur::FIELDS as $key => $rule) {
            $fields[$key] = ['value' => (string)($data->{'f_' . $key} ?? ''),
                'absent' => !$rule['essential'] && ($data->{'st_' . $key} ?? 'tr') === 'abs'];
        }
        return [
            'docversion' => (string)($data->docversion ?? ''),
            'docdate' => (int)($data->docdate ?? 0),
            'link' => (string)($data->link ?? ''),
            'draftitemid' => isset($data->document) ? (int)$data->document : null,
            'fields' => $fields,
        ];
    }
}

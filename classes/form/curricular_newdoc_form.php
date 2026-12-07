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
use local_crea\local\curricular\curricular_service as cur;
use local_crea\local\evidence\file_store;

/**
 * «Incorporar documento nuevo» (P3 new_document_form, RF-C02-003): the file, version, approval date,
 * scope and reason of a new institutional document. It opens a version in preparation; the adopted one
 * keeps ruling until the new one is transcribed and adopted.
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class curricular_newdoc_form extends source_modal_form {
    /**
     * Only the assigned DI of an active project (RN-002, RN-008).
     */
    protected function check_access_for_dynamic_submission(): void {
        access_service::authorize('adopt_source', $this->projectid());
    }

    /**
     * Form definition.
     */
    protected function definition() {
        $mform = $this->_form;
        $this->add_hidden();
        $mform->addElement('filemanager', 'document', get_string('cur_newdoc_file', 'local_crea'), null, [
            'subdirs' => 0,
            'maxfiles' => 1,
            'maxbytes' => file_store::limit('curricular_pdf'),
            'accepted_types' => ['.pdf'],
        ]);
        $mform->addRule('document', null, 'required', null, 'client');
        $mform->addElement('text', 'docversion', get_string('cur_field_docversion', 'local_crea'), ['size' => 30]);
        $mform->setType('docversion', PARAM_TEXT);
        $mform->addRule('docversion', null, 'required', null, 'client');
        $mform->addElement('date_selector', 'docdate', get_string('cur_field_docdate', 'local_crea'));
        $scopes = [];
        foreach (cur::DOCUMENT_SCOPES as $scope) {
            $scopes[$scope] = get_string('cur_scope_' . $scope, 'local_crea');
        }
        $mform->addElement('select', 'scope', get_string('cur_newdoc_scope', 'local_crea'), $scopes);
        $mform->addElement('textarea', 'reason', get_string('cur_reason', 'local_crea'), ['rows' => 2]);
        $mform->setType('reason', PARAM_TEXT);
        $mform->addRule('reason', null, 'required', null, 'client');
        $this->note('cur_newdoc_note');
    }

    /**
     * Current data: an empty draft area.
     */
    public function set_data_for_dynamic_submission(): void {
        $this->set_data($this->hidden_data() + ['document' => file_get_unused_draft_itemid(), 'scope' => 'module']);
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
        foreach (['docversion', 'reason'] as $key) {
            if (trim((string)($data[$key] ?? '')) === '') {
                $errors[$key] = get_string('rule_newdocumentincomplete', 'local_crea');
            }
        }
        $draft = file_get_drafarea_files((int)($data['document'] ?? 0));
        if (empty($draft->list)) {
            $errors['document'] = get_string('rule_newdocumentincomplete', 'local_crea');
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
        cur::new_document((int)$data->projectid, (int)$data->revision, [
            'docversion' => (string)$data->docversion,
            'docdate' => (int)$data->docdate,
            'scope' => (string)$data->scope,
            'reason' => (string)$data->reason,
            'draftitemid' => (int)$data->document,
        ]);
        return $this->done('cur_newdoc_done');
    }
}

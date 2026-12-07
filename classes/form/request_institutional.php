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
use local_crea\local\decision\decision_service;

/**
 * The DI asks the designated supervisor to suspend or cancel the project, with reason, proposal and
 * optional evidence (RF-C01-009, P2 «Solicitud del DI»). One pending request of each kind (RN-023).
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class request_institutional extends schedule_form {
    /**
     * Only the assigned DI.
     */
    protected function check_access_for_dynamic_submission(): void {
        access_service::authorize('request_institutional', $this->projectid());
    }

    /**
     * Form definition.
     */
    protected function definition() {
        $mform = $this->_form;
        $this->add_hidden();
        $mform->addElement('static', 'intro', '', \html_writer::div(
            get_string('instreq_intro', 'local_crea'),
            'small text-muted'
        ));
        $kinds = [];
        foreach (decision_service::REQUESTABLE as $kind) {
            $kinds[$kind] = get_string('instreq_' . $kind, 'local_crea');
        }
        $mform->addElement('select', 'kind', get_string('instreq_kind', 'local_crea'), $kinds);
        $this->add_reason('instreq_reason', 'instreq_reasonhelp');
        $mform->addElement('textarea', 'proposal', get_string('instreq_proposal', 'local_crea'), ['rows' => 2]);
        $mform->setType('proposal', PARAM_TEXT);
        $mform->addElement(
            'filepicker',
            'evidence',
            get_string('instreq_evidence', 'local_crea'),
            null,
            ['maxfiles' => 1, 'subdirs' => 0]
        );
    }

    /**
     * No date in this form.
     *
     * @param array $data
     * @return bool
     */
    protected function checks_date(array $data): bool {
        return false;
    }

    /**
     * Save.
     *
     * @return array
     */
    public function process_dynamic_submission() {
        $data = $this->get_data();
        decision_service::request(
            (int)$data->projectid,
            (int)$data->revision,
            (string)$data->kind,
            (string)$data->reason,
            (string)($data->proposal ?? ''),
            (int)($data->evidence ?? 0)
        );
        return ['message' => get_string('instreq_done', 'local_crea')];
    }
}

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

/**
 * «Revisar y publicar» (P2): the leader reviews the impact of the draft and publishes it as one version.
 * No date moves; whoever coordinates each affected date is asked to confirm or move it (RN-021, PA-C07-004A).
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class calendar_publish_form extends \core_form\dynamic_form {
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
        return new \moodle_url('/local/crea/calendar.php');
    }

    /**
     * Only a leader (D5).
     */
    protected function check_access_for_dynamic_submission(): void {
        access_service::authorize('calendar', 0, (int)$this->optional_param('scopeid', 0, PARAM_INT));
    }

    /**
     * The changes and their impact.
     */
    protected function definition() {
        $mform = $this->_form;
        foreach (['scopeid', 'version'] as $field) {
            $mform->addElement('hidden', $field);
            $mform->setType($field, PARAM_INT);
        }
        $mform->addElement('hidden', 'drafthash');
        $mform->setType('drafthash', PARAM_ALPHANUM);
        $mform->addElement('html', \local_crea\output\calendar_view::impact_html());
    }

    /**
     * Current data: the version the leader reviews.
     */
    public function set_data_for_dynamic_submission(): void {
        $this->set_data(['scopeid' => (int)$this->optional_param('scopeid', 0, PARAM_INT), 'version' => cal::version(),
            'drafthash' => cal::drafts_hash()]);
    }

    /**
     * Publish.
     *
     * @return array
     */
    public function process_dynamic_submission() {
        $data = $this->get_data();
        $version = cal::publish_drafts((int)$data->scopeid, (int)$data->version, (string)$data->drafthash);
        return ['message' => get_string('cal_published', 'local_crea', $version)];
    }
}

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

/**
 * Common parts of the modal forms of the transversal design (P5, UI-C03-003): the same guard as the design
 * of a module (only the assigned DI of a project in development, RN-002, RN-008, RN-023), coming back to
 * the space of «Diseño» where the form was opened.
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class transversal_modal_form extends design_modal_form {
    /**
     * Space of «Diseño» of the form.
     *
     * @return string pres, guide or gen.
     */
    abstract protected function space(): string;

    /**
     * Page URL: the space in the integral view.
     *
     * @return \moodle_url
     */
    protected function get_page_url_for_dynamic_submission(): \moodle_url {
        return new \moodle_url('/local/crea/project.php', ['id' => $this->projectid(), 'tab' => 'design',
            'space' => $this->space()]);
    }

    /**
     * Where the page goes after saving: the space, at the object just saved.
     *
     * @param string $message Language key.
     * @param string $anchor Id of the element to show.
     * @param mixed $a Data for the message.
     * @return array
     */
    protected function back_to_space(string $message, string $anchor, $a = null): array {
        $url = $this->get_page_url_for_dynamic_submission();
        $url->set_anchor($anchor);
        return ['message' => get_string($message, 'local_crea', $a), 'url' => $url->out(false)];
    }
}

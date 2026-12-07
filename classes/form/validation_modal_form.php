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

use local_crea\local\design\module_service;
use local_crea\output\validation_view;

/**
 * Common parts of the modal forms of the validations (P6, UI-C03-004): the project and the revision the
 * person had open, who acts and with which function, and the way back to the review of the module or to the
 * space of «Diseño». Each form checks the access policy on every request; the service checks it once more
 * inside the project lock (RN-008, RN-023).
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class validation_modal_form extends source_modal_form {
    /** @var validation_view|null */
    private ?validation_view $view = null;

    /**
     * Validations of the project, read once.
     *
     * @return validation_view
     */
    protected function view(): validation_view {
        global $USER;
        if ($this->view === null) {
            $project = $this->project();
            $row = \local_crea\output\project_rows::export(
                [(int)$project->id => $project],
                \local_crea\local\project\portfolio::cut(),
                'mine',
                new \moodle_url('/local/crea/index.php')
            )[0];
            $this->view = new validation_view($project, $row, (int)$USER->id);
        }
        return $this->view;
    }

    /**
     * Role of the request: disc or ped (empty for the presentation); any other value is refused.
     *
     * @return string
     */
    protected function role(): string {
        $role = (string)$this->optional_param('role', '', PARAM_ALPHA);
        if ($role !== '' && !in_array($role, ['disc', 'ped'], true)) {
            throw new \local_crea\local\access\access_denied();
        }
        return $role === 'ped' ? 'ped' : 'disc';
    }

    /**
     * The module of a key, as the ficha reads it.
     *
     * @param int $moduleid
     * @return array|null
     */
    protected function module_by_id(int $moduleid): ?array {
        foreach (module_service::read($this->projectid()) as $module) {
            if ($module['id'] === $moduleid) {
                return $module;
            }
        }
        return null;
    }

    /**
     * Name of a module: its title or «Módulo N».
     *
     * @param array $m
     * @return string
     */
    protected static function module_label(array $m): string {
        return get_string('ficha_module_n', 'local_crea', $m['n']) . ($m['title'] ? ' · ' . $m['title'] : '');
    }

    /**
     * «Name · Experto · date» of the person who decides now (P6 fnActor).
     *
     * @return string
     */
    protected function actor(): string {
        global $USER;
        return get_string($this->role() === 'disc' ? 'eval_who_expert' : 'eval_who_supervisor', 'local_crea', fullname($USER))
            . ' · ' . validation_view::date(time());
    }

    /**
     * Read-only data of the act as a list (P6 crea-meta).
     *
     * @param array $rows Label => value, both already plain text.
     */
    protected function meta(array $rows): void {
        $html = '';
        foreach ($rows as $label => $value) {
            $html .= \html_writer::tag('dt', s($label)) . \html_writer::tag('dd', s($value));
        }
        $this->_form->addElement('html', \html_writer::tag('dl', $html, ['class' => 'local-crea-meta']));
    }

    /**
     * Hidden role.
     */
    protected function add_hidden(): void {
        parent::add_hidden();
        $this->_form->addElement('hidden', 'role');
        $this->_form->setType('role', PARAM_ALPHA);
    }

    /**
     * Data of the hidden fields.
     *
     * @return array
     */
    protected function hidden_data(): array {
        return parent::hidden_data() + ['role' => $this->role()];
    }

    /**
     * Optional note of a decision (P6, kept in the act).
     */
    protected function add_note(): void {
        $this->_form->addElement('textarea', 'decisionnote', get_string('val_note', 'local_crea'), ['rows' => 2]);
        $this->_form->setType('decisionnote', PARAM_TEXT);
    }
}

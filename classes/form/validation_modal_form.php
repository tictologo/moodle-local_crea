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
    /**
     * Fields of an observation (P6 obs_fields): object, category, severity, finding and evidence.
     *
     * @param string[] $targets Encoded target => label.
     * @param string[] $categories Category => label, those of the person's function.
     */
    protected function add_obs_fields(array $targets, array $categories): void {
        $mform = $this->_form;
        $mform->addElement('select', 'obstarget', get_string('obs_f_target', 'local_crea'), $targets);
        $mform->addElement('static', 'obstargethelp', '', \html_writer::span(
            get_string('obs_f_target_help', 'local_crea'),
            'small text-muted'
        ));
        $mform->addElement('select', 'obscategory', get_string('obs_f_category', 'local_crea'), $categories);
        $mform->addElement('select', 'obsseverity', get_string('obs_f_severity', 'local_crea'), [
            'blocking' => get_string('obs_sev_blocking', 'local_crea'),
            'recommendation' => get_string('obs_sev_recommendation', 'local_crea'),
        ]);
        $mform->addElement('static', 'obsseverityhelp', '', \html_writer::span(
            get_string('obs_f_severity_help', 'local_crea'),
            'small text-muted'
        ));
        $mform->addElement('textarea', 'obsstatement', get_string('obs_f_statement', 'local_crea'), ['rows' => 3]);
        $mform->setType('obsstatement', PARAM_TEXT);
        $mform->addElement('text', 'obsevidence', get_string('obs_f_evidence', 'local_crea'), ['size' => 60,
            'placeholder' => get_string('obs_f_evidence_ph', 'local_crea')]);
        $mform->setType('obsevidence', PARAM_TEXT);
        $mform->addElement('static', 'obsevidencehelp', '', \html_writer::span(
            get_string('obs_f_evidence_help', 'local_crea'),
            'small text-muted'
        ));
    }

    /**
     * Data of an observation of the submission, for the service.
     *
     * @param \stdClass $data
     * @return array
     */
    protected static function obs_data(\stdClass $data): array {
        return ['category' => (string)($data->obscategory ?? ''), 'severity' => (string)($data->obsseverity ?? ''),
            'statement' => (string)($data->obsstatement ?? ''), 'evidence' => (string)($data->obsevidence ?? '')];
    }

    /**
     * Where an observation is consulted: the review of its module or the space of its component.
     *
     * @param \stdClass $obs Row of local_crea_observation.
     * @return \moodle_url
     */
    protected function obs_url(\stdClass $obs): \moodle_url {
        global $DB;
        $params = ['id' => $this->projectid()];
        if ($obs->objecttype === 'component') {
            $kind = (string)$DB->get_field('local_crea_component', 'kind', ['id' => $obs->objectid]);
            $params += ['tab' => 'design', 'space' => ['presentation' => 'pres', 'evaluation' => 'eval',
                'guide' => 'guide'][$kind] ?? 'pres'];
        } else {
            $uuid = $DB->get_field('local_crea_module', 'uuid', ['id' => $obs->objectid]);
            $params += $uuid ? ['m' => $uuid, 'stage' => 'review'] : ['tab' => 'qa'];
        }
        return new \moodle_url('/local/crea/project.php', $params, 'local-crea-o-' . $obs->uuid);
    }
}

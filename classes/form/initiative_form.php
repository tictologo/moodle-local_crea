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

use local_crea\local\calendar\calendar_service as cal;
use local_crea\local\access\access_service;
use local_crea\local\access\incompatibility as inc;
use local_crea\local\access\rule_exception;
use local_crea\local\assignment\assignment_service;
use local_crea\local\project\missing_exception;
use local_crea\local\project\project_service;

/**
 * Wizard «Registrar iniciativa» of P1 in four steps (RF-C01-001, RF-C01-002, decision S4-9).
 *
 * The steps live in one dynamic form shown by core_form/modalform: «Anterior» and «Continuar» are
 * no-submit buttons that render the next step with every value carried in hidden fields; «Guardar
 * iniciativa» keeps the draft as Iniciativa por programar and «Confirmar como Programado» saves the
 * draft and then programs it. A rejected programming leaves the saved draft and reopens step 4 with
 * every missing minimum named (PA-C01-002B, decision S4-8).
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class initiative_form extends \core_form\dynamic_form {
    /** @var string[][] Fields of each step, in order. */
    private const STEPS = [
        1 => ['title', 'unitname', 'requester', 'requesteddate', 'purpose', 'priority', 'priorityreason'],
        2 => ['kind', 'scopenote', 'diid', 'expertid', 'syllabusstate', 'academichours', 'depstatement', 'depresponsible',
            'depcondition', 'nodependencies'],
        3 => ['startplanned', 'generaldate', 'assessment'],
    ];

    /** @var string[] Date fields: a date selector on their step, a timestamp in field_ts elsewhere. */
    private const DATES = ['requesteddate', 'startplanned', 'generaldate'];

    /** @var string[] Kinds offered by the wizard (P1); others received from Syllabus are kept as they are. */
    private const WIZARDKINDS = ['virtualization', 'update', 'redesign'];

    /** @var array|null Values of the wizard: saved draft overlaid with what was posted. */
    private ?array $values = null;

    /** @var string[] Errors that keep the wizard on step 1 when «Continuar» is pressed. */
    private array $naverrors = [];

    /**
     * Context of the form: CREA acts on the system context.
     *
     * @return \context
     */
    protected function get_context_for_dynamic_submission(): \context {
        return \context_system::instance();
    }

    /**
     * Only a leader of the scope registers, and only a leader of its scope programs (D5, D6).
     */
    protected function check_access_for_dynamic_submission(): void {
        $projectid = $this->optional_param('projectid', 0, PARAM_INT);
        $scopeid = $this->optional_param('scopeid', 0, PARAM_INT);
        $allowed = $projectid > 0 ? access_service::can('program', $projectid) : access_service::can('register', 0, $scopeid);
        if (!$allowed) {
            throw new \local_crea\local\access\access_denied();
        }
    }

    /**
     * Page the wizard returns to.
     *
     * @return \moodle_url
     */
    protected function get_page_url_for_dynamic_submission(): \moodle_url {
        return new \moodle_url('/local/crea/index.php');
    }

    /**
     * Values are set as defaults in the definition, from the draft and the posted data.
     */
    public function set_data_for_dynamic_submission(): void {
        $this->set_data([]);
    }

    /**
     * Define the current step.
     */
    protected function definition() {
        $mform = $this->_form;
        $values = $this->values();
        $step = $this->current_step($values);

        foreach (['projectid', 'scopeid', 'revision'] as $name) {
            $mform->addElement('hidden', $name);
            $mform->setType($name, PARAM_INT);
            $mform->setConstant($name, $values[$name]);
        }
        $mform->addElement('hidden', 'operation');
        $mform->setType('operation', PARAM_ALPHANUM);
        $mform->setConstant('operation', $values['operation']);
        $mform->addElement('hidden', 'step');
        $mform->setType('step', PARAM_INT);
        $mform->setConstant('step', $step);
        $mform->addElement('hidden', 'wizaction');
        $mform->setType('wizaction', PARAM_ALPHA);
        $mform->setConstant('wizaction', '');
        $mform->addElement('hidden', 'missing');
        $mform->setType('missing', PARAM_TEXT);
        $mform->setConstant('missing', '');

        $labels = array_map(fn($i) => get_string('wizard_step' . $i, 'local_crea'), [1, 2, 3, 4]);
        $mform->addElement('html', $this->steps_html($labels, $step));
        if ($this->naverrors) {
            $mform->addElement('html', \html_writer::div(
                implode('<br>', array_map('s', $this->naverrors)),
                'alert alert-danger',
                ['role' => 'alert']
            ));
        }

        foreach (self::STEPS as $number => $fields) {
            foreach ($fields as $field) {
                if ($number === $step) {
                    $this->add_field($field, $values);
                } else {
                    $this->add_carrier($field, $values);
                }
            }
        }
        if ($step === 2) {
            $mform->addElement('html', \html_writer::div(get_string('wizard_assignnote', 'local_crea'), 'alert alert-info'));
        } else if ($step === 3) {
            $mform->addElement('html', \html_writer::div(get_string('wizard_datesnote', 'local_crea'), 'alert alert-info'));
        } else if ($step === 4) {
            $this->add_review($values);
        }
        $this->add_buttons($step);
    }

    /**
     * Validate a save or a programming: the draft needs a name, a unit and a purpose (RF-C01-001), and
     * the DI and the expert must be different people (RN-005). The other minimums are checked by
     * project_service::program() on what was saved.
     *
     * @param array $data
     * @param array $files
     * @return array
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        foreach ($this->draft_errors($this->values()) as $field => $message) {
            $errors[$field] = $message;
        }
        return $errors;
    }

    /**
     * Save the draft and, when asked, program it.
     *
     * @return array result (saved, programmed, missing), projectid, code, missing codes and url.
     */
    public function process_dynamic_submission() {
        global $DB;

        $values = $this->values();
        $action = $values['wizaction'] === 'program' ? 'program' : 'save';
        $projectid = (int)$values['projectid'];
        $data = $this->service_data($values, $projectid);

        // The revision the leader had open travels with the form and is chained through our own writes:
        // a change by someone else in between makes the next write stale instead of being absorbed (RN-023).
        $revision = (int)$values['revision'];
        if ($projectid === 0) {
            $projectid = project_service::register((int)$values['scopeid'], $data, (string)$values['operation']);
            $revision = $this->revision($projectid);
        } else {
            try {
                $revision = project_service::save_initiative($projectid, $revision, $data);
            } catch (rule_exception $e) {
                if ($e->rule !== 'unchanged') {
                    throw $e;
                }
            }
        }
        $revision = $this->sync_holder($projectid, inc::DI, (int)$values['diid'], $revision);
        $revision = $this->sync_holder($projectid, inc::EXPERT, (int)$values['expertid'], $revision);

        $result = 'saved';
        $missing = [];
        if ($action === 'program') {
            try {
                project_service::program($projectid, $revision);
                $result = 'programmed';
            } catch (missing_exception $e) {
                $result = 'missing';
                $missing = $e->missing;
            }
        }
        $project = $DB->get_record('local_crea_project', ['id' => $projectid], 'id, scopeid, code', MUST_EXIST);
        $url = new \moodle_url('/local/crea/index.php', ['scope' => $project->scopeid, 'done' => $result,
            'code' => $project->code]);
        return ['result' => $result, 'projectid' => $projectid, 'scopeid' => (int)$project->scopeid,
            'code' => $project->code, 'missing' => $missing, 'url' => $url->out(false)];
    }

    /**
     * Values of the wizard: the saved draft overlaid with the posted data.
     *
     * @return array
     */
    private function values(): array {
        if ($this->values !== null) {
            return $this->values;
        }
        $posted = (array)($this->_ajaxformdata ?? $_POST);
        $projectid = (int)($posted['projectid'] ?? 0);
        $values = $projectid > 0 ? $this->draft($projectid) : $this->blank((int)($posted['scopeid'] ?? 0));
        foreach (array_merge(...array_values(self::STEPS)) as $field) {
            if (in_array($field, self::DATES, true)) {
                if (isset($posted[$field]) && is_array($posted[$field])) {
                    $values[$field] = $this->date_from_selector($posted[$field]);
                } else if (isset($posted[$field . '_ts'])) {
                    $values[$field] = max(0, (int)$posted[$field . '_ts']);
                }
                continue;
            }
            if (array_key_exists($field, $posted) && !is_array($posted[$field])) {
                $values[$field] = in_array($field, ['diid', 'expertid', 'nodependencies'], true)
                    ? (int)$posted[$field] : trim(clean_param((string)$posted[$field], PARAM_TEXT));
            }
        }
        if ($projectid > 0 && isset($posted['revision'])) {
            // Keep the revision the leader opened: the database revision only seeds a fresh form (RN-023).
            $values['revision'] = (int)$posted['revision'];
        }
        $operation = (string)($posted['operation'] ?? '');
        // Only a key the wizard generated is kept; anything else starts a new operation.
        $operation = preg_match('/^[A-Za-z0-9]{32}$/', $operation) ? $operation : '';
        $values['operation'] = $operation !== '' ? $operation : ($projectid > 0 ? '' : random_string(32));
        $values['step'] = (int)($posted['step'] ?? 1);
        $values['wizaction'] = clean_param((string)($posted['wizaction'] ?? ''), PARAM_ALPHA);
        $values['missing'] = array_filter(explode(',', clean_param((string)($posted['missing'] ?? ''), PARAM_TEXT)));
        $values['nav'] = isset($posted['wnext']) ? 'next' : (isset($posted['wprev']) ? 'prev' : '');
        $this->values = $values;
        return $values;
    }

    /**
     * Empty wizard for a new initiative.
     *
     * @param int $scopeid
     * @return array
     */
    private function blank(int $scopeid): array {
        $values = ['projectid' => 0, 'scopeid' => $scopeid, 'revision' => 0, 'diid' => 0, 'expertid' => 0,
            'nodependencies' => 0, 'kind' => 'virtualization', 'syllabusstate' => 'unconfirmed', 'priority' => '',
            'dependencies' => []];
        foreach (array_merge(...array_values(self::STEPS)) as $field) {
            $values[$field] = $values[$field] ?? (in_array($field, self::DATES, true) ? 0 : '');
        }
        return $values;
    }

    /**
     * Saved draft of an initiative.
     *
     * @param int $projectid
     * @return array
     */
    private function draft(int $projectid): array {
        global $DB;

        $project = $DB->get_record('local_crea_project', ['id' => $projectid], '*', MUST_EXIST);
        $values = $this->blank((int)$project->scopeid);
        $values['projectid'] = (int)$project->id;
        $values['revision'] = (int)$project->revision;
        foreach (
            ['title', 'unitname', 'requester', 'purpose', 'priority', 'priorityreason', 'kind', 'scopenote',
                'syllabusstate', 'assessment'] as $field
        ) {
            $values[$field] = (string)$project->{$field};
        }
        $values['academichours'] = $project->academichours === null ? '' : format_float($project->academichours / 100, -1);
        $values['nodependencies'] = (int)$project->nodependencies;
        $dates = ['requested' => 'requesteddate', 'startplanned' => 'startplanned', 'general' => 'generaldate'];
        foreach (project_service::commitments($projectid) as $kind => $commitment) {
            if (isset($dates[$kind])) {
                $values[$dates[$kind]] = (int)$commitment->datecurrent;
            }
        }
        foreach ([inc::DI => 'diid', inc::EXPERT => 'expertid'] as $func => $field) {
            $holder = $this->current_holder($projectid, $func);
            $values[$field] = $holder ? (int)$holder->userid : 0;
        }
        $values['dependencies'] = array_values($DB->get_records(
            'local_crea_dependency',
            ['projectid' => $projectid, 'status' => 'open'],
            'id ASC'
        ));
        if ($values['dependencies']) {
            $first = $values['dependencies'][0];
            $values['depstatement'] = (string)$first->statement;
            $values['depresponsible'] = $this->responsible_name($first);
            $values['depcondition'] = (string)$first->resolvecondition;
        }
        return $values;
    }

    /**
     * Step to show, after «Anterior» or «Continuar», or the step with the error of a save.
     *
     * @param array $values
     * @return int
     */
    private function current_step(array $values): int {
        $step = min(4, max(1, (int)$values['step']));
        if ($values['nav'] === 'prev') {
            return max(1, $step - 1);
        }
        if ($values['nav'] === 'next') {
            if ($step === 1) {
                $this->naverrors = array_values($this->draft_errors($values));
                if ($this->naverrors) {
                    return 1;
                }
            }
            return min(4, $step + 1);
        }
        if (in_array($values['wizaction'], ['save', 'program'], true)) {
            $errors = $this->draft_errors($values);
            foreach (self::STEPS as $number => $fields) {
                if (array_intersect(array_keys($errors), $fields)) {
                    return $number;
                }
            }
        }
        return $step;
    }

    /**
     * Errors that prevent saving the draft.
     *
     * @param array $values
     * @return array<string, string> message by field.
     */
    private function draft_errors(array $values): array {
        $errors = [];
        foreach (['title', 'unitname', 'purpose'] as $field) {
            if (trim((string)$values[$field]) === '') {
                $errors[$field] = get_string('missing_' . $field, 'local_crea');
            }
        }
        if ((int)$values['diid'] > 0 && (int)$values['diid'] === (int)$values['expertid']) {
            $errors['expertid'] = get_string('rule_incompatible', 'local_crea');
        }
        if ((string)$values['academichours'] !== '' && unformat_float((string)$values['academichours'], true) === false) {
            $errors['academichours'] = get_string('err_numeric', 'form');
        }
        return $errors;
    }

    /**
     * Add the element of a field on its step.
     *
     * @param string $field
     * @param array $values
     */
    private function add_field(string $field, array $values): void {
        $mform = $this->_form;
        $keys = ['title' => 'wizard_title_field', 'nodependencies' => 'wizard_nodependencies_label'];
        $label = get_string($keys[$field] ?? 'wizard_' . $field, 'local_crea');
        $scopeid = (int)$values['scopeid'];
        switch ($field) {
            case 'purpose':
            case 'priorityreason':
            case 'depstatement':
            case 'assessment':
                $mform->addElement('textarea', $field, $label, ['rows' => 3]);
                break;
            case 'priority':
                $mform->addElement('select', $field, $label, ['' => get_string('priority_none', 'local_crea'),
                    'high' => get_string('priority_high', 'local_crea'), 'medium' => get_string('priority_medium', 'local_crea')]);
                break;
            case 'kind':
                $kinds = self::WIZARDKINDS;
                if (!in_array($values['kind'], $kinds, true) && in_array($values['kind'], project_service::KINDS, true)) {
                    $kinds[] = $values['kind'];
                }
                $mform->addElement('select', $field, $label, array_combine(
                    $kinds,
                    array_map(fn($k) => get_string('kind_' . $k, 'local_crea'), $kinds)
                ));
                break;
            case 'syllabusstate':
                $mform->addElement('select', $field, $label, array_combine(
                    project_service::SYLLABUS_STATES,
                    array_map(fn($s) => get_string('syllabusstate_' . $s, 'local_crea'), project_service::SYLLABUS_STATES)
                ));
                break;
            case 'diid':
            case 'expertid':
                $func = $field === 'diid' ? inc::DI : inc::EXPERT;
                $mform->addElement('select', $field, $label, $this->people_options($scopeid, $func, (int)$values[$field]));
                if ($field === 'diid') {
                    $mform->addElement('static', 'diidhelp', '', get_string('wizard_diid_help', 'local_crea'));
                }
                break;
            case 'nodependencies':
                $mform->addElement('advcheckbox', $field, '', $label);
                break;
            case 'requesteddate':
            case 'startplanned':
            case 'generaldate':
                $mform->addElement(
                    'date_selector',
                    $field,
                    $label,
                    ['optional' => true, 'timezone' => cal::TIMEZONE]
                );
                $this->add_carrier($field, $values);
                if ($field === 'generaldate') {
                    $mform->addElement('static', 'generaldatehelp', '', get_string('wizard_generaldate_help', 'local_crea'));
                }
                break;
            default:
                $mform->addElement('text', $field, $label, ['size' => 50]);
                $mform->setType($field, PARAM_TEXT);
        }
        if (!in_array($field, self::DATES, true)) {
            $mform->setDefault($field, $values[$field]);
        } else {
            $mform->setDefault($field, (int)$values[$field]);
        }
        if (in_array($field, ['title', 'unitname', 'purpose'], true)) {
            $mform->addRule($field, null, 'required', null, 'server');
        }
        if (in_array($field, ['purpose', 'priorityreason', 'depstatement', 'assessment'], true)) {
            $mform->setType($field, PARAM_TEXT);
        }
        if ($field === 'academichours') {
            $mform->addElement('static', 'academichourshelp', '', get_string('wizard_academichours_help', 'local_crea'));
        }
    }

    /**
     * Carry the value of a field that is not on the current step.
     *
     * @param string $field
     * @param array $values
     */
    private function add_carrier(string $field, array $values): void {
        $mform = $this->_form;
        if (in_array($field, self::DATES, true)) {
            $mform->addElement('hidden', $field . '_ts');
            $mform->setType($field . '_ts', PARAM_INT);
            $mform->setConstant($field . '_ts', (int)$values[$field]);
            return;
        }
        $mform->addElement('hidden', $field);
        $mform->setType($field, in_array($field, ['diid', 'expertid', 'nodependencies'], true) ? PARAM_INT : PARAM_TEXT);
        $mform->setConstant($field, $values[$field]);
    }

    /**
     * Step 4: what will be programmed, and the minimums still missing after a rejected programming.
     *
     * @param array $values
     */
    private function add_review(array $values): void {
        $mform = $this->_form;
        $mform->addElement('html', \html_writer::div(get_string('wizard_reviewnote', 'local_crea'), 'alert alert-info'));
        $none = get_string('wizard_notrecorded', 'local_crea');
        $date = fn($ts) => $ts ? userdate($ts, get_string('strftimedate', 'langconfig'), cal::TIMEZONE)
            : get_string('nodate', 'local_crea');
        $person = function (int $userid) {
            $user = $userid ? \core_user::get_user($userid) : null;
            return $user ? fullname($user) : get_string('tobeassigned', 'local_crea');
        };
        $priority = $values['priority'] === '' ? get_string('priority_none', 'local_crea')
            : get_string('priority_' . $values['priority'], 'local_crea');
        $rows = [
            'review_unit' => s($values['unitname'] ?: $none) . ' / ' . s($values['requester'] ?: $none),
            'review_priority' => s($priority) . ' · ' . s($values['priorityreason'] ?: get_string('wizard_noreason', 'local_crea')),
            'review_people' => s($person((int)$values['diid'])) . ' / ' . s($person((int)$values['expertid'])),
            'review_scope' => s($values['scopenote'] ?: get_string('wizard_tobedefined', 'local_crea')),
            'review_requested' => $date((int)$values['requesteddate']),
            'review_dates' => $date((int)$values['startplanned']) . ' / ' . $date((int)$values['generaldate']),
            'review_syllabus' => get_string('syllabusstate_' . ($values['syllabusstate'] ?: 'unconfirmed'), 'local_crea'),
            'review_dependencies' => $values['nodependencies'] && trim($values['depstatement']) === ''
                ? get_string('wizard_nodependencies', 'local_crea') : s($values['depstatement'] ?: $none),
        ];
        $html = \html_writer::tag('h3', s($values['title'] ?: get_string('wizard_noname', 'local_crea')), ['class' => 'h5']);
        $html .= \html_writer::start_tag('dl', ['class' => 'local-crea-grid2']);
        foreach ($rows as $key => $value) {
            $html .= \html_writer::div(\html_writer::tag('dt', get_string($key, 'local_crea')) . \html_writer::tag('dd', $value));
        }
        $html .= \html_writer::end_tag('dl');
        $html .= \html_writer::tag('p', s($values['assessment'] ?: get_string('wizard_noassessment', 'local_crea')));
        $html .= \html_writer::div(get_string('wizard_keepnote', 'local_crea'), 'alert alert-info');
        if ($values['missing']) {
            $items = array_map(function ($code) {
                $code = clean_param($code, PARAM_ALPHA);
                return \html_writer::tag('li', get_string_manager()->string_exists('missing_' . $code, 'local_crea')
                    ? get_string('missing_' . $code, 'local_crea') : s($code));
            }, $values['missing']);
            $html .= \html_writer::div(get_string('wizard_notprogrammed', 'local_crea')
                . \html_writer::tag('ul', implode('', $items)), 'alert alert-danger', ['role' => 'alert']);
        }
        $mform->addElement('html', $html);
    }

    /**
     * Buttons of the wizard, as in the footer of P1.
     *
     * @param int $step
     */
    private function add_buttons(int $step): void {
        $mform = $this->_form;
        $mform->registerNoSubmitButton('wprev');
        $mform->registerNoSubmitButton('wnext');
        $buttons = [];
        $buttons[] = $mform->createElement('html', \html_writer::tag(
            'button',
            get_string('cancel'),
            ['type' => 'button', 'class' => 'btn btn-secondary', 'data-action' => 'hide']
        ));
        if ($step > 1) {
            $buttons[] = $mform->createElement(
                'submit',
                'wprev',
                get_string('wizard_prev', 'local_crea'),
                ['class' => 'btn-secondary'],
                false
            );
        }
        $buttons[] = $mform->createElement(
            'submit',
            'wsave',
            get_string('wizard_save', 'local_crea'),
            ['data-wizaction' => 'save'],
            false,
            ['customclassoverride' => 'btn-secondary']
        );
        if ($step < 4) {
            $buttons[] = $mform->createElement('submit', 'wnext', get_string('wizard_next', 'local_crea'), [], false);
        } else {
            $buttons[] = $mform->createElement(
                'submit',
                'wprog',
                get_string('wizard_program', 'local_crea'),
                ['data-wizaction' => 'program']
            );
        }
        $mform->addGroup($buttons, 'wizbuttons', '', ' ', false);
    }

    /**
     * Steps header of P1.
     *
     * @param string[] $labels
     * @param int $step
     * @return string
     */
    private function steps_html(array $labels, int $step): string {
        $items = '';
        foreach ($labels as $i => $label) {
            $number = $i + 1;
            $class = $number === $step ? 'on' : ($number < $step ? 'done' : '');
            $items .= \html_writer::tag('span', s($label), ['class' => $class] +
                ($number === $step ? ['aria-current' => 'step'] : []));
        }
        return \html_writer::div($items, 'local-crea-steps');
    }

    /**
     * People enabled in the scope for a function, without the leader acting (nobody assigns
     * themselves, D6). The current holder stays listed.
     *
     * @param int $scopeid
     * @param string $func
     * @param int $current
     * @return array<int, string>
     */
    private function people_options(int $scopeid, string $func, int $current): array {
        global $DB, $USER;

        $options = [0 => get_string('tobeassigned', 'local_crea')];
        $now = time();
        $userids = $DB->get_fieldset_select(
            'local_crea_enablement',
            'DISTINCT userid',
            'scopeid = :scopeid AND func = :func AND timerevoked = 0 AND timestart <= :now1 AND (timeend = 0 OR timeend > :now2)',
            ['scopeid' => $scopeid, 'func' => $func, 'now1' => $now, 'now2' => $now]
        );
        if ($current > 0) {
            $userids[] = $current;
        }
        $names = [];
        foreach (array_unique(array_map('intval', $userids)) as $userid) {
            $user = \core_user::get_user($userid);
            if (!$user || $user->deleted || $user->suspended || ($userid === (int)$USER->id && $userid !== $current)) {
                continue;
            }
            $names[$userid] = fullname($user);
        }
        \core_collator::asort($names);
        return $options + $names;
    }

    /**
     * Data for project_service from the wizard values.
     *
     * @param array $values
     * @param int $projectid
     * @return array
     */
    private function service_data(array $values, int $projectid): array {
        $data = [];
        foreach (
            ['title', 'unitname', 'requester', 'purpose', 'priority', 'priorityreason', 'kind', 'scopenote',
                'syllabusstate', 'assessment'] as $field
        ) {
            $data[$field] = (string)$values[$field];
        }
        $hours = (string)$values['academichours'];
        $data['academichours'] = $hours === '' ? null : unformat_float($hours, true);
        $data['requesteddate'] = (int)$values['requesteddate'];
        $data['startplanned'] = (int)$values['startplanned'];
        $data['generaldate'] = (int)$values['generaldate'];
        $data['nodependencies'] = (int)$values['nodependencies'];

        // The wizard edits the first open dependency; the others stay as they are.
        $dependencies = [];
        foreach ($values['dependencies'] ?? [] as $dependency) {
            $dependencies[] = (array)$dependency;
        }
        $statement = trim((string)$values['depstatement']);
        $first = null;
        if ($statement !== '') {
            $first = ['statement' => $statement, 'responsibleid' => 0, 'responsiblename' => (string)$values['depresponsible'],
                'resolvecondition' => (string)$values['depcondition'], 'duedate' => 0, 'impediment' => 0];
            if ($dependencies) {
                $old = $dependencies[0];
                $first['duedate'] = (int)$old['duedate'];
                $first['impediment'] = (int)$old['impediment'];
                if ((int)$old['responsibleid'] > 0 && $this->responsible_name((object)$old) === $first['responsiblename']) {
                    $first['responsibleid'] = (int)$old['responsibleid'];
                    $first['responsiblename'] = (string)$old['responsiblename'];
                }
            }
        }
        array_shift($dependencies);
        if ($first !== null) {
            array_unshift($dependencies, $first);
        }
        if ($projectid > 0 || $dependencies) {
            $data['dependencies'] = $dependencies;
        }
        return $data;
    }

    /**
     * Assign the person chosen for a function when it differs from the current holder (RF-C01-004).
     *
     * @param int $projectid
     * @param string $func
     * @param int $userid 0 keeps the current holder.
     * @param int $revision Revision the wizard holds.
     * @return int Revision after this write.
     */
    private function sync_holder(int $projectid, string $func, int $userid, int $revision): int {
        if ($userid <= 0) {
            return $revision;
        }
        $holder = $this->current_holder($projectid, $func);
        if ($holder && (int)$holder->userid === $userid) {
            return $revision;
        }
        $reason = $holder ? get_string('wizard_reassignreason', 'local_crea') : '';
        assignment_service::assign($projectid, $userid, $func, $revision, $reason);
        // The guard moved the revision by exactly one for this write.
        return $revision + 1;
    }

    /**
     * Current holder of a function in a project.
     *
     * @param int $projectid
     * @param string $func
     * @return \stdClass|null
     */
    private function current_holder(int $projectid, string $func): ?\stdClass {
        global $DB;

        $now = time();
        $records = $DB->get_records_select(
            'local_crea_assignment',
            'projectid = :projectid AND func = :func AND timestart <= :now1 AND (timeend = 0 OR timeend > :now2)',
            ['projectid' => $projectid, 'func' => $func, 'now1' => $now, 'now2' => $now],
            'id DESC',
            '*',
            0,
            1
        );
        return $records ? reset($records) : null;
    }

    /**
     * Current revision of a project.
     *
     * @param int $projectid
     * @return int
     */
    private function revision(int $projectid): int {
        global $DB;
        return (int)$DB->get_field('local_crea_project', 'revision', ['id' => $projectid], MUST_EXIST);
    }

    /**
     * Name of the responsible of a dependency.
     *
     * @param \stdClass $dependency
     * @return string
     */
    private function responsible_name(\stdClass $dependency): string {
        if ((int)$dependency->responsibleid > 0) {
            $user = \core_user::get_user((int)$dependency->responsibleid);
            if ($user) {
                return fullname($user);
            }
        }
        return (string)$dependency->responsiblename;
    }

    /**
     * Timestamp of a posted date selector, 0 when disabled.
     *
     * @param array $posted
     * @return int
     */
    private function date_from_selector(array $posted): int {
        if (empty($posted['enabled']) || empty($posted['year']) || empty($posted['month']) || empty($posted['day'])) {
            return 0;
        }
        return make_timestamp(
            (int)$posted['year'],
            (int)$posted['month'],
            (int)$posted['day'],
            0,
            0,
            0,
            cal::TIMEZONE,
            true
        );
    }
}

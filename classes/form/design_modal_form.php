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
use local_crea\local\design\activity_service;
use local_crea\local\design\evaluation_service;
use local_crea\local\design\module_service;
use local_crea\local\validation\validation_service;

/**
 * Common parts of the modal forms of the design of a module (P4, UI-C03-002): only the assigned DI of a
 * project in development opens and submits them (RN-002, RN-008), the service checks it once more inside
 * the project lock, and a revision that is no longer the current one is refused first (RN-023).
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class design_modal_form extends source_modal_form {
    /** @var array|null|false State of the module, false until read. */
    private $statecache = false;

    /** @var array[]|null Columns of the matrix of the project, read once per request. */
    private ?array $objectives = null;

    /**
     * Only the assigned DI edits the design (RN-002), checked on every request.
     */
    protected function check_access_for_dynamic_submission(): void {
        access_service::authorize('edit_design', $this->projectid());
    }

    /**
     * Page URL: the module in the ficha.
     *
     * @return \moodle_url
     */
    protected function get_page_url_for_dynamic_submission(): \moodle_url {
        return new \moodle_url('/local/crea/project.php', ['id' => $this->projectid(), 'm' => $this->moduleuuid()]);
    }

    /**
     * UUID of the module of the request.
     *
     * @return string
     */
    protected function moduleuuid(): string {
        return (string)$this->optional_param('module', '', PARAM_ALPHANUMEXT);
    }

    /**
     * UUID of the activity of the request.
     *
     * @return string
     */
    protected function activityuuid(): string {
        return (string)$this->optional_param('activity', '', PARAM_ALPHANUMEXT);
    }

    /**
     * The module as the ficha reads it, or null when it is not a module of the project.
     *
     * @return array|null
     */
    protected function module(): ?array {
        foreach (module_service::read($this->projectid()) as $module) {
            if ($module['stored'] && $module['key'] === $this->moduleuuid()) {
                return $module;
            }
        }
        return null;
    }

    /**
     * Hidden project, revision, module and activity.
     */
    protected function add_hidden(): void {
        parent::add_hidden();
        foreach (['module', 'activity'] as $field) {
            $this->_form->addElement('hidden', $field);
            $this->_form->setType($field, PARAM_ALPHANUMEXT);
        }
    }

    /**
     * Data of the hidden fields.
     *
     * @return array
     */
    protected function hidden_data(): array {
        return parent::hidden_data() + ['module' => $this->moduleuuid(), 'activity' => $this->activityuuid()];
    }

    /**
     * Hours typed in the form, in hundredths, or null when they are not a number.
     *
     * @param mixed $value
     * @return int|null
     */
    protected static function hundredths($value): ?int {
        if ($value === null || $value === '' || !is_numeric($value)) {
            return null;
        }
        return (int)round((float)$value * 100);
    }

    /**
     * Error of the hours of a field: more than zero and in quarters of an hour.
     *
     * @param mixed $value
     * @return string|null
     */
    protected static function hours_error($value): ?string {
        $hours = self::hundredths($value);
        if ($hours === null || $hours <= 0 || $hours % 25 !== 0 || abs((float)$value * 100 - $hours) > 0.0001) {
            return get_string('rule_hoursinvalid', 'local_crea');
        }
        return null;
    }

    /**
     * Columns of the matrix of the project (P5 «OE n», «OT k»), read once per request.
     *
     * @return array[] See {@see evaluation_service::objectives()}.
     */
    protected function objectives(): array {
        if ($this->objectives === null) {
            $this->objectives = evaluation_service::objectives($this->projectid());
        }
        return $this->objectives;
    }

    /**
     * Short name of a column: «OE 1» or «OT 1».
     *
     * @param array $objective
     * @return string
     */
    protected static function column(array $objective): string {
        return get_string($objective['essential'] ? 'eval_col_ess' : 'eval_col_tr', 'local_crea', $objective['n']);
    }

    /**
     * «Aporte a la matriz integral» of P5 (contrib_fields): one field per objective of the matrix, in
     * percentage points of the final grade, saved in the activity of origin.
     */
    protected function add_weight_fields(): void {
        $mform = $this->_form;
        $mform->addElement('static', 'weightlegend', get_string('eval_contrib_legend', 'local_crea'), \html_writer::span(
            get_string('eval_contrib_help', 'local_crea'),
            'small text-muted'
        ));
        foreach ($this->objectives() as $i => $objective) {
            $mform->addElement('text', 'w' . $i, self::column($objective), ['size' => 6, 'title' => $objective['statement'],
                'inputmode' => 'decimal']);
            $mform->setType('w' . $i, PARAM_RAW_TRIMMED);
        }
        $mform->addElement('static', 'weightnote', '', \html_writer::span(
            get_string('eval_contrib_note', 'local_crea'),
            'small text-muted'
        ));
    }

    /**
     * Values of the fields of the matrix for some contributions.
     *
     * @param int[] $contributions Objective UUID => hundredths.
     * @return array
     */
    protected function weight_data(array $contributions): array {
        $data = [];
        foreach ($this->objectives() as $i => $objective) {
            $value = $contributions[$objective['uuid']] ?? 0;
            $data['w' . $i] = format_float($value / 100, 2, false, true);
        }
        return $data;
    }

    /**
     * Contributions typed in the form: objective UUID => hundredths, or null for a value that is not a number
     * with up to two decimals between 0 and 100.
     *
     * @param array|\stdClass $data
     * @return array Objective UUID => int|null.
     */
    protected function weights_from($data): array {
        $data = (array)$data;
        $out = [];
        foreach ($this->objectives() as $i => $objective) {
            $raw = str_replace(',', '.', trim((string)($data['w' . $i] ?? '')));
            $raw = $raw === '' ? '0' : $raw;
            // Plain decimals only: «1e2» or «0x10» are not contributions.
            $value = preg_match('/^\d{1,3}(\.\d{1,2})?$/', $raw) ? (int)round((float)$raw * 100) : null;
            $outside = $value !== null && ($value < 0 || $value > activity_service::MAX_WEIGHT);
            if ($value !== null && (abs((float)$raw * 100 - $value) > 0.0001 || $outside)) {
                $value = null;
            }
            $out[$objective['uuid']] = $value;
        }
        return $out;
    }

    /**
     * Contributions of a validated form, refusing a value that is not one (never turned into 0 silently).
     *
     * @param array|\stdClass $data
     * @return int[] Objective UUID => hundredths.
     */
    protected function weights_checked($data): array {
        $weights = $this->weights_from($data);
        if (in_array(null, $weights, true)) {
            throw new \local_crea\local\access\rule_exception('weightinvalid');
        }
        return $weights;
    }

    /**
     * Errors of the fields of the matrix (P5 checkW): numbers, not negative, at most 100, and nothing for an
     * activity that is not summative (RN-016). Nothing is corrected.
     *
     * A column whose essential objective left the adopted source only accepts its current value or less
     * (S15-6).
     *
     * @param array $data
     * @param string $evaluative
     * @param int[] $current Contributions the activity has now, objective UUID => hundredths.
     * @return array Field => message.
     */
    protected function weight_errors(array $data, string $evaluative, array $current = []): array {
        $errors = [];
        $weights = $this->weights_from($data);
        $i = 0;
        foreach ($weights as $value) {
            if ($value === null) {
                $raw = str_replace(',', '.', trim((string)($data['w' . $i] ?? '')));
                $errors['w' . $i] = get_string(preg_match('/^-\d/', $raw) ? 'eval_contrib_negative'
                    : 'rule_weightinvalid', 'local_crea');
            }
            $i++;
        }
        foreach (array_values($this->objectives()) as $j => $objective) {
            $value = $weights[$objective['uuid']] ?? null;
            if (!isset($errors['w' . $j]) && $objective['retired'] && $value > ($current[$objective['uuid']] ?? 0)) {
                $errors['w' . $j] = get_string('rule_weightretired', 'local_crea');
            }
        }
        if (!$errors && $evaluative !== 'summative' && array_filter($weights)) {
            $first = array_search(true, array_map(fn($v) => $v > 0, array_values($weights)), true);
            $errors['w' . $first] = get_string('design_weight_notsummative', 'local_crea', \core_text::strtolower(
                get_string('design_evaluative_' . (in_array($evaluative, activity_service::EVALUATIVE, true) ? $evaluative
                    : 'none'), 'local_crea')
            ));
        }
        return $errors;
    }

    /**
     * Where the page goes after saving: the moment of the module, with the lesson open (PA-C03-002A).
     *
     * @param string $message Language key.
     * @param string $stage
     * @param array $extra open (lesson) and hl (page).
     * @return array
     */
    protected function back(string $message, string $stage, array $extra = []): array {
        return ['message' => get_string($message, 'local_crea'),
            'url' => (new \moodle_url('/local/crea/project.php', ['id' => $this->projectid(), 'm' => $this->moduleuuid(),
                'stage' => $stage] + array_filter($extra)))->out(false)];
    }
    /**
     * State of the module of the request, read once: whether it has a copy and whether it changed since.
     *
     * @return array|null See validation_service::state().
     */
    protected function module_state(): ?array {
        global $DB;
        if ($this->statecache === false) {
            $row = $DB->get_record('local_crea_module', ['projectid' => $this->projectid(), 'uuid' => $this->moduleuuid(),
                'status' => 'active']);
            $this->statecache = $row ? validation_service::module_state($row) : null;
        }
        return $this->statecache;
    }

    /**
     * «Registro e impacto del cambio» (P6 change_record, RF-C03-008): asked when the module already has a copy.
     * Editorial is offered only while the content is still the one of the copy; the service checks the class
     * against what really changed (S17-3).
     *
     * @param string[] $classes Classes this form may produce.
     */
    protected function add_change_record(array $classes): void {
        $state = $this->module_state();
        if (!$state || !$state['version']) {
            return;
        }
        if ($state['changed']) {
            $classes = array_diff($classes, ['editorial']);
        }
        $mform = $this->_form;
        $mform->addElement('header', 'changehdr', get_string('chg_record', 'local_crea'));
        $mform->setExpanded('changehdr');
        $options = [];
        foreach (validation_service::KINDS as $kind) {
            if (in_array($kind, $classes, true)) {
                $options[$kind] = get_string('chg_kind_' . $kind, 'local_crea');
            }
        }
        $mform->addElement('select', 'changeclass', get_string('chg_kind', 'local_crea'), $options);
        $mform->setDefault('changeclass', 'didactic');
        $mform->addElement('textarea', 'changereason', get_string('chg_reason', 'local_crea'), ['rows' => 2]);
        $mform->setType('changereason', PARAM_TEXT);
        $mform->addRule('changereason', null, 'required', null, 'client');
        $impact = $state['changed']
            ? get_string('chg_impact_pending', 'local_crea', $state['number'])
            : get_string('chg_impact', 'local_crea', (object)['v' => (int)$state['version']->version, 'n' => $state['number']]);
        $mform->addElement('static', 'changeimpact', get_string('chg_impact_label', 'local_crea'), \html_writer::span(
            s($impact),
            'small'
        ));
        $mform->addElement('static', 'changenote', '', \html_writer::span(
            get_string('chg_note', 'local_crea'),
            'small text-muted'
        ));
    }

    /**
     * Validation of the change record.
     *
     * @param array $data
     * @param array $errors
     * @return array
     */
    protected function validate_change(array $data, array $errors): array {
        $state = $this->module_state();
        if ($state && $state['version'] && !isset($errors['stale']) && trim((string)($data['changereason'] ?? '')) === '') {
            $errors['changereason'] = get_string('rule_changereason', 'local_crea');
        }
        return $errors;
    }

    /**
     * Change record of the submission, for the service.
     *
     * @param \stdClass $data
     * @return array
     */
    protected function change_data(\stdClass $data): array {
        if (!isset($data->changeclass)) {
            return [];
        }
        return ['class' => (string)$data->changeclass, 'reason' => (string)($data->changereason ?? '')];
    }
}

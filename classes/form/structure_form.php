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

use local_crea\local\access\rule_exception;
use local_crea\local\design\module_service;
use local_crea\local\structure\structure_service as st;

/**
 * «Proponer cambio de estructura» (P6 struct_form, RF-C03-009, PA-C03-009A/B). One row per module in force and one
 * per free essential objective of the adopted source: the origin says which identity each row keeps, so content,
 * resources, observations and associations travel with it and not with the name or the position. A retired module
 * keeps its record; a new one is created empty on its objective (S18-2). The total of hours must stay the curricular
 * one (RN-015).
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class structure_form extends structure_modal_form {
    /**
     * Modules in force.
     *
     * @return \stdClass[]
     */
    private function modules(): array {
        return module_service::modules($this->projectid());
    }

    /**
     * Number of rows: one per module plus one per free objective.
     *
     * @return int
     */
    private function count(): int {
        return count($this->modules()) + count(st::free_objectives($this->projectid()));
    }

    /**
     * Form definition.
     */
    protected function definition() {
        $mform = $this->_form;
        $this->add_hidden();
        $modules = $this->modules();
        $free = st::free_objectives($this->projectid());
        $mform->addElement('html', \html_writer::tag('p', s(get_string('struct_form_intro', 'local_crea'))));
        $origins = [];
        foreach ($modules as $i => $module) {
            $origins[(string)$module->uuid] = get_string('ficha_module_n', 'local_crea', $i + 1) . ' · ' . $module->title;
        }
        $origins['new'] = get_string('struct_new_empty', 'local_crea');
        $objectives = [];
        foreach ($free as $uuid => $objective) {
            $objectives[$uuid] = \core_text::substr((string)($objective->title ?: $objective->statement), 0, 120);
        }
        $treat = ['keep' => get_string('struct_t_keep', 'local_crea'), 'retire' => get_string('struct_t_retire', 'local_crea')];
        for ($k = 0; $k < $this->count(); $k++) {
            $new = $k >= count($modules);
            $mform->addElement('html', \html_writer::tag('h3', s($new ? get_string('struct_row_new', 'local_crea')
                : get_string('struct_row', 'local_crea', $k + 1)), ['class' => 'local-crea-h3m']));
            $mform->addElement('select', "origin{$k}", get_string('struct_f_origin', 'local_crea'), $origins);
            if ($objectives) {
                $mform->addElement('select', "objective{$k}", get_string('struct_f_objective', 'local_crea'), $objectives);
                $mform->hideIf("objective{$k}", "origin{$k}", 'neq', 'new');
            }
            $mform->addElement('text', "title{$k}", get_string('struct_f_title', 'local_crea'), ['size' => 50]);
            $mform->setType("title{$k}", PARAM_TEXT);
            $mform->addElement('text', "hours{$k}", get_string('struct_f_hours', 'local_crea'), ['size' => 6]);
            $mform->setType("hours{$k}", PARAM_RAW_TRIMMED);
            $mform->addElement('text', "position{$k}", get_string('struct_f_position', 'local_crea'), ['size' => 4]);
            $mform->setType("position{$k}", PARAM_RAW_TRIMMED);
            $mform->addElement('select', "treat{$k}", get_string('struct_f_treat', 'local_crea'), $treat);
            $mform->hideIf("treat{$k}", "origin{$k}", 'eq', 'new');
        }
        if (!$free) {
            $mform->addElement('static', 'nofree', '', \html_writer::span(
                get_string('struct_nofree', 'local_crea'),
                'small text-muted'
            ));
        }
        $mform->addElement('textarea', 'reason', get_string('struct_f_reason', 'local_crea'), ['rows' => 2]);
        $mform->setType('reason', PARAM_TEXT);
        $mform->addElement('textarea', 'inventory', get_string('struct_f_inventory', 'local_crea'), ['rows' => 2]);
        $mform->setType('inventory', PARAM_TEXT);
        $mform->addElement('textarea', 'impact', get_string('struct_f_impact', 'local_crea'), ['rows' => 2]);
        $mform->setType('impact', PARAM_TEXT);
        $mform->addElement('advcheckbox', 'confirm', '', get_string('struct_f_confirm', 'local_crea'));
    }

    /**
     * Current data: each module in its place, the new rows empty.
     */
    public function set_data_for_dynamic_submission(): void {
        $data = $this->hidden_data() + ['confirm' => 0];
        $modules = $this->modules();
        $free = array_keys(st::free_objectives($this->projectid()));
        for ($k = 0; $k < $this->count(); $k++) {
            $module = $modules[$k] ?? null;
            // Each new row starts on its own free objective.
            $data["objective{$k}"] = $free[$module ? 0 : $k - count($modules)] ?? '';
            $data["origin{$k}"] = $module ? (string)$module->uuid : 'new';
            $data["title{$k}"] = $module ? (string)$module->title : '';
            $data["hours{$k}"] = $module && $module->hours !== null ? st::hours((int)$module->hours) : '';
            $data["position{$k}"] = $module ? (string)($k + 1) : '';
            $data["treat{$k}"] = 'keep';
        }
        $this->set_data($data);
    }

    /**
     * Rows of the submission for the service.
     *
     * @param array $data
     * @return array[]
     */
    private function rows(array $data): array {
        $rows = [];
        for ($k = 0; $k < $this->count(); $k++) {
            $hours = trim((string)($data["hours{$k}"] ?? ''));
            $value = $hours === '' ? null : unformat_float($hours, true);
            $position = trim((string)($data["position{$k}"] ?? ''));
            $rows[] = [
                'origin' => (string)($data["origin{$k}"] ?? 'new'),
                'objective' => (string)($data["objective{$k}"] ?? ''),
                'title' => (string)($data["title{$k}"] ?? ''),
                // An hour that is not a number is no hour: the service refuses the row.
                'hours' => $value === null ? null : ($value === false ? -1 : (int)round($value * 100)),
                'position' => ctype_digit($position) ? (int)$position : 0,
                'retire' => ($data["treat{$k}"] ?? 'keep') === 'retire',
            ];
        }
        return $rows;
    }

    /**
     * Validation (P6 crea-save-struct): the rows, the three texts and the confirmation; nothing is saved otherwise.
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
        $current = st::current($this->projectid());
        if ($current && in_array($current->status, st::OPEN, true)) {
            $errors['structerr'] = get_string('rule_structopen', 'local_crea', st::code($current));
            return $errors;
        }
        try {
            st::check_rows($this->projectid(), $this->rows($data));
        } catch (rule_exception $e) {
            $errors['structerr'] = self::rule($e);
        }
        foreach (['reason', 'inventory', 'impact'] as $field) {
            self::required($data, $field, $errors);
        }
        if (empty($data['confirm'])) {
            $errors['confirm'] = get_string('struct_f_confirm_req', 'local_crea');
        }
        return $errors;
    }

    /**
     * Send the proposal to the designated supervisor.
     *
     * @return array
     */
    public function process_dynamic_submission() {
        $data = $this->get_data();
        $request = st::propose(
            (int)$data->projectid,
            (int)$data->revision,
            $this->rows((array)$data),
            (string)$data->reason,
            (string)$data->inventory,
            (string)$data->impact
        );
        return $this->back(get_string('struct_sent', 'local_crea', (object)['id' => st::code($request),
            'sup' => $this->view()->who('ped')]));
    }
}

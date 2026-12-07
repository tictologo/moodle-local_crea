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

use local_crea\local\design\activity_service;
use local_crea\output\ficha;

/**
 * «Nueva actividad» and «Editar especificación» of an activity of Comparte or Demuestra (P4 unit_form,
 * RF-C03-003): native activity, modality, evaluation, contribution to the integral matrix, orientation
 * for the tutor and, in Demuestra, the proposed criteria. Only a summative activity contributes (RN-016).
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class activity_form extends design_modal_form {
    /** @var \stdClass|null|false Activity being edited: null = not read yet, false = a new one. */
    private $activity = null;

    /**
     * Moment of the request in the data model: share or demonstrate (empty when it is neither).
     *
     * @return string
     */
    private function moment(): string {
        $moment = (string)$this->optional_param('moment', '', PARAM_ALPHA);
        $moment = $moment === 'show' ? 'demonstrate' : $moment;
        return in_array($moment, ['share', 'demonstrate'], true) ? $moment : '';
    }

    /**
     * The activity of the request, or null to add one.
     *
     * @return \stdClass|null
     */
    private function activity(): ?\stdClass {
        global $DB;
        if ($this->activity === null) {
            $this->activity = false;
            $module = $this->module();
            if ($this->activityuuid() !== '' && $module && $this->moment() !== '') {
                $this->activity = $DB->get_record_sql(
                    "SELECT a.* FROM {local_crea_activity} a JOIN {local_crea_module} m ON m.id = a.moduleid
                      WHERE a.uuid = ? AND m.uuid = ? AND m.projectid = ? AND a.status = 'active' AND a.moment = ?",
                    [$this->activityuuid(), $module['key'], $this->projectid(), $this->moment()]
                ) ?: false;
            }
        }
        return $this->activity ?: null;
    }

    /**
     * Options of a list, with their labels.
     *
     * @param string $prefix Language key prefix.
     * @param string[] $values
     * @return array
     */
    private static function options(string $prefix, array $values): array {
        $options = [];
        foreach ($values as $value) {
            $options[$value] = get_string($prefix . $value, 'local_crea');
        }
        return $options;
    }

    /**
     * Form definition.
     */
    protected function definition() {
        $mform = $this->_form;
        $this->add_hidden();
        $mform->addElement('hidden', 'moment');
        $mform->setType('moment', PARAM_ALPHA);
        $module = $this->module();
        if (!$module || $this->moment() === '' || ($this->activityuuid() !== '' && !$this->activity())) {
            $this->alert('danger', get_string('rule_designnotfound', 'local_crea'));
            return;
        }
        $mform->addElement('text', 'title', get_string('design_activity_title', 'local_crea'), ['size' => 60]);
        $mform->setType('title', PARAM_TEXT);
        $mform->addRule('title', null, 'required', null, 'client');
        $mform->addRule('title', get_string('maximumchars', '', 255), 'maxlength', 255, 'client');
        $mform->addElement('textarea', 'intention', get_string('design_intention', 'local_crea'), ['rows' => 3]);
        $mform->setType('intention', PARAM_TEXT);
        $mform->addRule('intention', null, 'required', null, 'client');
        $mform->addElement('float', 'hours', get_string('design_hours', 'local_crea'));
        $mform->addRule('hours', null, 'required', null, 'client');
        $used = array_sum(activity_service::route((int)$module['id'])) - ($this->activity() ? (int)$this->activity()->hours : 0);
        $free = $module['hours'] !== null ? ficha::hours(max(0, (int)$module['hours'] - $used)) : '—';
        $mform->addElement('static', 'free', '', \html_writer::span(
            get_string('design_free', 'local_crea', $free),
            'small text-muted'
        ));
        $mform->addElement(
            'select',
            'modkind',
            get_string('design_modkind', 'local_crea'),
            self::options('design_modkind_', activity_service::MODKINDS)
        );
        $mform->addElement(
            'select',
            'modality',
            get_string('design_modality', 'local_crea'),
            self::options('design_modality_', activity_service::MODALITIES)
        );
        $mform->addElement(
            'select',
            'evaluative',
            get_string('design_evaluative', 'local_crea'),
            self::options('design_evaluative_', activity_service::EVALUATIVE)
        );
        $mform->addElement('float', 'weight', get_string('design_weight', 'local_crea'));
        if ($this->activity() && activity_service::contributions((int)$this->activity()->id)) {
            // Leaving the summative character takes every contribution of the activity with it (S13-3).
            $mform->addElement('static', 'weightdrop', '', \html_writer::span(
                get_string('design_weight_drop', 'local_crea'),
                'small text-warning'
            ));
        }
        $mform->addElement('static', 'weightnote', '', \html_writer::span(
            get_string('design_weight_note', 'local_crea'),
            'small text-muted'
        ));
        $mform->addElement('textarea', 'orientation', get_string('design_orientation', 'local_crea'), ['rows' => 3]);
        $mform->setType('orientation', PARAM_TEXT);
        $mform->addElement('static', 'orientnote', '', \html_writer::span(get_string(
            'design_orientation_note',
            'local_crea'
        ), 'small text-muted'));
        if ($this->moment() === 'demonstrate') {
            $mform->addElement('textarea', 'criteria', get_string('design_criteria', 'local_crea'), ['rows' => 2]);
            $mform->setType('criteria', PARAM_TEXT);
        }
    }

    /**
     * Current data; a new activity starts as an individual formative forum, as P4 proposes.
     */
    public function set_data_for_dynamic_submission(): void {
        $activity = $this->activity();
        $data = $this->hidden_data() + ['moment' => $this->moment(), 'modkind' => 'forum', 'modality' => 'individual',
            'evaluative' => 'formative', 'weight' => 0];
        if ($activity) {
            $module = $this->module();
            $weights = activity_service::contributions((int)$activity->id);
            $data = ['title' => $activity->title, 'intention' => $activity->intention, 'hours' => (int)$activity->hours / 100,
                'modkind' => $activity->modkind, 'modality' => (string)$activity->modality,
                'evaluative' => $activity->evaluative, 'orientation' => (string)$activity->orientation,
                'criteria' => (string)$activity->criteria,
                'weight' => ($weights[$module['objective']] ?? 0) / 100] + $data;
        }
        $this->set_data($data);
    }

    /**
     * Validation: the message of P4 when a non-summative activity gets a contribution (RN-016).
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
        foreach (['title', 'intention'] as $field) {
            if (trim((string)($data[$field] ?? '')) === '') {
                $errors[$field] = get_string('rule_designincomplete', 'local_crea');
            }
        }
        if ($error = self::hours_error($data['hours'] ?? null)) {
            $errors['hours'] = $error;
        }
        $raw = $data['weight'] ?? 0;
        $weight = self::hundredths($raw === '' ? 0 : $raw);
        $evaluative = (string)($data['evaluative'] ?? '');
        if (
            $weight === null || $weight < 0 || $weight > activity_service::MAX_WEIGHT
            || abs((float)$raw * 100 - $weight) > 0.0001
        ) {
            $errors['weight'] = get_string('rule_weightinvalid', 'local_crea');
        } else if ($weight > 0 && $evaluative !== 'summative') {
            $errors['weight'] = get_string('design_weight_notsummative', 'local_crea', \core_text::strtolower(
                get_string('design_evaluative_' . (in_array($evaluative, activity_service::EVALUATIVE, true) ? $evaluative
                    : 'none'), 'local_crea')
            ));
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
        $activity = activity_service::save_activity(
            (int)$data->projectid,
            (int)$data->revision,
            $this->moduleuuid(),
            $this->moment(),
            $this->activityuuid(),
            ['title' => $data->title, 'intention' => $data->intention, 'hours' => self::hundredths($data->hours),
                'modkind' => $data->modkind, 'modality' => $data->modality, 'evaluative' => $data->evaluative,
                'orientation' => $data->orientation ?? '', 'criteria' => $data->criteria ?? '',
                'weight' => (int)self::hundredths($data->weight ?? 0)]
        );
        return $this->back(
            $this->activityuuid() === '' ? 'design_activity_added' : 'design_lesson_saved',
            $this->moment() === 'demonstrate' ? 'show' : 'share',
            ['open' => $activity->uuid]
        );
    }
}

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
use local_crea\local\design\module_service;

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
}

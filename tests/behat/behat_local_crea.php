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

// NOTE: no MOODLE_INTERNAL test here, this file may be required by behat before including /config.php.

require_once(__DIR__ . '/../../../../lib/behat/behat_base.php');

/**
 * Behat steps of local_crea: named pages of CREA.
 *
 * @package    local_crea
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class behat_local_crea extends behat_base {
    /**
     * Named selectors: «pending item» is one item of «Pendientes y avisos» by a text of its title (S19).
     *
     * Usage: I click on "Mark as read" "button" in the "Validate the discipline" "local_crea > pending item"
     *
     * @return behat_component_named_selector[]
     */
    public static function get_partial_named_selectors(): array {
        return [
            new behat_component_named_selector('pending item', [
                ".//article[contains(concat(' ', normalize-space(@class), ' '), ' local-crea-pend ')]"
                    . "[.//h3[contains(normalize-space(.), %locator%)]]",
            ]),
        ];
    }

    /**
     * Pages with an identifier: «project» is «Abrir proyecto» of the project with that code,
     * «syllabus» its Syllabus tab (S9) and «project view» one view of the ficha by its parameters (S20).
     *
     * Usage: I am on the "VIR-024" "local_crea > project" page
     * Usage: I am on the "VIR-024 > tab=design&space=eval" "local_crea > project view" page
     *
     * @param string $type
     * @param string $identifier
     * @return moodle_url
     */
    protected function resolve_page_instance_url(string $type, string $identifier): moodle_url {
        global $DB;

        switch (strtolower($type)) {
            case 'project':
                $id = $DB->get_field('local_crea_project', 'id', ['code' => $identifier], MUST_EXIST);
                return new moodle_url('/local/crea/project.php', ['id' => $id]);
            case 'syllabus':
                $id = $DB->get_field('local_crea_project', 'id', ['code' => $identifier], MUST_EXIST);
                return new moodle_url('/local/crea/syllabus.php', ['id' => $id]);
            case 'project view':
                // One view of the ficha by its parameters, as «VIR-024 > tab=design&space=eval» (S20).
                [$code, $query] = array_map('trim', explode('>', $identifier, 2)) + ['', ''];
                $id = $DB->get_field('local_crea_project', 'id', ['code' => $code], MUST_EXIST);
                parse_str($query, $params);
                if (isset($params['module'])) {
                    // A module by its position: m=1 is the first active module.
                    $modules = array_values($DB->get_records(
                        'local_crea_module',
                        ['projectid' => $id, 'status' => 'active'],
                        'sortorder ASC, id ASC',
                        'id, uuid'
                    ));
                    $params['m'] = $modules[(int)$params['module'] - 1]->uuid;
                    unset($params['module']);
                }
                return new moodle_url('/local/crea/project.php', ['id' => $id] + $params);
            default:
                throw new Exception('Unrecognised local_crea page type "' . $type . '."');
        }
    }
}

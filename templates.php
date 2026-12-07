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

/**
 * «Versiones de plantillas institucionales» (P3, UI-C02-002): only for leaders of a scope (D5).
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');

use local_crea\local\project\portfolio;
use local_crea\output\page;
use local_crea\output\templates_view;

require_login();

$context = context_system::instance();
require_capability('local/crea:view', $context);

$scopeid = optional_param('scope', 0, PARAM_INT);
$scopes = portfolio::led_scopes();
$scope = $scopes ? ($scopes[$scopeid] ?? reset($scopes)) : null;

$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/local/crea/templates.php', $scope ? ['scope' => $scope->id] : []));
$PAGE->set_pagelayout('standard');
$PAGE->set_title(get_string('tpl_title', 'local_crea'));
$PAGE->set_heading(get_string('pluginname', 'local_crea'));
templates_view::require_js($PAGE);

$output = $PAGE->get_renderer('core');
echo $OUTPUT->header();
if ($scope) {
    echo page::nav(true, 'templates');
    echo $output->render_from_template(
        'local_crea/templates_view',
        (new templates_view($scope, $scopes, (int)$USER->id))->export_for_template($output)
    );
} else {
    if (portfolio::enabled((int)$USER->id)) {
        echo page::nav(false, '');
    }
    echo $output->render_from_template('local_crea/denied', ['message' => get_string('tpl_denied', 'local_crea')]);
}
echo $OUTPUT->footer();

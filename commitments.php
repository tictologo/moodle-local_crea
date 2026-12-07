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
 * View «Compromisos» (UI-C01-003). Provisional page until the Centro de dirección shows it as its tab
 * (decision S6-6).
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');

require_login();

$context = context_system::instance();
require_capability('local/crea:view', $context);

$filters = [
    'q' => optional_param('q', '', PARAM_TEXT),
    'status' => optional_param('status', '', PARAM_ALPHA),
    'priority' => optional_param('priority', '', PARAM_ALPHA),
];

$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/local/crea/commitments.php'));
$PAGE->set_pagelayout('standard');
$PAGE->set_title(get_string('commitments_title', 'local_crea'));
$PAGE->set_heading(get_string('pluginname', 'local_crea'));

// Same answer as the other entries for whoever is not enabled in any scope (Antigravity S7, hallazgo 4).
$leader = (bool)\local_crea\local\project\portfolio::led_scopes();
$enabled = $leader || \local_crea\local\project\portfolio::enabled((int)$USER->id);
if ($enabled) {
    \local_crea\output\commitments_view::require_js($PAGE);
}

echo $OUTPUT->header();
if (!$enabled) {
    echo $OUTPUT->render_from_template('local_crea/denied', ['message' => get_string('denied_notenabled', 'local_crea')]);
    echo $OUTPUT->footer();
    die();
}
echo \local_crea\output\page::nav($leader, 'commitments');
echo $OUTPUT->heading(get_string('commitments_title', 'local_crea'), 2);
$view = new \local_crea\output\commitments_view(\local_crea\output\commitments_view::visible_projects((int)$USER->id), $filters);
echo $OUTPUT->render_from_template('local_crea/commitments_view', $view->export_for_template($OUTPUT));
echo $OUTPUT->footer();

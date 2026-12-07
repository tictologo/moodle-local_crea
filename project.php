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
 * «Abrir proyecto» (P1, RF-C01-005): the project keeps its identity, people, date and situation.
 *
 * Knowing the link gives nothing: without consult authority the page shows the generic denial, the
 * same for a project of another scope and for one that does not exist (PA-C01-005B, RN-008).
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');

use local_crea\local\access\access_service;
use local_crea\local\project\portfolio;
use local_crea\output\page;
use local_crea\output\project_rows;

require_login();

$context = context_system::instance();
require_capability('local/crea:view', $context);

$id = required_param('id', PARAM_INT);
$return = optional_param('return', '', PARAM_LOCALURL);

$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/local/crea/project.php', ['id' => $id]));
$PAGE->set_pagelayout('standard');
$PAGE->set_title(get_string('pluginname', 'local_crea'));
$PAGE->set_heading(get_string('pluginname', 'local_crea'));

$leader = (bool)portfolio::led_scopes();
$backurl = $return !== '' ? new moodle_url($return) : new moodle_url('/local/crea/index.php');
$backlabel = get_string(str_contains($backurl->out(false), 'view=mine') || !$leader ? 'nav_mine' : 'nav_centre', 'local_crea');
$output = $PAGE->get_renderer('core');

echo $OUTPUT->header();
echo page::nav($leader, '');
if (!access_service::can('consult', $id)) {
    echo $output->render_from_template('local_crea/denied', [
        'message' => get_string('denied_project', 'local_crea'),
        'backurl' => (new moodle_url('/local/crea/index.php'))->out(false),
    ]);
    echo $OUTPUT->footer();
    die();
}

$project = $DB->get_record('local_crea_project', ['id' => $id], '*', MUST_EXIST);
$cut = portfolio::cut();
$row = project_rows::export([$id => $project], $cut, 'mine', $backurl)[0];
echo $output->render_from_template('local_crea/project_summary', [
    'code' => $row['code'],
    'unit' => $row['unit'],
    'title' => $row['title'],
    'situation' => $row['situation'],
    'pill' => $row['pill'],
    'priority' => $row['priority'],
    'di' => $row['di'] ?: get_string('tobeassigned', 'local_crea'),
    'expert' => $row['expert'] ?: get_string('tobeassigned', 'local_crea'),
    'supervisor' => $row['supervisor'] ?: get_string('tobedesignated', 'local_crea'),
    'general' => $row['general'] ?: get_string('centre_toagree', 'local_crea'),
    'backurl' => $backurl->out(false),
    'backlabel' => $backlabel,
]);
echo $OUTPUT->footer();

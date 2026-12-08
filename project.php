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
 * Ficha of a project (P4, UI-C03-001, RF-C03-001): identity, people, scope selector and the six tabs.
 *
 * Knowing the link gives nothing: without consult authority the page shows the generic denial, the
 * same for a project of another scope and for one that does not exist (PA-C01-005B, RN-008).
 * The Syllabus tab is syllabus.php, with the same head.
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');

use local_crea\local\access\access_service;
use local_crea\local\project\portfolio;
use local_crea\output\ficha;
use local_crea\output\page;

require_login();

$context = context_system::instance();
require_capability('local/crea:view', $context);

$id = required_param('id', PARAM_INT);
$return = optional_param('return', '', PARAM_LOCALURL);
$tab = optional_param('tab', 'sum', PARAM_ALPHA);
$key = optional_param('m', '', PARAM_TEXT);
$stage = optional_param('stage', '', PARAM_ALPHA);
$space = optional_param('space', 'pres', PARAM_ALPHA);
// The «Previsualizar experiencia» without JavaScript: the presentation as the student will see it (P5).
$preview = (bool)optional_param('preview', 0, PARAM_BOOL);
// After saving in a module, or coming from the matrix or the guide: the activity to show open, its inner section,
// the page to highlight and the consolidated view it comes from (PA-C03-002A, PA-C03-003B).
$focus = ['open' => optional_param('open', '', PARAM_ALPHANUMEXT), 'sub' => optional_param('sub', '', PARAM_ALPHA),
    'hl' => optional_param('hl', '', PARAM_ALPHANUMEXT), 'from' => optional_param('from', '', PARAM_ALPHA),
    // Without JavaScript the consistency, the versions and the decisions open in the page (P6).
    'show' => optional_param('show', '', PARAM_ALPHA),
    // The history of one observation, open in the page without JavaScript (P6 obs_history).
    'obs' => optional_param('obs', '', PARAM_ALPHANUMEXT)];

$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/local/crea/project.php', ['id' => $id]));
$PAGE->set_pagelayout('standard');
$PAGE->set_title(get_string('pluginname', 'local_crea'));
$PAGE->set_heading(get_string('pluginname', 'local_crea'));

$leader = (bool)portfolio::led_scopes();
$backurl = $return !== '' ? new moodle_url($return) : new moodle_url('/local/crea/index.php');
$backlabel = get_string($backurl->get_param('view') === 'mine' || !$leader ? 'nav_mine' : 'nav_centre', 'local_crea');
$output = $PAGE->get_renderer('core');

if (!access_service::can('consult', $id)) {
    echo $OUTPUT->header();
    echo page::nav($leader, '');
    echo $output->render_from_template('local_crea/denied', [
        'message' => get_string('denied_project', 'local_crea'),
        'backurl' => (new moodle_url('/local/crea/index.php'))->out(false),
    ]);
    echo $OUTPUT->footer();
    die();
}

$project = $DB->get_record('local_crea_project', ['id' => $id], '*', MUST_EXIST);
$ficha = new ficha($project, (int)$USER->id, $backurl, $return);
if ($tab === 'syl') {
    redirect($ficha->url(['tab' => 'syl']));
}
$module = $ficha->module($key);
$problem = $key !== '' && $module === null;
$stages = array_merge(...array_values(array_map('array_keys', ficha::STAGES)));
$ficha->set_tab($tab);
$ficha->set_showobs($focus['show'] === 'obs' ? $focus['obs'] : '');
if ($module !== null) {
    // Coming back to a module opens the tool used last in this session (PA-C03-001A).
    $remembered = $SESSION->local_crea_stage[$id][$module['key']] ?? 'explore';
    $stage = in_array($stage, $stages, true) ? $stage : $remembered;
    $SESSION->local_crea_stage[$id][$module['key']] = $stage;
    $body = $output->render_from_template('local_crea/ficha_module', $ficha->module_view($module, $stage, $focus));
} else if ($focus['show'] === 'decisions') {
    $body = $output->render_from_template('local_crea/validation_decisions', $ficha->decisions(true));
    $body = html_writer::tag('h3', get_string('ficha_act_validation', 'local_crea'), ['id' => 'local-crea-decisions']) . $body;
} else if ($focus['show'] === 'structure' || $focus['show'] === 'structurehist') {
    // The panel «Estructura del curso» and its previous versions (P6 struct_panel, struct_hist), in the page.
    $hist = $focus['show'] === 'structurehist';
    $body = html_writer::tag(
        'h3',
        get_string($hist ? 'struct_hist_title' : 'ficha_act_structure', 'local_crea'),
        ['id' => 'local-crea-structure-h']
    ) . $output->render_from_template(
        $hist ? 'local_crea/structure_history' : 'local_crea/structure_panel',
        $hist ? $ficha->structure_history() : $ficha->structure()
    );
} else if ($tab === 'design') {
    $body = $output->render_from_template(
        'local_crea/ficha_design',
        $ficha->design(in_array($space, ficha::SPACES, true) ? $space : 'pres', $preview)
    );
} else if ($tab === 'qa') {
    // The «Calidad» tab: consolidated observations of the design (P6 obs_table); C06 arrives after the MVP.
    $body = $output->render_from_template('local_crea/ficha_quality', $ficha->quality());
} else if (in_array($tab, ['prod', 'pub'], true)) {
    $body = $output->render_from_template('local_crea/ficha_placeholder', $ficha->placeholder($tab));
} else {
    $tab = 'sum';
    $body = $output->render_from_template('local_crea/ficha_summary', $ficha->summary());
}
if ($problem) {
    $body = $OUTPUT->notification(get_string('ficha_nomodule', 'local_crea'), \core\output\notification::NOTIFY_WARNING)
        . $body;
}

$PAGE->set_url($ficha->url(array_filter(['tab' => $tab, 'm' => $module ? $module['key'] : '',
    'stage' => $module ? $stage : '', 'space' => !$module && $tab === 'design' ? $space : ''])));
ficha::require_js($PAGE);
echo $OUTPUT->header();
echo page::nav($leader, '');
echo $output->render_from_template('local_crea/ficha', $ficha->export($tab, $module, $body, $backurl, $backlabel));
echo $OUTPUT->footer();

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
 * CREA entry: Centro de dirección for leaders, Inicio by function for everyone else (P1, UI-C01-001).
 *
 * Reading only: no parameter, filter or indicator writes anything (PA-C01-006B).
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');

use local_crea\local\project\portfolio;
use local_crea\output\centre;
use local_crea\output\page;

require_login();

$context = context_system::instance();
require_capability('local/crea:view', $context);

$view = optional_param('view', '', PARAM_ALPHA);
$scopeid = optional_param('scope', 0, PARAM_INT);
$tab = optional_param('tab', 'projects', PARAM_ALPHA);
$tab = in_array($tab, centre::TABS, true) ? $tab : 'projects';
$filters = portfolio::clean_filters([
    'q' => optional_param('q', '', PARAM_TEXT),
    'sit' => optional_param('sit', '', PARAM_ALPHA),
    'pri' => optional_param('pri', '', PARAM_ALPHA),
    'blk' => optional_param('blk', '', PARAM_ALPHA),
    'kpi' => optional_param('kpi', '', PARAM_ALPHA),
]);
$done = optional_param('done', '', PARAM_ALPHA);
$code = optional_param('code', '', PARAM_TEXT);

$scopes = portfolio::led_scopes();
$leader = (bool)$scopes;
$showcentre = $leader && $view !== 'mine';
$scope = $showcentre ? ($scopes[$scopeid] ?? reset($scopes)) : null;

$params = $showcentre ? ['scope' => $scope->id, 'tab' => $tab] + array_filter($filters) : ($view ? ['view' => $view] : []);
$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/local/crea/index.php', $params));
$PAGE->set_pagelayout('standard');
$PAGE->set_title(get_string('pluginname', 'local_crea'));
$PAGE->set_heading(get_string('pluginname', 'local_crea'));
page::require_js($PAGE);
// Forms of P2 (Gestión del proyecto, decisions, Compromisos, Asignaciones) open from any view.
\local_crea\output\commitments_view::require_js($PAGE);

$output = $PAGE->get_renderer('core');
echo $OUTPUT->header();
if (portfolio::enabled((int)$USER->id) || $leader) {
    echo page::nav($leader, $showcentre ? 'centre' : 'mine');
}
// The confirmation names only an initiative of a scope the person leads.
$confirmed = false;
if (in_array($done, ['saved', 'programmed'], true) && $scopes && $code !== '') {
    [$insql, $inparams] = $DB->get_in_or_equal(array_keys($scopes), SQL_PARAMS_NAMED, 'scope');
    $confirmed = $DB->record_exists_select('local_crea_project', "code = :code AND scopeid $insql", ['code' => $code] + $inparams);
}
if ($confirmed) {
    echo $OUTPUT->notification(
        get_string('wizard_done_' . $done, 'local_crea', s($code)),
        \core\output\notification::NOTIFY_SUCCESS
    );
}
if ($showcentre) {
    echo $output->render_from_template(
        'local_crea/centre',
        (new centre($scope, $scopes, $filters, $tab, portfolio::cut()))->export_for_template($output)
    );
} else if (portfolio::enabled((int)$USER->id)) {
    echo $output->render_from_template(
        'local_crea/mine',
        (new local_crea\output\mine((int)$USER->id, portfolio::cut(), $leader))->export_for_template($output)
    );
} else {
    echo $output->render_from_template('local_crea/denied', ['message' => get_string('denied_notenabled', 'local_crea')]);
}
echo $OUTPUT->footer();

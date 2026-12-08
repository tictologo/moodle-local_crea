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
 * «Calendario institucional» (UI-C07-002). The leader registers holidays and closures in a draft and
 * publishes them as a version; any enabled person reads it (RF-C07-004).
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');

require_login();

$context = context_system::instance();
require_capability('local/crea:view', $context);

$month = optional_param('month', 0, PARAM_INT);

$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/local/crea/calendar.php'));
$PAGE->set_pagelayout('standard');
$PAGE->set_title(get_string('cal_title', 'local_crea'));
$PAGE->set_heading(get_string('pluginname', 'local_crea'));

$scopes = \local_crea\local\project\portfolio::led_scopes();
$leader = (bool)$scopes;
$enabled = $leader || \local_crea\local\project\portfolio::enabled((int)$USER->id);
$scopeid = 0;
foreach ($scopes as $scope) {
    if (\local_crea\local\access\access_service::can('calendar', 0, (int)$scope->id)) {
        $scopeid = (int)$scope->id;
        break;
    }
}
$discard = optional_param('discard', 0, PARAM_INT);
if ($discard && $scopeid) {
    // Remove from the draft («Quitar del borrador»): the day stays as discarded (S3-14); the service
    // authorises the leader again.
    require_sesskey();
    \local_crea\local\calendar\calendar_service::discard_draft($scopeid, $discard);
    redirect(
        new moodle_url('/local/crea/calendar.php'),
        get_string('cal_discarded', 'local_crea'),
        null,
        \core\output\notification::NOTIFY_SUCCESS
    );
}
if ($enabled) {
    \local_crea\output\commitments_view::require_js($PAGE);
}

echo $OUTPUT->header();
if (!$enabled) {
    echo $OUTPUT->render_from_template('local_crea/denied', ['message' => get_string('denied_notenabled', 'local_crea')]);
    echo $OUTPUT->footer();
    die();
}
echo \local_crea\output\page::nav($leader, 'calendar');
echo $OUTPUT->heading(get_string('cal_title', 'local_crea'), 2);
$view = new \local_crea\output\calendar_view((int)$USER->id, $scopeid, $month);
echo $OUTPUT->render_from_template('local_crea/calendar_page', $view->export_for_template($OUTPUT));
echo $OUTPUT->footer();

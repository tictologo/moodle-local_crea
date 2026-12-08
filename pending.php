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
 * «Pendientes y avisos» (UI-C07-001). Opening an item records the reading and goes to its origin; reading
 * never resolves it (RF-C07-001, PA-C07-001A/B).
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');

use local_crea\local\inbox\pending_service;

require_login();

$context = context_system::instance();
require_capability('local/crea:view', $context);

$go = optional_param('go', 0, PARAM_INT);
$read = optional_param('read', 0, PARAM_INT);
$params = [
    'seg' => optional_param('seg', 'open', PARAM_ALPHA),
    'fp' => optional_param('fp', 0, PARAM_INT),
    'fk' => optional_param('fk', '', PARAM_ALPHA),
    'fr' => optional_param('fr', '', PARAM_ALPHA),
    'follow' => optional_param('follow', 0, PARAM_INT),
];

$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/local/crea/pending.php'));
$PAGE->set_pagelayout('standard');
$PAGE->set_title(get_string('pending_title', 'local_crea'));
$PAGE->set_heading(get_string('pluginname', 'local_crea'));

if ($go || $read) {
    require_sesskey();
    // Only the person's own items; anything else answers as not found (RN-008).
    $item = pending_service::mark_read($go ?: $read, (int)$USER->id);
    if ($go && $item->status !== 'void' && $item->url !== '') {
        redirect(new moodle_url($item->url));
    }
    if ($go && $item->status === 'void') {
        redirect(new moodle_url('/local/crea/project.php', ['id' => $item->projectid]));
    }
    redirect(
        new moodle_url('/local/crea/pending.php'),
        get_string('pending_readdone', 'local_crea'),
        null,
        \core\output\notification::NOTIFY_SUCCESS
    );
}

$leader = (bool)\local_crea\local\project\portfolio::led_scopes();
$enabled = $leader || \local_crea\local\project\portfolio::enabled((int)$USER->id)
    || \local_crea\local\inbox\pending_service::for_user((int)$USER->id, true, 1)
    || \local_crea\local\inbox\pending_service::for_user((int)$USER->id, false, 1);

if ($enabled) {
    \local_crea\output\commitments_view::require_js($PAGE);
}

echo $OUTPUT->header();
if (!$enabled) {
    echo $OUTPUT->render_from_template('local_crea/denied', ['message' => get_string('denied_notenabled', 'local_crea')]);
    echo $OUTPUT->footer();
    die();
}
echo \local_crea\output\page::nav($leader, 'pending');
echo $OUTPUT->heading(get_string('pending_title', 'local_crea'), 2);
$view = new \local_crea\output\pending_view((int)$USER->id, $params);
echo $OUTPUT->render_from_template('local_crea/pending_page', $view->export_for_template($OUTPUT));
echo $OUTPUT->footer();

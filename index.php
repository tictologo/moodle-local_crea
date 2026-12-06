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
 * CREA entry page.
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');

require_login();

$context = context_system::instance();
require_capability('local/crea:view', $context);

$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/local/crea/index.php'));
$PAGE->set_pagelayout('standard');
$PAGE->set_title(get_string('pluginname', 'local_crea'));
$PAGE->set_heading(get_string('pluginname', 'local_crea'));

echo $OUTPUT->header();
echo html_writer::tag('p', get_string('indexintro', 'local_crea'));
echo $OUTPUT->notification(get_string('indexnotready', 'local_crea'), \core\output\notification::NOTIFY_INFO);
echo $OUTPUT->footer();

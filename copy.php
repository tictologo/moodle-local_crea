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
 * PDF of a fixed copy (DT-2): generated at download from the canonical snapshot, never stored (S16-6).
 * Same authority as the JSON copy: consult on the project, cited file, intact fingerprint (RN-010).
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/filelib.php');

use local_crea\local\evidence\copy_pdf;

require_login(null, false);

$fileid = required_param('id', PARAM_INT);
$PAGE->set_context(context_system::instance());
$PAGE->set_url(new moodle_url('/local/crea/copy.php', ['id' => $fileid]));

$copy = copy_pdf::resolve($fileid, (int)$USER->id);
if (!$copy) {
    // Missing, damaged or out of the user's authority: all answer the same (RN-008).
    send_file_not_found();
}
[$version, $project, $content] = $copy;
$bytes = copy_pdf::render($version, $project, $content);
send_file($bytes, copy_pdf::name($version, $project, $content) . '.pdf', 0, 0, true, true, 'application/pdf');

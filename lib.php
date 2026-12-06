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
 * Callbacks of local_crea.
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Serve a CREA file: only through the access policy, always as a download (T1 «Archivos», S3-6).
 *
 * @param stdClass $course
 * @param stdClass|null $cm
 * @param context $context
 * @param string $filearea
 * @param array $args
 * @param bool $forcedownload
 * @param array $options
 * @return bool False when not served (send_stored_file() does not return).
 */
function local_crea_pluginfile($course, $cm, $context, $filearea, $args, $forcedownload, array $options = []) {
    require_login(null, false);
    $file = \local_crea\local\evidence\file_access::resolve($context, (string)$filearea, $args);
    if (!$file) {
        send_file_not_found();
    }
    // Never inline: evidence is downloaded, not rendered in the browser.
    send_stored_file($file, 0, 0, true, $options);
    return false;
}

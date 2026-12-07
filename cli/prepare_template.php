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
 * Register a template version prepared by development (RF-C02-004, RN-029, S8-2).
 *
 * The structure of a family is kept by development outside the interface: this script reads a
 * manifest and leaves the version «prepared», waiting for a leader to review and publish it. It
 * never publishes and never changes a registered version.
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/clilib.php');

[$options, $unrecognised] = cli_get_params(['help' => false, 'file' => ''], ['h' => 'help', 'f' => 'file']);
if ($unrecognised) {
    cli_error(get_string('cliunknowoption', 'admin', implode("\n  ", $unrecognised)));
}
if ($options['help'] || $options['file'] === '') {
    echo get_string('cli_preparetemplate_help', 'local_crea') . "\n";
    exit($options['help'] ? 0 : 1);
}
$path = (string)$options['file'];
if (!is_readable($path) || is_dir($path)) {
    cli_error(get_string('cli_preparetemplate_nofile', 'local_crea', $path));
}

try {
    $row = \local_crea\local\template\template_service::prepare(
        (string)file_get_contents($path),
        (int)get_admin()->id
    );
} catch (\local_crea\local\access\rule_exception $e) {
    cli_error($e->getMessage());
}
cli_writeln(get_string('cli_preparetemplate_done', 'local_crea', (object)[
    'family' => $row->familyname,
    'version' => $row->version,
    'package' => $row->packageref,
    'sha256' => $row->sha256,
]));
exit(0);

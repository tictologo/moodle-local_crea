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
 * Create scopes and enable people by function from the command line (D6, S22-2).
 *
 * Runs as the main site administrator; every change leaves its act.
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/clilib.php');

[$options, $unrecognised] = cli_get_params([
    'help' => false,
    'list' => false,
    'create' => false,
    'enable' => false,
    'revoke' => false,
    'idnumber' => '',
    'name' => '',
    'description' => '',
    'units' => '',
    'scope' => '',
    'user' => '',
    'func' => '',
    'reason' => '',
    'until' => '',
    'enablement' => 0,
], ['h' => 'help']);
if ($unrecognised) {
    cli_error(get_string('cliunknowoption', 'admin', implode("\n  ", $unrecognised)));
}
if ($options['help']) {
    echo get_string('cli_scopes_help', 'local_crea') . "\n";
    exit(0);
}

\core\session\manager::set_user(get_admin());
try {
    cli_writeln(\local_crea\local\scope\scope_cli::run($options));
} catch (\moodle_exception $e) {
    cli_error($e->getMessage());
}
exit(0);

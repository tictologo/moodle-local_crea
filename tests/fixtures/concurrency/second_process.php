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
 * Second PHP process of the concurrency tests (Codex S16–S18, S18-16; S21): it connects to the PHPUnit site with its
 * own database connection and takes the real lock of Moodle on a project, as a second request would.
 *
 * Arguments (JSON in argv[1]): autoload, bootstrap, mode, projectid, userid, revision, marker, seconds.
 * - write: project_guard::write() as the user, writing the marker once inside the lock and then waiting.
 * - hold: only the lock of the project, writing the marker once it is held and then waiting.
 * - apply: waits for the marker of the test (go), then applies the authorised change of structure requestid with the
 *   given revision, as the DI would from a second tab; prints applied or the rule that refused it.
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// phpcs:disable moodle.Files.MoodleInternal.MoodleInternalGlobalState
// phpcs:disable moodle.PHP.ForbiddenGlobalUse.BadGlobal

$args = json_decode($argv[1] ?? '', true);
if (!is_array($args)) {
    fwrite(STDERR, "Faltan los argumentos\n");
    exit(2);
}
require($args['autoload']);
define('PHPUNIT_UTIL', true);
require($args['bootstrap']);

$user = $DB->get_record('user', ['id' => $args['userid']], '*', MUST_EXIST);
\core\session\manager::set_user($user);
if ($args['mode'] === 'apply') {
    $until = microtime(true) + 60;
    while (!file_exists($args['marker']) && microtime(true) < $until) {
        usleep(10000);
    }
    try {
        \local_crea\local\structure\structure_service::apply(
            (int)$args['projectid'],
            (int)$args['revision'],
            (int)$args['requestid'],
            'Constancia ficticia (segundo proceso).'
        );
        echo "applied\n";
    } catch (\local_crea\local\access\rule_exception $e) {
        echo $e->rule . "\n";
    }
} else if ($args['mode'] === 'write') {
    \local_crea\local\project\project_guard::write(
        $args['action'],
        (int)$args['projectid'],
        (int)$args['revision'],
        function () use ($args) {
            file_put_contents($args['marker'], (string)getmypid());
            sleep((int)$args['seconds']);
        }
    );
    echo "written\n";
} else {
    $lock = \core\lock\lock_config::get_lock_factory('local_crea_project')->get_lock('project_' . $args['projectid'], 5);
    if (!$lock) {
        fwrite(STDERR, "Sin lock\n");
        exit(3);
    }
    file_put_contents($args['marker'], (string)getmypid());
    sleep((int)$args['seconds']);
    $lock->release();
    echo "released\n";
}

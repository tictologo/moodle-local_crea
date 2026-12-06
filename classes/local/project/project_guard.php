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

namespace local_crea\local\project;

use local_crea\local\access\access_service;
use local_crea\local\access\rule_exception;

/**
 * Serialises writes on one project and checks the revision the actor had open (RN-023, PA-X-002).
 *
 * Takes a \core\lock per project, opens a delegated transaction, compares project.revision with the
 * expected one, runs the write and increments the revision. Two tabs or a double click therefore
 * never apply the same write twice: the second one finds a newer revision and is rejected.
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class project_guard {
    /** @var int Seconds to wait for the project lock. */
    private const LOCK_TIMEOUT = 10;

    /**
     * Run a write on a project.
     *
     * Authorisation comes first, inside the lock, so the check sees the state the write changes and
     * an unauthorised actor learns nothing about the project, not even that its revision changed.
     *
     * @param string $action Action of access_service that authorises the write.
     * @param int $projectid
     * @param int $expectedrevision Revision the actor had open.
     * @param callable $write function(\stdClass $project, \local_crea\local\access\grant $grant): mixed
     * @return mixed What the callback returned.
     * @throws \local_crea\local\access\access_denied when not authorised.
     * @throws rule_exception stale when the revision changed, busy when the lock is not available.
     */
    public static function write(string $action, int $projectid, int $expectedrevision, callable $write) {
        global $DB, $USER;

        if ($DB->is_transaction_started()) {
            // The lock must outlive the real commit: the guard is always the outermost transaction.
            throw new \coding_exception('project_guard::write() cannot run inside another transaction');
        }
        // Without authority the actor never waits for, nor learns about, a write in progress.
        if (!access_service::can($action, $projectid)) {
            throw new \local_crea\local\access\access_denied();
        }
        $factory = \core\lock\lock_config::get_lock_factory('local_crea_project');
        $lock = $factory->get_lock('project_' . $projectid, self::LOCK_TIMEOUT);
        if (!$lock) {
            throw new rule_exception('busy');
        }
        try {
            $transaction = $DB->start_delegated_transaction();
            try {
                $grant = access_service::authorize($action, $projectid);
                $project = $DB->get_record('local_crea_project', ['id' => $projectid], '*', MUST_EXIST);
                if ((int)$project->revision !== $expectedrevision) {
                    throw new rule_exception('stale');
                }
                $result = $write($project, $grant);
                $DB->update_record('local_crea_project', (object)[
                    'id' => $projectid,
                    'revision' => $expectedrevision + 1,
                    'usermodified' => $USER->id,
                    'timemodified' => time(),
                ]);
                $transaction->allow_commit();
            } catch (\Throwable $e) {
                $transaction->rollback($e);
            }
        } finally {
            $lock->release();
        }
        return $result;
    }
}

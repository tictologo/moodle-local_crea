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

    /** @var array<int, \local_crea\local\access\grant|true> Writes in progress: grant of write(), true for service(). */
    private static array $active = [];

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
        $lock = self::lock($projectid);
        try {
            $transaction = $DB->start_delegated_transaction();
            try {
                $grant = access_service::authorize($action, $projectid);
                self::$active[$projectid] = $grant;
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
                unset(self::$active[$projectid]);
                $transaction->rollback($e);
            }
        } finally {
            unset(self::$active[$projectid]);
            $lock->release();
        }
        return $result;
    }

    /**
     * Run a service write on a project that is not an academic act of a person: Privacy API deletions
     * and integrity alerts (Codex S1–S3 #1 and #7).
     *
     * It shares the project lock with write(), so it never interleaves with an act that cites or
     * changes the same rows; the callback must read again what it acts on. It does not change the
     * project revision: nothing an actor has open becomes stale. The caller has already decided why
     * the service may act (Privacy API request, consult authority).
     *
     * @param int $projectid
     * @param callable $write function(): mixed
     * @return mixed What the callback returned.
     * @throws rule_exception busy when the lock is not available.
     */
    public static function service(int $projectid, callable $write) {
        global $DB;

        if ($DB->is_transaction_started()) {
            throw new \coding_exception('project_guard::service() cannot run inside another transaction');
        }
        $lock = self::lock($projectid);
        try {
            $transaction = $DB->start_delegated_transaction();
            try {
                self::$active[$projectid] = true;
                $result = $write();
                $transaction->allow_commit();
            } catch (\Throwable $e) {
                unset(self::$active[$projectid]);
                $transaction->rollback($e);
            }
        } finally {
            unset(self::$active[$projectid]);
            $lock->release();
        }
        return $result;
    }

    /**
     * Whether this exact grant belongs to the write() in progress on its project (S3-7).
     *
     * Evidence services call this: a transaction opened elsewhere, a grant kept from an earlier
     * request or a grant built by hand is not a guarded write.
     *
     * @param \local_crea\local\access\grant $grant
     * @return bool
     */
    public static function is_active(\local_crea\local\access\grant $grant): bool {
        $projectid = (int)$grant->projectid;
        return $projectid > 0 && isset(self::$active[$projectid]) && self::$active[$projectid] === $grant;
    }

    /**
     * Whether a service() write is in progress on the project.
     *
     * @param int $projectid
     * @return bool
     */
    public static function in_service(int $projectid): bool {
        return (self::$active[$projectid] ?? null) === true;
    }

    /**
     * Take the project lock.
     *
     * @param int $projectid
     * @return \core\lock\lock
     */
    private static function lock(int $projectid): \core\lock\lock {
        $factory = \core\lock\lock_config::get_lock_factory('local_crea_project');
        $lock = $factory->get_lock('project_' . $projectid, self::LOCK_TIMEOUT);
        if (!$lock) {
            throw new rule_exception('busy');
        }
        return $lock;
    }
}

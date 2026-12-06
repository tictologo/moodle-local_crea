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

namespace local_crea\local\enablement;

use local_crea\local\access\incompatibility as inc;
use local_crea\local\access\rule_exception;
use local_crea\local\evidence\act_log;

/**
 * Enablement of people by scope and function (D6, RF-C01-004). Enabling gives no access to any
 * project by itself (RN-005): authority over a project needs a current assignment.
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class enablement_service {
    /**
     * Enable a person in a scope for a function.
     *
     * @param int $scopeid
     * @param int $userid
     * @param string $func leader, di, expert, supervisor or ev.
     * @param string $reason
     * @param int $timestart 0 = now.
     * @param int $timeend 0 = open ended.
     * @return int Enablement id.
     */
    public static function grant(
        int $scopeid,
        int $userid,
        string $func,
        string $reason = '',
        int $timestart = 0,
        int $timeend = 0
    ): int {
        global $DB, $USER;

        require_capability('local/crea:enable', \context_system::instance());
        if (!in_array($func, inc::ENABLE_FUNCS, true)) {
            throw new rule_exception('invalidfunc');
        }
        $DB->get_record('local_crea_scope', ['id' => $scopeid, 'status' => 'active'], 'id', MUST_EXIST);
        \core_user::require_active_user(\core_user::get_user($userid, '*', MUST_EXIST));
        $now = time();
        $timestart = $timestart ?: $now;
        if ($timeend && $timeend <= $timestart) {
            throw new \invalid_parameter_exception('timeend must be after timestart');
        }

        self::require_no_transaction();
        $reason = clean_param($reason, PARAM_TEXT);
        // The same key as revoke(): a grant and a revoke of the same person, scope and function never
        // interleave, and the duplicate check runs inside the lock (S2-12, Codex S1–S3 #2).
        $lock = self::lock(self::key($scopeid, $userid, $func));
        try {
            $open = $DB->record_exists_select(
                'local_crea_enablement',
                'scopeid = :scopeid AND userid = :userid AND func = :func AND timerevoked = 0 AND (timeend = 0 OR timeend > :now)',
                ['scopeid' => $scopeid, 'userid' => $userid, 'func' => $func, 'now' => $now]
            );
            if ($open) {
                throw new rule_exception('duplicate');
            }
            $transaction = $DB->start_delegated_transaction();
            $id = (int)$DB->insert_record('local_crea_enablement', (object)[
                'scopeid' => $scopeid,
                'userid' => $userid,
                'func' => $func,
                'timestart' => $timestart,
                'timeend' => $timeend,
                'grantedby' => $USER->id,
                'reason' => $reason,
                'timecreated' => $now,
                'timemodified' => $now,
            ]);
            act_log::record([
                'scopeid' => $scopeid,
                'objecttype' => 'enablement',
                'objectid' => $id,
                'action' => 'enable',
                'func' => 'admin',
                'userid' => $USER->id,
                'reason' => $reason,
                'payload' => ['after' => ['userid' => $userid, 'func' => $func, 'timestart' => $timestart,
                    'timeend' => $timeend]],
            ]);
            $transaction->allow_commit();
        } finally {
            $lock->release();
        }
        return $id;
    }

    /**
     * Revoke an enablement. The row stays as history; current assignments lose effect because
     * access_service requires a current enablement too.
     *
     * @param int $enablementid
     * @param string $reason Mandatory.
     */
    public static function revoke(int $enablementid, string $reason): void {
        global $DB, $USER;

        require_capability('local/crea:enable', \context_system::instance());
        $reason = trim(clean_param($reason, PARAM_TEXT));
        if ($reason === '') {
            throw new rule_exception('reasonrequired');
        }
        self::require_no_transaction();
        $key = $DB->get_record('local_crea_enablement', ['id' => $enablementid], 'scopeid, userid, func', MUST_EXIST);
        $lock = self::lock(self::key((int)$key->scopeid, (int)$key->userid, (string)$key->func));
        try {
            $enablement = $DB->get_record('local_crea_enablement', ['id' => $enablementid], '*', MUST_EXIST);
            if ((int)$enablement->timerevoked > 0) {
                throw new rule_exception('alreadyrevoked');
            }
            self::write_revoke($enablement, $reason);
        } finally {
            $lock->release();
        }
    }

    /**
     * Mark an enablement revoked and record the act in one transaction.
     *
     * @param \stdClass $enablement
     * @param string $reason
     */
    private static function write_revoke(\stdClass $enablement, string $reason): void {
        global $DB, $USER;

        $now = time();
        $transaction = $DB->start_delegated_transaction();
        $DB->update_record('local_crea_enablement', (object)[
            'id' => $enablement->id,
            'timerevoked' => $now,
            'revokedby' => $USER->id,
            'timemodified' => $now,
        ]);
        act_log::record([
            'scopeid' => $enablement->scopeid,
            'objecttype' => 'enablement',
            'objectid' => $enablement->id,
            'action' => 'revoke',
            'func' => 'admin',
            'userid' => $USER->id,
            'reason' => $reason,
            'payload' => ['before' => ['userid' => (int)$enablement->userid, 'func' => $enablement->func,
                'timerevoked' => 0], 'after' => ['timerevoked' => $now]],
        ]);
        $transaction->allow_commit();
    }

    /**
     * Lock key shared by grant() and revoke() for one person, scope and function.
     *
     * @param int $scopeid
     * @param int $userid
     * @param string $func
     * @return string
     */
    private static function key(int $scopeid, int $userid, string $func): string {
        return "enablement_{$scopeid}_{$userid}_{$func}";
    }

    /**
     * The lock must outlive the real commit: enablement changes are always the outermost transaction
     * (S2-12, Codex S1–S3 #3).
     */
    private static function require_no_transaction(): void {
        global $DB;

        if ($DB->is_transaction_started()) {
            throw new \coding_exception('Enablement changes cannot run inside another transaction');
        }
    }

    /**
     * Take a lock that serialises one enablement change.
     *
     * @param string $resource
     * @return \core\lock\lock
     */
    private static function lock(string $resource): \core\lock\lock {
        $lock = \core\lock\lock_config::get_lock_factory('local_crea_enablement')->get_lock($resource, 10);
        if (!$lock) {
            throw new rule_exception('busy');
        }
        return $lock;
    }
}

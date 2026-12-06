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

namespace local_crea\local\evidence;

/**
 * Insert-only log of formal acts (T1 «Tabla de actos», RN-007, RN-010).
 *
 * This class only inserts. No code path of CREA updates or deletes a row of local_crea_act;
 * the Privacy API is the only exception and DT-6 keeps formal acts.
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class act_log {
    /** @var string[] Fields covered by the act fingerprint, in table order. */
    private const FINGERPRINTED = [
        'projectid', 'scopeid', 'objecttype', 'objectid', 'objectversion', 'action', 'func', 'userid',
        'assignmentid', 'enablementid', 'result', 'reason', 'informant', 'timedeclared', 'payload', 'timecreated',
    ];

    /**
     * Record an act.
     *
     * @param array $data Keys: objecttype, action, func, userid (required); projectid, scopeid, objectid,
     *        objectversion, assignmentid, enablementid, result, reason, informant, timedeclared, payload (array).
     * @return int Id of the new act.
     */
    public static function record(array $data): int {
        global $DB;

        foreach (['objecttype', 'action', 'func', 'userid'] as $required) {
            if (empty($data[$required])) {
                throw new \coding_exception('Act without ' . $required);
            }
        }
        $act = (object)[
            'projectid' => isset($data['projectid']) ? (int)$data['projectid'] : null,
            'scopeid' => isset($data['scopeid']) ? (int)$data['scopeid'] : null,
            'objecttype' => (string)$data['objecttype'],
            'objectid' => (int)($data['objectid'] ?? 0),
            'objectversion' => (int)($data['objectversion'] ?? 0),
            'action' => (string)$data['action'],
            'func' => (string)$data['func'],
            'userid' => (int)$data['userid'],
            'assignmentid' => isset($data['assignmentid']) ? (int)$data['assignmentid'] : null,
            'enablementid' => isset($data['enablementid']) ? (int)$data['enablementid'] : null,
            'result' => isset($data['result']) ? (string)$data['result'] : null,
            'reason' => isset($data['reason']) && $data['reason'] !== '' ? (string)$data['reason'] : null,
            'informant' => isset($data['informant']) ? (string)$data['informant'] : null,
            'timedeclared' => (int)($data['timedeclared'] ?? 0),
            'payload' => isset($data['payload']) ? canonical_json::encode($data['payload']) : null,
            'timecreated' => time(),
        ];
        $act->sha256 = self::fingerprint($act);
        return (int)$DB->insert_record('local_crea_act', $act);
    }

    /**
     * Compute the fingerprint of an act row.
     *
     * @param \stdClass $act
     * @return string
     */
    public static function fingerprint(\stdClass $act): string {
        $data = [];
        foreach (self::FINGERPRINTED as $field) {
            $value = $act->{$field} ?? null;
            // Databases return numbers as strings: normalise so the fingerprint survives a read.
            if ($value === null) {
                $data[$field] = null;
            } else if (self::is_int_field($field)) {
                $data[$field] = (int)$value;
            } else {
                $data[$field] = (string)$value;
            }
        }
        return canonical_json::sha256($data);
    }

    /**
     * Whether a stored act still matches its fingerprint.
     *
     * @param \stdClass $act Row of local_crea_act.
     * @return bool
     */
    public static function verify(\stdClass $act): bool {
        return hash_equals((string)$act->sha256, self::fingerprint($act));
    }

    /**
     * Whether a fingerprinted field is an integer column.
     *
     * @param string $field
     * @return bool
     */
    private static function is_int_field(string $field): bool {
        return in_array($field, ['projectid', 'scopeid', 'objectid', 'objectversion', 'userid', 'assignmentid',
            'enablementid', 'timedeclared', 'timecreated'], true);
    }
}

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
        $act->id = (int)$DB->insert_record('local_crea_act', $act);
        // Pending items and notices of the act, in the same transaction (C07, S19-2).
        try {
            \local_crea\local\inbox\pending_rules::after_act($act);
        } catch (\dml_exception $e) {
            // A database error leaves the transaction unusable: the act cannot be kept without its items.
            throw $e;
        } catch (\Throwable $e) {
            // An inbox rule never undoes the act it follows (S19-10); the failure is reported.
            debugging('local_crea pending rule failed for act ' . $act->id . ': ' . $e->getMessage(), DEBUG_DEVELOPER);
        }
        return $act->id;
    }

    /** @var int Acts read per batch when a record of a component filters them (S15-9). */
    public const SCAN_BATCH = 200;

    /**
     * The newest acts of a project that a record of a component keeps, newest first. The acts are read in
     * batches until $limit of them are kept or the history ends, so unrelated acts never push the pertinent
     * ones out of the page (S15-9). Nothing is deleted: the full history stays in the acts.
     *
     * @param int $projectid
     * @param string[] $objecttypes
     * @param string[] $actions
     * @param callable $keep fn(\stdClass $act, array $data): mixed; null drops the act, anything else is
     *        stored in $act->change, with the decoded payload in $act->data.
     * @param int $limit Most acts to return.
     * @return \stdClass[]
     */
    public static function scan(int $projectid, array $objecttypes, array $actions, callable $keep, int $limit): array {
        global $DB;
        [$typesql, $typeparams] = $DB->get_in_or_equal($objecttypes, SQL_PARAMS_NAMED, 'ot');
        [$actsql, $actparams] = $DB->get_in_or_equal($actions, SQL_PARAMS_NAMED, 'ac');
        $params = $typeparams + $actparams + ['projectid' => $projectid];
        $select = "projectid = :projectid AND objecttype $typesql AND action $actsql";
        $out = [];
        $from = 0;
        while (count($out) < $limit) {
            $acts = $DB->get_records_select(
                'local_crea_act',
                $select,
                $params,
                'timecreated DESC, id DESC',
                '*',
                $from,
                self::SCAN_BATCH
            );
            foreach ($acts as $act) {
                $data = json_decode((string)$act->payload, true) ?: [];
                $change = $keep($act, $data);
                if ($change === null) {
                    continue;
                }
                $act->data = $data;
                $act->change = $change;
                $out[] = $act;
                if (count($out) >= $limit) {
                    break;
                }
            }
            if (count($acts) < self::SCAN_BATCH) {
                break;
            }
            $from += self::SCAN_BATCH;
        }
        return $out;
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

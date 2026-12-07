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

use local_crea\local\access\access_service;
use local_crea\local\access\incompatibility as inc;
use local_crea\local\access\rule_exception;
use local_crea\local\evidence\act_log;

/**
 * Declared availability of a person in a scope (RF-C01-008, HU-C01-008, RN-030).
 *
 * Availability is a traceable declaration: what is declared, who declares it, its source, who
 * records it and when. CREA never calculates occupation, ranking or capacity, never converts
 * academic hours into work and never assumes availability when nothing is declared («No declarado»).
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class availability_service {
    /**
     * The scope leader records the availability that a person declared.
     *
     * The declaration is written on every current enablement of the person in the scope, so each
     * function shows the same data; the act keeps the source and the date of the declaration.
     *
     * @param int $scopeid
     * @param int $userid Person whose availability is declared (who declares).
     * @param string $availability Text of the declaration (required).
     * @param string $source Where it was declared: message, meeting... (required).
     * @param int $timedeclared Date of the declaration; today when 0. Never in the future.
     * @return int Id of the act.
     */
    public static function declare(
        int $scopeid,
        int $userid,
        string $availability,
        string $source,
        int $timedeclared = 0
    ): int {
        global $DB;

        access_service::authorize('declare_availability', 0, $scopeid);
        $availability = trim(clean_param($availability, PARAM_TEXT));
        $source = trim(clean_param($source, PARAM_TEXT));
        if ($availability === '') {
            throw new rule_exception('availabilityrequired');
        }
        if ($source === '') {
            throw new rule_exception('sourcerequired');
        }
        $now = time();
        $timedeclared = $timedeclared ?: $now;
        if ($timedeclared > $now) {
            throw new rule_exception('futuredeclaration');
        }
        if ($DB->is_transaction_started()) {
            throw new \coding_exception('availability_service::declare() cannot run inside another transaction');
        }
        $factory = \core\lock\lock_config::get_lock_factory('local_crea_availability');
        $lock = $factory->get_lock('availability_' . $scopeid . '_' . $userid, 10);
        if (!$lock) {
            throw new rule_exception('busy');
        }
        try {
            // Authority may have ended while waiting for the lock: decide again with what holds now (S9-11).
            $grant = access_service::authorize('declare_availability', 0, $scopeid);
            $enablements = self::enablements($scopeid, $userid);
            if (!$enablements) {
                throw new rule_exception('notenabled');
            }
            $first = reset($enablements);
            $before = ['availability' => $first->availability, 'declaredby' => (int)$first->declaredby,
                'recordedby' => (int)$first->recordedby, 'timedeclared' => (int)$first->timedeclared];
            $transaction = $DB->start_delegated_transaction();
            try {
                foreach ($enablements as $enablement) {
                    $DB->update_record('local_crea_enablement', (object)[
                        'id' => $enablement->id,
                        'availability' => $availability,
                        'declaredby' => $userid,
                        'recordedby' => $grant->userid,
                        'timedeclared' => $timedeclared,
                        'timemodified' => $now,
                    ]);
                }
                $actid = act_log::record($grant->act_fields() + [
                    'objecttype' => 'enablement',
                    'objectid' => (int)$first->id,
                    'action' => 'availability',
                    'result' => 'declared',
                    'informant' => $source,
                    'timedeclared' => $timedeclared,
                    'payload' => [
                        'userid' => $userid,
                        'enablements' => array_map('intval', array_keys($enablements)),
                        'before' => $before,
                        'after' => ['availability' => $availability, 'declaredby' => $userid,
                            'recordedby' => $grant->userid, 'timedeclared' => $timedeclared],
                    ],
                ]);
                $transaction->allow_commit();
            } catch (\Throwable $e) {
                $transaction->rollback($e);
            }
        } finally {
            $lock->release();
        }
        return $actid;
    }

    /**
     * Current declaration of a person in a scope, or null when nothing is declared.
     *
     * @param int $scopeid
     * @param int $userid
     * @return \stdClass|null availability, declaredby, recordedby, timedeclared and source.
     */
    public static function current(int $scopeid, int $userid): ?\stdClass {
        global $DB;

        $declared = null;
        $enablements = self::enablements($scopeid, $userid);
        foreach ($enablements as $enablement) {
            if (trim((string)$enablement->availability) === '') {
                continue;
            }
            if (!$declared || (int)$enablement->timemodified > (int)$declared->timemodified) {
                $declared = $enablement;
            }
        }
        if (!$declared) {
            return null;
        }
        // The act is linked to the first enablement of the declaration: look at all of them.
        [$insql, $inparams] = $DB->get_in_or_equal(array_keys($enablements), SQL_PARAMS_NAMED, 'enb');
        $acts = $DB->get_records_select(
            'local_crea_act',
            "scopeid = :scopeid AND objecttype = 'enablement' AND action = 'availability' AND objectid $insql",
            ['scopeid' => $scopeid] + $inparams,
            'id DESC',
            'id, informant',
            0,
            1
        );
        $act = $acts ? reset($acts) : null;
        return (object)[
            'availability' => (string)$declared->availability,
            'declaredby' => (int)$declared->declaredby,
            'recordedby' => (int)$declared->recordedby,
            'timedeclared' => (int)$declared->timedeclared,
            'source' => $act ? (string)$act->informant : '',
        ];
    }

    /**
     * Current enablements of a person in a scope, leaders included.
     *
     * @param int $scopeid
     * @param int $userid
     * @return \stdClass[] Keyed by id, oldest first.
     */
    public static function enablements(int $scopeid, int $userid): array {
        global $DB;

        $now = time();
        [$insql, $params] = $DB->get_in_or_equal(inc::ENABLE_FUNCS, SQL_PARAMS_NAMED, 'func');
        return $DB->get_records_select(
            'local_crea_enablement',
            "scopeid = :scopeid AND userid = :userid AND func $insql AND timerevoked = 0
             AND timestart <= :now1 AND (timeend = 0 OR timeend > :now2)",
            $params + ['scopeid' => $scopeid, 'userid' => $userid, 'now1' => $now, 'now2' => $now],
            'id ASC'
        );
    }
}

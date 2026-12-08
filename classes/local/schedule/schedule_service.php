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

namespace local_crea\local\schedule;

use local_crea\local\access\access_service;
use local_crea\local\access\grant;
use local_crea\local\access\rule_exception;
use local_crea\local\calendar\calendar_service as cal;
use local_crea\local\evidence\act_log;
use local_crea\local\project\project_guard;

/**
 * Commitments and rescheduling of a project (RF-C01-007, HU-C01-007, RN-020, RN-021, D5).
 *
 * The general commitment is the reception «Recibido conforme por Experiencia Virtual». Only the
 * designated supervisor moves it, directly or by authorising a request of the DI; the original date
 * and every change stay in the history with before, after, reason and author. The DI coordinates
 * operational dates within the general commitment. The calendar never moves a date: a non-working
 * day only warns, proposes the next working day and can be kept with a reason.
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class schedule_service {
    /**
     * Move the general commitment directly (supervisor designated, D5; P2 «Reprogramar compromiso»).
     * Pending requests of the DI for the general date become obsolete.
     *
     * @param int $projectid
     * @param int $expectedrevision Revision the supervisor had open.
     * @param int $date New date (any time of the local day).
     * @param string $reason Reason and impact.
     * @param bool $keepnonworking Keep a non-working day; the reason explains it.
     * @return int New revision.
     */
    public static function reschedule_general(
        int $projectid,
        int $expectedrevision,
        int $date,
        string $reason,
        bool $keepnonworking = false
    ): int {
        $reason = self::reason($reason);
        project_guard::write(
            'authorize_general_date',
            $projectid,
            $expectedrevision,
            function (\stdClass $project, grant $grant) use ($date, $reason, $keepnonworking) {
                global $DB;

                $general = self::general((int)$project->id);
                $date = self::check_general_date((int)$project->id, $general, $date, $keepnonworking);
                $obsolete = [];
                $pending = $DB->get_records('local_crea_decision', ['projectid' => $project->id, 'kind' => 'general',
                    'status' => 'pending'], 'id ASC');
                foreach ($pending as $decision) {
                    $DB->update_record('local_crea_decision', (object)[
                        'id' => $decision->id,
                        'status' => 'obsolete',
                        'decidedby' => $grant->userid,
                        'timedecided' => time(),
                        'conditions' => $reason,
                        'usermodified' => $grant->userid,
                        'timemodified' => time(),
                    ]);
                    $obsolete[] = (int)$decision->id;
                }
                self::move($grant, $project, $general, $date, $reason, $keepnonworking, null, $obsolete);
            }
        );
        return $expectedrevision + 1;
    }

    /**
     * Keep the general commitment on a day that became non-working (designated supervisor, P2 «Confirmar o
     * reprogramar», PA-C07-004A). The date never moves by itself (RN-021): keeping it is an act with its
     * reason and the real time of the act, never back-dated (PA-C07-004B).
     *
     * @param int $projectid
     * @param int $expectedrevision
     * @param string $reason
     * @return int New revision.
     */
    public static function confirm_general(int $projectid, int $expectedrevision, string $reason): int {
        $reason = self::reason($reason);
        project_guard::write(
            'authorize_general_date',
            $projectid,
            $expectedrevision,
            function (\stdClass $project, grant $grant) use ($reason) {
                $general = self::general((int)$project->id);
                $day = cal::day_of((int)$general->datecurrent);
                if (cal::is_working_day($day)) {
                    // Only a date on a non-working day needs to be confirmed.
                    throw new rule_exception('workingday');
                }
                $state = self::commitment_state($general);
                act_log::record($grant->act_fields() + [
                    'objecttype' => 'commitment',
                    'objectid' => (int)$general->id,
                    'objectversion' => (int)$project->revision + 1,
                    'action' => 'confirm_date',
                    'result' => 'general',
                    'reason' => $reason,
                    'payload' => ['before' => $state, 'after' => $state, 'keptnonworking' => true,
                        'calendar' => cal::version()],
                ]);
            }
        );
        return $expectedrevision + 1;
    }

    /**
     * Ask the designated supervisor to move the general commitment (DI, P1 «Solicitar cambio del
     * compromiso general»). The current date stays until someone authorises (PA-C01-007B).
     *
     * @param int $projectid
     * @param int $expectedrevision
     * @param int $date Proposed date.
     * @param string $reason
     * @param string $proposal Optional proposal and impact.
     * @param bool $keepnonworking Propose a non-working day on purpose.
     * @return int Id of the decision.
     */
    public static function request_general(
        int $projectid,
        int $expectedrevision,
        int $date,
        string $reason,
        string $proposal = '',
        bool $keepnonworking = false
    ): int {
        $reason = self::reason($reason);
        $proposal = trim(clean_param($proposal, PARAM_TEXT));
        return project_guard::write(
            'request_general_date',
            $projectid,
            $expectedrevision,
            function (\stdClass $project, grant $grant) use ($date, $reason, $proposal, $keepnonworking) {
                global $DB;

                $general = self::general((int)$project->id);
                $date = self::check_general_date((int)$project->id, $general, $date, $keepnonworking);
                if (
                    $DB->record_exists('local_crea_decision', ['projectid' => $project->id, 'kind' => 'general',
                        'status' => 'pending'])
                ) {
                    throw new rule_exception('pendingrequest');
                }
                $now = time();
                $payload = [
                    'commitmentid' => (int)$general->id,
                    'current' => (int)$general->datecurrent,
                    'original' => (int)$general->dateoriginal,
                    'proposal' => $proposal,
                    'keptnonworking' => $keepnonworking && !cal::is_working_day(cal::day_of($date)),
                ];
                $id = (int)$DB->insert_record('local_crea_decision', (object)[
                    'projectid' => $project->id,
                    'kind' => 'general',
                    'proposerid' => $grant->userid,
                    'reason' => $reason,
                    'targetdate' => $date,
                    'status' => 'pending',
                    'decidedby' => 0,
                    'timedecided' => 0,
                    'replacedby' => 0,
                    'baserevision' => (int)$project->revision,
                    'payload' => json_encode($payload),
                    'usermodified' => $grant->userid,
                    'timecreated' => $now,
                    'timemodified' => $now,
                ]);
                act_log::record($grant->act_fields() + [
                    'objecttype' => 'decision',
                    'objectid' => $id,
                    'objectversion' => (int)$project->revision + 1,
                    'action' => 'request',
                    'result' => 'general',
                    'reason' => $reason,
                    'payload' => ['kind' => 'general', 'target' => $date] + $payload,
                ]);
                return $id;
            }
        );
    }

    /**
     * Authorise or reject a pending request of the general date (supervisor designated, D5).
     * Authorising applies the date in the same act; rejecting leaves everything as it was.
     *
     * @param int $decisionid
     * @param int $expectedrevision Revision of the project the supervisor had open.
     * @param bool $authorize
     * @param string $reason Reason of the decision and its conditions.
     * @param bool $keepnonworking Authorise a non-working day on purpose.
     * @return int New revision.
     */
    public static function decide_general(
        int $decisionid,
        int $expectedrevision,
        bool $authorize,
        string $reason,
        bool $keepnonworking = false
    ): int {
        global $DB;

        $reason = self::reason($reason);
        $projectid = (int)$DB->get_field('local_crea_decision', 'projectid', ['id' => $decisionid, 'kind' => 'general']);
        if ($projectid <= 0) {
            throw new \local_crea\local\access\access_denied();
        }
        project_guard::write(
            'authorize_general_date',
            $projectid,
            $expectedrevision,
            function (\stdClass $project, grant $grant) use ($decisionid, $authorize, $reason, $keepnonworking) {
                global $DB;

                $decision = $DB->get_record('local_crea_decision', ['id' => $decisionid], '*', MUST_EXIST);
                if ($decision->status !== 'pending') {
                    throw new rule_exception('notpending');
                }
                $general = self::general((int)$project->id);
                $date = (int)$decision->targetdate;
                if ($authorize) {
                    $date = self::check_general_date((int)$project->id, $general, $date, $keepnonworking);
                }
                $status = $authorize ? 'authorized' : 'rejected';
                $DB->update_record('local_crea_decision', (object)[
                    'id' => $decision->id,
                    'status' => $status,
                    'conditions' => $reason,
                    'decidedby' => $grant->userid,
                    'timedecided' => time(),
                    'usermodified' => $grant->userid,
                    'timemodified' => time(),
                ]);
                act_log::record($grant->act_fields() + [
                    'objecttype' => 'decision',
                    'objectid' => (int)$decision->id,
                    'objectversion' => (int)$project->revision + 1,
                    'action' => 'decide',
                    'result' => $status,
                    'reason' => $reason,
                    'payload' => ['kind' => 'general', 'target' => $date, 'proposerid' => (int)$decision->proposerid],
                ]);
                if ($authorize) {
                    self::move($grant, $project, $general, $date, $reason, $keepnonworking, (int)$decision->id, []);
                }
            }
        );
        return $expectedrevision + 1;
    }

    /**
     * Record, move or confirm an operational date within the general commitment (DI).
     *
     * @param int $projectid
     * @param int $expectedrevision
     * @param int $commitmentid 0 to record a new operational date.
     * @param string $title What the date commits to; required for a new date.
     * @param int $date
     * @param string $reason Required to move or to confirm an existing date.
     * @param bool $keepnonworking Keep a non-working day; the reason explains it.
     * @return int Id of the operational commitment.
     */
    public static function set_operational(
        int $projectid,
        int $expectedrevision,
        int $commitmentid,
        string $title,
        int $date,
        string $reason = '',
        bool $keepnonworking = false
    ): int {
        $title = trim(clean_param($title, PARAM_TEXT));
        $reason = trim(clean_param($reason, PARAM_TEXT));
        return project_guard::write(
            'operational_date',
            $projectid,
            $expectedrevision,
            function (\stdClass $project, grant $grant) use ($commitmentid, $title, $date, $reason, $keepnonworking) {
                global $DB;

                $general = self::general((int)$project->id);
                $current = null;
                if ($commitmentid > 0) {
                    $current = $DB->get_record('local_crea_commitment', ['id' => $commitmentid,
                        'projectid' => $project->id, 'kind' => 'operational', 'status' => 'agreed']);
                    if (!$current) {
                        throw new rule_exception('invaliddate');
                    }
                    if ($reason === '') {
                        throw new rule_exception('reasonrequired');
                    }
                } else if ($title === '') {
                    throw new rule_exception('titlerequired');
                }
                $date = self::normalise($date);
                if ($date > (int)$general->datecurrent) {
                    // Operational dates fit within the general commitment (RF-C01-007).
                    throw new rule_exception('beyondgeneral');
                }
                $day = cal::day_of($date);
                $confirm = $current && (int)$current->datecurrent === $date;
                if (!$confirm && $day < cal::today()) {
                    throw new rule_exception('pastdate');
                }
                self::check_working($day, $keepnonworking, $reason);

                $now = time();
                $before = $current ? self::commitment_state($current) : null;
                if ($current) {
                    $record = (object)['id' => $current->id, 'datecurrent' => $date, 'usermodified' => $grant->userid,
                        'timemodified' => $now];
                    $DB->update_record('local_crea_commitment', $record);
                    $id = (int)$current->id;
                } else {
                    $id = (int)$DB->insert_record('local_crea_commitment', (object)[
                        'projectid' => $project->id,
                        'kind' => 'operational',
                        'title' => \core_text::substr($title, 0, 255),
                        'dateoriginal' => $date,
                        'datecurrent' => $date,
                        'responsibleid' => $grant->userid,
                        'status' => 'agreed',
                        'usermodified' => $grant->userid,
                        'timecreated' => $now,
                        'timemodified' => $now,
                    ]);
                }
                $after = self::commitment_state($DB->get_record('local_crea_commitment', ['id' => $id], '*', MUST_EXIST));
                act_log::record($grant->act_fields() + [
                    'objecttype' => 'commitment',
                    'objectid' => $id,
                    'objectversion' => (int)$project->revision + 1,
                    'action' => $current ? ($confirm ? 'confirm_date' : 'reschedule') : 'operational_set',
                    'result' => 'operational',
                    'reason' => $reason,
                    'payload' => ['before' => $before, 'after' => $after,
                        'keptnonworking' => !cal::is_working_day($day)],
                ]);
                return $id;
            }
        );
    }

    /**
     * Current general commitment of a project.
     *
     * @param int $projectid
     * @return \stdClass
     * @throws rule_exception nogeneral when the project has no agreed general commitment.
     */
    public static function general(int $projectid): \stdClass {
        global $DB;

        $general = $DB->get_record('local_crea_commitment', ['projectid' => $projectid, 'kind' => 'general',
            'status' => 'agreed'], '*', IGNORE_MULTIPLE);
        if (!$general) {
            throw new rule_exception('nogeneral');
        }
        return $general;
    }

    /**
     * Pending request of the general date, if any.
     *
     * @param int $projectid
     * @return \stdClass|null
     */
    public static function pending_general(int $projectid): ?\stdClass {
        global $DB;

        $records = $DB->get_records('local_crea_decision', ['projectid' => $projectid, 'kind' => 'general',
            'status' => 'pending'], 'id DESC', '*', 0, 1);
        return $records ? reset($records) : null;
    }

    /**
     * Check a proposed general date as the services will (for form validation).
     *
     * @param int $projectid
     * @param int $date
     * @param bool $keepnonworking
     * @return int Local midnight of the date.
     * @throws rule_exception naming the first problem.
     */
    public static function validate_general(int $projectid, int $date, bool $keepnonworking): int {
        return self::check_general_date($projectid, self::general($projectid), $date, $keepnonworking);
    }

    /**
     * Validate a new general date and return its local midnight.
     *
     * @param int $projectid
     * @param \stdClass $general Current general commitment.
     * @param int $date
     * @param bool $keepnonworking
     * @return int
     */
    private static function check_general_date(int $projectid, \stdClass $general, int $date, bool $keepnonworking): int {
        global $DB;

        $date = self::normalise($date);
        $day = cal::day_of($date);
        if ($day <= cal::today()) {
            // No retroactive dates (P2 «Reprogramar compromiso»).
            throw new rule_exception('pastdate');
        }
        if ($date === (int)$general->datecurrent) {
            throw new rule_exception('samedate');
        }
        $start = (int)$DB->get_field('local_crea_commitment', 'datecurrent', ['projectid' => $projectid,
            'kind' => 'startplanned', 'status' => 'agreed'], IGNORE_MULTIPLE);
        if ($start > 0 && $date < $start) {
            throw new rule_exception('beforestart');
        }
        self::check_working($day, $keepnonworking);
        return $date;
    }

    /**
     * A non-working day needs to be kept on purpose with a reason (RN-021).
     *
     * @param int $day
     * @param bool $keepnonworking
     * @param string $reason Reason that explains it; general dates always carry one.
     */
    private static function check_working(int $day, bool $keepnonworking, string $reason = 'required'): void {
        if (cal::is_working_day($day)) {
            return;
        }
        if (!$keepnonworking || $reason === '') {
            $next = cal::next_working_day($day);
            throw new rule_exception('nonworking', userdate(
                cal::timestamp_of($next),
                get_string('strftimedaydate', 'langconfig'),
                cal::TIMEZONE
            ));
        }
    }

    /**
     * Apply a new general date and record the act with before, after, reason and author.
     *
     * @param grant $grant
     * @param \stdClass $project
     * @param \stdClass $general
     * @param int $date
     * @param string $reason
     * @param bool $keepnonworking
     * @param int|null $decisionid Request authorised, if any.
     * @param int[] $obsolete Requests that became obsolete.
     */
    private static function move(
        grant $grant,
        \stdClass $project,
        \stdClass $general,
        int $date,
        string $reason,
        bool $keepnonworking,
        ?int $decisionid,
        array $obsolete
    ): void {
        global $DB;

        $before = self::commitment_state($general);
        $DB->update_record('local_crea_commitment', (object)[
            'id' => $general->id,
            'datecurrent' => $date,
            'usermodified' => $grant->userid,
            'timemodified' => time(),
        ]);
        $after = self::commitment_state($DB->get_record('local_crea_commitment', ['id' => $general->id], '*', MUST_EXIST));
        // Operational dates keep their date; those left after the new general date are listed (S6-5).
        $operationalafter = array_map('intval', array_values($DB->get_fieldset_sql(
            "SELECT id FROM {local_crea_commitment}
              WHERE projectid = :projectid AND kind = 'operational' AND status = 'agreed' AND datecurrent > :general
           ORDER BY id ASC",
            ['projectid' => $project->id, 'general' => $date]
        )));
        act_log::record($grant->act_fields() + [
            'objecttype' => 'commitment',
            'objectid' => (int)$general->id,
            'objectversion' => (int)$project->revision + 1,
            'action' => 'reschedule',
            'result' => 'general',
            'reason' => $reason,
            'payload' => [
                'before' => $before,
                'after' => $after,
                'decisionid' => $decisionid,
                'obsolete' => $obsolete,
                'operationalafter' => $operationalafter,
                'keptnonworking' => $keepnonworking && !cal::is_working_day(cal::day_of($date)),
            ],
        ]);
    }

    /**
     * Comparable state of a commitment.
     *
     * @param \stdClass $commitment
     * @return array
     */
    private static function commitment_state(\stdClass $commitment): array {
        return [
            'kind' => (string)$commitment->kind,
            'title' => (string)($commitment->title ?? ''),
            'dateoriginal' => (int)$commitment->dateoriginal,
            'datecurrent' => (int)$commitment->datecurrent,
            'status' => (string)$commitment->status,
        ];
    }

    /**
     * Local midnight of the day of a timestamp.
     *
     * @param int $date
     * @return int
     */
    private static function normalise(int $date): int {
        if ($date <= 0) {
            throw new rule_exception('invaliddate');
        }
        return cal::timestamp_of(cal::day_of($date));
    }

    /**
     * Clean a required reason.
     *
     * @param string $reason
     * @return string
     */
    private static function reason(string $reason): string {
        $reason = trim(clean_param($reason, PARAM_TEXT));
        if ($reason === '') {
            throw new rule_exception('reasonrequired');
        }
        return $reason;
    }
}

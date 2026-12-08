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

namespace local_crea\local\calendar;

use local_crea\local\access\access_service;
use local_crea\local\access\grant;
use local_crea\local\access\rule_exception;
use local_crea\local\evidence\act_log;

/**
 * Institutional working calendar of CREA (RN-020, RN-021, T1 «Notificaciones, calendario y tareas»).
 *
 * Days are counted in America/Bogota, Monday to Friday, minus the holidays and closures that a
 * leader publishes. It depends on no external service. Publishing or withdrawing a day never moves a
 * commitment: the act lists the commitments that fall on that day so that whoever coordinates them
 * can confirm or ask to move them (RN-021, PA-C01-007B).
 *
 * A day is written as an integer YYYYMMDD; a date of a commitment is the timestamp of its midnight
 * in America/Bogota and it is due until 23:59:59 of that local day.
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class calendar_service {
    /** @var string Institutional time zone (RN-020). */
    public const TIMEZONE = 'America/Bogota';

    /** @var string[] Kinds of non-working day. */
    public const KINDS = ['holiday', 'closure'];

    /** @var int Days searched for the next working day before giving up. */
    private const HORIZON = 366;

    /**
     * Day YYYYMMDD of a timestamp in America/Bogota.
     *
     * @param int $timestamp
     * @return int
     */
    public static function day_of(int $timestamp): int {
        $date = (new \DateTimeImmutable('@' . $timestamp))->setTimezone(new \DateTimeZone(self::TIMEZONE));
        return (int)$date->format('Ymd');
    }

    /**
     * Midnight of a day in America/Bogota.
     *
     * @param int $day YYYYMMDD.
     * @return int
     */
    public static function timestamp_of(int $day): int {
        return self::date_of($day)->getTimestamp();
    }

    /**
     * Last second of the local day of a timestamp: a date is due until then (RN-020).
     *
     * @param int $timestamp
     * @return int
     */
    public static function end_of_day(int $timestamp): int {
        return self::date_of(self::day_of($timestamp))->modify('+1 day')->getTimestamp() - 1;
    }

    /**
     * Today in America/Bogota.
     *
     * @return int YYYYMMDD.
     */
    public static function today(): int {
        return self::day_of(time());
    }

    /**
     * Why a day is not a working day, or null when it is one.
     *
     * @param int $day YYYYMMDD.
     * @return string|null weekend, holiday or closure.
     */
    public static function non_working(int $day): ?string {
        if ((int)self::date_of($day)->format('N') >= 6) {
            return 'weekend';
        }
        return self::published()[$day] ?? null;
    }

    /**
     * Whether a day is a working day.
     *
     * @param int $day YYYYMMDD.
     * @return bool
     */
    public static function is_working_day(int $day): bool {
        return self::non_working($day) === null;
    }

    /**
     * The day itself when it is a working day, otherwise the next working day (RN-021).
     *
     * @param int $day YYYYMMDD.
     * @return int YYYYMMDD.
     */
    public static function next_working_day(int $day): int {
        $date = self::date_of($day);
        for ($i = 0; $i < self::HORIZON; $i++) {
            $candidate = (int)$date->format('Ymd');
            if (self::is_working_day($candidate)) {
                return $candidate;
            }
            $date = $date->modify('+1 day');
        }
        throw new \coding_exception('No working day within a year of ' . $day);
    }

    /**
     * Add working days to a day (negative to go back); the start day itself does not count.
     *
     * @param int $day YYYYMMDD.
     * @param int $count
     * @return int YYYYMMDD.
     */
    public static function add_working_days(int $day, int $count): int {
        $date = self::date_of($day);
        $step = $count < 0 ? '-1 day' : '+1 day';
        $left = abs($count);
        while ($left > 0) {
            $date = $date->modify($step);
            if (self::is_working_day((int)$date->format('Ymd'))) {
                $left--;
            }
        }
        return (int)$date->format('Ymd');
    }

    /**
     * Published non-working days in a range, ordered by day.
     *
     * @param int $from YYYYMMDD.
     * @param int $to YYYYMMDD.
     * @return \stdClass[]
     */
    public static function days(int $from, int $to): array {
        global $DB;

        return array_values($DB->get_records_select(
            'local_crea_holiday',
            "status = 'published' AND day >= :dayfrom AND day <= :dayto",
            ['dayfrom' => $from, 'dayto' => $to],
            'day ASC'
        ));
    }

    /**
     * Current version of the calendar: each publication or withdrawal, or each batch of drafts published
     * together (S19-5), is one version.
     *
     * @return int
     */
    public static function version(): int {
        global $DB;

        return (int)$DB->get_field_sql(
            "SELECT MAX(objectversion) FROM {local_crea_act}
              WHERE objecttype = 'calendar' AND (action = 'calendar_publish' OR action = 'calendar_withdraw')"
        );
    }

    /**
     * Add a non-working day to the draft of the next version (P2 «Registrar día no hábil»). A draft changes
     * no notice and no date until it is published (S19-5).
     *
     * @param int $scopeid Scope whose leader acts.
     * @param int $day YYYYMMDD, after today.
     * @param string $kind holiday or closure.
     * @param string $description Reason.
     */
    public static function add_draft(int $scopeid, int $day, string $kind, string $description): void {
        // Under the same lock as publishing: the check, the write and the fingerprint never interleave with a
        // publication (Codex F7 H4, RN-023).
        self::change($scopeid, function (grant $grant) use ($day, $kind, $description) {
            global $DB;

            self::check_draft($day, $kind, $description);
            $current = $DB->get_record('local_crea_holiday', ['day' => $day]);
            $now = time();
            $record = (object)[
                'day' => $day,
                'kind' => $kind,
                'description' => \core_text::substr(trim(clean_param($description, PARAM_TEXT)), 0, 255),
                'publishedby' => $grant->userid,
                'status' => 'draft',
                'usermodified' => $grant->userid,
                'timemodified' => $now,
            ];
            if ($current) {
                $record->id = $current->id;
                $DB->update_record('local_crea_holiday', $record);
            } else {
                $record->timecreated = $now;
                $DB->insert_record('local_crea_holiday', $record);
            }
            return 0;
        });
    }

    /**
     * Discard a day of the draft; the row stays as discarded (S3-14). Under the lock of the calendar and only
     * while the row is still a draft: a day published meanwhile is never discarded (Codex F7 H4).
     *
     * @param int $scopeid
     * @param int $day
     */
    public static function discard_draft(int $scopeid, int $day): void {
        self::change($scopeid, function (grant $grant) use ($day) {
            global $DB;

            $current = $DB->get_record('local_crea_holiday', ['day' => $day, 'status' => 'draft']);
            if (!$current) {
                throw new rule_exception('invalidday');
            }
            $DB->execute(
                "UPDATE {local_crea_holiday} SET status = 'discarded', usermodified = :userid, timemodified = :now
                  WHERE id = :id AND status = 'draft'",
                ['userid' => $grant->userid, 'now' => time(), 'id' => $current->id]
            );
            return 0;
        });
    }

    /**
     * Days of the draft, by day.
     *
     * @return \stdClass[]
     */
    public static function drafts(): array {
        global $DB;

        return array_values($DB->get_records('local_crea_holiday', ['status' => 'draft'], 'day ASC'));
    }

    /**
     * Fingerprint of the current draft: day, kind, reason and last change of each draft row.
     *
     * @return string SHA-256.
     */
    public static function drafts_hash(): string {
        $rows = array_map(
            fn($d) => [(int)$d->day, (string)$d->kind, (string)$d->description, (int)$d->timemodified],
            self::drafts()
        );
        return hash('sha256', json_encode($rows));
    }

    /**
     * Publish every day of the draft as one new version (P2 «Revisar y publicar»). Each day keeps its own
     * act with the commitments that fall on it; no date moves (RN-021) and whoever coordinates each one is
     * asked to confirm or move it (PA-C07-004A).
     *
     * @param int $scopeid Scope whose leader acts.
     * @param int $expected Version the leader reviewed: a newer one refuses (RN-023).
     * @param string|null $drafthash Fingerprint of the draft the leader reviewed ({@see self::drafts_hash()}): a
     *        draft changed meanwhile refuses, so nobody publishes a day whose impact they did not see.
     * @return int The new version.
     */
    public static function publish_drafts(int $scopeid, int $expected, ?string $drafthash = null): int {
        return self::change($scopeid, function (grant $grant) use ($expected, $drafthash) {
            global $DB;

            $version = self::version();
            if ($version !== $expected) {
                throw new rule_exception('calendarstale');
            }
            if ($drafthash !== null && $drafthash !== self::drafts_hash()) {
                throw new rule_exception('calendarstale');
            }
            $today = self::today();
            $drafts = [];
            $past = 0;
            foreach ($DB->get_records('local_crea_holiday', ['status' => 'draft'], 'day ASC') as $draft) {
                if ((int)$draft->day <= $today) {
                    // The facts already recorded do not change: a day that is now past leaves the draft and the
                    // rest is published (S19-10).
                    $DB->update_record('local_crea_holiday', (object)['id' => $draft->id, 'status' => 'discarded',
                        'usermodified' => $grant->userid, 'timemodified' => time()]);
                    $past++;
                    continue;
                }
                $drafts[] = $draft;
            }
            if (!$drafts) {
                if ($past) {
                    // Only past days were left: they leave the draft and no version is published.
                    return $version;
                }
                throw new rule_exception('nodraft');
            }
            $version++;
            foreach ($drafts as $draft) {
                $before = self::state($draft);
                $draft->status = 'published';
                $draft->publishedby = $grant->userid;
                $draft->usermodified = $grant->userid;
                $draft->timemodified = time();
                $DB->update_record('local_crea_holiday', $draft);
                act_log::record($grant->act_fields() + [
                    'objecttype' => 'calendar',
                    'objectid' => (int)$draft->id,
                    'objectversion' => $version,
                    'action' => 'calendar_publish',
                    'result' => (string)$draft->kind,
                    'reason' => (string)$draft->description,
                    'payload' => ['before' => $before, 'after' => self::state($draft),
                        'affected' => self::affected((int)$draft->day)],
                ]);
            }
            return $version;
        });
    }

    /**
     * Commitments that a day would affect, for the impact shown before publishing.
     *
     * @param int $day
     * @return array[]
     */
    public static function impact(int $day): array {
        return self::affected($day);
    }

    /**
     * Check a day for the draft.
     *
     * @param int $day
     * @param string $kind
     * @param string $description
     */
    public static function check_draft(int $day, string $kind, string $description): void {
        global $DB;

        if (!in_array($kind, self::KINDS, true) || !self::valid_day($day)) {
            throw new rule_exception('invalidday');
        }
        if ($day <= self::today()) {
            throw new rule_exception('pastday');
        }
        if ((int)self::date_of($day)->format('N') >= 6) {
            throw new rule_exception('weekend');
        }
        if ($DB->record_exists_select('local_crea_holiday', "day = :day AND status IN ('published', 'draft')", ['day' => $day])) {
            throw new rule_exception('duplicate');
        }
        if (trim(clean_param($description, PARAM_TEXT)) === '') {
            throw new rule_exception('reasonrequired');
        }
    }

    /**
     * Publish a holiday or institutional closure (leader of a scope, D5).
     *
     * @param int $scopeid Scope whose leader acts.
     * @param int $day YYYYMMDD.
     * @param string $kind holiday or closure.
     * @param string $description
     * @return int New version of the calendar.
     * @throws \local_crea\local\access\access_denied without leader authority.
     * @throws rule_exception when the day is not valid or already published.
     */
    public static function publish_day(int $scopeid, int $day, string $kind, string $description): int {
        access_service::authorize('calendar', 0, $scopeid);
        $description = trim(clean_param($description, PARAM_TEXT));
        if (!in_array($kind, self::KINDS, true) || !self::valid_day($day)) {
            throw new rule_exception('invalidday');
        }
        if ($description === '') {
            throw new rule_exception('reasonrequired');
        }
        if ((int)self::date_of($day)->format('N') >= 6) {
            throw new rule_exception('weekend');
        }
        return self::change($scopeid, function (grant $grant) use ($day, $kind, $description) {
            global $DB;

            $now = time();
            $current = $DB->get_record('local_crea_holiday', ['day' => $day]);
            if ($current && $current->status === 'published') {
                throw new rule_exception('duplicate');
            }
            $before = $current ? self::state($current) : null;
            $record = (object)[
                'day' => $day,
                'kind' => $kind,
                'description' => \core_text::substr($description, 0, 255),
                'publishedby' => $grant->userid,
                'status' => 'published',
                'usermodified' => $grant->userid,
                'timemodified' => $now,
            ];
            if ($current) {
                $record->id = $current->id;
                $DB->update_record('local_crea_holiday', $record);
            } else {
                $record->timecreated = $now;
                $record->id = $DB->insert_record('local_crea_holiday', $record);
            }
            $version = self::version() + 1;
            act_log::record($grant->act_fields() + [
                'objecttype' => 'calendar',
                'objectid' => (int)$record->id,
                'objectversion' => $version,
                'action' => 'calendar_publish',
                'result' => $kind,
                'reason' => $description,
                'payload' => ['before' => $before, 'after' => self::state($record), 'affected' => self::affected($day)],
            ]);
            return $version;
        });
    }

    /**
     * Withdraw a published non-working day; the row is kept (S3-14).
     *
     * @param int $scopeid Scope whose leader acts.
     * @param int $day YYYYMMDD.
     * @param string $reason
     * @return int New version of the calendar.
     */
    public static function withdraw_day(int $scopeid, int $day, string $reason): int {
        access_service::authorize('calendar', 0, $scopeid);
        $reason = trim(clean_param($reason, PARAM_TEXT));
        if ($reason === '') {
            throw new rule_exception('reasonrequired');
        }
        return self::change($scopeid, function (grant $grant) use ($day, $reason) {
            global $DB;

            $current = $DB->get_record('local_crea_holiday', ['day' => $day, 'status' => 'published']);
            if (!$current) {
                throw new rule_exception('invalidday');
            }
            $before = self::state($current);
            $current->status = 'withdrawn';
            $current->usermodified = $grant->userid;
            $current->timemodified = time();
            $DB->update_record('local_crea_holiday', $current);
            $version = self::version() + 1;
            act_log::record($grant->act_fields() + [
                'objecttype' => 'calendar',
                'objectid' => (int)$current->id,
                'objectversion' => $version,
                'action' => 'calendar_withdraw',
                'result' => 'withdrawn',
                'reason' => $reason,
                'payload' => ['before' => $before, 'after' => self::state($current), 'affected' => self::affected($day)],
            ]);
            return $version;
        });
    }

    /**
     * Run a calendar change under its own lock so two leaders never take the same version. Authority is
     * decided before waiting (so a refusal reveals nothing) and again once the lock is held, because it may
     * have ended meanwhile; the write and its act use the grant that holds now (S9-11).
     *
     * @param int $scopeid Scope whose leader acts.
     * @param callable $write Receives the current grant.
     * @return int
     */
    private static function change(int $scopeid, callable $write): int {
        global $DB;

        if ($DB->is_transaction_started()) {
            throw new \coding_exception('A calendar change cannot run inside another transaction');
        }
        $factory = \core\lock\lock_config::get_lock_factory('local_crea_calendar');
        $lock = $factory->get_lock('calendar', 10);
        if (!$lock) {
            throw new rule_exception('busy');
        }
        try {
            $grant = access_service::authorize('calendar', 0, $scopeid);
            $transaction = $DB->start_delegated_transaction();
            try {
                $version = $write($grant);
                $transaction->allow_commit();
            } catch (\Throwable $e) {
                $transaction->rollback($e);
            }
        } finally {
            self::cache()->delete('days');
            $lock->release();
        }
        return $version;
    }

    /**
     * Current commitments that fall on a day: they keep their date (RN-021).
     *
     * @param int $day YYYYMMDD.
     * @return array[] projectid, commitment id, kind and responsible.
     */
    private static function affected(int $day): array {
        global $DB;

        $start = self::timestamp_of($day);
        $records = $DB->get_records_select(
            'local_crea_commitment',
            "status = 'agreed' AND datecurrent >= :daystart AND datecurrent < :dayend AND kind <> 'requested'",
            ['daystart' => $start, 'dayend' => self::date_of($day)->modify('+1 day')->getTimestamp()],
            'id ASC',
            'id, projectid, kind, responsibleid'
        );
        return array_values(array_map(fn($c) => [
            'commitmentid' => (int)$c->id,
            'projectid' => (int)$c->projectid,
            'kind' => (string)$c->kind,
            'responsibleid' => (int)$c->responsibleid,
        ], $records));
    }

    /**
     * Comparable state of a calendar row.
     *
     * @param \stdClass $record
     * @return array
     */
    private static function state(\stdClass $record): array {
        return [
            'day' => (int)$record->day,
            'kind' => (string)$record->kind,
            'description' => (string)$record->description,
            'status' => (string)$record->status,
        ];
    }

    /**
     * Whether an integer is a real calendar day.
     *
     * @param int $day
     * @return bool
     */
    private static function valid_day(int $day): bool {
        $year = intdiv($day, 10000);
        $month = intdiv($day % 10000, 100);
        return $year >= 2000 && $year <= 2100 && checkdate($month, $day % 100, $year);
    }

    /**
     * Local midnight of a day.
     *
     * @param int $day YYYYMMDD.
     * @return \DateTimeImmutable
     */
    private static function date_of(int $day): \DateTimeImmutable {
        $date = \DateTimeImmutable::createFromFormat('!Ymd', sprintf('%08d', $day), new \DateTimeZone(self::TIMEZONE));
        if ($date === false) {
            throw new \coding_exception('Invalid day ' . $day);
        }
        return $date;
    }

    /**
     * Published non-working days, cached for the request.
     *
     * @return array<int, string> Kind by day.
     */
    private static function published(): array {
        global $DB;

        $days = self::cache()->get('days');
        if ($days === false) {
            $days = [];
            foreach ($DB->get_records('local_crea_holiday', ['status' => 'published'], '', 'id, day, kind') as $record) {
                $days[(int)$record->day] = (string)$record->kind;
            }
            self::cache()->set('days', $days);
        }
        return $days;
    }

    /**
     * Request cache of the published days.
     *
     * @return \cache
     */
    private static function cache(): \cache {
        return \cache::make_from_params(\cache_store::MODE_REQUEST, 'local_crea', 'calendar');
    }
}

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

namespace local_crea\local\scope;

use local_crea\local\access\incompatibility as inc;
use local_crea\local\access\rule_exception;
use local_crea\local\enablement\enablement_service;

/**
 * Command line administration of scopes and enablements (D6, S22-2).
 *
 * The MVP has no administration page (no approved prototype): the site administrator creates scopes and
 * enables people by function from the command line. Every change goes through scope_service and
 * enablement_service, so it needs local/crea:enable, takes the same locks and leaves the same acts as any
 * other path. Nothing is deleted: revoking keeps the row as history.
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class scope_cli {
    /** @var string[] Commands, in the order the help lists them. */
    public const COMMANDS = ['list', 'create', 'enable', 'revoke'];

    /**
     * Run one command with the options already parsed by cli_get_params().
     *
     * @param array $options Keys: list, create, enable, revoke, idnumber, name, description, units, scope,
     *        user, func, reason, until, enablement.
     * @return string Text to print.
     * @throws \moodle_exception With a readable message when the command cannot run.
     */
    public static function run(array $options): string {
        $commands = array_values(array_filter(self::COMMANDS, fn($c) => !empty($options[$c])));
        if (count($commands) !== 1) {
            throw new \moodle_exception('cli_scopes_onecommand', 'local_crea');
        }
        return match ($commands[0]) {
            'list' => self::list_scopes(),
            'create' => self::create($options),
            'enable' => self::enable($options),
            'revoke' => self::revoke($options),
        };
    }

    /**
     * List every scope with its current enablements.
     *
     * @return string
     */
    private static function list_scopes(): string {
        global $DB;

        require_capability('local/crea:enable', \context_system::instance());
        $scopes = $DB->get_records('local_crea_scope', null, 'idnumber ASC');
        if (!$scopes) {
            return get_string('cli_scopes_none', 'local_crea');
        }
        $now = time();
        $sql = "SELECT e.id, e.scopeid, e.func, e.timeend, u.username
                  FROM {local_crea_enablement} e
                  JOIN {user} u ON u.id = e.userid
                 WHERE e.timerevoked = 0 AND e.timestart <= :now1 AND (e.timeend = 0 OR e.timeend > :now2)
              ORDER BY e.scopeid, e.func, u.username, e.id";
        $byscope = [];
        foreach ($DB->get_records_sql($sql, ['now1' => $now, 'now2' => $now]) as $row) {
            $byscope[(int)$row->scopeid][] = $row;
        }
        $lines = [];
        foreach ($scopes as $scope) {
            $units = trim((string)$scope->syllabusunits) === '' ? '—' : str_replace("\n", ', ', $scope->syllabusunits);
            $lines[] = get_string('cli_scopes_line', 'local_crea', (object)[
                'idnumber' => $scope->idnumber,
                'name' => $scope->name,
                'status' => $scope->status,
                'units' => $units,
            ]);
            foreach ($byscope[(int)$scope->id] ?? [] as $row) {
                $lines[] = '    ' . get_string('cli_scopes_enablement', 'local_crea', (object)[
                    'id' => $row->id,
                    'username' => $row->username,
                    'func' => get_string('func_' . $row->func, 'local_crea'),
                    'until' => $row->timeend ? self::last_day((int)$row->timeend) : '—',
                ]);
            }
        }
        return implode("\n", $lines);
    }

    /**
     * Create a scope.
     *
     * @param array $options
     * @return string
     */
    private static function create(array $options): string {
        $idnumber = trim((string)($options['idnumber'] ?? ''));
        $name = trim((string)($options['name'] ?? ''));
        if ($idnumber === '' || $name === '') {
            throw new \moodle_exception('cli_scopes_missing', 'local_crea', '', '--idnumber, --name');
        }
        // The service keeps only letters, digits, hyphen and underscore: refuse instead of storing another code.
        if (clean_param($idnumber, PARAM_ALPHANUMEXT) !== $idnumber) {
            throw new \moodle_exception('cli_scopes_badidnumber', 'local_crea', '', $idnumber);
        }
        $units = explode(',', (string)($options['units'] ?? ''));
        scope_service::create($name, $idnumber, (string)($options['description'] ?? ''), $units);
        return get_string('cli_scopes_created', 'local_crea', $idnumber);
    }

    /**
     * Enable a person in a scope for a function.
     *
     * @param array $options
     * @return string
     */
    private static function enable(array $options): string {
        global $CFG, $DB;

        foreach (['scope', 'user', 'func'] as $key) {
            if (trim((string)($options[$key] ?? '')) === '') {
                throw new \moodle_exception('cli_scopes_missing', 'local_crea', '', '--scope, --user, --func');
            }
        }
        $func = trim((string)$options['func']);
        if (!in_array($func, inc::ENABLE_FUNCS, true)) {
            throw new rule_exception('invalidfunc');
        }
        $scope = self::scope(trim((string)$options['scope']));
        $username = \core_text::strtolower(trim((string)$options['user']));
        $user = $DB->get_record('user', ['username' => $username, 'mnethostid' => $CFG->mnet_localhost_id,
            'deleted' => 0], 'id, username');
        if (!$user) {
            throw new \moodle_exception('cli_scopes_nouser', 'local_crea', '', $username);
        }
        $until = 0;
        if (trim((string)($options['until'] ?? '')) !== '') {
            $until = self::date_end((string)$options['until']);
        }
        $id = enablement_service::grant((int)$scope->id, (int)$user->id, $func, (string)($options['reason'] ?? ''), 0, $until);
        return get_string('cli_scopes_enabled', 'local_crea', (object)[
            'id' => $id,
            'username' => $user->username,
            'func' => get_string('func_' . $func, 'local_crea'),
            'scope' => $scope->idnumber,
        ]);
    }

    /**
     * Revoke an enablement, with its reason.
     *
     * @param array $options
     * @return string
     */
    private static function revoke(array $options): string {
        global $DB;

        $id = (int)($options['enablement'] ?? 0);
        if ($id <= 0) {
            throw new \moodle_exception('cli_scopes_missing', 'local_crea', '', '--enablement');
        }
        if (!$DB->record_exists('local_crea_enablement', ['id' => $id])) {
            throw new \moodle_exception('cli_scopes_noenablement', 'local_crea', '', $id);
        }
        enablement_service::revoke($id, (string)($options['reason'] ?? ''));
        return get_string('cli_scopes_revoked', 'local_crea', $id);
    }

    /**
     * Find an active scope by its idnumber.
     *
     * @param string $idnumber
     * @return \stdClass
     */
    private static function scope(string $idnumber): \stdClass {
        global $DB;

        $scope = $DB->get_record('local_crea_scope', ['idnumber' => $idnumber, 'status' => 'active'], 'id, idnumber');
        if (!$scope) {
            throw new \moodle_exception('cli_scopes_noscope', 'local_crea', '', $idnumber);
        }
        return $scope;
    }

    /**
     * Last day covered by an end timestamp, as YYYY-MM-DD in America/Bogota.
     *
     * @param int $timeend Exclusive end.
     * @return string
     */
    private static function last_day(int $timeend): string {
        $date = new \DateTimeImmutable('@' . ($timeend - 1));
        return $date->setTimezone(new \DateTimeZone('America/Bogota'))->format('Y-m-d');
    }

    /**
     * End of a day given as YYYY-MM-DD, in America/Bogota (S9-8: every business date is Bogotá).
     *
     * @param string $date
     * @return int Timestamp of the next midnight, so the whole day is included.
     */
    private static function date_end(string $date): int {
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', trim($date), $m) || !checkdate((int)$m[2], (int)$m[3], (int)$m[1])) {
            throw new \moodle_exception('cli_scopes_baddate', 'local_crea', '', $date);
        }
        $end = make_timestamp((int)$m[1], (int)$m[2], (int)$m[3] + 1, 0, 0, 0, 'America/Bogota');
        if ($end <= time()) {
            throw new \moodle_exception('cli_scopes_baddate', 'local_crea', '', $date);
        }
        return $end;
    }
}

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

namespace local_crea\form;

use local_crea\local\access\access_service;
use local_crea\local\access\incompatibility as inc;
use local_crea\local\access\rule_exception;
use local_crea\local\assignment\assignment_service;

/**
 * «Reasignar o designar» of «Gestión del proyecto» (P2 tpl-assign_form, HU-C01-004): the leader
 * chooses function and person among those enabled in the scope, sees why each excluded person cannot
 * take it, registers the expert + supervisor combination with competence and gives a reason. The
 * service checks everything again when saving (RN-005, RN-008).
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class assign_form extends schedule_form {
    /** @var string[] Functions assigned from this form; EV arrives with the formal assignment (C06). */
    public const FUNCS = [inc::DI, inc::EXPERT, inc::SUPERVISOR];

    /**
     * Only a leader of the scope.
     */
    protected function check_access_for_dynamic_submission(): void {
        access_service::authorize('assign', $this->projectid());
    }

    /**
     * People enabled in the scope for a function, with the reason why each one cannot take it.
     *
     * @param int $projectid
     * @param string $func
     * @param int $actorid
     * @return array userid => [name, reason code or null]
     */
    public static function candidates(int $projectid, string $func, int $actorid): array {
        global $DB;

        $scopeid = (int)$DB->get_field('local_crea_project', 'scopeid', ['id' => $projectid]);
        [$insql, $params] = $DB->get_in_or_equal(access_service::enabling_funcs($func), SQL_PARAMS_NAMED, 'func');
        $now = time();
        $userids = $DB->get_fieldset_select(
            'local_crea_enablement',
            'userid',
            "scopeid = :scopeid AND func $insql AND timerevoked = 0 AND timestart <= :now1 AND (timeend = 0 OR timeend > :now2)",
            $params + ['scopeid' => $scopeid, 'now1' => $now, 'now2' => $now]
        );
        $result = [];
        foreach (array_unique(array_map('intval', $userids)) as $userid) {
            $user = \core_user::get_user($userid);
            if (!$user || $user->deleted || $user->suspended) {
                continue;
            }
            $funcs = array_map(fn($a) => $a->func, access_service::current_assignments($projectid, $userid));
            $reason = null;
            if ($userid === $actorid) {
                $reason = 'selfassign';
            } else if (in_array($func, $funcs, true)) {
                $reason = 'duplicate';
            } else if (in_array($func, inc::VALIDATOR_FUNCS, true) && access_service::designed($projectid, $userid)) {
                $reason = 'historicalauthor';
            } else {
                $check = inc::check(array_merge($funcs, [$func]), true);
                $reason = $check === 'incompatible' ? 'incompatible' : null;
            }
            $result[$userid] = [fullname($user), $reason];
        }
        uasort($result, fn($a, $b) => strcmp($a[0], $b[0]));
        return $result;
    }

    /**
     * Form definition.
     */
    protected function definition() {
        global $USER;

        $mform = $this->_form;
        $this->add_hidden();
        $projectid = $this->projectid();
        $funcs = [];
        foreach (self::FUNCS as $func) {
            $funcs[$func] = get_string('func_' . $func, 'local_crea');
        }
        $mform->addElement('select', 'func', get_string('assign_func', 'local_crea'), $funcs);
        foreach (self::FUNCS as $func) {
            $options = ['' => get_string('assign_choose', 'local_crea')];
            $excluded = [];
            foreach (self::candidates($projectid, $func, (int)$USER->id) as $userid => [$name, $reason]) {
                if ($reason === null) {
                    $options[$userid] = $name;
                } else {
                    $excluded[] = s($name) . ' · ' . get_string('rule_' . $reason, 'local_crea');
                }
            }
            $current = $this->holder($projectid, $func);
            $mform->addElement(
                'static',
                'current_' . $func,
                get_string('assign_current', 'local_crea'),
                s($current !== '' ? $current : get_string('tobeassigned', 'local_crea'))
            );
            $mform->hideIf('current_' . $func, 'func', 'neq', $func);
            $mform->addElement('select', 'user_' . $func, get_string('assign_person', 'local_crea'), $options);
            $mform->setType('user_' . $func, PARAM_INT);
            $mform->hideIf('user_' . $func, 'func', 'neq', $func);
            if ($excluded) {
                $mform->addElement(
                    'static',
                    'excluded_' . $func,
                    get_string('assign_excluded', 'local_crea'),
                    \html_writer::alist($excluded, ['class' => 'small text-muted mb-0'])
                );
                $mform->hideIf('excluded_' . $func, 'func', 'neq', $func);
            }
        }
        $mform->addElement('advcheckbox', 'combined', '', get_string('assign_combined', 'local_crea'));
        $mform->hideIf('combined', 'func', 'eq', inc::DI);
        $mform->addElement('textarea', 'competence', get_string('assign_competence', 'local_crea'), ['rows' => 2]);
        $mform->setType('competence', PARAM_TEXT);
        $mform->hideIf('competence', 'combined', 'notchecked');
        $this->add_reason('assign_reason', 'assign_reasonhelp');
        $mform->addElement(
            'static',
            'transfer',
            get_string('assign_pending', 'local_crea'),
            \html_writer::span(get_string('assign_nopending', 'local_crea'), 'small text-muted')
        );
        $mform->addElement('static', 'rules', '', \html_writer::span(
            get_string('assign_rules', 'local_crea'),
            'small text-muted'
        ));
    }

    /**
     * Name of the current holder of a function.
     *
     * @param int $projectid
     * @param string $func
     * @return string
     */
    private function holder(int $projectid, string $func): string {
        global $DB;

        $now = time();
        $records = $DB->get_records_select(
            'local_crea_assignment',
            'projectid = :pid AND func = :func AND timestart <= :now1 AND (timeend = 0 OR timeend > :now2)',
            ['pid' => $projectid, 'func' => $func, 'now1' => $now, 'now2' => $now],
            'id ASC',
            'id, userid'
        );
        $names = [];
        foreach ($records as $record) {
            $user = \core_user::get_user((int)$record->userid);
            if ($user) {
                $names[] = fullname($user);
            }
        }
        return implode(', ', $names);
    }

    /**
     * Open on the function chosen in Asignaciones of «Gestión del proyecto» (P2: «Reasignar» / «Designar otro»).
     */
    public function set_data_for_dynamic_submission(): void {
        parent::set_data_for_dynamic_submission();
        $func = (string)$this->optional_param('func', '', PARAM_ALPHA);
        if (in_array($func, self::FUNCS, true)) {
            $this->set_data(['func' => $func]);
        }
    }

    /**
     * No date in this form.
     *
     * @param array $data
     * @return bool
     */
    protected function checks_date(array $data): bool {
        return false;
    }

    /**
     * Validation.
     *
     * @param array $data
     * @param array $files
     * @return array
     */
    public function validation($data, $files): array {
        $errors = parent::validation($data, $files);
        $func = (string)($data['func'] ?? '');
        if (!in_array($func, self::FUNCS, true)) {
            $errors['func'] = get_string('rule_invalidfunc', 'local_crea');
            return $errors;
        }
        $userid = (int)($data['user_' . $func] ?? 0);
        if ($userid <= 0) {
            $errors['user_' . $func] = get_string('assign_required', 'local_crea');
            return $errors;
        }
        $combined = $func !== inc::DI && !empty($data['combined']);
        if ($combined && trim((string)($data['competence'] ?? '')) === '') {
            $errors['competence'] = get_string('rule_competencerequired', 'local_crea');
        }
        // The person may already hold the other function: say it on the form, before the service
        // refuses it (Antigravity S7, hallazgo 1). The service checks it all again when saving.
        $current = access_service::current_assignments((int)$data['projectid'], $userid);
        $alreadycombined = (bool)array_filter(
            $current,
            fn($a) => !empty($a->combined) && trim((string)$a->competence) !== ''
        );
        $funcs = array_map(fn($a) => $a->func, $current);
        if (!in_array($func, $funcs, true)) {
            $conflict = inc::check(array_merge($funcs, [$func]), $combined || $alreadycombined);
            if ($conflict === 'competencerequired') {
                $errors['combined'] = get_string('assign_combinedrequired', 'local_crea');
            } else if ($conflict !== null) {
                $errors['user_' . $func] = get_string('rule_' . $conflict, 'local_crea');
            }
        }
        return $errors;
    }

    /**
     * Save.
     *
     * @return array
     */
    public function process_dynamic_submission() {
        $data = $this->get_data();
        $func = (string)$data->func;
        if (!in_array($func, self::FUNCS, true)) {
            throw new rule_exception('invalidfunc');
        }
        $combined = $func !== inc::DI && !empty($data->combined);
        assignment_service::assign(
            (int)$data->projectid,
            (int)$data->{'user_' . $func},
            $func,
            (int)$data->revision,
            (string)$data->reason,
            $combined,
            $combined ? (string)$data->competence : ''
        );
        return ['message' => get_string('assign_done', 'local_crea')];
    }
}

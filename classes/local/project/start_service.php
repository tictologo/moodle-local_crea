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
use local_crea\local\access\grant;
use local_crea\local\access\incompatibility as inc;
use local_crea\local\access\rule_exception;
use local_crea\local\curricular\curricular_service as cur;
use local_crea\local\design\module_service;
use local_crea\local\evidence\act_log;

/**
 * Start of development (RF-C01-003, HU-C01-003, P2 «Inicio de desarrollo»).
 *
 * Only the assigned DI starts, from «Programado», after the system checks the entry conditions from
 * their own origin: they are never boxes to tick. The real start is recorded with the DI, the function
 * and the server date; a planned date in the past starts nothing by itself and no seed course is needed
 * to design (PA-C01-003A/B, PA-C02-001B).
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class start_service {
    /** @var string[] Conditions, in the order of P2. */
    public const CONDITIONS = ['people', 'source', 'record', 'template', 'programming', 'impediment'];

    /**
     * Entry conditions of a project, each one read from its origin.
     *
     * @param \stdClass $project
     * @return array[] key => ['pass' => bool, 'detail' => string language key, 'a' => mixed, 'fix' => string key]
     */
    public static function conditions(\stdClass $project): array {
        global $DB;

        $projectid = (int)$project->id;
        $conditions = [];

        $missing = [];
        foreach ([inc::DI, inc::EXPERT, inc::SUPERVISOR] as $func) {
            $holder = project_service::holder($projectid, (int)$project->scopeid, $func);
            if (!$holder) {
                $missing[] = get_string('func_' . $func, 'local_crea');
                continue;
            }
            // Incompatibilities are read again at the start, as at every act (RN-005, RN-008).
            $current = access_service::current_assignments($projectid, (int)$holder->userid);
            $funcs = array_map(fn($a) => $a->func, $current);
            $combined = (bool)array_filter($current, fn($a) => !empty($a->combined) && trim((string)$a->competence) !== '');
            if (inc::check($funcs, $combined) !== null) {
                $missing[] = get_string('start_incompatible', 'local_crea', get_string('func_' . $func, 'local_crea'));
            }
        }
        $conditions['people'] = ['pass' => !$missing, 'a' => implode(', ', $missing)];

        $blockers = cur::start_blockers($projectid);
        $adopted = cur::adopted($projectid);
        $source = !in_array('source', $blockers, true) && !in_array('sourcedamaged', $blockers, true);
        $conditions['source'] = ['pass' => $source, 'a' => $adopted ? (object)['version' => (int)$adopted->version,
            'sha256' => substr((string)$adopted->sha256, 0, 12)] : null,
            'why' => in_array('sourcedamaged', $blockers, true) ? 'sourcedamaged' : 'source'];

        $absent = [];
        if ($source && $adopted->origin === 'manual') {
            foreach (cur::fields($adopted) as $key => $field) {
                if ($field['absent']) {
                    $absent[] = get_string('cur_field_' . $key, 'local_crea');
                }
            }
        }
        $conditions['record'] = ['pass' => $source, 'a' => $absent ? implode(', ', $absent) : ''];

        $template = (int)$project->templateid > 0 ? $DB->get_record('local_crea_template', ['id' => $project->templateid])
            : null;
        $tpl = !in_array('template', $blockers, true) && !in_array('templatedamaged', $blockers, true);
        $conditions['template'] = ['pass' => $tpl, 'a' => $template ? (object)['family' => $template->familyname,
            'version' => (int)$template->version] : null,
            'why' => in_array('templatedamaged', $blockers, true) ? 'templatedamaged' : 'template'];

        $programming = project_service::missing($project);
        $conditions['programming'] = ['pass' => !$programming, 'a' => implode(' ', array_map(
            fn($code) => get_string('missing_' . $code, 'local_crea'),
            $programming
        ))];

        $impediments = [];
        foreach (
            $DB->get_records('local_crea_dependency', ['projectid' => $projectid, 'status' => 'open',
                'impediment' => 1], 'id ASC') as $dependency
        ) {
            $impediments[] = format_string($dependency->statement, true, ['escape' => false]);
        }
        if (cur::mismatch_pending($projectid)) {
            $impediments[] = get_string('start_nomatchpending', 'local_crea');
        }
        $conditions['impediment'] = ['pass' => !$impediments, 'a' => implode(' · ', $impediments)];
        return $conditions;
    }

    /**
     * Conditions that fail.
     *
     * @param \stdClass $project
     * @return string[]
     */
    public static function failing(\stdClass $project): array {
        return array_keys(array_filter(self::conditions($project), fn($c) => !$c['pass']));
    }

    /**
     * The assigned DI confirms the start: «En desarrollo» with the real start (PA-C01-003A).
     *
     * @param int $projectid
     * @param int $expectedrevision
     * @return int New revision.
     * @throws rule_exception startblocked naming every condition that fails; nothing changes (PA-C01-003B).
     */
    public static function start(int $projectid, int $expectedrevision): int {
        project_guard::write('start_development', $projectid, $expectedrevision, function (\stdClass $project, grant $grant) {
            global $DB;

            if ($project->status !== 'programmed') {
                throw new rule_exception('notprogrammed');
            }
            $failing = self::failing($project);
            if ($failing) {
                throw new rule_exception('startblocked', implode(', ', array_map(
                    fn($key) => get_string('start_cond_' . $key, 'local_crea'),
                    $failing
                )));
            }
            $now = time();
            $DB->update_record('local_crea_project', (object)[
                'id' => $project->id,
                'status' => 'development',
                'prevstatus' => 'programmed',
                'timestarted' => $now,
            ]);
            $adopted = cur::adopted((int)$project->id);
            // Each essential objective of the adopted source becomes a module with its own identity (S11-1).
            $modules = module_service::materialize((int)$project->id);
            act_log::record($grant->act_fields() + [
                'objecttype' => 'project',
                'objectid' => (int)$project->id,
                'objectversion' => (int)$project->revision + 1,
                'action' => 'start_development',
                'result' => 'development',
                'payload' => ['before' => 'programmed', 'after' => 'development', 'timestarted' => $now,
                    'curricularid' => (int)$adopted->id, 'curricularversion' => (int)$adopted->version,
                    'curricularsha256' => (string)$adopted->sha256, 'templateid' => (int)$project->templateid,
                    'conditions' => self::CONDITIONS, 'modules' => $modules],
            ]);
        });
        return $expectedrevision + 1;
    }
}

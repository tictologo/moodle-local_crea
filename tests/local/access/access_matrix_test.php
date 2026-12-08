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

namespace local_crea\local\access;

use local_crea\tests\fixture;

/**
 * Authority matrix of access_service by act and function (RF-X-001, HU-X-001).
 *
 * Criterios: PA-X-001A (solo ven y actúan según ámbito, asignación y etapa).
 *
 * @package    local_crea
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_crea\local\access\access_service
 */
#[\PHPUnit\Framework\Attributes\CoversClass(access_service::class)]
final class access_matrix_test extends \advanced_testcase {
    /** @var string[] People of the fixture checked on every action. */
    private const PEOPLE = ['leader', 'di', 'expert', 'supervisor', 'ev', 'otherleader', 'nobody', 'admin'];

    /**
     * Expected people allowed for each action on VIR-024, active and in development.
     * Kept as a plain list (not a data provider) so moodle-cs 4.5 reads the coverage of the test.
     *
     * @return array
     */
    public static function matrix_provider(): array {
        $all = ['leader', 'di', 'expert', 'supervisor', 'ev'];
        return [
            'consult' => ['consult', 'project', $all],
            'register' => ['register', 'scope', ['leader']],
            'portfolio' => ['portfolio', 'scope', ['leader']],
            'template_publish' => ['template_publish', 'scope', ['leader']],
            'template_withdraw' => ['template_withdraw', 'scope', ['leader']],
            'calendar' => ['calendar', 'scope', ['leader']],
            'declare_availability' => ['declare_availability', 'scope', ['leader']],
            'program (stage initiative or programmed only)' => ['program', 'project', []],
            'prioritize' => ['prioritize', 'project', ['leader']],
            'assign' => ['assign', 'project', ['leader']],
            'suspend' => ['suspend', 'project', ['supervisor']],
            'resume (only when suspended)' => ['resume', 'project', []],
            'cancel' => ['cancel', 'project', ['supervisor']],
            'reopen (only when received)' => ['reopen', 'project', []],
            'authorize_structure' => ['authorize_structure', 'project', ['supervisor']],
            'authorize_general_date' => ['authorize_general_date', 'project', ['supervisor']],
            'validate_pedagogy' => ['validate_pedagogy', 'project', ['supervisor']],
            'verify_observation' => ['verify_observation', 'project', ['supervisor']],
            'validate_discipline' => ['validate_discipline', 'project', ['expert']],
            'start_development (stage programmed only)' => ['start_development', 'project', []],
            'adopt_source' => ['adopt_source', 'project', ['di']],
            'adopt_template' => ['adopt_template', 'project', ['di']],
            'edit_design' => ['edit_design', 'project', ['di']],
            'present' => ['present', 'project', ['di']],
            'apply_structure' => ['apply_structure', 'project', ['di']],
            'request_general_date' => ['request_general_date', 'project', ['di']],
            'operational_date' => ['operational_date', 'project', ['di']],
            'request_institutional' => ['request_institutional', 'project', ['di']],
        ];
    }

    /**
     * Each action is allowed to exactly the expected people, in the expected function.
     *
     * Criterios: PA-X-001A.
     *
     * @covers \local_crea\local\access\access_service::can
     */
    public function test_matrix(): void {
        $this->resetAfterTest();
        $f = new fixture($this->getDataGenerator());
        $f->users['admin'] = get_admin();

        foreach (self::matrix_provider() as [$action, $level, $allowed]) {
            foreach (self::PEOPLE as $person) {
                $this->check_person($f, $action, $level, $allowed, $person);
            }
        }
    }

    /**
     * Check one action for one person of the fixture.
     *
     * @param fixture $f
     * @param string $action
     * @param string $level project or scope.
     * @param string[] $allowed
     * @param string $person
     */
    private function check_person(fixture $f, string $action, string $level, array $allowed, string $person): void {
        $userid = (int)$f->users[$person]->id;
        $can = $level === 'project'
            ? access_service::can($action, (int)$f->project->id, 0, $userid)
            : access_service::can($action, 0, (int)$f->scopea->id, $userid);
        $this->assertSame(in_array($person, $allowed, true), $can, "$action by $person");
        if (!$can) {
            return;
        }
        $grant = $level === 'project'
            ? access_service::authorize($action, (int)$f->project->id, 0, $userid)
            : access_service::authorize($action, 0, (int)$f->scopea->id, $userid);
        $this->assertSame($person, $grant->func);
        $this->assertSame((int)$f->scopea->id, $grant->scopeid);
        $this->assertSame((int)$f->enablements[$person]->id, $grant->enablementid);
        if ($person !== 'leader') {
            $this->assertSame((int)$f->assignments[$person]->id, $grant->assignmentid);
        }
    }

    /**
     * The matrix test covers every action the policy knows.
     *
     * Criterios: PA-X-001A.
     *
     * @covers \local_crea\local\access\access_service::actions
     */
    public function test_matrix_covers_all_actions(): void {
        $tested = array_column(self::matrix_provider(), 0);
        $actions = access_service::actions();
        sort($tested);
        sort($actions);
        $this->assertSame($actions, $tested);
    }

    /**
     * Stage-bound actions open only in their stage.
     *
     * Criterios: PA-X-001A.
     *
     * @covers \local_crea\local\access\access_service::can
     */
    public function test_stage_bound_actions(): void {
        $this->resetAfterTest();
        $f = new fixture($this->getDataGenerator(), ['status' => 'programmed']);
        $pid = (int)$f->project->id;

        $this->assertTrue(access_service::can('program', $pid, 0, (int)$f->users['leader']->id));
        $this->assertTrue(access_service::can('start_development', $pid, 0, (int)$f->users['di']->id));
        $this->assertTrue(access_service::can('adopt_source', $pid, 0, (int)$f->users['di']->id));
        $this->assertFalse(access_service::can('edit_design', $pid, 0, (int)$f->users['di']->id));
        $this->assertFalse(access_service::can('validate_discipline', $pid, 0, (int)$f->users['expert']->id));
        $this->assertFalse(access_service::can('validate_pedagogy', $pid, 0, (int)$f->users['supervisor']->id));

        global $DB;
        $DB->set_field('local_crea_project', 'status', 'received', ['id' => $pid]);
        $this->assertTrue(access_service::can('reopen', $pid, 0, (int)$f->users['supervisor']->id));
        $this->assertFalse(access_service::can('start_development', $pid, 0, (int)$f->users['di']->id));
        // Institutional actions apply from programming to the reception (S7-2).
        $this->assertFalse(access_service::can('suspend', $pid, 0, (int)$f->users['supervisor']->id));
        $this->assertFalse(access_service::can('cancel', $pid, 0, (int)$f->users['supervisor']->id));
        $this->assertFalse(access_service::can('request_institutional', $pid, 0, (int)$f->users['di']->id));
    }

    /**
     * Suspension and cancellation keep consultation and stop every other act.
     *
     * Criterios: PA-X-001A.
     *
     * @covers \local_crea\local\access\access_service::can
     */
    public function test_suspended_and_cancelled(): void {
        global $DB;
        $this->resetAfterTest();
        $f = new fixture($this->getDataGenerator());
        $pid = (int)$f->project->id;

        $DB->set_field('local_crea_project', 'mgmtstate', 'suspended', ['id' => $pid]);
        foreach (['leader', 'di', 'expert', 'supervisor', 'ev'] as $person) {
            $this->assertTrue(access_service::can('consult', $pid, 0, (int)$f->users[$person]->id), $person);
        }
        $this->assertFalse(access_service::can('edit_design', $pid, 0, (int)$f->users['di']->id));
        $this->assertFalse(access_service::can('validate_discipline', $pid, 0, (int)$f->users['expert']->id));
        $this->assertFalse(access_service::can('suspend', $pid, 0, (int)$f->users['supervisor']->id));
        $this->assertTrue(access_service::can('resume', $pid, 0, (int)$f->users['supervisor']->id));
        $this->assertTrue(access_service::can('cancel', $pid, 0, (int)$f->users['supervisor']->id));

        $DB->set_field('local_crea_project', 'mgmtstate', 'cancelled', ['id' => $pid]);
        foreach (access_service::actions() as $action) {
            foreach (['leader', 'di', 'expert', 'supervisor', 'ev'] as $person) {
                $userid = (int)$f->users[$person]->id;
                $can = access_service::can($action, $pid, 0, $userid);
                $this->assertSame($action === 'consult', $can, "$action by $person on a cancelled project");
            }
        }
    }

    /**
     * Expert and supervisor held by the same person with an express combined assignment act as two
     * separate functions with the same visible author.
     *
     * Criterios: PA-C01-004A.
     *
     * @covers \local_crea\local\access\access_service::authorize
     */
    public function test_combined_expert_supervisor(): void {
        global $DB;
        $this->resetAfterTest();
        $f = new fixture($this->getDataGenerator());
        $crea = $this->getDataGenerator()->get_plugin_generator('local_crea');
        $pid = (int)$f->project->id;
        $andres = (int)$f->users['supervisor']->id;
        $crea->create_enablement(['scopeid' => $f->scopea->id, 'userid' => $andres, 'func' => 'expert']);

        // Without the express combination, holding both functions denies everything.
        $DB->set_field('local_crea_assignment', 'timeend', time() - 1, ['id' => $f->assignments['expert']->id]);
        $second = $crea->create_assignment(['projectid' => $pid, 'userid' => $andres, 'func' => 'expert']);
        $this->assertFalse(access_service::can('validate_pedagogy', $pid, 0, $andres));
        $this->assertFalse(access_service::can('consult', $pid, 0, $andres));

        $DB->update_record('local_crea_assignment', (object)['id' => $second->id, 'combined' => 1,
            'competence' => 'Magíster en Psicología Educativa (ficticio).']);
        $pedagogy = access_service::authorize('validate_pedagogy', $pid, 0, $andres);
        $discipline = access_service::authorize('validate_discipline', $pid, 0, $andres);
        $this->assertSame('supervisor', $pedagogy->func);
        $this->assertSame('expert', $discipline->func);
        $this->assertSame($pedagogy->userid, $discipline->userid);
        $this->assertNotSame($pedagogy->assignmentid, $discipline->assignmentid);
    }

    /**
     * The batch reading gives, project by project, the same answer as the policy asked one at a time: other
     * scopes, suspended and cancelled projects, a closed scope, a revoked enablement, an ended or future
     * assignment and authorship (Codex F7 H7, RN-008, RN-009).
     *
     * Criterios: PA-X-001A, PA-X-001B.
     *
     * @covers \local_crea\local\access\access_service::can_many
     */
    public function test_can_many_matches_can(): void {
        global $DB;
        $this->resetAfterTest();
        $f = new fixture($this->getDataGenerator());
        $crea = $this->getDataGenerator()->get_plugin_generator('local_crea');
        $pids = [(int)$f->project->id];
        foreach (
            [['scopeid' => $f->scopeb->id, 'code' => 'VIR-901'], ['scopeid' => $f->scopea->id, 'code' => 'VIR-902',
                'mgmtstate' => 'suspended'], ['scopeid' => $f->scopea->id, 'code' => 'VIR-903', 'mgmtstate' => 'cancelled'],
            ['scopeid' => $f->scopea->id, 'code' => 'VIR-904', 'status' => 'programmed']] as $record
        ) {
            $project = $crea->create_project($record + ['title' => 'Proyecto ficticio']);
            $pids[] = (int)$project->id;
            foreach (['di', 'expert', 'supervisor', 'ev'] as $func) {
                $crea->create_assignment(['projectid' => $project->id, 'userid' => $f->users[$func]->id, 'func' => $func]);
            }
        }
        $closed = $crea->create_scope(['idnumber' => 'FICT-CERRADO', 'status' => 'closed']);
        $project = $crea->create_project(['scopeid' => $closed->id, 'code' => 'VIR-905', 'title' => 'Proyecto ficticio']);
        $crea->create_enablement(['scopeid' => $closed->id, 'userid' => $f->users['leader']->id, 'func' => 'leader']);
        $pids[] = (int)$project->id;
        $pids[] = 999999;
        $DB->set_field('local_crea_enablement', 'timerevoked', time() - 1, ['id' => $f->enablements['expert']->id]);
        $DB->set_field('local_crea_assignment', 'timeend', time() - 1, ['projectid' => $pids[1], 'func' => 'ev']);
        $DB->set_field('local_crea_assignment', 'timestart', time() + DAYSECS, ['projectid' => $pids[4], 'func' => 'supervisor']);
        // The DI of VIR-904 leaves the function and is then its expert: authorship still bars validating (RN-009).
        $DB->set_field('local_crea_assignment', 'timeend', time() - 1, ['projectid' => $pids[4], 'func' => 'di']);
        $crea->create_enablement(['scopeid' => $f->scopea->id, 'userid' => $f->users['di']->id, 'func' => 'expert']);
        $crea->create_assignment(['projectid' => $pids[4], 'userid' => $f->users['di']->id, 'func' => 'expert']);

        $checked = 0;
        foreach (access_service::actions() as $action) {
            foreach (self::PEOPLE as $person) {
                $userid = (int)($person === 'admin' ? get_admin()->id : $f->users[$person]->id);
                $many = access_service::can_many($action, $pids, $userid);
                foreach ($pids as $pid) {
                    $one = access_service::can($action, $pid, 0, $userid);
                    $this->assertSame($one, $many[$pid] ?? null, "$action by $person on $pid");
                    $checked += $one ? 1 : 0;
                }
            }
        }
        $this->assertGreaterThan(20, $checked, 'Some answers are yes');
        $this->assertFalse(access_service::can('validate_discipline', $pids[4], 0, (int)$f->users['di']->id), 'RN-009');

        // Nothing of a batch survives it: not after an error, not for another person.
        try {
            access_service::can_many('no_such_action', $pids, (int)$f->users['leader']->id);
            $this->fail('Unknown action accepted');
        } catch (\coding_exception $e) {
            $this->assertStringContainsString('no_such_action', $e->getMessage());
        }
        $DB->set_field('local_crea_enablement', 'timerevoked', time() - 1, ['id' => $f->enablements['leader']->id]);
        $this->assertFalse(access_service::can('consult', $pids[0], 0, (int)$f->users['leader']->id));
        $this->assertSame(
            [$pids[0] => true, $pids[1] => false],
            access_service::can_many('consult', [$pids[0], $pids[1]], (int)$f->users['di']->id)
        );
        $this->assertSame([], access_service::can_many('consult', [], (int)$f->users['leader']->id));
    }
}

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

use local_crea\local\access\access_denied;
use local_crea\local\access\access_service;
use local_crea\local\access\rule_exception;
use local_crea\local\assignment\assignment_service;
use local_crea\local\evidence\act_log;
use local_crea\tests\fixture;

/**
 * Register an initiative and program it with the minimums (RF-C01-001, RF-C01-002, HU-C01-001, HU-C01-002).
 *
 * Criterios: PA-C01-001A, PA-C01-001B, PA-C01-002A, PA-C01-002B.
 *
 * @package    local_crea
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_crea\local\project\project_service
 */
#[\PHPUnit\Framework\Attributes\CoversClass(project_service::class)]
final class project_service_test extends \advanced_testcase {
    /** @var fixture */
    private fixture $f;

    /**
     * Build the fictitious cast and act as the leader of scope A.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        // Rejected writes roll back their own transaction.
        $this->preventResetByRollback();
        $this->f = new fixture($this->getDataGenerator());
        $this->setUser($this->f->users['leader']);
    }

    /**
     * Data of INI-001 of the prototype canon (fictitious), without DI nor dates.
     *
     * @return array
     */
    private function initiative(): array {
        return [
            'title' => 'Introducción a la inteligencia artificial (ficticio)',
            'unitname' => 'Facultad de Ingeniería (ficticia)',
            'purpose' => 'Preparar una nueva oferta de formación continua.',
            'requesteddate' => make_timestamp(2027, 2, 19),
        ];
    }

    /**
     * Everything the wizard needs besides the assignments.
     *
     * @return array
     */
    private function minimums(): array {
        return [
            'requester' => 'Dirección de programa (ficticia)',
            'priority' => 'high',
            'priorityreason' => 'Solicitud institucional para la recepción interna de marzo.',
            'kind' => 'virtualization',
            'scopenote' => 'Virtualización de un curso nuevo de cuatro módulos.',
            'syllabusstate' => 'pending',
            'academichours' => 40,
            'startplanned' => make_timestamp(2027, 1, 18),
            'generaldate' => make_timestamp(2027, 3, 12),
            'assessment' => 'Laura revisó su disponibilidad y la del experto; fechas acordadas con la líder.',
            'dependencies' => [[
                'statement' => 'Recibir el syllabus aprobado.',
                'responsiblename' => 'Dirección de programa (ficticia)',
                'resolvecondition' => 'Syllabus aprobado por el comité.',
            ]],
        ];
    }

    /**
     * Assign the DI and the expert of the fixture to a project.
     *
     * @param int $projectid
     */
    private function assign_people(int $projectid): void {
        global $DB;
        foreach (['di', 'expert'] as $func) {
            $revision = (int)$DB->get_field('local_crea_project', 'revision', ['id' => $projectid]);
            assignment_service::assign($projectid, (int)$this->f->users[$func]->id, $func, $revision);
        }
    }

    /**
     * Current revision of a project.
     *
     * @param int $projectid
     * @return int
     */
    private function revision(int $projectid): int {
        global $DB;
        return (int)$DB->get_field('local_crea_project', 'revision', ['id' => $projectid]);
    }

    /**
     * Rows of the tables a rejected write must not change.
     *
     * @param int $projectid
     * @return array
     */
    private function snapshot(int $projectid): array {
        global $DB;
        return [
            $DB->get_record('local_crea_project', ['id' => $projectid]),
            $DB->get_records('local_crea_commitment', ['projectid' => $projectid], 'id'),
            $DB->get_records('local_crea_dependency', ['projectid' => $projectid], 'id'),
            $DB->count_records('local_crea_act'),
        ];
    }

    /**
     * PA-C01-001A: an incomplete initiative is kept, counts as to program and is not a started project.
     *
     * Criterios: PA-C01-001A.
     *
     * @covers \local_crea\local\project\project_service::register
     */
    public function test_incomplete_initiative_is_kept(): void {
        global $DB;

        $id = project_service::register((int)$this->f->scopea->id, $this->initiative());
        $project = $DB->get_record('local_crea_project', ['id' => $id], '*', MUST_EXIST);
        $this->assertSame('initiative', $project->status);
        $this->assertSame('manual', $project->origin);
        $this->assertSame(sprintf('INI-%03d', $id), $project->code);
        $this->assertSame(0, (int)$project->timestarted);
        $this->assertSame('unconfirmed', $project->syllabusstate);
        // Counts in «Iniciativas por programar» and not among started projects.
        $this->assertTrue($DB->record_exists('local_crea_project', ['id' => $id, 'status' => 'initiative']));
        $this->assertFalse($DB->record_exists_select('local_crea_project', 'id = :id AND timestarted > 0', ['id' => $id]));
        // The requested date is kept as such; nothing was invented.
        $commitments = project_service::commitments($id);
        $this->assertSame(['requested'], array_keys($commitments));
        $this->assertSame(make_timestamp(2027, 2, 19), (int)$commitments['requested']->datecurrent);

        // The act keeps the leader, function and state after.
        $act = $DB->get_record('local_crea_act', ['projectid' => $id, 'action' => 'register'], '*', MUST_EXIST);
        $this->assertSame((int)$this->f->users['leader']->id, (int)$act->userid);
        $this->assertSame('leader', $act->func);
        $this->assertSame((int)$this->f->enablements['leader']->id, (int)$act->enablementid);
        $this->assertTrue(act_log::verify($act));

        // Saving the draft again keeps it incomplete and records the before and after.
        project_service::save_initiative($id, 0, ['priority' => 'medium']);
        $this->assertSame('initiative', $DB->get_field('local_crea_project', 'status', ['id' => $id]));
        $this->assertSame(1, $this->revision($id));
        $update = $DB->get_record('local_crea_act', ['projectid' => $id, 'action' => 'initiative_update'], '*', MUST_EXIST);
        $payload = json_decode($update->payload, true);
        $this->assertNull($payload['before']['priority']);
        $this->assertSame('medium', $payload['after']['priority']);

        // Missing data are listed at once.
        $this->assertSame(
            ['requester', 'priority', 'scope', 'di', 'expert', 'syllabus', 'dates', 'assessment', 'dependencies'],
            project_service::missing($DB->get_record('local_crea_project', ['id' => $id]))
        );
    }

    /**
     * PA-C01-001A negative: register needs title, unit and purpose, and leader authority in the scope.
     *
     * Criterios: PA-C01-001A, PA-X-001B.
     *
     * @covers \local_crea\local\project\project_service::register
     */
    public function test_register_requires_data_and_leader(): void {
        global $DB;

        $before = $DB->count_records('local_crea_project');
        try {
            project_service::register((int)$this->f->scopea->id, ['title' => 'Sin unidad (ficticio)']);
            $this->fail('Missing data must be rejected');
        } catch (missing_exception $e) {
            $this->assertSame(['unitname', 'purpose'], $e->missing);
            $this->assertStringContainsString(get_string('missing_unitname', 'local_crea'), $e->getMessage());
        }
        // Another leader, a DI and a person without enablement cannot register in scope A.
        foreach (['otherleader', 'di', 'nobody'] as $who) {
            $this->setUser($this->f->users[$who]);
            try {
                project_service::register((int)$this->f->scopea->id, $this->initiative());
                $this->fail("$who must not register");
            } catch (access_denied $e) {
                $this->assertInstanceOf(access_denied::class, $e);
            }
        }
        $this->assertSame($before, $DB->count_records('local_crea_project'));
    }

    /**
     * PA-C01-001B: programming without assignments and minimums names what is missing and changes nothing.
     *
     * Criterios: PA-C01-001B.
     *
     * @covers \local_crea\local\project\project_service::program
     */
    public function test_program_without_minimums_is_rejected(): void {
        $id = project_service::register((int)$this->f->scopea->id, $this->initiative());
        $before = $this->snapshot($id);
        try {
            project_service::program($id, 0);
            $this->fail('Programming without minimums must be rejected');
        } catch (missing_exception $e) {
            $this->assertContains('di', $e->missing);
            $this->assertContains('expert', $e->missing);
            $this->assertContains('dates', $e->missing);
        }
        $this->assertEquals($before, $this->snapshot($id));
        // No real start and no operational edition: the DI cannot edit design nor start.
        $this->assertSame(0, (int)$before[0]->timestarted);
        $this->assertFalse(access_service::can('edit_design', $id, 0, (int)$this->f->users['di']->id));
        $this->assertFalse(access_service::can('start_development', $id, 0, (int)$this->f->users['di']->id));
    }

    /**
     * PA-C01-002A: with the DI assessment, a dependency with responsible and a pending syllabus,
     * the leader programs; development does not start.
     *
     * Criterios: PA-C01-002A.
     *
     * @covers \local_crea\local\project\project_service::program
     * @covers \local_crea\local\project\project_service::save_initiative
     */
    public function test_program_with_minimums_and_pending_syllabus(): void {
        global $DB;

        $id = project_service::register((int)$this->f->scopea->id, $this->initiative());
        project_service::save_initiative($id, 0, $this->minimums());
        $this->assign_people($id);
        $revision = $this->revision($id);
        $this->assertSame([], project_service::missing($DB->get_record('local_crea_project', ['id' => $id])));

        $this->assertSame($revision + 1, project_service::program($id, $revision));
        $project = $DB->get_record('local_crea_project', ['id' => $id], '*', MUST_EXIST);
        $this->assertSame('programmed', $project->status);
        $this->assertSame('initiative', $project->prevstatus);
        $this->assertSame('pending', $project->syllabusstate);
        $this->assertSame(4000, (int)$project->academichours);
        $this->assertSame(0, (int)$project->timestarted);

        // The agreed dates become the original commitment.
        $commitments = project_service::commitments($id);
        $this->assertSame('agreed', $commitments['general']->status);
        $this->assertSame(make_timestamp(2027, 3, 12), (int)$commitments['general']->dateoriginal);
        $this->assertSame('agreed', $commitments['startplanned']->status);
        $this->assertSame('proposed', $commitments['requested']->status);

        // The decision keeps its author, function, date and the state before and after.
        $act = $DB->get_record('local_crea_act', ['projectid' => $id, 'action' => 'program'], '*', MUST_EXIST);
        $this->assertSame((int)$this->f->users['leader']->id, (int)$act->userid);
        $this->assertSame('leader', $act->func);
        $this->assertSame('programmed', $act->result);
        $this->assertSame($revision + 1, (int)$act->objectversion);
        $this->assertGreaterThan(0, (int)$act->timecreated);
        $payload = json_decode($act->payload, true);
        $this->assertSame('initiative', $payload['before']['status']);
        $this->assertSame('programmed', $payload['after']['status']);
        $this->assertSame((int)$this->f->users['di']->id, $payload['after']['assignments']['di']['userid']);
        $this->assertCount(1, $payload['after']['dependencies']);
        $this->assertTrue(act_log::verify($act));

        // Programming does not start development: the DI may start it, not edit the design yet.
        $di = (int)$this->f->users['di']->id;
        $this->assertTrue(access_service::can('start_development', $id, 0, $di));
        $this->assertFalse(access_service::can('edit_design', $id, 0, $di));

        // Programming twice, or saving the draft after programming, is rejected.
        foreach (
            [fn() => project_service::program($id, $revision + 1),
                fn() => project_service::save_initiative($id, $revision + 1, ['priority' => 'low'])] as $call
        ) {
            try {
                $call();
                $this->fail('A programmed project is not an initiative');
            } catch (rule_exception $e) {
                $this->assertSame('notinitiative', $e->rule);
            }
        }
    }

    /**
     * PA-C01-002B: without the assessment, the responsible of a dependency or the general date, the
     * programming is rejected naming what is missing and the saved draft is kept.
     *
     * Criterios: PA-C01-002B.
     *
     * @covers \local_crea\local\project\project_service::program
     * @covers \local_crea\local\project\project_service::missing
     */
    public function test_program_rejects_each_missing_minimum_and_keeps_draft(): void {
        $id = project_service::register((int)$this->f->scopea->id, $this->initiative());
        project_service::save_initiative($id, 0, $this->minimums());
        $this->assign_people($id);

        $cases = [
            'assessment' => ['assessment' => ''],
            'dependencyresponsible' => ['dependencies' => [['statement' => 'Recibir el syllabus aprobado.',
                'resolvecondition' => 'Syllabus aprobado por el comité.']]],
            'dates' => ['generaldate' => 0],
            'datesorder' => ['generaldate' => make_timestamp(2027, 1, 4)],
            'dependencies' => ['dependencies' => []],
            'syllabus' => ['syllabusstate' => 'unconfirmed'],
            'priority' => ['priorityreason' => ''],
        ];
        foreach ($cases as $code => $change) {
            $revision = $this->revision($id);
            $revision = project_service::save_initiative($id, $revision, $change);
            $draft = $this->snapshot($id);
            try {
                project_service::program($id, $revision);
                $this->fail("Programming without $code must be rejected");
            } catch (missing_exception $e) {
                $this->assertSame([$code], $e->missing, $code);
            }
            // The rejected programming leaves the draft as it was saved.
            $this->assertEquals($draft, $this->snapshot($id), $code);
            $this->assertSame('initiative', $draft[0]->status);
            // Restore the minimums for the next case.
            project_service::save_initiative($id, $revision, $this->minimums());
        }

        // A responsible person whose account is suspended does not count (RN-015).
        $suspended = $this->getDataGenerator()->create_user(['suspended' => 1]);
        $revision = project_service::save_initiative($id, $this->revision($id), ['dependencies' => [[
            'statement' => 'Recibir el syllabus aprobado.', 'responsibleid' => $suspended->id,
            'resolvecondition' => 'Syllabus aprobado por el comité.']]]);
        $this->assertSame(['dependencyresponsible'], project_service::missing($this->snapshot($id)[0]));

        // Declaring that there are no dependencies is enough.
        $revision = project_service::save_initiative($id, $this->revision($id), ['dependencies' => [],
            'nodependencies' => true]);
        project_service::program($id, $revision);
        $this->assertSame('programmed', $this->snapshot($id)[0]->status);
    }

    /**
     * Ending the DI makes the programming fail again: minimums are checked when programming (RN-008).
     *
     * Criterios: PA-C01-002B, PA-X-001B.
     *
     * @covers \local_crea\local\project\project_service::program
     */
    public function test_program_checks_current_assignments(): void {
        global $DB;

        $id = project_service::register((int)$this->f->scopea->id, $this->initiative());
        project_service::save_initiative($id, 0, $this->minimums());
        $this->assign_people($id);
        $di = $DB->get_record('local_crea_assignment', ['projectid' => $id, 'func' => 'di'], '*', MUST_EXIST);
        assignment_service::end((int)$di->id, $this->revision($id), 'Fin de la asignación (ficticio).');
        try {
            project_service::program($id, $this->revision($id));
            $this->fail('Programming without a current DI must be rejected');
        } catch (missing_exception $e) {
            $this->assertSame(['di'], $e->missing);
        }

        // A DI whose enablement was revoked does not count either.
        assignment_service::assign($id, (int)$this->f->users['di']->id, 'di', $this->revision($id));
        $DB->set_field('local_crea_enablement', 'timerevoked', time() - 1, ['id' => $this->f->enablements['di']->id]);
        $this->assertSame(['di'], project_service::missing($DB->get_record('local_crea_project', ['id' => $id])));
    }

    /**
     * Only the leader of the scope programs; a stale revision is rejected (RN-023).
     *
     * Criterios: PA-X-001B, PA-X-002B.
     *
     * @covers \local_crea\local\project\project_service::program
     * @covers \local_crea\local\project\project_service::save_initiative
     */
    public function test_program_permissions_and_concurrency(): void {
        $id = project_service::register((int)$this->f->scopea->id, $this->initiative());
        project_service::save_initiative($id, 0, $this->minimums());
        $this->assign_people($id);
        $revision = $this->revision($id);
        $before = $this->snapshot($id);

        foreach (['otherleader', 'di', 'expert', 'supervisor', 'nobody'] as $who) {
            $this->setUser($this->f->users[$who]);
            foreach (
                [fn() => project_service::program($id, $revision),
                    fn() => project_service::save_initiative($id, $revision, ['priority' => 'low'])] as $call
            ) {
                try {
                    $call();
                    $this->fail("$who must not program");
                } catch (access_denied $e) {
                    $this->assertInstanceOf(access_denied::class, $e);
                }
            }
        }
        $this->assertEquals($before, $this->snapshot($id));

        $this->setUser($this->f->users['leader']);
        try {
            project_service::program($id, $revision - 1);
            $this->fail('A stale revision must be rejected');
        } catch (rule_exception $e) {
            $this->assertSame('stale', $e->rule);
        }
        try {
            project_service::save_initiative($id, $revision, []);
            $this->fail('Saving nothing must be rejected');
        } catch (rule_exception $e) {
            $this->assertSame('unchanged', $e->rule);
        }
        $this->assertEquals($before, $this->snapshot($id));

        // A suspended initiative cannot be programmed.
        global $DB;
        $DB->set_field('local_crea_project', 'mgmtstate', 'suspended', ['id' => $id]);
        $this->expectException(access_denied::class);
        project_service::program($id, $revision);
    }
}

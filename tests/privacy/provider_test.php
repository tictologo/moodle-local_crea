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

namespace local_crea\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use local_crea\local\access\grant;
use local_crea\local\assignment\assignment_service;
use local_crea\local\evidence\file_store;
use local_crea\local\evidence\snapshot;
use local_crea\local\project\project_guard;
use local_crea\tests\fixture;

/**
 * Privacy provider of local_crea (T1 «Privacidad», DT-6, D8).
 *
 * Criterios: PA-X-001A (datos de la persona exportables), PA-X-009B (nada se borra, DT-6).
 *
 * @package    local_crea
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_crea\privacy\provider
 */
#[\PHPUnit\Framework\Attributes\CoversClass(provider::class)]
final class provider_test extends \core_privacy\tests\provider_testcase {
    /** @var fixture */
    private fixture $f;

    /**
     * Build the cast and let Marta assign Elena as EV, so there is an act.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->preventResetByRollback();
        $this->f = new fixture($this->getDataGenerator());
        $this->getDataGenerator()->get_plugin_generator('local_crea')->create_enablement([
            'scopeid' => $this->f->scopea->id, 'userid' => $this->f->users['nobody']->id, 'func' => 'ev']);
        $this->setUser($this->f->users['leader']);
        assignment_service::assign(
            (int)$this->f->project->id,
            (int)$this->f->users['nobody']->id,
            'ev',
            0,
            'Encargo ficticio.'
        );
    }

    /**
     * Every table with personal data is declared.
     *
     * @covers \local_crea\privacy\provider::get_metadata
     */
    public function test_metadata(): void {
        $items = provider::get_metadata(new collection('local_crea'))->get_collection();
        $names = array_map(fn($i) => $i->get_name(), $items);
        foreach (
            ['local_crea_scope', 'local_crea_enablement', 'local_crea_project', 'local_crea_assignment',
                'local_crea_act', 'local_crea_version', 'local_crea_file', 'local_crea_commitment',
                'local_crea_dependency'] as $table
        ) {
            $this->assertContains($table, $names);
        }
    }

    /**
     * Contexts and users: only the system context, with every person mentioned.
     *
     * @covers \local_crea\privacy\provider::get_contexts_for_userid
     * @covers \local_crea\privacy\provider::get_users_in_context
     */
    public function test_contexts_and_users(): void {
        $system = \context_system::instance();
        $this->assertEquals(
            [$system->id],
            provider::get_contexts_for_userid((int)$this->f->users['leader']->id)->get_contextids()
        );
        $outsider = $this->getDataGenerator()->create_user();
        $this->assertSame([], provider::get_contexts_for_userid((int)$outsider->id)->get_contextids());

        $userlist = new userlist($system, 'local_crea');
        provider::get_users_in_context($userlist);
        $ids = $userlist->get_userids();
        foreach (['leader', 'di', 'expert', 'supervisor', 'ev', 'otherleader', 'nobody'] as $person) {
            $this->assertContains((int)$this->f->users[$person]->id, $ids, $person);
        }
        $this->assertNotContains((int)$outsider->id, $ids);
    }

    /**
     * Export gives the person their enablements, assignments and acts.
     *
     * @covers \local_crea\privacy\provider::export_user_data
     */
    public function test_export(): void {
        $system = \context_system::instance();
        $marta = $this->f->users['leader'];
        provider::export_user_data(new approved_contextlist($marta, 'local_crea', [$system->id]));
        $writer = writer::with_context($system);
        $base = get_string('pluginname', 'local_crea');

        $acts = $writer->get_data([$base, get_string('privacy:acts', 'local_crea')]);
        $this->assertSame('assign', $acts->acts[0]->action);
        $enablements = $writer->get_data([$base, get_string('privacy:enablements', 'local_crea')]);
        $this->assertSame('leader', $enablements->enablements[0]->func);
        // Marta assigned Elena: the assignment is exported to her as its author.
        $assignments = $writer->get_data([$base, get_string('privacy:assignments', 'local_crea')]);
        $this->assertSame((int)$this->f->users['nobody']->id, $assignments->assignments[0]->userid);
    }

    /**
     * The acts of the design are exported to their author with their payload (H6 of Codex S10–S15).
     *
     * @covers \local_crea\privacy\provider::export_user_data
     */
    public function test_export_design_act(): void {
        $system = \context_system::instance();
        $sara = $this->f->users['di'];
        \local_crea\local\evidence\act_log::record(['projectid' => (int)$this->f->project->id, 'objecttype' => 'component',
            'objectid' => 1, 'action' => 'edit_presentation', 'func' => 'di', 'userid' => (int)$sara->id,
            'payload' => ['key' => 'about', 'before' => '', 'after' => 'Texto ficticio.']]);
        provider::export_user_data(new approved_contextlist($sara, 'local_crea', [$system->id]));
        $writer = writer::with_context($system);
        $acts = $writer->get_data([get_string('pluginname', 'local_crea'), get_string('privacy:acts', 'local_crea')])->acts;
        $design = array_values(array_filter($acts, fn($a) => $a->action === 'edit_presentation'));
        $this->assertCount(1, $design);
        $this->assertStringContainsString('Texto ficticio.', json_encode($design[0]));
    }

    /**
     * A responsible of a dependency, without any other role, finds it in the system context and
     * receives it in the export; so does whoever wrote a commitment (S4).
     *
     * Criterios: PA-X-001A.
     *
     * @covers \local_crea\privacy\provider::export_user_data
     * @covers \local_crea\privacy\provider::get_users_in_context
     */
    public function test_export_commitments_and_dependencies(): void {
        global $DB;

        $system = \context_system::instance();
        $tomas = $this->getDataGenerator()->create_user(['firstname' => 'Tomás', 'lastname' => 'Lara (ficticio)']);
        $pid = (int)$this->f->project->id;
        $DB->insert_record('local_crea_dependency', (object)['projectid' => $pid, 'statement' => 'Recibir el syllabus (ficticio).',
            'responsibleid' => $tomas->id, 'resolvecondition' => 'Syllabus aprobado.', 'status' => 'open',
            'usermodified' => $this->f->users['leader']->id, 'timecreated' => time(), 'timemodified' => time()]);
        $DB->insert_record('local_crea_commitment', (object)['projectid' => $pid, 'kind' => 'general',
            'dateoriginal' => make_timestamp(2027, 3, 12), 'datecurrent' => make_timestamp(2027, 3, 12), 'status' => 'agreed',
            'usermodified' => $this->f->users['leader']->id, 'timecreated' => time(), 'timemodified' => time()]);

        $this->assertEquals([$system->id], provider::get_contexts_for_userid((int)$tomas->id)->get_contextids());
        $userlist = new userlist($system, 'local_crea');
        provider::get_users_in_context($userlist);
        $this->assertContains((int)$tomas->id, $userlist->get_userids());

        $base = get_string('pluginname', 'local_crea');
        provider::export_user_data(new approved_contextlist($tomas, 'local_crea', [$system->id]));
        $data = writer::with_context($system)->get_data([$base, get_string('privacy:dependencies', 'local_crea')]);
        $this->assertSame('Syllabus aprobado.', $data->dependencies[0]->resolvecondition);

        writer::reset();
        provider::export_user_data(new approved_contextlist($this->f->users['leader'], 'local_crea', [$system->id]));
        $data = writer::with_context($system)->get_data([$base, get_string('privacy:commitments', 'local_crea')]);
        $this->assertSame('general', $data->commitments[0]->kind);
    }

    /**
     * Whoever requests or decides a change of date, and whoever publishes a calendar day, finds it in
     * the export (S6).
     *
     * Criterios: PA-X-001A.
     *
     * @covers \local_crea\privacy\provider::export_user_data
     * @covers \local_crea\privacy\provider::get_users_in_context
     */
    public function test_export_decisions_and_calendar(): void {
        global $DB;

        $system = \context_system::instance();
        $pid = (int)$this->f->project->id;
        $DB->insert_record('local_crea_decision', (object)['projectid' => $pid, 'kind' => 'general',
            'proposerid' => $this->f->users['di']->id, 'reason' => 'Motivo ficticio.', 'targetdate' => make_timestamp(2027, 3, 19),
            'status' => 'authorized', 'conditions' => 'Condición ficticia.', 'decidedby' => $this->f->users['supervisor']->id,
            'timedecided' => time(), 'usermodified' => $this->f->users['supervisor']->id, 'timecreated' => time(),
            'timemodified' => time()]);
        $DB->insert_record('local_crea_holiday', (object)['day' => 20261208, 'kind' => 'holiday',
            'description' => 'Festivo ficticio', 'publishedby' => $this->f->users['leader']->id, 'status' => 'published',
            'usermodified' => $this->f->users['leader']->id, 'timecreated' => time(), 'timemodified' => time()]);

        $userlist = new userlist($system, 'local_crea');
        provider::get_users_in_context($userlist);
        $this->assertContains((int)$this->f->users['supervisor']->id, $userlist->get_userids());

        $base = get_string('pluginname', 'local_crea');
        provider::export_user_data(new approved_contextlist($this->f->users['di'], 'local_crea', [$system->id]));
        $data = writer::with_context($system)->get_data([$base, get_string('privacy:decisions', 'local_crea')]);
        $this->assertSame('Motivo ficticio.', $data->decisions[0]->reason);

        writer::reset();
        provider::export_user_data(new approved_contextlist($this->f->users['leader'], 'local_crea', [$system->id]));
        $data = writer::with_context($system)->get_data([$base, get_string('privacy:calendar', 'local_crea')]);
        $this->assertSame(20261208, $data->calendar[0]->day);
    }

    /**
     * Template versions name who published and withdrew them: exported, and kept on deletion (DT-6).
     *
     * @covers \local_crea\privacy\provider::export_user_data
     * @covers \local_crea\privacy\provider::delete_data_for_user
     */
    public function test_export_templates(): void {
        global $DB;

        $system = \context_system::instance();
        $leaderid = (int)$this->f->users['leader']->id;
        $row = $this->getDataGenerator()->get_plugin_generator('local_crea')->create_template(['family' => 'FICT-BASE',
            'version' => 1, 'status' => 'withdrawn', 'publishedby' => $leaderid, 'withdrawreason' => 'Motivo ficticio.']);
        $DB->set_field('local_crea_template', 'withdrawnby', $leaderid, ['id' => $row->id]);

        $userlist = new userlist($system, 'local_crea');
        provider::get_users_in_context($userlist);
        $this->assertContains($leaderid, $userlist->get_userids());

        $base = get_string('pluginname', 'local_crea');
        provider::export_user_data(new approved_contextlist($this->f->users['leader'], 'local_crea', [$system->id]));
        $data = writer::with_context($system)->get_data([$base, get_string('privacy:templates', 'local_crea')]);
        $this->assertSame('FICT-BASE', $data->templates[0]->family);
        $this->assertSame('Motivo ficticio.', $data->templates[0]->withdrawreason);

        provider::delete_data_for_user(new approved_contextlist($this->f->users['leader'], 'local_crea', [$system->id]));
        $this->assertSame($leaderid, (int)$DB->get_field('local_crea_template', 'withdrawnby', ['id' => $row->id]));
    }

    /**
     * The curricular source adopted by Laura is exported to her and kept (DT-6).
     *
     * @covers \local_crea\privacy\provider::export_user_data
     */
    public function test_export_curricular(): void {
        global $DB;

        $system = \context_system::instance();
        $diid = (int)$this->f->users['di']->id;
        $now = time();
        $id = $DB->insert_record('local_crea_curricular', (object)['projectid' => $this->f->project->id, 'version' => 1,
            'origin' => 'manual', 'docversion' => 'Acuerdo (ficticio)', 'snapshot' => '{}', 'status' => 'adopted',
            'adoptedby' => $diid, 'timeadopted' => $now, 'usermodified' => $diid, 'timecreated' => $now, 'timemodified' => $now]);

        $userlist = new userlist($system, 'local_crea');
        provider::get_users_in_context($userlist);
        $this->assertContains($diid, $userlist->get_userids());

        $base = get_string('pluginname', 'local_crea');
        provider::export_user_data(new approved_contextlist($this->f->users['di'], 'local_crea', [$system->id]));
        $data = writer::with_context($system)->get_data([$base, get_string('privacy:curricular', 'local_crea')]);
        $this->assertSame('Acuerdo (ficticio)', $data->curricular[0]->docversion);

        provider::delete_data_for_user(new approved_contextlist($this->f->users['di'], 'local_crea', [$system->id]));
        $this->assertSame($diid, (int)$DB->get_field('local_crea_curricular', 'adoptedby', ['id' => $id]));
    }

    /**
     * Laura presents a version and keeps one cited evidence and two uncited drafts (one withdrawn).
     *
     * @return \stdClass[] Keyed cited, draft, withdrawn, version.
     */
    private function laura_files(): array {
        $this->setUser($this->f->users['di']);
        $pid = (int)$this->f->project->id;
        $rev = (int)$this->f->project()->revision;
        return project_guard::write('present', $pid, $rev, function ($p, grant $g) {
            $version = snapshot::present($g, 'module', 101, ['title' => 'Módulo 1 (ficticio)']);
            $cited = file_store::store_draft($g, 'module', 101, 1, 'evidence', 'citado.pdf', '%PDF-1.4 citado (ficticio)');
            file_store::cite($g, (int)$version->actid, [(int)$cited->id]);
            $draft = file_store::store_draft($g, 'module', 101, 1, 'evidence', 'borrador.pdf', '%PDF-1.4 borrador (ficticio)');
            $withdrawn = file_store::store_draft($g, 'module', 101, 1, 'evidence', 'retirado.pdf', '%PDF-1.4 retirado');
            file_store::withdraw($g, (int)$withdrawn->id, 'No se usó (ficticio).');
            return ['cited' => $cited, 'draft' => $draft, 'withdrawn' => $withdrawn, 'version' => $version];
        });
    }

    /**
     * Export gives Laura her versions and files, with their bytes.
     *
     * @covers \local_crea\privacy\provider::export_user_data
     */
    public function test_export_versions_and_files(): void {
        $files = $this->laura_files();
        $system = \context_system::instance();
        provider::export_user_data(new approved_contextlist($this->f->users['di'], 'local_crea', [$system->id]));
        $writer = writer::with_context($system);
        $base = get_string('pluginname', 'local_crea');

        $versions = $writer->get_data([$base, get_string('privacy:versions', 'local_crea')]);
        $this->assertSame($files['version']->sha256, $versions->versions[0]->sha256);
        $path = [$base, get_string('privacy:files', 'local_crea')];
        $exported = $writer->get_data($path);
        $this->assertCount(4, $exported->files, 'Snapshot, cited, draft and withdrawn');
        $this->assertNotEmpty($writer->get_files($path));
    }

    /**
     * Observations are exported to their author, their responsible ID and their reviewer (S17), with the identity
     * of the object and the item observed (Codex S16–S18 H8).
     *
     * @covers \local_crea\privacy\provider::export_user_data
     * @covers \local_crea\privacy\provider::get_users_in_context
     */
    public function test_export_observations(): void {
        $crea = $this->getDataGenerator()->get_plugin_generator('local_crea');
        $module = $crea->create_module(['projectid' => $this->f->project->id, 'title' => 'Módulo ficticio']);
        $obs = $crea->create_observation(['moduleid' => $module->id, 'authorid' => $this->f->users['supervisor']->id,
            'category' => 'ped', 'statement' => 'Observación ficticia.']);
        global $DB;
        $DB->update_record('local_crea_observation', (object)['id' => $obs->id, 'itemtype' => 'activity',
            'itemuuid' => 'f1c7a000-0000-4000-8000-000000000001']);
        $system = \context_system::instance();
        $base = get_string('pluginname', 'local_crea');
        $path = [$base, get_string('privacy:observations', 'local_crea')];
        foreach (['supervisor', 'di'] as $person) {
            writer::reset();
            provider::export_user_data(new approved_contextlist($this->f->users[$person], 'local_crea', [$system->id]));
            $data = writer::with_context($system)->get_data($path);
            $this->assertSame('Observación ficticia.', $data->observations[0]->statement, $person);
            // The identities of what was observed (Codex S16–S18 H8).
            $this->assertSame($obs->uuid, $data->observations[0]->uuid);
            $this->assertSame($module->uuid, $data->observations[0]->objectuuid);
            $this->assertSame('activity', $data->observations[0]->itemtype);
            $this->assertSame('f1c7a000-0000-4000-8000-000000000001', $data->observations[0]->itemuuid);
        }
        $this->assertSame(['local_crea_observation'], array_values(array_filter(
            array_map(fn($i) => $i->get_name(), provider::get_metadata(new collection('local_crea'))->get_collection()),
            fn($n) => $n === 'local_crea_observation'
        )));
    }

    /**
     * Deletion keeps everything, drafts and withdrawn files included (DT-6, decided 6 Dec 2026).
     *
     * Criterios: PA-X-009B.
     *
     * @covers \local_crea\privacy\provider::delete_data_for_user
     * @covers \local_crea\privacy\provider::delete_data_for_users
     * @covers \local_crea\privacy\provider::delete_data_for_all_users_in_context
     */
    public function test_delete_keeps_drafts_and_files(): void {
        global $DB;
        $files = $this->laura_files();
        $system = \context_system::instance();
        $before = [$DB->count_records('local_crea_file'), $DB->count_records('local_crea_version'),
            $DB->count_records('local_crea_act')];

        provider::delete_data_for_user(new approved_contextlist($this->f->users['di'], 'local_crea', [$system->id]));
        provider::delete_data_for_users(new approved_userlist($system, 'local_crea', [(int)$this->f->users['di']->id]));
        provider::delete_data_for_all_users_in_context($system);
        $this->assertSame($before, [$DB->count_records('local_crea_file'), $DB->count_records('local_crea_version'),
            $DB->count_records('local_crea_act')]);
        foreach (['cited', 'draft', 'withdrawn'] as $key) {
            $this->assertTrue(file_store::intact($DB->get_record('local_crea_file', ['id' => $files[$key]->id])), $key);
        }
        $this->assertTrue(snapshot::verify($DB->get_record('local_crea_version', ['id' => $files['version']->id])));
    }

    /**
     * Deletion keeps formal records (DT-6).
     *
     * @covers \local_crea\privacy\provider::delete_data_for_user
     * @covers \local_crea\privacy\provider::delete_data_for_users
     * @covers \local_crea\privacy\provider::delete_data_for_all_users_in_context
     */
    public function test_delete_keeps_formal_records(): void {
        global $DB;
        $system = \context_system::instance();
        $counts = fn() => [$DB->count_records('local_crea_enablement'), $DB->count_records('local_crea_assignment'),
            $DB->count_records('local_crea_act')];
        $before = $counts();

        provider::delete_data_for_user(new approved_contextlist($this->f->users['leader'], 'local_crea', [$system->id]));
        provider::delete_data_for_users(new approved_userlist($system, 'local_crea', [(int)$this->f->users['di']->id]));
        provider::delete_data_for_all_users_in_context($system);
        $this->assertSame($before, $counts());
    }
}

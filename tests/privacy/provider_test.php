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
 * Criterios: PA-X-001A (datos de la persona exportables; actos formales conservados), PA-X-009B
 * (solo se borran borradores no citados; lo citado se conserva).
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
                'local_crea_act', 'local_crea_version', 'local_crea_file'] as $table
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
     * Deletion removes only Laura's uncited drafts with their bytes; versions, snapshots, cited files
     * and acts stay (DT-6, RN-019).
     *
     * @covers \local_crea\privacy\provider::delete_data_for_user
     */
    public function test_delete_removes_only_uncited_drafts(): void {
        global $DB;
        $files = $this->laura_files();
        $system = \context_system::instance();
        $acts = $DB->count_records('local_crea_act');

        provider::delete_data_for_user(new approved_contextlist($this->f->users['di'], 'local_crea', [$system->id]));
        $this->assertFalse($DB->record_exists('local_crea_file', ['id' => $files['draft']->id]));
        $this->assertFalse($DB->record_exists('local_crea_file', ['id' => $files['withdrawn']->id]));
        $this->assertNull(file_store::stored_file($files['draft']));
        $this->assertTrue(file_store::intact($DB->get_record('local_crea_file', ['id' => $files['cited']->id])));
        $this->assertTrue(snapshot::verify($DB->get_record('local_crea_version', ['id' => $files['version']->id])));
        $this->assertSame($acts, $DB->count_records('local_crea_act'));
    }

    /**
     * A draft selected for deletion and cited by another request before the deletion reaches it
     * survives with its bytes; deletion shares the project lock with every guarded write
     * (Codex S1–S3 #1).
     *
     * Criterios: PA-X-009B.
     *
     * @covers \local_crea\privacy\provider::delete_uncited_draft
     */
    public function test_delete_rereads_under_project_lock(): void {
        global $CFG, $DB;
        $files = $this->laura_files();
        $pid = (int)$this->f->project->id;
        // Privacy selected the draft; then Laura cites it in a guarded write.
        $this->setUser($this->f->users['di']);
        $draftid = (int)$files['draft']->id;
        project_guard::write('present', $pid, (int)$this->f->project()->revision, function ($p, grant $g) use ($draftid) {
            $actid = \local_crea\local\evidence\act_log::record($g->act_fields() + ['objecttype' => 'module',
                'objectid' => 101, 'objectversion' => 1, 'action' => 'present']);
            file_store::cite($g, $actid, [$draftid]);
        });
        $this->assertFalse(provider::delete_uncited_draft($pid, $draftid));
        $row = $DB->get_record('local_crea_file', ['id' => $draftid], '*', MUST_EXIST);
        $this->assertSame('cited', $row->status);
        $this->assertTrue(file_store::intact($row));

        // While a write holds the project, deletion waits and gives up as busy: nothing is deleted.
        $CFG->lock_factory = '\\core\\lock\\file_lock_factory';
        $lock = \core\lock\lock_config::get_lock_factory('local_crea_project')->get_lock('project_' . $pid, 0);
        $this->assertNotFalse($lock);
        try {
            provider::delete_uncited_draft($pid, (int)$files['withdrawn']->id);
            $this->fail('The project is busy');
        } catch (\local_crea\local\access\rule_exception $e) {
            $this->assertSame('busy', $e->rule);
        } finally {
            $lock->release();
        }
        $this->assertTrue($DB->record_exists('local_crea_file', ['id' => $files['withdrawn']->id]));
        $this->assertTrue(provider::delete_uncited_draft($pid, (int)$files['withdrawn']->id));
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

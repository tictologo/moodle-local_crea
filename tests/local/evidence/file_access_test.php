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

namespace local_crea\local\evidence;

use local_crea\local\access\grant;
use local_crea\local\project\project_guard;
use local_crea\tests\fixture;

/**
 * Downloads go through the access policy: a direct URL without authority is rejected (exit gate of
 * stage 0, RF-X-001, RF-X-009, RN-008, RN-018).
 *
 * Criterios: PA-X-001B, PA-X-009A.
 *
 * @package    local_crea
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_crea\local\evidence\file_access
 */
#[\PHPUnit\Framework\Attributes\CoversClass(file_access::class)]
final class file_access_test extends \advanced_testcase {
    /** @var fixture */
    private fixture $f;

    /** @var \stdClass Cited evidence of VIR-024. */
    private \stdClass $file;

    /**
     * Laura stores and cites a fictitious evidence of VIR-024.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->preventResetByRollback();
        $this->f = new fixture($this->getDataGenerator());
        $this->setUser($this->f->users['di']);
        $this->file = project_guard::write('present', (int)$this->f->project->id, 0, function ($p, grant $g) {
            $row = file_store::store_draft($g, 'module', 101, 1, 'evidence', 'acta.pdf', '%PDF-1.4 acta (ficticia)');
            $actid = act_log::record($g->act_fields() + ['objecttype' => 'module', 'objectid' => 101,
                'objectversion' => 1, 'action' => 'present']);
            file_store::cite($g, $actid, [(int)$row->id]);
            return $row;
        });
    }

    /**
     * Resolve the download of a URL as a person.
     *
     * @param int $userid
     * @param string $area
     * @param array|null $args
     * @param \context|null $context
     * @return \stored_file|null
     */
    private function resolve(
        int $userid,
        string $area = 'evidence',
        ?array $args = null,
        ?\context $context = null
    ): ?\stored_file {
        return file_access::resolve(
            $context ?? \context_system::instance(),
            $area,
            $args ?? [(int)$this->file->id, 'acta.pdf'],
            $userid
        );
    }

    /**
     * Who has authority on the project downloads; nobody else does, not even the site administrator.
     *
     * Criterios: PA-X-001B.
     *
     * @covers \local_crea\local\evidence\file_access::resolve
     */
    public function test_only_authority_downloads(): void {
        foreach (['leader', 'di', 'expert', 'supervisor', 'ev'] as $who) {
            $file = $this->resolve((int)$this->f->users[$who]->id);
            $this->assertNotNull($file, "$who may consult VIR-024");
            $this->assertSame('%PDF-1.4 acta (ficticia)', $file->get_content());
        }
        foreach (['otherleader', 'nobody'] as $who) {
            $this->assertNull($this->resolve((int)$this->f->users[$who]->id), "$who has no authority on VIR-024");
        }
        $this->assertNull($this->resolve((int)get_admin()->id), 'Capabilities give no academic authority');
        $this->assertNull($this->resolve(0));
        $this->assertNull($this->resolve((int)guest_user()->id));

        // Consultation continues after suspension (RN-008).
        global $DB;
        $DB->set_field('local_crea_project', 'mgmtstate', 'suspended', ['id' => $this->f->project->id]);
        $this->assertNotNull($this->resolve((int)$this->f->users['expert']->id));
    }

    /**
     * A forged URL answers the same «not found» whether the file exists or not.
     *
     * Criterios: PA-X-001B.
     *
     * @covers \local_crea\local\evidence\file_access::resolve
     */
    public function test_forged_urls_are_not_found(): void {
        $leader = (int)$this->f->users['leader']->id;
        $id = (int)$this->file->id;
        $this->assertNull($this->resolve($leader, 'snapshot'), 'Wrong area');
        $this->assertNull($this->resolve($leader, 'draft'), 'Unknown area');
        $this->assertNull($this->resolve($leader, 'evidence', [$id, 'otro.pdf']), 'Wrong name');
        $this->assertNull($this->resolve($leader, 'evidence', [$id, 'sub', 'acta.pdf']), 'Wrong path');
        $this->assertNull($this->resolve($leader, 'evidence', [$id + 1000, 'acta.pdf']), 'Missing id');
        $this->assertNull($this->resolve($leader, 'evidence', [$id]), 'No name');
        $this->assertNull($this->resolve($leader, 'evidence', null, \context_user::instance($leader)), 'Wrong context');

        $url = \moodle_url::make_pluginfile_url(\context_system::instance()->id, 'local_crea', 'evidence', $id, '/', 'acta.pdf');
        $this->assertStringContainsString('/local_crea/evidence/' . $id . '/acta.pdf', $url->out(false));
        $this->assertTrue(function_exists('local_crea_pluginfile'));
    }

    /**
     * Altered bytes are never served and leave an act «file_altered».
     *
     * Criterios: PA-X-009A.
     *
     * @covers \local_crea\local\evidence\file_access::resolve
     */
    public function test_altered_file_is_refused_and_recorded(): void {
        global $DB;

        $stored = file_store::stored_file($this->file);
        $record = ['contextid' => $stored->get_contextid(), 'component' => 'local_crea', 'filearea' => 'evidence',
            'itemid' => (int)$this->file->id, 'filepath' => '/', 'filename' => 'acta.pdf'];
        $stored->delete();
        get_file_storage()->create_file_from_string($record, '%PDF-1.4 acta alterada');

        $expert = (int)$this->f->users['expert']->id;
        $this->assertNull($this->resolve($expert));
        $act = $DB->get_record('local_crea_act', ['action' => 'file_altered'], '*', MUST_EXIST);
        $this->assertSame((int)$this->file->id, (int)$act->objectid);
        $this->assertSame($expert, (int)$act->userid);
        $this->assertTrue(act_log::verify($act));
        // Nobody without authority triggers the check, and repeated requests do not flood the act log.
        $this->assertNull($this->resolve((int)$this->f->users['nobody']->id));
        $this->assertNull($this->resolve($expert));
        $this->assertNull($this->resolve((int)$this->f->users['leader']->id));
        $this->assertSame(1, $DB->count_records('local_crea_act', ['action' => 'file_altered']));
    }

    /**
     * A draft or a withdrawn file is served only to its author; once cited, to the whole project.
     *
     * Criterios: PA-X-001B, PA-X-009A.
     *
     * @covers \local_crea\local\evidence\file_access::resolve
     */
    public function test_drafts_are_personal(): void {
        $this->setUser($this->f->users['di']);
        $pid = (int)$this->f->project->id;
        $store = fn($p, grant $g) => file_store::store_draft($g, 'module', 101, 1, 'evidence', 'borrador.pdf', '%PDF-1.4 b');
        $draft = project_guard::write('edit_design', $pid, (int)$this->f->project()->revision, $store);
        $args = [(int)$draft->id, 'borrador.pdf'];
        $this->assertNotNull($this->resolve((int)$this->f->users['di']->id, 'evidence', $args));
        foreach (['leader', 'expert', 'supervisor'] as $who) {
            $this->assertNull($this->resolve((int)$this->f->users[$who]->id, 'evidence', $args), "$who cannot read a draft");
        }
        $withdraw = fn($p, grant $g) => file_store::withdraw($g, (int)$draft->id, 'No se usó (ficticio).');
        project_guard::write('edit_design', $pid, (int)$this->f->project()->revision, $withdraw);
        $this->assertNotNull($this->resolve((int)$this->f->users['di']->id, 'evidence', $args));
        $this->assertNull($this->resolve((int)$this->f->users['expert']->id, 'evidence', $args));
    }
}

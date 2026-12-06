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

use local_crea\local\access\access_denied;
use local_crea\local\access\grant;
use local_crea\local\access\rule_exception;
use local_crea\local\project\project_guard;
use local_crea\tests\fixture;

/**
 * Fixed versions, current version and concurrency (RF-X-002, HU-X-002, RN-010, RN-023, RN-027).
 *
 * Criterios: PA-X-002A, PA-X-002B.
 *
 * @package    local_crea
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_crea\local\evidence\snapshot
 */
#[\PHPUnit\Framework\Attributes\CoversClass(snapshot::class)]
final class snapshot_test extends \advanced_testcase {
    /** @var fixture */
    private fixture $f;

    /** @var int Fictitious module id (modules arrive in S11). */
    private const MODULE = 101;

    /**
     * Build the fictitious cast; VIR-024 is in development.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->preventResetByRollback();
        $this->f = new fixture($this->getDataGenerator());
    }

    /**
     * Fictitious content of module 1 of VIR-024.
     *
     * @param string $title
     * @return array
     */
    private function module(string $title = 'Módulo 1 · Fundamentos (ficticio)'): array {
        return [
            'title' => $title,
            'typology' => 'foundation',
            'hours' => 1200,
            'activities' => [
                ['uuid' => '6f1c3a52-0000-4000-8000-000000000001', 'moment' => 'explore', 'title' => 'Lectura guiada'],
                ['uuid' => '6f1c3a52-0000-4000-8000-000000000002', 'moment' => 'share', 'title' => 'Foro de casos'],
            ],
            'curricularversion' => 1,
            'templateversion' => 1,
        ];
    }

    /**
     * Laura presents the module with the revision she had open.
     *
     * @param int $revision
     * @param array $content
     * @param string $changeclass
     * @return \stdClass Version row.
     */
    private function present(int $revision, array $content, string $changeclass = 'initial'): \stdClass {
        $this->setUser($this->f->users['di']);
        return project_guard::write(
            'present',
            (int)$this->f->project->id,
            $revision,
            fn($project, grant $grant) => snapshot::present($grant, 'module', self::MODULE, $content, $changeclass)
        );
    }

    /**
     * Carlos gives his conformity to the version he had open. Conformity itself arrives in S15; this
     * is the guard every validation will run before writing its act.
     *
     * @param int $revision
     * @param int $versionid
     * @return int Act id.
     */
    private function conform(int $revision, int $versionid): int {
        $this->setUser($this->f->users['expert']);
        return project_guard::write(
            'validate_discipline',
            (int)$this->f->project->id,
            $revision,
            function ($project, grant $grant) use ($versionid) {
                $version = snapshot::require_current($grant, $versionid);
                return act_log::record($grant->act_fields() + ['objecttype' => 'version', 'objectid' => (int)$version->id,
                    'objectversion' => (int)$version->version, 'action' => 'conform',
                    'payload' => ['sha256' => $version->sha256]]);
            }
        );
    }

    /**
     * Counts of versions, acts and files.
     *
     * @return int[]
     */
    private function counts(): array {
        global $DB;
        return [$DB->count_records('local_crea_version'), $DB->count_records('local_crea_act'),
            $DB->count_records('local_crea_file')];
    }

    /**
     * Presenting fixes the content: canonical JSON, SHA-256, act «present» and snapshot file cited by it.
     *
     * Criterios: PA-X-002A.
     *
     * @covers \local_crea\local\evidence\snapshot::present
     */
    public function test_present_fixes_version(): void {
        global $DB;

        $version = $this->present(0, $this->module());
        $this->assertSame(1, (int)$version->version);
        $this->assertSame(canonical_json::encode($this->module()), $version->snapshot);
        $this->assertSame(hash('sha256', $version->snapshot), $version->sha256);
        $this->assertSame((int)$this->f->users['di']->id, (int)$version->presentedby);
        $this->assertTrue(snapshot::verify($version));
        $this->assertEquals($this->module(), snapshot::content($version));

        $act = $DB->get_record('local_crea_act', ['id' => $version->actid], '*', MUST_EXIST);
        $this->assertSame('present', $act->action);
        $this->assertSame('di', $act->func);
        $this->assertSame((int)$this->f->assignments['di']->id, (int)$act->assignmentid);
        $this->assertSame(1, (int)$act->objectversion);
        $this->assertTrue(act_log::verify($act));
        $this->assertSame($version->sha256, json_decode($act->payload)->sha256);

        $file = $DB->get_record('local_crea_file', ['objecttype' => 'version', 'objectid' => $version->id], '*', MUST_EXIST);
        $this->assertSame('cited', $file->status);
        $this->assertSame((int)$act->id, (int)$file->citedbyact);
        $this->assertSame('snapshot', $file->filearea);
        $this->assertTrue(file_store::intact($file));
        $this->assertSame(1, (int)$this->f->project()->revision);
    }

    /**
     * Laura presents v2 while Carlos still has v1 open: his conformity is rejected, first by the
     * project revision and, after reloading the project, by the superseded version. v2 is kept and
     * there is no false current approval.
     *
     * Criterios: PA-X-002A.
     *
     * @covers \local_crea\local\evidence\snapshot::require_current
     */
    public function test_conformity_on_superseded_version_is_rejected(): void {
        global $DB;

        $v1 = $this->present(0, $this->module());
        // Carlos opens revision 1 and v1. Laura presents v2 (didactic change).
        $v2 = $this->present(1, $this->module('Módulo 1 · Fundamentos y casos (ficticio)'), 'didactic');
        $this->assertSame(2, (int)$v2->version);
        $before = $this->counts();

        try {
            $this->conform(1, (int)$v1->id);
            $this->fail('A conformity with a stale revision must be rejected');
        } catch (rule_exception $e) {
            $this->assertSame('stale', $e->rule);
        }
        // Carlos reloads the project but keeps the old version in his form.
        try {
            $this->conform(2, (int)$v1->id);
            $this->fail('A conformity on a superseded version must be rejected');
        } catch (rule_exception $e) {
            $this->assertSame('stale', $e->rule);
        }
        $this->assertSame($before, $this->counts(), 'Rejected conformities leave no trace');
        $this->assertFalse($DB->record_exists('local_crea_act', ['action' => 'conform']));

        // Both versions are kept unchanged; v2 is the current one and can be validated.
        $this->assertTrue(snapshot::verify($DB->get_record('local_crea_version', ['id' => $v1->id])));
        $this->assertTrue(snapshot::verify($DB->get_record('local_crea_version', ['id' => $v2->id])));
        $this->assertSame((int)$v2->id, (int)snapshot::current('module', self::MODULE)->id);
        $actid = $this->conform(2, (int)$v2->id);
        $this->assertSame(2, (int)$DB->get_field('local_crea_act', 'objectversion', ['id' => $actid]));
    }

    /**
     * A double click on «Presentar» does not create two versions, and a retry with the same content
     * is not a new act.
     *
     * Criterios: PA-X-002B.
     *
     * @covers \local_crea\local\evidence\snapshot::present
     */
    public function test_double_click_and_retry_do_not_duplicate(): void {
        $this->present(0, $this->module());
        $after = $this->counts();

        // Second click with the same revision.
        try {
            $this->present(0, $this->module());
            $this->fail('The second click must be rejected');
        } catch (rule_exception $e) {
            $this->assertSame('stale', $e->rule);
        }
        // Retry after reloading: same content, same version.
        try {
            $this->present(1, $this->module());
            $this->fail('Identical content is not a new version');
        } catch (rule_exception $e) {
            $this->assertSame('unchanged', $e->rule);
        }
        $this->assertSame($after, $this->counts());
        $this->assertSame(1, (int)$this->f->project()->revision);
    }

    /**
     * An interruption after the act and the version were written rolls everything back: no orphan
     * version, act or file; the retry presents v1 once (RF-X-003 applied to versions).
     *
     * Criterios: PA-X-003A.
     *
     * @covers \local_crea\local\evidence\snapshot::present
     */
    public function test_interrupted_presentation_leaves_nothing(): void {
        $before = $this->counts();
        $this->setUser($this->f->users['di']);
        try {
            project_guard::write('present', (int)$this->f->project->id, 0, function ($project, grant $grant) {
                snapshot::present($grant, 'module', self::MODULE, $this->module());
                throw new \moodle_exception('error');
            });
            $this->fail('The interruption must propagate');
        } catch (\moodle_exception $e) {
            $this->assertNotInstanceOf(rule_exception::class, $e);
        }
        $this->assertSame($before, $this->counts());
        $this->assertSame(0, (int)$this->f->project()->revision);

        $version = $this->present(0, $this->module());
        $this->assertSame(1, (int)$version->version);
        $this->assertTrue(snapshot::verify($version));
    }

    /**
     * Only the assigned DI presents; a version of another project is reported as missing; a tampered
     * snapshot no longer verifies.
     *
     * Criterios: PA-X-002A.
     *
     * @covers \local_crea\local\evidence\snapshot::verify
     */
    public function test_authority_scope_and_tampering(): void {
        global $DB;

        $this->setUser($this->f->users['expert']);
        try {
            project_guard::write('present', (int)$this->f->project->id, 0, fn($p, $g) => null);
            $this->fail('Only the DI presents');
        } catch (access_denied $e) {
            $this->assertSame(0, $DB->count_records('local_crea_version'));
        }

        $version = $this->present(0, $this->module());
        // A grant on another project does not see this version.
        $other = new grant(
            'validate_discipline',
            'expert',
            (int)$this->f->users['expert']->id,
            (int)$this->f->scopeb->id,
            (int)$this->f->otherproject->id,
            null,
            null
        );
        $tampered = clone $version;
        $tampered->snapshot = str_replace('Fundamentos', 'Fundamentos alterados', $tampered->snapshot);
        $this->assertFalse(snapshot::verify($tampered));
        $this->expectException(access_denied::class);
        snapshot::require_current($other, (int)$version->id);
    }

    /**
     * Presenting outside project_guard or with another action is a programming error.
     *
     * @covers \local_crea\local\evidence\snapshot::present
     */
    public function test_present_requires_guard(): void {
        global $DB;

        // A grant kept from an earlier guarded write does not present inside an ordinary transaction.
        $this->setUser($this->f->users['di']);
        $kept = project_guard::write('present', (int)$this->f->project->id, 0, fn($p, grant $g) => $g);
        $transaction = $DB->start_delegated_transaction();
        try {
            snapshot::present($kept, 'module', self::MODULE, $this->module());
            $this->fail('A kept grant is not a guarded write');
        } catch (\coding_exception $e) {
            $this->assertSame(0, $DB->count_records('local_crea_version'));
        }
        $transaction->allow_commit();

        $grant = new grant(
            'present',
            'di',
            (int)$this->f->users['di']->id,
            (int)$this->f->scopea->id,
            (int)$this->f->project->id,
            (int)$this->f->assignments['di']->id,
            null
        );
        $this->expectException(\coding_exception::class);
        snapshot::present($grant, 'module', self::MODULE, $this->module());
    }
}

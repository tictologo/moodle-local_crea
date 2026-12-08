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
use local_crea\local\access\rule_exception;
use local_crea\local\assignment\assignment_service;
use local_crea\local\project\project_guard;
use local_crea\tests\fixture;

/**
 * Files with purpose, fingerprint and citation; recovery and conservation (RF-X-003, RF-X-009,
 * HU-X-003, HU-X-009, RN-007, RN-010, RN-018, RN-019, RN-023).
 *
 * Criterios: PA-X-003A, PA-X-003B, PA-X-009A, PA-X-009B.
 *
 * @package    local_crea
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_crea\local\evidence\file_store
 */
#[\PHPUnit\Framework\Attributes\CoversClass(file_store::class)]
final class file_store_test extends \advanced_testcase {
    /** @var fixture */
    private fixture $f;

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
     * Run a write on VIR-024 as a person of the cast, with the current revision.
     *
     * @param string $who Key of the cast.
     * @param string $action
     * @param callable $write function(grant $grant): mixed
     * @return mixed
     */
    private function write(string $who, string $action, callable $write) {
        $this->setUser($this->f->users[$who]);
        return project_guard::write(
            $action,
            (int)$this->f->project->id,
            (int)$this->f->project()->revision,
            fn($project, grant $grant) => $write($grant)
        );
    }

    /**
     * Laura stores a fictitious evidence draft.
     *
     * @param string $name
     * @param string $content
     * @param array $expected
     * @return \stdClass
     */
    private function draft(string $name, string $content, array $expected = []): \stdClass {
        return $this->write('di', 'edit_design', fn(grant $g) => file_store::store_draft(
            $g,
            'module',
            101,
            1,
            'evidence',
            $name,
            $content,
            $expected
        ));
    }

    /**
     * Laura cites drafts from a formal act.
     *
     * @param int[] $fileids
     * @return int Act id.
     */
    private function cite(array $fileids): int {
        return $this->write('di', 'present', function (grant $g) use ($fileids) {
            $actid = act_log::record($g->act_fields() + ['objecttype' => 'module', 'objectid' => 101,
                'objectversion' => 1, 'action' => 'present']);
            file_store::cite($g, $actid, $fileids);
            return $actid;
        });
    }

    /**
     * Change the bytes of a stored file behind CREA's back (disk corruption or manual tampering).
     *
     * @param \stdClass $row
     */
    private function alter(\stdClass $row): void {
        $file = file_store::stored_file($row);
        $record = ['contextid' => $file->get_contextid(), 'component' => 'local_crea', 'filearea' => $row->filearea,
            'itemid' => (int)$row->id, 'filepath' => '/', 'filename' => $row->filename];
        $file->delete();
        get_file_storage()->create_file_from_string($record, 'contenido alterado (ficticio)');
    }

    /**
     * Counts of files, acts and stored files of CREA.
     *
     * @return int[]
     */
    private function counts(): array {
        global $DB;
        return [$DB->count_records('local_crea_file'), $DB->count_records('local_crea_act'),
            $DB->count_records_select('files', "component = 'local_crea' AND filename <> '.'")];
    }

    /**
     * A load of three evidences interrupted after two: the retry completes only the missing one and
     * keeps the two valid copies; an interruption inside a write leaves nothing behind.
     *
     * Criterios: PA-X-003A.
     *
     * @covers \local_crea\local\evidence\file_store::store_draft
     */
    public function test_retry_completes_only_missing(): void {
        $a = $this->draft('acta-a.pdf', '%PDF-1.4 acta A (ficticia)');
        $b = $this->draft('acta-b.pdf', '%PDF-1.4 acta B (ficticia)');
        $before = $this->counts();

        // The process dies in the middle of the third upload: nothing of it remains.
        try {
            $this->write('di', 'edit_design', function (grant $g) {
                file_store::store_draft($g, 'module', 101, 1, 'evidence', 'acta-c.pdf', '%PDF-1.4 acta C (ficticia)');
                throw new \moodle_exception('error');
            });
            $this->fail('The interruption must propagate');
        } catch (\moodle_exception $e) {
            $this->assertNotInstanceOf(rule_exception::class, $e);
        }
        $this->assertSame($before, $this->counts());

        // The retry sends the whole load again: A and B are recognised, only C is stored.
        $retry = array_map(fn($pair) => $this->draft($pair[0], $pair[1]), [
            ['acta-a.pdf', '%PDF-1.4 acta A (ficticia)'],
            ['acta-b.pdf', '%PDF-1.4 acta B (ficticia)'],
            ['acta-c.pdf', '%PDF-1.4 acta C (ficticia)'],
        ]);
        $this->assertSame((int)$a->id, (int)$retry[0]->id);
        $this->assertSame((int)$b->id, (int)$retry[1]->id);
        $this->assertSame($before[0] + 1, $this->counts()[0]);
        // The same bytes under another name are another file, not a silent rename.
        $renamed = $this->draft('acta-a-copia.pdf', '%PDF-1.4 acta A (ficticia)');
        $this->assertNotSame((int)$a->id, (int)$renamed->id);
        foreach ($retry as $row) {
            $this->assertSame('draft', $row->status);
            $this->assertTrue(file_store::intact($row));
            $this->assertSame((int)$this->f->users['di']->id, (int)$row->userid);
        }
    }

    /**
     * An incomplete upload is never recorded as complete, and a formal act cannot cite an incomplete,
     * altered or withdrawn file: all or nothing.
     *
     * Criterios: PA-X-003B.
     *
     * @covers \local_crea\local\evidence\file_store::cite
     */
    public function test_incomplete_is_never_complete(): void {
        global $DB;

        $content = '%PDF-1.4 guía completa (ficticia)';
        $before = $this->counts();
        foreach ([['filesize' => strlen($content) + 100], ['sha256' => hash('sha256', $content . 'resto')]] as $expected) {
            try {
                $this->draft('guia.pdf', substr($content, 0, 10), $expected);
                $this->fail('An incomplete upload must be rejected');
            } catch (rule_exception $e) {
                $this->assertSame('incomplete', $e->rule);
            }
        }
        $this->assertSame($before, $this->counts());

        $good = $this->draft('guia.pdf', $content, ['filesize' => strlen($content), 'sha256' => hash('sha256', $content)]);
        $bad = $this->draft('anexo.pdf', '%PDF-1.4 anexo (ficticio)');
        $this->alter($bad);
        $acts = $DB->count_records('local_crea_act');
        try {
            $this->cite([(int)$good->id, (int)$bad->id]);
            $this->fail('An altered file cannot be cited');
        } catch (rule_exception $e) {
            $this->assertSame('incomplete', $e->rule);
        }
        $this->assertSame($acts, $DB->count_records('local_crea_act'), 'No act of complete presentation');
        $this->assertSame('draft', $DB->get_field('local_crea_file', 'status', ['id' => $good->id]));

        $other = $this->draft('otro.pdf', '%PDF-1.4 otro (ficticio)');
        $this->write('di', 'edit_design', fn(grant $g) => file_store::withdraw($g, (int)$other->id, 'No se usará.'));
        try {
            $this->cite([(int)$good->id, (int)$other->id]);
            $this->fail('A withdrawn file cannot be cited');
        } catch (rule_exception $e) {
            $this->assertSame('withdrawn', $e->rule);
        }

        // A draft of another object cannot be cited by an act on module 101.
        $foreign = $this->write('di', 'edit_design', fn(grant $g) => file_store::store_draft(
            $g,
            'module',
            202,
            1,
            'evidence',
            'ajeno.pdf',
            '%PDF-1.4 ajeno (ficticio)'
        ));
        try {
            $this->write('di', 'present', fn(grant $g) => file_store::cite($g, 1, [(int)$foreign->id], ['module', 101, 1]));
            $this->fail('A file of another object cannot be cited');
        } catch (rule_exception $e) {
            $this->assertSame('otherobject', $e->rule);
        }

        $actid = $this->cite([(int)$good->id, (int)$good->id]);
        $this->assertSame('cited', $DB->get_field('local_crea_file', 'status', ['id' => $good->id]));
        $this->assertSame($actid, (int)$DB->get_field('local_crea_file', 'citedbyact', ['id' => $good->id]));

        // A file already cited is checked again before another act cites it (Codex S1–S3 #5).
        $fresh = $this->draft('nuevo.pdf', '%PDF-1.4 nuevo (ficticio)');
        $this->alter($DB->get_record('local_crea_file', ['id' => $good->id]));
        $acts = $DB->count_records('local_crea_act');
        try {
            $this->cite([(int)$fresh->id, (int)$good->id]);
            $this->fail('An altered cited file cannot be cited again');
        } catch (rule_exception $e) {
            $this->assertSame('incomplete', $e->rule);
        }
        file_store::stored_file($DB->get_record('local_crea_file', ['id' => $good->id]))->delete();
        try {
            $this->cite([(int)$fresh->id, (int)$good->id]);
            $this->fail('A missing cited file cannot be cited again');
        } catch (rule_exception $e) {
            $this->assertSame('incomplete', $e->rule);
        }
        $this->assertSame($acts, $DB->count_records('local_crea_act'));
        $this->assertSame('draft', $DB->get_field('local_crea_file', 'status', ['id' => $fresh->id]));
    }

    /**
     * Approved file, unused draft and wrong evidence: the draft is withdrawn (bytes kept), the cited
     * files cannot be withdrawn, and the wrong evidence is corrected with a new file, a reason and
     * before/after, while the previous act and file stay readable and unchanged.
     *
     * Criterios: PA-X-009A.
     *
     * @covers \local_crea\local\evidence\file_store::withdraw
     * @covers \local_crea\local\evidence\file_store::correct
     */
    public function test_withdraw_draft_and_correct_cited(): void {
        global $DB;

        $approved = $this->draft('aprobado.pdf', '%PDF-1.4 aprobado (ficticio)');
        $wrong = $this->draft('evidencia.pdf', '%PDF-1.4 evidencia con error (ficticia)');
        $citing = $this->cite([(int)$approved->id, (int)$wrong->id]);
        $unused = $this->draft('borrador.pdf', '%PDF-1.4 borrador (ficticio)');

        // Cited files are never withdrawn.
        try {
            $this->write('di', 'edit_design', fn(grant $g) => file_store::withdraw($g, (int)$approved->id, 'Error.'));
            $this->fail('A cited file cannot be withdrawn');
        } catch (rule_exception $e) {
            $this->assertSame('cited', $e->rule);
        }
        // Only the author withdraws a draft.
        try {
            $this->write('supervisor', 'verify_observation', fn(grant $g) => file_store::withdraw($g, (int)$unused->id));
            $this->fail('Only the author withdraws');
        } catch (rule_exception $e) {
            $this->assertSame('notauthor', $e->rule);
        }
        $withdrawact = $this->write('di', 'edit_design', fn(grant $g) => file_store::withdraw($g, (int)$unused->id, 'No se usó.'));
        $unused = $DB->get_record('local_crea_file', ['id' => $unused->id]);
        $this->assertSame('withdrawn', $unused->status);
        $this->assertTrue(file_store::intact($unused), 'Withdrawing keeps the bytes (RN-019)');
        $this->assertSame('withdraw', $DB->get_field('local_crea_act', 'action', ['id' => $withdrawact]));

        // Correction: reason required, then a new cited file that replaces the wrong one.
        try {
            $this->write('di', 'edit_design', fn(grant $g) => file_store::correct($g, (int)$wrong->id, 'e.pdf', 'x', ' '));
            $this->fail('A correction needs a reason');
        } catch (rule_exception $e) {
            $this->assertSame('reasonrequired', $e->rule);
        }
        try {
            $this->write('di', 'edit_design', fn(grant $g) => file_store::correct($g, (int)$unused->id, 'e.pdf', 'x', 'Motivo.'));
            $this->fail('Only cited files are corrected');
        } catch (rule_exception $e) {
            $this->assertSame('notcited', $e->rule);
        }
        $fixed = $this->write('di', 'edit_design', fn(grant $g) => file_store::correct(
            $g,
            (int)$wrong->id,
            'evidencia-corregida.pdf',
            '%PDF-1.4 evidencia corregida (ficticia)',
            'Se citó la página equivocada del acta (ficticio).'
        ));
        $this->assertSame((int)$wrong->id, (int)$fixed->replacesid);
        $this->assertSame('cited', $fixed->status);
        $correction = $DB->get_record('local_crea_act', ['id' => $fixed->citedbyact], '*', MUST_EXIST);
        $this->assertSame('correct', $correction->action);
        $this->assertSame('Se citó la página equivocada del acta (ficticio).', $correction->reason);
        $payload = json_decode($correction->payload);
        $this->assertSame($wrong->sha256, $payload->before->sha256);
        $this->assertSame($fixed->sha256, $payload->after->sha256);

        // Retrying the same correction after reloading returns it: no second act or file (Codex S1–S3 #6).
        $files = $DB->count_records('local_crea_file');
        $acts = $DB->count_records('local_crea_act');
        $again = $this->write('di', 'edit_design', fn(grant $g) => file_store::correct(
            $g,
            (int)$wrong->id,
            'evidencia-corregida.pdf',
            '%PDF-1.4 evidencia corregida (ficticia)',
            'Se citó la página equivocada del acta (ficticio).'
        ));
        $this->assertSame((int)$fixed->id, (int)$again->id);
        $this->assertSame($files, $DB->count_records('local_crea_file'));
        $this->assertSame($acts, $DB->count_records('local_crea_act'));
        // A different correction is a new one.
        $other = $this->write('di', 'edit_design', fn(grant $g) => file_store::correct(
            $g,
            (int)$wrong->id,
            'evidencia-corregida-2.pdf',
            '%PDF-1.4 segunda corrección (ficticia)',
            'Faltaba el anexo (ficticio).'
        ));
        $this->assertNotSame((int)$fixed->id, (int)$other->id);

        // The previous act and file stay as they were.
        $wrongnow = $DB->get_record('local_crea_file', ['id' => $wrong->id]);
        $this->assertSame('cited', $wrongnow->status);
        $this->assertSame($citing, (int)$wrongnow->citedbyact);
        $this->assertTrue(file_store::intact($wrongnow));
        $this->assertTrue(act_log::verify($DB->get_record('local_crea_act', ['id' => $citing])));
    }

    /**
     * There is no purge by age and reassigning the DI does not change any historical author.
     *
     * Criterios: PA-X-009B.
     *
     * @covers \local_crea\local\evidence\file_store
     */
    public function test_no_purge_and_authorship_is_kept(): void {
        global $DB;

        $file = $this->draft('acta.pdf', '%PDF-1.4 acta (ficticia)');
        $actid = $this->cite([(int)$file->id]);
        $laura = (int)$this->f->users['di']->id;

        // Marta reassigns the DI function to a new person.
        $nueva = $this->getDataGenerator()->create_user(['firstname' => 'Paula', 'lastname' => 'Gómez (ficticia)']);
        $this->getDataGenerator()->get_plugin_generator('local_crea')->create_enablement([
            'scopeid' => $this->f->scopea->id, 'userid' => $nueva->id, 'func' => 'di']);
        $this->setUser($this->f->users['leader']);
        assignment_service::assign(
            (int)$this->f->project->id,
            (int)$nueva->id,
            'di',
            (int)$this->f->project()->revision,
            'Cambio de DI (ficticio).'
        );
        $this->assertSame($laura, (int)$DB->get_field('local_crea_file', 'userid', ['id' => $file->id]));
        $this->assertSame($laura, (int)$DB->get_field('local_crea_act', 'userid', ['id' => $actid]));

        // No scheduled task of CREA deletes anything, and the store has no delete or purge operation.
        // Since S4 a scheduled task brings admissions from Syllabus; since S19 another sends reminders (it only writes
        // the log of the notices it sends).
        $tasks = array_map(fn($t) => get_class($t), \core\task\manager::load_default_scheduled_tasks_for_component('local_crea'));
        sort($tasks);
        $this->assertSame([\local_crea\task\send_reminders::class, \local_crea\task\sync_admissions::class], $tasks);
        $methods = array_map(fn($m) => $m->getName(), (new \ReflectionClass(file_store::class))->getMethods(
            \ReflectionMethod::IS_PUBLIC
        ));
        foreach ($methods as $method) {
            $this->assertDoesNotMatchRegularExpression('/delete|purge|clean|expire/i', $method);
        }
        // Years later the cited file is still there and intact.
        $this->assertTrue(file_store::intact($DB->get_record('local_crea_file', ['id' => $file->id])));
    }

    /**
     * Types and sizes by purpose, never executables; writes only inside project_guard.
     *
     * Criterios: PA-X-003B.
     *
     * @covers \local_crea\local\evidence\file_store::limit
     */
    public function test_types_limits_and_guard(): void {
        foreach (['virus.exe', 'script.php', 'pagina.html'] as $name) {
            try {
                $this->draft($name, 'contenido (ficticio)');
                $this->fail("$name must be rejected");
            } catch (rule_exception $e) {
                $this->assertSame('filetype', $e->rule);
            }
        }
        try {
            $this->write('di', 'edit_design', fn(grant $g) => file_store::store_draft(
                $g,
                'curricular',
                1,
                1,
                'curricular_pdf',
                'programa.docx',
                'contenido (ficticio)'
            ));
            $this->fail('A curricular PDF must be a PDF');
        } catch (rule_exception $e) {
            $this->assertSame('filetype', $e->rule);
        }

        $this->assertSame(0, file_store::limit('snapshot'));
        $this->assertGreaterThan(0, file_store::limit('evidence'));
        $this->assertLessThanOrEqual(52428800, file_store::limit('evidence'));
        set_config('maxbytes_evidence', 10, 'local_crea');
        $this->assertSame(10, file_store::limit('evidence'));
        try {
            $this->draft('grande.pdf', '%PDF-1.4 más de diez bytes');
            $this->fail('Over the effective limit');
        } catch (rule_exception $e) {
            $this->assertSame('filesize', $e->rule);
        }

        // A legitimate grant kept from an earlier guarded write is useless in an ordinary transaction,
        // and «consult» never writes (Codex S1–S3 #4).
        global $DB;
        $kept = $this->write('di', 'edit_design', fn(grant $g) => $g);
        $files = $DB->count_records('local_crea_file');
        $transaction = $DB->start_delegated_transaction();
        try {
            file_store::store_draft($kept, 'module', 101, 1, 'evidence', 'fuera.pdf', '%PDF-1.4 fuera');
            $this->fail('A kept grant is not a guarded write');
        } catch (\coding_exception $e) {
            $this->assertSame($files, $DB->count_records('local_crea_file'));
        }
        $transaction->allow_commit();
        try {
            $this->write('expert', 'consult', fn(grant $g) => file_store::store_draft(
                $g,
                'module',
                101,
                1,
                'evidence',
                'consulta.pdf',
                '%PDF-1.4 consulta'
            ));
            $this->fail('consult does not write');
        } catch (\coding_exception $e) {
            $this->assertSame($files, $DB->count_records('local_crea_file'));
        }

        $grant = new grant(
            'edit_design',
            'di',
            (int)$this->f->users['di']->id,
            (int)$this->f->scopea->id,
            (int)$this->f->project->id,
            null,
            null
        );
        $this->expectException(\coding_exception::class);
        file_store::store_draft($grant, 'module', 101, 1, 'evidence', 'a.pdf', 'x');
    }
}

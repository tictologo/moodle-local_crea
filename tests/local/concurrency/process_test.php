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

namespace local_crea\local\concurrency;

use local_crea\local\access\rule_exception;
use local_crea\local\design\module_service;
use local_crea\local\project\project_guard;
use local_crea\local\structure\structure_service;
use local_crea\tests\design_fixture;

/**
 * What Codex left for S21 in S16–S18 (S18-16): two real PHP processes against the lock of Moodle, and a failure in
 * the middle of a write with a complete rollback. The write under test is the application of an authorised change of
 * structure, the widest write of the MVP (fixed copy of the previous structure, modules, acts, remapped observations,
 * decision, inbox and revision). Every datum is fictitious (D7).
 *
 * The second process connects to the PHPUnit site with its own connection, so the lock is the one of the database
 * (advisory lock in PostgreSQL, GET_LOCK in MariaDB), not a lock of this process.
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_crea\local\project\project_guard
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\local_crea\local\project\project_guard::class)]
final class process_test extends \advanced_testcase {
    /** @var design_fixture */
    private design_fixture $f;

    /** @var \stdClass Authorised change of structure: modules 2 and 3 exchange places. */
    private \stdClass $request;

    /** @var resource|null Second process. */
    private $process = null;

    /** @var string Marker the second process writes once it holds the lock. */
    private string $marker = '';

    /** @var array Pipes of the second process. */
    private array $pipes = [];

    /**
     * Load the fixture.
     */
    public static function setUpBeforeClass(): void {
        global $CFG;
        parent::setUpBeforeClass();
        require_once($CFG->dirroot . '/local/crea/tests/classes/design_fixture.php');
    }

    /**
     * VIR-024 (ficticio) in development with three modules and an authorised change of structure. The data are
     * committed (no rollback) so that the second process sees them.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->preventResetByRollback();
        $this->f = new design_fixture($this->getDataGenerator());
        $this->f->start();
        $id = (int)$this->f->project->id;
        $rows = [];
        foreach (module_service::modules($id) as $i => $module) {
            // Module 3 also changes its name, so the middle of the write can be told apart.
            $rows[] = ['origin' => $module->uuid, 'title' => $i === 2 ? 'Diseño de la intervención (renombrado, ficticio)'
                : $module->title, 'hours' => (int)$module->hours, 'position' => [1, 3, 2][$i], 'retire' => false];
        }
        $this->setUser($this->f->users['di']);
        $request = structure_service::propose($id, $this->rev(), $rows, 'Motivo ficticio.', 'Inventario.', 'Impacto.');
        $this->setUser($this->f->users['supervisor']);
        $this->request = structure_service::decide($id, $this->rev(), (int)$request->id, true, 'Autorizada (ficticia).');
        $this->setUser($this->f->users['di']);
        $this->marker = make_request_directory() . '/marker';
    }

    /**
     * Never leave the second process running.
     */
    protected function tearDown(): void {
        if (is_resource($this->process)) {
            proc_terminate($this->process);
            proc_close($this->process);
        }
        $this->process = null;
        parent::tearDown();
    }

    /**
     * Current revision of VIR-024.
     *
     * @return int
     */
    private function rev(): int {
        return (int)$this->f->project()->revision;
    }

    /**
     * Start the second process and, except in apply mode, wait until it holds the lock of VIR-024.
     *
     * @param string $mode write, hold or apply.
     * @param int $seconds How long it keeps the lock.
     * @param int $revision Revision it writes on (write).
     */
    private function second(string $mode, int $seconds, int $revision = 0): void {
        global $CFG;
        $loader = new \ReflectionClass(\Composer\Autoload\ClassLoader::class);
        $args = [
            'autoload' => dirname($loader->getFileName(), 2) . '/autoload.php',
            'bootstrap' => $CFG->dirroot . '/lib/phpunit/bootstrap.php',
            'mode' => $mode,
            'action' => 'apply_structure',
            'projectid' => (int)$this->f->project->id,
            'userid' => (int)$this->f->users['di']->id,
            'revision' => $revision,
            'marker' => $this->marker,
            'seconds' => $seconds,
            'requestid' => (int)$this->request->id,
        ];
        $command = [PHP_BINARY, $CFG->dirroot . '/local/crea/tests/fixtures/concurrency/second_process.php', json_encode($args)];
        $this->process = proc_open($command, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
        $this->assertIsResource($this->process);
        $this->pipes = $pipes;
        if ($mode === 'apply') {
            return;
        }
        $until = microtime(true) + 60;
        while (!file_exists($this->marker)) {
            $status = proc_get_status($this->process);
            if (!$status['running'] || microtime(true) > $until) {
                proc_terminate($this->process);
                $this->fail('The second process never held the lock: ' . implode(' ', $this->finish()));
            }
            usleep(50000);
        }
    }

    /**
     * Wait for the second process and return its output and exit code.
     *
     * @return array [int exit code, string output]
     */
    private function finish(): array {
        $out = stream_get_contents($this->pipes[1]) . stream_get_contents($this->pipes[2]);
        $code = proc_close($this->process);
        $this->process = null;
        return [$code, $out];
    }

    /**
     * Rows of every table of the plugin and the stored files, to prove that nothing was written.
     *
     * @return array
     */
    private function everything(): array {
        global $DB;
        $state = [];
        foreach ($DB->get_tables(false) as $table) {
            if (strpos($table, 'local_crea_') === 0) {
                $state[$table] = $DB->get_records($table, null, 'id');
            }
        }
        $state['files'] = $DB->get_records('files', ['component' => 'local_crea'], 'id', 'id, contenthash');
        return $state;
    }

    /**
     * A second request writes on the project from the same revision and holds the lock for 3 s: this process really
     * waits for the lock of the database, then finds a newer revision and writes nothing; with the new revision the DI
     * applies the change once.
     *
     * Criterios: PA-X-002B, PA-C03-009A.
     *
     * @covers \local_crea\local\project\project_guard::write
     * @covers \local_crea\local\structure\structure_service::apply
     */
    public function test_lock_waits_then_stale(): void {
        global $DB;
        $id = (int)$this->f->project->id;
        $revision = $this->rev();
        $this->second('write', 3, $revision);
        $before = $this->everything();

        // This process asks for the same write while the other one holds the lock.
        $start = microtime(true);
        try {
            structure_service::apply($id, $revision, (int)$this->request->id, 'Constancia ficticia.');
            $this->fail('The second write must be refused');
        } catch (rule_exception $e) {
            $this->assertSame('stale', $e->rule);
        }
        // It really waited for the other process: the lock is the one of the database, not of this process.
        $this->assertGreaterThan(1.0, microtime(true) - $start);
        [$code, $out] = $this->finish();
        $this->assertSame(0, $code, $out);
        $this->assertStringContainsString('written', $out);
        // The other process committed its write (revision + 1) and this one wrote nothing at all.
        $this->assertSame($revision + 1, $this->rev());
        $after = $this->everything();
        $before['local_crea_project'][$id]->revision = (string)($revision + 1);
        $before['local_crea_project'][$id]->usermodified = (string)$this->f->users['di']->id;
        unset($before['local_crea_project'][$id]->timemodified, $after['local_crea_project'][$id]->timemodified);
        $this->assertEquals($before, $after);

        // With the revision it has now, the DI applies the change once; a repetition finds it applied.
        $request = structure_service::apply($id, $this->rev(), (int)$this->request->id, 'Constancia ficticia.');
        $this->assertSame('applied', $request->status);
        $this->assertSame(1, $DB->count_records('local_crea_act', ['objecttype' => 'decision',
            'objectid' => $this->request->id, 'action' => 'apply']));
    }

    /**
     * Two processes apply the same authorised change at the same moment, each with the revision it had open: whatever
     * the order, exactly one applies it and the other is refused as stale, with one act of application.
     *
     * Criterios: PA-X-002B, PA-C03-009A.
     *
     * @covers \local_crea\local\project\project_guard::write
     * @covers \local_crea\local\structure\structure_service::apply
     */
    public function test_two_processes_apply_once(): void {
        global $DB;
        $id = (int)$this->f->project->id;
        $revision = $this->rev();
        $this->second('apply', 0, $revision);
        touch($this->marker);
        try {
            structure_service::apply($id, $revision, (int)$this->request->id, 'Constancia ficticia.');
            $mine = 'applied';
        } catch (rule_exception $e) {
            $mine = $e->rule;
        }
        [$code, $out] = $this->finish();
        $this->assertSame(0, $code, $out);
        $results = [$mine, trim($out)];
        sort($results);
        $this->assertSame(['applied', 'stale'], $results, $out);
        $this->assertSame('applied', $DB->get_field('local_crea_decision', 'status', ['id' => $this->request->id]));
        $this->assertSame(1, $DB->count_records('local_crea_act', ['objecttype' => 'decision',
            'objectid' => $this->request->id, 'action' => 'apply']));
        $this->assertSame($revision + 1, $this->rev());
        $this->assertCount(1, structure_service::history($id));
    }

    /**
     * The other process keeps the lock longer than the wait (10 s): this write is refused as busy and leaves nothing.
     * When the process holding the lock dies, the database releases it and the write goes through.
     *
     * Criterios: PA-X-002B, PA-X-003A.
     *
     * @covers \local_crea\local\project\project_guard::write
     */
    public function test_busy_and_dead_process(): void {
        $id = (int)$this->f->project->id;
        $this->second('hold', 120);
        $before = $this->everything();
        try {
            structure_service::apply($id, $this->rev(), (int)$this->request->id, 'Constancia ficticia.');
            $this->fail('The write must be refused while the lock is held');
        } catch (rule_exception $e) {
            $this->assertSame('busy', $e->rule);
        }
        $this->assertEquals($before, $this->everything());

        // The process dies without releasing the lock (a killed request): the database frees it with the connection.
        proc_terminate($this->process, 9);
        $this->finish();
        $request = structure_service::apply($id, $this->rev(), (int)$this->request->id, 'Constancia ficticia.');
        $this->assertSame('applied', $request->status);
    }

    /**
     * A failure of the database in the middle of the write (the new act of the application, or a module after others
     * were already changed) rolls everything back: no copy, no module, no act, no remapped observation, no pending
     * item, no revision. The lock is released, so the retry completes the write once.
     *
     * Criterios: PA-X-003A, PA-X-003B, PA-C03-009A.
     *
     * @covers \local_crea\local\project\project_guard::write
     * @covers \local_crea\local\structure\structure_service::apply
     */
    public function test_failure_mid_write_rolls_back(): void {
        global $DB;
        $id = (int)$this->f->project->id;
        $faults = [
            // After the copy, the modules, their acts and the decision: the act of the application fails.
            'local_crea_act' => "action <> 'apply'",
            // In the middle: module 3 is renamed after module 2 already moved and its act was recorded.
            'local_crea_module' => "title NOT LIKE '%renombrado%'",
        ];
        // Writes that must have happened, and then be rolled back, before each fault: the copy and its act, the
        // modules and their acts, the decision (act) or module 2 moved with its act (module).
        $minimum = ['local_crea_act' => 5, 'local_crea_module' => 3];
        foreach ($faults as $table => $check) {
            $before = $this->everything();
            $revision = $this->rev();
            $DB->execute("ALTER TABLE {{$table}} ADD CONSTRAINT crea_s21_fault CHECK ({$check})");
            $writes = $DB->perf_get_writes();
            try {
                structure_service::apply($id, $revision, (int)$this->request->id, 'Constancia ficticia.');
                $this->fail('The injected failure must stop the write on ' . $table);
            } catch (\dml_write_exception $e) {
                // It is the injected constraint, reached after other rows of the same write were already written.
                $this->assertStringContainsString('crea_s21_fault', $e->error, $table);
                $this->assertGreaterThan($minimum[$table], $DB->perf_get_writes() - $writes, $table);
            } finally {
                $DB->execute("ALTER TABLE {{$table}} DROP CONSTRAINT crea_s21_fault");
            }
            $this->assertFalse($DB->is_transaction_started());
            $this->assertEquals($before, $this->everything(), $table);
            $this->assertSame($revision, $this->rev());
        }

        // The retry, with nothing left behind, applies the change once and its copy is intact.
        $request = structure_service::apply($id, $this->rev(), (int)$this->request->id, 'Constancia ficticia.');
        $this->assertSame('applied', $request->status);
        $this->assertSame(1, $DB->count_records('local_crea_act', ['objecttype' => 'decision',
            'objectid' => $this->request->id, 'action' => 'apply']));
        $history = structure_service::history($id);
        $this->assertCount(1, $history);
        $this->assertTrue(\local_crea\local\evidence\snapshot::verify($history[0]['version']));
        $this->assertFalse(project_guard::in_service($id));
    }
}

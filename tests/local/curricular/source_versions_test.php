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

namespace local_crea\local\curricular;

use local_crea\form\curricular_adopt_form;
use local_crea\form\curricular_fix_form;
use local_crea\form\curricular_newdoc_form;
use local_crea\form\curricular_nomatch_form;
use local_crea\form\curricular_template_form;
use local_crea\form\curricular_update_form;
use local_crea\local\access\access_denied;
use local_crea\local\access\rule_exception;
use local_crea\local\decision\decision_service;
use local_crea\local\syllabus\gateway;
use local_crea\output\syllabus_view;
use local_crea\tests\fixture;
use local_crea\tests\gateway_fake;

/**
 * Later versions of the curricular source and of the template: correction, new document, new package
 * version, another template and «El paquete no corresponde» (RF-C02-003, RF-C02-005, S10).
 *
 * Criterios: PA-C02-003A, PA-C02-003B, PA-C02-005A, PA-C02-005B.
 *
 * @package    local_crea
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_crea\local\curricular\curricular_service
 * @covers     \local_crea\output\syllabus_view
 */
#[\PHPUnit\Framework\Attributes\CoversClass(curricular_service::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(syllabus_view::class)]
final class source_versions_test extends \advanced_testcase {
    /** @var fixture */
    private fixture $f;

    /** @var gateway_fake */
    private gateway_fake $gateway;

    /** @var \stdClass Published template version 1 (fictitious, D7). */
    private \stdClass $template;

    /**
     * Load the fixture and the double of Syllabus.
     */
    public static function setUpBeforeClass(): void {
        global $CFG;
        parent::setUpBeforeClass();
        require_once($CFG->dirroot . '/local/crea/tests/classes/fixture.php');
        require_once($CFG->dirroot . '/local/crea/tests/classes/gateway_fake.php');
    }

    /**
     * Fictitious cast, a published template and the double of Syllabus; services run their own transaction.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->preventResetByRollback();
        $this->f = new fixture($this->getDataGenerator());
        $this->template = $this->crea()->create_template(['version' => 1, 'status' => 'published']);
        $this->gateway = new gateway_fake();
        \core\di::set(gateway::class, $this->gateway);
    }

    /**
     * Generator of the plugin.
     *
     * @return \local_crea_generator
     */
    private function crea(): \local_crea_generator {
        return $this->getDataGenerator()->get_plugin_generator('local_crea');
    }

    /**
     * Current revision of VIR-024.
     *
     * @return int
     */
    private function revision(): int {
        return (int)$this->f->project()->revision;
    }

    /**
     * A PDF in the draft area of the current user.
     *
     * @param string $name
     * @return int Draft item id.
     */
    private function draft_pdf(string $name): int {
        global $USER;
        $draftitemid = file_get_unused_draft_itemid();
        get_file_storage()->create_file_from_string([
            'contextid' => \context_user::instance($USER->id)->id, 'component' => 'user', 'filearea' => 'draft',
            'itemid' => $draftitemid, 'filepath' => '/', 'filename' => $name,
        ], '%PDF-1.4 ' . $name);
        return $draftitemid;
    }

    /**
     * Acts of the project with a given action.
     *
     * @param string $action
     * @return \stdClass[]
     */
    private function acts(string $action): array {
        global $DB;
        return array_values($DB->get_records(
            'local_crea_act',
            ['projectid' => $this->f->project->id, 'action' => $action],
            'id ASC'
        ));
    }

    /**
     * A rule code, or 'ok'.
     *
     * @param callable $call
     * @return string
     */
    private function rule(callable $call): string {
        try {
            $call();
        } catch (rule_exception $e) {
            return $e->rule;
        }
        return 'ok';
    }

    /**
     * Objectives of the fictitious package, with the third one changed when asked.
     *
     * @param bool $changethird
     * @return array
     */
    private function package_objectives(bool $changethird): array {
        $objectives = [];
        $statements = [
            'Comprender los fundamentos conceptuales del aprendizaje (ficticio).',
            'Aplicar las teorías del aprendizaje a situaciones educativas (ficticio).',
            $changethird ? 'Diseñar y evaluar una intervención educativa fundamentada (ficticio).'
                : 'Diseñar una intervención educativa fundamentada (ficticio).',
        ];
        foreach ($statements as $i => $statement) {
            $objectives[] = ['logicalkey' => 'fict-obj-' . ($i + 1), 'objectivetype' => 'essential', 'statement' => $statement,
                'description' => null, 'cognitivelevel' => ['understand', 'apply', $changethird ? 'evaluate' : 'create'][$i],
                'sortorder' => $i + 1];
        }
        $objectives[] = ['logicalkey' => 'fict-obj-t1', 'objectivetype' => 'transversal',
            'statement' => 'Comunicar ideas con claridad y de forma ética (ficticio).', 'description' => null,
            'cognitivelevel' => null, 'sortorder' => 4];
        return $objectives;
    }

    /**
     * VIR-024 from Syllabus with version 1 of its package adopted by the DI.
     *
     * @return \stdClass Adopted version.
     */
    private function package_v1(): \stdClass {
        global $DB;
        $DB->update_record('local_crea_project', (object)['id' => $this->f->project->id, 'origin' => 'syllabus',
            'requestitemid' => 4501, 'requestcode' => 'SOL-FICT-4501', 'status' => 'programmed']);
        $this->gateway->fix_package(
            4501,
            ['objectives' => $this->package_objectives(false)],
            ['Lectura_ficticia.pdf' => '%PDF-1.4 lectura v1']
        );
        $this->setUser($this->f->users['di']);
        return curricular_service::adopt_package(
            (int)$this->f->project->id,
            $this->revision(),
            1,
            (int)$this->template->id,
            true
        );
    }

    /**
     * VIR-024 manual with its record adopted by the DI.
     *
     * @return \stdClass Adopted version.
     */
    private function manual_v1(): \stdClass {
        $this->setUser($this->f->users['di']);
        $fields = [];
        $values = [
            'code' => 'EDU-1101', 'program' => 'Licenciatura ficticia', 'hours' => '96', 'credits' => '2',
            'justification' => 'Justificación ficticia.', 'general' => 'Objetivo general ficticio.',
            'essentials' => "Objetivo esencial ficticio 1.\nObjetivo esencial ficticio 2.",
            'transversals' => '', 'modules' => "Módulo ficticio A · Tema 1\nMódulo ficticio B · Tema 2",
            'modulehours' => "40\n56", 'methodology' => 'Metodología ficticia.', 'evaluation' => 'Evaluación ficticia.',
            'bibliography' => 'Autor ficticio (2026).',
        ];
        foreach ($values as $key => $value) {
            $fields[$key] = ['value' => $value, 'absent' => $key === 'transversals'];
        }
        $projectid = (int)$this->f->project->id;
        curricular_service::save_draft($projectid, $this->revision(), ['docversion' => 'Acuerdo 09 de 2026 (ficticio)',
            'docdate' => make_timestamp(2026, 3, 10), 'fields' => $fields,
            'draftitemid' => $this->draft_pdf('Syllabus_ficticio_v1.pdf')]);
        return curricular_service::adopt_manual($projectid, $this->revision(), (int)$this->template->id, true);
    }

    /**
     * Version 2 of the package changes module 3: v1 and its files stay, only module 3 is affected and the
     * template is not touched.
     *
     * Criterios: PA-C02-003A.
     *
     * @covers \local_crea\local\curricular\curricular_service
     */
    public function test_package_new_version(): void {
        global $DB;
        $v1 = $this->package_v1();
        $projectid = (int)$this->f->project->id;
        $v1files = $DB->get_records('local_crea_file', ['objecttype' => 'curricular', 'objectid' => $v1->id]);
        $this->gateway->fix_package(
            4501,
            ['objectives' => $this->package_objectives(true)],
            ['Lectura_ficticia.pdf' => '%PDF-1.4 lectura v2']
        );

        $latest = curricular_service::latest_package($this->f->project(), (int)$this->f->users['di']->id);
        $compare = curricular_service::compare($v1, curricular_service::model(null, $latest));
        $this->assertSame(['fict-obj-3'], $compare['affected']);
        $this->assertSame([false, false, true], array_column($compare['modules'], 'changed'));

        $this->assertSame('reasonrequired', $this->rule(fn() => curricular_service::adopt_package(
            $projectid,
            $this->revision(),
            2,
            0,
            false,
            '  '
        )));
        $v2 = curricular_service::adopt_package(
            $projectid,
            $this->revision(),
            2,
            0,
            false,
            'El comité ajustó el módulo 3 (ficticio).'
        );
        $this->assertSame(2, (int)$v2->version);
        $this->assertSame(2, (int)$v2->packageversion);
        $this->assertSame('adopted', $v2->status);
        $note = json_decode($v2->scopenote, true);
        $this->assertSame(['fict-obj-3'], $note['affected']);
        $this->assertSame('package', $note['kind']);

        // Version 1, its copy and its files stay as they were.
        $old = $DB->get_record('local_crea_curricular', ['id' => $v1->id]);
        $this->assertSame('superseded', $old->status);
        $this->assertSame($v1->snapshot, $old->snapshot);
        $this->assertTrue(curricular_service::intact($old));
        foreach ($v1files as $file) {
            $this->assertEquals($file, $DB->get_record('local_crea_file', ['id' => $file->id]));
        }
        $this->assertCount(4, curricular_service::objectives((int)$v1->id));
        $this->assertSame(
            ['fict-obj-1', 'fict-obj-2', 'fict-obj-3', 'fict-obj-t1'],
            array_column(curricular_service::objectives((int)$v2->id), 'uuid')
        );
        $this->assertEquals($v2->id, curricular_service::adopted($projectid)->id);

        // The act keeps the reason and the impact; the template stays and no conformity is carried.
        $acts = $this->acts('adopt_source');
        $this->assertCount(2, $acts);
        $payload = json_decode($acts[1]->payload, true);
        $this->assertSame(['fict-obj-3'], $payload['affected']);
        $this->assertSame((int)$v1->id, $payload['previous']['id']);
        $this->assertSame('El comité ajustó el módulo 3 (ficticio).', $acts[1]->reason);
        $this->assertCount(1, $this->acts('adopt_template'));
        $this->assertEquals($this->template->id, $this->f->project()->templateid);
        $this->assertSame([], curricular_service::start_blockers($projectid));
    }

    /**
     * Nothing overwrites an adopted version: the same version again, the file of v1, a correction of a
     * package or a second new document are refused, and nothing is written.
     *
     * Criterios: PA-C02-003B.
     *
     * @covers \local_crea\local\curricular\curricular_service
     */
    public function test_no_overwrite(): void {
        global $DB;
        $v1 = $this->package_v1();
        $projectid = (int)$this->f->project->id;
        $before = $DB->count_records('local_crea_curricular');
        $this->assertSame('sourceadopted', $this->rule(fn() => curricular_service::adopt_package(
            $projectid,
            $this->revision(),
            1,
            0,
            false,
            'Otra vez (ficticio).'
        )));
        $this->assertSame('notmanual', $this->rule(fn() => curricular_service::correct_transcription(
            $projectid,
            $this->revision(),
            'code',
            'X',
            'Motivo ficticio.'
        )));
        $this->assertSame($before, $DB->count_records('local_crea_curricular'));
        $this->assertSame('adopted', $DB->get_field('local_crea_curricular', 'status', ['id' => $v1->id]));

        // Manual project: the file of the adopted version is never replaced in place.
        $DB->delete_records('local_crea_curricular');
        $DB->update_record('local_crea_project', (object)['id' => $projectid, 'origin' => 'manual', 'requestitemid' => null]);
        $m1 = $this->manual_v1();
        $this->assertSame('sourceadopted', $this->rule(fn() => curricular_service::save_draft(
            $projectid,
            $this->revision(),
            ['draftitemid' => $this->draft_pdf('Reemplazo_ficticio.pdf')]
        )));
        $this->assertSame('newdocumentincomplete', $this->rule(fn() => curricular_service::new_document(
            $projectid,
            $this->revision(),
            ['docversion' => 'v2', 'docdate' => time(), 'scope' => 'module', 'reason' => '']
        )));
        $this->assertSame('ok', $this->rule(fn() => curricular_service::new_document(
            $projectid,
            $this->revision(),
            ['docversion' => 'Acuerdo 12 de 2026 (ficticio)', 'docdate' => make_timestamp(2026, 9, 1), 'scope' => 'module',
            'reason' => 'Nuevo acuerdo (ficticio).',
            'draftitemid' => $this->draft_pdf('Syllabus_ficticio_v2.pdf')]
        )));
        $this->assertSame('draftopen', $this->rule(fn() => curricular_service::new_document(
            $projectid,
            $this->revision(),
            ['docversion' => 'v3', 'docdate' => time(), 'scope' => 'course', 'reason' => 'Otro (ficticio).',
            'draftitemid' => $this->draft_pdf('Syllabus_ficticio_v3.pdf')]
        )));
        $this->assertSame('draftopen', $this->rule(fn() => curricular_service::correct_transcription(
            $projectid,
            $this->revision(),
            'code',
            'EDU-1102',
            'Motivo ficticio.'
        )));
        $this->assertSame($m1->snapshot, $DB->get_field('local_crea_curricular', 'snapshot', ['id' => $m1->id]));
        $this->assertSame('cited', $DB->get_field('local_crea_file', 'status', ['id' => $m1->fileid]));
    }

    /**
     * A transcription error is corrected as a new version with the same file: before, after, reason and the
     * objectives affected stay in the act; an absent field, the same text or no reason are refused.
     *
     * Criterios: PA-C02-003A, PA-C02-003B.
     *
     * @covers \local_crea\local\curricular\curricular_service
     */
    public function test_transcription_correction(): void {
        global $DB;
        $v1 = $this->manual_v1();
        $projectid = (int)$this->f->project->id;
        $this->assertSame('fieldnotcorrectable', $this->rule(fn() => curricular_service::correct_transcription(
            $projectid,
            $this->revision(),
            'transversals',
            'Algo',
            'Motivo ficticio.'
        )));
        $this->assertSame('unchanged', $this->rule(fn() => curricular_service::correct_transcription(
            $projectid,
            $this->revision(),
            'code',
            'EDU-1101',
            'Motivo ficticio.'
        )));
        $this->assertSame('correctionincomplete', $this->rule(fn() => curricular_service::correct_transcription(
            $projectid,
            $this->revision(),
            'code',
            'EDU-1102',
            ''
        )));
        $this->setUser($this->f->users['expert']);
        try {
            curricular_service::correct_transcription($projectid, $this->revision(), 'code', 'EDU-1102', 'Motivo.');
            $this->fail('Only the DI corrects');
        } catch (access_denied $e) {
            $this->assertInstanceOf(access_denied::class, $e);
        }

        $this->setUser($this->f->users['di']);
        $v2 = curricular_service::correct_transcription(
            $projectid,
            $this->revision(),
            'essentials',
            "Objetivo esencial ficticio 1.\nObjetivo esencial ficticio 2, corregido.",
            'Error al transcribir (ficticio).'
        );
        $this->assertSame(2, (int)$v2->version);
        $this->assertSame((int)$v1->fileid, (int)$v2->fileid);
        $this->assertTrue(curricular_service::intact($DB->get_record('local_crea_curricular', ['id' => $v2->id])));
        $old = $DB->get_record('local_crea_curricular', ['id' => $v1->id]);
        $this->assertSame('superseded', $old->status);
        $this->assertTrue(curricular_service::intact($old));
        $act = $this->acts('correct_source')[0];
        $payload = json_decode($act->payload, true);
        $this->assertSame('essentials', $payload['field']);
        $this->assertSame("Objetivo esencial ficticio 1.\nObjetivo esencial ficticio 2.", $payload['before']);
        $this->assertSame(['m2'], $payload['affected']);
        $this->assertSame('Error al transcribir (ficticio).', $act->reason);
        $this->assertSame('Objetivo esencial ficticio 2, corregido.', curricular_service::objectives((int)$v2->id)[1]->statement);
        $this->assertCount(1, $this->acts('adopt_template'));
    }

    /**
     * A new institutional document opens a version in preparation; the adopted one rules until the DI
     * transcribes and adopts it, and then only the changed modules are affected.
     *
     * Criterios: PA-C02-003A.
     *
     * @covers \local_crea\local\curricular\curricular_service
     */
    public function test_new_document(): void {
        global $DB;
        $v1 = $this->manual_v1();
        $projectid = (int)$this->f->project->id;
        $draft = curricular_service::new_document($projectid, $this->revision(), ['docversion' => 'Acuerdo 12 de 2026 (ficticio)',
            'docdate' => make_timestamp(2026, 9, 1), 'scope' => 'module', 'reason' => 'Nuevo acuerdo (ficticio).',
            'draftitemid' => $this->draft_pdf('Syllabus_ficticio_v2.pdf')]);
        $this->assertSame('draft', $draft->status);
        $this->assertSame(2, (int)$draft->version);
        $this->assertNotEquals($v1->fileid, $draft->fileid);
        $this->assertEquals($v1->id, curricular_service::adopted($projectid)->id);
        $this->assertSame(curricular_service::fields($v1), curricular_service::fields($draft));
        $this->assertCount(1, $this->acts('source_document'));

        // The DI transcribes what changed and adopts it; the template stays.
        $fields = curricular_service::fields($draft);
        $fields['modules']['value'] = "Módulo ficticio A · Tema 1\nMódulo ficticio B · Tema 2 · Tema 3";
        curricular_service::save_draft($projectid, $this->revision(), ['docversion' => $draft->docversion,
            'docdate' => (int)$draft->docdate, 'fields' => $fields]);
        $v2 = curricular_service::adopt_manual($projectid, $this->revision(), 0, true);
        $this->assertSame('adopted', $v2->status);
        $note = json_decode($v2->scopenote, true);
        $this->assertSame('module', $note['scope']);
        $this->assertSame(['m2'], $note['affected']);
        $this->assertSame('superseded', $DB->get_field('local_crea_curricular', 'status', ['id' => $v1->id]));
        $this->assertSame('cited', $DB->get_field('local_crea_file', 'status', ['id' => $v1->fileid]));
        $this->assertSame('cited', $DB->get_field('local_crea_file', 'status', ['id' => $v2->fileid]));
        $this->assertCount(1, $this->acts('adopt_template'));
        $this->assertEquals($this->template->id, $this->f->project()->templateid);
        $this->assertSame('Nuevo acuerdo (ficticio).', $this->acts('adopt_source')[1]->reason);
    }

    /**
     * Publishing v2 changes no project; the DI adopts it expressly for the presentation only, the history
     * keeps v1 and the curricular source is not touched. A withdrawn version is not offered.
     *
     * Criterios: PA-C02-005A, PA-C02-005B.
     *
     * @covers \local_crea\local\curricular\curricular_service
     */
    public function test_other_template(): void {
        global $DB;
        $v1 = $this->manual_v1();
        $projectid = (int)$this->f->project->id;
        $v2 = $this->crea()->create_template(['version' => 2, 'status' => 'published']);
        $v3 = $this->crea()->create_template(['version' => 3, 'status' => 'withdrawn']);
        $this->assertEquals($this->template->id, $this->f->project()->templateid);
        $this->assertSame([(int)$v2->id], array_map(
            fn($t) => (int)$t->id,
            curricular_service::newer_templates($this->f->project())
        ));

        $this->assertSame('templatenotadoptable', $this->rule(fn() => curricular_service::adopt_other_template(
            $projectid,
            $this->revision(),
            (int)$v3->id,
            'presentation',
            'Motivo ficticio.'
        )));
        $this->assertSame('unchanged', $this->rule(fn() => curricular_service::adopt_other_template(
            $projectid,
            $this->revision(),
            (int)$this->template->id,
            'presentation',
            'Motivo ficticio.'
        )));
        $this->assertSame('reasonrequired', $this->rule(fn() => curricular_service::adopt_other_template(
            $projectid,
            $this->revision(),
            (int)$v2->id,
            'presentation',
            ' '
        )));
        $this->setUser($this->f->users['leader']);
        try {
            curricular_service::adopt_other_template($projectid, $this->revision(), (int)$v2->id, 'presentation', 'Motivo.');
            $this->fail('Only the DI adopts a template');
        } catch (access_denied $e) {
            $this->assertInstanceOf(access_denied::class, $e);
        }
        $this->assertEquals($this->template->id, $this->f->project()->templateid);

        $this->setUser($this->f->users['di']);
        curricular_service::adopt_other_template(
            $projectid,
            $this->revision(),
            (int)$v2->id,
            'presentation',
            'La v2 mejora la presentación (ficticio).'
        );
        $this->assertEquals($v2->id, $this->f->project()->templateid);
        $acts = $this->acts('adopt_template');
        $this->assertCount(2, $acts);
        $payload = json_decode($acts[1]->payload, true);
        $this->assertSame((int)$this->template->id, $payload['before']);
        $this->assertSame((int)$v2->id, $payload['after']);
        $this->assertSame('presentation', $payload['scope']);
        $this->assertSame('La v2 mejora la presentación (ficticio).', $acts[1]->reason);
        $this->assertSame('adopted', $DB->get_field('local_crea_curricular', 'status', ['id' => $v1->id]));
        $this->assertEquals($this->template->id, $DB->get_field('local_crea_curricular', 'templateid', ['id' => $v1->id]));
        $this->assertSame([], curricular_service::newer_templates($this->f->project()));
    }

    /**
     * The DI reports that the package does not correspond: a pending request to the leader of the scope,
     * not repeated, that blocks the start and that the leader decides. The DI who is also leader does not
     * decide their own report, and nothing is adopted while it is pending.
     *
     * Criterios: PA-C02-001B.
     *
     * @covers \local_crea\local\curricular\curricular_service
     * @covers \local_crea\local\decision\decision_service
     */
    public function test_report_mismatch(): void {
        global $DB;
        $projectid = (int)$this->f->project->id;
        $DB->update_record('local_crea_project', (object)['id' => $projectid, 'origin' => 'syllabus',
            'requestitemid' => 4502, 'status' => 'programmed']);
        $this->gateway->fix_package(4502);
        $this->setUser($this->f->users['di']);
        $this->assertSame('reasonrequired', $this->rule(fn() => curricular_service::report_mismatch(
            $projectid,
            $this->revision(),
            ''
        )));
        $old = $this->revision();
        $id = curricular_service::report_mismatch($projectid, $old, 'El código no coincide (ficticio).');
        // A second submission of the same form is refused (RN-008, S10-8).
        $this->assertSame('stale', $this->rule(fn() => curricular_service::report_mismatch($projectid, $old, 'Doble envío.')));
        $this->assertTrue(curricular_service::mismatch_pending($projectid));
        $this->assertSame('mismatchpending', $this->rule(fn() => curricular_service::report_mismatch(
            $projectid,
            $this->revision(),
            'Otra vez.'
        )));
        $decision = $DB->get_record('local_crea_decision', ['id' => $id]);
        $this->assertSame('program', decision_service::deciding_action($decision));
        // Nothing is adopted while the leader has not decided (S10-8).
        $this->assertSame('mismatchpending', $this->rule(fn() => curricular_service::adopt_package(
            $projectid,
            $this->revision(),
            1,
            (int)$this->template->id,
            true
        )));
        // The DI who is also leader of the scope does not decide their own report (D6, S10-8).
        $this->crea()->create_enablement(['scopeid' => $this->f->scopea->id, 'userid' => $this->f->users['di']->id,
            'func' => 'leader']);
        $this->assertSame('selfdecide', $this->rule(fn() => decision_service::decide($id, $this->revision(), true, 'Motivo.')));
        $this->assertSame('pending', $DB->get_field('local_crea_decision', 'status', ['id' => $id]));

        // Neither the DI nor the supervisor decides it; the leader does, and nothing else changes.
        foreach (['expert', 'supervisor'] as $who) {
            $this->setUser($this->f->users[$who]);
            try {
                decision_service::decide($id, $this->revision(), true, 'Motivo.');
                $this->fail($who . ' must not decide');
            } catch (access_denied $e) {
                $this->assertInstanceOf(access_denied::class, $e);
            }
        }
        $this->setUser($this->f->users['leader']);
        decision_service::decide($id, $this->revision(), false, 'El paquete sí es el del curso (ficticio).');
        $this->assertSame('rejected', $DB->get_field('local_crea_decision', 'status', ['id' => $id]));
        $this->assertSame('programmed', $this->f->project()->status);
        $this->assertSame('active', $this->f->project()->mgmtstate);
        $this->assertFalse(curricular_service::mismatch_pending($projectid));
    }

    /**
     * Every act of the session refuses a revision that changed meanwhile, so that a second submission of the
     * same form does nothing (RN-008, S10-8).
     *
     * Criterios: PA-C02-003A, PA-C02-005A.
     *
     * @covers \local_crea\local\curricular\curricular_service
     */
    public function test_stale_revision(): void {
        global $DB;
        $this->manual_v1();
        $projectid = (int)$this->f->project->id;
        $old = $this->revision();
        curricular_service::correct_transcription($projectid, $old, 'credits', '3', 'Error de copia (ficticio).');
        $this->assertSame('stale', $this->rule(fn() => curricular_service::correct_transcription(
            $projectid,
            $old,
            'credits',
            '4',
            'Doble envío.'
        )));
        $versions = $DB->count_records('local_crea_curricular', ['projectid' => $projectid]);
        $this->assertSame('stale', $this->rule(fn() => curricular_service::new_document($projectid, $old, [
            'docversion' => 'v2 (ficticia)', 'docdate' => time(), 'scope' => 'course', 'reason' => 'Motivo.',
            'draftitemid' => $this->draft_pdf('Syllabus_ficticio_v2.pdf')])));
        $other = $this->crea()->create_template(['version' => 2, 'status' => 'published']);
        $this->assertSame('stale', $this->rule(fn() => curricular_service::adopt_other_template(
            $projectid,
            $old,
            (int)$other->id,
            'all',
            'Motivo.'
        )));
        $this->assertSame($versions, $DB->count_records('local_crea_curricular', ['projectid' => $projectid]));
        $this->assertSame((int)$this->template->id, (int)$this->f->project()->templateid);

        // The correction keeps the template in force, also after another template was adopted.
        $rev = $this->revision();
        curricular_service::adopt_other_template($projectid, $rev, (int)$other->id, 'all', 'Plantilla nueva (ficticia).');
        $fixed = curricular_service::correct_transcription($projectid, $this->revision(), 'credits', '4', 'Ficticio.');
        $this->assertSame((int)$other->id, (int)$fixed->templateid);
    }

    /**
     * The tab offers each path only to the assigned DI and the forms answer as P3 says.
     *
     * Criterios: PA-C02-003A, PA-C02-005A, PA-C02-001A.
     *
     * @covers \local_crea\output\syllabus_view
     * @covers \local_crea\form\curricular_update_form
     * @covers \local_crea\form\curricular_fix_form
     * @covers \local_crea\form\curricular_newdoc_form
     * @covers \local_crea\form\curricular_template_form
     * @covers \local_crea\form\curricular_nomatch_form
     * @covers \local_crea\form\curricular_adopt_form
     */
    public function test_view_and_forms(): void {
        $this->manual_v1();
        $projectid = (int)$this->f->project->id;
        $this->crea()->create_template(['version' => 2, 'status' => 'published']);
        $actions = fn(array $export) => array_column($export['cn']['acts'], 'action');

        $view = new syllabus_view($this->f->project(), (int)$this->f->users['di']->id);
        $this->assertSame(['local_crea-template', 'local_crea-update'], $actions($view->export()));
        $this->assertFalse($view->manual_form());
        $this->assertNotSame('', $view->export()['cn']['hint']);
        $this->setUser($this->f->users['expert']);
        $view = new syllabus_view($this->f->project(), (int)$this->f->users['expert']->id);
        $this->assertSame([], $actions($view->export()));

        $this->setUser($this->f->users['di']);
        $update = $this->form(curricular_update_form::class, ['projectid' => $projectid,
            'kind' => 'fix', 'field' => 'code', 'revision' => $this->revision()]);
        $this->assertTrue($update->is_validated());
        $this->assertSame(['next' => 'fix', 'field' => 'code'], $update->process_dynamic_submission());

        $fix = $this->form(curricular_fix_form::class, ['projectid' => $projectid, 'field' => 'code',
            'revision' => $this->revision(), 'value' => 'EDU-1101', 'reason' => 'Motivo ficticio.']);
        $this->assertFalse($fix->is_validated());
        $fix = $this->form(curricular_fix_form::class, ['projectid' => $projectid, 'field' => 'code',
            'revision' => $this->revision(), 'value' => 'EDU-1102', 'reason' => 'Motivo ficticio.']);
        $this->assertTrue($fix->is_validated());
        $old = $this->revision();
        $fix->process_dynamic_submission();
        $this->assertSame(2, (int)curricular_service::adopted($projectid)->version);

        // The same form sent again from another tab says the project changed, nothing else (Antigravity S10, 5.3).
        $data = ['projectid' => $projectid, 'field' => 'code', 'revision' => $old, 'value' => 'EDU-1103',
            'reason' => 'Doble envío.'];
        $stale = $this->form(curricular_fix_form::class, $data);
        $this->assertFalse($stale->is_validated());
        $this->assertSame(['stale'], array_keys($stale->validation($data, [])));

        // The ten sections of P3, the fingerprint in the history and only the life of the family in its acts.
        $export = (new syllabus_view($this->f->project(), (int)$this->f->users['di']->id))->export();
        $this->assertSame(
            ['ident', 'just', 'gen', 'esen', 'trans', 'mods', 'bib', 'comp', 'met', 'eva'],
            array_column($export['document']['sections'], 'id')
        );
        $this->assertSame(12, strlen($export['cn']['history'][0]['hash']));
        $this->assertSame([], array_filter(
            \local_crea\local\template\template_service::acts('FICT-BASE'),
            fn($act) => $act->action === 'adopt_template'
        ));

        $newdoc = $this->form(curricular_newdoc_form::class, ['projectid' => $projectid,
            'revision' => $this->revision(), 'docversion' => '', 'reason' => '', 'scope' => 'module',
            'document' => file_get_unused_draft_itemid()]);
        $this->assertFalse($newdoc->is_validated());

        $tpl = $this->form(curricular_template_form::class, ['projectid' => $projectid,
            'revision' => $this->revision(), 'reason' => '', 'scope' => 'presentation']);
        $this->assertFalse($tpl->is_validated());

        $this->expectException(access_denied::class);
        $this->setUser($this->f->users['leader']);
        $nomatch = new curricular_nomatch_form(null, null, 'post', '', [], true, ['projectid' => $projectid], true);
        $nomatch->set_data_for_dynamic_submission();
        $this->check_access($nomatch);
    }

    /**
     * A dynamic form submitted with the given data.
     *
     * @param string $class
     * @param array $data
     * @return \core_form\dynamic_form
     */
    private function form(string $class, array $data): \core_form\dynamic_form {
        return new $class(null, null, 'post', '', [], true, $class::mock_ajax_submit($data), true);
    }

    /**
     * Run the access check of a dynamic form.
     *
     * @param \core_form\dynamic_form $form
     */
    private function check_access(\core_form\dynamic_form $form): void {
        $method = new \ReflectionMethod($form, 'check_access_for_dynamic_submission');
        $method->invoke($form);
    }
}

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
use local_crea\form\curricular_manual_form;
use local_crea\local\access\access_denied;
use local_crea\local\access\rule_exception;
use local_crea\local\syllabus\gateway;
use local_crea\output\syllabus_view;
use local_crea\tests\fixture;
use local_crea\tests\gateway_fake;

/**
 * Curricular source: Syllabus package and manual record with absences (RF-C02-001, RF-C02-002).
 *
 * Criterios: PA-C02-001A, PA-C02-001B, PA-C02-002A, PA-C02-002B.
 *
 * @package    local_crea
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_crea\local\curricular\curricular_service
 * @covers     \local_crea\form\curricular_adopt_form
 * @covers     \local_crea\form\curricular_manual_form
 * @covers     \local_crea\output\syllabus_view
 */
#[\PHPUnit\Framework\Attributes\CoversClass(curricular_service::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(curricular_adopt_form::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(curricular_manual_form::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(syllabus_view::class)]
final class curricular_service_test extends \advanced_testcase {
    /** @var fixture */
    private fixture $f;

    /** @var gateway_fake */
    private gateway_fake $gateway;

    /** @var \stdClass Published template version (fictitious, D7). */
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
        $this->template = $this->getDataGenerator()->get_plugin_generator('local_crea')->create_template(
            ['version' => 1, 'status' => 'published']
        );
        $this->gateway = new gateway_fake();
        \core\di::set(gateway::class, $this->gateway);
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
    private function draft_pdf(string $name = 'Syllabus_ficticio_v1.pdf'): int {
        global $USER;
        $draftitemid = file_get_unused_draft_itemid();
        get_file_storage()->create_file_from_string([
            'contextid' => \context_user::instance($USER->id)->id, 'component' => 'user', 'filearea' => 'draft',
            'itemid' => $draftitemid, 'filepath' => '/', 'filename' => $name,
        ], '%PDF-1.4 documento ficticio');
        return $draftitemid;
    }

    /**
     * Complete transcription of a fictitious document, with the given absences.
     *
     * @param string[] $absent
     * @return array
     */
    private function fields(array $absent = []): array {
        $values = [
            'code' => 'EDU-1101', 'program' => 'Licenciatura ficticia', 'hours' => '96', 'credits' => '2',
            'justification' => 'Justificación ficticia.', 'general' => 'Objetivo general ficticio.',
            'essentials' => "Objetivo esencial ficticio 1.\nObjetivo esencial ficticio 2.",
            'transversals' => 'Objetivo transversal ficticio.',
            'modules' => "Módulo ficticio A · Tema 1 · Tema 2\nMódulo ficticio B · Tema 3",
            'modulehours' => "40\n56", 'methodology' => 'Metodología ficticia.', 'evaluation' => 'Evaluación ficticia.',
            'bibliography' => "Autor ficticio (2026).\nOtra referencia ficticia.",
        ];
        $fields = [];
        foreach ($values as $key => $value) {
            $fields[$key] = ['value' => in_array($key, $absent, true) ? '' : $value, 'absent' => in_array($key, $absent, true)];
        }
        return $fields;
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
     * The DI attaches the approved file, transcribes, reviews and adopts: file and version are fixed with
     * the DI and the date, the template is fixed in the same act, and nobody approves the curriculum again.
     *
     * Criterios: PA-C02-001A.
     *
     * @covers \local_crea\local\curricular\curricular_service
     */
    public function test_manual_adoption(): void {
        global $DB;
        $projectid = (int)$this->f->project->id;
        $this->setUser($this->f->users['di']);
        $draft = curricular_service::save_draft($projectid, $this->revision(), ['docversion' => 'Acuerdo 09 de 2026 (ficticio)',
            'docdate' => make_timestamp(2026, 3, 10), 'link' => 'https://example.com/ficticio', 'fields' => $this->fields(),
            'draftitemid' => $this->draft_pdf()]);
        $this->assertSame('draft', $draft->status);
        $this->assertSame([], curricular_service::missing($draft));
        $this->assertSame(['source', 'template'], curricular_service::start_blockers($projectid));

        // Neither the expert nor the leader adopts or approves the curriculum (RN-002, RN-029).
        foreach (['expert', 'leader', 'supervisor'] as $who) {
            $this->setUser($this->f->users[$who]);
            try {
                curricular_service::adopt_manual($projectid, $this->revision(), (int)$this->template->id, true);
                $this->fail($who . ' must not adopt');
            } catch (access_denied $e) {
                $this->assertInstanceOf(access_denied::class, $e);
            }
        }

        $this->setUser($this->f->users['di']);
        $row = curricular_service::adopt_manual($projectid, $this->revision(), (int)$this->template->id, true);
        $this->assertSame('adopted', $row->status);
        $this->assertTrue(curricular_service::intact($DB->get_record('local_crea_curricular', ['id' => $row->id])));
        $this->assertEquals($this->f->users['di']->id, $row->adoptedby);
        $file = $DB->get_record('local_crea_file', ['id' => $row->fileid]);
        $this->assertSame('cited', $file->status);
        $this->assertSame('curricular_pdf', $file->purpose);
        $this->assertEquals($this->template->id, $this->f->project()->templateid);
        $this->assertSame([], curricular_service::start_blockers($projectid));

        $objectives = curricular_service::objectives((int)$row->id);
        $this->assertCount(3, $objectives);
        $this->assertSame('Módulo ficticio A', $objectives[0]->title);
        $this->assertSame(['Tema 1', 'Tema 2'], json_decode($objectives[0]->themes, true));
        $this->assertEquals(40, $objectives[0]->hours);
        $this->assertSame('transcribed', $objectives[2]->provenance);
        $this->assertEquals(0, $objectives[2]->essential);

        $adopt = $this->acts('adopt_source');
        $this->assertCount(1, $adopt);
        $this->assertSame('di', $adopt[0]->func);
        $this->assertEquals($file->citedbyact, $adopt[0]->id);
        $this->assertCount(1, $this->acts('adopt_template'));
        $this->assertSame([], $this->acts('validate_discipline'));

        // The adopted version is fixed: no new draft, no second adoption.
        foreach (['save_draft', 'adopt'] as $call) {
            try {
                if ($call === 'save_draft') {
                    curricular_service::save_draft($projectid, $this->revision(), ['fields' => $this->fields()]);
                } else {
                    curricular_service::adopt_manual($projectid, $this->revision(), (int)$this->template->id, true);
                }
                $this->fail('An adopted source is not changed');
            } catch (rule_exception $e) {
                $this->assertSame('sourceadopted', $e->rule);
            }
        }
    }

    /**
     * Only a link and no file: the draft is kept, what is missing is reported and the start stays blocked.
     *
     * Criterios: PA-C02-001B.
     *
     * @covers \local_crea\local\curricular\curricular_service
     */
    public function test_manual_missing_keeps_draft(): void {
        global $DB;
        $projectid = (int)$this->f->project->id;
        $this->setUser($this->f->users['di']);
        $row = curricular_service::save_draft($projectid, $this->revision(), ['docversion' => 'Acuerdo (ficticio)',
            'link' => 'https://example.com/editable', 'fields' => ['code' => ['value' => 'EDU-1101']]]);
        $this->assertSame('draft', $row->status);
        $missing = curricular_service::missing($row);
        $this->assertContains('file', $missing);
        $this->assertContains('docdate', $missing);
        $this->assertNotContains('code', $missing);
        $this->assertCount(1, $this->acts('source_draft'));

        try {
            curricular_service::adopt_manual($projectid, $this->revision(), (int)$this->template->id, true);
            $this->fail('Adopting without the file is refused');
        } catch (rule_exception $e) {
            $this->assertSame('sourceincomplete', $e->rule);
            $this->assertStringContainsString(get_string('cur_field_file', 'local_crea'), $e->getMessage());
        }
        $this->assertSame('draft', $DB->get_field('local_crea_curricular', 'status', ['id' => $row->id]));
        $this->assertSame([], $this->acts('adopt_source'));
        $this->assertEmpty($this->f->project()->templateid);
        $this->assertSame(['source', 'template'], curricular_service::start_blockers($projectid));

        try {
            curricular_service::adopt_manual($projectid, $this->revision(), (int)$this->template->id, false);
            $this->fail('The correspondence is declared');
        } catch (rule_exception $e) {
            $this->assertSame('correspondencerequired', $e->rule);
        }
    }

    /**
     * Absences are recognised, not filled: no transversal objectives are invented and hours are not
     * split evenly; an essential datum cannot be declared absent.
     *
     * Criterios: PA-C02-002A.
     *
     * @covers \local_crea\local\curricular\curricular_service
     */
    public function test_absences_are_not_filled(): void {
        $projectid = (int)$this->f->project->id;
        $this->setUser($this->f->users['di']);
        $fields = $this->fields(['transversals', 'modulehours', 'credits']);
        $fields['general'] = ['value' => '', 'absent' => true];
        $row = curricular_service::save_draft($projectid, $this->revision(), ['docversion' => 'Acuerdo (ficticio)',
            'docdate' => make_timestamp(2026, 3, 10), 'fields' => $fields, 'draftitemid' => $this->draft_pdf()]);
        $this->assertSame(['general'], curricular_service::missing($row), 'An essential datum is never absent');

        $fields['general'] = ['value' => 'Objetivo general ficticio.', 'absent' => false];
        curricular_service::save_draft($projectid, $this->revision(), ['docversion' => 'Acuerdo (ficticio)',
            'docdate' => make_timestamp(2026, 3, 10), 'fields' => $fields]);
        $row = curricular_service::adopt_manual($projectid, $this->revision(), (int)$this->template->id, true);
        $objectives = curricular_service::objectives((int)$row->id);
        $this->assertCount(2, $objectives, 'No transversal objective is invented');
        foreach ($objectives as $objective) {
            $this->assertNull($objective->hours, 'Hours are not split evenly');
        }
        $model = curricular_service::model($row);
        $this->assertSame(['credits', 'transversals', 'modulehours'], $model['absent']);
        $this->assertSame([], $model['transversals']);
        $this->assertSame(
            ['credits', 'transversals', 'modulehours'],
            json_decode($this->acts('adopt_source')[0]->payload, true)['absent']
        );

        try {
            curricular_service::save_draft((int)$this->f->project->id, $this->revision(), []);
        } catch (rule_exception $e) {
            $this->assertSame('sourceadopted', $e->rule);
        }
    }

    /**
     * Nothing is preloaded: the form of a new record is empty, and data with no approved file is never
     * adopted as the curriculum of the course.
     *
     * Criterios: PA-C02-002B.
     *
     * @covers \local_crea\local\curricular\curricular_service
     */
    public function test_no_example_data(): void {
        global $DB;
        $projectid = (int)$this->f->project->id;
        $this->setUser($this->f->users['di']);
        $data = curricular_manual_form::data_of($this->f->project(), null);
        foreach (array_keys(curricular_service::FIELDS) as $key) {
            $this->assertSame('', $data['f_' . $key], 'Nothing preloaded in ' . $key);
        }
        $this->assertSame('', $data['docversion']);

        // Objectives of the fictitious Psychology course pasted into another course, with no file.
        $fields = $this->fields();
        $fields['essentials']['value'] = 'Comprender los fundamentos conceptuales del aprendizaje (ficticio).';
        $row = curricular_service::save_draft($projectid, $this->revision(), ['docversion' => 'Sin documento (ficticio)',
            'docdate' => make_timestamp(2026, 3, 10), 'fields' => $fields]);
        $this->assertSame(['file'], curricular_service::missing($row));
        try {
            curricular_service::adopt_manual($projectid, $this->revision(), (int)$this->template->id, true);
            $this->fail('No source without the approved file');
        } catch (rule_exception $e) {
            $this->assertSame('sourceincomplete', $e->rule);
        }
        $this->assertSame(0, $DB->count_records('local_crea_objective'));
        $this->assertNull(curricular_service::adopted($projectid));
    }

    /**
     * Project from Syllabus: the DI adopts the fixed package; CREA keeps the whole copy, its fingerprint
     * and its files, and the logical keys of Syllabus as the identity of the objectives.
     *
     * Criterios: PA-C02-001A.
     *
     * @covers \local_crea\local\curricular\curricular_service
     */
    public function test_package_adoption(): void {
        global $DB;
        $projectid = (int)$this->f->project->id;
        $DB->update_record('local_crea_project', (object)['id' => $projectid, 'origin' => 'syllabus',
            'requestitemid' => 4401, 'requestcode' => 'SOL-FICT-4401', 'status' => 'programmed']);
        $copy = $this->gateway->fix_package(4401, [], ['Lectura_ficticia.pdf' => '%PDF-1.4 lectura ficticia']);
        $this->setUser($this->f->users['di']);

        try {
            curricular_service::save_draft($projectid, $this->revision(), []);
            $this->fail('A Syllabus project has no manual record');
        } catch (rule_exception $e) {
            $this->assertSame('notmanual', $e->rule);
        }
        $row = curricular_service::adopt_package($projectid, $this->revision(), 1, (int)$this->template->id, true);
        $this->assertSame('syllabus', $row->origin);
        $this->assertSame(1, $row->packageversion);
        $this->assertSame($copy->contenthash, $row->packagehash);
        $this->assertSame(\local_crea\local\evidence\canonical_json::encode($copy->to_array()), $row->snapshot);
        $this->assertTrue(curricular_service::intact($DB->get_record('local_crea_curricular', ['id' => $row->id])));
        $this->assertContains(['package', 4401, 0, (int)$this->f->users['di']->id], $this->gateway->calls);

        $files = $DB->get_records('local_crea_file', ['objecttype' => 'curricular', 'objectid' => $row->id]);
        $this->assertCount(1, $files);
        $file = reset($files);
        $this->assertSame('cited', $file->status);
        $this->assertSame('curricular_package', $file->purpose);
        $this->assertSame(sha1('%PDF-1.4 lectura ficticia'), $file->contenthash);

        $objectives = curricular_service::objectives((int)$row->id);
        $this->assertSame(['fict-obj-1', 'fict-obj-2', 'fict-obj-3', 'fict-obj-t1'], array_column($objectives, 'uuid'));
        $this->assertSame('Fundamentos del aprendizaje', $objectives[0]->title);
        $this->assertNull($objectives[0]->hours);
        $this->assertSame('package', $objectives[0]->provenance);
        $this->assertEquals($this->template->id, $this->f->project()->templateid);
        $model = curricular_service::model($row);
        $this->assertSame('PSI-2104', $model['code']);
        $this->assertCount(3, $model['modules']);
    }

    /**
     * Nothing is adopted from a package that is not intact, a file that changed, a version that moved,
     * an unavailable Syllabus, a withdrawn template or without the declaration of correspondence.
     *
     * Criterios: PA-C02-001A.
     *
     * @covers \local_crea\local\curricular\curricular_service
     */
    public function test_package_refusals(): void {
        global $DB;
        $projectid = (int)$this->f->project->id;
        $DB->update_record('local_crea_project', (object)['id' => $projectid, 'origin' => 'syllabus', 'requestitemid' => 4402]);
        $this->setUser($this->f->users['di']);
        $templateid = (int)$this->template->id;
        $attempt = function (int $version, int $templateid, bool $correspondence = true): string {
            try {
                curricular_service::adopt_package(
                    (int)$this->f->project->id,
                    $this->revision(),
                    $version,
                    $templateid,
                    $correspondence
                );
            } catch (rule_exception $e) {
                return $e->rule;
            }
            return 'adopted';
        };

        $this->assertSame('packageunavailable', $attempt(1, $templateid));
        $this->gateway->fix_package(4402, [], [], false);
        $this->assertSame('packagealtered', $attempt(1, $templateid));
        $this->gateway->packages[4402] = [];
        $this->gateway->fix_package(4402, [], ['Lectura.pdf' => '%PDF-1.4 a']);
        $this->gateway->filebytes[4402][1]['Lectura.pdf'] = '%PDF-1.4 cambiado';
        $this->assertSame('packagealtered', $attempt(1, $templateid));
        $this->gateway->filebytes[4402][1]['Lectura.pdf'] = '%PDF-1.4 a';
        $this->assertSame('packagestale', $attempt(2, $templateid));
        $this->assertSame('correspondencerequired', $attempt(1, $templateid, false));
        $withdrawn = $this->getDataGenerator()->get_plugin_generator('local_crea')->create_template(
            ['version' => 2, 'status' => 'withdrawn']
        );
        $this->assertSame('templatenotadoptable', $attempt(1, (int)$withdrawn->id));
        $this->gateway->deny = true;
        $this->assertSame('packageunavailable', $attempt(1, $templateid));
        $this->assertSame(0, $DB->count_records('local_crea_curricular'));
        $this->assertSame([], $this->acts('adopt_source'));

        $this->gateway->deny = false;
        $this->assertSame('adopted', $attempt(1, $templateid));
        $this->assertSame('sourceadopted', $attempt(1, $templateid));
    }

    /**
     * Server-side authority on every action (RN-002, RN-008): another function, a suspended project, a
     * stale revision or a stranger are refused and nothing is written.
     *
     * Criterios: PA-C02-001A, PA-C02-001B.
     *
     * @covers \local_crea\local\curricular\curricular_service
     */
    public function test_authority(): void {
        global $DB;
        $projectid = (int)$this->f->project->id;
        foreach (['expert', 'supervisor', 'leader', 'ev', 'nobody', 'otherleader'] as $who) {
            $this->setUser($this->f->users[$who]);
            try {
                curricular_service::save_draft($projectid, $this->revision(), ['fields' => $this->fields()]);
                $this->fail($who . ' must not record the source');
            } catch (access_denied $e) {
                $this->assertInstanceOf(access_denied::class, $e);
            }
        }
        $this->setUser($this->f->users['di']);
        try {
            curricular_service::save_draft($projectid, $this->revision() - 1, ['fields' => $this->fields()]);
            $this->fail('A stale revision is refused');
        } catch (rule_exception $e) {
            $this->assertSame('stale', $e->rule);
        }
        try {
            curricular_service::save_draft($projectid, $this->revision(), ['fields' => ['modulehours' => ['value' => 'cuarenta']]]);
            $this->fail('Hours per module are whole numbers');
        } catch (rule_exception $e) {
            $this->assertSame('modulehoursinvalid', $e->rule);
        }
        $DB->set_field('local_crea_project', 'mgmtstate', 'suspended', ['id' => $projectid]);
        try {
            curricular_service::save_draft($projectid, $this->revision(), ['fields' => $this->fields()]);
            $this->fail('A suspended project is read only');
        } catch (access_denied $e) {
            $this->assertInstanceOf(access_denied::class, $e);
        }
        $this->assertSame(0, $DB->count_records('local_crea_curricular'));
    }

    /**
     * Adopting a package is the DI's act only; a refused file, a stale revision or an altered column leave
     * nothing written and are detected.
     *
     * Criterios: PA-C02-001A, PA-C02-001B.
     *
     * @covers \local_crea\local\curricular\curricular_service
     */
    public function test_adoption_authority_and_atomicity(): void {
        global $DB;
        $projectid = (int)$this->f->project->id;
        $DB->update_record('local_crea_project', (object)['id' => $projectid, 'origin' => 'syllabus',
            'requestitemid' => 4404, 'status' => 'programmed']);
        $this->gateway->fix_package(4404, [], ['Lectura.pdf' => '%PDF-1.4 a', 'instalador.exe' => 'MZ ejecutable']);
        $templateid = (int)$this->template->id;

        foreach (['expert', 'supervisor', 'leader', 'ev', 'nobody', 'otherleader'] as $who) {
            $this->setUser($this->f->users[$who]);
            try {
                curricular_service::adopt_package($projectid, $this->revision(), 1, $templateid, true);
                $this->fail($who . ' must not adopt the package');
            } catch (access_denied $e) {
                $this->assertInstanceOf(access_denied::class, $e);
            }
            try {
                new curricular_adopt_form(null, null, 'post', '', [], true, curricular_adopt_form::mock_ajax_submit(
                    ['projectid' => $projectid, 'packageversion' => 1, 'revision' => $this->revision(),
                    'correspondence' => 1, 'templateid' => $templateid]
                ), true);
                $form = new curricular_adopt_form(null, null, 'post', '', [], true, curricular_adopt_form::mock_ajax_submit(
                    ['projectid' => $projectid]
                ), true);
                $form->process_dynamic_submission();
                $this->fail($who . ' must not use the adoption form');
            } catch (access_denied $e) {
                $this->assertInstanceOf(access_denied::class, $e);
            }
        }
        $this->assertNotContains('package', array_column($this->gateway->calls, 0), 'Nobody without authority reads Syllabus');

        $this->setUser($this->f->users['di']);
        $revision = $this->revision();
        try {
            curricular_service::adopt_package($projectid, $revision, 1, $templateid, true);
            $this->fail('A file CREA cannot keep refuses the adoption');
        } catch (rule_exception $e) {
            $this->assertSame('packagefilerefused', $e->rule);
        }
        foreach (['local_crea_curricular', 'local_crea_objective', 'local_crea_file'] as $table) {
            $this->assertSame(0, $DB->count_records($table), 'Nothing written in ' . $table);
        }
        $this->assertSame([], $this->acts('adopt_source'));
        $this->assertSame($revision, $this->revision());
        $this->assertEmpty($this->f->project()->templateid);

        $this->gateway->packages[4404] = [];
        $this->gateway->fix_package(4404);
        try {
            curricular_service::adopt_package($projectid, $revision - 1, 1, $templateid, true);
            $this->fail('A stale revision is refused');
        } catch (rule_exception $e) {
            $this->assertSame('stale', $e->rule);
        }
        $DB->set_field('local_crea_project', 'mgmtstate', 'suspended', ['id' => $projectid]);
        try {
            curricular_service::adopt_package($projectid, $revision, 1, $templateid, true);
            $this->fail('A suspended project is read only');
        } catch (access_denied $e) {
            $this->assertInstanceOf(access_denied::class, $e);
        }
        $DB->set_field('local_crea_project', 'mgmtstate', 'active', ['id' => $projectid]);
        $row = curricular_service::adopt_package($projectid, $revision, 1, $templateid, true);
        $this->assertTrue(curricular_service::intact($row));
        $DB->set_field('local_crea_curricular', 'packageversion', 2, ['id' => $row->id]);
        $this->assertFalse(curricular_service::intact($DB->get_record('local_crea_curricular', ['id' => $row->id])));
    }

    /**
     * The fingerprint of a manual version covers the identification of the approved document; a stale
     * revision is refused at adoption.
     *
     * Criterios: PA-C02-001A.
     *
     * @covers \local_crea\local\curricular\curricular_service
     */
    public function test_manual_fingerprint_and_stale(): void {
        global $DB;
        $projectid = (int)$this->f->project->id;
        $this->setUser($this->f->users['di']);
        curricular_service::save_draft($projectid, $this->revision(), ['docversion' => 'Acuerdo (ficticio)',
            'docdate' => make_timestamp(2026, 3, 10), 'fields' => $this->fields(), 'draftitemid' => $this->draft_pdf()]);
        try {
            curricular_service::adopt_manual($projectid, $this->revision() - 1, (int)$this->template->id, true);
            $this->fail('A stale revision is refused');
        } catch (rule_exception $e) {
            $this->assertSame('stale', $e->rule);
        }
        $row = curricular_service::adopt_manual($projectid, $this->revision(), (int)$this->template->id, true);
        $this->assertTrue(curricular_service::intact($DB->get_record('local_crea_curricular', ['id' => $row->id])));
        foreach (['docversion' => 'Otro acuerdo', 'docdate' => 1, 'link' => 'https://example.com/otro'] as $column => $value) {
            $DB->set_field('local_crea_curricular', $column, $value, ['id' => $row->id]);
            $this->assertFalse(
                curricular_service::intact($DB->get_record('local_crea_curricular', ['id' => $row->id])),
                'Altered ' . $column
            );
            $DB->set_field('local_crea_curricular', $column, $row->{$column}, ['id' => $row->id]);
        }
        $this->assertTrue(curricular_service::intact($DB->get_record('local_crea_curricular', ['id' => $row->id])));
    }

    /**
     * The tab and the forms: the DI sees the manual form and the adoption; the expert only reads; the
     * adoption form requires the correspondence and a published template.
     *
     * Criterios: PA-C02-001A, PA-C02-001B.
     *
     * @covers \local_crea\local\curricular\curricular_service
     */
    public function test_view_and_forms(): void {
        global $DB, $OUTPUT;
        $projectid = (int)$this->f->project->id;
        $this->setUser($this->f->users['di']);
        $view = new syllabus_view($this->f->project(), (int)$this->f->users['di']->id);
        $this->assertTrue($view->manual_form());
        curricular_service::save_draft($projectid, $this->revision(), ['docversion' => 'Acuerdo (ficticio)',
            'docdate' => make_timestamp(2026, 3, 10), 'fields' => $this->fields(), 'draftitemid' => $this->draft_pdf()]);

        $this->setUser($this->f->users['expert']);
        $view = new syllabus_view($this->f->project(), (int)$this->f->users['expert']->id);
        $this->assertFalse($view->manual_form());
        $data = $view->export();
        $this->assertNotSame('', $data['consult']);
        $this->assertTrue($data['hasdocument']);
        $html = $OUTPUT->render_from_template('local_crea/syllabus_tab', $data);
        $this->assertStringContainsString('EDU-1101', $html);
        $this->assertStringNotContainsString('data-action="local_crea-adopt"', $html);

        $this->setUser($this->f->users['di']);
        $args = ['projectid' => $projectid, 'packageversion' => 0, 'revision' => $this->revision()];
        $form = new curricular_adopt_form(null, null, 'post', '', [], true, curricular_adopt_form::mock_ajax_submit(
            $args + ['correspondence' => 0, 'templateid' => $this->template->id]
        ), true);
        $this->assertNull($form->get_data(), 'The correspondence is required');
        $form = new curricular_adopt_form(null, null, 'post', '', [], true, curricular_adopt_form::mock_ajax_submit(
            $args + ['correspondence' => 1, 'templateid' => $this->template->id]
        ), true);
        $this->assertNotNull($form->get_data());
        $result = $form->process_dynamic_submission();
        $this->assertSame(get_string('cur_adopted', 'local_crea'), $result['message']);
        $this->assertNotFalse(curricular_service::adopted($projectid));

        $data = (new syllabus_view($this->f->project(), (int)$this->f->users['di']->id))->export();
        $this->assertSame(get_string('cur_cn_title', 'local_crea'), $data['cn']['title']);
        $this->assertTrue($data['cn']['hashistory']);
        $this->assertSame('ok', $data['document']['badge']['cls']);

        // Project from Syllabus: «Revisar y adoptar» for the DI while the package is not adopted.
        $DB->update_record('local_crea_project', (object)['id' => $this->f->otherproject->id, 'origin' => 'syllabus',
            'requestitemid' => 4403, 'status' => 'programmed']);
        $this->gateway->fix_package(4403);
        $this->getDataGenerator()->get_plugin_generator('local_crea')->create_assignment(['projectid' => $this->f->otherproject->id,
            'userid' => $this->f->users['di']->id, 'func' => 'di']);
        $this->getDataGenerator()->get_plugin_generator('local_crea')->create_enablement(['scopeid' => $this->f->scopeb->id,
            'userid' => $this->f->users['di']->id, 'func' => 'di']);
        $other = $DB->get_record('local_crea_project', ['id' => $this->f->otherproject->id]);
        $data = (new syllabus_view($other, (int)$this->f->users['di']->id))->export();
        $this->assertSame(1, $data['packageversion']);
        $this->assertTrue($data['notices'][0]['hasbutton']);
        $this->assertSame(get_string('cur_badge_pending', 'local_crea'), $data['document']['badge']['text']);
    }

    /**
     * An adopted copy or a published manifest that no longer matches its fingerprint is kept, not read,
     * not offered and blocks the start (S9-10, Codex H3 and H4).
     *
     * Criterios: PA-C02-001B, PA-C02-004B.
     *
     * @covers \local_crea\local\curricular\curricular_service::model
     * @covers \local_crea\local\curricular\curricular_service::start_blockers
     * @covers \local_crea\local\curricular\curricular_service::adopt_manual
     * @covers \local_crea\output\syllabus_view::export
     */
    public function test_damaged_copies_are_not_used(): void {
        global $DB;
        $projectid = (int)$this->f->project->id;
        $this->setUser($this->f->users['di']);

        // A published template altered after publishing is neither offered nor adopted.
        $damaged = $this->getDataGenerator()->get_plugin_generator('local_crea')->create_template(
            ['version' => 2, 'status' => 'published']
        );
        $DB->set_field('local_crea_template', 'manifest', '{"altered":true}', ['id' => $damaged->id]);
        $this->assertSame([(int)$this->template->id], array_map(
            fn($t) => (int)$t->id,
            \local_crea\local\template\template_service::adoptable()
        ));
        curricular_service::save_draft($projectid, $this->revision(), ['docversion' => 'Acuerdo (ficticio)',
            'docdate' => make_timestamp(2026, 3, 10), 'fields' => $this->fields(), 'draftitemid' => $this->draft_pdf()]);
        $acts = $DB->count_records('local_crea_act');
        try {
            curricular_service::adopt_manual($projectid, $this->revision(), (int)$damaged->id, true);
            $this->fail('A damaged template was adopted');
        } catch (rule_exception $e) {
            $this->assertSame('templatenotadoptable', $e->rule);
        }
        $this->assertSame($acts, $DB->count_records('local_crea_act'));
        $this->assertFalse((bool)curricular_service::adopted($projectid));
        $this->assertSame(0, (int)$this->f->project()->templateid);
        $this->assertSame(0, $DB->count_records('local_crea_objective'));

        // Adopted intact: nothing blocks. Altered keeping its old fingerprint: blocked, not read, diagnosed.
        $row = curricular_service::adopt_manual($projectid, $this->revision(), (int)$this->template->id, true);
        $this->assertSame([], curricular_service::start_blockers($projectid));
        $snapshot = json_decode($row->snapshot, true);
        $snapshot['fields']['code']['value'] = 'PSI-9999';
        $DB->set_field('local_crea_curricular', 'snapshot', json_encode($snapshot), ['id' => $row->id]);
        $stored = $DB->get_record('local_crea_curricular', ['id' => $row->id]);
        try {
            curricular_service::model($stored);
            $this->fail('An altered copy was read');
        } catch (rule_exception $e) {
            $this->assertSame('sourcedamaged', $e->rule);
        }
        $this->assertSame(['sourcedamaged'], curricular_service::start_blockers($projectid));
        $data = (new \local_crea\output\syllabus_view($this->f->project(), (int)$this->f->users['di']->id))->export();
        $this->assertNull($data['document']);
        $this->assertContains(get_string('cur_damaged', 'local_crea'), array_column($data['notices'], 'title'));
        $this->assertSame(
            json_encode($snapshot),
            $DB->get_field('local_crea_curricular', 'snapshot', ['id' => $row->id]),
            'The record is kept as it is, not regenerated'
        );

        // The template fixed in the project altered afterwards also blocks.
        $DB->set_field('local_crea_template', 'manifest', '{"altered":true}', ['id' => $this->template->id]);
        $this->assertSame(['sourcedamaged', 'templatedamaged'], curricular_service::start_blockers($projectid));
    }

    /**
     * Syllabus is never called from inside a transaction: the service and the real adapter refuse before
     * the first read (S9-13, Codex H8).
     *
     * Criterios: PA-C02-001B.
     *
     * @covers \local_crea\local\curricular\curricular_service::adopt_package
     * @covers \local_crea\local\syllabus\gateway_syllabus::package
     * @covers \local_crea\local\syllabus\gateway_syllabus::package_file
     */
    public function test_no_syllabus_read_inside_a_transaction(): void {
        global $DB;
        $projectid = (int)$this->f->project->id;
        $DB->update_record('local_crea_project', (object)['id' => $projectid, 'origin' => 'syllabus',
            'requestitemid' => 4401, 'requestcode' => 'SOL-FICT-4401', 'status' => 'programmed']);
        $this->gateway->fix_package(4401);
        $this->setUser($this->f->users['di']);
        $real = new \local_crea\local\syllabus\gateway_syllabus();

        $transaction = $DB->start_delegated_transaction();
        $refused = [];
        foreach (
            [
                fn() => curricular_service::adopt_package($projectid, $this->revision(), 1, (int)$this->template->id, true),
                fn() => $real->package(4401, 0, (int)$this->f->users['di']->id),
                fn() => $real->package_file(4401, 1, ['area' => 'x', 'itemid' => 0, 'filepath' => '/',
                    'filename' => 'x.pdf'], (int)$this->f->users['di']->id),
            ] as $call
        ) {
            try {
                $call();
            } catch (\coding_exception $e) {
                $refused[] = $e->getMessage();
            }
        }
        try {
            $transaction->rollback(new \moodle_exception('error'));
        } catch (\moodle_exception $e) {
            $this->assertFalse($DB->is_transaction_started());
        }
        $this->assertCount(3, $refused);
        $this->assertSame([], $this->gateway->calls, 'Syllabus received no call');
    }
}

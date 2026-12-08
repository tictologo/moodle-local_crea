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

use local_crea\local\design\activity_service;
use local_crea\local\design\evaluation_service;
use local_crea\local\design\module_service;
use local_crea\local\validation\validation_service;
use local_crea\tests\design_fixture;

/**
 * PDF of a fixed copy (DT-2, S16-6): generated at download from the canonical snapshot with the authority of
 * the JSON copy, never stored, never rendered from a damaged copy (RN-010, RF-C03-007). Every datum is
 * fictitious (D7).
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_crea\local\evidence\copy_pdf
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\local_crea\local\evidence\copy_pdf::class)]
final class copy_pdf_test extends \advanced_testcase {
    /** @var design_fixture */
    private design_fixture $f;

    /** @var \stdClass Version 1 of module 1. */
    private \stdClass $version;

    /** @var \stdClass Snapshot file of that version. */
    private \stdClass $file;

    /**
     * Load the fixture.
     */
    public static function setUpBeforeClass(): void {
        global $CFG;
        parent::setUpBeforeClass();
        require_once($CFG->dirroot . '/local/crea/tests/classes/design_fixture.php');
    }

    /**
     * VIR-024 (ficticio) in development; the DI completes module 1 and presents it.
     */
    protected function setUp(): void {
        global $DB;
        parent::setUp();
        $this->resetAfterTest();
        $this->preventResetByRollback();
        $this->f = new design_fixture($this->getDataGenerator());
        $this->f->start();
        $this->setUser($this->f->users['di']);
        $id = (int)$this->f->project->id;
        $uuid = module_service::modules($id)[0]->uuid;
        $lesson = activity_service::save_lesson($id, $this->rev(), $uuid, '', ['title' => 'Lección ficticia',
            'intention' => 'Intención ficticia.', 'hours' => 1600, 'orientation' => 'Orientación ficticia.']);
        activity_service::save_page($id, $this->rev(), $lesson->uuid, '', ['title' => 'Página ficticia',
            'intention' => 'Propósito ficticio.']);
        activity_service::save_activity($id, $this->rev(), $uuid, 'share', '', ['title' => 'Foro ficticio',
            'intention' => 'Intención ficticia.', 'hours' => 1600, 'modkind' => 'forum', 'modality' => 'collaborative',
            'evaluative' => 'formative', 'orientation' => 'Orientación ficticia.', 'criteria' => '', 'weight' => 0]);
        activity_service::save_activity($id, $this->rev(), $uuid, 'demonstrate', '', ['title' => 'Evidencia ficticia',
            'intention' => 'Intención ficticia.', 'hours' => 1600, 'modkind' => 'assign', 'modality' => 'individual',
            'evaluative' => 'summative', 'orientation' => 'Orientación ficticia.', 'criteria' => 'Criterio ficticio.',
            'weight' => 2667]);
        $this->version = validation_service::present_module($id, $this->rev(), $uuid);
        $this->file = $DB->get_record('local_crea_file', ['objecttype' => 'version', 'objectid' => $this->version->id,
            'purpose' => 'snapshot'], '*', MUST_EXIST);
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
     * Whoever may consult the project downloads the PDF of the copy with the name P6 shows; the PDF carries the
     * fingerprint and the whole content and is never stored.
     *
     * Criterios: PA-C03-007A, PA-X-009A.
     *
     * @covers \local_crea\local\evidence\copy_pdf::resolve
     * @covers \local_crea\local\evidence\copy_pdf::render
     * @covers \local_crea\local\evidence\copy_pdf::name
     */
    public function test_pdf_of_presented_copy(): void {
        global $DB;

        foreach (['di', 'expert', 'supervisor', 'leader'] as $who) {
            $this->assertNotNull(copy_pdf::resolve((int)$this->file->id, (int)$this->f->users[$who]->id), $who);
        }
        [$version, $project, $content] = copy_pdf::resolve((int)$this->file->id, (int)$this->f->users['expert']->id);
        $this->assertSame((int)$this->version->id, (int)$version->id);
        $this->assertSame(
            validation_service::copy_name((string)$project->code, 'M1_Diseno', 1),
            copy_pdf::name($version, $project, $content)
        );

        $files = $DB->count_records('files');
        $copies = $DB->count_records('local_crea_file');
        $acts = $DB->count_records('local_crea_act');
        $bytes = copy_pdf::render($version, $project, $content);
        $this->assertStringStartsWith('%PDF-', $bytes);
        // Generated at download only: no file, no copy row, no act (DT-2).
        $this->assertSame($files, $DB->count_records('files'));
        $this->assertSame($copies, $DB->count_records('local_crea_file'));
        $this->assertSame($acts, $DB->count_records('local_crea_act'));

        // Everything the validators saw, with hundredths as units.
        $html = copy_pdf::tree($content);
        $texts = ['Lección ficticia', 'Foro ficticio', 'Evidencia ficticia', 'Criterio ficticio.', format_float(16, 2, true, true)];
        foreach ($texts as $text) {
            $this->assertStringContainsString(s($text), $html, $text);
        }
        $this->assertStringContainsString(format_float(26.67, 2, true, true), $html);
    }

    /**
     * Without authority, from a forged id or from a damaged copy, the PDF answers «not found»; a damaged copy
     * leaves its «file_altered» alert once and is never rendered.
     *
     * Criterios: PA-C03-007B, PA-X-009B.
     *
     * @covers \local_crea\local\evidence\copy_pdf::resolve
     */
    public function test_pdf_refusals(): void {
        global $DB;

        $this->assertNull(copy_pdf::resolve((int)$this->file->id, (int)$this->f->users['nobody']->id));
        $this->assertNull(copy_pdf::resolve((int)$this->file->id, (int)$this->f->users['otherleader']->id));
        $this->assertNull(copy_pdf::resolve((int)$this->file->id + 1000, (int)$this->f->users['di']->id));
        // The document of the adopted source is a cited file of the project, but not a fixed copy.
        $other = $DB->get_record_select('local_crea_file', "purpose <> 'snapshot'", [], '*', IGNORE_MULTIPLE);
        $this->assertNotFalse($other);
        $this->assertNull(copy_pdf::resolve((int)$other->id, (int)$this->f->users['di']->id));

        // A version row whose fingerprint does not match the bytes is not this copy.
        $DB->set_field('local_crea_version', 'sha256', str_repeat('0', 64), ['id' => $this->version->id]);
        $this->assertNull(copy_pdf::resolve((int)$this->file->id, (int)$this->f->users['di']->id));
        $DB->set_field('local_crea_version', 'sha256', $this->version->sha256, ['id' => $this->version->id]);

        // Only the JSON of the version row altered, file and fingerprint intact: the same damaged copy that
        // validation refuses (Codex F7 H6).
        $DB->set_field('local_crea_version', 'snapshot', '{"altered":true}', ['id' => $this->version->id]);
        $this->assertNull(copy_pdf::resolve((int)$this->file->id, (int)$this->f->users['di']->id));
        $DB->set_field('local_crea_version', 'snapshot', $this->version->snapshot, ['id' => $this->version->id]);
        $this->assertNotNull(copy_pdf::resolve((int)$this->file->id, (int)$this->f->users['di']->id));

        // Altered bytes: refused and recorded once.
        $stored = file_store::stored_file($this->file);
        $record = ['contextid' => $stored->get_contextid(), 'component' => 'local_crea', 'filearea' => 'snapshot',
            'itemid' => (int)$this->file->id, 'filepath' => '/', 'filename' => $this->file->filename];
        $stored->delete();
        get_file_storage()->create_file_from_string($record, '{"altered":true}');
        $this->assertNull(copy_pdf::resolve((int)$this->file->id, (int)$this->f->users['expert']->id));
        $this->assertNull(copy_pdf::resolve((int)$this->file->id, (int)$this->f->users['di']->id));
        $this->assertSame(1, $DB->count_records('local_crea_act', ['action' => 'file_altered',
            'objectid' => (int)$this->file->id]));
    }

    /**
     * A component copy keeps its route items as positional lists: the PDF names them and shows hours and weights in
     * units; a structure and a general resource are named as P6 does.
     *
     * Criterios: PA-C03-007A.
     *
     * @covers \local_crea\local\evidence\copy_pdf::tree
     * @covers \local_crea\local\evidence\copy_pdf::name
     */
    public function test_component_copies(): void {
        $id = (int)$this->f->project->id;
        $evaluation = validation_service::component_content($id, 'evaluation');
        $html = copy_pdf::tree($evaluation, '', 'evaluation');
        $this->assertStringContainsString(format_float(26.67, 2, true, true), $html);
        $this->assertStringNotContainsString('>2667<', $html);
        $this->assertStringContainsString(s(get_string('copy_key_contributions', 'local_crea')), $html);
        $presentation = validation_service::component_content($id, 'presentation');
        $html = copy_pdf::tree($presentation, '', 'presentation');
        $this->assertStringContainsString(format_float(16, 2, true, true), $html);
        $this->assertStringNotContainsString('>1600<', $html);

        $project = $this->f->project();
        $structure = (object)['objecttype' => 'structure', 'objectid' => 1, 'version' => 2];
        $this->assertSame(
            validation_service::copy_name((string)$project->code, 'Estructura', 2),
            copy_pdf::name($structure, $project, [])
        );
        $need = (object)['objecttype' => 'need', 'objectid' => 7, 'version' => 1];
        $this->assertSame(
            validation_service::copy_name((string)$project->code, 'Recurso7', 1),
            copy_pdf::name($need, $project, [])
        );
    }

    /**
     * Reading a module in three queries (S20-4) gives exactly the content of the reading by activity, so the
     * fingerprint of every copy already presented stays the same: same order, types and keys, without inactive
     * activities, with contributions to several objectives.
     *
     * Criterios: PA-X-002A.
     *
     * @covers \local_crea\local\validation\validation_service::module_content
     * @covers \local_crea\local\validation\validation_service::component_content
     */
    public function test_content_is_unchanged(): void {
        global $DB;
        $id = (int)$this->f->project->id;
        $module = module_service::modules($id)[0];
        $crea = $this->getDataGenerator()->get_plugin_generator('local_crea');
        $crea->create_transversal(['projectid' => $id, 'statement' => 'Transversal ficticio.']);
        $extra = $crea->create_activity(['moduleid' => $module->id, 'moment' => 'demonstrate', 'modkind' => 'assign',
            'title' => 'Entrega ficticia', 'evaluative' => 'summative', 'weight' => 12.5, 'ot1' => 7]);
        $inactive = $crea->create_activity(['moduleid' => $module->id, 'moment' => 'share', 'title' => 'Retirada ficticia']);
        $DB->set_field('local_crea_activity', 'status', 'retired', ['id' => $inactive->id]);

        $activities = [];
        foreach (activity_service::MOMENTS as $moment) {
            foreach (activity_service::activities((int)$module->id, $moment) as $a) {
                $pages = [];
                foreach (activity_service::pages((int)$a->id) as $page) {
                    $pages[] = ['uuid' => $page->uuid, 'title' => (string)$page->title,
                        'intention' => (string)$page->intention, 'theme' => (string)$page->theme];
                }
                $activities[] = ['uuid' => $a->uuid, 'moment' => $a->moment, 'modkind' => (string)$a->modkind,
                    'title' => (string)$a->title, 'intention' => (string)$a->intention, 'hours' => (int)$a->hours,
                    'orientation' => (string)$a->orientation, 'modality' => (string)$a->modality,
                    'evaluative' => (string)$a->evaluative, 'criteria' => (string)$a->criteria, 'pages' => $pages,
                    'contributions' => activity_service::contributions((int)$a->id)];
            }
        }
        $content = validation_service::module_content($module);
        $this->assertSame(json_encode($activities), json_encode($content['activities']));
        $this->assertNotContains((string)$inactive->uuid, array_column($content['activities'], 'uuid'));

        $evaluation = validation_service::component_content($id, 'evaluation');
        foreach ($evaluation['route'] as $entry) {
            foreach ($entry['items'] as $item) {
                $activity = $DB->get_record('local_crea_activity', ['uuid' => $item[0]], 'id', MUST_EXIST);
                $this->assertSame(json_encode(activity_service::contributions((int)$activity->id)), json_encode($item[4]));
            }
        }
        $this->assertNotEmpty(evaluation_service::objectives($id));
    }
}

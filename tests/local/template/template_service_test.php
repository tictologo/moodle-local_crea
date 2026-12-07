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

namespace local_crea\local\template;

use local_crea\form\template_publish_form;
use local_crea\form\template_withdraw_form;
use local_crea\local\access\access_denied;
use local_crea\local\access\rule_exception;
use local_crea\output\templates_view;
use local_crea\tests\fixture;

/**
 * Versions of institutional template families: prepare, publish and withdraw (RF-C02-004, RN-029).
 *
 * Criterios: PA-C02-004A, PA-C02-004B.
 *
 * @package    local_crea
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_crea\local\template\template_service
 * @covers     \local_crea\form\template_publish_form
 * @covers     \local_crea\form\template_withdraw_form
 * @covers     \local_crea\output\templates_view
 */
#[\PHPUnit\Framework\Attributes\CoversClass(template_service::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(template_publish_form::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(template_withdraw_form::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(templates_view::class)]
final class template_service_test extends \advanced_testcase {
    /** @var fixture */
    private fixture $f;

    /**
     * Load the fixture.
     */
    public static function setUpBeforeClass(): void {
        global $CFG;
        parent::setUpBeforeClass();
        require_once($CFG->dirroot . '/local/crea/tests/classes/fixture.php');
    }

    /**
     * Fictitious cast; services run their own transaction.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->preventResetByRollback();
        $this->f = new fixture($this->getDataGenerator());
    }

    /**
     * Manifest of the fictitious family (D7), as development writes it.
     *
     * @param int $version
     * @param array $changes
     * @return string
     */
    private function manifest(int $version, array $changes = ['Versión ficticia.']): string {
        return json_encode([
            'family' => ['idnumber' => 'FICT-CREA-BASE', 'name' => 'Curso modular CREA (ficticia)'],
            'version' => $version,
            'package' => 'CREA-base-' . $version,
            'kinds' => ['syllabus', 'design', 'delivery'],
            'components' => [['key' => 'curricular', 'name' => 'Registro curricular'],
                ['key' => 'presentation', 'name' => 'Presentación del curso']],
            'changes' => $changes,
        ]);
    }

    /**
     * Acts of a version, oldest first.
     *
     * @param int $templateid
     * @return \stdClass[]
     */
    private function acts(int $templateid): array {
        global $DB;
        return array_values($DB->get_records(
            'local_crea_act',
            ['objecttype' => 'template', 'objectid' => $templateid],
            'id ASC'
        ));
    }

    /**
     * Fixtures of D7 load through the same path as development and are marked as fictitious.
     *
     * Criterios: PA-C02-004B.
     *
     * @covers \local_crea\local\template\template_service::parse_manifest
     */
    public function test_fictitious_family_fixtures(): void {
        global $CFG;
        $files = glob($CFG->dirroot . '/local/crea/tests/fixtures/templates/fict-crea-base-v*.json');
        sort($files);
        $this->assertCount(4, $files);
        foreach ($files as $i => $file) {
            $manifest = template_service::parse_manifest((string)file_get_contents($file));
            $this->assertSame($i, $manifest['version']);
            $this->assertStringContainsString('(ficticia)', $manifest['family']['name']);
        }
    }

    /**
     * Development registers a prepared version; the same package again changes nothing; a different
     * package with a registered or older number is refused (PA-C02-004B: structure only by a new version).
     *
     * Criterios: PA-C02-004B.
     *
     * @covers \local_crea\local\template\template_service::prepare
     */
    public function test_prepare_is_immutable(): void {
        global $DB;
        $admin = (int)get_admin()->id;

        $v1 = template_service::prepare($this->manifest(1), $admin);
        $this->assertSame('prepared', $v1->status);
        $acts = $this->acts((int)$v1->id);
        $this->assertCount(1, $acts);
        $this->assertSame('template_prepare', $acts[0]->action);
        $this->assertSame(template_service::DEVELOPMENT, $acts[0]->func);
        $this->assertSame(hash('sha256', $v1->manifest), $v1->sha256);

        $again = template_service::prepare($this->manifest(1), $admin);
        $this->assertSame((int)$v1->id, (int)$again->id);
        $this->assertCount(1, $this->acts((int)$v1->id), 'Preparing the same package again records nothing');

        foreach (
            [[$this->manifest(1, ['Estructura cambiada.']), 'templateimmutable'],
                [$this->manifest(0), 'templateorder'],
                ['{"family": {}}', 'manifest'],
                [str_replace('"Versi', '["anidado"],"Versi', $this->manifest(5)), 'manifest'],
                [str_replace('"version":5', '"version":99999999', $this->manifest(5)), 'manifest'],
                ['no es json', 'manifest']] as [$json, $rule]
        ) {
            try {
                template_service::prepare($json, $admin);
                $this->fail('Expected rule ' . $rule);
            } catch (rule_exception $e) {
                $this->assertSame($rule, $e->rule);
            }
        }
        $this->assertSame(1, $DB->count_records('local_crea_template'));
        $stored = $DB->get_record('local_crea_template', ['id' => $v1->id]);
        $this->assertSame($v1->manifest, $stored->manifest, 'The registered package never changes');
    }

    /**
     * The leader publishes v2 and then withdraws it; the project keeps v1 and nothing of it changes.
     *
     * Criterios: PA-C02-004A.
     *
     * @covers \local_crea\local\template\template_service::publish
     * @covers \local_crea\local\template\template_service::withdraw
     * @covers \local_crea\local\template\template_service::adoptable
     */
    public function test_publish_and_withdraw_keep_projects(): void {
        global $DB;
        $admin = (int)get_admin()->id;
        $scopeid = (int)$this->f->scopea->id;
        $this->setUser($this->f->users['leader']);

        $v1 = template_service::prepare($this->manifest(1), $admin);
        template_service::publish($scopeid, (int)$v1->id, 'Acta 17 de 2026 (ficticia)', true);
        $DB->set_field('local_crea_project', 'templateid', $v1->id, ['id' => $this->f->project->id]);
        $before = $this->f->project();
        $projectacts = $DB->count_records('local_crea_act', ['projectid' => $this->f->project->id]);

        $v2 = template_service::prepare($this->manifest(2), $admin);
        $published = template_service::publish($scopeid, (int)$v2->id, 'Acta 22 de 2026 (ficticia)', true);
        $this->assertSame('published', $published->status);
        $this->assertSame((int)$this->f->users['leader']->id, (int)$published->publishedby);
        $this->assertSame('Acta 22 de 2026 (ficticia)', $published->publishref);
        $this->assertSame([2, 1], array_map(fn($t) => (int)$t->version, template_service::adoptable()));

        $withdrawn = template_service::withdraw($scopeid, (int)$v2->id, 'Sustituida por una versión posterior (ficticio).');
        $this->assertSame('withdrawn', $withdrawn->status);
        $this->assertSame([1], array_map(fn($t) => (int)$t->version, template_service::adoptable()));

        $acts = $this->acts((int)$v2->id);
        $this->assertSame(['template_prepare', 'template_publish', 'template_withdraw'], array_column($acts, 'action'));
        $this->assertSame('leader', $acts[2]->func);
        $this->assertSame($scopeid, (int)$acts[2]->scopeid);
        $payload = json_decode($acts[2]->payload, true);
        $this->assertSame('published', $payload['before']['status']);
        $this->assertSame('withdrawn', $payload['after']['status']);
        $this->assertSame($v2->manifest, $DB->get_field('local_crea_template', 'manifest', ['id' => $v2->id]));

        // The project keeps v1: no field, revision or act of it changed (RN-029).
        $after = $this->f->project();
        $this->assertEquals($before, $after);
        $this->assertSame($projectacts, $DB->count_records('local_crea_act', ['projectid' => $this->f->project->id]));

        // Withdrawing v1 lists the project that keeps it, and it still keeps it.
        template_service::withdraw($scopeid, (int)$v1->id, 'Retiro ficticio.');
        $acts = $this->acts((int)$v1->id);
        $this->assertSame([(int)$this->f->project->id], json_decode(end($acts)->payload, true)['inuse']);
        $this->assertSame((int)$v1->id, (int)$this->f->project()->templateid);
        $this->assertSame([(int)$this->f->project->id], template_service::in_use((int)$v1->id));
        $this->assertSame([], template_service::adoptable());
    }

    /**
     * Only a leader of a scope publishes or withdraws: the DI, the other functions and the site
     * administrator are refused, and nothing changes.
     *
     * Criterios: PA-C02-004B.
     *
     * @covers \local_crea\local\template\template_service::publish
     */
    public function test_only_leader_publishes(): void {
        global $DB;
        $admin = (int)get_admin()->id;
        $v2 = template_service::prepare($this->manifest(2), $admin);
        $acts = $DB->count_records('local_crea_act');

        foreach (['di', 'expert', 'supervisor', 'ev', 'nobody'] as $key) {
            $this->setUser($this->f->users[$key]);
            foreach ([(int)$this->f->scopea->id, (int)$this->f->scopeb->id] as $scopeid) {
                try {
                    template_service::publish($scopeid, (int)$v2->id, 'Acta (ficticia)', true);
                    $this->fail($key . ' must not publish');
                } catch (access_denied $e) {
                    $this->assertInstanceOf(access_denied::class, $e);
                }
            }
        }
        $this->setAdminUser();
        try {
            template_service::publish((int)$this->f->scopea->id, (int)$v2->id, 'Acta (ficticia)', true);
            $this->fail('The site administrator has no academic authority');
        } catch (access_denied $e) {
            $this->assertInstanceOf(access_denied::class, $e);
        }
        // A leader acts only with the scope he leads.
        $this->setUser($this->f->users['leader']);
        try {
            template_service::withdraw((int)$this->f->scopeb->id, (int)$v2->id, 'Motivo (ficticio).');
            $this->fail('Not the leader of scope B');
        } catch (access_denied $e) {
            $this->assertInstanceOf(access_denied::class, $e);
        }
        $this->assertSame('prepared', $DB->get_field('local_crea_template', 'status', ['id' => $v2->id]));
        $this->assertSame($acts, $DB->count_records('local_crea_act'));
    }

    /**
     * Rules of publication and withdrawal: reference, review, reason, current status and intact package.
     *
     * Criterios: PA-C02-004A, PA-C02-004B.
     *
     * @covers \local_crea\local\template\template_service::publish
     * @covers \local_crea\local\template\template_service::withdraw
     */
    public function test_rules(): void {
        global $DB;
        $admin = (int)get_admin()->id;
        $scopeid = (int)$this->f->scopea->id;
        $this->setUser($this->f->users['leader']);
        $v1 = template_service::prepare($this->manifest(1), $admin);
        $v2 = template_service::prepare($this->manifest(2), $admin);

        $cases = [
            [fn() => template_service::publish($scopeid, (int)$v1->id, '  ', true), 'referencerequired'],
            [fn() => template_service::publish($scopeid, (int)$v1->id, 'Acta (ficticia)', false), 'packagereviewed'],
            [fn() => template_service::withdraw($scopeid, (int)$v1->id, 'Motivo (ficticio).'), 'templatestale'],
            [fn() => template_service::publish($scopeid, 999999, 'Acta (ficticia)', true), 'templatestale'],
        ];
        foreach ($cases as [$call, $rule]) {
            try {
                $call();
                $this->fail('Expected rule ' . $rule);
            } catch (rule_exception $e) {
                $this->assertSame($rule, $e->rule);
            }
        }

        template_service::publish($scopeid, (int)$v1->id, 'Acta (ficticia)', true);
        template_service::withdraw($scopeid, (int)$v1->id, 'Motivo (ficticio).');
        $cases = [
            [fn() => template_service::withdraw($scopeid, (int)$v1->id, ''), 'reasonrequired'],
            [fn() => template_service::publish($scopeid, (int)$v1->id, 'Acta (ficticia)', true), 'templatestale'],
            [fn() => template_service::withdraw($scopeid, (int)$v1->id, 'Otra vez (ficticio).'), 'templatestale'],
        ];
        foreach ($cases as [$call, $rule]) {
            try {
                $call();
                $this->fail('Expected rule ' . $rule);
            } catch (rule_exception $e) {
                $this->assertSame($rule, $e->rule);
            }
        }

        // A package altered outside CREA is never published.
        $DB->set_field('local_crea_template', 'manifest', str_replace('Registro', 'Otro', $v2->manifest), ['id' => $v2->id]);
        try {
            template_service::publish($scopeid, (int)$v2->id, 'Acta (ficticia)', true);
            $this->fail('An altered package must not be published');
        } catch (rule_exception $e) {
            $this->assertSame('templatealtered', $e->rule);
        }
        $this->assertSame('prepared', $DB->get_field('local_crea_template', 'status', ['id' => $v2->id]));
    }

    /**
     * The forms publish and withdraw through the service and the view shows availability, use and acts.
     *
     * Criterios: PA-C02-004A.
     *
     * @covers \local_crea\form\template_publish_form::process_dynamic_submission
     * @covers \local_crea\form\template_withdraw_form::process_dynamic_submission
     * @covers \local_crea\output\templates_view::export_for_template
     */
    public function test_forms_and_view(): void {
        global $DB, $OUTPUT;
        $admin = (int)get_admin()->id;
        $scopeid = (int)$this->f->scopea->id;
        $v1 = template_service::prepare($this->manifest(1), $admin);
        $this->setUser($this->f->users['leader']);

        $form = new template_publish_form(null, null, 'post', '', [], true, template_publish_form::mock_ajax_submit(
            ['scopeid' => $scopeid, 'templateid' => $v1->id, 'reference' => '', 'reviewed' => 0]
        ), true);
        $this->assertNull($form->get_data(), 'Reference and review are required');
        $form = new template_publish_form(null, null, 'post', '', [], true, template_publish_form::mock_ajax_submit(
            ['scopeid' => $scopeid, 'templateid' => $v1->id, 'reference' => 'Acta 17 (ficticia)', 'reviewed' => 1]
        ), true);
        $this->assertNotNull($form->get_data());
        $form->process_dynamic_submission();
        $this->assertSame('published', $DB->get_field('local_crea_template', 'status', ['id' => $v1->id]));
        $DB->set_field('local_crea_project', 'templateid', $v1->id, ['id' => $this->f->project->id]);
        $DB->set_field('local_crea_project', 'templateid', $v1->id, ['id' => $this->f->otherproject->id]);

        $scopes = [$scopeid => $this->f->scopea];
        $data = (new templates_view($this->f->scopea, $scopes, (int)$this->f->users['leader']->id))->export_for_template($OUTPUT);
        $version = $data['families'][0]['versions'][0];
        $this->assertTrue($version['canwithdraw']);
        $this->assertFalse($version['canpublish']);
        $this->assertSame(2, $version['used']['count']);
        $this->assertSame($this->f->project->code, $version['used']['list'], 'Codes only of the scopes the leader reads');
        $this->assertNotSame('', $version['used']['others']);
        $html = $OUTPUT->render_from_template('local_crea/templates_view', $data);
        $this->assertStringContainsString('Acta 17 (ficticia)', $html);
        $this->assertStringContainsString('data-action="local_crea-tplwithdraw"', $html);

        $form = new template_withdraw_form(null, null, 'post', '', [], true, template_withdraw_form::mock_ajax_submit(
            ['scopeid' => $scopeid, 'templateid' => $v1->id, 'reason' => 'Retiro (ficticio).']
        ), true);
        $this->assertNotNull($form->get_data());
        $form->process_dynamic_submission();
        $this->assertSame('withdrawn', $DB->get_field('local_crea_template', 'status', ['id' => $v1->id]));
        $data = (new templates_view($this->f->scopea, $scopes, (int)$this->f->users['leader']->id))->export_for_template($OUTPUT);
        $this->assertCount(3, $data['families'][0]['acts']);
        $this->assertFalse($data['families'][0]['versions'][0]['canwithdraw']);

        // The DI sees no action on a prepared version and cannot open the forms.
        template_service::prepare($this->manifest(2), $admin);
        $this->setUser($this->f->users['di']);
        $data = (new templates_view($this->f->scopea, $scopes, (int)$this->f->users['di']->id))->export_for_template($OUTPUT);
        $this->assertSame(2, $data['families'][0]['versions'][0]['version']);
        $this->assertFalse($data['families'][0]['versions'][0]['canpublish']);
        $this->expectException(access_denied::class);
        $form = new template_withdraw_form(null, null, 'post', '', [], true, template_withdraw_form::mock_ajax_submit(
            ['scopeid' => $scopeid, 'templateid' => $v1->id, 'reason' => 'x']
        ), true);
        $form->process_dynamic_submission();
    }
}

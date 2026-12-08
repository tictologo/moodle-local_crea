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

namespace local_crea;

use local_crea\local\access\access_service;
use local_crea\tests\fixture;

/**
 * Integrity of the functional package: no fictitious value of the prototypes reaches production and
 * no name of the prototypes acts as a permission (RF-X-010, HU-X-010, RN-001, RN-024, RN-029).
 *
 * Criterios: PA-X-010A, PA-X-010B.
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @coversNothing
 */
#[\PHPUnit\Framework\Attributes\CoversNothing]
final class package_integrity_test extends \advanced_testcase {
    /** @var string[] Fictitious canon of the prototypes (P7) that only tests and prototypes may use. */
    private const FICTITIOUS = ['VIR-0', 'INI-00', 'CREA-00', 'FICT-', 'Laura Méndez', 'Carlos Ruiz', 'Andrés Vega',
        'Marta Salazar', 'Sofía Arango', '(ficticio)', '(ficticia)'];

    /**
     * Production files of the plugin: everything but tests, docs and prototypes.
     *
     * @return string[]
     */
    private function production_files(): array {
        global $CFG;
        $root = $CFG->dirroot . '/local/crea';
        $files = [];
        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS));
        foreach ($iterator as $file) {
            $relative = substr($file->getPathname(), strlen($root) + 1);
            if (preg_match('#^(tests|docs|\.git|\.github|\.claude)/#', $relative)) {
                continue;
            }
            if (preg_match('/\.(php|xml|mustache|js|json)$/', $relative)) {
                $files[$relative] = $file->getPathname();
            }
        }
        return $files;
    }

    /**
     * Installing CREA creates no institutional data: no scope, enablement, project, template or
     * availability is invented; production code carries none of the fictitious values.
     *
     * Criterios: PA-X-010A.
     *
     * @coversNothing
     */
    public function test_no_fictitious_values_in_production(): void {
        global $DB;
        $this->resetAfterTest();

        foreach ($DB->get_tables(false) as $table) {
            if (str_starts_with($table, 'local_crea_')) {
                $this->assertSame(0, $DB->count_records($table), "$table starts empty");
            }
        }
        $this->assertNotEmpty($this->production_files());
        foreach ($this->production_files() as $relative => $path) {
            $content = file_get_contents($path);
            foreach (self::FICTITIOUS as $value) {
                $this->assertStringNotContainsString($value, $content, "$relative carries the fictitious value «{$value}»");
            }
        }
    }

    /**
     * A person whose name matches an actor of the prototypes has no authority by that name, and the
     * fictitious data of the tests is labelled as such (D7, rule 6 of CLAUDE.md).
     *
     * Criterios: PA-X-010B.
     *
     * @coversNothing
     */
    public function test_prototype_names_are_not_permissions(): void {
        $this->resetAfterTest();
        $f = new fixture($this->getDataGenerator());
        $namesake = $this->getDataGenerator()->create_user(['firstname' => 'Laura', 'lastname' => 'Méndez (ficticio)']);
        foreach (access_service::actions() as $action) {
            $this->assertFalse(
                access_service::can($action, (int)$f->project->id, (int)$f->scopea->id, (int)$namesake->id),
                "A namesake of the DI cannot $action"
            );
        }
        $this->assertStringContainsString('(ficticia)', $f->scopea->name);
        $this->assertStringContainsString('(ficticio)', $f->project->title);
        foreach ($f->users as $user) {
            $this->assertStringContainsString('(ficticio)', $user->lastname);
        }
    }

    /**
     * Every page or script that answers with the File API loads it itself: Moodle does not load filelib.php for
     * a page, and a missing copy answered with a fatal error instead of «not found» (Antigravity F7, hallazgo 1).
     * lib.php is left out: its callbacks run from pluginfile.php, which loads it.
     *
     * Criterios: PA-X-009B.
     *
     * @coversNothing
     */
    public function test_pages_load_the_file_api(): void {
        global $CFG;
        $root = $CFG->dirroot . '/local/crea';
        $calls = '/\b(send_file|send_file_not_found|send_stored_file|file_get_unused_draft_itemid|file_save_draft_area_files'
            . '|file_prepare_draft_area|file_extension_in_typegroup)\s*\(/';
        $checked = 0;
        $files = array_merge(
            glob($root . '/*.php'),
            glob($root . '/cli/*.php'),
            glob($root . '/docs/revisiones/*.php'),
            glob($root . '/docs/revisiones/*/*.php')
        );
        foreach ($files as $file) {
            if (basename($file) === 'lib.php') {
                continue;
            }
            $code = file_get_contents($file);
            if (!preg_match($calls, $code)) {
                continue;
            }
            $checked++;
            $this->assertMatchesRegularExpression(
                '~require_once\(\$CFG->libdir\s*\.\s*\'/filelib\.php\'\)~',
                $code,
                basename($file) . ' uses the File API without loading filelib.php'
            );
        }
        $this->assertGreaterThan(0, $checked, 'copy.php at least');
    }
}

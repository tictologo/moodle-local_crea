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

namespace local_crea\output;

use local_crea\local\access\access_denied;
use local_crea\local\project\portfolio;
use local_crea\tests\design_fixture;

/**
 * Ficha of a project: identity, scope selector, six tabs and tools of a module (P4, UI-C03-001).
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_crea\output\ficha
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\local_crea\output\ficha::class)]
final class ficha_test extends \advanced_testcase {
    /** @var design_fixture */
    private design_fixture $f;

    /**
     * Load the fixture.
     */
    public static function setUpBeforeClass(): void {
        global $CFG;
        parent::setUpBeforeClass();
        require_once($CFG->dirroot . '/local/crea/tests/classes/design_fixture.php');
    }

    /**
     * Psicología del aprendizaje (ficticio) with three modules, programmed.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->preventResetByRollback();
        $this->f = new design_fixture($this->getDataGenerator());
    }

    /**
     * Ficha of VIR-024 for a person.
     *
     * @param string $who Key of the fixture users.
     * @return ficha
     */
    private function ficha(string $who): ficha {
        $this->setUser($this->f->users[$who]);
        return new ficha($this->f->project(), (int)$this->f->users[$who]->id, new \moodle_url('/local/crea/index.php'), '');
    }

    /**
     * New project without sample content: opening a module, going to an activity moment and back to the
     * integral view keeps the identity and reads the same modules everywhere; nothing is preloaded.
     *
     * Criterios: PA-C03-001A.
     *
     * @covers \local_crea\output\ficha
     */
    public function test_integral_and_module(): void {
        $this->f->start();
        $ficha = $this->ficha('di');
        $back = new \moodle_url('/local/crea/index.php');

        $integral = $ficha->export('sum', null, '', $back, 'Mis proyectos');
        $this->assertTrue($integral['integral']);
        $this->assertCount(6, $integral['tabs']);
        $this->assertSame(
            array_map(fn($k) => get_string('ficha_tab_' . $k, 'local_crea'), array_keys(ficha::TABS)),
            array_column($integral['tabs'], 'label')
        );
        $this->assertSame(['sum', 'syl', 'design', 'prod', 'pub', 'qa'], array_keys(ficha::TABS));
        $this->assertCount(4, $integral['cards']);
        $this->assertTrue($integral['cards'][0]['current']);
        $this->assertSame(design_fixture::MODULES, array_column(array_slice($integral['cards'], 1), 'title'));
        $this->assertStringContainsString(get_string('typology_foundation', 'local_crea'), $integral['cards'][1]['kicker']);
        $this->assertStringContainsString(get_string('ficha_hours', 'local_crea', 48), $integral['cards'][1]['line']);

        $summary = $ficha->summary();
        $this->assertSame(design_fixture::MODULES, array_column($summary['routes'], 'title'));
        $this->assertSame('0 / 3', $summary['indicators'][0]['value']);
        $this->assertSame([], $summary['attention']);

        $key = $integral['cards'][1]['url'];
        $module = $ficha->module(array_column(
            \local_crea\local\design\module_service::read((int)$this->f->project->id),
            'key'
        )[0]);
        $this->assertNotNull($module);
        $this->assertStringContainsString(rawurlencode($module['key']), $key);
        $show = $ficha->module_view($module, 'show');
        $this->assertSame(1, $show['n']);
        $this->assertSame(design_fixture::MODULES[0], $show['title']);
        $this->assertSame(get_string('ficha_m_empty_own', 'local_crea'), $show['moment']['emptytext']);
        $inmodule = $ficha->export('design', $module, '', $back, 'Mis proyectos');
        $this->assertFalse($inmodule['integral']);
        $this->assertTrue($inmodule['cards'][1]['current']);
        $this->assertSame(
            [$integral['code'], $integral['title'], $integral['people']],
            [$inmodule['code'], $inmodule['title'], $inmodule['people']]
        );

        $info = $ficha->module_view($module, 'info')['info'];
        $this->assertStringContainsString('fundamentos del aprendizaje', $info['statement']);
        $this->assertSame('48', $info['hours']);
        $syl = $ficha->module_view($module, 'syl')['syl'];
        $this->assertTrue($syl['hasmodel']);
        $this->assertSame(['Conductismo', 'Cognitivismo'], $syl['themes']);

        // An unknown key is no module: the page falls back to the integral view.
        $this->assertNull($ficha->module('no-existe'));
    }

    /**
     * The illustrative bar is never a global progress: «Vista integral» has no percentage, the summary
     * averages nothing and the Centro de dirección receives no bar.
     *
     * Criterios: PA-C03-001B.
     *
     * @covers \local_crea\output\ficha
     */
    public function test_bar_is_illustrative(): void {
        $this->f->start();
        $ficha = $this->ficha('leader');
        $integral = $ficha->export('sum', null, '', new \moodle_url('/local/crea/index.php'), 'Centro');
        $this->assertFalse($integral['cards'][0]['bar']);
        $this->assertArrayNotHasKey('pct', $integral['cards'][0]);
        foreach (array_slice($integral['cards'], 1) as $card) {
            $this->assertSame(0, $card['pct']);
        }
        $summary = $ficha->summary();
        foreach ($summary['indicators'] as $indicator) {
            $this->assertStringNotContainsString('%', $indicator['value']);
        }
        $this->assertStringNotContainsString('pct', json_encode($summary));
        $row = project_rows::export(
            [(int)$this->f->project->id => $this->f->project()],
            portfolio::cut(),
            'leader',
            new \moodle_url('/local/crea/index.php')
        )[0];
        $this->assertStringNotContainsString('pct', json_encode($row));
        $this->assertStringNotContainsString('pct', json_encode(portfolio::indicators([$this->f->project()], portfolio::cut())));
    }

    /**
     * Only the assigned DI edits (RN-002): others consult with the caption; before the start the ficha
     * says who starts; without authority there is no ficha at all (RN-008).
     *
     * Criterios: PA-C03-001A.
     *
     * @covers \local_crea\output\ficha
     */
    public function test_consultation_and_denial(): void {
        $back = new \moodle_url('/local/crea/index.php');
        $this->f->adopt();
        $programmed = $this->ficha('di')->export('sum', null, '', $back, 'Mis proyectos');
        $this->assertCount(1, $programmed['notices']);
        $this->assertStringContainsString('Laura', $programmed['notices'][0]['who']);
        $this->assertCount(4, $programmed['cards']);

        $this->f->start();
        $di = $this->ficha('di')->export('sum', null, '', $back, 'Mis proyectos');
        $this->assertSame('', $di['consult']);
        $this->assertSame([], $di['notices']);

        $ficha = $this->ficha('expert');
        $expert = $ficha->export('sum', null, '', $back, 'Mis proyectos');
        $this->assertStringContainsString('Laura', $expert['consult']);
        $module = $ficha->module(\local_crea\local\design\module_service::read((int)$this->f->project->id)[0]['key']);
        $this->assertStringContainsString('Laura', $ficha->module_view($module, 'explore')['moment']['emptytext']);

        foreach (['nobody', 'otherleader'] as $who) {
            $this->setUser($this->f->users[$who]);
            try {
                new ficha($this->f->project(), (int)$this->f->users[$who]->id, $back, '');
                $this->fail('No ficha without consult authority');
            } catch (access_denied $e) {
                $this->assertInstanceOf(access_denied::class, $e);
            }
        }
    }

    /**
     * Explora reads the lessons and pages of the module: lessons start collapsed except the one just
     * saved, the DI edits each page directly and the expert only consults; «Información del módulo» sums
     * the route and says who fixed the dedication; the guide reads the orientation of origin.
     *
     * Criterios: PA-C03-002A, PA-C03-002B.
     *
     * @covers \local_crea\output\ficha
     */
    public function test_explore_view(): void {
        $this->f->start();
        $id = (int)$this->f->project->id;
        $module = \local_crea\local\design\module_service::read($id)[0];
        $this->setUser($this->f->users['di']);
        $rev = fn() => (int)$this->f->project()->revision;
        $lesson = \local_crea\local\design\activity_service::save_lesson(
            $id,
            $rev(),
            $module['key'],
            '',
            ['title' => '¿Qué es aprender? (ficticia)', 'intention' => 'Intención', 'hours' => 1200,
            'orientation' => 'Acompaña la discusión (ficticia).']
        );
        foreach (['Uno', 'Dos'] as $title) {
            $page = \local_crea\local\design\activity_service::save_page(
                $id,
                $rev(),
                $lesson->uuid,
                '',
                ['title' => $title, 'intention' => 'I', 'theme' => 'Conductismo']
            );
        }

        $ficha = $this->ficha('di');
        $module = $ficha->module($module['key']);
        $moment = $ficha->module_view($module, 'explore', ['open' => $lesson->uuid, 'sub' => 'pag', 'hl' => $page->uuid])['moment'];
        $this->assertTrue($moment['can']);
        $this->assertTrue($moment['lesson']);
        $this->assertCount(1, $moment['units']);
        $unit = $moment['units'][0];
        $this->assertTrue($unit['open']);
        $this->assertTrue($unit['subpag']);
        $this->assertSame(['01', '02'], array_column($unit['pages'], 'nn'));
        $this->assertSame([false, true], array_column($unit['pages'], 'hl'));
        $this->assertSame(get_string('ficha_m_moment_line', 'local_crea', (object)[
            'count' => get_string('ficha_m_lessons', 'local_crea', 1), 'hours' => '12']), $moment['line']);
        $closed = $ficha->module_view($module, 'explore')['moment']['units'][0];
        $this->assertFalse($closed['open']);

        $info = $ficha->module_view($module, 'info')['info'];
        $this->assertSame('12', $info['sum']);
        $this->assertSame(get_string('ficha_m_missing', 'local_crea', '36'), $info['sumlabel']);
        $this->assertSame('1', $info['tiles'][0]['value']);
        $this->assertTrue($info['canfix']);
        $this->assertFalse($info['fixed']);
        $this->assertSame(get_string('design_state_dev', 'local_crea'), $info['state']);
        $guide = $ficha->design('guide')['modules'][0]['moments'][0]['items'];
        $this->assertSame('Acompaña la discusión (ficticia).', $guide[0]['orientation']);

        $expert = $this->ficha('expert');
        $view = $expert->module_view($expert->module($module['key']), 'explore')['moment'];
        $this->assertFalse($view['can']);
        $this->assertFalse($view['units'][0]['can']);
        $this->assertStringContainsString('Laura', $view['why']);
        $this->assertFalse($expert->module_view($expert->module($module['key']), 'info')['info']['canfix']);
    }
}

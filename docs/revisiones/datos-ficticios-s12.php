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

/**
 * FICTITIOUS data to walk Explora of S12 (P4, UI-C03-002) on a local test site.
 *
 * Only for a local test site, never for production. Everything it creates is fictitious and marked
 * «(ficticia)» or «FICT-» (rule 6 of CLAUDE.md, D7). Run from the Moodle root after the data of S11:
 *
 *     php local/crea/docs/revisiones/datos-ficticios-s11.php
 *     php local/crea/docs/revisiones/datos-ficticios-s12.php
 *
 * The DI fict11_laura designs module 1 of VIR-024 (scope FICT-S11): two lessons of Explora with four pages
 * each, through the same service the ficha uses. Password «Prueba.2026!». Running it twice stops.
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../../../config.php');
require_once($CFG->libdir . '/clilib.php');

use local_crea\local\design\activity_service;
use local_crea\local\design\module_service;

$scope = $DB->get_record('local_crea_scope', ['idnumber' => 'FICT-S11']);
if (!$scope) {
    cli_error('Primero ejecute datos-ficticios-s11.php (ámbito FICT-S11).');
}
$project = $DB->get_record('local_crea_project', ['scopeid' => $scope->id, 'code' => 'VIR-024'], '*', MUST_EXIST);
$module = module_service::modules((int)$project->id)[0];
if (activity_service::count((int)$module->id) > 0) {
    cli_error('Los datos ficticios de S12 ya existen (VIR-024, módulo 1).');
}
\core\session\manager::set_user($DB->get_record('user', ['username' => 'fict11_laura'], '*', MUST_EXIST));
$rev = fn() => (int)$DB->get_field('local_crea_project', 'revision', ['id' => $project->id]);
$lessons = [
    '¿Qué es aprender? (ficticia)' => ['Aprender como cambio (ficticia)', 'Definiciones en contraste (ficticia)',
        'Ejemplos cotidianos (ficticia)', 'Síntesis y pregunta abierta (ficticia)'],
    '¿Cómo aprendemos? (ficticia)' => ['El conductismo en breve (ficticia)', 'El cognitivismo en breve (ficticia)',
        'Comparar enfoques (ficticia)', 'Cierre de la lección (ficticia)'],
];
$themes = activity_service::themes((int)$project->id, (string)$module->uuid);
foreach (array_keys($lessons) as $l => $title) {
    $lesson = activity_service::save_lesson((int)$project->id, $rev(), (string)$module->uuid, '', ['title' => $title,
        'intention' => 'Intención didáctica ficticia de la lección ' . ($l + 1) . '.', 'hours' => 600,
        'orientation' => 'Orientación ficticia para el tutor de la lección ' . ($l + 1) . '.']);
    foreach ($lessons[$title] as $k => $page) {
        activity_service::save_page((int)$project->id, $rev(), $lesson->uuid, '', ['title' => $page,
            'intention' => 'Intención pedagógica ficticia.', 'theme' => $themes[$k % max(1, count($themes))] ?? '']);
    }
}
mtrace('VIR-024 · módulo 1: 2 lecciones con 4 páginas cada una (ficticias).');

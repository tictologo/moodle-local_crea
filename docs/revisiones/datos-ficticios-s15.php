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
 * FICTITIOUS data to walk the transversal design of S15 (P5, UI-C03-003, PA-C03-005A/B, PA-C03-006A/B) on a
 * local test site.
 *
 * Only for a local test site, never for production. Everything it creates is fictitious and marked
 * «(ficticia)» or «FICT-» (rule 6 of CLAUDE.md, D7). Run from the Moodle root after the data of S11 to S14:
 *
 *     php local/crea/docs/revisiones/datos-ficticios-s15.php
 *
 * The DI fict11_laura writes four of the five pages of the presentation of VIR-024 (scope FICT-S11; «¿Cuáles
 * son mis compromisos?» stays pending, the starting point of PA-C03-005A/B) and incorporates two general
 * resources, one for the presentation and one for the whole course. The general orientation of the guide stays
 * pending. Password «Prueba.2026!». Running it twice stops.
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../../../config.php');
require_once($CFG->libdir . '/clilib.php');

use local_crea\local\design\transversal_service;

$scope = $DB->get_record('local_crea_scope', ['idnumber' => 'FICT-S11']);
if (!$scope) {
    cli_error('Primero ejecute datos-ficticios-s11.php a s14 (ámbito FICT-S11).');
}
$project = $DB->get_record('local_crea_project', ['scopeid' => $scope->id, 'code' => 'VIR-024'], '*', MUST_EXIST);
if (transversal_service::component((int)$project->id, 'presentation')) {
    cli_error('Los datos ficticios de S15 ya existen (VIR-024, presentación).');
}
\core\session\manager::set_user($DB->get_record('user', ['username' => 'fict11_laura'], '*', MUST_EXIST));
$rev = fn() => (int)$DB->get_field('local_crea_project', 'revision', ['id' => $project->id]);
$pages = [
    'about' => 'Este curso te invita a comprender cómo aprendemos y a usar las teorías del aprendizaje (ficticio).',
    'goals' => 'En cada módulo exploras lecciones, compartes tu análisis y demuestras lo aprendido (ficticio).',
    'route' => 'La ruta combina Explora, Comparte y Demuestra en cada módulo (ficticio).',
    'support' => 'Tu tutor responde en el foro de dudas en 24 horas hábiles (ficticio).',
];
foreach ($pages as $page => $text) {
    transversal_service::save_page((int)$project->id, $rev(), $page, $text);
}
transversal_service::add_resource((int)$project->id, $rev(), ['title' => 'Video de bienvenida (ficticio)',
    'intention' => 'Presentar el curso y su ruta (ficticio).', 'typology' => 'video', 'origin' => 'own',
    'placement' => 'presentation']);
transversal_service::add_resource((int)$project->id, $rev(), ['title' => 'Banco de lecturas (ficticio)',
    'intention' => 'Reunir las lecturas de todo el curso (ficticio).', 'typology' => 'document', 'origin' => 'curation',
    'placement' => 'course']);
mtrace('VIR-024: presentación con cuatro de cinco páginas y dos recursos generales (ficticios).');

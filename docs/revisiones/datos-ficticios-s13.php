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
 * FICTITIOUS data to walk Comparte and Demuestra of S13 (P4, UI-C03-002) on a local test site.
 *
 * Only for a local test site, never for production. Everything it creates is fictitious and marked
 * «(ficticia)» or «FICT-» (rule 6 of CLAUDE.md, D7). Run from the Moodle root after the data of S11 and S12:
 *
 *     php local/crea/docs/revisiones/datos-ficticios-s11.php
 *     php local/crea/docs/revisiones/datos-ficticios-s12.php
 *     php local/crea/docs/revisiones/datos-ficticios-s13.php
 *
 * The DI fict11_laura designs Comparte and Demuestra of module 1 of VIR-024 (scope FICT-S11): a formative
 * forum and a summative assignment that contributes 26.67 % to the essential objective, through the same
 * service the ficha uses. Password «Prueba.2026!». Running it twice stops.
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
    cli_error('Primero ejecute datos-ficticios-s11.php y datos-ficticios-s12.php (ámbito FICT-S11).');
}
$project = $DB->get_record('local_crea_project', ['scopeid' => $scope->id, 'code' => 'VIR-024'], '*', MUST_EXIST);
$module = module_service::modules((int)$project->id)[0];
if (activity_service::activities((int)$module->id, 'share') || activity_service::activities((int)$module->id, 'demonstrate')) {
    cli_error('Los datos ficticios de S13 ya existen (VIR-024, módulo 1).');
}
\core\session\manager::set_user($DB->get_record('user', ['username' => 'fict11_laura'], '*', MUST_EXIST));
$rev = fn() => (int)$DB->get_field('local_crea_project', 'revision', ['id' => $project->id]);
activity_service::save_activity((int)$project->id, $rev(), (string)$module->uuid, 'share', '', [
    'title' => 'Socialización de experiencias (ficticia)', 'intention' => 'Contrastar perspectivas y experiencias (ficticio).',
    'hours' => 800, 'modkind' => 'forum', 'modality' => 'collaborative', 'evaluative' => 'formative',
    'orientation' => 'Contextualizar la consigna y orientar el contraste de perspectivas (ficticio).', 'weight' => 0]);
activity_service::save_activity((int)$project->id, $rev(), (string)$module->uuid, 'demonstrate', '', [
    'title' => 'Evidencia del objetivo esencial (ficticia)',
    'intention' => 'Aplicar los conceptos a una situación educativa (ficticio).', 'hours' => 1600, 'modkind' => 'assign',
    'modality' => 'individual', 'evaluative' => 'summative',
    'orientation' => 'Contextualizar la evidencia y conservar la rúbrica aprobada (ficticio).',
    'criteria' => 'Coherencia conceptual; aplicación pertinente (ficticios).', 'weight' => 2667]);
mtrace('VIR-024 · módulo 1: un foro formativo en Comparte y una tarea sumativa en Demuestra (26,67 %), ficticios.');

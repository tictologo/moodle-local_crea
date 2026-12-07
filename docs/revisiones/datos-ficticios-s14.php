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
 * FICTITIOUS data to walk the integral assessment matrix 80/20 of S14 (P5, UI-C03-003, PA-C03-004A/B) on a
 * local test site.
 *
 * Only for a local test site, never for production. Everything it creates is fictitious and marked
 * «(ficticia)» or «FICT-» (rule 6 of CLAUDE.md, D7). Run from the Moodle root after the data of S11 to S13:
 *
 *     php local/crea/docs/revisiones/datos-ficticios-s11.php
 *     php local/crea/docs/revisiones/datos-ficticios-s12.php
 *     php local/crea/docs/revisiones/datos-ficticios-s13.php
 *     php local/crea/docs/revisiones/datos-ficticios-s14.php
 *
 * The DI fict11_laura adds a summative evidence to modules 2 and 3 of VIR-024 (scope FICT-S11) and spreads
 * the contributions so that the matrix sums 70 essential + 20 transversal (the starting point of
 * PA-C03-004A/B): raising OE 2 from 20 to 30 in «Contribuciones» makes it consistent. Password
 * «Prueba.2026!». Running it twice stops.
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../../../config.php');
require_once($CFG->libdir . '/clilib.php');

use local_crea\local\design\activity_service;
use local_crea\local\design\evaluation_service;
use local_crea\local\design\module_service;

$scope = $DB->get_record('local_crea_scope', ['idnumber' => 'FICT-S11']);
if (!$scope) {
    cli_error('Primero ejecute datos-ficticios-s11.php, s12 y s13 (ámbito FICT-S11).');
}
$project = $DB->get_record('local_crea_project', ['scopeid' => $scope->id, 'code' => 'VIR-024'], '*', MUST_EXIST);
$modules = module_service::modules((int)$project->id);
$first = activity_service::activities((int)$modules[0]->id, 'demonstrate');
if (!$first) {
    cli_error('Primero ejecute datos-ficticios-s13.php (VIR-024, módulo 1).');
}
if (activity_service::activities((int)$modules[1]->id, 'demonstrate')) {
    cli_error('Los datos ficticios de S14 ya existen (VIR-024, módulos 2 y 3).');
}
\core\session\manager::set_user($DB->get_record('user', ['username' => 'fict11_laura'], '*', MUST_EXIST));
$rev = fn() => (int)$DB->get_field('local_crea_project', 'revision', ['id' => $project->id]);
$transversal = '';
foreach (evaluation_service::objectives((int)$project->id) as $objective) {
    if (!$objective['essential'] && $transversal === '') {
        $transversal = $objective['uuid'];
    }
}
// Module 1: OE 1 25 and OT 1 10.
activity_service::save_contributions(
    (int)$project->id,
    $rev(),
    (string)$first[0]->uuid,
    [(string)$modules[0]->objectiveuuid => 2500, $transversal => 1000]
);
// Modules 2 and 3: OE 20 + OT 5 and OE 25 + OT 5.
foreach ([1 => [2000, 500], 2 => [2500, 500]] as $i => [$ess, $tr]) {
    activity_service::save_activity((int)$project->id, $rev(), (string)$modules[$i]->uuid, 'demonstrate', '', [
        'title' => 'Evidencia del objetivo esencial ' . ($i + 1) . ' (ficticia)',
        'intention' => 'Demostrar el logro del objetivo esencial (ficticio).', 'hours' => 1600, 'modkind' => 'assign',
        'modality' => 'individual', 'evaluative' => 'summative',
        'orientation' => 'Conservar la rúbrica aprobada (ficticio).', 'criteria' => 'Coherencia y pertinencia (ficticios).',
        'weights' => [(string)$modules[$i]->objectiveuuid => $ess, $transversal => $tr]]);
}
mtrace('VIR-024: matriz con 70 esenciales + 20 transversales (ficticia). Sube OE 2 de 20 a 30 para llegar a 80 + 20.');

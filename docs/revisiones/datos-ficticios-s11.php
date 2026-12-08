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
 * FICTITIOUS data to walk the ficha of S11 (P4, UI-C03-001) on a local test site.
 *
 * Only for a local test site, never for production. Everything it creates is fictitious and marked
 * «(ficticio)» or «FICT-» (rule 6 of CLAUDE.md, D7). Run from the Moodle root:
 *
 *     php local/crea/docs/revisiones/datos-ficticios-s11.php
 *
 * Scope FICT-S11 with VIR-024 in development (three modules, started by its DI), VIR-031 programmed with
 * its source adopted (the cards are the proposal) and VIR-038 programmed without source. Users fict11_marta
 * (leader), fict11_laura (DI), fict11_carlos (expert) and fict11_andres (supervisor); password «Prueba.2026!».
 * Running it twice stops without changes.
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../../../config.php');
require_once($CFG->libdir . '/testing/generator/lib.php');
require_once($CFG->libdir . '/filelib.php');
require_once($CFG->dirroot . '/local/crea/tests/generator/lib.php');

use local_crea\local\curricular\curricular_service as cur;
use local_crea\local\project\start_service;
use local_crea\local\template\template_service;

if ($DB->record_exists('local_crea_scope', ['idnumber' => 'FICT-S11'])) {
    cli_error('Los datos ficticios de S11 ya existen (ámbito FICT-S11).');
}
$v1 = $DB->get_record('local_crea_template', ['familyidnumber' => 'FICT-CREA-BASE', 'version' => 1]);
if ($v1 && !in_array($v1->status, ['prepared', 'published'], true)) {
    // The scripts that follow build on version 1 of the fictitious family; a withdrawn version is never published
    // again (RN-029). Stop before writing anything (Antigravity F7).
    cli_error('La versión 1 de la familia ficticia FICT-CREA-BASE está retirada (quizá por el recorrido de S10). '
        . 'Los datos ficticios de S11 a S15 necesitan un sitio sin ese recorrido: ver docs/demostracion.md.');
}

$generator = new testing_data_generator();
$crea = $generator->get_plugin_generator('local_crea');
$day = fn(int $days) => make_timestamp((int)date('Y'), (int)date('n'), (int)date('j') + $days, 0, 0, 0, 'America/Bogota');

$u = [];
foreach (
    ['marta' => ['Marta', 'Salazar (ficticia)'], 'laura' => ['Laura', 'Méndez (ficticia)'],
        'carlos' => ['Carlos', 'Ruiz (ficticio)'], 'andres' => ['Andrés', 'Vega (ficticio)']] as $username => [$first, $last]
) {
    $u[$username] = $generator->create_user(['username' => 'fict11_' . $username, 'password' => 'Prueba.2026!',
        'firstname' => $first, 'lastname' => $last, 'email' => 'fict11_' . $username . '@example.com']);
}
$scope = $crea->create_scope(['name' => 'Facultad de Psicología (ficticia)', 'idnumber' => 'FICT-S11']);
foreach ([['marta', 'leader'], ['laura', 'di'], ['carlos', 'expert'], ['andres', 'supervisor']] as [$who, $func]) {
    $crea->create_enablement(['scopeid' => $scope->id, 'userid' => $u[$who]->id, 'func' => $func]);
}
$template = $DB->get_record('local_crea_template', ['familyidnumber' => 'FICT-CREA-BASE', 'version' => 1]);
if (!$template) {
    $path = $CFG->dirroot . '/local/crea/tests/fixtures/templates/fict-crea-base-v1.json';
    $template = template_service::prepare((string)file_get_contents($path), (int)get_admin()->id);
}
\core\session\manager::set_user($u['marta']);
if ($template->status !== 'published') {
    template_service::publish((int)$scope->id, (int)$template->id, 'Acta 17 de 2026 (ficticia)', true);
}

$minimums = ['unitname' => 'Facultad de Psicología (ficticia)', 'requester' => 'Dirección de programa (ficticia)',
    'purpose' => 'Virtualizar el curso (ficticio).', 'priority' => 'high', 'priorityreason' => 'Cohorte ficticia.',
    'kind' => 'virtualization', 'scopenote' => 'Curso completo (ficticio).', 'syllabusstate' => 'available',
    'assessment' => 'Valoración ficticia.', 'nodependencies' => 1, 'academichours' => 14400];
$p = [];
foreach (
    ['VIR-024' => 'Psicología del aprendizaje (ficticio)', 'VIR-031' => 'Metodología de la investigación (ficticio)',
        'VIR-038' => 'Fundamentos de pedagogía (ficticio)'] as $code => $title
) {
    $p[$code] = $crea->create_project(['scopeid' => $scope->id, 'code' => $code, 'title' => $title, 'origin' => 'manual',
        'status' => 'programmed', 'prevstatus' => 'initiative'] + $minimums);
    foreach (['di' => 'laura', 'expert' => 'carlos', 'supervisor' => 'andres'] as $func => $who) {
        $crea->create_assignment(['projectid' => $p[$code]->id, 'userid' => $u[$who]->id, 'func' => $func]);
    }
    $crea->create_commitment(['projectid' => $p[$code]->id, 'kind' => 'startplanned', 'datecurrent' => $day(-2)]);
    $crea->create_commitment(['projectid' => $p[$code]->id, 'kind' => 'general', 'datecurrent' => $day(60)]);
}

// Laura adopts a manual record for VIR-024 and VIR-031; she starts VIR-024.
\core\session\manager::set_user($u['laura']);
$adopt = function (int $projectid, array $modules) use ($DB, $u, $template) {
    $values = [
        'code' => 'PSI-2104 (ficticio)', 'program' => 'Psicología (ficticio)', 'hours' => '144', 'credits' => '3',
        'general' => 'Comprender cómo se aprende para diseñar experiencias educativas (ficticio).',
        'essentials' => implode("\n", array_column($modules, 0)),
        'transversals' => 'Comunicar ideas con claridad y argumentos (ficticio).',
        'modules' => implode("\n", array_column($modules, 1)),
        'modulehours' => implode("\n", array_column($modules, 2)),
        'bibliography' => "Autora ficticia (2020). Teorías del aprendizaje. Editorial ficticia.",
    ];
    $fields = [];
    foreach (cur::FIELDS as $key => $rule) {
        $fields[$key] = ['value' => $values[$key] ?? '', 'absent' => !isset($values[$key])];
    }
    $draftitemid = file_get_unused_draft_itemid();
    get_file_storage()->create_file_from_string(['contextid' => context_user::instance($u['laura']->id)->id,
        'component' => 'user', 'filearea' => 'draft', 'itemid' => $draftitemid, 'filepath' => '/',
        'filename' => 'Syllabus_ficticio.pdf'], '%PDF-1.4 ficticio');
    $revision = fn() => (int)$DB->get_field('local_crea_project', 'revision', ['id' => $projectid]);
    cur::save_draft($projectid, $revision(), ['docversion' => 'v1 (ficticia)', 'docdate' => make_timestamp(2026, 3, 10),
        'fields' => $fields, 'draftitemid' => $draftitemid]);
    cur::adopt_manual($projectid, $revision(), (int)$template->id, true);
};
$adopt((int)$p['VIR-024']->id, [
    ['Comprender los fundamentos conceptuales y las principales perspectivas teóricas del aprendizaje (ficticio).',
        'Fundamentos del aprendizaje · Conductismo · Cognitivismo · Constructivismo', '48'],
    ['Aplicar teorías del aprendizaje al análisis de situaciones educativas (ficticio).',
        'Aplicación de teorías del aprendizaje · Análisis de casos', '48'],
    ['Diseñar una intervención educativa fundamentada (ficticio).', 'Diseño de una intervención educativa', '48'],
]);
start_service::start((int)$p['VIR-024']->id, (int)$DB->get_field('local_crea_project', 'revision', ['id' => $p['VIR-024']->id]));
$adopt((int)$p['VIR-031']->id, [
    ['Reconocer los fundamentos de la investigación (ficticio).', 'Fundamentos de investigación', '48'],
    ['Formular un diseño metodológico (ficticio).', 'Diseño metodológico', '48'],
]);

mtrace('Datos ficticios de S11 creados: ámbito FICT-S11, VIR-024 (en desarrollo), VIR-031 y VIR-038 (programados).');

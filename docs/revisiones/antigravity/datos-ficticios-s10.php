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
 * FICTITIOUS data for the Antigravity walkthrough of S10 (C02: Syllabus tab, Plantillas and start, vs P3 and P2).
 *
 * Only for a local test site, never for production. Everything it creates is fictitious and marked
 * «(ficticio)» or «FICT-» (rule 6 of CLAUDE.md, D7). It is not part of the plugin package: it lives in
 * docs/ and uses the plugin's test generator and its services. Run from the Moodle root:
 *
 *     php local/crea/docs/revisiones/antigravity/datos-ficticios-s10.php
 *
 * It can run on a site that already has the data of S7 (other scope, other users). Every user gets the
 * password «Prueba.2026!». Running it twice stops without changes.
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../../../../config.php');
require_once($CFG->libdir . '/testing/generator/lib.php');
require_once($CFG->libdir . '/filelib.php');
require_once($CFG->dirroot . '/local/crea/tests/generator/lib.php');

use local_crea\local\curricular\curricular_service as cur;
use local_crea\local\template\template_service;

if ($DB->record_exists('local_crea_scope', ['idnumber' => 'FICT-EDU'])) {
    cli_error('Los datos ficticios de S10 ya existen (ámbito FICT-EDU).');
}

$generator = new testing_data_generator();
$crea = $generator->get_plugin_generator('local_crea');
$day = fn(int $days) => make_timestamp((int)date('Y'), (int)date('n'), (int)date('j') + $days, 0, 0, 0, 'America/Bogota');

$people = [
    'sara' => ['Sara', 'Quintero (ficticio)'],
    'pablo' => ['Pablo', 'Ríos (ficticio)'],
    'rosa' => ['Rosa', 'Cano (ficticio)'],
    'tomas' => ['Tomás', 'Henao (ficticio)'],
    'ines' => ['Inés', 'Duque (ficticio)'],
    'hugo' => ['Hugo', 'Zapata (ficticio)'],
];
$u = [];
foreach ($people as $username => [$first, $last]) {
    $u[$username] = $generator->create_user(['username' => 'fict_' . $username, 'password' => 'Prueba.2026!',
        'firstname' => $first, 'lastname' => $last, 'email' => $username . '@example.com']);
}

$scope = $crea->create_scope(['name' => 'Facultad de Educación (ficticia)', 'idnumber' => 'FICT-EDU']);
$enable = [['sara', 'leader'], ['pablo', 'di'], ['rosa', 'di'], ['tomas', 'expert'], ['ines', 'supervisor'], ['hugo', 'expert']];
foreach ($enable as [$who, $func]) {
    $crea->create_enablement(['scopeid' => $scope->id, 'userid' => $u[$who]->id, 'func' => $func]);
}

// The fictitious template family «Curso modular CREA (ficticia)» v0–v3, registered as development does (D7, S8-6).
$templates = [];
foreach ([0, 1, 2, 3] as $version) {
    $path = $CFG->dirroot . '/local/crea/tests/fixtures/templates/fict-crea-base-v' . $version . '.json';
    $templates[$version] = template_service::prepare((string)file_get_contents($path), (int)get_admin()->id);
}
// The leader publishes v1 and v2 with their act; v0 is withdrawn and v3 stays prepared for the walkthrough.
\core\session\manager::set_user($u['sara']);
template_service::publish((int)$scope->id, (int)$templates[0]->id, 'Acta 12 de 2026 (ficticia)', true);
template_service::withdraw((int)$scope->id, (int)$templates[0]->id, 'Reemplazada por la versión 1 (ficticio).');
template_service::publish((int)$scope->id, (int)$templates[1]->id, 'Acta 17 de 2026 (ficticia)', true);
template_service::publish((int)$scope->id, (int)$templates[2]->id, 'Acta 21 de 2026 (ficticia)', true);

// Programmed projects with every minimum of RF-C01-002 and the three people of the start.
$minimums = ['unitname' => 'Facultad de Educación (ficticia)', 'requester' => 'Dirección de programa (ficticia)',
    'purpose' => 'Virtualizar el curso (ficticio).', 'priority' => 'high', 'priorityreason' => 'Cohorte ficticia.',
    'kind' => 'virtualization', 'scopenote' => 'Curso completo (ficticio).', 'syllabusstate' => 'available',
    'assessment' => 'Valoración ficticia.', 'nodependencies' => 1, 'academichours' => 9600];
$projects = [
    'VIR-031' => ['Didáctica de las ciencias (ficticio)', 'manual', 'pablo'],
    'VIR-035' => ['Evaluación del aprendizaje (ficticio)', 'manual', 'rosa'],
    'VIR-038' => ['Fundamentos de pedagogía (ficticio)', 'syllabus', 'rosa'],
];
$p = [];
foreach ($projects as $code => [$title, $origin, $di]) {
    $record = ['scopeid' => $scope->id, 'code' => $code, 'title' => $title, 'origin' => $origin, 'status' => 'programmed',
        'prevstatus' => 'initiative'] + $minimums;
    if ($origin === 'syllabus') {
        // A request item that Syllabus does not serve on a test site: the tab shows that nothing can be adopted.
        $record += ['requestitemid' => 990001, 'requestcode' => 'SOL-FICT-0001', 'timereceived' => $day(-10),
            'nodependencies' => 0];
    }
    $p[$code] = $crea->create_project($record);
    foreach (['di' => $di, 'expert' => $code === 'VIR-035' ? 'hugo' : 'tomas', 'supervisor' => 'ines'] as $func => $who) {
        $crea->create_assignment(['projectid' => $p[$code]->id, 'userid' => $u[$who]->id, 'func' => $func]);
    }
    $crea->create_commitment(['projectid' => $p[$code]->id, 'kind' => 'startplanned', 'datecurrent' => $day(-2)]);
    $crea->create_commitment(['projectid' => $p[$code]->id, 'kind' => 'general', 'datecurrent' => $day(60)]);
}
// VIR-038 has an open dependency that impedes the start (RF-C01-003).
$crea->create_dependency(['projectid' => $p['VIR-038']->id, 'statement' => 'Aprobación del consejo de facultad (ficticia)',
    'impediment' => 1]);

// VIR-035: Rosa already adopted version 1 of the manual record with template v1, so that she can correct it,
// incorporate a new document, adopt the newer template v2 and start.
\core\session\manager::set_user($u['rosa']);
$fields = [];
$values = [
    'code' => 'EDU-2204', 'program' => 'Licenciatura en Educación (ficticia)', 'hours' => '96', 'credits' => '2',
    'justification' => 'Justificación ficticia del curso.', 'general' => 'Objetivo general ficticio.',
    'essentials' => "Comprender los enfoques de evaluación (ficticio).\nDiseñar instrumentos de evaluación (ficticio).",
    'transversals' => '', 'modules' => "Enfoques de evaluación · Evaluación formativa\nInstrumentos · Rúbricas y listas",
    'modulehours' => "40\n56", 'methodology' => 'Metodología ficticia.', 'evaluation' => 'Evaluación ficticia.',
    'bibliography' => 'Autora ficticia (2026). Evaluar para aprender.',
];
foreach ($values as $key => $value) {
    $fields[$key] = ['value' => $value, 'absent' => $key === 'transversals'];
}
$draftitemid = file_get_unused_draft_itemid();
get_file_storage()->create_file_from_string(['contextid' => context_user::instance($u['rosa']->id)->id,
    'component' => 'user', 'filearea' => 'draft', 'itemid' => $draftitemid, 'filepath' => '/',
    'filename' => 'Syllabus_EDU-2204_ficticio.pdf'], file_get_contents($CFG->dirroot .
    '/local/crea/tests/fixtures/curricular/syllabus_ficticio.pdf'));
$projectid = (int)$p['VIR-035']->id;
$revision = fn() => (int)$DB->get_field('local_crea_project', 'revision', ['id' => $projectid]);
cur::save_draft($projectid, $revision(), ['docversion' => 'Acuerdo 09 de 2026 · versión 1 (ficticio)',
    'docdate' => $day(-40), 'fields' => $fields, 'draftitemid' => $draftitemid]);
cur::adopt_manual($projectid, $revision(), (int)$templates[1]->id, true);

mtrace('Datos ficticios de S10 creados en FICT-EDU. Usuarios fict_sara (líder), fict_pablo y fict_rosa (DI), '
    . 'fict_tomas y fict_hugo (expertos), fict_ines (supervisora). Contraseña: Prueba.2026!');

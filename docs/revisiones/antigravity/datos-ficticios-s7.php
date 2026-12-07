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
 * FICTITIOUS data for the Antigravity walkthrough of S7 (Centro de dirección vs P1 and P2).
 *
 * Only for a local test site, never for production. Everything it creates is fictitious and marked
 * «(ficticio)» or «FICT-» (rule 6 of CLAUDE.md). It is not part of the plugin package: it lives in
 * docs/ and uses the plugin's test generator. Run from the Moodle root:
 *
 *     php local/crea/docs/revisiones/antigravity/datos-ficticios-s7.php
 *
 * Every user gets the password «Prueba.2026!». Running it twice stops without changes.
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../../../../config.php');
require_once($CFG->libdir . '/testing/generator/lib.php');
require_once($CFG->dirroot . '/local/crea/tests/generator/lib.php');

if ($DB->record_exists('local_crea_scope', ['idnumber' => 'FICT-DEP'])) {
    cli_error('Los datos ficticios ya existen (ámbito FICT-DEP).');
}

$generator = new testing_data_generator();
$crea = $generator->get_plugin_generator('local_crea');
$day = fn(int $days) => make_timestamp((int)date('Y'), (int)date('n'), (int)date('j') + $days, 0, 0, 0, 'America/Bogota');

$people = [
    'marta' => ['Marta', 'Salazar (ficticio)'],
    'andres' => ['Andrés', 'Vega (ficticio)'],
    'laura' => ['Laura', 'Méndez (ficticio)'],
    'diego' => ['Diego', 'Torres (ficticio)'],
    'carlos' => ['Carlos', 'Ruiz (ficticio)'],
    'ana' => ['Ana', 'Gil (ficticio)'],
    'jorge' => ['Jorge', 'Peña (ficticio)'],
    'natalia' => ['Natalia', 'López (ficticio)'],
    'julian' => ['Julián', 'Mora (ficticio)'],
];
$u = [];
foreach ($people as $username => [$first, $last]) {
    $u[$username] = $generator->create_user(['username' => 'fict_' . $username, 'password' => 'Prueba.2026!',
        'firstname' => $first, 'lastname' => $last, 'email' => $username . '@example.com']);
}

$scope = $crea->create_scope(['name' => 'Departamento de Formación (ficticio)', 'idnumber' => 'FICT-DEP']);
$enable = [
    ['marta', 'leader'], ['andres', 'supervisor'], ['laura', 'di'], ['diego', 'di'], ['carlos', 'expert'],
    ['ana', 'expert'], ['jorge', 'expert'], ['jorge', 'supervisor'], ['natalia', 'ev'],
];
foreach ($enable as [$who, $func]) {
    $crea->create_enablement(['scopeid' => $scope->id, 'userid' => $u[$who]->id, 'func' => $func]);
}
// Declared availability of three people; the others stay «No declarado» (PA-C01-008B).
foreach (
    [
        'laura' => 'Disponible para revisar nuevas asignaciones (ficticio).',
        'diego' => 'Sin disponibilidad adicional hasta el 18 dic (ficticio).',
        'ana' => 'Reuniones de validación: martes y jueves (ficticio).',
    ] as $who => $text
) {
    $DB->set_field('local_crea_enablement', 'availability', $text, ['scopeid' => $scope->id, 'userid' => $u[$who]->id]);
    $DB->set_field('local_crea_enablement', 'declaredby', $u[$who]->id, ['scopeid' => $scope->id, 'userid' => $u[$who]->id]);
    $DB->set_field('local_crea_enablement', 'recordedby', $u['marta']->id, ['scopeid' => $scope->id, 'userid' => $u[$who]->id]);
    $DB->set_field('local_crea_enablement', 'timedeclared', $day(-2), ['scopeid' => $scope->id, 'userid' => $u[$who]->id]);
}

$projects = [
    'INI-001' => ['Introducción a la inteligencia artificial (ficticio)', 'initiative', 'active', []],
    'CREA-002' => ['Comunicación escrita (ficticio)', 'development', 'active',
        ['di' => 'laura', 'expert' => 'carlos', 'supervisor' => 'andres']],
    'CREA-003' => ['Ética profesional (ficticio)', 'programmed', 'active',
        ['di' => 'diego', 'expert' => 'ana', 'supervisor' => 'andres']],
    'CREA-004' => ['Pensamiento crítico (ficticio)', 'development', 'active',
        ['di' => 'laura', 'expert' => 'jorge', 'supervisor' => 'jorge']],
    'CREA-006' => ['Fundamentos de investigación (ficticio)', 'development', 'suspended',
        ['di' => 'diego', 'expert' => 'carlos', 'supervisor' => 'andres']],
    'CREA-007' => ['Didáctica general (ficticio)', 'received', 'active',
        ['di' => 'laura', 'expert' => 'ana', 'supervisor' => 'andres', 'ev' => 'natalia']],
];
$p = [];
foreach ($projects as $code => [$title, $status, $mgmt, $assign]) {
    $p[$code] = $crea->create_project(['scopeid' => $scope->id, 'code' => $code, 'title' => $title, 'status' => $status,
        'mgmtstate' => $mgmt, 'prevstatus' => $mgmt === 'active' ? null : $status, 'priority' => 'medium',
        'unitname' => 'Unidad ficticia', 'requester' => 'Dirección ficticia', 'purpose' => 'Propósito ficticio.',
        'academichours' => 4800]);
    foreach ($assign as $func => $who) {
        $record = ['projectid' => $p[$code]->id, 'userid' => $u[$who]->id, 'func' => $func];
        if ($code === 'CREA-004' && in_array($func, ['expert', 'supervisor'], true)) {
            // Jorge combines expert and supervisor with registered competence (RN-006, D6).
            $record += ['combined' => 1, 'competence' => 'Magíster en educación (ficticio).'];
        }
        $crea->create_assignment($record);
    }
    if ($status !== 'initiative') {
        $crea->create_commitment(['projectid' => $p[$code]->id, 'kind' => 'startplanned', 'datecurrent' => $day(-30)]);
        $crea->create_commitment(['projectid' => $p[$code]->id, 'kind' => 'general',
            'datecurrent' => $code === 'CREA-004' ? $day(-3) : $day(20)]);
    }
}

// Pending requests: suspension asked by the DI of CREA-002 and a date change of CREA-004 (P2 DEC-001 and DEC-003).
$crea->create_decision(['projectid' => $p['CREA-002']->id, 'kind' => 'suspend', 'proposerid' => $u['laura']->id,
    'reason' => 'La experta pide esperar la actualización de un insumo institucional (ficticio).',
    'payload' => json_encode(['proposal' => 'Suspender y conservar las fechas vigentes (ficticio).', 'files' => []])]);
$crea->create_decision(['projectid' => $p['CREA-004']->id, 'kind' => 'general', 'proposerid' => $u['laura']->id,
    'reason' => 'Retraso en la entrega del syllabus por la unidad (ficticio).', 'targetdate' => $day(15),
    'payload' => json_encode(['proposal' => '', 'current' => $day(-3), 'original' => $day(-3)])]);

mtrace('Datos ficticios creados. Usuarios fict_marta (líder), fict_andres (supervisor), fict_laura y fict_diego (DI), '
    . 'fict_carlos, fict_ana y fict_jorge (expertos; Jorge también supervisor), fict_natalia (EV), fict_julian (sin habilitación). '
    . 'Contraseña: Prueba.2026!');

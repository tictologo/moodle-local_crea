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
 * FICTITIOUS expediente for the upgrade test (PA-X-005A/B, S21): an approved module, a presented module with an
 * open blocking observation, a stored source file, pending items and an authorised change of structure that is
 * applied only after the upgrade.
 *
 * Only for a disposable test site, never for production: everything is fictitious (rule 6 of CLAUDE.md, D7).
 * tests/upgrade/run.sh copies it into an earlier version of the plugin (S19 and later) and runs it there:
 *
 *     php local/crea/tests/upgrade/seed.php
 *
 * With --start (versions from S10) it only adopts the source and starts the development.
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// phpcs:disable moodle.Files.LineLength

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../../../config.php');
require_once($CFG->libdir . '/clilib.php');
require_once($CFG->libdir . '/filelib.php');
require_once($CFG->libdir . '/testing/generator/lib.php');
require_once(__DIR__ . '/stub.php');
require_once($CFG->dirroot . '/local/crea/tests/classes/design_fixture.php');

use local_crea\local\design\activity_service;
use local_crea\local\design\module_service;
use local_crea\local\structure\structure_service;
use local_crea\local\validation\observation_service;
use local_crea\local\validation\validation_service;

[$options] = cli_get_params(['start' => false]);
if ($DB->record_exists('local_crea_scope', ['idnumber' => 'FICT-PSI'])) {
    cli_error('El expediente ficticio de la prueba de actualización ya existe (ámbito FICT-PSI).');
}

$generator = new testing_data_generator();
$crea = $generator->get_plugin_generator('local_crea');
$f = new \local_crea\tests\design_fixture($generator);
$f->start();
$id = (int)$f->project->id;
if ($options['start']) {
    // Versions before S11 (2026120708) keep no modules: the upgrade creates them from the adopted source (S11-2).
    cli_writeln('Proyecto ficticio ' . $f->project->code . ' (id ' . $id . ') en desarrollo.');
    exit(0);
}
$rev = fn() => (int)$f->project()->revision;
$as = fn(string $who) => \core\session\manager::set_user($f->users[$who]);
$modules = module_service::modules($id);

// Modules 1 and 2 with a complete design; module 1 presented, with the conformity of the expert and of the supervisor
// (approved by rule).
$as('di');
foreach ([0, 1] as $i) {
    $uuid = $modules[$i]->uuid;
    $lesson = activity_service::save_lesson($id, $rev(), $uuid, '', ['title' => 'Lección ficticia ' . ($i + 1),
        'intention' => 'Intención ficticia.', 'hours' => 1600, 'orientation' => 'Orientación ficticia.']);
    activity_service::save_page($id, $rev(), $lesson->uuid, '', ['title' => 'Página ficticia',
        'intention' => 'Propósito ficticio.']);
    activity_service::save_activity($id, $rev(), $uuid, 'share', '', ['title' => 'Foro ficticio',
        'intention' => 'Intención ficticia.', 'hours' => 1600, 'modkind' => 'forum', 'modality' => 'collaborative',
        'evaluative' => 'formative', 'orientation' => 'Orientación ficticia.', 'criteria' => '', 'weight' => 0]);
    activity_service::save_activity($id, $rev(), $uuid, 'demonstrate', '', ['title' => 'Evidencia ficticia',
        'intention' => 'Intención ficticia.', 'hours' => 1600, 'modkind' => 'assign', 'modality' => 'individual',
        'evaluative' => 'summative', 'orientation' => 'Orientación ficticia.', 'criteria' => 'Criterio ficticio.',
        'weight' => 2667]);
}
$crea->create_need(['projectid' => $id, 'moduleid' => $modules[0]->id, 'title' => 'Video ficticio',
    'characterization' => 'Caracterización ficticia.']);
$v1 = validation_service::present_module($id, $rev(), $modules[0]->uuid);
$as('expert');
validation_service::conform_module($id, $rev(), (int)$v1->id, 'disc', 'Conformidad ficticia.');
$as('supervisor');
$approved = validation_service::conform_module($id, $rev(), (int)$v1->id, 'ped', 'Conformidad ficticia.');
if (($approved['version']->status ?? '') !== 'approved') {
    cli_error('El módulo 1 ficticio no quedó aprobado.');
}

// Module 2: presented, with an open blocking observation of the supervisor.
$as('di');
validation_service::present_module($id, $rev(), $modules[1]->uuid);
$as('supervisor');
observation_service::register($id, $rev(), 'module:' . $modules[1]->uuid, ['category' => 'ped',
    'severity' => 'blocking', 'statement' => 'Observación ficticia.', 'evidence' => 'Evidencia ficticia.']);

// An authorised change of structure, applied after the upgrade: modules 2 and 3 exchange their places.
$as('di');
$rows = [];
foreach ($modules as $i => $module) {
    $rows[] = ['origin' => $module->uuid, 'title' => $module->title, 'hours' => (int)$module->hours,
        'position' => [1, 3, 2][$i], 'retire' => false];
}
$request = structure_service::propose($id, $rev(), $rows, 'Motivo ficticio.', 'Inventario ficticio.', 'Sin impacto ficticio.');
$as('supervisor');
structure_service::decide($id, $rev(), (int)$request->id, true, 'Autorizada (ficticia).');

\core\session\manager::set_user(get_admin());
$counts = [];
foreach (['local_crea_act', 'local_crea_version', 'local_crea_file', 'local_crea_observation', 'local_crea_pending'] as $table) {
    $counts[] = $table . '=' . $DB->count_records($table);
}
cli_writeln('Expediente ficticio ' . $f->project->code . ' (id ' . $id . '): ' . implode(', ', $counts));

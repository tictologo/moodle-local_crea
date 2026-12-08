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
 * Checks of the installed plugin after a clean installation or an upgrade (PA-X-005A/B, S21). Runs with the current
 * version of the plugin:
 *
 *     php local/crea/tests/upgrade/verify.php --clean
 *     php local/crea/tests/upgrade/verify.php --upgraded [--approved=1] [--apply]
 *     php local/crea/tests/upgrade/verify.php --pending
 *
 * --clean: nothing of the plugin is loaded as institutional data and no course is created.
 * --upgraded: the upgrade finished, every fixed copy and stored file is intact, approvals stand and every person
 * with a current assignment still consults the project; with --apply the DI applies and checks the authorised change
 * of structure of the fictitious expediente.
 * --pending: the upgrade did not finish: Moodle still asks for it and the plugin version is not the new one.
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../../../config.php');
require_once($CFG->libdir . '/clilib.php');
require_once($CFG->libdir . '/ddllib.php');

use local_crea\local\access\access_service;
use local_crea\local\evidence\file_store;
use local_crea\local\evidence\snapshot;
use local_crea\local\structure\structure_service;

[$options] = cli_get_params(
    ['clean' => false, 'upgraded' => false, 'pending' => false, 'approved' => 0, 'apply' => false, 'help' => false],
    ['h' => 'help']
);
if ($options['help'] || !($options['clean'] || $options['upgraded'] || $options['pending'])) {
    cli_writeln('Uso: verify.php --clean | --upgraded [--approved=N] [--apply] | --pending');
    exit(0);
}

$errors = [];
$plugin = new stdClass();
require($CFG->dirroot . '/local/crea/version.php');
$installed = (int)get_config('local_crea', 'version');

if ($options['pending']) {
    // PA-X-005B: a failed upgrade never declares itself done.
    if ($installed >= (int)$plugin->version) {
        $errors[] = "La versión instalada {$installed} ya es la nueva ({$plugin->version}).";
    }
    if (!moodle_needs_upgrading()) {
        $errors[] = 'Moodle no pide terminar la actualización.';
    }
    cli_writeln("Actualización pendiente: instalada {$installed}, nueva {$plugin->version}.");
}

if ($options['clean'] || $options['upgraded']) {
    // The schema of the plugin is the one of install.xml: tables, columns and indexes (Codex F7 H5).
    $xmldb = new xmldb_file($CFG->dirroot . '/local/crea/db/install.xml');
    if (!$xmldb->loadXMLStructure()) {
        $errors[] = 'No se pudo leer db/install.xml.';
    } else {
        $diff = $DB->get_manager()->check_database_schema($xmldb->getStructure(), ['extratables' => false]);
        foreach ($diff as $table => $problems) {
            foreach ($problems as $problem) {
                $errors[] = "Esquema distinto de install.xml en {$table}: {$problem}";
            }
        }
        cli_writeln('Esquema comparado con install.xml: ' . ($diff ? count($diff) . ' tablas distintas.' : 'igual.'));
    }
    if ($installed !== (int)$plugin->version) {
        $errors[] = "La versión instalada es {$installed} y no {$plugin->version}.";
    }
    if (moodle_needs_upgrading()) {
        $errors[] = 'Moodle todavía pide una actualización.';
    }
}

if ($options['clean']) {
    // PA-X-005A: a clean installation loads no demo nor institutional data and exposes no course.
    foreach ($DB->get_tables(false) as $table) {
        if (strpos($table, 'local_crea_') === 0 && $DB->count_records($table)) {
            $errors[] = "La instalación dejó filas en {$table}.";
        }
    }
    if ($DB->count_records('course') !== 1) {
        $errors[] = 'La instalación creó cursos.';
    }
    if ($DB->record_exists('files', ['component' => 'local_crea'])) {
        $errors[] = 'La instalación guardó archivos del plugin.';
    }
    // Only the archetypes of db/access.php hold capabilities: never guests or students.
    $sql = "SELECT DISTINCT r.archetype
              FROM {role_capabilities} rc
              JOIN {role} r ON r.id = rc.roleid
             WHERE rc.capability LIKE ? AND rc.permission = ?";
    $archetypes = $DB->get_fieldset_sql($sql, ['local/crea:%', CAP_ALLOW]);
    foreach (array_intersect($archetypes, ['guest', 'student', 'frontpage']) as $archetype) {
        $errors[] = "El arquetipo {$archetype} recibe permisos del plugin.";
    }
    cli_writeln('Instalación limpia: ' . count($DB->get_records('capabilities', ['component' => 'local_crea']))
        . ' capacidades, ningún dato institucional ni curso.');
}

if ($options['upgraded']) {
    $versions = $DB->get_records('local_crea_version', null, 'id');
    foreach ($versions as $version) {
        if (!snapshot::verify($version)) {
            $errors[] = "La copia fija {$version->id} ({$version->objecttype} {$version->objectid} v{$version->version}) "
                . 'no coincide con su huella.';
        }
    }
    $files = $DB->get_records('local_crea_file', null, 'id');
    foreach ($files as $file) {
        if (!file_store::intact($file)) {
            $errors[] = "El archivo {$file->id} ({$file->filename}) no está íntegro.";
        }
    }
    // Every project whose development was started keeps its modules (created by the upgrade from S11 on, S11-2).
    // The fictitious data also hold projects put in a stage by the generator, without the act of the start.
    $started = $DB->get_records_sql(
        "SELECT p.* FROM {local_crea_project} p
          WHERE EXISTS (SELECT 1 FROM {local_crea_act} a WHERE a.projectid = p.id AND a.action = 'start_development')"
    );
    foreach ($started as $project) {
        if (!$DB->record_exists('local_crea_module', ['projectid' => $project->id])) {
            $errors[] = "El proyecto {$project->code} está en desarrollo y no tiene módulos.";
        }
    }
    $approved = $DB->count_records('local_crea_version', ['status' => 'approved']);
    if ($approved < (int)$options['approved']) {
        $errors[] = "Hay {$approved} versiones aprobadas y se esperaban {$options['approved']}.";
    }
    $assignments = $DB->get_records_select('local_crea_assignment', 'timeend = 0', null, 'id');
    $consults = 0;
    foreach ($assignments as $assignment) {
        $user = $DB->get_record('user', ['id' => $assignment->userid]);
        if (!$user || $user->deleted || $user->suspended) {
            continue;
        }
        \core\session\manager::set_user($user);
        if (!access_service::can('consult', (int)$assignment->projectid)) {
            $errors[] = "{$user->username} ({$assignment->func}) ya no consulta el proyecto {$assignment->projectid}.";
        } else {
            $consults++;
        }
    }
    cli_writeln(count($versions) . ' copias fijas y ' . count($files) . " archivos íntegros, {$approved} versiones "
        . 'aprobadas, ' . count($started) . " proyectos iniciados con módulos, {$consults} asignaciones vigentes que "
        . 'siguen consultando su proyecto.');

    if ($options['apply']) {
        // The expediente keeps working: the DI applies and checks the change authorised before the upgrade.
        $scope = $DB->get_record('local_crea_scope', ['idnumber' => 'FICT-PSI'], '*', MUST_EXIST);
        $project = $DB->get_record('local_crea_project', ['scopeid' => $scope->id], '*', MUST_EXIST);
        $request = structure_service::current((int)$project->id);
        $di = $DB->get_record_sql(
            "SELECT u.* FROM {user} u JOIN {local_crea_assignment} a ON a.userid = u.id
              WHERE a.projectid = ? AND a.func = 'di' AND a.timeend = 0",
            [$project->id],
            MUST_EXIST
        );
        \core\session\manager::set_user($di);
        $rev = fn() => (int)$DB->get_field('local_crea_project', 'revision', ['id' => $project->id]);
        $request = structure_service::apply((int)$project->id, $rev(), (int)$request->id, 'Constancia ficticia.');
        $request = structure_service::check((int)$project->id, $rev(), (int)$request->id, 'Comprobación ficticia.');
        if ($request->status !== 'checked') {
            $errors[] = 'El cambio de estructura autorizado no se pudo aplicar y comprobar.';
        }
        foreach (structure_service::history((int)$project->id) as $item) {
            if (!snapshot::verify($item['version'])) {
                $errors[] = 'La copia de la estructura anterior no coincide con su huella.';
            }
        }
        cli_writeln("Cambio de estructura {$project->code} aplicado y comprobado después de actualizar.");
    }
}

\core\session\manager::set_user(get_admin());
if ($errors) {
    foreach ($errors as $error) {
        cli_problem('  ✗ ' . $error);
    }
    cli_error(count($errors) . ' comprobaciones fallidas.');
}
cli_writeln('Comprobaciones superadas.');

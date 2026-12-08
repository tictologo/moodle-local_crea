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
 * State of the expedientes before and after an upgrade (PA-X-005A/B, S21): it dumps every row of every local_crea
 * table, the stored files of the plugin, its capabilities in the roles and the courses of the site, and compares two
 * dumps. It only reads through the DML API, so it runs on any earlier version of the plugin.
 *
 *     php local/crea/tests/upgrade/state.php --dump=/tmp/before.json
 *     php local/crea/tests/upgrade/state.php --compare=/tmp/before.json,/tmp/after.json [--allow=local_crea_module]
 *
 * The comparison fails (exit 1) when a table, a row or the value of a column that existed before is missing or
 * different afterwards, or when a table not named in --allow gained rows. New tables and new columns are reported.
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../../../config.php');
require_once($CFG->libdir . '/clilib.php');

[$options] = cli_get_params(['dump' => '', 'compare' => '', 'allow' => '', 'help' => false], ['h' => 'help']);
if ($options['help'] || ($options['dump'] === '' && $options['compare'] === '')) {
    cli_writeln('Uso: state.php --dump=archivo.json | --compare=antes.json,despues.json [--allow=tabla,tabla]');
    exit(0);
}

if ($options['dump'] !== '') {
    $state = ['tables' => [], 'files' => [], 'capabilities' => [], 'courses' => 0, 'version' => null];
    foreach ($DB->get_tables(false) as $table) {
        if (strpos($table, 'local_crea_') !== 0) {
            continue;
        }
        $rows = [];
        foreach ($DB->get_recordset($table, null, 'id') as $row) {
            $rows[(string)$row->id] = array_map(fn($v) => $v === null ? null : (string)$v, (array)$row);
        }
        $state['tables'][$table] = $rows;
    }
    ksort($state['tables']);
    foreach ($DB->get_records('files', ['component' => 'local_crea'], 'id') as $file) {
        $stored = get_file_storage()->get_file_instance($file);
        $state['files'][(string)$file->id] = [
            'contenthash' => $file->contenthash,
            'path' => implode('/', [$file->contextid, $file->filearea, $file->itemid, $file->filepath . $file->filename]),
            'readable' => $file->filename === '.' || sha1($stored->get_content()) === $file->contenthash,
        ];
    }
    $sql = "SELECT rc.id, r.shortname, rc.capability, rc.permission
              FROM {role_capabilities} rc
              JOIN {role} r ON r.id = rc.roleid
             WHERE rc.capability LIKE ?
          ORDER BY rc.id";
    foreach ($DB->get_records_sql($sql, ['local/crea:%']) as $cap) {
        $state['capabilities'][] = $cap->shortname . ' ' . $cap->capability . ' ' . $cap->permission;
    }
    sort($state['capabilities']);
    $state['courses'] = $DB->count_records('course');
    $state['version'] = get_config('local_crea', 'version');
    file_put_contents($options['dump'], json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    $rows = array_sum(array_map('count', $state['tables']));
    cli_writeln("Estado de local_crea {$state['version']}: " . count($state['tables']) . " tablas, {$rows} filas, "
        . count($state['files']) . ' archivos, ' . count($state['capabilities']) . ' permisos de rol.');
    exit(0);
}

[$beforefile, $afterfile] = array_pad(explode(',', $options['compare']), 2, '');
$before = json_decode((string)file_get_contents($beforefile), true);
$after = json_decode((string)file_get_contents($afterfile), true);
if (!is_array($before) || !is_array($after)) {
    cli_error('No se pudieron leer los dos estados.');
}
$allow = array_filter(explode(',', $options['allow']));
$errors = [];
$notes = [];
foreach ($before['tables'] as $table => $rows) {
    if (!isset($after['tables'][$table])) {
        $errors[] = "Falta la tabla {$table}.";
        continue;
    }
    $now = $after['tables'][$table];
    $newcolumns = [];
    foreach ($rows as $id => $row) {
        if (!isset($now[$id])) {
            $errors[] = "Falta la fila {$id} de {$table}.";
            continue;
        }
        foreach ($row as $column => $value) {
            if (!array_key_exists($column, $now[$id])) {
                $errors[] = "Falta la columna {$column} de {$table}.";
            } else if ($now[$id][$column] !== $value) {
                $errors[] = "Cambió {$table}.{$column} de la fila {$id}: " . json_encode($value, JSON_UNESCAPED_UNICODE)
                    . ' → ' . json_encode($now[$id][$column], JSON_UNESCAPED_UNICODE);
            }
        }
        $newcolumns += array_flip(array_keys(array_diff_key($now[$id], $row)));
    }
    if ($newcolumns) {
        $notes[] = "Columnas nuevas en {$table}: " . implode(', ', array_keys($newcolumns)) . '.';
    }
    $added = count(array_diff_key($now, $rows));
    if ($added && !in_array($table, $allow, true)) {
        $errors[] = "{$table} ganó {$added} filas.";
    } else if ($added) {
        $notes[] = "{$table} ganó {$added} filas (permitido).";
    }
}
foreach (array_diff_key($after['tables'], $before['tables']) as $table => $rows) {
    $notes[] = "Tabla nueva {$table} con " . count($rows) . ' filas.';
    if ($rows && !in_array($table, $allow, true)) {
        $errors[] = "La tabla nueva {$table} tiene filas.";
    }
}
foreach ($before['files'] as $id => $file) {
    if (($after['files'][$id] ?? null) !== $file) {
        $errors[] = "Cambió o falta el archivo {$id} ({$file['path']}).";
    } else if (!$file['readable']) {
        $errors[] = "El archivo {$id} ({$file['path']}) no se puede leer.";
    }
}
if (array_diff($before['capabilities'], $after['capabilities'])) {
    $errors[] = 'Faltan permisos de rol: ' . implode('; ', array_diff($before['capabilities'], $after['capabilities']));
}
if ($before['courses'] !== $after['courses']) {
    $errors[] = "Cambió el número de cursos: {$before['courses']} → {$after['courses']}.";
}
cli_writeln("Versión {$before['version']} → {$after['version']}.");
foreach ($notes as $note) {
    cli_writeln('  · ' . $note);
}
if ($errors) {
    foreach (array_slice($errors, 0, 50) as $error) {
        cli_problem('  ✗ ' . $error);
    }
    cli_error(count($errors) . ' diferencias en los expedientes.');
}
$rows = array_sum(array_map('count', $before['tables']));
cli_writeln("Conservado: {$rows} filas de " . count($before['tables']) . ' tablas, ' . count($before['files'])
    . ' archivos, ' . count($before['capabilities']) . ' permisos de rol y ' . $before['courses'] . ' cursos.');

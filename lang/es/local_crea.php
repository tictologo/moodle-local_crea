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
 * Spanish strings for local_crea.
 *
 * @package    local_crea
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['accessdenied'] = 'No puede realizar esta acción.';
$string['crea:configure'] = 'Configurar CREA';
$string['crea:enable'] = 'Habilitar personas por ámbito en CREA';
$string['crea:syncsyllabus'] = 'Sincronizar ítems admitidos desde Syllabus';
$string['crea:view'] = 'Entrar a CREA';
$string['func_di'] = 'Diseñador instruccional';
$string['func_ev'] = 'Experiencia Virtual';
$string['func_expert'] = 'Experto disciplinar';
$string['func_leader'] = 'Líder del ámbito';
$string['func_supervisor'] = 'Supervisor designado';
$string['indexintro'] = 'CREA gestiona la virtualización de cursos desde la demanda hasta «Recibido conforme por Experiencia Virtual».';
$string['indexnotready'] = 'Esta es una versión temprana de desarrollo: las vistas de gestión todavía no están disponibles.';
$string['pluginname'] = 'CREA - Gestión de la virtualización';
$string['privacy:acts'] = 'Actos';
$string['privacy:assignments'] = 'Asignaciones';
$string['privacy:enablements'] = 'Habilitaciones';
$string['privacy:files'] = 'Archivos';
$string['privacy:metadata:act'] = 'Registro de solo inserción de los actos formales realizados en CREA.';
$string['privacy:metadata:act:action'] = 'El acto realizado.';
$string['privacy:metadata:act:informant'] = 'Quién informó un hecho externo registrado por el acto.';
$string['privacy:metadata:act:payload'] = 'Valores antes y después y detalle del acto.';
$string['privacy:metadata:act:timecreated'] = 'Cuándo se registró el acto.';
$string['privacy:metadata:act:userid'] = 'La persona que realizó el acto.';
$string['privacy:metadata:assignment'] = 'Asignaciones de personas a una función en un proyecto.';
$string['privacy:metadata:assignment:assignedby'] = 'El líder que hizo la asignación.';
$string['privacy:metadata:assignment:combined'] = 'Si se combinan las funciones de experto y supervisor.';
$string['privacy:metadata:assignment:competence'] = 'La competencia registrada para una asignación combinada.';
$string['privacy:metadata:assignment:userid'] = 'La persona asignada.';
$string['privacy:metadata:enablement'] = 'Habilitaciones de personas por ámbito y función.';
$string['privacy:metadata:enablement:availability'] = 'La disponibilidad que declaró la persona.';
$string['privacy:metadata:enablement:declaredby'] = 'Quién declaró la disponibilidad.';
$string['privacy:metadata:enablement:grantedby'] = 'Quién concedió la habilitación.';
$string['privacy:metadata:enablement:recordedby'] = 'Quién registró la disponibilidad declarada.';
$string['privacy:metadata:enablement:revokedby'] = 'Quién revocó la habilitación.';
$string['privacy:metadata:enablement:timerevoked'] = 'Cuándo se revocó la habilitación.';
$string['privacy:metadata:enablement:userid'] = 'La persona habilitada.';
$string['privacy:metadata:file'] = 'Archivos guardados en CREA, con finalidad, autor y huella.';
$string['privacy:metadata:file:filename'] = 'El nombre del archivo.';
$string['privacy:metadata:file:purpose'] = 'Para qué es el archivo.';
$string['privacy:metadata:file:status'] = 'Si el archivo es un borrador, está citado por un acto formal o fue retirado.';
$string['privacy:metadata:file:userid'] = 'La persona que guardó el archivo.';
$string['privacy:metadata:filearea'] = 'Instantáneas, evidencias, fuentes curriculares y paquetes de plantilla.';
$string['privacy:metadata:func'] = 'La función: líder, diseñador instruccional, experto, supervisor o Experiencia Virtual.';
$string['privacy:metadata:project'] = 'Proyectos de virtualización.';
$string['privacy:metadata:project:usermodified'] = 'La última persona que modificó el proyecto.';
$string['privacy:metadata:reason'] = 'El motivo indicado.';
$string['privacy:metadata:scope'] = 'Ámbitos departamentales.';
$string['privacy:metadata:scope:usermodified'] = 'La última persona que modificó el ámbito.';
$string['privacy:metadata:timedeclared'] = 'La fecha declarada de un hecho externo.';
$string['privacy:metadata:timeend'] = 'Cuándo termina.';
$string['privacy:metadata:timemodified'] = 'Cuándo se modificó por última vez.';
$string['privacy:metadata:timestart'] = 'Cuándo empieza.';
$string['privacy:metadata:version'] = 'Versiones fijas presentadas para validación.';
$string['privacy:metadata:version:presentedby'] = 'La persona que presentó la versión.';
$string['privacy:metadata:version:snapshot'] = 'El contenido fijo de la versión.';
$string['privacy:metadata:version:timepresented'] = 'Cuándo se presentó la versión.';
$string['privacy:versions'] = 'Versiones';
$string['rule_alreadyended'] = 'La asignación ya terminó.';
$string['rule_alreadyrevoked'] = 'La habilitación ya fue revocada.';
$string['rule_busy'] = 'Se está guardando otro cambio en este proyecto. Inténtelo de nuevo en un momento.';
$string['rule_cited'] = 'Un archivo citado por un acto formal no se retira ni se reemplaza. Corríjalo con un archivo nuevo y un motivo.';
$string['rule_competencerequired'] = 'Combinar experto y supervisor exige una asignación combinada expresa con la competencia registrada.';
$string['rule_duplicate'] = 'Ya existe y está vigente.';
$string['rule_filesize'] = 'El archivo supera el límite efectivo de tamaño para esta finalidad.';
$string['rule_filetype'] = 'Este tipo de archivo no se admite para esta finalidad.';
$string['rule_historicalauthor'] = 'Quien diseñó este proyecto no puede validarlo ni recibirlo, aunque cambie de función.';
$string['rule_incompatible'] = 'Estas funciones son incompatibles en un mismo proyecto.';
$string['rule_incomplete'] = 'El archivo está incompleto o no coincide con lo enviado. No se registró nada; envíelo de nuevo.';
$string['rule_invalidfunc'] = 'Función desconocida.';
$string['rule_notauthor'] = 'Solo quien cargó un borrador puede retirarlo.';
$string['rule_notcited'] = 'Solo un archivo citado necesita corrección formal; retire el borrador y cárguelo de nuevo.';
$string['rule_notenabled'] = 'La persona no está habilitada en este ámbito para esa función.';
$string['rule_otherobject'] = 'El archivo pertenece a otro objeto o versión distinto del que cita el acto.';
$string['rule_reasonrequired'] = 'El motivo es obligatorio.';
$string['rule_selfassign'] = 'Nadie puede asignarse a sí mismo.';
$string['rule_stale'] = 'El proyecto cambió desde que lo abrió. Recárguelo e inténtelo de nuevo.';
$string['rule_unchanged'] = 'No hay cambios desde la versión vigente.';
$string['rule_withdrawn'] = 'El archivo fue retirado y no puede citarse.';

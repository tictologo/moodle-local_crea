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
$string['cli_reconcile_help'] = 'Conciliación completa con los ítems admitidos en Syllabus. Uso: php local/crea/cli/reconcile_syllabus.php';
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
$string['missing_assessment'] = 'Falta la valoración inicial del DI.';
$string['missing_dates'] = 'Faltan el inicio previsto y el compromiso general acordados.';
$string['missing_datesorder'] = 'El compromiso general no puede ser anterior al inicio previsto.';
$string['missing_dependencies'] = 'Faltan las dependencias con su responsable y condición de resolución (si no hay, decláralo).';
$string['missing_dependencyresponsible'] = 'Cada dependencia necesita su responsable y su condición de resolución.';
$string['missing_di'] = 'Falta un DI compatible, asignado y habilitado.';
$string['missing_expert'] = 'Falta un experto compatible, asignado y habilitado.';
$string['missing_priority'] = 'Falta la prioridad motivada.';
$string['missing_purpose'] = 'Registra el propósito.';
$string['missing_requester'] = 'Falta el solicitante.';
$string['missing_scope'] = 'Faltan el tipo y el alcance inicial de la intervención.';
$string['missing_syllabus'] = 'Falta la situación del syllabus.';
$string['missing_title'] = 'Escribe el nombre de la iniciativa.';
$string['missing_unitname'] = 'Indica la unidad solicitante.';
$string['pluginname'] = 'CREA - Gestión de la virtualización';
$string['privacy:acts'] = 'Actos';
$string['privacy:assignments'] = 'Asignaciones';
$string['privacy:commitments'] = 'Compromisos';
$string['privacy:dependencies'] = 'Dependencias';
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
$string['privacy:metadata:commitment'] = 'Fechas comprometidas en un proyecto.';
$string['privacy:metadata:commitment:datecurrent'] = 'La fecha vigente del compromiso.';
$string['privacy:metadata:commitment:responsibleid'] = 'La persona responsable del compromiso.';
$string['privacy:metadata:commitment:usermodified'] = 'La última persona que cambió el compromiso.';
$string['privacy:metadata:dependency'] = 'Dependencias de un proyecto.';
$string['privacy:metadata:dependency:responsibleid'] = 'La persona responsable de resolver la dependencia.';
$string['privacy:metadata:dependency:responsiblename'] = 'La persona responsable fuera de Moodle, tal como se escribió.';
$string['privacy:metadata:dependency:statement'] = 'En qué consiste la dependencia.';
$string['privacy:metadata:dependency:usermodified'] = 'La última persona que cambió la dependencia.';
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
$string['rule_missing'] = 'Todavía no se puede guardar. {$a}';
$string['rule_notauthor'] = 'Solo quien cargó un borrador puede retirarlo.';
$string['rule_notcited'] = 'Solo un archivo citado necesita corrección formal; retire el borrador y cárguelo de nuevo.';
$string['rule_notenabled'] = 'La persona no está habilitada en este ámbito para esa función.';
$string['rule_notinitiative'] = 'Solo una iniciativa por programar se cambia o se programa de esta forma.';
$string['rule_otherobject'] = 'El archivo pertenece a otro objeto o versión distinto del que cita el acto.';
$string['rule_reasonrequired'] = 'El motivo es obligatorio.';
$string['rule_selfassign'] = 'Nadie puede asignarse a sí mismo.';
$string['rule_stale'] = 'El proyecto cambió desde que lo abrió. Recárguelo e inténtelo de nuevo.';
$string['rule_unchanged'] = 'No hay cambios desde la versión vigente.';
$string['rule_withdrawn'] = 'El archivo fue retirado y no puede citarse.';
$string['settings_serviceuser'] = 'Usuario de servicio';
$string['settings_serviceuser_desc'] = 'Nombre de usuario de la cuenta que lee los ítems admitidos de Syllabus. Debe estar activa, con autenticación manual (Syllabus rechaza las cuentas nologin), y tener local/syllabus:readadmitted y local/crea:syncsyllabus en el contexto de sistema.';
$string['settings_syllabus'] = 'Syllabus';
$string['settings_syllabus_desc'] = 'Los ítems admitidos en Syllabus llegan como iniciativas por programar al ámbito que declara su unidad (D1, DT-4).';
$string['syllabusinitiative'] = 'Asignatura {$a} (desde Syllabus)';
$string['sync_failed'] = 'Falló la sincronización con Syllabus: {$a}';
$string['sync_result_busy'] = 'Ya hay otra sincronización con Syllabus en curso.';
$string['sync_result_denied'] = 'Syllabus rechazó al usuario de servicio: revise local/syllabus:readadmitted y que la cuenta esté activa y no sea nologin.';
$string['sync_result_incompatible'] = 'El Syllabus instalado no sirve el contrato 1.3.0.';
$string['sync_result_noserviceuser'] = 'No hay un usuario de servicio válido: configure una cuenta activa con local/crea:syncsyllabus.';
$string['sync_result_ok'] = 'Syllabus: {$a->created} creadas, {$a->existing} ya estaban en CREA, {$a->unmatched} sin un único ámbito.';
$string['task_sync_admissions'] = 'Sincronizar los ítems admitidos de Syllabus';

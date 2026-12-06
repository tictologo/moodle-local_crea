# C01 — Centro de dirección

**Producto:** CREA - Gestión de la virtualización · plugin local_crea para Moodle 4.5.

**Base documental:** acuerdos aprobados y prototipo unificado V2.33. **Edición:** 1.0 · 2026-12-05.

**Propósito:** Organizar la demanda, los responsables y los compromisos generales, sin duplicar la operación del curso.

**Actores:** Líder; DI para confirmar inicio y consultar sus proyectos.

**Interfaces:** UI-C01-001, UI-C01-002, UI-C01-003, UI-C01-004. [Catálogo](../04_DISENO_DE_INTERFACES.md).

## Requisitos funcionales

<a id="rf-c01-001"></a>
### RF-C01-001 — Registrar iniciativa

Guardar título identificable, unidad/solicitante, propósito, prioridad motivada y datos conocidos como Iniciativa por programar. Distinguirla de Programado; permitir completar datos sin inventar fechas.

**Reglas:** [RN-003](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-003), [RN-020](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-020), [RN-024](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-024), [RN-026](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-026).

**Historia:** [HU-C01-001](../05_HISTORIAS_DE_USUARIO.md#hu-c01-001). **Interfaz:** [UI-C01-001](../04_DISENO_DE_INTERFACES.md#ui-c01-001). **Pruebas:** [PA-C01-001A](../06_PRUEBAS_DE_ACEPTACION.md#pa-c01-001a), [PA-C01-001B](../06_PRUEBAS_DE_ACEPTACION.md#pa-c01-001b).

<a id="rf-c01-002"></a>
### RF-C01-002 — Programar con mínimos

Exigir curso/título, unidad y solicitante, propósito, tipo y alcance inicial, prioridad y motivo, DI y experto compatibles, disponibilidad revisada, situación del syllabus y dependencias con responsable/condición, inicio previsto y fecha general acordados con valoración del DI. Fecha general significa recepción conforme por EV, no entrega al cliente. Syllabus puede estar pendiente al programar.

**Reglas:** [RN-003](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-003), [RN-005](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-005), [RN-015](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-015), [RN-020](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-020), [RN-026](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-026).

**Historia:** [HU-C01-002](../05_HISTORIAS_DE_USUARIO.md#hu-c01-002). **Interfaz:** [UI-C01-001](../04_DISENO_DE_INTERFACES.md#ui-c01-001). **Pruebas:** [PA-C01-002A](../06_PRUEBAS_DE_ACEPTACION.md#pa-c01-002a), [PA-C01-002B](../06_PRUEBAS_DE_ACEPTACION.md#pa-c01-002b).

<a id="rf-c01-003"></a>
### RF-C01-003 — Confirmar inicio de desarrollo

Solo DI asignado inicia desde Programado. Exigir asignaciones compatibles, archivo curricular aprobado/versionado adoptado, registro inicial revisado y ausencias explícitas, plantilla identificada, alcance/compromisos/dependencias conocidos y ningún impedimento de inicio. Registrar inicio real automático. No exigir semilla para diseñar.

**Reglas:** [RN-002](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-002), [RN-005](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-005), [RN-012](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-012), [RN-026](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-026), [RN-029](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-029).

**Historia:** [HU-C01-003](../05_HISTORIAS_DE_USUARIO.md#hu-c01-003). **Interfaz:** [UI-C01-002](../04_DISENO_DE_INTERFACES.md#ui-c01-002). **Pruebas:** [PA-C01-003A](../06_PRUEBAS_DE_ACEPTACION.md#pa-c01-003a), [PA-C01-003B](../06_PRUEBAS_DE_ACEPTACION.md#pa-c01-003b).

<a id="rf-c01-004"></a>
### RF-C01-004 — Asignar, reasignar y combinar funciones

Asignar DI, experto y supervisor por proyecto; comprobar incompatibilidades y capacidad declarada. Registrar antes/después/motivo y transferencia de pendientes. Única combinación: experto+supervisor con evidencia de competencia y asignación expresa. Dos decisiones separadas y misma identidad visible; líder que diseña requiere otro supervisor.

**Reglas:** [RN-003](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-003), [RN-005](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-005), [RN-006](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-006), [RN-007](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-007), [RN-008](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-008), [RN-009](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-009).

**Historia:** [HU-C01-004](../05_HISTORIAS_DE_USUARIO.md#hu-c01-004). **Interfaz:** [UI-C01-002](../04_DISENO_DE_INTERFACES.md#ui-c01-002). **Pruebas:** [PA-C01-004A](../06_PRUEBAS_DE_ACEPTACION.md#pa-c01-004a), [PA-C01-004B](../06_PRUEBAS_DE_ACEPTACION.md#pa-c01-004b).

<a id="rf-c01-005"></a>
### RF-C01-005 — Consultar cartera y abrir proyecto

Vista Proyectos con búsqueda por nombre/código/persona, filtros situación/prioridad/bloqueo, responsables, compromiso, próxima atención y acciones. Gestionar y Abrir proyecto en misma línea; abrir conserva identidad y muestra herramientas originales del curso. DI/expertos tienen Mis proyectos por asignación; EV Encargos por asignación formal.

**Reglas:** [RN-003](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-003), [RN-008](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-008), [RN-024](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-024), [RN-030](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-030).

**Historia:** [HU-C01-005](../05_HISTORIAS_DE_USUARIO.md#hu-c01-005). **Interfaz:** [UI-C01-001](../04_DISENO_DE_INTERFACES.md#ui-c01-001). **Pruebas:** [PA-C01-005A](../06_PRUEBAS_DE_ACEPTACION.md#pa-c01-005a), [PA-C01-005B](../06_PRUEBAS_DE_ACEPTACION.md#pa-c01-005b).

<a id="rf-c01-006"></a>
### RF-C01-006 — Indicadores y bloqueos específicos

Mostrar exactamente cuatro: iniciativas no programadas; activos Programado a Pendiente de recepción excluyendo suspendidos/cancelados/recibidos; solicitudes formales pendientes del líder; compromisos generales vencidos de activos. Cada cifra abre origen filtrado y explica cálculo/corte. Bloqueos son detalle/filtro por objeto y versión, no quinto indicador. Una solicitud no es un proyecto y leer no resuelve.

**Reglas:** [RN-011](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-011), [RN-012](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-012), [RN-020](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-020), [RN-026](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-026), [RN-028](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-028).

**Historia:** [HU-C01-006](../05_HISTORIAS_DE_USUARIO.md#hu-c01-006). **Interfaz:** [UI-C01-001](../04_DISENO_DE_INTERFACES.md#ui-c01-001). **Pruebas:** [PA-C01-006A](../06_PRUEBAS_DE_ACEPTACION.md#pa-c01-006a), [PA-C01-006B](../06_PRUEBAS_DE_ACEPTACION.md#pa-c01-006b).

<a id="rf-c01-007"></a>
### RF-C01-007 — Compromisos y reprogramación

Vista Compromisos distingue solicitada, inicio previsto, compromiso original y vigente, situación e Historial separado con Consultar. Separar activos, suspendidos, recepciones y cancelados conservados. DI coordina fechas operativas dentro de general; afectarla exige líder. Registrar antes/después/motivo/autor y no cambiar por calendario.

**Reglas:** [RN-003](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-003), [RN-007](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-007), [RN-020](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-020), [RN-021](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-021).

**Historia:** [HU-C01-007](../05_HISTORIAS_DE_USUARIO.md#hu-c01-007). **Interfaz:** [UI-C01-003](../04_DISENO_DE_INTERFACES.md#ui-c01-003). **Pruebas:** [PA-C01-007A](../06_PRUEBAS_DE_ACEPTACION.md#pa-c01-007a), [PA-C01-007B](../06_PRUEBAS_DE_ACEPTACION.md#pa-c01-007b).

<a id="rf-c01-008"></a>
### RF-C01-008 — Disponibilidad declarada

Vista Asignaciones con una tarjeta/fila de ancho completo por persona, proyectos y estados asociados, disponibilidad textual o declarada con quién declara, quién registra y actualización. Hacer legibles esos tres datos. No calcular ocupación, ranking o capacidad a partir de horas académicas; dato ausente es No declarado.

**Reglas:** [RN-007](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-007), [RN-015](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-015), [RN-030](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-030).

**Historia:** [HU-C01-008](../05_HISTORIAS_DE_USUARIO.md#hu-c01-008). **Interfaz:** [UI-C01-004](../04_DISENO_DE_INTERFACES.md#ui-c01-004). **Pruebas:** [PA-C01-008A](../06_PRUEBAS_DE_ACEPTACION.md#pa-c01-008a), [PA-C01-008B](../06_PRUEBAS_DE_ACEPTACION.md#pa-c01-008b).

<a id="rf-c01-009"></a>
### RF-C01-009 — Resolver decisiones y excepciones de proyecto

Registrar solicitudes, proponente, evidencia, responsable, fecha objetivo si existe, decisión/condiciones/autor y efecto. Incluir estructura y demás solicitudes institucionales. Suspensión/cancelación/rea­nudación requieren motivo; consulta permanece, actuaciones se congelan donde corresponda. Reapertura delimita alcance y conserva cierre previo.

**Reglas:** [RN-003](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-003), [RN-007](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-007), [RN-012](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-012), [RN-013](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-013), [RN-014](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-014), [RN-023](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-023).

**Historia:** [HU-C01-009](../05_HISTORIAS_DE_USUARIO.md#hu-c01-009). **Interfaz:** [UI-C01-002](../04_DISENO_DE_INTERFACES.md#ui-c01-002). **Pruebas:** [PA-C01-009A](../06_PRUEBAS_DE_ACEPTACION.md#pa-c01-009a), [PA-C01-009B](../06_PRUEBAS_DE_ACEPTACION.md#pa-c01-009b).

## Fuentes, cálculo y decisión de los cuatro indicadores

| Indicador | Origen y cálculo | Decisión que habilita |
|---|---|---|
| Iniciativas por programar | Registros en Iniciativa por programar del ámbito; contar registros, no cursos activos. | Completar información, priorizar y acordar programación. |
| Proyectos activos | Proyectos en Programado, En desarrollo, Aprobado para validación final, En validación por EV, En ajustes finales, Listo para entrega o Pendiente de recepción conforme; excluir suspendidos/cancelados/recibidos. | Revisar cartera y compromisos vigentes. |
| Decisiones pendientes del líder | Solicitudes formales no resueltas de proyectos del ámbito, incluidas las de estructura; suspendidos/cancelados se conservan pero no cuentan como activos pendientes. Una persona puede tener varias decisiones del mismo proyecto. | Resolver solicitud motivada; lectura no altera cifra. |
| Compromisos generales vencidos | Activos con recepción EV prevista anterior a fecha local actual; fecha de hoy es Vence hoy, sin fecha no vencido. | Coordinar recuperación o reprogramación expresa; no aprobar por retraso. |

Mismo filtro/ámbito/corte entre cifra y detalle; explicar fuente y abrir registros subyacentes. En la demo el corte es 7 dic 2026; producción usa fecha institucional actual, no ese literal. Fechas generales no derivan de esfuerzo estimado automáticamente. Bloqueo localizado se agrupa por objeto/versión preservando cada hallazgo diferente; no convertir cada render en otro registro.

## Separación de responsabilidades

El centro crea y supervisa; Abrir proyecto lleva a las herramientas del DI con la misma identidad y datos. No incorpora editor paralelo del curso ni aceptación de recursos por líder. Disponibilidad es declaración trazable, no motor de capacidad algorítmica. El supervisor atiende decisiones institucionales; las observaciones operativas del curso siguen en sus objetos de origen.

## Dependencias, excepciones y terminado

Consultar [modelo/estados](../03_DATOS_ESTADOS_Y_VERSIONES.md), [trazabilidad](../07_TRAZABILIDAD.md) y [plan](../08_PLAN_DE_IMPLEMENTACION_Y_ENTREGA.md). Para cada RF, diseñar comportamiento completo de consulta, edición autorizada, datos faltantes, bloqueo localizado, estado suspendido/cancelado/cerrado, pérdida de asignación y versión obsoleta. No cerrar componente solo por tener pantallas: ejecutar historias y pruebas vinculadas con permisos reales, archivos/cursos pertinentes e historial conservado. Cualquier parámetro institucional faltante se registra según 08 sin inventarlo.

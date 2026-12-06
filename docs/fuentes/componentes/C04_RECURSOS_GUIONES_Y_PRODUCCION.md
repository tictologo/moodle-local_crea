# C04 — Recursos, guiones y producción

**Producto:** CREA - Gestión de la virtualización · plugin local_crea para Moodle 4.5.

**Base documental:** acuerdos aprobados y prototipo unificado V2.33. **Edición:** 1.0 · 2026-12-05.

**Propósito:** Conectar la intención educativa con necesidades, guiones, producción externa y productos aceptados.

**Actores:** DI; validadores competentes; informantes externos sin acceso propio.

**Interfaces:** UI-C04-001, UI-C04-002, UI-C04-003. [Catálogo](../04_DISENO_DE_INTERFACES.md).

## Requisitos funcionales

<a id="rf-c04-001"></a>
### RF-C04-001 — Caracterizar necesidades y utilizaciones

Necesidad nace de curso/módulo/lección/página/actividad; intención, tipo de recurso, temática/cobertura, contexto principal, tratamiento, fuentes/condiciones de uso y metadatos pertinentes de caracterización. Identidad estable y utilizaciones explícitas; misma pieza puede tener varias sin duplicar producción. Datos mínimos exigibles dependen de tipología institucional, no del futuro repositorio.

**Reglas:** [RN-002](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-002), [RN-010](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-010), [RN-011](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-011), [RN-024](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-024).

**Historia:** [HU-C04-001](../05_HISTORIAS_DE_USUARIO.md#hu-c04-001). **Interfaz:** [UI-C04-001](../04_DISENO_DE_INTERFACES.md#ui-c04-001). **Pruebas:** [PA-C04-001A](../06_PRUEBAS_DE_ACEPTACION.md#pa-c04-001a), [PA-C04-001B](../06_PRUEBAS_DE_ACEPTACION.md#pa-c04-001b).

<a id="rf-c04-002"></a>
### RF-C04-002 — Inventario y recursos externos

Producción agrupa inventario y guiones, con perspectivas de necesidades/productos sin duplicar registro. Separar guion, planificación, ejecución y aceptación. Recursos externos/existentes requieren pertinencia, disponibilidad y uso autorizado, sin imponerles producción propia. Uso siempre referencia recurso y versión.

**Reglas:** [RN-010](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-010), [RN-017](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-017), [RN-024](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-024), [RN-027](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-027).

**Historia:** [HU-C04-002](../05_HISTORIAS_DE_USUARIO.md#hu-c04-002). **Interfaz:** [UI-C04-001](../04_DISENO_DE_INTERFACES.md#ui-c04-001). **Pruebas:** [PA-C04-002A](../06_PRUEBAS_DE_ACEPTACION.md#pa-c04-002a), [PA-C04-002B](../06_PRUEBAS_DE_ACEPTACION.md#pa-c04-002b).

<a id="rf-c04-003"></a>
### RF-C04-003 — Guion externo con versión fija

Editar externamente bajo control DI; enlace/archivo de trabajo y PDF fijo por presentación con número/autor/fecha/anexos. Estados Pendiente, En elaboración, En revisión, Requiere ajustes, Aprobado. Presentar genera versión; cada guardado de borrador no. Revisores comentan sin editar; revisión referencia copia presentada.

**Reglas:** [RN-002](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-002), [RN-010](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-010), [RN-017](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-017), [RN-018](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-018), [RN-019](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-019), [RN-027](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-027).

**Historia:** [HU-C04-003](../05_HISTORIAS_DE_USUARIO.md#hu-c04-003). **Interfaz:** [UI-C04-002](../04_DISENO_DE_INTERFACES.md#ui-c04-002). **Pruebas:** [PA-C04-003A](../06_PRUEBAS_DE_ACEPTACION.md#pa-c04-003a), [PA-C04-003B](../06_PRUEBAS_DE_ACEPTACION.md#pa-c04-003b).

<a id="rf-c04-004"></a>
### RF-C04-004 — Autorizar guion y registrar producción

Conformidades exigibles por tipología y sin bloqueos habilitan guion aprobado. Separar versión autorizada de candidata. Planificación puede anticiparse; iniciar producción requiere planificación confirmada e insumo aprobado. DI registra informante, registrador, hecho/registro, compromisos, avances y evidencias; sin afirmar ejecución externa automática.

**Reglas:** [RN-010](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-010), [RN-012](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-012), [RN-017](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-017), [RN-020](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-020), [RN-027](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-027).

**Historia:** [HU-C04-004](../05_HISTORIAS_DE_USUARIO.md#hu-c04-004). **Interfaz:** [UI-C04-002](../04_DISENO_DE_INTERFACES.md#ui-c04-002). **Pruebas:** [PA-C04-004A](../06_PRUEBAS_DE_ACEPTACION.md#pa-c04-004a), [PA-C04-004B](../06_PRUEBAS_DE_ACEPTACION.md#pa-c04-004b).

<a id="rf-c04-005"></a>
### RF-C04-005 — Recibir candidato y aceptar producto

Para aceptar pieza propia exigir candidato/versionado, comprobación técnica informada, correspondencia con guion autorizado, caracterización/fuentes/uso, fuentes editables si son entregable y resolución de bloqueos. DI acepta educativamente; experto interviene en contenido disciplinar nuevo/dudoso. Recibir, aceptar e incorporar/verificar en Moodle son actuaciones distintas.

**Reglas:** [RN-002](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-002), [RN-010](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-010), [RN-012](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-012), [RN-017](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-017), [RN-018](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-018), [RN-027](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-027).

**Historia:** [HU-C04-005](../05_HISTORIAS_DE_USUARIO.md#hu-c04-005). **Interfaz:** [UI-C04-003](../04_DISENO_DE_INTERFACES.md#ui-c04-003). **Pruebas:** [PA-C04-005A](../06_PRUEBAS_DE_ACEPTACION.md#pa-c04-005a), [PA-C04-005B](../06_PRUEBAS_DE_ACEPTACION.md#pa-c04-005b).

<a id="rf-c04-006"></a>
### RF-C04-006 — Cambiar guion en producción

Registrar anterior/candidata, clasificación/impacto, informe externo y decisión DI; revalidar lo afectado y líder si altera compromiso institucional. Si afecta validez, bloquear continuidad/aceptación de pieza afectada y solicitar pausa; distinguir solicitada/confirmada con evidencia. Editorial compatible puede continuar. Nueva versión se libera mediante adopción y comunicación expresas.

**Reglas:** [RN-010](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-010), [RN-011](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-011), [RN-012](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-012), [RN-017](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-017), [RN-027](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-027).

**Historia:** [HU-C04-006](../05_HISTORIAS_DE_USUARIO.md#hu-c04-006). **Interfaz:** [UI-C04-002](../04_DISENO_DE_INTERFACES.md#ui-c04-002). **Pruebas:** [PA-C04-006A](../06_PRUEBAS_DE_ACEPTACION.md#pa-c04-006a), [PA-C04-006B](../06_PRUEBAS_DE_ACEPTACION.md#pa-c04-006b).

<a id="rf-c04-007"></a>
### RF-C04-007 — Cancelar necesidad autorizada

Justificar retiro y cobertura alternativa de intención didáctica. Si encargada, comunicar/registrar respuesta; si aceptada/utilizada, tramitar retiro o sustitución. Conservar trabajo/archivos e identificador; no habilita nuevas actuaciones. Excluir pendientes solo cuando retiro esté incorporado al diseño y no mantenga usos requeridos activos. Líder autoriza impacto institucional.

**Reglas:** [RN-010](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-010), [RN-011](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-011), [RN-012](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-012), [RN-017](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-017), [RN-019](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-019).

**Historia:** [HU-C04-007](../05_HISTORIAS_DE_USUARIO.md#hu-c04-007). **Interfaz:** [UI-C04-001](../04_DISENO_DE_INTERFACES.md#ui-c04-001). **Pruebas:** [PA-C04-007A](../06_PRUEBAS_DE_ACEPTACION.md#pa-c04-007a), [PA-C04-007B](../06_PRUEBAS_DE_ACEPTACION.md#pa-c04-007b).

<a id="rf-c04-008"></a>
### RF-C04-008 — Sustituir recurso aceptado

Misma pieza nueva versión conserva identidad; recurso distinto tiene otra. Candidata no bloquea una vigente válida. DI acepta/adopta alternativa y selecciona utilizaciones; revalidar impacto disciplinar/pedagógico pertinente. Conservar archivos anteriores, actualizar/comprobar Moodle expresamente. No propagar automáticamente a otros módulos/cursos.

**Reglas:** [RN-010](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-010), [RN-011](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-011), [RN-019](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-019), [RN-025](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-025), [RN-027](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-027).

**Historia:** [HU-C04-008](../05_HISTORIAS_DE_USUARIO.md#hu-c04-008). **Interfaz:** [UI-C04-003](../04_DISENO_DE_INTERFACES.md#ui-c04-003). **Pruebas:** [PA-C04-008A](../06_PRUEBAS_DE_ACEPTACION.md#pa-c04-008a), [PA-C04-008B](../06_PRUEBAS_DE_ACEPTACION.md#pa-c04-008b).

<a id="rf-c04-009"></a>
### RF-C04-009 — Resolver desacuerdo sobre impacto

DI propone clasificación; validador objeta con cambio/criterio/revisión requeridos. Líder conduce con dictamen disciplinar/pedagógico/técnico competente; no sustituye conformidad del experto. Registrar comparación, dictámenes y resolución: mantener editorial justificado, reclasificar o solicitar comprobación. No liberar versión cuestionada mientras pendiente.

**Reglas:** [RN-003](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-003), [RN-011](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-011), [RN-012](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-012), [RN-027](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-027), [RN-028](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-028).

**Historia:** [HU-C04-009](../05_HISTORIAS_DE_USUARIO.md#hu-c04-009). **Interfaz:** [UI-C04-003](../04_DISENO_DE_INTERFACES.md#ui-c04-003). **Pruebas:** [PA-C04-009A](../06_PRUEBAS_DE_ACEPTACION.md#pa-c04-009a), [PA-C04-009B](../06_PRUEBAS_DE_ACEPTACION.md#pa-c04-009b).

<a id="rf-c04-010"></a>
### RF-C04-010 — Custodiar archivos del expediente

Gestionar syllabus, guiones/anexos, candidatos, aceptados, fuentes y evidencias con límite/formato/finalidad y autorización. Archivo mayor mediante ubicación institucional validada. Borrador no citado puede retirarse; evidencia formal errónea se corrige con nuevo registro relacionado. Fallo de carga no formaliza presentación incompleta.

**Reglas:** [RN-008](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-008), [RN-010](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-010), [RN-018](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-018), [RN-019](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-019), [RN-023](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-023).

**Historia:** [HU-C04-010](../05_HISTORIAS_DE_USUARIO.md#hu-c04-010). **Interfaz:** [UI-C04-003](../04_DISENO_DE_INTERFACES.md#ui-c04-003). **Pruebas:** [PA-C04-010A](../06_PRUEBAS_DE_ACEPTACION.md#pa-c04-010a), [PA-C04-010B](../06_PRUEBAS_DE_ACEPTACION.md#pa-c04-010b).

## Condiciones y responsabilidades

La necesidad educativa se autoriza por el diseño correspondiente y conformidades exigibles, no por una orden de producción ficticia adicional. Caracterización suficiente incluye intención/contexto, tipo, temas/cobertura, fuentes y condiciones de uso y campos institucionales según tipología. El catálogo exacto y obligatoriedad por tipología requiere insumo institucional, sin bloquear el diseño del mecanismo versionado.

Guion se edita fuera, pero presentación formal siempre conserva PDF/anexos. La planificación puede anticiparse a su aprobación; ejecución exige insumo autorizado y planificación informada. DI registra manualmente a nombre del informante; no atribuye a sí mismo una comprobación técnica ajena. Ni productor ni productor ejecutivo tienen cuenta funcional propia de CREA en primera versión.

Aceptar pieza propia requiere candidato identificado, comprobación técnica informada, correspondencia con guion autorizado, caracterización/fuentes/uso, entregables fuente requeridos y ausencia de bloqueos. Externo/existente se comprueba por pertinencia/disponibilidad/uso, no se fuerza producción propia. Una versión candidata recibida puede requerir ajustes y nunca sustituye por sí sola una aceptada.

## Registro común de cuatro excepciones

Cambio de guion en ejecución; cancelación de necesidad; sustitución de recurso aceptado; desacuerdo de impacto. Registrar entregable/versiones, motivo, actores/fechas, informe/dictamen, impacto, decisiones, bloqueo y condición de liberación. Trabajo independiente puede seguir. Tras recepción del curso se requiere antes reapertura autorizada; ninguna excepción edita directamente un cerrado.

Los identificadores de recurso, versión y utilización deben sobrevivir a futura integración Apolo; no implementar esa integración ahora ni eliminar historial manual.

## Dependencias, excepciones y terminado

Consultar [modelo/estados](../03_DATOS_ESTADOS_Y_VERSIONES.md), [trazabilidad](../07_TRAZABILIDAD.md) y [plan](../08_PLAN_DE_IMPLEMENTACION_Y_ENTREGA.md). Para cada RF, diseñar comportamiento completo de consulta, edición autorizada, datos faltantes, bloqueo localizado, estado suspendido/cancelado/cerrado, pérdida de asignación y versión obsoleta. No cerrar componente solo por tener pantallas: ejecutar historias y pruebas vinculadas con permisos reales, archivos/cursos pertinentes e historial conservado. Cualquier parámetro institucional faltante se registra según 08 sin inventarlo.

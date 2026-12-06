# C02 — Syllabus y plantillas

**Producto:** CREA - Gestión de la virtualización · plugin local_crea para Moodle 4.5.

**Base documental:** acuerdos aprobados y prototipo unificado V2.33. **Edición:** 1.0 · 2026-12-05.

**Propósito:** Adoptar una fuente curricular verificable y estructuras institucionales versionadas.

**Actores:** DI, experto en consulta, líder en publicación.

**Interfaces:** UI-C02-001, UI-C02-002. [Catálogo](../04_DISENO_DE_INTERFACES.md).

## Requisitos funcionales

<a id="rf-c02-001"></a>
### RF-C02-001 — Incorporar y adoptar syllabus

Archivo institucional aprobado obligatorio, identificación de versión/fecha y enlace opcional; registro manual estructurado en preparación admite guardado incompleto. Adoptar exige esenciales, archivo y comprobación de correspondencia del DI. No hay importación automática ni nueva aprobación curricular de experto/líder.

**Reglas:** [RN-002](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-002), [RN-010](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-010), [RN-018](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-018), [RN-029](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-029).

**Historia:** [HU-C02-001](../05_HISTORIAS_DE_USUARIO.md#hu-c02-001). **Interfaz:** [UI-C02-001](../04_DISENO_DE_INTERFACES.md#ui-c02-001). **Pruebas:** [PA-C02-001A](../06_PRUEBAS_DE_ACEPTACION.md#pa-c02-001a), [PA-C02-001B](../06_PRUEBAS_DE_ACEPTACION.md#pa-c02-001b).

<a id="rf-c02-002"></a>
### RF-C02-002 — Registrar datos y ausencias curriculares

Registrar identificación, justificación, objetivo general/específicos/transversales, módulos/temas, horas, metodología/evaluación de origen y bibliografía. Créditos cuando correspondan. Si solo hay total, DI distribuye horas explícitamente en diseño. Ausencias se reconocen; complementos se identifican y validan como diseño.

**Reglas:** [RN-015](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-015), [RN-016](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-016), [RN-029](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-029).

**Historia:** [HU-C02-002](../05_HISTORIAS_DE_USUARIO.md#hu-c02-002). **Interfaz:** [UI-C02-001](../04_DISENO_DE_INTERFACES.md#ui-c02-001). **Pruebas:** [PA-C02-002A](../06_PRUEBAS_DE_ACEPTACION.md#pa-c02-002a), [PA-C02-002B](../06_PRUEBAS_DE_ACEPTACION.md#pa-c02-002b).

<a id="rf-c02-003"></a>
### RF-C02-003 — Corregir registro o adoptar nuevo currículo

Distinguir error de transcripción de nuevo documento institucional. Corrección traza antes/después y revisa impacto ya propagado; nueva fuente se incorpora/adopta por versión con alcance, motivo y archivo. No actualiza automáticamente actividades/guiones/Moodle; mantiene validaciones independientes y revisa afectadas.

**Reglas:** [RN-010](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-010), [RN-011](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-011), [RN-027](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-027), [RN-029](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-029).

**Historia:** [HU-C02-003](../05_HISTORIAS_DE_USUARIO.md#hu-c02-003). **Interfaz:** [UI-C02-001](../04_DISENO_DE_INTERFACES.md#ui-c02-001). **Pruebas:** [PA-C02-003A](../06_PRUEBAS_DE_ACEPTACION.md#pa-c02-003a), [PA-C02-003B](../06_PRUEBAS_DE_ACEPTACION.md#pa-c02-003b).

<a id="rf-c02-004"></a>
### RF-C02-004 — Publicar y retirar versiones de plantillas

Familia institucional inicial con plantillas de syllabus y diseño/entrega; desarrollo mantiene estructura. Líder revisa paquete identificable y publica versión con referencia/autor/fecha. Retirar de nuevas adopciones exige motivo, conserva uso previo. La demo v2 preparada es ejemplo, no un paquete institucional real aprobado.

**Reglas:** [RN-003](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-003), [RN-010](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-010), [RN-024](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-024), [RN-029](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-029).

**Historia:** [HU-C02-004](../05_HISTORIAS_DE_USUARIO.md#hu-c02-004). **Interfaz:** [UI-C02-002](../04_DISENO_DE_INTERFACES.md#ui-c02-002). **Pruebas:** [PA-C02-004A](../06_PRUEBAS_DE_ACEPTACION.md#pa-c02-004a), [PA-C02-004B](../06_PRUEBAS_DE_ACEPTACION.md#pa-c02-004b).

<a id="rf-c02-005"></a>
### RF-C02-005 — Adoptar otra plantilla expresamente

Proyecto fija versión de plantilla. Nueva publicación no lo migra. Cambio voluntario registra anterior/nueva/motivo/alcance/DI/fecha, conserva contenidos y revisa solo dependencias; no actualiza Moodle por sí solo. Una versión retirada sigue consultable en proyectos previos, pero no se ofrece para nueva adopción.

**Reglas:** [RN-010](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-010), [RN-011](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-011), [RN-027](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-027), [RN-029](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-029).

**Historia:** [HU-C02-005](../05_HISTORIAS_DE_USUARIO.md#hu-c02-005). **Interfaz:** [UI-C02-001](../04_DISENO_DE_INTERFACES.md#ui-c02-001). **Pruebas:** [PA-C02-005A](../06_PRUEBAS_DE_ACEPTACION.md#pa-c02-005a), [PA-C02-005B](../06_PRUEBAS_DE_ACEPTACION.md#pa-c02-005b).

## Contenido curricular y plantillas

Syllabus: identificación, justificación, objetivos general/específicos/transversales, organización temática, dedicación, metodología/evaluación de origen, bibliografía y documento/versionado. Conservar lo ausente como ausencia; una ampliación validada de diseño no se atribuye al documento. Documento prevalece frente a error de transcripción.

Familia inicial institucional: plantilla de registro curricular y de diseño/entrega (presentación, actividades/lecciones, tutor y guiones). Desarrollo implementa estructura/versiones; líder publica disponibilidad. La familia y paquetes concretos deben ser suministrados por institución; CREA-base-1/2 son ejemplos del HTML, no entregables institucionales reales. No crear constructor libre ni exigir renovar currículo por cargarlo.

La adopción de una versión retirada puede conservarse en un proyecto que ya la usa; no se ofrece como nueva adopción. No sobrescribir plantilla publicada ni modificar archivos formales ya usados. Cambios curriculares y de plantilla son actos diferentes aunque ambos requieran análisis de dependencias.

## Dependencias, excepciones y terminado

Consultar [modelo/estados](../03_DATOS_ESTADOS_Y_VERSIONES.md), [trazabilidad](../07_TRAZABILIDAD.md) y [plan](../08_PLAN_DE_IMPLEMENTACION_Y_ENTREGA.md). Para cada RF, diseñar comportamiento completo de consulta, edición autorizada, datos faltantes, bloqueo localizado, estado suspendido/cancelado/cerrado, pérdida de asignación y versión obsoleta. No cerrar componente solo por tener pantallas: ejecutar historias y pruebas vinculadas con permisos reales, archivos/cursos pertinentes e historial conservado. Cualquier parámetro institucional faltante se registra según 08 sin inventarlo.

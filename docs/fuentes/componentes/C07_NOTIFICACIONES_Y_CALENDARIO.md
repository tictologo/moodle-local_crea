# C07 — Notificaciones y calendario

**Producto:** CREA - Gestión de la virtualización · plugin local_crea para Moodle 4.5.

**Base documental:** acuerdos aprobados y prototipo unificado V2.33. **Edición:** 1.0 · 2026-12-05.

**Propósito:** Hacer visibles las acciones pendientes y avisar por eventos y vencimientos según calendario institucional.

**Actores:** Personas asignadas y líder administrador de calendario.

**Interfaces:** UI-C07-001, UI-C07-002. [Catálogo](../04_DISENO_DE_INTERFACES.md).

## Requisitos funcionales

<a id="rf-c07-001"></a>
### RF-C07-001 — Bandeja persistente de pendientes

Pendiente incluye proyecto/objeto/versión, acción/responsable, creación/fecha objetivo, severidad/motivo y vínculo. Lectura es estado del aviso, no resolución. Retiro o sustitución deja pendiente sin efecto con relación a nueva versión e historial. Recomendaciones sin escalamiento por defecto.

**Reglas:** [RN-007](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-007), [RN-008](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-008), [RN-012](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-012), [RN-022](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-022), [RN-028](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-028).

**Historia:** [HU-C07-001](../05_HISTORIAS_DE_USUARIO.md#hu-c07-001). **Interfaz:** [UI-C07-001](../04_DISENO_DE_INTERFACES.md#ui-c07-001). **Pruebas:** [PA-C07-001A](../06_PRUEBAS_DE_ACEPTACION.md#pa-c07-001a), [PA-C07-001B](../06_PRUEBAS_DE_ACEPTACION.md#pa-c07-001b).

<a id="rf-c07-002"></a>
### RF-C07-002 — Notificar eventos relevantes

Eventos: asignación/reasignación, presentación/devolución/conformidad, observaciones, guion/candidato/aceptación, cambios/cancelación/pausa externa, solicitudes institucionales, encargo/ajustes/listo/entrega/recepción, suspensión/reanudación/reapertura y fechas. Aviso en Moodle y correo según evento/configuración; agrupar hallazgos de una revisión, no cada guardado ni correo propio. Excluir resumen diario.

**Reglas:** [RN-004](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-004), [RN-007](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-007), [RN-012](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-012), [RN-017](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-017), [RN-022](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-022), [RN-023](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-023).

**Historia:** [HU-C07-002](../05_HISTORIAS_DE_USUARIO.md#hu-c07-002). **Interfaz:** [UI-C07-001](../04_DISENO_DE_INTERFACES.md#ui-c07-001). **Pruebas:** [PA-C07-002A](../06_PRUEBAS_DE_ACEPTACION.md#pa-c07-002a), [PA-C07-002B](../06_PRUEBAS_DE_ACEPTACION.md#pa-c07-002b).

<a id="rf-c07-003"></a>
### RF-C07-003 — Recordatorios y escalamiento hábil

Valores iniciales configurables de RN-022. +1 a responsable/DI, +3 añade líder y cada tres hábiles después. Si responsable es líder: líder y DI, sin crear superior externo. Sin fecha no vence; tras tres hábiles avisar a DI/solicitante para acordarla, conforme al acuerdo de seguimiento. Resolver/retirar/cancelar detiene, suspensión pausa y reanudación revisa fechas sin avalancha atrasada.

**Reglas:** [RN-012](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-012), [RN-013](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-013), [RN-020](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-020), [RN-021](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-021), [RN-022](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-022), [RN-023](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-023).

**Historia:** [HU-C07-003](../05_HISTORIAS_DE_USUARIO.md#hu-c07-003). **Interfaz:** [UI-C07-001](../04_DISENO_DE_INTERFACES.md#ui-c07-001). **Pruebas:** [PA-C07-003A](../06_PRUEBAS_DE_ACEPTACION.md#pa-c07-003a), [PA-C07-003B](../06_PRUEBAS_DE_ACEPTACION.md#pa-c07-003b).

<a id="rf-c07-004"></a>
### RF-C07-004 — Administrar calendario y fechas

America/Bogota, lunes-viernes con festivos/cierres institucionales registrados por líder. Mostrar fecha no hábil, siguiente hábil propuesto y mantener con motivo. Distinguir fecha general autorizada por líder y operativa coordinada por DI. Cambiar calendario recalcula solo avisos; fecha fin del día, hechos inmutables y registro externo separado.

**Reglas:** [RN-003](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-003), [RN-007](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-007), [RN-020](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-020), [RN-021](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-021), [RN-022](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-022).

**Historia:** [HU-C07-004](../05_HISTORIAS_DE_USUARIO.md#hu-c07-004). **Interfaz:** [UI-C07-002](../04_DISENO_DE_INTERFACES.md#ui-c07-002). **Pruebas:** [PA-C07-004A](../06_PRUEBAS_DE_ACEPTACION.md#pa-c07-004a), [PA-C07-004B](../06_PRUEBAS_DE_ACEPTACION.md#pa-c07-004b).

## Matriz de eventos y destinatarios

| Evento formal | Destinatarios según acción esperada | Tratamiento |
|---|---|---|
| Asignación/reasignación/retirada | Personas entrantes y coordinación DI/supervisor pertinentes | Terminar acceso/avisos por asignación saliente; conservar constancia sin divulgar datos posteriores. |
| Presentación/devolución/conformidad de diseño o guion | Revisores asignados o DI según paso | Pendiente accionable en objeto/versión; agrupar hallazgos de una misma revisión. |
| Observación/atención/verificación/reapertura | Responsable o revisor competente | Estado del hallazgo y origen; recomendación no escala por defecto. |
| Informe de producción/candidato/aceptación | DI y actores internos que deban actuar | Externo no recibe perfil; comunicación externa registrada por DI con evidencia. |
| Cambio/pausa/cancelación/sustitución | Responsables afectados, DI y supervisor si impacto institucional | Distinguir petición de pausa externa y confirmación informada. |
| Solicitud institucional/decisión/fecha | Supervisor responsable, solicitante y asignados afectados | Leer no resuelve; motivos y efectos trazados. |
| Encargo/ajustes/listo/entrega/recepción | EV nominal y DI según siguiente actuación; supervisor en seguimiento institucional pertinente | No enviar a todo EV ni al cliente; cierre detiene recordatorios de revisión cerrada. |
| Suspensión/reanudación/cancelación/reapertura | Asignados con autorización vigente | Pausar/detener o retomar seguimiento vigente sin avalancha histórica. |

El correo se aplica según evento/configuración institucional; no hay correo por cada guardado ni por la propia acción. Mantener aviso/evento y pendiente con responsabilidades separadas; fallos/reintentos de correo no duplican la actuación de negocio. El contenido del correo no debe filtrar documentos internos a destinatarios sin autorización vigente.

## Seguimiento temporal

| Momento | Destino y efecto |
|---|---|
| -1 día hábil | Responsable de acción. |
| Día objetivo | Vence hoy; plazo hasta fin del día de Bogotá. Sin resumen diario. |
| +1 hábil | Responsable y DI; deduplicar si coinciden. |
| +3 hábiles | Responsable, DI y supervisor/líder pertinente. |
| Cada tres hábiles posteriores | Mismos destinatarios pertinentes mientras siga vigente y vencido. |
| Pendiente sin fecha | No clasificar vencido. A los tres hábiles, aviso a DI/solicitante para acordar fecha, sin inventarla. |
| Responsable líder | Líder y DI; no inventar escalamiento fuera de cuatro funciones. |

Resolver, retirar/sustituir solicitud o cancelar termina avisos futuros de ese pendiente. Reasignar cambia destinos. Suspensión pausa; reanudar exige revisar fechas y emitir seguimiento actualizado, no reenviar todos los recordatorios atrasados.

Líder mantiene calendario lunes-viernes con festivos/cierres institucionales. Registrar/publicar versión; recalcular avisos futuros sin mover fechas comprometidas. Advertir no hábil y proponer siguiente; conservar fecha excepcional exige confirmación/motivo. Los compromisos operativos los coordina DI dentro del general; afectar general requiere supervisor.

## Dependencias, excepciones y terminado

Consultar [modelo/estados](../03_DATOS_ESTADOS_Y_VERSIONES.md), [trazabilidad](../07_TRAZABILIDAD.md) y [plan](../08_PLAN_DE_IMPLEMENTACION_Y_ENTREGA.md). Para cada RF, diseñar comportamiento completo de consulta, edición autorizada, datos faltantes, bloqueo localizado, estado suspendido/cancelado/cerrado, pérdida de asignación y versión obsoleta. No cerrar componente solo por tener pantallas: ejecutar historias y pruebas vinculadas con permisos reales, archivos/cursos pertinentes e historial conservado. Cualquier parámetro institucional faltante se registra según 08 sin inventarlo.

# Contexto del proyecto (memoria compartida)

Memoria del proyecto **legible por cualquier agente** (Claude Code, Codex, Antigravity). Si algo aquí contradice `docs/decisiones.md`, prevalece el registro de decisiones.

Última sincronización: 2026-12-07 (cierre de S8: PR 10 abierta, pendiente de fusión con CI en verde; S7 fusionada como a94a1ff).

## Producto
- **CREA - Gestión de la virtualización** (`local_crea`), plugin local de Moodle para la Universidad Católica Luis Amigó. Gestiona la virtualización de cursos desde la demanda hasta «Recibido conforme por Experiencia Virtual».
- Responsable del producto: Alejandro. Idioma de trabajo: español.
- Repositorio: `tictologo/moodle-local_crea`. Entorno de pruebas: Moodle 4.5 local (Laragon) con el plugin en `moodle/local/crea`; en el mismo sitio están `local_syllabus`, commander, reminders, mail, easycustmenu y moodlecheck.
- Especificación: CREA 1.0, copia fija en `docs/fuentes/` (documentos 01–08, componentes C01–C07 y prototipo `virtualizacion_v2_33.html`). 60 requisitos, 60 historias, 144 escenarios de aceptación (PA), 30 reglas (RN) y 21 interfaces (UI). No se edita; las fichas de `docs/etapas/` citan sus IDs.

## Componentes de la versión 1
C01 Centro de dirección · C02 Syllabus y plantillas · C03 Diseño instruccional · C04 Recursos, guiones y producción · C05 Semilla y construcción Moodle · C06 Validación y recepción EV · C07 Notificaciones y calendario. Fuera: repositorio institucional, Apolo, entrega al cliente y apertura de oferta (RN-024).

## Funciones
| Función | Hace | No puede |
| --- | --- | --- |
| Diseñador instruccional (DI) | Dirige el proyecto; único que edita diseño, contenidos, actividades y guiones (RN-002); presenta versiones, construye en la semilla, emite el encargo a EV | Validar su propio diseño ni ser experto, supervisor o EV en el mismo proyecto (RN-005, RN-009) |
| Experto temático | Valida la disciplina sobre un objeto y una versión, con evidencia | Editar el diseño; su lectura no aprueba (RN-012) |
| Líder del ámbito / supervisor designado | Líder: registra, programa, asigna, publica plantillas y calendario. Supervisor: valida la pedagogía y decide actos sobre el proyecto (D5) | Editar diseño; ser supervisor donde es DI (RN-003) |
| Experiencia Virtual (EV) | Entra solo por encargo nominal; 12 controles; ajustes técnicos; «Listo para entrega» y recepción conforme | Acceder antes del encargo o tener otra función en el proyecto (RN-004, RN-009) |

## Etapa y plan
- Plan aprobado el 5 dic 2026: https://claude.ai/artifact/MH64oj8PvbaNdfnvLFRbCR. MVP opción B, liberación 0.5.0 el 15 dic 2026 (P1).
- **Etapa de desarrollo desde el 6 dic 2026.** Puerta de diseño cerrada: prototipos P1–P6 aprobados (`docs/prototipos/`) y diseño técnico T1 aprobado (`docs/diseno/t1-diseno-tecnico.md`, 23 tablas MVP, DT-1..DT-7). S1 creó el esqueleto instalable y la CI 4.5 + 5.3. S2 creó ámbitos, habilitaciones, proyecto, asignaciones, actos y la política de acceso central (`classes/local/access/access_service.php`). S3 creó versiones fijas (`evidence/snapshot`), archivos con huella y citación (`evidence/file_store`) y descargas solo por la política (`evidence/file_access`, `local_crea_pluginfile`); la PR 3 se fusiona después de la revisión de Codex S1–S3. S4 (PR 5, fusionada en `main`) añade el adaptador de Syllabus en `classes/local/syllabus/`, el servicio de proyectos en `classes/local/project/` (registrar, guardar y programar con mínimos) y un usuario de servicio configurable en ajustes (`local_crea/serviceuser`); esa cuenta no puede ser `nologin`, porque Syllabus la rechaza. S5 (PR 6, fusionada en `main`, versión 2026120701 / 0.4.1) añade la vista Proyectos del Centro de dirección con indicadores desde un corte, «Mis proyectos», «Abrir proyecto» (`project.php`) y el asistente «Registrar iniciativa» en modal; la acción `portfolio` está en `access_service`. S6 (PR 7, fusionada, versión 2026120702 / 0.4.2) añade las tablas `local_crea_decision` y `local_crea_holiday` y `commitment.title`; `calendar_service` calcula días hábiles en America/Bogota (publicar o retirar un día es un acto con versión y no mueve compromisos); `schedule_service` deja que solo el supervisor designado reprograme el compromiso general o decida la solicitud del DI (D5), mientras el DI solicita y coordina fechas operativas; la pestaña Compromisos del Centro (`index.php?tab=commitments`) y `commitments.php` muestran la vista. S7 (PR 9, versión 2026120703 / 0.4.3, sin cambio de esquema) añade `decision_service` (el DI solicita suspensión o cancelación con evidencia; el supervisor designado decide, suspende, cancela, reanuda revisando o conservando compromisos y reabre por componente; una actuación directa deja obsoletas las solicitudes del mismo tipo y la cancelación anula las pendientes), `availability_service` (disponibilidad declarada por persona con fuente, como acto), el bloque «Requiere decisión» en Proyectos y en la vista del supervisor, el pie de «Gestión del proyecto» y la pestaña Asignaciones con tarjetas por persona (decisiones S7-1 a S7-9). Pendiente: página del calendario y «Confirmar o reprogramar» (S19), fechas operativas desde la ficha (S11). S8 (PR 10, abierta, versión 2026120704 / 0.4.4 con paso de actualización) añade la tabla `local_crea_template`: cada versión de una familia de plantillas es un paquete con manifiesto JSON y SHA-256 que no cambia. Desarrollo registra las versiones por `cli/prepare_template.php` (la interfaz no prepara ni edita paquetes); `template_service` publica (con referencia del acto y revisión del paquete) y retira (con motivo) por la vista `templates.php`, con actos `template_prepare`, `template_publish` y `template_withdraw`. Ningún proyecto cambia de plantilla; la estructura nueva exige una versión posterior (RN-029). Pendiente: fuente curricular y registro manual (S9).
- Avance y sesiones: `docs/hoja-de-ruta.md`. Etapas 0–6: `docs/etapas/`.

## Integración con Syllabus
- Syllabus (`tictologo/moodle-local_syllabus`, 1.0.5) publicó el contrato 1.3.0 con «Virtualización», que es CREA (`docs/diseno/contrato-virtualizacion.md` en ese repositorio).
- CREA depende de `local_syllabus` y usa solo su API pública (`request::get_admitted`, `package::get`, `package::adopt`) y sus hooks `project_status_requested` y `project_access_requested`. Nunca lee sus tablas.
- El ítem admitido crea la iniciativa; el paquete fijado es la fuente curricular (D1). La propuesta de módulos y tipología de Syllabus es editable por el DI (D2). Recepción CREA = líder del ámbito (D4).

## Reglas técnicas clave
- Moodle 4.5 + 5.3, PostgreSQL y MariaDB, moodle-plugin-ci en verde (D3).
- Capacidades solo `view`, `enable`, `configure`, `syncsyllabus` en contexto de sistema; la autoridad sale de habilitaciones y asignaciones (`doanything = false`).
- Política de acceso central en cada acción; actos formales solo de inserción; instantáneas congeladas con hash SHA-256; token de concurrencia e idempotencia; identidades estables (la posición nunca es identidad).
- Calendario hábil propio en America/Bogota.

## Decisiones abiertas
DT-6 resuelta (6 dic): se conserva toda la información; la Privacy API no borra nada (S3-14). Abiertas: D7 familia de plantillas ficticia (propuesta S8-6: `tests/fixtures/templates/`, todo ficticio, la instalación no la carga; la institución suministra la real) · DT-7 respaldo (confirmar con TI) · D9 matrícula en la semilla (etapa 5).

## Pendiente de Alejandro
Cuenta de servicio creada (6 dic) con `local/syllabus:readadmitted` y `local/crea:syncsyllabus`; `adoptpackage` en el rol de los líderes. Falta pasarla de `nologin` a autenticación manual (Syllabus rechaza `nologin`, S4-2) y escribir su nombre de usuario en el ajuste `local_crea/serviceuser`. Decidir el cierre de D7 (familia ficticia de S8-6). Visto bueno para fusionar la PR 10 cuando su CI esté en verde.

## Agentes
Puntos de revisión externa: Codex al cerrar S3, S9, S15, S18 y F7; Antigravity al cerrar S7, S10 y F7. La sesión que cierra el punto entrega a Alejandro las instrucciones para el agente. Punto en curso: Antigravity al cerrar S7 (Centro frente a P1 y P2; instrucciones en `docs/revisiones/antigravity/instrucciones-2026-12-07-s7-centro.md`, datos ficticios con `datos-ficticios-s7.php`). Cierre de S8 sin punto de revisión externa. Próximo: Codex al cerrar S9 (S4–S9); llevar también m6 de S8 (consultas por versión en la vista de plantillas).
Claude Code desarrolla y fusiona con CI en verde; Codex revisa código; Antigravity prueba interfaces. Instrucciones externas en `AGENTS.md`; informes en `docs/revisiones/<herramienta>/`.

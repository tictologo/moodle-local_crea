# Hoja de ruta · CREA MVP 0.5.0

Actualizada: 7 dic 2026, 07:50 (Bogotá); S9 en curso desde las 07:45. F1, F2 y F3 completadas (P1–P7 y T1 aprobados; S1–S3 fusionadas tras la revisión de seguridad de Codex). F4 · Centro de dirección en curso: S4 fusionada (PR 5); S5 fusionada (PR 6, 06:12); S6 fusionada (PR 7, 06:24); S7 fusionada ([PR 9](https://github.com/tictologo/moodle-local_crea/pull/9), a94a1ff, 07:08); la revisión de Antigravity al cerrar S7 está en curso. F5 · Fuente curricular y plantillas en curso: S8 fusionada ([PR 10](https://github.com/tictologo/moodle-local_crea/pull/10), 22a5d91, 07:44); D7 aprobada. S9 en curso.

Fuente de verdad del avance hacia la liberación 0.5.0 del 15 dic 2026. Plan aprobado: [CREA · Diagnóstico y plan de implementación](https://claude.ai/artifact/MH64oj8PvbaNdfnvLFRbCR). Desde S1 este archivo manda; el documento [CREA · Hoja de ruta y bitácora](https://claude.ai/artifact/AbmL6fdMonBpG9LJLrf3j4) queda como vista para Alejandro y se mantiene en sincronía.

## Responsables

| Quién | Papel |
| --- | --- |
| Alejandro | Dueño del producto. Aprueba plan, prototipos, diseño técnico, decisiones y el MVP. |
| Claude Code | Desarrolla: prototipos, diseño técnico, código, pruebas PHPUnit y Behat, PRs, corrección de hallazgos, hoja de ruta y traspasos. |
| Codex | Revisor de código independiente: seguridad Moodle, integridad, concurrencia, calidad de las pruebas. Informes en `docs/revisiones/codex/`. |
| Antigravity | Pruebas de usuario e interfaz: recorridos por función desde las PA frente a los prototipos aprobados y V2.33, accesibilidad básica, pantallas estrechas. Informes en `docs/revisiones/antigravity/`. |

## Fases

Orden secuencial (P3): ninguna línea de código del plugin hasta aprobar los prototipos y el diseño técnico.

| Fase | Qué produce | Fechas | Hace | Revisa o prueba | Aprueba | Puerta de salida | Estado |
| --- | --- | --- | --- | --- | --- | --- | --- |
| F0 · Plan y decisiones | Diagnóstico, MVP, decisiones D1–D9 | 5 dic | Claude Code | — | Alejandro | Plan aprobado | Completada |
| F1 · Prototipos de interfaz | P1–P7 como artefactos navegables, fieles a V2.33 | 5–8 dic | Claude Code | Antigravity recorre P1–P6 por función | Alejandro, uno por uno | Puerta de interfaces: P1–P7 aprobados | Completada |
| F2 · Diseño técnico | T1: datos, política de acceso, actos, instantáneas, eventos, API de Syllabus (documento, sin código) | 8 dic | Claude Code (Opus) | Codex (lectura del diseño) | Alejandro | Puerta de diseño | Completada |
| F3 · Base segura (etapa 0) | S1–S3: esqueleto, CI 4.5+5.3, ámbitos, asignaciones, incompatibilidades, actos inmutables, versiones y archivos | 8–9 dic | Claude Code | Codex: seguridad S1–S3 | Claude fusiona con CI en verde | Toda petición pasa por la política; URL directa rechazada | Completada |
| F4 · Centro de dirección (etapa 1) | S4–S7: iniciativa desde Syllabus, Proyectos e indicadores, Compromisos y calendario hábil, decisiones y suspensión | 9–10 dic | Claude Code | Codex S4–S9; Antigravity: Centro frente a P1 y P2 | Claude fusiona con CI en verde | Cifra y detalle coinciden con el mismo corte | En curso |
| F5 · Fuente curricular y plantillas (etapa 2) | S8–S10: plantillas por versión, paquete Syllabus y registro manual, inicio de desarrollo | 11 dic | Claude Code | Codex S4–S9 y S10–S15; Antigravity: C02 y ficha | Claude fusiona con CI en verde | Ninguna adopción migra contenido en silencio | En curso |
| F6 · Diseño instruccional (etapa 3) | S11–S19: ficha y pestañas, módulos, Explora/Comparte/Demuestra, matriz 80/20, presentación, validaciones, observaciones, cambio de estructura, avisos y recordatorios | 12–14 dic | Claude Code | Codex S10–S15 y aislado S16–S18 | Claude fusiona con CI en verde | Reordenar módulos no pierde objetivos, recursos ni observaciones | Pendiente |
| F7 · Calidad y liberación | S20–S22: accesibilidad, PA del MVP con evidencia, defectos, instalación limpia 4.5 y 5.3, guía, 0.5.0 | 15 dic | Claude Code | Codex: revisión final de seguridad; Antigravity: pasada final | Alejandro: aceptación del MVP | MVP aceptado | Pendiente |
| F8 a F11 · Después del MVP (ver apartado) | C04 recursos y producción, C05 semilla, C06 validación y recepción EV, hasta «Recibido conforme por Experiencia Virtual» | Por planear | Claude Code | Codex y Antigravity | Alejandro | V1 completa | Por planear |

Si hay retraso, primero sale del MVP el cambio de estructura (S18) y luego el escalamiento de recordatorios.

## Sesiones

| Día | Código | Entregable | Fase | Estado |
| --- | --- | --- | --- | --- |
| Sáb 5 | P1 | Navegación por función y Centro: Proyectos, Compromisos, Asignaciones (UI-C01-001, 003, 004) | F1 | Aprobado |
| Sáb 5 | P2 | Gestión, programación, inicio y asignaciones en modales; bandeja y calendario (UI-C01-002, UI-C07-001, 002) | F1 | Aprobado |
| Sáb 5 | P3 | Syllabus: paquete adoptado, registro manual, plantillas (UI-C02-001, 002) | F1 | Aprobado |
| Dom 6 | P4 | Ficha, selector de alcance, seis pestañas y diseño modular Explora/Comparte/Demuestra (UI-C03-001, 002) | F1 | Aprobado |
| Lun 7 | P5 | Diseño transversal: presentación, matriz 80/20, guía, recursos generales (UI-C03-003) | F1 | Aprobado |
| Lun 7 | P6 | Validaciones, observaciones, bloqueos y cambio de estructura (UI-C03-004) | F1 | Aprobado |
| Mar 8 | P7 | Ajustes de prototipos y aprobación definitiva | F1 | Aprobado |
| Mar 8 | T1 | Diseño técnico (documento, sin código) | F2 | Aprobado |
| Dom 6 | S1 | Esqueleto, CI 4.5+5.3, CLAUDE.md, AGENTS.md, fichas de etapa, docs/ | F3 | Completada |
| Dom 6 | S2 | Ámbitos, habilitaciones, asignaciones e incompatibilidades | F3 | Completada (PR 2) |
| Mié 9 | S3 | Actos inmutables, versiones y archivos | F3 | Completada (PR 3) |
| Mié 9 | S4 | Iniciativa y programación desde ítems admitidos de Syllabus | F4 | Completada (PR 5) |
| Jue 10 | S5 | Vista Proyectos e indicadores | F4 | Completada (PR 6, fusionada en 606fea7) |
| Jue 10 | S6 | Compromisos, calendario hábil y reprogramación | F4 | Completada (PR 7, fusionada en b3ff829) |
| Jue 10 | S7 | Disponibilidad, decisiones, suspensión y cancelación | F4 | Completada (PR 9, fusionada en a94a1ff) |
| Vie 11 | S8 | Plantillas: familias, versiones, publicar y retirar | F5 | Completada (PR 10, fusionada en 22a5d91) |
| Vie 11 | S9 | Fuente curricular: paquete Syllabus y registro manual | F5 | En curso |
| Vie 11 | S10 | Corrección, nueva versión, otra plantilla e inicio de desarrollo | F5 | Pendiente |
| Sáb 12 | S11 | Ficha, selector y seis pestañas | F6 | Pendiente |
| Sáb 12 | S12 | Módulos y Explora | F6 | Pendiente |
| Sáb 12 | S13 | Comparte y Demuestra | F6 | Pendiente |
| Dom 13 | S14 | Matriz evaluativa 80/20 | F6 | Pendiente |
| Dom 13 | S15 | Presentación de 5 páginas, guía y recursos generales | F6 | Pendiente |
| Dom 13 | S16 | Presentar versión y validaciones de experto y supervisor | F6 | Pendiente |
| Lun 14 | S17 | Observaciones, bloqueos y cambios con impacto | F6 | Pendiente |
| Lun 14 | S18 | Cambio de estructura con contenido | F6 | Pendiente |
| Lun 14 | S19 | Pendientes, avisos y recordatorios con escalamiento | F6 | Pendiente |
| Mar 15 | S20 | Accesibilidad y ejecución de las PA del MVP con evidencia | F7 | Pendiente |
| Mar 15 | S21 | Corrección de defectos e instalación limpia en 4.5 y 5.3 | F7 | Pendiente |
| Mar 15 | S22 | Liberación 0.5.0, guía de instalación y demostración | F7 | Pendiente |

## Después del MVP

El MVP 0.5.0 llega a «Diseño validado». Para completar la versión 1 acordada («Recibido conforme por Experiencia Virtual») faltan cuatro fases; cada una empieza con prototipos aprobados y diseño técnico.

| Fase | Qué incluye | Requisitos | Interfaces | Depende de | Estado |
| --- | --- | --- | --- | --- | --- |
| F8 · Recursos, guiones y producción (etapa 4) | Necesidades y usos, inventario y recursos externos, guiones con versión fija, autorización y producción, candidatos y aceptación, cambios, cancelaciones, sustituciones, desacuerdos y custodia de archivos | RF-C04-001 a 010 | UI-C04-001 a 003 | MVP; catálogo de tipologías | Por planear |
| F9 · Semilla y construcción Moodle (etapa 5) | Vincular semilla, inventariar y asociar, generar y actualizar por partes, completar y verificar montaje, discrepancias, cambio de curso semilla | RF-C05-001 a 006 | UI-C05-001 a 003 | F8; semilla y formato reales; D9 | Por planear |
| F10 · Validación, entrega y recepción EV (etapa 6) | Revisión final, encargo nominal a EV, doce controles, ajustes finales, listo para entrega, recepción conforme y reapertura | RF-C06-001 a 007 | UI-C06-001 a 003 | F8 y F9; atribuciones de EV | Por planear |
| F11 · Paso a producción | Respaldo y restauración, instalación y actualización completas, rendimiento y dimensionamiento, piloto con cursos reales y aceptación | RF-X-004, 005, 007, 008 | — | F10; cursos piloto; D8 | Por planear |

Si el MVP se atrasa, el cambio de estructura (RF-C03-009) y el escalamiento de recordatorios (RF-C07-003) pasan a F8.

**Fuera del requerimiento inicial** (especificación CREA 1.0, no están en ninguna fase):
- Repositorio institucional de consulta y reutilización: segunda fase del producto.
- Integración con Apolo y perfiles propios de productores: posterior.
- Entrega al cliente y apertura real de oferta y matrícula: fuera de CREA.
- No exigidos en la versión inicial: constructor libre de plantillas, editor integrado de guiones, importación automática de syllabus (D1 la cubre en parte), catálogo y restauración automática de semillas, migración automática de contenido entre cursos.
- Excluidos: nuevas tipologías diagnósticas de Explora, resumen diario, control de asistencia, ranking de personas, cálculo automático de capacidad y depuración automática por antigüedad.

## Puntos de revisión con Codex y Antigravity

Regla de Alejandro (6 dic 2026): la sesión que cierra un punto entrega a Alejandro, en su último mensaje, las instrucciones listas para pegar al agente, y lo anota en el traspaso. Cada traspaso dice cuál es el próximo punto. Los informes vuelven a `docs/revisiones/<herramienta>/` y la sesión siguiente los lleva a correcciones o a `docs/decisiones.md`.

| Al cerrar | Agente | Qué revisa |
| --- | --- | --- |
| S3 | Codex | Seguridad de la base S1–S3: política de acceso, asignaciones, actos, versiones y archivos |
| S7 | Antigravity | Centro de dirección frente a P1 y P2, por función |
| S9 | Codex | Centro de dirección y adaptador de Syllabus (S4–S9) |
| S10 | Antigravity | Syllabus, plantillas y ficha frente a P3 |
| S15 | Codex | Diseño instruccional (S10–S15) |
| S18 | Codex | Validaciones, observaciones y cambio de estructura, aislado (S16–S18) |
| F7 | Codex y Antigravity | Revisión final de seguridad y pasada final de interfaz |

## Puertas de calidad

**Prototipo (F1).** Publicado como artefacto con librerías embebidas; fiel a V2.33; plantillas Mustache reales y solo clases Bootstrap comunes a 4.6 y 5.3; cada acción dice quién decide (D5); aprobado por Alejandro en su hilo.

**Sesión con código (F3–F7).**
1. PR con moodle-plugin-ci completo en verde en la matriz 4.5 + 5.3 con PostgreSQL y MariaDB. Nunca se desactiva una prueba para obtener verde.
2. Cada prueba cita la PA que cubre; pruebas negativas de permisos y concurrencia.
3. El agente `control-calidad` revisó el diff.
4. El agente `seguimiento` actualizó esta hoja de ruta, la bitácora y, si aplica, `docs/decisiones.md`.
5. Traspaso con la skill `traspaso`.

**Fase.** Hallazgos bloqueantes y mayores de Codex y Antigravity corregidos o registrados como decisión.

## Bitácora

Más reciente primero. Horas en Bogotá.

| Fecha | Fase | Avance | Quién |
| --- | --- | --- | --- |
| 7 dic 2026, 07:45 | F5 | S8 fusionada: [PR 10](https://github.com/tictologo/moodle-local_crea/pull/10) en `main` (22a5d91, squash, 07:44) con CI en verde en las cuatro celdas más `syllabus-contract` y confirmación de Alejandro. D7 aprobada por Alejandro (07:43) tal como S8-6: la familia ficticia v0–v3 vive solo en las pruebas. Empieza S9 (paquete Syllabus y registro manual). | Claude Code |
| 7 dic 2026, 07:50 | F5 | S8 completada: [PR 10](https://github.com/tictologo/moodle-local_crea/pull/10) «versiones de plantillas institucionales (preparar, publicar y retirar)», head 8065756 (commits a7a767e, 8499987 y 8065756 sobre `main`), abierta y pendiente de fusión. Tabla `local_crea_template` (una fila por versión con manifiesto JSON canónico y su SHA-256, que no cambia; solo cambian estado, autor, fecha, referencia y motivo); versión 2026120704 / 0.4.4 con paso de actualización. `template_service`: preparar por `cli/prepare_template.php` (desarrollo, sin interfaz), publicar con referencia y revisión del paquete, retirar con motivo; actos `template_prepare`, `template_publish` y `template_withdraw`; ningún proyecto cambia de plantilla. Vista `templates.php` «Versiones de plantillas institucionales» (UI-C02-002, P3) con «Plantillas» en la navegación de los líderes. Familia ficticia «Curso modular CREA (ficticia)» v0–v3 en `tests/fixtures/templates` como propuesta para cerrar D7 (sigue abierta hasta que Alejandro la cierre). PA cubiertas: PA-C02-004A y PA-C02-004B, citadas en `tests/`. Pruebas: 130 PHPUnit en verde en local (Moodle 4.5, PostgreSQL 16, según reporte de la sesión). CI del primer push (a7a767e): las cuatro celdas terminaron en fallo; según el reporte de la sesión, PHPUnit y Behat (21 escenarios, 4 de `templates.feature`) pasaron y solo falló phpcs, pero los registros de los jobs no son accesibles desde esta sesión y no se pudo verificar. Corregido en 8065756; la CI de ese head estaba en curso al cerrar, así que la PR no se fusiona hasta que esté en verde. Revisión `control-calidad`: 0 bloqueantes de código, 3 mayores y 10 menores; corregidos salvo m6 (consultas por versión en la vista, para Codex en S9) y m10 (prueba de lock ocupado), aceptados (S8-8). Decisiones S8-1 a S8-8 en `docs/decisiones.md`. Punto de revisión externa: ninguno en este cierre; próximo Codex al cerrar S9 (S4–S9). Traspaso [`docs/traspasos/2026-12-07-S8.md`](traspasos/2026-12-07-S8.md). | Claude Code |
| 7 dic 2026, 07:20 | F4 | S7 fusionada: [PR 9](https://github.com/tictologo/moodle-local_crea/pull/9) en `main` (a94a1ff, squash, 07:08) con CI en verde en las cuatro celdas más `syllabus-contract` y visto bueno de Alejandro. Antigravity recorre el Centro de dirección frente a P1 y P2 en paralelo; sus ajustes irán en una PR aparte. F4 queda «En curso» hasta recibir ese informe. Empieza S8 (F5). | Claude Code |
| 7 dic 2026, 07:05 | F4 | S7 completada: [PR 9](https://github.com/tictologo/moodle-local_crea/pull/9) «decisiones, suspensión, cancelación y disponibilidad declarada», abierta y pendiente de fusión con visto bueno de Alejandro; head 6e556b7 (commits c062703, 978504b y 6e556b7 sobre `main`). `decision_service`: solicitar, decidir, suspender, cancelar, reanudar y reabrir, con solicitudes obsoletas y anuladas; `availability_service`: disponibilidad declarada con fuente; formularios `request_institutional`, `decide_institutional`, `institutional_form`, `assign_form` y `availability_form`; bloque de decisiones (`decisions_block`, `decision_card`), vista Asignaciones (`assignments_view`) y pie de «Gestión del proyecto». Versión 2026120703 / 0.4.3, sin paso de actualización (S7-8). PA cubiertas: PA-C01-008A/B y PA-C01-009A/B, citadas en `tests/`. Pruebas: 123 PHPUnit reportadas en local (Moodle 4.5, PostgreSQL 16, no reejecutadas al cierre); Behat `decisions.feature` con 5 escenarios (2 @javascript). CI del head 978504b en verde en las cuatro celdas (4.5/8.1/PostgreSQL, 4.5/8.3/MariaDB, 5.3/8.4/PostgreSQL, 5.3/8.4/MariaDB) más `syllabus-contract`; CI del head 6e556b7 en curso al cerrar, así que la PR no se fusiona hasta que esté en verde. Revisión `control-calidad`: 0 bloqueantes de código, 3 mayores (M1 sondeo de ids de decisión, M2 rollback en `availability_service`, M3 pruebas de revisión desfasada e ids manipulados) corregidos; menores m1–m3 corregidos; m4, m5 y la prueba de lock ocupado aceptados (S7-9). Decisiones S7-1 a S7-9 en `docs/decisiones.md`. Punto de revisión externa: Antigravity al cerrar S7 (Centro frente a P1 y P2); instrucciones en [`docs/revisiones/antigravity/instrucciones-2026-12-07-s7-centro.md`](revisiones/antigravity/instrucciones-2026-12-07-s7-centro.md) y datos ficticios en `docs/revisiones/antigravity/datos-ficticios-s7.php`. F4 sigue «En curso» hasta la fusión de la PR 9 y esa revisión. Próximo punto de revisión externa: Codex al cerrar S9 (S4–S9). Traspaso [`docs/traspasos/2026-12-07-S7.md`](traspasos/2026-12-07-S7.md). | Claude Code |
| 7 dic 2026, 06:30 | F4 | S6 completada: [PR 7](https://github.com/tictologo/moodle-local_crea/pull/7) «compromisos, calendario hábil y reprogramación», head 1653f7e, fusionada en `main` (b3ff829, 06:24) con la autorización de Alejandro (7 dic, 06:14) y CI en verde en las cuatro celdas (4.5/8.1/PostgreSQL, 4.5/8.3/MariaDB, 5.3/8.4/PostgreSQL, 5.3/8.4/MariaDB) más `syllabus-contract`. Tablas `local_crea_decision` y `local_crea_holiday`, y `commitment.title` (fechas operativas); versión 2026120702 / 0.4.2 (S5 fusionó antes con 2026120701). `calendar_service`: días hábiles en America/Bogota; publicar o retirar un día es un acto con versión y no mueve compromisos. `schedule_service`: el supervisor designado reprograma o decide la solicitud del DI (D5); el DI solicita y coordina fechas operativas. Vista Compromisos (UI-C01-003) conectada a la pestaña del Centro (`index.php?tab=commitments`) y a `commitments.php`; «Consultar» con historial y formularios en modal. Privacidad de decisiones y calendario. PA cubiertas: PA-C01-007A y PA-C01-007B. Pruebas: 109 funciones PHPUnit en `tests/` (109 pasadas en local con Moodle 4.5 y PostgreSQL 16, según reporte de la sesión, no reejecutadas al cierre); Behat `commitments.feature` con 3 escenarios. Revisión `control-calidad`: 0 bloqueantes, 3 mayores y 10 menores. Mayores corregidos: historial de inicio, operativas tras adelantar el general (`operationalafter`), negativas de operativas y decisión obsoleta. Menores m1, m2, m3, m5, m6, m8 y m10 corregidos; m4, m7 y m9 aceptados (`day` no es palabra reservada, verificado). Decisiones S6-1 a S6-8 en `docs/decisiones.md`. Pendientes: página del calendario y pendientes de «Confirmar o reprogramar» en S19; actuaciones institucionales y evidencia de la solicitud en S7; registro de fechas operativas desde la ficha en S11. Próximo punto de revisión externa: Antigravity al cerrar S7. Traspaso [`docs/traspasos/2026-12-07-S6.md`](traspasos/2026-12-07-S6.md). Cierre de S5: PR 6 fusionada en `main` a las 06:12 (606fea7). | Claude Code |
| 7 dic 2026, 06:10 | F4 | S5 completada: [PR 6](https://github.com/tictologo/moodle-local_crea/pull/6) «vista Proyectos, indicadores y asistente “Registrar iniciativa”», head 9a8c590 (tres commits sobre `main`), abierta y pendiente de fusión con visto bueno de Alejandro. Centro de dirección: indicadores ini/act/dec/ven desde un mismo corte, filtros, situación, bloqueos y ficha de gestión; vista «Mis proyectos» para no líderes; resumen «Abrir proyecto» (`project.php`); asistente «Registrar iniciativa» de cuatro pasos (`initiative_form`, formulario dinámico con `core_form/modalform`); acción `portfolio` en `access_service`. Versión 2026120701 / 0.4.1, sin paso de actualización. PA cubiertas: PA-C01-001A/B, 002A/B, 005A/B y 006A/B, citadas en `tests/`. 90 PHPUnit reportadas en local por la sesión (no reejecutadas al cierre). CI en verde en el head 9a8c590 en las cuatro celdas (4.5/8.1/PostgreSQL, 4.5/8.3/MariaDB, 5.3/8.4/PostgreSQL, 5.3/8.4/MariaDB) más `syllabus-contract`. Revisión `control-calidad`: 0 bloqueantes, 1 mayor (XSS por el título de los modales) y 6 menores; corregidos (S5-9). Decisiones S5-1 a S5-9 en `docs/decisiones.md`. Coordinación con S6 (PR 7): quien fusione segundo sube la versión a 2026120702 y conecta la pestaña Compromisos. Traspaso previsto: `docs/traspasos/2026-12-07-S5.md` (aún no existe en el repositorio). | Claude Code |
| 7 dic 2026, 05:25 | F4 | [PR 5](https://github.com/tictologo/moodle-local_crea/pull/5) fusionada en `main` (85bbdc4) con CI en verde y confirmación de Alejandro. S5 (Proyectos e indicadores) y S6 (Compromisos y calendario) arrancan en paralelo: S6 crea `local_crea_decision` y `local_crea_holiday`; quien fusione segundo toma versión mayor y pone su paso de actualización después. | Claude Code |
| 7 dic 2026, 04:00 | F4 | S4 completada: [PR 5](https://github.com/tictologo/moodle-local_crea/pull/5) «iniciativa y programación desde ítems admitidos de Syllabus», head b640fb9, abierta y pendiente de fusión. Dependencia de `local_syllabus` fijada en v1.1.0 (contrato 1.3.0) y adaptador en `classes/local/syllabus/`; sincronización idempotente con tarea, ad hoc y CLI (`cli/reconcile_syllabus.php`); ítems sin ámbito único quedan en la lista del administrador; usuario de servicio configurable en ajustes (`local_crea/serviceuser`); `project_service` registra, guarda y programa con mínimos (PA-C01-002B conserva el borrador); hooks de acceso y estado con prioridad 0 tras el proveedor simulado; tablas `commitment` y `dependency`; actualización 2026120700 / 0.4.0; privacidad completa. Pruebas: 79 PHPUnit en local (Moodle 4.5 + PostgreSQL 16 con Syllabus instalado, reportado por la sesión). PA cubiertas: PA-C01-001A/B, PA-C01-002A/B y negativas PA-X-001B y PA-X-002B. CI en verde en el head b640fb9 en las cuatro celdas (4.5/8.1/PostgreSQL, 4.5/8.3/MariaDB, 5.3/8.4/PostgreSQL, 5.3/8.4/MariaDB) más `syllabus-contract`. Revisión `control-calidad`: 0 bloqueantes, 0 mayores, 10 menores; corregidos en S4-11 y el resto aceptado o aplazado. Decisiones S4-1 a S4-11 en `docs/decisiones.md`. Hallazgo: Syllabus rechaza usuarios `nologin` en `get_admissions`/`get_admitted`; la cuenta de servicio debe pasar a autenticación manual con contraseña aleatoria (acción pedida a Alejandro, S4-2). El asistente «Registrar iniciativa» de P1 pasa a S5 con la vista Proyectos (S4-9). Traspaso: `docs/traspasos/2026-12-07-S4.md`. | Claude Code |
| 6 dic 2026, 15:10 | F3 | Revisión de Codex S1–S3 ([PR 4](https://github.com/tictologo/moodle-local_crea/pull/4)): 1 bloqueante y 6 mayores, corregidos en la PR 3 con pruebas (S3-10 a S3-13). Alejandro resolvió DT-6: se conserva toda la información (S3-14). Fusión autorizada por Alejandro con CI en verde. | Claude Code |
| 6 dic 2026, 14:55 | F3 | [PR 3](https://github.com/tictologo/moodle-local_crea/pull/3) fusionada en `main` (feda716) con CI en verde y confirmación de Alejandro, después de la revisión de Codex S1–S3 (PR 4). F3 · Base segura completada: toda petición pasa por la política y una URL directa sin autoridad se rechaza. | Claude Code |
| 6 dic 2026, 14:15 | F3 | S3 completada: [PR 3](https://github.com/tictologo/moodle-local_crea/pull/3) «versiones fijas, archivos con huella y descargas por la política de acceso». Tablas `local_crea_version` y `local_crea_file` (0.3.0, upgrade 2026120602); `evidence/snapshot`, `file_store` y `file_access`; `local_crea_pluginfile()` en `lib.php`; privacidad de versiones y archivos (solo borra borradores nunca citados, DT-6). 57 pruebas PHPUnit con 1088 aserciones en local (Moodle 4.5.17 + PostgreSQL 16). PA cubiertas: PA-X-002A/B, PA-X-003A/B, PA-X-009A/B, PA-X-010A/B y la puerta de la etapa 0 (URL directa sin autoridad rechazada, `file_access_test`). CI en verde en el head b562deb en las cuatro celdas (4.5/8.1/PostgreSQL, 4.5/8.3/MariaDB, 5.3/8.4/PostgreSQL, 5.3/8.4/MariaDB) más `syllabus-contract`. Revisión `control-calidad` atendida en el commit 4d2ee84 (borradores solo para su autor, un acto `file_altered` por archivo, citar con objeto, idempotencia con nombre, choque de índice tratado como stale, privacidad antes que bytes). Decisiones S3-1 a S3-9. Pendiente de fusión: revisión de Codex S1–S3 y sus ajustes (decisión de Alejandro, 6 dic 14:01). Abiertos: `snapshot::present` no verifica que el objeto sea del proyecto (lo hará el servicio que llame, S12–S16); tipo de archivo validado por extensión; phpmd con `continue-on-error` desde S1. Traspaso: `docs/traspasos/2026-12-06-S3.md` (pendiente de escribir por la sesión). | Claude Code |
| 6 dic 2026, 10:10 | F3 | S2 completada: [PR 2](https://github.com/tictologo/moodle-local_crea/pull/2). Tablas `scope`, `enablement`, `project`, `assignment` y `act`; `access_service` con matriz de 23 actos; servicios de ámbito, habilitación y asignación con incompatibilidades, autoría histórica y revisión con lock; actos con huella SHA-256; privacidad completa (DT-6). 38 pruebas PHPUnit con 638 aserciones (PA-X-001A/B, PA-C01-004A/B, PA-X-002B). CI en verde en el head 9045ae3 en las cuatro celdas (4.5/8.1/PostgreSQL, 4.5/8.3/MariaDB, 5.3/8.4/PostgreSQL, 5.3/8.4/MariaDB) más `syllabus-contract`; PR 2 abierta, pendiente de fusión. Revisión `control-calidad` atendida. Decisiones S2-1 a S2-12; puntos de revisión externa agregados. Traspaso: `docs/traspasos/2026-12-06-S2.md`. | Claude Code |
| 6 dic 2026, 09:15 | F3 | S1 completada: [PR 1](https://github.com/tictologo/moodle-local_crea/pull/1) con CI en verde en las cuatro celdas (4.5/8.1/PostgreSQL, 4.5/8.3/MariaDB, 5.3/8.4/PostgreSQL, 5.3/8.4/MariaDB; PHPUnit 4 pruebas, Behat 1 escenario). Esqueleto instalable (`version.php` 4.5–5.3, cuatro capacidades de T1, privacidad, página de entrada), reglas del repositorio, fichas de etapa 0–6, T1, prototipos y especificación versionados en `docs/`. Decisiones S1-1 a S1-3. Traspaso: `docs/traspasos/2026-12-06-S1.md`. | Claude Code |
| 6 dic 2026, 08:56 | F2 | T1 aprobado por Alejandro con el esquema de 23 tablas y DT-1..DT-7 (DT-6 requiere jurídica; DT-7 confirmar con TI). Puerta de diseño cerrada: https://claude.ai/artifact/1FNuC4f7ss123x2ou68Xoo | Claude Code; aprueba Alejandro |
| 6 dic 2026, 08:50 | F1 | P6 aprobado por Alejandro sin cambios: https://claude.ai/artifact/V7Ct9b3HftEkZMV9b8nf8S | Claude Code |
| 6 dic 2026, 01:00 | F1 | P6 publicado (UI-C03-004; PA-C03-007A/B, 008A/B, 009A/B) con 16 escenarios: validación por versión, observaciones con historial inmutable, bloqueos localizados, cambio de estructura con contenido (propone DI, decide supervisor, aplica y comprueba DI). Pendiente de aprobación: https://claude.ai/artifact/V7Ct9b3HftEkZMV9b8nf8S | Claude Code |
| 6 dic 2026, 08:52 | F1 | P7 aprobado: referencia definitiva de prototipos (P1–P6, códigos unificados con VIR-024, 54 PA y 12 pantallas del MVP). Puerta de interfaces cerrada; F1 completada: https://claude.ai/artifact/PMKAYst7eiRT3h1HahH27z | Claude Code; aprueba Alejandro |
| 6 dic 2026, 00:45 | F1 | P7 en curso: códigos unificados con P1 (VIR-024 en lugar de CREA-008, INI-001, VIR-031/035/038) en P2 y P3; Syllabus de VIR-024 en P3 con módulos de V2.33; P1 exige dependencias con responsable al programar (PA-C01-002A/B). Referencia definitiva: https://claude.ai/artifact/PMKAYst7eiRT3h1HahH27z. Falta P6 y la aprobación. | Claude Code |
| 5 dic 2026, 20:07 | F1 | P5 (diseño transversal, UI-C03-003) aprobado sin cambios. | Claude Code; aprueba Alejandro |
| 5 dic 2026, 20:05 | F1 | P5 (diseño transversal, UI-C03-003) publicado para revisión: https://claude.ai/artifact/BDEEBzKGNRwU1BshVPKaVG. Espera aprobación de Alejandro. | Claude Code |
| 5 dic 2026, 19:49 | F1 | P4 (ficha, selector de alcance, seis pestañas y diseño modular, UI-C03-001 y 002) aprobado sin cambios. Pendiente para P7: unificar VIR-024 y CREA-008. | Claude Code; aprueba Alejandro |
| 5 dic 2026, 19:49 | Todas | Hoja de ruta aprobada, con colores de estado, fechas corregidas (inicio el sábado 5) y el apartado «Después del MVP» (F8 a F11). | Claude Code · aprueba Alejandro |
| 5 dic 2026, 19:40 | Todas | Hoja de ruta y bitácora creadas como documento vivo; borrador para `docs/` listo para S1. | Claude Code |
| 5 dic 2026, 19:30 | F1 | P4 (ficha, seis pestañas, diseño modular) en curso. | Claude Code |
| 5 dic 2026, 19:26–19:29 | F1 | P1, P2 y P3 conciliados con V2.33 (códigos, textos, modales, columnas, fuente Roboto Condensed embebida) y aprobados de nuevo sin cambios. | Claude Code · aprueba Alejandro |
| 5 dic 2026, 16:27–16:44 | F1 | P1 (navegación y Centro) y P2 (modales, bandeja, calendario) aprobados; P3 (Syllabus y plantillas) publicado. | Claude Code · aprueba Alejandro |
| 5 dic 2026 | F0 | Plan aprobado (MVP B, 0.5.0 el 15 dic) con D1–D6. Especificación copiada al proyecto. Repositorio con commit inicial (README y LICENSE GPL v3); borradores de CLAUDE.md, AGENTS.md, GEMINI.md y docs/. | Claude Code · aprueba Alejandro |

## Decisiones que cambian la idea original

Detalle, alternativas y pruebas en `docs/decisiones.md`.

| ID | Fecha | Decisión | Qué cambia frente a la especificación CREA 1.0 o el prototipo V2.33 | Estado |
| --- | --- | --- | --- | --- |
| S8-1 a S8-8 | 7 dic | Plantillas por versión: cada versión es un paquete con manifiesto y huella que no cambia; desarrollo registra las versiones por línea de comandos y la interfaz no prepara ni edita; publicar y retirar son actos de ámbito con referencia, revisión del paquete y motivo; ningún proyecto cambia de plantilla; la familia ficticia de D7 es una propuesta de cierre | Sin migración silenciosa (RN-029): la estructura nueva exige un número posterior; la instalación no carga ninguna familia; una versión retirada no se vuelve a publicar; la interfaz no tiene formulario de carga de paquetes | Diferencias con P3 y T1 registradas en `docs/decisiones.md` con alternativas, RF/RN y prueba; D7 sigue abierta | Registrada |
| S7-1 a S7-9 | 7 dic | Decisiones institucionales, suspensión, cancelación, reanudación y reapertura, y disponibilidad declarada: el supervisor designado decide las solicitudes del DI (D5 prevalece sobre HU-C01-009, «líder supervisor»); suspender y cancelar solo en etapas con compromiso acordado; cada actuación es un acto inmutable con antes y después; la disponibilidad la declara el líder con fuente y fecha, sin porcentajes ni máximos | La reasignación pedida por el DI (DEC-002 de P2) no se modela: el líder reasigna directamente; las pausas de avisos llegan con S19; la solicitud de un proyecto no activo queda pausada y no cuenta en «Decisiones pendientes» | Diferencias con HU-C01-009, RF-C01-008 y RN-013/014 registradas en `docs/decisiones.md` con alternativas, RF/RN y prueba | Registrada |
| S6-1 a S6-8 | 7 dic | Compromisos, calendario y reprogramación: tablas `local_crea_decision` y `local_crea_holiday`; supervisor designado mueve o decide (D5 prevalece sobre HU-C01-007, «líder autoriza»); fechas en America/Bogota; publicar o retirar un día es un acto con versión y no mueve compromisos; fechas operativas coordinadas por el DI | El líder solo consulta; el calendario no se mueve automáticamente al siguiente hábil; la página del calendario y los pendientes de «Confirmar o reprogramar» llegan con S19 | Diferencias con HU-C01-007 y RN-020/021 registradas en `docs/decisiones.md` con alternativas, RF/RN y prueba | Registrada |
| S5-1 a S5-9 | 7 dic | Vista Proyectos, asistente y revisión de la PR 6: acción `portfolio` en la matriz; «Decisiones pendientes» muestra «—» hasta que S6 registre solicitudes formales; los bloqueos salen de dependencias abiertas hasta que S17 llegue con observaciones; el asistente va en modal con pasos sin envío; «Gestionar» queda en solo lectura y «Abrir proyecto» lleva a `project.php` | Diferencias con P1 y T1 que se registran en `docs/decisiones.md` con alternativas, RF/RN y prueba; las interfaces de otras sesiones se muestran con «llega en una próxima versión» | Registrada |
| S4-9 | 7 dic | El asistente «Registrar iniciativa» de P1 y sus Behat pasan de S4 a S5, junto con la vista Proyectos | S4 entrega dominio, integración y PHPUnit de PA-C01-001A/B y 002A/B; la interfaz se codifica en S5 donde está su botón (no se crea una página provisional sin prototipo) | Registrada |
| P4 | 5 dic | Los prototipos siguen V2.33 tan fielmente como se pueda; librerías embebidas | Los prototipos no rediseñan la interfaz: conservan códigos, textos, modales y columnas de V2.33 | Aprobada |
| P3 | 5 dic | Trabajo secuencial: prototipos P1–P7 y diseño técnico antes de cualquier código | El desarrollo arranca el 8 dic y se comprime a 22 sesiones (S1–S22) | Aprobada |
| P2 | 5 dic | Ningún código de interfaz sin su prototipo aprobado | Se agrega la Puerta de interfaces | Aprobada |
| P1 | 5 dic | MVP opción B: C01, C02, C03, C07 base y transversales | El MVP termina en «Diseño validado» y no en «Recibido conforme por EV»; C04–C06 quedan después | Aprobada |
| D1 | 5 dic | Origen híbrido desde Syllabus | La iniciativa nace del ítem admitido en Syllabus; registro manual solo para demanda fuera de Syllabus | Aprobada |
| D2 | 5 dic | Módulos y tipología de Syllabus como propuesta editable | Horas y pesos los fija el DI; 80/20 por categoría sin reparto igual obligatorio | Aprobada |
| D3 | 5 dic | Moodle 4.5 + 5.3, PostgreSQL y MariaDB desde el día 1 | Se amplía la compatibilidad exigida | Aprobada |
| D4 | 5 dic | Recepción CREA = líder del ámbito | Precisa quién recibe en el contrato con Syllabus | Aprobada |
| D5 | 5 dic | Actos sobre un proyecto los decide el supervisor designado; actos de ámbito, el líder | Separa líder y supervisor, que la especificación mezclaba | Aprobada |
| D6 | 5 dic | El administrador habilita; el líder designa y asigna; nadie se designa a sí mismo | Fija la cadena de habilitación | Aprobada |
| DT-1..7 | 6 dic | Decisiones técnicas de T1 | DT-1: el archivo curricular aprobado es la copia fija del paquete de Syllabus, no un PDF de Syllabus; DT-4: los ámbitos declaran sus unidades de Syllabus | Aprobada |
| D7 | 7 dic | Familia de plantillas de prueba ficticia | Aprobada por Alejandro el 7 dic 2026 (07:43) tal como S8-6: familia «Curso modular CREA (ficticia)» v0–v3 solo en `tests/fixtures/templates/`, registrada con el CLI; la instalación no carga ninguna | Aprobada 7 dic 2026 |
| D8 | — | Privacy API frente a evidencias | Requiere criterio jurídico | Abierta |
| D9 | — | Matrícula en la semilla | Solo hace falta desde C05 | Abierta |

## Cómo se mantiene

- Cada hilo que cierra una entrega o una aprobación agrega una fila a la bitácora, cambia el estado en Fases y Sesiones, y registra aquí cualquier decisión que cambie la idea original.
- Desde S1, este archivo y `docs/decisiones.md` mandan; el documento vivo queda como vista para Alejandro y se sincroniza al cerrar cada sesión.

# Registro de decisiones

Prevalece sobre el diseño técnico T1, la especificación CREA 1.0, los prototipos aprobados y el prototipo V2.33. Cada decisión técnica nueva se agrega con: contexto, alternativas, decisión, RF/RN afectados y prueba que la verifica.

## Decisiones de producto (plan aprobado por Alejandro el 5 dic 2026)

| ID | Tema | Decisión | Estado |
| --- | --- | --- | --- |
| D1 | Origen del proyecto (contrato Syllabus 1.3.0 §1–§5 frente a RF-C01-001 y RF-C02-001) | Origen híbrido: el ítem de solicitud admitido en Syllabus (`requestitemid`) crea la iniciativa y el paquete fijado es la fuente curricular adoptada. El registro manual queda solo para demanda que no pase por Syllabus. | Aprobada 5 dic 2026 |
| D2 | Módulos, horas y pesos (contrato §7 frente a RN-015, RN-016, RF-C03-004) | La propuesta de Syllabus (un módulo por objetivo esencial, tipología por nivel de Bloom) es punto de partida editable. Horas y pesos los fija el DI explícitamente, con 80/20 por categoría y sin reparto igual obligatorio. | Aprobada 5 dic 2026 |
| D3 | Compatibilidad (contrato §1 frente a RF-X-005) | Matriz Moodle 4.5 + 5.3 con PostgreSQL y MariaDB y batería moodle-plugin-ci desde el día 1. | Aprobada 5 dic 2026 |
| D4 | Recepción CREA y acceso al paquete (Syllabus D-035, hook `project_access_requested`) | Recepción CREA = líder del ámbito. El hook de acceso responde por las cuatro funciones asignadas (DI, experto, supervisor designado, EV con encargo). | Aprobada 5 dic 2026 |
| D5 | Líder o supervisor (RN-013, RF-C01-007/009, matriz de 02) | Actos sobre un proyecto (suspender, autorizar cambio de estructura, cambiar semilla tras construcción, mover el compromiso general) los decide el supervisor designado. Actos de ámbito (registrar, programar, asignar, plantillas, calendario) los hace un líder del ámbito. | Aprobada 5 dic 2026 |
| D6 | Habilitación y designación (RF-C01-004, 08) | El administrador habilita personas por ámbito; un líder del ámbito designa supervisor y asigna; nadie se designa a sí mismo. | Aprobada 5 dic 2026 |
| D7 | Plantillas para el MVP (RF-C01-003, RF-C02-004) | Propuesta: una familia de prueba marcada como ficticia, publicada por el líder de pruebas. | Abierta |
| D8 | Privacy API frente a evidencias (RN-007, RN-019) | Propuesta: exportar datos personales completos; ante borrado, conservar actos formales con justificación legal documentada. Requiere confirmación jurídica. | Abierta |
| D9 | Matrícula en la semilla (RN-008, RF-C05-001, EV-08) | Propuesta: CREA gestiona la matrícula en la semilla con roles propios, sincronizada con las asignaciones. Solo hace falta desde C05. | Abierta |

## Alcance y proceso

| ID | Decisión | Fecha |
| --- | --- | --- |
| P1 | MVP opción B: C01 + C02 + C03 completos, bandeja, avisos y recordatorios de C07, y transversales X-001/002/003/006/009/010. Liberación 0.5.0 el 15 dic 2026. | 5 dic 2026 |
| P2 | Prototipos de interfaz como artefactos antes de escribir código: ninguna interfaz se codifica sin su prototipo aprobado (Puerta de diseño). | 5 dic 2026 |
| P3 | Trabajo secuencial: primero los prototipos P1–P7 (5–8 dic) y el diseño técnico T1; ningún código, ni lógica, hasta que Alejandro los apruebe. Desarrollo en 22 sesiones (S1–S22) del 8 al 15 dic. Si hay retraso, sale primero el cambio de estructura (S18) y luego el escalamiento de recordatorios. | 5 dic 2026 |
| P4 | Fidelidad a V2.33: los prototipos siguen el prototipo inicial V2.33 tan fielmente como se pueda (códigos, textos, modales, columnas). Las librerías (Bootstrap, Mustache, fuentes) van embebidas en el HTML porque el visor de artefactos bloquea CDN. La prevalencia de la especificación sobre V2.33 se mantiene para reglas y datos. | 5 dic 2026 |

## Decisiones técnicas de T1 (aprobadas por Alejandro el 6 dic 2026, 08:56)

Detalle y razonamiento en `docs/diseno/t1-diseno-tecnico.md`.

| ID | Tema | Decisión | Alternativa descartada | Estado |
| --- | --- | --- | --- | --- |
| DT-1 | Archivo curricular aprobado de un proyecto que viene de Syllabus | La copia fija del paquete adoptado (JSON completo, huella SHA-256 de Syllabus y archivos fijados) es el archivo aprobado; CREA genera una constancia PDF legible. El acta queda en Syllabus. | Pedir a Syllabus un contrato 1.4.0 con PDF | Aprobada |
| DT-2 | Copia fija de una versión presentada del diseño | Instantánea JSON canónica con SHA-256 guardada al presentar; el PDF se genera al descargar y no se almacena. | Guardar también un PDF por presentación | Aprobada |
| DT-3 | Quién pide a Syllabus una versión nueva (`package::adopt`) | El supervisor designado, a solicitud del DI; `local/syllabus:adoptpackage` en el rol de los líderes. | Solo un líder del ámbito | Aprobada |
| DT-4 | Ámbito de un ítem admitido | Cada ámbito declara las unidades de Syllabus que atiende; sin correspondencia, lista del administrador. | Un solo ámbito en el MVP | Aprobada |
| DT-5 | Estado y avance que CREA informa a Syllabus | Estado según la situación del proyecto y avance fijo por etapa (0/10/40/70/85/100) rotulado como etapa; novedades vacías en el MVP. | Avance 0 siempre | Aprobada |
| DT-6 | Privacidad frente a evidencias (D8) | Exportar todo; ante borrado conservar actos y evidencias formales y borrar lo no formal. | Seudonimizar autores de actos | Aprobada; falta criterio jurídico |
| DT-7 | Respaldo del expediente (F11) | Respaldo del sitio más exportación e importación por proyecto (ZIP con manifiesto y huellas). | Solo respaldo del sitio | Aprobada; confirmar con TI |

Fijado también en T1: 23 tablas `local_crea_*` en el MVP (8 más después); historiales de solo inserción en `act`; UUID estable en módulo, actividad, página, objetivo, necesidad y observación; porcentajes y horas en centésimas enteras (80/20 como igualdad exacta); versión por módulo y por componente transversal; aprobación por regla en la misma transacción; estructura con `baserevision`, mapa UUID→versión y lock; capacidades solo `view`, `enable`, `configure`, `syncsyllabus`.

## Decisiones técnicas de desarrollo

| ID | Fecha | Contexto | Decisión | Alternativas | RF/RN | Prueba |
| --- | --- | --- | --- | --- | --- | --- |
| S1-1 | 6 dic 2026 | El esqueleto no usa aún la API de Syllabus y T1 prevé un `gateway_fake` para pruebas. | La dependencia de `local_syllabus` en `version.php` se declara en S4, con el adaptador. Así la CI de S1–S3 no depende de la instalación de Syllabus en 5.3. | Declararla desde S1 e instalar Syllabus en la CI | RF-X-005 | CI S1 en verde sin Syllabus; S4 añade `moodle-plugin-ci add-plugin` |
| S1-2 | 6 dic 2026 | D3 pide 4.5 + 5.3 con PostgreSQL y MariaDB. | Matriz de cuatro celdas: 4.5/PHP 8.1/PostgreSQL 13, 4.5/PHP 8.3/MariaDB 10.6, 5.3/PHP 8.4/PostgreSQL 17, 5.3/PHP 8.4/MariaDB 11.4, con moodle-plugin-ci 4. 5.3 exige PHP 8.3 o superior. | Todas las combinaciones (12 celdas) | RF-X-005 | `.github/workflows/ci.yml` |
| S1-3 | 6 dic 2026 | Codex y Antigravity trabajan sobre el repositorio y no ven la carpeta de Alejandro. | Copia fija de la especificación y de V2.33 en `docs/fuentes/` y de los prototipos aprobados en `docs/prototipos/`, excluidas del paquete por `.gitattributes`. | Dejar la especificación fuera del repositorio | RF-X-010 | SHA-256 del HTML igual al de `docs/fuentes/LEEME.md` |
| S2-1 | 6 dic 2026 | `assignment` y la política necesitan el proyecto, que T1 ubica en el bloque 2. | `local_crea_project` se crea en S2 con todas sus columnas de T1; las filas nacen desde S4. | Esperar a S4 y dejar `assignment` sin clave foránea | RF-X-001, RF-C01-004 | `access_matrix_test` |
| S2-2 | 6 dic 2026 | T1 pide `doanything = false`; D6 dice que el administrador habilita. | La autoridad académica (`access_service`) nunca sale de capacidades: `view` se comprueba con `doanything = false` y lo demás exige habilitación o asignación. `enable` y `configure` son actos administrativos y se comprueban con `require_capability` normal, así el administrador habilita (D6). | `doanything = false` también en `enable` (el administrador necesitaría el rol de gestor) | RN-008, D6 | `access_denial_test::test_capabilities_do_not_grant_authority`, `enablement_service_test::test_requires_enable_capability` |
| S2-3 | 6 dic 2026 | T1 nombra `access_service::require(action, project, object)`. | API `access_service::authorize(action, projectid, scopeid, userid)` que devuelve un `grant` (función, asignación y habilitación usadas, copiadas al acto) y `can()` sin excepción. Una sola denegación genérica `access_denied` que no dice si el proyecto existe. | Nombre `require` (palabra reservada de PHP) | RF-X-001, RN-007, RN-008 | `access_denial_test::test_denial_does_not_reveal_existence` |
| S2-4 | 6 dic 2026 | PA-C01-004A: asignar a Marta como experta deja a Carlos sin acceso. | DI, experto y supervisor tienen un solo titular vigente por proyecto: asignar otro es reasignar (termina la anterior, `replacesid`, acto `reassign` con antes, después y motivo obligatorio). EV admite varios participantes (RN-004). | Varios expertos simultáneos | RN-007, RF-C01-004 | `assignment_service_test::test_leader_competent_combined_replaces_expert` |
| S2-5 | 6 dic 2026 | D6: el líder designa supervisor; RN-006 habla de «experto + líder supervisor». | Se puede designar supervisor a quien está habilitado en el ámbito como supervisor o como líder. | Exigir habilitación de supervisor | RN-003, RN-006, D6 | `access_service::enabling_funcs`, `assignment_service_test` |
| S2-6 | 6 dic 2026 | RN-023 y PA-X-002B: dos pestañas o doble clic. | Toda escritura sobre un proyecto pasa por `project_guard`: `\core\lock` por proyecto, transacción, autorización primero (quien no tiene autoridad no se entera ni de la revisión), revisión esperada y `revision + 1`. | `UPDATE … WHERE revision = :esperada` (DML no devuelve filas afectadas de forma portable) | RN-023, RF-X-002 | `assignment_service_test::test_stale_revision_and_double_click` |
| S2-7 | 6 dic 2026 | RN-009 y CLAUDE.md: nadie valida ni recibe lo que diseñó, aunque cambie de rol. | Quien tuvo alguna vez una asignación de DI en el proyecto no puede ser asignado experto, supervisor ni EV, y `access_service` le niega los actos de validación aunque la asignación exista. | Bloquear solo la recepción | RN-005, RN-009 | `access_denial_test::test_historical_designer_cannot_validate`, `assignment_service_test::test_former_designer_cannot_validate` |
| S2-8 | 6 dic 2026 | La política necesita etapas; cada acto llega en su sesión. | La matriz de `access_service` fija por acto funciones, situaciones de gestión y etapas mínimas de 03. Las sesiones siguientes pueden estrecharlas; ampliarlas exige decisión. | Dejar las etapas a cada servicio | RF-X-001, RN-008 | `access_matrix_test` |
| S2-9 | 6 dic 2026 | DT-6 conserva lo formal y borra lo no formal. | En S2 todas las filas con datos personales (habilitaciones, asignaciones, actos) son formales: la Privacy API las exporta y no borra ninguna. Lo no formal se borrará cuando existan sus tablas. | Seudonimizar | RN-007, RN-019, D8 | `provider_test::test_delete_keeps_formal_records` |
| S2-10 | 6 dic 2026 | Actos de ámbito (crear ámbito, habilitar) no tienen proyecto. | `act` agrega `scopeid` y `enablementid` a las columnas de T1; `projectid` admite nulo. La huella SHA-256 cubre todas las columnas del acto. | Guardar el ámbito en el payload | RN-007, RN-010 | `act_log_test` |
| S2-11 | 6 dic 2026 | Revisión `control-calidad` de la PR 2: un ámbito cerrado negaba también la consulta. | Un ámbito cerrado detiene todos los actos salvo `consult`, igual que un proyecto cancelado: el expediente sigue legible para quien tiene autoridad vigente (RN-008). | Cerrar el ámbito cierra también la consulta | RN-008 | `access_denial_test::test_ended_assignment_and_revoked_enablement` |
| S2-12 | 6 dic 2026 | Revisión `control-calidad`: el lock se tomaba antes de autorizar y podía soltarse antes del commit real; las habilitaciones duplicadas podían entrar en carrera. | `project_guard` autoriza con `can()` antes del lock (quien no tiene autoridad nunca recibe «ocupado») y se niega a correr dentro de otra transacción. Habilitar y revocar toman un lock por persona, ámbito y función. Crear ámbito convierte el choque del índice único en `duplicate`. `canonical_json` distingue `[]` de `{}`. | Confiar solo en la revisión | RN-008, RN-023 | `assignment_service_test::test_busy_lock_is_not_revealed`, `test_guard_rejects_outer_transaction`, `act_log_test::test_canonical_json` |

## Detalles técnicos resueltos en el plan

- Ámbito departamental: tabla propia de CREA, alineada con la unidad de Syllabus cuando exista; no depende de categorías de curso.
- HU-C01-003 omite «plantilla identificada»; se sigue RF-C01-003, que la exige.
- Competencia del experto+supervisor y disponibilidad declarada: texto con archivo opcional, autor y fecha.
- «Generar cuestionario» (RF-C05-003) crea la actividad con su configuración; las preguntas las completa el DI en Moodle (RF-C05-004).
- Semilla restringida: curso oculto, sin estudiantes, calificaciones, envíos, intentos ni mensajes en foros.
- Eventos con Events API, avisos con Message API, recordatorios con tarea programada y calendario hábil propio en America/Bogota.
- Los proyectos VIR-xxx incrustados en el prototipo son de otra versión y se ignoran.

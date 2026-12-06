# CREA · T1 Diseño técnico

Aprobado por Alejandro el 6 dic 2026 (08:56, Bogotá) con el esquema de 23 tablas del MVP y las propuestas DT-1..DT-7. Copia en el repositorio del documento vivo [CREA · T1 Diseño técnico](https://claude.ai/artifact/1FNuC4f7ss123x2ou68Xoo), versionada en S1. Desde S1 los cambios se registran en `docs/decisiones.md` y aquí. DT-6 requiere aún criterio jurídico y DT-7 confirmación de TI.

## Estado y decisiones

Este borrador define cómo se construye local_crea sin escribir código: 23 tablas para el MVP y 8 previstas para después, capacidades, archivos, versiones inmutables, el adaptador del contrato Syllabus 1.3.0, avisos, respaldo, privacidad y compatibilidad 4.5/5.3. Resuelve las preguntas técnicas que dejaron P3 a P6 y deja siete decisiones para Alejandro, cada una con propuesta. Las fuentes son la especificación 1.0, el plan aprobado, la referencia de prototipos P7 y el código público de Syllabus 1.0.5 (contrato 1.3.0), leído el 6 dic 2026.

Para aprobar basta cambiar la columna Decisión de cada fila. Lo que no aparece en esta tabla es una decisión técnica rutinaria que el desarrollo puede cambiar registrándola en docs/decisiones.md.

| Id | Decisión | Propuesta | Alternativa | Decisión |
| --- | --- | --- | --- | --- |
| DT-1 | Qué es el «archivo curricular aprobado» de un proyecto que viene de Syllabus | La copia fija del paquete adoptado (JSON completo, huella SHA-256 de Syllabus y archivos fijados) es el archivo aprobado. CREA genera desde ella una constancia PDF legible. El acta del comité se queda en Syllabus. | Pedir a Syllabus el contrato 1.4.0 con un PDF de la carta aprobada. | Aprobada |
| DT-2 | Forma de la copia fija de una versión presentada del diseño (pregunta de P6) | Instantánea JSON canónica con SHA-256, guardada al presentar. El PDF se genera al descargar desde esa instantánea y no se almacena. | Generar y guardar también un PDF en cada presentación (una sesión más de trabajo). | Aprobada |
| DT-3 | Quién pide a Syllabus una versión nueva del paquete (package::adopt) | El supervisor designado del proyecto, a solicitud del DI, con la capability de Syllabus adoptpackage asignada a los líderes. | Solo un líder del ámbito. | Aprobada |
| DT-4 | Cómo llega un ítem admitido en Syllabus al ámbito correcto | Cada ámbito declara qué unidades de Syllabus atiende; el ítem nace como iniciativa en ese ámbito. Sin correspondencia queda en una lista del administrador. | Un solo ámbito en el MVP. | Aprobada |
| DT-5 | Qué estado y avance informa CREA a Syllabus | Estado del contrato según la situación del proyecto (tabla en la sección del adaptador) y avance fijo por etapa, rotulado como etapa y no como esfuerzo. Novedades vacías en el MVP. | Informar avance 0 siempre y solo el estado. | Aprobada |
| DT-6 | Privacidad frente a evidencias (D8, requiere jurídica) | Exportar todo lo de la persona. Ante una solicitud de borrado conservar actos y evidencias formales y borrar solo lo no formal (lecturas, preferencias, borradores no citados). | Seudonimizar el autor de los actos formales. | Aprobada |
| DT-7 | Respaldo del expediente (después del MVP, F11) | Respaldo institucional del sitio como base, más exportación e importación por proyecto (ZIP con manifiesto y huellas) para la prueba de restauración separada. Confirmar con TI. | Solo el respaldo del sitio. | Aprobada |

Sigue abierta D7 (familia de plantillas ficticia para el MVP): el diseño la trata como datos cargados por un paso de instalación que se puede quitar.

## Arquitectura del plugin

local_crea es un solo plugin local con tres capas: páginas y plantillas Mustache, servicios de dominio que aplican las reglas, y un repositorio de datos con XMLDB/DML. Toda autorización pasa por un único servicio de acceso; toda escritura formal deja un acto inmutable. Sigue el modelo ya probado en Syllabus (ADR-001 a ADR-012 de ese repositorio).

Las flechas verticales son el camino de toda escritura; Syllabus entra por los hooks al servicio de acceso y sale por el gateway del dominio.

| Capa | Carpeta | Contenido |
| --- | --- | --- |
| Entrada | `*.php` en la raíz, `classes/external/` | Una página por vista de los prototipos (index, project, design, inbox, calendar, templates, admin). Servicios externos AJAX para guardar por bloques. |
| Presentación | `classes/output/`, `templates/`, `amd/src/` | Renderables y plantillas Mustache `local_crea/*` que ya existen en P2 a P6. JS con `core/modal_form`, `core/notification` y `core/ajax`, sin atributos de Bootstrap. |
| Dominio | `classes/local/<área>/` | Servicios por componente: `project`, `assignment`, `schedule`, `curricular`, `template`, `design`, `validation`, `structure`, `inbox`, `calendar`. Cada uno valida la transición, compara versión y escribe el acto. |
| Acceso | `classes/local/access/` | `access_service::require(action, project, object)` evalúa habilitación, asignación, etapa, situación e incompatibilidades. Ninguna página decide permisos por su cuenta. |
| Evidencia | `classes/local/evidence/` | `act_log` (actos), `snapshot` (instantáneas JSON con SHA-256), `file_store` (archivos con finalidad y citación). |
| Integración | `classes/local/syllabus/` | `gateway` (interfaz), `gateway_syllabus` (contrato 1.3.0) y `gateway_fake` para pruebas, inyectados con `\core\di`. |
| Avisos | `classes/local/inbox/`, `classes/task/`, `db/messages.php` | Pendientes, recordatorios hábiles y escalamiento. |
| Plataforma | `db/`, `classes/privacy/`, `classes/event/`, `classes/hooks/` | install.xml, access.php, events.php, hooks.php, tasks.php, messages.php, caches.php, upgrade.php; proveedor de privacidad; eventos; callbacks de los hooks de Syllabus. |

Reglas de construcción:

- Un servicio de dominio por acto de negocio. Abre la transacción delegada, comprueba la versión esperada, escribe datos y acto, crea o resuelve pendientes y dispara el evento al confirmar.
- Las páginas solo leen modelos de vista y llaman servicios. Los prototipos aprobados ya fijan las plantillas y sus datos JSON, que pasan a ser los contextos de los renderables.
- La única llamada que no puede ir dentro de una transacción es `package::adopt` de Syllabus (precondición D-094 d); su servicio la hace antes y registra el resultado en una transacción propia.
- La navegación usa el hook `\core\hook\navigation\primary_extend` y la barra secundaria del proyecto con las seis pestañas de P4.

## Esquema de base de datos (install.xml)

El MVP usa 23 tablas con prefijo `local_crea_`; las 8 de C04 a C06 se agregan con `db/upgrade.php` en su fase. La versión anterior de este borrador tenía 31 y 12: se redujeron llevando todo historial de solo inserción a la tabla única de actos y fundiendo tablas que describían lo mismo. Toda relación entre objetos de diseño usa un UUID estable, nunca la posición ni el `cmid` de Moodle.

Convenciones:

- `id` entero autoincremental; fechas en segundos Unix (`timecreated`, `timemodified`, `usermodified`).
- `uuid` CHAR(36) en módulo, actividad, página, objetivo, necesidad y observación. Es la identidad que remapea estructura, aportes, observaciones y, en C05, asociaciones con Moodle.
- Porcentajes en centésimas enteras (`8000` = 80,00 %) y horas en centésimas de hora. La suma 80/20 es una igualdad exacta de enteros: no hace falta la tolerancia de 0,005 de V2.33.
- Estados como CHAR corto en inglés (`programmed`, `development`…), traducidos en lang. Sin palabras reservadas de Oracle (`level`, `mode`, `comment`, `size`).
- Concurrencia: `project.revision` y `version` por objeto se incrementan en cada escritura; el servicio actualiza con `WHERE revision = :esperada` y rechaza si no coincide (RN-023).
- Un campo JSON solo guarda lo que nunca se filtra ni se restringe en la base: XMLDB no consulta JSON de forma portable entre PostgreSQL y MariaDB. Todo lo que se busca, ordena o debe ser único va en columna.

### Tabla de actos: el historial único

`act` guarda todo acto formal y todo antes/después, solo por inserción. Reemplaza a las tablas separadas de conformidades, historial de observaciones, cambios de compromisos y adopciones de plantilla.

| Columna | Uso |
| --- | --- |
| projectid, objecttype, objectid, objectversion | Sobre qué se actúa y en qué versión. |
| action | `present`, `conform`, `return`, `carry`, `observe`, `attend`, `verify`, `reopen`, `reschedule`, `adopt_template`, `adopt_curricular`, `assign`, `suspend`… |
| func, userid, assignmentid | Quién actuó, en qué función y con qué asignación vigente. |
| result, reason | Resultado y motivo cuando se exige. |
| informant, timedeclared | Hecho externo: quién informó y qué fecha declaró, distinto de quién registra y cuándo (RN-017, RN-020). |
| payload (JSON), sha256 | Antes/después y detalle; huella del acto. |

Índices (projectid, timecreated), (objecttype, objectid, action) y (userid). Una conformidad es un acto `conform` sobre `objecttype = version`; su vigencia se calcula con ese índice.

### Núcleo, ámbitos y asignaciones (C01, X-001)

| Tabla | Campos principales | Claves e índices |
| --- | --- | --- |
| `scope` | name, idnumber, description, syllabusunits (lista de unidades, DT-4), status | idnumber único |
| `enablement` | scopeid, userid, func (leader, di, expert, supervisor, ev), timestart, timeend, grantedby, reason, timerevoked; disponibilidad declarada: availability, declaredby, recordedby, timedeclared | índice (userid, func) |
| `project` | scopeid, code, title, origin (syllabus, manual), requestitemid, requestcode, unitname, requester, purpose, kind, scopenote, priority, priorityreason, status, mgmtstate (active, suspended, cancelled), prevstatus, revision, timestarted, templateid | requestitemid único con nulos; índice (scopeid, status) |
| `assignment` | projectid, userid, func (di, expert, supervisor, ev), combined, competence, timestart, timeend, assignedby, reason, replacesid, pendingtransfer | índice (projectid, func, timeend) |
| `commitment` | projectid, kind (requested, startplanned, general, operational), objecttype, objectid, dateoriginal, datecurrent, responsibleid, status | índice (projectid, kind) |
| `dependency` | projectid, statement, objecttype, objectid, responsibleid, duedate, impediment, status, resolution, fileid | índice (projectid, status) |
| `decision` | projectid, kind (suspend, resume, cancel, reopen, general, exception, structure…), proposerid, reason, targetdate, status (pending, authorized, rejected, reformulate, applied, checked, obsolete, void), conditions, decidedby, timedecided, replacedby; para estructura: baserevision, payload (JSON con base de módulos, propuesta e inventario) | índice (projectid, kind, status) |
| `act` | ver arriba | solo inserción |

### Fuente curricular y plantillas (C02)

| Tabla | Campos principales | Claves e índices |
| --- | --- | --- |
| `curricular` | projectid, version, origin, requestitemid, packageversion, syllabusrevid, packagehash, intact, snapshot (JSON), sha256, status (draft, adopted, superseded), correspondence, adoptedby, timeadopted, reason, scopenote | único (projectid, version) |
| `objective` | curricularid, uuid (logicalkey de Syllabus o propio), essential, statement, cognitive, hours, sortorder, provenance (transcribed, absent, complement) | único (curricularid, uuid) |
| `template` | familyidnumber, familyname, kind (syllabus, design), version, status (prepared, published, withdrawn), fileid, publishedby, timepublished, withdrawnby, withdrawreason | único (familyidnumber, version) |

### Diseño instruccional y validación (C03)

| Tabla | Campos principales | Claves e índices |
| --- | --- | --- |
| `module` | projectid, uuid, sortorder, title, typology (foundation, immersive, active), hours, objectiveuuid, status (active, retired), version | único (projectid, uuid) |
| `activity` | moduleid, uuid, moment (explore, share, demonstrate), modkind (lesson, forum, assign, quiz), title, intention, hours, orientation, evaluative (none, formative, summative), criteria, sortorder, status | único (uuid) |
| `page` | activityid, uuid, title, content, contentformat, sortorder, status | único (uuid) |
| `contribution` | activityid, objectiveuuid, share (centésimas) | único (activityid, objectiveuuid) |
| `component` | projectid, kind (presentation, evaluation, guide, resources), content (JSON), version | único (projectid, kind) |
| `need` | projectid, uuid, moduleid (nulo = recurso general), activityid, intention, typology, characterization, status | único (uuid) |
| `version` | projectid, objecttype (module, component), objectid, version, snapshot (JSON), sha256, presentedby, timepresented, status (presented, approved, returned, superseded), changeclass | único (objecttype, objectid, version) |
| `observation` | projectid, uuid, objecttype, objectid, versionid, category, severity (blocking, recommendation), statement, authorid, responsibleid, reviewerid, status (open, attended, verified) | único (uuid); índice (projectid, status) |

### Avisos, calendario y archivos (C07, X-009)

| Tabla | Campos principales | Claves e índices |
| --- | --- | --- |
| `pending` | projectid, objecttype, objectid, objectversion, action, responsibleid, actid, duedate, severity, reason, url, status (open, resolved, void), resolvedby, replacedby, timeread | índice (responsibleid, status) |
| `notice_log` | pendingid, userid, kind (event, reminder, escalation), step, channel, messageid, result | único (pendingid, userid, kind, step) |
| `holiday` | day (AAAAMMDD), kind (holiday, closure), description, publishedby, status | único (day) |
| `file` | projectid, objecttype, objectid, objectversion, purpose, filearea, contenthash, sha256, filesize, mimetype, userid, status (draft, cited, withdrawn), citedbyact, replacesid | índice (projectid, purpose) |

### Por qué no menos de 23

Las tablas que quedan guardan estado que cambia (asignaciones, pendientes, diseño) o necesitan un índice único que la base debe garantizar: `notice_log` evita mensajes duplicados, `contribution` impide dos aportes de la misma actividad al mismo objetivo, `version` impide dos versiones con el mismo número. Llevarlas a JSON movería esas garantías al código PHP, donde una carrera entre dos peticiones sí puede duplicar. `module`, `activity` y `page` siguen separadas porque cada una tiene UUID propio que C05 asocia a un objeto de Moodle.

### Después del MVP (C04 a C06)

`novelty` (novedades para Syllabus), `script_version` (el estado del guion va en `need`), `candidate`, `cm_map` (uuid CREA ↔ cmid y sección), `build_op`, `ev_commission`, `check_result` y `work_revision` (revisión de trabajo para reapertura). El curso semilla va como columnas de `project` (es exclusivo de un proyecto activo), y los informes de producción externos y la entrega y recepción se guardan como actos con `informant` y `timedeclared`.

## Capacidades y permisos

Las capacidades de Moodle solo abren la puerta a un tipo de actor; la autoridad sobre un proyecto sale siempre de una habilitación por ámbito o de una asignación vigente en CREA (D5, D6). Es el mismo modelo de Syllabus: capacidades en contexto de sistema, sin arquetipos salvo la de entrada, y comprobación con `doanything = false`, así un administrador del sitio no gana autoridad académica.

| Capacidad (`local/crea:`) | Tipo | Arquetipo | Para qué |
| --- | --- | --- | --- |
| `view` | read | user | Entrar a CREA y ver lo que sus habilitaciones y asignaciones permiten. |
| `enable` | write | manager | Habilitar personas por ámbito y función, y crear ámbitos (D6). |
| `configure` | write | manager | Ajustes del plugin: usuario de servicio, límites de archivos, valores de recordatorios. |
| `syncsyllabus` | write | ninguno | La tiene solo el usuario de servicio que concilia admisiones. |

Matriz de autoridad que aplica `access_service` (resumen de 02 con D4 a D6):

| Acto | Quién | Condiciones adicionales |
| --- | --- | --- |
| Registrar, programar, priorizar, asignar, publicar o retirar plantillas, calendario | Líder habilitado del ámbito | Nadie se asigna a sí mismo (D6). |
| Suspender, reanudar, cancelar, reabrir, autorizar estructura, autorizar fecha general | Supervisor designado del proyecto (D5) | Motivo obligatorio. |
| Iniciar desarrollo, editar diseño, presentar, aplicar estructura, adoptar fuente o plantilla | DI asignado | Proyecto activo y en la etapa que corresponde. |
| Validar disciplina | Experto asignado | Versión presentada vigente. |
| Validar pedagogía, verificar observaciones institucionales | Supervisor designado | Distinto del DI. |
| Consultar | Líder del ámbito; DI, experto y supervisor asignados; EV solo con encargo | La consulta sigue tras suspender o cancelar. |

Incompatibilidades: DI con experto, supervisor o EV; EV con cualquiera. Experto + supervisor solo con `combined = 1`, competencia registrada y dos conformidades separadas. Se comprueban al asignar y otra vez al ejecutar cada acto, porque una asignación pudo cambiar entre abrir y guardar.

Para Syllabus, el callback de `project_access_requested` concede la lectura del paquete al DI, al experto, al supervisor y al líder del ámbito del proyecto (D4). EV no la recibe en el MVP.

Las denegaciones usan una sola excepción genérica y no revelan si el proyecto existe (RN-008). Las pruebas PHPUnit recorren la matriz completa por acto, función y situación.

## Archivos

Todos los archivos viven en la File API de Moodle, en el contexto de sistema, y cada uno tiene una fila en `local_crea_file` con proyecto, objeto, versión, finalidad, autor y huella SHA-256. Un archivo citado por un acto formal nunca se borra ni se reemplaza por el flujo ordinario (RN-018, RN-019, RF-X-009).

| Área (`local_crea`) | itemid | Qué guarda | Límite inicial |
| --- | --- | --- | --- |
| `curricular` | id de `curricular` | PDF institucional del origen manual y archivos fijados copiados del paquete de Syllabus | 50 MB |
| `snapshot` | id de `version` o `curricular` | Instantánea JSON canónica de una versión presentada o adoptada (DT-2) | sin límite de usuario |
| `evidence` | id de `file` | Evidencias de dependencias, decisiones y observaciones | 50 MB |
| `template` | id de `template` | Paquete de la versión de plantilla | 50 MB |
| `media` | id de `file` | Fuentes y multimedia (C04, después del MVP) | 250 MB |

Reglas:

- `local_crea_pluginfile()` busca la fila de `local_crea_file`, pide a `access_service` el permiso de consulta del proyecto y sirve siempre como descarga (`forcedownload`), nunca en línea.
- El límite efectivo es el menor entre el ajuste de CREA, el del sitio y el de PHP; la interfaz lo muestra junto al selector.
- Tipos permitidos por finalidad con los grupos de `core_filetypes` (document, pdf, image, web_file sin ejecutables). Un PDF curricular exige `application/pdf`.
- Al guardar se calcula SHA-256 sobre los bytes y se guarda junto al `contenthash` SHA-1 de Moodle. Al servir un archivo citado se compara la huella; si no coincide se niega y se registra un acto `file_altered`.
- Estados: `draft` (se puede retirar), `cited` (lo cita un acto; inmutable) y `withdrawn` (retirado sin borrar bytes). Corregir una evidencia crea un archivo nuevo con `replacesid` y conserva el anterior.
- Los archivos de un paquete de Syllabus se copian a CREA al adoptarlo, comprobando su `contenthash`, para que la ficha siga legible si Syllabus no responde.

## Versiones y evidencias inmutables

Cada presentación, conformidad, adopción y decisión referencia una versión fija con huella SHA-256; nada formal se actualiza en sitio, solo se agrega (RN-010, RN-027). La vigencia de una conformidad se calcula, no se guarda como bandera que alguien pueda olvidar apagar.

Unidad de versión: el módulo y cada componente transversal (presentación, sistema evaluativo, guía, recursos generales). Las actividades y páginas viajan dentro de la instantánea de su módulo, así una conformidad cubre el módulo completo que el experto y el supervisor vieron. Esto responde la pregunta de P4 y coincide con lo que ya muestran P4 a P6.

Cómo se fija una versión:

1. El DI presenta. El servicio arma la instantánea del módulo o componente: datos propios, actividades, páginas, aportes, necesidades y la versión curricular y de plantilla de las que depende.
2. La serializa en JSON canónico (claves ordenadas, UTF-8, sin espacios) y calcula SHA-256.
3. En una transacción inserta `version` (status `presented`), el archivo en el área `snapshot`, el acto `present` y los pendientes del experto y del supervisor. Compara antes `module.version` con la que el DI tenía abierta.
4. Cada conformidad es un acto `conform` que cita `versionid` y la huella.

Reglas de vigencia:

- Una conformidad está vigente si su versión es la última presentada del objeto, no hay una devolución posterior y la asignación de quien la dio no terminó antes del acto.
- Un cambio editorial crea versión nueva y arrastra las conformidades, con acto `carry` que cita ambas versiones. Un cambio didáctico, evaluativo, de tutorización o de recurso crea versión nueva sin conformidades y abre pendientes solo para lo dependiente (P5: ruta → Presentación, aportes → Sistema evaluativo, orientaciones → Guía).
- La aprobación por regla (dos conformidades vigentes y ningún bloqueo abierto) se escribe en la misma transacción que la segunda conformidad o que la verificación del último bloqueo. No hay tercera firma (pregunta de P6).
- Una observación cita `versionid`. Su historia son actos `observe`, `attend`, `verify` y `reopen`, de solo inserción. Navegar no crea observaciones.

Concurrencia y estructura (pregunta de P6): la propuesta guarda `baserevision` del proyecto y el mapa uuid → versión de cada módulo. Autorizar y aplicar comparan ese mapa con el vigente; si cambió algo, la propuesta pasa a `obsolete` y no se aplica. Aplicar toma además un `\core\lock` por proyecto para que dos pestañas no apliquen a la vez.

Correcciones: un error de transcripción curricular o de evidencia se corrige con un acto nuevo que cita el anterior y guarda antes y después. Ninguna fila de `act`, `version` o `notice_log` se actualiza ni se borra fuera de la API de privacidad (DT-6).

## Adaptador de Syllabus (contrato 1.3.0)

CREA habla con Syllabus solo por su API pública, sus eventos y sus dos hooks, a través de la interfaz `gateway`; nunca lee sus tablas (contrato §1). El paquete adoptado se guarda como copia fija en CREA, así la ficha funciona aunque Syllabus no responda. `version.php` declara `local_syllabus` 2026120502 (1.0.5) como dependencia y el adaptador comprueba `apiversion` ≥ 1.3.0.

Se leyó el contrato y el código de `classes/api/` el 6 dic 2026.

### Respuestas a las preguntas de P3

| Pregunta | Respuesta del contrato | Diseño de CREA |
| --- | --- | --- |
| ¿Qué campos expone `package::get`? | requestitemid, requestcode, version, contenthash (SHA-256 de los bloques), intact, los siete bloques (contexto, carta, relaciones, evaluación, insumos, solicitud, trazabilidad), timecreated, syllabusrevid y files (cada archivo con su SHA-1, tamaño, tipo y URL). | Se guarda el DTO completo en `curricular.snapshot` con `packagehash` e `intact`. Si `intact` es falso, no se adopta y se avisa al DI. |
| ¿Incluye el PDF aprobado y su huella? | No. El paquete es estructurado. El único PDF es el acta del comité, que se queda en Syllabus porque contiene datos de terceros (D-086 b de Syllabus). | DT-1: la copia fija del paquete es el archivo aprobado y CREA genera una constancia PDF desde ella. El origen manual sí exige subir el PDF institucional. |
| ¿Cómo se entera CREA de una versión nueva? | Evento `package_version_created` con requestitemid y apiversion. `syllabus_revision_approved` avisa que existe una revisión curricular nueva que aún no está en el paquete. | Un observador crea un pendiente informativo para el DI: «Hay una versión nueva del paquete». Al abrir la ficha se consulta la última versión con caché de 10 minutos. Nada se migra solo (RF-C02-005). |
| ¿Copia fija o solo identificador? | Syllabus conserva todas las versiones, pero solo las sirve si el usuario tiene permiso vigente y Syllabus está disponible. | Copia fija con archivos (P3 lo suponía). El identificador y la versión quedan para comprobar contra Syllabus cuando responde. |

### Llamadas y dónde se usan

| Llamada | Quién la hace | Uso en CREA |
| --- | --- | --- |
| `request::get_admissions($after, $serviceuserid)` | Tarea `sync_admissions` cada 15 min y una tarea ad hoc al recibir `request_admitted` | Crea la iniciativa por programar de cada ítem admitido (D1), idempotente por `requestitemid` único. Guarda el último `admissioncursor` en la configuración. |
| `request::get_admitted(0, …)` | CLI `cli/reconcile_syllabus.php` | Conciliación completa inicial y de recuperación. Repetirla da el mismo resultado. |
| `request::get`, `subject::get` | Ficha del proyecto | Contexto de la solicitud y de la asignatura. |
| `package::get`, `package::get_file` | DI al adoptar | Copia fija del paquete y de sus archivos, con comprobación de huellas. |
| `package::adopt(…)` | Supervisor a solicitud del DI (DT-3) | Pide a Syllabus una versión nueva con la revisión o entrega indicada. Fuera de transacción, con lock por requestitemid; luego el DI adopta la versión nueva en CREA. |

Eventos de Syllabus que CREA observa: `request_admitted` (sincronizar), `request_cancelled` y `request_withdrawn` (pendiente para el líder; no cancela solo un proyecto), `package_version_created` y `syllabus_revision_approved` (pendiente informativo para el DI).

### Lo que CREA responde a Syllabus

`project_access_requested`: verdadero si el usuario es DI, experto o supervisor asignado vigente, o líder del ámbito del proyecto (D4).

`project_status_requested` (DT-5):

| Situación en CREA | state | progress propuesto |
| --- | --- | --- |
| Iniciativa por programar, Programado | waiting | 0 |
| En desarrollo sin versión presentada | started | 10 |
| En desarrollo con diseño presentado o aprobado | mediation | 40 |
| Construcción en Moodle (C05) | publication | 70 |
| Aprobado para validación final hasta Pendiente de recepción | validation | 85 |
| Recibido conforme por EV | delivered | 100 |

`queueposition` es el orden por `timereceived` entre las iniciativas del ámbito; `blocked` es falso y `novelties` vacía en el MVP; `origin` es `real`. Un proyecto suspendido o cancelado informa su último estado.

### Preparación que necesita Alejandro

Antes de la primera sincronización hace falta una cuenta de servicio activa con `local/syllabus:readadmitted` y `local/crea:syncsyllabus`, y la capability `local/syllabus:adoptpackage` en el rol de los líderes. Es configuración del sitio, no una decisión de diseño.

## Notificaciones, calendario y tareas

La bandeja de pendientes (`local_crea_pending`) es la fuente de verdad; los mensajes de Moodle y el correo solo la anuncian. Un pendiente se crea y se resuelve dentro del mismo servicio que escribe el acto, así leer nunca resuelve y reintentar nunca duplica (RN-012, RN-023).

Proveedores de mensajes (`db/messages.php`), todos con aviso emergente y correo activos por defecto y modificables por la persona:

| Proveedor | Eventos que agrupa |
| --- | --- |
| `assignment` | Asignación, reasignación, fin de asignación, transferencia de pendientes |
| `review` | Presentación, devolución, conformidad, aprobación por regla |
| `observation` | Hallazgos de una revisión (un mensaje por revisión, no por hallazgo), atención, verificación, reapertura |
| `decision` | Solicitudes institucionales y su resolución, estructura, suspensión, reanudación, cancelación, reapertura |
| `schedule` | Cambios de compromisos y del calendario |
| `reminder` | Recordatorios y escalamiento |
| `syllabus` | Versión nueva del paquete, ítem admitido, cancelado o retirado |

No hay resumen diario ni mensaje a quien hizo el acto.

Recordatorios (tarea `send_reminders`, cada hora):

- Días hábiles en America/Bogota, de lunes a viernes, menos los días de `holiday` publicados por el líder. Un vencimiento cubre hasta las 23:59:59 del día local.
- Pasos de RN-022 configurables: −1 hábil al responsable; «Vence hoy» en la bandeja; +1 al responsable y al DI; +3 suma al líder; luego cada 3 hábiles mientras siga abierto. Si el responsable es el líder, van líder y DI.
- Cada envío inserta `notice_log` con clave única (pendiente, persona, tipo, paso): si la tarea corre dos veces, el segundo intento choca con el índice y no envía.
- Sin fecha no vence: a los 3 hábiles se avisa una vez al DI y al solicitante para acordarla.
- Suspender pausa; reanudar recalcula desde hoy y envía solo el paso que corresponde ahora, sin avalancha de atrasados. Resolver, retirar o cancelar detiene.
- Cambiar el calendario recalcula avisos futuros y no mueve compromisos (RN-021).

Calendario: la vista UI-C07-002 lee `commitment` y `holiday`; no se escriben eventos en el calendario de Moodle en el MVP, para no duplicar fechas que luego divergen.

Tareas programadas (`db/tasks.php`): `send_reminders` (cada hora), `sync_admissions` (cada 15 min) y `verify_hashes` (semanal: recalcula SHA-256 de archivos e instantáneas citados y registra cualquier alteración). Tareas ad hoc: sincronizar tras `request_admitted` y enviar mensajes al confirmar la transacción.

## Respaldo y privacidad

El expediente de CREA no pertenece a un curso, así que el respaldo de curso de Moodle no lo cubre (RF-X-004). La propuesta (DT-7) es respaldo institucional del sitio como base y exportación por proyecto para probar la restauración separada; ambos van en F11, después del MVP. La privacidad implementa la API completa desde S1, con la regla de borrado pendiente de jurídica (DT-6, D8).

### Respaldo

- Base: copia de la base de datos y de moodledata del sitio, que ya incluye tablas y archivos de CREA. TI confirma frecuencia y retención.
- Exportación por proyecto (`cli/export_project.php`): un ZIP con `manifest.json` (versión del plugin, apiversion, lista de filas por tabla y SHA-256 de cada archivo), las filas en JSON y los archivos. La importación en un sitio vacío remapea usuarios por `username` o `idnumber`, conserva los UUID y comprueba todas las huellas antes de confirmar.
- Curso semilla (C05): un `backup_local_crea_plugin` de nivel curso guardará solo la correspondencia UUID ↔ cmid y sección, para que restaurar el curso no rompa los vínculos.

### Privacidad (`classes/privacy/provider.php`)

| Interfaz | Contenido |
| --- | --- |
| `metadata\provider` | Declara las tablas con datos personales (userid, assignedby, authorid, responsibleid, decidedby, declaredby…), el área de archivos, las preferencias y el sistema de mensajes. Declara el envío a Syllabus de userid y requestitemid en los hooks. |
| `request\plugin\provider` y `core_userlist_provider` | Contexto de sistema. Exporta habilitaciones, asignaciones, disponibilidad, actos, conformidades, observaciones, pendientes y avisos de la persona, con sus archivos. |
| `user_preference_provider` | Filtros guardados de las vistas del Centro. |

Borrado propuesto (DT-6): se borran preferencias, marcas de lectura, `notice_log` y borradores no citados. Se conservan actos, versiones, conformidades, observaciones y archivos citados, porque son evidencia institucional que otras personas necesitan (RN-007, RN-019). Es la misma línea que Syllabus dejó pendiente con jurídica (alerta A10, Ley 1581 de 2012).

## Compatibilidad con Moodle 4.5 y 5.3

El mismo código instala en 4.5 y 5.3 (D3): `requires = 2024100700`, `supported = [405, 503]` y la CI con moodle-plugin-ci prueba las dos ramas desde S1. Las reglas vienen del análisis que Syllabus verificó contra el código de ambas ramas el 28 nov 2026 (compatibilidad-5.3.md).

| Tema | Regla para CREA |
| --- | --- |
| PHP | Sintaxis 8.1, probada en 8.1 y 8.4; tipos anulables explícitos. |
| Base de datos | Solo XMLDB y DML, sin SQL propio de un motor. CI en PostgreSQL y MariaDB. Nombres sin palabras reservadas de Oracle (4.5 aún lo admite). |
| Rutas | 5.3 usa el directorio `public/`: nada de rutas físicas, siempre `\core\url` y `$CFG`. |
| Bootstrap | 4.6 en 4.5 y 5.x en 5.3: solo clases comunes a ambos y ningún `data-toggle` ni `data-bs-*`; modales y avisos con módulos JS de Moodle (convención de P2). |
| Plantillas | Mustache `local_crea/*` con las mismas clases de los prototipos aprobados; librerías por AMD, nunca CDN. |
| Hooks | Callbacks en `db/hooks.php` para `primary_extend` y los dos hooks de Syllabus; descubrimiento igual en ambas ramas. |
| Iconos | `pix_icon` con el mapeo de Font Awesome de Moodle; una prueba resuelve cada icono en las dos ramas. |
| Actualización | Cada paso de `db/upgrade.php` debe correr en ambas; 5.3 solo actualiza desde 4.4 o superior. |

Matriz de CI: 4.5 con PHP 8.1 y PostgreSQL 13; 4.5 con MariaDB 10.6; 5.3 con PHP 8.4 y PostgreSQL 17; 5.3 con MariaDB 11.4. Incluye phplint, phpcs, phpdoc, validate, savepoints, mustache, grunt, PHPUnit y Behat, y una búsqueda que falla si aparece una consulta a tablas `local_syllabus_` (contrato §1).

## Preguntas abiertas de P4, P5 y P6

Las doce preguntas técnicas de P4 a P6 quedan resueltas aquí; solo la forma de la copia fija (DT-2) y la privacidad de evidencias (DT-6) pasan a Alejandro. Las de P3 están en la sección del adaptador de Syllabus.

| Prototipo | Pregunta | Respuesta |
| --- | --- | --- |
| P4 | Identidad estable de lecciones, páginas y actividades, independiente del cmid | UUID en `module`, `activity`, `page`, `objective` y `need`. En C05, `cm_map` asocia UUID con cmid. |
| P4 | ¿Versión por módulo o por actividad? | Por módulo y por componente transversal. Las actividades viajan en la instantánea del módulo. |
| P4 | ¿Una actividad aporta a varios objetivos? | Sí. `contribution` tiene una fila por actividad sumativa y objetivo (esencial o transversal), con único (actividad, objetivo). Formativas no aportan. |
| P5 | ¿Igualdad exacta o tolerancia de 0,005? | Igualdad exacta: los aportes se guardan en centésimas enteras, así 80,00 + 20,00 = 100,00 sin redondeo. La interfaz sigue mostrando dos decimales. |
| P5 | Versión por componente transversal y sus dependencias | Cada componente tiene versión. La instantánea guarda las versiones de los módulos que cita; un cambio abre pendientes solo en el componente dependiente. |
| P5 | Identidad de la lección de presentación en la semilla | El componente `presentation` tiene UUID propio y se asocia en `cm_map` como cualquier actividad (C05). |
| P5 | ¿Recursos generales en la tabla de necesidades con módulo nulo? | Sí: `need.moduleid` nulo. No se crea un módulo ficticio. |
| P6 | Copia fija: ¿PDF, JSON o ambos? | DT-2: JSON canónico con SHA-256 guardado; PDF generado al descargar. |
| P6 | Identidad estable para remapear observaciones, aportes y asociaciones | Los mismos UUID; toda relación usa UUID y no posición ni nombre. |
| P6 | Firma de concurrencia de una propuesta de estructura | `baserevision` del proyecto más el mapa UUID → versión de cada módulo, comparados al autorizar y al aplicar, con lock por proyecto. |
| P6 | Observaciones: tabla única e historial de solo inserción | `observation` con objeto (tipo e id) y versión observada; su historial son actos de solo inserción en `act`. Evidencias en el área `evidence`; privacidad en DT-6. |
| P6 | Aprobación por regla en la misma transacción | Sí, dentro de la transacción de la segunda conformidad o de la verificación del último bloqueo. |

## Trazabilidad y orden de construcción

El orden sigue las entregas 1 a 4 y 8 del plan 08: primero la base de seguridad y expediente, porque todo lo demás escribe actos y versiones. C07 entra desde el primer bloque y no al final.

| Bloque | Tablas y piezas | Requisitos que habilita |
| --- | --- | --- |
| 1. Base | `scope`, `enablement`, `act`, `file`, `access_service`, `snapshot`, privacidad, CI 4.5/5.3 | RF-X-001, X-002, X-003, X-009, X-010 |
| 2. Centro de dirección | `project`, `assignment`, `commitment`, `dependency`, `decision`; sincronización de admisiones | RF-C01-001 a 009 |
| 3. Fuente y plantillas | `curricular`, `objective`, `template`; `gateway_syllabus` y su doble | RF-C02-001 a 005 |
| 4. Diseño | `module`, `activity`, `page`, `contribution`, `component`, `need` | RF-C03-001 a 006 |
| 5. Validación y estructura | `version`, `observation`; conformidades como actos y estructura como decisión | RF-C03-007 a 009 |
| Transversal | `pending`, `notice_log`, `holiday`; tareas y mensajes | RF-C07-001 a 004, RF-X-006 |

Cada bloque cierra con sus PA A y B de 06 ejecutadas en PHPUnit o Behat, con datos ficticios del canon de P7 (VIR-024 y los demás códigos). Si el calendario aprieta, sale primero el cambio de estructura (bloque 5, `structure`) y después el escalamiento de recordatorios, como ya decidió el plan.

Fuentes: especificación CREA 1.0 en la carpeta del proyecto (02, 03, 08, C01, C02, C03, C07); plan aprobado; referencia de prototipos P7; contrato Syllabus 1.3.0; preguntas para T1 de P3 a P6.

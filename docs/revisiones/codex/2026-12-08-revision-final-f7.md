# Revisión final de seguridad del MVP 0.5.0 · F7

- **Fecha:** 8 de diciembre de 2026 (America/Bogota).
- **Herramienta y función:** Codex, revisión independiente de código y de las pruebas; informe sin cambios de implementación.
- **Repositorio:** `tictologo/moodle-local_crea`.
- **Objeto revisado:** `claude/project-thread-7x1abf`, PR [31](https://github.com/tictologo/moodle-local_crea/pull/31), todavía abierta al comprobarla. Versión `2026120806 / 0.5.0`, madurez beta.
- **Commit final revisado:** `51e12850c0bf07114dfe6192a55fdeab76eccf78`. La lectura inicial se hizo en `a27a42b`; se inspeccionó íntegro el delta posterior, incluida S22-6. Base `main`: `cfc3b6fc8f77446c23af13421039fe603f61124b`.
- **Ámbito:** S19–S22 con prioridad; entradas web y formularios, expediente, instalación/actualización, privacidad e integración con Syllabus. Ubicaciones referidas al commit final anterior.
- **Entrega:** solo este informe, en rama `codex/revision-final-f7` hacia `main`. Las recomendaciones y preguntas no modifican decisiones aprobadas.

## Resultado

**Cinco hallazgos mayores y dos menores.** H1–H3 exponen información sin autoridad vigente; H4 permite deshacer una publicación mediante una carrera; H5 deja una actualización recuperada con un esquema incompleto. Deben corregirse antes de liberar el MVP. No se detectaron consultas directas a tablas de Syllabus ni una ruta ordinaria que borre actos, copias fijas o archivos citados.

La cobertura nominal de las PA y las pruebas positivas no cierran estas fronteras. Las negativas existentes de reasignación no equivalen a revocar una habilitación manteniendo la asignación histórica; la prueba secuencial de `drafts_hash` tampoco serializa a quien modifica el borrador.

## Lecturas y método

Se siguieron `AGENTS.md`, `docs/calidad/lista-revision.md` y `docs/calidad/matriz-pa-mvp.md`. Se leyeron contexto, decisiones S19–S22 (también S22-5/S22-6 añadidas durante el trabajo), `CHANGES.md`, guía de instalación, documentación de actualización y las secciones solicitadas de T1. Para los hallazgos se consultaron por ID RN-007/008, RN-010/019, RN-021/022/023, C07 y las decisiones anteriores pertinentes: S9-16, S18-9 a S18-16. Se contrastó el informe S16–S18 para distinguir problemas nuevos de las correcciones registradas. No se cargó `docs/fuentes/` completa.

Se revisaron las clases de producción, las páginas PHP de raíz, los formularios y sus bases compartidas, CLI, tareas, esquema, plantillas y pruebas pertinentes. Se buscaron escrituras sobre actos/versiones, borrados y accesos directos a tablas de Syllabus. Se ejecutaron reproducciones aisladas con PHP 8.3.30 y fuentes originales del commit: dobles de DML, autorización y mensajería, e intercalaciones deterministas. **No son ejecuciones de PHPUnit/Behat en un Moodle real ni pruebas de dos procesos contra los motores de la matriz.** No se cambió el Moodle instalado ni se ejecutaron migraciones sobre él.

## Hallazgos

### H1. Mayor — Los avisos siguen llegando después de revocar la habilitación

**Ubicación:** `classes/local/inbox/pending_service.php:389` (en especial 403–415); `classes/local/inbox/notice_service.php:222`, `:285` y `:313`.

**Referencias:** RN-007, RN-008, RN-022; RF-C07-002/003; PA-C07-002A/B, PA-C07-003B; S19-3 y S19-10.

**Problema y reproducción:** revocar mediante `enablement_service::revoke()` conserva las asignaciones, que pierden efecto porque la política exige también habilitación. Sin embargo, `pertinent()` devuelve verdadero por la asignación o por ser el DI/supervisor actual, sin comprobar la habilitación ni `can('consult', …)`. Los avisos de asignación sin pendiente solo comprueban destinatario y `timeend`; ni siquiera verifican `timestart`.

Una asignación de experto vigente, con su habilitación revocada y consulta denegada, sigue siendo pertinente. El camino de asignación llega a `message_send()` y toma el **título actual** del proyecto. La reproducción aislada dio `consult=false`, `pertinent=true` y `sent=1`, con el título privado en el asunto. La pérdida de `local/crea:view` presenta la misma omisión. El lock global evita dos envíos simultáneos, pero no proporciona autoridad al destinatario.

**Recomendación:** exigir autoridad efectiva de consulta al entregar cada aviso, además de la función concreta que lo justifica; validar también vigencia completa en los eventos de asignación. Resolver destinatarios de recordatorios bajo el mismo criterio. Añadir negativas de habilitación revocada/caducada, capacidad de entrada retirada y asignación futura; comprobar que el mensaje ni su asunto contienen datos del proyecto. La prueba existente de exasignado termina la asignación y no cubre este caso.

### H2. Mayor — Un pendiente antiguo permite consultar datos actuales de un proyecto cuyo acceso terminó

**Ubicación:** `pending.php:69`; `classes/local/inbox/pending_service.php:218`; `classes/output/pending_view.php:84`, `:99` y `:219`.

**Referencias:** RN-007, RN-008; RF-C07-001; PA-C07-001A/B; S19-9; DT-6.

**Problema y reproducción:** conservar cualquier pendiente propio permite abrir la bandeja aunque ya no exista habilitación. La selección filtra por `responsibleid`, pero no por autoridad sobre el proyecto. Después se leen `code, title, mgmtstate` actuales de todos esos proyectos y se muestran en filas y filtros. Esto afecta también a los pendientes cerrados que conserva un exasignado.

Secuencia: recibir un pendiente, terminar la asignación o revocar la habilitación, cambiar después el título del proyecto y volver a `pending.php` —o a `?seg=closed` tras la reasignación—. `project.php` deniega la consulta, pero la bandeja incorpora el título nuevo. Es una lectura del camino de código; no se ejecutó este recorrido en navegador.

**Recomendación:** filtrar los datos y acciones de proyecto mediante la política en servidor antes de construir la vista. Conservar registros por DT-6 no concede acceso a datos nuevos. Si se decide mantener un historial personal visible sin función vigente, definir qué información histórica puede mostrar y fijarla al hecho; no completar ese historial consultando el expediente actual. Probar título modificado después de la pérdida de acceso, filtros, pendientes cerrados y `follow=`.

### H3. Mayor — «Revisar y publicar» revela proyectos de otros ámbitos

**Ubicación:** `classes/form/calendar_publish_form.php:53` y `:67`; `classes/output/calendar_view.php:157` (167–175); `classes/local/calendar/calendar_service.php:510`.

**Referencias:** D5, RN-008; RF-C07-004, PA-C07-004A/B; S19-5.

**Problema y reproducción:** basta ser líder autorizado para calendario en un ámbito. `impact_html()` obtiene todos los compromisos afectados por los días del borrador, consulta sus proyectos y muestra código y título sin filtrar por consulta vigente. Que el calendario sea institucional no convierte los expedientes en información global.

Un líder de A puede abrir el formulario mientras existe un compromiso de B en el día propuesto y conocer su proyecto y fecha. En la reproducción aislada, el HTML contenía el título ficticio del proyecto B sin ninguna comprobación de consulta. La agenda ordinaria sí usa `commitments_view::visible_projects()`; el resumen de impacto omite esa frontera.

**Recomendación:** separar cálculo institucional interno y detalle visible. Filtrar nombres/códigos por autoridad del usuario antes de renderizar; cualquier resumen global adicional debe ser deliberado y no identificable. Mantener el cálculo completo necesario para enviar las confirmaciones a los responsables reales. Añadir la negativa con dos ámbitos tanto en el formulario dinámico directo como en la revisión del borrador.

### H4. Mayor — El descarte de un borrador puede retirar silenciosamente un día ya publicado

**Ubicación:** `classes/local/calendar/calendar_service.php:192`, `:227`, `:282` y `:477`.

**Referencias:** RN-021, RN-023; RF-C07-004; PA-C07-004A/B; S19-5 y S19-10.

**Problema y reproducción:** publicar/retirar usa el lock `local_crea_calendar/calendar` hasta el commit; añadir y descartar borradores no lo toman. `discard_draft()` lee `status=draft` y después actualiza por ID, sin volver a condicionar el estado.

Intercalación reproducida con DML simulado:

1. Líder A lee el día como borrador para descartarlo.
2. Líder B lo publica y confirma la transacción.
3. A escribe `status=discarded` por ID.

Resultado: **día publicado termina descartado**, sin acto de retiro ni cierre de sus pendientes. No hace falta que ambos líderes compartan ámbito, pues el calendario es institucional. Además, el lock del publicador no excluye altas de borrador entre la comprobación de la huella y la lectura posterior de los días. Esta segunda ventana se identificó por lectura; la reproducción ejecutada fue la de descarte.

**Recomendación:** usar el mismo lock para todas las mutaciones del borrador y la publicación, reautorizar y releer dentro de él, y mantenerlo hasta el commit. Verificar la huella y publicar exactamente el conjunto leído bajo esa exclusión. Añadir pruebas reales de dos procesos: descartar/publicar, añadir/publicar y doble publicación; el perdedor debe negarse o exigir una revisión nueva, sin cambiar lo ya publicado.

### H5. Mayor — Reintentar la migración 2026120802 puede declarar terminado un esquema sin su índice único

**Ubicación:** `db/upgrade.php:194` (199–205); `tests/upgrade/run.sh`; `tests/upgrade/verify.php`.

**Referencias:** RN-023; PA-X-005A/B; RF-C03-008; S18-14, S21-1/S21-2.

**Problema y reproducción:** el índice `projectid_obsnumber` se crea solo dentro de la condición «todavía existe la columna `number`». Si el renombre se confirma y falla la creación del índice, el reintento encuentra `obsnumber`, omite el bloque y guarda el savepoint. El índice antiguo ya se había eliminado.

Se ejecutó la función de actualización original con un gestor XMLDB simulado que falla una vez en `add_index()`, después de renombrar. En el reintento quedaron `fields={obsnumber:true}`, `indexes=[]` y savepoints `2026120802,2026120803`. La actualización se da por completada con un esquema diferente al de instalación limpia.

Las pruebas actuales inyectan el fallo antes de 2026120709 o después de todos los pasos; no entre estas operaciones. La comparación de `state.php` conserva datos, pero no demuestra igualdad de índices.

**Recomendación:** comprobar/crear el índice nuevo independientemente de que haya sido necesario renombrar la columna. Incorporar recuperación desde S17/S18, fallo justo tras el renombre y comprobación del esquema contra `install.xml` después del reintento. Mantener números y actos existentes, conforme a S18-14.

### H6. Menor — El PDF acepta una versión que el verificador de copias declara dañada

**Ubicación:** `classes/local/evidence/copy_pdf.php:64` (67–74); `classes/local/evidence/snapshot.php:208`; `tests/local/evidence/copy_pdf_test.php:154`.

**Referencias:** RN-010, RN-019; PA-C03-007B, PA-X-009B; S18-9, S20-3; DT-2.

**Problema y reproducción:** se comprueban los bytes del archivo y la huella de la versión, pero no el JSON `version.snapshot`. Alterar solo ese JSON manteniendo el archivo y la huella original hace que `snapshot::verify()` devuelva falso y que `copy_pdf::resolve()` siga aceptando la copia. La reproducción aislada confirmó `snapshot_verify=false` y `pdf_resolve_accepted=true`.

Los bytes dibujados siguen siendo los originales verificados; no se demostró que esta omisión permita inyectar contenido en el PDF. Es una diferencia respecto al criterio único de copia dañada aplicado a la validación, por eso se clasifica como menor.

**Recomendación:** reutilizar la verificación completa de la copia y negar coherentemente la descarga dañada, conservando la evidencia sin reconstruirla. Añadir la negativa de JSON de fila alterado; la prueba actual altera huella o archivo, pero no esa combinación.

### H7. Menor — El presupuesto de calendario no cubre su crecimiento por compromisos y días

**Ubicación:** `classes/output/calendar_view.php:89`, `:102`, `:220`, `:315` y `:349`; `tests/local/volume/volume_test.php:204`.

**Referencias:** S9-16, S20-4; RN-030; RF-C07-004; PA-X-007A (parcial).

**Problema:** hay dos recorridos de `dated()` por respuesta. Por cada compromiso se vuelve a buscar el titular mediante `pending_service::holder()` y se comprueba autoridad de actuación. Por cada día se ejecuta `version_of()`; la consulta de días no tiene límite superior y `versions()` carga todos los actos antes de cortar a diez versiones en PHP.

La prueba de volumen aumenta a 120 los **pendientes**, no los compromisos ni los días del calendario. Por tanto, el resultado de 34 consultas no acredita que el calendario permanezca en ≤50 al crecer estas colecciones. Solo las 120 búsquedas de titular de 120 compromisos ya superarían ese presupuesto, incluso sin contar las demás consultas; el MVP admite hasta 200 proyectos por ámbito. No se midió latencia ni se ejecutó aquí ese volumen contra DML real.

**Recomendación:** agrupar titulares y versiones de días, evitar recalcular los compromisos compartidos entre intervalos y limitar en SQL el historial visible. Añadir al presupuesto compromisos de numerosos proyectos, días futuros y versiones históricas; conservar el filtrado por autoridad al agrupar.

## Comprobaciones por recorrido

### S19: transacción del pendiente, avisos y suspensión

`act_log::record()` inserta el acto y llama a `pending_rules::after_act()` antes del commit. Las reglas abren/cierran pendientes por el acto y las filas de aviso se encolan en esa transacción; las tareas se ejecutan después. Un error DML se propaga. La excepción de diagnóstico para otros errores está documentada en S19-10; no se reinterpretó como una aprobación para perder escrituras DML.

`mark_read()` cambia únicamente `timeread`; no resuelve el pendiente. Los formularios de lectura y navegación que la registra exigen `sesskey`. El acceso a un pendiente ajeno por ID se deniega.

`flush()` y `reminders()` comparten el lock global `local_crea_notices/send`, liberado en `finally`. La clave única del registro evita repetir el mismo pendiente/destinatario/tipo/paso. Los recordatorios seleccionan proyectos activos y vuelven a comprobarlo antes del envío; no se acumulan todos los pasos atrasados al reanudar. Estas comprobaciones no corrigen H1 ni H2.

No se acredita entrega exactamente una vez ante caída del proceso entre `message_send()` y la actualización del registro: son sistemas distintos. Eso no se confunde con la exclusión de dos crones concurrentes; la política de recuperación se consulta al final.

### Puertas de entrada, formularios y autoridad

Se inventariaron todas las páginas PHP de raíz. Las páginas de usuario exigen login; `settings.php` está integrado en el árbol administrativo y `version.php` no es una acción. `lib.php` se revisó como callback de archivos y fragmentos. No hay servicios externos propios en el MVP.

`project.php` y `syllabus.php` comprueban consulta antes de exponer el expediente. Centro/Mis proyectos/Compromisos seleccionan ámbitos o proyectos permitidos; el detalle de compromisos filtra de nuevo consulta. Los hallazgos de lectura se concentran en las nuevas rutas de bandeja e impacto del calendario.

Se siguieron las comprobaciones de los formularios concretos y la herencia de `schedule_form`, `source_modal_form`, `design_modal_form`, `validation_modal_form`, `transversal_modal_form` y `structure_modal_form`. Las escrituras llegan a servicios que reautorizan bajo `project_guard`; los formularios dinámicos usan el mecanismo de sesión/`sesskey` de Moodle. Los UUID de diseño se buscan dentro del proyecto. En `confirm_date_form`, la autoridad se deriva del proyecto del compromiso encontrado, no de un proyecto distinto enviado por el cliente; la fecha general usa `authorize_general_date`.

No se encontró una facultad académica obtenida solo por ser administrador: la política aplica capacidades con `doanything=false`, habilitación y asignación, y vuelve a comprobar incompatibilidades y autoría histórica. La identidad de antiguos DI continúa impidiendo validar o decidir. La autoridad administrativa del CLI de ámbitos es la excepción explícita aprobada en S22-2, no una asignación académica.

### Expediente, archivos, PDF y diálogos

La búsqueda de mutaciones no encontró actualizaciones o borrados de `local_crea_act`, ni cambios del contenido/huella de versiones fijadas en el flujo ordinario. Las actualizaciones de `local_crea_version.status` en presentación, devolución, arrastre y aprobación son estados previstos; no reescriben la evidencia.

`project_guard::write()` comprueba autoridad antes del lock, reautoriza bajo él, valida revisión y confirma la transacción exterior antes de liberar. Se distinguen los servicios globales de ámbitos, habilitaciones, plantillas, calendario y admisiones, que tienen su contrato propio; no se exige crear un proyecto para esas operaciones. Las reglas de pendientes participan en la transacción del acto. H4 identifica la excepción concreta sin exclusión del calendario.

`local_crea_pluginfile` exige login, usa `file_access::resolve()` y fuerza descarga. La resolución exige consulta vigente, restringe borradores al autor y comprueba integridad del archivo. Los archivos citados se conservan; retirar/corregir crea trazabilidad sin reemplazar sus bytes.

`copy.php` usa esa misma resolución. El PDF se genera con salida en memoria, no se guarda como archivo, y escapa valores, claves y texto del usuario antes de TCPDF. H6 distingue la verificación incompleta de la fila de una inyección de HTML, que no se detectó. Las llaves triples de las plantillas revisadas corresponden a cuerpo renderizado e iconos controlados; los campos de usuario nuevos se interpolan escapados. Los títulos de modales se escapan antes de entregarlos a `core/modal`; se revisaron los mensajes que llegan a toasts.

`localCreaGuard` solicita solo `core_session_touch` mientras el diálogo está abierto; no envía automáticamente el formulario ni concede autoridad sobre el proyecto. El temporizador se limpia al ocultar/destruir. El cambio S22-6 trata X/Esc de la pregunta de descarte; se inspeccionó el delta, pero no se declara una validación manual de interfaz. Se mantienen APIs Moodle y clases compatibles con Bootstrap 4.6/5; la matriz oficial es la evidencia de compatibilidad efectiva, no esta lectura estática.

### CLI y File API de S22

`cli/scopes.php` ejecuta como administrador principal, según S22-2. Crear/listar/habilitar/revocar exige `local/crea:enable` en el servicio correspondiente; se reutilizan transacciones, locks y actos. `--revoke` marca la habilitación y no borra la fila. El usuario se normaliza a minúsculas y se restringe al host MNet local y a no eliminado; no se habilita por homónimo remoto. Las fechas requieren formato válido y final futuro, con medianoche siguiente en America/Bogota. Los errores de identificador e inexistencia corregidos en S22-5 están presentes.

`file_store::filelib()` carga `$CFG->libdir . '/filelib.php'` con `require_once` antes de los usos de tipos y creación: no depende de que una página web la hubiera cargado. Las rutas del plugin parten de `config.php` y las librerías de `$CFG->libdir`; la CI contempla `public/` en Moodle 5.3. No se detectó sintaxis nueva incompatible con PHP 8.1 en estos cambios.

### Instalación, actualización y privacidad

Los pasos crean tablas/campos ausentes y conservan el expediente. Se revisó la prueba desechable desde S10 y S19, incluidos fallo de dependencia, migración fallida y reintento, comprobación de archivos y continuación del cambio de estructura. Es evidencia útil, pero no cubre el corte de H5 ni demuestra por sí sola equivalencia completa de índices.

La advertencia de desinstalación de la guía §10 es explícita: Moodle elimina tablas y archivos; se propone revocar habilitaciones para dejar de usar CREA. No se ejecutó desinstalación.

`provider::USERFIELDS` incluye responsable, creador y resolutor del pendiente, y destinatario del aviso. Esos campos participan en lista de usuarios/contextos. La exportación incluye pendientes en los que intervino la persona y sus avisos. Los tres métodos de borrado no eliminan datos, de acuerdo con DT-6. No se encontró una prueba específica nueva de exportación/descubrimiento de usuarios de estas dos tablas en `provider_test`; conviene añadirla al corregir las fronteras de C07. La conservación contractual no sustituye la autorización de lectura descrita en H2.

### Syllabus

No se encontraron lecturas directas de `local_syllabus_*` en las fuentes de producción revisadas. El gateway usa API pública: `request::get_admitted`, el cursor de admisiones de contrato 1.3.0 (`get_admissions`), `package::get`/`get_file` y hooks. El acceso al paquete comprueba estar fuera de una transacción CREA y se realiza con la identidad del DI en adopción. No se confundió el método público de cursor, ya aprobado en S4, con acceso interno.

La guía §5.2 pide una cuenta de servicio con autenticación manual y permisos `local/syllabus:readadmitted` y `local/crea:syncsyllabus`, configurada en el ajuste correspondiente. Se distingue esa identidad de la del DI; no se presenta como concesión automática de autoridad académica. La dependencia declarada es Syllabus 1.0.5 o posterior; la CI usa 1.1.0, conforme a S22-5.

## Evidencia de ejecución y límites

### Reproducciones independientes

Fuentes originales copiadas a un directorio temporal; PHP 8.3.30. Se ejecutaron métodos reales del plugin, con dobles de sus puertos de base de datos/autorización/mensajería. El doble de autorización representa la condición que la política real impone tras revocar: consulta denegada y asignación todavía almacenada. En la carrera se programó expresamente la publicación entre lectura y actualización.

| Comprobación | Resultado observado |
| --- | --- |
| Pendiente con asignación vigente y sin habilitación | `consult=false; pertinent=true` |
| Aviso de asignación sin autoridad de consulta | `sent=1`; asunto con código y título ficticio privado |
| Resumen de impacto institucional | HTML con título ficticio del proyecto de otro ámbito |
| Descarte después de una publicación intercalada | Estado final `discarded`; escritura sin acto de retiro |
| Fallo XMLDB tras renombrar, seguido de reintento | Columna `obsnumber`, ningún índice, savepoints 0802 y 0803 |
| JSON de versión alterado y archivo original íntegro | `snapshot::verify=false; copy_pdf::resolve` acepta |

No se simularon usuarios reales ni se enviaron mensajes reales. H2 y H7 se sustentan en el camino de consulta y sus selecciones/llamadas explícitas, no en una medición de navegador o rendimiento.

### CI oficial

Se consultaron runs y pasos directamente en GitHub. El run inicial [48106720844](https://github.com/tictologo/moodle-local_crea/actions/runs/48106720844), de `a27a42b`, tenía las cuatro actualizaciones y `syllabus-contract` aprobados; su celda 4.5/PHP 8.1/PostgreSQL ejecutó **244 pruebas, 5173 aserciones; 63 escenarios y 1331 pasos Behat**. El control de estilo fallaba por orden de cuatro cadenas; el delta posterior ya lo corrigió, por lo que no se abre un hallazgo sobre ese fallo antiguo.

Para el commit final `51e1285`, el run [48107617854](https://github.com/tictologo/moodle-local_crea/actions/runs/48107617854) tenía, al cerrar la revisión, **7/9 jobs en verde**: cuatro de actualización, `syllabus-contract` y las dos celdas completas de Moodle 4.5; las dos de Moodle 5.3 seguían en curso. En 4.5/PHP 8.1/PostgreSQL se comprobaron en el log **244 pruebas, 5173 aserciones; 63 escenarios y 1336 pasos Behat**. No se certifica 9/9 para un run todavía incompleto. La liberación exige el resultado completo del commit que se vaya a etiquetar, además de las correcciones de este informe.

### Cobertura de PA

La matriz enlaza los A/B de PA-C07-001 a 004, PA-X-005, PA-X-006 y PA-X-009 con pruebas identificables. Se revisaron las negativas y las reproducciones relevantes, no solo las etiquetas. Falta cubrir las variantes de autoridad y concurrencia de H1–H5; H6 y H7 muestran dimensiones que las pruebas positivas actuales no ejercitan.

Las pruebas de dos procesos de S21 cubren el lock del proyecto, revisión obsoleta, doble aplicación de estructura, muerte del proceso y reversión por error DML. No se extrapola ese resultado al lock diferente del calendario. La prueba Behat de accesibilidad no sustituye la pasada funcional de Antigravity ni la aceptación de Alejandro.

## Veredicto

no liberable

## Preguntas y propuestas para Alejandro

1. **Cierre de liberación:** propongo mantener pendiente la etiqueta 0.5.0 hasta corregir H1–H5, añadir sus regresiones y obtener la matriz oficial completa en el commit definitivo. H6–H7 deben resolverse o quedar expresamente acordados, con alcance y prueba.
2. **Historial personal:** ¿la persona que pierde toda autoridad debe dejar de ver la bandeja de ese proyecto, o conservar un recibo personal histórico? La propuesta es mantener DT-6 en ambos casos y prohibir consultar título, situación y participantes actuales sin autoridad; una excepción de lectura histórica debe quedar definida.
3. **Impacto institucional:** ¿se confirma que un líder publica el calendario global, pero solo ve códigos/títulos de los proyectos que puede consultar? Propongo mantener el cálculo interno completo y mostrar solo detalle autorizado, sin ampliar implícitamente su ámbito.
4. **Recuperación de correo:** ¿se acepta entrega al menos una vez ante una caída posterior al envío, distinguiéndola de avisos duplicados por dos crones? Si se exige otra garantía, hace falta acordarla con los límites de la mensajería de Moodle; no se propone reemitir actos de negocio.
5. **C06 y continuidad:** se mantienen las decisiones previas: impedimento estructural como aviso en este MVP, lectura obligatoria por C06 y recepción propia prohibida. No se propone abrir autoridad EV ni incorporar construcción/recepción fuera del alcance para resolver esta revisión.

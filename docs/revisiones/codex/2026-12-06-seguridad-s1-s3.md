# Revisión de seguridad S1–S3

- **Fecha:** 2026-12-06 (America/Bogota).
- **Herramienta:** Codex, revisión independiente.
- **Tarea:** seguridad de la base S1–S3 de local_crea, siguiendo AGENTS.md y docs/calidad/lista-revision.md.
- **Fuente revisada:** [PR 3](https://github.com/tictologo/moodle-local_crea/pull/3), rama `claude/project-thread-9kwdsp`, commit `4257ec34309ac4c48263227bea4b706d75eaf0bb`.
- **Base de la rama del informe:** `main`, commit `748866b8f462a0556d547b3d82010ec74de00bbf`. Este PR agrega únicamente este informe; no incorpora S3 ni modifica código o decisiones.
- **Archivos revisados:** clases de `local/access/`, `local/project/project_guard.php`, `local/assignment/`, `local/enablement/`, `local/scope/`, `local/evidence/`, `classes/privacy/provider.php`, `lib.php`; apoyo en `db/access.php`, `db/install.xml`, `db/upgrade.php`, `index.php`, pruebas de acceso, asignaciones, habilitaciones, evidencias, privacidad e integridad del paquete y configuración de CI.
- **Criterios:** contexto-proyecto, decisiones S2-1 a S2-12 y S3-1 a S3-9, DT-6, etapa 0 y secciones de T1 sobre permisos, archivos, versiones y privacidad. Consultas por ID a RN y PA, sin cargar el directorio completo de fuentes.

## Dictamen y límites de verificación

**No cerrar la puerta de salida de la etapa 0 todavía:** hay un hallazgo bloqueante y seis mayores. La política de acceso y el guard del proyecto tienen las comprobaciones principales, pero existen caminos de escritura y eliminación que no comparten sus garantías.

Esta es una revisión estática con secuencias de reproducción propuestas; no se ejecutó Moodle ni PHPUnit localmente. La carpeta disponible contiene prototipos y no un checkout del plugin, y el ejecutor de procesos no pudo iniciarse. Se leyó el código del commit fijado por el conector de GitHub. Las carreras descritas se deducen de operaciones concretas sin exclusión mutua; no se presentan como reproducciones ejecutadas.

Se verificó la [ejecución oficial 47689538580](https://github.com/tictologo/moodle-local_crea/actions/runs/47689538580), correspondiente al commit revisado: éxito en Moodle 4.5/PHP 8.1/PostgreSQL, 4.5/PHP 8.3/MariaDB, 5.3/PHP 8.4/PostgreSQL y 5.3/PHP 8.4/MariaDB; PHPUnit, Behat y verificaciones de estilo/validación figuran como exitosos. Esto no cubre las intercalaciones que faltan en las pruebas.

Las ubicaciones siguientes son relativas al commit revisado, no a main.

## Hallazgos

### 1. Bloqueante — Privacidad puede borrar un archivo que ya pasó a evidencia formal

**Ubicación:** `classes/privacy/provider.php:320`, `:330`, `:335` y `:336`; contraparte `classes/local/evidence/file_store.php:192` y `:216`.

**Reglas/PA:** DT-6, S3-4, RN-010, RN-019, RN-023; PA-X-009A/B y PA-X-003B.

El proveedor selecciona todos los borradores no citados, pero después elimina cada fila solo por `id`, sin lock del proyecto, transacción común ni nueva lectura de su estado. La selección no protege el estado hasta el borrado.

**Secuencia:** A (privacidad) selecciona F como borrador; B entra en project_guard, crea un acto, cita F y confirma; A continúa con la copia antigua de F y elimina su fila y área de archivos. El acto formal queda conservado, pero pierde el archivo que acaba de citar. El lock de B no detiene A. También puede eliminarse F mientras B lo valida antes de citarlo.

**Recomendación:** serializar la eliminación con las escrituras del mismo proyecto, volver a leer bajo ese lock y comprobar otra vez estado, cita y antecedentes antes de eliminar. Mantener la exclusión hasta el commit real y coordinar la eliminación de la File API. La operación de privacidad puede necesitar un guard específico sin autoridad académica de usuario, pero debe compartir el recurso de lock del proyecto. Una condición de borrado aislada no protege por sí sola los bytes frente a todas las intercalaciones.

**Prueba necesaria:** dos conexiones con barreras: selección de privacidad → cita y commit → continuación del borrado, y el orden inverso. Comprobar supervivencia de fila, bytes y vínculo formal, además del borrado correcto de un borrador que siga sin citar. `tests/privacy/provider_test.php:175` solo comprueba estados ya establecidos.

### 2. Mayor — Habilitar permite duplicados concurrentes y una revocación puede dejar autoridad residual

**Ubicación:** `classes/local/enablement/enablement_service.php:65` a `:98`; `db/install.xml:52` a `:54`.

**Reglas/PA:** S2-12, RN-008, RN-023; PA-X-001A/B y PA-X-002B.

`grant()` comprueba si existe una habilitación abierta y luego inserta, sin tomar ningún lock. El índice de usuario/función no es único. Dos peticiones pueden superar la comprobación e insertar dos habilitaciones vigentes y dos actos `enable` para la misma persona, ámbito y función. Esto contradice expresamente S2-12.

**Impacto:** además del historial duplicado, revocar una de esas filas no retira la autoridad: `access_service::current_enablement()` puede encontrar la otra fila abierta.

**Recomendación:** aplicar en grant y revoke el mismo lock estable por persona, ámbito y función, con la comprobación de duplicado dentro de la sección protegida y sin soltarlo antes del commit real. Evitar que un lock solo por id de revocación deje fuera la creación de otra habilitación equivalente.

**Prueba necesaria:** dos grant simultáneos deben producir una sola fila y un solo acto; después de revocar, `can()` debe denegar. Añadir intercalación grant/revoke y autorización negativa. `tests/local/enablement/enablement_service_test.php:46` solo prueba dos altas secuenciales.

### 3. Mayor — El lock de revocación se libera antes del commit cuando hay transacción externa

**Ubicación:** `classes/local/enablement/enablement_service.php:116` a `:124` y `:138` a `:156`.

**Reglas/PA:** S2-12, RN-007, RN-008, RN-023; PA-X-001B y PA-X-002B.

A diferencia de project_guard, revoke acepta una transacción ya abierta. `write_revoke()` abre una transacción delegada y llama a `allow_commit()`; si existe una transacción exterior, esa llamada no confirma el cambio real. Sin embargo, el finally libera el lock de inmediato.

**Secuencia:** A abre transacción exterior, revoca y vuelve del servicio sin confirmar; B obtiene el mismo lock y puede seguir viendo la fila sin revocar, registrar otra revocación o usar autoridad que todavía no ha sido retirada de forma confirmada. El lock no protege todo el periodo que pretende proteger.

**Recomendación:** rechazar transacciones externas antes de adquirir el lock, como hace project_guard, o diseñar explícitamente la propiedad del lock hasta el commit exterior. Combinarlo con la clave común del hallazgo 2.

**Prueba necesaria:** abrir transacción exterior y llamar a revoke debe fallar sin cambios, si se adopta la primera solución. Añadir una comprobación con otra conexión de que ninguna revocación concurrente duplica el acto. `tests/local/enablement/enablement_service_test.php:94` no cubre este caso; la prueba equivalente solo existe para project_guard.

### 4. Mayor — Una transacción cualquiera se acepta como prueba de haber pasado por project_guard

**Ubicación:** `classes/local/evidence/file_store.php:496` a `:501`; `classes/local/evidence/snapshot.php:68` a `:70`; `classes/local/access/grant.php:56`.

**Reglas/PA:** S2-6, S3-7, RN-008, RN-023; PA-X-001B, PA-X-002B y PA-X-003B.

Los servicios comprueban que haya transacción y un grant con proyecto. No verifican que esté activo el guard de ese proyecto, que el grant pertenezca a esa ejecución ni que se haya comparado la revisión. Un grant de authorize puede conservarse y reutilizarse; su constructor también es público.

**Secuencia de llamada interna:** obtener un grant legítimo de present, terminar esa petición lógica, revocar/reasignar al actor, abrir una transacción delegada ordinaria y llamar a snapshot::present con el grant anterior. Se acepta sin autorización actual, lock ni revisión. File_store acepta igualmente un grant de consult dentro de una transacción ordinaria para almacenar, citar o corregir.

Esto es una brecha del contrato de la API interna, no una afirmación de que exista hoy un endpoint HTTP que permita construir objetos PHP desde el navegador. Los llamadores actuales de presentación/asignación examinados usan el guard; la promesa de S3-7 de impedir su omisión no está implementada.

**Recomendación:** exponer desde project_guard una comprobación de ejecución activa, vinculada al proyecto y al grant exacto, y exigirla en las escrituras de evidencias. Limpiar ese estado siempre al salir. Definir las acciones admitidas para cada operación de archivos; una autorización de consulta no debe convertirse en escritura por el simple hecho de abrir una transacción.

**Prueba necesaria:** transacción abierta manualmente + grant legítimo antiguo, grant de otro proyecto o grant de consult: todos deben fallar sin filas, actos ni archivos nuevos. Las pruebas `tests/local/evidence/snapshot_test.php:302` y `tests/local/evidence/file_store_test.php:400` solo ejercitan la ausencia de transacción.

### 5. Mayor — Volver a citar un archivo ya citado omite comprobar su integridad

**Ubicación:** `classes/local/evidence/file_store.php:206` a `:211`.

**Reglas/PA:** S3-5, RN-010, RN-018, RN-019; PA-X-003B y PA-X-009A.

Si el archivo ya está en estado cited, cite hace continue antes de intact(). Un archivo citado cuyos bytes hayan desaparecido o cambiado puede incorporarse a una actuación formal nueva sin provocar el rechazo todo o nada.

**Secuencia:** citar F correctamente; alterar sus bytes o retirar su stored_file; crear un acto nuevo y llamar cite con F. La llamada termina correctamente y permite confirmar el acto, aunque la descarga posterior lo rechace. La protección en pluginfile evita servir los bytes, pero no evita registrar un éxito formal basado en evidencia inválida.

**Recomendación:** verificar existencia e integridad de todos los archivos antes del caso de re-citación. Conservar inmutable su primera cita; únicamente omitir la actualización de la fila después de validar los bytes.

**Prueba necesaria:** extender `tests/local/evidence/file_store_test.php:182` con un archivo ya citado y posteriormente alterado y con otro ausente. El acto nuevo y cualquier cambio del lote deben revertirse.

### 6. Mayor — Reintentar una corrección confirmada crea otro acto y otro archivo idénticos

**Ubicación:** `classes/local/evidence/file_store.php:269` a `:303` y `:419` a `:420`.

**Reglas/PA:** RN-023, S3-4/S3-5; PA-X-002B, PA-X-003A/B y PA-X-009A.

correct solo compara el contenido recibido contra el archivo original. Este permanece intacto, así que repetir la misma corrección contra su id vuelve a superar la comparación y registra un nuevo acto correct. La deduplicación de store solo se aplica cuando actid es null; las correcciones llevan actid y siempre insertan.

**Secuencia:** corregir F con contenido C y confirmar; perder la respuesta; recargar la revisión del proyecto y reintentar la misma corrección F→C. Se agregan otra corrección y otro archivo con iguales antecedente, nombre y SHA-256. La revisión esperada rechaza un doble clic con token antiguo, pero no este reintento con revisión actual.

**Recomendación:** definir una identidad idempotente de la corrección (token estable de operación o antecedente más contenido y metadatos pertinentes), resolverla bajo el lock del proyecto antes de crear el acto y devolver/rechazar como unchanged el resultado ya confirmado. Una corrección realmente distinta debe seguir dejando un acto nuevo.

**Prueba necesaria:** dos correcciones iguales contra el mismo antecedente, incluida la repetición tras recargar revisión, dejan un solo acto y archivo; probar también corrección distinta y concurrencia. `tests/local/evidence/file_store_test.php:292` solo ejecuta una corrección.

### 7. Mayor — La alerta de archivo alterado escribe fuera del guard y su deduplicación tiene carrera

**Ubicación:** `classes/local/evidence/file_access.php:69` a `:84`; `db/install.xml:151`.

**Reglas/PA:** S2-6, S3-6, RN-007, RN-023; PA-X-002B y PA-X-009A.

La descarga realiza un record_exists seguido de act_log::record sin lock, transacción ni barrera única para ese evento. Es una escritura de proyecto fuera de project_guard, aunque se ha comprobado autoridad de consulta.

**Secuencia:** dos descargas autorizadas del mismo archivo alterado leen known=false antes de que ninguna inserte. Ambas registran file_altered. El índice por objeto y acción es no único. Un archivo desaparecido retorna antes de esta rama y tampoco deja alerta, aunque esto último requiere definir si se considera alteración.

**Recomendación:** introducir una operación interna para la alerta que serialice la comprobación e inserción por proyecto/archivo y confirme antes de soltar el lock. No convertir consult en una actuación académica ni exigir al usuario una revisión de edición para descargar: documentar la excepción de servicio al guard y conservar la autoridad usada en el acto. Evitar un índice único global que impida repetir legítimamente otras acciones.

**Prueba necesaria:** dos solicitudes/conexiones detenidas después de detectar el daño deben dejar exactamente un acto; sin autoridad deben dejar cero. `tests/local/evidence/file_access_test.php:140` verifica únicamente solicitudes sucesivas.

## Comprobación 1 — Acceso y denegaciones

La matriz contiene los 23 actos previstos. view usa doanything=false; las capacidades administrativas enable/configure no se convierten por sí mismas en autoridad académica (S2-2). La asignación impide autoasignarse, exige habilitación y competencia para la combinación experto/supervisor y conserva las asignaciones terminadas. La ejecución vuelve a comprobar incompatibilidades y bloquea al DI histórico para actos validadores.

No se identificó una fuga de existencia por el mensaje de denegación en las rutas revisadas: proyecto inexistente y ajeno producen access_denied; pluginfile resuelve los rechazos como no encontrado. El guard comprueba can antes de intentar el lock y vuelve a autorizar dentro de su transacción.

La página index es todavía una portada sin expediente ni acciones: usa require_login y capacidad de entrada. No se atribuye cobertura de formularios/sesskey, curso semilla o servicios futuros a esta revisión de base. No se encontraron accesos directos a tablas de Syllabus en el código de producción examinado; la comprobación oficial de ese contrato también está en verde.

## Comprobación 2 — Guard, asignaciones y ámbitos

project_guard rechaza transacciones externas, usa project_<id>, compara la revisión después de autorizar, incrementa revision y conserva el lock hasta allow_commit/rollback. Las escrituras de asignar, reasignar y terminar pasan por él. La creación de ámbitos tiene índice único de idnumber y convierte el choque de inserción en duplicate.

Las excepciones detectadas son habilitaciones (hallazgos 2 y 3), la garantía incompleta de los servicios de evidencia (4), privacidad (1) y la alerta de descarga (7). No se considera que una transacción aislada sustituya el lock del proyecto.

## Comprobación 3 — Actos, versiones y archivos

act_log solo inserta y calcula SHA-256 sobre sus campos declarados, normalizando enteros al releer; canonical_json ordena claves recursivamente, conserva listas y distingue [] de {}. No se encontraron actualizaciones/borrados de actos en los flujos ordinarios revisados.

snapshot guarda JSON, acto, versión y archivo citado en la misma transacción del llamador; la vigencia se calcula por última versión, y require_current rechaza una versión sustituida. El índice de objeto/versión protege la numeración. La pertenencia inicial del objeto se delega a servicios futuros por S3-3; no se registra como defecto nuevo.

Los archivos citados no tienen una operación ordinaria de borrado/sobrescritura; corregir crea otro archivo y conserva el anterior. El retiro exige autor y conserva bytes. Las descargas pasan por consult, restringen los borradores al autor y fuerzan descarga. Los límites y listas por finalidad están implementados, con rechazo de extensiones no admitidas y comprobación de tamaño/huella declarados. Esta lectura no certifica inspección real del contenido de todos los formatos ni el contenido de paquetes ZIP: el filtro actual se basa en extensión. Los problemas que impiden cerrar integridad son los hallazgos 1 y 4–7.

## Comprobación 4 — Privacidad

El proveedor conserva actos, habilitaciones, asignaciones, versiones y archivos citados; no introduce una depuración por antigüedad ni cambia autores históricos. El borrado incluye draft y withdrawn nunca citados. La conservación es coherente con DT-6 en ejecución secuencial, pero falla bajo la carrera del hallazgo 1.

DT-6 sigue marcado como pendiente de criterio jurídico en las decisiones; este informe revisa su cumplimiento técnico y no resuelve esa decisión institucional.

## Comprobación 5 — Cobertura A/B y concurrencia

Se encontraron casos citados para **las seis parejas solicitadas**. La presencia del ID no equivale a cobertura integral de sus interfaces futuras.

| PA | Caso A localizado | Caso B localizado | Límite relevante |
| --- | --- | --- | --- |
| PA-X-001A/B | access_matrix_test::test_matrix y test_stage_bound_actions | access_denial_test::test_denial_does_not_reveal_existence, test_capabilities_do_not_grant_authority; file_access_test::test_only_authority_downloads y test_forged_urls_are_not_found | Negativas presentes; todavía no cubre sesiones reales de curso/servicios futuros. |
| PA-X-002A/B | snapshot_test::test_conformity_on_superseded_version_is_rejected | snapshot_test::test_double_click_and_retry_do_not_duplicate; assignment_service_test::test_busy_lock_is_not_revealed y test_guard_rejects_outer_transaction | Token y lock ocupado cubiertos; faltan intercalaciones de los hallazgos 2, 3, 6 y 7. |
| PA-X-003A/B | file_store_test::test_retry_completes_only_missing; snapshot_test::test_interrupted_presentation_leaves_nothing | file_store_test::test_incomplete_is_never_complete y test_types_limits_and_guard | Falta re-citar un citado alterado y transacción ordinaria con grant. |
| PA-X-009A/B | file_store_test::test_withdraw_draft_and_correct_cited; file_access_test::test_altered_file_is_refused_and_recorded | file_store_test::test_no_purge_and_authorship_is_kept; provider_test::test_delete_removes_only_uncited_drafts | Falta borrado contra cita concurrente y corrección repetida. |
| PA-X-010A/B | package_integrity_test::test_no_fictitious_values_in_production | package_integrity_test::test_prototype_names_are_not_permissions | Verifica ausencia de datos ficticios/permisos por nombre en la base; no certifica el checklist EV futuro. |
| PA-C01-004A/B | assignment_service_test::test_leader_competent_combined_replaces_expert; access_matrix_test::test_combined_expert_supervisor | assignment_service_test::test_incompatible_assignments_are_rejected y test_former_designer_cannot_validate; access_denial_test::test_incompatible_state_is_rejected_at_execution | Negativas en asignación y ejecución presentes; la validación formal completa se implementará después. |

Las pruebas concurrentes adicionales recomendadas deben controlar el orden con barreras y conexiones independientes, sin depender de pausas temporales.

## Preguntas para Alejandro

1. Para cerrar S3, ¿se adopta un guard interno compartido con las escrituras académicas para privacidad y alertas de servicio, manteniendo sus motivos y autoridad propios? Propuesta: compartir lock por proyecto y relectura bajo lock, sin exigir asignación académica a una eliminación autorizada por Privacy API.
2. ¿Se aprueba fijar la identidad de una corrección con un token estable de operación? Propuesta alternativa: deduplicar por antecedente, bytes y metadatos normalizados; decidir qué debe distinguir dos correcciones intencionalmente diferentes.
3. ¿Un archivo citado ausente debe dejar el mismo acto file_altered que un archivo con huella distinta? Actualmente ambos se rechazan al descargar, pero solo el segundo deja alerta.
4. Antes de activar borrado institucional, ¿quién aporta y registra el criterio jurídico pendiente de DT-6? La propuesta técnica sigue conservando toda evidencia formal y no se modifica docs/decisiones.md en este PR.

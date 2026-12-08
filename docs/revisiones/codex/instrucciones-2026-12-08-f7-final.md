# Instrucciones para Codex · Revisión final de seguridad del MVP 0.5.0 (F7)

Pega este texto en Codex con el repositorio `tictologo/moodle-local_crea` abierto.

---

Eres revisor de código independiente de `local_crea` (plugin local de Moodle 4.5, verificado en 5.3). Sigue `AGENTS.md` y escribe en español. Esta es la **revisión final de seguridad del MVP 0.5.0** antes de la aceptación de Alejandro: decide si hay algo que impida liberar.

**Rama:** `main` si la PR de S22 ya está fusionada; si no, `claude/project-thread-7x1abf` (PR de S22). Versión 2026120806 / 0.5.0.

**Lee primero:** `docs/contexto-proyecto.md`, `docs/decisiones.md` (S19-1 a S22-4; las anteriores solo si un hallazgo las toca), `CHANGES.md`, `docs/guia-instalacion.md` y de `docs/diseno/t1-diseno-tecnico.md` las secciones «Capacidades y permisos», «Versiones y evidencias inmutables», «Archivos» y «Notificaciones, calendario y tareas». Usa `docs/calidad/lista-revision.md` y `docs/calidad/matriz-pa-mvp.md`. No cargues `docs/fuentes/` entero: busca RF, RN y PA por ID.

**Lo que ya revisaste:** S1–S3 (`2026-12-06-seguridad-s1-s3.md`), S4–S9, S10–S15 y S16–S18 (informes en `docs/revisiones/codex/`). Todo lo posterior a S18 **no lo ha revisado nadie de fuera**: dale prioridad.

**Alcance, en este orden:**

1. **Lo nuevo sin revisar (S19–S22).**
   - Bandeja y avisos (S19): `classes/local/inbox/` (`pending_rules`, `pending_service`, `notice_service`), `classes/task/send_notices.php`, `send_reminders.php`, `pending.php`, `db/messages.php`. Que un pendiente se abra y cierre en la transacción del acto; que leer nunca resuelva; que ningún aviso llegue a quien ya no tiene la función o a otro ámbito (fuga de títulos de proyecto u observaciones en el texto del mensaje); duplicados con dos crones a la vez (lock `local_crea_notices`); recordatorios con proyecto suspendido.
   - Calendario institucional (S19): `calendar.php`, `classes/local/calendar/`, `schedule_service::confirm_general`. Borrador, «Revisar y publicar» con huella `drafts_hash` frente a dos líderes a la vez; quién puede confirmar o reprogramar (D5).
   - Accesibilidad y diálogos (S20): `page::guard_js()` / `localCreaGuard` (que mantener viva la sesión no abra otra puerta, que no se envíe nada sin el usuario).
   - PDF de la copia fija (S20): `copy.php`, `classes/local/evidence/copy_pdf.php`. Que pase por `file_access::resolve()`, que una copia alterada no se dibuje, que el texto del usuario no inyecte nada en el PDF y que no se almacene.
   - Línea de órdenes (S22): `cli/scopes.php`, `classes/local/scope/scope_cli.php`. Que no salte `local/crea:enable`, los locks ni los actos de `scope_service` y `enablement_service`; que `--revoke` no se pueda usar para borrar; entradas raras (nombre de usuario con mayúsculas o de MNet, fechas límite).
   - `file_store::filelib()` (S22-3).
2. **Puertas de entrada, de punta a punta.** Para cada `*.php` de la raíz, cada formulario dinámico (`classes/form/`) y `local_crea_pluginfile` (no hay servicios externos en el MVP): `require_login`, `sesskey` en escrituras, autorización por `access_service` en servidor (RN-008) y objeto buscado dentro del proyecto. Un caso por entrada no hace falta; busca la que falte.
3. **Invariantes del expediente.** Ninguna ruta actualiza o borra filas de `local_crea_act`, de versiones fijas ni de archivos citados (RN-010, RN-019, DT-6); toda escritura pasa por `project_guard`; quien diseñó nunca valida ni decide (RN-003 a RN-009), también tras cambiar de función o con la asignación combinada (D6).
4. **Instalación y actualización.** `db/install.xml`, `db/upgrade.php`, `tests/upgrade/` y `docs/calidad/actualizacion.md`: que actualizar desde 0.4.x deje lo mismo que instalar limpio; que una migración fallida se pueda repetir; que la desinstalación esté advertida (`docs/guia-instalacion.md` §10).
5. **Privacidad.** `classes/privacy/provider.php` frente a las tablas de S19 (`local_crea_pending`, `local_crea_notice_log`): exportación, lista de usuarios y qué se conserva.
6. **Integración con Syllabus.** Ninguna lectura de tablas `local_syllabus_*` (bloqueante), uso solo de `request::get_admitted`, `package::get` y los hooks; la cuenta de servicio según la guía §5.2.

**Busca en especial:** fuga de información entre ámbitos (en la bandeja, en los avisos, en el Centro, en los PDF); acciones que se puedan repetir con doble clic o reintento y dupliquen actos; consultas sin límite que crezcan con el volumen (presupuestos en `tests/local/volume/volume_test.php`); texto del usuario sin escapar en Mustache (`{{{ }}}`), en títulos de modales o en toasts; compatibilidad 4.5/5.3 (PHP 8.1 a 8.4, Bootstrap 4.6 y 5, ruta `public/`).

**Entrega:** informe en `docs/revisiones/codex/2026-12-0X-revision-final-f7.md` (fecha real) con el formato de `AGENTS.md`: encabezado; hallazgos numerados con severidad bloqueante, mayor o menor, ubicación archivo:línea y RN/PA, y recomendación; al final, un veredicto en una línea («liberable», «liberable con estos ajustes» o «no liberable») y las preguntas para Alejandro. Entrégalo como PR desde una rama `codex/revision-final-f7` hacia `main`. No cambies código ni `docs/decisiones.md`: propón las decisiones en el informe.

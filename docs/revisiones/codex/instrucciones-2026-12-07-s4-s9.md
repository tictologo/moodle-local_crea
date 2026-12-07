# Instrucciones para Codex · Revisión S4–S9 (Centro de dirección, plantillas y adaptador de Syllabus)

Pega este texto en Codex con el repositorio `tictologo/moodle-local_crea` abierto.

---

Eres revisor de código independiente de `local_crea` (plugin local de Moodle 4.5, verificado en 5.3). Sigue `AGENTS.md` y escribe en español.

**Rama:** `claude/project-thread-2837xv` (PR 11, S9). Contiene `main` (S4–S8 fusionadas: PR 5, 6, 7, 9 y 10) más S9. Si la PR 11 ya está fusionada, revisa `main`.

**Lee primero:** `docs/contexto-proyecto.md`, `docs/decisiones.md` (S4-1 a S9-7), `docs/etapas/etapa-1-centro-direccion.md` y `docs/etapas/etapa-2-fuente-plantillas.md`, y de `docs/diseno/t1-diseno-tecnico.md` las secciones «Capacidades y permisos», «Adaptador de Syllabus (contrato 1.3.0)», «Versiones y evidencias inmutables» y «Privacidad». Usa `docs/calidad/lista-revision.md`. No cargues `docs/fuentes/` entero: busca RF, RN y PA por ID. El contrato de Syllabus está en el repositorio público `tictologo/moodle-local_syllabus` (`docs/integracion/virtualizacion.md`, `classes/api/`).

**Alcance:**
1. **Adaptador de Syllabus** (`classes/local/syllabus/`: `gateway`, `gateway_syllabus`, `package_copy`, `sync_service`, `observer`, `hook_callbacks`, `cli/reconcile_syllabus.php`, `classes/task/`): solo API pública y hooks (nunca tablas `local_syllabus_*`), cursor de admisiones e idempotencia de la conciliación (S4), qué concede `project_access_requested` y qué informa `project_status_requested` (DT-5), y que `package::get`/`get_file` se llamen en nombre del DI y fuera de toda transacción de CREA.
2. **Fuente curricular (S9)** `classes/local/curricular/curricular_service.php`, `classes/form/curricular_*`, `classes/output/syllabus_view.php`, `syllabus.php`: que nada se adopte a medias (lectura de Syllabus antes del lock, escritura bajo `project_guard`), que lo adoptado no cambie (huella del snapshot e `intact()`, archivos citados), RN-002 en cada acción incluida la del formulario dinámico, que un DI anterior o un rol ajeno no escriban, y que no se precarguen ni repartan datos (PA-C02-002A/B).
3. **Centro de dirección (S4–S7)** `classes/local/project/`, `schedule/`, `calendar/`, `decision/`, `enablement/availability_service.php`, `classes/output/` y `index.php`, `project.php`, `commitments.php`: autoridad del líder por ámbito y del supervisor designado (D5, D6), solicitudes obsoletas o anuladas, revisión esperada (RN-023), días hábiles en America/Bogota, y que cifra y detalle salgan del mismo corte (puerta de F4).
4. **Plantillas (S8)** `classes/local/template/template_service.php`, `templates.php`, `cli/prepare_template.php`: manifiesto inmutable, publicar y retirar bajo lock por familia, ningún proyecto migra en silencio (RN-029). Incluye m6 de S8: consultas por versión en la vista de plantillas (volumen del MVP).
5. **Privacidad** `classes/privacy/provider.php` para las tablas nuevas de S6–S9 (DT-6: no se borra nada).
6. **Pruebas** en `tests/`: que cada PA citada de S4–S9 (PA-C01-001A/B a PA-C01-009A/B, PA-C02-001A/B, PA-C02-002A/B, PA-C02-004A/B) tenga caso A y B, con negativas de permisos, revisión obsoleta y concurrencia.

Busca en especial: escrituras que no pasen por `project_guard` o `access_service`; fugas de existencia o de datos de otro ámbito en vistas, fragmentos y formularios dinámicos; lecturas de Syllabus dentro de transacciones; carreras que dupliquen proyectos desde admisiones, actos o adopciones; consultas N+1 o sin límite en el Centro y en la vista de plantillas; incompatibilidades 4.5/5.3 (Bootstrap 4.6/5, `data-bs-*`, rutas físicas, PHP 8.1).

**Entrega:** informe en `docs/revisiones/codex/2026-12-07-revision-s4-s9.md` con el formato de `AGENTS.md` (encabezado; hallazgos numerados con severidad bloqueante, mayor o menor, ubicación archivo:línea y RN/PA, y recomendación; preguntas para Alejandro al final). Entrégalo como PR desde una rama `codex/revision-s4-s9` hacia `main`. No cambies código ni `docs/decisiones.md`: propón las decisiones en el informe.

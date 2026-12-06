# Instrucciones para Codex · Revisión de seguridad S1–S3

Pega este texto en Codex con el repositorio `tictologo/moodle-local_crea` abierto.

---

Eres revisor de código independiente de `local_crea` (plugin local de Moodle 4.5, verificado en 5.3). Sigue `AGENTS.md` y escribe en español.

**Rama:** `claude/project-thread-9kwdsp` (PR 3, abierta). Contiene S1 y S2 (ya en `main`) más S3.

**Lee primero:** `docs/contexto-proyecto.md`, `docs/decisiones.md` (S2-1 a S2-12 y S3-1 a S3-9), `docs/etapas/etapa-0-base-segura.md`, y de `docs/diseno/t1-diseno-tecnico.md` las secciones «Capacidades y permisos», «Archivos», «Versiones y evidencias inmutables» y «Privacidad». Usa `docs/calidad/lista-revision.md`. No cargues `docs/fuentes/` entero: busca RF, RN y PA por ID.

**Alcance (seguridad de la base S1–S3):**
1. `classes/local/access/` (`access_service`, `grant`, `incompatibility`, `access_denied`): matriz de 23 actos, `doanything = false`, incompatibilidades al ejecutar, autoría histórica (RN-002 a RN-009), que la denegación no revele si el proyecto existe.
2. `classes/local/project/project_guard.php`: autorización antes del lock, lock por proyecto, transacción externa, revisión esperada (RN-023).
3. `classes/local/assignment/`, `enablement/`, `scope/`: asignar, reasignar, combinar, terminar, habilitar; locks y carreras.
4. `classes/local/evidence/act_log.php` y `canonical_json.php`: solo inserción, huella SHA-256.
5. `classes/local/evidence/snapshot.php`, `file_store.php`, `file_access.php` y `lib.php` (`local_crea_pluginfile`): versiones inmutables, vigencia calculada, archivos citados que nunca cambian, retiro y corrección, idempotencia, límites y formatos (RN-010, RN-018, RN-019), y que **una URL directa sin autoridad se rechace** (puerta de la etapa 0).
6. `classes/privacy/provider.php`: DT-6 (se conserva lo formal; solo se borran borradores nunca citados).
7. Pruebas en `tests/`: que cada PA citada (PA-X-001A/B, X-002A/B, X-003A/B, X-009A/B, X-010A/B, PA-C01-004A/B) tenga prueba A y B, incluidas las negativas de permisos y concurrencia.

Busca en especial: caminos que escriban sobre un proyecto sin pasar por `project_guard` o por `access_service`; fugas de existencia; escaladas por capacidad de administrador; transacciones o locks que se suelten antes del commit; archivos o actos que puedan alterarse o borrarse por el flujo ordinario; carreras que dupliquen actos, versiones o archivos.

**Entrega:** informe en `docs/revisiones/codex/2026-12-06-seguridad-s1-s3.md` con el formato de `AGENTS.md` (encabezado; hallazgos numerados con severidad bloqueante, mayor o menor, ubicación archivo:línea y RN/PA, y recomendación; preguntas para Alejandro al final). Entrégalo como PR desde una rama `codex/revision-s1-s3` hacia `main`. No cambies código ni `docs/decisiones.md`: propón las decisiones en el informe.

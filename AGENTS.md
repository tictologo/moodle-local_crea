# AGENTS.md · Instrucciones para agentes externos (Codex, Antigravity y otros)

Este repositorio es el plugin **CREA - Gestión de la virtualización** (`local_crea`) para Moodle 4.5+, integrado con Syllabus (`local_syllabus`). Lo coordina Claude Code; tú participas como **revisor independiente o probador** en tareas que Alejandro te asigne. Escribe en español.

## Lee primero (en este orden, solo lo necesario)
1. `docs/contexto-proyecto.md`: memoria compartida (estado, reglas, decisiones resumidas).
2. `docs/decisiones.md`: decisiones vigentes; prevalecen sobre todo lo demás.
3. La ficha de la etapa de tu tarea en `docs/etapas/` y, si revisas código, la sección que aplica de `docs/diseno/t1-diseno-tecnico.md`.
4. `docs/calidad/lista-revision.md` si revisas código; el guion de prueba del bloque si pruebas interfaces.

No cargues la especificación completa (`docs/fuentes/`): busca los RF, HU y PA por ID.

## Reglas que no se negocian
- **Etapa actual: desarrollo del MVP.** Prototipos P1–P6 y diseño técnico T1 aprobados (`docs/prototipos/`, `docs/diseno/t1-diseno-tecnico.md`). Revisa contra ellos; no propongas rediseños sin registrarlos como pregunta para Alejandro.
- **Compatibilidad:** Moodle 4.5 base, verificado en 5.3. Solo APIs públicas de Moodle, sintaxis PHP 8.1 compatible hasta 8.4, interfaz compatible con Bootstrap 4.6 y 5 mediante módulos JS de Moodle, Hooks API, sin modificar core.
- **Batería oficial en verde:** todo código pasa moodle-plugin-ci completo en la matriz 4.5 + 5.3 con PostgreSQL y MariaDB. Ver `docs/calidad/bateria-pruebas.md`.
- **Integración con Syllabus:** solo por su API pública y sus hooks. Una lectura directa de tablas `local_syllabus_*` es un hallazgo bloqueante.
- **No inventes datos oficiales.** Los datos de prueba son ficticios y se marcan como tales.

## Qué puedes y qué no puedes tocar

| Puedes | No puedes |
| --- | --- |
| Crear tu informe en `docs/revisiones/<herramienta>/AAAA-MM-DD-<tema>.md` | Editar `CLAUDE.md`, `.claude/` ni la memoria de Claude |
| Proponer cambios por PR en una rama `codex/...` o `antigravity/...` | Cambiar `docs/decisiones.md` directamente: propón la decisión en tu informe |
| Código repetitivo cuando se te pida explícitamente (strings, `db/access.php`, privacy) | Mezclar varias tareas en una PR |

## Tareas típicas

**Codex** (cada 2 o 3 sesiones, más revisión aislada en lo que toca permisos o estructura)
- Seguridad Moodle: `require_login`, `sesskey`, paso por la política de acceso en cada entrada (páginas, servicios web, `pluginfile`, tareas).
- Integridad: actos solo de inserción, instantáneas inmutables con hash, token de concurrencia, idempotencia.
- Calidad de las pruebas: cada PA citada tiene su prueba A y B, incluidas las negativas. La CI ya cubre el estilo.

**Antigravity** (al cerrar cada bloque funcional)
- Recorridos por función en el Moodle local desde las PA, frente al prototipo aprobado de cada interfaz (`docs/prototipos/README.md`).
- Estados vacío, incompleto, no autorizado, bloqueo y error; accesibilidad básica; pantallas estrechas. Evidencia con capturas en tu informe.

## Formato de informe
Encabezado con fecha, herramienta, tarea y archivos o pantallas revisados; luego hallazgos numerados con severidad (bloqueante, mayor, menor), ubicación (archivo:línea, RF/RN/PA o pantalla) y recomendación; al final, preguntas para Alejandro.

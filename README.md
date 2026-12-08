# CREA · Gestión de la virtualización (`local_crea`)

Plugin local de Moodle que, integrado con el plugin [Syllabus](https://github.com/tictologo/moodle-local_syllabus), gestiona de forma integral la virtualización de cursos: alineación curricular, diseño instruccional, rutas de aprendizaje, producción de recursos educativos y validación pedagógica y disciplinar, hasta «Recibido conforme por Experiencia Virtual».

- Moodle 4.5 como base, compatible con Moodle 5.3.
- Licencia GNU GPL v3 o posterior.

**Estado:** 0.5.0, MVP en aceptación (madurez *beta*). Cubre de la demanda hasta «Diseño validado»; recursos y producción, construcción en Moodle y recepción por Experiencia Virtual llegan después (`docs/hoja-de-ruta.md`). Cambios en `CHANGES.md`.

## Instalación

Requiere Moodle 4.5 (verificado también en 5.3) y `local_syllabus` 1.0.5 o posterior (recomendada 1.1.0). Copiar el plugin en `local/crea` (`public/local/crea` en Moodle 5.1 o posterior) y completar la actualización desde *Administración del sitio → Notificaciones*. Después, el administrador crea los ámbitos y habilita a las personas con `cli/scopes.php`. La página de entrada es `/local/crea/index.php`.

Guía completa: `docs/guia-instalacion.md`. Demostración con datos ficticios: `docs/demostracion.md`.

## Documentación

- `docs/guia-instalacion.md`: requisitos, instalación, actualización y puesta en marcha.
- `docs/demostracion.md`: guion de demostración con datos ficticios.
- `docs/hoja-de-ruta.md`: sesiones, estado y bitácora.
- `docs/decisiones.md`: decisiones vigentes (prevalecen sobre todo lo demás).
- `docs/diseno/t1-diseno-tecnico.md`: diseño técnico aprobado.
- `docs/prototipos/`: prototipos de interfaz aprobados.
- `docs/fuentes/`: especificación CREA 1.0 (copia fija).
- `CLAUDE.md` y `AGENTS.md`: reglas para los agentes de desarrollo y revisión.

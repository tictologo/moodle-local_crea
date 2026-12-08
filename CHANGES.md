# Cambios de CREA · Gestión de la virtualización (`local_crea`)

## 0.5.0 (2026120806) · MVP · 15 dic 2026

Primera versión instalable para la aceptación del MVP (madurez *beta*). Llega hasta «Diseño validado»: recursos y producción (C04), semilla y construcción en Moodle (C05) y validación final y recepción por Experiencia Virtual (C06) llegan en las fases F8 a F10 (`docs/hoja-de-ruta.md`, «Después del MVP»).

Requiere Moodle 4.5 (verificado también en Moodle 5.3) y `local_syllabus` 1.0.5 o posterior con el contrato 1.3.0 (la CI prueba con 1.1.0, recomendada). La guía de instalación está en `docs/guia-instalacion.md` del repositorio.

### Qué incluye

- **Base segura (etapa 0).** Ámbitos, habilitaciones por función y asignaciones con incompatibilidades y autoría histórica (RN-003 a RN-009); una política de acceso central para cada página, formulario, descarga y tarea; registro de actos que nunca se edita; versiones fijas en JSON canónico con huella SHA-256; archivos con huella, citación y descarga solo por la política; privacidad (exporta y conserva lo formal, DT-6).
- **Administración por línea de órdenes.** `cli/scopes.php` crea ámbitos y habilita o revoca personas por función (D6); `cli/prepare_template.php` registra versiones de plantilla preparadas por desarrollo; `cli/reconcile_syllabus.php` concilia los ítems admitidos en Syllabus.
- **Centro de dirección (etapa 1).** Proyectos con indicadores, «Requiere decisión», Compromisos, Asignaciones y disponibilidad declarada; registrar iniciativa, programar con mínimos, priorizar, asignar y designar; suspender, cancelar, reanudar y reabrir con decisión del supervisor designado; iniciar el desarrollo con sus seis condiciones.
- **Fuente curricular y plantillas (etapa 2).** Ítems admitidos de Syllabus como iniciativas del ámbito que atiende su unidad; adopción del paquete de Syllabus o del registro manual con PDF aprobado, por versión y sin sobrescribir; «El paquete no corresponde»; versiones de plantilla publicadas o retiradas por el líder, adoptadas por versión y sin migración silenciosa (RN-029).
- **Diseño instruccional (etapa 3).** Ficha del proyecto con seis pestañas; diseño modular Explora, Comparte y Demuestra; matriz evaluativa 80/20 con «Contribuciones»; presentación de cinco páginas, guía de tutorización y recursos generales; presentar por versión; conformidades del experto y del supervisor designado con aprobación por regla; observaciones con bloqueo local, devoluciones y clases de cambio; cambio de estructura con identidades estables.
- **Pendientes, avisos y calendario (C07).** Bandeja por persona, avisos por la mensajería de Moodle sin duplicados, recordatorios y escalamiento en días hábiles de America/Bogota, calendario institucional con borrador y publicación.
- **Calidad (F7).** 68 de 68 pruebas de aceptación del MVP con prueba automática (`docs/calidad/matriz-pa-mvp.md`); accesibilidad WCAG 2.2 A/AA en las pantallas del MVP y a 375 px; aviso antes de descartar texto en diálogos; PDF de la copia fija al descargar; presupuestos de consultas por proyecto; instalación limpia, actualización con expedientes y recuperación de una migración fallida probadas en Moodle 4.5 y 5.3 con PostgreSQL y MariaDB.

### Cambios de esta versión respecto de 0.4.19

- `cli/scopes.php`: el administrador crea ámbitos y habilita personas sin tocar código (S22-2).
- Los servicios de archivos cargan la File API por sí mismos, así funcionan también desde la línea de órdenes (S22-3).
- Cerrar con la X o con Esc la pregunta «¿Descartar lo escrito?» ya no deja el diálogo sin poder cerrarse (S22-6).
- Revisión final de Codex (S22-7, S22-8): avisos, recordatorios y bandeja solo para quien todavía puede consultar el proyecto; el impacto del calendario no nombra proyectos de otros ámbitos; el borrador del calendario no puede deshacer una publicación; la actualización recuperada tras un fallo deja el esquema completo; el PDF de copia fija exige instantánea íntegra; el calendario y los recordatorios leen la autoridad por lotes.
- Pasada final de Antigravity (S22-10): descargar un PDF sin autoridad o inexistente responde «no encontrado»; el Centro nombra el ámbito único; un módulo devuelto y un componente transversal aprobado muestran su estado donde se espera.
- Madurez *beta* y versión 0.5.0 (S22-1). Sin cambio de esquema: actualizar desde 0.4.x no migra datos.

### Limitaciones conocidas

- No hay página de administración de ámbitos ni de habilitaciones: se hace con `cli/scopes.php` (S22-2).
- Al actualizar desde una versión anterior a 0.4.17 la bandeja de pendientes empieza vacía (S21-5 b).
- La familia de plantillas incluida en las pruebas es ficticia (D7); la institución registra la suya con `cli/prepare_template.php`.
- Los proyectos VIR-xxx de los scripts de demostración son ficticios y no deben cargarse en un sitio real.

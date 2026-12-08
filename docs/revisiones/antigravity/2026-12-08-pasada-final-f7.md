# Pasada final de interfaz · MVP 0.5.0 (F7)

- **Fecha:** 2026-12-08
- **Herramienta:** Antigravity (probador de interfaces independiente)
- **Tarea:** Pasada final de interfaz del MVP `0.5.0` (`local_crea` versión `2026120806`, rama `main` en `2198568`) siguiendo `docs/guia-instalacion.md` y `docs/demostracion.md`, frente a los prototipos aprobados P1–P6.
- **Entorno probado:** Moodle `4.5.12+` (Build `20260616`) con `mysqli` (MariaDB) en Laragon (`https://localhost/moodle`), paquete de idioma `es` configurado como idioma del sitio, `local_syllabus` instalado, instalación limpia de `local_crea` `0.5.0` y los siete scripts ficticios sembrados en orden más ámbito `FICT-CLI` creado con `cli/scopes.php`. Tema activo: `bambuco` (no se ejecutó la repetición en Moodle `5.3` por no haber instancia `5.3` levantada localmente).
- **Pantallas y prototipos revisados:**
  - Prototipos: `docs/prototipos/p1-centro-direccion/` a `p6-validaciones-estructura/index.html`.
  - Plugin: `/local/crea/index.php`, `/local/crea/templates.php`, `/local/crea/syllabus.php`, `/local/crea/project.php`, `/local/crea/pending.php`, `/local/crea/calendar.php`, `/local/crea/copy.php`, `cli/scopes.php`, y todos los modales de gestión, diseño modular, diseño transversal, validaciones, observaciones y cambio de estructura.

---

## Resumen de cobertura

| Bloque / Función | Resultado | Observaciones clave |
| --- | --- | --- |
| Instalación limpia, `cli/scopes.php` y `s7`–`s15` | Con hallazgos | Instalación limpia `0.5.0` y `cli/scopes.php` (`--help`, `--list`, `--create`, `--enable`) funcionan; `fict_carlos` ve `FICT-CLI` al instante sin mostrar el nombre del ámbito en la cabecera de un único ámbito. `datos-ficticios-s11.php` falla si `v1` fue retirada previamente. |
| Guion Sec. 2–3 (`fict_marta`, `fict_sara`, `fict_rosa`) | Aprobado | Correcciones de S7 y S10 verificadas en vivo (filtros en Compromisos, sin `[[tpl_act_adopt_template]]`, confirmación al descartar texto con `Cancelar`, `X` y `Esc`). |
| Guion Sec. 4–5 (`fict11_laura`, `fict11_carlos`, `fict11_andres`) | Aprobado (diferencias menores) | Diseño modular, matriz 80/20, dedicación, presentación v1 con huella, observación bloqueante `OBS-024-001`, atención, verificación, aprobación por regla `RF-C03-007` y descarga PDF de copia fija (`155.321` bytes) funcionan correctamente. |
| Guion Sec. 6, Estructura y flujos adicionales | Con hallazgos menores | Calendario publicado (`fict_marta`) y solo lectura (`fict11_laura`); cambio de estructura `EST-024-01` conservando UUID `MOD-F2132045`; conformidad transversal en `Sistema evaluativo`; `carry` disciplinar tras cambio de `Tutorización` (S17-3) y «Devolver con observaciones» (`OBS-024-002`). Avisos en `local_crea_notice_log` quedaron en cola ad hoc (ventana de agrupación) y no se reflejaron aún en la campana. |
| «Lo que no debe pasar» y pantalla estrecha (`375 px`) | Con hallazgo mayor | `project.php?id=10` deniega sin revelar existencia; concurrencia en 2 pestañas bloquea con `El proyecto cambió...`. **`copy.php?id=4` sin autoridad lanza Fatal Error PHP (`Call to undefined function send_file_not_found()`).** A `375 px` todas las vistas (Centro, Ficha, Matriz 80/20, Validaciones, Pendientes) ajustan sin scroll horizontal en `body`/`main`. |

---

## Hallazgos

### 1. Error fatal PHP en `copy.php` cuando el usuario no tiene autoridad o la copia no existe
- **Severidad:** Mayor (bloquea la liberación limpia hasta corregirlo)
- **Ubicación:** `copy.php:37-40` (`send_file_not_found()`)
- **Pantalla / Función / PA:** `/local/crea/copy.php?id=4` · DI de otro ámbito (`fict_pablo`) · RN-008, DT-2, PA-X-009
- **Descripción:** Al abrir la URL directa de descarga de una copia fija PDF (`copy.php?id=4`) con una cuenta de otro ámbito sin acceso (`fict_pablo`), `copy_pdf::resolve()` devuelve `null` correctamente, pero la línea `copy.php:39` llama a `send_file_not_found()` sin haber incluido `$CFG->libdir . '/filelib.php'`. PHP responde HTTP 404 con un error fatal (`Call to undefined function send_file_not_found()`) y traza de depuración en lugar de una página 404 limpia de Moodle.
- **Evidencia:** ![Error fatal PHP en copy.php sin autoridad](capturas-f7/plugin-copy-php-fatal-error.png)
- **Recomendación:** Añadir `require_once($CFG->libdir . '/filelib.php');` al inicio de `copy.php` (después de `require(__DIR__ . '/../../config.php');`) y añadir una prueba en `copy_pdf_test` o Behat que ejerza la respuesta de `copy.php` ante un acceso denegado o inexistente.

---

### 2. El encabezado del Centro omite el nombre del ámbito cuando la persona lidera un único ámbito
- **Severidad:** Menor
- **Ubicación:** `templates/centre.mustache` / `classes/output/centre.php`
- **Pantalla / Función / PA:** `/local/crea/index.php` · Líder de un único ámbito (`fict_carlos` en `FICT-CLI`) · UI-C01-001
- **Descripción:** Cuando se habilita a una persona en un solo ámbito con `cli/scopes.php` (p. ej. `fict_carlos` en `FICT-CLI`), al entrar a `/local/crea/index.php` la cabecera solo muestra `Dirección departamental / Centro de gestión de proyectos` sin indicar el nombre del ámbito (`Facultad CLI (ficticia)` / `FICT-CLI`), a diferencia de `templates.php` donde siempre se muestra `Ámbito · ...`.
- **Evidencia:** ![Centro de fict_carlos en FICT-CLI sin nombre del ámbito visible](capturas-f7/plugin-fict-cli-centro.png)
- **Recomendación:** Mostrar la etiqueta del ámbito activo también cuando el líder solo tiene un ámbito asignado, igual que en `templates.php`.

---

### 3. Insignia de estado tras devolver una versión (`En revisión` en lugar de `Devuelta`)
- **Severidad:** Menor
- **Ubicación:** `classes/output/validation_view.php` / `classes/output/ficha.php`
- **Pantalla / Función / PA:** `VIR-024` → Módulo 1 → `Validaciones` y `Alcance del trabajo` · Supervisor (`fict11_andres`) / DI (`fict11_laura`) · P6
- **Descripción:** Cuando el supervisor devuelve la versión 2 de un módulo con «Devolver con observaciones» (`OBS-024-002`), la sección `Conformidades` muestra `Devuelto con observaciones` y el modal `Versiones y copias fijas` indica `Devuelta · vigente`, pero la tarjeta superior `Propuesta de mediación · v2` y la tarjeta del módulo en `Alcance del trabajo` conservan la etiqueta `En revisión` / `Diseño en revisión`.
- **Evidencia:** ![Devolución OBS-024-002 en Módulo 1 v2](capturas-f7/plugin-devolucion-comunicativa.png)
- **Recomendación:** Reflejar el estado `Devuelta` (o `Devuelto con observaciones`) en el badge de la tarjeta superior de `Propuesta de mediación` y en `Alcance del trabajo` cuando la copia vigente esté en estado `returned`.

---

### 4. Otros detalles menores observados respecto a P1–P6
- **Severidad:** Menor
- **Ubicación:** `classes/output/validation_view.php`, `classes/output/project_gestion.php`, `styles.css` / JS de modales AJAX
- **Pantalla / Función / PA:** Varias pantallas · P2, P5, P6
- **Descripción:**
  1. **Componente transversal aprobado (`Sistema evaluativo`):** En la ficha del componente se muestran las dos conformidades en verde sin una insignia global `Aprobada`; el resultado consolidado `Aprobada · regla RF-C03-007` se consulta dentro de «Decisiones de validación».
  2. **Etiqueta «Tutorización» vs. «Tutoría»:** El selector de tipo de cambio al editar una especificación muestra `Tutorización` (el texto de ayuda aclara correctamente que conserva la conformidad disciplinar).
  3. **Hidratación asíncrona de modales:** Los formularios modales (`DynamicForm`) abren brevemente con el cuerpo vacío mientras responde `/lib/ajax/service.php`.
  4. **Campana de notificaciones:** En la prueba manual de cron (`task-277`), `local_crea_notice_log` tenía 9 avisos encolados y 1 tarea ad hoc pendiente debido a la ventana de agrupación de observaciones (`GROUP_WINDOW`); conviene tener presente en entornos de demo que los avisos de observación esperan esa ventana antes de llegar a la campana.

- **Evidencia:**
  - Confirmación al descartar texto (`Cancelar` / `X` / `Esc`): ![Diálogo ¿Descartar lo escrito?](capturas-f7/plugin-descartar-confirmacion.png)
  - Matriz 80/20 consistente y a `375 px`: ![Matriz 80/20 a 375 px](capturas-f7/plugin-375-matriz.png)
  - Concurrencia en Explora (2 pestañas): ![Aviso de concurrencia en Explora](capturas-f7/plugin-concurrencia-explora.png)
  - Conservación disciplinar por cambio `Tutorización` (`carry`): ![Conformidad disciplinar conservada](capturas-f7/plugin-carry-tutorizacion.png)
  - Cambio de estructura aplicado (`EST-024-01`): ![Estructura v2 aplicada](capturas-f7/plugin-estructura-aplicada.png)

---

## Qué falló o confundió de la guía de instalación y del guion de demostración

1. **`datos-ficticios-s11.php` falla si `v1` fue retirada en pruebas previas (`rule_templatestale`):** Si se ejecuta `datos-ficticios-s11.php` en un sitio donde previamente se probó el recorrido de S10 (donde `fict_sara` retira `v1`), la línea `datos-ficticios-s11.php:72-73` comprueba `if ($template->status !== 'published')` e intenta volver a publicar `v1` retirada, lanzando `rule_templatestale` y dejando `FICT-S11` creado a medias sin `VIR-024`. *Recomendación:* En `datos-ficticios-s11.php`, buscar una versión publicada disponible si `v1` ya está retirada (o advertir explícitamente en `docs/demostracion.md` que los siete scripts exigen una base sin pruebas previas de S10).
2. **Aporte de Demuestra en el Módulo 1 (`docs/demostracion.md` sección 4.2):** El guion indica que la tarea sumativa aporta `26,67 %` al objetivo esencial, pero `datos-ficticios-s13.php` la siembra con `25,00 %` en `OE 1` + `10,00 %` en `OT 1` (`35,00 %` total).
3. **Enlace del PDF en `docs/demostracion.md` sección 5.5:** El guion sitúa «Descargar la copia fija (PDF)» dentro de «Decisiones de validación», pero en el plugin el enlace de descarga está en el diálogo «Versiones y copias fijas» con el nombre del archivo (`VIR-024_M1_Diseno_v1.pdf`).
4. **Botón «Conforme» con bloqueo local (`docs/demostracion.md` sección 5.2):** El guion dice «Intentar "Conforme": CREA lo niega...», mientras que la interfaz deshabilita preventivamente el botón `Decidir` junto al aviso del bloqueo local `OBS-024-001`.
5. **Acceso desde menú de Moodle vs. URL directa:** En un sitio con `local_syllabus`, el ítem de menú `Gestión Curricular para la oferta virtual` apunta a `/local/syllabus/index.php` (donde `fict11_laura` ve «No tiene unidades asignadas»), por lo que conviene mencionar en `docs/demostracion.md` la entrada directa `/local/crea/`.

---

## Veredicto

**liberable con estos ajustes** *(corregir la falta de `require_once($CFG->libdir . '/filelib.php')` en `copy.php` antes de crear la etiqueta `v0.5.0`)*.

---

## Preguntas para Alejandro

1. **¿Corregimos el `require_once($CFG->libdir . '/filelib.php')` en `copy.php` antes de etiquetar `v0.5.0`?** (Es un cambio de una línea y evita un Error Fatal PHP ante cualquier enlace inválido o sin permiso a `copy.php`).
2. **¿Deseas que en `index.php` aparezca el nombre del ámbito en la cabecera incluso cuando el líder solo tiene un ámbito asignado (`FICT-CLI`), y que el badge de módulo devuelto muestre `Devuelta` en lugar de `En revisión`?**
3. **¿Se actualiza el guion `docs/demostracion.md` (secciones 4.2, 5.2 y 5.5) y `datos-ficticios-s11.php` para alinear el `35,00 %` sembrado, la ubicación del enlace PDF en «Versiones y copias fijas» y la tolerancia si `v1` fue retirada?**

# Instrucciones para Antigravity · Pasada final de interfaz del MVP 0.5.0 (F7)

Pega este texto en Antigravity con el repositorio `tictologo/moodle-local_crea` abierto y un Moodle local de pruebas.

---

Eres probador de interfaces independiente de `local_crea` (plugin local de Moodle 4.5, verificado en 5.3). Sigue `AGENTS.md` y escribe en español. Esta es la **pasada final de interfaz del MVP 0.5.0** antes de la aceptación de Alejandro: recorre el producto completo por función, como lo vería una persona real, y di si algo impide liberarlo.

**Rama:** `main` si la PR de S22 ya está fusionada; si no, `claude/project-thread-7x1abf` (PR de S22). Versión 2026120806 / 0.5.0.

**Lee primero:** `docs/contexto-proyecto.md`, `CHANGES.md`, `docs/guia-instalacion.md`, `docs/demostracion.md` (es tu guion base) y el índice `docs/prototipos/README.md`. En `docs/decisiones.md` mira las diferencias deliberadas con los prototipos (S5-8, S7-11, S11-x a S19-x, S20-1, S20-2); no las reportes como defecto salvo que te parezcan un error. Tus informes anteriores (`docs/revisiones/antigravity/2026-12-07-centro-s7.md` y `2026-12-07-c02-s10.md`) dicen qué ya se revisó y se corrigió. Los prototipos aprobados son `docs/prototipos/p1-…` a `p6-…/index.html`: ábrelos en el navegador y usa su barra morada «Revisión del prototipo» para verlos por función. Esa barra no existe en el plugin. No cargues `docs/fuentes/` entero: busca las PA por ID.

## Preparar el sitio

1. Instala siguiendo `docs/guia-instalacion.md` en un Moodle 4.5 de pruebas, con `local_syllabus` v1.1.0 o posterior y `local_crea` **clonado** (no el paquete: los scripts de datos viven en `docs/`). Sigue tú la guía al pie de la letra y anota todo lo que no funcione o no se entienda: también es parte de la revisión.
2. Idioma español del sitio antes de sembrar (paso 2 de la preparación de `docs/demostracion.md`).
3. Siembra los siete scripts de datos ficticios en el orden de `docs/demostracion.md` y deja el cron corriendo. Contraseña de todas las personas: `Prueba.2026!`. Toma una copia de la base y de `moodledata` para repetir.
4. Prueba `php local/crea/cli/scopes.php --help` y `--list`; crea un ámbito ficticio y habilita a una persona: debe aparecer en el Centro de esa persona sin tocar nada más.

## Recorrido

1. **Guion de demostración completo** (`docs/demostracion.md`, secciones 1 a 7 y la opcional de estructura). Para cada pantalla compárala con su prototipo (P1 Centro, P2 modales, bandeja y calendario, P3 Syllabus y Plantillas, P4 ficha y diseño modular, P5 diseño transversal, P6 validaciones y estructura): textos, orden, estados, botones, avisos y efectos. Toma captura del plugin y del prototipo cuando difieran.
2. **Por función, lo que el guion no recorre.**
   - Líder: suspender, cancelar y reanudar desde «Requiere decisión»; designar supervisor y asignar DI y experto (nadie se asigna a sí mismo); disponibilidad declarada.
   - DI: devolver una versión (`fict11_andres` «Devolver con observaciones»), atenderla y volver a presentar con una clase de cambio (editorial, tutorización, evaluativa, didáctica): qué conformidad se conserva (S17-3).
   - Experto y supervisor: observaciones disciplinares y comunicativas; reapertura con motivo; conformidad de un componente transversal (presentación, sistema evaluativo, guía, recursos generales).
   - Todas las funciones: «Pendientes», avisos de Moodle, calendario de solo lectura.
3. **Lo que no debe pasar.** Una persona sin habilitación (`fict_julian`) o de otro ámbito no ve ni abre proyectos ajenos, ni por enlace directo (copia la URL de una ficha o de un PDF y ábrela con otra persona). El DI no valida lo suyo. Un segundo envío del mismo formulario desde otra pestaña avisa que el proyecto cambió y no duplica nada.

## Qué más revisar

- Estados vacío, incompleto, no autorizado, bloqueo y error en cada vista.
- Accesibilidad: foco al abrir y cerrar diálogos, aviso antes de descartar texto (Cancelar, X y Esc), etiquetas, contraste, teclado.
- Pantalla estrecha (≈ 375 px): Centro, ficha, matriz 80/20, validaciones y bandeja.
- Tema Boost en Moodle 4.5; si tienes un Moodle 5.3, repite las secciones 2, 4 y 5 del guion.

## Entrega

Informe en `docs/revisiones/antigravity/2026-12-0X-pasada-final-f7.md` (fecha real) con el formato de `AGENTS.md`: encabezado; hallazgos numerados con severidad (bloqueante, mayor, menor), pantalla, función, PA o prototipo afectado, captura y recomendación; una sección aparte con lo que falló o confundió de la guía de instalación y del guion; al final, un veredicto en una línea («liberable», «liberable con estos ajustes» o «no liberable») y las preguntas para Alejandro. Capturas en `docs/revisiones/antigravity/capturas-f7/`. Entrégalo como PR desde una rama `antigravity/pasada-final-f7` hacia `main`. No cambies código ni `docs/decisiones.md`: propón las decisiones en el informe.

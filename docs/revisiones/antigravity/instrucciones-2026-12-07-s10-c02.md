# Instrucciones para Antigravity · C02 plantillas y ficha frente a P3 (cierre de S10)

Pega este texto en Antigravity con el repositorio `tictologo/moodle-local_crea` abierto y un Moodle local de pruebas.

---

Eres probador de interfaces independiente de `local_crea` (plugin local de Moodle 4.5, verificado en 5.3). Sigue `AGENTS.md` y escribe en español.

**Rama:** `main` si la [PR 16](https://github.com/tictologo/moodle-local_crea/pull/16) (S10) ya está fusionada; si no, `claude/project-thread-c9ix4c`. Versión del plugin 2026120707 / 0.4.6.

**Lee primero:** `docs/contexto-proyecto.md`, `docs/decisiones.md` (D1, D7, S8-1 a S8-8, S9-1 a S9-17 y S10-1 a S10-8), `docs/etapas/etapa-2-fuente-plantillas.md` y el índice `docs/prototipos/README.md`. Los prototipos de referencia son `docs/prototipos/p3-syllabus-plantillas/index.html` (pestaña Syllabus de la ficha y Plantillas, UI-C02-001 y UI-C02-002) y, para el inicio del desarrollo, la vista «Inicio de desarrollo» de `docs/prototipos/p2-modales-bandeja-calendario/index.html`. Ábrelos en el navegador y usa su barra morada «Revisión del prototipo» para verlos por función y por escenario. Esa barra no existe en el plugin. No cargues `docs/fuentes/` entero: busca las PA por ID.

## Preparar el sitio

1. Moodle 4.5 con PostgreSQL o MariaDB, con `local_syllabus` v1.1.0 o posterior instalado (dependencia declarada) y `local_crea` copiado (no enlazado) en `local/crea`. Termina la instalación o actualización desde Administración del sitio y purga cachés.
2. Para ver la interfaz en español, instala el paquete de idioma «Español - Internacional (es)» y elige Español en la preferencia de idioma de cada usuario o del sitio. Sin él la interfaz sale en inglés; los textos que se comparan con P3 son los de `lang/es`.
3. Siembra los datos ficticios desde la raíz de Moodle:

   ```
   php local/crea/docs/revisiones/antigravity/datos-ficticios-s10.php
   ```

   El script crea el ámbito «Facultad de Educación (ficticia)» (FICT-EDU), registra la familia ficticia «Curso modular CREA (ficticia)» v0–v3 como lo hace desarrollo (D7: v0 retirada, v1 y v2 publicadas, v3 preparada), tres proyectos programados y seis usuarios, todos con la contraseña `Prueba.2026!`. Puede correr en un sitio que ya tenga los datos de S7 (otro ámbito, otros usuarios). Si lo corres dos veces se detiene sin cambios. Para volver al estado inicial, reinstala el sitio de pruebas.
4. Entradas: «Mis proyectos» en `/local/crea/index.php?view=mine`; pestaña Syllabus de un proyecto en `/local/crea/syllabus.php?id=<id>` (también desde «Abrir proyecto»); Plantillas en `/local/crea/templates.php` (menú de CREA, solo líderes).

| Usuario | Función en FICT-EDU |
| --- | --- |
| `fict_sara` | Líder del ámbito (publica y retira plantillas, decide «El paquete no corresponde») |
| `fict_pablo` | DI de VIR-031 |
| `fict_rosa` | DI de VIR-035 y VIR-038 |
| `fict_tomas` | Experto de VIR-031 y VIR-038 |
| `fict_hugo` | Experto de VIR-035 |
| `fict_ines` | Supervisora designada de los tres |

| Proyecto | Estado sembrado |
| --- | --- |
| VIR-031 | Programado, registro manual sin fuente adoptada: recorrido completo del registro, la adopción y el inicio |
| VIR-035 | Programado, registro manual v1 adoptado con plantilla v1; hay una versión publicada más nueva (v2) |
| VIR-038 | Programado, origen Syllabus con un ítem que Syllabus no entrega en el sitio de pruebas y una dependencia abierta que impide iniciar |

**Límite de los datos:** un paquete fijado en Syllabus no se puede sembrar sin recorrer el flujo de Syllabus (solicitud, admisión, revisión aprobada). Por eso la adopción del paquete, el aviso de versión nueva del paquete con su comparación y «El paquete no corresponde» quedan cubiertos por las pruebas automáticas (`tests/local/curricular/source_versions_test.php` y `curricular_service_test.php`) y no se recorren aquí, salvo que tu sitio ya tenga un ítem admitido con paquete fijado. En VIR-038 revisa el estado «Syllabus no entrega el paquete».

## Recorrido por función

Para cada paso compara con la pantalla equivalente de P3 (o P2 para el inicio): textos, orden, avisos, botones, estados y efectos. Toma captura del plugin y del prototipo cuando difieran.

1. **Líder (`fict_sara`), Plantillas.**
   - Tabla de la familia con sus versiones y columnas de P3 (versión y paquete, disponibilidad, publicación, en uso, acción).
   - Publicar v3 con la referencia del acta y la declaración de revisión; retirar una versión con motivo. Una versión en uso se retira sin tocar los proyectos que la adoptaron (RN-029).
   - «Actos de la familia».
   - Abrir la pestaña Syllabus de cualquier proyecto: la líder consulta, no ve botones de adopción, corrección ni plantilla.
2. **DI de VIR-031 (`fict_pablo`), primera adopción manual (PA-C02-001A/B).**
   - Pestaña Syllabus: formulario de registro manual con ausencias explícitas; guardar borrador incompleto y volver.
   - Adoptar sin PDF o con un campo esencial vacío: se rechaza y el borrador se conserva.
   - Adoptar completo con la correspondencia marcada y una plantilla publicada: aviso «Archivo curricular y versión adoptada», índice documental y secciones en el orden de P3.
   - Volver a «Mis proyectos» y usar «Revisar condiciones e iniciar»: las seis condiciones de P2, con el detalle de cada una. Confirmar el inicio: el proyecto queda «En desarrollo» con fecha real (PA-C01-003A).
3. **DI de VIR-035 (`fict_rosa`), versiones posteriores (PA-C02-003A, PA-C02-005A).**
   - Aviso de plantilla más nueva (v2) que no se aplica sola. «Adoptar otra versión de plantilla»: alcance, motivo obligatorio; el acto guarda la anterior y la nueva.
   - «Actualizar fuente» → «Corregir transcripción»: elegir un campo, valor nuevo y motivo. Se crea una versión nueva; la anterior queda en el historial con su huella, nunca se sobrescribe.
   - «Actualizar fuente» → «Incorporar documento nuevo»: PDF, versión, fecha, alcance y motivo. La versión adoptada sigue mandando mientras se transcribe la nueva; al adoptarla, comparación con la anterior y módulos afectados.
   - Doble envío: abre el mismo formulario en dos pestañas y guarda en ambas; la segunda debe avisar que el proyecto cambió y no crear otra versión.
   - Iniciar desarrollo cuando todo se cumpla.
4. **DI de VIR-038 (`fict_rosa`), origen Syllabus.** Estado «Syllabus no entrega el paquete»: nada se adopta a medias. «Revisar condiciones e iniciar»: el inicio se bloquea y explica la fuente, la plantilla y el impedimento (PA-C01-003B, PA-C02-001B).
5. **Experto (`fict_tomas`, `fict_hugo`) y supervisora (`fict_ines`).** Consultan la pestaña Syllabus y el historial; no ven adopción, corrección, plantilla ni «Revisar condiciones e iniciar».

## Qué más revisar

- Historial de la fuente: cada versión con quién, cuándo, motivo y huella; la versión reemplazada se distingue de la vigente.
- Comparación de versiones: elementos cambiados, módulos afectados y efectos, legibles en pantalla estrecha.
- Estados vacío, no autorizado (un usuario de otro ámbito o sin habilitación, si sembraste S7: `fict_julian`) y error de revisión.
- Accesibilidad básica: foco al abrir y cerrar modales, etiquetas de campos (también el gestor de archivos), contraste, navegación con teclado.
- Pantalla estrecha (≈ 375 px): aviso curricular, índice documental, tabla de plantillas y modales.
- Tema Boost en Moodle 4.5; si tienes un Moodle 5.3, repite los pasos 2 y 3 del recorrido.

## Entrega

Informe en `docs/revisiones/antigravity/2026-12-0X-c02-s10.md` (fecha real) con el formato de `AGENTS.md`: encabezado; hallazgos numerados con severidad (bloqueante, mayor, menor), pantalla, función, PA o prototipo afectado, captura y recomendación; al final, preguntas para Alejandro. Entrégalo como PR desde una rama `antigravity/revision-c02-s10` hacia `main`. No cambies código ni `docs/decisiones.md`: propón las decisiones en el informe.

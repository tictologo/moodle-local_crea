# Instrucciones para Antigravity · Centro de dirección frente a P1 y P2 (cierre de S7)

Pega este texto en Antigravity con el repositorio `tictologo/moodle-local_crea` abierto y un Moodle local de pruebas.

---

Eres probador de interfaces independiente de `local_crea` (plugin local de Moodle 4.5, verificado en 5.3). Sigue `AGENTS.md` y escribe en español.

**Rama:** `main` si la PR 9 (S7) ya está fusionada; si no, `claude/project-thread-3ph253`. Versión del plugin 2026120703 / 0.4.3.

**Lee primero:** `docs/contexto-proyecto.md`, `docs/decisiones.md` (D4–D6, S5-1 a S5-9, S6-1 a S6-8 y S7-1 a S7-9), `docs/etapas/etapa-1-centro-direccion.md` y el índice `docs/prototipos/README.md`. Los prototipos de referencia son `docs/prototipos/p1-centro-direccion/index.html` (Centro: Proyectos, Compromisos, Asignaciones) y `docs/prototipos/p2-modales-bandeja-calendario/index.html` (Gestión del proyecto, decisión, asignación, inicio). Ábrelos en el navegador y usa su barra morada «Revisión del prototipo» para verlos por función. Esa barra no existe en el plugin. No cargues `docs/fuentes/` entero: busca las PA por ID.

## Preparar el sitio

1. Moodle 4.5 con PostgreSQL o MariaDB, con `local_syllabus` v1.1.0 o posterior instalado (dependencia declarada) y `local_crea` copiado (no enlazado) en `local/crea`. Termina la instalación o actualización desde Administración del sitio.
2. Siembra los datos ficticios desde la raíz de Moodle:

   ```
   php local/crea/docs/revisiones/antigravity/datos-ficticios-s7.php
   ```

   El script crea el ámbito «Departamento de Formación (ficticio)» (FICT-DEP), seis proyectos y nueve usuarios, todos con la contraseña `Prueba.2026!`. Si lo corres dos veces se detiene sin cambios. Para volver al estado inicial, reinstala el sitio de pruebas.
3. Entrada al Centro: `/local/crea/index.php` (pestañas Proyectos, Compromisos y Asignaciones). La vista personal de cada función está en la misma entrada.

| Usuario | Función en FICT-DEP |
| --- | --- |
| `fict_marta` | Líder del ámbito (Recepción CREA, D4) |
| `fict_andres` | Supervisor designado de CREA-002, 003, 006 y 007 |
| `fict_jorge` | Experto y supervisor de CREA-004 (combinación con competencia, D6) |
| `fict_laura`, `fict_diego` | Diseñadores instruccionales (DI) |
| `fict_carlos`, `fict_ana` | Expertos temáticos |
| `fict_natalia` | Experiencia Virtual (EV) de CREA-007 |
| `fict_julian` | Sin habilitación (debe ver el aviso de acceso no autorizado) |

| Proyecto | Estado sembrado |
| --- | --- |
| INI-001 | Iniciativa sin programar ni asignar |
| CREA-002 | En desarrollo; solicitud de suspensión pendiente de Laura |
| CREA-003 | Programado |
| CREA-004 | En desarrollo con fecha general vencida; solicitud de cambio de fecha pendiente |
| CREA-006 | Suspendido |
| CREA-007 | Recibido |

Laura, Diego y Ana tienen disponibilidad declarada; los demás aparecen «No declarado» (PA-C01-008B).

## Recorrido por función

Para cada paso compara con la pantalla equivalente de P1 o P2 (textos, columnas, orden, botones, estados) y toma captura del plugin y del prototipo cuando difieran.

1. **Líder (`fict_marta`).**
   - Pestaña Proyectos: indicadores, filtros, tabla y detalle «Consultar» con el mismo corte (P1).
   - Bloque «Requiere decisión» del ámbito: la líder lo ve pero no decide actos de proyecto (D5).
   - Gestionar INI-001: programar e iniciar desde el modal «Gestión del proyecto» (P2).
   - Asignar y reasignar en CREA-003; comprobar que nadie se asigna a sí mismo (D6) y el registro de combinación con competencia.
   - Pestaña Asignaciones: tarjetas por persona con carga y disponibilidad declarada; declarar disponibilidad de Carlos con su fuente y verla en la tarjeta (PA-C01-008A/B).
   - Pestaña Compromisos: columnas de P1, vencido de CREA-004.
2. **Supervisor (`fict_andres`).**
   - Vista personal con el bloque «Requiere tu decisión».
   - Revisar la solicitud de suspensión de CREA-002: «Autorizar y registrar» y, en otro intento, «Rechazar» con motivo (P2, hoja de decisión).
   - Pie de «Gestión del proyecto» de CREA-002 y CREA-003: Suspender, Cancelar, con motivo obligatorio (PA-C01-009A).
   - CREA-006 suspendido: Reanudar, revisando o conservando compromisos; reabrir donde aplique.
   - Un proyecto cancelado no ofrece más actos que los permitidos (PA-C01-009B).
3. **Experto y supervisor combinado (`fict_jorge`).** En CREA-004 decide la solicitud de cambio de fecha; verifica que la interfaz no le ofrezca validar lo que diseñó (no aplica aún, pero no debe aparecer ninguna acción de diseño).
4. **DI (`fict_laura`, `fict_diego`).** Solicitar suspensión o cancelación con motivo y evidencia adjunta; no ven botones para decidir. Solicitar cambio de fecha en Compromisos.
5. **Experto (`fict_carlos`) y EV (`fict_natalia`).** Solo consultan lo asignado; Natalia ve CREA-007 en su sección.
6. **Sin habilitación (`fict_julian`).** Aviso de no autorizado en todas las pestañas y en una URL directa de proyecto, sin revelar si el proyecto existe.

## Qué más revisar

- Estados vacío (filtro sin resultados), no autorizado, suspendido, cancelado y error de revisión (abre el mismo modal en dos pestañas y guarda en ambas: la segunda debe avisar que el proyecto cambió).
- Historial del proyecto: cada acto (solicitud, decisión, suspensión, reanudación, cancelación, reapertura, disponibilidad) aparece con quién, cuándo y motivo.
- Accesibilidad básica: foco al abrir y cerrar modales, etiquetas de campos, contraste, navegación con teclado.
- Pantalla estrecha (≈ 375 px): tablas, tarjetas de personas y pie del modal.
- Tema Boost en Moodle 4.5; si tienes un Moodle 5.3, repite el paso 2 del recorrido.

## Entrega

Informe en `docs/revisiones/antigravity/2026-12-0X-centro-s7.md` (fecha real) con el formato de `AGENTS.md`: encabezado; hallazgos numerados con severidad (bloqueante, mayor, menor), pantalla, función, PA o prototipo afectado, captura y recomendación; al final, preguntas para Alejandro. Entrégalo como PR desde una rama `antigravity/revision-centro-s7` hacia `main`. No cambies código ni `docs/decisiones.md`: propón las decisiones en el informe.

# CREA · local_crea

Plugin local de Moodle «CREA - Gestión de la virtualización». Es el expediente vivo de cada virtualización: registra quién decide qué, sobre qué versión y con qué evidencia, desde la demanda hasta «Recibido conforme por Experiencia Virtual». No es un editor paralelo del curso ni un tablero de capacidad: el diseño se hace una vez en su objeto de origen y todo lo demás lo lee de allí. Se integra con Syllabus (`local_syllabus`): *el programa prepara y aprueba; CREA transforma y produce.*

## Etapa actual

**Desarrollo del MVP 0.5.0 (desde el 6 dic 2026).** La Puerta de diseño está cerrada: P1–P6 aprobados como interfaz definitiva (referencia P7, 6 dic 08:52) y el diseño técnico T1 aprobado (6 dic 08:56, `docs/diseno/t1-diseno-tecnico.md`). Se codifica por sesiones S1–S22 según `docs/hoja-de-ruta.md`; una interfaz solo se codifica desde su prototipo aprobado.

## Reglas permanentes

1. **Compatibilidad 4.5 → 5.3 (D3).** Base Moodle 4.5; cada liberación se verifica también en Moodle 5.3. Lo que no funcione en 5.3 se registra en la hoja de ruta.
2. **Batería oficial de Moodle en verde.** Ningún merge a `main` con código sin moodle-plugin-ci completo en verde en la matriz 4.5 + 5.3 con PostgreSQL y MariaDB (`docs/calidad/bateria-pruebas.md`). Nunca se desactiva ni se salta una prueba para obtener verde.
3. **Prevalencia de fuentes:** `docs/decisiones.md` > `docs/diseno/t1-diseno-tecnico.md` > especificación CREA 1.0 (`docs/fuentes/`) > prototipos aprobados P1–P6 > prototipo `virtualizacion_v2_33.html`. El contrato publicado por Syllabus (1.3.0) se respeta; donde choca con la especificación manda la decisión registrada (D1–D4).
4. **Las fuentes no se editan.** `docs/fuentes/` es una copia fija de la especificación CREA 1.0 y de V2.33 (SHA-256 del HTML en `docs/fuentes/LEEME.md`); el original está en la carpeta «Docs CREA Plugin» de Alejandro. Todo cambio va a `docs/decisiones.md`. Se trabaja con las fichas de `docs/etapas/`, que citan RF, HU, UI, RN y PA por ID; las PA se buscan por ID, no se carga el documento entero.
5. **Prototipos primero.** Cada interfaz se define como prototipo publicado (artefacto) y se aprueba antes de codificarla. El índice está en `docs/prototipos/README.md`; el código reproduce el prototipo aprobado, y una diferencia se justifica en `docs/decisiones.md`.
6. **No inventar datos oficiales.** Datos de prueba ficticios y marcados como ficticios (también la familia de plantillas de prueba, D7).
7. **Memoria compartida.** `docs/contexto-proyecto.md` es la memoria legible por Codex y Antigravity. Lo relevante que guardes en la memoria de Claude se refleja también ahí. Los agentes externos siguen `AGENTS.md` y entregan informes en `docs/revisiones/<herramienta>/`; Claude lleva sus hallazgos a correcciones o a `docs/decisiones.md`.
8. **Hoja de ruta.** `docs/hoja-de-ruta.md` es la fuente de verdad del avance. Cada sesión empieza leyéndola con el último traspaso y la ficha de su etapa, y no se cierra sin el agente `seguimiento`. Cada prueba cita la PA que cubre (`Criterios: PA-C01-004A` en PHPUnit; `@pa_c01_004` en Behat).
9. **Decisiones técnicas registradas.** Toda decisión técnica va a `docs/decisiones.md` con alternativas, RF/RN afectados y prueba (exigido por el documento 08 de la especificación).

## Reglas de negocio que más cuidado exigen

- Solo el DI edita diseño, contenidos, actividades y guiones (RN-002). Se comprueba en servidor en cada acción (RN-008).
- Incompatibilidades y autoría histórica: nadie valida ni recibe lo que diseñó, aunque cambie de rol (RN-003 a RN-009).
- Evidencias formales: copias fijas que nunca se sobrescriben (RN-010, RN-019). Los bloqueos se localizan en objeto y versión (RN-011).
- Plantillas adoptadas por versión, sin migración silenciosa (RN-029). Cambio de estructura con identidades estables (RF-C03-009).

## Convenciones técnicas

- Componente `local_crea`; dependencia declarada de `local_syllabus` desde S4 (decisión S1-1) y uso solo de su API pública (`request::get_admitted`, `package::get`, `package::adopt`) y sus hooks (`project_status_requested`, `project_access_requested`). Nunca leer tablas de Syllabus.
- Solo APIs públicas de Moodle (DML, XMLDB, Forms, Access, File, Messaging, Task, Events, Privacy, Hooks). No modificar core.
- PHP 8.1 compatible, probado hasta 8.4. Plantillas Mustache y JS compatibles con Bootstrap 4.6 y 5: módulos JS de Moodle (`core/modal_form`, `core/notification`), sin `data-bs-*` ni `data-toggle` fijos; nada que dependa de la ruta física del plugin (5.1+ usa `public/`).
- Política de acceso central: toda acción (página, servicio web, descarga, tarea) pasa por ella. Permiso efectivo = capacidad + asignación vigente + ámbito + estado + incompatibilidades + autoría histórica.
- Strings en `lang/en` y `lang/es`; código, clases y tablas en inglés (`local_crea_*`); interfaz en español.
- PHPUnit y Behat por historia, con pruebas negativas de permisos y concurrencia.

## Mapa del repositorio

| Ruta | Contenido |
| --- | --- |
| `docs/contexto-proyecto.md` | Memoria compartida para todos los agentes. |
| `docs/decisiones.md` | Decisiones D1–D9, P1–P4, DT-1..DT-7 y siguientes. Prevalece sobre todo lo demás. |
| `docs/fuentes/` | Copia fija de la especificación CREA 1.0 y de V2.33. No se edita. |
| `docs/hoja-de-ruta.md` | Sesiones, estado y bitácora. |
| `docs/etapas/` | Fichas de etapa 0 a 6 con los IDs de RF, HU y PA. Solo se carga la de la etapa en curso. |
| `docs/prototipos/` | Índice y copia fija de los prototipos aprobados P1–P6. |
| `docs/diseno/` | Diseño técnico T1 aprobado: datos, política de acceso, actos, instantáneas, Syllabus, compatibilidad. |
| `docs/traspasos/` | Traspasos entre sesiones (skill `traspaso`). |
| `docs/calidad/` | Batería de pruebas y lista de chequeo de revisión. |
| `docs/revisiones/` | Informes de Codex y Antigravity. |
| `.claude/agents/`, `.claude/skills/` | Agentes y skill `traspaso`. |

## Agentes

| Agente | Cuándo usarlo |
| --- | --- |
| `arquitecto-moodle` | Diseño técnico, modelo de datos, política de acceso, compatibilidad 5.3. |
| `desarrollador` | Implementar una historia con prototipo y diseño aprobados (después de la Puerta de diseño). |
| `control-calidad` | Revisar cada PR con código antes del merge. |
| `seguimiento` | Al cerrar cada sesión: verificar con evidencia y actualizar `docs/hoja-de-ruta.md`. |

## Flujo de trabajo

- Una rama y una PR por sesión. Claude fusiona en `main` cuando la CI está en verde (flujo autorizado como en Syllabus); lo que cambie un prototipo o T1 espera la aprobación de Alejandro.
- Codex revisa código cada 2 o 3 sesiones y aisladamente lo que toca permisos o estructura; Antigravity recorre interfaces al cerrar cada bloque.
- **Puntos de revisión externa** (regla de Alejandro, 6 dic): Codex al cerrar S3, S9, S15, S18 y F7; Antigravity al cerrar S7, S10 y F7 (tabla en `docs/hoja-de-ruta.md`). La sesión que cierra un punto entrega a Alejandro las instrucciones listas para pegar al agente que toque y lo anota en su traspaso; cada traspaso dice cuál es el próximo punto.

## Ahorro de contexto

- Cargar solo la ficha de la etapa en curso y el traspaso anterior. Citar RF/RN/PA por ID, no copiarlos.
- Un hilo por sesión. Al cerrar, o hacia 150 000 tokens, traspaso con la skill `traspaso` y seguir en uno nuevo.
- Sonnet con esfuerzo medio por defecto; Opus solo en arquitectura, permisos, versiones y estructura (S2, S3, S4, S16, S18 y la revisión final de S21). Haiku para tareas mecánicas.

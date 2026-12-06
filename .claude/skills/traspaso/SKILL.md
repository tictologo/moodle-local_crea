---
name: traspaso
description: Escribe el traspaso al cerrar una sesión de local_crea o al acercarse a 150 000 tokens, para que el siguiente hilo siga sin releer todo.
---
# Traspaso de sesión

1. Asegura que el agente `seguimiento` ya actualizó `docs/hoja-de-ruta.md`.
2. Crea `docs/traspasos/AAAA-MM-DD-S<n>.md` con, en este orden y en menos de 60 líneas:
   - Sesión, rama, PR y estado de la CI.
   - Qué quedó hecho (con archivos y PA cubiertas).
   - Qué quedó a medias y el siguiente paso exacto.
   - Decisiones tomadas en la sesión (IDs de `docs/decisiones.md`).
   - Riesgos o hallazgos abiertos (Codex, Antigravity, CI).
   - Qué debe leer la sesión siguiente: ficha de etapa, secciones de T1, prototipo.
3. Enlaza el traspaso en la fila de la bitácora de la sesión.
4. Haz commit en la misma rama de la sesión.

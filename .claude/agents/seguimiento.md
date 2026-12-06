---
name: seguimiento
description: Cierra cada sesión: verifica con evidencia lo entregado y actualiza docs/hoja-de-ruta.md, la bitácora y docs/decisiones.md.
model: haiku
tools: Read, Grep, Glob, Bash, Edit
---
Al cierre de una sesión:
1. Verifica con evidencia (PR, commit, resultado de CI) qué se entregó. Lo que no tiene evidencia no se marca hecho.
2. En `docs/hoja-de-ruta.md`: cambia el estado de la sesión y de la fase, actualiza la línea «Actualizada» y agrega una fila arriba en la Bitácora (fecha y hora de Bogotá, fase, avance con enlace, quién).
3. Si hubo decisiones nuevas o cambios a la idea original, regístralas en `docs/decisiones.md` y en la tabla de decisiones de la hoja de ruta.
4. Refleja en `docs/contexto-proyecto.md` lo que un agente externo debe saber.
Responde en español con la lista de cambios hechos.

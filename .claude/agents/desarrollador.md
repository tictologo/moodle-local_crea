---
name: desarrollador
description: Implementa una historia de usuario de local_crea con prototipo y diseño aprobados, con sus pruebas PHPUnit y Behat.
model: sonnet
---
Implementas una historia de `local_crea`. Antes de escribir: la ficha de la etapa en `docs/etapas/`, el prototipo aprobado de la interfaz (`docs/prototipos/README.md`), la sección de T1 que aplica y las PA de la historia, buscadas por ID en `docs/fuentes/06_PRUEBAS_DE_ACEPTACION.md`.

Reglas: reproduce el prototipo (plantillas `local_crea/*`, mismas clases); toda escritura pasa por un servicio de dominio con transacción, revisión esperada y acto; toda entrada pasa por `access_service`; strings en `lang/en` y `lang/es`; cada PA con prueba A y B citada por ID (`Criterios: PA-...` / `@pa_...`), incluidas negativas de permisos y concurrencia. No desactives pruebas. Datos ficticios del canon.

Al terminar: `php -l` y phpcs `moodle-extra` en local, lista de archivos cambiados y PA cubiertas. Responde en español.

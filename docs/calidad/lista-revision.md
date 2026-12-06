# Lista de revisión de código

La usa el agente `control-calidad` en cada PR con código y Codex en sus revisiones. Un «no» es hallazgo.

## Seguridad Moodle
- [ ] Cada página llama `require_login` y pasa por `access_service`; ninguna decide permisos por su cuenta.
- [ ] Toda escritura por formulario o AJAX valida `sesskey` y parámetros con `PARAM_*` o la API externa.
- [ ] Servicios web, `pluginfile`, tareas y descargas pasan también por la política de acceso.
- [ ] Las denegaciones usan la excepción genérica y no revelan si el proyecto existe (RN-008).
- [ ] Las capacidades se comprueban con `doanything = false` cuando dan autoridad académica.
- [ ] Ninguna consulta toca tablas `local_syllabus_*`; solo la API pública y sus hooks.

## Integridad
- [ ] Los actos son de solo inserción; nada los actualiza ni borra.
- [ ] Las instantáneas se guardan con SHA-256 y nunca se sobrescriben (RN-010, RN-019).
- [ ] Toda escritura compara la revisión esperada (RN-023) dentro de una transacción delegada.
- [ ] Las relaciones de diseño usan UUID, nunca posición ni `cmid`.
- [ ] Incompatibilidades y autoría histórica se comprueban al asignar y otra vez al ejecutar.

## Compatibilidad
- [ ] Solo XMLDB y DML; sin SQL propio de un motor ni palabras reservadas de Oracle.
- [ ] Sin rutas físicas del plugin; `\core\url` y `$CFG`.
- [ ] Plantillas y JS sin `data-toggle` ni `data-bs-*`; solo clases Bootstrap comunes a 4.6 y 5.x.
- [ ] Cada paso de `db/upgrade.php` tiene savepoint y corre en 4.5 y 5.3.

## Pruebas y documentación
- [ ] Cada PA tocada tiene caso A y B, citados por ID.
- [ ] Strings en `lang/en` y `lang/es`.
- [ ] La interfaz reproduce el prototipo aprobado o la diferencia está en `docs/decisiones.md`.
- [ ] Decisiones técnicas nuevas registradas en `docs/decisiones.md`.

# Instalación limpia, actualización y recuperación

Procedimiento para quien administra el sitio y evidencia de PA-X-005A/B (S21, decisiones S21-1 y S21-2). La guía de instalación de S22 lo incorpora.

## Antes de actualizar

1. Copia de seguridad de la base de datos y de `moodledata` (incluye `filedir`, donde están los archivos de las evidencias).
2. Comprobar que `local_syllabus` instalado cumple la dependencia declarada en `version.php` (hoy 2026120502, versión 1.0.5 o posterior; la CI prueba con 1.1.0).
3. Activar el modo de mantenimiento: `php admin/cli/maintenance.php --enable`.

## Actualizar

```
php admin/cli/upgrade.php --non-interactive
```

La actualización solo se da por terminada cuando la orden acaba sin error y `Administración del sitio > Notificaciones` ya no pide actualizar. La versión de `local_crea` en `Plugins > Vista general` debe ser la del paquete nuevo.

## Si falla

| Mensaje | Qué pasó | Qué hacer |
| --- | --- | --- |
| `Dependencies check failed for local_crea` | El Syllabus instalado no cumple la versión que exige CREA. No se cambió nada. | Instalar la versión de `local_syllabus` exigida y volver a ejecutar la actualización. |
| Excepción durante `local_crea` (por ejemplo, de base de datos) | Los pasos anteriores quedaron aplicados y guardados; el que falló no. La versión instalada es la del último paso guardado y Moodle sigue pidiendo actualizar. Las copias fijas, aprobaciones y archivos no se tocan. | Leer el mensaje, corregir la causa (permisos de la base de datos, espacio, extensión de PHP) y volver a ejecutar la misma orden: continúa desde el último paso guardado. Si la causa no se puede corregir, restaurar la copia de seguridad y reinstalar la versión anterior del plugin. |

Mientras la actualización no termina, Moodle no deja usar el sitio a nadie que no sea administrador, así que ninguna persona puede presentar, validar ni recibir sobre datos a medio migrar.

## Evidencia (S21)

`tests/upgrade/run.sh` lo comprueba en un sitio desechable con datos ficticios; la CI lo ejecuta en el job `upgrade` (Moodle 4.5 con PostgreSQL 13 y MariaDB 10.6; Moodle 5.3 con PostgreSQL 17 y MariaDB 11.4).

| Caso | Desde | Qué se comprueba |
| --- | --- | --- |
| Instalación limpia | — | Sin filas en tablas `local_crea_*`, sin archivos del plugin, sin cursos nuevos; capacidades solo para los arquetipos de `db/access.php`, nunca invitados ni estudiantes. |
| Actualización con expedientes | S10 (2026120707) con los datos de S7, S10 y un proyecto iniciado | Once pasos de actualización; cada fila y columna anterior igual; archivos con el mismo contenido; permisos de rol y cursos iguales; el proyecto iniciado recibe sus módulos; cada asignación vigente sigue consultando su proyecto. |
| Actualización con aprobaciones | S19 (2026120803) con módulo aprobado, observación bloqueante, archivos, pendientes y cambio de estructura autorizado | Lo anterior, más copias fijas que coinciden con su huella, la aprobación en pie y el cambio de estructura aplicado y comprobado después de actualizar. |
| Syllabus no compatible | S10 y S19 | La actualización se niega, la versión no cambia y los datos quedan idénticos. |
| Migración fallida | S10 (antes del paso 2026120709) y S19 (después del último paso) | La orden termina con error, la versión queda en el último paso guardado, Moodle sigue pidiendo la actualización, nada cambia salvo lo ya migrado; al volver a ejecutar termina sin duplicar nada. |

Para repetirlo en local (nunca contra un sitio real: borra y crea la base de datos indicada):

```
MOODLE_DIR=/ruta/moodle PLUGIN_DIR=/ruta/local_crea SYLLABUS_DIR=/ruta/local_syllabus \
DB_TYPE=pgsql DB_HOST=127.0.0.1 DB_USER=postgres DB_PASS=... DB_NAME=crea_upgrade DATAROOT=/tmp/crea_upgrade \
tests/upgrade/run.sh clean
FAIL_AT=2026120709 ... tests/upgrade/run.sh upgrade 62ff184 s7,s10,start local_crea_module 0 0 1
... tests/upgrade/run.sh upgrade 1727b9f s7,seed "" 1 1 1
```

# Batería de pruebas

Ningún merge a `main` con código sin la batería completa en verde. Nunca se desactiva, se salta ni se marca como incompleta una prueba para obtener verde.

## Integración continua (`.github/workflows/ci.yml`)

| Moodle | PHP | Base de datos |
| --- | --- | --- |
| 4.5 (`MOODLE_405_STABLE`) | 8.1 | PostgreSQL 13 |
| 4.5 (`MOODLE_405_STABLE`) | 8.3 | MariaDB 10.6 |
| 5.3 (`MOODLE_503_STABLE`) | 8.4 | PostgreSQL 17 |
| 5.3 (`MOODLE_503_STABLE`) | 8.4 | MariaDB 11.4 |

Pasos de moodle-plugin-ci 4 en cada celda: phplint, phpmd (informativo), phpcs y phpdoc con 0 avisos, validate, savepoints, mustache, grunt con 0 avisos, PHPUnit con `--fail-on-warning` y Behat (Chrome). Un trabajo aparte falla si el código cita una tabla `local_syllabus_*` (contrato Syllabus 1.3.0 §1). Desde S21, el trabajo `upgrade` ejecuta `tests/upgrade/run.sh` en las mismas cuatro celdas: instalación limpia y actualización con expedientes ficticios desde S10 y S19, con Syllabus no compatible y migración fallida antes de la recuperación (PA-X-005A/B, [`actualizacion.md`](actualizacion.md)).

## Reglas para escribir pruebas

- Cada prueba cita la PA que cubre: `Criterios: PA-C01-004A` en el docblock de PHPUnit y la etiqueta `@pa_c01_004` en el escenario Behat.
- Toda PA tiene su caso A (positivo) y B (rechazo). Las pruebas de permisos recorren la matriz por acto, función y situación, con casos negativos.
- Concurrencia: una escritura con revisión vieja se rechaza (RN-023).
- Clases de prueba `final`, con `@covers` en docblock y el atributo `#[CoversClass]` o `#[CoversNothing]` (PHPUnit 9.6 en 4.5, 11.5 en 5.3).
- Datos ficticios del canon de `docs/prototipos/README.md`.

## Antes de abrir la PR

En local se puede adelantar `phpcs --standard=moodle-extra` y `php -l`. La CI es la única evidencia que cuenta.

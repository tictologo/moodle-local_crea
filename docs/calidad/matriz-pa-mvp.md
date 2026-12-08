# Matriz de pruebas de aceptación del MVP 0.5.0

Actualizada en S21 (8 dic 2026); PA-X-002B, PA-X-003A/B y PA-X-005A/B con la evidencia de la CI de la PR 30. Cada PA de las fichas de etapa 0 a 3 (incluidas C07 y PA-X-006) con las pruebas que la citan (`Criterios:` en PHPUnit, `@pa_…` o el ID en el escenario Behat). La evidencia de ejecución es la CI de la PR 29 (S20) en las cuatro celdas (4.5 y 5.3, PostgreSQL y MariaDB) más `syllabus-contract`. En 97c04db PHPUnit pasó (235 pruebas) y dos escenarios Behat fallaron (PA-C03-003B y PA-X-006A); se corrigieron en el commit siguiente (S20-6), que añade además 2 pruebas PHPUnit (237). La PR no se fusiona sin esa CI en verde.

Estados: **Cubierta** (caso con prueba automatizada que pasa), **Parcial** (cubierta hasta lo que el MVP incluye), **Pendiente** (sesión indicada).

## Etapa 0 · Base segura

| PA | PHPUnit | Behat | Estado | Nota |
| --- | --- | --- | --- | --- |
| PA-X-001A | `access_matrix_test`, `act_log_test`, `enablement_service_test`, `scope_cli_test`, `hook_callbacks_test`, `provider_test` | — | Cubierta |  |
| PA-X-001B | `access_denial_test`, `access_matrix_test`, `assignment_service_test`, `availability_service_test`, `calendar_service_test`, `enablement_service_test`, `file_access_test`, `gateway_syllabus_test`, `hook_callbacks_test`, `inbox_views_test`, `initiative_form_test`, `project_service_test`, `scope_cli_test`, `sync_service_test` | — | Cubierta |  |
| PA-X-002A | `snapshot_test` | — | Cubierta |  |
| PA-X-002B | `assignment_service_test`, `process_test`, `decision_forms_test`, `enablement_service_test`, `initiative_form_test`, `project_service_test`, `snapshot_test`, `sync_service_test` | — | Cubierta |  |
| PA-X-003A | `file_store_test`, `process_test`, `snapshot_test` | — | Cubierta | S21: fallo de la base de datos a mitad de escritura y proceso muerto con el lock (S21-3, S21-4) |
| PA-X-003B | `file_store_test`, `process_test` | — | Cubierta |  |
| PA-X-005A | `tests/upgrade/run.sh` (`state.php`, `verify.php`) | — | Cubierta | S21: `tests/upgrade/run.sh` en el job `upgrade` de la CI (cuatro celdas): instalación limpia y actualización desde S10 y S19 con expedientes ficticios (S21-1, [`actualizacion.md`](actualizacion.md)) |
| PA-X-005B | `tests/upgrade/run.sh` (`fail`, `FAIL_AT`) | — | Cubierta | S21: Syllabus no compatible y migración fallida, con recuperación al volver a ejecutar (S21-2) |
| PA-X-009A | `copy_pdf_test`, `file_access_test`, `file_store_test` | — | Cubierta |  |
| PA-X-009B | `copy_pdf_test`, `file_store_test`, `package_integrity_test`, `provider_test` | — | Cubierta |  |
| PA-X-010A | `package_integrity_test` | — | Cubierta |  |
| PA-X-010B | `package_integrity_test` | — | Cubierta |  |

## Etapa 1 · Centro de dirección

| PA | PHPUnit | Behat | Estado | Nota |
| --- | --- | --- | --- | --- |
| PA-C01-001A | `hook_callbacks_test`, `initiative_form_test`, `project_service_test`, `sync_service_test` | `centre.feature` | Cubierta |  |
| PA-C01-001B | `initiative_form_test`, `project_service_test` | `centre.feature` | Cubierta |  |
| PA-C01-002A | `hook_callbacks_test`, `initiative_form_test`, `project_service_test` | `centre.feature` | Cubierta |  |
| PA-C01-002B | `initiative_form_test`, `project_service_test` | `centre.feature` | Cubierta |  |
| PA-C01-003A | `start_service_test` | — | Cubierta |  |
| PA-C01-003B | `start_service_test` | `source_versions.feature` | Cubierta |  |
| PA-C01-004A | `access_matrix_test`, `assignment_service_test`, `decision_forms_test`, `initiative_form_test` | — | Cubierta |  |
| PA-C01-004B | `access_denial_test`, `assignment_service_test`, `decision_forms_test` | — | Cubierta |  |
| PA-C01-005A | `portfolio_test` | `centre.feature` | Cubierta |  |
| PA-C01-005B | `portfolio_test` | `centre.feature` | Cubierta |  |
| PA-C01-006A | `portfolio_test` | `centre.feature` | Cubierta |  |
| PA-C01-006B | `portfolio_test` | `centre.feature` | Cubierta |  |
| PA-C01-007A | `commitments_view_test`, `decision_forms_test`, `portfolio_test`, `schedule_service_test` | `commitments.feature` | Cubierta |  |
| PA-C01-007B | `calendar_service_test`, `commitments_view_test`, `portfolio_test`, `schedule_service_test` | `commitments.feature` | Cubierta |  |
| PA-C01-008A | `availability_service_test`, `decision_forms_test` | `decisions.feature` | Cubierta |  |
| PA-C01-008B | `availability_service_test` | `decisions.feature` | Cubierta |  |
| PA-C01-009A | `decision_forms_test`, `decision_service_test` | `decisions.feature` | Cubierta |  |
| PA-C01-009B | `decision_forms_test`, `decision_service_test` | `decisions.feature` | Cubierta |  |

## Etapa 2 · Fuente curricular y plantillas

| PA | PHPUnit | Behat | Estado | Nota |
| --- | --- | --- | --- | --- |
| PA-C02-001A | `curricular_service_test`, `source_versions_test` | `syllabus.feature` | Cubierta |  |
| PA-C02-001B | `curricular_service_test`, `source_versions_test`, `start_service_test` | `source_versions.feature`, `syllabus.feature` | Cubierta |  |
| PA-C02-002A | `curricular_service_test` | `syllabus.feature` | Cubierta |  |
| PA-C02-002B | `curricular_service_test` | `syllabus.feature` | Cubierta |  |
| PA-C02-003A | `evaluation_matrix_test`, `integrity_test`, `source_versions_test` | `source_versions.feature` | Cubierta |  |
| PA-C02-003B | `source_versions_test` | — | Cubierta |  |
| PA-C02-004A | `template_service_test` | `templates.feature` | Cubierta |  |
| PA-C02-004B | `curricular_service_test`, `template_service_test` | `templates.feature` | Cubierta |  |
| PA-C02-005A | `integrity_test`, `source_versions_test` | `source_versions.feature` | Cubierta |  |
| PA-C02-005B | `source_versions_test` | — | Cubierta |  |

## Etapa 3 · Diseño instruccional, avisos y accesibilidad

| PA | PHPUnit | Behat | Estado | Nota |
| --- | --- | --- | --- | --- |
| PA-C03-001A | `ficha_test`, `module_service_test` | `ficha.feature` | Cubierta |  |
| PA-C03-001B | `ficha_test` | `ficha.feature` | Cubierta |  |
| PA-C03-002A | `activity_service_test`, `ficha_test` | `explore.feature` | Cubierta |  |
| PA-C03-002B | `activity_service_test`, `ficha_test` | `explore.feature` | Cubierta |  |
| PA-C03-003A | `share_demonstrate_test` | `share_demonstrate.feature` | Cubierta |  |
| PA-C03-003B | `share_demonstrate_test` | `share_demonstrate.feature` | Cubierta | El escenario descarta de forma explícita el valor rechazado tras el aviso de S20-1 (corregido tras la CI de 97c04db) |
| PA-C03-004A | `evaluation_matrix_test` | `evaluation_matrix.feature` | Cubierta |  |
| PA-C03-004B | `evaluation_matrix_test`, `validation_test` | `evaluation_matrix.feature` | Cubierta |  |
| PA-C03-005A | `transversal_test`, `validation_test` | `transversal.feature`, `validation.feature` | Parcial | Parcial: la parte de construcción llega con C05 (F9) |
| PA-C03-005B | `transversal_test`, `validation_test` | `transversal.feature`, `validation.feature` | Cubierta |  |
| PA-C03-006A | `transversal_test` | `transversal.feature` | Cubierta |  |
| PA-C03-006B | `transversal_test` | `transversal.feature` | Cubierta |  |
| PA-C03-007A | `copy_pdf_test`, `integrity_test`, `validation_test` | `observations.feature`, `validation.feature` | Cubierta | Incluye el PDF de la copia fija (S20-3) |
| PA-C03-007B | `copy_pdf_test`, `integrity_test`, `observation_test`, `validation_test` | `observations.feature`, `validation.feature` | Cubierta |  |
| PA-C03-008A | `observation_test` | `observations.feature` | Cubierta |  |
| PA-C03-008B | `observation_test` | `observations.feature` | Cubierta |  |
| PA-C03-009A | `integrity_test`, `structure_test` | `structure.feature` | Cubierta |  |
| PA-C03-009B | `structure_test` | `structure.feature` | Cubierta |  |
| PA-C07-001A | `inbox_test`, `inbox_views_test` | `inbox.feature` | Cubierta |  |
| PA-C07-001B | `inbox_test` | `inbox.feature` | Cubierta |  |
| PA-C07-002A | `inbox_test` | — | Cubierta |  |
| PA-C07-002B | `calendar_inbox_test`, `inbox_test` | — | Cubierta |  |
| PA-C07-003A | `inbox_test`, `inbox_views_test` | — | Cubierta |  |
| PA-C07-003B | `inbox_test` | — | Cubierta |  |
| PA-C07-004A | `calendar_inbox_test`, `inbox_forms_test`, `inbox_views_test` | `inbox.feature` | Cubierta |  |
| PA-C07-004B | `calendar_inbox_test`, `inbox_forms_test` | `inbox.feature` | Cubierta |  |
| PA-X-006A | — | `accessibility.feature` | Cubierta | S20: axe en 30 vistas y diálogo; aviso al descartar con Cancelar, X y Esc (el escenario enfoca un campo antes de Esc, corregido tras la CI de 97c04db) |
| PA-X-006B | — | `accessibility.feature` | Cubierta | S20: defectos de contraste registrados y corregidos (S20-2) |

## Resumen

68 de 68 casos con prueba; 1 parcial (PA-C03-005A, construcción en C05). PA-X-005A/B cubiertas en S21 por el job `upgrade`.

## Recorridos integrales (documento 06)

El MVP llega a «Diseño validado». Del recorrido 1 corre el tramo iniciativa → programación → fuente adoptada → inicio → diseño → presentación → conformidades → aprobación por regla, repartido entre `centre.feature`, `syllabus.feature`, `source_versions.feature`, `validation.feature` y las pruebas PHPUnit de cada servicio. Del recorrido 3, el cambio de estructura (`structure.feature`, `structure_test`). Del 4, funciones combinadas, sustitución y suspensión (`integrity_test`, `decisions.feature`, `assignment_service_test`). Del 5, avisos y calendario (`inbox.feature`, `inbox_test`, `calendar_inbox_test`). Los tramos de recursos, semilla, construcción y recepción EV son de F8 a F10.

## Volumen

`volume_test` fija el presupuesto de consultas de la ficha, la bandeja, el calendario y los recordatorios (decisión S20-4).

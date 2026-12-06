# CREA — Paquete funcional para diseño y desarrollo

**Producto:** CREA - Gestión de la virtualización · plugin local_crea para Moodle 4.5.

**Base documental:** acuerdos aprobados y prototipo unificado V2.33. **Edición:** 1.0 · 2026-12-05.


## Encargo al agente

Construir las interfaces definitivas y desarrollar el plugin respetando requisitos, reglas y criterios de aceptación. Este paquete autoriza como referencia funcional lo aprobado; no acredita que el plugin exista o haya superado pruebas reales. No entregar una transcripción del HTML como producto terminado.

1. Leer alcance, reglas y modelo de datos/estados.
2. Revisar interfaces y el componente que se implementará.
3. Seleccionar historias con sus requisitos, reglas y pruebas vinculadas.
4. Diseñar interfaces definitivas y documentar diferencias justificadas respecto a V2.33.
5. Implementar con permisos reales y evidencias de verificación; registrar lo no resuelto.
6. Ejecutar aceptación del plugin instalado en Moodle 4.5 y piloto, conforme al plan.

## Índice

| Documento | Uso |
|---|---|
| [01 · Alcance y conceptos](01_ALCANCE_Y_CONCEPTOS.md) | Frontera de la primera versión y vocabulario. |
| [02 · Roles y reglas](02_ROLES_Y_REGLAS_TRANSVERSALES.md) | Autoridad funcional compartida y matriz de funciones. |
| [03 · Datos, estados y versiones](03_DATOS_ESTADOS_Y_VERSIONES.md) | Objetos, campos, relaciones y transiciones. |
| [04 · Interfaces](04_DISENO_DE_INTERFACES.md) | Navegación definitiva, pantallas y reconciliación del prototipo. |
| [05 · Historias](05_HISTORIAS_DE_USUARIO.md) | Trabajo por actor y resultado, con aceptación verificable. |
| [06 · Pruebas](06_PRUEBAS_DE_ACEPTACION.md) | Escenarios positivos y de rechazo para el plugin real. |
| [07 · Trazabilidad](07_TRAZABILIDAD.md) | Cobertura completa y resultado de revisión documental. |
| [08 · Implementación y entrega](08_PLAN_DE_IMPLEMENTACION_Y_ENTREGA.md) | Dependencias, condiciones de terminado e insumos institucionales. |
| [C01 · Centro de dirección](componentes/C01_CENTRO_DE_DIRECCION.md) | Organizar la demanda, los responsables y los compromisos generales, sin duplicar la operación del curso. |
| [C02 · Syllabus y plantillas](componentes/C02_SYLLABUS_Y_PLANTILLAS.md) | Adoptar una fuente curricular verificable y estructuras institucionales versionadas. |
| [C03 · Diseño instruccional](componentes/C03_DISENO_INSTRUCCIONAL.md) | Diseñar módulos y entregables transversales, con revisiones por objeto y versión. |
| [C04 · Recursos, guiones y producción](componentes/C04_RECURSOS_GUIONES_Y_PRODUCCION.md) | Conectar la intención educativa con necesidades, guiones, producción externa y productos aceptados. |
| [C05 · Semilla y construcción Moodle](componentes/C05_SEMILLA_Y_CONSTRUCCION_MOODLE.md) | Construir progresivamente sobre un curso restringido, con inventario, correspondencias y control de discrepancias. |
| [C06 · Validación, entrega y recepción EV](componentes/C06_VALIDACION_ENTREGA_Y_RECEPCION_EV.md) | Consolidar conformidades, encargar revisión técnica y cerrar mediante recepción nominal y versionada. |
| [C07 · Notificaciones y calendario](componentes/C07_NOTIFICACIONES_Y_CALENDARIO.md) | Hacer visibles las acciones pendientes y avisar por eventos y vencimientos según calendario institucional. |

## Fuente y precedencia

Base: acuerdos expresos de este chat y del chat de diseño anterior, consolidados antes de documentar; referencia de interfaz [virtualizacion_v2_33.html](../virtualizacion_v2_33.html). Identidad técnica: local_crea. Nombre visible: CREA - Gestión de la virtualización. Fecha de esta edición: 2026-12-05, America/Bogota.

SHA-256 del HTML base: e875e27f3e6c60306d54106fafa7f1d140845b6e5404902112b0fa4fec9c57a5.

Precedencia: acuerdo aprobado → requisito/regla documentado que lo desarrolla → historia y prueba → interfaz definitiva → ejemplo del prototipo. Si documentos normativos discrepan, registrar la contradicción; no escoger silenciosamente. Los detalles derivados organizan lo aprobado, no crean nuevos roles, porcentajes de capacidad ni políticas de retención.

V2.33 es una referencia navegable con datos, acciones y almacenamiento locales simulados. Sus pruebas previas solo acreditan comprobaciones del prototipo, no de permisos, archivos, correos, generación, concurrencia o recuperación del plugin real. Ver diferencias explícitas en el documento 04.

## Identificación y mantenimiento

- RF-Cxx-nnn: requisito de componente; RN-nnn: regla transversal; HU-Cxx-nnn: historia; UI-Cxx-nnn: interfaz/recorrido; PA-Cxx-nnnA/B: aceptación positiva/rechazo.
- RF-X/HU-X/PA-X: condiciones transversales del sistema; el equipo técnico citado no constituye un quinto rol funcional de CREA.
- Conservar identificadores al modificar redacción; nueva obligación recibe nuevo identificador y relación de impacto.
- No duplicar reglas: citar RN y mantener la definición única. Cada cambio aprobado debe actualizar relaciones, historia, interfaz y pruebas afectadas.
- No exigir buscar conversaciones para ejecutar lo especificado aquí. Parámetros institucionales por aportar están enumerados en 08 y no se rellenan con los ejemplos.

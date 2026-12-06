# Alcance y conceptos

**Producto:** CREA - Gestión de la virtualización · plugin local_crea para Moodle 4.5.

**Base documental:** acuerdos aprobados y prototipo unificado V2.33. **Edición:** 1.0 · 2026-12-05.


## Resultado esperado

Gestionar la virtualización departamental desde el registro de la demanda hasta la recepción conforme interna por Experiencia Virtual, manteniendo responsabilidad del DI y evidencias de cada decisión. Incluye planificación macro desde la primera versión y operación de cada curso, sin duplicarlas.

## Dentro de la primera versión

- **C01 — Centro de dirección:** Organizar la demanda, los responsables y los compromisos generales, sin duplicar la operación del curso. [Especificación](componentes/C01_CENTRO_DE_DIRECCION.md).
- **C02 — Syllabus y plantillas:** Adoptar una fuente curricular verificable y estructuras institucionales versionadas. [Especificación](componentes/C02_SYLLABUS_Y_PLANTILLAS.md).
- **C03 — Diseño instruccional:** Diseñar módulos y entregables transversales, con revisiones por objeto y versión. [Especificación](componentes/C03_DISENO_INSTRUCCIONAL.md).
- **C04 — Recursos, guiones y producción:** Conectar la intención educativa con necesidades, guiones, producción externa y productos aceptados. [Especificación](componentes/C04_RECURSOS_GUIONES_Y_PRODUCCION.md).
- **C05 — Semilla y construcción Moodle:** Construir progresivamente sobre un curso restringido, con inventario, correspondencias y control de discrepancias. [Especificación](componentes/C05_SEMILLA_Y_CONSTRUCCION_MOODLE.md).
- **C06 — Validación, entrega y recepción EV:** Consolidar conformidades, encargar revisión técnica y cerrar mediante recepción nominal y versionada. [Especificación](componentes/C06_VALIDACION_ENTREGA_Y_RECEPCION_EV.md).
- **C07 — Notificaciones y calendario:** Hacer visibles las acciones pendientes y avisar por eventos y vencimientos según calendario institucional. [Especificación](componentes/C07_NOTIFICACIONES_Y_CALENDARIO.md).

Además: cuatro funciones con control real de acceso, asignaciones, historial, versiones, cambios/excepciones, calendario y fechas, custodia de archivos y recuperación del expediente. Incluye las tres ampliaciones finales: experto + líder con decisiones separadas; publicación/retiro/adopción de versiones de plantillas; cambio controlado de estructura con contenido existente.

## Fuera del alcance inicial

- Repositorio institucional de consulta/reutilización general, catalogación y publicación como producto independiente: segunda fase. Los archivos y recursos del expediente sí son obligatorios ahora.
- Integración Apolo y perfiles propios de productores/productor ejecutivo: posteriores. Ahora DI registra información externa con autoría de informante diferenciada.
- Entrega posterior al cliente y apertura real de oferta/matrícula: fuera de CREA. El curso de construcción sigue restringido.
- Constructor libre de plantillas, editor integrado de guiones, importación automática de syllabus, catálogo/restauración automática de semillas y migración automática de contenido entre cursos: no exigidos en versión inicial.
- Nuevas tipologías diagnósticas de Explora, resumen diario, control de asistencia, ranking de personas y cálculo automático de esfuerzo/capacidad por horas académicas: no forman parte del alcance aprobado.
- Depuración automática por antigüedad: excluida hasta política institucional expresa.

## Glosario operativo

| Concepto | Definición |
|---|---|
| Iniciativa | Demanda guardada aún sin programación; puede estar incompleta. No es inicio del ciclo operativo. |
| Proyecto | Unidad de responsabilidad, alcance, compromisos, asignaciones y expediente de virtualización. |
| Curso/semilla Moodle | Entorno restringido de construcción preparado externamente y vinculado al proyecto, con identidad propia. |
| Curso completo / vista integral | Entregables transversales y consolidación del curso, no un módulo artificial. |
| DI | Diseñador instruccional asignado, director del proyecto y responsable hasta la entrega final. |
| Experto | Persona asignada que observa/valida disciplina sin editar diseño. |
| Supervisor | Líder designado para validar pedagogía y autorizar lo institucional de ese proyecto. Consulta departamental no sustituye designación. |
| EV | Experiencia Virtual; revisión técnica final, ajustes técnicos compatibles y recepción interna mediante encargo nominal. |
| Syllabus | Documento institucional aprobado de origen curricular, acompañado por transcripción estructurada y versión adoptada. |
| Plantilla | Estructura institucional versionada preparada por desarrollo, publicada por líder y adoptada por proyecto. |
| Necesidad | Requerimiento educativo de un recurso, todavía no necesariamente autorizado ni producido. |
| Recurso / utilización | Pieza con identidad estable / relación específica de esa pieza con curso, módulo, actividad o página y versión. |
| Guion autorizado | Copia fija aprobada y adoptada para producción, distinta de un borrador o candidata. |
| Candidato | Archivo o versión recibida que aún no implica aceptación del DI. |
| Conformidad | Decisión expresa de actor competente sobre objeto y versión determinados. |
| Verificación de montaje | Comprobación de correspondencia de Moodle con el diseño, distinta de diseñar y generar. |
| Bloqueo localizado | Impedimento sobre un objeto/versión y sus dependencias; permite trabajo independiente. |
| Impedimento del proyecto | Condición declarada que impide un avance general, distinta de suspensión institucional. |
| Pendiente / aviso / recordatorio | Acción de negocio sin resolver / noticia de evento / seguimiento de una acción pendiente. |
| Compromiso general | Fecha prevista de recepción conforme por EV, autorizada por líder. |
| Horas académicas | Dedicación de aprendizaje del curso; no esfuerzo de producción o virtualización. |
| Recibido conforme | Cierre interno por EV de una revisión presentada por DI; no publicación comercial ni oferta real. |

## Fuentes y alcance de la aprobación

Esta edición consolida la base funcional aprobada antes de diseñar el centro, las decisiones del centro aceptadas en este chat y las correcciones/recorridos hasta V2.33. Los archivos de prototipos anteriores no son autoridad sobre acuerdos posteriores. Se recuperaron las reglas anteriores de acceso, semilla, operación, producción, cambios, notificaciones y doce controles EV; quedan explicitadas aquí sin exigir leer el historial.

Los datos de ejemplo —personas, cursos, fechas, pesos ilustrativos de progreso, nombres de paquetes, referencias de documentos y evidencias— permiten probar navegación; no son valores institucionales de producción. Las especificaciones de interfaz describen comportamiento que debe conservarse, no obligan a reutilizar el HTML, su estado local ni su arquitectura.

# C05 — Semilla y construcción Moodle

**Producto:** CREA - Gestión de la virtualización · plugin local_crea para Moodle 4.5.

**Base documental:** acuerdos aprobados y prototipo unificado V2.33. **Edición:** 1.0 · 2026-12-05.

**Propósito:** Construir progresivamente sobre un curso restringido, con inventario, correspondencias y control de discrepancias.

**Actores:** DI y líder para autorizaciones institucionales.

**Interfaces:** UI-C05-001, UI-C05-002, UI-C05-003. [Catálogo](../04_DISENO_DE_INTERFACES.md).

## Requisitos funcionales

<a id="rf-c05-001"></a>
### RF-C05-001 — Vincular semilla compatible

Curso creado/restaurado fuera de CREA; mostrar identidad/categoría/formato y verificar compatibilidad institucional, permisos, restricción efectiva, sin oferta ni entregas/intentos/calificaciones reales y sin otro proyecto activo asociado. Permitir diseño previo. Registrar selección/comprobación/inventario/confirmación DI; vincular no modifica curso.

**Reglas:** [RN-002](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-002), [RN-008](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-008), [RN-024](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-024), [RN-025](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-025), [RN-026](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-026).

**Historia:** [HU-C05-001](../05_HISTORIAS_DE_USUARIO.md#hu-c05-001). **Interfaz:** [UI-C05-001](../04_DISENO_DE_INTERFACES.md#ui-c05-001). **Pruebas:** [PA-C05-001A](../06_PRUEBAS_DE_ACEPTACION.md#pa-c05-001a), [PA-C05-001B](../06_PRUEBAS_DE_ACEPTACION.md#pa-c05-001b).

<a id="rf-c05-002"></a>
### RF-C05-002 — Inventariar y asociar elementos existentes

Inventario previo de secciones/actividades/recursos. Conservar institucionales sin contarlos como entregables; reutilizar con asociación explícita a objeto del diseño; revisar antes de reutilizar mantiene pendiente; retirar exige decisión/ejecución/comprobación, sin borrado automático. Nombre no basta para equivalencia.

**Reglas:** [RN-010](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-010), [RN-012](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-012), [RN-025](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-025), [RN-027](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-027).

**Historia:** [HU-C05-002](../05_HISTORIAS_DE_USUARIO.md#hu-c05-002). **Interfaz:** [UI-C05-001](../04_DISENO_DE_INTERFACES.md#ui-c05-001). **Pruebas:** [PA-C05-002A](../06_PRUEBAS_DE_ACEPTACION.md#pa-c05-002a), [PA-C05-002B](../06_PRUEBAS_DE_ACEPTACION.md#pa-c05-002b).

<a id="rf-c05-003"></a>
### RF-C05-003 — Generar y actualizar progresivamente

Publicación muestra módulos y componentes transversales, requisitos, origen y acciones generar/actualizar/verificar. Previsualizar nuevos/reutilizados/cambios/conflictos. Generar lecciones/páginas y foro/tarea/cuestionario según diseño y componentes institucionales, mediante asociaciones estables. Repetición no duplica; interrupción permite reanudar. No sobrescribir contenido nativo sin decisión.

**Reglas:** [RN-002](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-002), [RN-023](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-023), [RN-025](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-025), [RN-026](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-026), [RN-027](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-027).

**Historia:** [HU-C05-003](../05_HISTORIAS_DE_USUARIO.md#hu-c05-003). **Interfaz:** [UI-C05-002](../04_DISENO_DE_INTERFACES.md#ui-c05-002). **Pruebas:** [PA-C05-003A](../06_PRUEBAS_DE_ACEPTACION.md#pa-c05-003a), [PA-C05-003B](../06_PRUEBAS_DE_ACEPTACION.md#pa-c05-003b).

<a id="rf-c05-004"></a>
### RF-C05-004 — Completar y verificar montaje

Permitir abrir elemento Moodle asociado para completar contenido/configuración según diseño y permisos. CREA mantiene fuente de especificación, no copia divergente. Verificar exige construcción/contenido/diseño/recursos vigentes y ausencia de bloqueos aplicables; incluye transversales. Curso construido no queda aprobado automáticamente.

**Reglas:** [RN-002](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-002), [RN-008](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-008), [RN-025](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-025), [RN-026](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-026), [RN-027](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-027).

**Historia:** [HU-C05-004](../05_HISTORIAS_DE_USUARIO.md#hu-c05-004). **Interfaz:** [UI-C05-002](../04_DISENO_DE_INTERFACES.md#ui-c05-002). **Pruebas:** [PA-C05-004A](../06_PRUEBAS_DE_ACEPTACION.md#pa-c05-004a), [PA-C05-004B](../06_PRUEBAS_DE_ACEPTACION.md#pa-c05-004b).

<a id="rf-c05-005"></a>
### RF-C05-005 — Detectar discrepancias Moodle

Comprobar al menos antes de generar, actualizar y presentar a validación final. Cambios normales de contenido previsto no obligan reconstrucción; eliminación/sustitución/configuración relevante del asociado genera discrepancia. Explicar origen/alcance, decisión y revisión requerida. No recrear borrado ni aprobar modificación externa automáticamente.

**Reglas:** [RN-011](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-011), [RN-023](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-023), [RN-025](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-025), [RN-027](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-027).

**Historia:** [HU-C05-005](../05_HISTORIAS_DE_USUARIO.md#hu-c05-005). **Interfaz:** [UI-C05-002](../04_DISENO_DE_INTERFACES.md#ui-c05-002). **Pruebas:** [PA-C05-005A](../06_PRUEBAS_DE_ACEPTACION.md#pa-c05-005a), [PA-C05-005B](../06_PRUEBAS_DE_ACEPTACION.md#pa-c05-005b).

<a id="rf-c05-006"></a>
### RF-C05-006 — Cambiar curso semilla tras construcción

Antes de generar/asociar, DI corrige vínculo con registro. Después de construcción/asociación exige líder y revisión de correspondencias; no migración automática entre cursos en primera versión. Revisar exclusividad y condiciones del nuevo curso, no heredar aprobaciones por equivalencia nominal.

**Reglas:** [RN-003](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-003), [RN-007](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-007), [RN-011](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-011), [RN-025](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-025), [RN-027](../02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-027).

**Historia:** [HU-C05-006](../05_HISTORIAS_DE_USUARIO.md#hu-c05-006). **Interfaz:** [UI-C05-003](../04_DISENO_DE_INTERFACES.md#ui-c05-003). **Pruebas:** [PA-C05-006A](../06_PRUEBAS_DE_ACEPTACION.md#pa-c05-006a), [PA-C05-006B](../06_PRUEBAS_DE_ACEPTACION.md#pa-c05-006b).

## Construcción real esperada

La institución prepara/restaura semilla fuera de CREA. Verificar visibilidad/restricciones y actividad académica efectiva; una fecha futura no prueba acceso restringido. Si existen intentos/entregas/calificaciones reales, bloquear vinculación y pedir copia adecuada; nunca reiniciar o borrar datos académicos.

DI puede diseñar antes de vincular; antes de generación son obligatorios vínculo, inventario y asociaciones/comprobaciones pertinentes. Conservar identidad gráfica/avisos no los convierte en entregables aprobados. Retirar elemento del curso final es una decisión pendiente de ejecución/comprobación, no una eliminación automática al marcar opción.

Antes de cada generación/actualización mostrar qué se crea, reutiliza, cambia o requiere decisión. Usar mecanismos compatibles de Moodle elegidos por desarrollo y comprobar reanudación/idempotencia. No prescribir nombres de funciones/API sin validación técnica del entorno. El HTML no realiza esas operaciones.

Discrepancias se comprueban al menos antes de generar, actualizar y presentar a EV. El DI completa en Moodle los elementos vinculados; cambio de configuración o supresión no equivale a aprobación y no causa recreación silenciosa. Tras construcción, cambio de curso requiere supervisor y revisión de asociaciones, sin migración automática inicial.

## Dependencias, excepciones y terminado

Consultar [modelo/estados](../03_DATOS_ESTADOS_Y_VERSIONES.md), [trazabilidad](../07_TRAZABILIDAD.md) y [plan](../08_PLAN_DE_IMPLEMENTACION_Y_ENTREGA.md). Para cada RF, diseñar comportamiento completo de consulta, edición autorizada, datos faltantes, bloqueo localizado, estado suspendido/cancelado/cerrado, pérdida de asignación y versión obsoleta. No cerrar componente solo por tener pantallas: ejecutar historias y pruebas vinculadas con permisos reales, archivos/cursos pertinentes e historial conservado. Cualquier parámetro institucional faltante se registra según 08 sin inventarlo.

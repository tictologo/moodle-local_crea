# Plan de implementación y entrega

**Producto:** CREA - Gestión de la virtualización · plugin local_crea para Moodle 4.5.

**Base documental:** acuerdos aprobados y prototipo unificado V2.33. **Edición:** 1.0 · 2026-12-05.


## Responsabilidad y frontera técnica

Desarrollar un único plugin local_crea compatible con Moodle 4.5 institucional. Los componentes C01…C07 organizan funcionalidad y dependencias, no requieren siete plugins. El equipo técnico selecciona arquitectura, capacidades/contextos, esquema de datos, manejo de archivos, tareas, operaciones Moodle, transacciones y respaldo con mecanismos compatibles; documentar decisiones sin modificar reglas de negocio.

No se incluye código del plugin en esta entrega. El prototipo no define arquitectura de servidor ni garantiza sus controles. Verificar documentación oficial y dependencias del entorno al elegir mecanismos técnicos, sin trasladar al usuario decisiones de implementación rutinarias.

## Requisitos transversales de implementación y aceptación

<a id="rf-x-001"></a>
### RF-X-001 — Control de acceso completo

El plugin debe controlar permisos y asignaciones en peticiones, consultas, descargas y Moodle, protegiendo formularios y contenido introducido. No depender del selector de rol de la demo ni del conocimiento de URL.

**Reglas:** [RN-002](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-002), [RN-003](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-003), [RN-004](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-004), [RN-005](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-005), [RN-008](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-008), [RN-009](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-009). **Historia:** [HU-X-001](05_HISTORIAS_DE_USUARIO.md#hu-x-001). **Pruebas:** [PA-X-001A](06_PRUEBAS_DE_ACEPTACION.md#pa-x-001a), [PA-X-001B](06_PRUEBAS_DE_ACEPTACION.md#pa-x-001b).

<a id="rf-x-002"></a>
### RF-X-002 — Concurrencia y versión vigente

Las operaciones críticas deben detectar cambios concurrentes y conservar transacciones coherentes entre datos, archivos y actos. Rechazar aprobación o aplicación de estructura basada en versión sustituida.

**Reglas:** [RN-010](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-010), [RN-023](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-023), [RN-027](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-027). **Historia:** [HU-X-002](05_HISTORIAS_DE_USUARIO.md#hu-x-002). **Pruebas:** [PA-X-002A](06_PRUEBAS_DE_ACEPTACION.md#pa-x-002a), [PA-X-002B](06_PRUEBAS_DE_ACEPTACION.md#pa-x-002b).

<a id="rf-x-003"></a>
### RF-X-003 — Recuperación tras interrupciones

Cargas y generación deben identificar completado/pendiente/fallido, no mostrar éxito prematuro y permitir reintento recuperable, manteniendo asociaciones e integridad.

**Reglas:** [RN-010](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-010), [RN-018](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-018), [RN-023](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-023), [RN-025](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-025). **Historia:** [HU-X-003](05_HISTORIAS_DE_USUARIO.md#hu-x-003). **Pruebas:** [PA-X-003A](06_PRUEBAS_DE_ACEPTACION.md#pa-x-003a), [PA-X-003B](06_PRUEBAS_DE_ACEPTACION.md#pa-x-003b).

<a id="rf-x-004"></a>
### RF-X-004 — Respaldo y restauración integral

La solución de respaldo debe recuperar expediente CREA, archivos, autores, decisiones, versiones y vínculos del curso. Probar restauración separada y correspondencia de identificadores; el backup del curso solo no es evidencia suficiente.

**Reglas:** [RN-007](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-007), [RN-010](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-010), [RN-019](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-019), [RN-025](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-025). **Historia:** [HU-X-004](05_HISTORIAS_DE_USUARIO.md#hu-x-004). **Pruebas:** [PA-X-004A](06_PRUEBAS_DE_ACEPTACION.md#pa-x-004a), [PA-X-004B](06_PRUEBAS_DE_ACEPTACION.md#pa-x-004b).

<a id="rf-x-005"></a>
### RF-X-005 — Instalación y actualización Moodle 4.5

Instalar y actualizar local_crea en Moodle 4.5 con tema, formato, semilla y complementos institucionales reales. Entregar configuración, cambios de versión, operación y recuperación; no comenzar con datos ficticios por defecto en producción.

**Reglas:** [RN-008](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-008), [RN-019](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-019), [RN-024](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-024), [RN-025](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-025). **Historia:** [HU-X-005](05_HISTORIAS_DE_USUARIO.md#hu-x-005). **Pruebas:** [PA-X-005A](06_PRUEBAS_DE_ACEPTACION.md#pa-x-005a), [PA-X-005B](06_PRUEBAS_DE_ACEPTACION.md#pa-x-005b).

<a id="rf-x-006"></a>
### RF-X-006 — Accesibilidad y continuidad de edición

Validar navegación por teclado/foco, nombres de controles, mensajes y estados no solo por color, pantallas estrechas y advertencias ante navegación/caducidad con texto pendiente. Incluir modal y tablas extensas.

**Reglas:** [RN-030](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-030). **Historia:** [HU-X-006](05_HISTORIAS_DE_USUARIO.md#hu-x-006). **Pruebas:** [PA-X-006A](06_PRUEBAS_DE_ACEPTACION.md#pa-x-006a), [PA-X-006B](06_PRUEBAS_DE_ACEPTACION.md#pa-x-006b).

<a id="rf-x-007"></a>
### RF-X-007 — Rendimiento y dimensionamiento

Probar proyectos/usuarios concurrentes/documentos representativos y límites efectivos de archivos. Acordar objetivos medibles según infraestructura antes de pruebas; no inventar valores de capacidad o tiempos como acuerdos ya aprobados.

**Reglas:** [RN-015](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-015), [RN-018](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-018), [RN-019](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-019). **Historia:** [HU-X-007](05_HISTORIAS_DE_USUARIO.md#hu-x-007). **Pruebas:** [PA-X-007A](06_PRUEBAS_DE_ACEPTACION.md#pa-x-007a), [PA-X-007B](06_PRUEBAS_DE_ACEPTACION.md#pa-x-007b).

<a id="rf-x-008"></a>
### RF-X-008 — Piloto y aceptación de producción

Realizar piloto con al menos dos cursos de distinta complejidad y los cuatro roles. Líder acepta funcionalmente con usuarios; equipo técnico confirma instalación/operación/recuperación. Cero defectos críticos de acceso, pérdida, aprobación o flujo esencial; menores con responsable y tratamiento.

**Reglas:** [RN-008](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-008), [RN-019](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-019), [RN-024](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-024), [RN-030](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-030). **Historia:** [HU-X-008](05_HISTORIAS_DE_USUARIO.md#hu-x-008). **Pruebas:** [PA-X-008A](06_PRUEBAS_DE_ACEPTACION.md#pa-x-008a), [PA-X-008B](06_PRUEBAS_DE_ACEPTACION.md#pa-x-008b).

<a id="rf-x-009"></a>
### RF-X-009 — Conservación y corrección de evidencias

Impedir sobreescritura/eliminación ordinaria de archivos y actos formales; permitir retirar borrador no citado y corregir evidencia con antecedente. No depuración por antigüedad hasta política aprobada.

**Reglas:** [RN-007](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-007), [RN-010](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-010), [RN-018](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-018), [RN-019](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-019). **Historia:** [HU-X-009](05_HISTORIAS_DE_USUARIO.md#hu-x-009). **Pruebas:** [PA-X-009A](06_PRUEBAS_DE_ACEPTACION.md#pa-x-009a), [PA-X-009B](06_PRUEBAS_DE_ACEPTACION.md#pa-x-009b).

<a id="rf-x-010"></a>
### RF-X-010 — Integridad del paquete funcional

Antes de implementar, reconciliar cada diferencia entre acuerdos y V2.33 usando este paquete. Ninguna abreviación ni dato ficticio del HTML autoriza omitir una regla o imponer un valor institucional no confirmado.

**Reglas:** [RN-001](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-001), [RN-024](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-024), [RN-029](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-029). **Historia:** [HU-X-010](05_HISTORIAS_DE_USUARIO.md#hu-x-010). **Pruebas:** [PA-X-010A](06_PRUEBAS_DE_ACEPTACION.md#pa-x-010a), [PA-X-010B](06_PRUEBAS_DE_ACEPTACION.md#pa-x-010b).

## Orden recomendado por dependencias

| Entrega | Resultado revisable | Dependencias y comprobación |
|---|---|---|
| 1. Base de seguridad y expediente | Ámbitos/asignaciones, compatibilidad, identidades, versiones, archivos y actos auditables; diseño definitivo de navegación | RN y RF-X; ninguna pantalla concede permisos por selector demo. |
| 2. Origen y programación | Centro con tres vistas/cuatro indicadores, iniciativas, mínimos, asignaciones/fechas y decisiones | C01 con infraestructura común. Inicio real depende de adopción C02; no simular requisito faltante. |
| 3. Fuente curricular/plantillas | Registro, archivo/aprobación de origen, adopciones y publicación/retiro versionados | C02; puede completarse en paralelo conceptual a diseño, pero no iniciar sin fuente adoptada. |
| 4. Diseño y cambios | Módulos/transversales, evaluación 80/20, guía, necesidades, presentación/validaciones/observaciones, estructura | C03 con C01/C02; interfaces originales preservadas. Cambios de estructura conectan inventario C05 y recursos C04. |
| 5. Guiones y producción manual | Inventario, autorizaciones por diseño, copias fijas, avances/candidatos/aceptación y cuatro excepciones | C04/C03; no depender de Apolo ni repositorio. |
| 6. Construcción y correspondencias | Semilla real, inventario, generación/actualización recuperable, verificación y discrepancias | C05/C02/C03/C04; identificar formato/complementos y comprobar permisos Moodle. |
| 7. Cierre interno | Calidad, aprobación supervisor, encargo EV, doce controles, ajustes, entrega DI, recepción y reapertura | C06 con verificaciones previas vigentes; no abrir oferta/cliente. |
| 8. Seguimiento institucional | Bandeja/avisos/calendario y escalamiento correcto conectados a eventos reales | C07 transversal: incorporar eventos desde primeras entregas, no posponer trazabilidad hasta final. |
| 9. Aceptación del producto | Pruebas reales, recuperación, instalación/actualización, accesibilidad, rendimiento y piloto | Todos componentes, PA-X y recorridos completos de 06. |

Este orden es de implementación sugerido, no una nueva prioridad de negocio aprobada ni autorización para omitir componentes en la primera versión. Mantener cada entrega instalable/revisable y sus datos de prueba identificados.

## Definición de terminado por historia

1. Interfaz definitiva cubre recorrido normal, vacío/incompleto, no autorizado, bloqueo y error recuperable; referencias UI actualizadas.
2. Requisito y reglas implementados en servidor y persistencia, con permisos por contexto/asignación/etapa y evidencias versionadas.
3. Pruebas A y B vinculadas ejecutadas en plugin, con resultado/evidencia y versión. Repetir pruebas afectadas al corregir fallos; no añadir pruebas que solo repitan la implementación sin verificar resultados.
4. Datos/archivos/vínculos no se pierden en concurrencia, sustitución o interrupción pertinentes; avisos y pendientes conectados al acto real.
5. No introducir alcance futuro, datos ficticios, sobrescritura formal ni aprobación por silencio. Documentación/trazabilidad coherentes con entrega.

## Condiciones para producción

- Todos escenarios obligatorios de 06 aprobados con evidencia en Moodle 4.5 institucional, incluidos positivos y rechazos.
- Cero defectos críticos abiertos de acceso indebido, pérdida de información, aprobación/recepción incorrecta o bloqueo de flujo esencial.
- Menores admitidos solo identificados, con responsable y tratamiento previsto, sin afectar las condiciones anteriores.
- Piloto de al menos dos cursos distintos con DI, experto, supervisor y EV, incluyendo reutilización y devolución/ajuste/recepción.
- Líder emite aceptación funcional sustentada con usuarios; equipo técnico confirma instalación, operación y recuperación. Actos distintos de la recepción EV de cada curso.
- Entregar instrucciones reales de instalación/configuración, actualización, operación de avisos, respaldo/restauración y atención de incidencias; no copiar instrucciones ficticias del HTML.

## Insumos institucionales por aportar y validar

Son datos de implantación ya reconocidos, no permisos para inventar reglas ni nuevas funcionalidades. El agente puede implementar el mecanismo con muestras de prueba claramente señaladas; producción requiere valores reales.

| Insumo | Responsable de aportar/confirmar | Uso y condición |
|---|---|---|
| Ámbitos, personas habilitadas y supervisor de cada proyecto | Institución/líder | Acceso, compatibilidad y autorización. No codificar Marta/Natalia u otras personas demo como permisos. |
| Semilla institucional, formato, tema y complementos | Institución y equipo técnico | Compatibilidad de construcción y pruebas Moodle. No asumir que todo formato admite igual estructura. |
| Archivos y contenidos oficiales de familia de plantillas; paquetes/versiones | Institución + desarrollo | Publicación por líder; paquete real identificable. Las versiones de ejemplo no certifican aprobación institucional. |
| Catálogo de tipologías y campos exigibles por recurso/guion; fuentes editables requeridas | Institución/líder | Aplicar caracterización y revisiones según tipo, sin convertir catálogo demo en regla universal. |
| Calendario aplicable y cierres | Líder | Calcular avisos con America/Bogota; no depender de lista externa automática de festivos. |
| Formatos autorizados, límites efectivos, almacenamiento/ubicaciones institucionales | Institución + equipo técnico | Referencia inicial 50/250 MB validada frente a capacidad de Moodle/infraestructura. |
| Política de conservación futura | Institución | Hasta entonces conservar, sin depuración automática. No bloquea desarrollo inicial del expediente. |
| Canales/eventos configurados y operación de correo/tareas | Institución + equipo técnico | Configurar sin resumen diario; comprobar envíos y destinatarios efectivos. |
| Atribuciones nominales de participantes EV en el encargo | Responsable institucional del encargo | Registrar explícitamente intervención/recepción, sin inferir privilegios por pertenecer a EV. Mantener responsable nominal y prohibición de autorrecepción. |
| Volumen, concurrencia y objetivos de respuesta | Equipo técnico + institución | Acordar métricas antes de PA-X-007, sin umbrales inventados. |
| Credenciales/cuentas y cursos de piloto autorizados | Institución + equipo técnico | Dos cursos y pruebas de permisos/funcionamiento sin afectar oferta real. |

Las especificaciones funcionales del paquete no dependen de conocer nombres personales ni valores productivos ahora. Si un insumo altera una regla aprobada —no solo la configura— registrar propuesta e impacto para revisión antes de implementarlo.

## Registro de decisiones técnicas y cambios posteriores

El agente debe dejar por cada decisión: problema, alternativas pertinentes, opción y motivo, RF/RN afectados, impacto en seguridad/datos/Moodle, prueba y versión. No cambiar nombres de estados o significado de fechas por conveniencia técnica. Diferenciar una precisión técnica de una modificación funcional que requiere acuerdo.

## Instrucción breve de entrega al agente

Trabajar desde LEEME y este paquete, con V2.33 como referencia visual. Implementar por historias trazadas; conservar arquitectura de navegación y funciones del curso, reemplazando simulaciones por operaciones reales. Respetar los doce controles EV, supervisor por proyecto, edición exclusiva DI, incompatibilidades, versiones fijas y bloqueos localizados. Antes de declarar terminado, ejecutar aceptación real y registrar evidencia/defectos. No desarrollar repositorio ni Apolo en esta fase; no activar oferta ni entregar al cliente. No interpretar las pruebas del prototipo como aceptación del plugin.

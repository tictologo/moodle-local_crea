# Diseño de interfaces definitivas

**Producto:** CREA - Gestión de la virtualización · plugin local_crea para Moodle 4.5.

**Base documental:** acuerdos aprobados y prototipo unificado V2.33. **Edición:** 1.0 · 2026-12-05.


## Encargo de diseño

Usar [V2.33](../virtualizacion_v2_33.html) para comprender composición y recorridos, conservando herramientas modulares del original. Transformar simulaciones en estados y acciones reales; no copiar datos ficticios, almacenamiento local, nombres codificados ni permisos de demostración. Cada pantalla debe relacionarse con los RF/HU/PA de [trazabilidad](07_TRAZABILIDAD.md).

## Arquitectura de navegación

- Encabezado institucional de Moodle y título CREA - Gestión de la virtualización. Inicio por función/asignación; no ofrecer selector de persona/rol de demostración al usuario final como mecanismo de permisos.
- Líder: Centro de dirección con Proyectos, Compromisos y Asignaciones. Acceso a plantillas y calendario institucional, fichas y decisiones.
- DI/experto: Mis proyectos asignados; ficha y herramientas según atribuciones. EV: encargos formales asignados y antecedentes necesarios.
- Ficha: identidad/contexto, asignaciones, estado real, compromiso de recepción EV, vínculo semilla y acciones autorizadas. Cambiar proyecto y regresar conservan contexto y acceso.
- Vista integral: Resumen, Syllabus, Diseño, Producción, Publicación y Calidad. Diseño transversal con cuatro espacios. Seleccionar módulo lleva a sus herramientas contextualizadas; no perder páginas ni recursos al cambiar perspectiva.
- Avisos/pendientes llevan al objeto/versiones que requieren actuar. Si perdió acceso o cambió la versión, explicar sin filtrar datos ni permitir actuación obsoleta.

## Inventario de interfaces

<a id="ui-c01-001"></a>
### UI-C01-001 — Centro / Proyectos

**Tratamiento:** Conservar y completar.

Cuatro indicadores con origen/cálculo/corte y acceso a registros; tabla y filtros; solicitudes del líder; iniciativa/programación en pasos. Gestionar y Abrir proyecto en la misma fila; bloqueos por objeto/versión.

**Contrato:** aplicar requisitos e historias de su componente en 07; estados de carga, vacío, incompleto, no autorizado, pendiente, error y confirmación se diseñan según contexto. No inventar resultados satisfactorios para completar la pantalla.

<a id="ui-c01-002"></a>
### UI-C01-002 — Gestión, inicio y asignaciones

**Tratamiento:** Conservar y completar.

Modal de ficha/decisión; DI inicia desde su proyecto; motivo en decisiones; asignación excepcional con competencia; autor y función visibles. Dos validaciones, sin fingir dos personas.

**Contrato:** aplicar requisitos e historias de su componente en 07; estados de carga, vacío, incompleto, no autorizado, pendiente, error y confirmación se diseñan según contexto. No inventar resultados satisfactorios para completar la pantalla.

<a id="ui-c01-003"></a>
### UI-C01-003 — Compromisos e historial

**Tratamiento:** Conservar.

Solicitada/original/vigente diferenciadas, situación e Historial en columna propia con Consultar; grupos activos/suspendidos/recibidos/cancelados.

**Contrato:** aplicar requisitos e historias de su componente en 07; estados de carga, vacío, incompleto, no autorizado, pendiente, error y confirmación se diseñan según contexto. No inventar resultados satisfactorios para completar la pantalla.

<a id="ui-c01-004"></a>
### UI-C01-004 — Asignaciones y disponibilidad

**Tratamiento:** Conservar.

Una tarjeta/fila de ancho completo por persona; declaración, declarante, registrador y actualización legibles; listado de proyectos; sin gráfico de ocupación inventado.

**Contrato:** aplicar requisitos e historias de su componente en 07; estados de carga, vacío, incompleto, no autorizado, pendiente, error y confirmación se diseñan según contexto. No inventar resultados satisfactorios para completar la pantalla.

<a id="ui-c02-001"></a>
### UI-C02-001 — Syllabus y adopciones

**Tratamiento:** Completar.

Carga de archivo real y registro curricular manual, ausencia/complemento, versión y adopción; navegación syllabus módulo/curso; cambio curricular y adopción de plantilla con impacto.

**Contrato:** aplicar requisitos e historias de su componente en 07; estados de carga, vacío, incompleto, no autorizado, pendiente, error y confirmación se diseñan según contexto. No inventar resultados satisfactorios para completar la pantalla.

<a id="ui-c02-002"></a>
### UI-C02-002 — Plantillas institucionales

**Tratamiento:** Conservar y completar.

Familias/paquetes reales preparados por desarrollo, revisión/publicación/retiro por líder, versiones y actos. Sin constructor libre ni migración automática.

**Contrato:** aplicar requisitos e historias de su componente en 07; estados de carga, vacío, incompleto, no autorizado, pendiente, error y confirmación se diseñan según contexto. No inventar resultados satisfactorios para completar la pantalla.

<a id="ui-c03-001"></a>
### UI-C03-001 — Ficha y selector de alcance

**Tratamiento:** Conservar.

Identidad, asignados, semilla, recepción prevista, tarjetas de módulos con tipología/horas/barra modular ilustrativa, integral, seis pestañas originales y regreso contextual.

**Contrato:** aplicar requisitos e historias de su componente en 07; estados de carga, vacío, incompleto, no autorizado, pendiente, error y confirmación se diseñan según contexto. No inventar resultados satisfactorios para completar la pantalla.

<a id="ui-c03-002"></a>
### UI-C03-002 — Diseño modular y momentos

**Tratamiento:** Conservar y completar.

Contexto/syllabus, Explora/Comparte/Demuestra, recursos/producción/validaciones/guía. Lecciones colapsadas, expansión global, secciones internas discretas y Editar directo de página.

**Contrato:** aplicar requisitos e historias de su componente en 07; estados de carga, vacío, incompleto, no autorizado, pendiente, error y confirmación se diseñan según contexto. No inventar resultados satisfactorios para completar la pantalla.

<a id="ui-c03-003"></a>
### UI-C03-003 — Diseño transversal

**Tratamiento:** Conservar y completar.

Presentación cinco páginas, evaluación desde actividades, guía consolidada y recursos generales; no duplicar fuentes editables.

**Contrato:** aplicar requisitos e historias de su componente en 07; estados de carga, vacío, incompleto, no autorizado, pendiente, error y confirmación se diseñan según contexto. No inventar resultados satisfactorios para completar la pantalla.

<a id="ui-c03-004"></a>
### UI-C03-004 — Validaciones, cambios y estructura

**Tratamiento:** Conservar y completar.

Presentación versionada, decisiones separadas, observaciones con evidencia, impacto y cambios de estructura: orden/nombre/horas/tratamiento/nuevo, autorización, aplicación y comprobación. Historial anterior accesible.

**Contrato:** aplicar requisitos e historias de su componente en 07; estados de carga, vacío, incompleto, no autorizado, pendiente, error y confirmación se diseñan según contexto. No inventar resultados satisfactorios para completar la pantalla.

<a id="ui-c04-001"></a>
### UI-C04-001 — Inventario/necesidades/usos

**Tratamiento:** Conservar y completar.

Inventario común, caracterización contextual, necesidades pendientes/autorizadas, recursos externos y múltiples utilizaciones; cancelación con resolución del uso.

**Contrato:** aplicar requisitos e historias de su componente en 07; estados de carga, vacío, incompleto, no autorizado, pendiente, error y confirmación se diseñan según contexto. No inventar resultados satisfactorios para completar la pantalla.

<a id="ui-c04-002"></a>
### UI-C04-002 — Guiones y seguimiento externo

**Tratamiento:** Completar.

Documento externo, PDF fijo/anexos, estados/candidata/autorizada, revisiones, planificación/ejecución informadas y evidencia de pausa solicitada/confirmada.

**Contrato:** aplicar requisitos e historias de su componente en 07; estados de carga, vacío, incompleto, no autorizado, pendiente, error y confirmación se diseñan según contexto. No inventar resultados satisfactorios para completar la pantalla.

<a id="ui-c04-003"></a>
### UI-C04-003 — Candidatos, aceptación y archivos

**Tratamiento:** Completar.

Archivos reales controlados, candidato/aceptado/usos, sustitución localizada, discrepancia de impacto, fuentes/atribuciones y evidencias, límites efectivos e historial.

**Contrato:** aplicar requisitos e historias de su componente en 07; estados de carga, vacío, incompleto, no autorizado, pendiente, error y confirmación se diseñan según contexto. No inventar resultados satisfactorios para completar la pantalla.

<a id="ui-c05-001"></a>
### UI-C05-001 — Selección e inventario de semilla

**Tratamiento:** Completar.

Selector real de cursos compatibles, identidad/permisos/actividad académica/exclusividad, inventario con conservar/reutilizar/revisar/retirar y confirmación de asociación.

**Contrato:** aplicar requisitos e historias de su componente en 07; estados de carga, vacío, incompleto, no autorizado, pendiente, error y confirmación se diseñan según contexto. No inventar resultados satisfactorios para completar la pantalla.

<a id="ui-c05-002"></a>
### UI-C05-002 — Publicación y correspondencias

**Tratamiento:** Completar.

Módulos/transversales, requisitos con vínculo al origen, nuevos/reutilizados/cambios/conflictos, generación/actualización por objeto, progreso recuperable, acceso Moodle y discrepancias.

**Contrato:** aplicar requisitos e historias de su componente en 07; estados de carga, vacío, incompleto, no autorizado, pendiente, error y confirmación se diseñan según contexto. No inventar resultados satisfactorios para completar la pantalla.

<a id="ui-c05-003"></a>
### UI-C05-003 — Cambio de curso vinculado

**Tratamiento:** Completar.

Solicitud, autorización tras construcción, revisión de correspondencias e historial, sin migración automática.

**Contrato:** aplicar requisitos e historias de su componente en 07; estados de carga, vacío, incompleto, no autorizado, pendiente, error y confirmación se diseñan según contexto. No inventar resultados satisfactorios para completar la pantalla.

<a id="ui-c06-001"></a>
### UI-C06-001 — Calidad integral

**Tratamiento:** Conservar y completar.

Verificaciones, Observaciones, Aprobación y entrega. Ver requisitos y origen sin editar copias; aprobación interna por supervisor.

**Contrato:** aplicar requisitos e historias de su componente en 07; estados de carga, vacío, incompleto, no autorizado, pendiente, error y confirmación se diseñan según contexto. No inventar resultados satisfactorios para completar la pantalla.

<a id="ui-c06-002"></a>
### UI-C06-002 — Encargo y chequeo EV

**Tratamiento:** Completar.

Encargo nominal, participantes/atribuciones, revisión/alcance/fecha; doce criterios con objetos y versiones, No aplica restringido, evidencia y ajustes.

**Contrato:** aplicar requisitos e historias de su componente en 07; estados de carga, vacío, incompleto, no autorizado, pendiente, error y confirmación se diseñan según contexto. No inventar resultados satisfactorios para completar la pantalla.

<a id="ui-c06-003"></a>
### UI-C06-003 — Entrega, recepción y reapertura

**Tratamiento:** Conservar y completar.

Listo EV, presentación DI y recepción EV como actos distintos; expediente/constancias/recomendaciones; consulta congelada y reapertura delimitada.

**Contrato:** aplicar requisitos e historias de su componente en 07; estados de carga, vacío, incompleto, no autorizado, pendiente, error y confirmación se diseñan según contexto. No inventar resultados satisfactorios para completar la pantalla.

<a id="ui-c07-001"></a>
### UI-C07-001 — Pendientes y avisos

**Tratamiento:** Diseñar desde la especificación.

Bandeja persistente, lectura separada de resolución, filtros/contexto, enlaces al origen, motivo de escalamiento y condición bloqueante; canales según configuración.

**Contrato:** aplicar requisitos e historias de su componente en 07; estados de carga, vacío, incompleto, no autorizado, pendiente, error y confirmación se diseñan según contexto. No inventar resultados satisfactorios para completar la pantalla.

<a id="ui-c07-002"></a>
### UI-C07-002 — Calendario y compromisos

**Tratamiento:** Diseñar desde la especificación.

Calendario institucional publicado por líder, excepciones hábiles, advertencias y propuesta de fecha, historial de decisiones; sin modificar compromisos por recalcular.

**Contrato:** aplicar requisitos e historias de su componente en 07; estados de carga, vacío, incompleto, no autorizado, pendiente, error y confirmación se diseñan según contexto. No inventar resultados satisfactorios para completar la pantalla.

## Reglas visuales y de interacción aprobadas

- Mantener línea visual del prototipo principal: encabezado, contexto del proyecto, navegación integral y modular y controles consistentes. Usar integración y componentes Moodle compatibles, no imponer arquitectura Shadow DOM del HTML.
- Pestaña seleccionada debe sentirse unida al contenido; borde del contenedor principal transparente en su unión/selección. Identificar selección también con semántica/estado, no solo color.
- Modales con espacio interior en encabezado, cuerpo y acciones; V2.33 referencia 26 px horizontal en escritorio y 18 px en pantalla estrecha, ajustable a diseño definitivo accesible sin volver a pegar contenido al borde. Foco contenido/retornado, cierre claro y desplazamiento interno accesible.
- Acciones de proyecto Gestionar y Abrir proyecto en la misma línea. Compromisos con columna Historial y Consultar. Tarjetas de asignaciones de ancho completo con declaración/registro/actualización suficientemente grandes y bien distribuidos.
- Explora conserva lecciones colapsadas y expandir/contraer todas; páginas con Editar directo. No introducir una tercera capa desplegable para llegar a la página.
- Mostrar diseñado/construido/verificado/aprobado/recibido por separado. Archivo recibido no usa etiqueta de aceptación; cambio propuesto no sustituye la versión autorizada.
- Mensajes de bloqueo: qué objeto/versión, qué falta, quién resuelve y acceso al origen. Distinguir bloqueo local, impedimento general y suspensión.
- Barras modulares recuperadas: conservar referencia visual ilustrativa, con explicación; no convertir su promedio ni el reparto por fases de la demo en regla de avance global/capacidad. Los estados y sus hechos son la base normativa.
- No poner aspectos de implementación en el flujo cotidiano. Los avisos de simulación pertenecen al prototipo, no sustituyen estados reales de carga/error del producto.

## Reconciliación obligatoria de V2.33

| Referencia HTML | Tratamiento definitivo |
|---|---|
| Once filas de checklist; última agrupa atribuciones y expediente | Separar doce controles aprobados EV-01…EV-12; pueden agruparse visualmente, pero resultados/evidencias EV-11 y EV-12 son independientes. |
| Posible No aplica en cualquier selector de demostración | Restringir por criterio/objeto: nunca omitir identidad, aprobaciones ni entregable obligatorio. |
| Listado único de líderes/personas y selectores demo | Ámbitos, supervisor designado, asignaciones efectivas y permisos reales. No dar autorización a cualquier líder que pueda consultar. |
| Participantes EV simplificados | Atribuciones explícitas del encargo y responsable nominal; autorrecepción histórica prohibida también para sustitutos. |
| Referencias textuales de PDF/paquetes/inventarios | Archivos/paquetes reales y comprobación de disponibilidad/versión y acceso. No presentar una referencia simulada como carga completada. |
| Syllabus con contenidos de ejemplo y cálculo ilustrativo de horas | Archivo aprobado y registro real; ausencias explícitas, sin precargar currículo ficticio ni conversión universal créditos-horas. |
| Cambios de estructura con índices de arreglos | Identidades estables y relaciones conservadas, incluidos objetivos, recursos, observaciones y asociaciones. Índice visual no es identidad. |
| Autorizaciones/recepciones simuladas o marcadores locales | Guardas y transacciones reales por objeto/versión, comparación concurrente y evidencia formal; no transición por navegar. |
| Semilla/generación/Moodle representados localmente | Inspección y operaciones reales compatibles con entorno institucional, reanudables, sin borrado automático. |
| Avisos/calendario no equivalen a servicios reales completos | Diseñar y construir UI-C07-001/002 y tareas de envío/hábiles desde las reglas; excluir resumen diario. |
| Historial y almacenamiento local | Expediente persistente del servidor, custodia de archivos y recuperación integral; acceso según asignación vigente. |

Estas diferencias son precisiones de acuerdos existentes y límites de la demo; no razones para omitir funcionalidad. Cualquier desacuerdo se registra con RF/RN afectados y resolución antes de implementar lo dependiente.

## Entregables de diseño definitivo

Mapa de navegación por función; estados de cada pantalla/formulario; prototipos de recorridos positivos y de rechazo; diseño adaptable y accesible; textos de acciones/bloqueos; vínculo UI→RF/HU/PA. Revisar especialmente comienzo sin semilla, cambios localizados, combinación experto+líder, estructura con contenido y entrega/recepción separadas. La revisión funcional de estas interfaces no sustituye pruebas de permisos en servidor.

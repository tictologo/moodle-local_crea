# Datos, estados y versiones

**Producto:** CREA - Gestión de la virtualización · plugin local_crea para Moodle 4.5.

**Base documental:** acuerdos aprobados y prototipo unificado V2.33. **Edición:** 1.0 · 2026-12-05.


## Modelo funcional, no esquema de base de datos

Los objetos siguientes son contratos de información. Desarrollo debe definir almacenamiento, índices, transacciones y permisos conforme a Moodle 4.5, preservando sus invariantes. Los números de posición del prototipo no deben sustituir identidades estables de módulo, actividad, página o recurso.

| Objeto | Datos mínimos / relaciones | Invariante |
|---|---|---|
| Ámbito departamental | Identidad/unidad, líderes habilitados, supervisores designados, proyectos | Consulta restringida al ámbito; autorización por proyecto. |
| Iniciativa/proyecto | ID/código, título/curso, unidad, solicitante, propósito, tipo/alcance, prioridad/motivo, situación | Iniciativa incompleta distinta de programación; historia conservada. |
| Programación | Inicio previsto, general original/vigente, solicitada opcional, valoración DI, disponibilidad, dependencias | General es recepción EV prevista; no deriva inicio real. |
| Dependencia/impedimento | Condición, objeto/alcance, responsable, fecha si acordada, resolución/evidencia | Una dependencia conocida no siempre impide diseñar; impedimento de inicio sí. |
| Asignación | Persona, función, proyecto/ámbito, inicio/fin de autorización, autor/motivo, transferencia de pendientes | Fin revoca acceso derivado; autorías previas intactas. |
| Compatibilidad excepcional | Persona, competencia/evidencia, asignación expresa experto+supervisor, fecha/autor | No equivale a dos personas; dos decisiones. |
| Disponibilidad declarada | Persona, declaración/unidad si aportada, declarante, registrador, actualización y contexto | Ausencia no es disponibilidad total; no calcular esfuerzo desde horas académicas. |
| Solicitud/decisión institucional | Proponente, tipo, proyecto/objeto, motivo, evidencia, fecha objetivo, estado, resolución/condiciones/autor | Una solicitud cuenta una decisión; lectura no resuelve. |
| Registro curricular | Archivo aprobado, versión/fecha, datos estructurados, ausencias y complementos, adopción/DI/fecha | Documento fuente; no inventar datos, no reaprobación curricular. |
| Datos curriculares | Identificación, justificación, objetivo general/específicos/transversales, módulos/temas, horas, metodología/evaluación, bibliografía | Conservar origen; créditos solo cuando correspondan. |
| Familia/versión de plantilla | ID/versionado, estructura/paquete, tipo (syllabus/diseño/entrega), disponibilidad, actos de publicación/retiro | Desarrollo mantiene estructura; paquete publicado no se reescribe. |
| Adopción de plantilla | Proyecto, versión, anterior, autor/fecha, motivo/alcance/impacto | Fija versión sin migración silenciosa. |
| Módulo | ID estable, posición, título/tipología, horas, referentes curriculares y versión | Reordenar no cambia identidad ni confunde objetivos/recursos. |
| Actividad/lección/página | ID estable, módulo/momento, título, intención, horas, orientación, tipo/configuración, páginas/orden, criterios/evaluación | Es origen de guía/matriz/publicación; edición por DI. |
| Componente transversal | Proyecto, tipo presentación/evaluación/guía/recursos, contenido/orígenes, versión | No crear módulo ficticio; validación y montaje separados. |
| Contribución evaluativa | Actividad sumativa, objetivo estable, porcentaje | Esenciales 80, transversales 20, total 100; no usar índice que cambie al reordenar. |
| Necesidad/recurso | ID, intención, tipología, caracterización, fuentes/uso, origen, estado | Cancelado no borrado; misma pieza ≠ utilización. |
| Utilización | Recurso/versión, curso/módulo/lección/actividad/página destino, propósito/cobertura | Sustitución selecciona usos; no propagación ciega. |
| Guion/versión | Recurso, enlace editable, PDF fijo/anexos, número presentación, autor/fecha, conformidades | Autorizada y candidata separadas. |
| Seguimiento externo | Recurso/guion/versión, informante, registrador DI, hecho declarado/registro, planificación/avance/confirmación/evidencia | Solicitar pausa no confirma pausa real. |
| Candidato/aceptación | Archivo/versión, informe técnico, guion relacionado, observaciones, decisión DI | Recibido no aceptado; aceptado no publicado. |
| Archivo/evidencia | ID, finalidad, tipo/tamaño, proyecto/objeto/versión, persona/fecha, referencias formales, localización | Referencia formal fija e inmutable desde flujo ordinario; descarga autorizada. |
| Observación/bloqueo | ID, categoría/severidad, objeto/versión, texto, autor, responsable/revisor, evidencia y estado/historia | Identidad estable; una navegación no crea hallazgo; un bloqueo no suspende todo. |
| Cambio/impacto | Antes/candidata, clasificación, afectados, dictámenes, decisión/condiciones y dependencias | No eliminar validación anterior; cambiar solo vigencia afectada. |
| Solicitud de estructura | Base/versión, módulos de origen/destino, horas/orden/retiros/nuevos, inventario, impacto, solicitud/decisión/aplicación/comprobación | Comparar vigencia antes de autorizar y aplicar; expediente previo completo. |
| Curso semilla/asociación | ID real del curso y categoría/formato, comprobaciones, inventario, vínculo diseño→objeto Moodle | Exclusividad por proyecto activo, sin datos académicos reales; identidad explícita. |
| Operación de construcción | Objetos previstos/completados/fallidos, versión/asociaciones, autor/fecha y resultados de comprobación | Reanudar/idempotencia; no marcar éxito global prematuro. |
| Encargo EV | Proyecto/curso/revisión, DI, aprobación, responsable, participantes/atribuciones, alcance/fecha y referencia | Formalización habilita acceso delimitado; sin autor histórico de diseño receptor. |
| Resultado de chequeo | Criterio EV, objeto/versión, resultado, autor/fecha, evidencia/No aplica y observación asociada | No heredar resultado de otro objeto ni omitir criterio obligatorio. |
| Entrega/recepción | Revisión/expediente, DI presentador/fecha, listo EV, receptor/fecha/constancia, recomendaciones | Hechos separados; cierre no activa oferta ni cliente. |
| Calendario y compromiso | Zona, días hábiles/excepciones/publicación; fecha original/vigente, responsable, motivo y autorización | Cambiar calendario no mueve compromisos; hechos no se retrofechan. |
| Pendiente/aviso/envío | Acción/responsable/origen/versión, vencimiento, lectura/resolución, destinos/canales y resultado de envío | Leer ≠ resolver; reintento no duplica; sustitución queda sin efecto trazada. |

## Ciclo del proyecto

| Estado o situación | Entrada / quién actúa | Salida permitida y condición |
|---|---|---|
| Iniciativa por programar | Líder registra demanda | Programado: mínimos de RF-C01-002. No inicia desarrollo. |
| Programado | Decisión del líder | En desarrollo: DI confirma RF-C01-003; puede suspenderse/cancelarse por líder. |
| En desarrollo | Inicio real o revisión autorizada | Aprobado para validación final: supervisor verifica RF-C06-001. |
| Aprobado para validación final | Autorización institucional vigente | En validación por EV: DI emite encargo RF-C06-002. Cambio afectante exige nueva revisión. |
| En validación por EV | Encargo formal | En ajustes finales si hallazgos; Listo para entrega si chequeo completo vigente. |
| En ajustes finales | Devolución/hallazgos | Retomar revisión EV del alcance corregido y sus dependencias; no borrar resultados previos. |
| Listo para entrega | EV registra chequeo conforme | Pendiente de recepción conforme: DI presenta revisión/expediente coincidentes. |
| Pendiente de recepción conforme | Entrega formal del DI | Recibido conforme por Experiencia Virtual: recepción expresa autorizada y sin bloqueos. |
| Recibido conforme por Experiencia Virtual | Constancia de EV | Consulta; cambios solo tras reapertura autorizada con alcance/revisión y recepción anterior intacta. |
| Suspendido | Líder con motivo, conserva estado anterior | Consulta, sin actuaciones/recordatorios. Reanudar revisa fechas y retorna a situación documentada, sin autoaprobación; cancelar conserva expediente. |
| Cancelado | Líder con motivo | Consulta histórica, sin actuaciones ni recordatorios. No hay borrado ni reactivación implícita del cancelado en el alcance aprobado. |

Suspensión/cancelación son situaciones de gestión con registro del estado anterior; implementación puede modelarlas como condición separada del ciclo, pero debe mostrar comportamiento inequívoco. No son estados de una página, guion o archivo. La reapertura posterior al cierre exige una nueva revisión de trabajo; no una eliminación del acto de recepción.

## Máquinas de estado complementarias

- **Guion:** Pendiente → En elaboración → En revisión → Aprobado o Requiere ajustes → nueva presentación. Cada presentación formal identifica versión; autorizada para producción distinta de candidata. Revocar/adoptar exige registro, nunca reemplazo silencioso.
- **Producción:** necesidad proyectada → autorización por diseño → planificación informada → ejecución sobre insumo autorizado → candidato recibido → ajustes o aceptación DI. Las dimensiones se muestran por separado: planificar puede anticiparse a aprobación del guion, producir no.
- **Observación:** Abierta → Atendida con evidencia → Verificada por revisor competente; reapertura con motivo. Bloqueante/recomendación es atributo, no resultado equivalente a Cumple.
- **Chequeo EV:** Pendiente / Cumple / No cumple / No aplica justificado y pertinente; cambios reabren solo resultados dependientes, conservando anteriores.
- **Plantilla:** preparada por desarrollo → publicada por líder → retirada de nuevas adopciones. Los proyectos ya vinculados conservan versión y archivos.
- **Estructura:** propuesta pendiente → autorizada/rechazada/requiere reformulación → aplicada con asociaciones por comprobar → comprobada. Una modificación de la base vuelve obsoleta la propuesta antes de decidir/aplicar.
- **Solicitud institucional:** pendiente → resuelta con resultado/motivo/autor, o sin efecto por retiro/sustitución; nunca resuelta por lectura.

## Vigencia, datos faltantes y consistencia

Validar esenciales según transición, no impedir guardar todo borrador por un requisito de cierre. No sustituir desconocido por cero, fecha actual, reparto igual o dato ficticio. Las relaciones deben usar identidades estables para reordenar módulos y remapear objetivos/recursos/observaciones sin pérdida. Guardar hechos automáticamente y registrar declaraciones externas por separado.

La autorización de una operación incluye comparar versión/estado al confirmar, no solo al abrir formulario. Fallos dejan estado explicable y recuperable. Las copias históricas no dan acceso a personas sin autorización vigente y no deben restaurarse como actos actuales al navegar.

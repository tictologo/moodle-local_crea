# Pruebas de aceptación

**Producto:** CREA - Gestión de la virtualización · plugin local_crea para Moodle 4.5.

**Base documental:** acuerdos aprobados y prototipo unificado V2.33. **Edición:** 1.0 · 2026-12-05.


## Alcance de ejecución

Todos los escenarios siguientes son condiciones a ejecutar sobre el plugin real. **Estado inicial: no ejecutados en el plugin.** No sustituir evidencia por los resultados de Playwright del HTML. Cada escenario A comprueba recorrido previsto y B intento inválido/fallo; agregar casos por tipología/objeto cuando el escenario lo requiera.

Evidencia por ejecución: ID PA, versión del plugin y Moodle/tema/complementos, fecha, entorno/calendario, usuarios y asignaciones, datos/versiones iniciales, acciones, resultados observados, archivos/identificadores pertinentes, defectos y conclusión. Comprobar persistencia al recargar y permisos directos cuando afecte seguridad. No exigir capturas para todo; usar registros/comprobaciones suficientes sin exponer información sensible.

## Preparación de datos

- Unidad A y B; DI A/B, experto A/B, supervisor designado y líder de otra unidad; persona competente habilitada como experto+supervisor; EV responsable, participante explícito y EV ajeno; antiguo autor DI que cambió de rol.
- Semilla compatible sin participación académica real; variante con elementos existentes; variante incompatible y variante con actividad académica real para rechazo. Cuentas de prueba separadas para comprobación efectiva del curso.
- Dos cursos de distinta complejidad: uno con producción propia/cambios, otro con reutilización y transversales. No copiar currículo ficticio del HTML como fuente aprobada.
- Syllabus con y sin datos particulares, versiones 1/2; plantillas preparadas/publicadas/retiradas; recursos requeridos/opcionales, guion autorizado y candidata, archivos dentro/fuera de límites y enlace institucional.
- Proyectos en todos estados y situaciones; pendientes con/sin fecha, suspendidos y reemplazados; calendario de prueba y cierres conocidos, no depender de festivos externos variables.

## C01 — Centro de dirección

**Cobertura:** [RF-C01-001](componentes/C01_CENTRO_DE_DIRECCION.md#rf-c01-001) · [HU-C01-001](05_HISTORIAS_DE_USUARIO.md#hu-c01-001) · RN-003, RN-020, RN-024, RN-026.

<a id="pa-c01-001a"></a>
#### PA-C01-001A

- **Dado:** Líder de unidad A; demanda sin DI ni fecha.
- **Cuando:** Guardar iniciativa y abrir de nuevo.
- **Entonces:** Se conserva incompleta, cuenta en Por programar y no figura como proyecto iniciado.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.

<a id="pa-c01-001b"></a>
#### PA-C01-001B

- **Dado:** Líder de unidad A; demanda sin DI ni fecha.
- **Cuando:** Intentar marcarla Programado sin asignaciones y compromisos mínimos.
- **Entonces:** Se indican campos faltantes; no se crea inicio real ni habilita edición operativa.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.


**Cobertura:** [RF-C01-002](componentes/C01_CENTRO_DE_DIRECCION.md#rf-c01-002) · [HU-C01-002](05_HISTORIAS_DE_USUARIO.md#hu-c01-002) · RN-003, RN-005, RN-015, RN-020, RN-026.

<a id="pa-c01-002a"></a>
#### PA-C01-002A

- **Dado:** Iniciativa con valoración del DI, dependencia identificada y syllabus pendiente.
- **Cuando:** Completar mínimos y confirmar programación.
- **Entonces:** Queda Programado con autor/fecha de decisión; documento pendiente no impide programar y no inicia desarrollo.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.

<a id="pa-c01-002b"></a>
#### PA-C01-002B

- **Dado:** Iniciativa con valoración del DI, dependencia identificada y syllabus pendiente.
- **Cuando:** Omitir valoración, responsable de dependencia o fecha general.
- **Entonces:** Rechaza la programación e informa faltantes, conservando el borrador.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.


**Cobertura:** [RF-C01-003](componentes/C01_CENTRO_DE_DIRECCION.md#rf-c01-003) · [HU-C01-003](05_HISTORIAS_DE_USUARIO.md#hu-c01-003) · RN-002, RN-005, RN-012, RN-026, RN-029.

<a id="pa-c01-003a"></a>
#### PA-C01-003A

- **Dado:** Programado, DI asignado, syllabus adoptado, sin semilla ni impedimento.
- **Cuando:** DI revisa condiciones y confirma.
- **Entonces:** Estado En desarrollo y hecho real de inicio con autor/fecha; habilita diseño sin requerir construcción Moodle.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.

<a id="pa-c01-003b"></a>
#### PA-C01-003B

- **Dado:** Programado, DI asignado, syllabus adoptado, sin semilla ni impedimento.
- **Cuando:** Líder intenta iniciar o DI solo marca casillas sin archivo adoptado.
- **Entonces:** No inicia; explica rol o requisito ausente. La fecha prevista pasada tampoco inicia automáticamente.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.


**Cobertura:** [RF-C01-004](componentes/C01_CENTRO_DE_DIRECCION.md#rf-c01-004) · [HU-C01-004](05_HISTORIAS_DE_USUARIO.md#hu-c01-004) · RN-003, RN-005, RN-006, RN-007, RN-008, RN-009.

<a id="pa-c01-004a"></a>
#### PA-C01-004A

- **Dado:** Proyecto con Carlos experto; Marta líder habilitada y competente.
- **Cuando:** Asignar Marta también como experta, registrar competencia; actuar desde cada función.
- **Entonces:** Carlos pierde acceso por asignación; Marta registra disciplina y pedagogía por separado con autor común visible e historial anterior intacto.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.

<a id="pa-c01-004b"></a>
#### PA-C01-004B

- **Dado:** Proyecto con Carlos experto; Marta líder habilitada y competente.
- **Cuando:** Asignar DI como experto, supervisor o EV, o combinar EV con experto.
- **Entonces:** Rechazo en asignación y ejecución de acciones, aunque se manipule solicitud o se cambie después el rol.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.


**Cobertura:** [RF-C01-005](componentes/C01_CENTRO_DE_DIRECCION.md#rf-c01-005) · [HU-C01-005](05_HISTORIAS_DE_USUARIO.md#hu-c01-005) · RN-003, RN-008, RN-024, RN-030.

<a id="pa-c01-005a"></a>
#### PA-C01-005A

- **Dado:** Once ejemplos del prototipo, incluidos los cuatro cursos originales y usuario de otra unidad.
- **Cuando:** Filtrar Psicología y abrir proyecto, después regresar al centro.
- **Entonces:** Misma ficha, asignados, fecha, estado y navegación contextual; filtros no alteran datos.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.

<a id="pa-c01-005b"></a>
#### PA-C01-005B

- **Dado:** Once ejemplos del prototipo, incluidos los cuatro cursos originales y usuario de otra unidad.
- **Cuando:** Abrir identificador de proyecto ajeno fuera de ámbito o asignación.
- **Entonces:** Niega datos, operaciones y archivos; no basta conocer enlace.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.


**Cobertura:** [RF-C01-006](componentes/C01_CENTRO_DE_DIRECCION.md#rf-c01-006) · [HU-C01-006](05_HISTORIAS_DE_USUARIO.md#hu-c01-006) · RN-011, RN-012, RN-020, RN-026, RN-028.

<a id="pa-c01-006a"></a>
#### PA-C01-006A

- **Dado:** Tres proyectos, cuatro solicitudes, uno sin fecha; dos hallazgos de Psicología en módulos distintos.
- **Cuando:** Consultar indicadores y navegar 30 veces por ficha/centro.
- **Entonces:** Decisiones cuenta cuatro solicitudes; sin fecha no vence; los dos hallazgos mantienen identidad y no se multiplican; el bloqueo local permite trabajo independiente.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.

<a id="pa-c01-006b"></a>
#### PA-C01-006B

- **Dado:** Tres proyectos, cuatro solicitudes, uno sin fecha; dos hallazgos de Psicología en módulos distintos.
- **Cuando:** Crear hallazgos a partir de cada render o interpretar bloqueo local como suspensión.
- **Entonces:** Las comprobaciones fallan; ninguna navegación puede crear registros de negocio.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.


**Cobertura:** [RF-C01-007](componentes/C01_CENTRO_DE_DIRECCION.md#rf-c01-007) · [HU-C01-007](05_HISTORIAS_DE_USUARIO.md#hu-c01-007) · RN-003, RN-007, RN-020, RN-021.

<a id="pa-c01-007a"></a>
#### PA-C01-007A

- **Dado:** General 4 dic; solicitud motivada 18 dic; tarea operativa dentro del plazo.
- **Cuando:** Líder autoriza 18 dic y consulta historial.
- **Entonces:** Todas las vistas muestran vigente 18 dic; original 4 dic y decisión permanecen; aprobación no implica recepción EV.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.

<a id="pa-c01-007b"></a>
#### PA-C01-007B

- **Dado:** General 4 dic; solicitud motivada 18 dic; tarea operativa dentro del plazo.
- **Cuando:** DI cambia directamente compromiso general o calendario lo mueve sin decisión.
- **Entonces:** Se rechaza el cambio o se solicita autorización; la fecha vigente permanece.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.


**Cobertura:** [RF-C01-008](componentes/C01_CENTRO_DE_DIRECCION.md#rf-c01-008) · [HU-C01-008](05_HISTORIAS_DE_USUARIO.md#hu-c01-008) · RN-007, RN-015, RN-030.

<a id="pa-c01-008a"></a>
#### PA-C01-008A

- **Dado:** DI con dos proyectos de distintas horas y disponibilidad externa informada.
- **Cuando:** Registrar declaración, fuente y fecha; consultar tarjeta.
- **Entonces:** Se muestran declaración y proyectos con su contexto; no se estima porcentaje de saturación ni esfuerzo.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.

<a id="pa-c01-008b"></a>
#### PA-C01-008B

- **Dado:** DI con dos proyectos de distintas horas y disponibilidad externa informada.
- **Cuando:** Convertir horas académicas en horas de trabajo o asignar disponibilidad máxima por omisión.
- **Entonces:** No presenta ese cálculo ni asume disponibilidad.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.


**Cobertura:** [RF-C01-009](componentes/C01_CENTRO_DE_DIRECCION.md#rf-c01-009) · [HU-C01-009](05_HISTORIAS_DE_USUARIO.md#hu-c01-009) · RN-003, RN-007, RN-012, RN-013, RN-014, RN-023.

<a id="pa-c01-009a"></a>
#### PA-C01-009A

- **Dado:** Solicitud pendiente de cambio de fecha o suspensión y proyecto recibido.
- **Cuando:** Leer sin decidir; luego resolver con motivo; suspender/reanudar o reabrir con alcance.
- **Entonces:** Leer no reduce pendientes; resolver sí. Reapertura crea revisión del alcance; suspensión pausa avisos y edición, preserva compromisos.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.

<a id="pa-c01-009b"></a>
#### PA-C01-009B

- **Dado:** Solicitud pendiente de cambio de fecha o suspensión y proyecto recibido.
- **Cuando:** Decidir sin motivo, actuar suspendido o editar recibido antes de reapertura.
- **Entonces:** No ejecuta la actuación y conserva evidencias; cancelar no elimina expediente.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.


## C02 — Syllabus y plantillas

**Cobertura:** [RF-C02-001](componentes/C02_SYLLABUS_Y_PLANTILLAS.md#rf-c02-001) · [HU-C02-001](05_HISTORIAS_DE_USUARIO.md#hu-c02-001) · RN-002, RN-010, RN-018, RN-029.

<a id="pa-c02-001a"></a>
#### PA-C02-001A

- **Dado:** Syllabus aprobado externo con código, programa y versión; registro en preparación.
- **Cuando:** Adjuntar archivo, transcribir datos esenciales, revisar y adoptar.
- **Entonces:** Se conserva archivo y versión, DI/fecha y vínculo de entregables; experto/líder no reaprueban currículo.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.

<a id="pa-c02-001b"></a>
#### PA-C02-001B

- **Dado:** Syllabus aprobado externo con código, programa y versión; registro en preparación.
- **Cuando:** Adoptar con solo enlace editable o sin archivo y revisión inicial.
- **Entonces:** Mantiene preparación, informa faltante y bloquea inicio, sin impedir guardar borrador.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.


**Cobertura:** [RF-C02-002](componentes/C02_SYLLABUS_Y_PLANTILLAS.md#rf-c02-002) · [HU-C02-002](05_HISTORIAS_DE_USUARIO.md#hu-c02-002) · RN-015, RN-016, RN-029.

<a id="pa-c02-002a"></a>
#### PA-C02-002A

- **Dado:** Documento sin objetivos transversales ni reparto modular.
- **Cuando:** Marcar ausencias y crear complemento de diseño identificado.
- **Entonces:** No inventa transcripción ni reparte horas igual; complemento se distingue del documento y pasa por validación pertinente.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.

<a id="pa-c02-002b"></a>
#### PA-C02-002B

- **Dado:** Documento sin objetivos transversales ni reparto modular.
- **Cuando:** Precargar objetivos ficticios de Psicología como oficiales de otro curso.
- **Entonces:** No persiste datos de ejemplo como currículo real; informa origen faltante.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.


**Cobertura:** [RF-C02-003](componentes/C02_SYLLABUS_Y_PLANTILLAS.md#rf-c02-003) · [HU-C02-003](05_HISTORIAS_DE_USUARIO.md#hu-c02-003) · RN-010, RN-011, RN-027, RN-029.

<a id="pa-c02-003a"></a>
#### PA-C02-003A

- **Dado:** Versión curricular 1 adoptada con módulos validados.
- **Cuando:** Adoptar versión 2 afectando módulo 3.
- **Entonces:** Versión 1 y archivos permanecen; módulo 3 y dependencias cambian de revisión; módulos no afectados conservan conformidades.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.

<a id="pa-c02-003b"></a>
#### PA-C02-003B

- **Dado:** Versión curricular 1 adoptada con módulos validados.
- **Cuando:** Reemplazar archivo de versión 1 o trasladar aprobaciones a la nueva sin análisis.
- **Entonces:** Rechaza sobrescritura; exige nueva versión/impacto y preserva evidencias.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.


**Cobertura:** [RF-C02-004](componentes/C02_SYLLABUS_Y_PLANTILLAS.md#rf-c02-004) · [HU-C02-004](05_HISTORIAS_DE_USUARIO.md#hu-c02-004) · RN-003, RN-010, RN-024, RN-029.

<a id="pa-c02-004a"></a>
#### PA-C02-004A

- **Dado:** Paquete versión 2 preparado por desarrollo; proyecto con versión 1.
- **Cuando:** Líder publica v2 y luego retira de nuevas adopciones.
- **Entonces:** Disponibilidad cambia y registra actos; proyecto sigue v1, sin cambio automático de contenidos ni versiones previas.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.

<a id="pa-c02-004b"></a>
#### PA-C02-004B

- **Dado:** Paquete versión 2 preparado por desarrollo; proyecto con versión 1.
- **Cuando:** DI publica o se modifica estructura de un paquete ya publicado en sitio.
- **Entonces:** No permite; nueva estructura requiere nueva versión preparada y revisión del líder.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.


**Cobertura:** [RF-C02-005](componentes/C02_SYLLABUS_Y_PLANTILLAS.md#rf-c02-005) · [HU-C02-005](05_HISTORIAS_DE_USUARIO.md#hu-c02-005) · RN-010, RN-011, RN-027, RN-029.

<a id="pa-c02-005a"></a>
#### PA-C02-005A

- **Dado:** Proyecto con v1 y v2 publicada.
- **Cuando:** DI adopta v2 señalando solo presentación.
- **Entonces:** Historial conserva v1, se revisa presentación; no se invalidan módulos independientes.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.

<a id="pa-c02-005b"></a>
#### PA-C02-005B

- **Dado:** Proyecto con v1 y v2 publicada.
- **Cuando:** Adoptar versión retirada o cambiar todos los proyectos al publicar v2.
- **Entonces:** No ofrece la retirada ni modifica proyectos sin adopción; conserva la versión ya adoptada.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.


## C03 — Diseño instruccional

**Cobertura:** [RF-C03-001](componentes/C03_DISENO_INSTRUCCIONAL.md#rf-c03-001) · [HU-C03-001](05_HISTORIAS_DE_USUARIO.md#hu-c03-001) · RN-002, RN-015, RN-024, RN-030.

<a id="pa-c03-001a"></a>
#### PA-C03-001A

- **Dado:** Psicología con tres módulos y proyecto nuevo sin contenido de ejemplo.
- **Cuando:** Abrir módulo, pasar a actividad y regresar a integral.
- **Entonces:** Permanece identidad/contexto, mismas fuentes de datos; barra se explica como ilustrativa y no sustituye estados de aprobación/construcción.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.

<a id="pa-c03-001b"></a>
#### PA-C03-001B

- **Dado:** Psicología con tres módulos y proyecto nuevo sin contenido de ejemplo.
- **Cuando:** Usar el promedio ilustrativo del HTML como fórmula aprobada de avance global.
- **Entonces:** No se incorpora ese indicador al centro ni se vende como medición de esfuerzo.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.


**Cobertura:** [RF-C03-002](componentes/C03_DISENO_INSTRUCCIONAL.md#rf-c03-002) · [HU-C03-002](05_HISTORIAS_DE_USUARIO.md#hu-c03-002) · RN-002, RN-015, RN-025, RN-030.

<a id="pa-c03-002a"></a>
#### PA-C03-002A

- **Dado:** DI asignado con dos lecciones y cuatro páginas cada una.
- **Cuando:** Expandir todas, editar una página y volver a contraer.
- **Entonces:** Mantiene contenido y asociaciones, acceso directo a edición y orden de páginas; genera lección/páginas según diseño.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.

<a id="pa-c03-002b"></a>
#### PA-C03-002B

- **Dado:** DI asignado con dos lecciones y cuatro páginas cada una.
- **Cuando:** Experto intenta editar página o crear otra tipología diagnóstica inicial.
- **Entonces:** No permite edición del experto ni añade alcance no aprobado.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.


**Cobertura:** [RF-C03-003](componentes/C03_DISENO_INSTRUCCIONAL.md#rf-c03-003) · [HU-C03-003](05_HISTORIAS_DE_USUARIO.md#hu-c03-003) · RN-002, RN-015, RN-016, RN-025.

<a id="pa-c03-003a"></a>
#### PA-C03-003A

- **Dado:** Actividad sumativa y foro formativo del mismo módulo.
- **Cuando:** Editar especificación en origen y consultar guía/matriz.
- **Entonces:** Referencias coherentes, asignación explícita de horas y criterios, sin copia editable independiente.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.

<a id="pa-c03-003b"></a>
#### PA-C03-003B

- **Dado:** Actividad sumativa y foro formativo del mismo módulo.
- **Cuando:** Editar actividad desde una copia consolidada o asignar aporte sumativo a la formativa.
- **Entonces:** Remite al origen y rechaza aporte incompatible; cambio afecta solo dependencias pertinentes.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.


**Cobertura:** [RF-C03-004](componentes/C03_DISENO_INSTRUCCIONAL.md#rf-c03-004) · [HU-C03-004](05_HISTORIAS_DE_USUARIO.md#hu-c03-004) · RN-015, RN-016, RN-027.

<a id="pa-c03-004a"></a>
#### PA-C03-004A

- **Dado:** Actividades con aportes 70 esenciales y 20 transversales.
- **Cuando:** Ajustar aportes en actividades hasta 80+20.
- **Entonces:** Matriz recalcula de fuente única y queda consistente; registra cambio evaluativo y revisión afectada.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.

<a id="pa-c03-004b"></a>
#### PA-C03-004B

- **Dado:** Actividades con aportes 70 esenciales y 20 transversales.
- **Cuando:** Validar 90%, 110%, valores negativos o formativa con aporte.
- **Entonces:** Bloquea la conformidad pertinente y explica las diferencias sin corregirlas automáticamente.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.


**Cobertura:** [RF-C03-005](componentes/C03_DISENO_INSTRUCCIONAL.md#rf-c03-005) · [HU-C03-005](05_HISTORIAS_DE_USUARIO.md#hu-c03-005) · RN-002, RN-010, RN-025, RN-027.

<a id="pa-c03-005a"></a>
#### PA-C03-005A

- **Dado:** Cuatro páginas completas y una pendiente.
- **Cuando:** Completar quinta página, previsualizar, presentar a validación y construir tras condiciones.
- **Entonces:** Cinco páginas conservadas, rutas coherentes y validaciones versionadas; construcción mantiene identidad de la presentación.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.

<a id="pa-c03-005b"></a>
#### PA-C03-005B

- **Dado:** Cuatro páginas completas y una pendiente.
- **Cuando:** Aprobar con página obligatoria vacía o duplicar presentación ya asociada en semilla.
- **Entonces:** Se bloquea por incompletitud o se exige asociar la existente, sin duplicarla.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.


**Cobertura:** [RF-C03-006](componentes/C03_DISENO_INSTRUCCIONAL.md#rf-c03-006) · [HU-C03-006](05_HISTORIAS_DE_USUARIO.md#hu-c03-006) · RN-002, RN-008, RN-010, RN-027.

<a id="pa-c03-006a"></a>
#### PA-C03-006A

- **Dado:** Orientaciones en dos módulos y recurso transversal.
- **Cuando:** Editar orientación de Comparte y consultar guía integral.
- **Entonces:** Guía refleja origen; se revisa su dependencia afectada sin invalidar contenidos independientes ni crear módulo artificial.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.

<a id="pa-c03-006b"></a>
#### PA-C03-006B

- **Dado:** Orientaciones en dos módulos y recurso transversal.
- **Cuando:** Publicar guía interna a estudiantes o editar consolidado divergente.
- **Entonces:** Permisos lo impiden y la interfaz dirige a la fuente.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.


**Cobertura:** [RF-C03-007](componentes/C03_DISENO_INSTRUCCIONAL.md#rf-c03-007) · [HU-C03-007](05_HISTORIAS_DE_USUARIO.md#hu-c03-007) · RN-002, RN-003, RN-006, RN-010, RN-012, RN-027, RN-028.

<a id="pa-c03-007a"></a>
#### PA-C03-007A

- **Dado:** Propuesta presentada con PDF/evidencias pertinentes y necesidades completas.
- **Cuando:** Emitir conformidad disciplinar y después pedagógica desde funciones autorizadas.
- **Entonces:** Registra decisiones y versión; necesidades incluidas se autorizan al cumplir requisitos, conservando sus identificadores.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.

<a id="pa-c03-007b"></a>
#### PA-C03-007B

- **Dado:** Propuesta presentada con PDF/evidencias pertinentes y necesidades completas.
- **Cuando:** Validar sin presentación, sobre versión sustituida o con bloqueo pendiente.
- **Entonces:** Rechaza; no reutiliza conformidad obsoleta ni autoriza necesidades incompletas.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.


**Cobertura:** [RF-C03-008](componentes/C03_DISENO_INSTRUCCIONAL.md#rf-c03-008) · [HU-C03-008](05_HISTORIAS_DE_USUARIO.md#hu-c03-008) · RN-010, RN-011, RN-012, RN-027, RN-028.

<a id="pa-c03-008a"></a>
#### PA-C03-008A

- **Dado:** Dos bloqueos en distintos módulos y una recomendación.
- **Cuando:** Atender con evidencia; revisor verifica uno.
- **Entonces:** Solo se resuelve el verificado; recomendación permanece visible sin impedir cierre por sí sola y hallazgos no se duplican al navegar.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.

<a id="pa-c03-008b"></a>
#### PA-C03-008B

- **Dado:** Dos bloqueos en distintos módulos y una recomendación.
- **Cuando:** Responsable verifica su propio ajuste sin función autorizada o borra observación.
- **Entonces:** No permite; queda historial, evidencia y bloqueo pendiente.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.


**Cobertura:** [RF-C03-009](componentes/C03_DISENO_INSTRUCCIONAL.md#rf-c03-009) · [HU-C03-009](05_HISTORIAS_DE_USUARIO.md#hu-c03-009) · RN-003, RN-010, RN-011, RN-015, RN-023, RN-025, RN-027.

<a id="pa-c03-009a"></a>
#### PA-C03-009A

- **Dado:** Tres módulos con diseño, recursos, matriz y observación abierta; propuesta reordena dos, retira uno y añade uno manteniendo total curricular.
- **Cuando:** Autorizar, aplicar y registrar comprobación posterior.
- **Entonces:** Contenido conservado sigue asociado al módulo correcto, nuevo vacío, expediente retirado consultable, bloqueo abierto remapeado y versiones afectadas pendientes; comprobación no equivale a aprobación.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.

<a id="pa-c03-009b"></a>
#### PA-C03-009B

- **Dado:** Tres módulos con diseño, recursos, matriz y observación abierta; propuesta reordena dos, retira uno y añade uno manteniendo total curricular.
- **Cuando:** Modificar contenido tras propuesta e intentar autorizar/aplicar, duplicar origen o cambiar total sin soporte curricular.
- **Entonces:** Exige reformulación o corrige datos; no aplica propuesta obsoleta ni pierde información.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.


## C04 — Recursos, guiones y producción

**Cobertura:** [RF-C04-001](componentes/C04_RECURSOS_GUIONES_Y_PRODUCCION.md#rf-c04-001) · [HU-C04-001](05_HISTORIAS_DE_USUARIO.md#hu-c04-001) · RN-002, RN-010, RN-011, RN-024.

<a id="pa-c04-001a"></a>
#### PA-C04-001A

- **Dado:** Una pieza requerida en dos páginas y otra necesidad sin caracterización suficiente.
- **Cuando:** Caracterizar y asociar pieza con ambas utilizaciones.
- **Entonces:** Inventario conserva una identidad de recurso y dos vínculos; autorización verifica la caracterización exigible.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.

<a id="pa-c04-001b"></a>
#### PA-C04-001B

- **Dado:** Una pieza requerida en dos páginas y otra necesidad sin caracterización suficiente.
- **Cuando:** Autorizar necesidad incompleta o duplicar pieza porque aparece en dos módulos.
- **Entonces:** Impide autorización incompleta y permite asociación explícita con identidad existente.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.


**Cobertura:** [RF-C04-002](componentes/C04_RECURSOS_GUIONES_Y_PRODUCCION.md#rf-c04-002) · [HU-C04-002](05_HISTORIAS_DE_USUARIO.md#hu-c04-002) · RN-010, RN-017, RN-024, RN-027.

<a id="pa-c04-002a"></a>
#### PA-C04-002A

- **Dado:** Recurso externo disponible y pieza propia autorizada con guion pendiente.
- **Cuando:** Asociar externo y consultar inventario completo.
- **Entonces:** Externo registra comprobación y condiciones; pieza propia mantiene estados separados, sin perfiles de productor ni repositorio operativo.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.

<a id="pa-c04-002b"></a>
#### PA-C04-002B

- **Dado:** Recurso externo disponible y pieza propia autorizada con guion pendiente.
- **Cuando:** Marcar externo como producido internamente o crear dos fichas para guion/producto.
- **Entonces:** No exige producción ficticia ni duplica la identidad del recurso.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.


**Cobertura:** [RF-C04-003](componentes/C04_RECURSOS_GUIONES_Y_PRODUCCION.md#rf-c04-003) · [HU-C04-003](05_HISTORIAS_DE_USUARIO.md#hu-c04-003) · RN-002, RN-010, RN-017, RN-018, RN-019, RN-027.

<a id="pa-c04-003a"></a>
#### PA-C04-003A

- **Dado:** Guion editable y versión 1 presentada con anexos.
- **Cuando:** Presentar PDF, revisar y devolver observaciones.
- **Entonces:** Se conserva copia fija y resultados; modificación del enlace externo no altera versión revisada.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.

<a id="pa-c04-003b"></a>
#### PA-C04-003B

- **Dado:** Guion editable y versión 1 presentada con anexos.
- **Cuando:** Presentar solo enlace editable o reemplazar PDF ya aprobado.
- **Entonces:** No acepta como evidencia formal; exige copia fija nueva y preserva anterior.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.


**Cobertura:** [RF-C04-004](componentes/C04_RECURSOS_GUIONES_Y_PRODUCCION.md#rf-c04-004) · [HU-C04-004](05_HISTORIAS_DE_USUARIO.md#hu-c04-004) · RN-010, RN-012, RN-017, RN-020, RN-027.

<a id="pa-c04-004a"></a>
#### PA-C04-004A

- **Dado:** Guion v1 autorizado, v2 candidata y planificación externa informada.
- **Cuando:** Registrar planificación y avance con evidencia para v1.
- **Entonces:** Producción referencia v1; v2 no desplaza autorizada; autor técnico informado sigue diferenciado del DI registrador.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.

<a id="pa-c04-004b"></a>
#### PA-C04-004B

- **Dado:** Guion v1 autorizado, v2 candidata y planificación externa informada.
- **Cuando:** Registrar producción habilitada sin insumo aprobado o tratar una solicitud de pausa como confirmación.
- **Entonces:** No habilita realización afectada ni afirma pausa externa no confirmada.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.


**Cobertura:** [RF-C04-005](componentes/C04_RECURSOS_GUIONES_Y_PRODUCCION.md#rf-c04-005) · [HU-C04-005](05_HISTORIAS_DE_USUARIO.md#hu-c04-005) · RN-002, RN-010, RN-012, RN-017, RN-018, RN-027.

<a id="pa-c04-005a"></a>
#### PA-C04-005A

- **Dado:** Candidato con evidencia técnica y guion autorizado.
- **Cuando:** DI revisa y acepta versión concreta.
- **Entonces:** Versión queda aceptada para el curso, conserva archivos y autor; no se marca Moodle publicado ni EV recibido.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.

<a id="pa-c04-005b"></a>
#### PA-C04-005B

- **Dado:** Candidato con evidencia técnica y guion autorizado.
- **Cuando:** Aceptar con bloqueo, archivo inaccesible o sin comprobación técnica.
- **Entonces:** Rechaza aceptación y muestra requisitos; llegada del archivo no los satisface.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.


**Cobertura:** [RF-C04-006](componentes/C04_RECURSOS_GUIONES_Y_PRODUCCION.md#rf-c04-006) · [HU-C04-006](05_HISTORIAS_DE_USUARIO.md#hu-c04-006) · RN-010, RN-011, RN-012, RN-017, RN-027.

<a id="pa-c04-006a"></a>
#### PA-C04-006A

- **Dado:** Pieza en producción sobre v1, cambio disciplinar propuesto v2.
- **Cuando:** Solicitar pausa, registrar respuesta externa y revalidar/adoptar v2.
- **Entonces:** Historial mantiene v1 e informe de impacto; solo pieza afectada bloqueada hasta requisitos; trabajo independiente continúa.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.

<a id="pa-c04-006b"></a>
#### PA-C04-006B

- **Dado:** Pieza en producción sobre v1, cambio disciplinar propuesto v2.
- **Cuando:** Liberar v2 por vencimiento o afirmar pausa sin confirmación.
- **Entonces:** No libera ni registra confirmación inexistente; conserva bloqueo localizado.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.


**Cobertura:** [RF-C04-007](componentes/C04_RECURSOS_GUIONES_Y_PRODUCCION.md#rf-c04-007) · [HU-C04-007](05_HISTORIAS_DE_USUARIO.md#hu-c04-007) · RN-010, RN-011, RN-012, RN-017, RN-019.

<a id="pa-c04-007a"></a>
#### PA-C04-007A

- **Dado:** Necesidad autorizada con encargo y utilización activa.
- **Cuando:** DI solicita cancelación, registra respuesta y resuelve uso/alternativa.
- **Entonces:** Queda retirada/cancelada con expediente; cálculo de pendientes se actualiza al completar resolución, no al simple pedido.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.

<a id="pa-c04-007b"></a>
#### PA-C04-007B

- **Dado:** Necesidad autorizada con encargo y utilización activa.
- **Cuando:** Cancelar para ocultar recurso requerido y cerrar sin alternativa.
- **Entonces:** Mantiene impedimento de cierre y muestra uso activo sin resolver.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.


**Cobertura:** [RF-C04-008](componentes/C04_RECURSOS_GUIONES_Y_PRODUCCION.md#rf-c04-008) · [HU-C04-008](05_HISTORIAS_DE_USUARIO.md#hu-c04-008) · RN-010, RN-011, RN-019, RN-025, RN-027.

<a id="pa-c04-008a"></a>
#### PA-C04-008A

- **Dado:** Recurso v1 usado en dos módulos; candidato v2 para uno.
- **Cuando:** Aceptar/adoptar v2 solo para módulo 2 y comprobar montaje.
- **Entonces:** Módulo 1 conserva v1; v2 y actualización localizada trazadas; entrega espera comprobación obligatoria.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.

<a id="pa-c04-008b"></a>
#### PA-C04-008B

- **Dado:** Recurso v1 usado en dos módulos; candidato v2 para uno.
- **Cuando:** Actualizar todos los usos/cursos al recibir candidata o borrar v1.
- **Entonces:** No propaga ni borra; candidata y vigente permanecen diferenciadas.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.


**Cobertura:** [RF-C04-009](componentes/C04_RECURSOS_GUIONES_Y_PRODUCCION.md#rf-c04-009) · [HU-C04-009](05_HISTORIAS_DE_USUARIO.md#hu-c04-009) · RN-003, RN-011, RN-012, RN-027, RN-028.

<a id="pa-c04-009a"></a>
#### PA-C04-009A

- **Dado:** DI clasifica editorial; experto documenta alteración de significado.
- **Cuando:** Registrar objeción y resolver ruta de revisión con dictamen.
- **Entonces:** Versión cuestionada bloqueada, independientes continúan; resolución y revisiones exigidas visibles.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.

<a id="pa-c04-009b"></a>
#### PA-C04-009B

- **Dado:** DI clasifica editorial; experto documenta alteración de significado.
- **Cuando:** Líder emite conformidad disciplinar por experto o vence plazo y libera.
- **Entonces:** No se permite; solo actor competente valida y silencio no aprueba.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.


**Cobertura:** [RF-C04-010](componentes/C04_RECURSOS_GUIONES_Y_PRODUCCION.md#rf-c04-010) · [HU-C04-010](05_HISTORIAS_DE_USUARIO.md#hu-c04-010) · RN-008, RN-010, RN-018, RN-019, RN-023.

<a id="pa-c04-010a"></a>
#### PA-C04-010A

- **Dado:** PDF 49 MB, evidencia 51 MB, multimedia 249 MB y vínculo institucional mayor.
- **Cuando:** Cargar formatos admitidos y comprobar vínculo externo antes de aceptar.
- **Entonces:** Respeta límite efectivo, conserva metadatos y control de descarga; comprobación del vínculo queda registrada.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.

<a id="pa-c04-010b"></a>
#### PA-C04-010B

- **Dado:** PDF 49 MB, evidencia 51 MB, multimedia 249 MB y vínculo institucional mayor.
- **Cuando:** Subir ejecutable, borrar PDF citado, descargar ajeno o interrumpir carga y confirmar presentación.
- **Entonces:** Rechaza de forma segura; no registra entrega completa ni elimina evidencia formal.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.


## C05 — Semilla y construcción Moodle

**Cobertura:** [RF-C05-001](componentes/C05_SEMILLA_Y_CONSTRUCCION_MOODLE.md#rf-c05-001) · [HU-C05-001](05_HISTORIAS_DE_USUARIO.md#hu-c05-001) · RN-002, RN-008, RN-024, RN-025, RN-026.

<a id="pa-c05-001a"></a>
#### PA-C05-001A

- **Dado:** Semilla sin actividad académica real y permisos compatibles, no vinculada a otro activo.
- **Cuando:** DI comprueba identidad y confirma tras inventario.
- **Entonces:** Vínculo estable con evidencia/autor/fecha; diseño existente intacto y curso sin cambios por vincular.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.

<a id="pa-c05-001b"></a>
#### PA-C05-001B

- **Dado:** Semilla sin actividad académica real y permisos compatibles, no vinculada a otro activo.
- **Cuando:** Vincular curso con datos reales, acceso público efectivo o ya asociado a otro proyecto activo.
- **Entonces:** Bloquea y solicita copia adecuada; no borra datos ni reinicia curso.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.


**Cobertura:** [RF-C05-002](componentes/C05_SEMILLA_Y_CONSTRUCCION_MOODLE.md#rf-c05-002) · [HU-C05-002](05_HISTORIAS_DE_USUARIO.md#hu-c05-002) · RN-010, RN-012, RN-025, RN-027.

<a id="pa-c05-002a"></a>
#### PA-C05-002A

- **Dado:** Semilla con presentación, foro de ejemplo y aviso institucional.
- **Cuando:** Conservar aviso, asociar presentación, poner foro en revisión o retiro.
- **Entonces:** Presentación se reutiliza sin duplicado; aviso no cuenta como entregable aprobado; foro pendiente hasta resolución.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.

<a id="pa-c05-002b"></a>
#### PA-C05-002B

- **Dado:** Semilla con presentación, foro de ejemplo y aviso institucional.
- **Cuando:** Asociar automáticamente por nombre o marcar construido como validado.
- **Entonces:** Exige correspondencia explícita y conserva estados separados.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.


**Cobertura:** [RF-C05-003](componentes/C05_SEMILLA_Y_CONSTRUCCION_MOODLE.md#rf-c05-003) · [HU-C05-003](05_HISTORIAS_DE_USUARIO.md#hu-c05-003) · RN-002, RN-023, RN-025, RN-026, RN-027.

<a id="pa-c05-003a"></a>
#### PA-C05-003A

- **Dado:** Diseño aprobado, recursos requeridos aceptados, semilla inventariada; ejecución se corta tras primer elemento.
- **Cuando:** Generar, interrumpir y reanudar; ejecutar nuevamente.
- **Entonces:** Reconoce hechos completados, conserva identificadores y contenido; crea faltantes una sola vez y registra resultado por objeto.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.

<a id="pa-c05-003b"></a>
#### PA-C05-003B

- **Dado:** Diseño aprobado, recursos requeridos aceptados, semilla inventariada; ejecución se corta tras primer elemento.
- **Cuando:** Generar sin semilla/inventario o forzar actualización ante conflicto sin decisión.
- **Entonces:** Rechaza y explica faltante/conflicto, sin operación destructiva ni estados falsos.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.


**Cobertura:** [RF-C05-004](componentes/C05_SEMILLA_Y_CONSTRUCCION_MOODLE.md#rf-c05-004) · [HU-C05-004](05_HISTORIAS_DE_USUARIO.md#hu-c05-004) · RN-002, RN-008, RN-025, RN-026, RN-027.

<a id="pa-c05-004a"></a>
#### PA-C05-004A

- **Dado:** Lección generada con páginas y tarea pendiente de configuración.
- **Cuando:** Completar en Moodle y comprobar requisitos/ubicaciones.
- **Entonces:** Registra construido, completado y verificado separadamente, con evidencia y versión.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.

<a id="pa-c05-004b"></a>
#### PA-C05-004B

- **Dado:** Lección generada con páginas y tarea pendiente de configuración.
- **Cuando:** Marcar verificado desde CREA sin comprobar configuración real o contenido obligatorio faltante.
- **Entonces:** No considera cumplido el requisito ni habilita revisión final.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.


**Cobertura:** [RF-C05-005](componentes/C05_SEMILLA_Y_CONSTRUCCION_MOODLE.md#rf-c05-005) · [HU-C05-005](05_HISTORIAS_DE_USUARIO.md#hu-c05-005) · RN-011, RN-023, RN-025, RN-027.

<a id="pa-c05-005a"></a>
#### PA-C05-005A

- **Dado:** Actividad asociada eliminada directamente en Moodle.
- **Cuando:** Intentar actualizar o presentar revisión final.
- **Entonces:** Detecta ausencia, exige resolver correspondencia e impacto y conserva asociación anterior como antecedente.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.

<a id="pa-c05-005b"></a>
#### PA-C05-005B

- **Dado:** Actividad asociada eliminada directamente en Moodle.
- **Cuando:** Recrear silenciosamente o asumir que edición Moodle equivale a conformidad.
- **Entonces:** No recrea ni hereda validación; bloquea el avance afectado.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.


**Cobertura:** [RF-C05-006](componentes/C05_SEMILLA_Y_CONSTRUCCION_MOODLE.md#rf-c05-006) · [HU-C05-006](05_HISTORIAS_DE_USUARIO.md#hu-c05-006) · RN-003, RN-007, RN-011, RN-025, RN-027.

<a id="pa-c05-006a"></a>
#### PA-C05-006A

- **Dado:** Curso A ya construido, curso B compatible libre.
- **Cuando:** Solicitar cambio, autorizar y revisar inventario/correspondencias.
- **Entonces:** Conserva vínculo anterior e historial, marca comprobaciones afectadas y exige asociación explícita al nuevo.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.

<a id="pa-c05-006b"></a>
#### PA-C05-006B

- **Dado:** Curso A ya construido, curso B compatible libre.
- **Cuando:** Cambiar por DI sin autorización o copiar aprobaciones/elementos automáticamente.
- **Entonces:** No ejecuta traslado ni conserva conformidades como si B hubiese sido revisado.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.


## C06 — Validación, entrega y recepción EV

**Cobertura:** [RF-C06-001](componentes/C06_VALIDACION_ENTREGA_Y_RECEPCION_EV.md#rf-c06-001) · [HU-C06-001](05_HISTORIAS_DE_USUARIO.md#hu-c06-001) · RN-003, RN-010, RN-012, RN-025, RN-026, RN-027.

<a id="pa-c06-001a"></a>
#### PA-C06-001A

- **Dado:** Curso completo con matriz 80/20, módulos y transversales verificados.
- **Cuando:** Supervisor revisa consolidado y autoriza.
- **Entonces:** Estado Aprobado para validación final, evidencia/versión/autor; DI puede encargar EV.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.

<a id="pa-c06-001b"></a>
#### PA-C06-001B

- **Dado:** Curso completo con matriz 80/20, módulos y transversales verificados.
- **Cuando:** Autorizar con un bloqueo, aprobación sustituida o discrepancia pendiente.
- **Entonces:** Muestra acceso al origen y no autoriza; no basta activar un estado manual.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.


**Cobertura:** [RF-C06-002](componentes/C06_VALIDACION_ENTREGA_Y_RECEPCION_EV.md#rf-c06-002) · [HU-C06-002](05_HISTORIAS_DE_USUARIO.md#hu-c06-002) · RN-004, RN-005, RN-007, RN-008, RN-009, RN-010, RN-027.

<a id="pa-c06-002a"></a>
#### PA-C06-002A

- **Dado:** Aprobación interna vigente; Natalia responsable y Luis participante, ambos habilitados.
- **Cuando:** DI emite encargo y acceden usuarios asignados.
- **Entonces:** En validación por EV, acceso de revisión/antecedentes a Natalia/Luis y no a EV no asignado.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.

<a id="pa-c06-002b"></a>
#### PA-C06-002B

- **Dado:** Aprobación interna vigente; Natalia responsable y Luis participante, ambos habilitados.
- **Cuando:** Encargar antes de aprobación o a antiguo autor del diseño; acceder como EV sin encargo.
- **Entonces:** Rechaza encargo/acceso incompatible; cambiar rol no evita la restricción.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.


**Cobertura:** [RF-C06-003](componentes/C06_VALIDACION_ENTREGA_Y_RECEPCION_EV.md#rf-c06-003) · [HU-C06-003](05_HISTORIAS_DE_USUARIO.md#hu-c06-003) · RN-004, RN-008, RN-010, RN-012, RN-027, RN-028, RN-030.

<a id="pa-c06-003a"></a>
#### PA-C06-003A

- **Dado:** Dos módulos: uno comprobado, otro pendiente; ningún recurso externo en un objeto donde control específico no aplica.
- **Cuando:** Registrar resultados por cada objeto y justificar No aplica pertinente.
- **Entonces:** Conserva resultados diferenciados y rechaza recepción si queda objeto obligatorio pendiente; comprobación de un módulo no cubre otro.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.

<a id="pa-c06-003b"></a>
#### PA-C06-003B

- **Dado:** Dos módulos: uno comprobado, otro pendiente; ningún recurso externo en un objeto donde control específico no aplica.
- **Cuando:** Marcar identidad/versión obligatoria como No aplica o usar una sola marca global para todos.
- **Entonces:** No acepta omisión ni revisión global ficticia; exige cumplimiento por objetos aplicables.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.


**Cobertura:** [RF-C06-004](componentes/C06_VALIDACION_ENTREGA_Y_RECEPCION_EV.md#rf-c06-004) · [HU-C06-004](05_HISTORIAS_DE_USUARIO.md#hu-c06-004) · RN-002, RN-004, RN-010, RN-011, RN-027, RN-028.

<a id="pa-c06-004a"></a>
#### PA-C06-004A

- **Dado:** No cumple por subtítulos; hallazgo didáctico distinto; recomendación estética.
- **Cuando:** DI corrige contenido afectado, EV verifica y registra ajuste técnico permitido.
- **Entonces:** Bloqueos se resuelven con evidencia competente; controles afectados se repiten, recomendación queda registrada sin bloquear por sí sola.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.

<a id="pa-c06-004b"></a>
#### PA-C06-004B

- **Dado:** No cumple por subtítulos; hallazgo didáctico distinto; recomendación estética.
- **Cuando:** EV reescribe diseño o cambiar No cumple a Cumple sin verificar observación vinculada.
- **Entonces:** No permite cambio académico de EV ni oculta bloqueo persistente.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.


**Cobertura:** [RF-C06-005](componentes/C06_VALIDACION_ENTREGA_Y_RECEPCION_EV.md#rf-c06-005) · [HU-C06-005](05_HISTORIAS_DE_USUARIO.md#hu-c06-005) · RN-002, RN-004, RN-010, RN-012, RN-026, RN-027.

<a id="pa-c06-005a"></a>
#### PA-C06-005A

- **Dado:** Chequeo completo conforme con recomendación menor identificada.
- **Cuando:** EV declara listo; DI presenta expediente de la misma revisión.
- **Entonces:** Dos actos distintos, revisión y responsables visibles; pendiente de recepción, aún sin cierre.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.

<a id="pa-c06-005b"></a>
#### PA-C06-005B

- **Dado:** Chequeo completo conforme con recomendación menor identificada.
- **Cuando:** DI entrega revisión diferente o EV declara listo con bloqueo/criterio pendiente.
- **Entonces:** Rechaza y señala necesidad de nueva comprobación/revisión.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.


**Cobertura:** [RF-C06-006](componentes/C06_VALIDACION_ENTREGA_Y_RECEPCION_EV.md#rf-c06-006) · [HU-C06-006](05_HISTORIAS_DE_USUARIO.md#hu-c06-006) · RN-004, RN-008, RN-009, RN-010, RN-012, RN-014, RN-019, RN-024.

<a id="pa-c06-006a"></a>
#### PA-C06-006A

- **Dado:** Entrega DI completa revisión 3, lista conforme y responsable Natalia.
- **Cuando:** Responsable registra constancia.
- **Entonces:** Cierre recibido conforme, expediente consultable por asignados, actuaciones congeladas hasta reapertura.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.

<a id="pa-c06-006b"></a>
#### PA-C06-006B

- **Dado:** Entrega DI completa revisión 3, lista conforme y responsable Natalia.
- **Cuando:** Recibir por persona ajena, autor histórico, sin presentación DI o con bloqueo.
- **Entonces:** Deniega en servidor y no crea recepción, incluso con petición repetida o cambio de rol.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.


**Cobertura:** [RF-C06-007](componentes/C06_VALIDACION_ENTREGA_Y_RECEPCION_EV.md#rf-c06-007) · [HU-C06-007](05_HISTORIAS_DE_USUARIO.md#hu-c06-007) · RN-003, RN-009, RN-010, RN-014, RN-023, RN-025, RN-027.

<a id="pa-c06-007a"></a>
#### PA-C06-007A

- **Dado:** Curso recibido, se modifica solo módulo 2; semilla libre de otro proyecto activo.
- **Cuando:** Autorizar reapertura, revisar módulo 2, encargar/recibir nueva revisión.
- **Entonces:** Recepción anterior intacta; solo alcance y dependencias requieren nueva conformidad; nueva recepción se agrega sin reemplazar.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.

<a id="pa-c06-007b"></a>
#### PA-C06-007B

- **Dado:** Curso recibido, se modifica solo módulo 2; semilla libre de otro proyecto activo.
- **Cuando:** Reabrir sin motivo, con semilla ocupada o regenerar encargo al navegar.
- **Entonces:** Rechaza o exige resolver asociación; navegar no crea actos ni valida.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.


## C07 — Notificaciones y calendario

**Cobertura:** [RF-C07-001](componentes/C07_NOTIFICACIONES_Y_CALENDARIO.md#rf-c07-001) · [HU-C07-001](05_HISTORIAS_DE_USUARIO.md#hu-c07-001) · RN-007, RN-008, RN-012, RN-022, RN-028.

<a id="pa-c07-001a"></a>
#### PA-C07-001A

- **Dado:** Aviso leído de revisión pendiente y otra versión sustituida.
- **Cuando:** Abrir aviso, luego realizar validación; consultar pendiente sustituido.
- **Entonces:** Leer conserva pendiente; acto de negocio lo resuelve; sustituido queda sin efecto trazado, no desaparece como si nunca existió.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.

<a id="pa-c07-001b"></a>
#### PA-C07-001B

- **Dado:** Aviso leído de revisión pendiente y otra versión sustituida.
- **Cuando:** Marcar leído y pretender quitar bloqueo o seguir avisando versión retirada.
- **Entonces:** No resuelve bloqueo por lectura ni avisa sobre solicitud sin efecto.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.


**Cobertura:** [RF-C07-002](componentes/C07_NOTIFICACIONES_Y_CALENDARIO.md#rf-c07-002) · [HU-C07-002](05_HISTORIAS_DE_USUARIO.md#hu-c07-002) · RN-004, RN-007, RN-012, RN-017, RN-022, RN-023.

<a id="pa-c07-002a"></a>
#### PA-C07-002A

- **Dado:** DI presenta revisión a experto y supervisor; tres hallazgos en una devolución.
- **Cuando:** Formalizar presentación/devolución y repetir proceso de envío tras interrupción.
- **Entonces:** Destinatarios pertinentes reciben aviso accionable sin duplicados; guardados no generan correo; hallazgos de revisión pueden agruparse.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.

<a id="pa-c07-002b"></a>
#### PA-C07-002B

- **Dado:** DI presenta revisión a experto y supervisor; tres hallazgos en una devolución.
- **Cuando:** Notificar a productor sin perfil, antiguo asignado o generar resumen diario.
- **Entonces:** No envía a esos destinos ni incorpora resumen diario al alcance inicial.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.


**Cobertura:** [RF-C07-003](componentes/C07_NOTIFICACIONES_Y_CALENDARIO.md#rf-c07-003) · [HU-C07-003](05_HISTORIAS_DE_USUARIO.md#hu-c07-003) · RN-012, RN-013, RN-020, RN-021, RN-022, RN-023.

<a id="pa-c07-003a"></a>
#### PA-C07-003A

- **Dado:** Vence viernes 11 dic 2026; lunes 14 cierre institucional.
- **Cuando:** Calcular -1, vencimiento y escalamiento con calendario; luego resolver.
- **Entonces:** Aviso previo jueves 10, Vence hoy viernes 11, +1 martes 15, +3 jueves 17, siguiente cada tres hábiles; al resolver no quedan envíos futuros.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.

<a id="pa-c07-003b"></a>
#### PA-C07-003B

- **Dado:** Vence viernes 11 dic 2026; lunes 14 cierre institucional.
- **Cuando:** Tratar sin fecha como atrasado o acumular y disparar todos avisos pausados al reanudar.
- **Entonces:** No vence sin fecha ni genera avalancha; revisión de compromisos y destinos precede avisos futuros.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.


**Cobertura:** [RF-C07-004](componentes/C07_NOTIFICACIONES_Y_CALENDARIO.md#rf-c07-004) · [HU-C07-004](05_HISTORIAS_DE_USUARIO.md#hu-c07-004) · RN-003, RN-007, RN-020, RN-021, RN-022.

<a id="pa-c07-004a"></a>
#### PA-C07-004A

- **Dado:** Compromiso vigente 14 dic; líder registra cierre 14 dic.
- **Cuando:** Publicar calendario y revisar advertencia sobre compromiso existente.
- **Entonces:** Fecha sigue 14 dic, avisos futuros se recalculan y coordinación recibe advertencia para confirmar/reprogramar.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.

<a id="pa-c07-004b"></a>
#### PA-C07-004B

- **Dado:** Compromiso vigente 14 dic; líder registra cierre 14 dic.
- **Cuando:** Cambiar fecha automáticamente, retrofechar aprobación o DI alterar general sin líder.
- **Entonces:** No permite; registra fecha real del acto y requiere decisión de reprogramación.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.


## Condiciones transversales obligatorias

**Cobertura:** [RF-X-001](08_PLAN_DE_IMPLEMENTACION_Y_ENTREGA.md#rf-x-001) · [HU-X-001](05_HISTORIAS_DE_USUARIO.md#hu-x-001) · RN-002, RN-003, RN-004, RN-005, RN-008, RN-009.

<a id="pa-x-001a"></a>
#### PA-X-001A

- **Dado:** Usuarios de unidades distintas y cuatro funciones, archivos internos y objetos Moodle asociados.
- **Cuando:** Ejecutar consultas y acciones autorizadas con sesiones reales separadas.
- **Entonces:** Solo ven/actúan según ámbito, asignación y etapa; curso y archivos reflejan la misma restricción.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.

<a id="pa-x-001b"></a>
#### PA-X-001B

- **Dado:** Usuarios de unidades distintas y cuatro funciones, archivos internos y objetos Moodle asociados.
- **Cuando:** Cambiar identificadores en peticiones, descargar archivo ajeno, enviar formulario sin protección o contenido que intente ejecutarse.
- **Entonces:** Deniega acceso/actuación y trata contenido de forma segura; no filtra expediente ni modifica otro proyecto.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.


**Cobertura:** [RF-X-002](08_PLAN_DE_IMPLEMENTACION_Y_ENTREGA.md#rf-x-002) · [HU-X-002](05_HISTORIAS_DE_USUARIO.md#hu-x-002) · RN-010, RN-023, RN-027.

<a id="pa-x-002a"></a>
#### PA-X-002A

- **Dado:** Dos usuarios abren la misma revisión vigente.
- **Cuando:** Uno presenta nueva revisión y el otro intenta aprobar la anterior.
- **Entonces:** Se conserva nueva versión y se pide actualizar revisión; no se pierde trabajo ni se genera aprobación vigente falsa.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.

<a id="pa-x-002b"></a>
#### PA-X-002B

- **Dado:** Dos usuarios abren la misma revisión vigente.
- **Cuando:** Repetir doble clic sobre recepción, aprobación, entrega, iniciativa o generación.
- **Entonces:** No duplica efectos ni identifica un reintento como nuevo acto.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.


**Cobertura:** [RF-X-003](08_PLAN_DE_IMPLEMENTACION_Y_ENTREGA.md#rf-x-003) · [HU-X-003](05_HISTORIAS_DE_USUARIO.md#hu-x-003) · RN-010, RN-018, RN-023, RN-025.

<a id="pa-x-003a"></a>
#### PA-X-003A

- **Dado:** Carga formal y generación de varios objetos en ejecución.
- **Cuando:** Interrumpir red/proceso a mitad; volver a entrar y reintentar.
- **Entonces:** Solo completa faltantes, informa situación y conserva copias y objetos válidos anteriores.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.

<a id="pa-x-003b"></a>
#### PA-X-003B

- **Dado:** Carga formal y generación de varios objetos en ejecución.
- **Cuando:** Marcar presentación completa con archivo incompleto o repetir todo creando duplicados.
- **Entonces:** No registra éxito completo y el reintento no duplica ni sobrescribe.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.


**Cobertura:** [RF-X-004](08_PLAN_DE_IMPLEMENTACION_Y_ENTREGA.md#rf-x-004) · [HU-X-004](05_HISTORIAS_DE_USUARIO.md#hu-x-004) · RN-007, RN-010, RN-019, RN-025.

<a id="pa-x-004a"></a>
#### PA-X-004A

- **Dado:** Proyecto recibido con reapertura, versiones de guion y asociaciones a lecciones y actividades.
- **Cuando:** Respaldar y restaurar en entorno separado; recorrer expediente y vínculos.
- **Entonces:** Se recuperan datos, archivos y referencias correctamente autorizados; se puede reconstruir cada decisión.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.

<a id="pa-x-004b"></a>
#### PA-X-004B

- **Dado:** Proyecto recibido con reapertura, versiones de guion y asociaciones a lecciones y actividades.
- **Cuando:** Restaurar solo curso o perder archivos/relaciones de CREA.
- **Entonces:** No se acepta la restauración como íntegra; se registra brecha e impide salida a producción.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.


**Cobertura:** [RF-X-005](08_PLAN_DE_IMPLEMENTACION_Y_ENTREGA.md#rf-x-005) · [HU-X-005](05_HISTORIAS_DE_USUARIO.md#hu-x-005) · RN-008, RN-019, RN-024, RN-025.

<a id="pa-x-005a"></a>
#### PA-X-005A

- **Dado:** Entorno institucional de prueba y copia de versión anterior con proyectos.
- **Cuando:** Instalar limpio y actualizar copia con expedientes existentes.
- **Entonces:** Permisos, archivos, estados, historial y correspondencias se conservan; instalación no expone cursos ni carga demos como datos institucionales.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.

<a id="pa-x-005b"></a>
#### PA-X-005B

- **Dado:** Entorno institucional de prueba y copia de versión anterior con proyectos.
- **Cuando:** Actualizar con migración fallida o dependencia institucional no compatible.
- **Entonces:** Informa fallo y procedimiento de recuperación; no declara actualización correcta ni deja aprobaciones corruptas.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.


**Cobertura:** [RF-X-006](08_PLAN_DE_IMPLEMENTACION_Y_ENTREGA.md#rf-x-006) · [HU-X-006](05_HISTORIAS_DE_USUARIO.md#hu-x-006) · RN-030.

<a id="pa-x-006a"></a>
#### PA-X-006A

- **Dado:** Representantes de cuatro roles, escritorio y pantalla estrecha, formulario sin guardar.
- **Cuando:** Completar recorrido con teclado y cambiar de vista o caducar sesión en edición.
- **Entonces:** Acciones accesibles, contexto legible y advertencia/recuperación adecuada; no pierde texto silenciosamente.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.

<a id="pa-x-006b"></a>
#### PA-X-006B

- **Dado:** Representantes de cuatro roles, escritorio y pantalla estrecha, formulario sin guardar.
- **Cuando:** Depender solo de color, dejar foco detrás de modal o esconder acciones fuera de pantalla.
- **Entonces:** Se registra defecto de accesibilidad/usabilidad y se corrige antes de aceptación pertinente.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.


**Cobertura:** [RF-X-007](08_PLAN_DE_IMPLEMENTACION_Y_ENTREGA.md#rf-x-007) · [HU-X-007](05_HISTORIAS_DE_USUARIO.md#hu-x-007) · RN-015, RN-018, RN-019.

<a id="pa-x-007a"></a>
#### PA-X-007A

- **Dado:** Volumen y tiempos objetivo acordados con equipo técnico y configuración de almacenamiento documentada.
- **Cuando:** Ejecutar carga representativa y consultar centro, proyecto y archivos.
- **Entonces:** Cumple objetivos documentados y mantiene integridad; interfaz muestra límites efectivos compatibles con Moodle/alojamiento.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.

<a id="pa-x-007b"></a>
#### PA-X-007B

- **Dado:** Volumen y tiempos objetivo acordados con equipo técnico y configuración de almacenamiento documentada.
- **Cuando:** Fijar 250 MB en interfaz si el entorno solo admite menos o usar horas académicas para dimensionar esfuerzo humano.
- **Entonces:** No promete tamaño imposible ni usa esa conversión; se corrige configuración y comunica límite efectivo.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.


**Cobertura:** [RF-X-008](08_PLAN_DE_IMPLEMENTACION_Y_ENTREGA.md#rf-x-008) · [HU-X-008](05_HISTORIAS_DE_USUARIO.md#hu-x-008) · RN-008, RN-019, RN-024, RN-030.

<a id="pa-x-008a"></a>
#### PA-X-008A

- **Dado:** Dos cursos preparados: uno con reutilización y otro con cambios/producción propia.
- **Cuando:** Completar desde iniciativa hasta recepción, incluyendo devolución, ajuste, cambio y comprobación de semilla.
- **Entonces:** Todos escenarios obligatorios tienen evidencia y versión del plugin; conformidades funcional y técnica separadas de recepción EV de cursos.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.

<a id="pa-x-008b"></a>
#### PA-X-008B

- **Dado:** Dos cursos preparados: uno con reutilización y otro con cambios/producción propia.
- **Cuando:** Liberar con prueba obligatoria fallida, defecto crítico o solo pruebas HTML.
- **Entonces:** No se autoriza producción; registra defectos y reejecuta escenarios afectados tras corregir.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.


**Cobertura:** [RF-X-009](08_PLAN_DE_IMPLEMENTACION_Y_ENTREGA.md#rf-x-009) · [HU-X-009](05_HISTORIAS_DE_USUARIO.md#hu-x-009) · RN-007, RN-010, RN-018, RN-019.

<a id="pa-x-009a"></a>
#### PA-X-009A

- **Dado:** Archivo aprobado, borrador no utilizado y evidencia incorrecta referenciada.
- **Cuando:** Crear corrección relacionada y retirar únicamente borrador no citado.
- **Entonces:** Acto previo y archivo siguen consultables; nueva evidencia explica corrección y conservación.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.

<a id="pa-x-009b"></a>
#### PA-X-009B

- **Dado:** Archivo aprobado, borrador no utilizado y evidencia incorrecta referenciada.
- **Cuando:** Aplicar limpieza por años o cambiar autor histórico al reasignar.
- **Entonces:** No se ejecuta depuración ni altera autoría; cualquier política futura exige aprobación institucional explícita.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.


**Cobertura:** [RF-X-010](08_PLAN_DE_IMPLEMENTACION_Y_ENTREGA.md#rf-x-010) · [HU-X-010](05_HISTORIAS_DE_USUARIO.md#hu-x-010) · RN-001, RN-024, RN-029.

<a id="pa-x-010a"></a>
#### PA-X-010A

- **Dado:** Prototipo con once filas EV, disponibilidad ficticia y paquetes de plantilla de ejemplo.
- **Cuando:** Diseñar interfaz definitiva con doce criterios EV y documentar parámetros reales pendientes.
- **Entonces:** Se preservan controles aprobados, se retiran valores ficticios de producción y las incertidumbres quedan registradas antes de implementación dependiente.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.

<a id="pa-x-010b"></a>
#### PA-X-010B

- **Dado:** Prototipo con once filas EV, disponibilidad ficticia y paquetes de plantilla de ejemplo.
- **Cuando:** Copiar once filas como checklist exhaustivo o nombres de actores/paquetes como permisos reales.
- **Entonces:** Se rechaza la interpretación y se remite a la regla/dato aprobado correspondiente.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.


## Comprobaciones específicas de los doce controles EV

Todas amplían RF-C06-003 y HU-C06-003; los criterios se definen en C06. Repetir por los objetos/versiones existentes, con cuentas de prueba autorizadas y sin crear participación académica real en el curso de construcción.

**Control:** EV-01 · **Requisito:** RF-C06-003 · **Historia:** HU-C06-003.

<a id="pa-ev-001a"></a>
#### PA-EV-001A

- **Dado:** EV nominal con encargo vigente; dos objetos aplicables al control EV-01 (Identidad y versión) en revisión identificada.
- **Cuando:** Comprobar en el curso real: Curso, proyecto, base curricular y revisión coinciden con encargo. Registrar por cada objeto Identidad/enlace de curso y revisión.
- **Entonces:** Cada resultado guarda persona, función, fecha, objeto y versión y permite rastrear evidencia. Solo los objetos efectivamente comprobados quedan conformes; los otros siguen pendientes.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.

<a id="pa-ev-001b"></a>
#### PA-EV-001B

- **Dado:** EV nominal con encargo vigente; dos objetos aplicables al control EV-01 (Identidad y versión) en revisión identificada.
- **Cuando:** Introducir incumplimiento en uno de los objetos: Curso o versión incorrectos. Intentar registrar listo/recibir el curso o eludirlo mediante No aplica sin fundamento.
- **Entonces:** Se registra No cumple/hallazgo y se impide listo/recepción mientras falte conformidad obligatoria. No aplica no omite una obligación. Los resultados de otros objetos no encubren el incumplimiento.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.


**Control:** EV-02 · **Requisito:** RF-C06-003 · **Historia:** HU-C06-003.

<a id="pa-ev-002a"></a>
#### PA-EV-002A

- **Dado:** EV nominal con encargo vigente; dos objetos aplicables al control EV-02 (Validaciones previas) en revisión identificada.
- **Cuando:** Comprobar en el curso real: Conformidades exigibles vigentes por entregable. Registrar por cada objeto Referencias a decisiones y versiones.
- **Entonces:** Cada resultado guarda persona, función, fecha, objeto y versión y permite rastrear evidencia. Solo los objetos efectivamente comprobados quedan conformes; los otros siguen pendientes.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.

<a id="pa-ev-002b"></a>
#### PA-EV-002B

- **Dado:** EV nominal con encargo vigente; dos objetos aplicables al control EV-02 (Validaciones previas) en revisión identificada.
- **Cuando:** Introducir incumplimiento en uno de los objetos: Falta o perdió vigencia una validación obligatoria. Intentar registrar listo/recibir el curso o eludirlo mediante No aplica sin fundamento.
- **Entonces:** Se registra No cumple/hallazgo y se impide listo/recepción mientras falte conformidad obligatoria. No aplica no omite una obligación. Los resultados de otros objetos no encubren el incumplimiento.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.


**Control:** EV-03 · **Requisito:** RF-C06-003 · **Historia:** HU-C06-003.

<a id="pa-ev-003a"></a>
#### PA-EV-003A

- **Dado:** EV nominal con encargo vigente; dos objetos aplicables al control EV-03 (Estructura y completitud) en revisión identificada.
- **Cuando:** Comprobar en el curso real: Módulos, momentos y transversales previstos, sin marcadores/faltantes obligatorios. Registrar por cada objeto Comparación con diseño y ubicaciones.
- **Entonces:** Cada resultado guarda persona, función, fecha, objeto y versión y permite rastrear evidencia. Solo los objetos efectivamente comprobados quedan conformes; los otros siguen pendientes.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.

<a id="pa-ev-003b"></a>
#### PA-EV-003B

- **Dado:** EV nominal con encargo vigente; dos objetos aplicables al control EV-03 (Estructura y completitud) en revisión identificada.
- **Cuando:** Introducir incumplimiento en uno de los objetos: Falta o difiere un componente requerido. Intentar registrar listo/recibir el curso o eludirlo mediante No aplica sin fundamento.
- **Entonces:** Se registra No cumple/hallazgo y se impide listo/recepción mientras falte conformidad obligatoria. No aplica no omite una obligación. Los resultados de otros objetos no encubren el incumplimiento.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.


**Control:** EV-04 · **Requisito:** RF-C06-003 · **Historia:** HU-C06-003.

<a id="pa-ev-004a"></a>
#### PA-EV-004A

- **Dado:** EV nominal con encargo vigente; dos objetos aplicables al control EV-04 (Navegación) en revisión identificada.
- **Cuando:** Comprobar en el curso real: Recorridos, menús, secuencias y enlaces funcionan. Registrar por cada objeto Rutas comprobadas y resultados por objeto.
- **Entonces:** Cada resultado guarda persona, función, fecha, objeto y versión y permite rastrear evidencia. Solo los objetos efectivamente comprobados quedan conformes; los otros siguen pendientes.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.

<a id="pa-ev-004b"></a>
#### PA-EV-004B

- **Dado:** EV nominal con encargo vigente; dos objetos aplicables al control EV-04 (Navegación) en revisión identificada.
- **Cuando:** Introducir incumplimiento en uno de los objetos: Impide acceder/completar recorrido requerido. Intentar registrar listo/recibir el curso o eludirlo mediante No aplica sin fundamento.
- **Entonces:** Se registra No cumple/hallazgo y se impide listo/recepción mientras falte conformidad obligatoria. No aplica no omite una obligación. Los resultados de otros objetos no encubren el incumplimiento.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.


**Control:** EV-05 · **Requisito:** RF-C06-003 · **Historia:** HU-C06-003.

<a id="pa-ev-005a"></a>
#### PA-EV-005A

- **Dado:** EV nominal con encargo vigente; dos objetos aplicables al control EV-05 (Recursos y archivos) en revisión identificada.
- **Cuando:** Comprobar en el curso real: Versiones aceptadas, apertura y funcionamiento multimedia. Registrar por cada objeto Recurso/versión/ubicación y comprobación.
- **Entonces:** Cada resultado guarda persona, función, fecha, objeto y versión y permite rastrear evidencia. Solo los objetos efectivamente comprobados quedan conformes; los otros siguen pendientes.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.

<a id="pa-ev-005b"></a>
#### PA-EV-005B

- **Dado:** EV nominal con encargo vigente; dos objetos aplicables al control EV-05 (Recursos y archivos) en revisión identificada.
- **Cuando:** Introducir incumplimiento en uno de los objetos: Requerido incorrecto, inaccesible o sin aceptar. Intentar registrar listo/recibir el curso o eludirlo mediante No aplica sin fundamento.
- **Entonces:** Se registra No cumple/hallazgo y se impide listo/recepción mientras falte conformidad obligatoria. No aplica no omite una obligación. Los resultados de otros objetos no encubren el incumplimiento.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.


**Control:** EV-06 · **Requisito:** RF-C06-003 · **Historia:** HU-C06-003.

<a id="pa-ev-006a"></a>
#### PA-EV-006A

- **Dado:** EV nominal con encargo vigente; dos objetos aplicables al control EV-06 (Actividades) en revisión identificada.
- **Cuando:** Comprobar en el curso real: Foros, tareas y cuestionarios completos y operables según diseño. Registrar por cada objeto Participación/entrega/intento de prueba por actividad.
- **Entonces:** Cada resultado guarda persona, función, fecha, objeto y versión y permite rastrear evidencia. Solo los objetos efectivamente comprobados quedan conformes; los otros siguen pendientes.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.

<a id="pa-ev-006b"></a>
#### PA-EV-006B

- **Dado:** EV nominal con encargo vigente; dos objetos aplicables al control EV-06 (Actividades) en revisión identificada.
- **Cuando:** Introducir incumplimiento en uno de los objetos: Actividad obligatoria incompleta o no realizable. Intentar registrar listo/recibir el curso o eludirlo mediante No aplica sin fundamento.
- **Entonces:** Se registra No cumple/hallazgo y se impide listo/recepción mientras falte conformidad obligatoria. No aplica no omite una obligación. Los resultados de otros objetos no encubren el incumplimiento.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.


**Control:** EV-07 · **Requisito:** RF-C06-003 · **Historia:** HU-C06-003.

<a id="pa-ev-007a"></a>
#### PA-EV-007A

- **Dado:** EV nominal con encargo vigente; dos objetos aplicables al control EV-07 (Evaluación) en revisión identificada.
- **Cuando:** Comprobar en el curso real: Ponderaciones, criterios e instrumentos/configuración corresponden a matriz. Registrar por cada objeto Comparación y resultados de pruebas pertinentes.
- **Entonces:** Cada resultado guarda persona, función, fecha, objeto y versión y permite rastrear evidencia. Solo los objetos efectivamente comprobados quedan conformes; los otros siguen pendientes.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.

<a id="pa-ev-007b"></a>
#### PA-EV-007B

- **Dado:** EV nominal con encargo vigente; dos objetos aplicables al control EV-07 (Evaluación) en revisión identificada.
- **Cuando:** Introducir incumplimiento en uno de los objetos: Alteración de calificación o condiciones previstas. Intentar registrar listo/recibir el curso o eludirlo mediante No aplica sin fundamento.
- **Entonces:** Se registra No cumple/hallazgo y se impide listo/recepción mientras falte conformidad obligatoria. No aplica no omite una obligación. Los resultados de otros objetos no encubren el incumplimiento.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.


**Control:** EV-08 · **Requisito:** RF-C06-003 · **Historia:** HU-C06-003.

<a id="pa-ev-008a"></a>
#### PA-EV-008A

- **Dado:** EV nominal con encargo vigente; dos objetos aplicables al control EV-08 (Acceso y finalización) en revisión identificada.
- **Cuando:** Comprobar en el curso real: Visibilidad/restricciones/finalización corresponden al diseño en semilla. Registrar por cada objeto Perfiles y condiciones de prueba efectivos.
- **Entonces:** Cada resultado guarda persona, función, fecha, objeto y versión y permite rastrear evidencia. Solo los objetos efectivamente comprobados quedan conformes; los otros siguen pendientes.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.

<a id="pa-ev-008b"></a>
#### PA-EV-008B

- **Dado:** EV nominal con encargo vigente; dos objetos aplicables al control EV-08 (Acceso y finalización) en revisión identificada.
- **Cuando:** Introducir incumplimiento en uno de los objetos: Acceso o bloqueo incorrectos que impiden cumplir o exponen datos. Intentar registrar listo/recibir el curso o eludirlo mediante No aplica sin fundamento.
- **Entonces:** Se registra No cumple/hallazgo y se impide listo/recepción mientras falte conformidad obligatoria. No aplica no omite una obligación. Los resultados de otros objetos no encubren el incumplimiento.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.


**Control:** EV-09 · **Requisito:** RF-C06-003 · **Historia:** HU-C06-003.

<a id="pa-ev-009a"></a>
#### PA-EV-009A

- **Dado:** EV nominal con encargo vigente; dos objetos aplicables al control EV-09 (Guía e información interna) en revisión identificada.
- **Cuando:** Comprobar en el curso real: Guía vigente y acceso autorizado de guiones/observaciones/evidencias. Registrar por cada objeto Referencias y comprobación real de permisos.
- **Entonces:** Cada resultado guarda persona, función, fecha, objeto y versión y permite rastrear evidencia. Solo los objetos efectivamente comprobados quedan conformes; los otros siguen pendientes.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.

<a id="pa-ev-009b"></a>
#### PA-EV-009B

- **Dado:** EV nominal con encargo vigente; dos objetos aplicables al control EV-09 (Guía e información interna) en revisión identificada.
- **Cuando:** Introducir incumplimiento en uno de los objetos: Falta entregable interno obligatorio o hay exposición indebida. Intentar registrar listo/recibir el curso o eludirlo mediante No aplica sin fundamento.
- **Entonces:** Se registra No cumple/hallazgo y se impide listo/recepción mientras falte conformidad obligatoria. No aplica no omite una obligación. Los resultados de otros objetos no encubren el incumplimiento.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.


**Control:** EV-10 · **Requisito:** RF-C06-003 · **Historia:** HU-C06-003.

<a id="pa-ev-010a"></a>
#### PA-EV-010A

- **Dado:** EV nominal con encargo vigente; dos objetos aplicables al control EV-10 (Presentación y accesibilidad) en revisión identificada.
- **Cuando:** Comprobar en el curso real: Legibilidad, teclado, alternativas exigibles; escritorio y móvil. Registrar por cada objeto Ubicación y resultado de comprobaciones concretas.
- **Entonces:** Cada resultado guarda persona, función, fecha, objeto y versión y permite rastrear evidencia. Solo los objetos efectivamente comprobados quedan conformes; los otros siguen pendientes.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.

<a id="pa-ev-010b"></a>
#### PA-EV-010B

- **Dado:** EV nominal con encargo vigente; dos objetos aplicables al control EV-10 (Presentación y accesibilidad) en revisión identificada.
- **Cuando:** Introducir incumplimiento en uno de los objetos: Impide acceso/comprensión/actividad o incumple obligación; estética menor es recomendación. Intentar registrar listo/recibir el curso o eludirlo mediante No aplica sin fundamento.
- **Entonces:** Se registra No cumple/hallazgo y se impide listo/recepción mientras falte conformidad obligatoria. No aplica no omite una obligación. Los resultados de otros objetos no encubren el incumplimiento.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.


**Control:** EV-11 · **Requisito:** RF-C06-003 · **Historia:** HU-C06-003.

<a id="pa-ev-011a"></a>
#### PA-EV-011A

- **Dado:** EV nominal con encargo vigente; dos objetos aplicables al control EV-11 (Fuentes y atribuciones) en revisión identificada.
- **Cuando:** Comprobar en el curso real: Fuentes, atribuciones y condiciones de uso requeridas registradas y donde corresponda. Registrar por cada objeto Fichas y ubicaciones verificadas.
- **Entonces:** Cada resultado guarda persona, función, fecha, objeto y versión y permite rastrear evidencia. Solo los objetos efectivamente comprobados quedan conformes; los otros siguen pendientes.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.

<a id="pa-ev-011b"></a>
#### PA-EV-011B

- **Dado:** EV nominal con encargo vigente; dos objetos aplicables al control EV-11 (Fuentes y atribuciones) en revisión identificada.
- **Cuando:** Introducir incumplimiento en uno de los objetos: Falta información necesaria para autorizar uso. Intentar registrar listo/recibir el curso o eludirlo mediante No aplica sin fundamento.
- **Entonces:** Se registra No cumple/hallazgo y se impide listo/recepción mientras falte conformidad obligatoria. No aplica no omite una obligación. Los resultados de otros objetos no encubren el incumplimiento.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.


**Control:** EV-12 · **Requisito:** RF-C06-003 · **Historia:** HU-C06-003.

<a id="pa-ev-012a"></a>
#### PA-EV-012A

- **Dado:** EV nominal con encargo vigente; dos objetos aplicables al control EV-12 (Expediente de entrega) en revisión identificada.
- **Cuando:** Comprobar en el curso real: DI presenta entregables/versiones/evidencias inequívocos y accesibles a EV. Registrar por cada objeto Relación de entregables y constancia de presentación.
- **Entonces:** Cada resultado guarda persona, función, fecha, objeto y versión y permite rastrear evidencia. Solo los objetos efectivamente comprobados quedan conformes; los otros siguen pendientes.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.

<a id="pa-ev-012b"></a>
#### PA-EV-012B

- **Dado:** EV nominal con encargo vigente; dos objetos aplicables al control EV-12 (Expediente de entrega) en revisión identificada.
- **Cuando:** Introducir incumplimiento en uno de los objetos: Expediente incompleto, inaccesible o contradictorio. Intentar registrar listo/recibir el curso o eludirlo mediante No aplica sin fundamento.
- **Entonces:** Se registra No cumple/hallazgo y se impide listo/recepción mientras falte conformidad obligatoria. No aplica no omite una obligación. Los resultados de otros objetos no encubren el incumplimiento.
- **Evidencia a recoger:** actuación o rechazo con persona/función/objeto/versión; estado y datos antes/después; comprobación de permisos y ausencia de efectos indebidos cuando aplique.
- **Estado:** no ejecutada en el plugin.


## Recorridos integrales obligatorios

No son nuevos requisitos: componen las pruebas PA anteriores. Registrar una ejecución integral además de evidencias unitarias.

1. **Desde demanda a recepción:** iniciativa → programación con syllabus pendiente → incorporación/adopción → inicio DI sin semilla → diseño transversal/modular → validaciones → recursos/guiones/candidatos aceptados → semilla/inventario → construcción/verificación → aprobación supervisor → encargo → devolución → ajuste/verificación EV → listo → presentación DI → recepción. Ver PA-C01, PA-C02, PA-C03, PA-C04, PA-C05 y PA-C06.
2. **Reutilización:** inventario conserva institucionales y asocia presentación/actividad existentes; generación repetida e interrumpida no duplica; externa aceptada por pertinencia/uso; discrepancia Moodle localizada resuelta antes de EV. Ver PA-C04, PA-C05 y PA-X-003.
3. **Excepciones y estructura:** guion en producción cambia; pausa solicitada/confirmada; cancelar necesidad resolviendo uso; sustituir una utilización; resolver desacuerdo; reorganizar contenido, cambiar base concurrentemente y reformular. Ver PA-C03-009, PA-C04-006 a PA-C04-009 y PA-X-002.
4. **Funciones y conservación:** experto+líder competente, dos decisiones; sustitución retira acceso sin cambiar autores; antiguo DI no recibe; suspender/retomar y reabrir recibido conservando acto previo; respaldo/restauración íntegros. Ver PA-C01-004, PA-C01-009, PA-C06-007 y PA-X-001/004/009.
5. **Tiempo y operación:** cierre institucional modifica avisos, no fechas; avisos según días hábiles, sin fecha no vence, leer no resuelve, reasignar actualiza destinatarios, resolver/suspender/cancelar detiene o pausa como corresponde. Ver PA-C07 y PA-X-005/007/008.

Cada recorrido se ejecuta también con intentos inválidos descritos en B. Identificar por ID cualquier prueba fallida, no ocultarla dentro de una conclusión general de recorrido aprobado.

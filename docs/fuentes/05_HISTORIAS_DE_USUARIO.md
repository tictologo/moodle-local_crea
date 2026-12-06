# Historias de usuario

**Producto:** CREA - Gestión de la virtualización · plugin local_crea para Moodle 4.5.

**Base documental:** acuerdos aprobados y prototipo unificado V2.33. **Edición:** 1.0 · 2026-12-05.


## Uso

Historias agrupadas por componente, sin prioridad numérica ficticia ni estimación de esfuerzo. Cada historia expresa resultado, referencia su requisito normativo y contiene aceptación positiva y de rechazo. Los escenarios detallados están en 06; las reglas compartidas se definen una vez en 02. Todo elemento inicial es obligatorio salvo exclusión explícita del alcance; el orden de implementación está en 08.

## C01 — Centro de dirección

<a id="hu-c01-001"></a>
### HU-C01-001 — Registrar iniciativa

**Como** líder, **quiero** registrar demanda aún incompleta, **para** conservarla antes de comprometer el proyecto.

**Requisito:** [RF-C01-001](componentes/C01_CENTRO_DE_DIRECCION.md#rf-c01-001). **Reglas:** [RN-003](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-003), [RN-020](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-020), [RN-024](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-024), [RN-026](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-026). **Interfaz:** [UI-C01-001](04_DISENO_DE_INTERFACES.md#ui-c01-001).

**Condiciones previas:** Líder de unidad A; demanda sin DI ni fecha.

**Criterios de aceptación:**

1. Se conserva incompleta, cuenta en Por programar y no figura como proyecto iniciado.
2. Se indican campos faltantes; no se crea inicio real ni habilita edición operativa.
3. El resultado corresponde a la asignación, estado y versión vigentes; hechos/decisiones conservan autor y evidencia cuando se exige.

**Escenarios:** [PA-C01-001A](06_PRUEBAS_DE_ACEPTACION.md#pa-c01-001a), [PA-C01-001B](06_PRUEBAS_DE_ACEPTACION.md#pa-c01-001b).

<a id="hu-c01-002"></a>
### HU-C01-002 — Programar con mínimos

**Como** líder, **quiero** acordar responsables, alcance y fechas, **para** asumir un compromiso institucional sustentado.

**Requisito:** [RF-C01-002](componentes/C01_CENTRO_DE_DIRECCION.md#rf-c01-002). **Reglas:** [RN-003](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-003), [RN-005](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-005), [RN-015](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-015), [RN-020](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-020), [RN-026](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-026). **Interfaz:** [UI-C01-001](04_DISENO_DE_INTERFACES.md#ui-c01-001).

**Condiciones previas:** Iniciativa con valoración del DI, dependencia identificada y syllabus pendiente.

**Criterios de aceptación:**

1. Queda Programado con autor/fecha de decisión; documento pendiente no impide programar y no inicia desarrollo.
2. Rechaza la programación e informa faltantes, conservando el borrador.
3. El resultado corresponde a la asignación, estado y versión vigentes; hechos/decisiones conservan autor y evidencia cuando se exige.

**Escenarios:** [PA-C01-002A](06_PRUEBAS_DE_ACEPTACION.md#pa-c01-002a), [PA-C01-002B](06_PRUEBAS_DE_ACEPTACION.md#pa-c01-002b).

<a id="hu-c01-003"></a>
### HU-C01-003 — Confirmar inicio de desarrollo

**Como** DI, **quiero** comprobar condiciones antes de iniciar, **para** trabajar con base curricular y compromisos reconocidos.

**Requisito:** [RF-C01-003](componentes/C01_CENTRO_DE_DIRECCION.md#rf-c01-003). **Reglas:** [RN-002](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-002), [RN-005](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-005), [RN-012](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-012), [RN-026](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-026), [RN-029](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-029). **Interfaz:** [UI-C01-002](04_DISENO_DE_INTERFACES.md#ui-c01-002).

**Condiciones previas:** Programado, DI asignado, syllabus adoptado, sin semilla ni impedimento.

**Criterios de aceptación:**

1. Estado En desarrollo y hecho real de inicio con autor/fecha; habilita diseño sin requerir construcción Moodle.
2. No inicia; explica rol o requisito ausente. La fecha prevista pasada tampoco inicia automáticamente.
3. El resultado corresponde a la asignación, estado y versión vigentes; hechos/decisiones conservan autor y evidencia cuando se exige.

**Escenarios:** [PA-C01-003A](06_PRUEBAS_DE_ACEPTACION.md#pa-c01-003a), [PA-C01-003B](06_PRUEBAS_DE_ACEPTACION.md#pa-c01-003b).

<a id="hu-c01-004"></a>
### HU-C01-004 — Asignar, reasignar y combinar funciones

**Como** líder supervisor, **quiero** asignar personas habilitadas y sustituirlas, **para** mantener responsabilidad y segregación de funciones.

**Requisito:** [RF-C01-004](componentes/C01_CENTRO_DE_DIRECCION.md#rf-c01-004). **Reglas:** [RN-003](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-003), [RN-005](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-005), [RN-006](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-006), [RN-007](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-007), [RN-008](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-008), [RN-009](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-009). **Interfaz:** [UI-C01-002](04_DISENO_DE_INTERFACES.md#ui-c01-002).

**Condiciones previas:** Proyecto con Carlos experto; Marta líder habilitada y competente.

**Criterios de aceptación:**

1. Carlos pierde acceso por asignación; Marta registra disciplina y pedagogía por separado con autor común visible e historial anterior intacto.
2. Rechazo en asignación y ejecución de acciones, aunque se manipule solicitud o se cambie después el rol.
3. El resultado corresponde a la asignación, estado y versión vigentes; hechos/decisiones conservan autor y evidencia cuando se exige.

**Escenarios:** [PA-C01-004A](06_PRUEBAS_DE_ACEPTACION.md#pa-c01-004a), [PA-C01-004B](06_PRUEBAS_DE_ACEPTACION.md#pa-c01-004b).

<a id="hu-c01-005"></a>
### HU-C01-005 — Consultar cartera y abrir proyecto

**Como** líder, **quiero** filtrar proyectos y entrar a su ficha, **para** resolver decisiones sin duplicar el diseño.

**Requisito:** [RF-C01-005](componentes/C01_CENTRO_DE_DIRECCION.md#rf-c01-005). **Reglas:** [RN-003](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-003), [RN-008](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-008), [RN-024](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-024), [RN-030](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-030). **Interfaz:** [UI-C01-001](04_DISENO_DE_INTERFACES.md#ui-c01-001).

**Condiciones previas:** Once ejemplos del prototipo, incluidos los cuatro cursos originales y usuario de otra unidad.

**Criterios de aceptación:**

1. Misma ficha, asignados, fecha, estado y navegación contextual; filtros no alteran datos.
2. Niega datos, operaciones y archivos; no basta conocer enlace.
3. El resultado corresponde a la asignación, estado y versión vigentes; hechos/decisiones conservan autor y evidencia cuando se exige.

**Escenarios:** [PA-C01-005A](06_PRUEBAS_DE_ACEPTACION.md#pa-c01-005a), [PA-C01-005B](06_PRUEBAS_DE_ACEPTACION.md#pa-c01-005b).

<a id="hu-c01-006"></a>
### HU-C01-006 — Indicadores y bloqueos específicos

**Como** líder, **quiero** consultar indicadores explicables y sus registros, **para** priorizar decisiones comprobables.

**Requisito:** [RF-C01-006](componentes/C01_CENTRO_DE_DIRECCION.md#rf-c01-006). **Reglas:** [RN-011](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-011), [RN-012](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-012), [RN-020](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-020), [RN-026](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-026), [RN-028](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-028). **Interfaz:** [UI-C01-001](04_DISENO_DE_INTERFACES.md#ui-c01-001).

**Condiciones previas:** Tres proyectos, cuatro solicitudes, uno sin fecha; dos hallazgos de Psicología en módulos distintos.

**Criterios de aceptación:**

1. Decisiones cuenta cuatro solicitudes; sin fecha no vence; los dos hallazgos mantienen identidad y no se multiplican; el bloqueo local permite trabajo independiente.
2. Las comprobaciones fallan; ninguna navegación puede crear registros de negocio.
3. El resultado corresponde a la asignación, estado y versión vigentes; hechos/decisiones conservan autor y evidencia cuando se exige.

**Escenarios:** [PA-C01-006A](06_PRUEBAS_DE_ACEPTACION.md#pa-c01-006a), [PA-C01-006B](06_PRUEBAS_DE_ACEPTACION.md#pa-c01-006b).

<a id="hu-c01-007"></a>
### HU-C01-007 — Compromisos y reprogramación

**Como** líder, **quiero** comparar fechas y autorizar cambios, **para** mantener compromisos trazables.

**Requisito:** [RF-C01-007](componentes/C01_CENTRO_DE_DIRECCION.md#rf-c01-007). **Reglas:** [RN-003](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-003), [RN-007](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-007), [RN-020](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-020), [RN-021](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-021). **Interfaz:** [UI-C01-003](04_DISENO_DE_INTERFACES.md#ui-c01-003).

**Condiciones previas:** General 4 dic; solicitud motivada 18 dic; tarea operativa dentro del plazo.

**Criterios de aceptación:**

1. Todas las vistas muestran vigente 18 dic; original 4 dic y decisión permanecen; aprobación no implica recepción EV.
2. Se rechaza el cambio o se solicita autorización; la fecha vigente permanece.
3. El resultado corresponde a la asignación, estado y versión vigentes; hechos/decisiones conservan autor y evidencia cuando se exige.

**Escenarios:** [PA-C01-007A](06_PRUEBAS_DE_ACEPTACION.md#pa-c01-007a), [PA-C01-007B](06_PRUEBAS_DE_ACEPTACION.md#pa-c01-007b).

<a id="hu-c01-008"></a>
### HU-C01-008 — Disponibilidad declarada

**Como** líder, **quiero** consultar asignaciones y disponibilidad declarada, **para** distribuir proyectos sin inventar capacidad.

**Requisito:** [RF-C01-008](componentes/C01_CENTRO_DE_DIRECCION.md#rf-c01-008). **Reglas:** [RN-007](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-007), [RN-015](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-015), [RN-030](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-030). **Interfaz:** [UI-C01-004](04_DISENO_DE_INTERFACES.md#ui-c01-004).

**Condiciones previas:** DI con dos proyectos de distintas horas y disponibilidad externa informada.

**Criterios de aceptación:**

1. Se muestran declaración y proyectos con su contexto; no se estima porcentaje de saturación ni esfuerzo.
2. No presenta ese cálculo ni asume disponibilidad.
3. El resultado corresponde a la asignación, estado y versión vigentes; hechos/decisiones conservan autor y evidencia cuando se exige.

**Escenarios:** [PA-C01-008A](06_PRUEBAS_DE_ACEPTACION.md#pa-c01-008a), [PA-C01-008B](06_PRUEBAS_DE_ACEPTACION.md#pa-c01-008b).

<a id="hu-c01-009"></a>
### HU-C01-009 — Resolver decisiones y excepciones de proyecto

**Como** líder supervisor, **quiero** autorizar o rechazar solicitudes motivadas, **para** resolver responsabilidades sin aprobar por silencio.

**Requisito:** [RF-C01-009](componentes/C01_CENTRO_DE_DIRECCION.md#rf-c01-009). **Reglas:** [RN-003](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-003), [RN-007](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-007), [RN-012](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-012), [RN-013](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-013), [RN-014](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-014), [RN-023](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-023). **Interfaz:** [UI-C01-002](04_DISENO_DE_INTERFACES.md#ui-c01-002).

**Condiciones previas:** Solicitud pendiente de cambio de fecha o suspensión y proyecto recibido.

**Criterios de aceptación:**

1. Leer no reduce pendientes; resolver sí. Reapertura crea revisión del alcance; suspensión pausa avisos y edición, preserva compromisos.
2. No ejecuta la actuación y conserva evidencias; cancelar no elimina expediente.
3. El resultado corresponde a la asignación, estado y versión vigentes; hechos/decisiones conservan autor y evidencia cuando se exige.

**Escenarios:** [PA-C01-009A](06_PRUEBAS_DE_ACEPTACION.md#pa-c01-009a), [PA-C01-009B](06_PRUEBAS_DE_ACEPTACION.md#pa-c01-009b).

## C02 — Syllabus y plantillas

<a id="hu-c02-001"></a>
### HU-C02-001 — Incorporar y adoptar syllabus

**Como** DI, **quiero** adjuntar la fuente aprobada y registrar su información, **para** diseñar desde una base curricular identificable.

**Requisito:** [RF-C02-001](componentes/C02_SYLLABUS_Y_PLANTILLAS.md#rf-c02-001). **Reglas:** [RN-002](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-002), [RN-010](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-010), [RN-018](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-018), [RN-029](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-029). **Interfaz:** [UI-C02-001](04_DISENO_DE_INTERFACES.md#ui-c02-001).

**Condiciones previas:** Syllabus aprobado externo con código, programa y versión; registro en preparación.

**Criterios de aceptación:**

1. Se conserva archivo y versión, DI/fecha y vínculo de entregables; experto/líder no reaprueban currículo.
2. Mantiene preparación, informa faltante y bloquea inicio, sin impedir guardar borrador.
3. El resultado corresponde a la asignación, estado y versión vigentes; hechos/decisiones conservan autor y evidencia cuando se exige.

**Escenarios:** [PA-C02-001A](06_PRUEBAS_DE_ACEPTACION.md#pa-c02-001a), [PA-C02-001B](06_PRUEBAS_DE_ACEPTACION.md#pa-c02-001b).

<a id="hu-c02-002"></a>
### HU-C02-002 — Registrar datos y ausencias curriculares

**Como** DI, **quiero** distinguir información de origen y decisiones de diseño, **para** no atribuir al documento datos inexistentes.

**Requisito:** [RF-C02-002](componentes/C02_SYLLABUS_Y_PLANTILLAS.md#rf-c02-002). **Reglas:** [RN-015](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-015), [RN-016](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-016), [RN-029](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-029). **Interfaz:** [UI-C02-001](04_DISENO_DE_INTERFACES.md#ui-c02-001).

**Condiciones previas:** Documento sin objetivos transversales ni reparto modular.

**Criterios de aceptación:**

1. No inventa transcripción ni reparte horas igual; complemento se distingue del documento y pasa por validación pertinente.
2. No persiste datos de ejemplo como currículo real; informa origen faltante.
3. El resultado corresponde a la asignación, estado y versión vigentes; hechos/decisiones conservan autor y evidencia cuando se exige.

**Escenarios:** [PA-C02-002A](06_PRUEBAS_DE_ACEPTACION.md#pa-c02-002a), [PA-C02-002B](06_PRUEBAS_DE_ACEPTACION.md#pa-c02-002b).

<a id="hu-c02-003"></a>
### HU-C02-003 — Corregir registro o adoptar nuevo currículo

**Como** DI, **quiero** actualizar la base sin sobrescribirla, **para** conservar decisiones y revisar dependencias.

**Requisito:** [RF-C02-003](componentes/C02_SYLLABUS_Y_PLANTILLAS.md#rf-c02-003). **Reglas:** [RN-010](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-010), [RN-011](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-011), [RN-027](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-027), [RN-029](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-029). **Interfaz:** [UI-C02-001](04_DISENO_DE_INTERFACES.md#ui-c02-001).

**Condiciones previas:** Versión curricular 1 adoptada con módulos validados.

**Criterios de aceptación:**

1. Versión 1 y archivos permanecen; módulo 3 y dependencias cambian de revisión; módulos no afectados conservan conformidades.
2. Rechaza sobrescritura; exige nueva versión/impacto y preserva evidencias.
3. El resultado corresponde a la asignación, estado y versión vigentes; hechos/decisiones conservan autor y evidencia cuando se exige.

**Escenarios:** [PA-C02-003A](06_PRUEBAS_DE_ACEPTACION.md#pa-c02-003a), [PA-C02-003B](06_PRUEBAS_DE_ACEPTACION.md#pa-c02-003b).

<a id="hu-c02-004"></a>
### HU-C02-004 — Publicar y retirar versiones de plantillas

**Como** líder, **quiero** habilitar versiones institucionales preparadas por desarrollo, **para** controlar estructuras sin editor libre.

**Requisito:** [RF-C02-004](componentes/C02_SYLLABUS_Y_PLANTILLAS.md#rf-c02-004). **Reglas:** [RN-003](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-003), [RN-010](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-010), [RN-024](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-024), [RN-029](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-029). **Interfaz:** [UI-C02-002](04_DISENO_DE_INTERFACES.md#ui-c02-002).

**Condiciones previas:** Paquete versión 2 preparado por desarrollo; proyecto con versión 1.

**Criterios de aceptación:**

1. Disponibilidad cambia y registra actos; proyecto sigue v1, sin cambio automático de contenidos ni versiones previas.
2. No permite; nueva estructura requiere nueva versión preparada y revisión del líder.
3. El resultado corresponde a la asignación, estado y versión vigentes; hechos/decisiones conservan autor y evidencia cuando se exige.

**Escenarios:** [PA-C02-004A](06_PRUEBAS_DE_ACEPTACION.md#pa-c02-004a), [PA-C02-004B](06_PRUEBAS_DE_ACEPTACION.md#pa-c02-004b).

<a id="hu-c02-005"></a>
### HU-C02-005 — Adoptar otra plantilla expresamente

**Como** DI, **quiero** elegir una versión publicada y revisar impacto, **para** actualizar el proyecto sin migración silenciosa.

**Requisito:** [RF-C02-005](componentes/C02_SYLLABUS_Y_PLANTILLAS.md#rf-c02-005). **Reglas:** [RN-010](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-010), [RN-011](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-011), [RN-027](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-027), [RN-029](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-029). **Interfaz:** [UI-C02-001](04_DISENO_DE_INTERFACES.md#ui-c02-001).

**Condiciones previas:** Proyecto con v1 y v2 publicada.

**Criterios de aceptación:**

1. Historial conserva v1, se revisa presentación; no se invalidan módulos independientes.
2. No ofrece la retirada ni modifica proyectos sin adopción; conserva la versión ya adoptada.
3. El resultado corresponde a la asignación, estado y versión vigentes; hechos/decisiones conservan autor y evidencia cuando se exige.

**Escenarios:** [PA-C02-005A](06_PRUEBAS_DE_ACEPTACION.md#pa-c02-005a), [PA-C02-005B](06_PRUEBAS_DE_ACEPTACION.md#pa-c02-005b).

## C03 — Diseño instruccional

<a id="hu-c03-001"></a>
### HU-C03-001 — Navegación integral y modular

**Como** DI, **quiero** recorrer diseño transversal y módulos conservando contexto, **para** editar en el lugar de origen sin duplicados.

**Requisito:** [RF-C03-001](componentes/C03_DISENO_INSTRUCCIONAL.md#rf-c03-001). **Reglas:** [RN-002](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-002), [RN-015](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-015), [RN-024](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-024), [RN-030](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-030). **Interfaz:** [UI-C03-001](04_DISENO_DE_INTERFACES.md#ui-c03-001).

**Condiciones previas:** Psicología con tres módulos y proyecto nuevo sin contenido de ejemplo.

**Criterios de aceptación:**

1. Permanece identidad/contexto, mismas fuentes de datos; barra se explica como ilustrativa y no sustituye estados de aprobación/construcción.
2. No se incorpora ese indicador al centro ni se vende como medición de esfuerzo.
3. El resultado corresponde a la asignación, estado y versión vigentes; hechos/decisiones conservan autor y evidencia cuando se exige.

**Escenarios:** [PA-C03-001A](06_PRUEBAS_DE_ACEPTACION.md#pa-c03-001a), [PA-C03-001B](06_PRUEBAS_DE_ACEPTACION.md#pa-c03-001b).

<a id="hu-c03-002"></a>
### HU-C03-002 — Diseñar Explora

**Como** DI, **quiero** organizar lecciones y páginas, **para** estructurar el aprendizaje y editar contenido con claridad.

**Requisito:** [RF-C03-002](componentes/C03_DISENO_INSTRUCCIONAL.md#rf-c03-002). **Reglas:** [RN-002](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-002), [RN-015](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-015), [RN-025](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-025), [RN-030](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-030). **Interfaz:** [UI-C03-002](04_DISENO_DE_INTERFACES.md#ui-c03-002).

**Condiciones previas:** DI asignado con dos lecciones y cuatro páginas cada una.

**Criterios de aceptación:**

1. Mantiene contenido y asociaciones, acceso directo a edición y orden de páginas; genera lección/páginas según diseño.
2. No permite edición del experto ni añade alcance no aprobado.
3. El resultado corresponde a la asignación, estado y versión vigentes; hechos/decisiones conservan autor y evidencia cuando se exige.

**Escenarios:** [PA-C03-002A](06_PRUEBAS_DE_ACEPTACION.md#pa-c03-002a), [PA-C03-002B](06_PRUEBAS_DE_ACEPTACION.md#pa-c03-002b).

<a id="hu-c03-003"></a>
### HU-C03-003 — Diseñar Comparte y Demuestra

**Como** DI, **quiero** definir actividades y sus criterios, **para** alinear interacciones y evidencias con objetivos.

**Requisito:** [RF-C03-003](componentes/C03_DISENO_INSTRUCCIONAL.md#rf-c03-003). **Reglas:** [RN-002](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-002), [RN-015](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-015), [RN-016](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-016), [RN-025](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-025). **Interfaz:** [UI-C03-002](04_DISENO_DE_INTERFACES.md#ui-c03-002).

**Condiciones previas:** Actividad sumativa y foro formativo del mismo módulo.

**Criterios de aceptación:**

1. Referencias coherentes, asignación explícita de horas y criterios, sin copia editable independiente.
2. Remite al origen y rechaza aporte incompatible; cambio afecta solo dependencias pertinentes.
3. El resultado corresponde a la asignación, estado y versión vigentes; hechos/decisiones conservan autor y evidencia cuando se exige.

**Escenarios:** [PA-C03-003A](06_PRUEBAS_DE_ACEPTACION.md#pa-c03-003a), [PA-C03-003B](06_PRUEBAS_DE_ACEPTACION.md#pa-c03-003b).

<a id="hu-c03-004"></a>
### HU-C03-004 — Matriz evaluativa integral

**Como** DI, **quiero** distribuir aportes de actividades, **para** asegurar coherencia del 80/20 y el total.

**Requisito:** [RF-C03-004](componentes/C03_DISENO_INSTRUCCIONAL.md#rf-c03-004). **Reglas:** [RN-015](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-015), [RN-016](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-016), [RN-027](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-027). **Interfaz:** [UI-C03-003](04_DISENO_DE_INTERFACES.md#ui-c03-003).

**Condiciones previas:** Actividades con aportes 70 esenciales y 20 transversales.

**Criterios de aceptación:**

1. Matriz recalcula de fuente única y queda consistente; registra cambio evaluativo y revisión afectada.
2. Bloquea la conformidad pertinente y explica las diferencias sin corregirlas automáticamente.
3. El resultado corresponde a la asignación, estado y versión vigentes; hechos/decisiones conservan autor y evidencia cuando se exige.

**Escenarios:** [PA-C03-004A](06_PRUEBAS_DE_ACEPTACION.md#pa-c03-004a), [PA-C03-004B](06_PRUEBAS_DE_ACEPTACION.md#pa-c03-004b).

<a id="hu-c03-005"></a>
### HU-C03-005 — Presentación institucional de cinco páginas

**Como** DI, **quiero** redactar las orientaciones iniciales del curso, **para** ofrecer una entrada coherente a la experiencia.

**Requisito:** [RF-C03-005](componentes/C03_DISENO_INSTRUCCIONAL.md#rf-c03-005). **Reglas:** [RN-002](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-002), [RN-010](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-010), [RN-025](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-025), [RN-027](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-027). **Interfaz:** [UI-C03-003](04_DISENO_DE_INTERFACES.md#ui-c03-003).

**Condiciones previas:** Cuatro páginas completas y una pendiente.

**Criterios de aceptación:**

1. Cinco páginas conservadas, rutas coherentes y validaciones versionadas; construcción mantiene identidad de la presentación.
2. Se bloquea por incompletitud o se exige asociar la existente, sin duplicarla.
3. El resultado corresponde a la asignación, estado y versión vigentes; hechos/decisiones conservan autor y evidencia cuando se exige.

**Escenarios:** [PA-C03-005A](06_PRUEBAS_DE_ACEPTACION.md#pa-c03-005a), [PA-C03-005B](06_PRUEBAS_DE_ACEPTACION.md#pa-c03-005b).

<a id="hu-c03-006"></a>
### HU-C03-006 — Guía del tutor y recursos generales

**Como** DI, **quiero** consolidar orientaciones y apoyos transversales, **para** mantener un referente interno vigente.

**Requisito:** [RF-C03-006](componentes/C03_DISENO_INSTRUCCIONAL.md#rf-c03-006). **Reglas:** [RN-002](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-002), [RN-008](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-008), [RN-010](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-010), [RN-027](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-027). **Interfaz:** [UI-C03-003](04_DISENO_DE_INTERFACES.md#ui-c03-003).

**Condiciones previas:** Orientaciones en dos módulos y recurso transversal.

**Criterios de aceptación:**

1. Guía refleja origen; se revisa su dependencia afectada sin invalidar contenidos independientes ni crear módulo artificial.
2. Permisos lo impiden y la interfaz dirige a la fuente.
3. El resultado corresponde a la asignación, estado y versión vigentes; hechos/decisiones conservan autor y evidencia cuando se exige.

**Escenarios:** [PA-C03-006A](06_PRUEBAS_DE_ACEPTACION.md#pa-c03-006a), [PA-C03-006B](06_PRUEBAS_DE_ACEPTACION.md#pa-c03-006b).

<a id="hu-c03-007"></a>
### HU-C03-007 — Presentar y validar diseño por versión

**Como** experto o supervisor, **quiero** emitir conformidades sobre propuesta completa, **para** autorizar diseño y necesidades de la versión correcta.

**Requisito:** [RF-C03-007](componentes/C03_DISENO_INSTRUCCIONAL.md#rf-c03-007). **Reglas:** [RN-002](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-002), [RN-003](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-003), [RN-006](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-006), [RN-010](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-010), [RN-012](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-012), [RN-027](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-027), [RN-028](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-028). **Interfaz:** [UI-C03-004](04_DISENO_DE_INTERFACES.md#ui-c03-004).

**Condiciones previas:** Propuesta presentada con PDF/evidencias pertinentes y necesidades completas.

**Criterios de aceptación:**

1. Registra decisiones y versión; necesidades incluidas se autorizan al cumplir requisitos, conservando sus identificadores.
2. Rechaza; no reutiliza conformidad obsoleta ni autoriza necesidades incompletas.
3. El resultado corresponde a la asignación, estado y versión vigentes; hechos/decisiones conservan autor y evidencia cuando se exige.

**Escenarios:** [PA-C03-007A](06_PRUEBAS_DE_ACEPTACION.md#pa-c03-007a), [PA-C03-007B](06_PRUEBAS_DE_ACEPTACION.md#pa-c03-007b).

<a id="hu-c03-008"></a>
### HU-C03-008 — Observaciones y cambios con impacto

**Como** DI y revisor competente, **quiero** atender y verificar hallazgos versionados, **para** resolver problemas sin perder decisiones.

**Requisito:** [RF-C03-008](componentes/C03_DISENO_INSTRUCCIONAL.md#rf-c03-008). **Reglas:** [RN-010](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-010), [RN-011](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-011), [RN-012](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-012), [RN-027](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-027), [RN-028](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-028). **Interfaz:** [UI-C03-004](04_DISENO_DE_INTERFACES.md#ui-c03-004).

**Condiciones previas:** Dos bloqueos en distintos módulos y una recomendación.

**Criterios de aceptación:**

1. Solo se resuelve el verificado; recomendación permanece visible sin impedir cierre por sí sola y hallazgos no se duplican al navegar.
2. No permite; queda historial, evidencia y bloqueo pendiente.
3. El resultado corresponde a la asignación, estado y versión vigentes; hechos/decisiones conservan autor y evidencia cuando se exige.

**Escenarios:** [PA-C03-008A](06_PRUEBAS_DE_ACEPTACION.md#pa-c03-008a), [PA-C03-008B](06_PRUEBAS_DE_ACEPTACION.md#pa-c03-008b).

<a id="hu-c03-009"></a>
### HU-C03-009 — Cambiar estructura con contenido

**Como** DI y supervisor, **quiero** reorganizar módulos con revisión de impacto, **para** conservar contenido, asociaciones e historial.

**Requisito:** [RF-C03-009](componentes/C03_DISENO_INSTRUCCIONAL.md#rf-c03-009). **Reglas:** [RN-003](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-003), [RN-010](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-010), [RN-011](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-011), [RN-015](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-015), [RN-023](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-023), [RN-025](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-025), [RN-027](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-027). **Interfaz:** [UI-C03-004](04_DISENO_DE_INTERFACES.md#ui-c03-004).

**Condiciones previas:** Tres módulos con diseño, recursos, matriz y observación abierta; propuesta reordena dos, retira uno y añade uno manteniendo total curricular.

**Criterios de aceptación:**

1. Contenido conservado sigue asociado al módulo correcto, nuevo vacío, expediente retirado consultable, bloqueo abierto remapeado y versiones afectadas pendientes; comprobación no equivale a aprobación.
2. Exige reformulación o corrige datos; no aplica propuesta obsoleta ni pierde información.
3. El resultado corresponde a la asignación, estado y versión vigentes; hechos/decisiones conservan autor y evidencia cuando se exige.

**Escenarios:** [PA-C03-009A](06_PRUEBAS_DE_ACEPTACION.md#pa-c03-009a), [PA-C03-009B](06_PRUEBAS_DE_ACEPTACION.md#pa-c03-009b).

## C04 — Recursos, guiones y producción

<a id="hu-c04-001"></a>
### HU-C04-001 — Caracterizar necesidades y utilizaciones

**Como** DI, **quiero** registrar recursos desde su contexto didáctico, **para** rastrear para qué se requiere cada pieza.

**Requisito:** [RF-C04-001](componentes/C04_RECURSOS_GUIONES_Y_PRODUCCION.md#rf-c04-001). **Reglas:** [RN-002](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-002), [RN-010](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-010), [RN-011](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-011), [RN-024](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-024). **Interfaz:** [UI-C04-001](04_DISENO_DE_INTERFACES.md#ui-c04-001).

**Condiciones previas:** Una pieza requerida en dos páginas y otra necesidad sin caracterización suficiente.

**Criterios de aceptación:**

1. Inventario conserva una identidad de recurso y dos vínculos; autorización verifica la caracterización exigible.
2. Impide autorización incompleta y permite asociación explícita con identidad existente.
3. El resultado corresponde a la asignación, estado y versión vigentes; hechos/decisiones conservan autor y evidencia cuando se exige.

**Escenarios:** [PA-C04-001A](06_PRUEBAS_DE_ACEPTACION.md#pa-c04-001a), [PA-C04-001B](06_PRUEBAS_DE_ACEPTACION.md#pa-c04-001b).

<a id="hu-c04-002"></a>
### HU-C04-002 — Inventario y recursos externos

**Como** DI, **quiero** consultar una fuente común de necesidades, guiones y productos, **para** distinguir estados y utilizar materiales pertinentes.

**Requisito:** [RF-C04-002](componentes/C04_RECURSOS_GUIONES_Y_PRODUCCION.md#rf-c04-002). **Reglas:** [RN-010](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-010), [RN-017](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-017), [RN-024](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-024), [RN-027](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-027). **Interfaz:** [UI-C04-001](04_DISENO_DE_INTERFACES.md#ui-c04-001).

**Condiciones previas:** Recurso externo disponible y pieza propia autorizada con guion pendiente.

**Criterios de aceptación:**

1. Externo registra comprobación y condiciones; pieza propia mantiene estados separados, sin perfiles de productor ni repositorio operativo.
2. No exige producción ficticia ni duplica la identidad del recurso.
3. El resultado corresponde a la asignación, estado y versión vigentes; hechos/decisiones conservan autor y evidencia cuando se exige.

**Escenarios:** [PA-C04-002A](06_PRUEBAS_DE_ACEPTACION.md#pa-c04-002a), [PA-C04-002B](06_PRUEBAS_DE_ACEPTACION.md#pa-c04-002b).

<a id="hu-c04-003"></a>
### HU-C04-003 — Guion externo con versión fija

**Como** DI, **quiero** presentar el guion y anexos en una versión estable, **para** permitir revisión sobre evidencia inmutable.

**Requisito:** [RF-C04-003](componentes/C04_RECURSOS_GUIONES_Y_PRODUCCION.md#rf-c04-003). **Reglas:** [RN-002](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-002), [RN-010](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-010), [RN-017](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-017), [RN-018](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-018), [RN-019](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-019), [RN-027](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-027). **Interfaz:** [UI-C04-002](04_DISENO_DE_INTERFACES.md#ui-c04-002).

**Condiciones previas:** Guion editable y versión 1 presentada con anexos.

**Criterios de aceptación:**

1. Se conserva copia fija y resultados; modificación del enlace externo no altera versión revisada.
2. No acepta como evidencia formal; exige copia fija nueva y preserva anterior.
3. El resultado corresponde a la asignación, estado y versión vigentes; hechos/decisiones conservan autor y evidencia cuando se exige.

**Escenarios:** [PA-C04-003A](06_PRUEBAS_DE_ACEPTACION.md#pa-c04-003a), [PA-C04-003B](06_PRUEBAS_DE_ACEPTACION.md#pa-c04-003b).

<a id="hu-c04-004"></a>
### HU-C04-004 — Autorizar guion y registrar producción

**Como** DI, **quiero** seguir planificación y ejecución externas, **para** coordinar producción sin depender de Apolo.

**Requisito:** [RF-C04-004](componentes/C04_RECURSOS_GUIONES_Y_PRODUCCION.md#rf-c04-004). **Reglas:** [RN-010](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-010), [RN-012](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-012), [RN-017](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-017), [RN-020](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-020), [RN-027](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-027). **Interfaz:** [UI-C04-002](04_DISENO_DE_INTERFACES.md#ui-c04-002).

**Condiciones previas:** Guion v1 autorizado, v2 candidata y planificación externa informada.

**Criterios de aceptación:**

1. Producción referencia v1; v2 no desplaza autorizada; autor técnico informado sigue diferenciado del DI registrador.
2. No habilita realización afectada ni afirma pausa externa no confirmada.
3. El resultado corresponde a la asignación, estado y versión vigentes; hechos/decisiones conservan autor y evidencia cuando se exige.

**Escenarios:** [PA-C04-004A](06_PRUEBAS_DE_ACEPTACION.md#pa-c04-004a), [PA-C04-004B](06_PRUEBAS_DE_ACEPTACION.md#pa-c04-004b).

<a id="hu-c04-005"></a>
### HU-C04-005 — Recibir candidato y aceptar producto

**Como** DI, **quiero** evaluar una versión candidata, **para** incorporar solo recursos adecuados al curso.

**Requisito:** [RF-C04-005](componentes/C04_RECURSOS_GUIONES_Y_PRODUCCION.md#rf-c04-005). **Reglas:** [RN-002](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-002), [RN-010](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-010), [RN-012](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-012), [RN-017](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-017), [RN-018](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-018), [RN-027](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-027). **Interfaz:** [UI-C04-003](04_DISENO_DE_INTERFACES.md#ui-c04-003).

**Condiciones previas:** Candidato con evidencia técnica y guion autorizado.

**Criterios de aceptación:**

1. Versión queda aceptada para el curso, conserva archivos y autor; no se marca Moodle publicado ni EV recibido.
2. Rechaza aceptación y muestra requisitos; llegada del archivo no los satisface.
3. El resultado corresponde a la asignación, estado y versión vigentes; hechos/decisiones conservan autor y evidencia cuando se exige.

**Escenarios:** [PA-C04-005A](06_PRUEBAS_DE_ACEPTACION.md#pa-c04-005a), [PA-C04-005B](06_PRUEBAS_DE_ACEPTACION.md#pa-c04-005b).

<a id="hu-c04-006"></a>
### HU-C04-006 — Cambiar guion en producción

**Como** DI, **quiero** gestionar un cambio con producción iniciada, **para** evitar piezas incompatibles y conservar trabajo realizado.

**Requisito:** [RF-C04-006](componentes/C04_RECURSOS_GUIONES_Y_PRODUCCION.md#rf-c04-006). **Reglas:** [RN-010](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-010), [RN-011](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-011), [RN-012](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-012), [RN-017](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-017), [RN-027](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-027). **Interfaz:** [UI-C04-002](04_DISENO_DE_INTERFACES.md#ui-c04-002).

**Condiciones previas:** Pieza en producción sobre v1, cambio disciplinar propuesto v2.

**Criterios de aceptación:**

1. Historial mantiene v1 e informe de impacto; solo pieza afectada bloqueada hasta requisitos; trabajo independiente continúa.
2. No libera ni registra confirmación inexistente; conserva bloqueo localizado.
3. El resultado corresponde a la asignación, estado y versión vigentes; hechos/decisiones conservan autor y evidencia cuando se exige.

**Escenarios:** [PA-C04-006A](06_PRUEBAS_DE_ACEPTACION.md#pa-c04-006a), [PA-C04-006B](06_PRUEBAS_DE_ACEPTACION.md#pa-c04-006b).

<a id="hu-c04-007"></a>
### HU-C04-007 — Cancelar necesidad autorizada

**Como** DI, **quiero** retirar una necesidad y resolver su finalidad educativa, **para** no dejar vacíos ni borrar antecedentes.

**Requisito:** [RF-C04-007](componentes/C04_RECURSOS_GUIONES_Y_PRODUCCION.md#rf-c04-007). **Reglas:** [RN-010](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-010), [RN-011](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-011), [RN-012](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-012), [RN-017](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-017), [RN-019](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-019). **Interfaz:** [UI-C04-001](04_DISENO_DE_INTERFACES.md#ui-c04-001).

**Condiciones previas:** Necesidad autorizada con encargo y utilización activa.

**Criterios de aceptación:**

1. Queda retirada/cancelada con expediente; cálculo de pendientes se actualiza al completar resolución, no al simple pedido.
2. Mantiene impedimento de cierre y muestra uso activo sin resolver.
3. El resultado corresponde a la asignación, estado y versión vigentes; hechos/decisiones conservan autor y evidencia cuando se exige.

**Escenarios:** [PA-C04-007A](06_PRUEBAS_DE_ACEPTACION.md#pa-c04-007a), [PA-C04-007B](06_PRUEBAS_DE_ACEPTACION.md#pa-c04-007b).

<a id="hu-c04-008"></a>
### HU-C04-008 — Sustituir recurso aceptado

**Como** DI, **quiero** adoptar una alternativa y seleccionar usos, **para** actualizar solo los contextos pertinentes.

**Requisito:** [RF-C04-008](componentes/C04_RECURSOS_GUIONES_Y_PRODUCCION.md#rf-c04-008). **Reglas:** [RN-010](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-010), [RN-011](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-011), [RN-019](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-019), [RN-025](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-025), [RN-027](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-027). **Interfaz:** [UI-C04-003](04_DISENO_DE_INTERFACES.md#ui-c04-003).

**Condiciones previas:** Recurso v1 usado en dos módulos; candidato v2 para uno.

**Criterios de aceptación:**

1. Módulo 1 conserva v1; v2 y actualización localizada trazadas; entrega espera comprobación obligatoria.
2. No propaga ni borra; candidata y vigente permanecen diferenciadas.
3. El resultado corresponde a la asignación, estado y versión vigentes; hechos/decisiones conservan autor y evidencia cuando se exige.

**Escenarios:** [PA-C04-008A](06_PRUEBAS_DE_ACEPTACION.md#pa-c04-008a), [PA-C04-008B](06_PRUEBAS_DE_ACEPTACION.md#pa-c04-008b).

<a id="hu-c04-009"></a>
### HU-C04-009 — Resolver desacuerdo sobre impacto

**Como** líder supervisor, **quiero** conducir una resolución sustentada en dictámenes, **para** evitar omitir revisiones necesarias.

**Requisito:** [RF-C04-009](componentes/C04_RECURSOS_GUIONES_Y_PRODUCCION.md#rf-c04-009). **Reglas:** [RN-003](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-003), [RN-011](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-011), [RN-012](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-012), [RN-027](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-027), [RN-028](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-028). **Interfaz:** [UI-C04-003](04_DISENO_DE_INTERFACES.md#ui-c04-003).

**Condiciones previas:** DI clasifica editorial; experto documenta alteración de significado.

**Criterios de aceptación:**

1. Versión cuestionada bloqueada, independientes continúan; resolución y revisiones exigidas visibles.
2. No se permite; solo actor competente valida y silencio no aprueba.
3. El resultado corresponde a la asignación, estado y versión vigentes; hechos/decisiones conservan autor y evidencia cuando se exige.

**Escenarios:** [PA-C04-009A](06_PRUEBAS_DE_ACEPTACION.md#pa-c04-009a), [PA-C04-009B](06_PRUEBAS_DE_ACEPTACION.md#pa-c04-009b).

<a id="hu-c04-010"></a>
### HU-C04-010 — Custodiar archivos del expediente

**Como** participante autorizado, **quiero** cargar y consultar evidencias versionadas, **para** sostener las decisiones sin exponer documentos.

**Requisito:** [RF-C04-010](componentes/C04_RECURSOS_GUIONES_Y_PRODUCCION.md#rf-c04-010). **Reglas:** [RN-008](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-008), [RN-010](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-010), [RN-018](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-018), [RN-019](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-019), [RN-023](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-023). **Interfaz:** [UI-C04-003](04_DISENO_DE_INTERFACES.md#ui-c04-003).

**Condiciones previas:** PDF 49 MB, evidencia 51 MB, multimedia 249 MB y vínculo institucional mayor.

**Criterios de aceptación:**

1. Respeta límite efectivo, conserva metadatos y control de descarga; comprobación del vínculo queda registrada.
2. Rechaza de forma segura; no registra entrega completa ni elimina evidencia formal.
3. El resultado corresponde a la asignación, estado y versión vigentes; hechos/decisiones conservan autor y evidencia cuando se exige.

**Escenarios:** [PA-C04-010A](06_PRUEBAS_DE_ACEPTACION.md#pa-c04-010a), [PA-C04-010B](06_PRUEBAS_DE_ACEPTACION.md#pa-c04-010b).

## C05 — Semilla y construcción Moodle

<a id="hu-c05-001"></a>
### HU-C05-001 — Vincular semilla compatible

**Como** DI, **quiero** comprobar y vincular un curso preparado, **para** construir en un entorno exclusivo y restringido.

**Requisito:** [RF-C05-001](componentes/C05_SEMILLA_Y_CONSTRUCCION_MOODLE.md#rf-c05-001). **Reglas:** [RN-002](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-002), [RN-008](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-008), [RN-024](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-024), [RN-025](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-025), [RN-026](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-026). **Interfaz:** [UI-C05-001](04_DISENO_DE_INTERFACES.md#ui-c05-001).

**Condiciones previas:** Semilla sin actividad académica real y permisos compatibles, no vinculada a otro activo.

**Criterios de aceptación:**

1. Vínculo estable con evidencia/autor/fecha; diseño existente intacto y curso sin cambios por vincular.
2. Bloquea y solicita copia adecuada; no borra datos ni reinicia curso.
3. El resultado corresponde a la asignación, estado y versión vigentes; hechos/decisiones conservan autor y evidencia cuando se exige.

**Escenarios:** [PA-C05-001A](06_PRUEBAS_DE_ACEPTACION.md#pa-c05-001a), [PA-C05-001B](06_PRUEBAS_DE_ACEPTACION.md#pa-c05-001b).

<a id="hu-c05-002"></a>
### HU-C05-002 — Inventariar y asociar elementos existentes

**Como** DI, **quiero** decidir tratamiento de cada elemento, **para** reutilizar sin duplicar ni sobrescribir.

**Requisito:** [RF-C05-002](componentes/C05_SEMILLA_Y_CONSTRUCCION_MOODLE.md#rf-c05-002). **Reglas:** [RN-010](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-010), [RN-012](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-012), [RN-025](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-025), [RN-027](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-027). **Interfaz:** [UI-C05-001](04_DISENO_DE_INTERFACES.md#ui-c05-001).

**Condiciones previas:** Semilla con presentación, foro de ejemplo y aviso institucional.

**Criterios de aceptación:**

1. Presentación se reutiliza sin duplicado; aviso no cuenta como entregable aprobado; foro pendiente hasta resolución.
2. Exige correspondencia explícita y conserva estados separados.
3. El resultado corresponde a la asignación, estado y versión vigentes; hechos/decisiones conservan autor y evidencia cuando se exige.

**Escenarios:** [PA-C05-002A](06_PRUEBAS_DE_ACEPTACION.md#pa-c05-002a), [PA-C05-002B](06_PRUEBAS_DE_ACEPTACION.md#pa-c05-002b).

<a id="hu-c05-003"></a>
### HU-C05-003 — Generar y actualizar progresivamente

**Como** DI, **quiero** crear solo lo necesario y continuar una operación interrumpida, **para** preservar trabajo y correspondencias.

**Requisito:** [RF-C05-003](componentes/C05_SEMILLA_Y_CONSTRUCCION_MOODLE.md#rf-c05-003). **Reglas:** [RN-002](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-002), [RN-023](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-023), [RN-025](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-025), [RN-026](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-026), [RN-027](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-027). **Interfaz:** [UI-C05-002](04_DISENO_DE_INTERFACES.md#ui-c05-002).

**Condiciones previas:** Diseño aprobado, recursos requeridos aceptados, semilla inventariada; ejecución se corta tras primer elemento.

**Criterios de aceptación:**

1. Reconoce hechos completados, conserva identificadores y contenido; crea faltantes una sola vez y registra resultado por objeto.
2. Rechaza y explica faltante/conflicto, sin operación destructiva ni estados falsos.
3. El resultado corresponde a la asignación, estado y versión vigentes; hechos/decisiones conservan autor y evidencia cuando se exige.

**Escenarios:** [PA-C05-003A](06_PRUEBAS_DE_ACEPTACION.md#pa-c05-003a), [PA-C05-003B](06_PRUEBAS_DE_ACEPTACION.md#pa-c05-003b).

<a id="hu-c05-004"></a>
### HU-C05-004 — Completar y verificar montaje

**Como** DI, **quiero** trabajar en herramientas nativas y verificar correspondencia, **para** distinguir diseño de curso realmente construido.

**Requisito:** [RF-C05-004](componentes/C05_SEMILLA_Y_CONSTRUCCION_MOODLE.md#rf-c05-004). **Reglas:** [RN-002](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-002), [RN-008](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-008), [RN-025](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-025), [RN-026](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-026), [RN-027](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-027). **Interfaz:** [UI-C05-002](04_DISENO_DE_INTERFACES.md#ui-c05-002).

**Condiciones previas:** Lección generada con páginas y tarea pendiente de configuración.

**Criterios de aceptación:**

1. Registra construido, completado y verificado separadamente, con evidencia y versión.
2. No considera cumplido el requisito ni habilita revisión final.
3. El resultado corresponde a la asignación, estado y versión vigentes; hechos/decisiones conservan autor y evidencia cuando se exige.

**Escenarios:** [PA-C05-004A](06_PRUEBAS_DE_ACEPTACION.md#pa-c05-004a), [PA-C05-004B](06_PRUEBAS_DE_ACEPTACION.md#pa-c05-004b).

<a id="hu-c05-005"></a>
### HU-C05-005 — Detectar discrepancias Moodle

**Como** DI, **quiero** comparar lo aprobado y lo construido, **para** resolver eliminaciones y cambios externos antes de avanzar.

**Requisito:** [RF-C05-005](componentes/C05_SEMILLA_Y_CONSTRUCCION_MOODLE.md#rf-c05-005). **Reglas:** [RN-011](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-011), [RN-023](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-023), [RN-025](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-025), [RN-027](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-027). **Interfaz:** [UI-C05-002](04_DISENO_DE_INTERFACES.md#ui-c05-002).

**Condiciones previas:** Actividad asociada eliminada directamente en Moodle.

**Criterios de aceptación:**

1. Detecta ausencia, exige resolver correspondencia e impacto y conserva asociación anterior como antecedente.
2. No recrea ni hereda validación; bloquea el avance afectado.
3. El resultado corresponde a la asignación, estado y versión vigentes; hechos/decisiones conservan autor y evidencia cuando se exige.

**Escenarios:** [PA-C05-005A](06_PRUEBAS_DE_ACEPTACION.md#pa-c05-005a), [PA-C05-005B](06_PRUEBAS_DE_ACEPTACION.md#pa-c05-005b).

<a id="hu-c05-006"></a>
### HU-C05-006 — Cambiar curso semilla tras construcción

**Como** DI y líder, **quiero** corregir una vinculación con control de impacto, **para** no trasladar aprobaciones ni asociaciones equivocadas.

**Requisito:** [RF-C05-006](componentes/C05_SEMILLA_Y_CONSTRUCCION_MOODLE.md#rf-c05-006). **Reglas:** [RN-003](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-003), [RN-007](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-007), [RN-011](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-011), [RN-025](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-025), [RN-027](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-027). **Interfaz:** [UI-C05-003](04_DISENO_DE_INTERFACES.md#ui-c05-003).

**Condiciones previas:** Curso A ya construido, curso B compatible libre.

**Criterios de aceptación:**

1. Conserva vínculo anterior e historial, marca comprobaciones afectadas y exige asociación explícita al nuevo.
2. No ejecuta traslado ni conserva conformidades como si B hubiese sido revisado.
3. El resultado corresponde a la asignación, estado y versión vigentes; hechos/decisiones conservan autor y evidencia cuando se exige.

**Escenarios:** [PA-C05-006A](06_PRUEBAS_DE_ACEPTACION.md#pa-c05-006a), [PA-C05-006B](06_PRUEBAS_DE_ACEPTACION.md#pa-c05-006b).

## C06 — Validación, entrega y recepción EV

<a id="hu-c06-001"></a>
### HU-C06-001 — Consolidar verificaciones y aprobar revisión final

**Como** líder supervisor, **quiero** autorizar la revisión final de un expediente completo, **para** enviar a EV una revisión inequívoca.

**Requisito:** [RF-C06-001](componentes/C06_VALIDACION_ENTREGA_Y_RECEPCION_EV.md#rf-c06-001). **Reglas:** [RN-003](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-003), [RN-010](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-010), [RN-012](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-012), [RN-025](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-025), [RN-026](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-026), [RN-027](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-027). **Interfaz:** [UI-C06-001](04_DISENO_DE_INTERFACES.md#ui-c06-001).

**Condiciones previas:** Curso completo con matriz 80/20, módulos y transversales verificados.

**Criterios de aceptación:**

1. Estado Aprobado para validación final, evidencia/versión/autor; DI puede encargar EV.
2. Muestra acceso al origen y no autoriza; no basta activar un estado manual.
3. El resultado corresponde a la asignación, estado y versión vigentes; hechos/decisiones conservan autor y evidencia cuando se exige.

**Escenarios:** [PA-C06-001A](06_PRUEBAS_DE_ACEPTACION.md#pa-c06-001a), [PA-C06-001B](06_PRUEBAS_DE_ACEPTACION.md#pa-c06-001b).

<a id="hu-c06-002"></a>
### HU-C06-002 — Emitir encargo formal nominal

**Como** DI, **quiero** presentar la revisión a EV con responsables, **para** habilitar la intervención final delimitada.

**Requisito:** [RF-C06-002](componentes/C06_VALIDACION_ENTREGA_Y_RECEPCION_EV.md#rf-c06-002). **Reglas:** [RN-004](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-004), [RN-005](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-005), [RN-007](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-007), [RN-008](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-008), [RN-009](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-009), [RN-010](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-010), [RN-027](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-027). **Interfaz:** [UI-C06-002](04_DISENO_DE_INTERFACES.md#ui-c06-002).

**Condiciones previas:** Aprobación interna vigente; Natalia responsable y Luis participante, ambos habilitados.

**Criterios de aceptación:**

1. En validación por EV, acceso de revisión/antecedentes a Natalia/Luis y no a EV no asignado.
2. Rechaza encargo/acceso incompatible; cambiar rol no evita la restricción.
3. El resultado corresponde a la asignación, estado y versión vigentes; hechos/decisiones conservan autor y evidencia cuando se exige.

**Escenarios:** [PA-C06-002A](06_PRUEBAS_DE_ACEPTACION.md#pa-c06-002a), [PA-C06-002B](06_PRUEBAS_DE_ACEPTACION.md#pa-c06-002b).

<a id="hu-c06-003"></a>
### HU-C06-003 — Aplicar doce controles EV

**Como** EV asignado, **quiero** comprobar curso real y expediente por objeto, **para** determinar conformidad técnica verificable.

**Requisito:** [RF-C06-003](componentes/C06_VALIDACION_ENTREGA_Y_RECEPCION_EV.md#rf-c06-003). **Reglas:** [RN-004](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-004), [RN-008](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-008), [RN-010](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-010), [RN-012](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-012), [RN-027](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-027), [RN-028](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-028), [RN-030](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-030). **Interfaz:** [UI-C06-002](04_DISENO_DE_INTERFACES.md#ui-c06-002).

**Condiciones previas:** Dos módulos: uno comprobado, otro pendiente; ningún recurso externo en un objeto donde control específico no aplica.

**Criterios de aceptación:**

1. Conserva resultados diferenciados y rechaza recepción si queda objeto obligatorio pendiente; comprobación de un módulo no cubre otro.
2. No acepta omisión ni revisión global ficticia; exige cumplimiento por objetos aplicables.
3. El resultado corresponde a la asignación, estado y versión vigentes; hechos/decisiones conservan autor y evidencia cuando se exige.

**Escenarios:** [PA-C06-003A](06_PRUEBAS_DE_ACEPTACION.md#pa-c06-003a), [PA-C06-003B](06_PRUEBAS_DE_ACEPTACION.md#pa-c06-003b), [PA-EV-001A](06_PRUEBAS_DE_ACEPTACION.md#pa-ev-001a), [PA-EV-001B](06_PRUEBAS_DE_ACEPTACION.md#pa-ev-001b), [PA-EV-002A](06_PRUEBAS_DE_ACEPTACION.md#pa-ev-002a), [PA-EV-002B](06_PRUEBAS_DE_ACEPTACION.md#pa-ev-002b), [PA-EV-003A](06_PRUEBAS_DE_ACEPTACION.md#pa-ev-003a), [PA-EV-003B](06_PRUEBAS_DE_ACEPTACION.md#pa-ev-003b), [PA-EV-004A](06_PRUEBAS_DE_ACEPTACION.md#pa-ev-004a), [PA-EV-004B](06_PRUEBAS_DE_ACEPTACION.md#pa-ev-004b), [PA-EV-005A](06_PRUEBAS_DE_ACEPTACION.md#pa-ev-005a), [PA-EV-005B](06_PRUEBAS_DE_ACEPTACION.md#pa-ev-005b), [PA-EV-006A](06_PRUEBAS_DE_ACEPTACION.md#pa-ev-006a), [PA-EV-006B](06_PRUEBAS_DE_ACEPTACION.md#pa-ev-006b), [PA-EV-007A](06_PRUEBAS_DE_ACEPTACION.md#pa-ev-007a), [PA-EV-007B](06_PRUEBAS_DE_ACEPTACION.md#pa-ev-007b), [PA-EV-008A](06_PRUEBAS_DE_ACEPTACION.md#pa-ev-008a), [PA-EV-008B](06_PRUEBAS_DE_ACEPTACION.md#pa-ev-008b), [PA-EV-009A](06_PRUEBAS_DE_ACEPTACION.md#pa-ev-009a), [PA-EV-009B](06_PRUEBAS_DE_ACEPTACION.md#pa-ev-009b), [PA-EV-010A](06_PRUEBAS_DE_ACEPTACION.md#pa-ev-010a), [PA-EV-010B](06_PRUEBAS_DE_ACEPTACION.md#pa-ev-010b), [PA-EV-011A](06_PRUEBAS_DE_ACEPTACION.md#pa-ev-011a), [PA-EV-011B](06_PRUEBAS_DE_ACEPTACION.md#pa-ev-011b), [PA-EV-012A](06_PRUEBAS_DE_ACEPTACION.md#pa-ev-012a), [PA-EV-012B](06_PRUEBAS_DE_ACEPTACION.md#pa-ev-012b).

<a id="hu-c06-004"></a>
### HU-C06-004 — Tramitar ajustes finales

**Como** EV y DI, **quiero** devolver y resolver hallazgos según atribución, **para** mantener el diseño bajo responsabilidad del DI.

**Requisito:** [RF-C06-004](componentes/C06_VALIDACION_ENTREGA_Y_RECEPCION_EV.md#rf-c06-004). **Reglas:** [RN-002](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-002), [RN-004](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-004), [RN-010](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-010), [RN-011](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-011), [RN-027](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-027), [RN-028](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-028). **Interfaz:** [UI-C06-002](04_DISENO_DE_INTERFACES.md#ui-c06-002).

**Condiciones previas:** No cumple por subtítulos; hallazgo didáctico distinto; recomendación estética.

**Criterios de aceptación:**

1. Bloqueos se resuelven con evidencia competente; controles afectados se repiten, recomendación queda registrada sin bloquear por sí sola.
2. No permite cambio académico de EV ni oculta bloqueo persistente.
3. El resultado corresponde a la asignación, estado y versión vigentes; hechos/decisiones conservan autor y evidencia cuando se exige.

**Escenarios:** [PA-C06-004A](06_PRUEBAS_DE_ACEPTACION.md#pa-c06-004a), [PA-C06-004B](06_PRUEBAS_DE_ACEPTACION.md#pa-c06-004b).

<a id="hu-c06-005"></a>
### HU-C06-005 — Declarar listo y presentar entrega final

**Como** EV y DI, **quiero** distinguir chequeo conforme de entrega del responsable, **para** mantener al DI responsable hasta presentar expediente.

**Requisito:** [RF-C06-005](componentes/C06_VALIDACION_ENTREGA_Y_RECEPCION_EV.md#rf-c06-005). **Reglas:** [RN-002](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-002), [RN-004](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-004), [RN-010](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-010), [RN-012](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-012), [RN-026](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-026), [RN-027](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-027). **Interfaz:** [UI-C06-003](04_DISENO_DE_INTERFACES.md#ui-c06-003).

**Condiciones previas:** Chequeo completo conforme con recomendación menor identificada.

**Criterios de aceptación:**

1. Dos actos distintos, revisión y responsables visibles; pendiente de recepción, aún sin cierre.
2. Rechaza y señala necesidad de nueva comprobación/revisión.
3. El resultado corresponde a la asignación, estado y versión vigentes; hechos/decisiones conservan autor y evidencia cuando se exige.

**Escenarios:** [PA-C06-005A](06_PRUEBAS_DE_ACEPTACION.md#pa-c06-005a), [PA-C06-005B](06_PRUEBAS_DE_ACEPTACION.md#pa-c06-005b).

<a id="hu-c06-006"></a>
### HU-C06-006 — Recibir conforme y conservar cierre

**Como** EV responsable asignado, **quiero** formalizar recepción del curso presentado, **para** cerrar con evidencia y conservar consulta.

**Requisito:** [RF-C06-006](componentes/C06_VALIDACION_ENTREGA_Y_RECEPCION_EV.md#rf-c06-006). **Reglas:** [RN-004](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-004), [RN-008](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-008), [RN-009](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-009), [RN-010](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-010), [RN-012](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-012), [RN-014](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-014), [RN-019](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-019), [RN-024](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-024). **Interfaz:** [UI-C06-003](04_DISENO_DE_INTERFACES.md#ui-c06-003).

**Condiciones previas:** Entrega DI completa revisión 3, lista conforme y responsable Natalia.

**Criterios de aceptación:**

1. Cierre recibido conforme, expediente consultable por asignados, actuaciones congeladas hasta reapertura.
2. Deniega en servidor y no crea recepción, incluso con petición repetida o cambio de rol.
3. El resultado corresponde a la asignación, estado y versión vigentes; hechos/decisiones conservan autor y evidencia cuando se exige.

**Escenarios:** [PA-C06-006A](06_PRUEBAS_DE_ACEPTACION.md#pa-c06-006a), [PA-C06-006B](06_PRUEBAS_DE_ACEPTACION.md#pa-c06-006b).

<a id="hu-c06-007"></a>
### HU-C06-007 — Reabrir conservando recepción previa

**Como** líder supervisor, **quiero** revisar un alcance después del cierre, **para** atender cambios sin borrar la entrega anterior.

**Requisito:** [RF-C06-007](componentes/C06_VALIDACION_ENTREGA_Y_RECEPCION_EV.md#rf-c06-007). **Reglas:** [RN-003](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-003), [RN-009](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-009), [RN-010](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-010), [RN-014](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-014), [RN-023](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-023), [RN-025](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-025), [RN-027](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-027). **Interfaz:** [UI-C06-003](04_DISENO_DE_INTERFACES.md#ui-c06-003).

**Condiciones previas:** Curso recibido, se modifica solo módulo 2; semilla libre de otro proyecto activo.

**Criterios de aceptación:**

1. Recepción anterior intacta; solo alcance y dependencias requieren nueva conformidad; nueva recepción se agrega sin reemplazar.
2. Rechaza o exige resolver asociación; navegar no crea actos ni valida.
3. El resultado corresponde a la asignación, estado y versión vigentes; hechos/decisiones conservan autor y evidencia cuando se exige.

**Escenarios:** [PA-C06-007A](06_PRUEBAS_DE_ACEPTACION.md#pa-c06-007a), [PA-C06-007B](06_PRUEBAS_DE_ACEPTACION.md#pa-c06-007b).

## C07 — Notificaciones y calendario

<a id="hu-c07-001"></a>
### HU-C07-001 — Bandeja persistente de pendientes

**Como** participante asignado, **quiero** ver acciones esperadas y acceder al origen, **para** resolver trabajo y distinguirlo de avisos leídos.

**Requisito:** [RF-C07-001](componentes/C07_NOTIFICACIONES_Y_CALENDARIO.md#rf-c07-001). **Reglas:** [RN-007](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-007), [RN-008](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-008), [RN-012](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-012), [RN-022](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-022), [RN-028](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-028). **Interfaz:** [UI-C07-001](04_DISENO_DE_INTERFACES.md#ui-c07-001).

**Condiciones previas:** Aviso leído de revisión pendiente y otra versión sustituida.

**Criterios de aceptación:**

1. Leer conserva pendiente; acto de negocio lo resuelve; sustituido queda sin efecto trazado, no desaparece como si nunca existió.
2. No resuelve bloqueo por lectura ni avisa sobre solicitud sin efecto.
3. El resultado corresponde a la asignación, estado y versión vigentes; hechos/decisiones conservan autor y evidencia cuando se exige.

**Escenarios:** [PA-C07-001A](06_PRUEBAS_DE_ACEPTACION.md#pa-c07-001a), [PA-C07-001B](06_PRUEBAS_DE_ACEPTACION.md#pa-c07-001b).

<a id="hu-c07-002"></a>
### HU-C07-002 — Notificar eventos relevantes

**Como** DI y destinatarios asignados, **quiero** recibir avisos de presentaciones y decisiones, **para** coordinar sin correos por cada guardado.

**Requisito:** [RF-C07-002](componentes/C07_NOTIFICACIONES_Y_CALENDARIO.md#rf-c07-002). **Reglas:** [RN-004](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-004), [RN-007](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-007), [RN-012](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-012), [RN-017](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-017), [RN-022](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-022), [RN-023](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-023). **Interfaz:** [UI-C07-001](04_DISENO_DE_INTERFACES.md#ui-c07-001).

**Condiciones previas:** DI presenta revisión a experto y supervisor; tres hallazgos en una devolución.

**Criterios de aceptación:**

1. Destinatarios pertinentes reciben aviso accionable sin duplicados; guardados no generan correo; hallazgos de revisión pueden agruparse.
2. No envía a esos destinos ni incorpora resumen diario al alcance inicial.
3. El resultado corresponde a la asignación, estado y versión vigentes; hechos/decisiones conservan autor y evidencia cuando se exige.

**Escenarios:** [PA-C07-002A](06_PRUEBAS_DE_ACEPTACION.md#pa-c07-002a), [PA-C07-002B](06_PRUEBAS_DE_ACEPTACION.md#pa-c07-002b).

<a id="hu-c07-003"></a>
### HU-C07-003 — Recordatorios y escalamiento hábil

**Como** responsable de acción, **quiero** recibir seguimiento de compromisos, **para** actuar antes de que el retraso afecte la entrega.

**Requisito:** [RF-C07-003](componentes/C07_NOTIFICACIONES_Y_CALENDARIO.md#rf-c07-003). **Reglas:** [RN-012](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-012), [RN-013](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-013), [RN-020](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-020), [RN-021](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-021), [RN-022](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-022), [RN-023](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-023). **Interfaz:** [UI-C07-001](04_DISENO_DE_INTERFACES.md#ui-c07-001).

**Condiciones previas:** Vence viernes 11 dic 2026; lunes 14 cierre institucional.

**Criterios de aceptación:**

1. Aviso previo jueves 10, Vence hoy viernes 11, +1 martes 15, +3 jueves 17, siguiente cada tres hábiles; al resolver no quedan envíos futuros.
2. No vence sin fecha ni genera avalancha; revisión de compromisos y destinos precede avisos futuros.
3. El resultado corresponde a la asignación, estado y versión vigentes; hechos/decisiones conservan autor y evidencia cuando se exige.

**Escenarios:** [PA-C07-003A](06_PRUEBAS_DE_ACEPTACION.md#pa-c07-003a), [PA-C07-003B](06_PRUEBAS_DE_ACEPTACION.md#pa-c07-003b).

<a id="hu-c07-004"></a>
### HU-C07-004 — Administrar calendario y fechas

**Como** líder y DI según compromiso, **quiero** publicar días no hábiles y reprogramar con motivo, **para** mantener cálculo consistente sin alterar acuerdos.

**Requisito:** [RF-C07-004](componentes/C07_NOTIFICACIONES_Y_CALENDARIO.md#rf-c07-004). **Reglas:** [RN-003](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-003), [RN-007](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-007), [RN-020](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-020), [RN-021](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-021), [RN-022](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-022). **Interfaz:** [UI-C07-002](04_DISENO_DE_INTERFACES.md#ui-c07-002).

**Condiciones previas:** Compromiso vigente 14 dic; líder registra cierre 14 dic.

**Criterios de aceptación:**

1. Fecha sigue 14 dic, avisos futuros se recalculan y coordinación recibe advertencia para confirmar/reprogramar.
2. No permite; registra fecha real del acto y requiere decisión de reprogramación.
3. El resultado corresponde a la asignación, estado y versión vigentes; hechos/decisiones conservan autor y evidencia cuando se exige.

**Escenarios:** [PA-C07-004A](06_PRUEBAS_DE_ACEPTACION.md#pa-c07-004a), [PA-C07-004B](06_PRUEBAS_DE_ACEPTACION.md#pa-c07-004b).

## Historias transversales del sistema

El equipo técnico y quienes aceptan el producto intervienen como responsables de implementación/verificación, no como nuevos roles operativos del plugin.

<a id="hu-x-001"></a>
### HU-X-001 — Control de acceso completo

**Como** responsable de la aceptación y operación institucional, **quiero** control de acceso completo, **para** confiar en que el plugin respeta sus reglas también fuera del recorrido visual satisfactorio.

**Requisito:** [RF-X-001](08_PLAN_DE_IMPLEMENTACION_Y_ENTREGA.md#rf-x-001). **Reglas:** [RN-002](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-002), [RN-003](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-003), [RN-004](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-004), [RN-005](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-005), [RN-008](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-008), [RN-009](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-009).

**Criterios:**

1. Solo ven/actúan según ámbito, asignación y etapa; curso y archivos reflejan la misma restricción.
2. Deniega acceso/actuación y trata contenido de forma segura; no filtra expediente ni modifica otro proyecto.

**Pruebas:** [PA-X-001A](06_PRUEBAS_DE_ACEPTACION.md#pa-x-001a), [PA-X-001B](06_PRUEBAS_DE_ACEPTACION.md#pa-x-001b).

<a id="hu-x-002"></a>
### HU-X-002 — Concurrencia y versión vigente

**Como** responsable de la aceptación y operación institucional, **quiero** concurrencia y versión vigente, **para** confiar en que el plugin respeta sus reglas también fuera del recorrido visual satisfactorio.

**Requisito:** [RF-X-002](08_PLAN_DE_IMPLEMENTACION_Y_ENTREGA.md#rf-x-002). **Reglas:** [RN-010](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-010), [RN-023](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-023), [RN-027](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-027).

**Criterios:**

1. Se conserva nueva versión y se pide actualizar revisión; no se pierde trabajo ni se genera aprobación vigente falsa.
2. No duplica efectos ni identifica un reintento como nuevo acto.

**Pruebas:** [PA-X-002A](06_PRUEBAS_DE_ACEPTACION.md#pa-x-002a), [PA-X-002B](06_PRUEBAS_DE_ACEPTACION.md#pa-x-002b).

<a id="hu-x-003"></a>
### HU-X-003 — Recuperación tras interrupciones

**Como** responsable de la aceptación y operación institucional, **quiero** recuperación tras interrupciones, **para** confiar en que el plugin respeta sus reglas también fuera del recorrido visual satisfactorio.

**Requisito:** [RF-X-003](08_PLAN_DE_IMPLEMENTACION_Y_ENTREGA.md#rf-x-003). **Reglas:** [RN-010](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-010), [RN-018](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-018), [RN-023](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-023), [RN-025](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-025).

**Criterios:**

1. Solo completa faltantes, informa situación y conserva copias y objetos válidos anteriores.
2. No registra éxito completo y el reintento no duplica ni sobrescribe.

**Pruebas:** [PA-X-003A](06_PRUEBAS_DE_ACEPTACION.md#pa-x-003a), [PA-X-003B](06_PRUEBAS_DE_ACEPTACION.md#pa-x-003b).

<a id="hu-x-004"></a>
### HU-X-004 — Respaldo y restauración integral

**Como** responsable de la aceptación y operación institucional, **quiero** respaldo y restauración integral, **para** confiar en que el plugin respeta sus reglas también fuera del recorrido visual satisfactorio.

**Requisito:** [RF-X-004](08_PLAN_DE_IMPLEMENTACION_Y_ENTREGA.md#rf-x-004). **Reglas:** [RN-007](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-007), [RN-010](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-010), [RN-019](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-019), [RN-025](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-025).

**Criterios:**

1. Se recuperan datos, archivos y referencias correctamente autorizados; se puede reconstruir cada decisión.
2. No se acepta la restauración como íntegra; se registra brecha e impide salida a producción.

**Pruebas:** [PA-X-004A](06_PRUEBAS_DE_ACEPTACION.md#pa-x-004a), [PA-X-004B](06_PRUEBAS_DE_ACEPTACION.md#pa-x-004b).

<a id="hu-x-005"></a>
### HU-X-005 — Instalación y actualización Moodle 4.5

**Como** responsable de la aceptación y operación institucional, **quiero** instalación y actualización moodle 4.5, **para** confiar en que el plugin respeta sus reglas también fuera del recorrido visual satisfactorio.

**Requisito:** [RF-X-005](08_PLAN_DE_IMPLEMENTACION_Y_ENTREGA.md#rf-x-005). **Reglas:** [RN-008](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-008), [RN-019](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-019), [RN-024](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-024), [RN-025](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-025).

**Criterios:**

1. Permisos, archivos, estados, historial y correspondencias se conservan; instalación no expone cursos ni carga demos como datos institucionales.
2. Informa fallo y procedimiento de recuperación; no declara actualización correcta ni deja aprobaciones corruptas.

**Pruebas:** [PA-X-005A](06_PRUEBAS_DE_ACEPTACION.md#pa-x-005a), [PA-X-005B](06_PRUEBAS_DE_ACEPTACION.md#pa-x-005b).

<a id="hu-x-006"></a>
### HU-X-006 — Accesibilidad y continuidad de edición

**Como** responsable de la aceptación y operación institucional, **quiero** accesibilidad y continuidad de edición, **para** confiar en que el plugin respeta sus reglas también fuera del recorrido visual satisfactorio.

**Requisito:** [RF-X-006](08_PLAN_DE_IMPLEMENTACION_Y_ENTREGA.md#rf-x-006). **Reglas:** [RN-030](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-030).

**Criterios:**

1. Acciones accesibles, contexto legible y advertencia/recuperación adecuada; no pierde texto silenciosamente.
2. Se registra defecto de accesibilidad/usabilidad y se corrige antes de aceptación pertinente.

**Pruebas:** [PA-X-006A](06_PRUEBAS_DE_ACEPTACION.md#pa-x-006a), [PA-X-006B](06_PRUEBAS_DE_ACEPTACION.md#pa-x-006b).

<a id="hu-x-007"></a>
### HU-X-007 — Rendimiento y dimensionamiento

**Como** responsable de la aceptación y operación institucional, **quiero** rendimiento y dimensionamiento, **para** confiar en que el plugin respeta sus reglas también fuera del recorrido visual satisfactorio.

**Requisito:** [RF-X-007](08_PLAN_DE_IMPLEMENTACION_Y_ENTREGA.md#rf-x-007). **Reglas:** [RN-015](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-015), [RN-018](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-018), [RN-019](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-019).

**Criterios:**

1. Cumple objetivos documentados y mantiene integridad; interfaz muestra límites efectivos compatibles con Moodle/alojamiento.
2. No promete tamaño imposible ni usa esa conversión; se corrige configuración y comunica límite efectivo.

**Pruebas:** [PA-X-007A](06_PRUEBAS_DE_ACEPTACION.md#pa-x-007a), [PA-X-007B](06_PRUEBAS_DE_ACEPTACION.md#pa-x-007b).

<a id="hu-x-008"></a>
### HU-X-008 — Piloto y aceptación de producción

**Como** responsable de la aceptación y operación institucional, **quiero** piloto y aceptación de producción, **para** confiar en que el plugin respeta sus reglas también fuera del recorrido visual satisfactorio.

**Requisito:** [RF-X-008](08_PLAN_DE_IMPLEMENTACION_Y_ENTREGA.md#rf-x-008). **Reglas:** [RN-008](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-008), [RN-019](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-019), [RN-024](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-024), [RN-030](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-030).

**Criterios:**

1. Todos escenarios obligatorios tienen evidencia y versión del plugin; conformidades funcional y técnica separadas de recepción EV de cursos.
2. No se autoriza producción; registra defectos y reejecuta escenarios afectados tras corregir.

**Pruebas:** [PA-X-008A](06_PRUEBAS_DE_ACEPTACION.md#pa-x-008a), [PA-X-008B](06_PRUEBAS_DE_ACEPTACION.md#pa-x-008b).

<a id="hu-x-009"></a>
### HU-X-009 — Conservación y corrección de evidencias

**Como** responsable de la aceptación y operación institucional, **quiero** conservación y corrección de evidencias, **para** confiar en que el plugin respeta sus reglas también fuera del recorrido visual satisfactorio.

**Requisito:** [RF-X-009](08_PLAN_DE_IMPLEMENTACION_Y_ENTREGA.md#rf-x-009). **Reglas:** [RN-007](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-007), [RN-010](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-010), [RN-018](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-018), [RN-019](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-019).

**Criterios:**

1. Acto previo y archivo siguen consultables; nueva evidencia explica corrección y conservación.
2. No se ejecuta depuración ni altera autoría; cualquier política futura exige aprobación institucional explícita.

**Pruebas:** [PA-X-009A](06_PRUEBAS_DE_ACEPTACION.md#pa-x-009a), [PA-X-009B](06_PRUEBAS_DE_ACEPTACION.md#pa-x-009b).

<a id="hu-x-010"></a>
### HU-X-010 — Integridad del paquete funcional

**Como** responsable de la aceptación y operación institucional, **quiero** integridad del paquete funcional, **para** confiar en que el plugin respeta sus reglas también fuera del recorrido visual satisfactorio.

**Requisito:** [RF-X-010](08_PLAN_DE_IMPLEMENTACION_Y_ENTREGA.md#rf-x-010). **Reglas:** [RN-001](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-001), [RN-024](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-024), [RN-029](02_ROLES_Y_REGLAS_TRANSVERSALES.md#rn-029).

**Criterios:**

1. Se preservan controles aprobados, se retiran valores ficticios de producción y las incertidumbres quedan registradas antes de implementación dependiente.
2. Se rechaza la interpretación y se remite a la regla/dato aprobado correspondiente.

**Pruebas:** [PA-X-010A](06_PRUEBAS_DE_ACEPTACION.md#pa-x-010a), [PA-X-010B](06_PRUEBAS_DE_ACEPTACION.md#pa-x-010b).

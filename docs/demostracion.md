# Demostración del MVP 0.5.0

Guion para mostrar CREA de la demanda a «Diseño validado» en unos 40 minutos, con datos **FICTICIOS** en un sitio de pruebas (regla 6 de `CLAUDE.md`, D7). Nunca se cargan en un sitio real: los scripts viven en `docs/`, que no viaja en el paquete.

## Preparación (una vez)

1. Sitio Moodle 4.5 de pruebas con `local_syllabus` 1.1.0 y CREA 0.5.0 instalados según `docs/guia-instalacion.md`. Para tener los scripts, clone el repositorio en `local/crea` en vez de usar el paquete.
2. Instale el paquete de idioma español y póngalo como idioma del sitio **antes** de cargar los datos, para que las personas ficticias nazcan en español:

   ```
   php admin/cli/cfg.php --name=lang --set=es
   ```

3. Desde la raíz de Moodle, en este orden (cada script se niega a correr dos veces):

   ```
   php local/crea/docs/revisiones/antigravity/datos-ficticios-s7.php
   php local/crea/docs/revisiones/antigravity/datos-ficticios-s10.php
   php local/crea/docs/revisiones/datos-ficticios-s11.php
   php local/crea/docs/revisiones/datos-ficticios-s12.php
   php local/crea/docs/revisiones/datos-ficticios-s13.php
   php local/crea/docs/revisiones/datos-ficticios-s14.php
   php local/crea/docs/revisiones/datos-ficticios-s15.php
   ```

   Comprobado el 8 dic 2026 sobre Moodle 4.5.17 con PostgreSQL 16 (S22): los siete terminan sin error, y los pasos en vivo de las secciones 4 y 5 (subir la dedicación, presentar, conformidad disciplinar, observación bloqueante que impide la conformidad, atención, verificación y aprobación por regla) se ejecutaron por los mismos servicios que usa la interfaz.

   Los scripts de S11 a S15 parten de la versión 1 de la familia ficticia de plantillas. Cárguelos en un sitio limpio: si antes se retiró la v1 (por ejemplo, ensayando el recorrido de S10), una versión retirada no se vuelve a publicar (RN-029) y `datos-ficticios-s11.php` se detiene sin escribir nada.

4. Todas las personas usan la contraseña `Prueba.2026!`. Conviene una ventana privada por persona.
5. Deje el cron corriendo cada minuto (o ejecute `php admin/cli/cron.php` tras cada paso): los avisos salen por una tarea ad hoc después de cada acto.
6. Tome una copia de la base de datos y de `moodledata` para poder repetir la demostración.
7. Entre por `/local/crea/`. Con `local_syllabus` instalado, el menú «Gestión Curricular para la oferta virtual» lleva a Syllabus, no a CREA.

| Ámbito | Persona | Función | Para qué en la demostración |
| --- | --- | --- | --- |
| FICT-DEP | `fict_marta` | Líder | Centro de dirección con cartera variada y decisiones pendientes |
| FICT-EDU | `fict_sara` | Líder | Plantillas por versión |
| FICT-EDU | `fict_rosa` | DI | Fuente curricular de VIR-035 e inicio del desarrollo |
| FICT-S11 | `fict11_laura` | DI | Diseño de VIR-024 y presentación |
| FICT-S11 | `fict11_carlos` | Experto | Conformidad disciplinar |
| FICT-S11 | `fict11_andres` | Supervisor designado | Observación bloqueante y conformidad pedagógica |

Los códigos VIR-031 y VIR-038 existen en dos ámbitos ficticios distintos; en la ficha se trabaja siempre con VIR-024 de FICT-S11.

## Recorrido

### 1. El administrador pone en marcha un ámbito (2 min)

```
php local/crea/cli/scopes.php --list
```

Muestra los ámbitos ficticios y sus habilitaciones. Explicar que el administrador habilita por ámbito y función (D6) y que el líder designa y asigna; nadie se asigna a sí mismo.

### 2. Centro de dirección · `fict_marta` (8 min)

1. *Centro de dirección*: indicadores desde el corte, filtros y «Requiere decisión» (suspensión pedida por el DI de CREA-002 y cambio de fecha de CREA-004).
2. Abrir una decisión: quién decide (supervisor designado) y con qué evidencia.
3. *Compromisos*: compromiso original, vigente y fecha solicitada.
4. *Asignaciones*: tarjetas por persona, disponibilidad declarada y «No declarado».
5. «＋ Registrar iniciativa»: el asistente guarda un borrador y solo programa con los mínimos; cancelar con texto escrito pide confirmación.

### 3. Plantillas y fuente curricular · `fict_sara` y `fict_rosa` (6 min)

1. `fict_sara` · *Plantillas*: familia «Curso modular CREA (ficticia)»: v0 retirada, v1 y v2 publicadas, v3 «Preparada por desarrollo». «Revisar y publicar» v3: publicar no cambia ningún proyecto (RN-029).
2. `fict_rosa` · VIR-035 · *Syllabus*: la versión 1 del registro manual ya está adoptada con la plantilla v1. Desde ahí puede corregir la transcripción, incorporar un documento nuevo o adoptar la plantilla v2 con alcance y motivo; nada se sobrescribe. Las condiciones de inicio dicen qué falta antes de iniciar el desarrollo.

### 4. Diseño instruccional · `fict11_laura` (10 min)

Abrir VIR-024 «Psicología del aprendizaje (ficticio)».

1. *Resumen* y selector de alcance: vista integral y tres módulos; la barra es ilustrativa, no avance global.
2. *Diseño* · Módulo 1: Explora (dos lecciones de cuatro páginas), Comparte (foro formativo) y Demuestra (tarea sumativa que aporta 25,00 % al objetivo esencial 1 y 10,00 % al transversal 1, como la deja el script de S14).
3. *Sistema evaluativo*: la matriz suma 70 esenciales + 20 transversales y explica la diferencia sin corregir nada. En «Contribuciones», subir OE 2 de 20 a 30: queda 80 + 20.
4. *Presentación*, *Guía de tutorización* y *Recursos generales*: cuatro de cinco páginas y dos recursos generales; la guía consolida con «Ir al origen».
5. Volver al Módulo 1: la coherencia avisa que la dedicación suma 36 de 48 horas. Editar el foro de Comparte y subir la dedicación de 8 a 20 horas.
6. «Presentar propuesta» → «Presentar versión»: se fija la versión 1 con su huella.

### 5. Validación · `fict11_carlos` y `fict11_andres` (10 min)

1. `fict11_carlos` · *Pendientes*: la revisión del Módulo 1. Abrirla, revisar la versión presentada y dar «Conforme» (disciplinar).
2. `fict11_andres` · Módulo 1: «Registrar observación» pedagógica **bloqueante** («Falta explicitar la retroalimentación del foro (ficticio)»). El botón «Decidir» queda deshabilitado junto al aviso del bloqueo local: hay un bloqueo pendiente en esa versión, y solo en ese objeto (RN-011). El servidor también lo niega si se intenta por otra vía.
3. `fict11_laura` · *Calidad* o *Pendientes*: «Registrar atención» con su evidencia.
4. `fict11_andres`: «Verificar ajuste» y luego «Conforme» (pedagógica). La segunda conformidad aprueba el módulo por regla en la misma transacción.
5. «Decisiones de validación»: versión, quién decidió y cuándo. En «Versiones y copias fijas», el PDF de la copia (`VIR-024_M1_Diseno_v1.pdf`) se genera desde la instantánea al descargarlo, sin almacenarse.
6. Mostrar que `fict11_laura` no puede validar lo que diseñó, aunque cambie de función (RN-009).

### 6. Pendientes, avisos y calendario (4 min)

1. Campana de Moodle: los avisos de asignación, revisión y observación llegaron una sola vez a quien sigue en la función.
2. *Pendientes* de cada persona: lo resuelto queda resuelto; lo sustituido, «Sin efecto» con su causa.
3. `fict_marta` · *Calendario*: agregar un día no hábil al borrador, «Revisar y publicar». Los compromisos no se mueven solos.

### 7. Cierre (2 min)

- Qué queda fuera de 0.5.0: recursos y producción (F8), semilla y construcción en Moodle (F9), validación final, entrega y recepción por Experiencia Virtual (F10), paso a producción (F11).
- Calidad: 68 de 68 PA del MVP con prueba (`docs/calidad/matriz-pa-mvp.md`), Moodle 4.5 y 5.3 con PostgreSQL y MariaDB, accesibilidad WCAG 2.2 A/AA.

## Opcional · cambio de estructura (8 min)

`fict11_laura` en *Estructura del curso* → «Proponer cambio de estructura» (por ejemplo, renombrar el Módulo 3 con motivo); `fict11_andres` lo autoriza; `fict11_laura` «Aplicar» y lo comprueba. Las actividades, aportes y observaciones siguen a su módulo por UUID y nada se borra (RF-C03-009). Está cubierto por `tests/behat/structure.feature`; en la demostración en vivo, ensáyelo antes.

## Volver a empezar

Los scripts no se deshacen. Restaure la copia de la base de datos y de `moodledata` del paso 6 de la preparación, o reinstale el sitio de pruebas.

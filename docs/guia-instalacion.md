# Guía de instalación de CREA 0.5.0 (`local_crea`)

Para quien administra el sitio Moodle. Explica qué hace falta, cómo instalar y actualizar, cómo dejar CREA listo para que el primer líder trabaje y cómo comprobar que todo quedó bien. El procedimiento de actualización y recuperación detallado está en `docs/calidad/actualizacion.md`.

> 0.5.0 es el MVP (madurez *beta*): cubre de la demanda hasta «Diseño validado». Recursos y producción, construcción en Moodle y recepción por Experiencia Virtual llegan en F8 a F10. Instálelo primero en un sitio de pruebas.

## 1. Requisitos

| Componente | Moodle 4.5 (base) | Moodle 5.3 (verificado) |
| --- | --- | --- |
| Moodle | 4.5 (2024100700) o posterior de la rama 4.5 | 5.3 |
| PHP | 8.1 a 8.3 | 8.3 o 8.4 |
| Base de datos | PostgreSQL 13 o posterior, o MariaDB 10.6 o posterior | PostgreSQL 17, o MariaDB 11.4 |
| Syllabus | `local_syllabus` 1.0.5 o posterior (versión mínima declarada 2026120502, contrato 1.3.0); la CI prueba con 1.1.0, recomendada | igual |

Es la matriz que prueba la integración continua en cada cambio (decisión S1-2). Además:

- **Cron** de Moodle cada minuto. Sin cron no llegan los ítems admitidos de Syllabus (cada 15 min), ni los avisos, ni los recordatorios (cada hora).
- **Mensajería** de Moodle activa (notificaciones emergentes; el correo, si el sitio lo envía).
- **Paquete de idioma español** (*Administración del sitio > Idioma > Paquetes de idioma*): la interfaz de CREA está en español y se ve en inglés si el usuario usa inglés.
- Zona horaria: CREA calcula fechas y días hábiles en America/Bogota, sea cual sea la del sitio o la del usuario (S9-8).

## 2. Obtener el paquete

El paquete de instalación se genera desde la etiqueta de la versión; no incluye `docs/`, las instrucciones de agentes ni las pruebas de actualización (`.gitattributes`, `export-ignore`):

```
git archive --format=zip --prefix=crea/ -o local_crea-0.5.0.zip v0.5.0
```

La carpeta del plugin se llama `crea` y va en `local/` de Moodle 4.5, o en `public/local/` de Moodle 5.1 y posteriores.

## 3. Instalación nueva

1. Copia de seguridad de la base de datos y de `moodledata`.
2. Instalar antes `local_syllabus` (recomendada 1.1.0, mínimo 1.0.5), si no está.
3. Descomprimir el paquete en `local/crea` (`public/local/crea` en 5.3), o subirlo en *Administración del sitio > Extensiones > Instalar extensiones*.
4. Completar la instalación en *Administración del sitio > Notificaciones*, o por línea de órdenes:

   ```
   php admin/cli/upgrade.php --non-interactive
   ```

La instalación nueva no crea cursos, ni datos de ejemplo, ni ámbitos; solo da capacidades a los arquetipos de `db/access.php` y nunca a invitados ni estudiantes (comprobado por `tests/upgrade/run.sh`, PA-X-005A).

## 4. Actualizar desde 0.4.x

Siga `docs/calidad/actualizacion.md`: copia de seguridad, comprobar Syllabus, modo de mantenimiento, `php admin/cli/upgrade.php --non-interactive`, quitar el modo de mantenimiento. 0.5.0 no cambia el esquema respecto de 0.4.19; desde versiones anteriores aplica los pasos que falten sin tocar copias fijas, aprobaciones ni archivos. Si la actualización falla, la tabla «Si falla» de ese documento dice qué hacer; volver a ejecutar la misma orden continúa desde el último paso guardado.

## 5. Configuración

### 5.1 Permisos de Moodle

CREA no decide la autoridad sobre un proyecto con roles de Moodle: la saca de la habilitación por ámbito y de la asignación vigente en CREA (D5, D6, S2-2). Las capacidades solo abren la puerta:

| Capacidad | Arquetipo por defecto | Para qué |
| --- | --- | --- |
| `local/crea:view` | Usuario autenticado | Entrar a CREA; cada persona ve solo lo que sus habilitaciones y asignaciones le permiten. |
| `local/crea:enable` | Gestor | Crear ámbitos y habilitar personas (sección 6). |
| `local/crea:configure` | Gestor | Ajustes de CREA. |
| `local/crea:syncsyllabus` | Ninguno | Solo la cuenta de servicio de Syllabus (5.2). |

### 5.2 Cuenta de servicio de Syllabus

Los ítems que Recepción CREA admite en Syllabus llegan como iniciativas por programar al ámbito que atiende su unidad (D1, DT-4). Para leerlos, CREA usa una cuenta de servicio:

1. Crear un usuario activo con autenticación **manual** (Syllabus rechaza las cuentas `nologin`, S4-2), por ejemplo `crea_servicio`.
2. Crear un rol de sistema (por ejemplo «Servicio CREA») con `local/syllabus:readadmitted` y `local/crea:syncsyllabus`, y asignarlo a esa cuenta en el contexto de sistema.
3. En *Administración del sitio > Extensiones > Extensiones locales > CREA - Gestión de la virtualización*, escribir su nombre de usuario en **Usuario de servicio**.

Sin cuenta configurada la tarea «sync_admissions» no trae nada y lo deja dicho en el registro de tareas. Para una conciliación completa (por ejemplo, después de configurar la cuenta):

```
php local/crea/cli/reconcile_syllabus.php
```

El diseñador instruccional no necesita capacidades en Syllabus: CREA responde por él en el hook `project_access_requested` según su asignación vigente (D-035 de Syllabus).

### 5.3 Recordatorios

En la misma página de ajustes, «Recordatorios y escalamiento» fija en días hábiles el aviso previo (1), el primer escalamiento (1), el segundo con el supervisor designado (3), la repetición (3) y el aviso de lo que no tiene fecha (3), valores de RN-022. Cambiarlos solo recalcula los avisos futuros.

### 5.4 Mensajería

En *Administración del sitio > Mensajería > Configuración de las notificaciones* aparecen los avisos de CREA (asignación, revisión, observación, decisión, programación y recordatorio). Por defecto van como notificación emergente; observación solo emergente, el resto también por correo.

## 6. Poner en marcha: ámbitos y habilitaciones

El MVP no tiene página de administración de ámbitos (no hay prototipo aprobado): se hace por línea de órdenes, como administrador principal, con `cli/scopes.php` (S22-2). Cada cambio deja su acto y nada se borra. En Moodle 5.3 la ruta es `public/local/crea/cli/scopes.php`.

```
# Ver ámbitos y habilitaciones vigentes
php local/crea/cli/scopes.php --list

# Crear un ámbito y declarar qué unidades de Syllabus atiende (DT-4)
php local/crea/cli/scopes.php --create --idnumber=FAC-PSI --name="Facultad de Psicología" --units=PSI,PSI-POS

# Habilitar personas por función: leader, di, expert, supervisor o ev
php local/crea/cli/scopes.php --enable --scope=FAC-PSI --user=msalazar --func=leader --reason="Resolución 12"
php local/crea/cli/scopes.php --enable --scope=FAC-PSI --user=lmendez --func=di --until=2027-06-30

# Revocar (la fila queda como historial; las asignaciones de esa persona pierden efecto)
php local/crea/cli/scopes.php --revoke --enablement=17 --reason="Cambio de dependencia"
```

`--help` muestra todas las opciones. Desde ahí trabaja el líder del ámbito en la interfaz: registra o recibe iniciativas, designa al supervisor y asigna DI y experto (nadie se asigna a sí mismo, D6).

## 7. Plantillas institucionales

Cada versión de una familia de plantillas es un paquete con manifiesto JSON y huella que nunca cambia (RN-029). Desarrollo la registra por línea de órdenes y queda «Preparada por desarrollo» hasta que un líder la revisa y la publica en *CREA > Plantillas*:

```
php local/crea/cli/prepare_template.php --file=/ruta/manifiesto.json
```

La familia que traen las pruebas es ficticia (D7) y nunca se instala. El formato del manifiesto se ve en `tests/fixtures/templates/` del repositorio.

## 8. Calendario institucional

Los días no hábiles los registra un líder en *CREA > Calendario* (borrador, «Revisar y publicar»). Publique el calendario antes de programar proyectos: compromisos y recordatorios cuentan días hábiles sobre la versión publicada.

## 9. Comprobar la instalación

1. *Administración del sitio > Extensiones > Vista general*: `local_crea` 0.5.0 (2026120806) y `local_syllabus` 1.0.5 o posterior (recomendada 1.1.0), sin avisos de dependencia.
2. *Administración del sitio > Servidor > Tareas programadas*: `sync_admissions` (cada 15 min) y `send_reminders` (cada hora), con cron ejecutándose.
3. `php local/crea/cli/scopes.php --list` muestra el ámbito y sus habilitaciones.
4. El líder entra a `/local/crea/index.php` y ve el Centro de dirección de su ámbito; una persona sin habilitación ve CREA vacío y no puede abrir ningún proyecto.
5. Después de la primera ejecución de `sync_admissions` con la cuenta de servicio, los ítems admitidos de las unidades del ámbito aparecen como iniciativas por programar.

## 10. Desinstalar

No lo haga en un sitio con expedientes. Desinstalar un plugin en Moodle borra sus tablas y archivos, y con ellos las copias fijas, aprobaciones y evidencias que CREA conserva sin borrar nunca (DT-6, S3-14). Para dejar de usarlo basta revocar las habilitaciones.

## 11. Datos de demostración

Para un sitio de pruebas, `docs/demostracion.md` explica cómo cargar datos ficticios y el recorrido de demostración. Esos scripts no viajan en el paquete y nunca se ejecutan en un sitio real.

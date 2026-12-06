# Prototipos de interfaz del MVP

Los seis prototipos P1–P6 son la interfaz definitiva del MVP: la referencia P7 los aprobó el 6 dic 2026 (08:52, Bogotá) y cerró la Puerta de interfaces. El código reproduce el prototipo aprobado; toda diferencia se justifica en `docs/decisiones.md`.

Cada carpeta guarda una copia fija del HTML publicado (librerías embebidas, se abre sin red). La barra morada «Revisión del prototipo» (ver como función, escenario por PA) no existe en el plugin.

| Código | Interfaces | Publicado | Copia | Aprobado |
| --- | --- | --- | --- | --- |
| P1 | Navegación por función y Centro: Proyectos, Compromisos, Asignaciones (UI-C01-001, 003, 004) | [artefacto](https://claude.ai/artifact/HpzR2LP3ENRpckKE9Z8dyn) | `p1-centro-direccion/` | 5 dic 2026, 19:29 |
| P2 | Gestión, programación, inicio, decisión y asignaciones en modales; bandeja y calendario (UI-C01-002, UI-C07-001, 002) | [artefacto](https://claude.ai/artifact/2hYUgNCw1QHXQaL4izqvGi) | `p2-modales-bandeja-calendario/` | 5 dic 2026, 19:26 |
| P3 | Syllabus de la ficha y Plantillas (UI-C02-001, 002) | [artefacto](https://claude.ai/artifact/DGK7biqzoANsegMEJ166S6) | `p3-syllabus-plantillas/` | 5 dic 2026, 19:28 |
| P4 | Ficha, selector de alcance, seis pestañas y diseño modular Explora/Comparte/Demuestra (UI-C03-001, 002) | [artefacto](https://claude.ai/artifact/DuLsfX9FdQM8J2SxwqeTdL) | `p4-ficha-diseno-modular/` | 5 dic 2026, 19:49 |
| P5 | Diseño transversal: presentación, matriz 80/20, guía, recursos generales (UI-C03-003) | [artefacto](https://claude.ai/artifact/BDEEBzKGNRwU1BshVPKaVG) | `p5-diseno-transversal/` | 5 dic 2026, 20:07 |
| P6 | Validaciones, observaciones, bloqueos y cambio de estructura (UI-C03-004) | [artefacto](https://claude.ai/artifact/V7Ct9b3HftEkZMV9b8nf8S) | `p6-validaciones-estructura/` | 6 dic 2026, 08:50 |
| P7 | Referencia definitiva: ajustes, cobertura de 54 PA y datos ficticios canónicos | [documento](https://claude.ai/artifact/PMKAYst7eiRT3h1HahH27z) | — | 6 dic 2026, 08:52 |

Horas en Bogotá; todos aprobados por Alejandro.

## Convenciones que el código conserva

- Plantillas Mustache reales `local_crea/*` con datos JSON aparte: pasan a ser los contextos de los renderables.
- Solo clases Bootstrap comunes a 4.6 y 5.x; sin `data-toggle` ni `data-bs-*`; modales y avisos con `core/modal_form` y `core/notification`.
- Cada acción dice quién decide (D5). Códigos y textos de V2.33 (P4).

## Datos ficticios canónicos (para pruebas y fixtures)

Códigos INI-001, CREA-002..007, VIR-024 Psicología del aprendizaje, VIR-031, VIR-035, VIR-038. VIR-024: módulos «Fundamentos del aprendizaje», «Aplicación de teorías del aprendizaje» y «Diseño de una intervención educativa» (48 h cada uno), paquete PKG-PSI-0207 (PSI-2104). Personas: DI Laura Méndez, experto Carlos Ruiz, supervisor Andrés Vega, líder Marta Salazar, EV Sofía Arango. Todos son ficticios y se marcan como tales.

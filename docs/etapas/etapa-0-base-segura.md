# Etapa 0 · Base segura

Fase F3 · Sesiones S1–S3. Fuente: `docs/fuentes/07_TRAZABILIDAD.md` (los IDs se buscan allí y en los documentos que enlaza; no se carga la especificación entera).

Esqueleto, CI 4.5 + 5.3, ámbitos, habilitaciones, asignaciones, incompatibilidades, actos inmutables, versiones y archivos. Bloque 1 de T1: `scope`, `enablement`, `act`, `file`, `access_service`, `snapshot`, privacidad.

**Puerta de salida:** Toda petición pasa por la política de acceso; una URL directa sin autoridad se rechaza.

## Requisitos, historias, interfaces, reglas y pruebas

| Requisito | Historia | Interfaz | Prototipo | Reglas | Pruebas |
| --- | --- | --- | --- | --- | --- |
| RF-X-001 | HU-X-001 | — | — | RN-002, RN-003, RN-004, RN-005, RN-008, RN-009 | PA-X-001A, PA-X-001B |
| RF-X-002 | HU-X-002 | — | — | RN-010, RN-023, RN-027 | PA-X-002A, PA-X-002B |
| RF-X-003 | HU-X-003 | — | — | RN-010, RN-018, RN-023, RN-025 | PA-X-003A, PA-X-003B |
| RF-X-005 | HU-X-005 | — | — | RN-008, RN-019, RN-024, RN-025 | PA-X-005A, PA-X-005B |
| RF-X-009 | HU-X-009 | — | — | RN-007, RN-010, RN-018, RN-019 | PA-X-009A, PA-X-009B |
| RF-X-010 | HU-X-010 | — | — | RN-001, RN-024, RN-029 | PA-X-010A, PA-X-010B |

## Decisiones que aplican

Ver `docs/decisiones.md` (D1–D9, P1–P4, DT-1..DT-7) y el diseño técnico `docs/diseno/t1-diseno-tecnico.md`.

# Documentación del Sistema de Gestión Bibliotecaria — I.E.P. San Juan

Índice maestro de la documentación técnica, de ingeniería de requisitos, arquitectura y especificaciones (Spec Kit) para la refactorización hacia **Clean Architecture** del **Sistema de Gestión Bibliotecaria de la I.E.P. San Juan (San Juan Bautista, Ayacucho)**.

## Gobernanza y Especificaciones (Spec Kit)

- [Constitución del proyecto (v1.0.0)](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/.specify/memory/constitution.md): principios no negociables, restricciones de cPanel, compuertas de calidad y gobernanza.
- [Índice de especificaciones funcionales (`specs/`)](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/specs/README.md): especificaciones por contexto delimitado (`001` a `007`) en formato Spec Kit.

## Documentación por Sprint

### Sprint 1 — Ingeniería de Requisitos, Calidad y Arquitectura
| # | Documento | Descripción |
|---|---|---|
| 00 | [Plan del Sprint 1](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/docs/sprint-1/00-plan-sprint-1.md) | Objetivo, alcance, backlog estimado, Definition of Done, roles Scrum, cronograma y retrospectiva. |
| 01 | [Levantamiento de información](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/docs/sprint-1/01-levantamiento-informacion.md) | Contexto institucional, problema, actores, técnicas aplicadas, situación AS-IS / TO-BE, restricciones, supuestos y glosario. |
| 02 | [Catálogo de requisitos (RF y RNF)](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/docs/sprint-1/02-requisitos.md) | Requisitos funcionales oficiales `RF-01` a `RF-67`, requisitos no funcionales medibles y equivalencia de numeración antigua → oficial. |
| 03 | [Reglas de negocio](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/docs/sprint-1/03-reglas-negocio.md) | Catálogo exhaustivo de reglas `RN-01`..`RN-42` trazadas al código fuente y diagramas de estado de préstamo y material. |
| 04 | [Casos de uso](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/docs/sprint-1/04-casos-uso.md) | Diagramas de casos de uso por módulo y fichas completas de `CU-01` a `CU-29`. |
| 05 | [Matriz de trazabilidad](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/docs/sprint-1/05-trazabilidad.md) | Trazabilidad bidireccional `RF ↔ CU ↔ RN ↔ Spec ↔ Clase ↔ Pruebas` y matriz `CU × Actor`. |
| 06 | [Criterios de calidad (ISO/IEC 25010)](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/docs/sprint-1/06-criterios-calidad.md) | Modelo de calidad en 8 características con métricas, umbrales y protocolo de medición para el Sprint 2. |
| 07 | [Estilos arquitectónicos y ADRs](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/docs/sprint-1/07-estilos-arquitectonicos.md) | Evaluación comparativa de estilos, arquitectura limpia en 4 capas y registros de decisión `ADR-001` a `ADR-004`. |

### Sprint 2 — Diseño Arquitectónico, Patrones, SOLID, SDD, Swagger y QA
| # | Documento | Descripción |
|---|---|---|
| 00 | [Plan del Sprint 2](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/docs/sprint-2/00-plan-sprint-2.md) | Objetivo, alcance, backlog, Definition of Done, resultados verificados y retrospectiva. |
| 01 | [Diseño de alto nivel](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/docs/sprint-2/01-diseno-alto-nivel.md) | Clean Architecture en 4 capas, regla de dependencias, contextos delimitados, entrega dual (Web SSR + API REST v1) y Composition Root. |
| 02 | [Diseño de bajo nivel](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/docs/sprint-2/02-diseno-bajo-nivel.md) | Namespaces, diagramas de clases, diagramas de secuencia (`CU-18`, `CU-19`) y diagrama Entidad-Relación de las 8 tablas MySQL. |
| 03 | [Patrones arquitectónicos y SOLID](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/docs/sprint-2/03-patrones-arquitectonicos-y-solid.md) | Catálogo de patrones aplicados, evidencia antes/después de los 5 principios SOLID y validación automatizada de dependencias. |
| 04 | [SDD con Spec Kit](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/docs/sprint-2/04-sdd-spec-kit.md) | Metodología Specification-Driven Development, constitución, estructura `.specify/` + `specs/` (`spec.md`, `plan.md`, `tasks.md`) y trazabilidad. |
| 05 | [API REST v1 y Swagger / OpenAPI](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/docs/sprint-2/05-api-swagger.md) | Catálogo de endpoints REST v1, autenticación `BIBSJ` + RBAC, especificación [openapi.json](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/docs/openapi/openapi.json) y acceso a Swagger UI (`/api.php/v1/docs`). |
| 06 | [Pruebas, cobertura y rendimiento k6](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/docs/sprint-2/06-pruebas-cobertura-y-k6.md) | Resultados reales de PHPUnit 11 (Unit, Architecture, Integration), cobertura PHPDBG y pruebas de carga k6 (`smoke.js`, `load.js`). |

### Sprint 3 — Despliegue en cPanel, Arquitectura Tecnológica y Modelo C4
| # | Documento | Descripción |
|---|---|---|
| 00 | [Plan del Sprint 3](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/docs/sprint-3/00-plan-sprint-3.md) | Objetivo, alcance, backlog, riesgos de despliegue, Definition of Done y retrospectiva. |
| 01 | [Arquitectura tecnológica](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/docs/sprint-3/01-arquitectura-tecnologica.md) | Stack tecnológico completo (PWA, PHP 8.1+ PSR-4, MySQL/MariaDB, Apache/cPanel, Spec Kit, PHPUnit, k6), diagrama de capas físicas y requisitos. |
| 02 | [Servidores y componentes de despliegue](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/docs/sprint-3/02-servidores-y-componentes-despliegue.md) | Topología en cPanel Jupiter (`ares.servidoraweb.net:2083`) + phpMyAdmin/MySQL, disposición fuera de `public_html`, endurecimiento y guía paso a paso. |
| 03 | [Documentación del Modelo C4](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/docs/sprint-3/03-documentacion-c4.md) | Diagramas C4 completos: Nivel 1 Contexto, Nivel 2 Contenedores, Nivel 3 Componentes y Nivel 4 Código (`classDiagram`). |
| 04 | [Manual de operación y mantenimiento](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/docs/sprint-3/04-manual-operacion-y-mantenimiento.md) | Checklist de producción, monitoreo (`/api.php/v1/health`), respaldos en phpMyAdmin, rotación de claves, padrón anual y rollback. |

## Documentación Previa de Referencia (Rama Base)

Documentos heredados que sirvieron como fuente primaria en el levantamiento de información:

- [Rediseño de interfaz Stitch](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/docs/REDISENO-STITCH.md)
- [Referencias de pantallas Stitch](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/docs/REFERENCIAS-STITCH.md)
- [Validación visual Stitch](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/docs/VALIDACION-STITCH.md)
- [Catálogo fotográfico del inventario 2026](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/docs/CATALOGO-FOTOGRAFICO.md)
- [Carga del padrón y del catálogo en cPanel](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/docs/CARGA-PADRON-Y-CATALOGO-CPANEL.md)

## Especificaciones Funcionales por Módulo (`specs/`)

| Spec | Módulo | Casos de uso | Archivo |
|---|---|---|---|
| `001` | Cuentas y acceso | CU-01 a CU-06 | [specs/001-cuentas-acceso/spec.md](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/specs/001-cuentas-acceso/spec.md) |
| `002` | Administración de usuarios y padrón | CU-07 a CU-11 | [specs/002-administracion-usuarios/spec.md](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/specs/002-administracion-usuarios/spec.md) |
| `003` | Catálogo e inventario | CU-12 a CU-17 | [specs/003-catalogo-inventario/spec.md](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/specs/003-catalogo-inventario/spec.md) |
| `004` | Circulación (préstamos, devoluciones, renovaciones, reposiciones) | CU-18 a CU-22 | [specs/004-circulacion/spec.md](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/specs/004-circulacion/spec.md) |
| `005` | Consultas, alertas, panel y reportes | CU-23 a CU-27 | [specs/005-consultas-reportes/spec.md](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/specs/005-consultas-reportes/spec.md) |
| `006` | Reglas de préstamo y tipos de material | CU-28 | [specs/006-reglas-prestamo/spec.md](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/specs/006-reglas-prestamo/spec.md) |
| `007` | Aplicación web instalable (PWA) | CU-29 | [specs/007-pwa/spec.md](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/specs/007-pwa/spec.md) |

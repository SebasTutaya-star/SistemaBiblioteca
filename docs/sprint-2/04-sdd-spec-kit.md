# Desarrollo Guiado por Especificaciones (SDD) con GitHub Spec Kit

Este documento describe cómo se aplicó **Specification-Driven Development (SDD)** con **GitHub Spec Kit** en el **Sistema de Gestión Bibliotecaria — I.E.P. San Juan (Ayacucho)** para gobernar de forma verificable el ciclo completo desde la constitución y los requisitos hasta el diseño, la implementación y las pruebas automatizadas.

---

## 1. Metodología SDD en el Proyecto

A diferencia de los enfoques tradicionales donde el código evoluciona de forma informal y la documentación queda desactualizada, **GitHub Spec Kit** convierte las especificaciones en el **contrato ejecutable de verdad única** del proyecto:

```mermaid
flowchart LR
    Const["1. Constitution\n(.specify/memory/constitution.md)"] --> Spec["2. Specify\n(specs/00X/spec.md)"]
    Spec --> Clarify["3. Clarify\n(Brechas RF/RN resueltas)"]
    Clarify --> Plan["4. Plan\n(specs/00X/plan.md)"]
    Plan --> Tasks["5. Tasks\n(specs/00X/tasks.md)"]
    Tasks --> Impl["6. Implement\n(src/, templates/, tests/)"]
    Impl --> Analyze["7. Analyze & QA\n(PHPUnit, PHPDBG, k6)"]
```

| Etapa Spec Kit | Propósito en este repositorio | Artefactos generados |
|---|---|---|
| **`constitution`** | Fija principios innegociables (Clean Architecture, Entrega Dual, SDD+Testing, Seguridad OWASP, Portabilidad cPanel, PSR-12/Español). | [.specify/memory/constitution.md](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/.specify/memory/constitution.md) |
| **`specify`** | Define historias priorizadas (P1/P2/P3), escenarios *Dado/Cuando/Entonces*, requisitos `FR-xxx`, entidades clave y criterios medibles `SC-xxx`. | `specs/001`..`007/spec.md` (Sprint 1) |
| **`clarify`** | Reconcilia la numeración antigua `RF-01..21` vs. oficial `RF-01..67` y separa el backlog fuera de rama (`RF-42`, `RF-58..66`). | [02-requisitos.md](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/docs/sprint-1/02-requisitos.md), [03-reglas-negocio.md](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/docs/sprint-1/03-reglas-negocio.md) |
| **`plan`** | Traduce cada `spec.md` a contexto técnico, verificación de Constitución (*Constitution Check*) y estructura exacta de archivos por capa. | `specs/001`..`007/plan.md` (Sprint 2) |
| **`tasks`** | Descompone cada característica en tareas atómicas ordenadas por fase e historia de usuario (`US1..US4`), trazando rutas reales y pruebas. | `specs/001`..`007/tasks.md` (Sprint 2) |
| **`implement`** | Construye el código desde el centro hacia afuera (`Domain` → `Application` → `Infrastructure` → `Presentation`) y marca `[X]` las tareas verificadas. | `src/`, `templates/`, `bootstrap/`, `public_html/` |
| **`analyze`** | Verifica consistencia cruzada entre Constitución, especificaciones, arquitectura, cobertura y rendimiento. | `tests/`, `artifacts/coverage/`, `artifacts/k6/`, `docs/sprint-2/` |

---

## 2. Estructura de `.specify/` y `specs/`

```text
.specify/
├── memory/
│   └── constitution.md            # Constitución v1.0.0 (Principios I..VI, restricciones y compuertas)
├── templates/
│   ├── constitution-template.md
│   ├── spec-template.md
│   ├── plan-template.md
│   ├── tasks-template.md
│   └── checklist-template.md
├── scripts/powershell/            # Automatización Spec Kit (setup-plan, setup-tasks, check-prerequisites)
└── workflows/speckit/workflow.yml

specs/
├── README.md                      # Índice maestro de especificaciones, planes y tareas
├── 001-cuentas-acceso/            # spec.md, plan.md, tasks.md
├── 002-administracion-usuarios/   # spec.md, plan.md, tasks.md
├── 003-catalogo-inventario/       # spec.md, plan.md, tasks.md
├── 004-circulacion/               # spec.md, plan.md, tasks.md
├── 005-consultas-reportes/        # spec.md, plan.md, tasks.md
├── 006-reglas-prestamo/           # spec.md, plan.md, tasks.md
└── 007-pwa/                       # spec.md, plan.md, tasks.md
```

---

## 3. Resumen de Especificaciones, Planes y Tareas (`001`–`007`)

| ID | Módulo | Especificación (`spec.md`) | Plan (`plan.md`) | Tareas (`tasks.md`) | RF cubiertos | Casos de Uso | Estado |
|---|---|---|---|---|---|---|---|
| `001` | `Cuentas` | [spec.md](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/specs/001-cuentas-acceso/spec.md) | [plan.md](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/specs/001-cuentas-acceso/plan.md) | [tasks.md](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/specs/001-cuentas-acceso/tasks.md) | RF-01..06, RF-10, RF-43, RF-45 | CU-01..CU-06 | Implementada y verificada |
| `002` | `Administracion` | [spec.md](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/specs/002-administracion-usuarios/spec.md) | [plan.md](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/specs/002-administracion-usuarios/plan.md) | [tasks.md](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/specs/002-administracion-usuarios/tasks.md) | RF-02, RF-03, RF-07..09, RF-43, RF-44, RF-46 | CU-07..CU-11 | Implementada y verificada |
| `003` | `Catalogo` | [spec.md](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/specs/003-catalogo-inventario/spec.md) | [plan.md](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/specs/003-catalogo-inventario/plan.md) | [tasks.md](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/specs/003-catalogo-inventario/tasks.md) | RF-12..14, RF-20, RF-24..26, RF-47..52 | CU-12..CU-17 | Implementada y verificada |
| `004` | `Circulacion` | [spec.md](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/specs/004-circulacion/spec.md) | [plan.md](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/specs/004-circulacion/plan.md) | [tasks.md](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/specs/004-circulacion/tasks.md) | RF-14..16, RF-18, RF-21..25, RF-27..40, RF-54, RF-55 | CU-18..CU-22 | Implementada y verificada |
| `005` | `Consultas` | [spec.md](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/specs/005-consultas-reportes/spec.md) | [plan.md](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/specs/005-consultas-reportes/plan.md) | [tasks.md](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/specs/005-consultas-reportes/tasks.md) | RF-02, RF-10, RF-11, RF-17..20, RF-39, RF-41, RF-56, RF-57 | CU-23..CU-27 | Implementada y verificada |
| `006` | `Configuracion` | [spec.md](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/specs/006-reglas-prestamo/spec.md) | [plan.md](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/specs/006-reglas-prestamo/plan.md) | [tasks.md](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/specs/006-reglas-prestamo/tasks.md) | RF-29..32, RF-53 | CU-28 | Implementada y verificada |
| `007` | `Presentacion (PWA)` | [spec.md](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/specs/007-pwa/spec.md) | [plan.md](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/specs/007-pwa/plan.md) | [tasks.md](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/specs/007-pwa/tasks.md) | RF-67 | CU-29 | Implementada y verificada |

---

## 4. Cómo la Constitución Rige el Código y las Pruebas

Cada principio de [.specify/memory/constitution.md](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/.specify/memory/constitution.md) tiene una correspondencia directa y auditable en el código y la suite `tests/`:

| Principio de la Constitución | Regla exigida | Verificación automatizada en Sprint 2 |
|---|---|---|
| **I. Clean Architecture y Regla de Dependencias** | 0 dependencias salientes desde `Domain` y `Application` hacia capas externas, `PDO` o superglobales; retiro de código legado. | [CleanArchitectureDependencyTest.php](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/tests/Architecture/CleanArchitectureDependencyTest.php) (4 pruebas en verde). |
| **II. Entrega Dual sobre los Mismos Casos de Uso** | `WebRouter` y `ApiRouter` delegan a las mismas clases de `src/Application` sin SQL en controladores ni plantillas. | [PdoAndApiIntegrationTest.php](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/tests/Integration/PdoAndApiIntegrationTest.php) valida tanto `ApiRouter` (`/v1/*`) como `WebRouter` (`?p=*`). |
| **III. SDD + Testing ($\ge 80\,\%$ en núcleo)** | Pruebas unitarias en memoria + integración MariaDB + cobertura $\ge 80\,\%$ en `Domain + Application`. | 36 pruebas / 1,401 aserciones en verde; cobertura `Domain + Application` = **84.83 %** (`artifacts/coverage/summary.json`). |
| **IV. Seguridad y Trazabilidad por Diseño** | Bcrypt, bloqueo 5 fallos / 10 min, CSRF, RBAC en servidor, `FOR UPDATE` y ocultamiento de campos internos al lector. | `CuentasPoliciesTest`, `CuentasUseCasesTest`, `SharedValueObjectsAndPermissionsTest`, `PdoAndApiIntegrationTest` (401/403 y ausencia de `ubicacion` para lector). |
| **V. Simplicidad Operativa y Portabilidad cPanel** | 0 dependencias `vendor/` en producción, autoloader PSR-4 propio, XLSX/PDF/CSV nativos, compatibilidad con `01_estructura.sql`. | `bootstrap/autoload.php`, `ExportAndPresentationHelpersTest` y ejecución contra esquema `01_estructura.sql` en MariaDB 11.4.7. |
| **VI. Estándares, Idioma y Documentación Viva** | PHP 8 `strict_types=1`, PSR-1/4/12, español técnico, trazabilidad `RF ↔ CU ↔ RN ↔ Spec`. | `docs/sprint-1/`, `docs/sprint-2/`, `specs/001..007/{spec,plan,tasks}.md`. |

---

## 5. Evidencia de Trazabilidad SDD → Código → Pruebas

| Especificación | Escenarios clave (`spec.md`) | Clases implementadas (`src/`) | Pruebas verificadas (`tests/`) |
|---|---|---|---|
| `001-cuentas-acceso` | Bloqueo al 5.° fallo, cambio obligatorio de clave, token SHA-256 de 1 h, edición perfil personal vs. lector `403` | `Domain/Cuentas/*`, `Application/Cuentas/*`, `AuthController`, `CuentaController`, `ApiRouter` | `CuentasPoliciesTest` (2), `CuentasUseCasesTest` (4), `PdoAndApiIntegrationTest` |
| `002-administracion-usuarios` | Alta/edición, protección anti-autobloqueo admin, reset a DNI, padrón masivo con ceros iniciales y token | `Application/Administracion/*`, `UsuariosController`, `PdoUsuarioRepository`, `SpreadsheetService` | `AdministracionUseCasesTest` (2), `SharedValueObjectsAndPermissionsTest` (6) |
| `003-catalogo-inventario` | Privacidad del lector, sugerencia/validación de código, 7 acciones de estado con `FOR UPDATE`, importación catálogo | `Domain/Catalogo/*`, `Application/Catalogo/*`, `CatalogoController`, `PdoMaterialRepository`, `JsonCatalogoFotosProvider` | `CatalogoPoliciesTest` (3), `CatalogoUseCasesTest` (2), `PdoAndApiIntegrationTest` |
| `004-circulacion` | Cupos, bloqueos vencidos/perdidos, confirmación único ejemplar/duplicado, devolución/pérdida, renovación, reposición | `Domain/Circulacion/*`, `Application/Circulacion/*`, `CirculacionController`, `PdoPrestamoRepository`, `PdoRenovacionRepository` | `CirculacionPoliciesTest` (3), `CirculacionUseCasesTest` (2), `PdoAndApiIntegrationTest` |
| `005-consultas-reportes` | Aislamiento por `lector_id`, panel por rol, alertas `dias_alerta_proximo`, historial, 6 reportes XLSX/CSV/PDF | `Application/Consultas/*`, `ConsultasController`, `PanelController`, `PdoConsultasReadRepository`, `XlsxReportExporter`, `PdfReportExporter` | `ConsultasYConfiguracionUseCasesTest` (2), `ExportAndPresentationHelpersTest` (2), `PdoAndApiIntegrationTest` |
| `006-reglas-prestamo` | Validación `0..365`, fecha fin periodo, regex PCRE, unicidad y coherencia de tipos de material | `Domain/Configuracion/*`, `Application/Configuracion/*`, `ReglasController`, `PdoConfiguracionRepository`, `PdoTipoMaterialRepository` | `ConsultasYConfiguracionUseCasesTest`, `SharedValueObjectsAndPermissionsTest` |
| `007-pwa` | `manifest.webmanifest`, iconos PWA, `service-worker.js` sin caché de rutas autenticadas ni `/api.php/v1/` | `public_html/manifest.webmanifest`, `public_html/service-worker.js`, `templates/layout/arranque_pwa.php`, `templates/layout/layout_inicio.php` | Validación manual/estructural de manifiesto, iconos y reglas de precarga `SHELL` |

---

## 6. Control de Alcance y Backlog Documentado

Gracias a Spec Kit, las tareas implementadas aparecen marcadas con `[X]` en cada `tasks.md`, mientras que los elementos fuera de esta rama permanecen trazados explícitamente como `[ ]` (backlog futuro):
- `RF-42`: bitácora administrativa general de operaciones (requiere nueva tabla de auditoría en esquema).
- `RF-58` a `RF-66`: entrega de textos escolares anuales por asignatura y actas históricas (requiere ampliación de esquema aprobada por Dirección).
- Mejoras opcionales de cobertura/integración planificadas para el Sprint 3 (prueba dedicada de concurrencia simultánea y ejecución k6 autenticada en cPanel).

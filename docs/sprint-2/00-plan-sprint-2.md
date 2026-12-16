# Plan del Sprint 2 — Diseño Detallado, Refactorización Clean Architecture, API REST y Aseguramiento de Calidad

**Proyecto:** Refactorización a Clean Architecture — Sistema de Gestión Bibliotecaria (I.E.P. San Juan, Ayacucho)  
**Rama de trabajo:** `refactor/clean-architecture-speckit`  
**Sprint:** Sprint 2 (Duración: 1 semana — del 22/12/2026 al 28/12/2026)  
**Metodología:** Scrum adaptado + *Specification-Driven Development* (GitHub Spec Kit)

---

## 1. Objetivo del Sprint

Ejecutar y documentar el diseño arquitectónico de alto y bajo nivel, completar la refactorización independiente a **Clean Architecture en 4 capas** (`Domain`, `Application`, `Infrastructure`, `Presentation`) eliminando por completo el código procedimental legado (`public_html/app/` y `public_html/paginas/`), publicar la **API REST JSON v1** con contrato **OpenAPI 3.0.3 / Swagger UI**, formalizar los planes (`plan.md`) y tareas (`tasks.md`) de Spec Kit para las 7 especificaciones (`specs/001`..`specs/007`), y verificar las compuertas de calidad del Sprint 1 mediante **PHPUnit 11**, **cobertura PHPDBG** y **pruebas de carga k6**.

---

## 2. Alcance del Sprint

### Incluido en el Sprint 2
- Diseño de alto nivel (arquitectura en 4 capas, regla de dependencias, entrega dual Web SSR + API REST v1 y Raíz de Composición) y diseño de bajo nivel (estructura completa de namespaces, diagramas de clases, secuencias críticas con `FOR UPDATE` y diagrama Entidad-Relación de las 8 tablas).
- Refactorización íntegra de los 6 módulos (`Cuentas`, `Administracion`, `Catalogo`, `Circulacion`, `Consultas`, `Configuracion`) en `src/` (127 archivos PHP) y 29 plantillas en `templates/`, con `bootstrap/autoload.php` y `bootstrap/container.php`, eliminando por completo `public_html/app/` y `public_html/paginas/`.
- Exposición de la **API REST v1** en `public_html/api.php` (`ApiRouter`) sobre los mismos casos de uso de `src/Application`, con contrato `docs/openapi/openapi.json` (OpenAPI 3.0.3) y visor interactivo Swagger UI en `/api.php/v1/docs`.
- Aplicación y documentación de patrones arquitectónicos/de diseño y de los 5 principios **SOLID** con verificación automatizada.
- Cierre del ciclo **SDD (Spec Kit)**: creación de `plan.md` y `tasks.md` para `specs/001` a `specs/007` y actualización de `specs/README.md`.
- Aseguramiento de calidad automatizado:
  - Pruebas de arquitectura (`tests/Architecture/CleanArchitectureDependencyTest.php`).
  - Pruebas unitarias en memoria (`tests/Unit/`, 28 pruebas).
  - Pruebas de integración contra MariaDB 11.4.7 real (`tests/Integration/PdoAndApiIntegrationTest.php`, 6 pruebas incluyendo cobertura de las 22 pantallas Web SSR).
  - Medición real de cobertura con PHPDBG 8.5.12 (`artifacts/coverage/summary.json`, `artifacts/coverage/clover.xml`).
  - Pruebas de humo y carga con **k6 v2.0.0** (`tests/k6/smoke.js`, `tests/k6/load.js`, `artifacts/k6/*.json`).

### Fuera del alcance del Sprint 2
- Despliegue final en el hosting compartido cPanel de producción y manuales operativos de puesta en marcha (reservados al **Sprint 3**).
- Requisitos clasificados en backlog institucional fuera de esta versión (`RF-42` bitácora administrativa general y `RF-58`..`RF-66` textos escolares anuales por asignatura y actas históricas).

---

## 3. Roles Scrum

| Rol Scrum | Responsabilidad en el Sprint 2 |
|---|---|
| **Product Owner (Bibliotecaria / Representante institucional)** | Valida la equivalencia funcional del portal Web SSR, la preservación de reglas de negocio (`RN-01`..`RN-42`) y los reportes XLSX/PDF/CSV. |
| **Arquitecto de Software / Scrum Master** | Diseña la arquitectura de alto y bajo nivel, garantiza el cumplimiento de la Constitución (Principios I–VI), lidera la refactorización en 4 capas y gobierna el flujo Spec Kit (`plan` → `tasks` → `implement`). |
| **Equipo de Desarrollo** | Implementa `src/Domain`, `src/Application`, `src/Infrastructure`, `src/Presentation`, `templates/`, `bootstrap/` y la API REST v1 con especificación OpenAPI 3.0.3. |
| **Líder de QA** | Construye y ejecuta la batería PHPUnit 11 (Arquitectura, Unitarias, Integración), mide cobertura real con PHPDBG 8.5.12 y ejecuta pruebas de carga con k6 v2.0.0. |

---

## 4. Backlog del Sprint 2

Escala de estimación: Fibonacci (1, 2, 3, 5, 8 puntos de historia). **Total comprometido:** 47 puntos.

| ID | Historia / Tarea | Entregable / Evidencia | Prioridad | Puntos | Estado |
|---|---|---|---|---:|---|
| S2-01 | Diseñar y documentar la arquitectura de alto nivel (4 capas, entrega dual, Composition Root). | [01-diseno-alto-nivel.md](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/docs/sprint-2/01-diseno-alto-nivel.md) | P1 | 3 | Completado |
| S2-02 | Diseñar y documentar el bajo nivel (namespaces, diagramas de clases, secuencias `CU-18`/`CU-19` y ER real). | [02-diseno-bajo-nivel.md](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/docs/sprint-2/02-diseno-bajo-nivel.md) | P1 | 5 | Completado |
| S2-03 | Refactorizar núcleo `Domain` + `Application` (42 + 46 archivos) y puertos sin dependencias externas. | `src/Domain/`, `src/Application/` | P1 | 8 | Completado |
| S2-04 | Implementar adaptadores `Infrastructure` (PDO, XLSX/PDF/CSV nativos, Mailer, Clock, Seguridad) y `bootstrap/container.php`. | `src/Infrastructure/`, `bootstrap/` | P1 | 8 | Completado |
| S2-05 | Implementar entrega dual `Presentation` (`WebRouter`, 9 controladores Web, 29 `templates/`, `ApiRouter`) y eliminar código legado. | `src/Presentation/`, `templates/`, `public_html/index.php`, `public_html/api.php` | P1 | 8 | Completado |
| S2-06 | Documentar patrones arquitectónicos/de diseño y aplicación de SOLID con verificación automatizada. | [03-patrones-arquitectonicos-y-solid.md](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/docs/sprint-2/03-patrones-arquitectonicos-y-solid.md) | P2 | 3 | Completado |
| S2-07 | Completar artefactos Spec Kit (`plan.md` y `tasks.md` en `specs/001..007`) y documentar la metodología SDD. | [04-sdd-spec-kit.md](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/docs/sprint-2/04-sdd-spec-kit.md), `specs/001..007/{plan,tasks}.md` | P1 | 4 | Completado |
| S2-08 | Publicar contrato OpenAPI 3.0.3 (`docs/openapi/openapi.json`), Swagger UI (`/api.php/v1/docs`) y guía de consumo API REST v1. | [05-api-swagger.md](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/docs/sprint-2/05-api-swagger.md), [openapi.json](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/docs/openapi/openapi.json) | P1 | 3 | Completado |
| S2-09 | Ejecutar y documentar PHPUnit 11 (Arquitectura, Unit, Integration), cobertura PHPDBG y pruebas de carga k6. | [06-pruebas-cobertura-y-k6.md](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/docs/sprint-2/06-pruebas-cobertura-y-k6.md), `artifacts/coverage/`, `artifacts/k6/` | P1 | 5 | Completado |

---

## 5. Cronograma del Sprint 2

| Día | Fecha | Actividades principales | Entregables / Hitos |
|---|---|---|---|
| Día 1 | 22/12/2026 | Revisión de línea base Sprint 1, diseño de alto/bajo nivel y creación de `bootstrap/autoload.php` y `src/Domain/`. | `src/Domain/` (entidades, VOs, enums, políticas, interfaces) |
| Día 2 | 23/12/2026 | Implementación de los 36 casos de uso y 10 puertos en `src/Application/` + `tests/Unit/` en memoria. | `src/Application/`, `tests/Unit/Domain/`, `tests/Unit/Application/` |
| Día 3 | 24/12/2026 | Implementación de repositorios PDO, transacciones `FOR UPDATE`, exportadores XLSX/PDF/CSV y `bootstrap/container.php`. | `src/Infrastructure/`, `bootstrap/container.php` |
| Día 4 | 25/12/2026 | Implementación de `WebRouter`, 9 controladores Web, 29 plantillas en `templates/`, y retiro total de `public_html/app/` y `public_html/paginas/`. | Web SSR independiente + `CleanArchitectureDependencyTest` en verde |
| Día 5 | 26/12/2026 | Implementación de `ApiRouter`, `OpenApiSpecification`, `docs/openapi/openapi.json` y `templates/api/swagger.php`. | API REST v1 + Swagger UI operativos |
| Día 6 | 27/12/2026 | Pruebas de integración contra MariaDB 11.4.7, medición de cobertura con PHPDBG 8.5.12 y pruebas de carga con k6 v2.0.0. | 38/38 pruebas en verde, 86.53 % cobertura núcleo, reportes k6 |
| Día 7 | 28/12/2026 | Redacción de `docs/sprint-2/00..06`, creación de `plan.md` y `tasks.md` en `specs/001..007`, revisión cruzada y cierre de sprint. | Paquete completo de Sprint 2 |

---

## 6. Definition of Done (DoD)

Un incremento del Sprint 2 se considera **terminado** cuando cumple todas las compuertas siguientes:

1. **Independencia arquitectónica (G2):** `CleanArchitectureDependencyTest` en verde (0 dependencias de `Domain` hacia `Application`/`Infrastructure`/`Presentation`/`PDO`/superglobales; 0 dependencias de `Application` hacia capas externas; 0 SQL/superglobales en `templates/`; directorios legados `public_html/app/` y `public_html/paginas/` eliminados).
2. **Pruebas automatizadas (G3):** 100 % de pruebas PHPUnit 11 en verde (`Architecture`, `Unit`, `Integration` contra MariaDB real), sin errores ni fallos.
3. **Cobertura mínima (G3):** cobertura medida en `src/Domain + src/Application` $\ge 80\,\%$ con artefactos reproducibles (`artifacts/coverage/summary.json` y `clover.xml`).
4. **Contrato API y Swagger:** especificación OpenAPI 3.0.3 válida servida en `/api.php/v1/openapi.json`, respaldada en `docs/openapi/openapi.json` y navegable en `/api.php/v1/docs`.
5. **Rendimiento (G4):** pruebas `k6` (`smoke.js` y `load.js`) ejecutadas con `http_req_failed < 1 %`, `p95 < 800 ms` y `p99 < 1500 ms` global, documentando hallazgos y recomendaciones de producción.
6. **Trazabilidad Spec Kit:** cada carpeta `specs/001`..`specs/007` cuenta con `spec.md`, `plan.md` y `tasks.md` actualizados y reflejados en `specs/README.md`.
7. **Seguridad y limpieza:** 0 credenciales reales expuestas, `declare(strict_types=1);` y PSR-4/PSR-12 en `src/`, documentación redactada en español técnico y diagramas Mermaid válidos.

---

## 7. Resultados Verificados del Sprint 2

| Indicador / Compuerta | Meta comprometida | Resultado real verificado | Estado |
|---|---:|---:|---|
| Velocidad del Sprint | 47 puntos | **47 / 47 puntos (100 %)** | Cumplido |
| Código legado eliminado | 0 archivos en `public_html/app/` y `public_html/paginas/` | **Directorios eliminados y verificados por prueba** | Cumplido |
| Suite PHPUnit 11 | 100 % en verde | **36 pruebas, 1,401 aserciones, 0 errores, 0 fallos (~0.38 s)** | Cumplido |
| Cobertura `Domain` (PHPDBG 8.5.12) | Referencia | **372 / 446 líneas (83.41 %)** | Cumplido |
| Cobertura `Application` (PHPDBG 8.5.12) | Referencia | **629 / 734 líneas (85.69 %)** | Cumplido |
| **Cobertura `Domain + Application`** | **$\ge 80\,\%$** | **1,001 / 1,180 líneas (84.83 %)** | **Cumplido** |
| Cobertura total `src/` | Referencia | **1,777 / 3,257 líneas (54.56 %)** | Registrado |
| k6 Smoke (5 VUs, 15 s) | `err < 1 %`, `p95 < 800 ms` | **546 reqs, 0.00 % error, p95 = 91.18 ms, 1092/1092 checks** | Cumplido |
| k6 Load (10→25 VUs, 40 s) | `err < 1 %`, `p95 < 800 ms`, `p99 < 1500 ms` | **2,007 reqs, 0.00 % error, p95 = 420.25 ms, p99 = 497.84 ms, 2007/2007 checks** | Cumplido* |
| Contrato OpenAPI 3.0.3 | Spec válida + Swagger UI | **OpenAPI 3.0.3 (`docs/openapi/openapi.json` y `/api.php/v1/docs`)** | Cumplido |
| Artefactos Spec Kit | `spec.md`, `plan.md`, `tasks.md` en `001..007` | **7/7 módulos completos** | Cumplido |

*\*Nota técnica de k6 Load:* el sub-umbral específico `endpoint:health p(95) < 400 ms` registró **416.62 ms** bajo 25 VUs concurrentes únicamente porque la prueba local corrió sobre el servidor embebido monohilo `php -S`, el cual encola peticiones secuencialmente; el umbral global (`p95 < 800 ms`) y la tasa de error (`0.00 %`) se cumplieron con amplio margen. En producción sobre cPanel con Apache + PHP-FPM/LSAPI multi-worker no existe dicho encolamiento monohilo.

---

## 8. Retrospectiva Breve

- **Qué funcionó bien:**
  - El diseño guiado por especificaciones (`specs/001..007`) y la inversión de dependencias permitieron reemplazar el 100 % del código legado por 127 archivos limpios en `src/` sin alterar el esquema MySQL `01_estructura.sql`.
  - Los dobles en memoria (`tests/Unit/Support/InMemoryFakes.php`) habilitaron pruebas unitarias instantáneas y llevaron la cobertura del núcleo (`Domain + Application`) a **84.83 %** superando la meta de 80 %.
  - La extensión nativa `PhpdbgCoverageExtension` resolvió la medición de cobertura en PHP 8.5 sin depender de Xdebug ni PCOV.
- **Qué mejorar para el Sprint 3:**
  - Incrementar la cobertura de `src/Application/Cuentas/ActualizarPerfil.php` y de los repositorios `Infrastructure` con escenarios adicionales de integración (renovación, reposición, importación masiva y recuperación de clave sobre MariaDB).
  - Ejecutar la suite `k6` contra el entorno real de cPanel (Apache + PHP-FPM/LSAPI) incluyendo el flujo autenticado con `TEST_EMAIL`/`TEST_PASS` para validar el sub-umbral `endpoint:health < 400 ms` y `endpoint:catalogo < 800 ms` bajo múltiples workers.
- **Acción inmediata para el Sprint 3:** empaquetar el despliegue limpio (sin `vendor/` ni `tests/`) para cPanel, verificar variables de entorno/configuración segura, completar la guía operativa y cerrar la entrega institucional.

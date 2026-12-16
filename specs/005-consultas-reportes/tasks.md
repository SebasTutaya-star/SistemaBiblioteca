---
description: "Lista de tareas de implementación para 005-consultas-reportes"
---

# Tareas: Consultas, Alertas, Panel y Reportes (`005-consultas-reportes`)

**Entrada:** `specs/005-consultas-reportes/spec.md`, `specs/005-consultas-reportes/plan.md`  
**Requisitos cubiertos:** `RF-02`, `RF-10`, `RF-11`, `RF-17`..`RF-20`, `RF-39`, `RF-41`, `RF-56`, `RF-57` (`CU-23`..`CU-27`)

## Fase 1: Puertos CQRS Ligero y Estrategias de Exportación

- [X] T001 [P] Definir puertos `ConsultasReadRepositoryInterface` y `ReportExporterInterface` en `src/Application/Shared/Port/`
- [X] T002 [P] Implementar `PdoConsultasReadRepository` en `src/Infrastructure/Persistence/PdoConsultasReadRepository.php`
- [X] T003 [P] Implementar exportadores nativos `XlsxReportExporter` (con fallback `.csv`), `PdfReportExporter` y `PdfTableDocument` en `src/Infrastructure/Export/`
- [X] T004 Verificar generación binaria XLSX, CSV y PDF (con tildes y `ñ`) en `tests/Unit/Infrastructure/ExportAndPresentationHelpersTest.php`

## Fase 2: Historia de Usuario 1 — Portal del lector: Mis préstamos e historial propio (P1)

- [X] T005 [US1] Implementar `ConsultarMisPrestamos` en `src/Application/Consultas/ConsultarMisPrestamos.php` filtrando estrictamente por `$usuario->id()`
- [X] T006 [US1] Conectar `ConsultasController::misPrestamos`, `templates/consultas/mis_prestamos.php` y `GET /v1/mis-prestamos` en `ApiRouter`

## Fase 3: Historia de Usuario 2 — Panel de control diferenciado por rol (P1)

- [X] T007 [US2] Implementar `ObtenerPanel` en `src/Application/Consultas/ObtenerPanel.php` con vistas diferenciadas para `lector`, `bibliotecaria`/`auxiliar` y `admin`
- [X] T008 [US2] Conectar `PanelController::inicio` y `templates/panel/panel.php` y verificar renderizado en `PdoAndApiIntegrationTest::testWebRouterRenderizaLoginPanelYCatalogo`

## Fase 4: Historia de Usuario 3 — Alertas de circulación e historial general (P1)

- [X] T009 [P] [US3] Implementar `ConsultarAlertas` y `ConsultarHistorial` en `src/Application/Consultas/` usando `dias_alerta_proximo` y paginación
- [X] T010 [US3] Conectar `ConsultasController` (`alertas`, `historial`), `templates/consultas/{alertas,historial}.php` y `GET /v1/alertas`, `GET /v1/historial` en `ApiRouter`

## Fase 5: Historia de Usuario 4 — Generación y exportación de reportes institucionales (P1)

- [X] T011 [US4] Implementar `GenerarReporte` en `src/Application/Consultas/GenerarReporte.php` soportando los 6 tipos (`prestamos`, `devoluciones`, `pendientes`, `deudores`, `mensual`, `anual`), inversión automática si `desde > hasta` y estrategias `ReportExporterInterface`
- [X] T012 [US4] Conectar `ConsultasController::reportes`, `templates/consultas/reportes.php` y `GET /v1/reportes/{tipo}` en `ApiRouter` con permiso exclusivo `reportes.generar`
- [X] T013 [US4] Verificar los 5 casos de uso en `ConsultasYConfiguracionUseCasesTest` y endpoints `/v1/reportes/mensual` y `/v1/alertas` en `PdoAndApiIntegrationTest`

## Fase 6: Pulido y Mejoras Futuras (Backlog)

- [X] T014 Cablear estrategias y casos de uso en `bootstrap/container.php`
- [ ] T015 [Backlog futuro] Evaluar adición de reporte dedicado de reposiciones (`RF-40`) y feed unificado de movimientos recientes en panel (`RF-18`, `RF-20`)

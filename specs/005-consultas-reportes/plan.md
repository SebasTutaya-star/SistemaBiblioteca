# Plan de Implementación: Consultas, Alertas, Panel y Reportes

**Rama:** `refactor/clean-architecture-speckit` (`005-consultas-reportes`) | **Fecha:** 2026-12-27 | **Especificación:** [spec.md](./spec.md)

## Resumen

Implementar el subsistema de solo lectura (`CU-23`..`CU-27`; `RF-02`, `RF-10`, `RF-11`, `RF-17`..`RF-20`, `RF-39`, `RF-41`, `RF-56`, `RF-57`) aplicando el patrón **CQRS ligero** (`ConsultasReadRepositoryInterface` + `PdoConsultasReadRepository`) y el patrón **Strategy** para exportaciones (`ReportExporterInterface` con `XlsxReportExporter` + fallback `.csv` y `PdfReportExporter` nativos sin librerías externas). Cubre el portal del lector aislado por `lector_id`, el panel diferenciado por rol, las alertas en tiempo real, el historial general y los 6 reportes institucionales.

## Contexto Técnico

- **Lenguaje / Versión:** PHP 8.1+ (`declare(strict_types=1);`).
- **Dependencias principales:** Cero librerías externas en producción; exportadores nativos `SpreadsheetService` (`.xlsx` con `ZipArchive` o fallback `.csv` UTF-8 con BOM) y `PdfTableDocument` (PDF 1.4 con soporte WinAnsi para tildes y `ñ`).
- **Almacenamiento:** Consultas de solo lectura sobre `prestamos`, `materiales`, `usuarios`, `tipos_material`, `configuracion`.
- **Pruebas:** `ConsultasYConfiguracionUseCasesTest`, `ExportAndPresentationHelpersTest`, `PdoAndApiIntegrationTest`.
- **Plataforma objetivo:** cPanel compartido + local.
- **Tipo de proyecto:** Monolito modular Web SSR + API REST JSON v1.
- **Metas de rendimiento:** Panel, alertas, historial y reportes `p95 < 800 ms`.
- **Restricciones:** 0 operaciones de escritura; aislamiento estricto de `ConsultarMisPrestamos` al ID autenticado; permiso `reportes.generar` exclusivo de `bibliotecaria`.
- **Alcance:** 5 casos de uso (`ConsultarMisPrestamos`, `ConsultarHistorial`, `ConsultarAlertas`, `GenerarReporte`, `ObtenerPanel`), `ConsultasController`, `PanelController` y 4 endpoints REST (`/v1/mis-prestamos`, `/v1/historial`, `/v1/alertas`, `/v1/reportes/{tipo}`).

## Verificación de la Constitución (*Constitution Check*)

| Principio | Estado | Evidencia |
|---|---|---|
| I. Clean Architecture | APROBADO | Todos los casos de uso de `Application\Consultas` dependen únicamente de `ConsultasReadRepositoryInterface`, `ReportExporterInterface`, `ClockInterface` y repositorios de dominio. |
| II. Entrega dual Web SSR + API REST | APROBADO | `ConsultasController` y `ApiRouter` reutilizan los mismos casos de uso. |
| III. SDD + Testing | APROBADO | Cobertura en `Application\Consultas`: `ConsultarAlertas`, `ConsultarHistorial`, `ConsultarMisPrestamos`, `ObtenerPanel` al **100 %**, `GenerarReporte` al **86.21 %**. |
| IV. Seguridad y privacidad | APROBADO | `ConsultarMisPrestamos` recibe `Usuario` autenticado directamente sin aceptar IDs externos; `reportes.generar` restringido a `bibliotecaria`. |
| V. Portabilidad cPanel | APROBADO | `XlsxReportExporter` (con fallback CSV) y `PdfReportExporter` funcionan sin `vendor/`. |
| VI. Estándares | APROBADO | PSR-4, `strict_types=1`, español. |

## Estructura del Proyecto

### Documentación de la característica
```text
specs/005-consultas-reportes/
├── spec.md
├── plan.md
└── tasks.md
```

### Código fuente (raíz del repositorio)
```text
src/
├── Application/
│   ├── Shared/Port/{ConsultasReadRepositoryInterface,ReportExporterInterface}.php
│   └── Consultas/{ConsultarMisPrestamos,ConsultarHistorial,ConsultarAlertas,GenerarReporte,ObtenerPanel}.php
├── Infrastructure/
│   ├── Persistence/PdoConsultasReadRepository.php
│   └── Export/{XlsxReportExporter,PdfReportExporter,PdfTableDocument,SpreadsheetService}.php
└── Presentation/
    ├── Web/Controller/{ConsultasController,PanelController}.php
    └── Api/ApiRouter.php

templates/panel/panel.php
templates/consultas/{mis_prestamos,historial,alertas,reportes}.php
tests/Unit/Application/ConsultasYConfiguracionUseCasesTest.php
tests/Unit/Infrastructure/ExportAndPresentationHelpersTest.php
```

**Decisión de estructura:** Segregación de lecturas (CQRS ligero) en `ConsultasReadRepositoryInterface` y estrategias de exportación intercambiables inyectadas en `GenerarReporte`.

## Registro de Complejidad

No existen violaciones a la Constitución.

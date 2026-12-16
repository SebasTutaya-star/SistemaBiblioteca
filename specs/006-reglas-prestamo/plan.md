# Plan de Implementación: Reglas de Préstamo y Tipos de Material

**Rama:** `refactor/clean-architecture-speckit` (`006-reglas-prestamo`) | **Fecha:** 2026-12-27 | **Especificación:** [spec.md](./spec.md)

## Resumen

Implementar el módulo `Configuracion` (`CU-28`; `RF-29`..`RF-32`, `RF-53`) permitiendo exclusivamente a la Bibliotecaria (`prestamos.reglas`) consultar y actualizar los parámetros globales de circulación (`max_prestamos_estudiante`, `max_prestamos_docente`, `bloquear_con_vencidos`, `bloquear_con_perdidos`, `dias_alerta_proximo`, `fin_periodo_academico`, `patron_codigo`) y gestionar el catálogo de tipos de material con sus plazos y estado activo/inactivo.

## Contexto Técnico

- **Lenguaje / Versión:** PHP 8.1+ (`declare(strict_types=1);`).
- **Dependencias principales:** PHP 8 estándar sin librerías externas.
- **Almacenamiento:** Tablas `configuracion` y `tipos_material` ([01_estructura.sql](../../base_de_datos/sql/01_estructura.sql)).
- **Pruebas:** `SharedValueObjectsAndPermissionsTest`, `ConsultasYConfiguracionUseCasesTest`.
- **Plataforma objetivo:** cPanel compartido + local.
- **Tipo de proyecto:** Monolito modular Web SSR + API REST JSON v1.
- **Metas de rendimiento:** `p95 < 800 ms`; efecto inmediato en `RegistrarPrestamo`, `VerificarCodigo` y `ConsultarAlertas`.
- **Restricciones:** Permiso exclusivo `prestamos.reglas` (`bibliotecaria`); rangos `0..365`, fecha válida y validación PCRE de `patron_codigo`.
- **Alcance:** 3 casos de uso (`ConsultarReglasPrestamo`, `ActualizarReglasPrestamo`, `GuardarTipoMaterial`), `ReglasController` y endpoints REST `GET/PUT /v1/reglas`.

## Verificación de la Constitución (*Constitution Check*)

| Principio | Estado | Evidencia |
|---|---|---|
| I. Clean Architecture | APROBADO | `ReglasPrestamoConfig` y `ConfiguracionRepositoryInterface` en `src/Domain/Configuracion/` sin dependencias externas. |
| II. Entrega dual Web SSR + API REST | APROBADO | `ReglasController` y `ApiRouter` (`/v1/reglas`) invocan `ConsultarReglasPrestamo` y `ActualizarReglasPrestamo`. |
| III. SDD + Testing | APROBADO | Cobertura: `ReglasPrestamoConfig.php` 100 %, `ConsultarReglasPrestamo.php` 100 %, `GuardarTipoMaterial.php` 83.33 %, `ActualizarReglasPrestamo.php` 80 %. |
| IV. Seguridad | APROBADO | Restringido a `prestamos.reglas` (`bibliotecaria`) en `WebRouter` y `ApiRouter` (`403` al resto de roles). |
| V. Portabilidad cPanel | APROBADO | Compatible con claves iniciales de `configuracion` y `tipos_material` en `01_estructura.sql`. |
| VI. Estándares | APROBADO | PSR-4, `strict_types=1`, español. |

## Estructura del Proyecto

### Documentación de la característica
```text
specs/006-reglas-prestamo/
├── spec.md
├── plan.md
└── tasks.md
```

### Código fuente (raíz del repositorio)
```text
src/
├── Domain/Configuracion/
│   ├── ValueObject/ReglasPrestamoConfig.php
│   └── Repository/ConfiguracionRepositoryInterface.php
├── Application/Configuracion/
│   ├── ConsultarReglasPrestamo.php
│   ├── ActualizarReglasPrestamo.php
│   └── GuardarTipoMaterial.php
├── Infrastructure/Persistence/
│   ├── PdoConfiguracionRepository.php
│   └── PdoTipoMaterialRepository.php
└── Presentation/
    ├── Web/Controller/ReglasController.php
    └── Api/ApiRouter.php

templates/configuracion/reglas.php
tests/Unit/Domain/SharedValueObjectsAndPermissionsTest.php
tests/Unit/Application/ConsultasYConfiguracionUseCasesTest.php
```

**Decisión de estructura:** `ReglasPrestamoConfig` actúa como Value Object inmutable leído de forma consistente por `Circulacion`, `Catalogo` y `Consultas`.

## Registro de Complejidad

No existen violaciones a la Constitución.

---
description: "Lista de tareas de implementación para 006-reglas-prestamo"
---

# Tareas: Reglas de Préstamo y Tipos de Material (`006-reglas-prestamo`)

**Entrada:** `specs/006-reglas-prestamo/spec.md`, `specs/006-reglas-prestamo/plan.md`  
**Requisitos cubiertos:** `RF-29`, `RF-30`, `RF-31`, `RF-32`, `RF-53` (`CU-28`)

## Fase 1: Fundamentos de Dominio y Persistencia

- [X] T001 [P] Implementar Value Object `ReglasPrestamoConfig` e interfaz `ConfiguracionRepositoryInterface` en `src/Domain/Configuracion/`
- [X] T002 [P] Implementar `PdoConfiguracionRepository` y `PdoTipoMaterialRepository` en `src/Infrastructure/Persistence/`
- [X] T003 Verificar mapeo de configuración en `SharedValueObjectsAndPermissionsTest::testReglasPrestamoConfigDesdeMapa`

## Fase 2: Historia de Usuario 1 — Configuración de reglas globales (P1)

- [X] T004 [US1] Implementar `ConsultarReglasPrestamo` y `ActualizarReglasPrestamo` en `src/Application/Configuracion/` validando rangos `0..365`, fecha `fin_periodo_academico` y validez PCRE de `patron_codigo` (`RN-38`)
- [X] T005 [US1] Conectar `ReglasController::reglas`, `templates/configuracion/reglas.php` y endpoints `GET /v1/reglas` y `PUT /v1/reglas` en `ApiRouter`

## Fase 3: Historia de Usuario 2 — Administración de tipos de material y sus plazos (P1)

- [X] T006 [US2] Implementar `GuardarTipoMaterial` en `src/Application/Configuracion/GuardarTipoMaterial.php` validando nombre único, `dias_prestamo` en `0..365` (`>= 1` si `hasta_fin_periodo = 0`) y estado `activo`
- [X] T007 [US2] Integrar gestión de tipos con conteo de uso en `ReglasController::reglas` y `templates/configuracion/reglas.php`
- [X] T008 [US2] Verificar reglas globales y tipos de material en `ConsultasYConfiguracionUseCasesTest::testConfiguracionReglasYTiposMaterial`

## Fase 4: Seguridad e Integración

- [X] T009 Cablear casos de uso en `bootstrap/container.php` y verificar permiso exclusivo `prestamos.reglas` (`bibliotecaria`) en `WebRouter` y `ApiRouter`
- [ ] T010 [Sprint 3] Añadir prueba de integración dedicada sobre `PUT /v1/reglas` y `PdoTipoMaterialRepository` en `tests/Integration/PdoAndApiIntegrationTest.php`

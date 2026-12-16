---
description: "Lista de tareas de implementación para 003-catalogo-inventario"
---

# Tareas: Catálogo e Inventario Bibliográfico (`003-catalogo-inventario`)

**Entrada:** `specs/003-catalogo-inventario/spec.md`, `specs/003-catalogo-inventario/plan.md`  
**Requisitos cubiertos:** `RF-12`..`RF-14`, `RF-20`, `RF-24`..`RF-26`, `RF-47`..`RF-52` (`CU-12`..`CU-17`)

## Fase 1: Fundamentos de Dominio de Catálogo

- [X] T001 [P] Implementar entidades `Material`, `TipoMaterial` y `MovimientoInventario` en `src/Domain/Catalogo/Entity/` (incluyendo `Material::disponibles()`, `minimoTotalPermitido()` y `aArray($incluirAdmin)`)
- [X] T002 [P] Implementar enums `AccionEstadoMaterial` y `TipoMovimiento` en `src/Domain/Catalogo/Enum/`
- [X] T003 [P] Implementar políticas `ValidadorCodigoMaterial`, `GeneradorCodigoSugerido` y `PoliticaStockMaterial` en `src/Domain/Catalogo/Policy/`
- [X] T004 [P] Definir interfaces `MaterialRepositoryInterface`, `TipoMaterialRepositoryInterface`, `MovimientoInventarioRepositoryInterface` y puerto `CatalogoFotosProviderInterface`
- [X] T005 Verificar políticas de dominio en `tests/Unit/Domain/CatalogoPoliciesTest.php`

## Fase 2: Historia de Usuario 1 — Búsqueda y ficha diferenciada por rol (P1)

- [X] T006 [US1] Implementar `BuscarMateriales` y `VerMaterial` en `src/Application/Catalogo/` con filtrado de inactivos y privacidad del lector (`RN-21`, `RN-22`)
- [X] T007 [US1] Implementar `PdoMaterialRepository`, `PdoMovimientoInventarioRepository` y `JsonCatalogoFotosProvider` en `src/Infrastructure/`
- [X] T008 [US1] Exponer en `CatalogoController` (`catalogo`, `materialVer`), `templates/catalogo/{catalogo,material_ver}.php` y `GET /v1/materiales`, `GET /v1/materiales/{id}` en `ApiRouter`
- [X] T009 [US1] Verificar ocultamiento de `ubicacion` al lector en `PdoAndApiIntegrationTest::testApiExigeAutenticacionYControlaRbac`

## Fase 3: Historia de Usuario 2 — Registro, edición y codificación única (P1)

- [X] T010 [P] [US2] Implementar `SugerirCodigo` y `VerificarCodigo` en `src/Application/Catalogo/` respetando `configuracion.patron_codigo`
- [X] T011 [US2] Implementar `GuardarMaterial` en `src/Application/Catalogo/GuardarMaterial.php` validando `cantidad_total >= comprometidas` y auditando en `movimientos_inventario`
- [X] T012 [US2] Conectar `CatalogoController::materialForm`, `ApiInternaController::codigo`, `templates/catalogo/material_form.php` y endpoints `POST /v1/materiales`, `PUT /v1/materiales/{id}`, `GET /v1/materiales/codigo/{sugerir,verificar}`
- [X] T013 [US2] Verificar creación/edición en `CatalogoUseCasesTest` y en MariaDB vía `PdoAndApiIntegrationTest`

## Fase 4: Historia de Usuario 3 — Gestión de estados y cantidades de ejemplares (P1)

- [X] T014 [US3] Implementar `CambiarEstadoMaterial` en `src/Application/Catalogo/CambiarEstadoMaterial.php` para las 7 acciones (`deterioro`, `reparado`, `baja`, `perdida`, `reposicion`, `inactivar`, `activar`) bajo `FOR UPDATE`
- [X] T015 [US3] Conectar `CatalogoController::materialEstado`, `templates/catalogo/material_estado.php` y `POST /v1/materiales/{id}/estado` en `ApiRouter`
- [X] T016 [US3] Verificar transiciones y rechazos en `CatalogoUseCasesTest::testGuardarVerBuscarYCambiarEstadoMaterial`

## Fase 5: Historia de Usuario 4 — Importación masiva del catálogo desde Excel/CSV (P2)

- [X] T017 [US4] Implementar `GenerarPlantillaImportacion`, `PrevisualizarCatalogo` y `AplicarCatalogo` en `src/Application/Catalogo/` (≤ 5 MB, ≤ 5,000 filas, detección de duplicados y confirmación por token)
- [X] T018 [US4] Conectar `CatalogoController` (`importar`, `plantilla`) y `templates/catalogo/importar.php` con permiso exclusivo `catalogo.importar` (`bibliotecaria`)
- [X] T019 [US4] Verificar flujo de importación y generación de plantillas en `CatalogoUseCasesTest::testBuscarImportarCatalogoYPlantillas`

## Fase 6: Pulido y Seguimiento (Sprint 3)

- [X] T020 Cablear todo el módulo en `bootstrap/container.php` y validar 0 SQL en `templates/catalogo/*` vía `CleanArchitectureDependencyTest`
- [ ] T021 [Sprint 3] Ejecutar carga `k6` autenticada incluyendo `GET /v1/materiales` sobre Apache/PHP-FPM en cPanel para confirmar `endpoint:catalogo p(95) < 800 ms`

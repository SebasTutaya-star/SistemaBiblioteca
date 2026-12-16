# Plan de Implementación: Catálogo e Inventario Bibliográfico

**Rama:** `refactor/clean-architecture-speckit` (`003-catalogo-inventario`) | **Fecha:** 2026-12-27 | **Especificación:** [spec.md](./spec.md)

## Resumen

Implementar el módulo `Catalogo` (`CU-12`..`CU-17`; `RF-12`..`RF-14`, `RF-20`, `RF-24`..`RF-26`, `RF-47`..`RF-52`) con cálculo dinámico de disponibilidad (`total - deteriorados - perdidos - prestados`), privacidad por rol (ocultamiento de ubicación y contadores internos a lectores), sugerencia/verificación de códigos únicos con regex configurable, gestión transaccional de los 7 estados de ejemplares con bloqueo `FOR UPDATE`, galería local WebP y carga masiva `.xlsx`/`.csv`.

## Contexto Técnico

- **Lenguaje / Versión:** PHP 8.1+ (`declare(strict_types=1);`).
- **Dependencias principales:** Cero librerías externas en producción; galería local WebP vía `JsonCatalogoFotosProvider`; lector/escritor nativo `SpreadsheetService`.
- **Almacenamiento:** Tablas `materiales`, `tipos_material`, `movimientos_inventario` y `prestamos` (solo lectura de activos).
- **Pruebas:** `CatalogoPoliciesTest` (3), `CatalogoUseCasesTest` (2), `PdoAndApiIntegrationTest` (creación, lectura con privacidad de lector y verificación de disponibilidad en MariaDB).
- **Plataforma objetivo:** cPanel compartido + local.
- **Tipo de proyecto:** Monolito modular Web SSR + API REST JSON v1.
- **Metas de rendimiento:** Búsqueda paginada (25 ítems/pág.) con `p95 < 800 ms`.
- **Restricciones:** 0 campos internos expuestos a `lector`; 100 % de mutaciones auditadas en `movimientos_inventario` en la misma transacción; `cantidad_total >= comprometidas`.
- **Alcance:** 9 casos de uso en `src/Application/Catalogo/`, `CatalogoController`, `ApiInternaController::codigo` y 6 endpoints REST (`/v1/materiales`, `/v1/materiales/{id}`, `/v1/materiales/{id}/estado`, `/v1/materiales/codigo/{sugerir,verificar}`).

## Verificación de la Constitución (*Constitution Check*)

| Principio | Estado | Evidencia |
|---|---|---|
| I. Clean Architecture | APROBADO | `Domain/Catalogo` (entidades, enums, políticas, interfaces) con 0 dependencias externas. |
| II. Entrega dual Web SSR + API REST | APROBADO | `CatalogoController`, `ApiInternaController` y `ApiRouter` reutilizan los 9 casos de uso. |
| III. SDD + Testing | APROBADO | Cobertura en `Material.php` 100 %, `GeneradorCodigoSugerido.php` 100 %, `BuscarMateriales`/`VerMaterial`/`SugerirCodigo`/`VerificarCodigo`/`AplicarCatalogo`/`GenerarPlantillaImportacion` 100 %. |
| IV. Seguridad y trazabilidad | APROBADO | `Material::aArray($gestion)` oculta campos internos al lector; `FOR UPDATE` + `movimientos_inventario`. |
| V. Portabilidad cPanel | APROBADO | Fotos WebP servidas localmente desde `public_html/assets/catalogo/`; XLSX/CSV nativos. |
| VI. Estándares | APROBADO | PSR-4, `strict_types=1`, español. |

## Estructura del Proyecto

### Documentación de la característica
```text
specs/003-catalogo-inventario/
├── spec.md
├── plan.md
└── tasks.md
```

### Código fuente (raíz del repositorio)
```text
src/
├── Domain/Catalogo/
│   ├── Entity/{Material,TipoMaterial,MovimientoInventario}.php
│   ├── Enum/{AccionEstadoMaterial,TipoMovimiento}.php
│   ├── Policy/{GeneradorCodigoSugerido,PoliticaStockMaterial,ValidadorCodigoMaterial}.php
│   └── Repository/{MaterialRepositoryInterface,TipoMaterialRepositoryInterface,MovimientoInventarioRepositoryInterface}.php
├── Application/Catalogo/
│   ├── BuscarMateriales.php
│   ├── VerMaterial.php
│   ├── GuardarMaterial.php
│   ├── SugerirCodigo.php
│   ├── VerificarCodigo.php
│   ├── CambiarEstadoMaterial.php
│   ├── PrevisualizarCatalogo.php
│   ├── AplicarCatalogo.php
│   └── GenerarPlantillaImportacion.php
├── Infrastructure/
│   ├── Persistence/{PdoMaterialRepository,PdoTipoMaterialRepository,PdoMovimientoInventarioRepository}.php
│   ├── Media/JsonCatalogoFotosProvider.php
│   └── Export/SpreadsheetService.php
└── Presentation/
    ├── Web/Controller/{CatalogoController,ApiInternaController}.php
    └── Api/ApiRouter.php

templates/catalogo/{catalogo,material_ver,material_form,material_estado,importar}.php
tests/Unit/Domain/CatalogoPoliciesTest.php
tests/Unit/Application/CatalogoUseCasesTest.php
```

**Decisión de estructura:** Separación estricta entre políticas de código/stock en `Domain\Catalogo\Policy`, casos de uso transaccionales en `Application\Catalogo` y persistencia/fotos en `Infrastructure`.

## Registro de Complejidad

No existen violaciones a la Constitución.

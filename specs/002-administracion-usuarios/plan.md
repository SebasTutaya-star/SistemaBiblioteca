# Plan de Implementación: Administración de Usuarios y Padrón Anual

**Rama:** `refactor/clean-architecture-speckit` (`002-administracion-usuarios`) | **Fecha:** 2026-12-27 | **Especificación:** [spec.md](./spec.md)

## Resumen

Desacoplar las operaciones exclusivas del Administrador (`CU-07`..`CU-11`; `RF-02`, `RF-03`, `RF-07`..`RF-09`, `RF-43`, `RF-44`, `RF-46`): alta/edición/listado de cuentas, activación/desactivación sin pérdida de historial, protección contra auto-desactivación o retiro de rol `admin`, restablecimiento de clave al DNI, importación masiva del padrón anual `.xlsx`/`.csv` en dos pasos (vista previa con token + aplicación transaccional) y consulta de matriz RBAC.

## Contexto Técnico

- **Lenguaje / Versión:** PHP 8.1+ (`declare(strict_types=1);`, PSR-4).
- **Dependencias principales:** Cero librerías externas en producción; `SpreadsheetService` nativo (`ZipArchive` con respaldo automático `.csv` UTF-8 con BOM).
- **Almacenamiento:** MySQL 5.7+ / MariaDB 10.3+ — tablas `usuarios` y `configuracion` (`periodo_actual`).
- **Pruebas:** `AdministracionUseCasesTest` (2 pruebas), `SharedValueObjectsAndPermissionsTest` (6 pruebas), `PdoAndApiIntegrationTest`.
- **Plataforma objetivo:** cPanel compartido + local.
- **Tipo de proyecto:** Monolito modular Web SSR + API REST JSON v1.
- **Metas de rendimiento:** Lote de 50 alumnos validado y aplicado en `< 5 s`; endpoints `p95 < 800 ms`.
- **Restricciones:** Permiso exclusivo `usuarios.gestionar` (`admin`); cero cuentas de personal alteradas por importación de padrón; preservación de `id` e historial al actualizar por DNI.
- **Alcance:** 7 casos de uso (`ListarUsuarios`, `GuardarUsuario`, `CambiarEstadoUsuario`, `RestablecerClaveUsuario`, `PrevisualizarPadron`, `AplicarPadron`, `ConsultarMatrizPermisos`), `UsuariosController` y endpoints REST `GET/POST /v1/usuarios`, `GET /v1/roles`.

## Verificación de la Constitución (*Constitution Check*)

| Principio | Estado | Evidencia |
|---|---|---|
| I. Clean Architecture | APROBADO | Casos de uso dependen solo de `UsuarioRepositoryInterface`, `ConfiguracionRepositoryInterface`, `SpreadsheetReaderInterface`, `PasswordHasherInterface`, `TransactionManagerInterface`. |
| II. Entrega dual Web SSR + API REST | APROBADO | `UsuariosController` y `ApiRouter` (`/v1/usuarios`, `/v1/roles`) invocan los mismos casos de uso. |
| III. SDD + Testing | APROBADO | Cobertura en `Application/Administracion`: `AplicarPadron` 100 %, `ListarUsuarios` 100 %, `ConsultarMatrizPermisos` 100 %, `RestablecerClaveUsuario` 90.91 %, `CambiarEstadoUsuario` 88.89 %, `PrevisualizarPadron` 84.51 %. |
| IV. Seguridad y trazabilidad | APROBADO | Verificación `usuarios.gestionar` en `WebRouter` y `ApiRouter`; lectura XML segura con `LIBXML_NONET`. |
| V. Portabilidad cPanel | APROBADO | Plantilla `.xlsx` / `.csv` generada nativamente sin PhpSpreadsheet. |
| VI. Estándares y alcance | APROBADO | `RF-42` (bitácora administrativa) documentado explícitamente fuera de esta rama (backlog). |

## Estructura del Proyecto

### Documentación de la característica
```text
specs/002-administracion-usuarios/
├── spec.md
├── plan.md
└── tasks.md
```

### Código fuente (raíz del repositorio)
```text
src/
├── Application/Administracion/
│   ├── ListarUsuarios.php
│   ├── GuardarUsuario.php
│   ├── CambiarEstadoUsuario.php
│   ├── RestablecerClaveUsuario.php
│   ├── PrevisualizarPadron.php
│   ├── AplicarPadron.php
│   └── ConsultarMatrizPermisos.php
├── Infrastructure/
│   ├── Persistence/{PdoUsuarioRepository,PdoConfiguracionRepository,PdoTransactionManager}.php
│   └── Export/SpreadsheetService.php
└── Presentation/
    ├── Web/Controller/UsuariosController.php
    └── Api/ApiRouter.php

templates/administracion/{usuarios,usuario_form,padron,roles}.php
tests/Unit/Application/AdministracionUseCasesTest.php
```

**Decisión de estructura:** Se reutilizan las entidades y repositorios de `Domain\Cuentas` y `Domain\Configuracion`, aislando los flujos administrativos en `Application\Administracion`.

## Registro de Complejidad

No existen violaciones a la Constitución.

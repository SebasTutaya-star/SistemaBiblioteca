# Plan de Implementación: Circulación Bibliográfica

**Rama:** `refactor/clean-architecture-speckit` (`004-circulacion`) | **Fecha:** 2026-12-27 | **Especificación:** [spec.md](./spec.md)

## Resumen

Implementar el núcleo transaccional de circulación (`CU-18`..`CU-22`; `RF-14`..`RF-16`, `RF-18`, `RF-21`..`RF-25`, `RF-27`..`RF-40`, `RF-54`, `RF-55`): registro de préstamos con validación automática de cupo/bloqueos, cálculo de fecha sugerida y doble confirmación ante advertencias (`único ejemplar` o `duplicado`); cierre por devolución (`bueno`, `deteriorado`) o pérdida; renovaciones justificadas con historial; reposición física en especie; y listado filtrado con búsqueda rápida. Toda mutación protege invariantes con transacciones InnoDB y bloqueo pesimista `SELECT ... FOR UPDATE`.

## Contexto Técnico

- **Lenguaje / Versión:** PHP 8.1+ (`declare(strict_types=1);`).
- **Dependencias principales:** Cero dependencias externas en producción; transacciones InnoDB vía `PdoTransactionManager`.
- **Almacenamiento:** Tablas `prestamos`, `renovaciones`, `materiales`, `movimientos_inventario`, `usuarios`, `tipos_material`, `configuracion`.
- **Pruebas:** `CirculacionPoliciesTest` (3), `CirculacionUseCasesTest` (2), `PdoAndApiIntegrationTest` (ciclo real préstamo → disponibilidad → devolución en MariaDB).
- **Plataforma objetivo:** cPanel compartido + local.
- **Tipo de proyecto:** Monolito modular Web SSR + API REST JSON v1.
- **Metas de rendimiento:** Préstamo y devolución `p95 < 800 ms`; 0 sobrepréstamos ni dobles cierres.
- **Restricciones:** Política de reposición exclusivamente en especie; `FOR UPDATE` en `materiales` (al prestar) y en `prestamos` (al devolver/renovar/reponer).
- **Alcance:** 6 casos de uso (`ListarPrestamos`, `RegistrarPrestamo`, `RegistrarDevolucion`, `RenovarPrestamo`, `RegistrarReposicion`, `BuscarParaCirculacion`), `CirculacionController`, `ApiInternaController::buscar` y 5 endpoints REST (`/v1/prestamos`, `/v1/prestamos/{id}/{devolucion,renovacion,reposicion}`).

## Verificación de la Constitución (*Constitution Check*)

| Principio | Estado | Evidencia |
|---|---|---|
| I. Clean Architecture | APROBADO | `Domain/Circulacion` y `Application/Circulacion` 100 % desacoplados de PDO y HTTP. |
| II. Entrega dual Web SSR + API REST | APROBADO | `CirculacionController` y `ApiRouter` comparten los 6 casos de uso (incluyendo respuesta `409` para confirmación explícita). |
| III. SDD + Testing | APROBADO | Cobertura en `Domain/Circulacion`: `CalculadoraVencimiento` 100 %, `PoliticaRenovacion` 100 %, `Prestamo` 93.94 %, `Renovacion` 100 %, `PoliticaPrestamo` 80 %; en `Application/Circulacion`: 80 %–100 %. |
| IV. Seguridad y trazabilidad | APROBADO | Bloqueo `FOR UPDATE`, auditoría de `registrado_por`, `recibido_por`, `autorizado_por`, `reposicion_por` y `movimientos_inventario`. |
| V. Portabilidad cPanel | APROBADO | Compatible sin cambios con el esquema `01_estructura.sql`. |
| VI. Estándares y alcance | APROBADO | `RF-58`..`RF-66` (textos anuales por asignatura) registrados explícitamente como backlog futuro. |

## Estructura del Proyecto

### Documentación de la característica
```text
specs/004-circulacion/
├── spec.md
├── plan.md
└── tasks.md
```

### Código fuente (raíz del repositorio)
```text
src/
├── Domain/Circulacion/
│   ├── Entity/{Prestamo,Renovacion}.php
│   ├── Enum/{EstadoPrestamo,CondicionDevolucion}.php
│   ├── Policy/{CalculadoraVencimiento,PoliticaPrestamo,PoliticaRenovacion}.php
│   ├── ValueObject/{SituacionLector,ResultadoValidacionPrestamo}.php
│   └── Repository/{PrestamoRepositoryInterface,RenovacionRepositoryInterface}.php
├── Application/Circulacion/
│   ├── ListarPrestamos.php
│   ├── RegistrarPrestamo.php
│   ├── RegistrarDevolucion.php
│   ├── RenovarPrestamo.php
│   ├── RegistrarReposicion.php
│   └── BuscarParaCirculacion.php
├── Infrastructure/Persistence/
│   ├── PdoPrestamoRepository.php
│   ├── PdoRenovacionRepository.php
│   └── PdoTransactionManager.php
└── Presentation/
    ├── Web/Controller/{CirculacionController,ApiInternaController}.php
    └── Api/ApiRouter.php

templates/circulacion/{prestamos,prestamo_nuevo,devolucion,renovacion,reposicion}.php
tests/Unit/Domain/CirculacionPoliciesTest.php
tests/Unit/Application/CirculacionUseCasesTest.php
tests/Integration/PdoAndApiIntegrationTest.php
```

**Decisión de estructura:** Políticas puras en `Domain\Circulacion\Policy` ejecutadas dentro del límite transaccional `TransactionManagerInterface` en `Application\Circulacion`.

## Registro de Complejidad

No existen violaciones a la Constitución.

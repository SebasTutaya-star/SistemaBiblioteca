---
description: "Lista de tareas de implementación para 004-circulacion"
---

# Tareas: Circulación Bibliográfica (`004-circulacion`)

**Entrada:** `specs/004-circulacion/spec.md`, `specs/004-circulacion/plan.md`  
**Requisitos cubiertos:** `RF-14`..`RF-16`, `RF-18`, `RF-21`..`RF-25`, `RF-27`..`RF-40`, `RF-54`, `RF-55` (`CU-18`..`CU-22`)

## Fase 1: Fundamentos de Dominio de Circulación

- [X] T001 [P] Implementar entidades `Prestamo` y `Renovacion` y enums `EstadoPrestamo` y `CondicionDevolucion` en `src/Domain/Circulacion/`
- [X] T002 [P] Implementar Value Objects `SituacionLector` y `ResultadoValidacionPrestamo` en `src/Domain/Circulacion/ValueObject/`
- [X] T003 [P] Implementar políticas `CalculadoraVencimiento`, `PoliticaPrestamo` y `PoliticaRenovacion` en `src/Domain/Circulacion/Policy/`
- [X] T004 [P] Definir interfaces `PrestamoRepositoryInterface` y `RenovacionRepositoryInterface` en `src/Domain/Circulacion/Repository/`
- [X] T005 Verificar todas las reglas `RN-28`..`RN-36` en `tests/Unit/Domain/CirculacionPoliciesTest.php`

## Fase 2: Historia de Usuario 1 — Registro de préstamo con validaciones y advertencias (P1)

- [X] T006 [US1] Implementar `RegistrarPrestamo` y `BuscarParaCirculacion` en `src/Application/Circulacion/` con bloqueo `bloquearParaActualizacion` (`FOR UPDATE`) y confirmación explícita de advertencias
- [X] T007 [US1] Implementar `PdoPrestamoRepository` y `PdoTransactionManager` en `src/Infrastructure/Persistence/`
- [X] T008 [US1] Conectar `CirculacionController::prestamoNuevo`, `ApiInternaController::buscar`, `templates/circulacion/prestamo_nuevo.php` y `POST /v1/prestamos` en `ApiRouter` (`201`, `409`, `422`)
- [X] T009 [US1] Verificar préstamo + reducción de disponibilidad en `CirculacionUseCasesTest` y `PdoAndApiIntegrationTest`

## Fase 3: Historia de Usuario 2 — Registro de devolución, deterioro o pérdida (P1)

- [X] T010 [US2] Implementar `RegistrarDevolucion` en `src/Application/Circulacion/RegistrarDevolucion.php` bloqueando estado `FOR UPDATE`, previniendo doble cierre (`ConflictException`) y actualizando `materiales` + `movimientos_inventario`
- [X] T011 [US2] Conectar `CirculacionController::devolucion`, `templates/circulacion/devolucion.php` y `POST /v1/prestamos/{id}/devolucion` en `ApiRouter`
- [X] T012 [US2] Verificar devolución `bueno`, `deteriorado` y `perdido` en `CirculacionUseCasesTest` y `PdoAndApiIntegrationTest`

## Fase 4: Historia de Usuario 3 — Renovación de préstamo con justificación (P2)

- [X] T013 [US3] Implementar `RenovarPrestamo` en `src/Application/Circulacion/RenovarPrestamo.php` y `PdoRenovacionRepository` en `src/Infrastructure/Persistence/PdoRenovacionRepository.php`
- [X] T014 [US3] Conectar `CirculacionController::renovacion`, `templates/circulacion/renovacion.php` y `POST /v1/prestamos/{id}/renovacion` en `ApiRouter` (permiso `prestamos.renovar`)
- [X] T015 [US3] Verificar renovación y validaciones de fecha/justificación en `CirculacionUseCasesTest`

## Fase 5: Historia de Usuario 4 — Reposición en especie y seguimiento operativo (P2)

- [X] T016 [P] [US4] Implementar `RegistrarReposicion` y `ListarPrestamos` en `src/Application/Circulacion/`
- [X] T017 [US4] Conectar `CirculacionController` (`prestamos`, `reposicion`), `templates/circulacion/{prestamos,reposicion}.php` y `GET /v1/prestamos`, `POST /v1/prestamos/{id}/reposicion` en `ApiRouter`
- [X] T018 [US4] Verificar reposición y liberación de bloqueo por pérdida en `CirculacionUseCasesTest`

## Fase 6: Pulido, Concurrencia y Backlog

- [X] T019 Cablear el módulo completo en `bootstrap/container.php` y validar independencia arquitectónica
- [ ] T020 [Sprint 3] Añadir prueba automatizada de concurrencia paralela multi-conexión (`CirculacionConcurrenciaTest.php`) sobre MariaDB para stress-testing de `FOR UPDATE`
- [ ] T021 [Backlog futuro — `RF-58`..`RF-66`] Planificar subsistema de textos escolares anuales por asignatura y actas históricas tras aprobación institucional del cambio de esquema

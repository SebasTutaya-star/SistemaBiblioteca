---
description: "Lista de tareas de implementación para 001-cuentas-acceso"
---

# Tareas: Cuentas y Acceso (`001-cuentas-acceso`)

**Entrada:** `specs/001-cuentas-acceso/spec.md`, `specs/001-cuentas-acceso/plan.md`  
**Requisitos cubiertos:** `RF-01`..`RF-06`, `RF-10`, `RF-43`, `RF-45` (`CU-01`..`CU-06`)

## Fase 1: Fundamentos de Dominio y Puertos

- [X] T001 [P] Implementar Value Objects `Dni` y `CorreoInstitucional` en `src/Domain/Shared/ValueObject/Dni.php` y `CorreoInstitucional.php`
- [X] T002 [P] Implementar enums `Rol` y `TipoLector` en `src/Domain/Cuentas/Enum/` y política RBAC en `src/Domain/Shared/Policy/PoliticaPermisos.php`
- [X] T003 [P] Implementar entidades `Usuario` y `TokenRecuperacion` en `src/Domain/Cuentas/Entity/`
- [X] T004 [P] Implementar políticas `PoliticaBloqueoAcceso` y `PoliticaContrasena` en `src/Domain/Cuentas/Policy/`
- [X] T005 [P] Definir interfaces `UsuarioRepositoryInterface`, `RecuperacionClaveRepositoryInterface` y puertos (`PasswordHasherInterface`, `TokenGeneratorInterface`, `MailerInterface`, `ClockInterface`)

## Fase 2: Historia de Usuario 1 — Inicio y cierre seguro de sesión por rol (P1)

- [X] T006 [US1] Implementar `IniciarSesion` y `CerrarSesion` en `src/Application/Cuentas/`
- [X] T007 [US1] Implementar `PdoUsuarioRepository`, `NativePasswordHasher`, `PhpSessionStore` y `CsrfGuard` en `src/Infrastructure/` y `src/Presentation/Http/`
- [X] T008 [US1] Conectar `AuthController` (`login`, `salir`), `templates/auth/login.php`, `WebRouter` y endpoints `POST /v1/auth/login`, `POST /v1/auth/logout`, `GET /v1/auth/me` en `ApiRouter`
- [X] T009 [US1] Verificar con `CuentasPoliciesTest`, `CuentasUseCasesTest` y `PdoAndApiIntegrationTest` (401/403 y sesión real)

## Fase 3: Historia de Usuario 2 — Cambio de contraseña y cambio inicial obligatorio (P1)

- [X] T010 [US2] Implementar `CambiarClave` en `src/Application/Cuentas/CambiarClave.php` validando `PoliticaContrasena` (≥ 8, letras+números, ≠ DNI y ≠ actual)
- [X] T011 [US2] Aplicar redirección forzada por `debe_cambiar_clave` en `WebRouter` e implementar `CuentaController::cambiarClave` y `templates/auth/cambiar_clave.php`
- [X] T012 [US2] Verificar cambio exitoso y rechazos en `tests/Unit/Application/CuentasUseCasesTest.php`

## Fase 4: Historia de Usuario 3 — Recuperación y restablecimiento de contraseña por correo (P2)

- [X] T013 [US3] Implementar `SolicitarRecuperacionClave` y `RestablecerClave` en `src/Application/Cuentas/` con tokens SHA-256 (1 h) y mensajes anti-enumeración
- [X] T014 [US3] Implementar `PdoRecuperacionClaveRepository`, `RandomTokenGenerator` y `PhpNativeMailer` en `src/Infrastructure/`
- [X] T015 [US3] Exponer flujos Web en `AuthController` (`recuperar`, `restablecer`) y plantillas `templates/auth/{recuperar,restablecer}.php`
- [X] T016 [US3] Verificar con dobles en memoria (`FakeMailer`, `FakeClock`, `FakeTokenGenerator`) en `CuentasUseCasesTest`

## Fase 5: Historia de Usuario 4 — Edición de perfil propio del personal (P3)

- [X] T017 [US4] Implementar `ActualizarPerfil` en `src/Application/Cuentas/ActualizarPerfil.php` (solo personal sin cambio obligatorio pendiente; deniega `lector`)
- [X] T018 [US4] Integrar edición de perfil en `CuentaController` y `templates/auth/cambiar_clave.php`
- [X] T019 [US4] Verificar personal permitido y lector rechazado en `CuentasUseCasesTest::testActualizarPerfilPersonalYLectorRechazado`

## Fase 6: Pulido y Seguimiento (Sprint 3 / Backlog)

- [X] T020 Cablear el módulo completo en `bootstrap/container.php` y validar independencia con `CleanArchitectureDependencyTest`
- [ ] T021 [Sprint 3] Re-generar `artifacts/coverage/summary.json` con PHPDBG tras incorporar el test de `ActualizarPerfil` y añadir prueba de integración PDO de recuperación de clave sobre MariaDB

# Plan de Implementación: Cuentas y Acceso

**Rama:** `refactor/clean-architecture-speckit` (`001-cuentas-acceso`) | **Fecha:** 2026-12-27 | **Especificación:** [spec.md](./spec.md)

## Resumen

Refactorizar y desacoplar el módulo `Cuentas` (`CU-01`..`CU-06`; `RF-01`..`RF-06`, `RF-10`, `RF-43`, `RF-45`) bajo Clean Architecture en 4 capas: autenticación en tiempo constante con bcrypt y bloqueo por fuerza bruta (5 fallos / 10 min), cierre de sesión seguro, cambio obligatorio de contraseña inicial, recuperación por token SHA-256 con vigencia de 1 hora y edición del perfil propio del personal. Los mismos 6 casos de uso se exponen en Web SSR (`AuthController`, `CuentaController`) y API REST v1 (`ApiRouter`).

## Contexto Técnico

- **Lenguaje / Versión:** PHP 8.1+ (`declare(strict_types=1);`, PSR-1/PSR-4/PSR-12).
- **Dependencias principales:** Cero dependencias de terceros en producción (`bootstrap/autoload.php`); `ext-pdo`, `ext-pdo_mysql`, `ext-mbstring`, `ext-openssl`.
- **Almacenamiento:** MySQL 5.7+ / MariaDB 10.3+ — tablas `usuarios` y `recuperacion_clave` ([01_estructura.sql](../../base_de_datos/sql/01_estructura.sql)).
- **Pruebas:** PHPUnit 11 (`tests/Architecture`, `tests/Unit`, `tests/Integration`) + cobertura PHPDBG 8.5 + k6 v2.0.0.
- **Plataforma objetivo:** Hosting compartido cPanel (PHP 8.x + MySQL/MariaDB) y desarrollo local.
- **Tipo de proyecto:** Monolito modular Web SSR + API REST JSON v1.
- **Metas de rendimiento:** `p95 < 800 ms`, tasa de error `< 1 %`.
- **Restricciones:** Sin contraseñas ni tokens en texto plano; mensajes genéricos anti-enumeración; CSRF obligatorio en mutaciones Web; cookie `BIBSJ` (`HttpOnly`, `SameSite=Lax`, `Secure` en HTTPS).
- **Alcance:** 6 casos de uso (`IniciarSesion`, `CerrarSesion`, `CambiarClave`, `ActualizarPerfil`, `SolicitarRecuperacionClave`, `RestablecerClave`), 2 controladores Web y 3 endpoints REST (`/v1/auth/login`, `/v1/auth/logout`, `/v1/auth/me`).

## Verificación de la Constitución (*Constitution Check*)

| Principio | Estado | Evidencia |
|---|---|---|
| I. Clean Architecture y 0 dependencias en `Domain` | APROBADO | `src/Domain/Cuentas/` sin `PDO` ni superglobales; validado por `CleanArchitectureDependencyTest`. |
| II. Entrega dual Web SSR + API REST v1 | APROBADO | `AuthController` y `ApiRouter` reutilizan `IniciarSesion` y `CerrarSesion`. |
| III. SDD + Testing ($\ge 80\,\%$ en núcleo) | APROBADO | `CuentasPoliciesTest` (2), `CuentasUseCasesTest` (4) y `PdoAndApiIntegrationTest` en verde. |
| IV. Seguridad y trazabilidad por diseño | APROBADO | Bcrypt, bloqueo 5/10 min, `SHA-256` en recuperación, CSRF `hash_equals` y RBAC en servidor. |
| V. Portabilidad cPanel sin `vendor/` | APROBADO | `NativePasswordHasher`, `RandomTokenGenerator`, `PhpNativeMailer` sin librerías externas. |
| VI. Estándares PHP 8 y español | APROBADO | `strict_types=1`, PSR-4 bajo `Biblioteca\`. |

## Estructura del Proyecto

### Documentación de la característica
```text
specs/001-cuentas-acceso/
├── spec.md              # Especificación funcional (Sprint 1)
├── plan.md              # Este plan de implementación (Sprint 2)
└── tasks.md             # Lista de tareas verificadas (Sprint 2)
```

### Código fuente (raíz del repositorio)
```text
src/
├── Domain/
│   ├── Shared/ValueObject/{Dni,CorreoInstitucional}.php
│   ├── Shared/Policy/PoliticaPermisos.php
│   └── Cuentas/
│       ├── Entity/{Usuario,TokenRecuperacion}.php
│       ├── Enum/{Rol,TipoLector}.php
│       ├── Policy/{PoliticaBloqueoAcceso,PoliticaContrasena}.php
│       └── Repository/{UsuarioRepositoryInterface,RecuperacionClaveRepositoryInterface}.php
├── Application/
│   ├── Shared/Port/{PasswordHasherInterface,TokenGeneratorInterface,MailerInterface,ClockInterface}.php
│   └── Cuentas/{IniciarSesion,CerrarSesion,CambiarClave,ActualizarPerfil,SolicitarRecuperacionClave,RestablecerClave}.php
├── Infrastructure/
│   ├── Persistence/{PdoUsuarioRepository,PdoRecuperacionClaveRepository}.php
│   ├── Security/{NativePasswordHasher,RandomTokenGenerator}.php
│   ├── Mail/PhpNativeMailer.php
│   └── Clock/SystemClock.php
└── Presentation/
    ├── Http/{PhpSessionStore,CsrfGuard,Request,Response}.php
    ├── Web/Controller/{AuthController,CuentaController}.php
    └── Api/ApiRouter.php

templates/auth/{login,recuperar,restablecer,cambiar_clave,denegado}.php
tests/Unit/Domain/CuentasPoliciesTest.php
tests/Unit/Application/CuentasUseCasesTest.php
tests/Integration/PdoAndApiIntegrationTest.php
```

**Decisión de estructura:** Monolito modular en 4 capas con `bootstrap/container.php` como única Raíz de Composición, separando `src/` y `templates/` fuera de `public_html/`.

## Registro de Complejidad

No existen violaciones a la Constitución que requieran justificación excepcional.

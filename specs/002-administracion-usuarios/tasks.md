---
description: "Lista de tareas de implementación para 002-administracion-usuarios"
---

# Tareas: Administración de Usuarios y Padrón Anual (`002-administracion-usuarios`)

**Entrada:** `specs/002-administracion-usuarios/spec.md`, `specs/002-administracion-usuarios/plan.md`  
**Requisitos cubiertos:** `RF-02`, `RF-03`, `RF-07`..`RF-09`, `RF-43`, `RF-44`, `RF-46` (`CU-07`..`CU-11`)

## Fase 1: Historia de Usuario 1 — Gestión individual de cuentas y roles (P1)

- [X] T001 [P] [US1] Implementar `ListarUsuarios` en `src/Application/Administracion/ListarUsuarios.php` con filtros por texto, rol y estado
- [X] T002 [US1] Implementar `GuardarUsuario` en `src/Application/Administracion/GuardarUsuario.php` validando DNI único, correo único, coherencia rol/subtipo y clave inicial = DNI (`debe_cambiar_clave = 1`)
- [X] T003 [P] [US1] Implementar `CambiarEstadoUsuario` en `src/Application/Administracion/CambiarEstadoUsuario.php` bloqueando la auto-desactivación del administrador (`RN-12`)
- [X] T004 [P] [US1] Implementar `RestablecerClaveUsuario` en `src/Application/Administracion/RestablecerClaveUsuario.php` reiniciando clave a DNI, `debe_cambiar_clave = 1` y limpiando bloqueos (`RN-13`)
- [X] T005 [US1] Conectar `UsuariosController` (`usuarios`, `usuarioForm`), plantillas `templates/administracion/{usuarios,usuario_form}.php` y endpoints `GET/POST /v1/usuarios` en `ApiRouter`
- [X] T006 [US1] Verificar flujos de alta, edición, cambio de estado y reset en `tests/Unit/Application/AdministracionUseCasesTest.php`

## Fase 2: Historia de Usuario 2 — Importación masiva del padrón anual con vista previa (P1)

- [X] T007 [US2] Implementar `SpreadsheetService` (`SpreadsheetReaderInterface` + `SpreadsheetWriterInterface`) en `src/Infrastructure/Export/SpreadsheetService.php` con soporte `.xlsx` y fallback `.csv`
- [X] T008 [US2] Implementar `PrevisualizarPadron` en `src/Application/Administracion/PrevisualizarPadron.php` (corrección DNI de 7 dígitos, rechazo de DNIs de personal, validación de periodo y token)
- [X] T009 [US2] Implementar `AplicarPadron` en `src/Application/Administracion/AplicarPadron.php` dentro de `TransactionManagerInterface` preservando `id`/historial y actualizando `configuracion.periodo_actual`
- [X] T010 [US2] Integrar flujo de padrón y descarga de plantilla en `UsuariosController::padron`, `CatalogoController::plantilla` y `templates/administracion/padron.php`
- [X] T011 [US2] Verificar vista previa y aplicación transaccional en `AdministracionUseCasesTest::testPrevisualizarYAplicarPadronAnual`

## Fase 3: Historia de Usuario 3 — Consulta de matriz de roles y permisos (P2)

- [X] T012 [US3] Implementar `ConsultarMatrizPermisos` en `src/Application/Administracion/ConsultarMatrizPermisos.php` cruzando `PoliticaPermisos` con conteos activos por rol
- [X] T013 [US3] Exponer en `UsuariosController::roles`, `templates/administracion/roles.php` y `GET /v1/roles` en `ApiRouter`

## Fase 4: Seguridad, Integración y Backlog

- [X] T014 Verificar rechazo HTTP `403` a no-administradores en `WebRouter` y `PdoAndApiIntegrationTest`
- [ ] T015 [Backlog futuro — `RF-42`] Diseñar tabla e interfaz de bitácora general administrativa tras aprobación institucional de cambio de esquema
- [ ] T016 [Backlog futuro — `RF-08` parcial] Añadir campo `area_academica` para docentes y administración dinámica de permisos en BD (`RF-07`) cuando Dirección apruebe migración

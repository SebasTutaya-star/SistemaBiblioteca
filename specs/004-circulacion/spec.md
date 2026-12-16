# Especificación Funcional: Circulación Bibliográfica

**Rama de característica:** `004-circulacion`  
**Creada:** 2026-12-15  
**Estado:** Aprobada (Línea base Sprint 1)  
**Entrada:** Módulo `Circulacion` (`CU-18` a `CU-22`) — Requisitos oficiales `RF-14`, `RF-15`, `RF-16`, `RF-18`, `RF-21`, `RF-22`, `RF-23`, `RF-24`, `RF-25`, `RF-27` a `RF-40`, `RF-54`, `RF-55`.

## Escenarios de Usuario y Pruebas *(obligatorio)*

### Historia de Usuario 1 — Registro de préstamo con validaciones automáticas y advertencias (Prioridad: P1)

La Bibliotecaria y el Auxiliar localizan rápidamente a un lector y un material, revisan su situación bibliográfica y la fecha de devolución sugerida según el tipo de material, y registran el préstamo aplicando automáticamente las reglas de cupo, bloqueos, disponibilidad y confirmación adicional ante advertencias.

**Por qué esta prioridad:** Es la operación central de la biblioteca y donde ocurren los mayores riesgos de incumplimiento reglamentario o sobrepréstamo concurrente.

**Prueba independiente:** Puede probarse ejecutando `RegistrarPrestamo` en memoria (todas las reglas de dominio) y sobre MySQL/MariaDB con bloqueo `FOR UPDATE`.

**Escenarios de aceptación:**

1. **Dado** un estudiante activo sin vencidos ni perdidos, con menos préstamos que `max_prestamos_estudiante` (2), y un material activo con ≥ 2 disponibles, **Cuando** el personal registra el préstamo con fecha válida `>= hoy()`, **Entonces** se crea el préstamo `activo` con `fecha_prestamo = NOW()`, `registrado_por`, `fecha_vencimiento` y la disponibilidad baja en 1.
2. **Dado** un lector estudiante con 2 préstamos activos (cupo lleno), o con al menos 1 préstamo vencido (`bloquear_con_vencidos = 1`), o con al menos 1 libro perdido sin reponer (`bloquear_con_perdidos = 1`), **Cuando** se intenta registrar un nuevo préstamo, **Entonces** el sistema bloquea el registro detallando los errores.
3. **Dado** un material con exactamente `1` ejemplar disponible o un lector que ya posee un ejemplar activo del mismo material, **Cuando** el personal envía el préstamo sin confirmación adicional, **Entonces** el sistema no guarda el préstamo y solicita confirmación explícita vinculada a `material_id-lector_id`; al confirmar, guarda el préstamo (marcando `aviso_unico_ejemplar = 1` si era el último ejemplar).
4. **Dado** un material cuyo `tipo_material` tiene `hasta_fin_periodo = 1`, **Cuando** se selecciona el material para préstamo, **Entonces** el sistema sugiere `configuracion.fin_periodo_academico` (si es válida y `>= hoy()`); en otro caso sugiere `hoy() + max(1, dias_prestamo)` días.

---

### Historia de Usuario 2 — Registro de devolución, deterioro o pérdida (Prioridad: P1)

La Bibliotecaria y el Auxiliar localizan un préstamo activo y registran su cierre indicando si el ejemplar regresa en buen estado, deteriorado o si fue perdido por el lector, actualizando atómicamente el inventario y registrando al responsable y la fecha/hora.

**Por qué esta prioridad:** Cierra el ciclo de circulación y mantiene exactas las existencias disponibles, deterioradas y perdidas.

**Prueba independiente:** Puede probarse ejecutando `RegistrarDevolucion` para los 3 resultados (`bueno`, `deteriorado`, `perdido`) y verificando protección contra doble cierre.

**Escenarios de aceptación:**

1. **Dado** un préstamo en estado `activo`, **Cuando** se devuelve en condición `bueno`, **Entonces** pasa a `devuelto`, registra `fecha_devolucion = NOW()`, `recibido_por`, `condicion_devolucion = 'bueno'` y el ejemplar queda disponible de inmediato.
2. **Dado** un préstamo en estado `activo`, **Cuando** se devuelve en condición `deteriorado`, **Entonces** pasa a `devuelto` con `condicion_devolucion = 'deteriorado'`, incrementa `materiales.cantidad_deteriorada + 1` y registra un movimiento `'deterioro'` en `movimientos_inventario`.
3. **Dado** un préstamo en estado `activo`, **Cuando** se registra como `perdido`, **Entonces** pasa a estado `perdido`, registra `fecha_devolucion = NOW()` y `recibido_por`, incrementa `materiales.cantidad_perdida + 1` y registra movimiento `'perdida'`, quedando el lector pendiente de reposición.
4. **Dado** un préstamo que ya fue cerrado por otro usuario concurrentemente, **Cuando** se intenta registrar una segunda devolución, **Entonces** el bloqueo `FOR UPDATE` detecta que ya no está `activo`, revierte la transacción e informa el error.

---

### Historia de Usuario 3 — Renovación de préstamo con justificación (Prioridad: P2)

La Bibliotecaria y el Auxiliar amplían el plazo de un préstamo activo registrando la nueva fecha y la justificación presentada por el lector, conservando el historial de renovaciones previas.

**Por qué esta prioridad:** Permite gestionar extensiones legítimas de lectura sin perder control ni auditoría de responsables.

**Prueba independiente:** Puede probarse ejecutando `RenovarPrestamo` con fechas válidas/inválidas y justificaciones cortas/válidas.

**Escenarios de aceptación:**

1. **Dado** un préstamo `activo`, **Cuando** el personal ingresa una fecha `>= max(hoy(), fecha_vencimiento + 1 día)` y una justificación de al menos 5 caracteres, **Entonces** se inserta una fila en `renovaciones` con `fecha_anterior`, `fecha_nueva`, `justificacion` y `autorizado_por`, y se actualiza `prestamos.fecha_vencimiento` incrementando `prestamos.renovaciones`.
2. **Dado** una fecha igual o anterior al vencimiento actual, anterior a hoy, o una justificación con menos de 5 caracteres, **Cuando** se intenta renovar, **Entonces** el sistema rechaza la operación sin alterar el préstamo.

---

### Historia de Usuario 4 — Reposición en especie de material perdido y seguimiento operativo (Prioridad: P2)

La Bibliotecaria y el Auxiliar listan y filtran préstamos (`activos`, `vencidos`, `proximos`, `perdidos`) y registran la reposición física del mismo libro cuando un lector entrega el reemplazo de un ejemplar perdido.

**Por qué esta prioridad:** Regulariza la situación del lector (levantando el bloqueo por pérdida) y reincorpora el ejemplar al inventario disponible.

**Prueba independiente:** Puede probarse ejecutando `ListarPrestamos` y `RegistrarReposicion` sobre un préstamo en estado `perdido`.

**Escenarios de aceptación:**

1. **Dado** un préstamo en estado `perdido`, **Cuando** el personal confirma la reposición del mismo libro con observación opcional, **Entonces** bajo `FOR UPDATE` el préstamo pasa a `repuesto` con `fecha_reposicion = NOW()` y `reposicion_por`, se reduce `cantidad_perdida` (mínimo `0`) y se registra movimiento `'reposicion'`.
2. **Dado** el listado de circulación (`ListarPrestamos`), **Cuando** se filtra por `activos`, `vencidos`, `proximos` (usando `dias_alerta_proximo`) o `perdidos` y texto (DNI, nombre, código, título), **Entonces** devuelve la lista paginada (30 por página) con acciones contextuales de devolución, renovación o reposición.

---

### Casos Borde

- ¿Qué ocurre si dos operadores intentan prestar simultáneamente el último ejemplar disponible? El bloqueo `SELECT ... FOR UPDATE` en `materiales` serializa la transacción y el segundo operador recibe error de stock agotado (`RN-33`).
- ¿Qué ocurre si se intenta prestar a una cuenta con `rol != 'lector'` o a una cuenta inactiva? Se rechaza (`RN-28`).
- ¿Qué ocurre si un material es inactivado mientras tiene préstamos activos? No puede volver a prestarse, pero los préstamos activos existentes sí pueden devolverse o reponerse normalmente (`RN-26`).

## Requisitos *(obligatorio)*

### Requisitos Funcionales

- **FR-001** *(RF-14, RF-15, RF-16, RF-27..RF-34, RF-54)*: El sistema DEBE validar automáticamente lector, material, disponibilidad, cupo por tipo de lector, bloqueos configurables, vencimiento sugerido y doble confirmación ante único ejemplar o duplicado, registrando el préstamo atómicamente con `FOR UPDATE` y auditoría (`RN-28`..`RN-33`, `RN-41`).
- **FR-002** *(RF-21..RF-25, RF-36..RF-38)*: El sistema DEBE registrar devoluciones (`bueno`, `deteriorado`, `perdido`) bajo `FOR UPDATE` impidiendo dobles cierres, guardando responsable, fecha/hora y observaciones, y actualizando contadores e historial de inventario (`RN-34`, `RN-35`).
- **FR-003** *(RF-35, RF-55)*: El sistema DEBE autorizar renovaciones solo sobre préstamos activos con fecha estrictamente posterior al vencimiento vigente y no anterior a hoy, justificación ≥ 5 caracteres y registro auditable en `renovaciones` (`RN-36`).
- **FR-004** *(RF-38, RF-40)*: El sistema DEBE registrar la reposición física del mismo libro para préstamos en estado `perdido`, actualizando el préstamo a `repuesto`, reduciendo `cantidad_perdida` y auditando el movimiento `'reposicion'` (`RN-37`).
- **FR-005** *(RF-14, RF-18, RF-39)*: El sistema DEBE listar y filtrar préstamos activos, vencidos, próximos a vencer y perdidos con búsqueda rápida y paginación (`RN-39`).

### Entidades Clave

- **Prestamo (`prestamos`)**: `id`, `material_id`, `lector_id`, `fecha_prestamo`, `fecha_vencimiento`, `registrado_por`, `estado` (`activo|devuelto|perdido|repuesto`), `fecha_devolucion`, `recibido_por`, `condicion_devolucion`, `fecha_reposicion`, `reposicion_por`, `aviso_unico_ejemplar`, `renovaciones`, `observacion`.
- **Renovacion (`renovaciones`)**: `id`, `prestamo_id`, `fecha_anterior`, `fecha_nueva`, `justificacion`, `autorizado_por`, `fecha`.

## Criterios de Éxito *(obligatorio)*

### Resultados Medibles

- **SC-001**: 0 sobrepréstamos (`disponibles < 0`) y 0 dobles devoluciones o dobles reposiciones en pruebas de concurrencia (`CirculacionConcurrenciaTest.php`).
- **SC-002**: 100 % de las reglas `RN-28` a `RN-37` cubiertas por pruebas unitarias en `tests/Unit/Domain/` y `tests/Unit/Circulacion/`.
- **SC-003**: Registro de préstamo y devolución responden con `p95 < 800 ms` tanto en Web SSR como en API REST v1.

## Supuestos

- El Auxiliar opera con autonomía en préstamos, devoluciones, renovaciones y reposiciones conforme a `PERMISOS` vigente (diferencia documentada respecto a `RF-22`).
- Los textos escolares anuales por asignatura (`RF-58`..`RF-66`) no forman parte de esta especificación (backlog).
- La política de reposición es exclusivamente en especie (entrega del mismo libro; sin cobros monetarios).

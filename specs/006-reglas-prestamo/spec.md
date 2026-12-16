# Especificación Funcional: Reglas de Préstamo y Tipos de Material

**Rama de característica:** `006-reglas-prestamo`  
**Creada:** 2026-12-15  
**Estado:** Aprobada (Línea base Sprint 1)  
**Entrada:** Módulo `Configuracion` (`CU-28`) — Requisitos oficiales `RF-29`, `RF-30`, `RF-31`, `RF-32`, `RF-53`.

## Escenarios de Usuario y Pruebas *(obligatorio)*

### Historia de Usuario 1 — Configuración de reglas globales de circulación y codificación (Prioridad: P1)

La Bibliotecaria ajusta desde la interfaz (o API REST v1) los cupos máximos por tipo de lector, las políticas de bloqueo por vencidos o perdidos, los días de anticipación de alertas, la fecha de fin de periodo académico y la expresión regular opcional para validar códigos del catálogo.

**Por qué esta prioridad:** Permite adaptar las normas de la biblioteca cada año escolar sin modificar el código fuente.

**Prueba independiente:** Puede probarse ejecutando `ActualizarReglasPrestamo` con valores válidos y valores fuera de rango, verificando el efecto inmediato sobre `RegistrarPrestamo`, `ConsultarAlertas` y `VerificarCodigo`.

**Escenarios de aceptación:**

1. **Dado** la Bibliotecaria autenticada, **Cuando** actualiza `max_prestamos_estudiante = 3`, `max_prestamos_docente = 5`, `bloquear_con_vencidos = 1`, `bloquear_con_perdidos = 1`, `dias_alerta_proximo = 3`, `fin_periodo_academico = 2026-12-18` y `patron_codigo = ^[A-Z]{3}-[A-Z]{3}-\d{4}$`, **Entonces** todos los parámetros se validan y persisten en `configuracion`, aplicándose de inmediato en operaciones subsecuentes.
2. **Dado** un valor numérico negativo o `> 365`, una fecha inválida (`2026-02-30`) o una expresión regular sintácticamente rota (`[A-Z`), **Cuando** intenta guardar, **Entonces** el sistema rechaza la actualización indicando el parámetro inválido sin modificar ningún valor.

---

### Historia de Usuario 2 — Administración de tipos de material y sus plazos (Prioridad: P1)

La Bibliotecaria agrega nuevos tipos de material o actualiza los existentes (nombre, días de préstamo, indicador "hasta fin del periodo" y estado activo/inactivo) viendo cuántos materiales usan cada tipo.

**Por qué esta prioridad:** Define los plazos sugeridos automáticamente al registrar préstamos según la naturaleza de cada material (lectura corta, obra literaria, texto escolar, referencia).

**Prueba independiente:** Puede probarse ejecutando `GuardarTipoMaterial` para creación, edición, rechazo por nombre duplicado y rechazo de plazo `0` cuando `hasta_fin_periodo = 0`.

**Escenarios de aceptación:**

1. **Dado** un nombre único `"Revista científica"`, `dias_prestamo = 3` y `hasta_fin_periodo = 0`, **Cuando** la Bibliotecaria agrega el tipo, **Entonces** queda disponible en los selectores de catálogo y sugiere `+3 días` en nuevos préstamos.
2. **Dado** un tipo con `hasta_fin_periodo = 0` y `dias_prestamo = 0`, o un nombre ya existente en otro registro, **Cuando** se intenta guardar, **Entonces** el sistema rechaza la operación con mensaje explicativo (`RN-38`).
3. **Dado** un tipo existente asociado a materiales, **Cuando** la Bibliotecaria lo marca `inactivo`, **Entonces** deja de ofrecerse en nuevos registros de materiales sin romper la integridad referencial de los materiales existentes.

---

### Casos Borde

- ¿Qué ocurre si `max_prestamos_docente` o `max_prestamos_estudiante` se configura en `0`? El valor `0` significa **sin límite fijo** de préstamos simultáneos (`RN-30`).
- ¿Qué ocurre si `patron_codigo` se guarda vacío (`""`)? Se permite formato libre conforme a caracteres seguros (`RN-19`).
- ¿Qué ocurre si un Auxiliar, Administrador o Lector intenta acceder a `CU-28`? El sistema deniega el acceso con HTTP `403` (`prestamos.reglas` es exclusivo de `bibliotecaria`).

## Requisitos *(obligatorio)*

### Requisitos Funcionales

- **FR-001** *(RF-29, RF-30, RF-31, RF-53)*: El sistema DEBE permitir exclusivamente a la Bibliotecaria actualizar `max_prestamos_estudiante`, `max_prestamos_docente`, `bloquear_con_vencidos`, `bloquear_con_perdidos`, `dias_alerta_proximo`, `fin_periodo_academico` y `patron_codigo`, validando rangos `0..365`, formato fecha y validez PCRE (`RN-38`).
- **FR-002** *(RF-32, RF-53)*: El sistema DEBE permitir exclusivamente a la Bibliotecaria listar (con conteo de uso), crear y editar tipos de material validando nombre único, `dias_prestamo` en `0..365` (y `>= 1` si `hasta_fin_periodo = 0`) y estado `activo` (`RN-38`).

### Entidades Clave

- **ParametroConfiguracion (`configuracion`)**: `clave` (PK), `valor`, `descripcion`.
- **TipoMaterial (`tipos_material`)**: `id`, `nombre` (único), `dias_prestamo`, `hasta_fin_periodo`, `activo`.

## Criterios de Éxito *(obligatorio)*

### Resultados Medibles

- **SC-001**: 100 % de las validaciones de `RN-38` (rangos, fecha, regex PCRE, unicidad de tipo y coherencia de `hasta_fin_periodo`) cubiertas por pruebas unitarias.
- **SC-002**: Todo cambio en `configuracion` o `tipos_material` surte efecto inmediato en la siguiente invocación de `RegistrarPrestamo`, `VerificarCodigo` y `ConsultarAlertas`.
- **SC-003**: 100 % de peticiones de roles distintos de `bibliotecaria` reciben HTTP `403`.

## Supuestos

- El parámetro `configuracion.periodo_actual` se actualiza desde la importación del padrón anual (`specs/002`), no desde la pantalla de reglas.
- Los valores iniciales en BD corresponden a [01_estructura.sql](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/base_de_datos/sql/01_estructura.sql#L176-L190).

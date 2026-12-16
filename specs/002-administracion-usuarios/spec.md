# Especificación Funcional: Administración de Usuarios y Padrón Anual

**Rama de característica:** `002-administracion-usuarios`  
**Creada:** 2026-12-15  
**Estado:** Aprobada (Línea base Sprint 1)  
**Entrada:** Módulo `Administracion` (`CU-07` a `CU-11`) — Requisitos oficiales `RF-02`, `RF-03`, `RF-07`, `RF-08`, `RF-09`, `RF-43`, `RF-44`, `RF-46`.

## Escenarios de Usuario y Pruebas *(obligatorio)*

### Historia de Usuario 1 — Gestión individual de cuentas y roles (Prioridad: P1)

El Administrador necesita crear cuentas nuevas (incluyendo traslados o incorporaciones durante el año escolar), editar datos o roles, activar/desactivar cuentas y restablecer contraseñas al DNI sin perder el historial bibliográfico de los usuarios.

**Por qué esta prioridad:** Garantiza el mantenimiento continuo de altas, bajas y accesos del personal y los lectores durante todo el año académico.

**Prueba independiente:** Puede probarse ejecutando `GuardarUsuario`, `CambiarEstadoUsuario` y `RestablecerClaveUsuario` contra un repositorio en memoria y luego con PDO/MySQL.

**Escenarios de aceptación:**

1. **Dado** un Administrador autenticado, **Cuando** registra un nuevo estudiante con DNI único (8–12 dígitos), correo institucional único, nombres, apellidos, grado y sección, **Entonces** se crea la cuenta con `rol = 'lector'`, `tipo_lector = 'estudiante'`, `periodo = periodo_actual`, clave inicial igual al hash del DNI y `debe_cambiar_clave = 1`.
2. **Dado** una cuenta existente, **Cuando** el Administrador cambia su rol a `bibliotecaria` o `auxiliar`, **Entonces** el sistema anula automáticamente `tipo_lector`, `grado` y `seccion`. Si la cuenta es `lector` y `tipo_lector = 'docente'`, limpia `grado` y `seccion`.
3. **Dado** el Administrador intentando desactivar su propia cuenta o cambiar su propio rol a uno distinto de `admin`, **Cuando** envía la solicitud, **Entonces** el sistema rechaza la operación (`RN-12`).
4. **Dado** una cuenta bloqueada o con clave olvidada, **Cuando** el Administrador ejecuta *Restablecer clave a DNI*, **Entonces** la contraseña vuelve a ser el DNI (hasheado), `debe_cambiar_clave = 1`, `intentos_fallidos = 0` y `bloqueado_hasta = NULL`.

---

### Historia de Usuario 2 — Importación masiva del padrón anual con vista previa (Prioridad: P1)

Al inicio de cada periodo académico, el Administrador carga el padrón de estudiantes y docentes desde Excel (`.xlsx`) o CSV, revisa los resultados en una vista previa y confirma la aplicación del lote, con opción de desactivar a los lectores ausentes conservando su historial.

**Por qué esta prioridad:** Permite incorporar y promover anualmente a los ~910 alumnos y docentes de la I.E.P. San Juan en minutos sin duplicar cuentas ni romper préstamos históricos.

**Prueba independiente:** Puede probarse ejecutando `PrevisualizarPadron` y `AplicarPadron` con hojas `.xlsx`/`.csv` de prueba (incluyendo DNIs con cero inicial, duplicados y un DNI de personal).

**Escenarios de aceptación:**

1. **Dado** un archivo `.xlsx` o `.csv` (≤ 5 MB) con encabezados `dni, nombres, apellidos, correo, tipo, grado, seccion` y periodo `2026`, **Cuando** el Administrador valida el archivo, **Entonces** el sistema corrige DNIs numéricos de 7 dígitos anteponiendo `0`, valida unicidad de DNI y correo, rechaza DNIs pertenecientes a personal (`rol != 'lector'`) y muestra el conteo de cuentas nuevas, a actualizar, con errores y a desactivar junto con un token de confirmación.
2. **Dado** una vista previa válida confirmada con su token, **Cuando** se ejecuta `AplicarPadron`, **Entonces** en una transacción atómica actualiza los lectores existentes por DNI (conservando `id` e historial y activándolos), crea los nuevos con clave inicial = DNI, desactiva los lectores ausentes si se solicitó y actualiza `configuracion.periodo_actual`.
3. **Dado** una carga fraccionada en múltiples lotes (ej. lotes de 50 alumnos en cPanel), **Cuando** se deja desmarcada la casilla de desactivar ausentes, **Entonces** cada lote suma nuevas cuentas y actualizaciones sin desactivar los lotes anteriores.

---

### Historia de Usuario 3 — Consulta de matriz de roles y permisos (Prioridad: P2)

El Administrador consulta la matriz oficial de permisos por rol junto con la cantidad de cuentas activas por cada perfil para auditar qué funciones corresponden a cada rol.

**Por qué esta prioridad:** Brinda transparencia institucional sobre el modelo de control de acceso vigente.

**Prueba independiente:** Puede probarse ejecutando `ConsultarMatrizPermisos` verificando el cruce de los 4 roles con los 11 permisos oficiales y sus conteos activos.

**Escenarios de aceptación:**

1. **Dado** un Administrador autenticado, **Cuando** consulta la matriz de roles y permisos, **Entonces** recibe las funcionalidades, los requisitos asociados, los roles autorizados y el conteo actual de usuarios activos por rol.

---

### Casos Borde

- ¿Qué ocurre si el archivo de padrón supera 5 MB, no es `.xlsx`/`.csv` o faltan columnas obligatorias? Se rechaza antes de procesar filas indicando el motivo y ofreciendo descargar la plantilla (`plantilla_padron.xlsx` o `.csv` si falta `ZipArchive`).
- ¿Qué ocurre si un correo en el padrón pertenece en BD a otro usuario con distinto DNI? La fila se reporta como error y no se aplica.
- ¿Qué ocurre si el token de vista previa expiró o no coincide? `AplicarPadron` rechaza la confirmación y solicita revalidar el archivo.
- ¿Qué ocurre si el periodo no cumple `/^\d{4}(-[I]{1,2})?$/`? La validación falla inmediatamente.

## Requisitos *(obligatorio)*

### Requisitos Funcionales

- **FR-001** *(RF-07, RF-09, RF-43)*: El sistema DEBE permitir al Administrador listar, buscar (por DNI, nombre, correo, rol, estado), crear y editar cuentas validando DNI único (8–12 dígitos), correo único válido, nombres/apellidos obligatorios y coherencia rol/subtipo (`RN-14`, `RN-15`).
- **FR-002** *(RF-03, RF-07)*: El sistema DEBE permitir activar o desactivar cuentas conservando su historial y prohibir que el Administrador se desactive o se retire el rol `admin` a sí mismo (`RN-12`).
- **FR-003** *(RF-44)*: El sistema DEBE permitir al Administrador restablecer la clave de cualquier cuenta a su DNI, limpiando bloqueo e intentos fallidos y activando `debe_cambiar_clave = 1` (`RN-13`).
- **FR-004** *(RF-08, RF-46)*: El sistema DEBE ofrecer plantilla descargable (`.xlsx`/`.csv`), previsualización validada con token y aplicación transaccional del padrón anual con opción de desactivar lectores ausentes sin eliminar historiales (`RN-16`, `RN-17`, `RN-18`).
- **FR-005** *(RF-02, RF-07)*: El sistema DEBE mostrar al Administrador la matriz de roles y permisos vigente con conteos de cuentas activas (`RN-11`).

### Entidades Clave

- **Usuario (`usuarios`)**: cuenta institucional con identidad, rol, subtipo de lector, datos escolares (`grado`, `seccion`, `periodo`) y estado (`activo`, bloqueo, `debe_cambiar_clave`).
- **LotePadron (DTO/sesión)**: resultado validado de `PrevisualizarPadron` protegido por token para su confirmación en `AplicarPadron`.
- **MatrizPermisos**: definición de `ROLES` y `PERMISOS` en dominio.

## Criterios de Éxito *(obligatorio)*

### Resultados Medibles

- **SC-001**: 100 % de las operaciones de cuentas y padrón preservan el `id` y el historial de préstamos de lectores existentes al actualizar por DNI.
- **SC-002**: 0 cuentas de personal (`admin`, `bibliotecaria`, `auxiliar`) modificadas o desactivadas por una importación de padrón.
- **SC-003**: Un lote de 50 alumnos en `.xlsx` o `.csv` se valida y aplica sin errores en `< 5 s` en entorno PHP 8 estándar.
- **SC-004**: 100 % de intentos de acceso a estas operaciones por roles distintos de `admin` retornan HTTP `403`.

## Supuestos

- En esta versión la matriz de permisos permanece definida en código (solo consulta en interfaz, cobertura parcial de `RF-07`) y `usuarios` no incluye columna `area_academica` para docentes (cobertura parcial de `RF-08`).
- La bitácora general administrativa (`RF-42`) queda fuera del alcance de esta especificación (backlog).

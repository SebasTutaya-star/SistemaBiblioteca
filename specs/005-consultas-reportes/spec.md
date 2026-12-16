# Especificación Funcional: Consultas, Alertas, Panel y Reportes

**Rama de característica:** `005-consultas-reportes`  
**Creada:** 2026-12-15  
**Estado:** Aprobada (Línea base Sprint 1)  
**Entrada:** Módulo `Consultas` (`CU-23` a `CU-27`) — Requisitos oficiales `RF-02`, `RF-10`, `RF-11`, `RF-17`, `RF-18`, `RF-19`, `RF-20`, `RF-39`, `RF-41`, `RF-56`, `RF-57`.

## Escenarios de Usuario y Pruebas *(obligatorio)*

### Historia de Usuario 1 — Portal del lector: Mis préstamos e historial propio (Prioridad: P1)

Cada estudiante o docente autenticado consulta exclusivamente sus propios préstamos en curso, su cupo utilizado/disponible, sus fechas límite, su carnet bibliotecario y su historial de devoluciones y reposiciones.

**Por qué esta prioridad:** Garantiza la privacidad de los lectores menores de edad y fomenta la puntualidad en devoluciones.

**Prueba independiente:** Puede probarse ejecutando `ConsultarMisPrestamos` para dos lectores distintos verificando aislamiento estricto por `lector_id`.

**Escenarios de aceptación:**

1. **Dado** un Lector estudiante con 1 préstamo activo y 3 devueltos, **Cuando** consulta `ConsultarMisPrestamos`, **Entonces** recibe únicamente sus registros (activos/perdidos y devueltos/repuestos paginados de 20 en 20), su cupo utilizado (`1 de 2`), fechas límite y estado (vigente/próximo/vencido/perdido).
2. **Dado** un Lector intentando manipular parámetros de consulta para ver préstamos de otro usuario, **Cuando** realiza la petición, **Entonces** el sistema ignora cualquier ID externo y filtra siempre por el ID del usuario autenticado (`RN-11`).

---

### Historia de Usuario 2 — Panel de control diferenciado por rol (Prioridad: P1)

Cada usuario autenticado accede al panel correspondiente a su perfil: el Lector ve su cupo, normativa y lecturas activas; Bibliotecaria y Auxiliar ven indicadores de inventario, evolución mensual, distribución por áreas, préstamos en seguimiento y escasez de ejemplares; el Administrador ve el conteo de cuentas activas por rol.

**Por qué esta prioridad:** Ofrece visibilidad inmediata del estado operativo de la biblioteca desde el inicio de sesión sin realizar escrituras.

**Prueba independiente:** Puede probarse ejecutando `ObtenerPanel` para los 4 roles (`admin`, `bibliotecaria`, `auxiliar`, `lector`) comprobando que cada uno recibe únicamente su vista autorizada.

**Escenarios de aceptación:**

1. **Dado** Bibliotecaria o Auxiliar accediendo al panel, **Cuando** se ejecuta `ObtenerPanel`, **Entonces** devuelve conteos de títulos activos, existencias, disponibles y prestados; flujo mensual del año actual (préstamos y devoluciones por mes); top 5 áreas; hasta 6 préstamos activos próximos a vencer; y hasta 4 materiales con escasez (`disponibles <= 1`).
2. **Dado** un Administrador accediendo al panel, **Cuando** se ejecuta `ObtenerPanel`, **Entonces** recibe únicamente el conteo de cuentas activas por rol y los accesos administrativos.

---

### Historia de Usuario 3 — Alertas de circulación e historial general (Prioridad: P1)

La Bibliotecaria y el Auxiliar consultan alertas en tiempo real (préstamos vencidos, próximos a vencer según `dias_alerta_proximo` y lectores con pendientes) y el historial general de circulación filtrable por texto, estado y rango de fechas.

**Por qué esta prioridad:** Permite prevenir retrasos, hacer seguimiento a deudores y auditar quién registró y recibió cada libro.

**Prueba independiente:** Puede probarse ejecutando `ConsultarAlertas` y `ConsultarHistorial` con un `Clock` controlado sobre datos de prueba con préstamos vencidos, próximos, vigentes, devueltos y perdidos.

**Escenarios de aceptación:**

1. **Dado** `dias_alerta_proximo = 2`, **Cuando** el personal consulta `ConsultarAlertas`, **Entonces** clasifica préstamos activos con `fecha_vencimiento < hoy` como vencidos, los que vencen entre `hoy` y `hoy + 2 días` como próximos a vencer, y agrupa por lector todos los pendientes (`activo` y `perdido`).
2. **Dado** filtros de búsqueda (texto, estado, `desde`, `hasta`), **Cuando** el personal ejecuta `ConsultarHistorial`, **Entonces** retorna registros paginados (40 por página) en orden `fecha_prestamo DESC` mostrando responsables de registro y recepción, renovaciones y condición de devolución sin alterar ningún registro.

---

### Historia de Usuario 4 — Generación y exportación de reportes institucionales (Prioridad: P1)

La Bibliotecaria genera y consulta en pantalla o exporta a Excel (`.xlsx`, con fallback automático a `.csv` si falta `ZipArchive`) y PDF los 6 reportes institucionales: préstamos, devoluciones, pendientes, deudores, resumen mensual y resumen anual.

**Por qué esta prioridad:** Respalda directamente los informes de gestión mensuales y anuales que la Bibliotecaria entrega a la Dirección de la I.E.P. San Juan.

**Prueba independiente:** Puede probarse ejecutando `GenerarReporte` para los 6 tipos y verificando las estrategias de exportación (`XlsxExporter`, `CsvExporter`, `PdfExporter`) con datos de prueba.

**Escenarios de aceptación:**

1. **Dado** la Bibliotecaria solicitando cualquiera de los 6 reportes (`prestamos`, `devoluciones`, `pendientes`, `deudores`, `mensual`, `anual`) con rango de fechas o periodo válido, **Cuando** ejecuta `GenerarReporte`, **Entonces** obtiene la tabla con título, periodo, columnas y filas exactas (si `desde > hasta`, el sistema invierte el rango automáticamente).
2. **Dado** una solicitud de exportación `xlsx`, **Cuando** la extensión `ZipArchive` está disponible, **Entonces** descarga un `.xlsx` válido; **Cuando** `ZipArchive` no está disponible, **Entonces** descarga automáticamente un `.csv` UTF-8 con BOM y separador `;`.
3. **Dado** una solicitud de exportación `pdf`, **Cuando** el reporte tiene más de 3 columnas, **Entonces** genera un PDF en orientación horizontal (y vertical con ≤ 3 columnas) incluyendo pie de página, fecha/hora y nombre del usuario generador.
4. **Dado** un Auxiliar, Lector o Administrador intentando generar/exportar reportes, **Cuando** accede al endpoint, **Entonces** el sistema retorna `403 Forbidden`.

---

### Casos Borde

- ¿Qué ocurre si el mes está fuera de `1..12` o el año fuera de `2020..2100` en reportes? Se restablecen al mes o año actual (`RN-40`).
- ¿Qué ocurre si no existen registros para el periodo seleccionado? La tabla en pantalla, XLSX/CSV y PDF generan una salida válida indicando "Sin registros para el periodo seleccionado".
- ¿Qué ocurre con tildes y `ñ` en el generador PDF nativo? Se convierten correctamente a codificación WinAnsi (`Windows-1252`) sin corrupción de caracteres.

## Requisitos *(obligatorio)*

### Requisitos Funcionales

- **FR-001** *(RF-10, RF-11, RF-39)*: El sistema DEBE permitir a cada Lector consultar únicamente sus propios préstamos en curso, cupo, fechas de vencimiento e historial (`ConsultarMisPrestamos`).
- **FR-002** *(RF-02, RF-18, RF-56)*: El sistema DEBE generar un panel de solo lectura adaptado al rol autenticado (`ObtenerPanel`), incluyendo para el personal métricas de inventario, flujo mensual, distribución por áreas, préstamos en seguimiento y escasez (`RN-39`).
- **FR-003** *(RF-19, RF-39)*: El sistema DEBE calcular y listar alertas de vencidos, próximos a vencer (`dias_alerta_proximo`) y lectores pendientes para Bibliotecaria y Auxiliar (`ConsultarAlertas`).
- **FR-004** *(RF-17, RF-20, RF-41)*: El sistema DEBE permitir consultar el historial general de circulación con filtros de texto, estado y rango de fechas sin modificar registros (`ConsultarHistorial`).
- **FR-005** *(RF-57)*: El sistema DEBE permitir exclusivamente a la Bibliotecaria generar los 6 tipos de reporte y exportarlos a `.xlsx` (con fallback `.csv`) y `.pdf` mediante estrategias nativas sin librerías externas (`RN-40`).

### Entidades Clave

- **Reporte (DTO)**: `titulo`, `periodo`, `columnas[]`, `filas[][]`.
- **ResumenAlertas (DTO)**: `diasAnticipacion`, `vencidos[]`, `proximos[]`, `pendientesPorLector[]`, `totalAlertas`.
- **PanelRol (DTO)**: variantes de lectura optimizadas (CQRS ligero) para `Lector`, `PersonalBiblioteca` y `Administrador`.

## Criterios de Éxito *(obligatorio)*

### Resultados Medibles

- **SC-001**: 0 fugas de datos entre lectores en `ConsultarMisPrestamos` y `ObtenerPanel` verificadas en pruebas de integración.
- **SC-002**: 100 % de los 6 reportes exportan correctamente en `.xlsx`, `.csv` (fallback) y `.pdf` con soporte de tildes y `ñ`.
- **SC-003**: Consultas de panel, alertas e historial responden con `p95 < 800 ms` bajo carga k6.

## Supuestos

- Todas las consultas de este módulo implementan CQRS ligero (solo lectura; 0 operaciones de escritura).
- Se conserva el permiso actual `historial.general` para Bibliotecaria y Auxiliar (diferencia documentada frente a `RF-41`).
- Un reporte independiente de reposiciones (`RF-40`) y una lista unificada de movimientos recientes en el panel (`RF-18`, `RF-20`) se documentan como mejoras futuras.

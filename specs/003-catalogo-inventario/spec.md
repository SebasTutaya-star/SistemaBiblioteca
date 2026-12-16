# Especificación Funcional: Catálogo e Inventario Bibliográfico

**Rama de característica:** `003-catalogo-inventario`  
**Creada:** 2026-12-15  
**Estado:** Aprobada (Línea base Sprint 1)  
**Entrada:** Módulo `Catalogo` (`CU-12` a `CU-17`) — Requisitos oficiales `RF-12`, `RF-13`, `RF-14`, `RF-20`, `RF-24`, `RF-25`, `RF-26`, `RF-47`, `RF-48`, `RF-49`, `RF-50`, `RF-51`, `RF-52`.

## Escenarios de Usuario y Pruebas *(obligatorio)*

### Historia de Usuario 1 — Búsqueda en catálogo y consulta de ficha bibliográfica diferenciada por rol (Prioridad: P1)

Estudiantes, docentes, Bibliotecaria y Auxiliar buscan materiales por título, autor, tema, área, nivel/grado o código y consultan su ficha bibliográfica, disponibilidad y fotografías; el personal ve además la ubicación física, cantidades detalladas, ejemplares prestados e historial de movimientos, mientras que al Lector se le ocultan los datos internos.

**Por qué esta prioridad:** Es la consulta más frecuente de toda la comunidad educativa y el soporte directo a la atención en mostrador.

**Prueba independiente:** Puede probarse ejecutando `BuscarMateriales` y `VerMaterial` con usuario `lector` y con `bibliotecaria`/`auxiliar`, verificando los campos filtrados y el cálculo dinámico de disponibilidad.

**Escenarios de aceptación:**

1. **Dado** un catálogo con materiales activos e inactivos, **Cuando** un Lector busca por texto, campo, área, nivel o "solo disponibles", **Entonces** recibe resultados paginados (25 por página) únicamente de materiales activos con disponibilidad calculada (`total - deteriorados - perdidos - prestados`), sin ubicación física ni desglose interno.
2. **Dado** un material con fotografías vinculadas en `catalogo.json`, **Cuando** cualquier usuario autorizado abre su ficha (`VerMaterial`), **Entonces** se muestra la descripción, portada, galería local WebP ampliable con el visor y disponibilidad vigente.
3. **Dado** un Lector solicitando la ficha de un material inactivo, **Cuando** ejecuta `VerMaterial`, **Entonces** el sistema deniega el acceso/redirige indicando que el material no está disponible.
4. **Dado** Bibliotecaria o Auxiliar abriendo la ficha de un material, **Cuando** ejecuta `VerMaterial`, **Entonces** visualiza ubicación física, totales (total, disponibles, prestados, deteriorados, perdidos), lista de préstamos activos/perdidos y los últimos 30 movimientos de `movimientos_inventario`.

---

### Historia de Usuario 2 — Registro, edición y codificación única de materiales (Prioridad: P1)

La Bibliotecaria y el Auxiliar registran nuevos títulos o editan existentes, pueden solicitar la sugerencia automática de un código único (`ÁREA-TÍTULO-AÑO`) o ingresar un código manual validado, y ajustar cantidades totales sin vulnerar las copias comprometidas.

**Por qué esta prioridad:** Mantiene actualizado y libre de duplicados el inventario de 391+ títulos escolares.

**Prueba independiente:** Puede probarse ejecutando `SugerirCodigo`, `VerificarCodigo` y `GuardarMaterial` con casos válidos, códigos duplicados, patrón regex configurado y reducciones inválidas de `cantidad_total`.

**Escenarios de aceptación:**

1. **Dado** área `Comunicación`, título `Los ríos profundos` y año `1958`, **Cuando** el personal invoca `SugerirCodigo`, **Entonces** el sistema propone `COM-RIO-1958` (o `COM-RIO-1958-2` si ya existe).
2. **Dado** un código ingresado manualmente, **Cuando** se valida con `VerificarCodigo`, **Entonces** se normaliza a mayúsculas, se verifica formato permitido, patrón opcional `configuracion.patron_codigo` y unicidad en BD.
3. **Dado** un material existente con 2 prestados, 1 deteriorado y 1 perdido (mínimo 4), **Cuando** el personal intenta editar `cantidad_total = 3`, **Entonces** `GuardarMaterial` rechaza el cambio indicando el mínimo de 4 copias comprometidas.
4. **Dado** una alta o edición válida, **Cuando** se guarda el material, **Entonces** en la misma transacción se registra el movimiento correspondiente (`alta`, `ajuste_cantidad`, `edicion`, `activar` o `inactivar`) en `movimientos_inventario` con el usuario responsable y fecha/hora.

---

### Historia de Usuario 3 — Gestión de estados y cantidades de ejemplares (Prioridad: P1)

La Bibliotecaria y el Auxiliar registran deterioros internos, recuperaciones/reparaciones, bajas de ejemplares deteriorados, pérdidas fuera de préstamo, reposiciones/hallazgos y la inactivación o reactivación lógica del título.

**Por qué esta prioridad:** Garantiza que el stock disponible refleje la realidad física de los estantes con auditoría completa y protección concurrente.

**Prueba independiente:** Puede probarse ejecutando `CambiarEstadoMaterial` para cada una de las 7 acciones (`deterioro`, `reparado`, `baja`, `perdida`, `reposicion`, `inactivar`, `activar`) bajo pruebas unitarias e integración con `FOR UPDATE`.

**Escenarios de aceptación:**

1. **Dado** un material con 3 disponibles, **Cuando** se registra deterioro o pérdida interna de 2 copias, **Entonces** bajo bloqueo `FOR UPDATE` se actualiza el contador correspondiente y se registra el movimiento auditado; si se intenta registrar 4 copias (> disponibles), se rechaza.
2. **Dado** un material con 2 copias deterioradas y `cantidad_total = 2`, **Cuando** se intenta dar de baja las 2 copias (`n >= cantidad_total`), **Entonces** el sistema rechaza la baja total e indica que debe inactivar el material.
3. **Dado** un material activo, **Cuando** el personal intenta inactivarlo sin motivo, **Entonces** el sistema exige el motivo obligatorio; al proporcionarlo, fija `activo = 0`, conserva el historial y permite cerrar préstamos previos.

---

### Historia de Usuario 4 — Importación masiva del catálogo desde Excel/CSV (Prioridad: P2)

La Bibliotecaria importa lotes de libros desde `.xlsx` o `.csv` con plantilla descargable, validación previa, vista previa de filas válidas/errores/avisos y confirmación transaccional.

**Por qué esta prioridad:** Agiliza la incorporación de nuevas adquisiciones o cargas de inventario evitando duplicados.

**Prueba independiente:** Puede probarse ejecutando `PrevisualizarCatalogo` y `AplicarCatalogo` con archivos de prueba válidos, filas con código vacío, duplicados por código y duplicados por equivalencia bibliográfica.

**Escenarios de aceptación:**

1. **Dado** un archivo `.xlsx`/`.csv` (≤ 5 MB, ≤ 5 000 filas) con `titulo` y `cantidad`, **Cuando** la Bibliotecaria lo valida, **Entonces** el sistema genera códigos automáticos para filas sin código, advierte tipos no reconocidos, rechaza códigos duplicados y libros equivalentes (`titulo+autor+editorial+anio`) y genera una vista previa con token.
2. **Dado** una vista previa confirmada, **Cuando** ejecuta `AplicarCatalogo`, **Entonces** revalida unicidad de código, inserta cada material y registra movimiento `'importacion'` con nombre de archivo y número de fila en una transacción.

---

### Casos Borde

- ¿Qué ocurre si un usuario con rol `admin` intenta acceder al catálogo? El sistema responde `403 Forbidden` (el rol `admin` no tiene `catalogo.consultar` en `PERMISOS`).
- ¿Qué ocurre si dos usuarios registran simultáneamente un deterioro sobre el último ejemplar disponible? El bloqueo pesimista `FOR UPDATE` serializa el acceso y el segundo recibe error por stock insuficiente (`RN-25`).
- ¿Qué ocurre si el archivo de catálogo tiene un año `< 1500` o `> año_actual + 1`, o cantidad `0` o `> 9999`? La fila se rechaza en validación (`RN-23`, `RN-27`).

## Requisitos *(obligatorio)*

### Requisitos Funcionales

- **FR-001** *(RF-12, RF-13, RF-14, RF-51)*: El sistema DEBE permitir buscar materiales por texto, campo, área, nivel, disponibilidad e inactivos (solo personal) y consultar su ficha con galería local WebP y disponibilidad calculada, ocultando ubicación y datos internos a lectores (`RN-21`, `RN-22`).
- **FR-002** *(RF-47, RF-48, RF-49, RF-26)*: El sistema DEBE permitir a Bibliotecaria y Auxiliar crear/editar materiales, sugerir y verificar códigos únicos (con regex configurable), validar `cantidad_total >= deterioradas + perdidas + prestadas` y auditar cada cambio en `movimientos_inventario` (`RN-19`, `RN-20`, `RN-23`, `RN-24`).
- **FR-003** *(RF-24, RF-25, RF-50)*: El sistema DEBE gestionar `deterioro`, `reparado`, `baja`, `perdida`, `reposicion`, `inactivar` (motivo obligatorio) y `activar` en transacciones con `FOR UPDATE` (`RN-25`, `RN-26`).
- **FR-004** *(RF-52)*: El sistema DEBE permitir exclusivamente a la Bibliotecaria descargar plantilla e importar el catálogo desde `.xlsx`/`.csv` con validación, vista previa y confirmación transaccional (`RN-27`).

### Entidades Clave

- **Material (`materiales`)**: `id`, `codigo` (único), `titulo`, `autor`, `editorial`, `anio`, `area`, `nivel`, `tema`, `descripcion`, `tipo_material_id`, `cantidad_total`, `cantidad_deteriorada`, `cantidad_perdida`, `ubicacion`, `activo`, `creado_por`, `creado_en`, `actualizado_en`.
- **MovimientoInventario (`movimientos_inventario`)**: `id`, `material_id`, `tipo`, `cantidad`, `observacion`, `usuario_id`, `fecha`.

## Criterios de Éxito *(obligatorio)*

### Resultados Medibles

- **SC-001**: 0 campos internos (`ubicacion`, `cantidad_deteriorada`, `cantidad_perdida`, `creado_por`) expuestos a usuarios con rol `lector` en Web SSR o API REST v1.
- **SC-002**: 100 % de mutaciones sobre `materiales` generan su registro correspondiente en `movimientos_inventario` dentro de la misma transacción.
- **SC-003**: 0 inconsistencias de inventario (`disponibles < 0` o `cantidad_total < comprometidas`) bajo pruebas unitarias y de concurrencia.
- **SC-004**: Búsqueda paginada de catálogo con `p95 < 800 ms` bajo carga k6.

## Supuestos

- Las fotografías del inventario se sirven localmente desde `public_html/assets/catalogo/INV-2026-NNN/` indexadas por `catalogo.json`, sin consultas externas a Google Drive.
- Se mantiene la política vigente de permisos en la que tanto Bibliotecaria como Auxiliar gestionan el catálogo (`catalogo.gestionar`) y solo la Bibliotecaria importa lotes (`catalogo.importar`).

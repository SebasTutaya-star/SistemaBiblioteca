# Especificación de Funcionalidad: Préstamos Anuales de Textos Escolares (v2.0)

**ID de Spec:** `008-prestamos-anuales`  
**Módulo:** `Anuales` (`src/Domain/Anuales`, `src/Application/Anuales`, `src/Infrastructure/Persistence/PdoAnualesRepository`, `src/Presentation/Web/Controller/AnualesController`)  
**Requisitos Oficiales:** `RF-58`, `RF-59`, `RF-60`, `RF-61`, `RF-62`, `RF-63`, `RF-64`, `RF-65`, `RF-66`  
**Permiso RBAC:** `prestamos.anuales` (`bibliotecaria`), consulta propia del estudiante en `mis_prestamos` (`historial.propio`) y cierre en circulación (`prestamos.gestionar`).

## Historias de Usuario y Escenarios de Aceptación

### HU-01 (P1): Gestión de asignaturas anuales y catálogo de textos (`RF-58`)
- **Dado** que la Bibliotecaria accede a Asignaturas Anuales, **cuando** registra un área nueva (hasta 80 caracteres) o inactiva/reactiva una existente, **entonces** el sistema evita duplicados y actualiza el estado disponible para asignaciones.

### HU-02 (P1): Asignación de textos anuales sin comprometer stock (`RF-59`)
- **Dado** un estudiante activo y una fecha límite general válida, **cuando** la Bibliotecaria asigna hasta un texto por asignatura/año, **entonces** se guarda como entrega pendiente en `asignaciones_anuales` sin descontar ejemplares disponibles.

### HU-03 (P1): Confirmación de entrega física por separado (`RF-60`)
- **Dado** una asignación anual pendiente y un título con stock disponible, **cuando** la Bibliotecaria confirma la entrega indicando una fecha entre el 1 de enero del año asignado y hoy, **entonces** se registra atómicamente en `prestamos` y `prestamos_anuales` (con instantánea de DNI, nombres, apellidos, grado y sección) y se descuenta 1 disponible.

### HU-04 (P1): Fecha límite general y edición individual de fechas (`RF-61`, `RF-62`)
- **Dado** que se actualiza `fin_periodo_academico` en Reglas, **cuando** se guarda, **entonces** se propaga a las asignaciones pendientes y préstamos anuales activos del mismo año sin tocar registros cerrados.
- **Dado** una asignación pendiente, activa o devuelta, **cuando** se edita su fecha límite o fecha real de devolución, **entonces** se valida el rango y el estado concurrente con `FOR UPDATE`.

### HU-05 (P1): Seguimiento anual, devolución con fecha real y vista del estudiante (`RF-63`, `RF-64`, `RF-65`, `RF-66`)
- **Dado** un préstamo anual activo, **cuando** se devuelve o reporta perdido indicando fecha entre la entrega y hoy, **entonces** se actualiza el préstamo y el inventario.
- **Dado** un estudiante en Mis Préstamos, **cuando** consulta sus lecturas, **entonces** visualiza sus textos anuales pendientes por separado y los préstamos anuales quedan excluidos del cupo ordinario.

## Criterios de Éxito
- 100 % de paridad funcional con `sistema-bilioteca-version-2.0` (`64fa8f4`).
- 0 violaciones de regla de dependencias en `CleanArchitectureDependencyTest`.
- Cobertura `Domain + Application` $\ge 80\,\%$.

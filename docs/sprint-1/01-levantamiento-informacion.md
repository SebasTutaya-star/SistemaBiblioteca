# Levantamiento de Información — Sistema de Gestión Bibliotecaria

**Institución:** Institución Educativa Pública (I.E.P.) San Juan  
**Ubicación:** Distrito de San Juan Bautista, provincia de Huamanga, departamento de Ayacucho, Perú  
**Proyecto:** Refactorización del Sistema de Gestión Bibliotecaria hacia Clean Architecture con entrega dual (Web SSR + API REST v1)  
**Fecha de corte:** 15 de diciembre de 2026

---

## 1. Contexto Institucional

La **I.E.P. San Juan** de San Juan Bautista (Ayacucho) atiende a una comunidad educativa compuesta por más de 900 estudiantes matriculados (910 alumnos registrados en el padrón revisado 2026 según [CARGA-PADRON-Y-CATALOGO-CPANEL.md](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/docs/CARGA-PADRON-Y-CATALOGO-CPANEL.md)), docentes de diversas áreas curriculares y personal de apoyo bibliotecario y administrativo.

La biblioteca escolar administra un fondo bibliográfico de **391 registros inventariados** en el periodo 2026 (280 incorporados inicialmente con catálogo fotográfico en `public_html/assets/catalogo/` y 111 complementarios), clasificados por área curricular, nivel/grado, tipo de material y ubicación física en estantes y depósitos.

El sistema web actual se encuentra desarrollado en **PHP 8 + MySQL/MariaDB** y desplegado en alojamiento compartido **cPanel** (`ares.servidoraweb.net:2083`, interfaz Jupiter) con gestión de base de datos vía **phpMyAdmin**.

---

## 2. Planteamiento del Problema

A partir de la revisión del código fuente actual (`public_html/`), del esquema de base de datos y de la documentación previa, se identifican los siguientes problemas estructurales:

1. **Alto acoplamiento en la arquitectura actual:** cada archivo en `public_html/paginas/*.php` mezcla en un mismo script la lectura de parámetros HTTP (`$_GET`/`$_POST`), validación de reglas de negocio, sentencias SQL directas (vía funciones globales `q()`, `fila()`, `filas()`, `valor()`), manejo de sesión (`$_SESSION`), redirecciones y renderizado HTML.
2. **Dificultad para realizar pruebas automatizadas:** la dependencia directa de estado global (`$GLOBALS['CONFIG']`, `$_SESSION`, `db()` estático y `exit()`) impide ejecutar pruebas unitarias rápidas y aisladas sobre las reglas críticas de circulación e inventario (cupos, bloqueos, cálculo de disponibilidad, validación de códigos, renovaciones y reposiciones).
3. **Ausencia de una interfaz programática (API REST) unificada:** solo existen dos endpoints ad hoc (`api_buscar.php` y `api_codigo.php`) acoplados a la sesión web y sin contrato OpenAPI ni separación de casos de uso, lo que limita la interoperabilidad futura y las pruebas de carga o integración sistemáticas.
4. **Dispersión y desalineación de requisitos:** los comentarios del código fuente conservan una numeración antigua de requisitos (`RF-01` a `RF-21`), mientras que el documento institucional consolidado establece la numeración oficial `RF-01` a `RF-67`, existiendo diferencias de alcance que requieren formalizarse antes de evolucionar el sistema.
5. **Riesgo operativo ante cambios futuros:** la incorporación planificada de nuevos requisitos (como textos escolares anuales `RF-58`..`RF-66` o bitácora administrativa `RF-42`) sobre el diseño monolítico procedimental actual incrementaría el riesgo de regresiones en producción en cPanel.

---

## 3. Objetivos

### Objetivo General
Refactorizar el Sistema de Gestión Bibliotecaria de la I.E.P. San Juan hacia una **arquitectura limpia modular (Clean Architecture en 4 capas)** gobernada por especificaciones (Spec Kit), manteniendo 100 % de compatibilidad operativa con el alojamiento cPanel, el esquema MySQL vigente y la experiencia visual institucional, e incorporando una API REST JSON v1 sobre los mismos casos de uso.

### Objetivos Específicos
1. Consolidar la línea base oficial de requisitos (`RF-01`..`RF-67`), requisitos no funcionales (RNF) y reglas de negocio (`RN-01`..`RN-42`) verificadas directamente contra el código y la base de datos.
2. Desacoplar el dominio (`src/Domain`) y los 29 casos de uso (`src/Application`) de la persistencia PDO/MySQL (`src/Infrastructure`) y de las interfaces Web SSR y API REST v1 (`src/Presentation`).
3. Garantizar calidad verificable bajo ISO/IEC 25010: cobertura de pruebas $\ge 80\,\%$ en `Domain + Application`, cero dependencias salientes desde `Domain`, rendimiento `p95 < 800 ms` y cumplimiento de controles OWASP Top 10 y WCAG 2.1 AA.
4. Mantener cero dependencias externas de PHP en producción mediante un autoloader PSR-4 propio (`bootstrap/autoload.php`) y exportadores nativos XLSX/PDF/CSV compatibles con cPanel compartido.

---

## 4. Interesados y Actores del Sistema

| Actor / Interesado | Rol en el sistema (`usuarios.rol`) | Subtipo (`tipo_lector`) | Responsabilidades principales |
|---|---|---|---|
| **Administrador del Sistema** | `admin` | `NULL` | Gestiona cuentas de usuarios, asigna roles, activa/desactiva cuentas, restablece claves al DNI, importa el padrón anual de lectores y consulta la matriz de roles y permisos. |
| **Bibliotecaria** | `bibliotecaria` | `NULL` | Administra el catálogo bibliográfico, importa libros desde Excel/CSV, gestiona estados y cantidades, registra préstamos/devoluciones/renovaciones/reposiciones, configura reglas y tipos de material, revisa alertas e historial y genera/exporta reportes (Excel/PDF/CSV). |
| **Auxiliar de Biblioteca** | `auxiliar` | `NULL` | Apoya la atención diaria en mostrador: consulta y gestiona el catálogo (incluyendo estados y cantidades), registra préstamos, devoluciones, renovaciones y reposiciones, y consulta alertas e historial de circulación. |
| **Lector — Estudiante** | `lector` | `estudiante` | Consulta el catálogo bibliográfico y la disponibilidad general (sin datos internos), revisa sus préstamos activos, su cupo simultáneo (por defecto 2 libros), fechas límite y su historial propio. |
| **Lector — Docente** | `lector` | `docente` | Consulta el catálogo bibliográfico, revisa sus préstamos activos e historial propio, sujeto a las condiciones configuradas para docentes (por defecto sin límite fijo de cupo). |
| **Dirección Institucional (Interesado indirecto)** | — | — | Recibe los informes mensuales y anuales elaborados por la Bibliotecaria a partir de los reportes exportados del sistema; aprueba el calendario académico y políticas de préstamo. |

---

## 5. Técnicas de Levantamiento Aplicadas

> [!NOTE]
> Este levantamiento refleja **exclusivamente** las técnicas de elicitación ejecutadas sobre fuentes reales y verificables del proyecto. No se fabricaron entrevistas ni encuestas ficticias.

| Técnica aplicada | Fuentes concretas analizadas | Hallazgos obtenidos |
|---|---|---|
| **Análisis documental de requisitos** | Documento consolidado de requisitos funcionales (`requisitos.txt`, revisión 14/12/2026) con 67 requisitos oficiales (`RF-01`..`RF-67`) y secciones comparativas 1–4. | Catálogo oficial de requisitos, actores autorizados, historial de consolidación y tabla de brechas frente a la rama 2.0. |
| **Inspección de código fuente (ingeniería inversa)** | [index.php](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/public_html/index.php), todos los módulos de `public_html/app/*.php` (incluyendo `lib/excel.php` y `lib/pdf.php`) y las 28 páginas de `public_html/paginas/*.php`. | Extracción de 42 reglas de negocio vigentes con ubicación exacta, matriz real de permisos (`PERMISOS`), rutas, protecciones de seguridad y correspondencia de numeración RF antigua → oficial. |
| **Revisión del esquema de base de datos y datos semilla** | [01_estructura.sql](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/base_de_datos/sql/01_estructura.sql) y [02_datos_demo.sql](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/base_de_datos/sql/02_datos_demo.sql). | Identificación de las 8 tablas InnoDB, restricciones `UNIQUE`/`FOREIGN KEY`, valores iniciales de `configuracion` y `tipos_material`, y confirmación de la ausencia de tablas para `RF-58`..`RF-66` y `RF-42`. |
| **Revisión de documentación operativa y de inventario** | [REDISENO-STITCH.md](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/docs/REDISENO-STITCH.md), [CATALOGO-FOTOGRAFICO.md](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/docs/CATALOGO-FOTOGRAFICO.md), [CARGA-PADRON-Y-CATALOGO-CPANEL.md](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/docs/CARGA-PADRON-Y-CATALOGO-CPANEL.md), `manifest.webmanifest` y `service-worker.js`. | Restricciones reales de carga por lotes en cPanel (910 alumnos en 19 archivos de ≤50 filas), funcionamiento del catálogo fotográfico WebP/JSON (391 registros) y arquitectura PWA offline-shell. |
| **Revisión de evidencia de funcionamiento del sistema** | Informes de verificación funcional y responsiva documentados en `REDISENO-STITCH.md` (17 flujos funcionales y 270 combinaciones de pantalla/perfil sobre la instancia local de demostración). | Confirmación de flujos operativos, comportamiento móvil/escritorio y alcance de la interfaz Stitch vigente. |

### Plantilla reutilizable para validación futura con usuarios (no ejecutada en este sprint)

> [!IMPORTANT]
> La guía siguiente se incluye explícitamente como **plantilla reutilizable** para sesiones futuras de validación con la Bibliotecaria y el Administrador antes de abordar el backlog (`RF-42`, `RF-58`..`RF-66`). No representa una entrevista ya realizada.

- **Bloque A (Roles y autonomía):** ¿Debe mantenerse la autonomía del Auxiliar para registrar préstamos, devoluciones, renovaciones y consultar el historial general (`RF-22`, `RF-41`), o se requiere aprobación de la Bibliotecaria y restricción de vista?
- **Bloque B (Datos de docentes):** ¿Qué áreas académicas oficiales deben catalogarse para los lectores docentes (`RF-08`, `RF-10`, `RF-15`)?
- **Bloque C (Auditoría y reportes):** ¿Qué eventos mínimos requiere el Administrador en la bitácora general (`RF-42`) y qué columnas exige la biblioteca para un reporte formal de reposiciones (`RF-40`)?
- **Bloque D (Textos anuales):** ¿Cuáles serán las asignaturas anuales activas además de Matemática y Comunicación, y el flujo esperado de asignación y actas históricas (`RF-58`..`RF-66`)?

---

## 6. Situación Actual (AS-IS) vs. Situación Deseada (TO-BE)

| Dimensión | Situación Actual (AS-IS) | Situación Deseada (TO-BE) |
|---|---|---|
| **Estructura del código** | Scripts procedimentales en `public_html/paginas/*.php` que mezclan HTTP, sesión, validación, SQL y HTML; funciones globales en `public_html/app/*.php`. | Clean Architecture en 4 capas (`src/Domain`, `src/Application`, `src/Infrastructure`, `src/Presentation`) + `templates/` y composición centralizada en `bootstrap/`. |
| **Reglas de negocio** | Distribuidas entre `app/catalogo.php`, `app/prestamos.php`, `app/auth.php` y cada página `paginas/*.php`. | Encapsuladas en entidades, objetos de valor y políticas de `src/Domain`, orquestadas por 29 casos de uso en `src/Application`. |
| **Exposición / Entrega** | Únicamente Web SSR (`public_html/index.php`) más 2 scripts JSON ad hoc (`api_buscar.php`, `api_codigo.php`). | Entrega dual sobre los mismos casos de uso: Web SSR (`public_html/index.php`) y API REST JSON v1 (`public_html/api.php/v1/...`) con especificación OpenAPI 3.0. |
| **Exposición en `public_html/`** | `app/`, `paginas/` y `config/` viven dentro de `public_html/` protegidos por `.htaccess`. | `public_html/` contiene únicamente `index.php`, `api.php`, `assets/`, `manifest.webmanifest` y `service-worker.js`; el núcleo (`src/`, `templates/`, `bootstrap/`, `config/`) queda desacoplado. |
| **Pruebas automatizadas** | Scripts QA externos sobre navegador/BD local; sin pruebas unitarias del dominio ni métricas de cobertura. | Suite PHPUnit (`tests/Unit` + `tests/Integration`), cobertura $\ge 80\,\%$ en `Domain + Application`, pruebas de arquitectura y pruebas de rendimiento k6. |
| **Especificación y trazabilidad** | Comentarios con numeración RF antigua (`RF-01`..`RF-21`) desalineada del documento consolidado. | Gobernanza Spec Kit (`.specify/memory/constitution.md`, `specs/001`..`007`) y trazabilidad completa `RF ↔ CU ↔ RN ↔ Spec ↔ Clase ↔ Pruebas`. |

---

## 7. Restricciones y Supuestos

### Restricciones
1. **Alojamiento compartido cPanel (`ares.servidoraweb.net:2083`, Jupiter):** sin acceso root ni procesos demonio persistentes; despliegue por archivos y phpMyAdmin.
2. **Pila obligatoria:** PHP 8.x y MySQL 5.7+ / MariaDB 10.3+ (motor InnoDB, `utf8mb4_unicode_ci`).
3. **Sin dependencias externas en producción:** no se exige ejecutar `composer install` en el servidor de producción; se usa autoloader PSR-4 propio (`bootstrap/autoload.php`) y generadores nativos de Excel/PDF/CSV.
4. **Límites de ejecución en hosting compartido:** las importaciones de padrón con muchos registros (por ejemplo, 910 alumnos) deben tolerar fraccionamiento por lotes (≤ 50 filas por archivo recomendado en producción) debido al costo de `password_hash()` y `max_execution_time`.
5. **Continuidad del esquema BD:** las 8 tablas existentes de `01_estructura.sql` se conservan sin pérdida de datos ni alteraciones destructivas.
6. **Envío de correo institucional:** la recuperación de contraseña depende de la función `mail()` y la cuenta remitente configurada en cPanel (`correo_remitente`).

### Supuestos
1. Cada usuario (estudiante, docente o personal) dispone de un DNI único (8 a 12 dígitos) y un correo institucional único.
2. La zona horaria oficial de todas las operaciones es `America/Lima` (UTC-5).
3. Las operaciones de cuenta y circulación requieren conectividad a internet; el *Service Worker* de la PWA únicamente almacena el cascarón visual (*app shell*) y nunca datos privados.
4. La biblioteca conserva su política de reposición en especie (entrega del mismo libro en caso de pérdida; no se cobran multas ni pagos monetarios).
5. Los requisitos `RF-58` a `RF-66` y `RF-42` permanecen en el backlog hasta la aprobación institucional de nuevas tablas y flujos.

---

## 8. Glosario de Términos del Dominio

| Término | Definición en el contexto de la I.E.P. San Juan |
|---|---|
| **Material bibliográfico** | Registro único de catálogo que representa un título (libro, obra literaria, texto escolar o material de consulta) identificado por un `codigo` único y cuya existencia física se gestiona mediante cantidades (`cantidad_total`, `cantidad_deteriorada`, `cantidad_perdida`). |
| **Ejemplar disponible** | Copia física del material lista para préstamo, calculada dinámicamente como $\max(\text{cantidad\_total} - \text{cantidad\_deteriorada} - \text{cantidad\_perdida} - \text{prestados\_activos},\, 0)$. |
| **Lector** | Usuario con rol `lector`, clasificado obligatoriamente como `estudiante` (con grado y sección) o `docente`. Es el único rol habilitado para recibir préstamos. |
| **Padrón anual** | Nómina oficial de estudiantes y docentes del periodo académico vigente (ej. `2026`), importada desde Excel (`.xlsx`) o CSV para crear cuentas nuevas, actualizar grados/secciones y opcionalmente desactivar lectores ausentes. |
| **Préstamo ordinario** | Entrega temporal de un ejemplar a un lector activo con fecha de vencimiento sugerida según el `tipo_material` y responsable registrado. |
| **Renovación** | Ampliación autorizada de la `fecha_vencimiento` de un préstamo activo, respaldada por una justificación escrita y registrada en `renovaciones` con el responsable y fecha/hora. |
| **Reposición** | Entrega por parte del lector del mismo libro tras la pérdida de un ejemplar prestado; pasa el préstamo de `perdido` a `repuesto`, reduce `cantidad_perdida` en 1 y regulariza al lector. |
| **Movimiento de inventario** | Registro inmutable en `movimientos_inventario` que audita altas, importaciones, ajustes de cantidad, deterioros, reparaciones, pérdidas, reposiciones, ediciones e inactivaciones/reactivaciones. |
| **Periodo académico** | Identificador del año lectivo vigente (formato `YYYY` o `YYYY-I`/`YYYY-II`, por defecto `2026`) almacenado en `configuracion.periodo_actual`. |
| **Catálogo fotográfico** | Conjunto de fotografías locales en formato WebP bajo `public_html/assets/catalogo/INV-2026-NNN/` enlazadas por código mediante `catalogo.json`, sin consultas externas a Google Drive. |

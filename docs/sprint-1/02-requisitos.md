# Catálogo de Requisitos — Sistema de Gestión Bibliotecaria (I.E.P. San Juan)

Este documento consolida la línea base oficial de **Requisitos Funcionales (`RF-01` a `RF-67`)** y **Requisitos No Funcionales (`RNF-01` a `RNF-16`)** para la refactorización hacia Clean Architecture del Sistema de Gestión Bibliotecaria.

> [!IMPORTANT]
> **Numeración oficial:** Todos los documentos de ingeniería, especificaciones Spec Kit (`specs/`) y pruebas usan la numeración oficial `RF-01` a `RF-67` del documento consolidado institucional (revisión del 14/12/2026). La [Sección 3](#3-tabla-de-equivalencias-numeración-antigua-en-código--numeración-oficial) establece la correspondencia exacta con la numeración antigua (`RF-01` a `RF-21`) presente en comentarios del código legado.

---

## 1. Requisitos Funcionales Consolidados (`RF-01` a `RF-67`)

Leyenda de prioridad **MoSCoW**: `Must` (indispensable), `Should` (alta prioridad), `Could` (deseable), `Won't` (fuera del alcance de esta versión / backlog).  
Leyenda de estado en código actual:
- **Cubierto**: implementado y verificado en `public_html/` y `01_estructura.sql`.
- **Parcial**: implementado con limitaciones o brechas respecto al enunciado oficial (detalladas en la columna de observaciones y en la Sección 4).
- **Diferencia de rol**: implementado, pero el alcance real por rol en `PERMISOS` difiere del enunciado oficial.
- **Sin cobertura**: no existe en la base de código ni en la base de datos.
- **Fuera de alcance (backlog)**: corresponde al subsistema de textos escolares anuales/asignaturas no implementado en esta rama.

| Código | Descripción oficial del requisito funcional | Actores | MoSCoW | Módulo | Estado en código actual | Spec Kit |
|---|---|---|---|---|---|---|
| **RF-01** | Permitir que todos los usuarios inicien sesión mediante su correo institucional y contraseña personal. | Todos | Must | Cuentas | Cubierto | `001` |
| **RF-02** | Identificar el rol del usuario autenticado y mostrar únicamente los módulos, paneles y funciones autorizados; para lectores, identificar si son estudiantes o docentes. | Todos | Must | Cuentas | Cubierto | `001` |
| **RF-03** | Permitir el acceso únicamente a usuarios registrados cuya cuenta se encuentre activa. | Todos | Must | Cuentas | Cubierto | `001` |
| **RF-04** | Permitir que cada usuario cambie su propia contraseña sin modificar su rol ni sus permisos. | Todos | Must | Cuentas | Cubierto | `001` |
| **RF-05** | Permitir que los usuarios recuperen el acceso a su cuenta mediante su correo institucional registrado. | Todos | Must | Cuentas | Cubierto | `001` |
| **RF-06** | Permitir que todos los usuarios cierren su sesión de manera segura e impedir que otra persona continúe utilizando la sesión cerrada. | Todos | Must | Cuentas | Cubierto | `001` |
| **RF-07** | Permitir al Administrador crear cuentas, asignar roles, modificar permisos, activar y desactivar las cuentas de los usuarios. | Administrador | Must | Administración | Parcial *(matriz de permisos fija en código, solo consulta)* | `002` |
| **RF-08** | Permitir al Administrador actualizar anualmente la nómina de lectores, promover grados y secciones, actualizar áreas académicas y cambiar la condición activa o inactiva, conservando el historial y las obligaciones pendientes. | Administrador | Must | Administración | Parcial *(no existe campo `area_academica` para docentes)* | `002` |
| **RF-09** | Permitir al Administrador registrar lectores estudiantes o docentes incorporados durante el año, validando sus datos y evitando cuentas duplicadas. | Administrador | Must | Administración | Cubierto | `002` |
| **RF-10** | Permitir que cada lector consulte sus propios datos personales y académicos registrados. | Lector | Should | Cuentas / Consultas | Parcial *(muestra nombre, DNI, correo, tipo, grado y sección; sin área académica docente)* | `001`, `005` |
| **RF-11** | Permitir que cada lector acceda únicamente a sus propios datos, préstamos, fechas de devolución y avisos. | Lector | Must | Consultas | Parcial *(consulta sus préstamos y estados; alertas generales son del personal)* | `005` |
| **RF-12** | Permitir consultar y buscar materiales en el catálogo por título, autor, tema, área, nivel o grado y código, mostrando código, título, autor, editorial, año, área, nivel, ubicación y estado. | Todos | Must | Catálogo | Diferencia de rol *(Admin no tiene `catalogo.consultar`; ubicación reservada al personal)* | `003` |
| **RF-13** | Permitir consultar la disponibilidad y el estado actual de los materiales, incluyendo ubicación física y cantidad de ejemplares disponibles. | Todos | Must | Catálogo | Diferencia de rol *(ubicación y detalle deteriorado/perdido ocultos al Lector en capa de datos)* | `003` |
| **RF-14** | Permitir localizar rápidamente lectores, materiales y operaciones bibliotecarias mediante criterios de búsqueda. | Bibliotecaria, Auxiliar | Must | Circulación / Catálogo | Cubierto | `003`, `004` |
| **RF-15** | Permitir consultar los datos de un lector (nombres, apellidos, código/DNI, correo institucional, grado y sección o área académica). | Bibliotecaria, Auxiliar | Must | Circulación | Parcial *(busca por correo pero muestra nombre, DNI, tipo y grado/sección; sin área académica)* | `004` |
| **RF-16** | Permitir consultar los préstamos activos, materiales pendientes y estado de las operaciones de un lector antes de efectuar una operación bibliotecaria. | Bibliotecaria, Auxiliar | Must | Circulación | Cubierto | `004` |
| **RF-17** | Permitir consultar el historial bibliotecario individual de un lector en periodos anteriores sin alterar registros históricos. | Bibliotecaria *(y Auxiliar en código)* | Must | Consultas | Diferencia de rol *(Auxiliar también accede al historial general)* | `005` |
| **RF-18** | Visualizar en un panel principal los préstamos activos, próximos a vencer y vencidos, los materiales pendientes de devolución y los movimientos recientes. | Bibliotecaria *(y Auxiliar en código)* | Should | Consultas | Parcial *(muestra seguimiento de préstamos, inventario y gráficos; sin lista unificada de movimientos recientes)* | `005` |
| **RF-19** | Mostrar avisos internos sobre incidencias y actividades pendientes que requieran atención. | Bibliotecaria *(y Auxiliar en código)* | Must | Consultas | Diferencia de rol *(también accesible al Auxiliar vía `alertas.ver`)* | `005` |
| **RF-20** | Consultar los movimientos recientes indicando tipo de operación, usuario relacionado, material involucrado y fecha. | Bibliotecaria *(y Auxiliar en código)* | Should | Consultas / Catálogo | Parcial *(separado entre `historial.php` para circulación y ficha `material_ver.php` para inventario)* | `003`, `005` |
| **RF-21** | Revisar los datos del lector, del material y de la operación antes de confirmar un préstamo, una devolución o una renovación. | Bibliotecaria, Auxiliar | Must | Circulación | Cubierto | `004` |
| **RF-22** | Solicitar confirmación de la Bibliotecaria antes de guardar definitivamente un préstamo, devolución o renovación. | Bibliotecaria | Should | Circulación | Diferencia de rol *(el Auxiliar confirma directamente sin aprobación adicional de la Bibliotecaria)* | `004` |
| **RF-23** | Proteger las operaciones confirmadas frente a modificaciones accidentales y conservar el registro de cualquier modificación posterior autorizada. | Bibliotecaria | Must | Circulación | Parcial *(protege devoluciones/reposiciones con `FOR UPDATE` y audita renovaciones; no hay edición auditable de cerrados)* | `004` |
| **RF-24** | Registrar observaciones y asociarlas con la operación bibliotecaria correspondiente. | Bibliotecaria *(y Auxiliar en código)* | Should | Circulación / Catálogo | Diferencia de rol *(Auxiliar también registra observaciones)* | `003`, `004` |
| **RF-25** | Registrar incidencias relacionadas con materiales perdidos, deteriorados u otras situaciones que requieran seguimiento. | Bibliotecaria *(y Auxiliar en código)* | Must | Catálogo / Circulación | Diferencia de rol *(Auxiliar también registra incidencias)* | `003`, `004` |
| **RF-26** | Controlar las modificaciones efectuadas sobre la información de los materiales, registrando usuario responsable y fecha/hora. | Bibliotecaria *(y Auxiliar en código)* | Must | Catálogo | Diferencia de rol *(Auxiliar también edita; trazado en `movimientos_inventario`)* | `003` |
| **RF-27** | Registrar préstamos de materiales bibliográficos a lectores estudiantes y docentes. | Bibliotecaria, Auxiliar | Must | Circulación | Cubierto | `004` |
| **RF-28** | Verificar automáticamente, antes de registrar un préstamo, la disponibilidad y estado del material, la situación del lector y las reglas aplicables. | Bibliotecaria, Auxiliar | Must | Circulación | Cubierto | `004` |
| **RF-29** | Controlar que un lector estudiante no tenga más de dos materiales prestados simultáneamente (configurable). | Bibliotecaria, Auxiliar, Estudiante | Must | Circulación / Configuración | Cubierto *(parámetro `max_prestamos_estudiante = 2`)* | `004`, `006` |
| **RF-30** | Impedir el registro de un nuevo préstamo a un lector estudiante que tenga préstamos vencidos pendientes de devolución. | Bibliotecaria, Auxiliar, Estudiante | Must | Circulación / Configuración | Cubierto *(configurable vía `bloquear_con_vencidos`; aplica a estudiantes y docentes)* | `004`, `006` |
| **RF-31** | Aplicar a los lectores docentes el límite de préstamos y condiciones establecidas por la biblioteca, diferenciadas de los estudiantes. | Bibliotecaria, Auxiliar, Docente | Must | Circulación / Configuración | Cubierto *(parámetro `max_prestamos_docente = 0`, sin límite por defecto)* | `004`, `006` |
| **RF-32** | Determinar las condiciones y la fecha prevista de devolución según el tipo de lector y el tipo de material bibliográfico. | Bibliotecaria, Auxiliar | Must | Circulación / Configuración | Parcial *(el plazo depende del `tipo_material` y el cupo del `tipo_lector`)* | `004`, `006` |
| **RF-33** | Almacenar en cada préstamo el lector, material, responsable del registro, fecha del préstamo y fecha prevista de devolución. | Bibliotecaria, Auxiliar | Must | Circulación | Cubierto | `004` |
| **RF-34** | Actualizar automáticamente la disponibilidad del material después de registrar correctamente un préstamo. | Bibliotecaria, Auxiliar | Must | Circulación | Cubierto *(disponibilidad calculada en tiempo real)* | `004` |
| **RF-35** | Registrar la renovación de un préstamo, aplicar las reglas correspondientes y almacenar responsable, fecha y hora de la operación. | Bibliotecaria, Auxiliar | Must | Circulación | Cubierto | `004` |
| **RF-36** | Localizar un préstamo activo y registrar la devolución del material, verificando que corresponda al préstamo seleccionado. | Bibliotecaria, Auxiliar | Must | Circulación | Cubierto | `004` |
| **RF-37** | Registrar automáticamente al responsable de la devolución, junto con la fecha y hora de la operación. | Bibliotecaria, Auxiliar | Must | Circulación | Cubierto | `004` |
| **RF-38** | Actualizar automáticamente la disponibilidad y el estado del material después de registrar su devolución. | Bibliotecaria, Auxiliar | Must | Circulación | Cubierto | `004` |
| **RF-39** | Consultar los préstamos próximos a vencer y vencidos, lectores con materiales pendientes y tiempo de retraso (cada lector solo su información). | Bibliotecaria, Auxiliar, Lector | Must | Consultas | Parcial *(personal ve alertas globales; lector ve solo sus préstamos y estados en `mis_prestamos`)* | `005` |
| **RF-40** | Registrar reportes de reposición de materiales perdidos mediante la estructura establecida por la biblioteca. | Bibliotecaria, Auxiliar | Must | Circulación | Parcial *(se registra la reposición del mismo libro; sin reporte exportable independiente)* | `004` |
| **RF-41** | Permitir al Auxiliar consultar el historial de préstamos, devoluciones y registros realizados dentro de sus funciones, sin acceder al historial completo de otros usuarios. | Auxiliar | Should | Consultas | Diferencia de rol *(el Auxiliar accede al historial general completo de todos los lectores)* | `005` |
| **RF-42** | Permitir al Administrador consultar la bitácora general de operaciones (usuario, acción, fecha y hora). | Administrador | Won't *(backlog)* | Administración | **Sin cobertura** *(no existe tabla ni pantalla de bitácora administrativa)* | — *(backlog)* |
| **RF-43** | Bloquear temporalmente el acceso tras cinco intentos fallidos; cuentas nuevas o restablecidas usan DNI como clave inicial con cambio obligatorio cuando esté habilitado. | Todos | Must | Cuentas | Cubierto | `001` |
| **RF-44** | Restablecer la contraseña de una cuenta a su DNI, limpiar el bloqueo por intentos fallidos y marcar la obligación de cambiar la clave. | Administrador | Must | Administración | Cubierto | `002` |
| **RF-45** | Editar DNI, nombres y apellidos del perfil propio en Mi cuenta, validando DNI único; habilitado tras completar el cambio obligatorio de contraseña. | Administrador, Bibliotecaria, Auxiliar | Should | Cuentas | Cubierto | `001` |
| **RF-46** | Importar el padrón anual de estudiantes y docentes desde Excel o CSV (selección o arrastre), validar, mostrar vista previa, aplicar al confirmar, ofrecer plantilla y opción de desactivar ausentes conservando historial. | Administrador | Must | Administración | Cubierto | `002` |
| **RF-47** | Registrar y editar materiales con datos bibliográficos, descripción, tipo, ubicación física y cantidad total de ejemplares. | Bibliotecaria, Auxiliar | Must | Catálogo | Cubierto | `003` |
| **RF-48** | Sugerir un código a partir de área, título y año al solicitarse, permitir ingreso manual y validar unicidad del código. | Bibliotecaria, Auxiliar | Must | Catálogo | Cubierto | `003` |
| **RF-49** | Ajustar la cantidad de ejemplares de un título existente sin reducir el total por debajo de las copias prestadas, deterioradas y perdidas. | Bibliotecaria, Auxiliar | Must | Catálogo | Cubierto | `003` |
| **RF-50** | Registrar deterioro, recuperación, baja de deteriorados, pérdida fuera de préstamo y reposición/recuperación de perdidos; inactivar o reactivar títulos conservando historial y permitiendo cerrar préstamos ya registrados. | Bibliotecaria, Auxiliar | Must | Catálogo | Cubierto | `003` |
| **RF-51** | Consultar en la ficha bibliográfica la descripción, la portada y la galería cuando estén disponibles, y ampliar imágenes con el visor de la ficha. | Bibliotecaria, Auxiliar, Lector | Should | Catálogo | Cubierto | `003` |
| **RF-52** | Importar el catálogo desde Excel o CSV con plantilla descargable, validación, vista previa de filas y confirmación de carga. | Bibliotecaria | Must | Catálogo | Cubierto | `003` |
| **RF-53** | Configurar cupos por tipo de lector, bloqueos por vencimiento o pérdida pendiente, anticipación de alertas y plazos por tipo de material; agregar y actualizar tipos de material. | Bibliotecaria | Must | Configuración | Cubierto | `006` |
| **RF-54** | Solicitar confirmación adicional al registrar un préstamo ordinario cuando queda un solo ejemplar disponible o el lector ya tiene un ejemplar del mismo material. | Bibliotecaria, Auxiliar | Must | Circulación | Cubierto | `004` |
| **RF-55** | Autorizar la renovación de préstamos activos con justificación y fecha posterior al vencimiento vigente; consultar renovaciones anteriores con fechas y responsables. | Bibliotecaria, Auxiliar | Must | Circulación | Cubierto | `004` |
| **RF-56** | Consultar en el panel de circulación los indicadores de inventario, préstamos en seguimiento, escasez de ejemplares, distribución por áreas y evolución mensual de préstamos y devoluciones. | Bibliotecaria, Auxiliar | Should | Consultas | Cubierto | `005` |
| **RF-57** | Consultar y exportar reportes de préstamos, devoluciones, pendientes, deudores y resúmenes mensuales/anuales con rangos de fechas o periodos; exportar a PDF o Excel (con alternativa CSV sin soporte ZIP). | Bibliotecaria | Must | Consultas | Cubierto | `005` |
| **RF-58** | Gestionar asignaturas anuales y su estado, y administrar títulos de fin de periodo vinculados por área (inicial: Matemática y Comunicación). | Bibliotecaria | Won't *(backlog)* | Textos anuales | **Fuera de alcance (backlog)** *(no existen tablas ni páginas en esta rama)* | — *(backlog)* |
| **RF-59** | Asignar hasta un texto por estudiante activo, año y asignatura; mantener asignación pendiente sin stock y comprometer inventario al entregar. | Bibliotecaria | Won't *(backlog)* | Textos anuales | **Fuera de alcance (backlog)** | — *(backlog)* |
| **RF-60** | Confirmar por separado la entrega de cada texto anual con stock, registrando fecha real de entrega, responsable, préstamo y datos escolares. | Bibliotecaria | Won't *(backlog)* | Textos anuales | **Fuera de alcance (backlog)** | — *(backlog)* |
| **RF-61** | Configurar fecha límite general anual y aplicarla a nuevas asignaciones, pendientes y préstamos anuales activos conservando cerrados. | Bibliotecaria | Won't *(backlog)* | Textos anuales | **Fuera de alcance (backlog)** | — *(backlog)* |
| **RF-62** | Editar por texto la fecha límite de una asignación pendiente o préstamo anual activo y corregir la fecha real de devolución validando estados. | Bibliotecaria | Won't *(backlog)* | Textos anuales | **Fuera de alcance (backlog)** | — *(backlog)* |
| **RF-63** | Consultar y filtrar el seguimiento anual por año, DNI, apellidos, código, situación de entrega o estado del préstamo. | Bibliotecaria | Won't *(backlog)* | Textos anuales | **Fuera de alcance (backlog)** | — *(backlog)* |
| **RF-64** | Registrar devolución o pérdida de un texto anual desde circulación indicando fecha de recepción o reporte validada entre entrega y hoy. | Bibliotecaria, Auxiliar | Won't *(backlog)* | Textos anuales | **Fuera de alcance (backlog)** | — *(backlog)* |
| **RF-65** | Consultar textos anuales propios en Mis préstamos con fecha límite y estado, distinguiendo entregas pendientes y excluyéndolos del cupo ordinario. | Estudiante | Won't *(backlog)* | Textos anuales | **Fuera de alcance (backlog)** | — *(backlog)* |
| **RF-66** | Consultar historial anual procedente de actas conservando observación de origen y vencimiento por separado, admitiendo fecha real sin consignar. | Bibliotecaria | Won't *(backlog)* | Textos anuales | **Fuera de alcance (backlog)** | — *(backlog)* |
| **RF-67** | Instalar la biblioteca como aplicación web (PWA) con el icono institucional en navegadores/dispositivos compatibles; las operaciones requieren conexión. | Todos | Could | Presentación / PWA | Cubierto | `007` |

**Resumen de cobertura de los 67 RF oficiales:**
- En alcance de esta versión (`RF-01`..`RF-41`, `RF-43`..`RF-57`, `RF-67`): **57 requisitos** (38 cubiertos totalmente, 11 parciales, 8 con diferencia de alcance por rol).
- Fuera de alcance / backlog: **10 requisitos** (`RF-42` sin cobertura; `RF-58`..`RF-66` textos anuales no implementados en esta rama).

---

## 2. Requisitos No Funcionales (`RNF-01` a `RNF-16`)

| Código | Categoría | Descripción del requisito no funcional | Criterio de aceptación medible |
|---|---|---|---|
| **RNF-01** | Seguridad (Autenticación) | Las contraseñas deben almacenarse exclusivamente mediante hash adaptativo seguro (`PASSWORD_DEFAULT` / bcrypt) y verificarse en tiempo constante, sin revelar existencia de cuentas. | 0 contraseñas en texto plano en BD o logs; `password_verify()` usado en 100 % de inicios de sesión; bloqueo automático de 10 minutos tras 5 intentos fallidos consecutivos. |
| **RNF-02** | Seguridad (Sesiones y CSRF) | Las sesiones deben usar cookies `HttpOnly`, `SameSite=Lax`, `Secure` bajo HTTPS, regeneración de ID al autenticar o cambiar clave y protección CSRF en toda operación mutante Web SSR. | 100 % de formularios `POST` verifican token CSRF con `hash_equals()`; cookie `BIBSJ` sin acceso desde JS; 0 mutaciones de estado mediante `GET`. |
| **RNF-03** | Seguridad (Autorización e Inyección) | Todo acceso a páginas y endpoints REST debe validar permisos en el servidor; toda consulta SQL debe usar sentencias preparadas nativas (`ATTR_EMULATE_PREPARES => false`) y toda salida HTML debe escaparse contra XSS. | 100 % de rutas protegidas retornan HTTP `401`/`403` ante acceso no autorizado; 0 consultas con concatenación de entrada de usuario; 100 % de salidas HTML escapadas con `UTF-8` + `ENT_QUOTES`. |
| **RNF-04** | Seguridad (Privacidad y Secretos) | Los lectores no deben recibir datos internos del material (ubicación física, deteriorados, perdidos) ni datos de otros lectores; las credenciales de BD nunca se versionan ni muestran en errores en producción. | 0 campos internos expuestos en respuestas Web/API para rol `lector`; `display_errors = 0` con `debug = false`; 0 secretos en el repositorio Git. |
| **RNF-05** | Integridad y Concurrencia | Las operaciones que modifican existencias o estados de préstamos deben ejecutarse en transacciones InnoDB con bloqueo de fila (`FOR UPDATE`) para impedir sobrepréstamos o cierres duplicados. | 0 préstamos que lleven `disponibles < 0` y 0 dobles devoluciones/reposiciones bajo concurrencia verificada en pruebas de integración. |
| **RNF-06** | Rendimiento (Latencia y Errores) | Las operaciones web y API REST deben responder con baja latencia bajo concurrencia escolar típica (búsquedas, catálogo, circulación y consultas). | Percentil 95 (`p95`) `< 800 ms` y tasa de error `< 1 %` en pruebas de carga con **k6** en el Sprint 2. |
| **RNF-07** | Rendimiento (Importación masiva) | La importación de padrón y catálogo debe validar hasta 5 000 filas (catálogo) y lotes de 50 alumnos (padrón) dentro de archivos de hasta 5 MB sin agotar memoria ni tiempo de ejecución en cPanel. | Archivo ≤ 5 MB validado en `< 5 s` para lotes de 50 alumnos y `< 10 s` para catálogos de 500 filas en entorno estándar PHP 8. |
| **RNF-08** | Usabilidad y Adaptabilidad | La interfaz debe preservar el sistema visual institucional Stitch (azul `#1e3a8a`, naranja `#fe932c`) y adaptarse sin desbordamiento horizontal desde 320 px hasta 1920 px. | 0 desbordamientos horizontales en viewports 320, 390, 768, 1024, 1440 y 1920 px; confirmación clara antes de operaciones críticas o destructivas. |
| **RNF-09** | Accesibilidad | Las vistas Web SSR deben cumplir las pautas **WCAG 2.1 nivel AA**: contraste suficiente, navegación por teclado, etiquetas `label`/`aria-*`, enlace "Ir al contenido" y respeto a `prefers-reduced-motion`. | 0 errores críticos de accesibilidad en auditoría automatizada (axe/Lighthouse ≥ 90) y navegación completa por teclado. |
| **RNF-10** | Portabilidad (cPanel) | El sistema en producción debe desplegarse en hosting compartido cPanel (`PHP 8.x` + `MySQL 5.7+`/`MariaDB 10.3+`) sin requerir Composer, Node.js ni librerías de terceros en el servidor. | 0 dependencias en `vendor/` requeridas en producción; autoloader PSR-4 propio (`bootstrap/autoload.php`) funcional; fallback automático XLSX → CSV si falta `ZipArchive`. |
| **RNF-11** | Mantenibilidad (Clean Architecture) | El código refactorizado debe respetar la arquitectura en 4 capas con regla de dependencias estricta hacia adentro y estilo **PSR-1 / PSR-4 / PSR-12** con `strict_types=1`. | **0 dependencias** de `src/Domain` hacia `src/Infrastructure`, `src/Presentation`, `PDO` o superglobales; 0 errores de sintaxis y cumplimiento PSR-12. |
| **RNF-12** | Verificabilidad (Cobertura de pruebas) | La lógica de dominio y los casos de uso deben contar con una suite automatizada rápida (unitaria) e integración sobre BD de pruebas. | Cobertura de código **$\ge 80\,\%$** en `src/Domain` + `src/Application` medida con PHPUnit en el Sprint 2. |
| **RNF-13** | Interoperabilidad (API REST) | Toda funcionalidad del sistema debe exponerse mediante una API REST JSON v1 (`/api.php/v1/...`) sobre los mismos casos de uso de la web, documentada con OpenAPI 3.0. | 100 % de endpoints v1 documentados en especificación OpenAPI 3.0 válida y respuestas JSON UTF-8 consistentes. |
| **RNF-14** | Disponibilidad y PWA | La aplicación debe ser instalable como PWA (`manifest.webmanifest` + `service-worker.js`) sirviendo el cascarón offline de acceso sin almacenar páginas autenticadas ni datos privados en caché. | Manifiesto válido con iconos `192x192`, `512x512` y `maskable`; 0 respuestas autenticadas guardadas en `CacheStorage`. |
| **RNF-15** | Localización y Tiempo | Todos los mensajes, fechas (`d/m/Y` y `d/m/Y H:i`), reportes y registros de auditoría deben operar en español (`es-PE`), UTF-8 (`utf8mb4`) y zona horaria `America/Lima` (UTC-5). | `date_default_timezone_set('America/Lima')` y `SET time_zone = '-05:00'` activos en toda petición; soporte completo de tildes y `ñ` incluso en PDF WinAnsi y XLSX/CSV. |
| **RNF-16** | Compatibilidad de Datos | La refactorización debe operar sobre las 8 tablas de [01_estructura.sql](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/base_de_datos/sql/01_estructura.sql) sin migraciones destructivas ni pérdida de historiales. | 100 % de datos históricos (`usuarios`, `materiales`, `movimientos_inventario`, `prestamos`, `renovaciones`) legibles y operativos sin alterar IDs. |

---

## 3. Tabla de Equivalencias: Numeración Antigua en Código → Numeración Oficial

El código fuente actual (`public_html/index.php`, `public_html/app/permisos.php`, `public_html/paginas/*.php` y `base_de_datos/sql/01_estructura.sql`) emplea una numeración histórica de 21 requisitos (`RF-01` a `RF-21`). La siguiente tabla permite mapear cualquier comentario heredado a la numeración oficial consolidada (`RF-01` a `RF-67`):

| Código antiguo (en código) | Descripción en comentarios del código legado | Códigos oficiales equivalentes | Archivos donde aparece la referencia antigua |
|---|---|---|---|
| `RF-01` (ant.) | Inicio de sesión, cierre, cambio y recuperación de contraseña | **RF-01, RF-03, RF-04, RF-05, RF-06, RF-43** | `app/auth.php`, `paginas/login.php`, `paginas/recuperar.php`, `paginas/restablecer.php`, `01_estructura.sql` |
| `RF-02` (ant.) | Roles, permisos por rol y asignación de perfil | **RF-02, RF-07** | `index.php`, `app/permisos.php`, `paginas/roles.php`, `paginas/usuario_form.php`, `01_estructura.sql` |
| `RF-03` (ant.) | Gestión de cuentas de usuarios y padrón anual | **RF-07, RF-08, RF-09, RF-44, RF-46** | `index.php`, `app/permisos.php`, `paginas/usuarios.php`, `paginas/usuario_form.php`, `paginas/padron.php`, `paginas/plantilla.php` |
| `RF-04` (ant.) | Registro y edición de materiales bibliográficos | **RF-47** | `index.php`, `app/catalogo.php`, `paginas/material_form.php`, `01_estructura.sql` |
| `RF-05` (ant.) | Inactivación y reactivación de materiales conservando historial | **RF-50** | `paginas/material_estado.php`, `01_estructura.sql` |
| `RF-06` (ant.) | Codificación de materiales, validación de esquema y sugerencia | **RF-48** | `app/catalogo.php`, `paginas/material_form.php`, `paginas/api_codigo.php` |
| `RF-07` (ant.) | Gestión de cantidad de ejemplares por título | **RF-47, RF-49** | `app/catalogo.php`, `app/db.php`, `paginas/material_form.php`, `paginas/material_estado.php` |
| `RF-08` (ant.) | Gestión de estados de ejemplares (deteriorado, perdido, baja, reposición) | **RF-25, RF-50** | `app/db.php`, `paginas/material_estado.php`, `01_estructura.sql` |
| `RF-09` (ant.) | Búsqueda y consulta del catálogo bibliográfico para lectores | **RF-12, RF-13, RF-51** | `app/permisos.php`, `paginas/catalogo.php`, `paginas/material_ver.php` |
| `RF-10` (ant.) | Información administrativa, ubicación física e historial del material | **RF-13, RF-26** | `app/permisos.php`, `paginas/catalogo.php`, `paginas/material_ver.php` |
| `RF-11` (ant.) | Registro de préstamo | **RF-27, RF-33** | `index.php`, `app/permisos.php`, `paginas/prestamo_nuevo.php` |
| `RF-12` (ant.) | Verificación automática previa al préstamo | **RF-14, RF-15, RF-16, RF-28, RF-30** | `app/prestamos.php`, `paginas/prestamo_nuevo.php` |
| `RF-13` (ant.) | Reglas, límites y plazos configurables por tipo de material/lector | **RF-29, RF-31, RF-32, RF-53** | `app/prestamos.php`, `app/permisos.php`, `paginas/reglas.php`, `01_estructura.sql` |
| `RF-14` (ant.) | Advertencia y confirmación de último ejemplar o ejemplar repetido | **RF-21, RF-22, RF-54** | `app/prestamos.php`, `paginas/prestamo_nuevo.php`, `01_estructura.sql` |
| `RF-15` (ant.) | Renovación o ampliación de plazo con justificación | **RF-35, RF-55** | `app/permisos.php`, `paginas/renovacion.php`, `01_estructura.sql` |
| `RF-16` (ant.) | Registro de devolución, deterioro o pérdida y actualización de inventario | **RF-23, RF-24, RF-25, RF-34, RF-36, RF-38, RF-40** | `app/db.php`, `paginas/devolucion.php`, `paginas/prestamos.php` |
| `RF-17` (ant.) | Registro automático de responsable, fecha y hora en circulación | **RF-33, RF-37** | `paginas/prestamo_nuevo.php`, `paginas/devolucion.php`, `paginas/historial.php`, `01_estructura.sql` |
| `RF-18` (ant.) | Préstamos activos e historial general y propio | **RF-10, RF-11, RF-17, RF-18, RF-20, RF-41** | `app/permisos.php`, `paginas/prestamos.php`, `paginas/historial.php`, `paginas/mis_prestamos.php` |
| `RF-19` (ant.) | Alertas de préstamos vencidos, próximos a vencer y lectores pendientes | **RF-19, RF-39** | `index.php`, `app/permisos.php`, `paginas/alertas.php` |
| `RF-20` (ant.) | Generación y exportación de reportes (Excel/PDF/CSV) | **RF-57** | `index.php`, `app/reportes.php`, `paginas/reportes.php` |
| `RF-21` (ant.) | Importación masiva del catálogo desde Excel/CSV | **RF-52** | `index.php`, `app/catalogo.php`, `paginas/importar.php`, `paginas/plantilla.php` |
| *(sin código ant.)* | Edición de perfil propio del personal (`cambiar_clave.php`) | **RF-45** | `paginas/cambiar_clave.php` |
| *(sin código ant.)* | Panel de control con indicadores y gráficos (`vistas/panel.php`) | **RF-18, RF-56** | `paginas/vistas/panel.php` |
| *(sin código ant.)* | Reposición de libro perdido (`reposicion.php`) | **RF-40** | `paginas/reposicion.php` |
| *(sin código ant.)* | Aplicación web instalable PWA (`manifest.webmanifest`, `service-worker.js`) | **RF-67** | `manifest.webmanifest`, `service-worker.js`, `app/vista.php`, `app/arranque_pwa.php` |

---

## 4. Discrepancias Verificadas entre Requisitos Oficiales y Código Actual

Durante la auditoría del código fuente y el esquema de BD (`01_estructura.sql`) se verificaron las siguientes discrepancias relevantes que deben mantenerse visibles para el equipo y el Product Owner:

1. **Subsistema de textos anuales (`RF-58` a `RF-66`) no implementado:** no existen tablas de asignaturas anuales, asignaciones pendientes ni historial de actas en `01_estructura.sql`, ni páginas asociadas en `public_html/paginas/`. Solo existe el indicador genérico `tipos_material.hasta_fin_periodo` que sugiere la fecha `fin_periodo_academico` en préstamos ordinarios. Quedan marcados como **Fuera de alcance / backlog**.
2. **Bitácora administrativa general (`RF-42`) sin cobertura:** no existe una tabla de auditoría general de acciones del sistema ni pantalla de bitácora en el panel de Administración.
3. **Permisos del rol Auxiliar más amplios que el enunciado (`RF-17`, `RF-19`, `RF-22`, `RF-24`–`RF-26`, `RF-41`):** en `public_html/app/permisos.php`, el Auxiliar tiene `historial.general` (ve el historial de todos los lectores, no solo sus propias operaciones como dice `RF-41`), `alertas.ver`, `catalogo.gestionar`, `prestamos.gestionar` y `prestamos.renovar` (confirma operaciones directamente sin aprobación adicional de la Bibliotecaria como sugiere `RF-22`).
4. **Acceso del Administrador al catálogo (`RF-12`, `RF-13`):** el rol `admin` no posee `catalogo.consultar` en `PERMISOS` (el catálogo se habilita a `bibliotecaria`, `auxiliar` y `lector`).
5. **Matriz de permisos no editable desde UI (`RF-07`):** `paginas/roles.php` es de solo lectura; los permisos residen en la constante `PERMISOS` en código.
6. **Ausencia de `area_academica` para docentes (`RF-08`, `RF-10`, `RF-15`):** la tabla `usuarios` solo posee `grado` y `seccion` (que se limpian cuando `tipo_lector = 'docente'`).
7. **Falta de reporte independiente de reposiciones (`RF-40`):** las reposiciones se registran y aparecen en `historial.php` y como conteo en el resumen mensual, pero no existe un tipo de reporte específico en `app/reportes.php`.
8. **Lista unificada de movimientos recientes en el panel (`RF-18`, `RF-20`):** el panel muestra los 6 préstamos activos más próximos a vencer y métricas de inventario, pero no un feed unificado de movimientos recientes (estos se consultan por separado en `historial.php` y en cada ficha `material_ver.php`).

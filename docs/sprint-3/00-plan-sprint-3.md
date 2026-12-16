# Plan del Sprint 3 — Infraestructura, Arquitectura Tecnológica, Modelo C4 y Despliegue en Producción

**Proyecto:** Refactorización a Clean Architecture — Sistema de Gestión Bibliotecaria (I.E.P. San Juan, Ayacucho)  
**Rama de trabajo:** `refactor/clean-architecture-speckit`  
**Sprint:** Sprint 3 (Duración: 1 semana — del 29/12/2026 al 04/01/2027)  
**Metodología:** Scrum adaptado + *Specification-Driven Development* (Spec Kit)

---

## 1. Objetivo del Sprint

Formalizar la arquitectura tecnológica, el diseño de infraestructura y despliegue en el alojamiento productivo **cPanel (tema Jupiter)** de la I.E.P. San Juan (`ares.servidoraweb.net:2083`), la documentación arquitectónica completa bajo el **Modelo C4 (niveles 1 a 4)** fiel al código refactorizado en Clean Architecture, y el **manual de operación, respaldo y mantenimiento** para garantizar un paso a producción seguro, repetible y sin pérdida de datos.

---

## 2. Alcance del Sprint

### Incluido en el Sprint 3
- Especificación detallada del **stack tecnológico** real de producción y de QA local (Frontend PWA/HTML5/CSS3/JS vanilla, Backend PHP 8.1+ PSR-4 sin framework ni Composer en producción, MySQL/MariaDB InnoDB `utf8mb4`, Apache + cPanel Jupiter + phpMyAdmin, Spec Kit, PHPUnit 11.5, PHPDBG, OpenAPI 3.0.3 / Swagger UI y k6).
- Inventario y diseño de **servidores y componentes de despliegue**: topología de carpetas fuera de `public_html`, endurecimiento `.htaccess` y cookies `BIBSJ`, permisos POSIX, gestión de secretos, guía paso a paso de despliegue en cPanel Jupiter, importación en phpMyAdmin, verificación post-despliegue y plan de rollback.
- Documentación completa del **Modelo C4** en 4 niveles (`Contexto`, `Contenedores`, `Componentes` y `Código`) trazada directamente contra los archivos reales de `src/Domain`, `src/Application`, `src/Infrastructure`, `src/Presentation`, `bootstrap/`, `templates/` y `public_html/`.
- Elaboración del **Manual de Operación y Mantenimiento**: checklist de puesta en producción, monitoreo (`/api.php/v1/health` y registros de cPanel), política de respaldos MySQL, rotación de credenciales y saneamiento previo (eliminación de `Ingreso.txt`), actualización anual del padrón de 910 estudiantes y catálogo bibliográfico, y actualizaciones sin pérdida de datos.

### Fuera del alcance del Sprint 3
- Cambios funcionales al código fuente PHP, JS o CSS (congelados tras la refactorización y verificación automatizada del Sprint 2).
- Modificaciones a los artefactos de línea base del Sprint 1 (`docs/sprint-1/`).
- Ejecución directa de cambios destructivos sobre el servidor productivo sin aprobación de la ventana de mantenimiento institucional.
- Implementación de requisitos del backlog futuro (`RF-42` bitácora administrativa general y `RF-58`..`RF-66` textos escolares anuales por asignatura).

---

## 3. Roles Scrum

| Rol Scrum | Responsabilidad en el Sprint 3 |
|---|---|
| **Product Owner (Dirección / Bibliotecaria)** | Aprueba la ventana de mantenimiento, valida el checklist de salida a producción y coordina la carga anual del padrón y catálogo. |
| **Scrum Master / Arquitecto de Infraestructura y Despliegue** | Diseña la arquitectura tecnológica, topología cPanel, diagramas C4 (niveles 1–4) y procedimientos de operación, respaldo y rollback. |
| **Administrador de Plataforma (cPanel / DBA)** | Provisiona la base de datos MySQL en cPanel Jupiter, aplica permisos de archivos, configura correo institucional y AutoSSL, y ejecuta respaldos en phpMyAdmin. |
| **Equipo de Desarrollo / QA** | Verifica la coincidencia entre el paquete de despliegue, los umbrales de pruebas PHPUnit/k6 y el contrato OpenAPI 3.0.3 (`/api.php/v1/docs`). |

---

## 4. Backlog del Sprint 3

Escala de estimación: Fibonacci (1, 2, 3, 5, 8 puntos de historia). **Total comprometido:** 29 puntos.

| ID | Historia / Tarea | Entregable | Prioridad | Puntos | Estado |
|---|---|---|---|---:|---|
| S3-01 | Definir el plan del Sprint 3, alcance operativo, matriz de riesgos de despliegue y Definition of Done. | `docs/sprint-3/00-plan-sprint-3.md` | P1 | 3 | Completado |
| S3-02 | Documentar la arquitectura tecnológica completa por capas físicas, protocolos, extensiones PHP y herramientas de calidad. | `docs/sprint-3/01-arquitectura-tecnologica.md` | P1 | 5 | Completado |
| S3-03 | Especificar servidores productivos/QA, empaquetado de despliegue en cPanel Jupiter, seguridad `.htaccess`/permisos y guía paso a paso con rollback. | `docs/sprint-3/02-servidores-y-componentes-despliegue.md` | P1 | 8 | Completado |
| S3-04 | Elaborar la documentación completa del Modelo C4 (Niveles 1, 2, 3 y 4) fiel a las clases reales de Clean Architecture. | `docs/sprint-3/03-documentacion-c4.md` | P1 | 8 | Completado |
| S3-05 | Redactar el manual de operación y mantenimiento (monitoreo, respaldos, rotación de credenciales, actualización anual de padrón/catálogo y actualización sin pérdida de datos). | `docs/sprint-3/04-manual-operacion-y-mantenimiento.md` | P1 | 5 | Completado |

---

## 5. Cronograma del Sprint 3

| Día | Fecha | Actividades principales | Entregables parciales |
|---|---|---|---|
| Día 1 | 29/12/2026 | Auditoría de infraestructura objetivo (`ares.servidoraweb.net:2083`), verificación de `bootstrap/`, `config/config.example.php`, `public_html/.htaccess` y `base_de_datos/sql/01_estructura.sql`. | Planificación y matriz de riesgos (`00-plan-sprint-3.md`) |
| Día 2 | 30/12/2026 | Definición del stack tecnológico, requisitos de extensiones PHP y diagrama de arquitectura tecnológica por capas físicas y protocolos. | `01-arquitectura-tecnologica.md` |
| Día 3 | 31/12/2026 | Diseño de topología de carpetas cPanel (docroot vs. fuera de docroot), matriz de permisos POSIX y endurecimiento Apache/sesiones. | Borrador de `02-servidores-y-componentes-despliegue.md` |
| Día 4 | 01/01/2027 | Redacción de guía de despliegue paso a paso en cPanel Jupiter, importación en phpMyAdmin, verificación post-despliegue y plan de rollback. | Cierre de `02-servidores-y-componentes-despliegue.md` |
| Día 5 | 02/01/2027 | Modelado C4 Nivel 1 (Contexto), Nivel 2 (Contenedores) y Nivel 3 (Componentes) verificado contra `src/` y `bootstrap/container.php`. | Niveles 1–3 de `03-documentacion-c4.md` |
| Día 6 | 03/01/2027 | Modelado C4 Nivel 4 (`classDiagram` del núcleo de Circulación) y redacción del manual de operación y mantenimiento. | Cierre de `03-documentacion-c4.md` y `04-manual-operacion-y-mantenimiento.md` |
| Día 7 | 04/01/2027 | Revisión integral de consistencia técnica, validación de sintaxis Mermaid, auditoría de cero secretos/tokens expuestos y retrospectiva. | Paquete completo de Sprint 3 |

---

## 6. Riesgos de Despliegue y Mitigaciones

| ID | Riesgo | Probabilidad | Impacto | Mitigación operativa |
|---|---|---|---|---|
| **R-01** | Exposición accidental de `config/config.php`, `Ingreso.txt`, respaldos `.sql` o archivos `.zip` dentro de `public_html/`. | Media | Crítico | Ubicar `config/config.php` fuera de `public_html` (permisos `0600`), mantener `public_html/.htaccess` y `public_html/config/.htaccess` (`Require all denied`), excluir archivos sensibles del paquete de despliegue y eliminar `Ingreso.txt` antes de producción. |
| **R-02** | Pérdida de datos históricos de préstamos o usuarios al ejecutar `01_estructura.sql` sobre una base existente (contiene sentencias `DROP TABLE IF EXISTS`). | Media | Crítico | Ejecutar `01_estructura.sql` **únicamente** en instalaciones limpias; en actualizaciones sobre producción, tomar respaldo completo desde cPanel/phpMyAdmin y aplicar solo scripts incrementales sin `DROP TABLE`. |
| **R-03** | Incompatibilidad de rutas (`$raizProyecto = dirname(__DIR__)`) al desplegar el núcleo en una carpeta dedicada (`/home/<usuario>/biblioteca/`) o en un subdominio. | Media | Alto | Documentar ambos esquemas de carpetas y el ajuste exacto de `$raizProyecto` en `public_html/index.php` y `public_html/api.php`, verificando de inmediato `/api.php/v1/health`. |
| **R-04** | Extensión PHP `zip` o `mbstring` deshabilitada en cPanel, bloqueando la lectura/exportación nativa de `.xlsx`. | Baja | Medio | Verificar extensiones en **cPanel → Seleccionar versión de PHP** antes de la puesta en marcha; el sistema mantiene respaldo automático en formato CSV (`SpreadsheetService`). |
| **R-05** | Agotamiento de `max_execution_time` de PHP durante la importación masiva del padrón escolar (910 estudiantes) por el cálculo de hashes `bcrypt`. | Alta | Medio | Mantener el procedimiento validado en `docs/CARGA-PADRON-Y-CATALOGO-CPANEL.md`: dividir el padrón en 19 lotes (18 de 50 alumnos y 1 de 10) con validación previa por lote. |
| **R-06** | Correos de recuperación de contraseña (`RF-05`) rechazados o marcados como spam por falta de SPF/DKIM o remitente no autorizado. | Media | Medio | Configurar `correo_remitente` con cuenta institucional real (`no-responder@iesanjuan.edu.pe`) en cPanel, verificar registros SPF/DKIM en **Entregabilidad de correo electrónico** y probar el flujo antes de liberar. |
| **R-07** | Caché del Service Worker (`biblioteca-san-juan-shell-v4`) sirviendo CSS/JS obsoletos tras una actualización. | Media | Bajo | Incrementar el nombre de constante `CACHE` y los parámetros `?v=...` en `public_html/service-worker.js` y `templates/layout/` en cada nueva versión publicada. |
| **R-08** | Documentación o capturas con tokens efímeros de sesión cPanel (`cpsess...`) o credenciales reales. | Baja | Alto | Política estricta de higiene documental: citar únicamente el host `ares.servidoraweb.net:2083` y valores de ejemplo sanitizados (`CAMBIE_ESTA_CLAVE`). |

---

## 7. Definition of Done (DoD)

Un entregable del Sprint 3 se considera **terminado** cuando cumple todos los criterios siguientes:

1. Redactado íntegramente en español técnico claro, en formato Markdown GFM sin errores de estructura ni enlaces rotos.
2. Alineado al 100 % con el código refactorizado en la rama `refactor/clean-architecture-speckit`: rutas exactas de `src/`, `templates/`, `bootstrap/`, `config/`, `public_html/` y `base_de_datos/sql/01_estructura.sql`, y sin referencias al código legado eliminado (`public_html/app/`, `public_html/paginas/`).
3. Todos los diagramas Mermaid emplean estrictamente tipos soportados (`flowchart TB`, `flowchart LR`, `classDiagram`), sin etiquetas HTML en los rótulos y con comillas dobles en cualquier texto con paréntesis, corchetes, dos puntos o barras.
4. Los 4 niveles del Modelo C4 son coherentes entre sí y con los ADRs del Sprint 1 (`ADR-001` a `ADR-004`).
5. Los procedimientos de despliegue, respaldo, restauración y operación están redactados paso a paso para **cPanel (tema Jupiter)** y **phpMyAdmin**, permitiendo ejecución directa por el administrador institucional.
6. Cero exposición de credenciales reales, contraseñas de base de datos, contenido de `Ingreso.txt` ni tokens de sesión `cpsess`.
7. No se modificó ningún archivo PHP/JS/CSS ni la documentación cerrada de `docs/sprint-1/`.

---

## 8. Resultado y Retrospectiva Breve

### Resultado del Sprint
- **Velocidad alcanzada:** 29 / 29 puntos (100 % del backlog comprometido).
- **Entregables verificados:** 5 documentos completos en `docs/sprint-3/` (`00-plan-sprint-3.md`, `01-arquitectura-tecnologica.md`, `02-servidores-y-componentes-despliegue.md`, `03-documentacion-c4.md`, `04-manual-operacion-y-mantenimiento.md`).
- **Alineación alcanzada:** todos los diagramas C4 y los guiones de despliegue reflejan las 4 capas de Clean Architecture, los 6 módulos de aplicación (36 clases de caso de uso + 10 puertos), los 9 repositorios PDO, los 9 controladores Web, los endpoints REST v1 + Swagger UI y la seguridad de hosting compartido cPanel.

### Retrospectiva
- **Qué funcionó bien:** inspeccionar directamente `bootstrap/container.php`, `public_html/.htaccess`, `public_html/index.php`, `public_html/api.php`, `AppConfig.php` y `PdoConnectionFactory.php` garantizó que las instrucciones de despliegue y los diagramas C4 coincidan exactamente con la implementación real (incluyendo la diferencia entre la carpeta estándar `dirname(__DIR__)` y la variante `/home/<usuario>/biblioteca/`).
- **Qué observar en producción:** monitorear el comportamiento real de `PhpNativeMailer` en `ares.servidoraweb.net` y confirmar la rotación de la clave inicial del administrador (`admin@iesanjuan.edu.pe`) y la eliminación definitiva de archivos temporales (`Ingreso.txt`, `*.zip`) antes de abrir el servicio a los 910 estudiantes.
- **Siguiente paso operativo:** ejecutar el checklist de puesta en producción del [Manual de Operación y Mantenimiento](04-manual-operacion-y-mantenimiento.md) en la ventana acordada con la Dirección de la I.E.P. San Juan.

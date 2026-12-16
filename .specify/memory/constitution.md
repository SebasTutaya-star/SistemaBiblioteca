# Constitución del Sistema de Gestión Bibliotecaria — I.E.P. San Juan

## Principios Fundamentales

### I. Arquitectura Limpia y Regla de Dependencias (NO NEGOCIABLE)
El núcleo de negocio del sistema (`Biblioteca\Domain` y `Biblioteca\Application`) es completamente independiente de marcos de trabajo, base de datos, sesiones HTTP, correo electrónico y mecanismos de presentación. Las dependencias apuntan estrictamente hacia adentro: `Presentation` e `Infrastructure` dependen de `Application` y `Domain`; `Application` depende únicamente de `Domain`; `Domain` no importa ninguna clase externa ni extensiones de infraestructura (`PDO`, `$_SESSION`, `$_POST`, `$_GET`, `mail()`). Se exige **0 dependencias salientes** desde `src/Domain` hacia `src/Infrastructure` o `src/Presentation`, verificables automáticamente mediante pruebas de arquitectura.

### II. Entrega Dual sobre los Mismos Casos de Uso
Toda funcionalidad del sistema se modela una sola vez como caso de uso en `Biblioteca\Application` (patrón *Use Case / Command Handler* con DTO de entrada y salida, más consultas de lectura en CQRS ligero) y se expone simultáneamente a través de dos mecanismos de entrega desacoplados en `Biblioteca\Presentation`:
1. **Web SSR** (`public_html/index.php` + `templates/`), preservando la identidad visual institucional de la I.E.P. San Juan, la accesibilidad y las rutas compatibles.
2. **API REST JSON v1** (`public_html/api.php/v1/...`), documentada con OpenAPI 3.0 / Swagger UI, con respuestas JSON homogéneas y códigos de estado HTTP semánticos.

Ningún controlador (Web o API) contiene consultas SQL ni reglas de negocio directas.

### III. Desarrollo Guiado por Especificaciones y Pruebas (SDD + Testing)
Ningún cambio funcional o refactorización se considera completo sin especificación vigente en `specs/` (formato Spec Kit) y sin verificación automatizada en `tests/`:
- **Pruebas unitarias** (`tests/Unit/`) obligatorias para entidades, objetos de valor, políticas de dominio y casos de uso usando dobles en memoria (sin BD ni red).
- **Pruebas de integración** (`tests/Integration/`) para repositorios PDO/MySQL, transacciones (`FOR UPDATE`), endpoints REST y controladores Web.
- **Umbral de calidad**: cobertura de código $\ge 80\,\%$ en `src/Domain` + `src/Application`, y 100 % de pruebas en verde antes de cerrar cada sprint.

### IV. Seguridad y Trazabilidad por Diseño
El sistema atiende datos personales de menores de edad y personal educativo de la I.E.P. San Juan; por ello la seguridad es obligatoria en cada capa:
- Contraseñas almacenadas únicamente con `password_hash(..., PASSWORD_DEFAULT)` (bcrypt) y verificadas con tiempo constante (`password_verify`).
- Bloqueo temporal por fuerza bruta (5 intentos fallidos → 10 minutos de bloqueo) y cambio obligatorio de contraseña inicial (DNI) cuando esté habilitado.
- Protección CSRF obligatoria en toda mutación Web SSR (`hash_equals`), escape estricto de salida HTML (`ENT_QUOTES`, UTF-8) contra XSS y consultas preparadas PDO con `ATTR_EMULATE_PREPARES => false` contra inyección SQL.
- Autorización verificada siempre en el servidor por permiso explícito, nunca solo ocultando controles en la interfaz.
- Invariantes de inventario y circulación protegidas con transacciones atómicas y bloqueo pesimista (`SELECT ... FOR UPDATE`), conservando la trazabilidad del responsable y la fecha/hora (`America/Lima`, UTC-5) en cada préstamo, devolución, renovación, reposición y movimiento de inventario.

### V. Simplicidad Operativa y Portabilidad en cPanel
El sistema debe operar sin fricción en alojamiento compartido cPanel (interfaz Jupiter, PHP 8.x + MySQL/MariaDB + phpMyAdmin):
- **Cero dependencias de terceros en producción**: el código bajo `src/`, `templates/`, `bootstrap/` y `public_html/` funciona con un autoloader PSR-4 propio (`bootstrap/autoload.php`) y bibliotecas nativas (exportadores XLSX/PDF/CSV sin librerías externas). Composer y PHPUnit son opcionales y exclusivos de desarrollo/CI.
- Separación física del árbol público: `public_html/` expone únicamente `index.php`, `api.php`, `assets/`, `manifest.webmanifest`, `service-worker.js` y configuraciones mínimas; el núcleo (`src/`, `templates/`, `bootstrap/`, `config/`) permanece desacoplado y fuera de exposición directa.
- Compatibilidad estricta con el esquema MySQL/MariaDB institucional existente (`01_estructura.sql`) sin romper historiales de lectores ni del inventario.

### VI. Estándares de Código, Idioma y Documentación Viva
- Código PHP 8 con `declare(strict_types=1);`, tipado estricto y adherencia a **PSR-1**, **PSR-4** (namespace raíz `Biblioteca\`) y **PSR-12**.
- Idioma del proyecto: **español** para documentación, especificaciones, mensajes de usuario, nombres de casos de uso y entidades del dominio ubicuo (módulos: `Cuentas`, `Administracion`, `Catalogo`, `Circulacion`, `Consultas`, `Configuracion`).
- La numeración oficial de requisitos funcionales corresponde al documento consolidado (`RF-01` a `RF-67`), manteniendo trazabilidad explícita con casos de uso (`CU-01` a `CU-29`), reglas de negocio (`RN-01` en adelante) y especificaciones (`specs/001` a `specs/007`).

## Restricciones Tecnológicas y Operativas

- **Entorno objetivo de producción**: hosting compartido cPanel (`ares.servidoraweb.net:2083`), PHP 8.x con extensiones estándar (`pdo_mysql`, `mbstring`, `openssl`, `json`; `zip` recomendada con alternativa CSV), MySQL 5.7+ / MariaDB 10.3+ administrado mediante phpMyAdmin.
- **Zona horaria y codificación**: `America/Lima` (UTC-5) tanto en PHP como en la sesión MySQL (`SET time_zone = '-05:00'`); codificación `UTF-8` / `utf8mb4_unicode_ci` en toda la pila.
- **Privacidad y secretos**: las credenciales de producción (`config/config.php` o equivalente) jamás se versionan en Git ni se reproducen en documentación, logs ni pruebas.
- **Rendimiento y accesibilidad**: tiempo de respuesta `p95 < 800 ms` y tasa de error `< 1 %` bajo prueba de carga (k6); interfaz conforme a **WCAG 2.1 nivel AA**, diseño adaptable (escritorio, tablet y móvil) y soporte de instalación PWA sin almacenar datos privados en caché offline.
- **Alcance de la versión actual**: los requisitos `RF-58` a `RF-66` (gestión de textos anuales por asignatura y actas históricas) y `RF-42` (bitácora administrativa general) quedan registrados como *backlog* fuera del alcance de esta refactorización hasta aprobación institucional de cambios de esquema.

## Flujo de Trabajo y Compuertas de Calidad

1. **Especificación primero**: cada módulo cuenta con su especificación en `specs/00X-<modulo>/spec.md`, revisada contra requisitos consolidados y reglas de negocio verificadas en código.
2. **Planificación y diseño**: decisiones arquitectónicas documentadas mediante ADR en `docs/sprint-1/07-estilos-arquitectonicos.md` y diseño detallado por sprint.
3. **Implementación por capas**: se construye desde `Domain` → `Application` → `Infrastructure` → `Presentation`, con inyección de dependencias cableada únicamente en `bootstrap/`.
4. **Compuertas de verificación (Quality Gates)** antes de cerrar cada sprint:
   - Pruebas unitarias y de integración en verde (`phpunit`).
   - Cobertura $\ge 80\,\%$ en `src/Domain` y `src/Application`.
   - Verificación automatizada de la regla de dependencias (0 referencias de `Domain` a `Infrastructure`/`Presentation`).
   - Revisión estática de estilo PSR-12 y ausencia de vulnerabilidades OWASP Top 10 aplicables.
   - Validación de carga (k6) y despliegue en entorno de pruebas/cPanel en el Sprint 2 y Sprint 3.

## Gobernanza

Esta Constitución prevalece sobre convenciones informales y prácticas heredadas del código legado.

- **Cumplimiento**: toda revisión de código, pull request o cierre de sprint debe verificar explícitamente el cumplimiento de los Principios I a VI.
- **Excepciones**: cualquier desviación temporal (por ejemplo, compatibilidad transitoria con un punto de entrada heredado) debe justificarse por escrito en un ADR o nota de deuda técnica con fecha de retiro.
- **Enmiendas**: toda modificación a esta Constitución requiere actualización del número de versión (versionado semántico `MAYOR.MENOR.PARCHE`), registro de la fecha de enmienda y sincronización de la trazabilidad en `docs/sprint-1/05-trazabilidad.md`.

**Version**: 1.0.0 | **Ratified**: 2026-12-15 | **Last Amended**: 2026-12-15

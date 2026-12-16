# Criterios de Calidad del Producto Software (ISO/IEC 25010)

Este documento define el modelo de calidad aplicable a la refactorización del **Sistema de Gestión Bibliotecaria — I.E.P. San Juan**, basado en las **8 características de calidad del producto software** establecidas por la norma **ISO/IEC 25010**, junto con métricas objetivas, umbrales de aceptación obligatorios y el plan de medición a ejecutar en el Sprint 2.

---

## 1. Matriz de Calidad ISO/IEC 25010

| # | Característica ISO/IEC 25010 | Subcaracterísticas prioritarias | Métrica verificable | Umbral obligatorio | Método / Herramienta de medición (Sprint 2) |
|---|---|---|---|---|---|
| **1** | **Adecuación funcional** | Completitud, corrección y pertinencia funcional | Porcentaje de casos de uso en alcance (`CU-01`..`CU-29`) implementados y validados contra criterios de aceptación de `specs/001..007` | **100 %** de `CU-01`..`CU-29` en verde; **100 %** de reglas `RN-01`..`RN-42` cubiertas por pruebas | PHPUnit (`tests/Unit` + `tests/Integration`) + revisión de matriz [05-trazabilidad.md](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/docs/sprint-1/05-trazabilidad.md) |
| **2** | **Eficiencia de desempeño** | Comportamiento temporal y utilización de recursos | Latencia `p95` y tasa de errores bajo concurrencia (catálogo, búsqueda, préstamo, consultas, API REST v1) | **`p95 < 800 ms`** y tasa de error **`< 1 %`** bajo carga sostenida (20–50 usuarios virtuales) | **k6** ejecutado contra entorno local/pruebas con Web SSR y `/api.php/v1/` |
| **3** | **Compatibilidad** | Coexistencia e interoperabilidad | Cumplimiento de contrato OpenAPI 3.0 en API REST v1 y compatibilidad con el esquema MySQL vigente (`01_estructura.sql`) | **100 %** de endpoints v1 conformes al esquema OpenAPI 3.0; **0** cambios destructivos en tablas existentes | Validación OpenAPI 3.0 + `tests/Integration/ApiV1ContractTest.php` |
| **4** | **Usabilidad** | Operabilidad, accesibilidad y estética de interfaz | Conformidad **WCAG 2.1 nivel AA**, ausencia de desbordamiento horizontal en viewports `320..1920 px` y coherencia visual Stitch | **0** errores críticos WCAG 2.1 AA (Lighthouse Accessibility ≥ 90); **0** desbordamientos horizontales | Auditoría automatizada (Lighthouse / axe-core) + verificación responsiva en escritorio y móvil |
| **5** | **Fiabilidad** | Madurez, tolerancia a fallos y recuperabilidad | Integridad transaccional ante concurrencia (último ejemplar, doble devolución/reposición) y manejo controlado de errores | **0** sobrepréstamos (`disponibles < 0`), **0** dobles devoluciones, **0** trazas PHP sin capturar en producción (`debug = false`) | Pruebas de integración con transacciones InnoDB + `FOR UPDATE` (`CirculacionConcurrenciaTest.php`) |
| **6** | **Seguridad** | Confidencialidad, integridad, autenticidad y responsabilidad | Cumplimiento de controles **OWASP Top 10** relevantes (A01 Control de acceso, A02 Criptografía, A03 Inyección, A07 Autenticación), CSRF y ocultamiento de datos internos al lector | **0** hallazgos altos/críticos; **100 %** rutas con control de permisos en servidor; **100 %** mutaciones Web con CSRF; bcrypt + bloqueo 5 intentos / 10 min | Pruebas de seguridad (`SeguridadHttpTest.php`), revisión de consultas PDO preparadas y checklist OWASP |
| **7** | **Mantenibilidad** | Modularidad, reusabilidad, analizabilidad, modificabilidad y capacidad de prueba | Aislamiento de Clean Architecture, cobertura de pruebas en núcleo y conformidad con estándares PHP | **0 dependencias** de `src/Domain` hacia `Infrastructure`/`Presentation`/`PDO`/superglobales; cobertura **$\ge 80\,\%$** en `src/Domain` + `src/Application`; cumplimiento **PSR-1 / PSR-4 / PSR-12** | `DependencyRuleTest.php`, PHPUnit con Xdebug/PCOV (`--coverage-text`) y revisión PSR-12 (`php -l` / `phpcs`) |
| **8** | **Portabilidad** | Adaptabilidad e instalabilidad | Ejecución directa en cPanel compartido (PHP 8.x + MySQL/MariaDB) sin Composer ni librerías externas en producción; instalabilidad PWA | **0** dependencias `vendor/` en producción; arranque con `bootstrap/autoload.php`; fallback XLSX → CSV funcional; manifiesto PWA válido | Prueba de despliegue limpio sin `vendor/` + verificación de `manifest.webmanifest` y `service-worker.js` |

---

## 2. Detalle de Controles de Seguridad (OWASP Top 10 Aplicables)

| Categoría OWASP Top 10 (2021) | Riesgo concreto en el sistema escolar | Control verificado / exigido en la refactorización |
|---|---|---|
| **A01 — Broken Access Control** | Un lector accede a `usuarios`, `reglas`, `reportes` o a préstamos de otro alumno; o ve la ubicación física de libros. | Verificación obligatoria en servidor vía `Autorizacion` (`PERMISOS`); aislamiento estricto `lector_id = usuario_actual` en `ConsultarMisPrestamos`; eliminación de campos internos en DTO del lector (`RN-11`, `RN-22`). |
| **A02 — Cryptographic Failures** | Exposición de contraseñas o tokens de recuperación en BD o tráfico sin cifrar. | `password_hash(..., PASSWORD_DEFAULT)` (bcrypt) con rehash automático; tokens de recuperación almacenados únicamente como `SHA-256` (`recuperacion_clave.token_hash`); cookie `Secure` en HTTPS, `HttpOnly` y `SameSite=Lax`. |
| **A03 — Injection (SQLi / XSS / XXE)** | Inyección SQL en búsquedas, XSS en títulos/observaciones o XXE al importar archivos `.xlsx`. | PDO con `ATTR_EMULATE_PREPARES => false` y consultas parametrizadas (lista blanca en ordenamientos/campos); escape obligatorio con `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`; lectura XML con `LIBXML_NONET` en el lector `.xlsx`. |
| **A04 — Insecure Design** | Sobrepréstamo del último ejemplar, doble devolución o abuso de recuperación de clave. | Transacciones InnoDB con `SELECT ... FOR UPDATE`; doble confirmación atada a `material_id-lector_id`; límite de 1 solicitud/minuto y expiración de 1 hora en recuperación (`RN-07`, `RN-32`, `RN-33`, `RN-34`). |
| **A05 — Security Misconfiguration** | Exposición de `config.php`, stack traces en producción o caché de páginas autenticadas en PWA. | `config/` fuera de exposición pública; `display_errors = 0` cuando `debug = false`; *Service Worker* jamás cachea páginas autenticadas (`RN-42`). |
| **A07 — Identification and Authentication Failures** | Ataques de fuerza bruta, fijación de sesión o enumeración de correos institucionales. | Bloqueo temporal de 10 min tras 5 fallos (`RN-02`); `session_regenerate_id(true)` en login y cambio de clave; respuesta genérica y `password_verify` en tiempo constante (`RN-01`). |
| **CSRF (CWE-352)** | Ejecución forzada de préstamos, bajas o cambios de rol desde sitios externos. | Token aleatorio de 32 bytes verificado con `hash_equals()` en 100 % de mutaciones Web SSR; todas las acciones destructivas/mutantes viajan por `POST`. |

---

## 3. Estándares de Código y Arquitectura

- **PSR-1 (Estándar básico de codificación):** etiquetas `<?php`, UTF-8 sin BOM, clases en `StudlyCaps`, métodos en `camelCase`, constantes en `UPPER_SNAKE_CASE`.
- **PSR-4 (Autoloading):** namespace raíz `Biblioteca\` mapeado a `src/` mediante `bootstrap/autoload.php`, sin requerir Composer en producción.
- **PSR-12 (Guía de estilo extendida):** `declare(strict_types=1);` al inicio de cada archivo PHP de `src/`, indentación de 4 espacios, llaves en nueva línea para clases y métodos, tipado explícito en parámetros, propiedades y retornos.
- **Regla de dependencias de Clean Architecture:**
  - `src/Domain/**` → solo PHP estándar y `Biblioteca\Domain\*`. **Prohibido:** `PDO`, `Biblioteca\Infrastructure\*`, `Biblioteca\Presentation\*`, `Biblioteca\Application\*`, `$_SESSION`, `$_POST`, `$_GET`, `$_SERVER`, `mail()`.
  - `src/Application/**` → solo `Biblioteca\Domain\*` y `Biblioteca\Application\*`. **Prohibido:** `PDO`, `Biblioteca\Infrastructure\*`, `Biblioteca\Presentation\*`, superglobales HTTP.
  - `src/Infrastructure/**` → implementa interfaces de `Domain` y puertos de `Application`.
  - `src/Presentation/**` → invoca únicamente casos de uso y DTOs de `Application` (y tipos de valor de `Domain` si aplica), sin SQL ni acceso directo a `PDO`.

---

## 4. Accesibilidad (WCAG 2.1 Nivel AA)

Requisitos concretos que debe conservar la capa `templates/` y `public_html/assets/`:
1. **Perceptible:** contraste mínimo `4.5:1` en texto normal y `3:1` en texto grande/componentes UI (paleta institucional `#1e3a8a`, `#00236f`, `#904d00` sobre `#f8f9ff`/`#ffffff`); textos alternativos (`alt`) en portadas e insignias; tablas de datos acompañando los gráficos del panel (`<details>`).
2. **Operable:** enlace de salto *"Ir al contenido"* (`.saltar-contenido`), navegación completa por teclado (incluidos diálogos modales del visor de imágenes y bienvenida), foco visible y respeto a `@media (prefers-reduced-motion: reduce)`.
3. **Comprensible:** `<html lang="es">`, etiquetas `<label>` vinculadas a cada control, mensajes de error inline asociados mediante `aria-invalid` y `aria-describedby` con `role="alert"`.
4. **Robusto:** HTML semántico (`<header>`, `<aside>`, `<main>`, `<nav>`, `<footer>`, `<dialog>`), atributos `aria-current="page"`, `aria-expanded` y `role="tablist"`/`role="tabpanel"`.

---

## 5. Protocolo de Medición y Compuertas del Sprint 2

Para aprobar el Sprint 2 deberán generarse y archivarse en `docs/sprint-2/` las siguientes evidencias objetivas:

| Compuerta | Comando / Proceso de verificación | Evidencia esperada |
|---|---|---|
| **G1 — Sintaxis y estilo** | `php -l` sobre todos los archivos de `src/`, `bootstrap/`, `public_html/` + revisión PSR-12 | 0 errores de sintaxis; reporte de cumplimiento PSR-12 |
| **G2 — Regla de dependencias** | Ejecución de `tests/Unit/Architecture/DependencyRuleTest.php` | 0 violaciones de capa en `src/Domain` y `src/Application` |
| **G3 — Pruebas y cobertura** | `phpunit --coverage-text` sobre `tests/Unit` y `tests/Integration` | 100 % pruebas en verde; cobertura `src/Domain + src/Application` **$\ge 80\,\%$** |
| **G4 — Rendimiento (k6)** | Script `k6` simulando login, búsqueda de catálogo, ficha, préstamos, alertas y API REST v1 | **`p95 < 800 ms`** y tasa de error **`< 1 %`** |
| **G5 — Seguridad y accesibilidad** | Suite `SeguridadHttpTest.php` + checklist OWASP + auditoría WCAG 2.1 AA | 0 fallos de autorización/CSRF/inyección; 0 errores críticos AA |
| **G6 — Portabilidad cPanel** | Arranque del proyecto sin directorio `vendor/` usando únicamente `bootstrap/autoload.php` | Web SSR + API REST v1 + exportaciones XLSX/PDF/CSV operativas |

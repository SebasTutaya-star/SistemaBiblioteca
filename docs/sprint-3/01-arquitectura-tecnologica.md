# Arquitectura Tecnológica

Este documento describe el stack tecnológico completo del **Sistema de Gestión Bibliotecaria — I.E.P. San Juan (Ayacucho)** en su versión refactorizada bajo **Clean Architecture en 4 capas**, las capas físicas y protocolos de comunicación, los requisitos de extensiones PHP y la matriz de compatibilidad entre el entorno productivo **cPanel** y el entorno local de QA.

---

## 1. Principios Tecnológicos

En coherencia con las decisiones arquitectónicas del Sprint 1 (`ADR-001` a `ADR-004` en [07-estilos-arquitectonicos.md](../sprint-1/07-estilos-arquitectonicos.md)):

1. **Cero dependencias de terceros en producción:** el servidor productivo ejecuta únicamente PHP 8.1+ estándar, sin carpeta `vendor/` ni necesidad de ejecutar Composer en el hosting compartido.
2. **Entrega dual sobre un único núcleo:** una misma base de casos de uso (`src/Application/`) y reglas de dominio (`src/Domain/`) atiende simultáneamente la interfaz **Web SSR** (`public_html/index.php`) y la **API REST JSON v1** (`public_html/api.php`).
3. **Portabilidad total en cPanel compartido:** todas las funciones críticas (autoloading PSR-4, lectura/escritura de Excel `.xlsx`/CSV, generación de PDF 1.4, envío de correos, gestión de sesiones y CSRF) usan bibliotecas nativas de PHP.
4. **Calidad verificable automatizada:** el aseguramiento de calidad (Spec Kit, PHPUnit 11.5, PHPDBG, OpenAPI 3.0.3 y k6) opera en desarrollo y QA sin añadir peso ni superficie de ataque al paquete de producción.

---

## 2. Stack Tecnológico por Capa

### 2.1 Capa de Presentación Cliente (Frontend y PWA)

| Tecnología / Artefacto | Detalle en el proyecto | Propósito |
|---|---|---|
| **HTML5 semántico (SSR)** | 29 plantillas PHP en `templates/` (`layout/`, `auth/`, `panel/`, `catalogo/`, `circulacion/`, `consultas/`, `configuracion/`, `administracion/`, `api/`) | Renderizado en servidor rápido, accesible y sin paso de compilación (*build*) Node.js. |
| **CSS3 (Rediseño Stitch)** | `public_html/assets/css/` (`fuentes.css`, `estilos.css`, `movimiento.css`, `catalogo-fotografico.css`, `bienvenida.css`, `pwa.css`) | Sistema visual responsivo escritorio/móvil con fuentes tipográficas locales `.woff2` (`assets/fonts/stitch-font-1..8.woff2`). |
| **JavaScript Vanilla (ES6+)** | `public_html/assets/js/` (`app.js`, `interfaz.js`, `movimiento.js`, `bienvenida.js`) | Interacciones dinámicas, autocompletado vía endpoints internos (`?p=api_buscar`, `?p=api_codigo`) y validaciones en cliente. |
| **Progressive Web App (PWA)** | `public_html/manifest.webmanifest`, `public_html/service-worker.js`, `public_html/assets/img/pwa/` (`icon-192.png`, `icon-512.png`, `icon-maskable-512.png`, `apple-touch-icon.png`) | Instalabilidad en móviles y escritorio; caché *shell-only* (`biblioteca-san-juan-shell-v4`) que nunca almacena páginas privadas con sesión. |
| **Catálogo Fotográfico Estático** | `public_html/assets/catalogo/catalogo.json` + subcarpetas `INV-2026-xxx/` con imágenes `.webp` | Carga rápida de portadas y contraportadas servidas directamente por Apache, resueltas por `JsonCatalogoFotosProvider`. |
| **Swagger UI 5** | `templates/api/swagger.php` (carga `swagger-ui-dist@5` y consume `api.php/v1/openapi.json`) | Explorador interactivo de la especificación OpenAPI 3.0.3 en `/api.php/v1/docs`. |

### 2.2 Capa de Aplicación y Backend (PHP 8.1+ Nativo)

| Componente | Implementación exacta | Función |
|---|---|---|
| **Runtime** | PHP `>= 8.1` con `declare(strict_types=1)` en todos los archivos | Tipado estricto, `readonly` properties, `enum` respaldados (`Rol`, `TipoLector`, `EstadoPrestamo`, `CondicionDevolucion`, `AccionEstadoMaterial`, `TipoMovimiento`). |
| **Autoloader PSR-4 propio** | `bootstrap/autoload.php` | Mapea `Biblioteca\` → `src/` y `Biblioteca\Tests\` → `tests/` sin depender de `vendor/autoload.php`. |
| **Raíz de Composición (DI)** | `bootstrap/container.php` (`Biblioteca\Bootstrap\Container`) | Ensambla configuración, conexión PDO, adaptadores, 9 repositorios, 36 clases de casos de uso, 9 controladores Web, `WebRouter` y `ApiRouter`. |
| **Puntos de entrada (Front Controllers)** | `public_html/index.php` (Web SSR) y `public_html/api.php` (API REST v1) | Controladores frontales delgados (< 26 líneas cada uno) que resuelven `$raizProyecto`, inician sesión y despachan la petición. |
| **Sesiones y CSRF** | `PhpSessionStore` (cookie `BIBSJ`, `HttpOnly`, `SameSite=Lax`, `Secure` en HTTPS) + `CsrfGuard` | Mitigación de secuestro de sesión, fijación de sesión (`session_regenerate_id(true)`) y falsificación de peticiones (CSRF). |
| **Seguridad de credenciales y tokens** | `NativePasswordHasher` (`password_hash` / `PASSWORD_DEFAULT` bcrypt) y `RandomTokenGenerator` (`random_bytes` + `hash('sha256', ...)`) | Almacenamiento seguro de contraseñas y tokens de recuperación de un solo uso (`RF-05`). |
| **Motor de hojas de cálculo** | `SpreadsheetService` + `XlsxReportExporter` | Lectura y escritura nativa de archivos Excel `.xlsx` (OOXML sobre `ZipArchive` + `SimpleXMLElement` con `LIBXML_NONET` contra XXE) y respaldo CSV UTF-8 con BOM. |
| **Generador PDF nativo** | `PdfTableDocument` + `PdfReportExporter` | Generación directa de documentos PDF 1.4 multipágina (A4 horizontal/vertical) sin librerías externas. |
| **Envío de correo** | `PhpNativeMailer` | Envío mediante `mail()` nativo de PHP con parámetro `-f` (envelope sender) y asunto MIME Base64 UTF-8. |
| **Reloj y zona horaria** | `SystemClock` + `date_default_timezone_set('America/Lima')` | Cálculo consistente de fechas locales del Perú (`UTC-05:00`), alineado con `SET time_zone = '-05:00'` en MySQL. |

### 2.3 Capa de Persistencia (Base de Datos Relacional)

| Característica | Valor configurado |
|---|---|
| **Motor SGBD** | MySQL 5.7+ / MariaDB 10.3+ (en cPanel producción y MariaDB 11.4.7 en QA local). |
| **Motor de almacenamiento** | `InnoDB` en las 8 tablas (soporte ACID, claves foráneas y bloqueo pesimista `SELECT ... FOR UPDATE`). |
| **Codificación y colación** | `utf8mb4` / `utf8mb4_unicode_ci` (soporte completo de tildes, `ñ` y caracteres Unicode). |
| **Conector y driver** | `PDO` (`ext-pdo`, `ext-pdo_mysql`) vía `PdoConnectionFactory`: `ERRMODE_EXCEPTION`, `FETCH_ASSOC`, `ATTR_EMULATE_PREPARES => false` (consultas preparadas nativas). |
| **Esquema canónico** | `base_de_datos/sql/01_estructura.sql` — **8 tablas:** `usuarios`, `recuperacion_clave`, `configuracion`, `tipos_material`, `materiales`, `movimientos_inventario`, `prestamos`, `renovaciones`. |
| **Gestión transaccional** | `PdoTransactionManager` (implementa `TransactionManagerInterface`), con transacciones anidadas seguras (`!$pdo->inTransaction()`) y `rollBack()` automático ante excepciones. |
| **Administración DBA** | **phpMyAdmin** integrado en cPanel Jupiter. |

### 2.4 Capa de Servidor Web y Alojamiento Productivo

| Elemento | Especificación |
|---|---|
| **Panel de administración** | **cPanel** (tema **Jupiter**) en `https://ares.servidoraweb.net:2083`. |
| **Servidor HTTP** | **Apache HTTP Server** con soporte `.htaccess` (`AllowOverride`), módulos `mod_headers` y `mod_authz_core`. |
| **Ejecución PHP** | PHP-FPM o LiteSpeed/LSAPI gestionado por cPanel (selector de versión PHP 8.1+). |
| **Cifrado de transporte** | **HTTPS / TLS 1.2–1.3** con certificado emitido y renovado automáticamente mediante **AutoSSL / Let's Encrypt** en cPanel. |
| **Correo saliente** | Servicio MTA local / SMTP de cPanel (`sendmail` invocado por `mail()`), remitente institucional `no-responder@iesanjuan.edu.pe`. |

### 2.5 Herramientas de Ingeniería, Calidad y Pruebas (Solo Desarrollo / QA)

| Herramienta | Ubicación / Uso | Objetivo |
|---|---|---|
| **Spec Kit (SDD)** | `.specify/memory/constitution.md`, `specs/001..007/spec.md` | Gobernanza de requisitos, historias priorizadas y criterios de aceptación trazables. |
| **Composer (dev)** | `composer.json` (`require-dev`) | Instalación exclusiva de `phpunit/phpunit:^11.5` en desarrollo/CI; nunca se sube `vendor/` a producción. |
| **PHPUnit 11.5** | `phpunit.xml` con 3 suites: `Unit` (`tests/Unit`), `Architecture` (`tests/Architecture`) e `Integration` (`tests/Integration`) | Verificación unitaria de dominio/casos de uso, regla de dependencias Clean Architecture y pruebas de integración contra MariaDB/API. |
| **PHPDBG** | `tests/PhpdbgCoverageExtension.php` + reportes en `artifacts/coverage/` (`clover.xml`, HTML) | Medición de cobertura de código sobre `src/` (`>= 80 %` en `Domain + Application`). |
| **OpenAPI 3.0.3 / Swagger UI** | `src/Presentation/Api/OpenApiSpecification.php`, `docs/openapi/openapi.json`, `/api.php/v1/docs` | Contrato formal de la API REST v1 y pruebas manuales/automatizadas de endpoints. |
| **Grafana k6** | `tests/k6/smoke.js` (5 VUs / 15 s) y `tests/k6/load.js` (rampa hasta 25 VUs / 40 s) | Pruebas de humo y carga HTTP verificando umbrales `http_req_failed < 1 %`, `p(95) < 800 ms` y `p(99) < 1500 ms`. |

---

## 3. Diagrama de Arquitectura Tecnológica (Capas Físicas y Protocolos)

```mermaid
flowchart TB
    subgraph CapaCliente["Capa Cliente (Dispositivos de Usuarios)"]
        Nav["Navegador Web Escritorio / Movil (HTML5 + CSS3 + JS Vanilla)"]
        SW["PWA Service Worker (biblioteca-san-juan-shell-v4 + Cache Storage)"]
        Nav <-->|"Eventos Fetch / Cache de Shell"| SW
    end

    subgraph CapaPerimetro["Capa Web y Perimetro (cPanel Jupiter — ares.servidoraweb.net)"]
        TLS["Terminacion TLS 1.2/1.3 (AutoSSL / Lets Encrypt)"]
        Apache["Apache HTTP Server (.htaccess: mod_headers + mod_authz_core)"]
        Assets["Recursos Estaticos (public_html/assets/: CSS, JS, WOFF2, WebP, catalogo.json)"]
        TLS -->|"HTTP interno"| Apache
        Apache -->|"Lectura directa de disco"| Assets
    end

    subgraph CapaApp["Capa de Aplicacion (Runtime PHP 8.1+ sin Framework — Fuera de Docroot)"]
        FrontWeb["Front Controller Web (public_html/index.php)"]
        FrontApi["Front Controller API (public_html/api.php)"]
        Boot["Raiz de Composicion (bootstrap/autoload.php + container.php)"]
        Pres["Presentacion (WebRouter, ApiRouter, 9 Controladores Web, OpenAPI 3.0.3, templates/)"]
        App["Aplicacion (36 Clases de Casos de Uso en 6 Modulos + 10 Puertos)"]
        Dom["Dominio Puro (Entidades, VOs, Enums, Politicas, Interfaces de Repositorio)"]
        Infra["Infraestructura (9 Repositorios PDO, TransactionManager, Export XLSX/PDF, Mailer, Clock)"]

        FrontWeb --> Boot
        FrontApi --> Boot
        Boot --> Pres
        Pres --> App
        App --> Dom
        Infra -.->|"Implementa puertos e interfaces"| Dom
        Infra -.->|"Implementa puertos"| App
    end

    subgraph CapaDatos["Capa de Datos y Servicios Auxiliares (Servidor cPanel)"]
        MySQL["MySQL / MariaDB InnoDB (localhost:3306, utf8mb4_unicode_ci, 8 tablas)"]
        PMA["phpMyAdmin (Interfaz Web DBA en cPanel :2083)"]
        SMTP["MTA / SMTP Institucional cPanel (mail() — no-responder@iesanjuan.edu.pe)"]
    end

    subgraph CapaQA["Entorno Local de Desarrollo y QA (Fuera de Produccion)"]
        DevQA["PHP 8.5 + PHPUnit 11.5 + PHPDBG + k6"]
        MariaQA["MariaDB 11.4.7 Local (127.0.0.1:3307)"]
        DevQA -->|"PDO TCP :3307"| MariaQA
    end

    Nav -->|"HTTPS :443 (HTML SSR / JSON REST / Cookie BIBSJ)"| TLS
    Apache -->|"PHP-FPM / LSAPI"| FrontWeb
    Apache -->|"PHP-FPM / LSAPI"| FrontApi
    Infra -->|"PDO TCP/Socket localhost:3306 (SQL preparado)"| MySQL
    Infra -->|"sendmail / SMTP local (RF-05)"| SMTP
    PMA -->|"TCP/Socket localhost:3306"| MySQL
    DevQA -.->|"Pruebas HTTP smoke/load (k6)"| FrontApi
```

---

## 4. Requisitos de Extensiones PHP y Directivas de Runtime

### 4.1 Extensiones PHP Requeridas y Recomendadas

| Extensión PHP | Criticidad | Uso en el sistema | Comportamiento si falta |
|---|---|---|---|
| `pdo` | **Obligatoria** | Capa base de acceso a datos (`PdoConnectionFactory`). | Error fatal al arrancar el contenedor. |
| `pdo_mysql` | **Obligatoria** | Driver MySQL/MariaDB con consultas preparadas nativas. | Error de conexión en `PdoConnectionFactory::crear()`. |
| `mbstring` | **Obligatoria** | `mb_internal_encoding('UTF-8')`, `mb_substr`, normalización de textos en español (`TextoNormalizador`). | Error fatal en `bootstrap/container.php`. |
| `zip` | **Recomendada (alta)** | Lectura/escritura nativa de archivos Excel `.xlsx` mediante `ZipArchive` (`SpreadsheetService`). | Degradación controlada: el sistema solicita usar formato `.csv` o habilitar `zip` en cPanel. |
| `simplexml` / `libxml` | **Obligatoria para `.xlsx`** | Parseo seguro de hojas OOXML (`xl/worksheets/sheet1.xml`, `LIBXML_NONET`). | Impide lectura de `.xlsx` (respaldo CSV sigue operativo). |
| `openssl` / CSPRNG | **Obligatoria** | Generación criptográfica `random_bytes()` (tokens CSRF y recuperación `RF-05`) y soporte TLS. | Falla en generación de tokens seguros. |
| `iconv` | **Recomendada** | Conversión `UTF-8` → `Windows-1252` en `PdfTableDocument::cp()`. | Fallback automático a `mb_convert_encoding()`. |
| `session` | **Obligatoria** | Manejo de sesiones de usuario (`PhpSessionStore`, cookie `BIBSJ`). | Impide autenticación Web y API. |
| `json` | **Obligatoria** | Serialización JSON de la API REST v1, `OpenApiSpecification` y lectura de `catalogo.json`. | Falla en API REST y catálogo fotográfico. |

### 4.2 Directivas `php.ini` Recomendadas en cPanel

| Directiva | Valor mínimo recomendado | Motivo técnico |
|---|---|---|
| `display_errors` | `Off` (`0`) | Forzado también en `Container` cuando `debug => false`; evita filtrar rutas o trazas en producción. |
| `log_errors` | `On` (`1`) | Registra excepciones y fallos de `PhpNativeMailer` en el `error_log` del alojamiento. |
| `memory_limit` | `128M` (óptimo `256M`) | Lectura/escritura de archivos `.xlsx` de importación de catálogo y exportación de reportes PDF/XLSX. |
| `max_execution_time` | `60` segundos | Margen seguro para importación por lotes de 50 alumnos (hash `bcrypt` por cuenta). |
| `upload_max_filesize` / `post_max_size` | `10M` / `12M` | Carga de planillas Excel del padrón escolar o del catálogo bibliográfico. |
| `date.timezone` | `America/Lima` | Consistente con `AppConfig::zonaHoraria()` y `SET time_zone = '-05:00'`. |

---

## 5. Matriz de Compatibilidad entre Entornos

| Dimensión | Producción (cPanel Jupiter) | Desarrollo / QA Local |
|---|---|---|
| **Sistema Operativo** | Linux (alojamiento compartido `ares.servidoraweb.net`) | Windows / Linux |
| **Servidor Web** | Apache HTTP Server + `.htaccess` | Servidor embebido PHP (`127.0.0.1:8080`) o Apache local |
| **Versión PHP** | PHP 8.1 / 8.2 / 8.3 (seleccionable en cPanel) | PHP 8.5 (compatible hacia atrás con `>= 8.1`) |
| **Base de Datos** | MySQL 5.7+ / MariaDB 10.3+ en `localhost:3306` | MariaDB 11.4.7 en `127.0.0.1:3307` |
| **Protocolo HTTP** | HTTPS obligatorio (AutoSSL / Let's Encrypt) | HTTP local (`Secure` de cookie se adapta dinámicamente vía `$request->esHttps()`) |
| **Correo (`RF-05`)** | MTA cPanel (`mail()` con `-fno-responder@iesanjuan.edu.pe`) | Desactivado o simulado mediante `InMemoryMailer` en pruebas |
| **Dependencias Composer** | Ninguna (`vendor/` excluido del despliegue) | `phpunit/phpunit ^11.5` solo en `require-dev` |
| **Pruebas de carga y cobertura** | Solo validación pasiva (`/api.php/v1/health`) | PHPUnit 11.5 + PHPDBG + Grafana k6 (`smoke.js` / `load.js`) |

# Diseño Arquitectónico de Alto Nivel

Este documento describe la arquitectura de alto nivel implementada en el **Sistema de Gestión Bibliotecaria — I.E.P. San Juan (Ayacucho)** durante el Sprint 2, materializando las decisiones formalizadas en [ADR-001 a ADR-004](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/docs/sprint-1/07-estilos-arquitectonicos.md) y la [Constitución del Proyecto](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/.specify/memory/constitution.md).

---

## 1. Visión General: Clean Architecture en 4 Capas

El sistema se organiza como un **monolito modular en PHP 8 estricto (`declare(strict_types=1);`)** sin frameworks ni dependencias de terceros en producción. Las responsabilidades se dividen en **4 capas concéntricas** con un autoloader PSR-4 propio ([bootstrap/autoload.php](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/bootstrap/autoload.php)) y una única **Raíz de Composición** ([bootstrap/container.php](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/bootstrap/container.php)).

| Capa | Ubicación | Archivos PHP | Responsabilidad principal | Dependencias permitidas |
|---|---|---:|---|---|
| **1. Dominio (`Domain`)** | `src/Domain/` | 42 | Entidades, Objetos de Valor (*Value Objects*), Enumeraciones, Políticas de negocio (`RN-01`..`RN-42`), Excepciones de dominio e Interfaces de repositorio. | Solo PHP 8 estándar y `Biblioteca\Domain\*`. **0 dependencias externas.** |
| **2. Aplicación (`Application`)** | `src/Application/` | 46 | 36 Casos de Uso (*Command/Query Handlers*) que orquestan entidades, políticas y transacciones, más 10 Puertos (`src/Application/Shared/Port/`). | `Biblioteca\Domain\*` y `Biblioteca\Application\*`. **Sin PDO ni HTTP.** |
| **3. Infraestructura (`Infrastructure`)** | `src/Infrastructure/` | 21 | Adaptadores concretos: 9 repositorios PDO/MySQL, gestor de transacciones, reloj `America/Lima`, hashing bcrypt, tokens aleatorios, mailer nativo, exportadores XLSX/PDF/CSV, lector JSON de fotografías y configuración. | `Domain`, `Application`, `PDO`, extensiones estándar PHP (`mbstring`, `openssl`, `zip`). |
| **4. Presentación (`Presentation`)** | `src/Presentation/` + `templates/` + `public_html/` | 18 (+ 29 plantillas) | Entrega dual: **Web SSR** (`WebRouter`, 9 controladores Web, `ViewRenderer`, `ViewHelper`, `templates/`) y **API REST JSON v1** (`ApiRouter`, `OpenApiSpecification`), más transporte HTTP (`Request`, `Response`, `PhpSessionStore`, `CsrfGuard`). | `Application`, `Domain` (solo DTOs/Entidades/Políticas de permisos/Excepciones) y `Presentation`. **Sin SQL.** |

---

## 2. Regla de Dependencias

La **Regla de Dependencias** (Principio I de la Constitución) impone que el acoplamiento en tiempo de código fuente apunte **estrictamente hacia el centro**:

- `Presentation` → `Application` → `Domain`
- `Infrastructure` → `Application` (puertos) y `Domain` (interfaces de repositorio y entidades)
- `Bootstrap` (`Container`) → único punto autorizado a conocer todas las capas para cablear implementaciones concretas con interfaces.
- **Prohibiciones absolutas verificadas por prueba automatizada** ([CleanArchitectureDependencyTest.php](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/tests/Architecture/CleanArchitectureDependencyTest.php)):
  - `src/Domain` no referencia `Application`, `Infrastructure`, `Presentation`, `Bootstrap`, `PDO` ni superglobales (`$_GET`, `$_POST`, `$_SESSION`, `$_SERVER`, `$_FILES`, `$GLOBALS`).
  - `src/Application` no referencia `Infrastructure`, `Presentation`, `Bootstrap`, `PDO` ni superglobales.
  - `templates/` no contiene sentencias SQL (`SELECT`, `INSERT`, `UPDATE`, `DELETE`) ni superglobales.
  - Los directorios procedimentales legados `public_html/app/` y `public_html/paginas/` fueron eliminados por completo.

---

## 3. Separación por Módulos (Contextos Delimitados)

El sistema divide sus 29 casos de uso funcionales (`CU-01`..`CU-29`, implementados mediante 36 clases de aplicación granulares) en **6 módulos de negocio** transversales a `Domain` y `Application`:

| Módulo | Propósito | Casos de uso en `src/Application/` | Entidades / Políticas clave en `src/Domain/` |
|---|---|---|---|
| **`Cuentas`** | Autenticación, cierre de sesión, cambio de clave, recuperación por token y perfil del personal (`specs/001`). | `IniciarSesion`, `CerrarSesion`, `CambiarClave`, `ActualizarPerfil`, `SolicitarRecuperacionClave`, `RestablecerClave` | `Usuario`, `TokenRecuperacion`, `Rol`, `TipoLector`, `PoliticaContrasena`, `PoliticaBloqueoAcceso` |
| **`Administracion`** | Gestión de usuarios, restablecimiento a DNI, padrón anual Excel/CSV y matriz RBAC (`specs/002`). | `ListarUsuarios`, `GuardarUsuario`, `CambiarEstadoUsuario`, `RestablecerClaveUsuario`, `PrevisualizarPadron`, `AplicarPadron`, `ConsultarMatrizPermisos` | Reutiliza `Usuario`, `Rol`, `TipoLector`, `Dni`, `CorreoInstitucional`, `PoliticaPermisos` |
| **`Catalogo`** | Búsqueda, ficha fotográfica, alta/edición, codificación, estados de stock e importación masiva (`specs/003`). | `BuscarMateriales`, `VerMaterial`, `GuardarMaterial`, `SugerirCodigo`, `VerificarCodigo`, `CambiarEstadoMaterial`, `PrevisualizarCatalogo`, `AplicarCatalogo`, `GenerarPlantillaImportacion` | `Material`, `TipoMaterial`, `MovimientoInventario`, `AccionEstadoMaterial`, `TipoMovimiento`, `PoliticaStockMaterial`, `ValidadorCodigoMaterial`, `GeneradorCodigoSugerido` |
| **`Circulacion`** | Préstamos con bloqueo `FOR UPDATE`, devoluciones, deterioros/pérdidas, renovaciones y reposiciones (`specs/004`). | `ListarPrestamos`, `RegistrarPrestamo`, `RegistrarDevolucion`, `RenovarPrestamo`, `RegistrarReposicion`, `BuscarParaCirculacion` | `Prestamo`, `Renovacion`, `EstadoPrestamo`, `CondicionDevolucion`, `PoliticaPrestamo`, `PoliticaRenovacion`, `CalculadoraVencimiento`, `SituacionLector`, `ResultadoValidacionPrestamo` |
| **`Consultas`** | Portal del lector, historial general, alertas en tiempo real, panel por rol y reportes exportables (`specs/005`). | `ConsultarMisPrestamos`, `ConsultarHistorial`, `ConsultarAlertas`, `GenerarReporte`, `ObtenerPanel` | Lecturas CQRS ligero vía `ConsultasReadRepositoryInterface` + estrategias `ReportExporterInterface` |
| **`Configuracion`** | Reglas globales de circulación, patrón de código y tipos de material con plazos (`specs/006`). | `ConsultarReglasPrestamo`, `ActualizarReglasPrestamo`, `GuardarTipoMaterial` | `ReglasPrestamoConfig`, `ConfiguracionRepositoryInterface`, `TipoMaterial` |
| **`Shared`** | Núcleo transversal de invariantes, seguridad y puertos compartidos. | 10 puertos en `src/Application/Shared/Port/` | `Dni`, `CorreoInstitucional`, `FechaCalendario`, `TextoNormalizador`, `PoliticaPermisos`, 5 excepciones de dominio |

---

## 4. Diagrama de Arquitectura de Alto Nivel (Capas y Módulos)

```mermaid
flowchart TB
    subgraph Public["Árbol Público (public_html/)"]
        Idx["index.php (Front Controller Web SSR)"]
        ApiEntry["api.php (Front Controller API REST v1)"]
        Pwa["PWA (manifest.webmanifest + service-worker.js + assets/)"]
    end

    subgraph Bootstrap["Raíz de Composición (bootstrap/)"]
        Auto["autoload.php (PSR-4 Biblioteca\\)"]
        Cont["Container (container.php — Inyección de Dependencias)"]
    end

    subgraph Presentation["Capa de Presentación (src/Presentation + templates/)"]
        WebR["WebRouter + 9 Controladores Web"]
        Views["ViewRenderer + ViewHelper + 29 Plantillas PHP"]
        ApiR["ApiRouter + OpenApiSpecification (OpenAPI 3.0.3)"]
        Http["Request + Response + PhpSessionStore + CsrfGuard"]
    end

    subgraph Application["Capa de Aplicación (src/Application — 36 Casos de Uso + 10 Puertos)"]
        ModCuentas["Cuentas (6 CU)"]
        ModAdmin["Administracion (7 CU)"]
        ModCat["Catalogo (9 CU)"]
        ModCirc["Circulacion (6 CU)"]
        ModCons["Consultas (5 CU)"]
        ModConf["Configuracion (3 CU)"]
        Ports["Puertos Shared (Clock, Tx, Hasher, Mailer, Spreadsheet, Export, ReadRepo)"]
    end

    subgraph Domain["Capa de Dominio (src/Domain — PHP Puro, 0 Dependencias Externas)"]
        DomMod["Entidades, VOs, Enums y Políticas (Cuentas, Catalogo, Circulacion, Configuracion, Shared)"]
        RepoIf["8 Interfaces de Repositorio"]
    end

    subgraph Infrastructure["Capa de Infraestructura (src/Infrastructure — Adaptadores)"]
        Pdo["9 Repositorios PDO + PdoConnectionFactory + PdoTransactionManager"]
        Export["XlsxReportExporter + PdfReportExporter + SpreadsheetService + PdfTableDocument"]
        Sys["SystemClock + NativePasswordHasher + RandomTokenGenerator + PhpNativeMailer + JsonCatalogoFotosProvider + AppConfig"]
    end

    DB[("MySQL 5.7+ / MariaDB 10.3+\n(8 tablas — 01_estructura.sql)")]

    Idx --> Cont
    ApiEntry --> Cont
    Auto --> Cont

    Cont --> WebR
    Cont --> ApiR
    WebR --> Views
    WebR --> Http
    ApiR --> Http

    WebR --> ModCuentas
    WebR --> ModAdmin
    WebR --> ModCat
    WebR --> ModCirc
    WebR --> ModCons
    WebR --> ModConf

    ApiR --> ModCuentas
    ApiR --> ModAdmin
    ApiR --> ModCat
    ApiR --> ModCirc
    ApiR --> ModCons
    ApiR --> ModConf

    ModCuentas --> DomMod
    ModAdmin --> DomMod
    ModCat --> DomMod
    ModCirc --> DomMod
    ModCons --> DomMod
    ModConf --> DomMod

    ModCuentas --> RepoIf
    ModAdmin --> RepoIf
    ModCat --> RepoIf
    ModCirc --> RepoIf
    ModConf --> RepoIf
    ModCons --> Ports
    ModCuentas --> Ports
    ModAdmin --> Ports
    ModCat --> Ports
    ModCirc --> Ports

    Pdo -. implementa .-> RepoIf
    Pdo -. implementa .-> Ports
    Export -. implementa .-> Ports
    Sys -. implementa .-> Ports

    Pdo --> DB
```

---

## 5. Mecanismos de Entrega Dual (Web SSR + API REST v1)

Ambos canales de entrega comparten **exactamente los mismos casos de uso, políticas de dominio, repositorios y sesión segura (`BIBSJ`)**:

1. **Canal Web SSR (`public_html/index.php` → `WebRouter`):**
   - Conserva el enrutamiento compatible por parámetro `?p=<ruta>` (`login`, `inicio`, `catalogo`, `material_ver`, `prestamos`, `prestamo_nuevo`, `devolucion`, `renovacion`, `reposicion`, `mis_prestamos`, `historial`, `alertas`, `reportes`, `reglas`, `usuarios`, `padron`, `roles`, `importar`, `api_buscar`, `api_codigo`, etc.).
   - Aplica autenticación, redirección por cambio obligatorio de contraseña (`debe_cambiar_clave`), verificación RBAC vía `PoliticaPermisos::puede()`, protección CSRF con `CsrfGuard` y renderizado desacoplado con `ViewRenderer` sobre `templates/`.
   - Preserva la identidad visual institucional (rediseño Stitch, accesibilidad WCAG 2.1 AA) y la instalabilidad PWA (`manifest.webmanifest`, `service-worker.js`) sin almacenar páginas privadas en caché.

2. **Canal API REST JSON v1 (`public_html/api.php` → `ApiRouter`):**
   - Expone recursos REST bajo `/api.php/v1/...` con respuestas JSON homogéneas y mapeo centralizado de excepciones de dominio a códigos HTTP (`AuthorizationException` → `401`/`403`, `NotFoundException` → `404`, `ConflictException` → `409`, `ValidationException` → `422`).
   - Publica la especificación OpenAPI 3.0.3 en `GET /api.php/v1/openapi.json` y el visor interactivo Swagger UI en `GET /api.php/v1/docs`.

---

## 6. Raíz de Composición (`bootstrap/container.php`)

La clase `Biblioteca\Bootstrap\Container` ([bootstrap/container.php](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/bootstrap/container.php)) concentra el 100 % del cableado de dependencias:

1. Carga `AppConfig` (zona horaria `America/Lima`, configuración BD y banderas `debug` / `forzar_cambio_clave_inicial`).
2. Inicializa la conexión PDO única (`PdoConnectionFactory::crear()`) o acepta un `?\PDO $pdoExterno` inyectable para pruebas de integración.
3. Instancia los adaptadores de infraestructura (`PdoTransactionManager`, `SystemClock`, `NativePasswordHasher`, `RandomTokenGenerator`, `PhpNativeMailer`, `JsonCatalogoFotosProvider`, `SpreadsheetService`, `XlsxReportExporter`, `PdfReportExporter`) y los 9 repositorios PDO.
4. Construye los 36 casos de uso inyectando exclusivamente interfaces y puertos por constructor.
5. Construye `PhpSessionStore`, `CsrfGuard`, `ViewHelper`, `ViewRenderer`, los 9 controladores Web, `WebRouter` y `ApiRouter`.

---

## 7. Flujo de una Petición HTTP (Web SSR y API REST v1)

```mermaid
flowchart LR
    Cliente["Navegador / Cliente API"] --> Front["index.php o api.php"]
    Front --> Boot["autoload.php + Container"]
    Boot --> Req["Request::desdeGlobales() + PhpSessionStore::iniciar()"]
    Req --> Router{"WebRouter o ApiRouter"}
    Router --> Auth["Autenticación + RBAC (PoliticaPermisos) + CSRF (Web)"]
    Auth --> Ctrl["Controlador Web o Handler API"]
    Ctrl --> UC["Caso de Uso (src/Application)"]
    UC --> Policy["Políticas y Entidades (src/Domain)"]
    UC --> Tx["PdoTransactionManager (BEGIN / COMMIT / ROLLBACK)"]
    Tx --> Repo["Repositorio PDO (src/Infrastructure)"]
    Repo --> MySQL[("MySQL / MariaDB\n(Prepared Statements / FOR UPDATE)")]
    MySQL --> Repo
    Repo --> UC
    UC --> Resp{"Response"}
    Resp -->|Web SSR| Html["ViewRenderer -> templates/*.php -> HTML"]
    Resp -->|API REST| Json["Response::json() -> JSON + HTTP Status"]
    Html --> Cliente
    Json --> Cliente
```

---

## 8. Decisiones de Seguridad y Portabilidad Integradas

- **Separación del árbol público:** únicamente `public_html/` queda expuesto por el servidor web; `src/`, `templates/`, `bootstrap/` y `config/` residen fuera de la raíz pública.
- **Portabilidad cPanel:** cero dependencias de `vendor/` en producción; las exportaciones Excel (`.xlsx` con fallback `.csv`) y PDF se ejecutan con implementaciones nativas en `src/Infrastructure/Export/`.
- **Integridad de datos y concurrencia:** toda operación crítica de inventario y circulación se ejecuta dentro de `PdoTransactionManager::ejecutar()` con bloqueo pesimista `SELECT ... FOR UPDATE` en InnoDB.

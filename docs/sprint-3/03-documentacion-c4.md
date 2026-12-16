# Documentación de Arquitectura — Modelo C4

Este documento presenta la arquitectura del **Sistema de Gestión Bibliotecaria — I.E.P. San Juan (Ayacucho)** estructurada en los **4 niveles del Modelo C4** (*Context, Containers, Components, Code*), reflejando fielmente el código refactorizado a **Clean Architecture** en la rama `refactor/clean-architecture-speckit`.

---

## 1. Nivel 1 — Diagrama de Contexto del Sistema

Muestra cómo los cuatro perfiles institucionales (personas) y los sistemas externos interactúan con el **Sistema de Gestión Bibliotecaria** como caja negra.

```mermaid
flowchart TB
    subgraph Personas["Personas (Usuarios del Sistema)"]
        Admin["[Persona] Administrador — Gestiona usuarios, roles y padron anual"]
        Biblio["[Persona] Bibliotecaria — Gestiona catalogo, circulacion, reglas y reportes"]
        Aux["[Persona] Auxiliar — Apoya atencion de prestamos, devoluciones y catalogo"]
        Lector["[Persona] Lector (Estudiante / Docente) — Consulta catalogo y sus prestamos"]
    end

    Sistema["[Sistema] Sistema de Gestion Bibliotecaria I.E.P. San Juan — Web SSR + API REST v1 + PWA"]

    subgraph Externos["Sistemas Externos y Canales"]
        Correo["[Sistema Externo] Servidor de Correo cPanel / SMTP — Recuperacion de clave (RF-05)"]
        Browser["[Sistema Externo] Navegador Web / PWA — HTML5, Cache Storage y modo instalable"]
        Planillas["[Sistema Externo] Archivos Excel (.xlsx) y CSV — Padron (910 alumnos), catalogo y reportes XLSX/PDF"]
    end

    Admin -->|"Gestiona cuentas, roles y padron (HTTPS)"| Sistema
    Biblio -->|"Administra catalogo, prestamos, reglas y reportes (HTTPS)"| Sistema
    Aux -->|"Atiende prestamos, devoluciones, alertas y catalogo (HTTPS)"| Sistema
    Lector -->|"Busca libros y consulta sus prestamos (HTTPS)"| Sistema

    Sistema -->|"Envia correo de recuperacion (SMTP / mail())"| Correo
    Correo -->|"Entrega enlace temporal al usuario"| Lector
    Sistema <-->|"Sirve HTML SSR, JSON REST y shell PWA"| Browser
    Biblio -->|"Carga catalogo / descarga reportes (.xlsx, .csv, .pdf)"| Planillas
    Admin -->|"Carga lotes de padron anual (.xlsx, .csv)"| Planillas
    Planillas <-->|"Lectura y generacion nativa OOXML / PDF 1.4"| Sistema
```

---

## 2. Nivel 2 — Diagrama de Contenedores

Descompone el sistema en sus unidades desplegables y ejecutables reales dentro del entorno productivo **cPanel (ares.servidoraweb.net)** y el navegador cliente.

```mermaid
flowchart TB
    Usuario["[Persona] Usuarios Institucionales (Admin, Bibliotecaria, Auxiliar, Lector)"]
    DBA["[Persona] Administrador DBA (Operacion en cPanel :2083)"]
    MailExt["[Sistema Externo] Correo cPanel / SMTP (no-responder@iesanjuan.edu.pe)"]

    subgraph LimiteSistema["[Sistema] Sistema de Gestion Bibliotecaria I.E.P. San Juan"]
        PWA["[Contenedor] PWA Service Worker + Assets Estaticos (service-worker.js, manifest.webmanifest, assets/ CSS/JS/WebP/catalogo.json)"]

        WebSSR["[Contenedor] Aplicacion Web SSR (public_html/index.php — PHP 8.1+, sesiones BIBSJ y CSRF)"]

        ApiREST["[Contenedor] API REST v1 + Swagger UI (public_html/api.php — JSON /v1/*, OpenAPI 3.0.3 y /v1/docs)"]

        Nucleo["[Contenedor] Nucleo Clean Architecture (src/ + bootstrap/ + templates/ — PHP 8.1+ PSR-4)"]

        BD["[Contenedor] Base de Datos MySQL (biblioteca — MySQL/MariaDB InnoDB utf8mb4, 8 tablas)"]

        PMA["[Contenedor] phpMyAdmin (Panel DBA en cPanel Jupiter — Importacion SQL y respaldos)"]
    end

    Usuario -->|"HTTPS :443 (navegacion web y formularios)"| WebSSR
    Usuario -->|"HTTPS :443 (JSON REST / Swagger UI)"| ApiREST
    Usuario -->|"HTTPS :443 (activos estaticos y shell offline)"| PWA

    WebSSR -->|"Invoca Container y WebRouter (PHP local)"| Nucleo
    ApiREST -->|"Invoca Container y ApiRouter (PHP local)"| Nucleo
    Nucleo -->|"Lee catalogo.json de portadas (disco local)"| PWA
    Nucleo -->|"SQL preparado y transacciones (PDO localhost:3306)"| BD
    Nucleo -->|"Envia recuperacion de clave (mail() / SMTP)"| MailExt

    DBA -->|"HTTPS :2083 (cPanel Jupiter)"| PMA
    PMA -->|"SQL / Exportacion / Importacion (localhost:3306)"| BD
```

---

## 3. Nivel 3 — Diagrama de Componentes

Muestra la organización interna del contenedor **Núcleo Clean Architecture** (`src/` + `bootstrap/` + `templates/`), respetando estrictamente la **Regla de Dependencias** verificada por `tests/Architecture/CleanArchitectureDependencyTest.php`.

```mermaid
flowchart TB
    subgraph RaizComp["[Contenedor] Raiz de Composicion (bootstrap/)"]
        Auto["[Componente] bootstrap/autoload.php — Autoloader PSR-4 nativo"]
        Cont["[Componente] bootstrap/container.php (Container) — Ensamblaje completo de dependencias"]
        Auto --> Cont
    end

    subgraph CapaPres["[Contenedor] Capa de Presentacion (src/Presentation + templates/)"]
        WebR["[Componente] WebRouter — Rutas ?p=..., RBAC y cambio de clave obligatorio"]
        WebCtrl["[Componente] 9 Controladores Web (Auth, Cuenta, Panel, Catalogo, Circulacion, Consultas, Reglas, Usuarios, ApiInterna)"]
        ApiR["[Componente] ApiRouter + OpenApiSpecification — REST JSON /v1/*, /v1/health, /v1/openapi.json, /v1/docs"]
        HttpSeg["[Componente] HTTP y Seguridad (Request, Response, PhpSessionStore BIBSJ, CsrfGuard)"]
        Vistas["[Componente] ViewRenderer + ViewHelper + templates/ (29 plantillas PHP SSR y Swagger UI)"]

        WebR --> WebCtrl
        WebCtrl --> Vistas
        WebR --> HttpSeg
        WebCtrl --> HttpSeg
        ApiR --> HttpSeg
        ApiR --> Vistas
    end

    subgraph CapaApp["[Contenedor] Capa de Aplicacion (src/Application)"]
        ModCuentas["[Componente] Modulo Cuentas (6 casos de uso: IniciarSesion, CerrarSesion, CambiarClave, ActualizarPerfil, SolicitarRecuperacionClave, RestablecerClave)"]
        ModAdmin["[Componente] Modulo Administracion (7 casos de uso: ListarUsuarios, GuardarUsuario, CambiarEstadoUsuario, RestablecerClaveUsuario, PrevisualizarPadron, AplicarPadron, ConsultarMatrizPermisos)"]
        ModCat["[Componente] Modulo Catalogo (9 casos de uso: BuscarMateriales, VerMaterial, GuardarMaterial, SugerirCodigo, VerificarCodigo, CambiarEstadoMaterial, PrevisualizarCatalogo, AplicarCatalogo, GenerarPlantillaImportacion)"]
        ModCirc["[Componente] Modulo Circulacion (6 casos de uso: ListarPrestamos, RegistrarPrestamo, RegistrarDevolucion, RenovarPrestamo, RegistrarReposicion, BuscarParaCirculacion)"]
        ModCons["[Componente] Modulo Consultas (5 casos de uso: ConsultarMisPrestamos, ConsultarHistorial, ConsultarAlertas, GenerarReporte, ObtenerPanel)"]
        ModConf["[Componente] Modulo Configuracion (3 casos de uso: ConsultarReglasPrestamo, ActualizarReglasPrestamo, GuardarTipoMaterial)"]
        Puertos["[Componente] 10 Puertos Shared/Port (TransactionManager, Clock, Mailer, PasswordHasher, TokenGenerator, SpreadsheetReader/Writer, ReportExporter, CatalogoFotosProvider, ConsultasReadRepository)"]
    end

    subgraph CapaDom["[Contenedor] Capa de Dominio (src/Domain — 0 Dependencias Externas)"]
        Entidades["[Componente] Entidades, Enums y VOs (Usuario, TokenRecuperacion, Material, TipoMaterial, MovimientoInventario, Prestamo, Renovacion, ReglasPrestamoConfig, Dni, CorreoInstitucional, FechaCalendario)"]
        Politicas["[Componente] Politicas de Dominio (PoliticaPermisos, PoliticaBloqueoAcceso, PoliticaContrasena, PoliticaStockMaterial, ValidadorCodigoMaterial, GeneradorCodigoSugerido, PoliticaPrestamo, PoliticaRenovacion, CalculadoraVencimiento)"]
        RepoIf["[Componente] 8 Interfaces de Repositorio (Usuario, RecuperacionClave, Configuracion, TipoMaterial, Material, MovimientoInventario, Prestamo, Renovacion)"]
    end

    subgraph CapaInfra["[Contenedor] Capa de Infraestructura (src/Infrastructure)"]
        PdoRepos["[Componente] Persistencia PDO (PdoConnectionFactory, PdoTransactionManager y 9 Repositorios PDO, incluido PdoConsultasReadRepository)"]
        Export["[Componente] Exportacion Nativa (SpreadsheetService .xlsx/.csv, XlsxReportExporter, PdfReportExporter, PdfTableDocument PDF 1.4)"]
        AdapAux["[Componente] Adaptadores Auxiliares (AppConfig, SystemClock, PhpNativeMailer, NativePasswordHasher, RandomTokenGenerator, JsonCatalogoFotosProvider)"]
    end

    WebCtrl --> ModCuentas
    WebCtrl --> ModAdmin
    WebCtrl --> ModCat
    WebCtrl --> ModCirc
    WebCtrl --> ModCons
    WebCtrl --> ModConf
    ApiR --> ModCuentas
    ApiR --> ModAdmin
    ApiR --> ModCat
    ApiR --> ModCirc
    ApiR --> ModCons
    ApiR --> ModConf

    ModCuentas --> Entidades
    ModCuentas --> Politicas
    ModAdmin --> Entidades
    ModCat --> Entidades
    ModCat --> Politicas
    ModCirc --> Entidades
    ModCirc --> Politicas
    ModCons --> Puertos
    ModConf --> Entidades

    ModCuentas --> RepoIf
    ModAdmin --> RepoIf
    ModCat --> RepoIf
    ModCirc --> RepoIf
    ModConf --> RepoIf
    ModCuentas --> Puertos
    ModAdmin --> Puertos
    ModCat --> Puertos
    ModCirc --> Puertos

    PdoRepos -.->|"Implementa"| RepoIf
    PdoRepos -.->|"Implementa TransactionManager y ConsultasRead"| Puertos
    Export -.->|"Implementa Spreadsheet y ReportExporter"| Puertos
    AdapAux -.->|"Implementa Clock, Mailer, Hasher, Tokens, Fotos"| Puertos

    Cont --> WebR
    Cont --> ApiR
    Cont --> PdoRepos
    Cont --> Export
    Cont --> AdapAux
```

> [!NOTE]
> **Correspondencia entre `CU-01..CU-29` (Sprint 1) y las 36 clases de `src/Application`:** Algunos casos de uso funcionales especificados en el Sprint 1 se descompusieron en clases atómicas independientes para mantener el principio de responsabilidad única (por ejemplo, importación de padrón dividida en `PrevisualizarPadron` + `AplicarPadron`; importación de catálogo en `PrevisualizarCatalogo` + `AplicarCatalogo` + `GenerarPlantillaImportacion`; codificación en `SugerirCodigo` + `VerificarCodigo`).

---

## 4. Nivel 4 — Diagrama de Código (Núcleo de Circulación)

Muestra las clases, interfaces, atributos y métodos reales del caso de uso crítico **Registrar Préstamo (`CU-18`)**, incluyendo el bloqueo pesimista transaccional (`SELECT ... FOR UPDATE`), la validación pura de políticas (`PoliticaPrestamo`), el cálculo de vencimientos (`CalculadoraVencimiento`) y la inversión de dependencias entre `Application`, `Domain` e `Infrastructure`.

```mermaid
classDiagram
    direction TB

    class RegistrarPrestamo {
        -UsuarioRepositoryInterface usuarios
        -MaterialRepositoryInterface materiales
        -TipoMaterialRepositoryInterface tipos
        -PrestamoRepositoryInterface prestamos
        -ConfiguracionRepositoryInterface configuracion
        -TransactionManagerInterface tx
        -ClockInterface clock
        +sugerirVencimiento(Material material) string
        +ejecutar(int lectorId, int materialId, string fechaVencimiento, string observacion, int registradoPorId, bool confirmadoAdvertencias) array
    }

    class PoliticaPrestamo {
        +limiteLector(Usuario lector, ReglasPrestamoConfig reglas) int
        +validar(Usuario lector, Material material, string fechaVencimiento, string hoy, ReglasPrestamoConfig reglas, SituacionLector situacionLector, bool lectorTieneMismoMaterialActivo) ResultadoValidacionPrestamo
    }

    class CalculadoraVencimiento {
        +sugerir(TipoMaterial tipo, ReglasPrestamoConfig reglas, string hoy) string
        +sugerirRenovacion(string fechaPrestamo, string fechaVencimientoActual, string hoy) string
    }

    class Prestamo {
        +int id
        +int materialId
        +int lectorId
        +string fechaPrestamo
        +string fechaVencimiento
        +int registradoPor
        +EstadoPrestamo estado
        +string fechaDevolucion
        +int recibidoPor
        +string condicionDevolucion
        +string fechaReposicion
        +int reposicionPor
        +bool avisoUnicoEjemplar
        +int renovaciones
        +string observacion
        +desdeFila(array r) Prestamo
        +estaActivo() bool
        +estaPerdido() bool
    }

    class Material {
        +int id
        +string codigo
        +string titulo
        +string autor
        +int tipoMaterialId
        +int cantidadTotal
        +int cantidadDeteriorada
        +int cantidadPerdida
        +int prestados
        +string ubicacion
        +bool activo
        +desdeFila(array r) Material
        +disponibles() int
        +minimoTotalPermitido() int
        +aArray(bool incluirDatosAdministrativos) array
    }

    class Usuario {
        -int id
        -string dni
        -string nombres
        -string apellidos
        -string correo
        -Rol rol
        -TipoLector tipoLector
        -bool activo
        -bool debeCambiarClave
        +desdeFila(array r) Usuario
        +id() int
        +estaActivo() bool
        +esLector() bool
        +esPersonal() bool
        +esDocente() bool
        +debeCambiarClave() bool
        +aArrayPublico() array
    }

    class PrestamoRepositoryInterface {
        <<interface>>
        +buscarPorId(int id) Prestamo
        +buscarDetallePorId(int id) array
        +bloquearEstadoParaActualizacion(int id) string
        +situacionLector(int lectorId, string hoy) SituacionLector
        +lectorTieneMaterialActivo(int lectorId, int materialId) bool
        +crear(int materialId, int lectorId, string fechaPrestamoSql, string fechaVencimiento, int registradoPor, bool avisoUnicoEjemplar, string observacion) int
        +marcarPerdido(int id, string fechaDevolucionSql, int recibidoPor, string observacion) void
        +marcarDevuelto(int id, string fechaDevolucionSql, int recibidoPor, string condicion, string observacion) void
        +actualizarVencimientoPorRenovacion(int id, string fechaNueva) void
        +marcarRepuesto(int id, string fechaReposicionSql, int reposicionPor) void
        +listarPaginado(string filtro, string texto, int diasAlerta, string hoy, int offset, int limite) array
        +listarActivosYPerdidosPorMaterial(int materialId) array
    }

    class PdoPrestamoRepository {
        -PDO pdo
        +buscarPorId(int id) Prestamo
        +buscarDetallePorId(int id) array
        +bloquearEstadoParaActualizacion(int id) string
        +situacionLector(int lectorId, string hoy) SituacionLector
        +lectorTieneMaterialActivo(int lectorId, int materialId) bool
        +crear(int materialId, int lectorId, string fechaPrestamoSql, string fechaVencimiento, int registradoPor, bool avisoUnicoEjemplar, string observacion) int
        +marcarPerdido(int id, string fechaDevolucionSql, int recibidoPor, string observacion) void
        +marcarDevuelto(int id, string fechaDevolucionSql, int recibidoPor, string condicion, string observacion) void
        +actualizarVencimientoPorRenovacion(int id, string fechaNueva) void
        +marcarRepuesto(int id, string fechaReposicionSql, int reposicionPor) void
        +listarPaginado(string filtro, string texto, int diasAlerta, string hoy, int offset, int limite) array
        +listarActivosYPerdidosPorMaterial(int materialId) array
    }

    class TransactionManagerInterface {
        <<interface>>
        +ejecutar(callable operacion) mixed
    }

    class PdoTransactionManager {
        -PDO pdo
        +ejecutar(callable operacion) mixed
    }

    RegistrarPrestamo --> PrestamoRepositoryInterface : consulta y persiste
    RegistrarPrestamo --> TransactionManagerInterface : delimita transaccion ACID
    RegistrarPrestamo ..> PoliticaPrestamo : valida reglas puras
    RegistrarPrestamo ..> CalculadoraVencimiento : sugiere vencimiento
    PoliticaPrestamo ..> Usuario : evalua rol y estado
    PoliticaPrestamo ..> Material : evalua stock disponible
    PrestamoRepositoryInterface ..> Prestamo : retorna entidad
    PdoPrestamoRepository ..|> PrestamoRepositoryInterface : implementa
    PdoTransactionManager ..|> TransactionManagerInterface : implementa
```

---

## 5. Resumen de Responsabilidades y Flujos Críticos entre Niveles C4

### 5.1 Matriz de Responsabilidades por Nivel

| Nivel C4 | Unidad arquitectónica | Responsabilidad principal | Límites y garantías |
|---|---|---|---|
| **Nivel 1 (Contexto)** | Sistema completo y actores | Delimita las fronteras del negocio bibliotecario frente a usuarios, correo institucional y archivos Excel/CSV. | Toda interacción ocurre vía HTTPS o formatos estándar (`.xlsx`, `.csv`, `.pdf`, SMTP). |
| **Nivel 2 (Contenedores)** | `index.php`, `api.php`, `src/`+`bootstrap/`, PWA, MySQL, phpMyAdmin | Separa entrega Web SSR, entrega REST JSON, núcleo privado fuera del docroot y persistencia transaccional. | Cero acceso web directo al código fuente, plantillas ni `config/config.php`. |
| **Nivel 3 (Componentes)** | Capas `Presentation`, `Application`, `Domain`, `Infrastructure` | Aísla las reglas de negocio (`Domain`) y la orquestación (`Application`) respecto a PDO, HTTP y sesiones. | Validado automáticamente por `CleanArchitectureDependencyTest`. |
| **Nivel 4 (Código)** | Clases concretas e interfaces (p. ej. `RegistrarPrestamo`) | Garantiza consistencia transaccional y exactitud en cálculos de stock, límites por perfil y fechas de devolución. | `Domain` y `Application` testeables 100 % en memoria sin MySQL (`InMemoryFakes`). |

### 5.2 Flujos Críticos Trazados de Extremo a Extremo

| Flujo crítico | Recorrido a través de los niveles C4 | Controles clave |
|---|---|---|
| **1. Registro de préstamo (`CU-18`)** | Navegador/API → `index.php`/`api.php` → `CirculacionController` o `ApiRouter` → `RegistrarPrestamo` → `PdoTransactionManager` (`BEGIN`) → `PdoMaterialRepository::bloquearParaActualizacion()` (`FOR UPDATE`) → `PoliticaPrestamo::validar()` → `PdoPrestamoRepository::crear()` → `COMMIT`. | Bloqueo pesimista para impedir sobrepréstamo concurrente; confirmación explícita si `disponibles() === 1` o material repetido (`HTTP 409` en API). |
| **2. Autenticación y RBAC (`CU-01`)** | Navegador/API → `AuthController` o `ApiRouter` (`/v1/auth/login`) → `IniciarSesion` → `PdoUsuarioRepository` + `NativePasswordHasher` + `PoliticaBloqueoAcceso` → `PhpSessionStore::establecerUsuario()`. | Bloqueo temporal tras intentos fallidos; regeneración de ID de sesión; redirección forzada a `?p=cambiar_clave` cuando `debe_cambiar_clave = 1` (`RF-43`). |
| **3. Importación de padrón anual (`CU-26`)** | Administrador (Excel `.xlsx` en lotes de 50) → `UsuariosController::padron()` → `PrevisualizarPadron` (`SpreadsheetService` con `LIBXML_NONET`) → validación previa en pantalla → `AplicarPadron` (`PdoTransactionManager` + `NativePasswordHasher`) → MySQL `usuarios`. | Preserva `usuarios.id` cuando el DNI ya existe (mantiene historial de préstamos); rollback atómico del lote ante fallo SQL. |
| **4. Generación de reportes (`CU-24`)** | Bibliotecaria → `ConsultasController::reportes()` o `GET /api.php/v1/reportes/{tipo}` → `GenerarReporte` → `PdoConsultasReadRepository` → `XlsxReportExporter` o `PdfReportExporter` (`PdfTableDocument`). | Consultas de lectura optimizadas (CQRS ligero); exportación nativa `.xlsx` o PDF 1.4 sin dependencias externas. |
| **5. Recuperación de contraseña (`CU-03`)** | Usuario → `AuthController::recuperar()` → `SolicitarRecuperacionClave` → `RandomTokenGenerator` (SHA-256 en `recuperacion_clave`) + `PhpNativeMailer` → MTA cPanel → `RestablecerClave`. | El token en claro nunca se persiste en BD (solo su hash SHA-256), vence por tiempo y se invalida al primer uso. |

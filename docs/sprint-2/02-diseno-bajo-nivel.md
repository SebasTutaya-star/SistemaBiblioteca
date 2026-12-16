# Diseño Detallado de Bajo Nivel

Este documento presenta el diseño técnico de bajo nivel implementado en la rama `refactor/clean-architecture-speckit`: estructura completa de carpetas y namespaces PSR-4, diagramas de clases del núcleo y de puertos/adaptadores, diagramas de secuencia de los dos flujos más críticos de circulación (`CU-18` y `CU-19`) y el diagrama Entidad-Relación real de la base de datos institucional.

---

## 1. Estructura Completa de Carpetas y Namespaces

El autoloader PSR-4 ([bootstrap/autoload.php](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/bootstrap/autoload.php)) mapea el namespace raíz `Biblioteca\` directamente a `src/`.

```text
SistemaBiblioteca/
├── bootstrap/
│   ├── autoload.php                       # Autoloader PSR-4 propio (0 dependencias Composer en prod)
│   └── container.php                      # Biblioteca\Bootstrap\Container (Composition Root)
├── public_html/
│   ├── index.php                          # Front Controller Web SSR
│   ├── api.php                            # Front Controller API REST JSON v1 + Swagger UI
│   ├── manifest.webmanifest               # Manifiesto PWA (CU-29 / RF-67)
│   ├── service-worker.js                  # Service Worker (solo shell público, sin datos privados)
│   └── assets/                            # CSS, JS, fuentes locales, iconos PWA y galería WebP
├── templates/                             # 29 plantillas PHP puras (0 SQL, 0 superglobales)
│   ├── layout/                            # layout_inicio.php, layout_fin.php, arranque_pwa.php
│   ├── auth/                              # login, recuperar, restablecer, cambiar_clave, denegado
│   ├── panel/                             # panel.php
│   ├── administracion/                    # usuarios, usuario_form, padron, roles
│   ├── catalogo/                          # catalogo, material_ver, material_form, material_estado, importar
│   ├── circulacion/                       # prestamos, prestamo_nuevo, devolucion, renovacion, reposicion
│   ├── consultas/                         # mis_prestamos, historial, alertas, reportes
│   ├── configuracion/                     # reglas.php
│   └── api/                               # swagger.php
└── src/                                   # 127 archivos PHP estrictos (Biblioteca\*)
    ├── Domain/                            # 42 archivos — Biblioteca\Domain\*
    │   ├── Shared/
    │   │   ├── Exception/                 # DomainException, AuthorizationException, ConflictException,
    │   │   │                              # NotFoundException, ValidationException
    │   │   ├── Policy/                    # PoliticaPermisos
    │   │   └── ValueObject/               # Dni, CorreoInstitucional, FechaCalendario, TextoNormalizador
    │   ├── Cuentas/
    │   │   ├── Entity/                    # Usuario, TokenRecuperacion
    │   │   ├── Enum/                      # Rol, TipoLector
    │   │   ├── Policy/                    # PoliticaBloqueoAcceso, PoliticaContrasena
    │   │   └── Repository/                # UsuarioRepositoryInterface, RecuperacionClaveRepositoryInterface
    │   ├── Catalogo/
    │   │   ├── Entity/                    # Material, TipoMaterial, MovimientoInventario
    │   │   ├── Enum/                      # AccionEstadoMaterial, TipoMovimiento
    │   │   ├── Policy/                    # GeneradorCodigoSugerido, PoliticaStockMaterial, ValidadorCodigoMaterial
    │   │   └── Repository/                # MaterialRepositoryInterface, TipoMaterialRepositoryInterface,
    │   │                                  # MovimientoInventarioRepositoryInterface
    │   ├── Circulacion/
    │   │   ├── Entity/                    # Prestamo, Renovacion
    │   │   ├── Enum/                      # EstadoPrestamo, CondicionDevolucion
    │   │   ├── Policy/                    # CalculadoraVencimiento, PoliticaPrestamo, PoliticaRenovacion
    │   │   ├── Repository/                # PrestamoRepositoryInterface, RenovacionRepositoryInterface
    │   │   └── ValueObject/               # SituacionLector, ResultadoValidacionPrestamo
    │   └── Configuracion/
    │       ├── Repository/                # ConfiguracionRepositoryInterface
    │       └── ValueObject/               # ReglasPrestamoConfig
    ├── Application/                       # 46 archivos — Biblioteca\Application\*
    │   ├── Shared/Port/                   # ClockInterface, TransactionManagerInterface, PasswordHasherInterface,
    │   │                                  # TokenGeneratorInterface, MailerInterface, CatalogoFotosProviderInterface,
    │   │                                  # SpreadsheetReaderInterface, SpreadsheetWriterInterface,
    │   │                                  # ReportExporterInterface, ConsultasReadRepositoryInterface
    │   ├── Cuentas/                       # IniciarSesion, CerrarSesion, CambiarClave, ActualizarPerfil,
    │   │                                  # SolicitarRecuperacionClave, RestablecerClave
    │   ├── Administracion/                # ListarUsuarios, GuardarUsuario, CambiarEstadoUsuario,
    │   │                                  # RestablecerClaveUsuario, PrevisualizarPadron, AplicarPadron,
    │   │                                  # ConsultarMatrizPermisos
    │   ├── Catalogo/                      # BuscarMateriales, VerMaterial, GuardarMaterial, SugerirCodigo,
    │   │                                  # VerificarCodigo, CambiarEstadoMaterial, PrevisualizarCatalogo,
    │   │                                  # AplicarCatalogo, GenerarPlantillaImportacion
    │   ├── Circulacion/                   # ListarPrestamos, RegistrarPrestamo, RegistrarDevolucion,
    │   │                                  # RenovarPrestamo, RegistrarReposicion, BuscarParaCirculacion
    │   ├── Consultas/                     # ConsultarMisPrestamos, ConsultarHistorial, ConsultarAlertas,
    │   │                                  # GenerarReporte, ObtenerPanel
    │   └── Configuracion/                 # ConsultarReglasPrestamo, ActualizarReglasPrestamo, GuardarTipoMaterial
    ├── Infrastructure/                    # 21 archivos — Biblioteca\Infrastructure\*
    │   ├── Clock/                         # SystemClock
    │   ├── Config/                        # AppConfig
    │   ├── Export/                        # SpreadsheetService, XlsxReportExporter, PdfReportExporter, PdfTableDocument
    │   ├── Mail/                          # PhpNativeMailer
    │   ├── Media/                         # JsonCatalogoFotosProvider
    │   ├── Persistence/                   # PdoConnectionFactory, PdoTransactionManager, PdoUsuarioRepository,
    │   │                                  # PdoRecuperacionClaveRepository, PdoConfiguracionRepository,
    │   │                                  # PdoTipoMaterialRepository, PdoMaterialRepository,
    │   │                                  # PdoMovimientoInventarioRepository, PdoPrestamoRepository,
    │   │                                  # PdoRenovacionRepository, PdoConsultasReadRepository
    │   └── Security/                      # NativePasswordHasher, RandomTokenGenerator
    └── Presentation/                      # 18 archivos — Biblioteca\Presentation\*
        ├── Http/                          # Request, Response, PhpSessionStore, CsrfGuard
        ├── View/                          # ViewRenderer, ViewHelper
        ├── Api/                           # ApiRouter, OpenApiSpecification
        └── Web/
            ├── WebRouter.php
            └── Controller/                # AuthController, CuentaController, PanelController,
                                           # CatalogoController, CirculacionController, ConsultasController,
                                           # ReglasController, UsuariosController, ApiInternaController
```

---

## 2. Diagrama de Clases — Dominio y Aplicación (Circulación y Catálogo)

```mermaid
classDiagram
    class Material {
        +int? id
        +string codigo
        +string titulo
        +int cantidadTotal
        +int cantidadDeteriorada
        +int cantidadPerdida
        +int prestados
        +bool activo
        +disponibles() int
        +minimoTotalPermitido() int
        +aArray(bool incluirDatosAdministrativos) array
    }

    class Prestamo {
        +int? id
        +int materialId
        +int lectorId
        +string fechaPrestamo
        +string fechaVencimiento
        +EstadoPrestamo estado
        +bool avisoUnicoEjemplar
        +int renovaciones
        +estaActivo() bool
        +estaPerdido() bool
    }

    class Renovacion {
        +int? id
        +int prestamoId
        +string fechaAnterior
        +string fechaNueva
        +string justificacion
        +int autorizadoPor
    }

    class ReglasPrestamoConfig {
        +int maxPrestamosEstudiante
        +int maxPrestamosDocente
        +bool bloquearConVencidos
        +bool bloquearConPerdidos
        +int diasAlertaProximo
        +string finPeriodoAcademico
        +string patronCodigo
        +limitePara(TipoLector tipo) int
    }

    class SituacionLector {
        +int activos
        +int vencidos
        +int perdidos
    }

    class ResultadoValidacionPrestamo {
        +list~string~ errores
        +list~string~ advertencias
        +tieneErrores() bool
        +tieneAdvertencias() bool
        +requiereConfirmacion() bool
    }

    class PoliticaPrestamo {
        +validar(Usuario? lector, Material? material, string fechaVenc, string hoy, ReglasPrestamoConfig reglas, SituacionLector? sit, bool tieneMismo) ResultadoValidacionPrestamo
    }

    class PoliticaStockMaterial {
        +evaluarCambio(Material mat, AccionEstadoMaterial accion, int cantidad, string obs) array
    }

    class RegistrarPrestamo {
        -UsuarioRepositoryInterface usuarios
        -MaterialRepositoryInterface materiales
        -TipoMaterialRepositoryInterface tipos
        -PrestamoRepositoryInterface prestamos
        -ConfiguracionRepositoryInterface configuracion
        -TransactionManagerInterface tx
        -ClockInterface clock
        +sugerirVencimiento(Material material) string
        +ejecutar(int lectorId, int materialId, string fechaVenc, string obs, int registradoPorId, bool confirmadoAdvertencias) array
    }

    class RegistrarDevolucion {
        -PrestamoRepositoryInterface prestamos
        -MaterialRepositoryInterface materiales
        -MovimientoInventarioRepositoryInterface movimientos
        -TransactionManagerInterface tx
        -ClockInterface clock
        +ejecutar(int prestamoId, string resultadoRaw, string obs, int recibidoPorId) array
    }

    class CambiarEstadoMaterial {
        -MaterialRepositoryInterface materiales
        -MovimientoInventarioRepositoryInterface movimientos
        -TransactionManagerInterface tx
        +ejecutar(int materialId, string accionRaw, int cantidad, string obs, int usuarioId) void
    }

    RegistrarPrestamo --> PoliticaPrestamo : "valida reglas"
    RegistrarPrestamo --> Material : "bloquea y consulta"
    RegistrarPrestamo --> ReglasPrestamoConfig : "aplica"
    PoliticaPrestamo --> SituacionLector : "evalúa"
    PoliticaPrestamo --> ResultadoValidacionPrestamo : "retorna"
    RegistrarDevolucion --> Prestamo : "cierra estado"
    RegistrarDevolucion --> Material : "actualiza stock"
    CambiarEstadoMaterial --> PoliticaStockMaterial : "verifica invariantes"
    CambiarEstadoMaterial --> Material : "actualiza contadores"
    Prestamo "1" --> "0..*" Renovacion : "historial"
```

---

## 3. Diagrama de Clases — Puertos y Adaptadores (`Domain`/`Application` ↔ `Infrastructure`)

```mermaid
classDiagram
    class MaterialRepositoryInterface {
        <<interface>>
        +buscarPorId(int id) Material?
        +bloquearParaActualizacion(int id) Material?
        +incrementarDeteriorada(int id, int n) void
        +incrementarPerdida(int id, int n) void
        +decrementarPerdida(int id, int n) void
    }
    class PdoMaterialRepository {
        -PDO pdo
        +buscarPorId(int id) Material?
        +bloquearParaActualizacion(int id) Material?
    }

    class PrestamoRepositoryInterface {
        <<interface>>
        +situacionLector(int lectorId, string hoy) SituacionLector
        +bloquearEstadoParaActualizacion(int id) string?
        +crear(...) int
        +marcarDevuelto(...) void
        +marcarPerdido(...) void
        +marcarRepuesto(...) void
    }
    class PdoPrestamoRepository {
        -PDO pdo
    }

    class TransactionManagerInterface {
        <<interface>>
        +ejecutar(callable fn) mixed
    }
    class PdoTransactionManager {
        -PDO pdo
        +ejecutar(callable fn) mixed
    }

    class ConsultasReadRepositoryInterface {
        <<interface>>
        +listarHistorial(...) array
        +listarVencidos(string hoy) array
        +listarProximos(string hoy, string limite) array
        +generarDatosReporte(...) array
    }
    class PdoConsultasReadRepository {
        -PDO pdo
    }

    class ReportExporterInterface {
        <<interface>>
        +formato() string
        +extension() string
        +contentType() string
        +exportar(array reporte, string hoja, string usuario) string
    }
    class XlsxReportExporter {
        -SpreadsheetWriterInterface spreadsheet
        +exportar(...) string
    }
    class PdfReportExporter {
        +exportar(...) string
    }

    class ClockInterface {
        <<interface>>
        +hoy() string
        +ahoraSql() string
    }
    class SystemClock {
        -DateTimeZone tz
    }

    PdoMaterialRepository ..|> MaterialRepositoryInterface
    PdoPrestamoRepository ..|> PrestamoRepositoryInterface
    PdoTransactionManager ..|> TransactionManagerInterface
    PdoConsultasReadRepository ..|> ConsultasReadRepositoryInterface
    XlsxReportExporter ..|> ReportExporterInterface
    PdfReportExporter ..|> ReportExporterInterface
    SystemClock ..|> ClockInterface
```

---

## 4. Diagramas de Secuencia de Flujos Críticos

### 4.1 Flujo A — Registrar Préstamo con Bloqueo `FOR UPDATE` y Confirmación de Advertencias (`CU-18`)

Refleja la ejecución real de [RegistrarPrestamo.php](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/src/Application/Circulacion/RegistrarPrestamo.php) invocado desde `CirculacionController` (Web SSR) o `ApiRouter` (`POST /v1/prestamos`).

```mermaid
sequenceDiagram
    actor Personal as "Bibliotecaria / Auxiliar"
    participant Router as "WebRouter / ApiRouter"
    participant UC as "RegistrarPrestamo"
    participant Tx as "PdoTransactionManager"
    participant MatRepo as "PdoMaterialRepository"
    participant PreRepo as "PdoPrestamoRepository"
    participant Policy as "PoliticaPrestamo"
    participant DB as "MySQL / MariaDB"

    Personal->>Router: "POST préstamo (lector_id, material_id, fecha_venc, confirmar)"
    Router->>Router: "Verifica sesión, permiso prestamos.gestionar (y CSRF en Web)"
    Router->>UC: "ejecutar(lectorId, materialId, fechaVenc, obs, registradoPorId, confirmar)"
    UC->>Tx: "ejecutar(closure)"
    Tx->>DB: "BEGIN TRANSACTION"
    UC->>MatRepo: "bloquearParaActualizacion(materialId)"
    MatRepo->>DB: "SELECT ... FROM materiales WHERE id = ? FOR UPDATE"
    DB-->>MatRepo: "Fila bloqueada + conteo prestados activos"
    MatRepo-->>UC: "Material"
    UC->>PreRepo: "situacionLector(lectorId, hoy)"
    PreRepo->>DB: "SELECT conteos (activos, vencidos, perdidos)"
    DB-->>PreRepo: "SituacionLector"
    UC->>PreRepo: "lectorTieneMaterialActivo(lectorId, materialId)"
    UC->>Policy: "validar(lector, material, fechaVenc, hoy, reglas, situacion, tieneMismo)"
    Policy-->>UC: "ResultadoValidacionPrestamo (errores[], advertencias[])"

    alt "Existen errores bloqueantes (cupo, vencidos, perdidos, sin stock)"
        UC-->>Tx: "guardado=false, requiere_confirmacion=false"
        Tx->>DB: "COMMIT (sin escritura)"
        Router-->>Personal: "HTTP 422 / Formulario con errores"
    else "Sin errores, pero existen advertencias y confirmar=false (último ejemplar o duplicado)"
        UC-->>Tx: "guardado=false, requiere_confirmacion=true, advertencias"
        Tx->>DB: "COMMIT (sin escritura)"
        Router-->>Personal: "HTTP 409 / Solicitud de confirmación explícita"
    else "Sin errores y (sin advertencias o confirmar=true)"
        UC->>PreRepo: "crear(materialId, lectorId, ahoraSql, fechaVenc, registradoPor, unicoEjemplar, obs)"
        PreRepo->>DB: "INSERT INTO prestamos (...)"
        DB-->>PreRepo: "prestamo_id"
        Tx->>DB: "COMMIT (libera bloqueo FOR UPDATE)"
        UC-->>Router: "guardado=true, prestamo_id"
        Router-->>Personal: "HTTP 201 / Redirección a préstamos con éxito"
    end
```

### 4.2 Flujo B — Devolución, Deterioro o Pérdida y Actualización Atómica de Inventario (`CU-19`)

Refleja la ejecución real de [RegistrarDevolucion.php](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/src/Application/Circulacion/RegistrarDevolucion.php) invocado desde `CirculacionController` o `ApiRouter` (`POST /v1/prestamos/{id}/devolucion`).

```mermaid
sequenceDiagram
    actor Personal as "Bibliotecaria / Auxiliar"
    participant Router as "WebRouter / ApiRouter"
    participant UC as "RegistrarDevolucion"
    participant Tx as "PdoTransactionManager"
    participant PreRepo as "PdoPrestamoRepository"
    participant MatRepo as "PdoMaterialRepository"
    participant MovRepo as "PdoMovimientoInventarioRepository"
    participant DB as "MySQL / MariaDB"

    Personal->>Router: "POST devolución (prestamo_id, resultado: bueno|deteriorado|perdido, obs)"
    Router->>Router: "Verifica sesión, permiso prestamos.gestionar (y CSRF en Web)"
    Router->>UC: "ejecutar(prestamoId, resultadoRaw, obs, recibidoPorId)"
    UC->>UC: "CondicionDevolucion::tryFrom(resultadoRaw)"
    UC->>Tx: "ejecutar(closure)"
    Tx->>DB: "BEGIN TRANSACTION"
    UC->>PreRepo: "buscarDetallePorId(prestamoId)"
    UC->>PreRepo: "bloquearEstadoParaActualizacion(prestamoId)"
    PreRepo->>DB: "SELECT estado FROM prestamos WHERE id = ? FOR UPDATE"
    DB-->>PreRepo: "estado actual"

    alt "estado != 'activo' (ya cerrado concurrentemente)"
        UC-->>Tx: "throw ConflictException"
        Tx->>DB: "ROLLBACK"
        Router-->>Personal: "HTTP 409 Conflict — Préstamo ya cerrado"
    else "resultado == 'bueno'"
        UC->>PreRepo: "marcarDevuelto(id, ahoraSql, recibidoPor, 'bueno', obs)"
        PreRepo->>DB: "UPDATE prestamos SET estado='devuelto', condicion_devolucion='bueno'..."
        Tx->>DB: "COMMIT"
        Router-->>Personal: "HTTP 200 — Ejemplar vuelve a estar disponible"
    else "resultado == 'deteriorado'"
        UC->>PreRepo: "marcarDevuelto(id, ahoraSql, recibidoPor, 'deteriorado', obs)"
        UC->>MatRepo: "incrementarDeteriorada(materialId, 1)"
        MatRepo->>DB: "UPDATE materiales SET cantidad_deteriorada = cantidad_deteriorada + 1"
        UC->>MovRepo: "registrar(materialId, TipoMovimiento::Deterioro, 1, detalle, recibidoPor)"
        MovRepo->>DB: "INSERT INTO movimientos_inventario (...)"
        Tx->>DB: "COMMIT"
        Router-->>Personal: "HTTP 200 — Ejemplar marcado como deteriorado"
    else "resultado == 'perdido'"
        UC->>PreRepo: "marcarPerdido(id, ahoraSql, recibidoPor, obs)"
        PreRepo->>DB: "UPDATE prestamos SET estado='perdido'..."
        UC->>MatRepo: "incrementarPerdida(materialId, 1)"
        MatRepo->>DB: "UPDATE materiales SET cantidad_perdida = cantidad_perdida + 1"
        UC->>MovRepo: "registrar(materialId, TipoMovimiento::Perdida, 1, detalle, recibidoPor)"
        MovRepo->>DB: "INSERT INTO movimientos_inventario (...)"
        Tx->>DB: "COMMIT"
        Router-->>Personal: "HTTP 200 — Lector pendiente de reposición"
    end
```

---

## 5. Diagrama Entidad-Relación Real (`01_estructura.sql`)

Corresponde exactamente a las **8 tablas InnoDB (`utf8mb4_unicode_ci`)** definidas en [base_de_datos/sql/01_estructura.sql](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/base_de_datos/sql/01_estructura.sql).

```mermaid
erDiagram
    usuarios {
        INT_UNSIGNED id PK
        VARCHAR_15 dni UK
        VARCHAR_100 nombres
        VARCHAR_100 apellidos
        VARCHAR_150 correo UK
        VARCHAR_255 clave_hash
        ENUM rol "admin|bibliotecaria|auxiliar|lector"
        ENUM tipo_lector "estudiante|docente|NULL"
        VARCHAR_20 grado
        VARCHAR_10 seccion
        VARCHAR_10 periodo
        TINYINT_1 activo
        TINYINT_1 debe_cambiar_clave
        INT intentos_fallidos
        DATETIME bloqueado_hasta
        DATETIME ultimo_acceso
        DATETIME creado_en
        DATETIME actualizado_en
    }

    recuperacion_clave {
        INT_UNSIGNED id PK
        INT_UNSIGNED usuario_id FK
        CHAR_64 token_hash
        DATETIME expira_en
        TINYINT_1 usado
        DATETIME creado_en
    }

    configuracion {
        VARCHAR_60 clave PK
        VARCHAR_255 valor
        VARCHAR_255 descripcion
    }

    tipos_material {
        INT_UNSIGNED id PK
        VARCHAR_80 nombre UK
        INT dias_prestamo
        TINYINT_1 hasta_fin_periodo
        TINYINT_1 activo
    }

    materiales {
        INT_UNSIGNED id PK
        VARCHAR_40 codigo UK
        VARCHAR_255 titulo
        VARCHAR_200 autor
        VARCHAR_150 editorial
        SMALLINT anio
        VARCHAR_80 area
        VARCHAR_40 nivel
        VARCHAR_150 tema
        TEXT descripcion
        INT_UNSIGNED tipo_material_id FK
        INT cantidad_total
        INT cantidad_deteriorada
        INT cantidad_perdida
        VARCHAR_80 ubicacion
        TINYINT_1 activo
        INT_UNSIGNED creado_por FK
        DATETIME creado_en
        DATETIME actualizado_en
    }

    movimientos_inventario {
        INT_UNSIGNED id PK
        INT_UNSIGNED material_id FK
        ENUM tipo "alta|importacion|ajuste_cantidad|deterioro|reparado|perdida|reposicion|inactivar|activar|edicion"
        INT cantidad
        VARCHAR_255 observacion
        INT_UNSIGNED usuario_id FK
        DATETIME fecha
    }

    prestamos {
        INT_UNSIGNED id PK
        INT_UNSIGNED material_id FK
        INT_UNSIGNED lector_id FK
        DATETIME fecha_prestamo
        DATE fecha_vencimiento
        INT_UNSIGNED registrado_por FK
        ENUM estado "activo|devuelto|perdido|repuesto"
        DATETIME fecha_devolucion
        INT_UNSIGNED recibido_por FK
        ENUM condicion_devolucion "bueno|deteriorado|NULL"
        DATETIME fecha_reposicion
        INT_UNSIGNED reposicion_por FK
        TINYINT_1 aviso_unico_ejemplar
        INT renovaciones
        VARCHAR_255 observacion
    }

    renovaciones {
        INT_UNSIGNED id PK
        INT_UNSIGNED prestamo_id FK
        DATE fecha_anterior
        DATE fecha_nueva
        VARCHAR_255 justificacion
        INT_UNSIGNED autorizado_por FK
        DATETIME fecha
    }

    usuarios ||--o{ recuperacion_clave : "solicita"
    usuarios ||--o{ materiales : "crea (creado_por)"
    usuarios ||--o{ movimientos_inventario : "audita (usuario_id)"
    usuarios ||--o{ prestamos : "solicita (lector_id)"
    usuarios ||--o{ prestamos : "registra (registrado_por)"
    usuarios ||--o{ prestamos : "recibe (recibido_por)"
    usuarios ||--o{ prestamos : "repone (reposicion_por)"
    usuarios ||--o{ renovaciones : "autoriza (autorizado_por)"
    tipos_material ||--o{ materiales : "clasifica"
    materiales ||--o{ movimientos_inventario : "registra historial"
    materiales ||--o{ prestamos : "circula"
    prestamos ||--o{ renovaciones : "amplia plazo"
```

---

## 6. Invariantes Técnicas Protegidas en Bajo Nivel

| Invariante | Donde se garantiza | Mecanismo |
|---|---|---|
| `disponibles = max(0, cantidad_total - cantidad_deteriorada - cantidad_perdida - prestados)` | [Material.php](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/src/Domain/Catalogo/Entity/Material.php#L57-L61) y consultas SQL | Cálculo dinámico derivado; nunca se almacena un contador desincronizable de disponibles. |
| `cantidad_total >= cantidad_deteriorada + cantidad_perdida + prestados` | `Material::minimoTotalPermitido()` + `GuardarMaterial` + `PoliticaStockMaterial` | Validación previa en dominio + bloqueo `FOR UPDATE` en mutaciones concurrentes. |
| Cero sobrepréstamos y cero dobles devoluciones/reposiciones | `RegistrarPrestamo`, `RegistrarDevolucion`, `RegistrarReposicion` | `PdoTransactionManager::ejecutar()` + `SELECT ... FOR UPDATE` en `materiales` y `prestamos`. |
| Ocultamiento de campos internos al lector (`ubicacion`, `cantidad_deteriorada`, `cantidad_perdida`, `creado_por`) | `Material::aArray(bool $incluirDatosAdministrativos)` | Bandera calculada por `PoliticaPermisos::puede($usuario, 'catalogo.gestionar')` tanto en Web SSR como en API REST. |
| Integridad de zona horaria | `AppConfig`, `SystemClock`, `PdoConnectionFactory` | `America/Lima` (UTC-5) en PHP y `SET time_zone = '-05:00'` en cada conexión PDO. |

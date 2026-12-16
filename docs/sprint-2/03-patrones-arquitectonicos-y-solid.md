# Patrones Arquitectónicos, Patrones de Diseño y Principios SOLID

Este documento cataloga los patrones arquitectónicos y de diseño efectivamente implementados en la refactorización del Sprint 2, junto con la aplicación rigurosa de los cinco principios **SOLID** (contrastando el estado legado frente a la arquitectura actual) y su verificación automatizada.

---

## 1. Catálogo de Patrones Arquitectónicos y de Diseño Aplicados

| # | Patrón | Categoría | Propósito en el sistema | Evidencia real en el repositorio |
|---|---|---|---|---|
| **1** | **Clean Architecture / Onion Architecture** | Arquitectónico | Aísla reglas de negocio e invariantes en 4 capas concéntricas con regla estricta de dependencias hacia el centro. | `src/Domain/`, `src/Application/`, `src/Infrastructure/`, `src/Presentation/` y verificación en [CleanArchitectureDependencyTest.php](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/tests/Architecture/CleanArchitectureDependencyTest.php) |
| **2** | **Ports & Adapters (Hexagonal)** | Arquitectónico | Define puertos estables en `Domain`/`Application` e intercambia adaptadores concretos (PDO vs. `InMemoryFakes`, `SystemClock` vs. reloj fijo en pruebas, `PhpNativeMailer` vs. mailer en memoria). | [ClockInterface.php](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/src/Application/Shared/Port/ClockInterface.php), [MailerInterface.php](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/src/Application/Shared/Port/MailerInterface.php), [PasswordHasherInterface.php](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/src/Application/Shared/Port/PasswordHasherInterface.php) y adaptadores en `src/Infrastructure/` |
| **3** | **Front Controller** | Presentación | Centraliza todo el tráfico HTTP en dos únicos puntos de entrada con seguridad uniforme (sesión, RBAC, CSRF, manejo de excepciones). | [public_html/index.php](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/public_html/index.php) → [WebRouter.php](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/src/Presentation/Web/WebRouter.php); [public_html/api.php](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/public_html/api.php) → [ApiRouter.php](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/src/Presentation/Api/ApiRouter.php) |
| **4** | **Repository** | Persistencia / Dominio | Desacopla la persistencia relacional del dominio mediante contratos expresados en el lenguaje ubicuo (`buscarPorId`, `bloquearParaActualizacion`, `situacionLector`). | [MaterialRepositoryInterface.php](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/src/Domain/Catalogo/Repository/MaterialRepositoryInterface.php) ↔ [PdoMaterialRepository.php](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/src/Infrastructure/Persistence/PdoMaterialRepository.php); [PrestamoRepositoryInterface.php](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/src/Domain/Circulacion/Repository/PrestamoRepositoryInterface.php) ↔ [PdoPrestamoRepository.php](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/src/Infrastructure/Persistence/PdoPrestamoRepository.php) (8 repositorios de dominio) |
| **5** | **Use Case / Command Handler** | Aplicación | Encapsula cada operación de negocio en una clase cohesiva con un método `ejecutar(...)` reutilizable desde Web SSR y API REST v1. | 36 clases en `src/Application/*`, por ejemplo [RegistrarPrestamo.php](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/src/Application/Circulacion/RegistrarPrestamo.php), [RegistrarDevolucion.php](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/src/Application/Circulacion/RegistrarDevolucion.php), [GuardarMaterial.php](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/src/Application/Catalogo/GuardarMaterial.php) |
| **6** | **Strategy** | Comportamiento | Permite seleccionar dinámicamente el formato de exportación de reportes (`xlsx`/fallback `csv`, `pdf`) sin condicionales acoplados al formato dentro del caso de uso. | [ReportExporterInterface.php](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/src/Application/Shared/Port/ReportExporterInterface.php) implementada por [XlsxReportExporter.php](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/src/Infrastructure/Export/XlsxReportExporter.php) y [PdfReportExporter.php](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/src/Infrastructure/Export/PdfReportExporter.php), inyectadas en [GenerarReporte.php](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/src/Application/Consultas/GenerarReporte.php) |
| **7** | **Composition Root / Dependency Injection** | Creacional | Ensambla todo el grafo de objetos en un único lugar mediante inyección por constructor (`private readonly`), eliminando singletons globales ocultos. | [bootstrap/container.php](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/bootstrap/container.php) |
| **8** | **Value Object** | Dominio (DDD) | Objetos inmutables (`readonly`) que validan y normalizan sus propias invariantes al construirse, evitando la obsesión por primitivos. | [Dni.php](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/src/Domain/Shared/ValueObject/Dni.php), [CorreoInstitucional.php](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/src/Domain/Shared/ValueObject/CorreoInstitucional.php), [FechaCalendario.php](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/src/Domain/Shared/ValueObject/FechaCalendario.php), [ReglasPrestamoConfig.php](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/src/Domain/Configuracion/ValueObject/ReglasPrestamoConfig.php), [SituacionLector.php](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/src/Domain/Circulacion/ValueObject/SituacionLector.php) |
| **9** | **CQRS Ligero (Segregación de Lecturas)** | Arquitectónico | Separa las consultas analíticas/agregadas de solo lectura (panel, alertas, historial, reportes) de los comandos de escritura que protegen invariantes transaccionales. | [ConsultasReadRepositoryInterface.php](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/src/Application/Shared/Port/ConsultasReadRepositoryInterface.php) ↔ [PdoConsultasReadRepository.php](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/src/Infrastructure/Persistence/PdoConsultasReadRepository.php) consumido por `src/Application/Consultas/*` |
| **10** | **Transaction Manager (Unit of Work ligero)** | Persistencia | Encapsula `BEGIN / COMMIT / ROLLBACK` detrás de un puerto invocable, garantizando atomicidad sin filtrar `PDO` hacia `Application`. | [TransactionManagerInterface.php](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/src/Application/Shared/Port/TransactionManagerInterface.php) ↔ [PdoTransactionManager.php](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/src/Infrastructure/Persistence/PdoTransactionManager.php) |

---

## 2. Aplicación Rigurosa de los Principios SOLID

### 2.1 S — Single Responsibility Principle (Responsabilidad Única)

> *Cada clase debe tener una sola razón para cambiar.*

- **Antes (código legado eliminado):** un único script como `public_html/paginas/prestamo_nuevo.php` leía `$_POST`, verificaba CSRF, ejecutaba `SELECT ... FOR UPDATE` en `PDO`, validaba cupos y vencidos, insertaba en `prestamos`, y renderizaba todo el HTML de la vista en el mismo archivo.
- **Después (Sprint 2):** las responsabilidades se separaron en unidades cohesivas:
  - Validación de reglas de préstamo: [PoliticaPrestamo.php](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/src/Domain/Circulacion/Policy/PoliticaPrestamo.php).
  - Cálculo de vencimiento sugerido: [CalculadoraVencimiento.php](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/src/Domain/Circulacion/Policy/CalculadoraVencimiento.php).
  - Orquestación transaccional: [RegistrarPrestamo.php](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/src/Application/Circulacion/RegistrarPrestamo.php).
  - Persistencia SQL: [PdoPrestamoRepository.php](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/src/Infrastructure/Persistence/PdoPrestamoRepository.php).
  - Adaptación HTTP Web vs. JSON: [CirculacionController.php](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/src/Presentation/Web/Controller/CirculacionController.php) y [ApiRouter.php](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/src/Presentation/Api/ApiRouter.php).
  - Presentación HTML pura: [templates/circulacion/prestamo_nuevo.php](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/templates/circulacion/prestamo_nuevo.php).

### 2.2 O — Open/Closed Principle (Abierto/Cerrado)

> *Las entidades de software deben estar abiertas a extensión, pero cerradas a modificación.*

- **Antes:** `public_html/paginas/reportes.php` contenía condicionales `if ($formato === 'xlsx') ... elseif ($formato === 'pdf') ...` acoplados directamente a funciones globales de exportación. Añadir un formato nuevo (p. ej. JSON o ODS) obligaba a editar la página y re-probar la generación de reportes.
- **Después:** [GenerarReporte.php](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/src/Application/Consultas/GenerarReporte.php) recibe un arreglo de implementaciones de [ReportExporterInterface.php](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/src/Application/Shared/Port/ReportExporterInterface.php) indexadas por `formato()`. Agregar un nuevo exportador solo requiere crear una nueva clase en `src/Infrastructure/Export/` y registrarla en `$exportadores` dentro de [bootstrap/container.php](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/bootstrap/container.php#L114-L117), sin modificar el caso de uso.

### 2.3 L — Liskov Substitution Principle (Sustitución de Liskov)

> *Toda implementación de un contrato debe poder sustituir a su abstracción sin alterar las garantías esperadas.*

- **Antes:** no existían interfaces de repositorios ni puertos; era imposible sustituir la base de datos MySQL o el envío de correo `mail()` sin romper la ejecución.
- **Después:** los 8 repositorios de dominio y los 10 puertos de aplicación tienen implementaciones de producción (`Pdo*Repository`, `PdoTransactionManager`, `SystemClock`, `NativePasswordHasher`, `PhpNativeMailer`) y sustitutos completos en memoria en [tests/Unit/Support/InMemoryFakes.php](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/tests/Unit/Support/InMemoryFakes.php) (`InMemoryUsuarioRepository`, `InMemoryMaterialRepository`, `InMemoryPrestamoRepository`, `FakeClock`, `FakeMailer`, `PassthroughTx`, etc.). Todos los casos de uso se comportan de forma idéntica bajo ambos conjuntos de implementaciones, validado por las 28 pruebas unitarias y las 4 pruebas de integración con MariaDB.

### 2.4 I — Interface Segregation Principle (Segregación de Interfaces)

> *Ningún cliente debe verse obligado a depender de métodos que no utiliza.*

- **Antes:** funciones utilitarias monolíticas en `public_html/app/hojas.php`, `seguridad.php` y `bd.php` exponían decenas de responsabilidades mezcladas a cada página.
- **Después:** las interfaces están segregadas por capacidad específica:
  - Lectura y escritura de hojas de cálculo separadas en [SpreadsheetReaderInterface.php](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/src/Application/Shared/Port/SpreadsheetReaderInterface.php) (usada por `PrevisualizarPadron` y `PrevisualizarCatalogo`) y [SpreadsheetWriterInterface.php](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/src/Application/Shared/Port/SpreadsheetWriterInterface.php) (usada por `GenerarPlantillaImportacion` y `XlsxReportExporter`), aunque ambas las implemente `SpreadsheetService`.
  - Consultas de lectura segregadas en `ConsultasReadRepositoryInterface` separadas de los repositorios transaccionales (`PrestamoRepositoryInterface`, `MaterialRepositoryInterface`).
  - Seguridad descompuesta en puertos mínimos: `PasswordHasherInterface` (2 métodos) y `TokenGeneratorInterface` (2 métodos).

### 2.5 D — Dependency Inversion Principle (Inversión de Dependencias)

> *Los módulos de alto nivel no deben depender de los de bajo nivel; ambos deben depender de abstracciones.*

- **Antes:** las páginas llamaban directamente a `bd()` (`PDO`), `date()`, `mail()`, `password_hash()` y `$_SESSION`.
- **Después:** todos los casos de uso de `src/Application` dependen exclusivamente de abstracciones (`*RepositoryInterface`, `ClockInterface`, `TransactionManagerInterface`, `PasswordHasherInterface`, `MailerInterface`, `ReportExporterInterface`). Las clases concretas de `src/Infrastructure` dependen de esas mismas interfaces implementándolas, y `bootstrap/container.php` inyecta las instancias concretas en tiempo de arranque.

---

## 3. Verificación Automatizada de Arquitectura

El cumplimiento de Clean Architecture y DIP no queda confiado a revisiones manuales: la suite [CleanArchitectureDependencyTest.php](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/tests/Architecture/CleanArchitectureDependencyTest.php) audita automáticamente en cada ejecución de PHPUnit:

| Prueba automatizada | Regla verificada | Resultado actual |
|---|---|---|
| `testDomainNoTieneDependenciasHaciaCapasExternasNiInfraestructura` | Recorre los 42 archivos PHP de `src/Domain/` y asegura 0 ocurrencias de `Application`, `Infrastructure`, `Presentation`, `Bootstrap`, `PDO` y superglobales HTTP. | **PASS (0 violaciones)** |
| `testApplicationNoDependeDeInfrastructureNiPresentationNiSuperglobales` | Recorre los 46 archivos PHP de `src/Application/` y asegura 0 ocurrencias de `Infrastructure`, `Presentation`, `Bootstrap`, `PDO` y superglobales HTTP. | **PASS (0 violaciones)** |
| `testPlantillasNoContienenSqlNiSuperglobales` | Recorre las 29 plantillas de `templates/` y valida ausencia de SQL (`SELECT/INSERT/UPDATE/DELETE`) y superglobales. | **PASS (0 violaciones)** |
| `testCodigoProceduralLegadoFueEliminadoPorCompleto` | Comprueba que `public_html/app/` y `public_html/paginas/` ya no existen en el repositorio. | **PASS (verificado)** |

# Estilos Arquitectónicos y Decisiones de Arquitectura (ADRs)

Este documento analiza los estilos arquitectónicos candidatos frente a las restricciones reales del **Sistema de Gestión Bibliotecaria de la I.E.P. San Juan**, justifica la adopción de **Clean Architecture en 4 capas (monolito modular)** con entrega dual **Web SSR + API REST v1**, y formaliza las decisiones mediante **Registros de Decisión Arquitectónica (`ADR-001` a `ADR-004`)**.

---

## 1. Análisis Comparativo de Estilos Arquitectónicos

Criterios derivados del levantamiento ([01-levantamiento-informacion.md](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/docs/sprint-1/01-levantamiento-informacion.md)): hosting compartido **cPanel** (PHP 8 + MySQL/MariaDB), cero dependencias externas en producción, facilidad de pruebas unitarias ($\ge 80\,\%$ en lógica de negocio), soporte simultáneo de Web SSR y API REST v1, y equipo pequeño.

| Estilo arquitectónico | Adecuación a cPanel compartido | Testabilidad del dominio | Soporte Web SSR + API REST | Complejidad operativa | Evaluación para I.E.P. San Juan |
|---|---|---|---|---|---|
| **Monolito procedimental / *Page Controller* (AS-IS)** | Alta | Muy baja (SQL, HTTP y sesión acoplados) | Mala (duplica lógica en cada endpoint) | Muy baja | **Descartado:** origen de los problemas de acoplamiento y falta de pruebas. |
| **Monolito por capas tradicional (3 capas)** | Alta | Media (la capa de negocio suele acoplarse a ORM/BD) | Media | Baja | **Insuficiente:** tiende a depender de la persistencia hacia abajo, dificultando pruebas sin MySQL. |
| **MVC clásico (con framework tipo Laravel/Symfony)** | Media *(requiere `vendor/`, Composer y más memoria)* | Media-Alta | Alta | Media | **Descartado por restricción:** introduce alto peso de dependencias en cPanel y acopla el dominio al framework. |
| **Clean Architecture (Monolito modular en 4 capas)** | **Muy alta** *(PHP 8 puro + autoloader PSR-4)* | **Muy alta** *(Domain + Application sin PDO/HTTP)* | **Muy alta** *(dos entregas sobre los mismos casos de uso)* | Baja-Media | **Seleccionado (`ADR-001`):** máximo desacoplamiento y testabilidad manteniendo despliegue simple en cPanel. |
| **Arquitectura Hexagonal (Puertos y Adaptadores)** | Muy alta | Muy alta | Muy alta | Baja-Media | **Complementaria:** adoptada de forma natural dentro de Clean Architecture (puertos en `Domain`/`Application` y adaptadores en `Infrastructure`/`Presentation`). |
| **Microservicios** | Muy baja *(inviable en cPanel compartido)* | Alta (por servicio) | Alta | Muy alta | **Descartado:** sobredimensionado para 910 estudiantes y 1 biblioteca escolar; exige orquestación e infraestructura inexistente. |
| **Serverless (FaaS)** | Nula *(no disponible en cPanel Jupiter)* | Alta | Alta | Media-Alta | **Descartado:** incompatible con el alojamiento contratado y el esquema MySQL local. |

---

## 2. Arquitectura Objetivo — Clean Architecture en 4 Capas

```mermaid
flowchart TB
    subgraph Entrega["Capa de Presentación (src/Presentation + templates/ + public_html/)"]
        Web["Web SSR (public_html/index.php + Controladores Web + templates/)"]
        Api["API REST JSON v1 (public_html/api.php/v1/... + Controladores API + OpenAPI 3.0)"]
        Pwa["PWA (manifest.webmanifest + service-worker.js + assets/)"]
    end

    subgraph Composicion["Raíz de Composición (bootstrap/)"]
        Autoload["bootstrap/autoload.php (PSR-4 propio)"]
        Container["Contenedor de Inyección de Dependencias (Container)"]
    end

    subgraph Aplicacion["Capa de Aplicación (src/Application — Casos de Uso y Puertos)"]
        UC["29 Casos de Uso (Cuentas, Administracion, Catalogo, Circulacion, Consultas, Configuracion)"]
        Ports["Puertos (Clock, PasswordHasher, Mailer, TransactionManager, Exportadores, Lecturas CQRS)"]
    end

    subgraph Dominio["Capa de Dominio (src/Domain — PHP Puro, 0 Dependencias Externas)"]
        Entities["Entidades, Value Objects y Enums"]
        Policies["Políticas y Servicios de Dominio (RN-01..RN-42)"]
        RepoIf["Interfaces de Repositorio"]
    end

    subgraph Infra["Capa de Infraestructura (src/Infrastructure — Adaptadores)"]
        PdoRepos["Repositorios PDO / MySQL (01_estructura.sql)"]
        MailImp["Adaptador Mailer (mail()) y Reloj (America/Lima)"]
        ExpImp["Estrategias de Exportación (XLSX / PDF / CSV nativos)"]
        ConfigImp["Configuración (config/) y Catálogo Fotográfico JSON"]
    end

    Web --> UC
    Api --> UC
    UC --> Entities
    UC --> Policies
    UC --> RepoIf
    UC --> Ports

    PdoRepos -. implementa .-> RepoIf
    PdoRepos -. implementa .-> Ports
    MailImp -. implementa .-> Ports
    ExpImp -. implementa .-> Ports
    ConfigImp -. implementa .-> Ports

    Container --> Web
    Container --> Api
    Container --> UC
    Container --> PdoRepos
    Container --> MailImp
    Container --> ExpImp
    Autoload --> Container
```

### Regla de Dependencias y Organización de Módulos

- **Namespace raíz:** `Biblioteca\` mapeado a `src/`.
- **Módulos (contextos delimitados):** `Cuentas`, `Administracion`, `Catalogo`, `Circulacion`, `Consultas` y `Configuracion`.
- **Patrones de diseño aplicados:**
  - *Repository*: interfaces en `src/Domain`, implementaciones PDO/MySQL en `src/Infrastructure`.
  - *Use Case / Command Handler + DTO*: un caso de uso por operación de negocio en `src/Application`.
  - *Dependency Injection*: contenedor ligero `Container` ensamblado exclusivamente en `bootstrap/`.
  - *Front Controller*: `public_html/index.php` (Web SSR) y `public_html/api.php` (API REST v1).
  - *Strategy*: exportadores intercambiables (`XlsxExporter`, `CsvExporter`, `PdfExporter`) para reportes y plantillas.
  - *Value Object*: encapsulación de invariantes (por ejemplo DNI, Correo institucional, Código de material, Rango de fechas).
  - *CQRS ligero*: consultas de lectura optimizadas (catálogo paginado, alertas, panel, reportes) separadas de los comandos de escritura que protegen invariantes.

---

## 3. Registros de Decisión Arquitectónica (ADRs)

### ADR-001 — Adopción de Clean Architecture como Monolito Modular en 4 Capas
- **Estado:** Aceptado (15/12/2026)
- **Contexto:** El código legado en `public_html/paginas/*.php` mezcla presentación HTML, lógica de negocio y consultas SQL, impidiendo pruebas unitarias y reutilización de reglas entre la interfaz web y futuros clientes. Al mismo tiempo, la institución opera sobre un único alojamiento compartido cPanel con MySQL.
- **Decisión:** Refactorizar el sistema como un **monolito modular bajo Clean Architecture en 4 capas** (`Domain`, `Application`, `Infrastructure`, `Presentation`) organizado en 6 módulos funcionales (`Cuentas`, `Administracion`, `Catalogo`, `Circulacion`, `Consultas`, `Configuracion`), imponiendo la regla estricta de dependencias hacia adentro (0 referencias de `Domain` a `Infrastructure` o `Presentation`) y separando el árbol web público (`public_html/`) del núcleo de aplicación (`src/`, `templates/`, `bootstrap/`, `config/`).
- **Alternativas descartadas:** Monolito 3 capas acoplado a SQL/ORM (baja testabilidad aislada); Microservicios (inviable en cPanel compartido y desproporcionado para el volumen escolar).
- **Consecuencias:**
  - *Positivas:* pruebas unitarias rápidas en memoria con cobertura $\ge 80\,\%$ en `Domain + Application`; evolución segura para futuros módulos del backlog (`RF-58`..`RF-66`, `RF-42`); despliegue único simple.
  - *Negativas / Trade-offs:* mayor cantidad de archivos/clases (DTOs, puertos, handlers) frente a scripts procedimentales, mitigado mediante convenciones claras PSR-4 y contenedor `Container` en `bootstrap/`.

### ADR-002 — PHP 8 Puro sin Framework de Producción y Autoloader PSR-4 Propio
- **Estado:** Aceptado (15/12/2026)
- **Contexto:** El servidor de producción es un hosting compartido cPanel (`ares.servidoraweb.net:2083`) donde los administradores despliegan actualizaciones mediante el Administrador de archivos o paquetes ZIP, sin garantías de acceso SSH ni ejecución de Composer en producción. El sistema ya cuenta con librerías nativas probadas para `.xlsx` (`ZipArchive`) y `.pdf` (`PdfTabla`).
- **Decisión:** Implementar el núcleo en **PHP 8 estricto sin frameworks ni dependencias de terceros en producción**, cargando clases del namespace `Biblioteca\` mediante un autoloader PSR-4 propio (`bootstrap/autoload.php`). **Composer y PHPUnit** se emplean opcionalmente solo en entornos de desarrollo y CI para pruebas automatizadas y análisis de cobertura.
- **Alternativas descartadas:** Migrar a Laravel o Symfony (requiere subir miles de archivos en `vendor/`, aumenta huella de memoria en hosting compartido y añade curva de mantenimiento innecesaria para el equipo escolar).
- **Consecuencias:**
  - *Positivas:* despliegue ultraligero en cPanel, cero vulnerabilidades transitivas de paquetes de terceros en producción, arranque de petición rápido (`p95 < 800 ms`) y compatibilidad total con PHP 8.x estándar.
  - *Negativas / Trade-offs:* el equipo mantiene su propio enrutador ligero, contenedor DI y helpers CSRF/sesión; por su tamaño acotado (< 500 líneas en total), el costo de mantenimiento es bajo y está cubierto por pruebas.

### ADR-003 — Entrega Dual (Web SSR + API REST JSON v1) sobre los Mismos Casos de Uso
- **Estado:** Aceptado (15/12/2026)
- **Contexto:** El portal escolar necesita conservar su interfaz Web SSR accesible, ligera y compatible con el rediseño Stitch y PWA (`public_html/index.php`), pero también requiere una API REST estructurada y documentada para interacciones asíncronas, pruebas automatizadas de contrato/carga y futura integración con otros servicios escolares.
- **Decisión:** Exponer los **mismos 29 casos de uso** de `Biblioteca\Application` a través de dos puntos de entrada en `public_html/`:
  1. `public_html/index.php` → controladores Web SSR + `templates/` (con sesiones `BIBSJ` y CSRF).
  2. `public_html/api.php/v1/...` → controladores REST JSON v1 con respuestas homogéneas, códigos HTTP estándar (`200`, `201`, `400`, `401`, `403`, `404`, `409`, `422`) y documentación **OpenAPI 3.0 / Swagger UI**.
- **Alternativas descartadas:** Reemplazar Web SSR por una SPA JavaScript (añadiría build Node.js, complejidad SEO/accesibilidad y rompería la simplicidad del rediseño Stitch); mantener endpoints ad hoc (`api_buscar.php`, `api_codigo.php`) duplicando lógica.
- **Consecuencias:**
  - *Positivas:* fuente única de verdad para reglas de negocio y permisos (0 duplicación entre Web y API); contrato abierto verificable con pruebas automáticas y k6; preservación total de la experiencia visual actual.
  - *Negativas / Trade-offs:* requiere mantener mapeadores de respuesta (HTML vs. JSON) y pruebas para ambas capas de presentación.

### ADR-004 — Adopción de Spec Kit (*Specification-Driven Development*) para la Gobernanza
- **Estado:** Aceptado (15/12/2026)
- **Contexto:** En la evolución histórica del sistema surgieron desalineaciones entre documentos de requisitos (numeración antigua `RF-01`..`RF-21` frente a la consolidación `RF-01`..`RF-67`), código y alcance real (como `RF-42` y `RF-58`..`RF-66`).
- **Decisión:** Adoptar **Spec Kit** (`.specify/memory/constitution.md` + `specs/001`..`specs/007/spec.md`) como marco de desarrollo guiado por especificaciones, vinculando cada requisito funcional oficial (`RF-xx`) con historias priorizadas, escenarios de aceptación *Dado/Cuando/Entonces*, casos de uso (`CU-xx`), reglas de negocio (`RN-xx`) y pruebas PHPUnit.
- **Alternativas descartadas:** Documentación informal dispersa o comentarios ad hoc en scripts PHP (probó generar ambigüedad en los alcances por rol y en los requisitos fuera de rama).
- **Consecuencias:**
  - *Positivas:* criterios de aceptación explícitos antes de codificar/refactorizar, trazabilidad auditable y control estricto de alcance frente al backlog.
  - *Negativas / Trade-offs:* exige mantener sincronizados `specs/` y `docs/sprint-1/05-trazabilidad.md` cuando cambie una regla o se incorpore un módulo del backlog.

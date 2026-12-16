# Servidores y Componentes de Despliegue

Este documento especifica la topología de servidores del **Sistema de Gestión Bibliotecaria — I.E.P. San Juan (Ayacucho)**, la composición del paquete de despliegue, el endurecimiento de seguridad en **cPanel (tema Jupiter)**, la guía paso a paso de instalación en producción, las pruebas de verificación post-despliegue y el plan de respaldo y *rollback*.

> [!IMPORTANT]
> **Nota de seguridad sobre accesos a cPanel:** En esta documentación se referencia únicamente el host oficial del panel (`https://ares.servidoraweb.net:2083`). Los tokens de sesión de cPanel (`cpsess...`, parámetros `post_login=...`) son efímeros e intransferibles y **nunca** deben copiarse en repositorios, correos ni documentos técnicos.

---

## 1. Inventario de Servidores y Entornos

### 1.1 Servidor Web y de Aplicaciones (Producción — cPanel)
- **Host de administración:** `https://ares.servidoraweb.net:2083` (cPanel, tema **Jupiter**).
- **Servidor HTTP:** Apache HTTP Server con soporte `.htaccess` (`mod_headers`, `mod_authz_core`).
- **Intérprete PHP:** PHP 8.1+ ejecutado vía PHP-FPM / LSAPI gestionado desde cPanel (**Seleccionar versión de PHP** o **Administrador de MultiPHP**).
- **Seguridad de transporte:** TLS 1.2/1.3 gestionado automáticamente por **AutoSSL / Let's Encrypt** en cPanel sobre el dominio institucional (ejemplo: `https://biblioteca.iesanjuan.edu.pe`).
- **Responsabilidad:** servir la aplicación Web SSR (`public_html/index.php`), la API REST v1 + Swagger UI (`public_html/api.php`), los activos estáticos (`public_html/assets/`), el manifiesto PWA y ejecutar el núcleo Clean Architecture ubicado fuera del *docroot*.

### 1.2 Servidor de Base de Datos (Producción — MySQL + phpMyAdmin)
- **Motor:** MySQL 5.7+ / MariaDB 10.3+ accesible localmente por la aplicación en `localhost` (puerto interno `3306`, sin exposición pública a Internet).
- **Convención cPanel:** base de datos y usuario con prefijo de cuenta cPanel (ejemplo en `config/config.example.php`: `bbsjuan_biblioteca` y usuario `bbsjuan_biblio` con privilegios mínimos sobre esa única base).
- **Parámetros físicos:** motor `InnoDB`, conjunto de caracteres `utf8mb4`, colación `utf8mb4_unicode_ci`, zona horaria de sesión fijada a `-05:00` en `PdoConnectionFactory`.
- **Herramienta DBA:** **phpMyAdmin** integrado en cPanel Jupiter para importación de esquema (`01_estructura.sql`), carga de catálogo (`catalogo-drive.sql`), inspección y exportaciones SQL de respaldo.

### 1.3 Servicio de Correo Institucional (cPanel)
- **Propósito:** envío de enlaces temporales de recuperación de contraseña (`RF-05`) desde `Biblioteca\Infrastructure\Mail\PhpNativeMailer`.
- **Remitente configurado:** `no-responder@iesanjuan.edu.pe` (`correo_remitente` en `config/config.php`), enviado con cabecera `From`, `Reply-To` y parámetro *envelope sender* `-f` sobre `mail()` / MTA local de cPanel.
- **Autenticación DNS recomendada:** registros SPF, DKIM y DMARC verificados desde **cPanel → Correo electrónico → Entregabilidad de correo electrónico**.

### 1.4 Clientes (Usuarios Finales + PWA)
- **Perfiles:** Administrador, Bibliotecaria, Auxiliar y Lectores (910 estudiantes + docentes) desde navegadores modernos en PC de biblioteca, laptops y teléfonos móviles.
- **PWA:** `public_html/manifest.webmanifest` y `public_html/service-worker.js` almacenan únicamente la carcasa visual (*shell* estático `biblioteca-san-juan-shell-v4`); toda navegación autenticada se solicita siempre a la red (*network-only* con respaldo visual a `?p=login` si no hay conectividad).

### 1.5 Entorno Local de Desarrollo y QA
- **Runtime:** PHP 8.5 + servidor local en `http://127.0.0.1:8080`.
- **Base de datos QA:** MariaDB 11.4.7 en `127.0.0.1:3307` (aislada de producción).
- **Verificación:** PHPUnit 11.5 (`tests/Unit`, `tests/Architecture`, `tests/Integration`), PHPDBG (`artifacts/coverage/`) y Grafana k6 (`tests/k6/smoke.js`, `tests/k6/load.js`).

---

## 2. Diagrama de Despliegue

```mermaid
flowchart LR
    subgraph Clientes["Clientes (Red Escolar / Internet)"]
        WebClient["Navegador Web Escritorio y Movil"]
        PwaClient["PWA Instalada (Service Worker shell-v4)"]
    end

    subgraph CPanelHost["Servidor cPanel Jupiter (ares.servidoraweb.net)"]
        subgraph Docroot["Docroot Publico (/home/usuario/public_html/)"]
            Htaccess[".htaccess (Seguridad HTTP y Bloqueos)"]
            IndexPhp["index.php (Front Controller Web SSR)"]
            ApiPhp["api.php (Front Controller API REST v1)"]
            StaticAssets["manifest.webmanifest + service-worker.js + assets/ (CSS, JS, WOFF2, WebP, catalogo.json)"]
        end

        subgraph FueraDocroot["Nucleo Fuera de Docroot (/home/usuario/biblioteca/ o padre)"]
            Bootstrap["bootstrap/ (autoload.php, container.php)"]
            SrcCode["src/ (Domain, Application, Infrastructure, Presentation)"]
            Templates["templates/ (29 vistas SSR + Swagger UI)"]
            ConfigPriv["config/config.php (Permisos 0600 — Fuera de Git)"]
        end

        subgraph ServiciosInternos["Servicios Internos del Alojamiento"]
            MySQL["MySQL / MariaDB (localhost:3306 — InnoDB utf8mb4, 8 tablas)"]
            PhpMyAdmin["phpMyAdmin (Panel DBA cPanel :2083)"]
            MailSvc["Servicio Correo cPanel / SMTP (no-responder@iesanjuan.edu.pe)"]
        end
    end

    subgraph EntornoQA["Entorno Local de Desarrollo y QA"]
        LocalApp["PHP 8.5 + PHPUnit 11.5 + PHPDBG + k6"]
        LocalDB["MariaDB 11.4.7 (127.0.0.1:3307)"]
        LocalApp -->|"PDO TCP :3307"| LocalDB
    end

    WebClient -->|"HTTPS :443 (TLS AutoSSL)"| Htaccess
    PwaClient -->|"HTTPS :443 (Cookie BIBSJ)"| Htaccess
    Htaccess --> IndexPhp
    Htaccess --> ApiPhp
    Htaccess --> StaticAssets

    IndexPhp -->|"require PHP local"| Bootstrap
    ApiPhp -->|"require PHP local"| Bootstrap
    Bootstrap --> SrcCode
    Bootstrap --> Templates
    Bootstrap --> ConfigPriv

    SrcCode -->|"PDO localhost:3306"| MySQL
    SrcCode -->|"mail() / sendmail"| MailSvc
    PhpMyAdmin -->|"Admin SQL / Backup :3306"| MySQL
    LocalApp -.->|"Paquete ZIP sanitizado hacia cPanel :2083"| CPanelHost
```

---

## 3. Componentes del Paquete de Despliegue y Disposición Física

### 3.1 Inventario del Paquete de Producción

| Ruta en el repositorio | Incluir en producción | Destino en servidor cPanel | Observaciones |
|---|:---:|---|---|
| `src/` | **Sí** | Fuera de `public_html` | 4 capas Clean Architecture (`Domain`, `Application`, `Infrastructure`, `Presentation`). |
| `templates/` | **Sí** | Fuera de `public_html` | 29 plantillas PHP SSR y vista `api/swagger.php`. |
| `bootstrap/` | **Sí** | Fuera de `public_html` | `autoload.php` (PSR-4 nativo) y `container.php`. |
| `config/config.example.php` | **Sí (plantilla)** | Fuera de `public_html` | Copiar en el servidor como `config/config.php` y completar credenciales reales. |
| `public_html/` | **Sí** | Docroot (`public_html/`) | `index.php`, `api.php`, `.htaccess`, `manifest.webmanifest`, `service-worker.js`, `assets/` (incluye `assets/catalogo/`). |
| `base_de_datos/sql/01_estructura.sql` | **Solo instalación inicial** | Importar vía phpMyAdmin (no dejar en `public_html/`) | Crea las 8 tablas, reglas base, 4 tipos de material y usuario `admin@iesanjuan.edu.pe`. |
| `base_de_datos/importaciones/catalogo-drive.sql` | **Opcional (carga inicial)** | Importar vía phpMyAdmin | Registra los libros del catálogo institucional preservando existentes. |
| `tests/`, `tools/`, `vendor/`, `phpunit.xml`, `composer.json` | **No** | Excluir del paquete | Exclusivos de desarrollo/QA. |
| `docs/`, `specs/`, `.specify/`, `.agents/`, `.git/` | **No** | Excluir del paquete | Documentación interna y control de versiones. |
| `Respaldo/`, `artifacts/`, `outputs/`, `*.zip`, `*:Zone.Identifier` | **No** | Excluir del paquete | Archivos de respaldo local o artefactos de pruebas. |
| `Ingreso.txt`, `base_de_datos/sql/02_datos_demo.sql` | **No (prohibido)** | Nunca subir a producción | `Ingreso.txt` contiene credenciales operativas locales; `02_datos_demo.sql` es solo para pruebas. |

### 3.2 Disposición Física de Carpetas en cPanel

Existen **dos variantes válidas** según si el sitio ocupa el dominio principal (`public_html/`) o un subdominio/carpeta dedicada:

#### Variante A — Carpeta dedicada fuera de `public_html` (Recomendada para orden y multi-sitios)
```text
/home/<usuario_cpanel>/
├── biblioteca/                   (FUERA del docroot público — permisos 0755)
│   ├── bootstrap/
│   │   ├── autoload.php
│   │   └── container.php
│   ├── config/
│   │   ├── config.example.php
│   │   └── config.php            (permisos 0600 o 0640 — NUNCA en public_html)
│   ├── src/
│   ├── templates/
│   └── respaldos_sql/            (solo copias de respaldo privadas)
└── public_html/                  (docroot público servido por Apache)
    ├── .htaccess
    ├── index.php
    ├── api.php
    ├── manifest.webmanifest
    ├── service-worker.js
    └── assets/
        ├── css/
        ├── js/
        ├── fonts/
        ├── img/
        └── catalogo/             (catalogo.json + carpetas INV-2026-xxx/*.webp)
```

> [!IMPORTANT]
> **Ajuste necesario en Variante A o en subdominio/subcarpeta:** Por defecto, `public_html/index.php` (línea 8) y `public_html/api.php` (línea 8) definen `$raizProyecto = dirname(__DIR__);`.
> - Si `src/`, `templates/`, `bootstrap/` y `config/` se colocan en `/home/<usuario_cpanel>/biblioteca/`, cambie esa línea en ambos archivos a:
>   `$raizProyecto = dirname(__DIR__) . '/biblioteca';`
> - Si el sistema se publica en un subdominio con docroot `/home/<usuario_cpanel>/biblioteca.iesanjuan.edu.pe/`, ajuste `$raizProyecto` a `/home/<usuario_cpanel>/biblioteca` (o ubique `src/`, `templates/`, `bootstrap/`, `config/` en el directorio padre inmediato del docroot).

#### Variante B — Núcleo directo en el directorio padre de `public_html` (Sin editar `index.php` ni `api.php`)
```text
/home/<usuario_cpanel>/
├── bootstrap/
├── config/config.php             (permisos 0600)
├── src/
├── templates/
└── public_html/                  (docroot público; dirname(__DIR__) resuelve /home/<usuario_cpanel>)
```

#### Compatibilidad de configuración (`AppConfig`)
`Biblioteca\Infrastructure\Config\AppConfig::cargar()` busca la configuración en este orden estricto:
1. `$raizProyecto . '/config/config.php'` (ubicación recomendada fuera de `public_html`).
2. `$raizPublica . '/config/config.php'` (respaldo heredado para instalaciones previas, protegido por `public_html/config/.htaccess` con `Require all denied`).

---

## 4. Seguridad, Permisos POSIX y Endurecimiento

### 4.1 Matriz de Permisos POSIX en cPanel

| Recurso | Permiso octal | Significado |
|---|---|---|
| Directorios (`biblioteca/`, `src/`, `templates/`, `bootstrap/`, `public_html/`, `assets/`) | `0755` | Lectura/ejecución para propietario y servidor web; escritura solo propietario. |
| Archivos PHP, CSS, JS, JSON, WebP, `.htaccess` | `0644` | Lectura para el servidor web; escritura solo propietario. |
| `config/config.php` | `0600` (o `0640` si PHP corre con grupo separado) | Impide lectura por otros usuarios del servidor compartido. |
| Carpeta `respaldos_sql/` | `0700` | Respaldos SQL accesibles únicamente por el propietario de la cuenta cPanel. |

### 4.2 Endurecimiento Apache (`public_html/.htaccess`)

El archivo `public_html/.htaccess` incluido en la rama aplica las siguientes capas de defensa:
- **`Options -Indexes`:** bloquea el listado de directorios en todo el árbol público.
- **Cabeceras de seguridad (`mod_headers`):**
  - `X-Content-Type-Options: nosniff` (evita *MIME sniffing*).
  - `X-Frame-Options: SAMEORIGIN` (mitiga *clickjacking*).
  - `Referrer-Policy: strict-origin-when-cross-origin`.
- **Bloqueo de archivos sensibles (`mod_authz_core`):** deniega acceso HTTP directo (`Require all denied`) a archivos ocultos (`^\.`), `.sql`, `.md`, `.json`, `composer.json`, `composer.lock` y `phpunit.xml`.
- **Excepciones controladas:** permite explícitamente `manifest.webmanifest` y `catalogo.json` para el funcionamiento de la PWA y las portadas del catálogo.
- **Protección de respaldo legado:** `public_html/config/.htaccess` contiene `Require all denied` en caso de que exista temporalmente un archivo en `public_html/config/`.

### 4.3 Endurecimiento de Sesiones, Cookies y Secretos

- **Cookie de sesión (`PhpSessionStore`):** nombre dedicado `BIBSJ`, `lifetime = 0` (sesión de navegador), `httponly = true`, `samesite = Lax`, `secure = true` automáticamente cuando la petición entra por HTTPS (`$request->esHttps()`).
- **Regeneración tras autenticación:** `session_regenerate_id(true)` y rotación de token CSRF de 256 bits (`bin2hex(random_bytes(32))`) al iniciar sesión.
- **Gestión de secretos:** `config/config.php` nunca se versiona en Git (`.gitignore`), siempre debe tener `'debug' => false` en producción y contraseña MySQL única de alta entropía (>= 16 caracteres).

---

## 5. Guía Paso a Paso de Despliegue en cPanel Jupiter

### Paso 1 — Preparar el paquete limpio desde el entorno local
1. Verifique que la suite de pruebas pase en local (`composer test`) y que no existan modificaciones sin revisar.
2. Genere dos archivos ZIP limpios (excluyendo `tests/`, `vendor/`, `docs/`, `specs/`, `.git/`, `Respaldo/`, `Ingreso.txt`, `*.zip` y `*:Zone.Identifier`):
   - `nucleo-biblioteca.zip`: contiene `bootstrap/`, `config/config.example.php`, `src/` y `templates/`.
   - `public-html-biblioteca.zip`: contiene el contenido de `public_html/` (`.htaccess`, `index.php`, `api.php`, `manifest.webmanifest`, `service-worker.js`, `assets/`).

### Paso 2 — Crear base de datos y usuario en cPanel Jupiter
1. Ingrese a **cPanel (`https://ares.servidoraweb.net:2083`)**.
2. Abra **Bases de datos → Administrar mis bases de datos** (o **Asistente de bases de datos MySQL**).
3. Cree la base de datos (ejemplo: `bbsjuan_biblioteca`).
4. Cree el usuario MySQL dedicado (ejemplo: `bbsjuan_biblio`) con una contraseña generada de 20+ caracteres.
5. Asocie el usuario a la base de datos y otorgue los privilegios necesarios sobre esa base (`SELECT`, `INSERT`, `UPDATE`, `DELETE`, `CREATE`, `ALTER`, `INDEX`, `LOCK TABLES` o todos los privilegios sobre la base del proyecto).

### Paso 3 — Importar la estructura SQL en phpMyAdmin
1. En cPanel Jupiter, abra **Bases de datos → phpMyAdmin**.
2. En el panel izquierdo, seleccione la base recién creada (`bbsjuan_biblioteca`).
3. Abra la pestaña **Importar**, seleccione `base_de_datos/sql/01_estructura.sql`, formato **SQL**, conjunto de caracteres **utf-8** y pulse **Importar / Continuar**.
4. Verifique en la pestaña **Estructura** que existan exactamente las **8 tablas** en motor `InnoDB` y colación `utf8mb4_unicode_ci`:
   `configuracion`, `materiales`, `movimientos_inventario`, `prestamos`, `recuperacion_clave`, `renovaciones`, `tipos_material`, `usuarios`.
5. *(Opcional en carga inicial de catálogo)* Importe `base_de_datos/importaciones/catalogo-drive.sql` siguiendo [CARGA-PADRON-Y-CATALOGO-CPANEL.md](../CARGA-PADRON-Y-CATALOGO-CPANEL.md).

### Paso 4 — Subir archivos y configurar rutas
1. Abra **Archivos → Administrador de archivos** en cPanel Jupiter (active **Mostrar archivos ocultos (dotfiles)** en **Configuración** para ver `.htaccess`).
2. Cree la carpeta `/home/<usuario_cpanel>/biblioteca/` (fuera de `public_html`), cargue `nucleo-biblioteca.zip` y extráigalo allí; luego elimine el ZIP.
3. Abra `/home/<usuario_cpanel>/public_html/`, cargue `public-html-biblioteca.zip` y extráigalo allí; elimine el ZIP.
4. Si usó la Variante A (`/home/<usuario_cpanel>/biblioteca/`), edite la línea 8 de `public_html/index.php` y `public_html/api.php` para que apunte a `$raizProyecto = dirname(__DIR__) . '/biblioteca';`.
5. Dentro de `/home/<usuario_cpanel>/biblioteca/config/`, copie `config.example.php` como `config.php`, edite las claves reales (`url_base`, `debug => false`, `db.host => 'localhost'`, `db.name`, `db.user`, `db.pass`, `correo_remitente`) y asigne permisos **`0600`**.

### Paso 5 — Verificar versión PHP, extensiones, HTTPS y correo
1. En **Software → Seleccionar versión de PHP** (o **Administrador de MultiPHP**), confirme PHP **8.1 o superior** y verifique activadas `pdo_mysql`, `mbstring`, `zip`, `xml`, `openssl`, `iconv`.
2. En **Seguridad → SSL/TLS Status**, confirme que AutoSSL esté activo para el dominio y habilite **Forzar redirección HTTPS** en **Dominios**.
3. En **Correo electrónico → Cuentas de correo**, confirme la existencia de `no-responder@iesanjuan.edu.pe` y valide SPF/DKIM en **Entregabilidad de correo electrónico**.

---

## 6. Verificación Post-Despliegue

Ejecute estas comprobaciones inmediatamente después del paso a producción:

| # | Verificación | URL / Acción | Resultado esperado |
|---|---|---|---|
| 1 | **Salud de API y BD** | `GET https://<dominio>/api.php/v1/health` | HTTP `200`, JSON con `"estado": "ok"` y `"bd": "conectada"`, fecha en zona horaria `America/Lima`. |
| 2 | **Contrato OpenAPI** | `GET https://<dominio>/api.php/v1/openapi.json` | HTTP `200`, `"openapi": "3.0.3"` y lista completa de endpoints v1. |
| 3 | **Documentación interactiva** | `GET https://<dominio>/api.php/v1/docs` | Carga Swagger UI sin errores y muestra los 7 grupos de endpoints. |
| 4 | **Acceso Web SSR y primer ingreso** | `GET https://<dominio>/index.php?p=login` | Carga login con diseño Stitch; al ingresar con `admin@iesanjuan.edu.pe`, exige cambio obligatorio de contraseña (`RF-43`). |
| 5 | **Protección `.htaccess`** | Intentar `GET https://<dominio>/.htaccess`, `composer.json` o `config/config.php` | HTTP `403 Forbidden` o `404 Not Found` (nunca expone contenido). |
| 6 | **PWA y Catálogo Fotográfico** | `GET https://<dominio>/manifest.webmanifest` y `assets/catalogo/catalogo.json` | HTTP `200`; Service Worker `biblioteca-san-juan-shell-v4` registrado en DevTools; portada de `INV-2026-182` visible. |
| 7 | **Cookie segura** | Inspeccionar cabecera `Set-Cookie` en DevTools tras login | `BIBSJ=...; path=/; secure; HttpOnly; SameSite=Lax`. |
| 8 | **Correo de recuperación (`RF-05`)** | Solicitar recuperación desde `?p=recuperar` con cuenta de prueba | Correo entregado con enlace HTTPS válido y token almacenado como SHA-256 en `recuperacion_clave`. |

---

## 7. Plan de Respaldo y Rollback

### Antes de cada despliegue sobre un entorno existente
1. **Respaldo de base de datos:** en cPanel Jupiter → **Asistente de copias de seguridad → Respaldar → Bases de datos MySQL** (o phpMyAdmin → **Exportar → SQL** con `ADD DROP TABLE`), guardando copia local cifrada con marca de fecha `biblioteca_YYYYMMDD_HHMM.sql.gz`.
2. **Respaldo de código y configuración:** comprimir en `/home/<usuario_cpanel>/respaldos_previos/` las carpetas `biblioteca/` y `public_html/` (preservando `config/config.php` y `public_html/assets/catalogo/`).

### Procedimiento de Rollback (objetivo RTO < 15 minutos)
1. **Activar página temporal de mantenimiento** (o renombrar temporalmente el directorio afectado).
2. **Restaurar código anterior:** renombrar `biblioteca/` → `biblioteca_fallida/` y restaurar `biblioteca_previa/` → `biblioteca/` (ídem con los archivos PHP/JS/CSS de `public_html/`, manteniendo intacto `config/config.php`).
3. **Restaurar base de datos (solo si se aplicó un cambio SQL):** desde **phpMyAdmin → Importar**, cargar el respaldo `biblioteca_YYYYMMDD_HHMM.sql.gz` tomado antes de la intervención.
4. **Verificar recuperación:** comprobar `GET /api.php/v1/health`, iniciar sesión de prueba y confirmar la integridad de los últimos préstamos en la tabla `prestamos`.
5. **Registrar incidente:** documentar la causa raíz a partir del `error_log` de cPanel antes de programar un nuevo intento de despliegue.

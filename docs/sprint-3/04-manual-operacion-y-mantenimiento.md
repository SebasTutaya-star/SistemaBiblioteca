# Manual de Operación y Mantenimiento

Este manual establece los procedimientos operativos estándar para la puesta en producción, monitoreo, respaldo, seguridad, actualización anual de datos y mantenimiento evolutivo del **Sistema de Gestión Bibliotecaria — I.E.P. San Juan (Ayacucho)** sobre **cPanel Jupiter (`https://ares.servidoraweb.net:2083`)**.

---

## 1. Checklist de Puesta en Producción (`ares.servidoraweb.net:2083`)

Verifique y marque cada punto antes de habilitar el acceso a la comunidad educativa:

### Infraestructura y archivos
- [ ] Versión de PHP seleccionada en cPanel: **8.1 o superior** con extensiones `pdo`, `pdo_mysql`, `mbstring`, `zip`, `xml`, `openssl` e `iconv` activas.
- [ ] Carpeta del núcleo (`bootstrap/`, `src/`, `templates/`, `config/`) ubicada **fuera de `public_html/`** (permisos `0755` en directorios, `0644` en archivos).
- [ ] `config/config.php` creado desde `config/config.example.php` con credenciales productivas reales, `'debug' => false`, `'url_base'` con `https://` sin barra final, `'zona_horaria' => 'America/Lima'` y permisos **`0600`**.
- [ ] `public_html/.htaccess` presente y activo (`Options -Indexes`, cabeceras de seguridad y bloqueos verificados con HTTP `403`/`404`).
- [ ] **Saneamiento previo obligatorio:** verificada la ausencia total en el servidor de `Ingreso.txt`, `02_datos_demo.sql`, `tests/`, `vendor/`, `docs/`, `specs/`, archivos `*.zip` temporales y metadatos `*:Zone.Identifier`.

### Base de datos y acceso inicial
- [ ] Base de datos MySQL creada en cPanel y esquema `01_estructura.sql` importado (8 tablas `InnoDB`, `utf8mb4_unicode_ci`).
- [ ] Primer ingreso realizado con `admin@iesanjuan.edu.pe` y **contraseña temporal sembrada por `01_estructura.sql` rotada de inmediato** por una clave institucional robusta.
- [ ] Cuentas de **Bibliotecaria** y **Auxiliar** creadas con sus roles exactos y verificadas contra la matriz de permisos (`?p=roles`).
- [ ] Parámetros de **Reglas de préstamo** (`?p=reglas`) revisados para el periodo académico vigente (`periodo_actual`, `fin_periodo_academico`, límites de estudiante/docente, días de alerta).

### Servicios, PWA y pruebas funcionales
- [ ] Certificado SSL (AutoSSL / Let's Encrypt) vigente y redirección automática de HTTP a HTTPS activa.
- [ ] `GET /api.php/v1/health` retorna HTTP `200`, `"estado": "ok"` y `"bd": "conectada"`.
- [ ] `GET /api.php/v1/docs` carga Swagger UI correctamente.
- [ ] Prueba real de flujo completo: buscar material → registrar préstamo → renovar → registrar devolución → exportar reporte XLSX y PDF.
- [ ] Prueba real de recuperación de contraseña (`?p=recuperar`) confirmando recepción del correo desde `no-responder@iesanjuan.edu.pe`.
- [ ] Catálogo fotográfico verificado (`public_html/assets/catalogo/catalogo.json` + carpetas `INV-2026-xxx/`).

---

## 2. Monitoreo y Diagnóstico

### 2.1 Comprobación de Disponibilidad (Healthcheck)
El sistema expone un endpoint de diagnóstico ligero sin credenciales que valida tanto la ejecución PHP como una consulta activa (`SELECT 1`) sobre MySQL:

```text
GET https://<dominio>/api.php/v1/health
```

**Respuesta saludable esperada (`HTTP 200`):**
```json
{
  "estado": "ok",
  "app": "Sistema de Gestión Bibliotecaria I.E.P. San Juan",
  "fecha": "2026-12-29 09:30:00",
  "bd": "conectada"
}
```

- **Frecuencia recomendada:** verificación diaria en horario de apertura escolar (08:00) y posterior a cualquier mantenimiento en cPanel.
- **Indicador de alerta:** cualquier código `HTTP 500`, tiempo de respuesta sostenido superior a `800 ms` o fallo en el campo `bd` requiere inspección inmediata de logs.

### 2.2 Revisión de Logs en cPanel Jupiter
1. **Errores de Apache y acceso:** en cPanel Jupiter → **Métricas → Errores** (muestra los últimos 300 errores del servidor web, incluyendo bloqueos `.htaccess`, 404 de portadas y errores 500).
2. **Registro de errores PHP (`error_log`):** en **Administrador de archivos**, revisar periódicamente `/home/<usuario_cpanel>/public_html/error_log` (o la ruta configurada en PHP-FPM). Allí se registran excepciones no capturadas y advertencias de `PhpNativeMailer` (`No se pudo enviar el correo a ...`).
3. **Seguimiento de correo (`RF-05`):** en **Correo electrónico → Seguimiento de entrega**, confirmar el estado `Accepted` de los mensajes enviados desde `no-responder@iesanjuan.edu.pe`.
4. **Uso de recursos:** en la barra lateral de cPanel Jupiter, vigilar **Uso de disco** (especialmente tras cargar nuevas portadas `.webp`), **Uso de base de datos MySQL** e **Inodos**.

---

## 3. Política de Respaldos y Prueba de Restauración

### 3.1 Frecuencia y Retención Recomendadas

| Tipo de respaldo | Frecuencia | Mecanismo en cPanel | Retención sugerida |
|---|---|---|---|
| **Base de datos MySQL (`bbsjuan_biblioteca`)** | Semanal (viernes al cierre) + **antes de cada carga masiva o actualización** | **Asistente de copias de seguridad → Respaldar → Bases de datos MySQL** o **phpMyAdmin → Exportar (SQL + gzip)** | Últimas 8 semanas + cierre anual de periodo académico |
| **Archivos de aplicación y portadas (`biblioteca/` + `public_html/`)** | Mensual + antes de cada cambio de versión | **Asistente de copias de seguridad → Respaldar → Directorio principal** | Últimos 3 meses + respaldo base de inicio de año |
| **Configuración privada (`config/config.php`)** | Ante cada cambio de credenciales | Copia cifrada fuera del repositorio Git y bajo custodia de Dirección/TI | Versión vigente + inmediata anterior |

### 3.2 Procedimiento de Respaldo Manual en phpMyAdmin
1. Ingrese a **cPanel (`ares.servidoraweb.net:2083`) → Bases de datos → phpMyAdmin**.
2. Seleccione la base de datos de la biblioteca (ejemplo: `bbsjuan_biblioteca`).
3. Abra la pestaña **Exportar**, elija método **Personalizado**, formato **SQL**, compresión **gzipped**, y marque **Agregar sentencia `DROP TABLE / VIEW / PROCEDURE / FUNCTION / EVENT / TRIGGER`**.
4. Descargue el archivo y guárdelo con convención `respaldo_biblioteca_YYYYMMDD.sql.gz` en un almacenamiento institucional protegido (nunca dentro de `public_html/` ni en Git).

### 3.3 Prueba Trimestral de Restauración
Una vez por trimestre (o antes del inicio del año escolar), importe el último respaldo `.sql.gz` en una base de datos temporal de pruebas (local o secundaria en cPanel) y verifique:
- Conteo consistente de filas en `usuarios`, `materiales`, `prestamos`, `movimientos_inventario` y `renovaciones`.
- Ausencia de errores de integridad referencial (`FOREIGN KEY`).

---

## 4. Rotación de Credenciales y Saneamiento de Seguridad

> [!CAUTION]
> **Acción obligatoria antes de producción:** El archivo `Ingreso.txt` presente en el entorno de trabajo local contiene credenciales operativas que **jamás deben publicarse en producción ni conservarse en copias compartidas**. Elimine `Ingreso.txt` del entorno de distribución y rote todas las contraseñas que hayan figurado en archivos de texto plano.

### 4.1 Calendario y Alcance de Rotación

| Credencial | Cuándo rotar | Procedimiento |
|---|---|---|
| **Cuenta inicial `admin@iesanjuan.edu.pe` (sembrada por `01_estructura.sql`)** | **Inmediatamente** tras la instalación inicial | Iniciar sesión; el sistema fuerza `?p=cambiar_clave` (`debe_cambiar_clave = 1`). |
| **Contraseña de usuario MySQL (`db.pass`)** | Al finalizar puesta en marcha inicial, cada cambio de encargado TI o ante sospecha de exposición | 1) Cambiar clave en **cPanel → Bases de datos MySQL → Usuarios actuales**; 2) Actualizar `db.pass` en `config/config.php`; 3) Verificar `/api.php/v1/health`. |
| **Acceso a cPanel (`ares.servidoraweb.net:2083`)** | Semestralmente o al cambiar responsable institucional | Cambiar en **cPanel → Contraseña y seguridad**; activar 2FA si el proveedor lo ofrece. |
| **Cuenta de correo `no-responder@iesanjuan.edu.pe`** | Anualmente o ante cambio de responsable | Actualizar en **cPanel → Cuentas de correo**. |
| **Tokens de sesión cPanel (`cpsess...`)** | N/A (efímeros por sesión) | Cerrar siempre sesión en cPanel al terminar y nunca copiar URLs con `cpsess...` en notas o capturas. |

### 4.2 Verificación de Seguridad Periódica
- Confirmar que `'debug' => false` permanezca inalterado en `config/config.php`.
- Confirmar permisos `0600` en `config/config.php`.
- Verificar que la tabla `recuperacion_clave` no acumule tokens vencidos antiguos (puede purgarse de forma segura con `DELETE FROM recuperacion_clave WHERE expira_en < NOW() OR usado = 1;` desde phpMyAdmin).

---

## 5. Actualización Anual del Padrón y del Catálogo

El procedimiento detallado con capturas de pasos se mantiene en [CARGA-PADRON-Y-CATALOGO-CPANEL.md](../CARGA-PADRON-Y-CATALOGO-CPANEL.md). Como resumen operativo anual:

### 5.1 Padrón Anual de Estudiantes (Módulo `?p=padron`)
1. **Respaldar la base MySQL** antes de iniciar.
2. Preparar el archivo Excel (`.xlsx`) con columnas exactas en la fila 1:
   `DNI | Nombres | Apellidos | Correo | Tipo | Grado | Sección`
   (formato **Texto** en la columna `DNI` para preservar ceros iniciales).
3. Dividir el padrón en lotes de máximo **50 registros** (para el padrón de 910 estudiantes: 18 lotes de 50 + 1 lote de 10) para evitar agotamiento de tiempo de ejecución al generar hashes `bcrypt`.
4. En cada lote, ingresar el **Periodo académico** (ej. `2026` o `2027`), dejar **desmarcada** la opción *«Desactivar a los lectores que no figuren en este padrón»* mientras se cargan lotes parciales, pulsar **Validar archivo** (confirmar `Filas con errores = 0`) y luego **Aplicar padrón**.
5. Si el DNI ya existía, el sistema actualiza grado/sección/correo conservando el `id` del lector y todo su historial de préstamos.
6. Al finalizar todos los lotes, desactivar manualmente o en un cierre controlado a los egresados del periodo anterior, y actualizar `periodo_actual` y `fin_periodo_academico` en **Reglas de préstamo (`?p=reglas`)**.
7. Guardar los Excel originales en privado (fuera de `public_html` y de Git).

### 5.2 Catálogo Bibliográfico y Portadas Fotográficas
- **Altas o ajustes pequeños:** usar **Catálogo → Nuevo material** (`?p=material_form`) o **Importar catálogo** (`?p=importar`) con la plantilla `.xlsx` descargada desde `?p=plantilla`.
- **Carga masiva SQL (inventario inicial o expansión):** respaldar primero la BD y ejecutar en phpMyAdmin únicamente scripts incrementales idempotentes (`catalogo-drive.sql`, sin `DROP TABLE`).
- **Portadas fotográficas:** subir el ZIP con `catalogo.json` y carpetas `INV-2026-xxx/*.webp` dentro de `public_html/assets/catalogo/`, extraer en cPanel y verificar una ficha en `?p=catalogo`.

---

## 6. Procedimiento de Actualización de Versión sin Pérdida de Datos

Para desplegar una nueva versión del código sobre una instalación en producción **sin perder préstamos, usuarios ni portadas**:

1. **Coordinar ventana de mantenimiento** (preferentemente fuera del horario de atención escolar).
2. **Respaldar antes de tocar nada:**
   - Descargar respaldo SQL completo de MySQL desde cPanel/phpMyAdmin.
   - Comprimir una copia de respaldo de `biblioteca/` y `public_html/` dentro de `/home/<usuario_cpanel>/respaldos_previos/`.
3. **Preservar archivos persistentes del entorno:**
   - **NO sobrescribir** `/home/<usuario_cpanel>/biblioteca/config/config.php`.
   - **NO sobrescribir ni borrar** `/home/<usuario_cpanel>/public_html/assets/catalogo/` (portadas y `catalogo.json`).
   - **NO ejecutar** `01_estructura.sql` (contiene `DROP TABLE IF EXISTS`). Si la nueva versión incluye cambios de esquema, aplicar únicamente el script de migración `ALTER TABLE` probado previamente en QA.
4. **Actualizar el núcleo fuera del docroot:**
   - Reemplazar limpiamente las carpetas `src/`, `templates/` y `bootstrap/` dentro de `/home/<usuario_cpanel>/biblioteca/` (eliminando archivos PHP obsoletos de versiones anteriores).
5. **Actualizar los archivos públicos:**
   - Actualizar `public_html/index.php`, `public_html/api.php`, `public_html/.htaccess`, `public_html/manifest.webmanifest`, `public_html/service-worker.js`, `public_html/assets/css/` y `public_html/assets/js/`.
   - Si se modificaron CSS/JS, verificar que el nombre de caché en `service-worker.js` (`CACHE = 'biblioteca-san-juan-shell-vX'`) se haya incrementado para invalidar cachés antiguas en los navegadores.
   - Si se usa la Variante A (`/home/<usuario_cpanel>/biblioteca/`), confirmar que `$raizProyecto` en `index.php` y `api.php` mantenga la ruta correcta.
6. **Validar post-actualización:**
   - Comprobar `GET /api.php/v1/health` (`HTTP 200`, `"bd": "conectada"`).
   - Iniciar sesión, revisar el Panel de inicio, abrir un préstamo activo y confirmar la visibilidad de portadas en el Catálogo.
   - Revisar `error_log` en cPanel para confirmar cero advertencias o errores fatales.
7. **Ante cualquier anomalía crítica:** ejecutar el **Plan de Rollback** documentado en [02-servidores-y-componentes-despliegue.md](02-servidores-y-componentes-despliegue.md#7-plan-de-respaldo-y-rollback).

---

## 7. Guía Rápida de Resolución de Incidencias

| Síntoma | Causa probable | Acción correctiva |
|---|---|---|
| `Falta el archivo config/config.php` | Archivo no creado o `$raizProyecto` apunta a otra ruta. | Verificar existencia y permisos (`0600`) en `/home/<usuario>/biblioteca/config/config.php` y revisar `$raizProyecto` en `index.php` y `api.php`. |
| `No se pudo conectar con la base de datos` | Credenciales incorrectas en `config.php` o usuario sin privilegios en cPanel. | Validar `db.host` (`localhost`), `db.name`, `db.user`, `db.pass` y privilegios en **cPanel → Bases de datos MySQL**. |
| Error al importar `.xlsx` («no tiene habilitada la extensión ZIP») | Extensión `zip` desactivada en PHP de cPanel. | Habilitar `zip` en **cPanel → Seleccionar versión de PHP** o guardar la planilla como `.csv` UTF-8 como alternativa inmediata. |
| Timeout (`504` / error 30 s) al subir el padrón | Lote demasiado grande de estudiantes en una sola petición. | Dividir en lotes de 50 alumnos o menos y validar cada lote por separado. |
| Usuarios ven estilos antiguos tras actualizar | Caché persistente del Service Worker en el navegador. | Incrementar la constante `CACHE` en `service-worker.js` y pedir recarga forzada (`Ctrl+Shift+R`). |
| No llegan correos de recuperación (`RF-05`) | Remitente no creado en cPanel o rechazo SPF/DKIM en el buzón destino. | Verificar cuenta `no-responder@iesanjuan.edu.pe`, revisar **Seguimiento de entrega** en cPanel y validar SPF/DKIM en **Entregabilidad de correo electrónico**; como contingencia, el Administrador puede restablecer la clave desde **Usuarios (`?p=usuarios`)**. |

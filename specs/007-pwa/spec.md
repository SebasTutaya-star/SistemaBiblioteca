# Especificación Funcional: Aplicación Web Instalable (PWA)

**Rama de característica:** `007-pwa`  
**Creada:** 2026-12-15  
**Estado:** Aprobada (Línea base Sprint 1)  
**Entrada:** Capa de Presentación (`CU-29`) — Requisito oficial `RF-67`.

## Escenarios de Usuario y Pruebas *(obligatorio)*

### Historia de Usuario 1 — Instalación de la biblioteca con identidad institucional (Prioridad: P2)

Cualquier usuario (estudiante, docente o personal) puede instalar la biblioteca escolar como aplicación web (PWA) en su teléfono, tablet o computadora con el icono oficial de la I.E.P. San Juan y abrirla en modo independiente (`standalone`).

**Por qué esta prioridad:** Facilita el acceso cotidiano desde dispositivos móviles sin requerir publicación en tiendas de aplicaciones ni costo adicional.

**Prueba independiente:** Puede probarse validando la respuesta HTTP y estructura de `manifest.webmanifest`, los iconos PWA en `public_html/assets/img/pwa/`, las etiquetas `<meta>`/`<link>` en la plantilla base y el registro de `service-worker.js`.

**Escenarios de aceptación:**

1. **Dado** un navegador compatible sobre HTTPS (o `localhost`), **Cuando** el usuario carga el portal, **Entonces** el navegador obtiene `manifest.webmanifest` válido (`display: standalone`, `lang: es-PE`, `theme_color: #1e3a8a`, iconos `192x192`, `512x512` y `maskable`) y habilita el botón *Instalar aplicación* (`data-pwa-instalar`).
2. **Dado** un dispositivo iOS (Safari), **Cuando** el usuario abre la pantalla pública de ingreso, **Entonces** se incluyen `apple-touch-icon` y pantallas de arranque (`apple-touch-startup-image`) para orientaciones vertical y horizontal.

---

### Historia de Usuario 2 — Protección de privacidad en modo sin conexión (Prioridad: P1)

Cuando el dispositivo pierde conexión a internet, la aplicación no expone datos privados de sesiones anteriores en caché y muestra únicamente la pantalla pública de ingreso cacheada, informando que las operaciones requieren conexión.

**Por qué esta prioridad:** Es crítico evitar que datos personales de estudiantes o préstamos queden almacenados en caché local en equipos compartidos.

**Prueba independiente:** Puede probarse inspeccionando y verificando la lógica de `service-worker.js` y simulando navegación offline sobre una ruta autenticada.

**Escenarios de aceptación:**

1. **Dado** el *Service Worker* instalado, **Cuando** el usuario navega a cualquier página (`request.mode === 'navigate'`) con conexión disponible, **Entonces** siempre solicita la respuesta fresca a la red sin guardar páginas autenticadas en `CacheStorage`.
2. **Dado** el dispositivo sin conexión, **Cuando** intenta navegar al sistema, **Entonces** el *Service Worker* entrega únicamente el recurso cacheado `./index.php?p=login` y nunca datos de usuarios, préstamos ni reportes (`RN-42`).
3. **Dado** una nueva versión del *Service Worker* (`CACHE`), **Cuando** se activa, **Entonces** elimina automáticamente las cachés de versiones anteriores.

---

### Casos Borde

- ¿Qué ocurre con peticiones `POST` o llamadas a la API REST (`/api.php/v1/...`)? El *Service Worker* ignora todo método distinto de `GET` y toda ruta que no sea navegación o recurso estático bajo `/assets/` o `manifest.webmanifest`.
- ¿Qué ocurre si el navegador no soporta `beforeinstallprompt`? El botón `data-pwa-instalar` permanece oculto (`hidden`) sin generar errores JavaScript.

## Requisitos *(obligatorio)*

### Requisitos Funcionales

- **FR-001** *(RF-67)*: El sistema DEBE servir un `manifest.webmanifest` válido con nombre institucional `"Biblioteca Escolar · I.E. San Juan"`, `display: "standalone"`, `start_url: "./index.php?p=login"` e iconos `192x192`, `512x512` y `maskable`.
- **FR-002** *(RF-67)*: El sistema DEBE registrar un `service-worker.js` que precachee exclusivamente el cascarón visual estático (`SHELL`) y la pantalla pública de login, prohibiendo almacenar en caché páginas autenticadas o respuestas de la API (`RN-42`).
- **FR-003** *(RF-67)*: El sistema DEBE exponer en la capa de presentación el botón accesible de instalación (`data-pwa-instalar`) y metadatos móviles (`theme-color`, `apple-mobile-web-app-capable`, `apple-touch-icon` y pantallas de arranque).

### Entidades Clave

- No introduce entidades de dominio ni tablas en base de datos (responsabilidad exclusiva de `src/Presentation`, `templates/` y `public_html/`).

## Criterios de Éxito *(obligatorio)*

### Resultados Medibles

- **SC-001**: `manifest.webmanifest` pasa validación JSON y referencia 100 % de iconos existentes en `public_html/assets/img/pwa/`.
- **SC-002**: 0 respuestas autenticadas y 0 respuestas de `/api.php/v1/` almacenadas en `CacheStorage` (`RN-42`).
- **SC-003**: Todos los archivos declarados en `SHELL` de `service-worker.js` existen y responden HTTP `200` sin errores de precarga.

## Supuestos

- El despliegue en producción en cPanel cuenta con certificado HTTPS activo, requisito obligatorio de los navegadores para habilitar el registro del *Service Worker* e instalación PWA.
- Las operaciones de cuenta y circulación requieren conectividad continua; no se contempla sincronización offline en cola.

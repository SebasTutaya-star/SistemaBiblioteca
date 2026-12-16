# Plan de Implementación: Aplicación Web Instalable (PWA)

**Rama:** `refactor/clean-architecture-speckit` (`007-pwa`) | **Fecha:** 2026-12-27 | **Especificación:** [spec.md](./spec.md)

## Resumen

Mantener y desacoplar dentro de la nueva capa de Presentación (`templates/layout/` y `public_html/`) la capacidad de aplicación web instalable (`CU-29` / `RF-67`): manifiesto institucional `manifest.webmanifest`, juego completo de iconos (`192x192`, `512x512`, `maskable`, `apple-touch-icon` y pantallas de arranque iOS), botón accesible `data-pwa-instalar` y `service-worker.js` con estricta política de privacidad que jamás cachea páginas autenticadas ni respuestas de `/api.php/v1/` (`RN-42`).

## Contexto Técnico

- **Lenguaje / Versión:** HTML5 semántico, CSS3, JavaScript vanilla (ES6+), PHP 8 (plantillas `templates/layout/`).
- **Dependencias principales:** Cero bundlers ni dependencias Node.js; compatible con HTTPS en cPanel y `localhost`.
- **Almacenamiento:** `CacheStorage` del navegador exclusivamente para recursos estáticos públicos (`SHELL`) y `./index.php?p=login`. Ninguna tabla en BD.
- **Pruebas:** Verificación estructural de `manifest.webmanifest`, existencia de iconos y `SHELL`, inspección de políticas de `service-worker.js` y prueba de carga/renderizado `GET /index.php?p=login` en `PdoAndApiIntegrationTest` y `k6`.
- **Plataforma objetivo:** Navegadores modernos de escritorio, Android (Chrome/Edge) e iOS (Safari).
- **Tipo de proyecto:** Capa de presentación progresiva (PWA) sobre Web SSR.
- **Metas de rendimiento:** Arranque del cascarón visual en `< 1 s`; `login SSR` verificado con `p95 = 91.18 ms` en `k6 smoke`.
- **Restricciones:** 0 respuestas autenticadas ni llamadas a `/api.php/v1/` almacenadas en caché (`RN-42`); sin errores JS cuando el navegador no soporta `beforeinstallprompt`.
- **Alcance:** Exclusivo de `public_html/` y `templates/layout/`.

## Verificación de la Constitución (*Constitution Check*)

| Principio | Estado | Evidencia |
|---|---|---|
| I. Clean Architecture | APROBADO | Responsabilidad aislada en `Presentation`/`public_html/`; 0 impacto en `Domain` o `Application`. |
| II. Entrega dual Web SSR + API REST | APROBADO | `service-worker.js` excluye explícitamente `/api.php/v1/` y métodos distintos de `GET`. |
| III. SDD + Testing | APROBADO | Verificación en `CleanArchitectureDependencyTest` (plantillas sin SQL/superglobales), `PdoAndApiIntegrationTest` y `k6`. |
| IV. Seguridad y privacidad | APROBADO | Política network-first sin almacenamiento de páginas autenticadas (`RN-42`). |
| V. Portabilidad cPanel | APROBADO | Archivos estáticos directos en `public_html/` sin proceso de compilación. |
| VI. Estándares y accesibilidad | APROBADO | Metadatos `lang="es-PE"`, `theme-color: #1e3a8a`, botón accesible `data-pwa-instalar`. |

## Estructura del Proyecto

### Documentación de la característica
```text
specs/007-pwa/
├── spec.md
├── plan.md
└── tasks.md
```

### Código fuente (raíz del repositorio)
```text
public_html/
├── manifest.webmanifest
├── service-worker.js
└── assets/
    ├── css/pwa.css
    ├── js/{app.js,interfaz.js}
    └── img/pwa/
        ├── apple-touch-icon.png
        ├── icon-192.png
        ├── icon-512.png
        ├── icon-maskable-512.png
        └── inicio/*.png               # Pantallas de arranque iOS

templates/layout/
├── layout_inicio.php                  # Enlaces manifest, theme-color, apple-touch-icon y botón instalar
├── arranque_pwa.php                   # Metadatos apple-touch-startup-image
└── layout_fin.php
```

**Decisión de estructura:** Todos los artefactos PWA residen exclusivamente en `public_html/` y las plantillas de layout `templates/layout/`, manteniendo el núcleo de negocio agnóstico a la plataforma cliente.

## Registro de Complejidad

No existen violaciones a la Constitución.

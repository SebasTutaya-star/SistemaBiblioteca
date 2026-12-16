---
description: "Lista de tareas de implementación para 007-pwa"
---

# Tareas: Aplicación Web Instalable — PWA (`007-pwa`)

**Entrada:** `specs/007-pwa/spec.md`, `specs/007-pwa/plan.md`  
**Requisitos cubiertos:** `RF-67` (`CU-29`, `RN-42`)

## Fase 1: Historia de Usuario 1 — Instalación con identidad institucional (P2)

- [X] T001 [P] [US1] Mantener y verificar `public_html/manifest.webmanifest` (`display: standalone`, `lang: es-PE`, `theme_color: #1e3a8a`, `start_url: ./index.php?p=login`) e iconos en `public_html/assets/img/pwa/`
- [X] T002 [P] [US1] Migrar etiquetas `<link rel="manifest">`, `apple-touch-icon`, pantallas de arranque iOS (`templates/layout/arranque_pwa.php`) y botón `data-pwa-instalar` a las nuevas plantillas limpias en `templates/layout/layout_inicio.php`
- [X] T003 [US1] Verificar captura segura de `beforeinstallprompt` y manejo progresivo en `public_html/assets/js/app.js` y estilos `public_html/assets/css/pwa.css`

## Fase 2: Historia de Usuario 2 — Protección de privacidad en modo sin conexión (P1)

- [X] T004 [US2] Verificar en `public_html/service-worker.js` que solo precachea `SHELL` público y `./index.php?p=login`, ignora métodos `!= GET`, nunca cachea rutas autenticadas ni `/api.php/v1/` (`RN-42`) y purga cachés antiguas en `activate`
- [X] T005 [US2] Confirmar que `GET /index.php?p=login` responde HTTP `200` sin errores desde `WebRouter` (`PdoAndApiIntegrationTest` y `k6 smoke.js`)

## Fase 3: Verificación en Producción (Sprint 3)

- [X] T006 Validar que `templates/layout/*.php` no contienen SQL ni superglobales vía `CleanArchitectureDependencyTest`
- [ ] T007 [Sprint 3] Ejecutar auditoría Lighthouse PWA / Accesibilidad sobre HTTPS real tras el despliegue en cPanel

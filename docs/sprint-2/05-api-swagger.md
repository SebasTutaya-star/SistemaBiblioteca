# Documentación de la API REST v1 y Swagger / OpenAPI 3.0.3

Este documento detalla el diseño, la seguridad, el catálogo completo de endpoints, los esquemas de datos y los ejemplos de consumo de la **API REST JSON v1** del **Sistema de Gestión Bibliotecaria — I.E.P. San Juan (Ayacucho)**.

---

## 1. Arquitectura Dual sobre los Mismos Casos de Uso

En cumplimiento del **Principio II de la Constitución** y de `ADR-003`, la API REST v1 no duplica ninguna regla de negocio ni consulta SQL:

- **Punto de entrada:** [public_html/api.php](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/public_html/api.php) inicializa `Biblioteca\Bootstrap\Container`, levanta `Request::desdeGlobales()` y la sesión `PhpSessionStore`, y delega en [ApiRouter.php](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/src/Presentation/Api/ApiRouter.php).
- **Reutilización directa:** cada ruta de `ApiRouter` invoca exactamente las mismas instancias de `src/Application/*` que utiliza `WebRouter` (`IniciarSesion`, `BuscarMateriales`, `GuardarMaterial`, `RegistrarPrestamo`, `RegistrarDevolucion`, `RenovarPrestamo`, `RegistrarReposicion`, `GenerarReporte`, etc.).
- **Mapeo semántico de excepciones de dominio a HTTP:**
  - `AuthorizationException` → `401 Unauthorized` (sin sesión / cuenta inactiva) o `403 Forbidden` (sin permiso RBAC).
  - `NotFoundException` → `404 Not Found`.
  - `ConflictException` → `409 Conflict` (préstamo ya cerrado, conflicto de estado o advertencias pendientes de confirmación explícita).
  - `ValidationException` → `422 Unprocessable Entity` con objeto `errores` por campo.

---

## 2. Autenticación, Sesión y Control RBAC

| Mecanismo | Detalle implementado |
|---|---|
| **Esquema OpenAPI** | `SessionCookie` (`apiKey` en cookie `BIBSJ`). |
| **Propiedades de la cookie** | `HttpOnly = true`, `SameSite = Lax`, `Secure = true` en HTTPS; regeneración de ID en login (`PhpSessionStore`). |
| **Inicio de sesión** | `POST /api.php/v1/auth/login` con JSON `{"correo": "...", "clave": "..."}` aplicando bloqueo tras 5 fallos / 10 min (`RN-02`). |
| **Autorización en servidor** | Todo endpoint protegido pasa por `exigirAutenticacion()` (valida sesión y `activo = 1`) y `exigirPermiso($usuario, '<permiso>')` vía [PoliticaPermisos.php](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/src/Domain/Shared/Policy/PoliticaPermisos.php). |
| **Privacidad del lector** | En `GET /v1/materiales` y `GET /v1/materiales/{id}`, si el usuario no posee `catalogo.gestionar`, `Material::aArray(false)` omite `ubicacion`, `cantidad_deteriorada`, `cantidad_perdida` y `creado_por`. |

---

## 3. Contrato OpenAPI 3.0.3 y Acceso a Swagger UI

- **Fuente única del contrato:** [OpenApiSpecification.php](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/src/Presentation/Api/OpenApiSpecification.php).
- **Artefacto estático exportado:** [docs/openapi/openapi.json](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/docs/openapi/openapi.json) (`openapi: "3.0.3"`, `info.version: "1.0.0"`).
- **Endpoint dinámico JSON:** `GET /api.php/v1/openapi.json`.
- **Visor interactivo Swagger UI:** `GET /api.php/v1/docs` (o `/api.php/`), renderizado mediante [templates/api/swagger.php](file:///c:/Users/tranp_3bhil36/.codex/worktrees/biblioteca-stitch-ui/SistemaBiblioteca/templates/api/swagger.php).

### Cómo abrir Swagger UI en local

```powershell
# 1. Levantar servidor embebido apuntando a public_html/
php -S 127.0.0.1:8080 -t public_html

# 2. Abrir en el navegador:
# http://127.0.0.1:8080/api.php/v1/docs
```

> **Uso interactivo:** en Swagger UI, ejecute primero `POST /v1/auth/login` con las credenciales de prueba del entorno; el navegador almacenará la cookie `BIBSJ` automáticamente y permitirá invocar el resto de endpoints protegidos desde el botón *Try it out*.

---

## 4. Catálogo Completo de Endpoints (`/api.php`)

| Módulo | Método | Ruta | Permiso RBAC | CU / RF | Códigos HTTP |
|---|---|---|---|---|---|
| **Sistema** | `GET` | `/v1/health` | Público | Salud BD (`SELECT 1`) | `200`, `500` |
| **Sistema** | `GET` | `/v1/openapi.json` | Público | Contrato OpenAPI 3.0.3 | `200` |
| **Sistema** | `GET` | `/v1/docs` | Público | Visor Swagger UI | `200` |
| **Cuentas** | `POST` | `/v1/auth/login` | Público | `CU-01` / `RF-01`, `RF-03`, `RF-43` | `200`, `401` |
| **Cuentas** | `POST` | `/v1/auth/logout` | Sesión | `CU-02` / `RF-06` | `200` |
| **Cuentas** | `GET` | `/v1/auth/me` | Autenticado | `CU-01`, `CU-06` / `RF-02`, `RF-10` | `200`, `401` |
| **Catálogo** | `GET` | `/v1/materiales` | `catalogo.consultar` | `CU-12` / `RF-12`, `RF-13` | `200`, `401`, `403` |
| **Catálogo** | `POST` | `/v1/materiales` | `catalogo.gestionar` | `CU-14` / `RF-47`, `RF-48` | `201`, `401`, `403`, `422` |
| **Catálogo** | `GET` | `/v1/materiales/codigo/sugerir` | `catalogo.gestionar` | `CU-14` / `RF-48` | `200`, `401`, `403` |
| **Catálogo** | `GET` | `/v1/materiales/codigo/verificar` | `catalogo.gestionar` | `CU-14` / `RF-48` | `200`, `401`, `403` |
| **Catálogo** | `GET` | `/v1/materiales/{id}` | `catalogo.consultar` | `CU-13` / `RF-12`, `RF-13`, `RF-51` | `200`, `401`, `403`, `404` |
| **Catálogo** | `PUT` | `/v1/materiales/{id}` | `catalogo.gestionar` | `CU-14` / `RF-47`, `RF-49` | `200`, `401`, `403`, `404`, `422` |
| **Catálogo** | `POST` | `/v1/materiales/{id}/estado` | `catalogo.gestionar` | `CU-15` / `RF-50` | `200`, `401`, `403`, `404`, `422` |
| **Circulación** | `GET` | `/v1/prestamos` | `prestamos.gestionar` | `CU-22` / `RF-18`, `RF-39` | `200`, `401`, `403` |
| **Circulación** | `POST` | `/v1/prestamos` | `prestamos.gestionar` | `CU-18` / `RF-27..34`, `RF-54` | `201`, `401`, `403`, `409`, `422` |
| **Circulación** | `POST` | `/v1/prestamos/{id}/devolucion` | `prestamos.gestionar` | `CU-19` / `RF-36..38` | `200`, `401`, `403`, `404`, `409`, `422` |
| **Circulación** | `POST` | `/v1/prestamos/{id}/renovacion` | `prestamos.renovar` | `CU-20` / `RF-35`, `RF-55` | `200`, `401`, `403`, `404`, `422` |
| **Circulación** | `POST` | `/v1/prestamos/{id}/reposicion` | `prestamos.gestionar` | `CU-21` / `RF-40` | `200`, `401`, `403`, `404`, `409` |
| **Consultas** | `GET` | `/v1/mis-prestamos` | `historial.propio` | `CU-23` / `RF-11`, `RF-39` | `200`, `401`, `403` |
| **Consultas** | `GET` | `/v1/historial` | `historial.general` | `CU-24` / `RF-17`, `RF-41` | `200`, `401`, `403` |
| **Consultas** | `GET` | `/v1/alertas` | `alertas.ver` | `CU-25` / `RF-19`, `RF-39` | `200`, `401`, `403` |
| **Consultas** | `GET` | `/v1/reportes/{tipo}` | `reportes.generar` | `CU-26` / `RF-57` | `200`, `401`, `403` |
| **Configuración** | `GET` | `/v1/reglas` | `prestamos.reglas` | `CU-28` / `RF-53` | `200`, `401`, `403` |
| **Configuración** | `PUT` | `/v1/reglas` | `prestamos.reglas` | `CU-28` / `RF-53` | `200`, `401`, `403`, `422` |
| **Administración** | `GET` | `/v1/usuarios` | `usuarios.gestionar` | `CU-07` / `RF-07` | `200`, `401`, `403` |
| **Administración** | `POST` | `/v1/usuarios` | `usuarios.gestionar` | `CU-07` / `RF-07`, `RF-09` | `201`, `401`, `403`, `422` |
| **Administración** | `GET` | `/v1/roles` | `usuarios.gestionar` | `CU-11` / `RF-02`, `RF-07` | `200`, `401`, `403` |

> **Total:** 27 operaciones (24 rutas activas en `ApiRouter`, 25 operaciones documentadas en `OpenApiSpecification` más las utilidades `codigo/sugerir` y `codigo/verificar`).

---

## 5. Esquemas JSON Principales (`components.schemas`)

| Esquema | Uso | Campos requeridos / clave |
|---|---|---|
| `ErrorResponse` | Respuestas `401`, `403`, `404`, `409`, `422` | `error` *(req)*, `errores` *(mapa campo→mensaje)* |
| `LoginRequest` | `POST /v1/auth/login` | `correo`, `clave` |
| `Usuario` | Respuesta de perfil y listado | `id`, `dni`, `nombres`, `apellidos`, `nombre_completo`, `correo`, `rol`, `tipo_lector`, `grado`, `seccion`, `activo`, `debe_cambiar_clave` |
| `Material` | Ficha y búsqueda de catálogo | `id`, `codigo`, `titulo`, `autor`, `area`, `nivel`, `cantidad_total`, `prestados`, `disponibles`, `activo` (+ `ubicacion`, `cantidad_deteriorada`, `cantidad_perdida` solo para personal) |
| `MaterialInput` | `POST /v1/materiales`, `PUT /v1/materiales/{id}` | `codigo`, `titulo`, `cantidad_total` *(req)* + metadatos bibliográficos |
| `PrestamoInput` | `POST /v1/prestamos` | `lector_id`, `material_id`, `fecha_vencimiento` *(req)*, `observacion`, `confirmar_advertencias` |
| `DevolucionInput` | `POST /v1/prestamos/{id}/devolucion` | `resultado` (`bueno` \| `deteriorado` \| `perdido`), `observacion` |
| `RenovacionInput` | `POST /v1/prestamos/{id}/renovacion` | `fecha_nueva` (`YYYY-MM-DD`), `justificacion` (≥ 5 caracteres) |
| `ReposicionInput` | `POST /v1/prestamos/{id}/reposicion` | `observacion` (opcional, máx. 200 caracteres) |

---

## 6. Ejemplos de Consumo con `curl`

> Los ejemplos utilizan credenciales ficticias de demostración y un archivo temporal de cookies (`cookies.txt`). No almacene credenciales reales en scripts versionados.

### 6.1 Verificar salud del servicio

```bash
curl -s http://127.0.0.1:8080/api.php/v1/health
```

Respuesta `200 OK`:
```json
{
  "estado": "ok",
  "app": "Sistema de Gestión Bibliotecaria I.E.P. San Juan",
  "fecha": "2026-12-26 10:15:00",
  "bd": "conectada"
}
```

### 6.2 Iniciar sesión y guardar la cookie `BIBSJ`

```bash
curl -s -c cookies.txt -X POST http://127.0.0.1:8080/api.php/v1/auth/login \
  -H "Content-Type: application/json" \
  -d '{"correo":"bibliotecaria@iesanjuan.edu.pe","clave":"<CLAVE_DE_PRUEBA>"}'
```

### 6.3 Consultar perfil y permisos activos

```bash
curl -s -b cookies.txt http://127.0.0.1:8080/api.php/v1/auth/me
```

### 6.4 Buscar materiales en el catálogo

```bash
curl -s -b cookies.txt "http://127.0.0.1:8080/api.php/v1/materiales?q=rios&disp=1&pag=1"
```

### 6.5 Registrar un préstamo y luego devolverlo

```bash
# Registrar préstamo
curl -s -b cookies.txt -X POST http://127.0.0.1:8080/api.php/v1/prestamos \
  -H "Content-Type: application/json" \
  -d '{"lector_id":12,"material_id":45,"fecha_vencimiento":"2026-12-30","observacion":"Préstamo regular","confirmar_advertencias":true}'

# Registrar devolución en buen estado (sustituir {id} por prestamo_id devuelto)
curl -s -b cookies.txt -X POST http://127.0.0.1:8080/api.php/v1/prestamos/101/devolucion \
  -H "Content-Type: application/json" \
  -d '{"resultado":"bueno","observacion":"Ejemplar completo"}'
```

### 6.6 Consultar reporte mensual y alertas

```bash
curl -s -b cookies.txt "http://127.0.0.1:8080/api.php/v1/reportes/mensual?mes=12&anio=2026"
curl -s -b cookies.txt http://127.0.0.1:8080/api.php/v1/alertas
```

### 6.7 Cerrar sesión

```bash
curl -s -b cookies.txt -c cookies.txt -X POST http://127.0.0.1:8080/api.php/v1/auth/logout
```

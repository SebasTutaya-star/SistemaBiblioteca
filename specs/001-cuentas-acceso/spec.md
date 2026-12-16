# Especificación Funcional: Cuentas y Acceso

**Rama de característica:** `001-cuentas-acceso`  
**Creada:** 2026-12-15  
**Estado:** Aprobada (Línea base Sprint 1)  
**Entrada:** Módulo `Cuentas` (`CU-01` a `CU-06`) — Requisitos oficiales `RF-01`, `RF-02`, `RF-03`, `RF-04`, `RF-05`, `RF-06`, `RF-10`, `RF-43`, `RF-45`.

## Escenarios de Usuario y Pruebas *(obligatorio)*

### Historia de Usuario 1 — Inicio y cierre seguro de sesión por rol (Prioridad: P1)

Cualquier usuario registrado y activo (Administrador, Bibliotecaria, Auxiliar, Estudiante o Docente) necesita autenticarse con su correo institucional y contraseña personal para acceder únicamente a los módulos autorizados a su rol, y cerrar su sesión al terminar para proteger su cuenta en equipos compartidos.

**Por qué esta prioridad:** Es el punto de entrada obligatorio que protege toda la información de menores y personal educativo del sistema.

**Prueba independiente:** Puede probarse de forma aislada invocando `IniciarSesion` y `CerrarSesion` con cuentas activas, inactivas, bloqueadas y de cada rol, verificando la identidad, permisos devueltos e invalidación de sesión.

**Escenarios de aceptación:**

1. **Dado** un usuario registrado y activo con correo y contraseña válidos, **Cuando** inicia sesión, **Entonces** el sistema autentica la cuenta, regenera el identificador de sesión y token CSRF, registra `ultimo_acceso`, reinicia intentos fallidos e identifica su rol (y subtipo `estudiante`/`docente` si es lector).
2. **Dado** una cuenta con 4 intentos fallidos previos, **Cuando** se ingresa una contraseña incorrecta por 5.ª vez, **Entonces** el sistema bloquea la cuenta por 10 minutos (`bloqueado_hasta`), reinicia el contador y rechaza nuevos intentos durante ese periodo.
3. **Dado** un usuario con cuenta desactivada (`activo = 0`), **Cuando** intenta iniciar sesión (o ya tenía una sesión previa abierta), **Entonces** el sistema deniega el acceso o invalida la sesión existente.
4. **Dado** un usuario autenticado, **Cuando** solicita cerrar sesión (`POST` con CSRF válido en Web o endpoint de salida en API), **Entonces** la sesión y su cookie quedan destruidas y cualquier petición posterior exige volver a autenticarse.

---

### Historia de Usuario 2 — Cambio de contraseña personal y cambio inicial obligatorio (Prioridad: P1)

Todo usuario debe poder cambiar su contraseña en cualquier momento cumpliendo la política mínima de seguridad, y los usuarios nuevos o con clave restablecida al DNI deben cambiar su clave inicial antes de usar el resto del sistema cuando la política esté habilitada.

**Por qué esta prioridad:** Elimina el uso prolongado del DNI como contraseña y permite a cada usuario proteger su acceso sin intervención del Administrador.

**Prueba independiente:** Puede probarse ejecutando `CambiarClave` con contraseñas válidas e inválidas, verificando que `debe_cambiar_clave` pase a `0` sin alterar el rol ni los permisos.

**Escenarios de aceptación:**

1. **Dado** un usuario con `debe_cambiar_clave = 1` y `forzar_cambio_clave_inicial = true`, **Cuando** intenta navegar a cualquier módulo distinto de *Mi cuenta* o *Salir*, **Entonces** el sistema lo redirige obligatoriamente a la pantalla de cambio de contraseña.
2. **Dado** un usuario autenticado que ingresa su contraseña actual correcta y una nueva de al menos 8 caracteres con letras y números, distinta de su clave actual y de su DNI, **Cuando** confirma el cambio, **Entonces** se guarda el nuevo hash bcrypt, `debe_cambiar_clave` pasa a `0` y el rol/permisos permanecen intactos.
3. **Dado** un usuario que intenta establecer su propio DNI o una clave menor a 8 caracteres o sin números, **Cuando** envía el formulario, **Entonces** el sistema rechaza el cambio indicando el motivo específico.

---

### Historia de Usuario 3 — Recuperación y restablecimiento de contraseña por correo (Prioridad: P2)

Un usuario que olvidó su contraseña solicita un enlace seguro a su correo institucional y define una nueva contraseña de un solo uso dentro del plazo de 1 hora.

**Por qué esta prioridad:** Reduce la dependencia del Administrador para desbloqueos y olvidos de clave.

**Prueba independiente:** Puede probarse ejecutando `SolicitarRecuperacionClave` y `RestablecerClave` con un `Mailer` y `Clock` simulados en memoria.

**Escenarios de aceptación:**

1. **Dado** un correo institucional registrado y activo, **Cuando** el usuario solicita recuperación (respetando el límite de 1 solicitud por minuto por sesión), **Entonces** el sistema invalida tokens previos no usados, genera un token de 64 hex almacenando su `SHA-256` con vencimiento en 1 hora, envía el correo y muestra un mensaje genérico.
2. **Dado** un correo no registrado o perteneciente a una cuenta inactiva, **Cuando** se solicita recuperación, **Entonces** no se genera token ni se envía correo, pero el sistema muestra exactamente el mismo mensaje genérico.
3. **Dado** un token válido, no usado y no expirado de una cuenta activa, **Cuando** el usuario define una nueva contraseña válida, **Entonces** se actualiza la clave, se limpia cualquier bloqueo previo (`intentos_fallidos = 0`, `bloqueado_hasta = NULL`, `debe_cambiar_clave = 0`) y el token queda marcado `usado = 1`.

---

### Historia de Usuario 4 — Edición de perfil propio del personal (Prioridad: P3)

El personal (Administrador, Bibliotecaria y Auxiliar) puede actualizar su DNI, nombres y apellidos desde *Mi cuenta* una vez completado cualquier cambio obligatorio de contraseña, mientras los lectores solo visualizan su carnet de datos.

**Por qué esta prioridad:** Permite corregir datos de identificación del personal sin depender siempre del módulo de administración.

**Prueba independiente:** Puede probarse ejecutando `ActualizarPerfil` para roles de personal y lector, con DNI único y duplicado.

**Escenarios de aceptación:**

1. **Dado** un usuario de personal sin cambio obligatorio pendiente, **Cuando** actualiza DNI (8–12 dígitos únicos), nombres y apellidos (1–100 caracteres), **Entonces** los cambios se guardan manteniendo intactos correo, rol y estado.
2. **Dado** un usuario con rol `lector` o un miembro del personal con cambio obligatorio de clave pendiente, **Cuando** intenta ejecutar la actualización de perfil, **Entonces** el sistema deniega la operación (`403 Forbidden`).

---

### Casos Borde

- ¿Qué ocurre si el usuario escribe su correo con mayúsculas o espacios laterales? El sistema normaliza a minúsculas y recorta espacios antes de buscar (`RN-01`).
- ¿Qué ocurre si dos usuarios de personal intentan guardar el mismo DNI simultáneamente? La restricción única `uk_usuarios_dni` (código SQL `1062`) se captura y retorna error de validación en el campo `dni`.
- ¿Qué ocurre si un enlace de recuperación se intenta reutilizar o pasó más de 1 hora? El sistema rechaza el token e invita a solicitar uno nuevo (`RN-08`).
- ¿Qué ocurre si falla `mail()` en cPanel? El error se registra en el log del servidor sin filtrar excepciones ni confirmar si el correo existe.

## Requisitos *(obligatorio)*

### Requisitos Funcionales

- **FR-001** *(RF-01, RF-03, RF-43)*: El sistema DEBE autenticar usuarios mediante correo institucional (normalizado a minúsculas) y contraseña verificada con hash bcrypt en tiempo constante, bloqueando el acceso por 10 minutos tras 5 intentos fallidos consecutivos y rechazando cuentas inactivas (`RN-01`, `RN-02`, `RN-03`).
- **FR-002** *(RF-02)*: El sistema DEBE identificar el rol (`admin`, `bibliotecaria`, `auxiliar`, `lector`) y el subtipo de lector (`estudiante`/`docente`) del usuario autenticado, aplicando control de permisos en el servidor en cada operación (`RN-11`).
- **FR-003** *(RF-06)*: El sistema DEBE cerrar la sesión destruyendo los datos en servidor y expirando la cookie de sesión mediante solicitud `POST` protegida por CSRF (`RN-04`).
- **FR-004** *(RF-04, RF-43)*: El sistema DEBE forzar el cambio de contraseña inicial cuando `debe_cambiar_clave = 1` y `forzar_cambio_clave_inicial = true`, y validar en todo cambio que la nueva clave tenga ≥ 8 caracteres, letras y números, sea distinta de la actual y del DNI (`RN-05`, `RN-06`).
- **FR-005** *(RF-05)*: El sistema DEBE gestionar recuperación de contraseña con límite de 1 solicitud por minuto, tokens de 64 hex almacenados como `SHA-256`, vigencia de 1 hora, un solo uso y respuestas genéricas (`RN-07`, `RN-08`).
- **FR-006** *(RF-10, RF-45)*: El sistema DEBE mostrar los datos propios en *Mi cuenta* y permitir editar `dni`, `nombres` y `apellidos` únicamente a `admin`, `bibliotecaria` y `auxiliar` sin cambio obligatorio pendiente (`RN-09`, `RN-10`).

### Entidades Clave

- **Usuario (`usuarios`)**: `id`, `dni` (único, 8–12 dígitos), `nombres`, `apellidos`, `correo` (único), `clave_hash`, `rol`, `tipo_lector`, `grado`, `seccion`, `activo`, `debe_cambiar_clave`, `intentos_fallidos`, `bloqueado_hasta`, `ultimo_acceso`.
- **TokenRecuperacion (`recuperacion_clave`)**: `id`, `usuario_id`, `token_hash` (SHA-256), `expira_en`, `usado`, `creado_en`.

## Criterios de Éxito *(obligatorio)*

### Resultados Medibles

- **SC-001**: 100 % de los escenarios de `IniciarSesion`, `CerrarSesion`, `CambiarClave`, `ActualizarPerfil`, `SolicitarRecuperacionClave` y `RestablecerClave` verificados por pruebas unitarias y de integración.
- **SC-002**: 0 contraseñas ni tokens de recuperación almacenados en texto plano; 100 % de bloqueos por fuerza bruta aplicados exactamente en el 5.° fallo.
- **SC-003**: 0 intentos de enumeración exitosos (tiempo constante y mensaje idéntico para correos existentes e inexistentes en login y recuperación).
- **SC-004**: Tiempo de respuesta `p95 < 800 ms` en autenticación y consulta de sesión tanto en Web SSR como en API REST v1.

## Supuestos

- El envío de correos de recuperación se realiza mediante el puerto `Mailer` respaldado por `mail()` y la cuenta remitente configurada en cPanel.
- El usuario lector visualiza su correo, DNI, nombre, tipo, grado y sección en *Mi cuenta* / *Mis préstamos*, sin columna `area_academica` docente en el esquema vigente.
- La autenticación de la API REST v1 reutiliza las mismas políticas de `IniciarSesion` y verificación de cuenta activa.

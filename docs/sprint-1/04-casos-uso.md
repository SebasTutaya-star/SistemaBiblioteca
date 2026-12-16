# Catálogo de Casos de Uso (`CU-01` a `CU-29`)

Este documento especifica los **29 casos de uso** del Sistema de Gestión Bibliotecaria de la I.E.P. San Juan, agrupados por contexto delimitado (*module*), alineados a los requisitos funcionales oficiales (`RF-01`..`RF-67`), a las reglas de negocio verificadas (`RN-01`..`RN-42`) y a las clases de la capa `Biblioteca\Application` que los implementan tanto para **Web SSR** como para la **API REST v1**.

---

## 1. Diagramas de Casos de Uso por Módulo

### 1.1 Módulos Cuentas, Administración y PWA

```mermaid
flowchart LR
    Todos["Todos los usuarios"]
    Personal["Personal (Admin, Bibliotecaria, Auxiliar)"]
    Admin["Administrador"]

    subgraph Cuentas["Módulo Cuentas"]
        CU01["CU-01 Iniciar sesión"]
        CU02["CU-02 Cerrar sesión"]
        CU03["CU-03 Cambiar contraseña"]
        CU04["CU-04 Editar perfil propio"]
        CU05["CU-05 Solicitar recuperación de acceso"]
        CU06["CU-06 Restablecer contraseña con enlace"]
    end

    subgraph Administracion["Módulo Administración"]
        CU07["CU-07 Crear/editar cuenta"]
        CU08["CU-08 Activar/desactivar cuenta"]
        CU09["CU-09 Restablecer clave a DNI"]
        CU10["CU-10 Importar padrón anual"]
        CU11["CU-11 Consultar roles y permisos"]
    end

    subgraph PWA["Presentación / PWA"]
        CU29["CU-29 Instalar como aplicación"]
    end

    Todos --> CU01
    Todos --> CU02
    Todos --> CU03
    Todos --> CU05
    Todos --> CU06
    Todos --> CU29
    Personal --> CU04

    Admin --> CU07
    Admin --> CU08
    Admin --> CU09
    Admin --> CU10
    Admin --> CU11
```

### 1.2 Módulos Catálogo, Circulación, Consultas y Configuración

```mermaid
flowchart LR
    Bib["Bibliotecaria"]
    Aux["Auxiliar"]
    Lector["Lector (Estudiante / Docente)"]
    Admin["Administrador"]

    subgraph Catalogo["Módulo Catálogo"]
        CU12["CU-12 Buscar en catálogo"]
        CU13["CU-13 Ver ficha bibliográfica"]
        CU14["CU-14 Registrar/editar material"]
        CU15["CU-15 Sugerir/verificar código"]
        CU16["CU-16 Gestionar estado y cantidades"]
        CU17["CU-17 Importar catálogo"]
    end

    subgraph Circulacion["Módulo Circulación"]
        CU18["CU-18 Registrar préstamo"]
        CU19["CU-19 Registrar devolución"]
        CU20["CU-20 Renovar préstamo"]
        CU21["CU-21 Registrar reposición"]
        CU22["CU-22 Listar/seguir préstamos"]
    end

    subgraph Consultas["Módulo Consultas"]
        CU23["CU-23 Consultar mis préstamos"]
        CU24["CU-24 Consultar historial"]
        CU25["CU-25 Consultar alertas"]
        CU26["CU-26 Generar/exportar reportes"]
        CU27["CU-27 Ver panel de control"]
    end

    subgraph Configuracion["Módulo Configuración"]
        CU28["CU-28 Configurar reglas y tipos de material"]
    end

    Lector --> CU12
    Lector --> CU13
    Lector --> CU23
    Lector --> CU27

    Aux --> CU12
    Aux --> CU13
    Aux --> CU14
    Aux --> CU15
    Aux --> CU16
    Aux --> CU18
    Aux --> CU19
    Aux --> CU20
    Aux --> CU21
    Aux --> CU22
    Aux --> CU24
    Aux --> CU25
    Aux --> CU27

    Bib --> CU12
    Bib --> CU13
    Bib --> CU14
    Bib --> CU15
    Bib --> CU16
    Bib --> CU17
    Bib --> CU18
    Bib --> CU19
    Bib --> CU20
    Bib --> CU21
    Bib --> CU22
    Bib --> CU24
    Bib --> CU25
    Bib --> CU26
    Bib --> CU27
    Bib --> CU28

    Admin --> CU27
```

---

## 2. Fichas Detalladas de Casos de Uso

### Módulo Cuentas (`Biblioteca\Application\Cuentas`)

#### CU-01 — Iniciar sesión
- **Clase del caso de uso:** `Biblioteca\Application\Cuentas\IniciarSesion`
- **Actores:** Administrador, Bibliotecaria, Auxiliar, Lector (Estudiante / Docente)
- **Requisitos funcionales:** RF-01, RF-02, RF-03, RF-43
- **Reglas de negocio:** RN-01, RN-02, RN-03, RN-04, RN-05
- **Precondiciones:** Usuario sin sesión activa que conoce su correo institucional y contraseña.
- **Flujo principal:**
  1. El usuario ingresa su correo institucional y contraseña.
  2. El sistema normaliza el correo a minúsculas y consulta la cuenta.
  3. El sistema verifica que la cuenta no esté bloqueada (`bloqueado_hasta`), valida la contraseña con `PasswordHasher` (bcrypt) y comprueba `activo = 1`.
  4. El sistema reinicia `intentos_fallidos = 0`, limpia `bloqueado_hasta`, actualiza `ultimo_acceso = NOW()`, regenera la sesión/token CSRF y retorna los datos del usuario autenticado (incluyendo `rol`, `tipo_lector` y `debe_cambiar_clave`).
  5. Si `debe_cambiar_clave = 1` y la política de cambio inicial está activa, se redirige a `CU-03`; de lo contrario, se muestra el panel de su rol (`CU-27`).
- **Flujos alternativos / excepciones:**
  - *E1 (Correo inexistente o contraseña incorrecta):* ejecuta verificación en tiempo constante, incrementa `intentos_fallidos` (bloquea 10 min al 5.° intento) y muestra mensaje genérico.
  - *E2 (Cuenta bloqueada):* rechaza el ingreso e indica esperar 10 minutos.
  - *E3 (Cuenta desactivada):* rechaza el ingreso indicando comunicarse con el Administrador.
- **Postcondiciones:** Sesión autenticada establecida (o intento fallido/bloqueo persistido).

#### CU-02 — Cerrar sesión
- **Clase del caso de uso:** `Biblioteca\Application\Cuentas\CerrarSesion`
- **Actores:** Todos los usuarios autenticados
- **Requisitos funcionales:** RF-06
- **Reglas de negocio:** RN-04
- **Precondiciones:** Sesión activa y token CSRF válido en Web SSR (o sesión/token válido en API).
- **Flujo principal:**
  1. El usuario envía la solicitud `POST` de cierre de sesión.
  2. El sistema limpia los datos de sesión en servidor, expira la cookie `BIBSJ` y destruye la sesión.
  3. El sistema redirige a la pantalla de inicio de sesión (o responde `204/200` en API).
- **Flujos alternativos / excepciones:**
  - *E1 (Petición `GET` o CSRF inválido):* en Web SSR no cierra la sesión sin `POST` + CSRF válido.
- **Postcondiciones:** La sesión cerrada no puede reutilizarse; cualquier acceso posterior exige nueva autenticación.

#### CU-03 — Cambiar contraseña
- **Clase del caso de uso:** `Biblioteca\Application\Cuentas\CambiarClave`
- **Actores:** Todos los usuarios autenticados
- **Requisitos funcionales:** RF-04, RF-43
- **Reglas de negocio:** RN-04, RN-05, RN-06
- **Precondiciones:** Usuario autenticado con cuenta activa.
- **Flujo principal:**
  1. El usuario ingresa contraseña actual, nueva contraseña y confirmación.
  2. El sistema verifica la contraseña actual contra `clave_hash`.
  3. El sistema valida que la nueva clave sea distinta de la actual, tenga ≥ 8 caracteres, combine letras y números, sea distinta del DNI y coincida con la confirmación.
  4. El sistema guarda el nuevo hash bcrypt, marca `debe_cambiar_clave = 0` y regenera el ID de sesión.
- **Flujos alternativos / excepciones:**
  - *E1 (Clave actual incorrecta o incumplimiento de política):* rechaza el cambio y muestra el motivo específico sin alterar la clave vigente.
  - *A1 (Personal con cambio obligatorio):* al completar el cambio, permanece en *Mi cuenta* habilitando la edición de perfil (`CU-04`).
- **Postcondiciones:** Contraseña actualizada sin alterar rol ni permisos; bandera `debe_cambiar_clave` desactivada.

#### CU-04 — Editar perfil propio
- **Clase del caso de uso:** `Biblioteca\Application\Cuentas\ActualizarPerfil`
- **Actores:** Administrador, Bibliotecaria, Auxiliar
- **Requisitos funcionales:** RF-10, RF-45
- **Reglas de negocio:** RN-09, RN-10
- **Precondiciones:** Usuario autenticado con rol de personal (`admin`, `bibliotecaria` o `auxiliar`) y sin cambio obligatorio de contraseña pendiente.
- **Flujo principal:**
  1. El usuario modifica `dni`, `nombres` y/o `apellidos` en *Mi cuenta*.
  2. El sistema valida que `dni` tenga 8–12 dígitos numéricos y sea único, y que `nombres` y `apellidos` tengan 1–100 caracteres.
  3. El sistema actualiza los campos verificando `id`, `rol` y `activo = 1`, y confirma el guardado.
- **Flujos alternativos / excepciones:**
  - *E1 (Lector o cambio de clave obligatorio pendiente):* responde HTTP `403` y bloquea la operación.
  - *E2 (DNI duplicado o formato inválido):* rechaza el cambio mostrando errores por campo (capturando también violación de índice único SQL `1062`).
- **Postcondiciones:** Datos personales actualizados manteniendo intactos correo, rol y permisos.

#### CU-05 — Solicitar recuperación de acceso
- **Clase del caso de uso:** `Biblioteca\Application\Cuentas\SolicitarRecuperacionClave`
- **Actores:** Todos los usuarios (no autenticados)
- **Requisitos funcionales:** RF-05
- **Reglas de negocio:** RN-07
- **Precondiciones:** Usuario conoce su correo institucional registrado.
- **Flujo principal:**
  1. El usuario envía su correo institucional.
  2. El sistema verifica el límite temporal (1 solicitud por minuto por sesión) y busca una cuenta activa con ese correo.
  3. Si existe y cumple el límite, invalida tokens pendientes previos, genera un token de 64 caracteres hexadecimales, guarda su `SHA-256` en `recuperacion_clave` con expiración de 1 hora y envía el enlace por `Mailer`.
  4. El sistema muestra siempre el mismo mensaje genérico de confirmación.
- **Flujos alternativos / excepciones:**
  - *A1 (Correo inexistente, cuenta inactiva o dentro de los 60 s):* no genera/envía correo pero muestra igualmente el mensaje genérico para no filtrar cuentas.
  - *E1 (Fallo del servidor de correo):* registra error en el log del servidor sin exponer detalles técnicos.
- **Postcondiciones:** Token de recuperación de un solo uso persistido (con vigencia de 1 hora) si el correo correspondía a una cuenta activa.

#### CU-06 — Restablecer contraseña con enlace
- **Clase del caso de uso:** `Biblioteca\Application\Cuentas\RestablecerClave`
- **Actores:** Todos los usuarios (con enlace recibido por correo)
- **Requisitos funcionales:** RF-05, RF-43
- **Reglas de negocio:** RN-06, RN-08
- **Precondiciones:** El usuario posee un token de recuperación emitido por `CU-05`.
- **Flujo principal:**
  1. El usuario abre el enlace con el parámetro `token` (64 hex).
  2. El sistema valida el `SHA-256` del token contra `recuperacion_clave` (`usado = 0`, `expira_en > NOW()`) y verifica `usuarios.activo = 1`.
  3. El usuario ingresa y confirma su nueva contraseña.
  4. El sistema valida la política de contraseña (`RN-06`), actualiza `clave_hash`, limpia `debe_cambiar_clave = 0`, `intentos_fallidos = 0`, `bloqueado_hasta = NULL` y marca `recuperacion_clave.usado = 1`.
- **Flujos alternativos / excepciones:**
  - *E1 (Token mal formado, inexistente, usado, expirado o cuenta inactiva):* informa que el enlace no es válido o expiró y ofrece solicitar uno nuevo.
  - *E2 (Contraseña inválida):* muestra error y mantiene el token utilizable hasta su expiración.
- **Postcondiciones:** Contraseña actualizada, cuenta desbloqueada y token invalidado de forma permanente.

---

### Módulo Administración (`Biblioteca\Application\Administracion`)

#### CU-07 — Crear/editar cuenta
- **Clase del caso de uso:** `Biblioteca\Application\Administracion\GuardarUsuario`
- **Actores:** Administrador
- **Requisitos funcionales:** RF-07, RF-09, RF-43
- **Reglas de negocio:** RN-11, RN-12, RN-14, RN-15
- **Precondiciones:** Administrador autenticado con permiso `usuarios.gestionar`.
- **Flujo principal:**
  1. El Administrador completa o edita DNI, correo institucional, nombres, apellidos, rol y (si `rol = 'lector'`) tipo de lector (`estudiante`/`docente`), grado y sección.
  2. El sistema valida formato y unicidad de DNI (8–12 dígitos) y correo, obligatoriedad de nombres/apellidos y coherencia rol/subtipo (`RN-15`).
  3. Si es creación, inserta la cuenta con `periodo = periodo_actual`, `clave_hash = hash(dni)` y `debe_cambiar_clave = 1`. Si es edición, actualiza los datos conservando el `id` y el historial.
- **Flujos alternativos / excepciones:**
  - *E1 (El Administrador intenta quitarse a sí mismo el rol `admin`):* rechaza la operación (`RN-12`).
  - *E2 (DNI o correo duplicado / inválido):* retorna errores por campo sin modificar BD.
- **Postcondiciones:** Cuenta creada o actualizada garantizando unicidad e historial intacto.

#### CU-08 — Activar/desactivar cuenta
- **Clase del caso de uso:** `Biblioteca\Application\Administracion\CambiarEstadoUsuario`
- **Actores:** Administrador
- **Requisitos funcionales:** RF-03, RF-07, RF-08
- **Reglas de negocio:** RN-03, RN-11, RN-12
- **Precondiciones:** Administrador autenticado con permiso `usuarios.gestionar` y cuenta destino existente.
- **Flujo principal:**
  1. El Administrador solicita alternar el estado `activo` de una cuenta.
  2. El sistema verifica que el usuario destino no sea el propio Administrador autenticado.
  3. El sistema invierte `usuarios.activo` (`1 ↔ 0`) y confirma el cambio indicando que se conserva el historial.
- **Flujos alternativos / excepciones:**
  - *E1 (Intento de autodesactivación):* rechaza con error (`RN-12`).
  - *E2 (Usuario no encontrado):* retorna error de recurso inexistente.
- **Postcondiciones:** Estado actualizado; si pasó a inactivo, cualquier sesión abierta del usuario se cierra en su siguiente petición (`RN-03`).

#### CU-09 — Restablecer clave a DNI
- **Clase del caso de uso:** `Biblioteca\Application\Administracion\RestablecerClaveUsuario`
- **Actores:** Administrador
- **Requisitos funcionales:** RF-43, RF-44
- **Reglas de negocio:** RN-11, RN-13
- **Precondiciones:** Administrador autenticado con permiso `usuarios.gestionar` y cuenta destino existente.
- **Flujo principal:**
  1. El Administrador confirma el restablecimiento de clave para el usuario seleccionado.
  2. El sistema reemplaza `clave_hash` con el hash bcrypt del `dni` del usuario, establece `debe_cambiar_clave = 1`, reinicia `intentos_fallidos = 0` y limpia `bloqueado_hasta = NULL`.
- **Flujos alternativos / excepciones:**
  - *E1 (Usuario no encontrado):* retorna error sin modificar datos.
- **Postcondiciones:** La cuenta queda desbloqueada, con contraseña temporal igual a su DNI y cambio obligatorio al próximo ingreso.

#### CU-10 — Importar padrón anual
- **Clase del caso de uso:** `Biblioteca\Application\Administracion\PrevisualizarPadron` / `Biblioteca\Application\Administracion\AplicarPadron`
- **Actores:** Administrador
- **Requisitos funcionales:** RF-08, RF-46
- **Reglas de negocio:** RN-11, RN-15, RN-16, RN-17, RN-18
- **Precondiciones:** Administrador autenticado con archivo `.xlsx` o `.csv` (≤ 5 MB) y periodo académico válido.
- **Flujo principal:**
  1. *(PrevisualizarPadron)* El Administrador selecciona/arrastra el archivo, ingresa el periodo y marca opcionalmente desactivar lectores ausentes. El sistema lee la hoja, normaliza encabezados, valida cada fila (DNI, correo, tipo, duplicados, protección de personal) y devuelve el resumen (nuevas, a actualizar, errores, a desactivar) junto con un token de confirmación.
  2. *(AplicarPadron)* El Administrador confirma la vista previa. En una transacción atómica, el sistema actualiza los lectores existentes por DNI (activándolos y conservando su `id` e historial), crea los nuevos con clave inicial = DNI, desactiva los ausentes si se marcó la opción y actualiza `configuracion.periodo_actual`.
- **Flujos alternativos / excepciones:**
  - *E1 (Periodo inválido, archivo > 5 MB, formato no admitido o columnas faltantes):* cancela validación y reporta el error.
  - *E2 (Filas con DNI de personal o duplicados):* se listan en errores y no se incluyen en el lote válido.
  - *E3 (Token de vista previa expirado o inválido):* exige cargar y validar nuevamente el archivo.
- **Postcondiciones:** Padrón del periodo actualizado de forma atómica conservando historiales y obligaciones previas.

#### CU-11 — Consultar roles y permisos
- **Clase del caso de uso:** `Biblioteca\Application\Administracion\ConsultarMatrizPermisos`
- **Actores:** Administrador
- **Requisitos funcionales:** RF-02, RF-07
- **Reglas de negocio:** RN-11
- **Precondiciones:** Administrador autenticado con permiso `usuarios.gestionar`.
- **Flujo principal:**
  1. El Administrador accede a *Roles y permisos*.
  2. El sistema consulta el conteo de cuentas activas agrupadas por rol y entrega la matriz oficial `ROLES × PERMISOS` con su descripción y requisito asociado.
- **Flujos alternativos / excepciones:** Ninguna (consulta de solo lectura).
- **Postcondiciones:** Matriz y totales de cuentas activas presentados al Administrador.

---

### Módulo Catálogo (`Biblioteca\Application\Catalogo`)

#### CU-12 — Buscar en catálogo
- **Clase del caso de uso:** `Biblioteca\Application\Catalogo\BuscarMateriales`
- **Actores:** Bibliotecaria, Auxiliar, Lector (Estudiante / Docente)
- **Requisitos funcionales:** RF-12, RF-13, RF-14
- **Reglas de negocio:** RN-11, RN-21, RN-22
- **Precondiciones:** Usuario autenticado con permiso `catalogo.consultar`.
- **Flujo principal:**
  1. El usuario ingresa texto de búsqueda, campo (`todos`, `titulo`, `autor`, `tema`, `area`, `nivel`, `codigo`), filtros de área, nivel, solo disponibles y (solo personal) incluir inactivos.
  2. El sistema consulta `materiales` con disponibilidad calculada (`RN-21`), filtrando `activo = 1` siempre para lectores, y retorna resultados paginados (25 por página).
  3. El personal recibe además ubicación física y desglose de totales/prestados/deteriorados/perdidos; el lector recibe solo información bibliográfica y disponibilidad.
- **Flujos alternativos / excepciones:**
  - *A1 (Sin coincidencias):* retorna lista vacía y total `0`.
- **Postcondiciones:** Resultados paginados acorde al rol del solicitante.

#### CU-13 — Ver ficha bibliográfica
- **Clase del caso de uso:** `Biblioteca\Application\Catalogo\VerMaterial`
- **Actores:** Bibliotecaria, Auxiliar, Lector (Estudiante / Docente)
- **Requisitos funcionales:** RF-12, RF-13, RF-20, RF-26, RF-51
- **Reglas de negocio:** RN-11, RN-21, RN-22
- **Precondiciones:** Usuario autenticado con permiso `catalogo.consultar` y `id` de material existente.
- **Flujo principal:**
  1. El usuario solicita el detalle del material por `id`.
  2. El sistema obtiene el material con disponibilidad calculada y sus fotografías locales vinculadas por `codigo` (`catalogo.json`).
  3. Si el usuario es Lector, se omiten `ubicacion`, `cantidad_deteriorada`, `cantidad_perdida` y `creado_por` (`RN-22`). Si es personal (`catalogo.gestionar`), se incluyen además ejemplares fuera de biblioteca (préstamos `activo`/`perdido`) y los últimos 30 movimientos de `movimientos_inventario`.
- **Flujos alternativos / excepciones:**
  - *E1 (Material inexistente o inactivo consultado por un Lector):* retorna error/redirección al catálogo.
- **Postcondiciones:** Ficha bibliográfica y galería (ampliable con visor) mostradas según el rol.

#### CU-14 — Registrar/editar material
- **Clase del caso de uso:** `Biblioteca\Application\Catalogo\GuardarMaterial`
- **Actores:** Bibliotecaria, Auxiliar
- **Requisitos funcionales:** RF-26, RF-47, RF-48, RF-49
- **Reglas de negocio:** RN-11, RN-19, RN-23, RN-24
- **Precondiciones:** Personal autenticado con permiso `catalogo.gestionar`.
- **Flujo principal:**
  1. El usuario ingresa/edita código, título, autor, editorial, año, área, nivel, tema, descripción, tipo de material, cantidad total, ubicación y (en edición) estado activo.
  2. El sistema normaliza y valida el código (formato, patrón configurable y unicidad), título, año (`1500..año+1`), tipo válido y piso mínimo de `cantidad_total` (`>= deterioradas + perdidas + prestadas`).
  3. En transacción, inserta o actualiza `materiales` y registra el movimiento correspondiente en `movimientos_inventario` (`alta`, `ajuste_cantidad`, `activar`/`inactivar` o `edicion`).
- **Flujos alternativos / excepciones:**
  - *E1 (Código duplicado):* informa el título existente y sugiere aumentar la cantidad en ese material.
  - *E2 (`cantidad_total` inferior a copias comprometidas):* rechaza indicando el mínimo permitido.
- **Postcondiciones:** Material persistido y movimiento auditado con usuario y fecha/hora.

#### CU-15 — Sugerir/verificar código
- **Clase del caso de uso:** `Biblioteca\Application\Catalogo\SugerirCodigo` / `Biblioteca\Application\Catalogo\VerificarCodigo`
- **Actores:** Bibliotecaria, Auxiliar
- **Requisitos funcionales:** RF-48
- **Reglas de negocio:** RN-11, RN-19, RN-20
- **Precondiciones:** Personal autenticado con permiso `catalogo.gestionar`.
- **Flujo principal:**
  1. *(SugerirCodigo)* Recibe área, título y año; genera un código único `ÁREA-TÍTULO[-AÑO]` (con sufijo incremental si ya existe).
  2. *(VerificarCodigo)* Recibe código y opcionalmente `id` a excluir; normaliza el código, valida formato/patrón y verifica unicidad en BD devolviendo `{codigo, valido, mensaje}`.
- **Flujos alternativos / excepciones:**
  - *A1 (Código ocupado o formato inválido):* retorna `valido = false` con mensaje explicativo.
- **Postcondiciones:** Código validado o sugerido sin modificar la base de datos.

#### CU-16 — Gestionar estado y cantidades de material
- **Clase del caso de uso:** `Biblioteca\Application\Catalogo\CambiarEstadoMaterial`
- **Actores:** Bibliotecaria, Auxiliar
- **Requisitos funcionales:** RF-24, RF-25, RF-26, RF-49, RF-50
- **Reglas de negocio:** RN-11, RN-24, RN-25, RN-26
- **Precondiciones:** Personal autenticado con permiso `catalogo.gestionar` y material existente.
- **Flujo principal:**
  1. El usuario elige una acción (`deterioro`, `reparado`, `baja`, `perdida`, `reposicion`, `inactivar` o `activar`), cantidad (cuando aplica) y observación/motivo.
  2. El sistema inicia transacción y bloquea la fila del material con `FOR UPDATE`.
  3. Valida las cotas según el estado actual (`RN-25`) o la obligatoriedad del motivo en `inactivar` (`RN-26`).
  4. Actualiza los contadores o `activo` en `materiales`, registra el movimiento en `movimientos_inventario` y confirma la transacción.
- **Flujos alternativos / excepciones:**
  - *E1 (Cantidad supera disponibles/deteriorados/perdidos, baja total de copias o falta de motivo al inactivar):* revierte transacción (`rollBack`) y muestra error.
- **Postcondiciones:** Inventario actualizado de forma atómica y movimiento auditado.

#### CU-17 — Importar catálogo
- **Clase del caso de uso:** `Biblioteca\Application\Catalogo\PrevisualizarCatalogo` / `Biblioteca\Application\Catalogo\AplicarCatalogo`
- **Actores:** Bibliotecaria
- **Requisitos funcionales:** RF-48, RF-52
- **Reglas de negocio:** RN-11, RN-19, RN-20, RN-24, RN-27
- **Precondiciones:** Bibliotecaria autenticada con permiso `catalogo.importar` y archivo `.xlsx` o `.csv` (≤ 5 MB, ≤ 5 000 filas).
- **Flujo principal:**
  1. *(PrevisualizarCatalogo)* Lee encabezados, exige `titulo` y `cantidad`, valida cada fila, genera códigos cuando vienen vacíos, detecta duplicados por código y por equivalencia bibliográfica (`titulo+autor+editorial+anio`) y genera token de confirmación con resumen de válidas, errores y avisos.
  2. *(AplicarCatalogo)* Al confirmar con el token, inicia transacción, revalida unicidad de código, inserta cada material y registra movimiento `'importacion'` con referencia al archivo y número de fila.
- **Flujos alternativos / excepciones:**
  - *E1 (Archivo > 5 MB, > 5 000 filas, sin columnas obligatorias o formato inválido):* rechaza carga.
  - *E2 (Código ya creado concurrentemente antes de confirmar):* omite esa fila informándolo en el resultado.
- **Postcondiciones:** Materiales válidos incorporados al catálogo con trazabilidad de importación.

---

### Módulo Circulación (`Biblioteca\Application\Circulacion`)

#### CU-18 — Registrar préstamo
- **Clase del caso de uso:** `Biblioteca\Application\Circulacion\RegistrarPrestamo`
- **Actores:** Bibliotecaria, Auxiliar
- **Requisitos funcionales:** RF-14, RF-15, RF-16, RF-21, RF-22, RF-24, RF-27, RF-28, RF-29, RF-30, RF-31, RF-32, RF-33, RF-34, RF-54
- **Reglas de negocio:** RN-11, RN-28, RN-29, RN-30, RN-31, RN-32, RN-33, RN-41
- **Precondiciones:** Personal autenticado con permiso `prestamos.gestionar`; lector y material identificados.
- **Flujo principal:**
  1. El personal busca y selecciona al lector y al material; el sistema muestra situación del lector, disponibilidad y propone `fecha_vencimiento` (`RN-29`).
  2. El personal revisa/ajusta fecha de devolución y observación opcional y envía la solicitud.
  3. El sistema abre transacción, bloquea el material con `FOR UPDATE` y valida elegibilidad, stock, vencidos, perdidos y cupo (`RN-28`..`RN-31`).
  4. Si no hay errores ni advertencias pendientes, inserta el préstamo con `fecha_prestamo = NOW()`, `registrado_por`, `aviso_unico_ejemplar` y `observacion`, y confirma la transacción.
- **Flujos alternativos / excepciones:**
  - *A1 (Advertencia de único ejemplar disponible o material ya prestado al mismo lector):* revierte transacción y solicita confirmación explícita vinculada a `material_id-lector_id` (`RN-32`).
  - *E1 (Lector inactivo/bloqueado/sin cupo, material sin stock/inactivo o fecha inválida):* revierte transacción y retorna todos los errores de validación.
- **Postcondiciones:** Préstamo creado en estado `activo` y disponibilidad del material disminuida automáticamente en 1.

#### CU-19 — Registrar devolución
- **Clase del caso de uso:** `Biblioteca\Application\Circulacion\RegistrarDevolucion`
- **Actores:** Bibliotecaria, Auxiliar
- **Requisitos funcionales:** RF-21, RF-22, RF-23, RF-24, RF-25, RF-36, RF-37, RF-38
- **Reglas de negocio:** RN-11, RN-24, RN-34, RN-35
- **Precondiciones:** Personal autenticado con permiso `prestamos.gestionar` y préstamo en estado `activo`.
- **Flujo principal:**
  1. El personal selecciona el préstamo activo y elige la condición de recepción (`bueno`, `deteriorado` o `perdido`) con observación opcional.
  2. El sistema inicia transacción y bloquea el préstamo con `FOR UPDATE`, verificando que siga en estado `activo`.
  3. Actualiza el préstamo con `fecha_devolucion = NOW()`, `recibido_por` y observación concatenada.
  4. Aplica el efecto de inventario según resultado (`RN-35`): `bueno` libera el ejemplar; `deteriorado` suma `+1` a `cantidad_deteriorada` + movimiento `'deterioro'`; `perdido` cambia préstamo a `'perdido'`, suma `+1` a `cantidad_perdida` + movimiento `'perdida'`.
- **Flujos alternativos / excepciones:**
  - *E1 (Préstamo ya cerrado por otro usuario):* revierte transacción e informa que ya fue cerrado (`RN-34`).
  - *E2 (Resultado fuera de `bueno`/`deteriorado`/`perdido`):* rechaza operación.
- **Postcondiciones:** Préstamo cerrado (`devuelto`) o pendiente de reposición (`perdido`) e inventario actualizado atómicamente.

#### CU-20 — Renovar préstamo
- **Clase del caso de uso:** `Biblioteca\Application\Circulacion\RenovarPrestamo`
- **Actores:** Bibliotecaria, Auxiliar
- **Requisitos funcionales:** RF-21, RF-22, RF-23, RF-35, RF-55
- **Reglas de negocio:** RN-11, RN-36
- **Precondiciones:** Personal autenticado con permiso `prestamos.renovar` y préstamo en estado `activo`.
- **Flujo principal:**
  1. El personal revisa el préstamo activo y su historial de renovaciones anteriores.
  2. Ingresa la nueva fecha de devolución (sugerida automáticamente) y la justificación del lector.
  3. El sistema valida que `fecha_nueva >= max(hoy(), fecha_vencimiento + 1 día)` y `mb_strlen(justificacion) >= 5`.
  4. En transacción, inserta el registro en `renovaciones` con `autorizado_por` y actualiza `prestamos.fecha_vencimiento` e incrementa `prestamos.renovaciones`.
- **Flujos alternativos / excepciones:**
  - *E1 (Préstamo no activo, fecha inválida/no posterior o justificación < 5 caracteres):* rechaza sin modificar BD.
- **Postcondiciones:** Plazo ampliado y renovación auditada con fecha anterior, nueva, justificación, responsable y marca de tiempo.

#### CU-21 — Registrar reposición
- **Clase del caso de uso:** `Biblioteca\Application\Circulacion\RegistrarReposicion`
- **Actores:** Bibliotecaria, Auxiliar
- **Requisitos funcionales:** RF-23, RF-24, RF-38, RF-40
- **Reglas de negocio:** RN-11, RN-24, RN-37
- **Precondiciones:** Personal autenticado con permiso `prestamos.gestionar` y préstamo en estado `perdido`.
- **Flujo principal:**
  1. El personal confirma que el lector entregó físicamente el mismo libro y agrega observación opcional.
  2. En transacción con `FOR UPDATE` sobre `prestamos`, verifica que siga en estado `perdido`.
  3. Cambia el préstamo a `repuesto` con `fecha_reposicion = NOW()` y `reposicion_por`, decrementa `materiales.cantidad_perdida` (piso `0`) y registra movimiento `'reposicion'` en `movimientos_inventario`.
- **Flujos alternativos / excepciones:**
  - *E1 (Préstamo inexistente o distinto de `perdido`):* rechaza operación.
- **Postcondiciones:** Lector regularizado (sin bloqueo por pérdida) y ejemplar disponible nuevamente en inventario.

#### CU-22 — Listar/seguir préstamos
- **Clase del caso de uso:** `Biblioteca\Application\Circulacion\ListarPrestamos`
- **Actores:** Bibliotecaria, Auxiliar
- **Requisitos funcionales:** RF-14, RF-16, RF-18, RF-39
- **Reglas de negocio:** RN-11, RN-39
- **Precondiciones:** Personal autenticado con permiso `prestamos.gestionar`.
- **Flujo principal:**
  1. El personal selecciona un filtro (`activos`, `vencidos`, `proximos`, `perdidos`) y opcionalmente busca por DNI, nombre de lector, código o título.
  2. El sistema consulta los préstamos coincidentes ordenados por `fecha_vencimiento` y apellidos, paginados (30 por página), incluyendo accesos directos a `CU-19`, `CU-20` o `CU-21`.
- **Flujos alternativos / excepciones:**
  - *A1 (Sin coincidencias):* retorna lista vacía.
- **Postcondiciones:** Listado operativo actualizado con estado visual de cada préstamo.

---

### Módulo Consultas (`Biblioteca\Application\Consultas`)

#### CU-23 — Consultar mis préstamos
- **Clase del caso de uso:** `Biblioteca\Application\Consultas\ConsultarMisPrestamos`
- **Actores:** Lector (Estudiante / Docente)
- **Requisitos funcionales:** RF-10, RF-11, RF-39
- **Reglas de negocio:** RN-11, RN-30, RN-39
- **Precondiciones:** Usuario autenticado con rol `lector` (permiso `historial.propio`).
- **Flujo principal:**
  1. El sistema consulta únicamente los registros donde `prestamos.lector_id = usuario_autenticado.id`.
  2. Retorna préstamos en curso (`activo`, `perdido`), capacidad/cupo utilizado respecto a `limite_lector`, datos del carnet bibliotecario del lector y su historial paginado (20 por página) de préstamos `devuelto`/`repuesto`.
- **Flujos alternativos / excepciones:**
  - *A1 (Sin préstamos activos o devueltos):* muestra estados vacíos guiando hacia el catálogo.
- **Postcondiciones:** El lector visualiza exclusivamente su propia información bibliográfica y de circulación.

#### CU-24 — Consultar historial
- **Clase del caso de uso:** `Biblioteca\Application\Consultas\ConsultarHistorial`
- **Actores:** Bibliotecaria, Auxiliar *(ver nota de discrepancia en `RF-41`)*
- **Requisitos funcionales:** RF-17, RF-20, RF-41
- **Reglas de negocio:** RN-11
- **Precondiciones:** Personal autenticado con permiso `historial.general`.
- **Flujo principal:**
  1. El usuario filtra por texto (DNI, nombre, código, título), estado (`activo`, `devuelto`, `perdido`, `repuesto`) y rango de fechas de préstamo (`desde`, `hasta`).
  2. El sistema devuelve el historial paginado (40 por página) ordenado por `fecha_prestamo DESC`, mostrando responsables de préstamo y recepción, renovaciones y condición de devolución.
- **Flujos alternativos / excepciones:**
  - *A1 (Fechas vacías o inválidas):* se ignoran esos filtros sin error.
- **Postcondiciones:** Historial inmutable consultado sin alterar registros.

#### CU-25 — Consultar alertas
- **Clase del caso de uso:** `Biblioteca\Application\Consultas\ConsultarAlertas`
- **Actores:** Bibliotecaria, Auxiliar
- **Requisitos funcionales:** RF-19, RF-39
- **Reglas de negocio:** RN-11, RN-39
- **Precondiciones:** Personal autenticado con permiso `alertas.ver`.
- **Flujo principal:**
  1. El sistema lee `dias_alerta_proximo` de `configuracion`.
  2. Obtiene tres listas actualizadas: (a) préstamos vencidos (`fecha_vencimiento < CURDATE()`), (b) préstamos próximos a vencer (`CURDATE()` a `+dias_alerta_proximo`) y (c) resumen por lector con préstamos activos, vencidos y perdidos pendientes.
- **Flujos alternativos / excepciones:**
  - *A1 (Sin pendientes):* retorna listas vacías con contadores en `0`.
- **Postcondiciones:** Alertas de circulación presentadas con acceso directo a registrar devolución (`CU-19`).

#### CU-26 — Generar/exportar reportes
- **Clase del caso de uso:** `Biblioteca\Application\Consultas\GenerarReporte`
- **Actores:** Bibliotecaria
- **Requisitos funcionales:** RF-57
- **Reglas de negocio:** RN-11, RN-40
- **Precondiciones:** Bibliotecaria autenticada con permiso `reportes.generar`.
- **Flujo principal:**
  1. La Bibliotecaria selecciona el tipo de reporte (`prestamos`, `devoluciones`, `pendientes`, `deudores`, `mensual`, `anual`), los parámetros de fecha/mes/año y el formato (`pantalla`, `xlsx`, `pdf`).
  2. El sistema normaliza fechas/año (`RN-40`) y genera la estructura tabular `{titulo, periodo, columnas, filas}`.
  3. Si se solicita exportación, aplica la estrategia correspondiente (`ExcelExporter` con fallback CSV si falta `ZipArchive`, o `PdfExporter` con orientación automática) y descarga el archivo.
- **Flujos alternativos / excepciones:**
  - *A1 (`desde > hasta`):* intercambia automáticamente ambos extremos del rango.
  - *A2 (Servidor sin `ZipArchive` al exportar Excel):* entrega archivo `.csv` UTF-8 con BOM y separador `;`.
- **Postcondiciones:** Reporte mostrado en pantalla o descargado en formato XLSX/CSV/PDF.

#### CU-27 — Ver panel de control
- **Clase del caso de uso:** `Biblioteca\Application\Consultas\ObtenerPanel`
- **Actores:** Administrador, Bibliotecaria, Auxiliar, Lector (Estudiante / Docente)
- **Requisitos funcionales:** RF-02, RF-10, RF-18, RF-56
- **Reglas de negocio:** RN-11, RN-30, RN-39
- **Precondiciones:** Usuario autenticado con cuenta activa.
- **Flujo principal:**
  1. El sistema identifica el rol del usuario autenticado.
  2. **Si es Lector:** retorna saludo, datos escolares, cupo usado/límite, normativa vigente, hasta 2 préstamos en curso y 4 materiales recientes activos.
  3. **Si tiene `catalogo.gestionar` (Bibliotecaria / Auxiliar):** retorna métricas de inventario (títulos, existencias, disponibles, en circulación), flujo mensual de préstamos y devoluciones del año, top 5 áreas, hasta 6 préstamos activos más próximos a vencer y hasta 4 materiales con escasez (`disponibles <= 1`).
  4. **Si es Administrador:** retorna conteo de cuentas activas por rol y accesos rápidos de gestión.
- **Flujos alternativos / excepciones:** Ninguna (operación de solo lectura).
- **Postcondiciones:** Panel personalizado al rol mostrado sin ejecutar escrituras.

---

### Módulo Configuración (`Biblioteca\Application\Configuracion`)

#### CU-28 — Configurar reglas y tipos de material
- **Clase del caso de uso:** `Biblioteca\Application\Configuracion\ActualizarReglasPrestamo` / `Biblioteca\Application\Configuracion\GuardarTipoMaterial`
- **Actores:** Bibliotecaria
- **Requisitos funcionales:** RF-29, RF-30, RF-31, RF-32, RF-53
- **Reglas de negocio:** RN-11, RN-38
- **Precondiciones:** Bibliotecaria autenticada con permiso `prestamos.reglas`.
- **Flujo principal:**
  1. *(ActualizarReglasPrestamo)* La Bibliotecaria actualiza cupos (`max_prestamos_estudiante`, `max_prestamos_docente`), bloqueos (`bloquear_con_vencidos`, `bloquear_con_perdidos`), anticipación de alertas (`dias_alerta_proximo`), `fin_periodo_academico` y `patron_codigo`. El sistema valida rangos, fecha y regex PCRE (`RN-38`) y actualiza `configuracion`.
  2. *(GuardarTipoMaterial)* La Bibliotecaria crea o actualiza un tipo de material indicando nombre único, `dias_prestamo` (`0..365`), indicador `hasta_fin_periodo` y estado `activo`.
- **Flujos alternativos / excepciones:**
  - *E1 (Valor fuera de `0..365`, fecha inválida, regex inválida, nombre duplicado o `dias_prestamo < 1` sin `hasta_fin_periodo`):* rechaza sin persistir cambios.
- **Postcondiciones:** Parámetros globales y tipos de material vigentes de inmediato para operaciones futuras.

---

### Capa de Presentación — PWA

#### CU-29 — Instalar como aplicación (PWA)
- **Clase del caso de uso:** *(Solo presentación — `manifest.webmanifest`, `service-worker.js`, `assets/js/interfaz.js`, `app/arranque_pwa.php`)*
- **Actores:** Todos los usuarios
- **Requisitos funcionales:** RF-67
- **Reglas de negocio:** RN-42
- **Precondiciones:** Navegador/dispositivo compatible con PWA (Android Chrome/Edge, escritorio Chromium o iOS Safari "Añadir a pantalla de inicio") con conexión HTTPS (o `localhost`).
- **Flujo principal:**
  1. Al abrir el portal, el navegador carga `manifest.webmanifest` y registra `service-worker.js`, precacheando el cascarón visual (`SHELL`).
  2. Cuando el navegador dispara el evento instalable, la interfaz habilita el botón *Instalar aplicación* (`data-pwa-instalar`).
  3. El usuario confirma la instalación y el sistema queda accesible con el icono institucional de la I.E.P. San Juan en modo `standalone`.
- **Flujos alternativos / excepciones:**
  - *A1 (Sin conexión a internet):* el *Service Worker* muestra únicamente la pantalla de acceso cacheada (`login`), sin exponer páginas autenticadas ni permitir operaciones offline (`RN-42`).
- **Postcondiciones:** Aplicación instalada en el dispositivo del usuario conservando el requisito de conexión para cuenta y circulación.

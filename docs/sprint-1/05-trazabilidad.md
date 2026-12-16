# Matriz de Trazabilidad — Sistema de Gestión Bibliotecaria

Este documento establece la trazabilidad bidireccional completa entre los **67 Requisitos Funcionales oficiales (`RF-01`..`RF-67`)**, los **29 Casos de Uso (`CU-01`..`CU-29`)**, las **42 Reglas de Negocio (`RN-01`..`RN-42`)**, las **Especificaciones Spec Kit (`specs/001`..`007`)**, las **clases de aplicación (`Biblioteca\Application\*`)** y las **pruebas automatizadas previstas (`tests/Unit/` y `tests/Integration/`)**, junto con la matriz de permisos **CU × Actor**.

---

## 1. Matriz de Trazabilidad `RF ↔ CU ↔ RN ↔ Spec ↔ Clase ↔ Pruebas`

| RF Oficial | Casos de Uso | Reglas de Negocio | Spec Kit | Clase(s) de Caso de Uso (`Biblioteca\Application\...`) | Pruebas previstas (`tests/`) | Estado |
|---|---|---|---|---|---|---|
| **RF-01** | CU-01 | RN-01, RN-04 | `001` | `Cuentas\IniciarSesion` | `Unit/Cuentas/IniciarSesionTest.php`, `Integration/AuthFlowTest.php` | En alcance (Cubierto) |
| **RF-02** | CU-01, CU-11, CU-27 | RN-11, RN-15 | `001`, `002`, `005` | `Cuentas\IniciarSesion`, `Administracion\ConsultarMatrizPermisos`, `Consultas\ObtenerPanel` | `Unit/Domain/MatrizPermisosTest.php`, `Integration/AutorizacionRutasTest.php` | En alcance (Cubierto) |
| **RF-03** | CU-01, CU-08 | RN-03 | `001`, `002` | `Cuentas\IniciarSesion`, `Administracion\CambiarEstadoUsuario` | `Unit/Cuentas/IniciarSesionTest.php`, `Integration/AuthFlowTest.php` | En alcance (Cubierto) |
| **RF-04** | CU-03 | RN-05, RN-06 | `001` | `Cuentas\CambiarClave` | `Unit/Cuentas/CambiarClaveTest.php`, `Unit/Domain/PoliticaClaveTest.php` | En alcance (Cubierto) |
| **RF-05** | CU-05, CU-06 | RN-06, RN-07, RN-08 | `001` | `Cuentas\SolicitarRecuperacionClave`, `Cuentas\RestablecerClave` | `Unit/Cuentas/RecuperacionClaveTest.php`, `Integration/RecuperacionClaveRepositoryTest.php` | En alcance (Cubierto) |
| **RF-06** | CU-02 | RN-04 | `001` | `Cuentas\CerrarSesion` | `Unit/Cuentas/CerrarSesionTest.php`, `Integration/AuthFlowTest.php` | En alcance (Cubierto) |
| **RF-07** | CU-07, CU-08, CU-11 | RN-11, RN-12, RN-14 | `002` | `Administracion\GuardarUsuario`, `CambiarEstadoUsuario`, `ConsultarMatrizPermisos` | `Unit/Administracion/GuardarUsuarioTest.php`, `Unit/Administracion/CambiarEstadoUsuarioTest.php` | En alcance (Parcial) |
| **RF-08** | CU-08, CU-10 | RN-15, RN-16, RN-17, RN-18 | `002` | `Administracion\PrevisualizarPadron`, `AplicarPadron`, `CambiarEstadoUsuario` | `Unit/Administracion/PadronTest.php`, `Integration/PadronRepositoryTest.php` | En alcance (Parcial) |
| **RF-09** | CU-07 | RN-14, RN-15 | `002` | `Administracion\GuardarUsuario` | `Unit/Administracion/GuardarUsuarioTest.php`, `Integration/UsuarioRepositoryTest.php` | En alcance (Cubierto) |
| **RF-10** | CU-04, CU-23, CU-27 | RN-09 | `001`, `005` | `Consultas\ConsultarMisPrestamos`, `Consultas\ObtenerPanel` | `Unit/Consultas/ConsultarMisPrestamosTest.php` | En alcance (Parcial) |
| **RF-11** | CU-23 | RN-11 | `005` | `Consultas\ConsultarMisPrestamos` | `Unit/Consultas/ConsultarMisPrestamosTest.php`, `Integration/LectorAislamientoTest.php` | En alcance (Parcial) |
| **RF-12** | CU-12, CU-13 | RN-11, RN-21, RN-22 | `003` | `Catalogo\BuscarMateriales`, `Catalogo\VerMaterial` | `Unit/Catalogo/BuscarMaterialesTest.php`, `Integration/MaterialRepositoryTest.php` | En alcance (Dif. rol) |
| **RF-13** | CU-12, CU-13 | RN-21, RN-22 | `003` | `Catalogo\BuscarMateriales`, `Catalogo\VerMaterial` | `Unit/Catalogo/VerMaterialTest.php`, `Unit/Domain/DisponibilidadTest.php` | En alcance (Dif. rol) |
| **RF-14** | CU-12, CU-18, CU-22 | RN-41 | `003`, `004` | `Catalogo\BuscarMateriales`, `Circulacion\ListarPrestamos`, `Circulacion\RegistrarPrestamo` | `Integration/ApiBusquedaCirculacionTest.php` | En alcance (Cubierto) |
| **RF-15** | CU-18 | RN-41 | `004` | `Circulacion\RegistrarPrestamo` | `Integration/ApiBusquedaCirculacionTest.php` | En alcance (Parcial) |
| **RF-16** | CU-18, CU-22 | RN-30, RN-31, RN-41 | `004` | `Circulacion\RegistrarPrestamo`, `Circulacion\ListarPrestamos` | `Unit/Circulacion/RegistrarPrestamoTest.php` | En alcance (Cubierto) |
| **RF-17** | CU-24 | RN-11 | `005` | `Consultas\ConsultarHistorial` | `Integration/ConsultarHistorialTest.php` | En alcance (Dif. rol) |
| **RF-18** | CU-22, CU-27 | RN-39 | `004`, `005` | `Consultas\ObtenerPanel`, `Circulacion\ListarPrestamos` | `Integration/ObtenerPanelTest.php` | En alcance (Parcial) |
| **RF-19** | CU-25 | RN-39 | `005` | `Consultas\ConsultarAlertas` | `Unit/Consultas/ConsultarAlertasTest.php`, `Integration/ConsultarAlertasTest.php` | En alcance (Dif. rol) |
| **RF-20** | CU-13, CU-24 | RN-24 | `003`, `005` | `Catalogo\VerMaterial`, `Consultas\ConsultarHistorial` | `Integration/MaterialMovimientosTest.php` | En alcance (Parcial) |
| **RF-21** | CU-18, CU-19, CU-20 | RN-32, RN-34, RN-36 | `004` | `Circulacion\RegistrarPrestamo`, `RegistrarDevolucion`, `RenovarPrestamo` | `Unit/Circulacion/RegistrarPrestamoTest.php` | En alcance (Cubierto) |
| **RF-22** | CU-18, CU-19, CU-20 | RN-32 | `004` | `Circulacion\RegistrarPrestamo`, `RegistrarDevolucion`, `RenovarPrestamo` | `Unit/Circulacion/RegistrarPrestamoTest.php` | En alcance (Dif. rol) |
| **RF-23** | CU-18, CU-19, CU-20, CU-21 | RN-33, RN-34, RN-36, RN-37 | `004` | `Circulacion\RegistrarDevolucion`, `RenovarPrestamo`, `RegistrarReposicion` | `Integration/CirculacionConcurrenciaTest.php` | En alcance (Parcial) |
| **RF-24** | CU-16, CU-18, CU-19, CU-21 | RN-24, RN-33, RN-34, RN-37 | `003`, `004` | `Catalogo\CambiarEstadoMaterial`, `Circulacion\RegistrarPrestamo`, `RegistrarDevolucion`, `RegistrarReposicion` | `Unit/Circulacion/RegistrarDevolucionTest.php` | En alcance (Dif. rol) |
| **RF-25** | CU-16, CU-19 | RN-24, RN-25, RN-35 | `003`, `004` | `Catalogo\CambiarEstadoMaterial`, `Circulacion\RegistrarDevolucion` | `Unit/Catalogo/CambiarEstadoMaterialTest.php`, `Unit/Circulacion/RegistrarDevolucionTest.php` | En alcance (Dif. rol) |
| **RF-26** | CU-13, CU-14, CU-16 | RN-24 | `003` | `Catalogo\GuardarMaterial`, `CambiarEstadoMaterial`, `VerMaterial` | `Integration/MaterialMovimientosTest.php` | En alcance (Dif. rol) |
| **RF-27** | CU-18 | RN-28, RN-33 | `004` | `Circulacion\RegistrarPrestamo` | `Unit/Circulacion/RegistrarPrestamoTest.php`, `Integration/CirculacionFlowTest.php` | En alcance (Cubierto) |
| **RF-28** | CU-18 | RN-28, RN-30, RN-31 | `004` | `Circulacion\RegistrarPrestamo` | `Unit/Domain/PoliticaPrestamoTest.php` | En alcance (Cubierto) |
| **RF-29** | CU-18, CU-28 | RN-30, RN-38 | `004`, `006` | `Circulacion\RegistrarPrestamo`, `Configuracion\ActualizarReglasPrestamo` | `Unit/Domain/PoliticaPrestamoTest.php` | En alcance (Cubierto) |
| **RF-30** | CU-18, CU-28 | RN-31, RN-38 | `004`, `006` | `Circulacion\RegistrarPrestamo`, `Configuracion\ActualizarReglasPrestamo` | `Unit/Domain/PoliticaPrestamoTest.php` | En alcance (Cubierto) |
| **RF-31** | CU-18, CU-28 | RN-30, RN-38 | `004`, `006` | `Circulacion\RegistrarPrestamo`, `Configuracion\ActualizarReglasPrestamo` | `Unit/Domain/PoliticaPrestamoTest.php` | En alcance (Cubierto) |
| **RF-32** | CU-18, CU-28 | RN-29, RN-30, RN-38 | `004`, `006` | `Circulacion\RegistrarPrestamo`, `Configuracion\GuardarTipoMaterial` | `Unit/Domain/CalculoVencimientoTest.php` | En alcance (Parcial) |
| **RF-33** | CU-18 | RN-33 | `004` | `Circulacion\RegistrarPrestamo` | `Integration/CirculacionFlowTest.php` | En alcance (Cubierto) |
| **RF-34** | CU-18 | RN-21, RN-33 | `004` | `Circulacion\RegistrarPrestamo` | `Integration/CirculacionFlowTest.php` | En alcance (Cubierto) |
| **RF-35** | CU-20 | RN-36 | `004` | `Circulacion\RenovarPrestamo` | `Unit/Circulacion/RenovarPrestamoTest.php`, `Integration/CirculacionFlowTest.php` | En alcance (Cubierto) |
| **RF-36** | CU-19 | RN-34 | `004` | `Circulacion\RegistrarDevolucion` | `Unit/Circulacion/RegistrarDevolucionTest.php` | En alcance (Cubierto) |
| **RF-37** | CU-19 | RN-34 | `004` | `Circulacion\RegistrarDevolucion` | `Integration/CirculacionFlowTest.php` | En alcance (Cubierto) |
| **RF-38** | CU-19, CU-21 | RN-21, RN-35, RN-37 | `004` | `Circulacion\RegistrarDevolucion`, `Circulacion\RegistrarReposicion` | `Integration/CirculacionFlowTest.php` | En alcance (Cubierto) |
| **RF-39** | CU-22, CU-23, CU-25 | RN-39 | `004`, `005` | `Consultas\ConsultarAlertas`, `Consultas\ConsultarMisPrestamos`, `Circulacion\ListarPrestamos` | `Integration/ConsultarAlertasTest.php` | En alcance (Parcial) |
| **RF-40** | CU-21 | RN-37 | `004` | `Circulacion\RegistrarReposicion` | `Unit/Circulacion/RegistrarReposicionTest.php`, `Integration/CirculacionFlowTest.php` | En alcance (Parcial) |
| **RF-41** | CU-24 | RN-11 | `005` | `Consultas\ConsultarHistorial` | `Integration/ConsultarHistorialTest.php` | En alcance (Dif. rol) |
| **RF-42** | — | — | — *(backlog)* | — *(sin implementar en esta versión)* | — | **Sin cobertura (backlog)** |
| **RF-43** | CU-01, CU-03, CU-06, CU-07, CU-09 | RN-02, RN-05, RN-08, RN-13, RN-14 | `001`, `002` | `Cuentas\IniciarSesion`, `CambiarClave`, `Administracion\RestablecerClaveUsuario` | `Unit/Cuentas/IniciarSesionTest.php`, `Unit/Administracion/RestablecerClaveUsuarioTest.php` | En alcance (Cubierto) |
| **RF-44** | CU-09 | RN-13 | `002` | `Administracion\RestablecerClaveUsuario` | `Unit/Administracion/RestablecerClaveUsuarioTest.php` | En alcance (Cubierto) |
| **RF-45** | CU-04 | RN-09, RN-10 | `001` | `Cuentas\ActualizarPerfil` | `Unit/Cuentas/ActualizarPerfilTest.php` | En alcance (Cubierto) |
| **RF-46** | CU-10 | RN-16, RN-17, RN-18 | `002` | `Administracion\PrevisualizarPadron`, `Administracion\AplicarPadron` | `Unit/Administracion/PadronTest.php`, `Integration/PadronRepositoryTest.php` | En alcance (Cubierto) |
| **RF-47** | CU-14 | RN-19, RN-23 | `003` | `Catalogo\GuardarMaterial` | `Unit/Catalogo/GuardarMaterialTest.php` | En alcance (Cubierto) |
| **RF-48** | CU-14, CU-15, CU-17 | RN-19, RN-20 | `003` | `Catalogo\SugerirCodigo`, `Catalogo\VerificarCodigo`, `Catalogo\GuardarMaterial` | `Unit/Domain/CodigoMaterialTest.php`, `Unit/Catalogo/SugerirCodigoTest.php` | En alcance (Cubierto) |
| **RF-49** | CU-14, CU-16 | RN-23, RN-25 | `003` | `Catalogo\GuardarMaterial`, `Catalogo\CambiarEstadoMaterial` | `Unit/Catalogo/GuardarMaterialTest.php`, `Unit/Catalogo/CambiarEstadoMaterialTest.php` | En alcance (Cubierto) |
| **RF-50** | CU-16 | RN-24, RN-25, RN-26 | `003` | `Catalogo\CambiarEstadoMaterial` | `Unit/Catalogo/CambiarEstadoMaterialTest.php`, `Integration/MaterialMovimientosTest.php` | En alcance (Cubierto) |
| **RF-51** | CU-13 | RN-22 | `003` | `Catalogo\VerMaterial` | `Integration/CatalogoFotograficoTest.php` | En alcance (Cubierto) |
| **RF-52** | CU-17 | RN-27 | `003` | `Catalogo\PrevisualizarCatalogo`, `Catalogo\AplicarCatalogo` | `Unit/Catalogo/ImportarCatalogoTest.php`, `Integration/ImportarCatalogoRepositoryTest.php` | En alcance (Cubierto) |
| **RF-53** | CU-28 | RN-29, RN-30, RN-31, RN-38 | `006` | `Configuracion\ActualizarReglasPrestamo`, `Configuracion\GuardarTipoMaterial` | `Unit/Configuracion/ReglasPrestamoTest.php`, `Integration/ConfiguracionRepositoryTest.php` | En alcance (Cubierto) |
| **RF-54** | CU-18 | RN-32 | `004` | `Circulacion\RegistrarPrestamo` | `Unit/Circulacion/RegistrarPrestamoTest.php` | En alcance (Cubierto) |
| **RF-55** | CU-20 | RN-36 | `004` | `Circulacion\RenovarPrestamo` | `Unit/Circulacion/RenovarPrestamoTest.php` | En alcance (Cubierto) |
| **RF-56** | CU-27 | RN-39 | `005` | `Consultas\ObtenerPanel` | `Integration/ObtenerPanelTest.php` | En alcance (Cubierto) |
| **RF-57** | CU-26 | RN-40 | `005` | `Consultas\GenerarReporte` | `Unit/Consultas/GenerarReporteTest.php`, `Unit/Infrastructure/ExportadoresTest.php`, `Integration/ReportesTest.php` | En alcance (Cubierto) |
| **RF-58..RF-66** | — | — | — *(backlog)* | — *(subsistema de textos anuales/asignaturas no implementado en esta rama)* | — | **Fuera de alcance (backlog)** |
| **RF-67** | CU-29 | RN-42 | `007` | *(Solo presentación: `manifest.webmanifest`, `service-worker.js`, `arranque_pwa.php`)* | `Integration/PwaAssetsTest.php` | En alcance (Cubierto) |

---

## 2. Matriz `CU × Actor` (Permisos Efectivos en Servidor)

Leyenda: `✓` Autorizado | `—` No autorizado (`403 Forbidden`) | `Público` Accesible sin sesión.

| CU | Nombre del Caso de Uso | Permiso servidor | Administrador | Bibliotecaria | Auxiliar | Lector Estudiante | Lector Docente |
|---|---|---|---|---|---|---|---|
| **CU-01** | Iniciar sesión | Público | ✓ | ✓ | ✓ | ✓ | ✓ |
| **CU-02** | Cerrar sesión | Sesión activa | ✓ | ✓ | ✓ | ✓ | ✓ |
| **CU-03** | Cambiar contraseña | Sesión activa | ✓ | ✓ | ✓ | ✓ | ✓ |
| **CU-04** | Editar perfil propio | Personal sin cambio pendiente | ✓ | ✓ | ✓ | — | — |
| **CU-05** | Solicitar recuperación de acceso | Público | ✓ | ✓ | ✓ | ✓ | ✓ |
| **CU-06** | Restablecer contraseña con enlace | Público (token) | ✓ | ✓ | ✓ | ✓ | ✓ |
| **CU-07** | Crear/editar cuenta | `usuarios.gestionar` | ✓ | — | — | — | — |
| **CU-08** | Activar/desactivar cuenta | `usuarios.gestionar` | ✓ | — | — | — | — |
| **CU-09** | Restablecer clave a DNI | `usuarios.gestionar` | ✓ | — | — | — | — |
| **CU-10** | Importar padrón anual | `usuarios.gestionar` | ✓ | — | — | — | — |
| **CU-11** | Consultar roles y permisos | `usuarios.gestionar` | ✓ | — | — | — | — |
| **CU-12** | Buscar en catálogo | `catalogo.consultar` | — | ✓ | ✓ | ✓ | ✓ |
| **CU-13** | Ver ficha bibliográfica | `catalogo.consultar` | — | ✓ *(completa)* | ✓ *(completa)* | ✓ *(pública)* | ✓ *(pública)* |
| **CU-14** | Registrar/editar material | `catalogo.gestionar` | — | ✓ | ✓ | — | — |
| **CU-15** | Sugerir/verificar código | `catalogo.gestionar` | — | ✓ | ✓ | — | — |
| **CU-16** | Gestionar estado y cantidades | `catalogo.gestionar` | — | ✓ | ✓ | — | — |
| **CU-17** | Importar catálogo | `catalogo.importar` | — | ✓ | — | — | — |
| **CU-18** | Registrar préstamo | `prestamos.gestionar` | — | ✓ | ✓ | — | — |
| **CU-19** | Registrar devolución | `prestamos.gestionar` | — | ✓ | ✓ | — | — |
| **CU-20** | Renovar préstamo | `prestamos.renovar` | — | ✓ | ✓ | — | — |
| **CU-21** | Registrar reposición | `prestamos.gestionar` | — | ✓ | ✓ | — | — |
| **CU-22** | Listar/seguir préstamos | `prestamos.gestionar` | — | ✓ | ✓ | — | — |
| **CU-23** | Consultar mis préstamos | `historial.propio` | — | — | — | ✓ *(propio)* | ✓ *(propio)* |
| **CU-24** | Consultar historial | `historial.general` | — | ✓ | ✓ | — | — |
| **CU-25** | Consultar alertas | `alertas.ver` | — | ✓ | ✓ | — | — |
| **CU-26** | Generar/exportar reportes | `reportes.generar` | — | ✓ | — | — | — |
| **CU-27** | Ver panel de control | Sesión activa | ✓ *(Admin)* | ✓ *(Gestión)* | ✓ *(Gestión)* | ✓ *(Lector)* | ✓ *(Lector)* |
| **CU-28** | Configurar reglas y tipos | `prestamos.reglas` | — | ✓ | — | — | — |
| **CU-29** | Instalar como aplicación (PWA) | Público / Sesión | ✓ | ✓ | ✓ | ✓ | ✓ |

---

## 3. Trazabilidad de Reglas No Funcionales y Pruebas de Arquitectura

| RNF | Verificación prevista en Sprint 2 | Archivo de prueba / herramienta |
|---|---|---|
| **RNF-01..RNF-04** | Revisión OWASP Top 10, CSRF, XSS, SQLi, hash bcrypt, permisos 403 y ocultamiento de campos al lector | `tests/Integration/SeguridadHttpTest.php`, `tests/Unit/Domain/PoliticaClaveTest.php` |
| **RNF-05** | Concurrencia en préstamo de último ejemplar y doble devolución/reposición (`FOR UPDATE`) | `tests/Integration/CirculacionConcurrenciaTest.php` |
| **RNF-06** | Carga y latencia (`p95 < 800 ms`, error `< 1 %`) sobre Web SSR y API REST v1 | Script `k6` en Sprint 2 |
| **RNF-10** | Arranque sin `vendor/` en PHP 8 usando `bootstrap/autoload.php`; fallback XLSX → CSV | `tests/Unit/Infrastructure/AutoloaderTest.php`, `tests/Unit/Infrastructure/ExportadoresTest.php` |
| **RNF-11** | Regla de dependencias: 0 referencias de `src/Domain` a `Infrastructure`/`Presentation`/`PDO`/superglobales | `tests/Unit/Architecture/DependencyRuleTest.php` |
| **RNF-12** | Cobertura de líneas en `src/Domain` + `src/Application` $\ge 80\,\%$ | PHPUnit (`--coverage-text` / `clover.xml`) |
| **RNF-13** | Validación de contrato OpenAPI 3.0 y respuestas JSON v1 | `tests/Integration/ApiV1ContractTest.php` |

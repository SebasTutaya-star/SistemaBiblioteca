# Plan de Implementación: Préstamos Anuales de Textos Escolares (`008-prestamos-anuales`)

- **Domain:** `PoliticaFechasAnuales` (`validarFechaEntrega`, `validarFechaRecepcion`, `validarEdicionFecha`), `AnualesRepositoryInterface`, permiso `prestamos.anuales` en `PoliticaPermisos`.
- **Application:** `GestionarAsignaturasAnuales`, `ListarTextosAnuales`, `AsignarTextosAnuales`, `ConfirmarEntregaAnual`, `EditarFechaAnual`, `ListarPrestamosAnuales`; ajustes en `RegistrarDevolucion`, `ActualizarReglasPrestamo`, `ConsultarMisPrestamos`, `BuscarParaCirculacion`, `GuardarMaterial`.
- **Infrastructure:** `PdoAnualesRepository` + ajustes `LEFT JOIN prestamos_anuales` en `PdoPrestamoRepository` y `PdoConsultasReadRepository` + `buscarEstudiantesActivos` en `PdoUsuarioRepository`.
- **Presentation & Templates:** `AnualesController`, 6 rutas en `WebRouter`, 6 plantillas en `templates/anuales/`, ajustes en `devolucion.php`, `reposicion.php`, `mis_prestamos.php`, `reglas.php`, `ViewHelper`, `PanelController`, `ApiInternaController`, `bootstrap/container.php`.
- **Base de Datos:** conservar migraciones `base_de_datos/sql/03_prestamos_anuales.sql`, `04_asignaturas_anuales.sql`, `05_asignaciones_anuales.sql`.

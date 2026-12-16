# Tareas: Préstamos Anuales de Textos Escolares (`008-prestamos-anuales`)

- [X] **T001** Conservar migraciones SQL v2.0 (`03_prestamos_anuales.sql`, `04_asignaturas_anuales.sql`, `05_asignaciones_anuales.sql`) y `docs/v2/`.
- [X] **T002** Implementar `PoliticaFechasAnuales`, `AnualesRepositoryInterface` y permiso `prestamos.anuales`.
- [X] **T003** Implementar casos de uso `GestionarAsignaturasAnuales`, `ListarTextosAnuales`, `AsignarTextosAnuales`, `ConfirmarEntregaAnual`, `EditarFechaAnual`, `ListarPrestamosAnuales`.
- [X] **T004** Extender `RegistrarDevolucion`, `ActualizarReglasPrestamo`, `ConsultarMisPrestamos`, `BuscarParaCirculacion` y `GuardarMaterial` con reglas v2.0.
- [X] **T005** Implementar `PdoAnualesRepository` y actualizar repositorios PDO existentes.
- [X] **T006** Implementar `AnualesController`, rutas `WebRouter`, 6 plantillas en `templates/anuales/` y vistas afectadas.
- [X] **T007** Escribir pruebas unitarias (`AnualesUseCasesTest`) y de integración contra MariaDB con tablas anuales.

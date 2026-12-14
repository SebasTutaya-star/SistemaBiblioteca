# Requisitos funcionales y reglas de negocio · Versión 2.0

## Propósito y alcance

Administrar los materiales y la circulación de la biblioteca escolar. El sistema cubre el acceso institucional, el padrón, el catálogo con fichas y portadas, el inventario, los préstamos ordinarios y anuales, las devoluciones, las reposiciones, el historial y los reportes. La gestión anual se centra en la asignación de textos escolares, la entrega independiente de cada libro y su devolución.

## Actores y permisos

| Capacidad | Administrador | Bibliotecaria | Auxiliar | Estudiante | Docente |
| --- | --- | --- | --- | --- | --- |
| Acceso y cuenta propia según su perfil | Sí | Sí | Sí | Sí | Sí |
| Cuentas, roles y padrón | Sí | | | | |
| Consultar catálogo y fichas | | Sí | Sí | Sí | Sí |
| Editar catálogo, cantidades y estados | | Sí | Sí | | |
| Importar catálogo | | Sí | | | |
| Registrar préstamos ordinarios y renovaciones | | Sí | Sí | | |
| Registrar devoluciones, pérdidas y reposiciones desde circulación | | Sí | Sí | | |
| Configurar asignaturas y gestionar entregas anuales | | Sí | | | |
| Configurar reglas y generar reportes | | Sí | | | |
| Consultar historial general y alertas | | Sí | Sí | | |
| Consultar préstamos e historial propios | | | | Sí | Sí |

Estudiante y docente son tipos del rol Lector. La matriz implementada se encuentra en [permisos.php](../../public_html/app/permisos.php).

## Requisitos funcionales

| ID | Requisito | Criterio de aceptación |
| --- | --- | --- |
| RF-01 | Acceso institucional, recuperación y administración de la cuenta propia según el perfil. | Una cuenta activa accede a su panel. El bloqueo temporal por intentos fallidos y el cambio inicial de clave operan según la configuración. |
| RF-02 | Administración de cuentas y roles. | El administrador puede gestionar cuentas y consultar los permisos. Una ruta restringida valida el permiso en el servidor. |
| RF-03 | Importación anual del padrón de estudiantes y docentes. | El sistema valida Excel o CSV, muestra una vista previa y aplica el lote al confirmar. Puede desactivar lectores ausentes conservando su historial. |
| RF-04–RF-10 | Alta, edición, códigos, consulta y estados de materiales. | La ficha muestra datos bibliográficos, portadas cuando existan y disponibilidad. La ubicación física corresponde al personal autorizado. Los cambios de inventario quedan registrados. |
| RF-11–RF-14 | Registro de préstamos ordinarios y validación de reglas. | Se valida al lector activo, stock, límite y bloqueos configurados. La advertencia por último ejemplar o duplicidad de material requiere confirmación. |
| RF-15 | Renovación de un préstamo activo. | Se registra el nuevo vencimiento, la fecha anterior, el motivo y el personal que autoriza. |
| RF-16–RF-17 | Recepción, pérdida y reposición. | Se registra el resultado por ejemplar y el responsable. El stock disponible vuelve a aumentar cuando corresponde y la pérdida queda pendiente hasta la reposición. |
| RF-18 | Historial de circulación general y propio. | El personal autorizado consulta los movimientos y cada lector solo ve los suyos. |
| RF-19 | Alertas de vencimientos y pérdidas. | El personal identifica préstamos próximos a vencer, vencidos o con pendientes de regularización. |
| RF-20 | Reportes de préstamos, devoluciones, pendientes, deudores y resúmenes periódicos. | La bibliotecaria puede consultar y exportar reportes a Excel o PDF. |
| RF-21 | Importación del catálogo. | La bibliotecaria puede cargar una hoja de cálculo y revisar el resultado. |
| RF-22 | Configuración de asignaturas y títulos anuales. | Matemática y Comunicación están disponibles al instalar. La bibliotecaria puede agregar, inactivar y reactivar asignaturas y gestionar sus títulos y cantidades. |
| RF-23 | Asignación anual de textos por estudiante. | Se registra hasta un texto por estudiante, año y asignatura. Una asignación puede quedar pendiente aunque el libro esté sin existencias disponibles. |
| RF-24 | Entrega independiente por texto. | Al confirmar un libro, se guarda la fecha real, el responsable y el préstamo. Los demás textos conservan su estado. Sin stock, la entrega de ese título sigue pendiente. |
| RF-25 | Fecha límite general de devolución anual. | Al guardar la regla se actualizan las asignaciones pendientes y los préstamos anuales activos del año de esa fecha. Las nuevas asignaciones la heredan. |
| RF-26 | Edición de fechas por registro. | La bibliotecaria puede editar el vencimiento de un texto pendiente o activo y corregir la fecha real de uno devuelto. Las fechas se validan y el listado refleja el dato guardado. |
| RF-27 | Visualización del préstamo anual por parte del estudiante. | En Mis préstamos se ve la fecha límite y el estado vigente, vence hoy o plazo vencido. Las asignaciones sin entregar aparecen como entregas pendientes. |
| RF-28 | Seguimiento anual por la bibliotecaria. | El listado admite filtros por año, DNI o apellidos, código, entrega pendiente o completada y estado del préstamo. |
| RF-29 | Consulta del historial anual migrado desde actas. | Un texto confirmado como devuelto puede conservar su fecha real vacía si el acta no la consigna. El vencimiento y la observación de procedencia se guardan por separado. |

## Reglas de negocio

- **RN-01.** El DNI y el correo identifican cuentas únicas en el padrón. El grado y la sección se conservan como parte del registro anual al confirmar la entrega.
- **RN-02.** La disponibilidad se calcula restando del total los ejemplares deteriorados, perdidos y con préstamo activo. No puede reducirse el total por debajo de esas reservas.
- **RN-03.** Inactivar un título impide nuevos préstamos y conserva el historial. Un libro en préstamo puede ser recibido aunque su título se haya inactivado.
- **RN-04.** Una asignación pendiente carece de un préstamo asociado y no consume stock. Una entrega activa consume un ejemplar mediante el registro de préstamo.
- **RN-05.** La restricción de un texto por estudiante, año y asignatura se aplica también después de la devolución.
- **RN-06.** Los préstamos anuales quedan fuera del cupo ordinario de libros activos. Los vencimientos y pérdidas pueden bloquear préstamos ordinarios si la regla correspondiente está activada.
- **RN-07.** La fecha límite de devolución es un vencimiento. La fecha real de devolución describe cuándo se recibió el libro. La regla general modifica vencimientos abiertos, y el historial cerrado conserva sus fechas.
- **RN-08.** Un préstamo activo se considera vencido a partir del día siguiente a su fecha límite, en el horario de Lima. Una asignación sin entrega sigue pendiente si pasa la fecha programada.
- **RN-09.** La devolución en buen estado libera disponibilidad. El deterioro y la pérdida afectan el inventario. En una pérdida, la reposición consiste en entregar el mismo libro y queda registrada.
- **RN-10.** Para las devoluciones históricas de las actas, la primera huella indica recepción y la segunda confirma devolución. Se cotejan alumno, grado y título. Las observaciones por texto prevalecen y los casos ambiguos requieren revisión. El repositorio excluye actas, huellas, padrones reales y exportaciones de producción.

## Requisitos no funcionales

| ID | Criterio |
| --- | --- |
| RNF-01 | Control de acceso en servidor, contraseñas con hash, protección CSRF en cambios y consultas preparadas para datos variables. |
| RNF-02 | Privacidad por rol. DNI y registros escolares solo se muestran en los flujos autorizados. La PWA solicita las páginas con sesión a la red. |
| RNF-03 | Interfaz en español, adaptable a móvil y escritorio, con controles etiquetados y estados visibles por texto. |
| RNF-04 | Persistencia relacional con claves foráneas. Las operaciones de entrega y devolución actualizan el préstamo y la disponibilidad de forma coherente. |
| RNF-05 | Despliegue por migraciones sobre la base existente. El entorno de prueba utiliza datos ficticios y configuración separada. |
| RNF-06 | Fecha de referencia en horario de Lima para vencimientos y registros de circulación. |

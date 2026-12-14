# Base para el diseño y la validación · Versión 2.0

Este documento describe los módulos, las pantallas y las relaciones vigentes. Los [requisitos](REQUISITOS.md) y [casos de uso](CASOS-DE-USO.md) sirven para validar un futuro diseño de interfaz o una propuesta estructural.

## Módulos y navegación

| Módulo | Pantallas y operaciones actuales | Dependencias |
| --- | --- | --- |
| Acceso y cuenta | Ingreso, recuperación, restablecimiento, perfil y cambio de contraseña. | Usuarios, roles, correo de recuperación. |
| Administración | Usuarios, roles y permisos, padrón anual, vista previa de importación. | Usuarios y configuración del periodo. |
| Catálogo e inventario | Búsqueda, ficha bibliográfica, alta y edición, estados y cantidades, importación. | Materiales, tipos, movimientos, fotografías bibliográficas. |
| Circulación ordinaria | Búsqueda de lector y material, registro, control, devolución, renovación, reposición, historial y alertas. | Usuarios, materiales, préstamos, renovaciones, configuración. |
| Circulación anual | Listado y filtros, asignación, confirmación individual, corrección de fechas, gestión de textos y asignaturas. | Asignaciones, préstamos anuales, préstamos, padrón, inventario. |
| Portal del lector | Panel, catálogo, préstamos propios, fecha límite, textos pendientes de entrega e historial. | Cuenta, asignaciones propias y préstamos propios. |
| Reportes | Vista de reporte y exportaciones Excel/PDF. | Circulación ordinaria y anual registrada en la tabla general de préstamos. |

El controlador [index.php](../../public_html/index.php) despacha las páginas con sus permisos. Los módulos comparten servicios PHP para autenticación, acceso PDO, circulación, vistas y reportes.

## Entidades y relaciones

| Entidad | Contenido y relaciones relevantes |
| --- | --- |
| Usuario | Identidad, DNI, correo, rol y estado. Cuando es lector, contiene tipo, grado, sección y periodo. Puede participar como lector o como personal responsable. |
| Material | Registro bibliográfico identificado por código. Pertenece opcionalmente a un tipo de material y contiene cantidades y estado de inventario. |
| Tipo de material | Plazo ordinario en días o regla de fin de periodo. |
| Movimiento de inventario | Cambio de cantidad o condición ligado a un material, fecha y usuario responsable. |
| Préstamo | Une un lector con un material. Guarda entrega, vencimiento, estado, devolución o reposición y responsables. |
| Renovación | Registra cambios de vencimiento autorizados y su justificación. Un préstamo puede tener varias renovaciones. |
| Asignatura anual | Área del catálogo seleccionable para la circulación anual. Se identifica por una clave y tiene estado activo o inactivo. |
| Asignación anual | Une lector, año, asignatura y material. Tiene fecha límite, observación y responsable. La combinación de lector, año y asignatura es única. |
| Préstamo anual | Vincula el préstamo general con lector, año y asignatura. Guarda los datos del alumno al confirmar la entrega. La asignación se relaciona con él por lector, año y asignatura. |
| Configuración | Claves de operación, como el fin del periodo académico, los límites y los bloqueos. |

Las asignaciones pendientes y el inventario de ejemplares comparten el catálogo. Los estados de entrega y circulación se derivan de sus propias operaciones. La nota de procedencia permite rastrear una devolución histórica importada.

## Estados de entrega y circulación

| Evento | Estado de entrega anual | Estado de circulación |
| --- | --- | --- |
| Asignación creada | Pendiente | Sin préstamo asociado |
| Confirmación del retiro | Completada | Activo |
| Fecha límite pasada con préstamo activo | Completada | Plazo vencido en pantalla, préstamo activo en base de datos |
| Recepción en buen estado o deteriorado | Completada | Devuelto |
| Reporte de pérdida | Completada | Perdido, con reposición pendiente |
| Reposición confirmada | Completada | Repuesto |

Un estudiante puede tener al mismo tiempo filas en estados diferentes. Las pantallas deben mantener visibles el texto, el año, el estado, el vencimiento y la fecha real de devolución cuando exista.

## Escenarios de aceptación

| Escenario | Acción | Resultado esperado |
| --- | --- | --- |
| V-01 · Roles | Abrir rutas anuales, de padrón y de reportes desde distintos roles. | Cada ruta exige su permiso incluso con acceso directo. |
| V-02 · Asignación parcial | Asignar dos textos y confirmar uno solo. | Una entrega completada, una pendiente y un único ejemplar prestado. |
| V-03 · Sin stock | Confirmar la entrega de un título agotado. | La fila queda pendiente. Los otros préstamos y las cantidades se conservan. |
| V-04 · Reintentos | Intentar asignar o confirmar otra vez el mismo texto. | La operación evita duplicar el préstamo o la asignación. |
| V-05 · Fecha general | Cambiar el cierre con asignaciones pendientes, préstamos activos y devueltos del mismo año. | Se actualizan pendientes y activos. Las devoluciones cerradas y otros años conservan sus fechas. |
| V-06 · Vencimiento | Consultar un préstamo el día anterior, el mismo día y el día posterior a la fecha límite. | Vigente o próximo, Vence hoy y Plazo vencido, respectivamente. |
| V-07 · Recepción | Registrar devolución buena, deteriorada o pérdida, y luego reponer una pérdida. | Estado e inventario correspondientes en cada caso. |
| V-08 · Fecha real | Corregir una devolución y volver a abrir el listado. | La fecha persiste y se distingue del vencimiento. |
| V-09 · Privacidad | Ingresar como dos lectores distintos. | Cada cuenta muestra solo sus préstamos, entregas e historial. |
| V-10 · Padrón | Actualizar grado o sección después de entregar un libro anual. | El préstamo anual conserva la identidad escolar registrada para esa entrega. |
| V-11 · Historial importado | Consultar una devolución documentada sin fecha exacta. | Figura devuelta con fecha real vacía y observación de procedencia. |
| V-12 · Regresión | Ejecutar un préstamo ordinario, renovar, generar alertas y exportar un reporte. | Se conservan los flujos ordinarios y los permisos de exportación. |

## Puntos para la siguiente etapa

- Definir el mapa de navegación y los prototipos por rol a partir de los casos de uso, con énfasis en la entrega y devolución anual.
- Precisar si habrá calendarios separados por año y si se necesita diferenciar un cierre general de las excepciones individuales al volver a guardar la regla.
- Acordar el tratamiento visual y estadístico de las devoluciones sin fecha real y los documentos que permiten completar ese dato.
- Diseñar el cotejo o importación asistida de actas si se incorpora como función del sistema. El portal actual carece de un importador de fotografías.
- Confirmar el flujo de despliegue del portal en cPanel y validar la interfaz en producción con cuentas autorizadas. La publicación de esta rama y las migraciones por sí solas no despliegan los archivos PHP.

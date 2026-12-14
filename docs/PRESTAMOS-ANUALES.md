# Préstamos anuales de textos escolares

En phpMyAdmin, seleccione la base de datos de la biblioteca e importe
`base_de_datos/sql/03_prestamos_anuales.sql`, `base_de_datos/sql/04_asignaturas_anuales.sql` y
`base_de_datos/sql/05_asignaciones_anuales.sql`, en ese orden,
antes de actualizar los archivos PHP del sitio.
Para una instalación con el respaldo existente, importe primero ese respaldo y después la migración.
La migración se puede volver a ejecutar y conserva los registros existentes.

1. En **Préstamos anuales → Gestionar textos → Configurar asignaturas**, agregue las áreas que
   necesite, por ejemplo **Ciencia y Tecnología**. Matemática y Comunicación vienen habilitadas.
   Si inactiva un área, sale del formulario de entrega y su historial sigue visible.
   En el catálogo, registre o edite los títulos con el tipo **Texto escolar**, el nombre del área
   configurada, el nivel o grado y las cantidades reales del inventario.
   El respaldo contiene el texto de Comunicación `COM-TXT-2026`. Confirme el título, código, grado y
   cantidad del texto de Matemática con el inventario físico antes de habilitarlo.
2. Inicie sesión como bibliotecaria y abra **Préstamos anuales → Asignar libros**.
   Busque al estudiante por DNI o apellidos y seleccione los textos asignados. La fecha límite se toma
   de **Reglas de préstamo → Fecha límite general de devolución anual**. Al guardar esa regla, también
   se actualizan las asignaciones pendientes y los préstamos anuales activos del año de la fecha indicada.
3. Al entregar físicamente un libro, pulse **Confirmar entrega** en su fila e indique la fecha real.
   Cada fila pasa de **Pendiente** a **Completada** por separado. Un título sin ejemplares disponibles
   puede quedar asignado y pendiente hasta que haya stock.
4. Al recibir de vuelta cada libro, abra su registro y pulse **Recibir**. Indique la fecha real y seleccione buen
   estado, deteriorado o pérdida, según corresponda. Una pérdida queda pendiente de reposición.
5. Para el cierre, filtre por año y estado de entrega o préstamo. Los préstamos conservan el DNI, nombres, apellidos,
   grado y sección de la entrega aunque el padrón cambie.

En **Préstamos anuales → Gestionar textos** puede agregar títulos, editar la cantidad total
de ejemplares e inactivar o reactivar un título desde **Estados y cantidades**. Al ajustar el total,
el sistema reserva los ejemplares prestados, deteriorados o perdidos. Un título inactivo desaparece
del formulario de entrega y sus préstamos anteriores siguen disponibles para devolución y consulta.

Cada libro descuenta un ejemplar disponible al confirmar su entrega. Las demás asignaciones
pueden seguir pendientes. El inventario y el seguimiento general
usan los mismos registros de préstamo. Los textos anuales no ocupan el cupo ordinario de préstamos
activos. Los vencimientos y las pérdidas pendientes siguen apareciendo en circulación y pueden
afectar a nuevos préstamos ordinarios según las reglas configuradas.

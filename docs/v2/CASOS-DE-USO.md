# Casos de uso · Versión 2.0

Los roles y restricciones de cada flujo se detallan en [Requisitos](REQUISITOS.md). El término préstamo anual se usa una vez confirmada la entrega del texto.

## CU-01 · Acceder y gestionar la cuenta

**Actor:** cualquier usuario registrado. **Requisitos:** RF-01, RF-02.

1. El usuario ingresa su correo y contraseña.
2. El sistema valida el acceso, aplica el cambio de clave inicial cuando corresponde y abre el panel del rol.
3. El usuario puede gestionar su cuenta según su perfil o solicitar recuperación por correo.

**Alternativas:** cuenta inactiva, credenciales inválidas, bloqueo temporal o enlace de recuperación vencido. **Resultado:** se abre una sesión autorizada o se informa el problema sin conceder acceso.

## CU-02 · Gestionar cuentas e importar el padrón

**Actor:** administrador. **Requisitos:** RF-02, RF-03.

1. Registra o edita una cuenta, o selecciona un periodo y sube el padrón.
2. En importación, el sistema revisa datos obligatorios, DNI y correos duplicados y tipo de lector.
3. El administrador confirma el lote que aparece en la vista previa. Si eligió desactivar ausentes, el sistema conserva su historial y cambia su estado.

**Alternativas:** se informan las filas inválidas y los conflictos con cuentas de personal. Una vista previa vencida obliga a volver a validar. **Resultado:** padrón y cuentas actualizados.

## CU-03 · Consultar y mantener el catálogo

**Actores:** bibliotecaria, auxiliar y lectores. **Requisitos:** RF-04–RF-10, RF-21.

1. El usuario autorizado busca un título o código y abre la ficha.
2. El sistema muestra descripción, portada, fotografías y disponibilidad cuando existe la información. El personal de catálogo puede consultar la ubicación.
3. La bibliotecaria o el auxiliar pueden editar títulos, ajustar ejemplares y registrar cambios de estado. La bibliotecaria también puede importar el catálogo.

**Alternativas:** código repetido, total inferior a ejemplares comprometidos o falta de ejemplares suficientes para el cambio. **Resultado:** consulta visible o cambio registrado con trazabilidad de inventario.

## CU-04 · Registrar o renovar un préstamo ordinario

**Actores:** bibliotecaria y auxiliar. **Requisitos:** RF-11–RF-15, RF-17.

1. El personal busca al lector y el material, revisa el vencimiento y registra el préstamo.
2. El sistema valida cuenta, disponibilidad, cupo y reglas de bloqueo. Si corresponde, solicita confirmar las advertencias.
3. En una renovación, el personal selecciona un préstamo activo, indica un plazo posterior y justifica el cambio.

**Alternativas:** lector inactivo, stock insuficiente, bloqueo, límite superado o plazo inválido. **Resultado:** préstamo activo o renovación con responsable e historial del cambio.

## CU-05 · Configurar textos anuales y fecha límite general

**Actor:** bibliotecaria. **Requisitos:** RF-22, RF-25.

1. En Gestionar textos configura las asignaturas anuales y vincula los títulos mediante el área y un tipo de material de fin de periodo.
2. En Reglas de préstamo guarda la fecha límite general de devolución.
3. El sistema aplica ese vencimiento a las asignaciones pendientes y préstamos anuales activos del año indicado.

**Alternativas:** el nombre de la asignatura ya existe o la fecha es inválida. Una asignatura inactiva sigue visible en el historial. **Resultado:** configuración vigente para las nuevas asignaciones del periodo.

## CU-06 · Asignar textos a un estudiante

**Actor:** bibliotecaria. **Requisitos:** RF-23, RF-25.

**Condiciones previas:** estudiante activo, fecha general configurada y títulos activos en las áreas seleccionadas.

1. Busca al estudiante por DNI o apellidos y selecciona los textos correspondientes.
2. El sistema aplica la fecha general y registra una asignación pendiente por texto.
3. El listado muestra los registros creados. La bibliotecaria puede agregar otra asignatura más adelante.

**Alternativas:** asignatura repetida en el mismo año, título ya inactivo o selección incompatible. Un título sin stock puede quedar asignado como pendiente. **Resultado:** opciones válidas guardadas por separado sin consumir stock.

## CU-07 · Confirmar una entrega anual parcial o completa

**Actor:** bibliotecaria. **Requisitos:** RF-24, RF-28.

1. Busca al estudiante en el listado anual y abre Confirmar entrega en una fila pendiente.
2. Indica la fecha real en que se retiró ese libro.
3. El sistema valida el estado del estudiante y la disponibilidad, crea el préstamo y marca esa entrega completada.
4. Se repite cuando se entrega cada libro. El listado puede mostrar a la vez títulos completados y pendientes del mismo alumno.

**Alternativas:** falta de stock, título inactivo, fecha inválida o entrega ya confirmada. **Resultado:** una sola entrega y un solo préstamo por asignación confirmada.

## CU-08 · Recibir un libro o registrar pérdida y reposición

**Actores:** bibliotecaria o auxiliar desde circulación. **Requisitos:** RF-16, RF-17.

1. Selecciona un préstamo activo y registra el resultado. Para un texto anual, indica la fecha real de devolución o de reporte de pérdida.
2. Si el ejemplar vuelve en buen estado, queda disponible. Si está deteriorado, se registra su condición. Si se perdió, queda pendiente de reposición.
3. El personal cierra la reposición cuando el lector entrega el mismo libro.

**Alternativas:** la fecha anual está fuera de intervalo o el préstamo ya fue cerrado por otro usuario. **Resultado:** estado de circulación, existencia y responsable actualizados.

## CU-09 · Ajustar fechas de un texto anual

**Actor:** bibliotecaria. **Requisitos:** RF-25, RF-26.

1. Filtra por alumno y elige Editar fecha límite en una fila pendiente o activa, o Corregir fecha de devolución en una fila devuelta.
2. Guarda la nueva fecha. En un préstamo activo, el vencimiento de su asignación y el del préstamo quedan alineados.
3. El listado y la ficha muestran el valor persistido.

**Alternativas:** la fecha es inválida, la devolución es futura o el préstamo cambió de estado mientras estaba abierto el formulario. **Resultado:** se actualiza la fecha que corresponde al estado del registro.

## CU-10 · Consultar préstamos propios, alertas e historial

**Actores:** lectores y personal de circulación según permisos. **Requisitos:** RF-18, RF-19, RF-27, RF-28.

1. El lector abre Mis préstamos y revisa sus textos pendientes, las fechas límite y los estados de circulación.
2. Si ya recibió el libro, el estado cambia a Plazo vencido al pasar la fecha sin devolución. Si todavía no lo recibió, queda como Entrega pendiente y se indica si el plazo programado pasó.
3. El personal consulta el listado anual y los filtros de circulación de acuerdo con su rol.

**Resultado:** el lector accede a su propio historial y el personal identifica qué entregas o devoluciones requieren seguimiento.

## CU-11 · Consultar y exportar reportes

**Actor:** bibliotecaria. **Requisitos:** RF-20.

1. Selecciona el reporte y el periodo correspondiente.
2. Consulta el resultado y, si lo requiere, descarga Excel o PDF.

**Resultado:** reporte de circulación según el periodo y los datos registrados. Una devolución histórica con fecha real sin consignar carece de una fecha para reportes que filtran por fecha real de devolución.

## CU-12 · Cotejar devoluciones históricas de actas

**Actores:** responsable de carga y bibliotecaria. **Requisitos:** RF-29.

1. El responsable coteja el DNI y la identidad con el padrón, y confirma el grado y los títulos de la hoja.
2. Valida la segunda huella y revisa las observaciones que limitan la devolución a un texto.
3. Vincula los títulos a sus fichas y registra los casos confirmados de forma trazable, conservando el vencimiento y dejando vacía una fecha real que no figura en el acta.
4. La bibliotecaria puede corregir la fecha real cuando cuente con el dato.

**Alternativas:** datos ilegibles, anotación contradictoria o título no identificado. El caso requiere cotejo antes de registrarse. **Resultado:** historial anual documentado. Actualmente la carga de actas se realiza como operación de datos verificada, sin formulario de importación de fotografías.

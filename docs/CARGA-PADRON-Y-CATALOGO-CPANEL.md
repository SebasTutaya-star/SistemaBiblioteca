# Carga del padrón y del catálogo en cPanel

El padrón se importa desde el módulo **Padrón anual** de la biblioteca publicada. Los libros se registran con un archivo SQL y las portadas se copian al servidor por separado.

## 1. Identificar y respaldar la base

1. En **cPanel → Administrador de archivos**, abre `public_html/config/config.php` con **Ver**. Anota el nombre configurado en `db → name`. Mantén el archivo de configuración en privado.
2. Abre **Asistente de copias de seguridad → Respaldar → Bases de datos MySQL**. Descarga el respaldo de esa base. [Guía de respaldo de cPanel](https://docs.cpanel.net/cpanel/files/backup-wizard/)
3. Si necesitas actualizar la aplicación publicada, conserva la configuración del alojamiento. [Instrucciones de publicación del catálogo](CATALOGO-FOTOGRAFICO.md#llevarlo-a-cpanel)

## 2. Importar el padrón de estudiantes

### Preparar los lotes

1. Guarda una copia de trabajo del Excel original y usa la hoja **Estudiantes**.
2. Para el padrón revisado de 2026, omite primero la fila original **565** y después la **175**. La copia debe contener **910 alumnos**.
3. Conserva los encabezados en la fila 1 y usa texto en la columna **DNI** para conservar los ceros iniciales.

   ```text
   DNI | Nombres | Apellidos | Correo | Tipo | Grado | Sección
   ```

4. Divide los datos en **19 archivos Excel**, con una hoja por archivo y los mismos encabezados. Prepara 18 lotes de 50 alumnos y un lote final de 10. Los lotes reducen el riesgo de que el alojamiento agote su tiempo de ejecución al crear las cuentas.

### Cargar y verificar los lotes

1. Inicia sesión como administrador en la biblioteca de tu dominio y abre **Padrón anual**.
2. Escribe **2026** en **Periodo académico** y arrastra el primer archivo al recuadro de carga, o selecciónalo desde el botón del recuadro.
3. Deja desmarcada la casilla **Desactivar a los lectores que no figuren en este padrón** en cada lote.
4. Pulsa **Validar archivo**. Comprueba que la suma de **Cuentas nuevas** y **Se actualizarán** coincida con el tamaño del lote y que **Filas con errores** sea cero. Corrige cualquier fila rechazada antes de confirmar ese lote.
5. Pulsa **Aplicar padrón**. Espera el mensaje de confirmación y repite el proceso con el siguiente archivo. En total, las cuentas nuevas y actualizadas deben sumar **910**.
6. En **Usuarios**, verifica el correo, grado y sección de una cuenta importada. Cuando el DNI ya existe, el sistema conserva el ID del lector, que es el vínculo con su historial de préstamos.

Cada alumno nuevo ingresa con su correo institucional y el DNI como contraseña inicial. Verifica en el sitio publicado que se solicite cambiar la contraseña durante el primer ingreso. Guarda los archivos del padrón en privado, fuera de `public_html` y del repositorio.

## 3. Registrar los libros

1. Descarga y descomprime la [rama del catálogo](https://github.com/SebasTutaya-star/SistemaBiblioteca/tree/codex/catalogo-portadas-inventario). Dentro del ZIP, localiza `base_de_datos/importaciones/catalogo-drive.sql`.
2. En **cPanel → phpMyAdmin**, selecciona la base existente de la biblioteca. Comprueba que tenga las tablas `materiales`, `usuarios` y `prestamos`.
3. Si el alojamiento ya tiene algún título del inventario con otro código, revisa esa coincidencia antes de importar. El archivo identifica cada libro por su código, por ejemplo `INV-2026-182`.
4. Con la base seleccionada, abre **Importar**, elige `catalogo-drive.sql`, selecciona el formato **SQL** y pulsa **Importar** o **Continuar**. Usa únicamente ese SQL para esta carga. [Guía de importación de phpMyAdmin](https://docs.phpmyadmin.net/en/latest/import_export.html#import)
5. Espera la confirmación. El archivo agrega los códigos que falten y conserva las cantidades e historiales de los registros existentes.

## 4. Subir y verificar las portadas

1. En el proyecto descargado, abre `public_html/assets` y comprime la carpeta `catalogo` en un ZIP que la incluya en el primer nivel.
2. En el **Administrador de archivos** de cPanel, abre `public_html/assets`. Pulsa **Cargar**, selecciona el ZIP y luego usa **Extraer** en esa misma ubicación. [Guía del Administrador de archivos de cPanel](https://docs.cpanel.net/cpanel/files/file-manager/)
3. Comprueba que existan estas rutas en el alojamiento.

   ```text
   public_html/assets/catalogo/catalogo.json
   public_html/assets/catalogo/INV-2026-182/
   ```

4. Abre **Catálogo** en la biblioteca publicada y busca `INV-2026-182`. La ficha de **La palabra del mudo** debe mostrar su portada y **17 ejemplares totales**, según el Excel. Si el código ya existía con otra cantidad, actualízala desde **Editar** después de verificar los ejemplares comprometidos.

El paquete SQL de esta rama contiene **280 de los 391 registros del inventario**. Los **111 registros restantes** requieren una carga aparte.

# Catálogo fotográfico del inventario 2026

Las imágenes se sirven desde `public_html/assets/catalogo/INV-2026-NNN/` y se vinculan al código del material mediante `catalogo.json`. Cada ficha presenta sus fotografías; el catálogo muestra la primera. No se modifica el esquema de la base ni se consulta Drive durante la navegación.

## Datos y revisión

- La actualización usa las carpetas individuales de libros con fotografías. Excluye **Estante E**, los demás estantes sin clasificar, **No clasificados** y **Duplicados para eliminar**.
- Cada carpeta se coteja con el registro del inventario completado. Los títulos con más de un registro conservan los códigos de sus carpetas. El código `INV-2026-107` conserva su fotografía local, ya que su carpeta en Drive está vacía.
- `base_de_datos/importaciones/revision-imagenes.json` conserva la revisión histórica de la primera carga.
- Las cantidades proceden del inventario. Los registros 388 a 391 muestran sus fichas con cero ejemplares disponibles hasta que se confirme el conteo físico. Los códigos conservan el número de registro y los títulos repetidos se mantienen separados sin sumar sus existencias.
- Nombre y autor proceden del inventario, con correcciones evidentes contrastadas con las cubiertas. Las descripciones identifican el registro y su procedencia; no son sinopsis inventadas. Año y editorial quedan vacíos cuando no se verificaron.
- Las imágenes se publican en WebP de hasta 1600 píxeles, con la orientación de los originales de Drive. Cuando el recorte de origen tiene transparencia, la imagen publicada la conserva.

## Prueba local

1. Ejecutar `tools/start-local.ps1` con el entorno de pruebas ya configurado.
2. Ejecutar `php tools/importar-catalogo-drive.php`. Solo admite `biblioteca_ui_test` en `127.0.0.1:3307`. Repetirlo no duplica códigos ni sobrescribe materiales existentes.
3. Abrir `http://127.0.0.1:8080/index.php?p=login`, ingresar y buscar `INV-2026-` en Catálogo. Abrir una ficha para ver su galería.

## Llevarlo a cPanel

1. Respaldar los archivos actuales y exportar la base existente desde phpMyAdmin.
2. Descargar la rama `codex/catalogo-portadas-inventario` desde GitHub.
3. Subir el **contenido** de `public_html/` a la raíz web del alojamiento. Conservar el `config/config.php`, `.user.ini`, `php.ini` y las credenciales actuales del servidor. No subir `.git`, `tools`, `outputs` ni la caché local.
4. Comprobar que `assets/catalogo/catalogo.json` y todas las subcarpetas `INV-2026-NNN` se extrajeron correctamente.
5. Abrir phpMyAdmin y seleccionar expresamente la base de datos actual del sistema. Antes de importar, revisar si alguno de esos mismos títulos ya está registrado con **otro código**: el importador evita duplicados por código, pero no fusiona títulos ni préstamos existentes. Resolver esas coincidencias antes de importar si corresponde.
6. En **Importar**, seleccionar `base_de_datos/importaciones/catalogo-drive.sql`. Este archivo solo añade los códigos que falten. No ejecutar los scripts de estructura ni de datos de demostración: estos no forman parte de esta actualización.
7. Recargar el catálogo y abrir una ficha. La importación SQL puede repetirse sin duplicar sus códigos ni modificar cantidades existentes. Las fotos se vinculan mediante esos códigos.

El CSV es una alternativa de intercambio de metadatos. Para esta carga completa se recomienda el SQL adjunto: la pantalla CSV del sistema rechaza algunos títulos/autores repetidos que el inventario enumera como registros distintos.

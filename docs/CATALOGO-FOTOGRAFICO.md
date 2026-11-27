# Catálogo fotográfico del inventario 2026

Las imágenes se sirven desde `public_html/assets/catalogo/INV-2026-NNN/` y se vinculan al código del material mediante `catalogo.json`. Cada ficha presenta sus fotografías; el catálogo muestra la primera. No se modifica el esquema de la base ni se consulta Drive durante la navegación.

## Datos y revisión

- La actualización usa las carpetas individuales de libros con fotografías. Excluye **Estante E**, los demás estantes sin clasificar, **No clasificados** y **Duplicados para eliminar**.
- Cada carpeta se coteja con el registro del inventario completado. Los títulos con más de un registro conservan los códigos de sus carpetas. El código `INV-2026-107` conserva su fotografía local, ya que su carpeta en Drive está vacía.
- `base_de_datos/importaciones/revision-imagenes.json` conserva la revisión histórica de la primera carga.
- Las cantidades proceden del inventario. Los registros 388 a 391 muestran sus fichas con cero ejemplares disponibles hasta que se confirme el conteo físico. Los códigos conservan el número de registro y los títulos repetidos se mantienen separados sin sumar sus existencias.
- Nombre y autor proceden del inventario, con correcciones evidentes contrastadas con las cubiertas. Las descripciones presentan el argumento o el tema de cada libro. Año y editorial quedan vacíos cuando no se verificaron.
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

## Actualizar las descripciones de libros ya cargados

Respaldar la base de datos y seleccionar la base existente en phpMyAdmin. En **Importar**, usar `base_de_datos/importaciones/actualizar-descripciones-catalogo.sql`. El archivo actualiza descripciones vacías o iguales a las de la carga anterior y conserva las ediciones manuales. La consulta final muestra cuántas fichas cambió esa ejecución. Los registros nuevos que se carguen con `catalogo-drive.sql` ya incluyen estas descripciones.

## Fuentes bibliográficas

La identificación de la edición y los subtítulos se apoyan en las fotos de la biblioteca. Para varias narraciones y colecciones se contrastó también la información editorial o bibliotecaria. Cuando solo se pudo confirmar el título y el tema, la descripción se limita a esos datos.

- **INV-2026-050 a 066.** El catálogo de la Biblioteca Municipal de Barranco identifica el contenido de los tomos de la *Gran historia universal Larousse*. [Registro bibliográfico](https://biblioteca.munibarranco.gob.pe/cgi-bin/koha/opac-detail.pl?biblionumber=8775)
- **INV-2026-091 a 098.** Se consultaron los subtítulos impresos de *Perú Histórico*. La Biblioteca Formabiap confirma el título y los descriptores del séptimo tomo. [Catálogo Formabiap](https://pmb.formabiap.org/opac_css/index.php?id=7933&lvl=indexint_see&main=0)
- **INV-2026-166 y 330.** La descripción de *Un mundo para Julius* se contrastó con la presentación editorial de la novela. [Anagrama](https://www.anagrama-ed.es/libro/compactos/un-mundo-para-julius/9788433966957/CM_264)
- **INV-2026-175, 249, 254 y 311.** Las descripciones se contrastaron con las fichas de *La anaconda del Samiria*, *Basic Grammar in Use*, *Cuentos de té y otros árboles* y el estudio sobre *Navajas en el paladar*. [Bruño](https://www.editorialbruno.com.pe/bstore/plan-lector/la-anaconda-del-samiria.html) · [Cambridge University Press](https://www.cambridge.org/elt/grammarinuse/basic/students_book.html) · [Mónica Rodríguez](https://monicarodriguez.es/libros/libros-juveniles/cuentos-de-te-y-otros-arboles/) · [Casa de la Literatura Peruana](https://www.casadelaliteratura.gob.pe/wp-content/uploads/2022/10/Periodico-Premio-Casa-de-la-Literatura-2022_Version-Web.pdf)
- **INV-2026-199, 289, 296 y 310.** Las fichas de *Relatos completos*, *Historia del Perú contemporáneo*, *La cocina de la escritura* y *Mitos, leyendas y cuentos peruanos* se contrastaron con el catálogo editorial o institucional. [Losada](https://editoriallosada.com/libro/relatos-completos/) · [Instituto de Estudios Peruanos](https://fondoeditorial.iep.org.pe/producto/historia-del-peru-contemporaneo-4ta-edicion/) · [Anagrama](https://www.anagrama-ed.es/libro/argumentos/la-cocina-de-la-escritura/9788433913920/A_162) · [Casa de la Literatura Peruana](https://www.casadelaliteratura.gob.pe/mitos-leyendas-cuentos-peruanos-jose-maria-arguedas-francisco-izquierdo-rios-libro-la-semana/)
- **INV-2026-261 y 300 a 302.** Se cotejaron las cubiertas y sus ediciones gráficas con la selección del Plan Lector del Ministerio de Educación. [Listado del Minedu](https://www.minedu.gob.pe/DeInteres/xtras/com_015.pdf)
- **INV-2026-331 a 374.** Se revisaron las cubiertas por tomo y las referencias de las colecciones *Érase una vez el hombre* e *Historia de la República del Perú*. [Agencia Peruana del ISBN](https://isbn.bnp.gob.pe/catalogo.php/catalogo.php?id_materia=900&mode=busqueda_menu&pagina=83) · [Catálogo de la Biblioteca General del Ejército](https://catalogo-bg.ejercito.mil.pe/cgi-bin/koha/opac-MARCdetail.pl?biblionumber=7585)

Se observaron diferencias en el inventario original de títulos como *De Vallejo a nuestros días* (258), *El cultivo del discernimiento* (269), *Navajas en el paladar* (311) y en los créditos de la colección republicana (357 a 374). Las nuevas descripciones se basan en los ejemplares identificados. La actualización SQL cambia únicamente el campo `descripcion`.

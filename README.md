# Sistema de Biblioteca Escolar · I.E. San Juan

La versión 2.0 reúne el catálogo, el padrón, la circulación ordinaria y los préstamos anuales de textos escolares. La documentación describe el comportamiento implementado y sirve de punto de partida para el diseño funcional y estructural.

| Documento | Contenido |
| --- | --- |
| [Requisitos y reglas de negocio](docs/v2/REQUISITOS.md) | Alcance, actores, permisos y criterios de aceptación. |
| [Casos de uso](docs/v2/CASOS-DE-USO.md) | Flujos, condiciones previas, errores y resultados esperados. |
| [Base para el diseño y la validación](docs/v2/BASE-DE-DISENO.md) | Módulos, entidades, estados, pantallas y pruebas de aceptación. |
| [Préstamos anuales](docs/PRESTAMOS-ANUALES.md) | Instalación y operación para el personal de biblioteca. |
| [Carga de padrón y catálogo en cPanel](docs/CARGA-PADRON-Y-CATALOGO-CPANEL.md) | Procedimiento de importación administrativa. |
| [Catálogo fotográfico](docs/CATALOGO-FOTOGRAFICO.md) | Portadas, fotografías bibliográficas e inventario documental. |

En una instalación nueva, aplique `base_de_datos/sql/01_estructura.sql` y las migraciones `03`, `04` y `05` en ese orden. El archivo `02_datos_demo.sql` es opcional y se usa únicamente en bases de prueba. Para actualizar una instalación existente, aplique las migraciones a la base actual y despliegue `public_html/` después. Mantenga la configuración de conexión en `public_html/config/config.php`, tomando como referencia `config.example.php`.

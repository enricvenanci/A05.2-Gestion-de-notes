# A05.2 - Gestión de notas

## Gestión de usuarios

La sección `usuarios.php` y sus operaciones están reservadas a cuentas con el
rol `admin` (etiquetado como «Administrador» en la interfaz). El registro público
está deshabilitado; las cuentas se crean desde esta sección.

## Listado de alumnos

El listado admite filtros combinados con paginación. Se puede seleccionar
5, 10, 25 o 50 resultados por página; los filtros activos se conservan al
navegar entre páginas.
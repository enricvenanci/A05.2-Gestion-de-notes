# A05.2 - Gestión de notas

## Gestión de usuarios

La sección `usuarios.php` y sus operaciones están reservadas a cuentas con el
rol `admin` (etiquetado como «Administrador» en la interfaz). El registro público
está deshabilitado; las cuentas se crean desde esta sección.

## Listado de alumnos

El listado admite filtros combinados con paginación. Se puede seleccionar
5, 10, 25 o 50 resultados por página; los filtros activos se conservan al
navegar entre páginas.

## Gestión de alumnos

Las cuentas administradoras pueden crear, modificar y eliminar alumnos desde
la sección propia de gestión de alumnos. Al crear o modificar un alumno se
pueden seleccionar varias asignaturas de la promoción actual.

La eliminación es segura: primero se eliminan las matrículas del alumno y
después su usuario dentro de una transacción. Así no quedan matrículas ni notas
huérfanas.

## Análisis de resultados

La página de análisis muestra la media de notas por asignatura, la asignatura
con la media más alta y el primer alumno que consigue la mejor nota en cada
asignatura.
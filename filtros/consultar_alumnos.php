<?php
/**
 * Genera un enlace de paginación conservando los filtros activos.
 *
 * $filtros Parámetros de búsqueda actuales.
 * devuelve query string con la página solicitada.
 */
function enlacePagina(array $filtros, int $pagina): string
{
    $filtros['pagina'] = $pagina;
    return '?' . http_build_query($filtros);
}

// Valida y normaliza los parámetros antes de incorporarlos a la consulta.
$nombre = trim((string) filter_input(INPUT_GET, 'nombre'));
$nombre = mb_substr($nombre, 0, 100);

$opcionesPorPagina = [5, 10, 25, 50];
$porPagina = filter_input(INPUT_GET, 'por_pagina', FILTER_VALIDATE_INT) ?? 10;
if (!in_array($porPagina, $opcionesPorPagina, true)) {
    $filterError = 'La cantidad de resultados por página no es válida.';
    $porPagina = 10;
}

$paginaSolicitada = filter_input(INPUT_GET, 'pagina', FILTER_VALIDATE_INT) ?? 1;
if ($paginaSolicitada < 1) {
    $filterError = 'El número de página no es válido.';
    $paginaSolicitada = 1;
}

$cicloSeleccionado = filter_input(INPUT_GET, 'ciclo', FILTER_VALIDATE_INT) ?? 0;
if ($cicloSeleccionado === false || $cicloSeleccionado < 0) {
    $filterError = 'El filtro de ciclo no es válido.';
    $cicloSeleccionado = 0;
}

$cursoSeleccionado = filter_input(INPUT_GET, 'curso', FILTER_VALIDATE_INT) ?? 0;
if ($cursoSeleccionado === false || $cursoSeleccionado < 0) {
    $filterError = 'El filtro de curso no es válido.';
    $cursoSeleccionado = 0;
}

$ciclos = $conn->query('SELECT id, nombre FROM ciclos ORDER BY nombre')->fetchAll();
$cursos = $conn->query('SELECT id, nombre FROM niveles ORDER BY id')->fetchAll();
$promociones = $conn->query('SELECT id, nombre, actual FROM promociones ORDER BY id DESC')->fetchAll();

$promocionActual = 0;
foreach ($promociones as $promocion) {
    if ((int) $promocion['actual'] === 1) {
        $promocionActual = (int) $promocion['id'];
        break;
    }
}

$promocionSeleccionada = filter_input(INPUT_GET, 'promocion', FILTER_VALIDATE_INT) ?? $promocionActual;
if ($promocionSeleccionada === false || $promocionSeleccionada < 0) {
    $filterError = 'El filtro de promoción no es válido.';
    $promocionSeleccionada = $promocionActual;
}

// Cada filtro añade una condición preparada para mantener seguros sus valores.
$condiciones = ["u.rol = 'alumno'"];
$parametros = [];

if ($nombre !== '') {
    $condiciones[] = "CONCAT_WS(' ', u.nombre, u.apellidos) LIKE :nombre";
    $parametros['nombre'] = '%' . $nombre . '%';
}
if ($cursoSeleccionado > 0) {
    $condiciones[] = 'a.nivel_id = :curso';
    $parametros['curso'] = $cursoSeleccionado;
}
if ($cicloSeleccionado > 0) {
    $condiciones[] = 'a.ciclo_id = :ciclo';
    $parametros['ciclo'] = $cicloSeleccionado;
}
if ($promocionSeleccionada > 0) {
    $condiciones[] = 'm.promocion_id = :promocion';
    $parametros['promocion'] = $promocionSeleccionada;
}

$fromSql = 'FROM usuaris u
            LEFT JOIN matriculas m ON m.alumno_id = u.id
            LEFT JOIN asignaturas a ON a.id = m.asignatura_id
            LEFT JOIN ciclos c ON c.id = a.ciclo_id
            LEFT JOIN niveles n ON n.id = a.nivel_id
            LEFT JOIN promociones p ON p.id = m.promocion_id
            WHERE ' . implode(' AND ', $condiciones);

$countStmt = $conn->prepare('SELECT COUNT(DISTINCT u.id) ' . $fromSql);
$countStmt->execute($parametros);
$totalAlumnos = (int) $countStmt->fetchColumn();
$totalPaginas = max(1, (int) ceil($totalAlumnos / $porPagina));
$paginaActual = min($paginaSolicitada, $totalPaginas);
$offset = ($paginaActual - 1) * $porPagina;

// Estos valores se usan tanto para mantener la búsqueda al paginar como para
// calcular el segmento de resultados que debe mostrarse.
$parametrosPaginacion = [
    'curso' => $cursoSeleccionado,
    'ciclo' => $cicloSeleccionado,
    'promocion' => $promocionSeleccionada,
    'por_pagina' => $porPagina,
];
if ($nombre !== '') {
    $parametrosPaginacion['nombre'] = $nombre;
}

$sql = 'SELECT u.id, u.nombre, u.apellidos, u.email,
               GROUP_CONCAT(DISTINCT c.nombre ORDER BY c.nombre SEPARATOR ", ") AS ciclo,
               GROUP_CONCAT(DISTINCT n.nombre ORDER BY n.id SEPARATOR ", ") AS curso,
               GROUP_CONCAT(DISTINCT p.nombre ORDER BY p.nombre SEPARATOR ", ") AS promocion
        ' . $fromSql . '
        GROUP BY u.id, u.nombre, u.apellidos, u.email
        ORDER BY u.apellidos, u.nombre';

// El límite y el salto son números calculados a partir de la página.
$alumnosStmt = $conn->prepare($sql . " LIMIT $porPagina OFFSET $offset");
$alumnosStmt->execute($parametros);
$alumnos = $alumnosStmt->fetchAll();

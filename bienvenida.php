<?php
require_once __DIR__ . '/includes/funciones.php';

session_start();

if (!isset($_SESSION['user_id'], $_SESSION['user_role'], $_SESSION['user_name'])) {
    irA('index.php');
}

if ($_SESSION['user_role'] === 'alumno') {
    irA('notas.php');
}

$userName = $_SESSION['user_name'];
$userRole = $_SESSION['user_role'];
$mensaje = $_SESSION['flash_ok'] ?? null;
$error = $_SESSION['flash_error'] ?? null;
unset($_SESSION['flash_ok'], $_SESSION['flash_error']);
$mensajesError = [
    '1' => 'La solicitud no es válida. Inténtalo de nuevo.',
    '2' => 'El alumno seleccionado no es válido.',
];
$codigoError = isset($_GET['error']) && is_string($_GET['error']) ? $_GET['error'] : '';
$mensajeCodigo = $mensajesError[$codigoError] ?? '';

require_once __DIR__ . '/sql/conexion/conexion.php';
require_once __DIR__ . '/filtros/consultar_alumnos.php';

$tituloPagina = 'Listado de alumnos';
require_once __DIR__ . '/includes/cabecera.php';
?>
    <div class="app">
        <?php require_once __DIR__ . '/includes/barra.php'; ?>

        <div class="main">
            <header class="topbar">
                <span></span>
                <span class="user-pill">
                    <?= escapar($userName) ?>
                    <span class="user-role-tag"><?= escapar($userRole) ?></span>
                </span>
            </header>

            <div class="page-header">
                <div class="page-icon" aria-hidden="true">&#9670;</div>
                <div>
                    <h1 class="page-title">Bienvenido, <?= escapar($userName) ?></h1>
                    <p class="page-subtitle">Gestión de notas · <?= $totalAlumnos ?> alumno(s) registrados</p>
                </div>
            </div>

            <?php if ($mensaje) { ?>
                <div class="msg ok" role="status"><?= escapar($mensaje) ?></div>
            <?php } ?>
            <?php if ($error) { ?>
                <div class="msg error" role="alert"><?= escapar($error) ?></div>
            <?php } ?>
            <?php if ($mensajeCodigo !== '') { ?>
                <div class="msg error" role="alert"><?= escapar($mensajeCodigo) ?></div>
            <?php } ?>
            <?php if (!empty($filterError)) { ?>
                <div class="msg error" role="alert"><?= escapar($filterError) ?></div>
            <?php } ?>

            <?php if ($userRole === 'profesor') { ?>
                <p class="page-action">
                    <a class="btn-primary" href="pages/introducir_notas.php">Introducir o modificar notas</a>
                </p>
            <?php } ?>
            <?php if ($userRole === 'admin') { ?>
                <p class="page-action">
                    <a class="btn-primary" href="usuarios.php">Gestión de usuarios</a>
                    <a class="btn-primary" href="pages/alumnos.php">Gestión de alumnos</a>
                </p>
            <?php } ?>
            <p class="page-action">
                <a class="btn-primary" href="pages/analisis.php">Análisis de resultados</a>
            </p>

            <form class="filters" id="filtros-alumnos" method="get">
                <input type="hidden" name="pagina" value="1">
                <div class="filters__field filters__field--grow" id="filtro-nombre">
                    <label class="filters__label" for="nombre">Buscar alumno</label>
                    <input class="input" type="search" id="nombre" name="nombre" maxlength="100" placeholder="Busca por nombre..." value="<?= escapar($nombre) ?>">
                </div>
                <div class="filters__field" id="filtro-curso">
                    <label class="filters__label" for="curso">Curso</label>
                    <select class="select" id="curso" name="curso">
                        <option value="0">Todos los cursos</option>
                        <?php foreach ($cursos as $curso) { ?>
                            <option value="<?= (int) $curso['id'] ?>" <?= $cursoSeleccionado === (int) $curso['id'] ? 'selected' : '' ?>>
                                <?= escapar($curso['nombre']) ?>
                            </option>
                        <?php } ?>
                    </select>
                </div>
                <div class="filters__field" id="filtro-ciclo">
                    <label class="filters__label" for="ciclo">Ciclo</label>
                    <select class="select" id="ciclo" name="ciclo">
                        <option value="0">Todos los ciclos</option>
                        <?php foreach ($ciclos as $ciclo) { ?>
                            <option value="<?= (int) $ciclo['id'] ?>" <?= $cicloSeleccionado === (int) $ciclo['id'] ? 'selected' : '' ?>>
                                <?= escapar($ciclo['nombre']) ?>
                            </option>
                        <?php } ?>
                    </select>
                </div>
                <div class="filters__field" id="filtro-promocion">
                    <label class="filters__label" for="promocion">Promoción</label>
                    <select class="select" id="promocion" name="promocion">
                        <option value="0" <?= $promocionSeleccionada === 0 ? 'selected' : '' ?>>Todas las promociones</option>
                        <?php foreach ($promociones as $promocion) { ?>
                            <option value="<?= (int) $promocion['id'] ?>" <?= $promocionSeleccionada === (int) $promocion['id'] ? 'selected' : '' ?>>
                                <?= escapar($promocion['nombre']) ?><?= (int) $promocion['actual'] === 1 ? ' (actual)' : '' ?>
                            </option>
                        <?php } ?>
                    </select>
                </div>
                <div class="filters__field" id="filtro-por-pagina">
                    <label class="filters__label" for="por_pagina">Resultados por página</label>
                    <select class="select" id="por_pagina" name="por_pagina">
                        <?php foreach ($opcionesPorPagina as $opcionPorPagina) { ?>
                            <option value="<?= $opcionPorPagina ?>" <?= $porPagina === $opcionPorPagina ? 'selected' : '' ?>>
                                <?= $opcionPorPagina ?>
                            </option>
                        <?php } ?>
                    </select>
                </div>
                <button class="btn-primary" id="btn-filtrar" type="submit">Filtrar</button>
            </form>

            <section class="card">
                <div class="card__head">
                    <span>Listado de alumnos</span>
                    <span><?= $totalAlumnos ?> resultado(s)</span>
                </div>

                <?php if (!$alumnos) { ?>
                    <p class="empty"><?= $nombre !== '' || $cursoSeleccionado > 0 || $cicloSeleccionado > 0 || $promocionSeleccionada > 0 ? 'No hay alumnos que coincidan con los filtros.' : 'No hay alumnos registrados.' ?></p>
                <?php } else { ?>
                    <div class="table-wrap">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th class="table-heading">Alumno</th>
                                    <th class="table-heading">Email</th>
                                    <th class="table-heading">Ciclo</th>
                                    <th class="table-heading">Curso</th>
                                    <th class="table-heading">Promoción</th>
                                    <th class="table-heading">Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($alumnos as $alumno) { ?>
                                <tr>
                                    <td class="cell-name" data-label="Alumno"><?= escapar($alumno['apellidos']) ?>, <?= escapar($alumno['nombre']) ?></td>
                                    <td data-label="Email"><?= escapar($alumno['email']) ?></td>
                                    <td data-label="Ciclo"><?= escapar($alumno['ciclo']) ?: '—' ?></td>
                                    <td data-label="Curso"><?= escapar($alumno['curso']) ?: '—' ?></td>
                                    <td data-label="Promoción"><?= escapar($alumno['promocion']) ?: '—' ?></td>
                                    <td data-label="Acciones">
                                        <div class="table-actions">
                                            <a class="btn-outline" href="notas.php?idAlumno=<?= (int) $alumno['id'] ?>">Ver notas</a>
                                        </div>
                                    </td>
                                </tr>
                            <?php } ?>
                            </tbody>
                        </table>
                    </div>
                <?php } ?>

                <?php if ($totalAlumnos > 0) { ?>
                    <p class="pagination-summary">
                        Mostrando <?= $offset + 1 ?>–<?= min($offset + count($alumnos), $totalAlumnos) ?>
                        de <?= $totalAlumnos ?> alumnos
                    </p>
                <?php } ?>

                <?php if ($totalPaginas > 1) { ?>
                    <?php
                    $inicioPagina = max(1, $paginaActual - 2);
                    $finPagina = min($totalPaginas, $inicioPagina + 4);
                    $inicioPagina = max(1, $finPagina - 4);
                    ?>
                    <nav class="pagination" aria-label="Paginación del listado de alumnos">
                        <?php if ($paginaActual > 1) { ?>
                            <a class="pagination-link" href="<?= escapar(enlacePagina($parametrosPaginacion, $paginaActual - 1)) ?>">Anterior</a>
                        <?php } else { ?>
                            <span class="is-disabled" aria-disabled="true">Anterior</span>
                        <?php } ?>

                        <?php for ($numeroPagina = $inicioPagina; $numeroPagina <= $finPagina; $numeroPagina++) { ?>
                            <?php if ($numeroPagina === $paginaActual) { ?>
                                <span class="is-current" aria-current="page"><?= $numeroPagina ?></span>
                            <?php } else { ?>
                                <a class="pagination-link" href="<?= escapar(enlacePagina($parametrosPaginacion, $numeroPagina)) ?>"><?= $numeroPagina ?></a>
                            <?php } ?>
                        <?php } ?>

                        <?php if ($paginaActual < $totalPaginas) { ?>
                            <a class="pagination-link" href="<?= escapar(enlacePagina($parametrosPaginacion, $paginaActual + 1)) ?>">Siguiente</a>
                        <?php } else { ?>
                            <span class="is-disabled" aria-disabled="true">Siguiente</span>
                        <?php } ?>
                    </nav>
                <?php } ?>
            </section>
        </div>
    </div>
</body>
</html>

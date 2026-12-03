<?php
include '../includes/funciones.php';

session_start();
$rutaInicio = '../';

if (!isset($_SESSION['user_id'], $_SESSION['user_role']) || $_SESSION['user_role'] === 'alumno') {
    irA('../index.php');
}

include '../sql/conexion/conexion.php';

try {
    // Calcula la media por asignatura usando únicamente calificaciones registradas.
    $medias = $conn->query(
        'SELECT a.id, a.nombre, c.nombre AS ciclo, n.nombre AS curso,
                AVG(m.nota) AS media
         FROM matriculas m
         INNER JOIN asignaturas a ON a.id = m.asignatura_id
         INNER JOIN ciclos c ON c.id = a.ciclo_id
         INNER JOIN niveles n ON n.id = a.nivel_id
         WHERE m.nota IS NOT NULL
         GROUP BY a.id, a.nombre, c.nombre, n.nombre
         ORDER BY c.nombre, n.id, a.nombre'
    )->fetchAll();

    $mejorStmt = $conn->prepare(
        'SELECT u.nombre, u.apellidos, m.nota
         FROM matriculas m
         INNER JOIN usuaris u ON u.id = m.alumno_id
         WHERE m.asignatura_id = ? AND m.nota IS NOT NULL
         ORDER BY m.nota DESC, u.id ASC
         LIMIT 1'
    );

    $materiaMasAlta = null;
    $mejores = [];
    foreach ($medias as $materia) {
        // Si hay empate en la media, prevalece la primera materia del orden SQL.
        if ($materiaMasAlta === null || (float) $materia['media'] > (float) $materiaMasAlta['media']) {
            $materiaMasAlta = $materia;
        }

        // El orden por nota y por ID elige de forma estable al mejor alumno en caso de empate.
        $mejorStmt->execute([$materia['id']]);
        $mejor = $mejorStmt->fetch();
        if ($mejor) {
            $mejor['asignatura'] = $materia['nombre'];
            $mejores[] = $mejor;
        }
    }
} catch (PDOException $exception) {
    error_log('pages/analisis.php: ' . $exception->getMessage());
    exit('No se pudo realizar el análisis.');
}

/** Presenta una calificación con dos decimales y coma decimal. */
function notaFormateada(float $nota): string
{
    return number_format((float) $nota, 2, ',', '');
}

$tituloPagina = 'Análisis de resultados';
include '../includes/cabecera.php';
?>
    <div class="app">
        <?php include '../includes/barra.php'; ?>

        <div class="main">
            <header class="topbar">
                <a class="topbar-link" href="../bienvenida.php">&larr; Volver al listado</a>
                <span class="user-pill"><?= escapar($_SESSION['user_full_name'] ?? $_SESSION['user_name'] ?? '') ?></span>
            </header>

            <div class="page-header">
                <div class="page-icon" aria-hidden="true">&#9670;</div>
                <div>
                    <h1 class="page-title">Análisis de resultados</h1>
                    <p class="page-subtitle">Resumen estadístico de las calificaciones registradas.</p>
                </div>
            </div>

            <?php if ($materiaMasAlta) { ?>
                <section class="card analysis-card">
                    <div class="card__head"><span>Materia con nota media más alta</span></div>
                    <p class="pagination-summary analysis-summary">
                        <?= escapar($materiaMasAlta['nombre']) ?> —
                        <?= notaFormateada($materiaMasAlta['media']) ?>
                    </p>
                </section>
            <?php } ?>

            <section class="card analysis-card">
                <div class="card__head"><span>Nota media por materia</span></div>
                <?php if (!$medias) { ?>
                    <p class="empty">Todavía no hay notas registradas.</p>
                <?php } else { ?>
                    <div class="table-wrap">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th class="table-heading">Ciclo</th>
                                    <th class="table-heading">Curso</th>
                                    <th class="table-heading">Materia</th>
                                    <th class="table-heading">Media</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($medias as $materia) { ?>
                                    <tr class="table-row">
                                        <td class="table-cell" data-label="Ciclo"><?= escapar($materia['ciclo']) ?></td>
                                        <td class="table-cell" data-label="Curso"><?= escapar($materia['curso']) ?></td>
                                        <td class="table-cell cell-name"><?= escapar($materia['nombre']) ?></td>
                                        <td class="table-cell" data-label="Media"><?= notaFormateada($materia['media']) ?></td>
                                    </tr>
                                <?php } ?>
                            </tbody>
                        </table>
                    </div>
                <?php } ?>
            </section>

            <section class="card">
                <div class="card__head"><span>Mejor alumno por materia</span></div>
                <?php if (!$mejores) { ?>
                    <p class="empty">Todavía no hay alumnos con notas.</p>
                <?php } else { ?>
                    <div class="table-wrap">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th class="table-heading">Materia</th>
                                    <th class="table-heading">Alumno</th>
                                    <th class="table-heading">Nota</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($mejores as $mejor) { ?>
                                    <tr class="table-row">
                                        <td class="table-cell cell-name"><?= escapar($mejor['asignatura']) ?></td>
                                        <td class="table-cell" data-label="Alumno"><?= escapar($mejor['apellidos'] . ', ' . $mejor['nombre']) ?></td>
                                        <td class="table-cell" data-label="Nota"><?= notaFormateada($mejor['nota']) ?></td>
                                    </tr>
                                <?php } ?>
                            </tbody>
                        </table>
                    </div>
                <?php } ?>
            </section>
        </div>
    </div>
</body>
</html>

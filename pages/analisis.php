<?php
session_start();

if (!isset($_SESSION['user_id'], $_SESSION['user_role']) || $_SESSION['user_role'] === 'alumno') {
    header('Location: ../index.php');
    exit;
}

require_once __DIR__ . '/../sql/conexion/conexion.php';

try {
    $mediasStmt = $conn->prepare(
        'SELECT a.id, a.nombre, c.nombre AS ciclo, n.nombre AS curso,
                AVG(m.nota) AS media
         FROM matriculas m
         INNER JOIN asignaturas a ON a.id = m.asignatura_id
         INNER JOIN ciclos c ON c.id = a.ciclo_id
         INNER JOIN niveles n ON n.id = a.nivel_id
         WHERE m.nota IS NOT NULL
         GROUP BY a.id, a.nombre, c.nombre, n.nombre
         ORDER BY c.nombre, n.id, a.nombre'
    );
    $mediasStmt->execute();
    $medias = $mediasStmt->fetchAll(PDO::FETCH_ASSOC);

    $materiaMasAlta = null;
    foreach ($medias as $materia) {
        if (
            $materiaMasAlta === null
            || (float) $materia['media'] > (float) $materiaMasAlta['media']
        ) {
            $materiaMasAlta = $materia;
        }
    }

    $mejores = [];
    foreach ($medias as $materia) {
        $mejorStmt = $conn->prepare(
            'SELECT u.id, u.nombre, u.apellidos, m.nota
             FROM matriculas m
             INNER JOIN usuaris u ON u.id = m.alumno_id
             WHERE m.asignatura_id = :asignatura
               AND m.nota IS NOT NULL
             ORDER BY m.nota DESC, u.id ASC
             LIMIT 1'
        );
        $mejorStmt->execute(['asignatura' => (int) $materia['id']]);
        $mejor = $mejorStmt->fetch(PDO::FETCH_ASSOC);
        if ($mejor) {
            $mejor['asignatura'] = $materia['nombre'];
            $mejores[] = $mejor;
        }
    }
} catch (PDOException $exception) {
    error_log('pages/analisis.php: ' . $exception->getMessage());
    http_response_code(500);
    exit('No se pudo realizar el análisis.');
}

function eAnalisis(?string $valor): string
{
    if ($valor === null) {
        $valor = '';
    }
    return htmlspecialchars($valor, ENT_QUOTES, 'UTF-8');
}

function notaFormateada($nota): string
{
    return number_format((float) $nota, 2, ',', '');
}

$nombreUsuario = '';
if (isset($_SESSION['user_full_name'])) {
    $nombreUsuario = $_SESSION['user_full_name'];
} elseif (isset($_SESSION['user_name'])) {
    $nombreUsuario = $_SESSION['user_name'];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Análisis de resultados</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <div class="app">
        <aside class="sidebar">
            <div class="sidebar__brand">
                <img class="sidebar__logo" src="../img/logo_gestion_nota.png" alt="Logo del Colegio Internacional San Miguel Arcángel">
                <p class="sidebar__name">Colegio Internacional<br>San Miguel Arcángel</p>
            </div>
            <a class="sidebar__logout" href="../logout.php">Cerrar sesión</a>
        </aside>

        <div class="main">
            <header class="topbar">
                <a href="../bienvenida.php">&larr; Volver al listado</a>
                <span class="user-pill"><?= eAnalisis($nombreUsuario) ?></span>
            </header>

            <div class="page-header">
                <div class="page-icon" aria-hidden="true">&#9670;</div>
                <div>
                    <h1 class="page-title">Análisis de resultados</h1>
                    <p class="page-subtitle">Resumen estadístico de las calificaciones registradas.</p>
                </div>
            </div>

            <?php if ($materiaMasAlta): ?>
                <section class="card" style="margin-bottom: 18px;">
                    <div class="card__head"><span>Materia con nota media más alta</span></div>
                    <p class="pagination-summary" style="text-align: left; font-size: 14px;">
                        <?= eAnalisis($materiaMasAlta['nombre']) ?> —
                        <?= notaFormateada($materiaMasAlta['media']) ?>
                    </p>
                </section>
            <?php endif; ?>

            <section class="card" style="margin-bottom: 18px;">
                <div class="card__head"><span>Nota media por materia</span></div>
                <?php if (!$medias): ?>
                    <p class="empty">Todavía no hay notas registradas.</p>
                <?php else: ?>
                    <div class="table-wrap">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Ciclo</th>
                                    <th>Curso</th>
                                    <th>Materia</th>
                                    <th>Media</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($medias as $materia): ?>
                                    <tr>
                                        <td><?= eAnalisis($materia['ciclo']) ?></td>
                                        <td><?= eAnalisis($materia['curso']) ?></td>
                                        <td class="cell-name"><?= eAnalisis($materia['nombre']) ?></td>
                                        <td><?= notaFormateada($materia['media']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </section>

            <section class="card">
                <div class="card__head"><span>Mejor alumno por materia</span></div>
                <?php if (!$mejores): ?>
                    <p class="empty">Todavía no hay alumnos con notas.</p>
                <?php else: ?>
                    <div class="table-wrap">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Materia</th>
                                    <th>Alumno</th>
                                    <th>Nota</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($mejores as $mejor): ?>
                                    <tr>
                                        <td class="cell-name"><?= eAnalisis($mejor['asignatura']) ?></td>
                                        <td><?= eAnalisis($mejor['apellidos'] . ', ' . $mejor['nombre']) ?></td>
                                        <td><?= notaFormateada($mejor['nota']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </section>
        </div>
    </div>
</body>
</html>

<?php
include 'includes/funciones.php';

session_start();

if (!isset($_SESSION['user_id'], $_SESSION['user_role'])) {
    irA('index.php');
}

$rol = $_SESSION['user_role'];
$idAlumno = (int) $_SESSION['user_id'];
if ($rol !== 'alumno') {
    // El personal debe indicar qué alumno consulta; los alumnos solo ven su propia ficha.
    if (!in_array($rol, ['admin', 'profesor', 'educador', 'secretaria'], true) || !is_string($_GET['idAlumno'] ?? null)) {
        irA('bienvenida.php');
    }

    $idAlumno = (int) filter_input(INPUT_GET, 'idAlumno', FILTER_VALIDATE_INT);
    if ($idAlumno < 1) {
        irA('bienvenida.php?error=2');
    }
}

include 'sql/conexion/conexion.php';

try {
    $consulta = $conn->prepare("SELECT nombre, apellidos FROM usuaris WHERE id = ? AND rol = 'alumno'");
    $consulta->execute([$idAlumno]);
    $alumno = $consulta->fetch();

    if (!$alumno) {
        irA($rol === 'alumno' ? 'logout.php' : 'bienvenida.php?error=2');
    }

    $matriculasStmt = $conn->prepare(
        'SELECT a.nombre AS asignatura, c.nombre AS ciclo, n.nombre AS curso,
                p.nombre AS promocion, m.nota
         FROM matriculas m
         INNER JOIN asignaturas a ON a.id = m.asignatura_id
         INNER JOIN ciclos c ON c.id = a.ciclo_id
         INNER JOIN niveles n ON n.id = a.nivel_id
         INNER JOIN promociones p ON p.id = m.promocion_id
         WHERE m.alumno_id = ?
         ORDER BY p.id DESC, c.nombre, n.id, a.nombre'
    );
    $matriculasStmt->execute([$idAlumno]);
    $matriculas = $matriculasStmt->fetchAll();
} catch (PDOException $exception) {
    error_log('notas.php: ' . $exception->getMessage());
    exit('No se pudieron consultar las notas.');
}

$suma = 0.0;
$evaluadas = 0;
// Las matrículas sin nota no participan en el cálculo de la media.
foreach ($matriculas as $matricula) {
    if ($matricula['nota'] !== null) {
        $suma += (float) $matricula['nota'];
        $evaluadas++;
    }
}
$media = $evaluadas > 0 ? number_format($suma / $evaluadas, 2, ',', '') : '—';
$nombreCompleto = $alumno['nombre'] . ' ' . $alumno['apellidos'];

$tituloPagina = 'Notas del alumno';
include 'includes/cabecera.php';
?>
    <div class="app">
        <?php include 'includes/barra.php'; ?>

        <div class="main">
            <header class="topbar">
                <span></span>
                <span class="user-pill"><?= escapar($_SESSION['user_full_name'] ?? $_SESSION['user_name'] ?? '') ?></span>
            </header>

            <div class="page-header">
                <div class="page-icon" aria-hidden="true">&#9670;</div>
                <div>
                    <h1 class="page-title">Notas del alumno</h1>
                    <p class="page-subtitle">Consulta las calificaciones de cada asignatura y promoción.</p>
                </div>
            </div>

            <section class="card">
                <div class="card__head">
                    <span><?= escapar($nombreCompleto) ?></span>
                    <?php if ($rol !== 'alumno') { ?>
                        <a class="card__link" href="bienvenida.php">&larr; Volver al listado</a>
                    <?php } ?>
                </div>
                <?php if (!$matriculas) { ?>
                    <p class="empty">Este alumno todavía no tiene matrículas.</p>
                <?php } else { ?>
                    <div class="table-wrap">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th class="table-heading">Promoción</th>
                                    <th class="table-heading">Ciclo</th>
                                    <th class="table-heading">Curso</th>
                                    <th class="table-heading">Asignatura</th>
                                    <th class="table-heading">Nota</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($matriculas as $matricula) { ?>
                                    <tr class="table-row">
                                        <td class="table-cell" data-label="Promoción"><?= escapar($matricula['promocion']) ?></td>
                                        <td class="table-cell" data-label="Ciclo"><?= escapar($matricula['ciclo']) ?></td>
                                        <td class="table-cell" data-label="Curso"><?= escapar($matricula['curso']) ?></td>
                                        <td class="table-cell cell-name"><?= escapar($matricula['asignatura']) ?></td>
                                        <td class="table-cell" data-label="Nota"><?= $matricula['nota'] !== null ? number_format((float) $matricula['nota'], 2, ',', '') : '—' ?></td>
                                    </tr>
                                <?php } ?>
                                <tr class="table-row table-row--total">
                                    <td class="table-cell cell-name" colspan="4">Media (<?= $evaluadas ?> calificaciones)</td>
                                    <td class="table-cell cell-name" data-label="Nota media"><?= $media ?></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                <?php } ?>
            </section>
        </div>
    </div>
</body>
</html>

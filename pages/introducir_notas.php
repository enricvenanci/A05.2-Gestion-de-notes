<?php
include '../includes/funciones.php';

session_start();
$rutaInicio = '../';

if (!isset($_SESSION['user_id'], $_SESSION['user_role']) || $_SESSION['user_role'] !== 'profesor') {
    irA('../index.php?error=1');
}

// El formulario de calificaciones usa un token ligado a la sesión del profesor.
if (!isset($_SESSION['comprobacion_formulario']) || !is_string($_SESSION['comprobacion_formulario'])) {
    $_SESSION['comprobacion_formulario'] = bin2hex(random_bytes(32));
}

$mensajesError = [
    '1' => 'La solicitud no es válida.',
    '2' => 'No tienes asignada esa asignatura.',
    '3' => 'No hay una promoción actual configurada.',
    '4' => 'No se pudieron guardar las notas. Inténtalo de nuevo.',
];
$codigoError = isset($_GET['error']) && is_string($_GET['error']) ? $_GET['error'] : '';
$mensajeError = $mensajesError[$codigoError] ?? '';
$guardado = isset($_GET['ok']) && $_GET['ok'] === '1';

include '../sql/conexion/conexion.php';

try {
    // La lista de asignaturas se limita a las que tiene asignadas este profesor.
    $consulta = $conn->prepare(
        "SELECT a.id, a.nombre, c.nombre AS ciclo, n.nombre AS curso
         FROM asignatura_profesor ap
         INNER JOIN asignaturas a ON a.id = ap.asignatura_id
         INNER JOIN ciclos c ON c.id = a.ciclo_id
         INNER JOIN niveles n ON n.id = a.nivel_id
         INNER JOIN usuaris u ON u.id = ap.profesor_id
         WHERE ap.profesor_id = ? AND u.rol = 'profesor'
         ORDER BY c.nombre, n.id, a.nombre"
    );
    $consulta->execute([$_SESSION['user_id']]);
    $asignaturas = $consulta->fetchAll();

    $asignaturaSeleccionada = (int) filter_input(INPUT_GET, 'asignatura', FILTER_VALIDATE_INT);
    if ($asignaturaSeleccionada < 1) {
        $asignaturaSeleccionada = (int) ($asignaturas[0]['id'] ?? 0);
    }

    $asignaturaActual = null;
    foreach ($asignaturas as $asignatura) {
        if ((int) $asignatura['id'] === $asignaturaSeleccionada) {
            $asignaturaActual = $asignatura;
            break;
        }
    }
    if ($asignaturaSeleccionada > 0 && $asignaturaActual === null && $mensajeError === '') {
        $mensajeError = $mensajesError['2'];
    }

    $promocionActual = null;
    $alumnos = [];
    if ($asignaturaActual !== null) {
        // Solo se editan las matrículas de la promoción actualmente activa.
        $promocionActual = $conn->query('SELECT id, nombre FROM promociones WHERE actual = 1 LIMIT 1')->fetch();

        if ($promocionActual) {
            $consulta = $conn->prepare(
                "SELECT m.alumno_id, u.nombre, u.apellidos, u.email, m.nota
                 FROM matriculas m
                 INNER JOIN usuaris u ON u.id = m.alumno_id
                 WHERE m.asignatura_id = ? AND m.promocion_id = ? AND u.rol = 'alumno'
                 ORDER BY u.apellidos, u.nombre"
            );
            $consulta->execute([$asignaturaSeleccionada, $promocionActual['id']]);
            $alumnos = $consulta->fetchAll();
        } else {
            $mensajeError = $mensajesError['3'];
        }
    }
} catch (PDOException $exception) {
    error_log('introducir_notas.php: ' . $exception->getMessage());
    exit('No se pudieron consultar las asignaturas y matrículas.');
}

$tituloPagina = 'Introducir notas';
include '../includes/cabecera.php';
?>
    <div class="app">
        <?php include '../includes/barra.php'; ?>

        <div class="main">
            <header class="topbar">
                <a class="topbar-link" href="../bienvenida.php">&larr; Volver</a>
                <span class="user-pill"><?= escapar($_SESSION['user_full_name'] ?? $_SESSION['user_name'] ?? '') ?></span>
            </header>

            <div class="page-header">
                <div class="page-icon" aria-hidden="true">&#9670;</div>
                <div>
                    <h1 class="page-title">Introducir notas</h1>
                    <p class="page-subtitle">Selecciona una asignatura para consultar sus matrículas.</p>
                </div>
            </div>

            <?php if ($guardado) { ?>
                <div class="msg ok" role="status">Las notas se han guardado correctamente.</div>
            <?php } ?>
            <?php if ($mensajeError !== '') { ?>
                <div class="msg error" role="alert"><?= escapar($mensajeError) ?></div>
            <?php } ?>
            <?php if (!$asignaturas) { ?>
                <section class="card">
                    <p class="empty">No tienes asignaturas asignadas.</p>
                </section>
            <?php } else { ?>
                <form class="grade-controls" method="get">
                    <div class="filters__field">
                        <label class="filters__label" for="asignatura">Asignatura</label>
                        <select class="select" id="asignatura" name="asignatura">
                            <?php foreach ($asignaturas as $asignatura) { ?>
                                <option value="<?= (int) $asignatura['id'] ?>" <?= (int) $asignatura['id'] === $asignaturaSeleccionada ? 'selected' : '' ?>>
                                    <?= escapar($asignatura['ciclo'] . ' · ' . $asignatura['curso'] . ' · ' . $asignatura['nombre']) ?>
                                </option>
                            <?php } ?>
                        </select>
                    </div>
                    <button class="btn-primary" type="submit">Ver alumnos</button>
                </form>

                <?php if ($asignaturaActual !== null && $promocionActual) { ?>
                    <section class="card">
                        <div class="card__head">
                            <span><?= escapar($asignaturaActual['nombre']) ?> · <?= escapar($promocionActual['nombre']) ?></span>
                        </div>
                        <?php if (!$alumnos) { ?>
                            <p class="empty">No hay alumnos matriculados en esta asignatura y promoción.</p>
                        <?php } else { ?>
                            <form method="post" action="../acciones/guardar_notas.php">
                                <input type="hidden" name="comprobacion_formulario" value="<?= escapar($_SESSION['comprobacion_formulario']) ?>">
                                <input type="hidden" name="asignatura_id" value="<?= (int) $asignaturaSeleccionada ?>">
                                <div class="table-wrap">
                                    <table class="table">
                                        <thead>
                                            <tr>
                                                <th class="table-heading">Alumno</th>
                                                <th class="table-heading">Email</th>
                                                <th class="table-heading">Nota (0-10)</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($alumnos as $alumno) { ?>
                                                <tr class="table-row">
                                                    <td class="table-cell cell-name"><?= escapar($alumno['apellidos'] . ', ' . $alumno['nombre']) ?></td>
                                                    <td class="table-cell" data-label="Email"><?= escapar($alumno['email']) ?></td>
                                                    <td class="table-cell" data-label="Nota (0-10)">
                                                        <input class="input grade-input" type="number"
                                                               name="notas[<?= (int) $alumno['alumno_id'] ?>]"
                                                               min="0" max="10" step="0.01"
                                                               value="<?= $alumno['nota'] !== null ? escapar((string) $alumno['nota']) : '' ?>"
                                                               aria-label="Nota de <?= escapar($alumno['nombre'] . ' ' . $alumno['apellidos']) ?>">
                                                    </td>
                                                </tr>
                                            <?php } ?>
                                        </tbody>
                                    </table>
                                </div>
                                <div class="grade-submit">
                                    <button class="btn-primary" type="submit">Guardar notas</button>
                                </div>
                            </form>
                        <?php } ?>
                    </section>
                <?php } ?>
            <?php } ?>
        </div>
    </div>
</body>
</html>
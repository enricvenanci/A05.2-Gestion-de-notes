<?php
include '../includes/funciones.php';

session_start();
$rutaInicio = '../';

// La gestión de cuentas de alumno está reservada a administradores.
if (!isset($_SESSION['user_id'], $_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    exit('Acceso denegado.');
}

// Se reutiliza el token de sesión para proteger los formularios de alta y borrado.
if (!isset($_SESSION['comprobacion_formulario']) || !is_string($_SESSION['comprobacion_formulario'])) {
    $_SESSION['comprobacion_formulario'] = bin2hex(random_bytes(32));
}

include '../sql/conexion/conexion.php';

$estados = [
    'creado' => 'Alumno creado y matriculado correctamente.',
    'actualizado' => 'Alumno actualizado correctamente.',
    'eliminado' => 'Alumno y sus matrículas eliminados correctamente.',
    'datos_invalidos' => 'Revisa los datos del alumno.',
    'email_duplicado' => 'Ya existe un usuario con ese correo electrónico.',
    'no_encontrado' => 'El alumno seleccionado no existe.',
    'error' => 'No se pudo completar la operación.',
];
$estado = isset($_GET['estado']) && is_string($_GET['estado']) ? $_GET['estado'] : '';
$mensaje = $estados[$estado] ?? '';

try {
    // Agrupa las asignaturas de cada alumno para mostrar una fila por cuenta.
    $alumnos = $conn->query(
        "SELECT u.id, u.nombre, u.apellidos, u.email,
                GROUP_CONCAT(DISTINCT a.nombre ORDER BY a.nombre SEPARATOR ', ') AS asignaturas
         FROM usuaris u
         LEFT JOIN matriculas m ON m.alumno_id = u.id
         LEFT JOIN asignaturas a ON a.id = m.asignatura_id
         WHERE u.rol = 'alumno'
         GROUP BY u.id, u.nombre, u.apellidos, u.email
         ORDER BY u.apellidos, u.nombre"
    )->fetchAll();
} catch (PDOException $exception) {
    error_log('pages/alumnos.php: ' . $exception->getMessage());
    exit('No se pudo consultar la lista de alumnos.');
}

$tituloPagina = 'Gestión de alumnos';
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
                    <h1 class="page-title">Gestión de alumnos</h1>
                    <p class="page-subtitle">Crea, modifica, matricula y elimina alumnos.</p>
                </div>
            </div>

            <?php if ($mensaje !== '') { ?>
                <div class="msg <?= in_array($estado, ['creado', 'actualizado', 'eliminado'], true) ? 'ok' : 'error' ?>" role="status">
                    <?= escapar($mensaje) ?>
                </div>
            <?php } ?>

            <p class="page-action">
                <a class="btn-primary" href="alumno_form.php">Crear alumno</a>
            </p>

            <section class="card">
                <div class="card__head">
                    <span>Alumnos registrados</span>
                    <span><?= count($alumnos) ?> alumno(s)</span>
                </div>
                <?php if (!$alumnos) { ?>
                    <p class="empty">No hay alumnos registrados.</p>
                <?php } else { ?>
                    <div class="table-wrap">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th class="table-heading">Alumno</th>
                                    <th class="table-heading">Email</th>
                                    <th class="table-heading">Asignaturas</th>
                                    <th class="table-heading">Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($alumnos as $alumno) { ?>
                                    <tr class="table-row">
                                        <td class="table-cell cell-name"><?= escapar($alumno['apellidos'] . ', ' . $alumno['nombre']) ?></td>
                                        <td class="table-cell" data-label="Email"><?= escapar($alumno['email']) ?></td>
                                        <td class="table-cell" data-label="Asignaturas"><?= escapar($alumno['asignaturas'] ?: 'Sin matrículas') ?></td>
                                        <td class="table-cell cell-actions">
                                            <div class="table-actions">
                                                <a class="btn-outline" href="alumno_form.php?id=<?= (int) $alumno['id'] ?>">Modificar</a>
                                                <form class="table-action-form" method="post" action="../proc/proc_alumnos.php">
                                                    <input type="hidden" name="comprobacion_formulario" value="<?= escapar($_SESSION['comprobacion_formulario']) ?>">
                                                    <input type="hidden" name="accion" value="eliminar">
                                                    <input type="hidden" name="id" value="<?= (int) $alumno['id'] ?>">
                                                    <button class="btn-danger" type="submit" onclick="return confirm('¿Eliminar este alumno y todas sus notas y matrículas?')">Eliminar</button>
                                                </form>
                                            </div>
                                        </td>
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

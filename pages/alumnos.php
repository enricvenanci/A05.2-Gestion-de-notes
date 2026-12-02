<?php
session_start();

if (!isset($_SESSION['user_id'], $_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    http_response_code(403);
    exit('Acceso denegado.');
}

require_once __DIR__ . '/../sql/conexion/conexion.php';

if (!isset($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$estados = [
    'creado' => 'Alumno creado y matriculado correctamente.',
    'actualizado' => 'Alumno actualizado correctamente.',
    'eliminado' => 'Alumno y sus matrículas eliminados correctamente.',
    'datos_invalidos' => 'Revisa los datos del alumno.',
    'email_duplicado' => 'Ya existe un usuario con ese correo electrónico.',
    'no_encontrado' => 'El alumno seleccionado no existe.',
    'error' => 'No se pudo completar la operación.',
];
$estado = '';
if (isset($_GET['estado']) && is_string($_GET['estado'])) {
    $estado = $_GET['estado'];
}
$mensaje = '';
if (isset($estados[$estado])) {
    $mensaje = $estados[$estado];
}

try {
    $stmt = $conn->prepare(
        "SELECT u.id, u.nombre, u.apellidos, u.email,
                GROUP_CONCAT(DISTINCT a.nombre ORDER BY a.nombre SEPARATOR ', ') AS asignaturas
         FROM usuaris u
         LEFT JOIN matriculas m ON m.alumno_id = u.id
         LEFT JOIN asignaturas a ON a.id = m.asignatura_id
         WHERE u.rol = 'alumno'
         GROUP BY u.id, u.nombre, u.apellidos, u.email
         ORDER BY u.apellidos, u.nombre"
    );
    $stmt->execute();
    $alumnos = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $exception) {
    error_log('pages/alumnos.php: ' . $exception->getMessage());
    http_response_code(500);
    exit('No se pudo consultar la lista de alumnos.');
}

function eAlumno(?string $valor): string
{
    if ($valor === null) {
        $valor = '';
    }
    return htmlspecialchars($valor, ENT_QUOTES, 'UTF-8');
}

$nombreUsuario = '';
if (isset($_SESSION['user_full_name'])) {
    $nombreUsuario = $_SESSION['user_full_name'];
} elseif (isset($_SESSION['user_name'])) {
    $nombreUsuario = $_SESSION['user_name'];
}

$tipoMensaje = 'error';
if (in_array($estado, ['creado', 'actualizado', 'eliminado'], true)) {
    $tipoMensaje = 'ok';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de alumnos</title>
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
                <span class="user-pill"><?= eAlumno($nombreUsuario) ?></span>
            </header>

            <div class="page-header">
                <div class="page-icon" aria-hidden="true">&#9670;</div>
                <div>
                    <h1 class="page-title">Gestión de alumnos</h1>
                    <p class="page-subtitle">Crea, modifica, matricula y elimina alumnos.</p>
                </div>
            </div>

            <?php if ($mensaje !== ''): ?>
                <div class="msg <?= eAlumno($tipoMensaje) ?>" role="status">
                    <?= eAlumno($mensaje) ?>
                </div>
            <?php endif; ?>

            <p class="page-action">
                <a class="btn-primary" href="alumno_form.php">Crear alumno</a>
            </p>

            <section class="card">
                <div class="card__head">
                    <span>Alumnos registrados</span>
                    <span><?= count($alumnos) ?> alumno(s)</span>
                </div>
                <?php if (!$alumnos): ?>
                    <p class="empty">No hay alumnos registrados.</p>
                <?php else: ?>
                    <div class="table-wrap">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Alumno</th>
                                    <th>Email</th>
                                    <th>Asignaturas</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($alumnos as $alumno): ?>
                                    <tr>
                                        <td class="cell-name"><?= eAlumno($alumno['apellidos'] . ', ' . $alumno['nombre']) ?></td>
                                        <td><?= eAlumno($alumno['email']) ?></td>
                                        <td>
                                            <?php if ($alumno['asignaturas']): ?>
                                                <?= eAlumno($alumno['asignaturas']) ?>
                                            <?php else: ?>
                                                Sin matrículas
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="table-actions">
                                                <a class="btn-outline" href="alumno_form.php?id=<?= (int) $alumno['id'] ?>">Modificar</a>
                                                <form method="post" action="../proc/proc_alumnos.php">
                                                    <input type="hidden" name="csrf_token" value="<?= eAlumno($_SESSION['csrf_token']) ?>">
                                                    <input type="hidden" name="accion" value="eliminar">
                                                    <input type="hidden" name="id" value="<?= (int) $alumno['id'] ?>">
                                                    <button class="btn-danger" type="submit" onclick="return confirm('¿Eliminar este alumno y todas sus notas y matrículas?')">Eliminar</button>
                                                </form>
                                            </div>
                                        </td>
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

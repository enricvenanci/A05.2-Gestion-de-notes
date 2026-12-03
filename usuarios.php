<?php
include 'includes/funciones.php';

session_start();

if (empty($_SESSION['user_id']) || !isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    exit('Solo los administradores pueden gestionar usuarios.');
}

if (!isset($_SESSION['comprobacion_formulario']) || !is_string($_SESSION['comprobacion_formulario'])) {
    $_SESSION['comprobacion_formulario'] = bin2hex(random_bytes(32));
}

include 'sql/conexion/conexion.php';

$roles = [
    'alumno' => 'Alumno',
    'profesor' => 'Profesor',
    'educador' => 'Educador',
    'secretaria' => 'Secretaría',
    'admin' => 'Administrador',
];
// El aviso se consume aquí para que solo aparezca tras la redirección de una operación.
$aviso = null;
if (isset($_SESSION['aviso_usuarios'])) {
    $aviso = $_SESSION['aviso_usuarios'];
}
unset($_SESSION['aviso_usuarios']);

try {
    // Las asignaturas se agregan solo desde las matrículas de la promoción actual.
    $usuarios = $conn->query(
        "SELECT u.id, u.nombre, u.apellidos, u.email, u.rol,
                GROUP_CONCAT(DISTINCT a.nombre ORDER BY a.nombre SEPARATOR ', ') AS asignaturas
         FROM usuaris u
         LEFT JOIN matriculas m
            ON m.alumno_id = u.id
            AND m.promocion_id = (SELECT id FROM promociones WHERE actual = 1 LIMIT 1)
         LEFT JOIN asignaturas a ON a.id = m.asignatura_id
         GROUP BY u.id, u.nombre, u.apellidos, u.email, u.rol
         ORDER BY u.apellidos, u.nombre, u.id"
    )->fetchAll();
} catch (PDOException $error) {
    error_log($error->getMessage());
    exit('No se pudo consultar la lista de usuarios.');
}

$nombreAdministrador = '';
if (isset($_SESSION['user_name'])) {
    $nombreAdministrador = $_SESSION['user_name'];
}

$claseAviso = 'error';
$rolAviso = 'alert';
if (isset($aviso['correcto']) && $aviso['correcto']) {
    $claseAviso = 'ok';
    $rolAviso = 'status';
}

$tituloPagina = 'Gestión de usuarios';
include 'includes/cabecera.php';
?>
    <div class="app">
        <?php include 'includes/barra.php'; ?>

        <main class="main">
            <header class="topbar">
                <a class="topbar-link" href="bienvenida.php">Volver al listado de alumnos</a>
                <span class="user-pill">
                    <?= escapar($nombreAdministrador) ?>
                    <span class="user-role-tag">Administrador</span>
                </span>
            </header>

            <div class="page-header">
                <div class="page-icon" aria-hidden="true">&#9670;</div>
                <div>
                    <h1 class="page-title"><?= escapar($tituloPagina) ?></h1>
                    <p class="page-subtitle">Consulta y gestiona las cuentas del proyecto.</p>
                </div>
            </div>

            <?php if ($aviso) { ?>
                <p class="msg <?= escapar($claseAviso) ?>" role="<?= escapar($rolAviso) ?>">
                    <?= escapar($aviso['mensaje']) ?>
                </p>
            <?php } ?>

            <p class="page-action">
                <a class="btn-primary" href="crear_usuario.php">Crear usuario</a>
            </p>

            <section class="card">
                <div class="card__head">
                    <span>Usuarios registrados</span>
                    <span><?= count($usuarios) ?> usuario(s)</span>
                </div>
                <?php if (!$usuarios) { ?>
                    <p class="empty">No hay usuarios registrados.</p>
                <?php } else { ?>
                    <div class="table-wrap">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th class="table-heading">Usuario</th>
                                    <th class="table-heading">Email</th>
                                    <th class="table-heading">Rol</th>
                                    <th class="table-heading">Asignaturas</th>
                                    <th class="table-heading">Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($usuarios as $usuario) { ?>
                                    <?php
                                    $asignaturas = '—';
                                    if ($usuario['rol'] === 'alumno') {
                                        if (isset($usuario['asignaturas']) && $usuario['asignaturas'] !== '') {
                                            $asignaturas = $usuario['asignaturas'];
                                        } else {
                                            $asignaturas = 'Sin matrículas';
                                        }
                                    }
                                    $etiquetaRol = $usuario['rol'];
                                    if (isset($roles[$usuario['rol']])) {
                                        $etiquetaRol = $roles[$usuario['rol']];
                                    }
                                    ?>
                                    <tr class="table-row">
                                        <td class="table-cell cell-name"><?= escapar($usuario['apellidos'] . ', ' . $usuario['nombre']) ?></td>
                                        <td class="table-cell" data-label="Email"><?= escapar($usuario['email']) ?></td>
                                        <td class="table-cell" data-label="Rol"><?= escapar($etiquetaRol) ?></td>
                                        <td class="table-cell" data-label="Asignaturas"><?= escapar($asignaturas) ?></td>
                                        <td class="table-cell cell-actions">
                                            <div class="table-actions">
                                                <?php if ($usuario['rol'] === 'alumno') { ?>
                                                    <a class="btn-outline" href="pages/alumno_form.php?id=<?= (int) $usuario['id'] ?>">Modificar</a>
                                                <?php } else { ?>
                                                    <a class="btn-outline" href="editar_usuario.php?id=<?= (int) $usuario['id'] ?>">Modificar</a>
                                                <?php } ?>

                                                <?php // Se ocultan las acciones destructivas sobre la cuenta de la sesión actual. ?>
                                                <?php if ((int) $usuario['id'] !== (int) $_SESSION['user_id']) { ?>
                                                    <?php if ($usuario['rol'] === 'alumno') { ?>
                                                        <form class="table-action-form" method="post" action="proc/proc_alumnos.php">
                                                            <input type="hidden" name="comprobacion_formulario" value="<?= escapar($_SESSION['comprobacion_formulario']) ?>">
                                                            <input type="hidden" name="accion" value="eliminar">
                                                            <input type="hidden" name="id" value="<?= (int) $usuario['id'] ?>">
                                                            <button class="btn-danger" type="submit" onclick="return confirm('¿Eliminar este alumno y sus matrículas?')">Eliminar</button>
                                                        </form>
                                                    <?php } else { ?>
                                                        <form class="table-action-form" method="post" action="proc/proc_usuarios.php">
                                                            <input type="hidden" name="comprobacion_formulario" value="<?= escapar($_SESSION['comprobacion_formulario']) ?>">
                                                            <input type="hidden" name="accion" value="eliminar">
                                                            <input type="hidden" name="id" value="<?= (int) $usuario['id'] ?>">
                                                            <button class="btn-danger" type="submit" onclick="return confirm('¿Seguro que quieres eliminar esta cuenta?')">Eliminar</button>
                                                        </form>
                                                    <?php } ?>
                                                <?php } ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php } ?>
                            </tbody>
                        </table>
                    </div>
                <?php } ?>
            </section>
        </main>
    </div>
</body>
</html>

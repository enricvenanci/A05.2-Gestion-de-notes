<?php
include 'includes/funciones.php';

session_start();

if (empty($_SESSION['user_id']) || !isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    exit('Solo los administradores pueden gestionar usuarios.');
}

if (!isset($_SESSION['comprobacion_formulario']) || !is_string($_SESSION['comprobacion_formulario'])) {
    $_SESSION['comprobacion_formulario'] = bin2hex(random_bytes(32));
}

// Valida el ID antes de consultar la cuenta solicitada.
$usuarioId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if ($usuarioId === false || $usuarioId === null || $usuarioId < 1) {
    $_SESSION['aviso_usuarios'] = ['mensaje' => 'El usuario seleccionado no existe.', 'correcto' => false];
    irA('usuarios.php');
}

include 'sql/conexion/conexion.php';

try {
    $consulta = $conn->prepare('SELECT id, nombre, apellidos, email, rol FROM usuaris WHERE id = ?');
    $consulta->execute([$usuarioId]);
    $usuario = $consulta->fetch();
} catch (PDOException $error) {
    error_log($error->getMessage());
    exit('No se pudo consultar el usuario.');
}

if (!$usuario) {
    $_SESSION['aviso_usuarios'] = ['mensaje' => 'El usuario seleccionado no existe.', 'correcto' => false];
    irA('usuarios.php');
}

$roles = [
    'alumno' => 'Alumno',
    'profesor' => 'Profesor',
    'educador' => 'Educador',
    'secretaria' => 'Secretaría',
    'admin' => 'Administrador',
];
// Recupera y consume el aviso enviado por el controlador tras una operación.
$aviso = null;
if (isset($_SESSION['aviso_usuarios'])) {
    $aviso = $_SESSION['aviso_usuarios'];
}
unset($_SESSION['aviso_usuarios']);

$claseAviso = 'error';
$rolAviso = 'alert';
if (isset($aviso['correcto']) && $aviso['correcto']) {
    $claseAviso = 'ok';
    $rolAviso = 'status';
}

$nombreAdministrador = '';
if (isset($_SESSION['user_name'])) {
    $nombreAdministrador = $_SESSION['user_name'];
}

$tituloPagina = 'Modificar usuario';
include 'includes/cabecera.php';
?>
    <div class="app">
        <?php include 'includes/barra.php'; ?>

        <main class="main">
            <header class="topbar">
                <a class="topbar-link" href="usuarios.php">&larr; Volver a usuarios</a>
                <span class="user-pill">
                    <?= escapar($nombreAdministrador) ?>
                    <span class="user-role-tag">Administrador</span>
                </span>
            </header>

            <div class="page-header">
                <div class="page-icon" aria-hidden="true">&#9670;</div>
                <div>
                    <h1 class="page-title"><?= escapar($tituloPagina) ?></h1>
                    <p class="page-subtitle">Modifica los datos de la cuenta.</p>
                </div>
            </div>

            <?php if ($aviso) { ?>
                <p class="msg <?= escapar($claseAviso) ?>" role="<?= escapar($rolAviso) ?>">
                    <?= escapar($aviso['mensaje']) ?>
                </p>
            <?php } ?>

            <section class="card">
                <form method="post" action="proc/proc_usuarios.php">
                    <input type="hidden" name="comprobacion_formulario" value="<?= escapar($_SESSION['comprobacion_formulario']) ?>">
                    <input type="hidden" name="accion" value="actualizar">
                    <input type="hidden" name="id" value="<?= (int) $usuario['id'] ?>">

                    <div class="user-form-grid">
                        <div class="field">
                            <label class="field-label" for="usuario-nombre">Nombre</label>
                            <input class="input" type="text" id="usuario-nombre" name="nombre" maxlength="50" value="<?= escapar($usuario['nombre']) ?>">
                        </div>
                        <div class="field">
                            <label class="field-label" for="usuario-apellidos">Apellidos</label>
                            <input class="input" type="text" id="usuario-apellidos" name="apellidos" maxlength="100" value="<?= escapar($usuario['apellidos']) ?>">
                        </div>
                        <div class="field">
                            <label class="field-label" for="usuario-email">Correo electrónico</label>
                            <input class="input" type="email" id="usuario-email" name="email" maxlength="100" value="<?= escapar($usuario['email']) ?>">
                        </div>
                        <div class="field">
                            <label class="field-label" for="usuario-password">Nueva contraseña (opcional)</label>
                            <input class="input" type="password" id="usuario-password" name="password" minlength="8" autocomplete="new-password">
                        </div>
                        <div class="field">
                            <label class="field-label" for="usuario-rol">Rol</label>
                            <select class="select" id="usuario-rol" name="rol">
                                <?php foreach ($roles as $valorRol => $etiquetaRol) { ?>
                                    <option value="<?= escapar($valorRol) ?>" <?php if ($usuario['rol'] === $valorRol) { ?>selected<?php } ?>>
                                        <?= escapar($etiquetaRol) ?>
                                    </option>
                                <?php } ?>
                            </select>
                        </div>
                    </div>

                    <div class="user-form-actions">
                        <button class="btn-primary" type="submit">Guardar cambios</button>
                        <?php if ($usuario['rol'] === 'alumno') { ?>
                            <a class="btn-outline" href="pages/alumno_form.php?id=<?= (int) $usuario['id'] ?>">Gestionar asignaturas</a>
                        <?php } ?>
                        <a class="btn-outline" href="usuarios.php">Cancelar</a>
                    </div>
                </form>
            </section>
        </main>
    </div>
</body>
</html>
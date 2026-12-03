<?php
include 'includes/funciones.php';

session_start();

if (empty($_SESSION['user_id']) || !isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    exit('Solo los administradores pueden gestionar usuarios.');
}

// El token se conserva entre formularios para validar las operaciones POST.
if (!isset($_SESSION['comprobacion_formulario']) || !is_string($_SESSION['comprobacion_formulario'])) {
    $_SESSION['comprobacion_formulario'] = bin2hex(random_bytes(32));
}

$roles = [
    'alumno' => 'Alumno',
    'profesor' => 'Profesor',
    'educador' => 'Educador',
    'secretaria' => 'Secretaría',
    'admin' => 'Administrador',
];
// Los avisos se guardan en sesión durante la redirección y se muestran una sola vez.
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

$tituloPagina = 'Crear usuario';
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
                    <p class="page-subtitle">Completa los datos del nuevo usuario.</p>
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
                    <input type="hidden" name="accion" value="crear">

                    <div class="user-form-grid">
                        <div class="field">
                            <label class="field-label" for="usuario-nombre">Nombre</label>
                            <input class="input" type="text" id="usuario-nombre" name="nombre" maxlength="50">
                        </div>
                        <div class="field">
                            <label class="field-label" for="usuario-apellidos">Apellidos</label>
                            <input class="input" type="text" id="usuario-apellidos" name="apellidos" maxlength="100">
                        </div>
                        <div class="field">
                            <label class="field-label" for="usuario-email">Correo electrónico</label>
                            <input class="input" type="email" id="usuario-email" name="email" maxlength="100">
                        </div>
                        <div class="field">
                            <label class="field-label" for="usuario-password">Contraseña inicial</label>
                            <input class="input" type="password" id="usuario-password" name="password" minlength="8" autocomplete="new-password">
                        </div>
                        <div class="field">
                            <label class="field-label" for="usuario-rol">Rol</label>
                            <select class="select" id="usuario-rol" name="rol">
                                <option value="" selected disabled>Selecciona un rol</option>
                                <?php foreach ($roles as $valorRol => $etiquetaRol) { ?>
                                    <option value="<?= escapar($valorRol) ?>"><?= escapar($etiquetaRol) ?></option>
                                <?php } ?>
                            </select>
                        </div>
                    </div>

                    <div class="user-form-actions">
                        <button class="btn-primary" type="submit">Crear usuario</button>
                        <a class="btn-outline" href="usuarios.php">Cancelar</a>
                    </div>
                </form>
            </section>
        </main>
    </div>
</body>
</html>
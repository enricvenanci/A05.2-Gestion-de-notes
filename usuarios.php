<?php
include 'includes/funciones.php';

session_start();

if (empty($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') !== 'admin') {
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
$aviso = $_SESSION['aviso_usuarios'] ?? null;
unset($_SESSION['aviso_usuarios']);
$usuarioSeleccionado = filter_input(INPUT_GET, 'usuario', FILTER_VALIDATE_INT);

try {
    $usuarios = $conn->query('SELECT id, nombre, apellidos, email, rol FROM usuaris ORDER BY apellidos, nombre, id')->fetchAll();
} catch (PDOException $error) {
    error_log($error->getMessage());
    exit('No se pudo consultar la lista de usuarios.');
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
                    <?= escapar($_SESSION['user_name'] ?? '') ?>
                    <span class="user-role-tag">Administrador</span>
                </span>
            </header>

            <h1 class="page-header page-title">Gestión de usuarios</h1>

            <?php if ($aviso) { ?>
                <p class="msg <?= $aviso['correcto'] ? 'ok' : 'error' ?>" role="<?= $aviso['correcto'] ? 'status' : 'alert' ?>">
                    <?= escapar($aviso['mensaje']) ?>
                </p>
            <?php } ?>

            <div class="user-management">
                <?php foreach (['crear' => 'Crear usuario', 'actualizar' => 'Modificar usuario'] as $accion => $titulo) { ?>
                    <?php $editar = $accion === 'actualizar'; ?>
                    <form class="card" method="post" action="proc/proc_usuarios.php"
                          aria-labelledby="<?= $accion ?>-usuario-titulo"
                          <?php if ($editar) { ?>id="form-editar-usuario" data-usuario-actual="<?= (int) $_SESSION['user_id'] ?>"<?php } ?>>
                        <input type="hidden" name="comprobacion_formulario" value="<?= escapar($_SESSION['comprobacion_formulario']) ?>">
                        <div class="card__head">
                            <h2 class="user-card-title" id="<?= $accion ?>-usuario-titulo"><?= $titulo ?></h2>
                            <?php if ($editar) { ?>
                                <select class="select" name="id" aria-label="Usuario para modificar" onchange="cargarUsuarioSeleccionado()" required>
                                    <option value=""><?= $usuarios ? 'Selecciona un usuario' : 'Sin usuarios registrados' ?></option>
                                    <?php foreach ($usuarios as $usuario) { ?>
                                        <option
                                            value="<?= (int) $usuario['id'] ?>"
                                            data-nombre="<?= escapar($usuario['nombre']) ?>"
                                            data-apellidos="<?= escapar($usuario['apellidos']) ?>"
                                            data-email="<?= escapar($usuario['email']) ?>"
                                            data-rol="<?= escapar($usuario['rol']) ?>"
                                            <?= (int) $usuario['id'] === $usuarioSeleccionado ? 'selected' : '' ?>
                                        ><?= escapar($usuario['nombre'] . ' ' . $usuario['apellidos'] . ' (' . $usuario['email'] . ')') ?></option>
                                    <?php } ?>
                                </select>
                            <?php } ?>
                        </div>
                        <fieldset class="user-fields" <?= $editar ? 'disabled' : '' ?>>
                            <div class="user-form-grid">
                                <div class="field">
                                    <label class="field-label" for="<?= $accion ?>-nombre">Nombre</label>
                                    <input class="input" type="text" id="<?= $accion ?>-nombre" name="nombre" maxlength="50" required>
                                </div>
                                <div class="field">
                                    <label class="field-label" for="<?= $accion ?>-apellidos">Apellidos</label>
                                    <input class="input" type="text" id="<?= $accion ?>-apellidos" name="apellidos" maxlength="100" required>
                                </div>
                                <div class="field">
                                    <label class="field-label" for="<?= $accion ?>-email">Correo electrónico</label>
                                    <input class="input" type="email" id="<?= $accion ?>-email" name="email" maxlength="100" required>
                                </div>
                                <div class="field">
                                    <label class="field-label" for="<?= $accion ?>-password"><?= $editar ? 'Nueva contraseña (opcional)' : 'Contraseña inicial' ?></label>
                                    <input class="input" type="password" id="<?= $accion ?>-password" name="password" minlength="8" autocomplete="new-password" <?= $editar ? '' : 'required' ?>>
                                </div>
                                <div class="field">
                                    <label class="field-label" for="<?= $accion ?>-rol">Rol</label>
                                    <select class="select" id="<?= $accion ?>-rol" name="rol" required>
                                        <option value="" selected disabled>Selecciona un rol</option>
                                        <?php foreach ($roles as $valorRol => $etiquetaRol) { ?>
                                            <option value="<?= $valorRol ?>"><?= $etiquetaRol ?></option>
                                        <?php } ?>
                                    </select>
                                </div>
                            </div>
                            <div class="user-form-actions">
                                <button class="btn-primary" type="submit" name="accion" value="<?= $accion ?>">
                                    <?= $editar ? 'Guardar cambios' : $titulo ?>
                                </button>
                                <?php if ($editar) { ?>
                                    <button class="btn-danger oculto" type="submit" name="accion" value="eliminar" formnovalidate onclick="return confirm('¿Seguro que quieres eliminar esta cuenta?')">Eliminar</button>
                                <?php } ?>
                            </div>
                        </fieldset>
                    </form>
                <?php } ?>
            </div>
        </main>
    </div>
    <script src="assets/javascript/usuarios.js?v=<?= filemtime('assets/javascript/usuarios.js') ?>"></script>
</body>
</html>

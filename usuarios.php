<?php
session_start();

if (!isset($_SESSION['user_id'], $_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    http_response_code(403);
    exit('Acceso denegado.');
}

require_once __DIR__ . '/sql/conexion/conexion.php';

if (!isset($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$roles = [
    'alumno' => 'Alumno',
    'profesor' => 'Profesor',
    'educador' => 'Educador',
    'secretaria' => 'Secretaría',
    'admin' => 'Administrador',
];
$mensajes = [
    'creado' => 'Usuario creado correctamente.',
    'actualizado' => 'Usuario actualizado correctamente.',
    'eliminado' => 'Usuario eliminado correctamente.',
    'datos_invalidos' => 'Revisa los datos introducidos.',
    'email_duplicado' => 'Ya existe un usuario con ese correo electrónico.',
    'no_encontrado' => 'El usuario seleccionado no existe.',
    'no_eliminar_propio' => 'No puedes eliminar tu propia cuenta.',
    'no_cambiar_rol_propio' => 'No puedes quitarte el rol de administrador.',
    'usuario_asignado' => 'No se puede eliminar: el usuario tiene matrículas o asignaturas asociadas.',
    'error' => 'No se pudo completar la operación. Inténtalo de nuevo.',
];
$estado = '';
if (isset($_GET['estado']) && is_string($_GET['estado'])) {
    $estado = $_GET['estado'];
}
$mensaje = '';
if (isset($mensajes[$estado])) {
    $mensaje = $mensajes[$estado];
}

try {
    $usuariosStmt = $conn->prepare(
        'SELECT id, nombre, apellidos, email, rol
         FROM usuaris
         ORDER BY apellidos, nombre, id'
    );
    $usuariosStmt->execute();
    $usuarios = $usuariosStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $exception) {
    error_log('usuarios.php: ' . $exception->getMessage());
    http_response_code(500);
    exit('No se pudo consultar la lista de usuarios.');
}

function eUsuario(?string $valor): string
{
    if ($valor === null) {
        $valor = '';
    }
    return htmlspecialchars($valor, ENT_QUOTES, 'UTF-8');
}

$nombreUsuario = '';
if (isset($_SESSION['user_name'])) {
    $nombreUsuario = $_SESSION['user_name'];
}
$tipoMensaje = 'error';
$rolMensaje = 'alert';
if (in_array($estado, ['creado', 'actualizado', 'eliminado'], true)) {
    $tipoMensaje = 'ok';
    $rolMensaje = 'status';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de usuarios</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="app">
        <aside class="sidebar">
            <div class="sidebar__brand">
                <img class="sidebar__logo" src="img/logo_gestion_nota.png" alt="Logo del Colegio Internacional San Miguel Arcángel">
                <p class="sidebar__name">Colegio Internacional<br>San Miguel Arcángel</p>
            </div>
            <a class="sidebar__logout" href="logout.php">Cerrar sesión</a>
        </aside>

        <div class="main">
            <header class="topbar">
                <a href="bienvenida.php">Volver al listado de alumnos</a>
                <span class="user-pill">
                    <?= eUsuario($nombreUsuario) ?>
                    <span class="user-role-tag">Administrador</span>
                </span>
            </header>

            <div class="page-header">
                <div class="page-icon" aria-hidden="true">&#9670;</div>
                <div>
                    <h1 class="page-title">Gestión de usuarios</h1>
                    <p class="page-subtitle">Crea, modifica y elimina cuentas y permisos.</p>
                </div>
            </div>

            <?php if ($mensaje !== ''): ?>
                <div class="msg <?= eUsuario($tipoMensaje) ?>" role="<?= eUsuario($rolMensaje) ?>">
                    <?= eUsuario($mensaje) ?>
                </div>
            <?php endif; ?>

            <section class="card user-create-card">
                <div class="card__head">
                    <span>Crear usuario</span>
                </div>
                <form class="user-create-form" method="post" action="proc/proc_usuarios.php">
                    <input type="hidden" name="csrf_token" value="<?= eUsuario($_SESSION['csrf_token']) ?>">
                    <div class="user-form-grid">
                        <div class="field">
                            <label for="nuevo-nombre">Nombre</label>
                            <input class="input" type="text" id="nuevo-nombre" name="nombre" maxlength="50" required>
                        </div>
                        <div class="field">
                            <label for="nuevo-apellidos">Apellidos</label>
                            <input class="input" type="text" id="nuevo-apellidos" name="apellidos" maxlength="100" required>
                        </div>
                        <div class="field">
                            <label for="nuevo-email">Correo electrónico</label>
                            <input class="input" type="email" id="nuevo-email" name="email" maxlength="100" required>
                        </div>
                        <div class="field">
                            <label for="nuevo-password">Contraseña inicial</label>
                            <input class="input" type="password" id="nuevo-password" name="password" minlength="8" autocomplete="new-password" required>
                        </div>
                        <div class="field">
                            <label for="nuevo-rol">Rol</label>
                            <select class="select" id="nuevo-rol" name="rol" required>
                                <option value="" selected disabled>Selecciona un rol</option>
                                <?php foreach ($roles as $valorRol => $etiquetaRol): ?>
                                    <option value="<?= eUsuario($valorRol) ?>"><?= eUsuario($etiquetaRol) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="user-form-actions">
                        <button class="btn-primary" type="submit" name="accion" value="crear">Crear usuario</button>
                    </div>
                </form>
            </section>

            <section class="card user-list-card">
                <div class="card__head">
                    <span>Usuarios registrados</span>
                    <span><?= count($usuarios) ?> usuario(s)</span>
                </div>

                <?php if (!$usuarios): ?>
                    <p class="empty">Todavía no hay usuarios registrados.</p>
                <?php else: ?>
                    <div class="user-list">
                        <?php foreach ($usuarios as $usuario): ?>
                            <?php $usuarioId = (int) $usuario['id']; ?>
                            <form class="user-record" method="post" action="proc/proc_usuarios.php">
                                <input type="hidden" name="csrf_token" value="<?= eUsuario($_SESSION['csrf_token']) ?>">
                                <input type="hidden" name="id" value="<?= $usuarioId ?>">
                                <div class="user-form-grid">
                                    <div class="field">
                                        <label for="nombre-<?= $usuarioId ?>">Nombre</label>
                                        <input class="input" type="text" id="nombre-<?= $usuarioId ?>" name="nombre" maxlength="50" value="<?= eUsuario($usuario['nombre']) ?>" required>
                                    </div>
                                    <div class="field">
                                        <label for="apellidos-<?= $usuarioId ?>">Apellidos</label>
                                        <input class="input" type="text" id="apellidos-<?= $usuarioId ?>" name="apellidos" maxlength="100" value="<?= eUsuario($usuario['apellidos']) ?>" required>
                                    </div>
                                    <div class="field">
                                        <label for="email-<?= $usuarioId ?>">Correo electrónico</label>
                                        <input class="input" type="email" id="email-<?= $usuarioId ?>" name="email" maxlength="100" value="<?= eUsuario($usuario['email']) ?>" required>
                                    </div>
                                    <div class="field">
                                        <label for="password-<?= $usuarioId ?>">Nueva contraseña (opcional)</label>
                                        <input class="input" type="password" id="password-<?= $usuarioId ?>" name="password" minlength="8" autocomplete="new-password" placeholder="Dejar vacío para conservarla">
                                    </div>
                                    <div class="field">
                                        <label for="rol-<?= $usuarioId ?>">Rol</label>
                                        <select class="select" id="rol-<?= $usuarioId ?>" name="rol" required>
                                            <?php foreach ($roles as $valorRol => $etiquetaRol): ?>
                                                <option value="<?= eUsuario($valorRol) ?>" <?php if ($usuario['rol'] === $valorRol): ?>selected<?php endif; ?>>
                                                    <?= eUsuario($etiquetaRol) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="user-form-actions">
                                    <button class="btn-primary" type="submit" name="accion" value="actualizar">Guardar cambios</button>
                                    <?php if ($usuarioId !== (int) $_SESSION['user_id']): ?>
                                        <button class="btn-danger" type="submit" name="accion" value="eliminar" formnovalidate onclick="return confirm('¿Seguro que quieres eliminar esta cuenta?')">Eliminar</button>
                                    <?php else: ?>
                                        <span class="user-self-note">No puedes eliminar tu propia cuenta.</span>
                                    <?php endif; ?>
                                </div>
                            </form>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>
        </div>
    </div>
</body>
</html>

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
$usuario = null;
$usuarioId = 0;

if (isset($_GET['id'])) {
    $valorId = is_string($_GET['id']) ? filter_var($_GET['id'], FILTER_VALIDATE_INT) : false;
    if ($valorId === false || $valorId < 1) {
        header('Location: usuarios.php?estado=no_encontrado');
        exit;
    }

    $usuarioId = $valorId;
    try {
        $usuarioStmt = $conn->prepare(
            'SELECT id, nombre, apellidos, email, rol
             FROM usuaris
             WHERE id = :id'
        );
        $usuarioStmt->execute(['id' => $usuarioId]);
        $usuario = $usuarioStmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $exception) {
        error_log('crear_usuario.php: ' . $exception->getMessage());
        http_response_code(500);
        exit('No se pudo cargar el usuario.');
    }

    if (!$usuario) {
        header('Location: usuarios.php?estado=no_encontrado');
        exit;
    }
}

function eCrearUsuario(?string $valor): string
{
    return htmlspecialchars($valor ?? '', ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $usuario ? 'Modificar usuario' : 'Crear usuario' ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="app">
        <aside class="sidebar">
            <div class="sidebar__brand">
                <img class="sidebar__logo" src="assets/img/logo_gestion_nota.png" alt="Logo del Colegio Internacional San Miguel Arcángel">
                <p class="sidebar__name">Colegio Internacional<br>San Miguel Arcángel</p>
            </div>
            <a class="sidebar__logout" href="logout.php">Cerrar sesión</a>
        </aside>

        <div class="main">
            <header class="topbar">
                <a href="usuarios.php">&larr; Volver a usuarios</a>
                <span class="user-pill"><?= eCrearUsuario($_SESSION['user_full_name'] ?? $_SESSION['user_name'] ?? '') ?></span>
            </header>

            <div class="page-header">
                <div class="page-icon" aria-hidden="true">&#9670;</div>
                <div>
                    <h1 class="page-title"><?= $usuario ? 'Modificar usuario' : 'Crear usuario' ?></h1>
                    <p class="page-subtitle">Completa los datos de la cuenta y asigna un rol.</p>
                </div>
            </div>

            <section class="card">
                <form method="post" action="proc/proc_usuarios.php">
                    <input type="hidden" name="csrf_token" value="<?= eCrearUsuario($_SESSION['csrf_token']) ?>">
                    <input type="hidden" name="accion" value="<?= $usuario ? 'actualizar' : 'crear' ?>">
                    <?php if ($usuario): ?>
                        <input type="hidden" name="id" value="<?= $usuarioId ?>">
                    <?php endif; ?>

                    <div class="user-form-grid">
                        <div class="field">
                            <label for="usuario-nombre">Nombre</label>
                            <input class="input" type="text" id="usuario-nombre" name="nombre" maxlength="50" value="<?= eCrearUsuario($usuario['nombre'] ?? '') ?>" required>
                        </div>
                        <div class="field">
                            <label for="usuario-apellidos">Apellidos</label>
                            <input class="input" type="text" id="usuario-apellidos" name="apellidos" maxlength="100" value="<?= eCrearUsuario($usuario['apellidos'] ?? '') ?>" required>
                        </div>
                        <div class="field">
                            <label for="usuario-email">Correo electrónico</label>
                            <input class="input" type="email" id="usuario-email" name="email" maxlength="100" value="<?= eCrearUsuario($usuario['email'] ?? '') ?>" required>
                        </div>
                        <div class="field">
                            <label for="usuario-password"><?= $usuario ? 'Nueva contraseña (opcional)' : 'Contraseña inicial' ?></label>
                            <input class="input" type="password" id="usuario-password" name="password" minlength="8" <?= $usuario ? '' : 'required' ?> autocomplete="new-password">
                        </div>
                        <div class="field">
                            <label for="usuario-rol">Rol</label>
                            <select class="select" id="usuario-rol" name="rol" required>
                                <?php if (!$usuario): ?>
                                    <option value="" selected disabled>Selecciona un rol</option>
                                <?php endif; ?>
                                <?php foreach ($roles as $valorRol => $etiquetaRol): ?>
                                    <option value="<?= eCrearUsuario($valorRol) ?>" <?= isset($usuario['rol']) && $usuario['rol'] === $valorRol ? 'selected' : '' ?>>
                                        <?= eCrearUsuario($etiquetaRol) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="user-form-actions">
                        <button class="btn-primary" type="submit"><?= $usuario ? 'Guardar cambios' : 'Crear usuario' ?></button>
                    </div>
                </form>
            </section>
        </div>
    </div>
</body>
</html>

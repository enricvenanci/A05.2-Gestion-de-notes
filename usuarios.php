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
$estado = isset($_GET['estado']) && is_string($_GET['estado']) ? $_GET['estado'] : '';
$mensaje = $mensajes[$estado] ?? '';
$filterError = '';
$nombreBuscado = isset($_GET['usuario']) && is_string($_GET['usuario'])
    ? trim($_GET['usuario'])
    : '';
$nombreBuscado = mb_substr($nombreBuscado, 0, 100);
$rolSeleccionado = 'todos';

if (isset($_GET['rol'])) {
    if (
        is_string($_GET['rol'])
        && ($_GET['rol'] === 'todos' || array_key_exists($_GET['rol'], $roles))
    ) {
        $rolSeleccionado = $_GET['rol'];
    } else {
        $filterError = 'El filtro de rol no es válido.';
    }
}

$condiciones = [];
$parametros = [];
if ($nombreBuscado !== '') {
    $condiciones[] = "CONCAT_WS(' ', nombre, apellidos, email) LIKE :usuario";
    $parametros['usuario'] = '%' . $nombreBuscado . '%';
}
if ($rolSeleccionado !== 'todos') {
    $condiciones[] = 'rol = :rol';
    $parametros['rol'] = $rolSeleccionado;
}

try {
    $sqlUsuarios = 'SELECT id, nombre, apellidos, email, rol FROM usuaris';
    if ($condiciones) {
        $sqlUsuarios .= ' WHERE ' . implode(' AND ', $condiciones);
    }
    $sqlUsuarios .= ' ORDER BY apellidos, nombre, id';
    $usuariosStmt = $conn->prepare($sqlUsuarios);
    $usuariosStmt->execute($parametros);
    $usuarios = $usuariosStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $exception) {
    error_log('usuarios.php: ' . $exception->getMessage());
    http_response_code(500);
    exit('No se pudo consultar la lista de usuarios.');
}

function eUsuario(?string $valor): string
{
    return htmlspecialchars($valor ?? '', ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de usuarios</title>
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
                <a href="bienvenida.php">&larr; Volver al listado</a>
                <span class="user-pill"><?= eUsuario($_SESSION['user_full_name'] ?? $_SESSION['user_name'] ?? '') ?></span>
            </header>

            <div class="page-header">
                <div class="page-icon" aria-hidden="true">&#9670;</div>
                <div>
                    <h1 class="page-title">Gestión de usuarios</h1>
                    <p class="page-subtitle">Consulta y gestiona las cuentas y sus permisos.</p>
                </div>
            </div>

            <?php if ($mensaje !== ''): ?>
                <?php $esExito = in_array($estado, ['creado', 'actualizado', 'eliminado'], true); ?>
                <div class="msg <?= $esExito ? 'ok' : 'error' ?>" role="<?= $esExito ? 'status' : 'alert' ?>">
                    <?= eUsuario($mensaje) ?>
                </div>
            <?php endif; ?>

            <p class="page-action">
                <a class="btn-primary" href="crear_usuario.php">Crear usuario</a>
            </p>

            <?php if ($filterError !== ''): ?>
                <div class="msg error" role="alert"><?= eUsuario($filterError) ?></div>
            <?php endif; ?>

            <form class="filters" id="filtros-usuarios" method="get" action="usuarios.php">
                <div class="filters__field filters__field--grow" id="filtro-nombre">
                    <label class="filters__label" for="nombre">Buscar usuario</label>
                    <input class="input" type="search" id="nombre" name="usuario" maxlength="100" placeholder="Nombre, apellidos o correo..." value="<?= eUsuario($nombreBuscado) ?>">
                </div>
                <div class="filters__field" id="filtro-rol">
                    <label class="filters__label" for="rol">Rol</label>
                    <select class="select" id="rol" name="rol">
                        <option value="todos" <?= $rolSeleccionado === 'todos' ? 'selected' : '' ?>>Todos los roles</option>
                        <?php foreach ($roles as $valorRol => $etiquetaRol): ?>
                            <option value="<?= eUsuario($valorRol) ?>" <?= $rolSeleccionado === $valorRol ? 'selected' : '' ?>>
                                <?= eUsuario($etiquetaRol) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button class="btn-primary" id="btn-filtrar" type="submit">Filtrar</button>
                <?php if ($nombreBuscado !== '' || $rolSeleccionado !== 'todos'): ?>
                    <a class="btn-outline" href="usuarios.php">Limpiar</a>
                <?php endif; ?>
            </form>

            <section class="card">
                <div class="card__head">
                    <span>Usuarios registrados</span>
                    <span><?= count($usuarios) ?> usuario(s)</span>
                </div>
                <?php if (!$usuarios): ?>
                    <p class="empty">Todavía no hay usuarios registrados.</p>
                <?php else: ?>
                    <div class="table-wrap">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Usuario</th>
                                    <th>Email</th>
                                    <th>Rol</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($usuarios as $usuario): ?>
                                    <?php $usuarioId = (int) $usuario['id']; ?>
                                    <tr>
                                        <td class="cell-name" data-label="Usuario"><?= eUsuario($usuario['apellidos'] . ', ' . $usuario['nombre']) ?></td>
                                        <td data-label="Email"><?= eUsuario($usuario['email']) ?></td>
                                        <td data-label="Rol"><?= eUsuario($roles[$usuario['rol']] ?? $usuario['rol']) ?></td>
                                        <td data-label="Acciones">
                                            <div class="table-actions">
                                                <a class="btn-outline" href="crear_usuario.php?id=<?= $usuarioId ?>">Modificar</a>
                                                <?php if ($usuarioId !== (int) $_SESSION['user_id']): ?>
                                                    <form method="post" action="proc/proc_usuarios.php">
                                                        <input type="hidden" name="csrf_token" value="<?= eUsuario($_SESSION['csrf_token']) ?>">
                                                        <input type="hidden" name="accion" value="eliminar">
                                                        <input type="hidden" name="id" value="<?= $usuarioId ?>">
                                                        <button class="btn-danger" type="submit" onclick="return confirm('¿Seguro que quieres eliminar esta cuenta?')">Eliminar</button>
                                                    </form>
                                                <?php else: ?>
                                                    <span class="user-self-note">No puedes eliminar tu propia cuenta.</span>
                                                <?php endif; ?>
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

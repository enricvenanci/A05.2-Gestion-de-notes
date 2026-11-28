<?php
session_start();

if (!isset($_SESSION['user_id'], $_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    http_response_code(403);
    exit('Acceso denegado.');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit('Método no permitido.');
}

if (
    !isset($_POST['csrf_token'], $_SESSION['csrf_token'])
    || !is_string($_POST['csrf_token'])
    || !is_string($_SESSION['csrf_token'])
    || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
) {
    http_response_code(403);
    exit('Solicitud no válida.');
}

require_once __DIR__ . '/../sql/conexion/conexion.php';

function volverUsuarios(string $estado): void
{
    header('Location: ../usuarios.php?estado=' . rawurlencode($estado));
    exit;
}

function campoUsuario(string $campo): ?string
{
    return isset($_POST[$campo]) && is_string($_POST[$campo])
        ? trim($_POST[$campo])
        : null;
}

$accion = campoUsuario('accion');
$rolesPermitidos = ['admin', 'profesor', 'alumno', 'educador', 'secretaria'];

if ($accion === 'crear') {
    $nombre = campoUsuario('nombre');
    $apellidos = campoUsuario('apellidos');
    $email = campoUsuario('email');
    $password = $_POST['password'] ?? '';
    if (!is_string($password)) {
        volverUsuarios('datos_invalidos');
    }
    $rol = campoUsuario('rol');

    if (
        $nombre === null
        || $apellidos === null
        || $email === null
        || $rol === null
        || $nombre === ''
        || mb_strlen($nombre, 'UTF-8') > 50
        || $apellidos === ''
        || mb_strlen($apellidos, 'UTF-8') > 100
        || mb_strlen($email, 'UTF-8') > 100
        || !filter_var($email, FILTER_VALIDATE_EMAIL)
        || !in_array($rol, $rolesPermitidos, true)
        || !mb_check_encoding($password, 'UTF-8')
        || mb_strlen($password, 'UTF-8') < 8
    ) {
        volverUsuarios('datos_invalidos');
    }

    try {
        $stmt = $conn->prepare(
            'INSERT INTO usuaris (nombre, apellidos, email, password_hash, rol)
             VALUES (:nombre, :apellidos, :email, :password_hash, :rol)'
        );
        $stmt->execute([
            'nombre' => $nombre,
            'apellidos' => $apellidos,
            'email' => $email,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'rol' => $rol,
        ]);
    } catch (PDOException $exception) {
        if (($exception->errorInfo[1] ?? null) === 1062) {
            volverUsuarios('email_duplicado');
        }
        error_log('proc/proc_usuarios.php create: ' . $exception->getMessage());
        volverUsuarios('error');
    }

    volverUsuarios('creado');
}

if (!in_array($accion, ['actualizar', 'eliminar'], true)) {
    volverUsuarios('datos_invalidos');
}

$id = isset($_POST['id']) && is_string($_POST['id'])
    ? filter_var($_POST['id'], FILTER_VALIDATE_INT)
    : false;
if ($id === false || $id <= 0) {
    volverUsuarios('datos_invalidos');
}

if ($accion === 'eliminar') {
    if ($id === (int) $_SESSION['user_id']) {
        volverUsuarios('no_eliminar_propio');
    }

    try {
        $stmt = $conn->prepare('DELETE FROM usuaris WHERE id = :id');
        $stmt->execute(['id' => $id]);
    } catch (PDOException $exception) {
        if (($exception->errorInfo[1] ?? null) === 1451) {
            volverUsuarios('usuario_asignado');
        }
        error_log('proc/proc_usuarios.php delete: ' . $exception->getMessage());
        volverUsuarios('error');
    }

    if ($stmt->rowCount() === 0) {
        volverUsuarios('no_encontrado');
    }
    volverUsuarios('eliminado');
}

$nombre = campoUsuario('nombre');
$apellidos = campoUsuario('apellidos');
$email = campoUsuario('email');
$password = $_POST['password'] ?? '';
if (!is_string($password)) {
    volverUsuarios('datos_invalidos');
}
$rol = campoUsuario('rol');

if (
    $nombre === null
    || $apellidos === null
    || $email === null
    || $rol === null
    || $nombre === ''
    || mb_strlen($nombre, 'UTF-8') > 50
    || $apellidos === ''
    || mb_strlen($apellidos, 'UTF-8') > 100
    || mb_strlen($email, 'UTF-8') > 100
    || !filter_var($email, FILTER_VALIDATE_EMAIL)
    || !in_array($rol, $rolesPermitidos, true)
    || ($password !== '' && (
        !mb_check_encoding($password, 'UTF-8')
        || mb_strlen($password, 'UTF-8') < 8
    ))
) {
    volverUsuarios('datos_invalidos');
}

if ($id === (int) $_SESSION['user_id'] && $rol !== 'admin') {
    volverUsuarios('no_cambiar_rol_propio');
}

try {
    $existeStmt = $conn->prepare('SELECT id FROM usuaris WHERE id = :id');
    $existeStmt->execute(['id' => $id]);
    if (!$existeStmt->fetchColumn()) {
        volverUsuarios('no_encontrado');
    }

    $parametros = [
        'nombre' => $nombre,
        'apellidos' => $apellidos,
        'email' => $email,
        'rol' => $rol,
        'id' => $id,
    ];
    if ($password !== '') {
        $parametros['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
        $sql = 'UPDATE usuaris
                SET nombre = :nombre, apellidos = :apellidos, email = :email,
                    rol = :rol, password_hash = :password_hash
                WHERE id = :id';
    } else {
        $sql = 'UPDATE usuaris
                SET nombre = :nombre, apellidos = :apellidos, email = :email, rol = :rol
                WHERE id = :id';
    }
    $stmt = $conn->prepare($sql);
    $stmt->execute($parametros);
} catch (PDOException $exception) {
    if (($exception->errorInfo[1] ?? null) === 1062) {
        volverUsuarios('email_duplicado');
    }
    error_log('proc/proc_usuarios.php update: ' . $exception->getMessage());
    volverUsuarios('error');
}

if ($id === (int) $_SESSION['user_id']) {
    $_SESSION['user_name'] = $nombre;
    $_SESSION['user_full_name'] = $nombre . ' ' . $apellidos;
    $_SESSION['user_email'] = $email;
}
volverUsuarios('actualizado');

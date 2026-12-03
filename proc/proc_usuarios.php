<?php
include '../includes/funciones.php';

session_start();

if (empty($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') !== 'admin') {
    exit('Solo los administradores pueden gestionar usuarios.');
}

// Evita aceptar operaciones enviadas desde formularios ajenos a esta sesión.
if (
    !isset($_POST['comprobacion_formulario'], $_SESSION['comprobacion_formulario'])
    || !is_string($_POST['comprobacion_formulario'])
    || !is_string($_SESSION['comprobacion_formulario'])
    || !hash_equals($_SESSION['comprobacion_formulario'], $_POST['comprobacion_formulario'])
) {
    http_response_code(403);
    exit('Solicitud no válida.');
}

if (!isset($_POST['accion'])) {
    irA('../usuarios.php');
}

include '../sql/conexion/conexion.php';

/** Guarda un aviso de resultado y redirige a la pantalla de usuario adecuada. */
function volverUsuarios(string $mensaje, int $id = 0, bool $correcto = false, bool $crear = false): never
{
    $_SESSION['aviso_usuarios'] = ['mensaje' => $mensaje, 'correcto' => $correcto];
    if ($crear && !$correcto) {
        irA('../crear_usuario.php');
    }
    if ($id > 0) {
        irA('../editar_usuario.php?id=' . $id);
    }
    irA('../usuarios.php');
}

$accion = campoFormulario('accion');
$crear = $accion === 'crear';
$id = $crear ? 0 : (int) filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
$miId = (int) $_SESSION['user_id'];

if (!in_array($accion, ['crear', 'actualizar', 'eliminar'], true)) {
    volverUsuarios('Acción no válida.');
}
if (!$crear && $id < 1) {
    volverUsuarios('Selecciona un usuario.');
}
try {
    if ($accion === 'eliminar') {
        if ($id === $miId) {
            volverUsuarios('No puedes eliminar tu propia cuenta.', $id);
        }

        $consulta = $conn->prepare('DELETE FROM usuaris WHERE id = ?');
        $consulta->execute([$id]);
        if ($consulta->rowCount() === 0) {
            volverUsuarios('El usuario seleccionado no existe.');
        }
        volverUsuarios('Usuario eliminado correctamente.', 0, true);
    }

    $nombre = campoFormulario('nombre');
    $apellidos = campoFormulario('apellidos');
    $email = campoFormulario('email');
    $rol = campoFormulario('rol');
    $clave = $_POST['password'] ?? '';
    $roles = ['alumno', 'profesor', 'educador', 'secretaria', 'admin'];

    if (
        $nombre === '' || mb_strlen($nombre) > 50
        || $apellidos === '' || mb_strlen($apellidos) > 100
        || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 100
        || !in_array($rol, $roles, true)
    ) {
        volverUsuarios('Revisa el nombre, los apellidos, el correo y el rol.', $id, false, $crear);
    }

    $necesitaClave = $crear || $clave !== '';
    $claveValida = is_string($clave) && mb_check_encoding($clave, 'UTF-8') && !str_contains($clave, "\0");
    if (!$claveValida || ($necesitaClave && mb_strlen($clave) < 8)) {
        volverUsuarios('La contraseña debe tener al menos 8 caracteres válidos.', $id, false, $crear);
    }

    // Evita que el administrador pierda su propio acceso por un cambio de rol.
    if ($id === $miId && $rol !== 'admin') {
        volverUsuarios('No puedes quitarte el rol de administrador.', $id);
    }

    // Guarda contraseñas solo como hash; null conserva la contraseña actual al editar.
    $claveGuardada = $clave === '' ? null : password_hash($clave, PASSWORD_DEFAULT);
    if ($crear) {
        $consulta = $conn->prepare('INSERT INTO usuaris (nombre, apellidos, email, rol, password_hash) VALUES (?, ?, ?, ?, ?)');
        $consulta->execute([$nombre, $apellidos, $email, $rol, $claveGuardada]);
        volverUsuarios('Usuario creado correctamente.', 0, true);
    }

    // Si la nueva contraseña va vacía, se conserva la que ya tiene el usuario.
    $consulta = $conn->prepare('UPDATE usuaris SET nombre = ?, apellidos = ?, email = ?, rol = ?,
                                password_hash = IFNULL(?, password_hash) WHERE id = ?');
    $consulta->execute([$nombre, $apellidos, $email, $rol, $claveGuardada, $id]);

    if ($consulta->rowCount() === 0) {
        // Si se guardan los mismos datos, MySQL tampoco cambia ninguna fila.
        $consulta = $conn->prepare('SELECT id FROM usuaris WHERE id = ?');
        $consulta->execute([$id]);
        if (!$consulta->fetchColumn()) {
            volverUsuarios('El usuario seleccionado no existe.');
        }
    }

    if ($id === $miId) {
        $_SESSION['user_name'] = $nombre;
        $_SESSION['user_full_name'] = $nombre . ' ' . $apellidos;
    }
    volverUsuarios('Usuario actualizado correctamente.', $id, true);
} catch (PDOException $error) {
    error_log($error->getMessage());
    $mensaje = $accion === 'eliminar' ? 'No se pudo eliminar al usuario.' : 'No se pudo guardar al usuario.';
    volverUsuarios($mensaje, $id, false, $crear);
}

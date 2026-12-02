<?php
require_once __DIR__ . '/../includes/funciones.php';

session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    irA('../index.php');
}

$paginaError = '../index.php?error=1';
$username = campoFormulario('username');
$password = filter_input(INPUT_POST, 'password');
if ($username === '' || !is_string($password) || $password === '') {
    irA($paginaError);
}

require_once __DIR__ . '/../sql/conexion/conexion.php';

try {
    $stmt = $conn->prepare(
        'SELECT id, nombre, apellidos, email, password_hash, rol
         FROM usuaris
         WHERE nombre = :nombre OR email = :email
         LIMIT 1'
    );
    $stmt->execute(['nombre' => $username, 'email' => $username]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $exception) {
    error_log('proc_login.php: ' . $exception->getMessage());
    irA($paginaError);
}

if (!$user || !$user['password_hash'] || !password_verify($password, $user['password_hash'])) {
    irA($paginaError);
}

session_regenerate_id(true);
$_SESSION['user_id'] = (int) $user['id'];
$_SESSION['user_role'] = $user['rol'];
$_SESSION['user_name'] = $user['nombre'];
$_SESSION['user_full_name'] = $user['nombre'] . ' ' . $user['apellidos'];
$_SESSION['user_email'] = $user['email'];

$pagina = $user['rol'] === 'alumno' ? 'notas.php' : 'bienvenida.php';
irA('../' . $pagina);

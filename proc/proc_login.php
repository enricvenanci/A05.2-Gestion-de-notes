<?php
include '../includes/funciones.php';

session_start();

// El inicio de sesión solo acepta envíos POST del formulario.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    irA('../index.php');
}

$paginaError = '../index.php?error=1';
$username = campoFormulario('username');
$password = (string) filter_input(INPUT_POST, 'password');
if ($username === '' || $password === '') {
    irA($paginaError);
}

include '../sql/conexion/conexion.php';

try {
    // El mismo valor puede coincidir con el nombre de usuario o con el correo.
    $stmt = $conn->prepare(
        'SELECT id, nombre, apellidos, email, password_hash, rol
         FROM usuaris
         WHERE nombre = :nombre OR email = :email
         LIMIT 1'
    );
    $stmt->execute(['nombre' => $username, 'email' => $username]);
    $user = $stmt->fetch();
} catch (PDOException $exception) {
    error_log('proc_login.php: ' . $exception->getMessage());
    irA($paginaError);
}

if (!$user || !$user['password_hash'] || !password_verify($password, $user['password_hash'])) {
    irA($paginaError);
}

// Renueva el identificador de sesión antes de guardar la identidad autenticada.
session_regenerate_id(true);
$_SESSION['user_id'] = (int) $user['id'];
$_SESSION['user_role'] = $user['rol'];
$_SESSION['user_name'] = $user['nombre'];
$_SESSION['user_full_name'] = $user['nombre'] . ' ' . $user['apellidos'];

$pagina = $user['rol'] === 'alumno' ? 'notas.php' : 'bienvenida.php';
irA('../' . $pagina);

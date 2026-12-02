<?php
session_start();

// Solo el administrador puede crear, modificar o eliminar alumnos.
if (!isset($_SESSION['user_id'], $_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    http_response_code(403);
    exit('Acceso denegado.');
}

// Este proceso solo acepta formularios enviados por POST.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../pages/alumnos.php?estado=datos_invalidos');
    exit;
}

// Comprueba el token CSRF para evitar envíos falsificados.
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

function volverAlumnos(string $estado): void
{
    header('Location: ../pages/alumnos.php?estado=' . rawurlencode($estado));
    exit;
}

// Limpia los campos de texto recibidos por el formulario.
function campoAlumno(string $campo): ?string
{
    if (isset($_POST[$campo]) && is_string($_POST[$campo])) {
        return trim($_POST[$campo]);
    }
    return null;
}

$accion = campoAlumno('accion');

if (!in_array($accion, ['crear', 'actualizar', 'eliminar'], true)) {
    volverAlumnos('datos_invalidos');
}

$id = false;
if (isset($_POST['id']) && is_string($_POST['id'])) {
    $id = filter_var($_POST['id'], FILTER_VALIDATE_INT);
}

// Eliminación segura: primero se borran las matrículas y después el alumno.
if ($accion === 'eliminar') {
    if ($id === false || $id <= 0) {
        volverAlumnos('datos_invalidos');
    }

    try {
        $existeStmt = $conn->prepare("SELECT id FROM usuaris WHERE id = :id AND rol = 'alumno'");
        $existeStmt->execute(['id' => $id]);
        if (!$existeStmt->fetchColumn()) {
            volverAlumnos('no_encontrado');
        }

        $conn->beginTransaction();

        // Esta operación evita que quede una matrícula sin alumno asociado.
        $matriculaStmt = $conn->prepare('DELETE FROM matriculas WHERE alumno_id = :id');
        $matriculaStmt->execute(['id' => $id]);

        // Solo elimina usuarios con el rol de alumno.
        $alumnoStmt = $conn->prepare("DELETE FROM usuaris WHERE id = :id AND rol = 'alumno'");
        $alumnoStmt->execute(['id' => $id]);

        $conn->commit();
    } catch (PDOException $exception) {
        if ($conn->inTransaction()) {
            $conn->rollBack();
        }
        error_log('proc/proc_alumnos.php delete: ' . $exception->getMessage());
        volverAlumnos('error');
    }

    volverAlumnos('eliminado');
}

$nombre = campoAlumno('nombre');
$apellidos = campoAlumno('apellidos');
$email = campoAlumno('email');
$password = '';
if (isset($_POST['password']) && is_string($_POST['password'])) {
    $password = $_POST['password'];
}

if ($nombre === null) {
    volverAlumnos('datos_invalidos');
}
if ($apellidos === null) {
    volverAlumnos('datos_invalidos');
}
if ($email === null) {
    volverAlumnos('datos_invalidos');
}
if ($nombre === '') {
    volverAlumnos('datos_invalidos');
}
if (mb_strlen($nombre, 'UTF-8') > 50) {
    volverAlumnos('datos_invalidos');
}
if (strpbrk($nombre, '0123456789') !== false) {
    volverAlumnos('datos_invalidos');
}
if ($apellidos === '') {
    volverAlumnos('datos_invalidos');
}
if (mb_strlen($apellidos, 'UTF-8') > 100) {
    volverAlumnos('datos_invalidos');
}
if (strpbrk($apellidos, '0123456789') !== false) {
    volverAlumnos('datos_invalidos');
}
if (mb_strlen($email, 'UTF-8') > 100) {
    volverAlumnos('datos_invalidos');
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    volverAlumnos('datos_invalidos');
}
if ($accion === 'crear' && mb_strlen($password, 'UTF-8') < 8) {
    volverAlumnos('datos_invalidos');
}
if ($accion === 'actualizar' && $password !== '' && mb_strlen($password, 'UTF-8') < 8) {
    volverAlumnos('datos_invalidos');
}

$asignaturas = [];
if (isset($_POST['asignaturas']) && is_array($_POST['asignaturas'])) {
    $asignaturas = $_POST['asignaturas'];
}

if (!$asignaturas) {
    volverAlumnos('datos_invalidos');
}

// Convierte los IDs recibidos a enteros y elimina duplicados.
$asignaturasValidadas = [];
foreach ($asignaturas as $asignatura) {
    $valor = filter_var((string) $asignatura, FILTER_VALIDATE_INT);
    if ($valor === false || $valor <= 0) {
        volverAlumnos('datos_invalidos');
    }
    $asignaturasValidadas[(int) $valor] = true;
}

try {
    // Todas las operaciones se realizan en la promoción actual.
    $promocionStmt = $conn->prepare(
        'SELECT id FROM promociones WHERE actual = 1 LIMIT 1'
    );
    $promocionStmt->execute();
    $promocion = $promocionStmt->fetch(PDO::FETCH_ASSOC);
    if (!$promocion) {
        volverAlumnos('datos_invalidos');
    }

    $promocionId = (int) $promocion['id'];

    // Comprueba que cada asignatura enviada exista en la base de datos.
    $marcadores = [];
    $parametrosAsignaturas = [];
    foreach (array_keys($asignaturasValidadas) as $indice => $asignaturaId) {
        $marcador = ':asignatura' . $indice;
        $marcadores[] = $marcador;
        $parametrosAsignaturas[$marcador] = $asignaturaId;
    }
    $asignaturaStmt = $conn->prepare(
        'SELECT id FROM asignaturas WHERE id IN (' . implode(', ', $marcadores) . ')'
    );
    $asignaturaStmt->execute($parametrosAsignaturas);
    $asignaturasExistentes = [];
    foreach ($asignaturaStmt->fetchAll(PDO::FETCH_ASSOC) as $fila) {
        $asignaturasExistentes[(int) $fila['id']] = true;
    }
    if (count($asignaturasExistentes) !== count($asignaturasValidadas)) {
        volverAlumnos('datos_invalidos');
    }

    $conn->beginTransaction();

    // Crear: añade el usuario con el rol alumno.
    if ($accion === 'crear') {
        $alumnoStmt = $conn->prepare(
            'INSERT INTO usuaris (nombre, apellidos, email, password_hash, rol)
             VALUES (:nombre, :apellidos, :email, :password_hash, :rol)'
        );
        $alumnoStmt->execute([
            'nombre' => $nombre,
            'apellidos' => $apellidos,
            'email' => $email,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'rol' => 'alumno',
        ]);
        $alumnoId = (int) $conn->lastInsertId();
    } else {
        // Modificar: conserva la contraseña si el campo se deja vacío.
        if ($id === false || $id <= 0) {
            $conn->rollBack();
            volverAlumnos('datos_invalidos');
        }

        $existeStmt = $conn->prepare("SELECT id FROM usuaris WHERE id = :id AND rol = 'alumno'");
        $existeStmt->execute(['id' => $id]);
        if (!$existeStmt->fetchColumn()) {
            $conn->rollBack();
            volverAlumnos('no_encontrado');
        }
        $alumnoId = $id;

        $parametros = [
            'nombre' => $nombre,
            'apellidos' => $apellidos,
            'email' => $email,
            'id' => $alumnoId,
        ];
        if ($password !== '') {
            $parametros['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
            $sql = 'UPDATE usuaris
                    SET nombre = :nombre, apellidos = :apellidos, email = :email,
                        password_hash = :password_hash
                    WHERE id = :id AND rol = "alumno"';
        } else {
            $sql = 'UPDATE usuaris
                    SET nombre = :nombre, apellidos = :apellidos, email = :email
                    WHERE id = :id AND rol = "alumno"';
        }
        $alumnoStmt = $conn->prepare($sql);
        $alumnoStmt->execute($parametros);
    }

    // Consulta las matrículas actuales para comparar con las seleccionadas.
    $matriculaStmt = $conn->prepare(
        'SELECT asignatura_id
         FROM matriculas
         WHERE alumno_id = :alumno AND promocion_id = :promocion'
    );
    $matriculaStmt->execute([
        'alumno' => $alumnoId,
        'promocion' => $promocionId,
    ]);
    $matriculasActuales = [];
    foreach ($matriculaStmt->fetchAll(PDO::FETCH_ASSOC) as $matricula) {
        $matriculasActuales[(int) $matricula['asignatura_id']] = true;
    }

    // Desmatricula las asignaturas que ya no están seleccionadas.
    $deleteMatriculaStmt = $conn->prepare(
        'DELETE FROM matriculas
         WHERE alumno_id = :alumno AND promocion_id = :promocion AND asignatura_id = :asignatura'
    );
    foreach (array_keys($matriculasActuales) as $asignaturaId) {
        if (!isset($asignaturasValidadas[$asignaturaId])) {
            $deleteMatriculaStmt->execute([
                'alumno' => $alumnoId,
                'promocion' => $promocionId,
                'asignatura' => $asignaturaId,
            ]);
        }
    }

    // Inserta las nuevas matrículas sin nota inicial.
    $insertMatriculaStmt = $conn->prepare(
        'INSERT INTO matriculas (alumno_id, asignatura_id, promocion_id, nota)
         VALUES (:alumno, :asignatura, :promocion, NULL)'
    );
    foreach (array_keys($asignaturasValidadas) as $asignaturaId) {
        if (!isset($matriculasActuales[$asignaturaId])) {
            $insertMatriculaStmt->execute([
                'alumno' => $alumnoId,
                'asignatura' => $asignaturaId,
                'promocion' => $promocionId,
            ]);
        }
    }

    // Confirma todos los cambios únicamente si no hubo errores.
    $conn->commit();
} catch (PDOException $exception) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    if (isset($exception->errorInfo[1]) && $exception->errorInfo[1] === 1062) {
        volverAlumnos('email_duplicado');
    }
    error_log('proc/proc_alumnos.php: ' . $exception->getMessage());
    volverAlumnos('error');
}

if ($accion === 'crear') {
    volverAlumnos('creado');
}
volverAlumnos('actualizado');

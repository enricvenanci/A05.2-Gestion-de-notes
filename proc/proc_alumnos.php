<?php
include '../includes/funciones.php';

session_start();

if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') !== 'admin') {
    exit('Solo los administradores pueden gestionar alumnos.');
}

// Rechaza formularios que no procedan de una sesión con un token vigente.
if (
    !isset($_POST['comprobacion_formulario'], $_SESSION['comprobacion_formulario'])
    || !is_string($_POST['comprobacion_formulario'])
    || !is_string($_SESSION['comprobacion_formulario'])
    || !hash_equals($_SESSION['comprobacion_formulario'], $_POST['comprobacion_formulario'])
) {
    http_response_code(403);
    exit('Solicitud no válida.');
}

/** Regresa al listado con el resultado de la operación. */
function volverAlumnos(string $estado): never
{
    irA('../pages/alumnos.php?estado=' . $estado);
}

/** Bloquea y verifica que el registro siga siendo un alumno antes de editarlo o borrarlo. */
function comprobarAlumno(PDO $conn, int $alumnoId): void
{
    $consulta = $conn->prepare("SELECT id FROM usuaris WHERE id = ? AND rol = 'alumno' FOR UPDATE");
    $consulta->execute([$alumnoId]);
    if (!$consulta->fetchColumn()) {
        $conn->rollBack();
        volverAlumnos('no_encontrado');
    }
}

$accion = campoFormulario('accion');
$crear = $accion === 'crear';
$alumnoId = (int) filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

// Limita las operaciones aceptadas y exige un identificador en las acciones existentes.
if (!in_array($accion, ['crear', 'actualizar', 'eliminar'], true) || (!$crear && $alumnoId < 1)) {
    volverAlumnos('datos_invalidos');
}

include '../sql/conexion/conexion.php';

try {
    if ($accion === 'eliminar') {
        $conn->beginTransaction();
        comprobarAlumno($conn, $alumnoId);
        $conn->prepare('DELETE FROM matriculas WHERE alumno_id = ?')->execute([$alumnoId]);
        $conn->prepare('DELETE FROM usuaris WHERE id = ?')->execute([$alumnoId]);
        $conn->commit();
        volverAlumnos('eliminado');
    }

    $nombre = campoFormulario('nombre');
    $apellidos = campoFormulario('apellidos');
    $email = campoFormulario('email');
    $clave = $_POST['password'] ?? '';
    $asignaturas = $_POST['asignaturas'] ?? [];

    if (
        $nombre === '' || mb_strlen($nombre) > 50 || preg_match('/[0-9]/', $nombre)
        || $apellidos === '' || mb_strlen($apellidos) > 100 || preg_match('/[0-9]/', $apellidos)
        || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 100
        || !is_string($clave) || str_contains($clave, "\0")
        || (($crear || $clave !== '') && mb_strlen($clave) < 8)
        || !is_array($asignaturas) || !$asignaturas
    ) {
        volverAlumnos('datos_invalidos');
    }

    $promocionId = $conn->query('SELECT id FROM promociones WHERE actual = 1 LIMIT 1')->fetchColumn();
    if (!$promocionId) {
        volverAlumnos('datos_invalidos');
    }

    $asignaturasValidas = $conn->query('SELECT id FROM asignaturas')->fetchAll(PDO::FETCH_COLUMN);
    $seleccionadas = [];
    foreach ($asignaturas as $asignatura) {
        $asignaturaId = filter_var($asignatura, FILTER_VALIDATE_INT);
        if ($asignaturaId === false || $asignaturaId < 1 || !in_array($asignaturaId, $asignaturasValidas)) {
            volverAlumnos('datos_invalidos');
        }
        $seleccionadas[] = $asignaturaId;
    }
    $seleccionadas = array_unique($seleccionadas);
    $hash = $clave === '' ? null : password_hash($clave, PASSWORD_DEFAULT);

    // La cuenta y sus matrículas se modifican en una única transacción.
    $conn->beginTransaction();

    if ($crear) {
        $consulta = $conn->prepare("INSERT INTO usuaris (nombre, apellidos, email, password_hash, rol)
                                    VALUES (?, ?, ?, ?, 'alumno')");
        $consulta->execute([$nombre, $apellidos, $email, $hash]);
        $alumnoId = (int) $conn->lastInsertId();
    } else {
        comprobarAlumno($conn, $alumnoId);
        $consulta = $conn->prepare('UPDATE usuaris SET nombre = ?, apellidos = ?, email = ?,
                                    password_hash = IFNULL(?, password_hash) WHERE id = ?');
        $consulta->execute([$nombre, $apellidos, $email, $hash, $alumnoId]);
    }

    // Conserva las matrículas que siguen seleccionadas para mantener sus notas.
    $consulta = $conn->prepare('SELECT asignatura_id FROM matriculas WHERE alumno_id = ? AND promocion_id = ?');
    $consulta->execute([$alumnoId, $promocionId]);
    $actuales = $consulta->fetchAll(PDO::FETCH_COLUMN);

    $borrar = $conn->prepare('DELETE FROM matriculas WHERE alumno_id = ? AND promocion_id = ? AND asignatura_id = ?');
    foreach (array_diff($actuales, $seleccionadas) as $asignaturaId) {
        $borrar->execute([$alumnoId, $promocionId, $asignaturaId]);
    }

    $insertar = $conn->prepare('INSERT INTO matriculas (alumno_id, promocion_id, asignatura_id) VALUES (?, ?, ?)');
    foreach (array_diff($seleccionadas, $actuales) as $asignaturaId) {
        $insertar->execute([$alumnoId, $promocionId, $asignaturaId]);
    }

    $conn->commit();
} catch (PDOException $error) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    if (($error->errorInfo[1] ?? null) === 1062) {
        volverAlumnos('email_duplicado');
    }
    error_log($error->getMessage());
    volverAlumnos('error');
}

volverAlumnos($crear ? 'creado' : 'actualizado');
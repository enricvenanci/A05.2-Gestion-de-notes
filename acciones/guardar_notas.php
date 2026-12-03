<?php
include '../includes/funciones.php';

session_start();

if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') !== 'profesor') {
    irA('../index.php?error=1');
}

// El formulario solo puede guardar cambios si conserva el token asociado a la sesión.
if (
    !isset($_POST['comprobacion_formulario'], $_SESSION['comprobacion_formulario'])
    || !is_string($_POST['comprobacion_formulario'])
    || !is_string($_SESSION['comprobacion_formulario'])
    || !hash_equals($_SESSION['comprobacion_formulario'], $_POST['comprobacion_formulario'])
) {
    http_response_code(403);
    exit('Solicitud no válida.');
}

/** Vuelve al formulario mostrando un código de error y, si procede, la asignatura. */
function volverANotas(int $codigo, int $asignatura = 0): never
{
    $url = '../pages/introducir_notas.php?error=' . $codigo;
    if ($asignatura > 0) {
        $url .= '&asignatura=' . $asignatura;
    }
    irA($url);
}

$asignaturaId = (int) filter_input(INPUT_POST, 'asignatura_id', FILTER_VALIDATE_INT);
$notas = $_POST['notas'] ?? [];
if ($asignaturaId < 1 || !is_array($notas) || !$notas) {
    volverANotas(1, $asignaturaId);
}

include '../sql/conexion/conexion.php';

try {
    // Comprueba en el servidor que la asignatura pertenece al profesor autenticado.
    $consulta = $conn->prepare(
        "SELECT ap.asignatura_id FROM asignatura_profesor ap
         INNER JOIN usuaris u ON u.id = ap.profesor_id
         WHERE ap.profesor_id = ? AND ap.asignatura_id = ? AND u.rol = 'profesor'"
    );
    $consulta->execute([$_SESSION['user_id'], $asignaturaId]);
    if (!$consulta->fetchColumn()) {
        volverANotas(2, $asignaturaId);
    }

    $promocionId = $conn->query('SELECT id FROM promociones WHERE actual = 1 LIMIT 1')->fetchColumn();
    if (!$promocionId) {
        volverANotas(3, $asignaturaId);
    }

    $consulta = $conn->prepare(
        "SELECT m.alumno_id, m.id FROM matriculas m
         INNER JOIN usuaris u ON u.id = m.alumno_id
         WHERE m.asignatura_id = ? AND m.promocion_id = ? AND u.rol = 'alumno'"
    );
    $consulta->execute([$asignaturaId, $promocionId]);
    $matriculas = $consulta->fetchAll(PDO::FETCH_KEY_PAIR);

    // Solo se aceptan notas para matrículas de alumnos de la promoción actual.
    $notasValidadas = [];
    foreach ($notas as $alumnoId => $nota) {
        $alumnoId = filter_var($alumnoId, FILTER_VALIDATE_INT);
        if (!$alumnoId || !isset($matriculas[$alumnoId]) || !is_string($nota)) {
            volverANotas(1, $asignaturaId);
        }

        $nota = trim($nota);
        // Las notas van de 0 a 10, con un máximo de dos decimales.
        if ($nota !== '' && !preg_match('/^(10(\.0{1,2})?|[0-9](\.\d{1,2})?)$/', $nota)) {
            volverANotas(1, $asignaturaId);
        }
        $notasValidadas[$matriculas[$alumnoId]] = $nota === '' ? null : $nota;
    }

    // Todas las notas se guardan juntas para evitar actualizaciones parciales.
    $conn->beginTransaction();
    $consulta = $conn->prepare('UPDATE matriculas SET nota = ? WHERE id = ?');
    foreach ($notasValidadas as $matriculaId => $nota) {
        $consulta->execute([$nota, $matriculaId]);
    }
    $conn->commit();
} catch (PDOException $error) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    error_log($error->getMessage());
    volverANotas(4, $asignaturaId);
}

irA('../pages/introducir_notas.php?asignatura=' . $asignaturaId . '&ok=1');

<?php
session_start();

if (!isset($_SESSION['user_id'], $_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    http_response_code(403);
    exit('Acceso denegado.');
}

require_once __DIR__ . '/../sql/conexion/conexion.php';

if (!isset($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$alumno = null;
$matriculas = [];
$alumnoId = 0;

if (isset($_GET['id']) && is_string($_GET['id'])) {
    $valorId = filter_var($_GET['id'], FILTER_VALIDATE_INT);
    if ($valorId !== false && $valorId > 0) {
        $alumnoId = $valorId;
    }
}

try {
    $promocionStmt = $conn->prepare(
        'SELECT id, nombre FROM promociones WHERE actual = 1 LIMIT 1'
    );
    $promocionStmt->execute();
    $promocion = $promocionStmt->fetch(PDO::FETCH_ASSOC);

    $asignaturasStmt = $conn->prepare(
        'SELECT a.id, a.nombre, c.nombre AS ciclo, n.nombre AS curso
         FROM asignaturas a
         INNER JOIN ciclos c ON c.id = a.ciclo_id
         INNER JOIN niveles n ON n.id = a.nivel_id
         ORDER BY c.nombre, n.id, a.nombre'
    );
    $asignaturasStmt->execute();
    $asignaturas = $asignaturasStmt->fetchAll(PDO::FETCH_ASSOC);

    if ($alumnoId > 0) {
        $alumnoStmt = $conn->prepare(
            "SELECT id, nombre, apellidos, email
             FROM usuaris
             WHERE id = :id AND rol = 'alumno'
             LIMIT 1"
        );
        $alumnoStmt->execute(['id' => $alumnoId]);
        $alumno = $alumnoStmt->fetch(PDO::FETCH_ASSOC);

        if (!$alumno) {
            header('Location: alumnos.php?estado=no_encontrado');
            exit;
        }

        if ($promocion) {
            $matriculaStmt = $conn->prepare(
                'SELECT asignatura_id
                 FROM matriculas
                 WHERE alumno_id = :alumno AND promocion_id = :promocion'
            );
            $matriculaStmt->execute([
                'alumno' => $alumnoId,
                'promocion' => (int) $promocion['id'],
            ]);
            foreach ($matriculaStmt->fetchAll(PDO::FETCH_ASSOC) as $matricula) {
                $matriculas[(int) $matricula['asignatura_id']] = true;
            }
        }
    }
} catch (PDOException $exception) {
    error_log('pages/alumno_form.php: ' . $exception->getMessage());
    http_response_code(500);
    exit('No se pudo cargar el formulario.');
}

function eForm(?string $valor): string
{
    if ($valor === null) {
        $valor = '';
    }
    return htmlspecialchars($valor, ENT_QUOTES, 'UTF-8');
}

$tituloFormulario = 'Crear alumno';
$textoBoton = 'Crear alumno';
$accionFormulario = 'crear';
$passwordObligatoria = true;
$nombreAlumno = '';
$apellidosAlumno = '';
$emailAlumno = '';
$nombreUsuario = '';
if (isset($_SESSION['user_full_name'])) {
    $nombreUsuario = $_SESSION['user_full_name'];
} elseif (isset($_SESSION['user_name'])) {
    $nombreUsuario = $_SESSION['user_name'];
}
if ($alumno) {
    $tituloFormulario = 'Modificar alumno';
    $textoBoton = 'Guardar cambios';
    $accionFormulario = 'actualizar';
    $passwordObligatoria = false;
    $nombreAlumno = $alumno['nombre'];
    $apellidosAlumno = $alumno['apellidos'];
    $emailAlumno = $alumno['email'];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= eForm($tituloFormulario) ?></title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <div class="app">
        <aside class="sidebar">
            <div class="sidebar__brand">
                <img class="sidebar__logo" src="../img/logo_gestion_nota.png" alt="Logo del Colegio Internacional San Miguel Arcángel">
                <p class="sidebar__name">Colegio Internacional<br>San Miguel Arcángel</p>
            </div>
            <a class="sidebar__logout" href="../logout.php">Cerrar sesión</a>
        </aside>

        <div class="main">
            <header class="topbar">
                <a href="alumnos.php">&larr; Volver a alumnos</a>
                <span class="user-pill"><?= eForm($nombreUsuario) ?></span>
            </header>

            <div class="page-header">
                <div class="page-icon" aria-hidden="true">&#9670;</div>
                <div>
                    <h1 class="page-title"><?= eForm($tituloFormulario) ?></h1>
                    <p class="page-subtitle">Completa los datos e inscribe al alumno en asignaturas.</p>
                </div>
            </div>

            <?php if (!$promocion): ?>
                <div class="msg error" role="alert">No hay una promoción actual configurada.</div>
            <?php else: ?>
                <section class="card">
                    <form id="form-alumno" method="post" action="../proc/proc_alumnos.php">
                        <input type="hidden" name="csrf_token" value="<?= eForm($_SESSION['csrf_token']) ?>">
                        <input type="hidden" name="accion" value="<?= eForm($accionFormulario) ?>">
                        <?php if ($alumno): ?>
                            <input type="hidden" name="id" value="<?= (int) $alumno['id'] ?>">
                        <?php endif; ?>

                        <div class="user-form-grid">
                            <div class="field">
                                <label for="alumno-nombre">Nombre</label>
                                <input class="input" type="text" id="alumno-nombre" name="nombre" maxlength="50" required value="<?= eForm($nombreAlumno) ?>">
                                <span id="error-alumno-nombre"></span>
                            </div>
                            <div class="field">
                                <label for="alumno-apellidos">Apellidos</label>
                                <input class="input" type="text" id="alumno-apellidos" name="apellidos" maxlength="100" required value="<?= eForm($apellidosAlumno) ?>">
                                <span id="error-alumno-apellidos"></span>
                            </div>
                            <div class="field">
                                <label for="alumno-email">Correo electrónico</label>
                                <input class="input" type="email" id="alumno-email" name="email" maxlength="100" required value="<?= eForm($emailAlumno) ?>">
                                <span id="error-alumno-email"></span>
                            </div>
                            <div class="field">
                                <label for="alumno-password">
                                    <?php if ($passwordObligatoria): ?>
                                        Contraseña inicial
                                    <?php else: ?>
                                        Nueva contraseña (opcional)
                                    <?php endif; ?>
                                </label>
                                <input class="input" type="password" id="alumno-password" name="password" minlength="8" <?php if ($passwordObligatoria): ?>required<?php endif; ?> autocomplete="new-password">
                                <span id="error-alumno-password"></span>
                            </div>
                        </div>

                        <div class="field" style="margin-top: 18px;">
                            <label>Asignaturas de la promoción <?= eForm($promocion['nombre']) ?></label>
                            <span id="error-alumno-asignaturas"></span>
                            <div class="subject-list">
                                <?php foreach ($asignaturas as $asignatura): ?>
                                    <?php
                                    $checked = false;
                                    if (isset($matriculas[(int) $asignatura['id']])) {
                                        $checked = true;
                                    }
                                    ?>
                                    <label>
                                        <input type="checkbox" name="asignaturas[]" value="<?= (int) $asignatura['id'] ?>" <?php if ($checked): ?>checked<?php endif; ?>>
                                        <?= eForm($asignatura['ciclo'] . ' · ' . $asignatura['curso'] . ' · ' . $asignatura['nombre']) ?>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div class="user-form-actions">
                            <button class="btn-primary" type="submit"><?= eForm($textoBoton) ?></button>
                        </div>
                    </form>
                </section>
            <?php endif; ?>
        </div>
    </div>
    <script src="../javascript/validacion.js"></script>
</body>
</html>

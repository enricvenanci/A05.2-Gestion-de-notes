<?php
include '../includes/funciones.php';

session_start();
$rutaInicio = '../';

if (!isset($_SESSION['user_id'], $_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    exit('Acceso denegado.');
}

if (!isset($_SESSION['comprobacion_formulario']) || !is_string($_SESSION['comprobacion_formulario'])) {
    $_SESSION['comprobacion_formulario'] = bin2hex(random_bytes(32));
}

include '../sql/conexion/conexion.php';

$alumno = null;
$matriculas = [];
$alumnoId = (int) filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

try {
    // Las nuevas matrículas se crean siempre para la promoción marcada como actual.
    $promocion = $conn->query('SELECT id, nombre FROM promociones WHERE actual = 1 LIMIT 1')->fetch();

    $asignaturas = $conn->query(
        'SELECT a.id, a.nombre, c.nombre AS ciclo, n.nombre AS curso
         FROM asignaturas a
         INNER JOIN ciclos c ON c.id = a.ciclo_id
         INNER JOIN niveles n ON n.id = a.nivel_id
         ORDER BY c.nombre, n.id, a.nombre'
    )->fetchAll();

    // Si hay ID, se carga el alumno y las matrículas de la promoción actual
    // para rellenar el formulario de edición.
    if ($alumnoId > 0) {
        $consulta = $conn->prepare("SELECT id, nombre, apellidos, email FROM usuaris WHERE id = ? AND rol = 'alumno'");
        $consulta->execute([$alumnoId]);
        $alumno = $consulta->fetch();

        if (!$alumno) {
            irA('alumnos.php?estado=no_encontrado');
        }

        if ($promocion) {
            $consulta = $conn->prepare('SELECT asignatura_id FROM matriculas WHERE alumno_id = ? AND promocion_id = ?');
            $consulta->execute([$alumnoId, $promocion['id']]);
            $matriculas = $consulta->fetchAll(PDO::FETCH_COLUMN);
        }
    }
} catch (PDOException $exception) {
    error_log('pages/alumno_form.php: ' . $exception->getMessage());
    exit('No se pudo cargar el formulario.');
}

$tituloPagina = $alumno ? 'Modificar alumno' : 'Crear alumno';
include '../includes/cabecera.php';
?>
    <div class="app">
        <?php include '../includes/barra.php'; ?>

        <div class="main">
            <header class="topbar">
                <a class="topbar-link" href="alumnos.php">&larr; Volver a alumnos</a>
                <?php if ($alumno) { ?>
                    <a class="topbar-link" href="../editar_usuario.php?id=<?= (int) $alumno['id'] ?>">Modificar rol y datos de usuario</a>
                <?php } ?>
                <span class="user-pill"><?= escapar($_SESSION['user_full_name'] ?? $_SESSION['user_name'] ?? '') ?></span>
            </header>

            <div class="page-header">
                <div class="page-icon" aria-hidden="true">&#9670;</div>
                <div>
                    <h1 class="page-title"><?= $alumno ? 'Modificar alumno' : 'Crear alumno' ?></h1>
                    <p class="page-subtitle">Completa los datos e inscribe al alumno en asignaturas.</p>
                </div>
            </div>

            <?php if (!$promocion) { ?>
                <div class="msg error" role="alert">No hay una promoción actual configurada.</div>
            <?php } else { ?>
                <section class="card">
                    <form id="form-alumno" method="post" action="../proc/proc_alumnos.php" onsubmit="return validarAlumno()">
                        <input type="hidden" name="comprobacion_formulario" value="<?= escapar($_SESSION['comprobacion_formulario']) ?>">
                        <input type="hidden" name="accion" value="<?= $alumno ? 'actualizar' : 'crear' ?>">
                        <?php if ($alumno) { ?>
                            <input type="hidden" name="id" value="<?= (int) $alumno['id'] ?>">
                        <?php } ?>

                        <div class="user-form-grid">
                            <div class="field">
                                <label class="field-label" for="alumno-nombre">Nombre</label>
                                <input class="input" type="text" id="alumno-nombre" name="nombre" maxlength="50" value="<?= escapar($alumno['nombre'] ?? '') ?>" onblur="comprobarNombreAlumno(this.id)">
                                <span class="field-error" id="error-alumno-nombre"></span>
                            </div>
                            <div class="field">
                                <label class="field-label" for="alumno-apellidos">Apellidos</label>
                                <input class="input" type="text" id="alumno-apellidos" name="apellidos" maxlength="100" value="<?= escapar($alumno['apellidos'] ?? '') ?>" onblur="comprobarNombreAlumno(this.id)">
                                <span class="field-error" id="error-alumno-apellidos"></span>
                            </div>
                            <div class="field">
                                <label class="field-label" for="alumno-email">Correo electrónico</label>
                                <input class="input" type="email" id="alumno-email" name="email" maxlength="100" value="<?= escapar($alumno['email'] ?? '') ?>" onblur="comprobarEmailAlumno()">
                                <span class="field-error" id="error-alumno-email"></span>
                            </div>
                            <div class="field">
                                <label class="field-label" for="alumno-password"><?= $alumno ? 'Nueva contraseña (opcional)' : 'Contraseña inicial' ?></label>
                                <input class="input" type="password" id="alumno-password" name="password" minlength="8" autocomplete="new-password" onblur="comprobarPasswordAlumno()">
                                <span class="field-error" id="error-alumno-password"></span>
                            </div>
                        </div>

                        <div class="field subject-field">
                            <label class="field-label">Asignaturas de la promoción <?= escapar($promocion['nombre']) ?></label>
                            <span class="field-error" id="error-alumno-asignaturas"></span>
                            <div class="subject-list">
                                <?php foreach ($asignaturas as $asignatura) { ?>
                                    <?php $checked = in_array($asignatura['id'], $matriculas); ?>
                                    <label class="subject-option">
                                        <input class="subject-checkbox" type="checkbox" name="asignaturas[]" value="<?= (int) $asignatura['id'] ?>" <?= $checked ? 'checked' : '' ?>>
                                        <?= escapar($asignatura['ciclo'] . ' · ' . $asignatura['curso'] . ' · ' . $asignatura['nombre']) ?>
                                    </label>
                                <?php } ?>
                            </div>
                        </div>

                        <div class="user-form-actions">
                            <button class="btn-primary" type="submit"><?= $alumno ? 'Guardar cambios' : 'Crear alumno' ?></button>
                        </div>
                    </form>
                </section>
            <?php } ?>
        </div>
    </div>
    <script src="../assets/javascript/validacion.js?v=<?= filemtime('../assets/javascript/validacion.js') ?>"></script>
</body>
</html>

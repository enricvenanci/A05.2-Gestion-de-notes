<?php
require_once __DIR__ . '/includes/funciones.php';

$error = isset($_GET['error']) && $_GET['error'] === '1'
    ? 'El nombre de usuario o la contraseña no son válidos.'
    : '';

$tituloPagina = 'Iniciar sesión';
require_once __DIR__ . '/includes/cabecera.php';
?>
    <main class="auth-page">

        <div class="auth-brand">
            <img class="auth-brand__logo" src="assets/img/logo_gestion_nota.png" alt="Logo del Colegio Internacional San Miguel Arcángel">
            <h2 class="auth-brand__title">Colegio Internacional San Miguel Arcángel</h2>
            <p class="auth-brand__text">Gestión de notas</p>
        </div>

        <section class="auth-card" aria-label="Inicio de sesión">
            <h1 class="auth-title">Bienvenido de nuevo</h1>
            <?php if ($error !== '') { ?>
                <p class="msg error" role="alert"><?= escapar($error) ?></p>
            <?php } ?>

            <form class="auth-form" method="post" action="proc/proc_login.php" aria-label="Formulario de inicio de sesión">
                <div class="field">
                    <label class="field-label" for="username">Nombre</label>
                    <input class="input" type="text" id="username" name="username" maxlength="100" required onblur="comprobarUsuario()">
                    <span class="field-error" id="error-username"></span>
                </div>

                <div class="field">
                    <label class="field-label" for="password">Contraseña</label>
                    <input class="input" type="password" id="password" name="password" required onblur="comprobarPassword()">
                    <span class="field-error" id="error-password"></span>
                </div>

                <button class="btn-primary btn-block" type="submit" onclick="return validarLogin()">Iniciar sesión <span aria-hidden="true">→</span></button>
            </form>

            <p class="auth-card__foot">
                Solicita al administrador que cree tu cuenta.
            </p>
        </section>

    </main>
    <script src="assets/javascript/validacion.js?v=<?= filemtime(__DIR__ . '/assets/javascript/validacion.js') ?>"></script>
</body>
</html>

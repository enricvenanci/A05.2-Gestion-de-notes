function mostrarError(id, mensaje) {
    document.getElementById(id).classList.toggle('input-error', Boolean(mensaje));
    document.getElementById('error-' + id).textContent = mensaje;
    return mensaje === '';
}

function comprobarUsuario() {
    const nombre = document.getElementById('username').value.trim();
    return mostrarError('username', nombre ? '' : 'Introduce tu nombre.');
}

function comprobarPassword() {
    const clave = document.getElementById('password').value;
    return mostrarError('password', clave ? '' : 'La contraseña es obligatoria.');
}

function validarLogin() {
    const usuarioValido = comprobarUsuario();
    const claveValida = comprobarPassword();
    return usuarioValido && claveValida;
}

function comprobarNombreAlumno(id) {
    const texto = document.getElementById(id).value.trim();
    if (texto.length < 2) {
        return mostrarError(id, 'Introduce al menos 2 letras.');
    }
    if (/[0-9]/.test(texto)) {
        return mostrarError(id, 'Este campo no puede contener números.');
    }
    return mostrarError(id, '');
}

function comprobarEmailAlumno() {
    const email = document.getElementById('alumno-email').value.trim();
    const formatoEmail = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;
    return mostrarError('alumno-email', formatoEmail.test(email) ? '' : 'Introduce un correo electrónico válido.');
}

function comprobarPasswordAlumno() {
    const campo = document.getElementById('alumno-password');
    const accion = document.querySelector('#form-alumno input[name="accion"]').value;
    if ((accion === 'crear' || campo.value) && campo.value.length < 8) {
        return mostrarError(campo.id, 'La contraseña debe tener al menos 8 caracteres.');
    }
    return mostrarError(campo.id, '');
}

function comprobarAsignaturasAlumno() {
    const asignatura = document.querySelector('#form-alumno input[name="asignaturas[]"]:checked');
    const aviso = document.getElementById('error-alumno-asignaturas');
    aviso.textContent = asignatura ? '' : 'Selecciona al menos una asignatura.';
    return Boolean(asignatura);
}

function validarAlumno() {
    const nombreValido = comprobarNombreAlumno('alumno-nombre');
    const apellidosValidos = comprobarNombreAlumno('alumno-apellidos');
    const emailValido = comprobarEmailAlumno();
    const claveValida = comprobarPasswordAlumno();
    const asignaturasValidas = comprobarAsignaturasAlumno();
    return nombreValido && apellidosValidos && emailValido && claveValida && asignaturasValidas;
}

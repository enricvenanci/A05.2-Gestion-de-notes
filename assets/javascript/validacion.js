/**
 * Muestra el mensaje de error del campo y devuelve si queda válido.
 *
 * id Identificador del campo y del mensaje asociado.
 * mensaje Mensaje que se mostrará, o cadena vacía si es válido.
 * Si no hay mensaje de error.
 */
function mostrarError(id, mensaje) {
    document.getElementById(id).classList.toggle('input-error', Boolean(mensaje));
    document.getElementById('error-' + id).textContent = mensaje;
    return mensaje === '';
}

/** Si el nombre de usuario no está vacío. devuelve False y se muestra el mensaje*/
function comprobarUsuario() {
    const nombre = document.getElementById('username').value.trim();
    return mostrarError('username', nombre ? '' : 'Introduce tu nombre.');
}

/** Si se ha indicado una contraseña. devuelve False y se muestra el mensaje*/
function comprobarPassword() {
    const clave = document.getElementById('password').value;
    return mostrarError('password', clave ? '' : 'La contraseña es obligatoria.');
}

/** Si todos los campos del formulario de acceso son válidos devuelve true*/
function validarLogin() {
    const usuarioValido = comprobarUsuario();
    const claveValida = comprobarPassword();
    return usuarioValido && claveValida;
}

/**
 * Valida un campo de nombre o apellidos del formulario de alumno.
 *
 * id Identificador del campo que se va a validar.
 * Si el valor cumple las reglas del formulario devuelve true, si no devuelve false y se muestra el mensaje de error.
 */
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

/** Si el correo del alumno tiene un formato válido. devuelve true, si devuelve false muestra el mensaje */
function comprobarEmailAlumno() {
    const email = document.getElementById('alumno-email').value.trim();
    const formatoEmail = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;
    return mostrarError('alumno-email', formatoEmail.test(email) ? '' : 'Introduce un correo electrónico válido.');
}

/**
 * Exige contraseña al crear y solo valida la nueva contraseña al editar.
 *
 * Si la contraseña cumple los requisitos aplicables. devuelve true, si no devuelve false y se muestra el mensaje de error.
 */
function comprobarPasswordAlumno() {
    const campo = document.getElementById('alumno-password');
    const accion = document.querySelector('#form-alumno input[name="accion"]').value;
    if ((accion === 'crear' || campo.value) && campo.value.length < 8) {
        return mostrarError(campo.id, 'La contraseña debe tener al menos 8 caracteres.');
    }
    return mostrarError(campo.id, '');
}

/** Si se ha seleccionado alguna asignatura. devuelve true, si no muestra el mensaje */
function comprobarAsignaturasAlumno() {
    const asignatura = document.querySelector('#form-alumno input[name="asignaturas[]"]:checked');
    const aviso = document.getElementById('error-alumno-asignaturas');
    aviso.textContent = asignatura ? '' : 'Selecciona al menos una asignatura.';
    return Boolean(asignatura);
}

/** Si todos los campos del formulario de alumno son válidos. */
function validarAlumno() {
    const nombreValido = comprobarNombreAlumno('alumno-nombre');
    const apellidosValidos = comprobarNombreAlumno('alumno-apellidos');
    const emailValido = comprobarEmailAlumno();
    const claveValida = comprobarPasswordAlumno();
    const asignaturasValidas = comprobarAsignaturasAlumno();
    return nombreValido && apellidosValidos && emailValido && claveValida && asignaturasValidas;
}

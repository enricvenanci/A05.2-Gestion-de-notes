const formularioUsuario = document.getElementById('form-editar-usuario');
const campos = formularioUsuario.elements;
const selectorUsuario = campos.namedItem('id');
const camposEdicion = formularioUsuario.querySelector('fieldset');
const botonEliminar = formularioUsuario.querySelector('button[value="eliminar"]');

function cargarUsuarioSeleccionado() {
    const opcion = selectorUsuario.selectedOptions[0];

    for (const campo of ['nombre', 'apellidos', 'email', 'rol']) {
        campos[campo].value = opcion.dataset[campo] ?? '';
    }
    campos.password.value = '';

    const hayUsuario = opcion.value !== '';
    const esCuentaPropia = opcion.value === formularioUsuario.dataset.usuarioActual;
    camposEdicion.disabled = !hayUsuario;
    botonEliminar.classList.toggle('oculto', !hayUsuario || esCuentaPropia);
}

cargarUsuarioSeleccionado();

const formularioAcceso = document.getElementById('form-login');
const contrasenaAcceso = document.getElementById('password');
const alternarContrasena = document.getElementById('toggle-pass');
const textoAlternarContrasena = alternarContrasena.querySelector('.acceso-clave-texto');
const botonAcceso = document.getElementById('btn-login');
const etiquetaAcceso = document.getElementById('login-etiqueta');
const textoAcceso = etiquetaAcceso.textContent;
const estadoAcceso = document.getElementById('login-estado');

alternarContrasena.hidden = false;
alternarContrasena.addEventListener('click', () => {
    const mostrar = contrasenaAcceso.type === 'password';
    const accion = mostrar ? 'Ocultar' : 'Mostrar';
    contrasenaAcceso.type = mostrar ? 'text' : 'password';
    textoAlternarContrasena.textContent = accion;
    alternarContrasena.setAttribute('aria-label', accion + ' contraseña');
});

function actualizarEnvioAcceso(enviando) {
    botonAcceso.disabled = enviando;
    etiquetaAcceso.textContent = enviando ? 'Verificando…' : textoAcceso;
    estadoAcceso.textContent = enviando ? 'Verificando credenciales.' : '';
}

formularioAcceso.addEventListener('submit', evento => {
    if (botonAcceso.disabled) {
        evento.preventDefault();
        return;
    }
    actualizarEnvioAcceso(true);
});

// Restablecer el botón si el navegador recupera la página desde el historial.
window.addEventListener('pageshow', evento => {
    if (evento.persisted) actualizarEnvioAcceso(false);
});

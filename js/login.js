/* Interacciones de la pantalla de inicio de sesión. */
(() => {
    const boton = document.getElementById('mostrarContrasenaLogin');
    const campo = document.getElementById('contrasenaLogin');
    if (boton && campo) {
        boton.addEventListener('click', () => {
            const mostrar = campo.type === 'password';
            campo.type = mostrar ? 'text' : 'password';
            boton.textContent = mostrar ? 'Ocultar' : 'Mostrar';
            boton.setAttribute('aria-label', mostrar ? 'Ocultar contraseña' : 'Mostrar contraseña');
        });
    }
    const aviso = document.getElementById('loginAviso');
    if (!aviso) return;
    const mensaje = aviso.dataset.mensaje;
    aviso.remove();
    if (!mensaje) return;
    if (window.Swal) {
        Swal.fire({
            icon: 'error',
            title: 'No se pudo iniciar sesión',
            text: mensaje,
            confirmButtonText: 'Aceptar',
            confirmButtonColor: '#0b2340'
        }).then(() => campo?.focus());
    } else {
        // Alternativa si no se puede cargar SweetAlert2.
        window.alert(mensaje);
        campo?.focus();
    }
})();

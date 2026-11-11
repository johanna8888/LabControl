/**
 * validaciones.js — LabControl
 * Validaciones de archivos y confirmaciones.
 */

/**
 * Valida tipo y tamaño de imágenes antes de enviar el formulario.
 */
function inicializarValidacionArchivos() {
    document.querySelectorAll('input[type="file"]').forEach((campo) => {
        campo.addEventListener('change', () => {
            const archivo = campo.files[0];
            if (!archivo) return;

            const tiposPermitidos = ['image/jpeg', 'image/png', 'image/webp'];
            if (!tiposPermitidos.includes(archivo.type)) {
                alert('Solo se permiten imágenes JPG, PNG o WEBP.');
                campo.value = '';
                return;
            }

            if (archivo.size > 5 * 1024 * 1024) {
                alert('La imagen no puede superar 5 MB.');
                campo.value = '';
            }
        });
    });
}


/**
 * Valida tipo y tamaño de imágenes antes de enviar el formulario.
 */
function inicializarValidacionArchivos() {
    document.querySelectorAll('input[type="file"]').forEach((campo) => {
        campo.addEventListener('change', () => {
            const archivo = campo.files[0];
            if (!archivo) return;

            const tiposPermitidos = ['image/jpeg', 'image/png', 'image/webp'];
            if (!tiposPermitidos.includes(archivo.type)) {
                alert('Solo se permiten imágenes JPG, PNG o WEBP.');
                campo.value = '';
                return;
            }

            if (archivo.size > 5 * 1024 * 1024) {
                alert('La imagen no puede superar 5 MB.');
                campo.value = '';
            }
        });
    });
}

/* =========================================================
   CONFIRMACIONES
   ========================================================= */

function inicializarConfirmaciones() {
    document.querySelectorAll('[data-confirmar]').forEach((elemento) => {
        elemento.addEventListener('click', async (evento) => {
            const mensaje = elemento.dataset.confirmar || '¿Deseas continuar?';
            if (!window.Swal) {
                if (!window.confirm(mensaje)) evento.preventDefault();
                return;
            }
            evento.preventDefault();
            const resultado = await Swal.fire({
                icon: 'warning', title: 'Confirmar acción', text: mensaje,
                showCancelButton: true, confirmButtonText: 'Sí, continuar', cancelButtonText: 'Cancelar',
                confirmButtonColor: '#0b2340'
            });
            if (resultado.isConfirmed) window.location.href = elemento.href;
        });
    });
}

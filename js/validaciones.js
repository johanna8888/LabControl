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
                notificar('warning', 'Formato no permitido', 'Solo se permiten imágenes JPG, PNG o WEBP.');
                campo.value = '';
                return;
            }

            if (archivo.size > 5 * 1024 * 1024) {
                notificar('warning', 'Imagen demasiado grande', 'La imagen no puede superar 5 MB.');
                campo.value = '';
            }
        });
    });
}

/* =========================================================
   CONFIRMACIONES
   ========================================================= */

/**
 * Pide confirmación antes de seguir un enlace o enviar un formulario
 * marcado con data-confirmar. Si el elemento es un botón de envío, se
 * envía su formulario (operaciones por POST con token CSRF).
 */
function inicializarConfirmaciones() {
    /* Delegación: también funciona con filas que se cargan al filtrar. */
    document.addEventListener('click', async (evento) => {
        const elemento = evento.target.closest('[data-confirmar]');
        if (!elemento) return;

        const mensaje = elemento.dataset.confirmar || '¿Deseas continuar?';
        const formulario = elemento.form || null;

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

        if (!resultado.isConfirmed) return;

        /* La acción ya se confirmó: no se vuelve a preguntar por cambios sin guardar. */
        window.labcontrolDescartarCambios?.();

        if (formulario) {
            elemento.disabled = true;
            formulario.submit();
        } else if (elemento.href) {
            window.location.href = elemento.href;
        }
    });
}

/**
 * Evita envíos duplicados: deshabilita el botón de envío al enviar los
 * formularios marcados con data-evitar-doble-envio.
 */
function inicializarEnvioUnico() {
    document.querySelectorAll('form[data-evitar-doble-envio]').forEach((formulario) => {
        formulario.addEventListener('submit', (evento) => {
            if (formulario.dataset.enviando === '1') {
                evento.preventDefault();
                return;
            }
            formulario.dataset.enviando = '1';
            formulario.querySelectorAll('button[type="submit"]').forEach((boton) => {
                boton.disabled = true;
                boton.dataset.textoOriginal = boton.textContent;
                boton.textContent = 'Procesando...';
            });
        });
    });
}

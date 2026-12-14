/**
 * avisos.js — LabControl
 * Avisos con SweetAlert para todas las acciones y protección contra la
 * pérdida de datos al salir de un formulario con cambios sin guardar.
 */

/* =========================================================
   AVISOS
   ========================================================= */

/**
 * Aviso que el usuario debe cerrar (errores y resultados importantes).
 */
function notificar(icono, titulo, texto) {
    if (!window.Swal) {
        window.alert(`${titulo}\n\n${texto || ''}`);
        return Promise.resolve();
    }
    return Swal.fire({ icon: icono, title: titulo, text: texto, confirmButtonText: 'Aceptar', confirmButtonColor: '#0b2340' });
}

/**
 * Aviso breve en la esquina, para confirmaciones que no interrumpen.
 */
function notificarBreve(icono, texto) {
    if (!window.Swal) return;
    Swal.fire({
        toast: true, backdrop: false, position: 'top-end', icon: icono, title: texto,
        showConfirmButton: false, timer: 3500, timerProgressBar: true
    });
}

/**
 * Los errores que las ventanitas (ubicación, responsable, alta rápida)
 * escriben en su texto de mensaje también se muestran como SweetAlert,
 * para que no pasen desapercibidos.
 */
function inicializarAvisosEnVentanas() {
    document.querySelectorAll('.mensaje-modal-ubicacion').forEach((mensaje) => {
        let ultimo = '';
        const revisar = () => {
            const texto = mensaje.textContent.trim();
            const esError = mensaje.classList.contains('error');
            if (!texto || !esError) {
                ultimo = '';
                return;
            }
            if (texto === ultimo) return;
            ultimo = texto;
            notificar('warning', 'Revisa los datos', texto);
        };
        new MutationObserver(revisar).observe(mensaje, { childList: true, characterData: true, subtree: true, attributes: true, attributeFilter: ['class'] });
    });
}


/* =========================================================
   CAMBIOS SIN GUARDAR
   ========================================================= */

/**
 * Pregunta si se descartan los cambios. Devuelve true si el usuario decide salir.
 */
async function confirmarDescartarCambios() {
    if (!window.Swal) {
        return window.confirm('Tienes cambios sin guardar. ¿Deseas descartarlos y salir?');
    }
    const resultado = await Swal.fire({
        icon: 'warning',
        title: 'Tienes cambios sin guardar',
        text: 'Si sales ahora se perderá lo que capturaste. ¿Qué deseas hacer?',
        showCancelButton: true,
        confirmButtonText: 'Descartar cambios',
        cancelButtonText: 'Seguir registrando',
        confirmButtonColor: '#b42318',
        cancelButtonColor: '#0b2340',
        reverseButtons: true,
        focusCancel: true
    });
    return resultado.isConfirmed;
}

/**
 * Formularios con data-avisar-cambios: si el usuario escribió algo y trata
 * de ir a otro apartado (menú, enlaces, recargar o cerrar la pestaña), se le
 * pregunta si descarta los cambios o sigue registrando.
 * Solo cuentan los cambios hechos por el usuario, no los que hace el sistema
 * al cargar datos.
 */
function inicializarAvisoCambiosSinGuardar() {
    const formularios = Array.from(document.querySelectorAll('form[data-avisar-cambios]'));
    let hayCambios = false;
    let saliendo = false;

    /* La ventana emergente consulta estas funciones antes de cerrarse. */
    window.labcontrolHayCambiosSinGuardar = () => hayCambios && !saliendo;
    window.labcontrolDescartarCambios = () => { saliendo = true; };

    if (!formularios.length) return;

    formularios.forEach((formulario) => {
        const marcar = (evento) => { if (evento.isTrusted) hayCambios = true; };
        formulario.addEventListener('input', marcar);
        formulario.addEventListener('change', marcar);
    });

    /* Un envío que sigue adelante no es una salida con cambios perdidos. */
    document.addEventListener('submit', (evento) => {
        if (!evento.defaultPrevented && formularios.includes(evento.target)) saliendo = true;
    });

    window.addEventListener('beforeunload', (evento) => {
        if (hayCambios && !saliendo) {
            evento.preventDefault();
            evento.returnValue = '';
        }
    });

    document.addEventListener('click', async (evento) => {
        const enlace = evento.target.closest('a[href]');
        if (!enlace || !hayCambios || saliendo) return;
        if (evento.button !== 0 || evento.ctrlKey || evento.metaKey || evento.shiftKey) return;
        /* Los enlaces con su propia confirmación (data-confirmar) o que abren otra
           ventana no salen del formulario sin preguntar. */
        if (enlace.target === '_blank' || enlace.hasAttribute('download') || enlace.hasAttribute('data-popup-url') || enlace.hasAttribute('data-confirmar')) return;
        const href = enlace.getAttribute('href') || '';
        if (href.startsWith('#') || href.startsWith('javascript:')) return;

        evento.preventDefault();
        evento.stopImmediatePropagation();

        if (await confirmarDescartarCambios()) {
            saliendo = true;
            window.location.href = enlace.href;
        }
    }, true);
}

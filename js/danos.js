/**
 * danos.js — LabControl
 * Campos dinámicos de daños y devoluciones.
 */

/**
 * Muestra u oculta los campos de persona según el origen del daño.
 */
function inicializarCamposOrigenDano() {
    const origenReporte = document.getElementById('origenReporte');
    if (!origenReporte) return;

    const camposPersona    = document.querySelectorAll('.campo-persona');
    const campoNombre      = document.getElementById('nombrePersona');
    const campoIdentificador = document.getElementById('identificadorDano');

    const actualizar = () => {
        const requierePersona = origenReporte.value === 'PERSONA';
        camposPersona.forEach((c) => { c.style.display = requierePersona ? 'grid' : 'none'; });
        if (campoNombre)       campoNombre.required       = requierePersona;
        if (campoIdentificador) campoIdentificador.required = requierePersona;
    };

    origenReporte.addEventListener('change', actualizar);
    actualizar();
}


/**
 * Muestra los campos extra de daño al marcar el checkbox en la devolución.
 */
function inicializarCamposDanoDevolucion() {
    const checkbox   = document.getElementById('checkboxDanoDevolucion');
    const camposDano = document.getElementById('camposDanoDevolucion');
    const detalle    = document.getElementById('detalleDanoDevolucion');

    if (!checkbox || !camposDano) return;

    const actualizar = () => {
        const marcado = checkbox.checked;
        camposDano.classList.toggle('visible', marcado);
        if (detalle) detalle.required = marcado;
    };

    checkbox.addEventListener('change', actualizar);
    actualizar();
}

/**
 * traslados.js — LabControl
 * Formulario de asociación/traslado de artículos y corrección de movimientos.
 * Las validaciones de aquí solo orientan al usuario; el servidor vuelve a
 * comprobarlo todo dentro de una transacción.
 */

/* Escapa texto para insertarlo en HTML, incluso dentro de atributos. */
function escaparHtmlTraslado(texto) {
    return String(texto ?? '').replace(/[&<>"']/g, (caracter) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    })[caracter]);
}

function inicializarFormularioTraslado() {
    const formulario = document.getElementById('formTraslado');
    if (!formulario) return;

    const urlUnidades = formulario.dataset.urlUnidades;
    const origenFijo = formulario.dataset.origenFijo ? Number(formulario.dataset.origenFijo) : null;
    const destinoFijo = formulario.dataset.destinoFijo ? Number(formulario.dataset.destinoFijo) : null;

    const selectArticulo = document.getElementById('articuloTraslado');
    const bloqueOrigen = document.getElementById('bloqueOrigenTraslado');
    const bloqueDestino = document.getElementById('bloqueDestinoTraslado');
    const campoOrigen = document.getElementById('origenTraslado');
    const campoDestino = document.getElementById('destinoTraslado');
    const ayuda = document.getElementById('ayudaUnidadesTraslado');
    const grupoIdentificadas = document.getElementById('grupoUnidadesIdentificadas');
    const lista = document.getElementById('listaUnidadesTraslado');
    const grupoCantidad = document.getElementById('grupoCantidadTraslado');
    const inputCantidad = document.getElementById('cantidadTraslado');
    const textoMaximo = document.getElementById('maximoCantidadTraslado');
    const motivo = document.getElementById('motivoTraslado');
    const resumen = document.getElementById('resumenTraslado');
    const botonEnviar = document.getElementById('confirmarTraslado');

    let datosArticulo = null;
    let maximoSinIdentificar = 0;
    let confirmado = false;

    const claveOrigen = (id) => (id === null ? 'sin' : String(id));

    const ubicacionSeleccionada = () => {
        if (!datosArticulo) return null;
        const valor = campoOrigen.value;
        return datosArticulo.ubicaciones.find((ubicacion) => claveOrigen(ubicacion.id) === valor) || null;
    };

    const nombreDestino = () => {
        if (campoDestino.tagName === 'SELECT') {
            return campoDestino.value ? campoDestino.selectedOptions[0].textContent.trim() : '';
        }
        return campoDestino.previousElementSibling?.value || '';
    };

    const unidadesMarcadas = () => Array.from(lista.querySelectorAll('input[name="unidades[]"]:checked'));

    /* Campo visible donde se corrige cada problema (los select con búsqueda
       se ocultan y se usa su campo de texto). */
    const campoVisible = (elemento) => (elemento && elemento.hidden && document.getElementById(`${elemento.id}Buscar`)) || elemento;

    /* Lista de lo que falta, con el campo que hay que corregir. */
    const revisar = () => {
        const origen = ubicacionSeleccionada();
        const marcadas = unidadesMarcadas().length;
        const cantidad = Math.max(0, parseInt(inputCantidad.value, 10) || 0);
        const problemas = [];
        const agregar = (texto, campo) => problemas.push({ texto, campo: campoVisible(campo) });

        if (!datosArticulo) agregar('Selecciona el artículo que deseas mover.', selectArticulo);
        else if (!origen) agregar('Selecciona la ubicación de origen.', campoOrigen);
        if (origen && marcadas + cantidad === 0) {
            agregar('Marca al menos una unidad o escribe cuántas unidades sin identificar quieres mover.', lista.querySelector('input:not(:disabled)') || inputCantidad);
        }
        if (cantidad > maximoSinIdentificar) agregar(`Solo puedes mover hasta ${maximoSinIdentificar} unidad(es) sin identificar.`, inputCantidad);
        if (!campoDestino.value) agregar('Selecciona la ubicación de destino.', campoDestino);
        if (origen && campoDestino.value && claveOrigen(origen.id) === campoDestino.value) agregar('El origen y el destino deben ser diferentes.', campoDestino);
        if ((motivo.value || '').trim().length < 3) agregar('Escribe el motivo del movimiento (al menos 3 caracteres).', motivo);

        return { problemas, total: marcadas + cantidad, origen };
    };

    /* Resumen en vivo: informa, pero los problemas se avisan al pulsar el botón. */
    const actualizarResumen = () => {
        const { problemas, total, origen } = revisar();
        resumen.classList.toggle('incompleto', problemas.length > 0);

        if (problemas.length) {
            resumen.textContent = `Falta completar: ${problemas.length === 1 ? problemas[0].texto : problemas.length + ' datos'}`;
            return null;
        }

        const texto = `Se moverán ${total} unidad(es) de «${datosArticulo.articulo.nombre}» desde «${origen.nombre}» hacia «${nombreDestino()}».`;
        resumen.textContent = texto;
        return texto;
    };

    /* Dibuja las unidades del origen seleccionado. */
    const mostrarUnidadesOrigen = () => {
        lista.innerHTML = '';
        inputCantidad.value = '0';
        const origen = ubicacionSeleccionada();

        if (!origen) {
            grupoIdentificadas.hidden = true;
            grupoCantidad.hidden = true;
            ayuda.textContent = '';
            actualizarResumen();
            return;
        }

        const identificadas = origen.unidades.filter((unidad) => unidad.identificada);
        const sinIdentificar = origen.unidades.filter((unidad) => !unidad.identificada);
        const prestadasSinIdentificar = sinIdentificar.filter((unidad) => !unidad.movible).length;
        maximoSinIdentificar = sinIdentificar.length - prestadasSinIdentificar;

        identificadas.forEach((unidad) => {
            const elemento = document.createElement('li');
            const datos = [
                unidad.serie ? `Serie: ${unidad.serie}` : '',
                unidad.inventario ? `Inv.: ${unidad.inventario}` : '',
                unidad.resguardo ? `Resg.: ${unidad.resguardo}` : ''
            ].filter(Boolean).join(' · ');
            const disponibilidad = unidad.disponibilidad === 'PRESTADO'
                ? '<span class="etiqueta etiqueta-amarilla">Prestada</span>'
                : unidad.disponibilidad === 'NO_DISPONIBLE'
                    ? '<span class="etiqueta etiqueta-roja">No disponible</span>'
                    : '<span class="etiqueta etiqueta-verde">Disponible</span>';

            elemento.innerHTML = `
                <label class="${unidad.movible ? '' : 'no-movible'}" ${unidad.movible ? '' : `title="${escaparHtmlTraslado(unidad.motivo)}"`}>
                    <input type="checkbox" name="unidades[]" value="${Number(unidad.id)}" ${unidad.movible ? '' : 'disabled'}>
                    <strong>#${Number(unidad.id)}</strong>
                    <span>${escaparHtmlTraslado(datos)}</span>
                    <span class="texto-suave">${escaparHtmlTraslado(unidad.estado)}</span>
                    ${disponibilidad}
                    ${unidad.movible ? '' : `<small class="texto-suave">${escaparHtmlTraslado(unidad.motivo)}</small>`}
                </label>`;
            lista.appendChild(elemento);
        });

        grupoIdentificadas.hidden = identificadas.length === 0;
        grupoCantidad.hidden = sinIdentificar.length === 0;
        inputCantidad.max = String(maximoSinIdentificar);
        inputCantidad.disabled = maximoSinIdentificar === 0;
        textoMaximo.textContent = `de ${maximoSinIdentificar} disponible(s) para mover`
            + (prestadasSinIdentificar ? ` (${prestadasSinIdentificar} prestada(s) no se pueden mover)` : '');

        if (identificadas.length === 0 && maximoSinIdentificar === 1) inputCantidad.value = '1';

        ayuda.textContent = `En «${origen.nombre}» hay ${origen.unidades.length} unidad(es) de este artículo.`;

        /* El destino no puede ser el mismo origen. */
        if (campoDestino.tagName === 'SELECT') {
            Array.from(campoDestino.options).forEach((opcion) => {
                opcion.disabled = Boolean(opcion.value) && opcion.value === claveOrigen(origen.id);
            });
            if (campoDestino.selectedOptions[0]?.disabled) {
                campoDestino.value = '';
                campoDestino.dispatchEvent(new Event('change'));
            }
        }

        bloqueDestino.hidden = false;
        actualizarResumen();
    };

    const cargarArticulo = async () => {
        datosArticulo = null;
        bloqueOrigen.hidden = true;
        bloqueDestino.hidden = true;
        actualizarResumen();

        if (!selectArticulo.value) return;

        resumen.textContent = 'Consultando las unidades del artículo...';
        selectArticulo.disabled = true;

        try {
            const respuesta = await fetch(`${urlUnidades}?articulo=${encodeURIComponent(selectArticulo.value)}`, {
                headers: { Accept: 'application/json' }
            });
            const resultado = await respuesta.json();

            if (!resultado.exito) {
                resumen.textContent = resultado.mensaje;
                notificar('error', 'No se pudo cargar el artículo', resultado.mensaje);
                return;
            }

            datosArticulo = resultado;
            bloqueOrigen.hidden = false;

            if (campoOrigen.tagName === 'SELECT') {
                const opciones = resultado.ubicaciones
                    .filter((ubicacion) => destinoFijo === null || ubicacion.id !== destinoFijo)
                    .map((ubicacion) => {
                        const movibles = ubicacion.unidades.filter((unidad) => unidad.movible).length;
                        const opcion = new Option(
                            `${ubicacion.nombre}${ubicacion.codigo ? ' · ' + ubicacion.codigo : ''} — ${ubicacion.unidades.length} u. (${movibles} movible(s))`,
                            claveOrigen(ubicacion.id)
                        );
                        opcion.disabled = movibles === 0;
                        return opcion;
                    });

                campoOrigen.innerHTML = '';
                if (!opciones.length) {
                    campoOrigen.add(new Option('Todas las unidades ya están en el destino', ''));
                } else {
                    campoOrigen.add(new Option('Selecciona el origen...', ''));
                    opciones.forEach((opcion) => campoOrigen.add(opcion));
                    const habilitadas = opciones.filter((opcion) => !opcion.disabled);
                    if (habilitadas.length === 1) campoOrigen.value = habilitadas[0].value;
                }
            }

            mostrarUnidadesOrigen();
        } catch (_) {
            resumen.textContent = 'No fue posible consultar el servidor. Inténtalo de nuevo.';
            notificar('error', 'Sin conexión', 'No fue posible consultar el servidor. Inténtalo de nuevo.');
        } finally {
            selectArticulo.disabled = false;
        }
    };

    selectArticulo.addEventListener('change', cargarArticulo);
    if (campoOrigen.tagName === 'SELECT') campoOrigen.addEventListener('change', mostrarUnidadesOrigen);
    if (campoDestino.tagName === 'SELECT') campoDestino.addEventListener('change', actualizarResumen);
    lista.addEventListener('change', actualizarResumen);
    inputCantidad.addEventListener('input', actualizarResumen);
    motivo.addEventListener('input', actualizarResumen);

    formulario.addEventListener('submit', async (evento) => {
        if (confirmado) return;
        evento.preventDefault();
        evento.stopImmediatePropagation();

        const texto = actualizarResumen();
        if (!texto) {
            const { problemas } = revisar();
            await notificar(
                'warning',
                problemas.length === 1 ? 'Falta un dato' : `Faltan ${problemas.length} datos`,
                problemas.map((problema) => `• ${problema.texto}`).join('\n')
            );
            const campo = problemas[0]?.campo;
            if (campo) {
                campo.scrollIntoView({ behavior: 'smooth', block: 'center' });
                campo.focus({ preventScroll: true });
                campo.classList.add('campo-pendiente');
                setTimeout(() => campo.classList.remove('campo-pendiente'), 2500);
            }
            return;
        }

        const resultado = window.Swal
            ? await Swal.fire({
                icon: 'question', title: 'Confirmar movimiento', text: texto,
                showCancelButton: true, confirmButtonText: 'Sí, confirmar', cancelButtonText: 'Revisar',
                confirmButtonColor: '#0b2340'
            })
            : { isConfirmed: window.confirm(texto) };

        if (!resultado.isConfirmed) return;

        confirmado = true;
        /* Dispara el envío normal para que se apliquen las protecciones contra doble envío. */
        formulario.requestSubmit ? formulario.requestSubmit(botonEnviar) : formulario.submit();
    }, true);

    if (selectArticulo.value) cargarArticulo();
}


/**
 * Botón "Corregir" del historial: pide el motivo antes de enviar.
 */
function inicializarCorreccionMovimientos() {
    /* Delegación: las filas del historial se recargan al filtrar. */
    document.addEventListener('click', async (evento) => {
        const boton = evento.target.closest('[data-corregir-movimiento]');
        if (!boton) return;
        evento.preventDefault();
        const formulario = boton.form;
        const folio = boton.dataset.corregirMovimiento;
        let motivo = '';

        if (window.Swal) {
            const resultado = await Swal.fire({
                icon: 'warning',
                title: `Corregir ${folio}`,
                text: 'Las unidades regresarán a la ubicación anterior. El movimiento original se conserva en el historial.',
                input: 'text',
                inputLabel: 'Motivo de la corrección',
                inputAttributes: { maxlength: '200' },
                showCancelButton: true,
                confirmButtonText: 'Registrar corrección',
                cancelButtonText: 'Cancelar',
                confirmButtonColor: '#0b2340',
                inputValidator: (valor) => ((valor || '').trim().length < 3 ? 'Escribe al menos 3 caracteres.' : undefined)
            });
            if (!resultado.isConfirmed) return;
            motivo = resultado.value.trim();
        } else {
            motivo = (window.prompt(`Motivo de la corrección de ${folio}:`) || '').trim();
            if (motivo.length < 3) return;
        }

        formulario.querySelector('input[name="motivo"]').value = motivo;
        boton.disabled = true;
        formulario.submit();
    });
}

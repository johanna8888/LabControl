/**
 * ubicaciones.js — LabControl
 * Alta y administración de ubicaciones (laboratorios, aulas, almacenes,
 * gavetas y cajas) y selección de ubicaciones para imprimir etiquetas.
 */

/* Tipos de ubicación superior permitidos (las mismas reglas del servidor). */
const SUPERIORES_PERMITIDAS_UBICACION = {
    GAVETA: ['LABORATORIO'],
    CAJA: ['LABORATORIO', 'ALMACEN']
};

/**
 * Lee el token CSRF publicado en la cabecera de la página.
 */
function obtenerTokenCsrf() {
    return document.querySelector('meta[name="csrf-token"]')?.content || '';
}

/**
 * Muestra u oculta el selector de ubicación superior según el tipo y deja
 * visibles solo las ubicaciones compatibles.
 */
function actualizarCampoSuperior(selectTipo, contenedorSuperior, selectSuperior) {
    const permitidas = SUPERIORES_PERMITIDAS_UBICACION[selectTipo.value] || null;

    contenedorSuperior.hidden = !permitidas;
    selectSuperior.required = Boolean(permitidas);

    Array.from(selectSuperior.options).forEach((opcion) => {
        if (!opcion.value) return;
        const compatible = Boolean(permitidas) && permitidas.includes(opcion.dataset.tipo);
        opcion.hidden = !compatible;
        opcion.disabled = !compatible;
    });

    const seleccionada = selectSuperior.selectedOptions[0];
    if (!permitidas || (seleccionada && seleccionada.disabled)) {
        selectSuperior.value = '';
    }
}

/**
 * Envía el formulario de ubicación por AJAX con el token CSRF.
 */
async function enviarFormularioUbicacion(endpoint, datos) {
    const respuesta = await fetch(endpoint, {
        method: 'POST',
        headers: { 'X-CSRF-Token': obtenerTokenCsrf() },
        body: datos
    });

    return respuesta.json();
}

/**
 * Validaciones del lado del cliente (el servidor vuelve a validarlo todo).
 */
function validarFormularioUbicacion(datos) {
    const nombre = (datos.get('nombre') || '').trim();
    const tipo = datos.get('tipo');

    if (nombre.length < 2 || nombre.length > 120) {
        return 'Escribe un nombre entre 2 y 120 caracteres.';
    }
    if (SUPERIORES_PERMITIDAS_UBICACION[tipo] && !datos.get('idSuperior')) {
        return 'Indica en qué ubicación se encuentra.';
    }
    return '';
}

/**
 * Alta rápida de ubicación desde el formulario de artículos
 * (opción "+ Otra ubicación..." del select).
 */
function inicializarNuevaUbicacion() {
    const select = document.getElementById('ubicacionArticuloSelect');
    const modal = document.getElementById('modalNuevaUbicacion');

    if (!select || !modal) return;

    const formulario = document.getElementById('formNuevaUbicacion');
    const selectTipo = document.getElementById('tipoNuevaUbicacion');
    const contenedorSuperior = document.getElementById('campoSuperiorNuevaUbicacion');
    const selectSuperior = document.getElementById('superiorNuevaUbicacion');
    const input = document.getElementById('nombreNuevaUbicacion');
    const guardar = document.getElementById('guardarNuevaUbicacion');
    const mensaje = document.getElementById('mensajeNuevaUbicacion');
    const campoMotivo = document.getElementById('campoMotivoCambioUbicacion');
    let valorAnterior = select.value;

    /* Al editar, pide el motivo solo si la ubicación cambia. */
    const actualizarCampoMotivo = () => {
        if (!campoMotivo) return;
        const cambio = select.value !== 'OTRA' && select.value !== (campoMotivo.dataset.ubicacionInicial || '');
        campoMotivo.hidden = !cambio;
    };
    select.addEventListener('change', actualizarCampoMotivo);

    const limpiarMensaje = () => {
        mensaje.textContent = '';
        mensaje.classList.remove('error', 'exito');
    };

    const cerrar = () => {
        modal.classList.remove('abierto');
        modal.setAttribute('aria-hidden', 'true');
        limpiarMensaje();
        if (select.value === 'OTRA') select.value = valorAnterior;
        select.focus();
    };

    const abrir = () => {
        limpiarMensaje();
        formulario.reset();
        actualizarCampoSuperior(selectTipo, contenedorSuperior, selectSuperior);
        modal.classList.add('abierto');
        modal.setAttribute('aria-hidden', 'false');
        setTimeout(() => selectTipo.focus(), 50);
    };

    select.addEventListener('focus', () => { valorAnterior = select.value; });
    select.addEventListener('change', () => {
        if (select.value === 'OTRA') abrir();
        else valorAnterior = select.value;
    });

    selectTipo.addEventListener('change', () => actualizarCampoSuperior(selectTipo, contenedorSuperior, selectSuperior));
    modal.querySelectorAll('[data-cerrar-ubicacion]').forEach((boton) => boton.addEventListener('click', cerrar));
    modal.addEventListener('click', (evento) => { if (evento.target === modal) cerrar(); });
    modal.addEventListener('keydown', (evento) => { if (evento.key === 'Escape') cerrar(); });
    input.addEventListener('input', limpiarMensaje);

    guardar.addEventListener('click', async () => {
        const datos = new FormData(formulario);
        const error = validarFormularioUbicacion(datos);

        if (error) {
            mensaje.textContent = error;
            mensaje.classList.add('error');
            return;
        }

        guardar.disabled = true;
        guardar.textContent = 'Guardando...';

        try {
            const resultado = await enviarFormularioUbicacion('guardar_ubicacion.php', datos);

            if (!resultado.exito) {
                mensaje.textContent = resultado.mensaje || 'No fue posible guardar la ubicación.';
                mensaje.classList.add('error');
                return;
            }

            const opcion = new Option(`${resultado.ruta} · ${resultado.codigo}`, resultado.id, true, true);
            select.insertBefore(opcion, select.querySelector('option[value="OTRA"]'));
            select.value = String(resultado.id);
            valorAnterior = select.value;
            select.dispatchEvent(new Event('change'));

            modal.classList.remove('abierto');
            modal.setAttribute('aria-hidden', 'true');

            if (window.Swal) {
                Swal.fire({ icon: 'success', title: 'Ubicación lista', text: resultado.mensaje, timer: 2200, showConfirmButton: false });
            }
        } catch (_) {
            mensaje.textContent = 'No fue posible conectar con el servidor.';
            mensaje.classList.add('error');
        } finally {
            guardar.disabled = false;
            guardar.textContent = 'Guardar ubicación';
        }
    });
}


/**
 * Modal para crear y modificar ubicaciones desde la sección Ubicaciones.
 */
function inicializarAdministracionUbicaciones() {
    const modal = document.getElementById('modalAdministrarUbicacion');
    if (!modal) return;

    const formulario = document.getElementById('formAdministrarUbicacion');
    const inputId = document.getElementById('idUbicacionAdministrar');
    const selectTipo = document.getElementById('tipoUbicacionAdministrar');
    const contenedorSuperior = document.getElementById('campoSuperiorUbicacion');
    const selectSuperior = document.getElementById('superiorUbicacionAdministrar');
    const inputNombre = document.getElementById('nombreUbicacionAdministrar');
    const inputDescripcion = document.getElementById('descripcionUbicacionAdministrar');
    const campoCodigo = document.getElementById('campoCodigoUbicacion');
    const inputCodigo = document.getElementById('codigoUbicacionAdministrar');
    const campoEstado = document.getElementById('campoEstadoUbicacion');
    const selectEstado = document.getElementById('estadoUbicacionAdministrar');
    const fotoActual = document.getElementById('fotoActualUbicacion');
    const titulo = document.getElementById('tituloAdministrarUbicacion');
    const mensaje = document.getElementById('mensajeAdministrarUbicacion');
    const guardar = document.getElementById('guardarUbicacionAdministrar');
    let elementoQueAbrio = null;

    const limpiarMensaje = () => {
        mensaje.textContent = '';
        mensaje.classList.remove('error', 'exito');
    };

    const abrir = (datosUbicacion = null, disparador = null) => {
        elementoQueAbrio = disparador;
        formulario.reset();
        limpiarMensaje();

        const editando = Boolean(datosUbicacion);
        inputId.value = editando ? datosUbicacion.id : '';
        selectTipo.value = editando ? datosUbicacion.tipo : 'LABORATORIO';
        actualizarCampoSuperior(selectTipo, contenedorSuperior, selectSuperior);
        selectSuperior.value = editando ? (datosUbicacion.superior || '') : '';
        inputNombre.value = editando ? datosUbicacion.nombre : '';
        inputDescripcion.value = editando ? datosUbicacion.descripcion : '';
        selectEstado.value = editando ? datosUbicacion.activa : '1';

        campoCodigo.hidden = !editando;
        inputCodigo.value = editando ? datosUbicacion.codigo : '';
        campoEstado.hidden = !editando;

        fotoActual.hidden = !(editando && datosUbicacion.foto);
        if (editando && datosUbicacion.foto) {
            fotoActual.querySelector('img').src = datosUbicacion.foto;
        }

        titulo.textContent = editando ? 'Modificar ubicación' : 'Agregar ubicación';
        guardar.textContent = editando ? 'Guardar cambios' : 'Guardar ubicación';

        modal.classList.add('abierto');
        modal.setAttribute('aria-hidden', 'false');
        setTimeout(() => (editando ? inputNombre : selectTipo).focus(), 50);
    };

    const cerrar = () => {
        modal.classList.remove('abierto');
        modal.setAttribute('aria-hidden', 'true');
        limpiarMensaje();
        elementoQueAbrio?.focus();
    };

    document.getElementById('abrirModalAgregarUbicacion')?.addEventListener('click', (evento) => abrir(null, evento.currentTarget));

    /* Delegación: los botones se vuelven a crear al filtrar en tiempo real. */
    document.addEventListener('click', (evento) => {
        const boton = evento.target.closest('.boton-modificar-ubicacion');
        if (boton) abrir({ ...boton.dataset }, boton);
    });

    selectTipo.addEventListener('change', () => actualizarCampoSuperior(selectTipo, contenedorSuperior, selectSuperior));
    modal.querySelectorAll('[data-cerrar-modal-ubicacion]').forEach((boton) => boton.addEventListener('click', cerrar));
    modal.addEventListener('click', (evento) => { if (evento.target === modal) cerrar(); });
    modal.addEventListener('keydown', (evento) => { if (evento.key === 'Escape') cerrar(); });
    formulario.addEventListener('submit', (evento) => { evento.preventDefault(); guardar.click(); });

    guardar.addEventListener('click', async () => {
        const datos = new FormData(formulario);
        const error = validarFormularioUbicacion(datos);

        if (error) {
            mensaje.textContent = error;
            mensaje.classList.add('error');
            return;
        }

        const endpoint = inputId.value ? 'actualizar_ubicacion.php' : 'guardar_ubicacion.php';
        guardar.disabled = true;
        guardar.textContent = 'Guardando...';

        try {
            const resultado = await enviarFormularioUbicacion(endpoint, datos);

            if (!resultado.exito) {
                mensaje.textContent = resultado.mensaje || 'No fue posible guardar la ubicación.';
                mensaje.classList.add('error');
                return;
            }

            if (window.Swal) {
                await Swal.fire({ icon: 'success', title: 'Ubicación guardada', text: resultado.mensaje, confirmButtonText: 'Aceptar' });
            }

            /* Recarga conservando los filtros actuales. */
            window.location.reload();
        } catch (_) {
            mensaje.textContent = 'No fue posible conectar con el servidor.';
            mensaje.classList.add('error');
        } finally {
            guardar.disabled = false;
            guardar.textContent = inputId.value ? 'Guardar cambios' : 'Guardar ubicación';
        }
    });
}


/**
 * Casillas de selección para imprimir varias etiquetas a la vez.
 */
function inicializarSeleccionEtiquetas() {
    const barra = document.getElementById('barraSeleccionUbicaciones');
    if (!barra) return;

    /* Las casillas se vuelven a crear al filtrar, por eso se consultan cada vez. */
    const casillas = () => Array.from(document.querySelectorAll('.seleccion-ubicacion'));

    const actualizar = () => {
        const barraActual = document.getElementById('barraSeleccionUbicaciones');
        const contador = document.getElementById('contadorSeleccionUbicaciones');
        const todas = document.getElementById('seleccionarTodasUbicaciones');
        const lista = casillas();
        const visibles = lista.filter((casilla) => !casilla.closest('tr')?.hidden);
        const marcadas = lista.filter((casilla) => casilla.checked).length;
        const marcadasVisibles = visibles.filter((casilla) => casilla.checked).length;

        if (barraActual) barraActual.hidden = marcadas === 0;
        if (contador) contador.textContent = marcadas === 1 ? '1 seleccionada' : `${marcadas} seleccionadas`;
        if (todas) {
            todas.checked = marcadasVisibles > 0 && marcadasVisibles === visibles.length;
            todas.indeterminate = marcadasVisibles > 0 && marcadasVisibles < visibles.length;
        }
    };

    document.addEventListener('change', (evento) => {
        if (evento.target.id === 'seleccionarTodasUbicaciones') {
            /* Solo las de la página visible de la tabla. */
            casillas().filter((casilla) => !casilla.closest('tr')?.hidden)
                .forEach((casilla) => { casilla.checked = evento.target.checked; });
            actualizar();
        } else if (evento.target.classList.contains('seleccion-ubicacion')) {
            actualizar();
        }
    });

    document.addEventListener('labcontrol:resultados-actualizados', actualizar);
    document.addEventListener('labcontrol:pagina-tabla', actualizar);
    actualizar();
}

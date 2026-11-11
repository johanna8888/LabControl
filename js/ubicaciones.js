/**
 * ubicaciones.js — LabControl
 * Alta y administración de ubicaciones.
 */

function inicializarNuevaUbicacion() {
    const select = document.getElementById('ubicacionArticuloSelect');
    const modal = document.getElementById('modalNuevaUbicacion');

    if (!select || !modal) return;

    const input = document.getElementById('nombreNuevaUbicacion');
    const guardar = document.getElementById('guardarNuevaUbicacion');
    const mensaje = document.getElementById('mensajeNuevaUbicacion');
    const botonesCerrar = modal.querySelectorAll('[data-cerrar-ubicacion]');

    const limpiarMensaje = () => {
        if (!mensaje) return;
        mensaje.textContent = '';
        mensaje.classList.remove('error', 'exito');
    };

    const cerrar = () => {
        modal.classList.remove('abierto');
        modal.setAttribute('aria-hidden', 'true');
        limpiarMensaje();

        if (select.value === 'OTRA') select.value = '';
    };

    const abrir = () => {
        limpiarMensaje();
        modal.classList.add('abierto');
        modal.setAttribute('aria-hidden', 'false');
        setTimeout(() => input?.focus(), 50);
    };

    select.addEventListener('change', () => {
        if (select.value === 'OTRA') abrir();
    });

    botonesCerrar.forEach((boton) => boton.addEventListener('click', cerrar));

    modal.addEventListener('click', (evento) => {
        if (evento.target === modal) cerrar();
    });

    input?.addEventListener('input', limpiarMensaje);

    guardar?.addEventListener('click', async () => {
        const nombre = (input?.value || '').trim();

        if (nombre.length < 2 || nombre.length > 120) {
            mensaje.textContent = 'Escribe un nombre de ubicación entre 2 y 120 caracteres.';
            mensaje.classList.add('error');
            input?.focus();
            return;
        }

        guardar.disabled = true;
        guardar.textContent = 'Guardando...';

        try {
            const datos = new FormData();
            datos.append('nombre', nombre);

            const respuesta = await fetch('guardar_ubicacion.php', {
                method: 'POST',
                body: datos
            });

            const datosRespuesta = await respuesta.json();

            if (!datosRespuesta.exito) {
                mensaje.textContent = datosRespuesta.mensaje || 'No fue posible guardar la ubicación.';
                mensaje.classList.add('error');
                return;
            }

            const opcion = new Option(
                datosRespuesta.nombre,
                datosRespuesta.id,
                true,
                true
            );

            select.insertBefore(opcion, select.querySelector('option[value="OTRA"]'));
            select.value = String(datosRespuesta.id);

            if (input) input.value = '';
            cerrar();

            if (window.Swal) {
                Swal.fire({
                    icon: 'success',
                    title: datosRespuesta.reactivada ? 'Ubicación reactivada' : 'Ubicación agregada',
                    text: datosRespuesta.nombre,
                    timer: 1600,
                    showConfirmButton: false
                });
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
 * Administra el modal para crear y modificar ubicaciones desde la sección Ubicaciones.
 */
function inicializarAdministracionUbicaciones() {
    const modal = document.getElementById('modalAdministrarUbicacion');
    if (!modal) return;

    const botonAgregar = document.getElementById('abrirModalAgregarUbicacion');
    const botonesModificar = document.querySelectorAll('.boton-modificar-ubicacion');
    const inputId = document.getElementById('idUbicacionAdministrar');
    const inputNombre = document.getElementById('nombreUbicacionAdministrar');
    const titulo = document.getElementById('tituloAdministrarUbicacion');
    const descripcion = document.getElementById('descripcionAdministrarUbicacion');
    const mensaje = document.getElementById('mensajeAdministrarUbicacion');
    const guardar = document.getElementById('guardarUbicacionAdministrar');

    const limpiarMensaje = () => {
        mensaje.textContent = '';
        mensaje.classList.remove('error','exito');
    };

    const abrir = (id = '', nombre = '') => {
        inputId.value = id;
        inputNombre.value = nombre;
        limpiarMensaje();

        const editando = id !== '';
        titulo.textContent = editando ? 'Modificar ubicación' : 'Agregar ubicación';
        descripcion.textContent = editando
            ? 'Cambia el nombre de la ubicación. Los artículos relacionados conservarán esta misma ubicación.'
            : 'Registra una nueva ubicación para utilizarla en el inventario.';
        guardar.textContent = editando ? 'Guardar cambios' : 'Guardar ubicación';

        modal.classList.add('abierto');
        modal.setAttribute('aria-hidden','false');
        setTimeout(() => inputNombre.focus(), 50);
    };

    const cerrar = () => {
        modal.classList.remove('abierto');
        modal.setAttribute('aria-hidden','true');
        limpiarMensaje();
    };

    botonAgregar?.addEventListener('click', () => abrir());

    botonesModificar.forEach((boton) => {
        boton.addEventListener('click', () => {
            abrir(boton.dataset.id || '', boton.dataset.nombre || '');
        });
    });

    modal.querySelectorAll('[data-cerrar-modal-ubicacion]').forEach((boton) => {
        boton.addEventListener('click', cerrar);
    });

    modal.addEventListener('click', (evento) => {
        if (evento.target === modal) cerrar();
    });

    guardar?.addEventListener('click', async () => {
        const id = inputId.value;
        const nombre = inputNombre.value.trim();

        if (nombre.length < 2 || nombre.length > 120) {
            mensaje.textContent = 'Escribe un nombre entre 2 y 120 caracteres.';
            mensaje.classList.add('error');
            return;
        }

        guardar.disabled = true;

        try {
            const datos = new FormData();
            datos.append('nombre', nombre);

            const endpoint = id ? 'actualizar_ubicacion.php' : 'guardar_ubicacion.php';
            if (id) datos.append('idUbicacion', id);

            const respuesta = await fetch(endpoint, { method:'POST', body:datos });
            const resultado = await respuesta.json();

            if (!resultado.exito) {
                mensaje.textContent = resultado.mensaje || 'No fue posible guardar la ubicación.';
                mensaje.classList.add('error');
                return;
            }

            if (window.Swal) {
                await Swal.fire({
                    icon:'success',
                    title:id ? 'Ubicación actualizada' : 'Ubicación agregada',
                    text: resultado.mensaje || resultado.nombre || nombre,
                    confirmButtonText:'Aceptar'
                });
            }

            window.location.reload();
        } catch (_) {
            mensaje.textContent = 'No fue posible conectar con el servidor.';
            mensaje.classList.add('error');
        } finally {
            guardar.disabled = false;
        }
    });
}

/**
 * responsables.js — LabControl
 * Alta y administración de responsables.
 */

/**
 * Permite registrar responsables desde el formulario de inventario.
 * Estudiantes y docentes se asocian con tbl_personas mediante su identificador.
 */
function inicializarNuevoResponsable() {
    const modal = document.getElementById('modalNuevoResponsable');

    if (!modal) return;

    const select = document.getElementById('responsableArticuloSelect');
    const nombre = document.getElementById('nombreNuevoResponsable');
    const accesoAdmin = document.getElementById('accesoAdminNuevoResponsable');
    const camposCuenta = document.getElementById('camposCuentaNuevoResponsable');
    const usuario = document.getElementById('usuarioNuevoResponsable');
    const password = document.getElementById('passwordNuevoResponsable');
    const mostrarPassword = document.getElementById('mostrarPasswordNuevoResponsable');
    const mensaje = document.getElementById('mensajeNuevoResponsable');
    const guardar = document.getElementById('guardarNuevoResponsable');

    if (!select || !nombre || !guardar) return;

    const limpiarMensaje = () => {
        mensaje.textContent = '';
        mensaje.classList.remove('error', 'exito');
    };

    const actualizarCamposCuenta = () => {
        const activo = Boolean(accesoAdmin?.checked);

        if (camposCuenta) {
            camposCuenta.hidden = !activo;
        }

        if (usuario) usuario.disabled = !activo;
        if (password) password.disabled = !activo;
    };

    const abrir = () => {
        limpiarMensaje();
        nombre.value = '';
        if (accesoAdmin) accesoAdmin.checked = false;
        if (usuario) usuario.value = '';
        if (password) password.value = '';
        actualizarCamposCuenta();

        modal.classList.add('abierto');
        modal.setAttribute('aria-hidden', 'false');

        setTimeout(() => nombre.focus(), 50);
    };

    const cerrar = () => {
        modal.classList.remove('abierto');
        modal.setAttribute('aria-hidden', 'true');
        limpiarMensaje();

        if (select.value === 'OTRO_RESPONSABLE') {
            select.value = '';
        }
    };

    select.addEventListener('change', () => {
        if (select.value === 'OTRO_RESPONSABLE') abrir();
    });

    accesoAdmin?.addEventListener('change', actualizarCamposCuenta);

    mostrarPassword?.addEventListener('click', () => {
        if (!password) return;
        const mostrar = password.type === 'password';
        password.type = mostrar ? 'text' : 'password';
        mostrarPassword.textContent = mostrar ? 'Ocultar' : 'Mostrar';
    });

    modal.querySelectorAll('[data-cerrar-responsable]').forEach((boton) => {
        boton.addEventListener('click', cerrar);
    });

    modal.addEventListener('click', (evento) => {
        if (evento.target === modal) cerrar();
    });

    guardar.addEventListener('click', async () => {
        limpiarMensaje();

        const nombreValor = nombre.value.trim();
        const accesoValor = Boolean(accesoAdmin?.checked);
        const usuarioValor = usuario?.value.trim() || '';
        const passwordValor = password?.value || '';

        if (nombreValor.length < 2 || nombreValor.length > 150) {
            mensaje.textContent = 'Escribe un nombre válido entre 2 y 150 caracteres.';
            mensaje.classList.add('error');
            nombre.focus();
            return;
        }

        if (accesoValor) {
            if (!/^[A-Za-z0-9._-]{4,60}$/.test(usuarioValor)) {
                mensaje.textContent = 'El usuario debe tener entre 4 y 60 caracteres.';
                mensaje.classList.add('error');
                usuario?.focus();
                return;
            }

            if (passwordValor.length < 8) {
                mensaje.textContent = 'La contraseña debe tener al menos 8 caracteres.';
                mensaje.classList.add('error');
                password?.focus();
                return;
            }
        }

        guardar.disabled = true;

        try {
            const datos = new FormData();
            datos.append('nombre', nombreValor);
            datos.append('darAccesoAdmin', accesoValor ? '1' : '0');
            datos.append('usuarioAcceso', usuarioValor);
            datos.append('passwordAcceso', passwordValor);

            const respuesta = await fetch('guardar_responsable.php', {
                method: 'POST',
                body: datos
            });

            const resultado = await respuesta.json();

            if (!resultado.exito) {
                mensaje.textContent = resultado.mensaje || 'No fue posible guardar al responsable.';
                mensaje.classList.add('error');
                return;
            }

            const opcion = document.createElement('option');
            opcion.value = resultado.id;
            opcion.textContent = resultado.nombre;
            opcion.selected = true;

            select.insertBefore(
                opcion,
                select.querySelector('option[value="OTRO_RESPONSABLE"]')
            );

            cerrar();

            if (window.Swal) {
                await Swal.fire({
                    icon: 'success',
                    title: 'Responsable registrado',
                    text: resultado.mensaje,
                    confirmButtonText: 'Aceptar'
                });
            }
        } catch (_) {
            mensaje.textContent = 'No fue posible conectar con el servidor.';
            mensaje.classList.add('error');
        } finally {
            guardar.disabled = false;
        }
    });

    actualizarCamposCuenta();
}


/**
 * Administra el catálogo de responsables.
 * Estudiantes y docentes quedan vinculados con tbl_personas.
 */
function inicializarAdministracionResponsables() {
    const modal = document.getElementById('modalAdministrarResponsable');

    if (!modal) return;

    const botonAgregar = document.getElementById('abrirModalAgregarResponsable');
    const botonesModificar = document.querySelectorAll('.boton-modificar-responsable');

    const id = document.getElementById('idResponsableAdministrar');
    const nombre = document.getElementById('nombreResponsableAdministrar');

    const accesoAdmin = document.getElementById('accesoAdminResponsable');
    const camposCuenta = document.getElementById('camposCuentaResponsable');
    const usuario = document.getElementById('usuarioResponsableAdministrar');
    const password = document.getElementById('passwordResponsableAdministrar');
    const mostrarPassword = document.getElementById('mostrarPasswordResponsable');
    const textoPassword = document.getElementById('textoPasswordResponsable');
    const ayudaPassword = document.getElementById('ayudaPasswordResponsable');
    const avisoCuentaExistente = document.getElementById('avisoCuentaExistente');

    const titulo = document.getElementById('tituloAdministrarResponsable');
    const descripcion = document.getElementById('descripcionAdministrarResponsable');
    const mensaje = document.getElementById('mensajeAdministrarResponsable');
    const guardar = document.getElementById('guardarResponsableAdministrar');

    let tieneCuentaExistente = false;

    const limpiarMensaje = () => {
        mensaje.textContent = '';
        mensaje.classList.remove('error', 'exito');
    };

    const actualizarCamposCuenta = () => {
        const activo = Boolean(accesoAdmin?.checked);

        if (camposCuenta) camposCuenta.hidden = !activo;
        if (usuario) usuario.disabled = !activo;
        if (password) password.disabled = !activo;

        if (textoPassword) {
            textoPassword.textContent = tieneCuentaExistente
                ? '(opcional al modificar)'
                : '(obligatoria)';
        }

        if (ayudaPassword) {
            ayudaPassword.textContent = tieneCuentaExistente
                ? 'Déjala vacía para conservar la contraseña actual o escribe una nueva para restablecerla.'
                : 'Mínimo 8 caracteres. La contraseña no podrá consultarse después.';
        }

        if (avisoCuentaExistente) {
            avisoCuentaExistente.hidden = !activo || !tieneCuentaExistente;
        }
    };

    const abrir = (datos = null) => {
        limpiarMensaje();

        const editando = datos !== null;
        tieneCuentaExistente = editando && datos.tieneCuenta === '1';

        id.value = editando ? datos.id : '';
        nombre.value = editando ? datos.nombre : '';

        if (accesoAdmin) {
            accesoAdmin.checked = editando ? datos.acceso === '1' : false;
        }

        if (usuario) {
            usuario.value = editando ? datos.usuario : '';
        }

        if (password) {
            password.value = '';
            password.type = 'password';
        }

        if (mostrarPassword) {
            mostrarPassword.textContent = 'Mostrar';
        }

        titulo.textContent = editando
            ? 'Modificar responsable'
            : 'Agregar responsable';

        descripcion.textContent = editando
            ? 'Actualiza al responsable y administra su acceso al sistema.'
            : 'Registra a la persona responsable. El acceso administrativo es opcional.';

        guardar.textContent = editando
            ? 'Guardar cambios'
            : 'Guardar responsable';

        actualizarCamposCuenta();

        modal.classList.add('abierto');
        modal.setAttribute('aria-hidden', 'false');

        setTimeout(() => nombre.focus(), 50);
    };

    const cerrar = () => {
        modal.classList.remove('abierto');
        modal.setAttribute('aria-hidden', 'true');
        limpiarMensaje();
    };

    botonAgregar?.addEventListener('click', () => abrir());

    botonesModificar.forEach((boton) => {
        boton.addEventListener('click', () => {
            abrir({
                id: boton.dataset.id || '',
                nombre: boton.dataset.nombre || '',
                tieneCuenta: boton.dataset.tieneCuenta || '0',
                acceso: boton.dataset.acceso || '0',
                usuario: boton.dataset.usuario || ''
            });
        });
    });

    accesoAdmin?.addEventListener('change', actualizarCamposCuenta);

    mostrarPassword?.addEventListener('click', () => {
        if (!password) return;
        const mostrar = password.type === 'password';
        password.type = mostrar ? 'text' : 'password';
        mostrarPassword.textContent = mostrar ? 'Ocultar' : 'Mostrar';
    });

    modal.querySelectorAll('[data-cerrar-modal-responsable]').forEach((boton) => {
        boton.addEventListener('click', cerrar);
    });

    modal.addEventListener('click', (evento) => {
        if (evento.target === modal) cerrar();
    });

    guardar?.addEventListener('click', async () => {
        limpiarMensaje();

        const nombreValor = nombre.value.trim();
        const accesoValor = Boolean(accesoAdmin?.checked);
        const usuarioValor = usuario?.value.trim() || '';
        const passwordValor = password?.value || '';

        if (nombreValor.length < 2 || nombreValor.length > 150) {
            mensaje.textContent = 'Escribe un nombre válido entre 2 y 150 caracteres.';
            mensaje.classList.add('error');
            nombre.focus();
            return;
        }

        if (accesoValor) {
            if (!/^[A-Za-z0-9._-]{4,60}$/.test(usuarioValor)) {
                mensaje.textContent = 'El usuario debe tener entre 4 y 60 caracteres y solo puede usar letras, números, punto, guion o guion bajo.';
                mensaje.classList.add('error');
                usuario?.focus();
                return;
            }

            if (!tieneCuentaExistente && passwordValor.length < 8) {
                mensaje.textContent = 'Para crear la cuenta, la contraseña debe tener al menos 8 caracteres.';
                mensaje.classList.add('error');
                password?.focus();
                return;
            }

            if (passwordValor !== '' && passwordValor.length < 8) {
                mensaje.textContent = 'La nueva contraseña debe tener al menos 8 caracteres.';
                mensaje.classList.add('error');
                password?.focus();
                return;
            }
        }

        guardar.disabled = true;

        try {
            const datos = new FormData();
            datos.append('idResponsable', id.value);
            datos.append('nombre', nombreValor);
            datos.append('darAccesoAdmin', accesoValor ? '1' : '0');
            datos.append('usuarioAcceso', usuarioValor);
            datos.append('passwordAcceso', passwordValor);

            const respuesta = await fetch('guardar_responsable.php', {
                method: 'POST',
                body: datos
            });

            const resultado = await respuesta.json();

            if (!resultado.exito) {
                mensaje.textContent = resultado.mensaje || 'No fue posible guardar al responsable.';
                mensaje.classList.add('error');
                return;
            }

            if (window.Swal) {
                await Swal.fire({
                    icon: 'success',
                    title: id.value ? 'Responsable actualizado' : 'Responsable registrado',
                    text: resultado.mensaje,
                    confirmButtonText: 'Aceptar'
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

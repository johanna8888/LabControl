/**
 * navegacion.js — LabControl
 * Menú principal y perfil de usuario.
 */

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


/* =========================================================
   PUNTO DE ENTRADA ÚNICO
   ========================================================= */

document.addEventListener('DOMContentLoaded', () => {
    aplicarModoPopup();
    inicializarPopupGlobal();
    inicializarBotonRegresarPopup();
    inicializarMensajesSweetAlert();
    inicializarMensajesPopup();
    registrarListenersPopup(document);

    inicializarBusquedaTabla();
    inicializarBusquedaInventario();
    inicializarBuscadorEquipos();
    inicializarBuscadoresMultiples();
    inicializarNuevaUbicacion();
    inicializarNuevoResponsable();
    inicializarAdministracionUbicaciones();
    inicializarAdministracionResponsables();
    inicializarGaleriaArticulo();
    inicializarEditorImagenesArticulo();
    inicializarRegistroLoteInventario();

    inicializarCamposOrigenDano();
    inicializarCamposDanoDevolucion();

    inicializarValidacionArchivos();
    inicializarConfirmaciones();
});




/* =========================================================
   NAVEGACIÓN PRINCIPAL: HORIZONTAL / VERTICAL
   ========================================================= */

function inicializarDisposicionMenuPrincipal() {
    const barra = document.getElementById('barraPrincipal');
    const opciones = document.querySelectorAll('[data-menu-orientacion]');
    const botonLateral = document.getElementById('botonMenuLateral');

    if (!barra || !opciones.length) return;

    const CLAVE = 'labcontrol_menu_orientacion';
    const CLAVE_ABIERTO = 'labcontrol_menu_vertical_abierto';

    const obtenerOrientacion = () => {
        const guardada = localStorage.getItem(CLAVE);
        return guardada === 'vertical' ? 'vertical' : 'horizontal';
    };

    const actualizarOpciones = (orientacion) => {
        opciones.forEach((boton) => {
            const activo = boton.dataset.menuOrientacion === orientacion;
            boton.classList.toggle('activo', activo);
            boton.setAttribute('aria-pressed', activo ? 'true' : 'false');
        });
    };

    const aplicarOrientacion = (orientacion) => {
        const vertical = orientacion === 'vertical';

        document.body.classList.toggle('menu-vertical-activo', vertical);
        barra.classList.toggle('menu-vertical', vertical);

        if (botonLateral) {
            botonLateral.hidden = !vertical;
        }

        if (vertical) {
            const abierto = localStorage.getItem(CLAVE_ABIERTO) !== '0';
            document.body.classList.toggle('menu-lateral-cerrado', !abierto);
        } else {
            document.body.classList.remove('menu-lateral-cerrado');
        }

        actualizarOpciones(orientacion);
    };

    opciones.forEach((boton) => {
        boton.addEventListener('click', () => {
            const orientacion = boton.dataset.menuOrientacion;
            if (!['horizontal', 'vertical'].includes(orientacion)) return;

            localStorage.setItem(CLAVE, orientacion);
            aplicarOrientacion(orientacion);
        });
    });

    botonLateral?.addEventListener('click', () => {
        if (!document.body.classList.contains('menu-vertical-activo')) return;

        const cerrado = document.body.classList.toggle('menu-lateral-cerrado');
        localStorage.setItem(CLAVE_ABIERTO, cerrado ? '0' : '1');
    });

    aplicarOrientacion(obtenerOrientacion());
}


function inicializarPerfilUsuarioMenu() {
    const boton = document.getElementById('perfilUsuarioBoton');
    const panel = document.getElementById('perfilUsuarioPanel');

    if (!boton || !panel) return;

    const cerrar = () => {
        panel.hidden = true;
        boton.setAttribute('aria-expanded', 'false');
    };

    boton.addEventListener('click', (evento) => {
        evento.stopPropagation();

        const abrir = panel.hidden;
        panel.hidden = !abrir;
        boton.setAttribute('aria-expanded', abrir ? 'true' : 'false');
    });

    panel.addEventListener('click', (evento) => {
        evento.stopPropagation();
    });

    document.addEventListener('click', cerrar);

    document.addEventListener('keydown', (evento) => {
        if (evento.key === 'Escape') cerrar();
    });
}

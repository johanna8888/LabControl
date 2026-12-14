/**
 * popup.js — LabControl
 * Ventanas emergentes, mensajes y navegación contextual.
 */

/**
 * Abre el popup global cargando la URL dada (agrega popup=1 automáticamente).
 */
function abrirPopup(urlOriginal) {
    const popup  = document.getElementById('popupGlobal');
    const iframe = document.getElementById('popupIframe');

    const url = new URL(urlOriginal, window.location.href);
    if (url.origin !== window.location.origin) return;
    url.searchParams.set('popup', '1');

    // Dentro del iframe no existe otro popup global. Navegar en el mismo
    // marco permite que el historial del popup padre registre la nueva ficha.
    if (!popup || !iframe) {
        if (window.parent !== window) {
            window.location.assign(url.toString());
        } else {
            url.searchParams.delete('popup');
            window.location.assign(url.toString());
        }
        return;
    }

    iframe.src = url.toString();
    popup.classList.add('abierto');
    popup.setAttribute('aria-hidden', 'false');
    document.body.style.overflow = 'hidden';
}


/**
 * Cierra el popup global y limpia el iframe.
 * Si dentro de la ventana se completó una operación (guardar, trasladar,
 * corregir…), recarga la página de atrás para que muestre los datos nuevos.
 * Con { recargar: false } no recarga (quien llama se encarga).
 */
function cerrarPopup(opciones = {}) {
    const popup  = document.getElementById('popupGlobal');
    const iframe = document.getElementById('popupIframe');

    if (!popup) return;

    const recargar = opciones.recargar !== false && popup.dataset.huboCambios === '1';
    delete popup.dataset.huboCambios;

    popup.classList.remove('abierto');
    popup.setAttribute('aria-hidden', 'true');
    document.body.style.overflow = '';

    if (iframe) {
        iframe.src = 'about:blank';
    }

    if (recargar) {
        window.location.reload();
    }
}


/**
 * Regresa al contexto correcto:
 * - Dentro de popup → cierra la ventana emergente.
 * - Fuera de popup  → vuelve a la pantalla anterior.
 */
function regresar() {
    if (window.parent !== window) {
        window.parent.postMessage('cerrar-popup', '*');
    } else {
        history.back();
    }
}


/**
 * Registra los listeners de apertura de popup en un contenedor dado.
 * Se llama tanto al inicio como después de actualizar filas por AJAX.
 */
function registrarListenersPopup(contenedor) {
    const raiz = contenedor || document;

    raiz.querySelectorAll('[data-popup-url]').forEach((elemento) => {
        /* Evitar registrar el mismo listener dos veces. */
        if (elemento.dataset.popupRegistrado) return;
        elemento.dataset.popupRegistrado = '1';

        elemento.addEventListener('click', (evento) => {
            evento.preventDefault();
            const url = elemento.dataset.popupUrl || elemento.getAttribute('href') || '';
            if (url) abrirPopup(url);
        });
    });
}


/**
 * Registra los listeners de apertura de popup en un contenedor dado.
 * Se llama tanto al inicio como después de actualizar filas por AJAX.
 */
function registrarListenersPopup(contenedor) {
    const raiz = contenedor || document;

    raiz.querySelectorAll('[data-popup-url]').forEach((elemento) => {
        /* Evitar registrar el mismo listener dos veces. */
        if (elemento.dataset.popupRegistrado) return;
        elemento.dataset.popupRegistrado = '1';

        elemento.addEventListener('click', (evento) => {
            evento.preventDefault();
            const url = elemento.dataset.popupUrl || elemento.getAttribute('href') || '';
            if (url) abrirPopup(url);
        });
    });
}

/* =========================================================
   MODO POPUP — ocultar nav cuando se abre dentro de iframe
   ========================================================= */

function aplicarModoPopup() {
    const params = new URLSearchParams(window.location.search);

    if (params.get('popup') === '1') {
        document.body.classList.add('modo-popup');

        /* Conservar popup=1 en todos los enlaces internos del iframe. */
        document.querySelectorAll('a[href]').forEach((enlace) => {
            const href = enlace.getAttribute('href');
            if (!href || href.startsWith('#') || href.startsWith('javascript:')) return;

            try {
                const url = new URL(href, window.location.href);
                if (url.origin === window.location.origin) {
                    url.searchParams.set('popup', '1');
                    enlace.setAttribute('href', url.toString());
                }
            } catch (_) { /* enlace inválido, se ignora */ }
        });
    }
}


/**
 * Registra los listeners de apertura de popup en un contenedor dado.
 * Se llama tanto al inicio como después de actualizar filas por AJAX.
 */
function registrarListenersPopup(contenedor) {
    const raiz = contenedor || document;

    raiz.querySelectorAll('[data-popup-url]').forEach((elemento) => {
        /* Evitar registrar el mismo listener dos veces. */
        if (elemento.dataset.popupRegistrado) return;
        elemento.dataset.popupRegistrado = '1';

        elemento.addEventListener('click', (evento) => {
            evento.preventDefault();
            const url = elemento.dataset.popupUrl || elemento.getAttribute('href') || '';
            if (url) abrirPopup(url);
        });
    });
}

/* =========================================================
   MODO POPUP — ocultar nav cuando se abre dentro de iframe
   ========================================================= */

function aplicarModoPopup() {
    const params = new URLSearchParams(window.location.search);

    if (params.get('popup') === '1') {
        document.body.classList.add('modo-popup');

        /* Conservar popup=1 en todos los enlaces internos del iframe. */
        document.querySelectorAll('a[href]').forEach((enlace) => {
            const href = enlace.getAttribute('href');
            if (!href || href.startsWith('#') || href.startsWith('javascript:')) return;

            try {
                const url = new URL(href, window.location.href);
                if (url.origin === window.location.origin) {
                    url.searchParams.set('popup', '1');
                    enlace.setAttribute('href', url.toString());
                }
            } catch (_) { /* enlace inválido, se ignora */ }
        });
    }
}

/* =========================================================
   MENSAJES ENTRE FRAMES
   ========================================================= */

function inicializarMensajesPopup() {
    window.addEventListener('message', (evento) => {
        const dato = evento.data;
        if (dato === 'cerrar-popup') cerrarPopup();
        if (dato === 'recargar-y-cerrar-popup') { cerrarPopup(); window.location.reload(); }
        if (dato && typeof dato === 'object' && dato.accion === 'recargar-y-cerrar-popup') {
            cerrarPopup();
            if (window.Swal && dato.mensaje) {
                Swal.fire({icon:'success', title:'Operación realizada', text:dato.mensaje, confirmButtonText:'Aceptar'})
                    .then(() => window.location.reload());
            } else {
                window.location.reload();
            }
        }
    });
}


/**
 * Registra los listeners de apertura de popup en un contenedor dado.
 * Se llama tanto al inicio como después de actualizar filas por AJAX.
 */
function registrarListenersPopup(contenedor) {
    const raiz = contenedor || document;

    raiz.querySelectorAll('[data-popup-url]').forEach((elemento) => {
        /* Evitar registrar el mismo listener dos veces. */
        if (elemento.dataset.popupRegistrado) return;
        elemento.dataset.popupRegistrado = '1';

        elemento.addEventListener('click', (evento) => {
            evento.preventDefault();
            const url = elemento.dataset.popupUrl || elemento.getAttribute('href') || '';
            if (url) abrirPopup(url);
        });
    });
}

/* =========================================================
   MODO POPUP — ocultar nav cuando se abre dentro de iframe
   ========================================================= */

function aplicarModoPopup() {
    const params = new URLSearchParams(window.location.search);

    if (params.get('popup') === '1') {
        document.body.classList.add('modo-popup');

        /* Conservar popup=1 en todos los enlaces internos del iframe. */
        document.querySelectorAll('a[href]').forEach((enlace) => {
            const href = enlace.getAttribute('href');
            if (!href || href.startsWith('#') || href.startsWith('javascript:')) return;

            try {
                const url = new URL(href, window.location.href);
                if (url.origin === window.location.origin) {
                    url.searchParams.set('popup', '1');
                    enlace.setAttribute('href', url.toString());
                }
            } catch (_) { /* enlace inválido, se ignora */ }
        });
    }
}

/* =========================================================
   MENSAJES ENTRE FRAMES
   ========================================================= */

function inicializarMensajesPopup() {
    window.addEventListener('message', (evento) => {
        const dato = evento.data;
        if (dato === 'cerrar-popup') cerrarPopup();
        if (dato === 'recargar-y-cerrar-popup') { cerrarPopup(); window.location.reload(); }
        if (dato && typeof dato === 'object' && dato.accion === 'recargar-y-cerrar-popup') {
            cerrarPopup();
            if (window.Swal && dato.mensaje) {
                Swal.fire({icon:'success', title:'Operación realizada', text:dato.mensaje, confirmButtonText:'Aceptar'})
                    .then(() => window.location.reload());
            } else {
                window.location.reload();
            }
        }
    });
}

/* =========================================================
   POPUP GLOBAL — cerrar con X, Escape y clic en overlay
   ========================================================= */

function inicializarPopupGlobal() {
    const popup      = document.getElementById('popupGlobal');
    const botonCerrar = document.getElementById('popupCerrar');

    if (!popup) return;

    botonCerrar?.addEventListener('click', cerrarPopup);

    popup.addEventListener('click', (evento) => {
        if (evento.target === popup) cerrarPopup();
    });

    document.addEventListener('keydown', (evento) => {
        if (evento.key === 'Escape' && popup.classList.contains('abierto')) {
            cerrarPopup();
        }
    });
}


/**
 * Registra los listeners de apertura de popup en un contenedor dado.
 * Se llama tanto al inicio como después de actualizar filas por AJAX.
 */
function registrarListenersPopup(contenedor) {
    const raiz = contenedor || document;

    raiz.querySelectorAll('[data-popup-url]').forEach((elemento) => {
        /* Evitar registrar el mismo listener dos veces. */
        if (elemento.dataset.popupRegistrado) return;
        elemento.dataset.popupRegistrado = '1';

        elemento.addEventListener('click', (evento) => {
            evento.preventDefault();
            const url = elemento.dataset.popupUrl || elemento.getAttribute('href') || '';
            if (url) abrirPopup(url);
        });
    });
}

/* =========================================================
   MODO POPUP — ocultar nav cuando se abre dentro de iframe
   ========================================================= */

function aplicarModoPopup() {
    const params = new URLSearchParams(window.location.search);

    if (params.get('popup') === '1') {
        document.body.classList.add('modo-popup');

        /* Conservar popup=1 en todos los enlaces internos del iframe. */
        document.querySelectorAll('a[href]').forEach((enlace) => {
            const href = enlace.getAttribute('href');
            if (!href || href.startsWith('#') || href.startsWith('javascript:')) return;

            try {
                const url = new URL(href, window.location.href);
                if (url.origin === window.location.origin) {
                    url.searchParams.set('popup', '1');
                    enlace.setAttribute('href', url.toString());
                }
            } catch (_) { /* enlace inválido, se ignora */ }
        });
    }
}

/* =========================================================
   MENSAJES ENTRE FRAMES
   ========================================================= */

function inicializarMensajesPopup() {
    window.addEventListener('message', (evento) => {
        const dato = evento.data;
        if (dato?.accion === 'actualizacion-dano-confirmada') {
            const iframe = document.getElementById('popupIframe');
            if (!iframe || evento.origin !== window.location.origin || evento.source !== iframe.contentWindow) return;
            const destino = new URL(window.location.href);
            destino.searchParams.set('mensaje', String(dato.mensaje || 'Estado actualizado correctamente.'));
            destino.searchParams.delete('tipo');
            cerrarPopup({ recargar: false });
            // Consultar el servidor antes de mostrar el aviso; conserva filtros y página.
            window.location.replace(destino.toString());
            return;
        }
        if (dato === 'cerrar-popup') cerrarPopup();
        if (dato === 'recargar-y-cerrar-popup') { cerrarPopup({ recargar: false }); window.location.reload(); }
        if (dato && typeof dato === 'object' && dato.accion === 'recargar-y-cerrar-popup') {
            cerrarPopup({ recargar: false });
            if (window.Swal && dato.mensaje) {
                Swal.fire({icon:'success', title:'Operación realizada', text:dato.mensaje, confirmButtonText:'Aceptar'})
                    .then(() => window.location.reload());
            } else {
                window.location.reload();
            }
        }
    });
}

/* =========================================================
   POPUP GLOBAL — cerrar con X, Escape y clic en overlay
   ========================================================= */

function inicializarPopupGlobal() {
    const popup      = document.getElementById('popupGlobal');
    const botonCerrar = document.getElementById('popupCerrar');

    if (!popup) return;

    const cerrarConAviso = async () => {
        if (await puedeSalirDeVentanaEmergente()) cerrarPopup();
    };

    botonCerrar?.addEventListener('click', cerrarConAviso);

    popup.addEventListener('click', (evento) => {
        if (evento.target === popup) cerrarConAviso();
    });

    document.addEventListener('keydown', (evento) => {
        if (evento.key === 'Escape' && popup.classList.contains('abierto') && !document.querySelector('.swal2-container')) {
            cerrarConAviso();
        }
    });
}

/**
 * Si la pantalla abierta en la ventana emergente tiene cambios sin guardar,
 * pregunta antes de cerrarla o de regresar. Devuelve true si se puede salir.
 */
async function puedeSalirDeVentanaEmergente() {
    const iframe = document.getElementById('popupIframe');
    let ventana = null;
    try { ventana = iframe?.contentWindow; } catch (_) { ventana = null; }

    if (!ventana || typeof ventana.labcontrolHayCambiosSinGuardar !== 'function' || !ventana.labcontrolHayCambiosSinGuardar()) {
        return true;
    }

    if (!(await confirmarDescartarCambios())) return false;
    ventana.labcontrolDescartarCambios?.();
    return true;
}



/* =========================================================
   SWEETALERT, UBICACIONES, MULTISELECCIÓN Y GALERÍA
   ========================================================= */
function inicializarMensajesSweetAlert() {
    const mensaje = document.getElementById('mensajeSistema');
    if (!mensaje) return;
    const texto = mensaje.dataset.mensaje || mensaje.textContent.trim();
    const esError = mensaje.dataset.tipo === 'error';
    const parametros = new URLSearchParams(window.location.search);
    if (!esError && parametros.get('actualizado_dano') === '1' && parametros.get('popup') === '1' && window.parent !== window) {
        mensaje.hidden = true;
        window.parent.postMessage({accion: 'actualizacion-dano-confirmada', mensaje: texto}, window.location.origin);
        return;
    }
    if (window.Swal) {
        mensaje.style.display = 'none';

        let titulo = esError ? 'No se pudo completar' : 'Operación realizada';

        if (/número de inventario/i.test(texto) && /registrad|repet|único/i.test(texto)) {
            titulo = 'Número de inventario duplicado';
        } else if (/artículo.+agregado/i.test(texto)) {
            titulo = 'Artículo agregado';
        } else if (/artículo.+actualizado/i.test(texto)) {
            titulo = 'Artículo actualizado';
        } else if (/préstamo.+registrado/i.test(texto)) {
            titulo = 'Préstamo registrado';
        } else if (/devolución/i.test(texto)) {
            titulo = 'Devolución registrada';
        } else if (/daño.+registrado/i.test(texto)) {
            titulo = 'Daño registrado';
        } else if (/ubicación.+eliminada/i.test(texto)) {
            titulo = 'Ubicación eliminada';
        } else if (/estado.+actualizado/i.test(texto)) {
            titulo = 'Estado actualizado';
        }

        Swal.fire({
            icon: esError ? 'error' : 'success',
            title: titulo,
            text: texto,
            confirmButtonText: 'Aceptar'
        });
    }

    /* El aviso ya se mostró: se quita de la dirección para que no se repita al recargar. */
    const url = new URL(window.location.href);
    if (url.searchParams.has('mensaje') || url.searchParams.has('tipo')) {
        url.searchParams.delete('mensaje');
        url.searchParams.delete('tipo');
        url.searchParams.delete('actualizado_dano');
        window.history.replaceState(null, '', url.pathname + url.search + url.hash);
    }
}


/**
 * Botón "Regresar" de la ventana emergente.
 * Recuerda las pantallas abiertas dentro de la ventana (por ejemplo,
 * Ver contenido → Detalles → Editar) y regresa a la anterior. En la primera
 * pantalla no hay a dónde regresar: el botón se oculta y queda la X.
 */
function inicializarBotonRegresarPopup() {
    const popup = document.getElementById('popupGlobal');
    const iframe = document.getElementById('popupIframe');
    const boton = document.getElementById('popupRegresar');
    if (!popup || !iframe || !boton) return;

    let pantallas = [];

    /* Los avisos (mensaje, tipo) no cuentan como pantallas distintas. */
    const normalizar = (href) => {
        const url = new URL(href);
        url.searchParams.delete('mensaje');
        url.searchParams.delete('tipo');
        url.hash = '';
        return url.toString();
    };

    const actualizarBoton = () => { boton.hidden = pantallas.length <= 1; };

    iframe.addEventListener('load', () => {
        let href = '';
        try { href = iframe.contentWindow.location.href; } catch (_) { href = ''; }

        if (!href || href === 'about:blank') {
            pantallas = [];
        } else {
            /* Una página con aviso de éxito indica que se guardó algo. */
            const parametros = new URL(href).searchParams;
            if (parametros.get('mensaje') && parametros.get('tipo') !== 'error') {
                popup.dataset.huboCambios = '1';
            }

            const actual = normalizar(href);
            const posicion = pantallas.lastIndexOf(actual);
            /* Si ya se había visitado (por ejemplo, al volver después de guardar),
               se descartan las pantallas posteriores; si no, se agrega. */
            if (posicion >= 0) pantallas = pantallas.slice(0, posicion + 1);
            else pantallas.push(actual);
        }
        actualizarBoton();
    });

    boton.addEventListener('click', async () => {
        if (!(await puedeSalirDeVentanaEmergente())) return;
        if (pantallas.length <= 1) {
            cerrarPopup();
            return;
        }
        pantallas.pop();
        iframe.contentWindow.location.replace(pantallas[pantallas.length - 1]);
    });

    actualizarBoton();
}


/**
 * Si el navegador muestra una página guardada en su caché al usar "Atrás",
 * se vuelve a pedir al servidor para no mostrar datos viejos.
 */
function inicializarRecargaAlVolver() {
    window.addEventListener('pageshow', (evento) => {
        if (evento.persisted) window.location.reload();
    });
}

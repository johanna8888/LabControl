/**
 * app.js — LabControl
 * Un solo DOMContentLoaded. Funciones organizadas y sin duplicados.
 */

/* =========================================================
   POPUP — abrir / cerrar / mensajes entre frames
   ========================================================= */

/**
 * Abre el popup global cargando la URL dada (agrega popup=1 automáticamente).
 */
function abrirPopup(urlOriginal) {
    const popup  = document.getElementById('popupGlobal');
    const iframe = document.getElementById('popupIframe');

    if (!popup || !iframe) return;

    const url = new URL(urlOriginal, window.location.href);
    url.searchParams.set('popup', '1');

    iframe.src = url.toString();
    popup.classList.add('abierto');
    popup.setAttribute('aria-hidden', 'false');
    document.body.style.overflow = 'hidden';
}

/**
 * Cierra el popup global y limpia el iframe.
 */
function cerrarPopup() {
    const popup  = document.getElementById('popupGlobal');
    const iframe = document.getElementById('popupIframe');

    if (!popup) return;

    popup.classList.remove('abierto');
    popup.setAttribute('aria-hidden', 'true');
    document.body.style.overflow = '';

    if (iframe) {
        iframe.src = 'about:blank';
    }
}

/* =========================================================
   REGRESAR — función única reutilizable
   ========================================================= */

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

/* =========================================================
   BÚSQUEDA EN TIEMPO REAL EN TABLA (filtra filas visibles)
   ========================================================= */

/**
 * Filtra las filas de una tabla según el texto del campo de búsqueda.
 * Se activa con el atributo data-busqueda-tabla="#idTabla".
 */
function inicializarBusquedaTabla() {
    document.querySelectorAll('[data-busqueda-tabla]').forEach((entrada) => {
        const selector = entrada.dataset.busquedaTabla;
        const tabla    = selector ? document.querySelector(selector) : null;

        if (!tabla) return;

        let temporizador = null;

        entrada.addEventListener('input', () => {
            clearTimeout(temporizador);
            temporizador = setTimeout(() => {
                const texto = entrada.value.trim().toLowerCase();
                const filas = tabla.querySelectorAll('tbody tr');

                filas.forEach((fila) => {
                    fila.style.display = fila.textContent.toLowerCase().includes(texto) ? '' : 'none';
                });
            }, 120);
        });
    });
}

/* =========================================================
   BÚSQUEDA AJAX INVENTARIO — consulta real en la BD
   ========================================================= */

/**
 * Inicializa la búsqueda en tiempo real de inventario con AJAX.
 * Lee data-tipo-inventario del formulario para saber qué endpoint usar.
 * Respeta filtros combinados (disponibilidad, ubicación, daño, préstamo).
 * Actualiza tabla y paginación sin recargar la página.
 */
function inicializarBusquedaInventario() {
    document.querySelectorAll('.entrada-busqueda-inventario').forEach((entrada) => {
        const formulario = entrada.closest('form');
        if (!formulario) return;

        const tipoInventario = formulario.dataset.tipoInventario || 'completo';
        const tabla          = document.getElementById('tablaInventario');
        const contenedorPag  = document.querySelector('.contenedor-paginacion');

        if (!tabla) return;

        let temporizador = null;

        entrada.addEventListener('input', () => {
            clearTimeout(temporizador);

            /* Debounce de 280ms para no saturar el servidor. */
            temporizador = setTimeout(() => {
                ejecutarBusquedaInventario(entrada, formulario, tipoInventario, tabla, contenedorPag, 1);
            }, 280);
        });

        /* Enter ejecuta inmediatamente la búsqueda sin recargar la página. */
        entrada.addEventListener('keydown', (evento) => {
            if (evento.key !== 'Enter') return;

            evento.preventDefault();
            clearTimeout(temporizador);
            ejecutarBusquedaInventario(entrada, formulario, tipoInventario, tabla, contenedorPag, 1);
        });


        /* Interceptar clics en paginación generada por AJAX para mantener búsqueda. */
        if (contenedorPag) {
            contenedorPag.addEventListener('click', (evento) => {
                const enlace = evento.target.closest('a[data-pagina]');
                if (!enlace) return;

                evento.preventDefault();
                const pagina = parseInt(enlace.dataset.pagina, 10) || 1;
                ejecutarBusquedaInventario(entrada, formulario, tipoInventario, tabla, contenedorPag, pagina);
            });
        }
    });
}

/**
 * Realiza el fetch AJAX al endpoint buscar_inventario.php y actualiza la UI.
 */
function ejecutarBusquedaInventario(entrada, formulario, tipo, tabla, contenedorPag, pagina) {
    const busqueda = entrada.value.trim();

    /* Construir parámetros incluyendo filtros adicionales si existen. */
    const params = new URLSearchParams({ tipo, q: busqueda, pagina });

    formulario.querySelectorAll('select[name]').forEach((sel) => {
        if (sel.value !== '') {
            params.set(sel.name, sel.value);
        }
    });

    /* Determinar URL del endpoint relativo a la ubicación actual. */
    const scriptBase = window.location.pathname.substring(0, window.location.pathname.lastIndexOf('/') + 1);
    const endpointUrl = scriptBase + 'buscar_inventario.php?' + params.toString();

    fetch(endpointUrl)
        .then((respuesta) => {
            if (!respuesta.ok) throw new Error('Error en la respuesta del servidor');
            return respuesta.json();
        })
        .then((datos) => {
            if (!datos.exito) return;

            /* Actualizar cuerpo de la tabla. */
            const cuerpo = tabla.querySelector('tbody');
            if (cuerpo) {
                cuerpo.innerHTML = datos.htmlFilas;

                /* Re-registrar listeners de popup para los nuevos botones. */
                registrarListenersPopup(cuerpo);
            }

            /* Actualizar paginación. */
            if (contenedorPag) {
                contenedorPag.innerHTML = datos.htmlPaginacion;
            }
        })
        .catch(() => {
            /* Si falla el AJAX, el formulario funciona con envío normal. */
        });
}

/* =========================================================
   BUSCADOR DE EQUIPOS (select + lista filtrable)
   ========================================================= */

/**
 * Inicializa el buscador desplegable de equipos en formularios de préstamo y daños.
 */
function inicializarBuscadorEquipos() {
    document.querySelectorAll('[data-buscador-equipo]').forEach((contenedor) => {
        const entrada  = contenedor.querySelector('.entrada-busqueda-equipo');
        const campoId  = contenedor.querySelector('.equipo-seleccionado');
        const lista    = contenedor.querySelector('.lista-resultados-equipo');
        const opciones = Array.from(contenedor.querySelectorAll('.opcion-equipo'));

        if (!entrada || !campoId || !lista) return;

        const filtrar = () => {
            const texto  = entrada.value.trim().toLowerCase();
            let visibles = 0;

            opciones.forEach((opcion) => {
                const coincide = texto === '' || (opcion.dataset.texto || '').toLowerCase().includes(texto);
                opcion.style.display = coincide ? 'block' : 'none';
                if (coincide) visibles++;
            });

            let sinResultados = lista.querySelector('.mensaje-sin-resultados');
            if (visibles === 0 && !sinResultados) {
                sinResultados = document.createElement('div');
                sinResultados.className = 'mensaje-sin-resultados';
                sinResultados.textContent = 'No se encontraron equipos.';
                lista.appendChild(sinResultados);
            } else if (visibles > 0 && sinResultados) {
                sinResultados.remove();
            }
        };

        entrada.addEventListener('focus', () => {
            contenedor.classList.add('abierto');
            filtrar();
        });

        entrada.addEventListener('input', () => {
            campoId.value = '';
            contenedor.classList.add('abierto');
            opciones.forEach((o) => o.classList.remove('seleccionada'));
            filtrar();
        });

        opciones.forEach((opcion) => {
            opcion.addEventListener('click', () => {
                campoId.value  = opcion.dataset.id || '';
                entrada.value  = opcion.textContent.trim();
                opciones.forEach((o) => o.classList.toggle('seleccionada', o === opcion));
                contenedor.classList.remove('abierto');
            });
        });

        document.addEventListener('click', (evento) => {
            if (!contenedor.contains(evento.target)) {
                contenedor.classList.remove('abierto');
            }
        });
    });
}

/* =========================================================
   FORMULARIO DE DAÑOS — campos de persona
   ========================================================= */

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

/* =========================================================
   DEVOLUCIÓN — campos de daño condicionales
   ========================================================= */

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

/* =========================================================
   VALIDACIÓN DE ARCHIVOS
   ========================================================= */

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

/* =========================================================
   POPUP LISTENERS — registra botones con data-popup-url
   ========================================================= */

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



/* =========================================================
   SWEETALERT, UBICACIONES, MULTISELECCIÓN Y GALERÍA
   ========================================================= */
function inicializarMensajesSweetAlert() {
    const mensaje = document.getElementById('mensajeSistema');
    if (!mensaje) return;
    const texto = mensaje.dataset.mensaje || mensaje.textContent.trim();
    const esError = mensaje.dataset.tipo === 'error';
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
}

function inicializarBotonRegresarPopup() {
    const popup=document.getElementById('popupGlobal'), iframe=document.getElementById('popupIframe'), boton=document.getElementById('popupRegresar');
    if(!popup||!iframe||!boton) return;
    boton.addEventListener('click',()=>{ try{ const ruta=iframe.contentWindow.location.pathname; if(ruta.includes('/editar.php')||ruta.includes('/formulario.php')){iframe.contentWindow.history.back();return;} }catch(_){ } cerrarPopup(); });
}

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

function inicializarBuscadoresMultiples() {
    document.querySelectorAll('[data-buscador-equipo-multiple]').forEach((contenedor) => {
        const entrada = contenedor.querySelector('.entrada-busqueda-equipo');
        const lista = contenedor.querySelector('.lista-resultados-equipo');
        const seleccionados = contenedor.querySelector('.equipos-seleccionados');
        const opciones = [...contenedor.querySelectorAll('.opcion-equipo')];

        if (!entrada || !lista || !seleccionados) return;

        const ids = new Map();

        const render = () => {
            seleccionados.innerHTML = '';

            ids.forEach((texto, id) => {
                const chip = document.createElement('span');
                chip.className = 'chip-equipo';
                chip.append(document.createTextNode(texto));

                const quitar = document.createElement('button');
                quitar.type = 'button';
                quitar.textContent = '×';
                quitar.setAttribute('aria-label', `Quitar ${texto}`);
                quitar.addEventListener('click', () => {
                    ids.delete(id);
                    render();
                });

                const hidden = document.createElement('input');
                hidden.type = 'hidden';
                hidden.name = 'idUnidades[]';
                hidden.value = id;

                chip.appendChild(quitar);
                seleccionados.append(chip, hidden);
            });

            opciones.forEach((opcion) => {
                opcion.classList.toggle('seleccionada', ids.has(opcion.dataset.id));
            });
        };

        const filtrar = () => {
            const texto = entrada.value.trim().toLowerCase();

            /* No mostrar ningún artículo hasta que el usuario empiece a escribir. */
            if (texto.length === 0) {
                lista.hidden = true;
                contenedor.classList.remove('abierto');
                opciones.forEach((opcion) => {
                    opcion.hidden = true;
                    opcion.style.display = 'none';
                });
                return;
            }

            let visibles = 0;

            opciones.forEach((opcion) => {
                const coincide =
                    !ids.has(opcion.dataset.id)
                    && (opcion.dataset.texto || '').includes(texto);

                opcion.hidden = !coincide;
                opcion.style.display = coincide ? 'block' : 'none';
                if (coincide) visibles++;
            });

            let mensaje = lista.querySelector('.mensaje-sin-resultados');

            if (visibles === 0) {
                if (!mensaje) {
                    mensaje = document.createElement('div');
                    mensaje.className = 'mensaje-sin-resultados';
                    lista.appendChild(mensaje);
                }
                mensaje.textContent = 'No hay equipos disponibles que coincidan.';
            } else if (mensaje) {
                mensaje.remove();
            }

            lista.hidden = false;
            contenedor.classList.add('abierto');
        };

        /* El foco por sí solo NO despliega artículos. */
        entrada.addEventListener('focus', filtrar);
        entrada.addEventListener('input', filtrar);

        opciones.forEach((opcion) => {
            opcion.hidden = true;
            opcion.style.display = 'none';

            opcion.addEventListener('click', () => {
                const id = opcion.dataset.id;
                const texto = opcion.textContent.trim();

                if (!id || ids.has(id)) return;

                ids.set(id, texto);
                render();

                entrada.value = '';
                lista.hidden = true;
                contenedor.classList.remove('abierto');
            });
        });

        document.addEventListener('click', (evento) => {
            if (!contenedor.contains(evento.target)) {
                lista.hidden = true;
                contenedor.classList.remove('abierto');
            }
        });
    });
}

function inicializarGaleriaArticulo() {
    const modal=document.getElementById('galeriaArticulo'); if(!modal)return;
    let imagenes=[]; try{imagenes=JSON.parse(modal.dataset.imagenes||'[]');}catch(_){return;} if(!imagenes.length)return;
    const img=document.getElementById('galeriaImagenGrande'), contador=document.getElementById('galeriaContador'); let actual=0;
    const mostrar=i=>{actual=(i+imagenes.length)%imagenes.length;img.src=imagenes[actual];contador.textContent=`${actual+1} / ${imagenes.length}`;modal.classList.add('abierto');modal.setAttribute('aria-hidden','false');};
    document.querySelectorAll('[data-abrir-galeria]').forEach(b=>b.addEventListener('click',()=>mostrar(parseInt(b.dataset.abrirGaleria||'0',10))));
    modal.querySelector('[data-cerrar-galeria]')?.addEventListener('click',()=>{modal.classList.remove('abierto');modal.setAttribute('aria-hidden','true');});
    modal.querySelector('[data-galeria-anterior]')?.addEventListener('click',()=>mostrar(actual-1)); modal.querySelector('[data-galeria-siguiente]')?.addEventListener('click',()=>mostrar(actual+1));
}

/**
 * Permite acumular imágenes seleccionadas en varias aperturas del selector,
 * muestra las nuevas inmediatamente y separa la vista previa de la eliminación.
 */
function inicializarEditorImagenesArticulo() {
    const input = document.getElementById('imagenesArticulo');
    const contenedor = document.getElementById('miniaturasEdicionArticulo');

    if (!input || !contenedor || typeof DataTransfer === 'undefined') return;

    const contador = document.getElementById('contadorImagenesArticulo');
    const sinImagenes = document.getElementById('sinImagenesArticulo');
    const maximoTotal = parseInt(input.dataset.maxTotal || '5', 10);
    const transferencia = new DataTransfer();
    const clavesArchivos = new Set();
    const urlsTemporales = new Map();

    const modal = document.getElementById('galeriaEdicionArticulo');
    const imagenGrande = document.getElementById('galeriaEdicionImagenGrande');
    const contadorGaleria = document.getElementById('galeriaEdicionContador');
    let indiceGaleria = 0;

    const tarjetasPersistidasActivas = () =>
        [...contenedor.querySelectorAll('.imagen-persistida')]
            .filter((tarjeta) => !tarjeta.classList.contains('pendiente-eliminar'));

    const tarjetasNuevas = () =>
        [...contenedor.querySelectorAll('.imagen-nueva')];

    const totalActual = () =>
        tarjetasPersistidasActivas().length + transferencia.files.length;

    const actualizarEstado = () => {
        const total = totalActual();

        if (contador) contador.textContent = `${total} / ${maximoTotal}`;
        if (sinImagenes) sinImagenes.hidden = total > 0;

        input.disabled = total >= maximoTotal;
        input.title = total >= maximoTotal
            ? 'Ya alcanzaste el máximo de 5 imágenes.'
            : 'Seleccionar más imágenes';
    };

    const obtenerImagenesGaleria = () => {
        const imagenes = [];

        tarjetasPersistidasActivas().forEach((tarjeta) => {
            if (tarjeta.dataset.url) imagenes.push(tarjeta.dataset.url);
        });

        tarjetasNuevas().forEach((tarjeta) => {
            if (tarjeta.dataset.urlTemporal) imagenes.push(tarjeta.dataset.urlTemporal);
        });

        return imagenes;
    };

    const mostrarGaleria = (urlInicial) => {
        if (!modal || !imagenGrande || !contadorGaleria) return;

        const imagenes = obtenerImagenesGaleria();
        if (!imagenes.length) return;

        const encontrada = imagenes.indexOf(urlInicial);
        indiceGaleria = encontrada >= 0 ? encontrada : 0;

        const render = () => {
            indiceGaleria = (indiceGaleria + imagenes.length) % imagenes.length;
            imagenGrande.src = imagenes[indiceGaleria];
            contadorGaleria.textContent = `${indiceGaleria + 1} / ${imagenes.length}`;
        };

        modal._renderGaleriaEdicion = render;
        modal._imagenesGaleriaEdicion = imagenes;
        render();
        modal.classList.add('abierto');
        modal.setAttribute('aria-hidden', 'false');
    };

    contenedor.querySelectorAll('[data-vista-imagen-edicion]').forEach((boton) => {
        boton.addEventListener('click', () => {
            const tarjeta = boton.closest('.tarjeta-imagen-edicion');
            if (tarjeta?.dataset.url) mostrarGaleria(tarjeta.dataset.url);
        });
    });

    contenedor.querySelectorAll('[data-quitar-imagen-persistida]').forEach((boton) => {
        boton.addEventListener('click', () => {
            const tarjeta = boton.closest('.imagen-persistida');
            const checkbox = tarjeta?.querySelector('.checkbox-eliminar-imagen');

            if (!tarjeta || !checkbox) return;

            checkbox.checked = true;
            tarjeta.classList.add('pendiente-eliminar');
            tarjeta.hidden = true;
            actualizarEstado();
        });
    });

    const reconstruirInput = () => {
        input.files = transferencia.files;
        actualizarEstado();
    };

    const quitarArchivoNuevo = (clave) => {
        const nuevaTransferencia = new DataTransfer();

        [...transferencia.files].forEach((archivo) => {
            const claveArchivo = `${archivo.name}|${archivo.size}|${archivo.lastModified}`;
            if (claveArchivo !== clave) nuevaTransferencia.items.add(archivo);
        });

        transferencia.items.clear();
        [...nuevaTransferencia.files].forEach((archivo) => transferencia.items.add(archivo));
        clavesArchivos.delete(clave);

        const url = urlsTemporales.get(clave);
        if (url) {
            URL.revokeObjectURL(url);
            urlsTemporales.delete(clave);
        }

        contenedor.querySelector(`[data-clave-archivo="${CSS.escape(clave)}"]`)?.remove();
        reconstruirInput();
    };

    const crearTarjetaNueva = (archivo, clave) => {
        const url = URL.createObjectURL(archivo);
        urlsTemporales.set(clave, url);

        const tarjeta = document.createElement('article');
        tarjeta.className = 'tarjeta-imagen-edicion imagen-nueva';
        tarjeta.dataset.claveArchivo = clave;
        tarjeta.dataset.urlTemporal = url;

        const vista = document.createElement('button');
        vista.type = 'button';
        vista.className = 'boton-vista-imagen-edicion';
        vista.setAttribute('aria-label', `Ver ${archivo.name} en grande`);

        const imagen = document.createElement('img');
        imagen.src = url;
        imagen.alt = `Nueva imagen: ${archivo.name}`;

        vista.appendChild(imagen);
        vista.addEventListener('click', () => mostrarGaleria(url));

        const quitar = document.createElement('button');
        quitar.type = 'button';
        quitar.className = 'quitar-imagen-edicion';
        quitar.textContent = '×';
        quitar.title = 'Quitar imagen seleccionada';
        quitar.setAttribute('aria-label', `Quitar ${archivo.name}`);
        quitar.addEventListener('click', () => quitarArchivoNuevo(clave));

        const nueva = document.createElement('span');
        nueva.className = 'etiqueta-imagen-nueva';
        nueva.textContent = 'Nueva';

        tarjeta.append(vista, quitar, nueva);
        contenedor.appendChild(tarjeta);
    };

    input.addEventListener('change', () => {
        const seleccionadas = [...input.files];

        for (const archivo of seleccionadas) {
            const tiposPermitidos = ['image/jpeg', 'image/png', 'image/webp'];

            if (!tiposPermitidos.includes(archivo.type)) {
                if (window.Swal) {
                    Swal.fire({ icon: 'warning', title: 'Formato no permitido', text: `${archivo.name}: usa JPG, PNG o WEBP.` });
                }
                continue;
            }

            if (archivo.size > 5 * 1024 * 1024) {
                if (window.Swal) {
                    Swal.fire({ icon: 'warning', title: 'Imagen demasiado grande', text: `${archivo.name} supera 5 MB.` });
                }
                continue;
            }

            const clave = `${archivo.name}|${archivo.size}|${archivo.lastModified}`;

            if (clavesArchivos.has(clave)) continue;

            if (totalActual() >= maximoTotal) {
                if (window.Swal) {
                    Swal.fire({ icon: 'warning', title: 'Máximo alcanzado', text: 'Cada artículo puede tener como máximo 5 imágenes.' });
                }
                break;
            }

            transferencia.items.add(archivo);
            clavesArchivos.add(clave);
            crearTarjetaNueva(archivo, clave);
        }

        reconstruirInput();
    });

    modal?.querySelector('[data-cerrar-galeria-edicion]')?.addEventListener('click', () => {
        modal.classList.remove('abierto');
        modal.setAttribute('aria-hidden', 'true');
    });

    modal?.querySelector('[data-galeria-edicion-anterior]')?.addEventListener('click', () => {
        const imagenes = modal._imagenesGaleriaEdicion || [];
        if (!imagenes.length) return;
        indiceGaleria = (indiceGaleria - 1 + imagenes.length) % imagenes.length;
        imagenGrande.src = imagenes[indiceGaleria];
        contadorGaleria.textContent = `${indiceGaleria + 1} / ${imagenes.length}`;
    });

    modal?.querySelector('[data-galeria-edicion-siguiente]')?.addEventListener('click', () => {
        const imagenes = modal._imagenesGaleriaEdicion || [];
        if (!imagenes.length) return;
        indiceGaleria = (indiceGaleria + 1) % imagenes.length;
        imagenGrande.src = imagenes[indiceGaleria];
        contadorGaleria.textContent = `${indiceGaleria + 1} / ${imagenes.length}`;
    });

    actualizarEstado();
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


/**
 * Alterna entre registro individual y registro por lote.
 * El lote se utiliza únicamente al crear artículos CONTABLES.
 */
function inicializarRegistroLoteInventario() {
    const tipo = document.getElementById('tipoInventarioSelect');
    const bloque = document.getElementById('bloqueLoteContable');
    const cantidad = document.getElementById('cantidadUnidades');
    const cuerpo = document.getElementById('filasIdentificadoresLote');
    const camposIndividuales = document.querySelectorAll('.campo-identificador-individual');

    if (!tipo || !bloque || !cantidad || !cuerpo) return;

    const crearFila = (indice) => {
        const fila = document.createElement('tr');
        fila.innerHTML = `
            <td><strong>${indice + 1}</strong></td>
            <td><input type="text" name="serieLote[]" maxlength="120" placeholder="Serie ${indice + 1}"></td>
            <td><input type="text" name="numeroInventarioLote[]" maxlength="120" placeholder="Inventario ${indice + 1}"></td>
            <td><input type="text" name="numeroResguardoLote[]" maxlength="120" placeholder="Resguardo ${indice + 1}"></td>
        `;
        return fila;
    };

    const renderFilas = () => {
        const total = Math.max(1, Math.min(100, parseInt(cantidad.value || '1', 10)));
        const actuales = [...cuerpo.querySelectorAll('tr')];
        const valores = actuales.map((fila) =>
            [...fila.querySelectorAll('input')].map((input) => input.value)
        );

        cuerpo.innerHTML = '';

        for (let i = 0; i < total; i++) {
            const fila = crearFila(i);
            const inputs = fila.querySelectorAll('input');

            if (valores[i]) {
                inputs.forEach((input, indiceInput) => {
                    input.value = valores[i][indiceInput] || '';
                });
            }

            cuerpo.appendChild(fila);
        }
    };

    const actualizarModo = () => {
        const esContable = tipo.value === 'CONTABLE';

        bloque.hidden = !esContable;
        bloque.style.display = esContable ? '' : 'none';

        cantidad.disabled = !esContable;

        cuerpo.querySelectorAll('input').forEach((input) => {
            input.disabled = !esContable;
        });

        camposIndividuales.forEach((campo) => {
            campo.hidden = esContable;
            campo.style.display = esContable ? 'none' : '';
            campo.querySelectorAll('input').forEach((input) => {
                input.disabled = esContable;
            });
        });

        if (esContable) {
            renderFilas();
            cuerpo.querySelectorAll('input').forEach((input) => {
                input.disabled = false;
            });
        }
    };

    tipo.addEventListener('change', actualizarModo);
    cantidad.addEventListener('input', renderFilas);
    cantidad.addEventListener('change', renderFilas);

    actualizarModo();
}



/**
 * Permite registrar responsables desde el formulario de inventario.
 * Estudiantes y docentes se asocian con tbl_personas mediante su identificador.
 */
function inicializarNuevoResponsable() {
    const select = document.getElementById('responsableArticuloSelect');
    const modal = document.getElementById('modalNuevoResponsable');

    if (!select || !modal) return;

    const nombre = document.getElementById('nombreNuevoResponsable');
    const tipo = document.getElementById('tipoNuevoResponsable');
    const identificador = document.getElementById('identificadorNuevoResponsable');
    const mensaje = document.getElementById('mensajeNuevoResponsable');
    const guardar = document.getElementById('guardarNuevoResponsable');

    const limpiarMensaje = () => {
        mensaje.textContent = '';
        mensaje.classList.remove('error', 'exito');
    };

    const abrir = () => {
        limpiarMensaje();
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


    modal.querySelectorAll('[data-cerrar-responsable]').forEach((boton) => {
        boton.addEventListener('click', cerrar);
    });

    guardar.addEventListener('click', async () => {
        const nombreValor = nombre.value.trim();
        const tipoValor = tipo.value;
        const identificadorValor = identificador.value.trim();

        if (nombreValor.length < 2 || nombreValor.length > 150) {
            mensaje.textContent = 'Escribe un nombre válido entre 2 y 150 caracteres.';
            mensaje.classList.add('error');
            return;
        }

        if (identificadorValor !== '' && !/^[0-9]{1,8}$/.test(identificadorValor)) {
            mensaje.textContent = 'Si capturas un número de control o empleado, debe contener solamente números y máximo 8 dígitos.';
            mensaje.classList.add('error');
            identificador.focus();
            return;
        }

        guardar.disabled = true;

        try {
            const datos = new FormData();
            datos.append('nombre', nombreValor);
            datos.append('tipo', tipoValor);
            datos.append('identificador', identificadorValor);

            const respuesta = await fetch('guardar_responsable.php', {
                method: 'POST',
                body: datos
            });

            const resultado = await respuesta.json();

            if (!resultado.exito) {
                mensaje.textContent = resultado.mensaje || 'No fue posible registrar al responsable.';
                mensaje.classList.add('error');
                return;
            }

            const opcion = new Option(resultado.nombre, resultado.id, true, true);
            select.insertBefore(opcion, select.querySelector('option[value="OTRO_RESPONSABLE"]'));
            select.value = String(resultado.id);

            nombre.value = '';
            identificador.value = '';
            tipo.value = 'ESTUDIANTE';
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
    const tipo = document.getElementById('tipoResponsableAdministrar');
    const identificador = document.getElementById('identificadorResponsableAdministrar');

    const titulo = document.getElementById('tituloAdministrarResponsable');
    const descripcion = document.getElementById('descripcionAdministrarResponsable');
    const mensaje = document.getElementById('mensajeAdministrarResponsable');
    const guardar = document.getElementById('guardarResponsableAdministrar');

    const limpiarMensaje = () => {
        mensaje.textContent = '';
        mensaje.classList.remove('error', 'exito');
    };

    const abrir = (datos = null) => {
        limpiarMensaje();

        const editando = datos !== null;

        id.value = editando ? datos.id : '';
        nombre.value = editando ? datos.nombre : '';
        tipo.value = editando ? datos.tipo : 'ESTUDIANTE';
        identificador.value = editando ? datos.identificador : '';

        titulo.textContent = editando
            ? 'Modificar responsable'
            : 'Agregar responsable';

        descripcion.textContent = editando
            ? 'Actualiza los datos. El número de control o empleado es opcional.'
            : 'Registra a la persona responsable. El número de control o empleado es opcional.';

        guardar.textContent = editando
            ? 'Guardar cambios'
            : 'Guardar responsable';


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
                tipo: boton.dataset.tipo || 'OTRO',
                identificador: boton.dataset.identificador || ''
            });
        });
    });


    modal.querySelectorAll('[data-cerrar-modal-responsable]').forEach((boton) => {
        boton.addEventListener('click', cerrar);
    });

    modal.addEventListener('click', (evento) => {
        if (evento.target === modal) cerrar();
    });

    guardar?.addEventListener('click', async () => {
        const nombreValor = nombre.value.trim();
        const tipoValor = tipo.value;
        const identificadorValor = identificador.value.trim();

        if (nombreValor.length < 2 || nombreValor.length > 150) {
            mensaje.textContent = 'Escribe un nombre válido entre 2 y 150 caracteres.';
            mensaje.classList.add('error');
            nombre.focus();
            return;
        }

        if (identificadorValor !== '' && !/^[0-9]{1,8}$/.test(identificadorValor)) {
            mensaje.textContent = 'Si capturas un número de control o empleado, debe contener solamente números y máximo 8 dígitos.';
            mensaje.classList.add('error');
            identificador.focus();
            return;
        }

        guardar.disabled = true;

        try {
            const datos = new FormData();
            datos.append('idResponsable', id.value);
            datos.append('nombre', nombreValor);
            datos.append('tipo', tipoValor);
            datos.append('identificador', identificadorValor);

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



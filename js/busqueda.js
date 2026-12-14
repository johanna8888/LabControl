/**
 * busqueda.js — LabControl
 * Buscadores de tablas, inventario y equipos.
 */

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
                tabla.dispatchEvent(new CustomEvent('labcontrol:filtrar-tabla'));
            }, 120);
        });
    });
}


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

        /* Los filtros de lista también se aplican en cuanto cambian. */
        formulario.classList.add('filtro-en-vivo');
        formulario.addEventListener('change', (evento) => {
            if (!evento.target.matches('select')) return;
            clearTimeout(temporizador);
            ejecutarBusquedaInventario(entrada, formulario, tipoInventario, tabla, contenedorPag, 1);
        });
        formulario.addEventListener('submit', (evento) => {
            evento.preventDefault();
            clearTimeout(temporizador);
            ejecutarBusquedaInventario(entrada, formulario, tipoInventario, tabla, contenedorPag, 1);
        });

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

            /* La URL conserva los filtros para recargar o compartir la vista. */
            const filtrosUrl = new URLSearchParams();
            if (busqueda !== '') filtrosUrl.set('buscar', busqueda);
            formulario.querySelectorAll('select[name]').forEach((sel) => {
                if (sel.value !== '') filtrosUrl.set(sel.name, sel.value);
            });
            if (pagina > 1) filtrosUrl.set('pagina', pagina);
            if (new URLSearchParams(window.location.search).get('popup') === '1') filtrosUrl.set('popup', '1');
            const consulta = filtrosUrl.toString();
            window.history.replaceState(null, '', window.location.pathname + (consulta ? `?${consulta}` : ''));
        })
        .catch(() => {
            /* Si falla el AJAX, el formulario funciona con envío normal. */
        });
}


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

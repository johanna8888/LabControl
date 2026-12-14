/**
 * filtros.js — LabControl
 * Filtros en tiempo real para los formularios de búsqueda (GET).
 *
 * Al escribir (con una pausa corta) o al cambiar una lista, se pide la misma
 * página con los filtros y se reemplazan solo los resultados que están
 * después del formulario. El servidor sigue haciendo todo el filtrado, así
 * que el resultado es idéntico al de pulsar "Filtrar"; sin JavaScript el
 * formulario funciona como antes.
 *
 * Los buscadores de inventario (data-tipo-inventario) tienen su propio AJAX
 * en busqueda.js y no se procesan aquí.
 */

function inicializarFiltrosEnVivo() {
    const formularios = Array.from(document.querySelectorAll('main form[method="get" i]'))
        .filter((formulario) => !formulario.dataset.tipoInventario
            && !formulario.hasAttribute('data-sin-filtro-vivo')
            && formulario.querySelector('input[type="search"], input[type="text"], select, input[type="date"]'));

    formularios.forEach((formulario) => {
        const indice = Array.from(document.querySelectorAll('main form[method="get" i]')).indexOf(formulario);
        let temporizador = null;
        let controlador = null;

        formulario.classList.add('filtro-en-vivo');

        const parametros = () => {
            const datos = new URLSearchParams();
            new FormData(formulario).forEach((valor, nombre) => {
                if (String(valor).trim() !== '') datos.append(nombre, valor);
            });
            /* Conserva el modo ventana emergente. */
            if (!datos.has('popup') && new URLSearchParams(window.location.search).get('popup') === '1') {
                datos.set('popup', '1');
            }
            return datos;
        };

        const actualizar = async () => {
            controlador?.abort();
            controlador = new AbortController();
            const contenedor = formulario.parentElement;
            const consulta = parametros().toString();
            const url = window.location.pathname + (consulta ? `?${consulta}` : '');

            contenedor.setAttribute('aria-busy', 'true');
            contenedor.classList.add('filtrando');

            try {
                const respuesta = await fetch(url, {
                    signal: controlador.signal,
                    headers: { 'X-Requested-With': 'fetch' }
                });
                if (!respuesta.ok) throw new Error('respuesta no válida');

                const documento = new DOMParser().parseFromString(await respuesta.text(), 'text/html');
                const formularioNuevo = documento.querySelectorAll('main form[method="get" i]')[indice];
                if (!formularioNuevo) throw new Error('sin formulario');

                /* Reemplaza todo lo que sigue al formulario dentro de su contenedor. */
                while (formulario.nextSibling) formulario.nextSibling.remove();
                let nodo = formularioNuevo.nextSibling;
                while (nodo) {
                    const siguiente = nodo.nextSibling;
                    contenedor.appendChild(document.importNode(nodo, true));
                    nodo = siguiente;
                }

                window.history.replaceState(null, '', url);
                if (typeof registrarListenersPopup === 'function') registrarListenersPopup(contenedor);
                document.dispatchEvent(new CustomEvent('labcontrol:resultados-actualizados', { detail: { contenedor } }));
            } catch (error) {
                /* Si algo falla, se usa el envío normal del formulario. */
                if (error.name !== 'AbortError') formulario.submit();
            } finally {
                contenedor.removeAttribute('aria-busy');
                contenedor.classList.remove('filtrando');
            }
        };

        formulario.addEventListener('input', (evento) => {
            if (!evento.target.matches('input[type="search"], input[type="text"]')) return;
            clearTimeout(temporizador);
            temporizador = setTimeout(actualizar, 300);
        });

        formulario.addEventListener('change', (evento) => {
            if (!evento.target.matches('select, input[type="date"]')) return;
            clearTimeout(temporizador);
            actualizar();
        });

        formulario.addEventListener('submit', (evento) => {
            evento.preventDefault();
            clearTimeout(temporizador);
            actualizar();
        });
    });
}

/**
 * paginacion-tablas.js — LabControl
 * Paginación en el navegador para las tablas que no se paginan en el
 * servidor. Se activa con <table data-paginar="10"> (filas por página).
 *
 * Usa el mismo aspecto que la paginación existente (.paginacion). Las tablas
 * que ya se paginan en el servidor no llevan data-paginar.
 */

function paginarTablas(raiz) {
    raiz.querySelectorAll('table[data-paginar]').forEach((tabla) => {
        if (tabla.dataset.paginacionLista) return;
        tabla.dataset.paginacionLista = '1';

        const porPagina = Math.max(1, parseInt(tabla.dataset.paginar, 10) || 10);
        const cuerpo = tabla.tBodies[0];
        if (!cuerpo) return;

        const todas = Array.from(cuerpo.rows).filter((fila) => !fila.querySelector('.tabla-vacia'));
        let filas = todas;
        let totalPaginas = Math.max(1, Math.ceil(filas.length / porPagina));

        const contenedorTabla = tabla.closest('.tabla-responsive') || tabla;
        const nav = document.createElement('nav');
        nav.className = 'paginacion paginacion-tabla';
        nav.setAttribute('aria-label', 'Paginación de la tabla');
        contenedorTabla.after(nav);

        let paginaActual = 1;

        /* Números visibles: primera, última y las cercanas a la actual. */
        const paginasVisibles = () => {
            const inicio = Math.max(1, Math.min(paginaActual - 1, totalPaginas - 2));
            const paginas = new Set([1, totalPaginas, inicio, inicio + 1, inicio + 2]);
            return Array.from(paginas).filter((p) => p >= 1 && p <= totalPaginas).sort((a, b) => a - b);
        };

        const boton = (texto, pagina, etiqueta) => {
            const elemento = document.createElement('a');
            elemento.href = '#';
            elemento.textContent = texto;
            elemento.dataset.paginaTabla = pagina;
            if (etiqueta) elemento.setAttribute('aria-label', etiqueta);
            return elemento;
        };

        const flecha = (texto, pagina, etiqueta, deshabilitada) => {
            if (!deshabilitada) return boton(texto, pagina, etiqueta);
            const span = document.createElement('span');
            span.className = 'deshabilitado'; span.textContent = texto;
            span.setAttribute('aria-disabled', 'true'); span.setAttribute('aria-label', etiqueta);
            return span;
        };
        const mostrar = (pagina, desplazar = false) => {
            paginaActual = Math.min(Math.max(1, pagina), totalPaginas);
            const inicio = (paginaActual - 1) * porPagina;

            nav.hidden = totalPaginas <= 1;
            todas.forEach(fila => { fila.hidden = true; });
            filas.forEach((fila, indice) => {
                fila.hidden = indice < inicio || indice >= inicio + porPagina;
            });

            nav.innerHTML = '';
            nav.appendChild(flecha('‹', paginaActual - 1, 'Página anterior', paginaActual === 1));

            let anterior = 0;
            paginasVisibles().forEach((numero) => {
                if (numero - anterior > 1) {
                    const separador = document.createElement('span');
                    separador.className = 'separador-paginacion';
                    separador.textContent = '…';
                    separador.setAttribute('aria-hidden', 'true');
                    nav.appendChild(separador);
                }
                if (numero === paginaActual) {
                    const actual = document.createElement('span');
                    actual.className = 'actual';
                    actual.setAttribute('aria-current', 'page');
                    actual.textContent = numero;
                    nav.appendChild(actual);
                } else {
                    nav.appendChild(boton(String(numero), numero, `Página ${numero}`));
                }
                anterior = numero;
            });

            nav.appendChild(flecha('›', paginaActual + 1, 'Página siguiente', paginaActual === totalPaginas));

            const resumen = document.createElement('span');
            resumen.className = 'resumen-paginacion';
            resumen.textContent = `${inicio + 1}–${Math.min(inicio + porPagina, filas.length)} de ${filas.length}`;
            nav.appendChild(resumen);

            /* Si la tabla quedó fuera de la vista, se lleva su inicio a la pantalla. */
            if (desplazar && contenedorTabla.getBoundingClientRect().top < 0) {
                contenedorTabla.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }

            document.dispatchEvent(new CustomEvent('labcontrol:pagina-tabla', { detail: { tabla } }));
        };

        nav.addEventListener('click', (evento) => {
            const enlace = evento.target.closest('[data-pagina-tabla]');
            if (!enlace) return;
            evento.preventDefault();
            mostrar(parseInt(enlace.dataset.paginaTabla, 10), true);
        });

        tabla.addEventListener('labcontrol:filtrar-tabla', () => {
            filas = todas.filter(fila => fila.style.display !== 'none');
            totalPaginas = Math.max(1, Math.ceil(filas.length / porPagina));
            mostrar(1);
        });
        mostrar(1);
    });
}

function inicializarPaginacionTablas() {
    paginarTablas(document);

    /* Las tablas que se recargan con los filtros en tiempo real se paginan de nuevo. */
    document.addEventListener('labcontrol:resultados-actualizados', (evento) => {
        paginarTablas(evento.detail?.contenedor || document);
    });
}

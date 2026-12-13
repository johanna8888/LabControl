/**
 * select-buscable.js — LabControl
 * Convierte un <select data-buscable> en un campo donde se escribe y se
 * muestran las coincidencias al instante. El <select> original se conserva
 * oculto: sigue siendo el que se envía con el formulario y el que recibe los
 * eventos "change", por lo que el resto del código no cambia.
 *
 * Usa el mismo aspecto que el buscador de equipos de Préstamos
 * (.buscador-select, .lista-resultados-equipo, .opcion-equipo).
 */

/* Texto sin acentos ni mayúsculas para comparar. */
function normalizarTextoBusqueda(texto) {
    return String(texto || '').normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase().trim();
}

function inicializarSelectsBuscables() {
    document.querySelectorAll('select[data-buscable]').forEach((select, indice) => {
        if (select.dataset.buscableListo) return;
        select.dataset.buscableListo = '1';

        const idLista = `listaBuscable${indice}`;
        const contenedor = document.createElement('div');
        contenedor.className = 'buscador-select select-buscable';

        const entrada = document.createElement('input');
        entrada.type = 'search';
        entrada.className = 'entrada-busqueda-equipo';
        entrada.id = `${select.id || 'select'}Buscar`;
        entrada.autocomplete = 'off';
        entrada.placeholder = select.dataset.buscable || 'Escribe para buscar...';
        entrada.setAttribute('role', 'combobox');
        entrada.setAttribute('aria-autocomplete', 'list');
        entrada.setAttribute('aria-expanded', 'false');
        entrada.setAttribute('aria-controls', idLista);

        const lista = document.createElement('div');
        lista.className = 'lista-resultados-equipo';
        lista.id = idLista;
        lista.setAttribute('role', 'listbox');

        select.hidden = true;
        select.setAttribute('aria-hidden', 'true');
        select.tabIndex = -1;
        select.after(contenedor);
        contenedor.append(entrada, lista);

        /* La etiqueta del select ahora apunta al campo de texto. */
        if (select.id) {
            document.querySelectorAll(`label[for="${select.id}"]`).forEach((etiqueta) => { etiqueta.htmlFor = entrada.id; });
        }

        let activa = -1;

        const opcionesDisponibles = () => Array.from(select.options)
            .filter((opcion) => opcion.value !== '' && !opcion.disabled && !opcion.hidden);

        const textoSeleccionado = () => {
            const opcion = select.selectedOptions[0];
            return opcion && opcion.value !== '' ? opcion.textContent.trim() : '';
        };

        const cerrar = () => {
            contenedor.classList.remove('abierto');
            entrada.setAttribute('aria-expanded', 'false');
            entrada.removeAttribute('aria-activedescendant');
            activa = -1;
        };

        const marcar = (nuevoIndice) => {
            const botones = Array.from(lista.querySelectorAll('.opcion-equipo'));
            if (!botones.length) return;
            activa = (nuevoIndice + botones.length) % botones.length;
            botones.forEach((boton, i) => {
                boton.classList.toggle('seleccionada', i === activa);
                boton.setAttribute('aria-selected', String(i === activa));
            });
            entrada.setAttribute('aria-activedescendant', botones[activa].id);
            botones[activa].scrollIntoView({ block: 'nearest' });
        };

        const elegir = (valor) => {
            select.value = valor;
            entrada.value = textoSeleccionado();
            cerrar();
            select.dispatchEvent(new Event('change', { bubbles: true }));
        };

        /* Dibuja las coincidencias agrupadas como en el select original. */
        const dibujar = () => {
            const buscado = normalizarTextoBusqueda(entrada.value === textoSeleccionado() ? '' : entrada.value);
            const palabras = buscado.split(/\s+/).filter(Boolean);
            lista.innerHTML = '';
            let grupoActual = null;
            let total = 0;

            opcionesDisponibles().forEach((opcion, i) => {
                const grupo = opcion.parentElement.tagName === 'OPTGROUP' ? opcion.parentElement.label : '';
                const texto = normalizarTextoBusqueda(`${grupo} ${opcion.textContent}`);
                if (!palabras.every((palabra) => texto.includes(palabra))) return;

                if (grupo && grupo !== grupoActual) {
                    const titulo = document.createElement('div');
                    titulo.className = 'grupo-opciones-buscables';
                    titulo.setAttribute('role', 'presentation');
                    titulo.textContent = grupo;
                    lista.appendChild(titulo);
                    grupoActual = grupo;
                }

                const boton = document.createElement('button');
                boton.type = 'button';
                boton.className = 'opcion-equipo';
                boton.id = `${idLista}-op${i}`;
                boton.tabIndex = -1;
                boton.setAttribute('role', 'option');
                boton.dataset.valor = opcion.value;
                boton.textContent = opcion.textContent.trim();
                lista.appendChild(boton);
                total++;
            });

            if (!total) {
                const vacio = document.createElement('div');
                vacio.className = 'mensaje-sin-resultados';
                vacio.textContent = 'No hay coincidencias.';
                lista.appendChild(vacio);
            }

            contenedor.classList.add('abierto');
            entrada.setAttribute('aria-expanded', 'true');
            activa = -1;
        };

        entrada.value = textoSeleccionado();

        entrada.addEventListener('focus', () => { entrada.select(); dibujar(); });
        entrada.addEventListener('input', dibujar);

        entrada.addEventListener('keydown', (evento) => {
            if (evento.key === 'ArrowDown' || evento.key === 'ArrowUp') {
                evento.preventDefault();
                if (!contenedor.classList.contains('abierto')) dibujar();
                marcar(activa + (evento.key === 'ArrowDown' ? 1 : -1));
            } else if (evento.key === 'Enter') {
                const botones = lista.querySelectorAll('.opcion-equipo');
                if (contenedor.classList.contains('abierto') && botones.length) {
                    evento.preventDefault();
                    elegir((botones[activa] || botones[0]).dataset.valor);
                }
            } else if (evento.key === 'Escape') {
                entrada.value = textoSeleccionado();
                cerrar();
            }
        });

        /* mousedown evita que el campo pierda el foco antes de elegir. */
        lista.addEventListener('mousedown', (evento) => {
            const boton = evento.target.closest('.opcion-equipo');
            if (!boton) return;
            evento.preventDefault();
            elegir(boton.dataset.valor);
        });

        entrada.addEventListener('blur', () => {
            setTimeout(() => {
                if (!contenedor.contains(document.activeElement)) {
                    /* Si se borró el texto, se quita la selección. */
                    if (entrada.value.trim() === '' && select.value !== '') {
                        elegir('');
                    } else {
                        entrada.value = textoSeleccionado();
                        cerrar();
                    }
                }
            }, 120);
        });

        /* Si otro código cambia el select (por ejemplo, al deshabilitar el
           origen en el destino), el campo muestra el valor real. */
        select.addEventListener('change', () => {
            if (document.activeElement !== entrada) entrada.value = textoSeleccionado();
        });
    });
}

/* Selector de préstamos por cantidad; los identificadores físicos se conservan. */
document.querySelectorAll('[data-buscador-prestamo-cantidad]').forEach(contenedor => {
    const entrada = contenedor.querySelector('input[type=search]');
    const lista = contenedor.querySelector('.lista-resultados-equipo');
    const seleccionados = contenedor.querySelector('.equipos-seleccionados');
    const filas = seleccionados.querySelector('.prestamo-filas');
    const total = seleccionados.querySelector('[data-total-prestamo]');
    const opciones = Array.from(lista.querySelectorAll('button'));
    const form = contenedor.closest('form');
    const seleccion = new Map();
    const resumen = () => {
        seleccionados.hidden = seleccion.size === 0;
        const cantidades = [...filas.querySelectorAll('input[type=number]')];
        const n = cantidades.reduce((s, c) => s + (c.validity.valid ? Number(c.value) : 0), 0);
        total.textContent = cantidades.some(c => !c.validity.valid) ? 'Revisa las cantidades' : `${n} ${n === 1 ? 'unidad' : 'unidades'}`;
    };
    const normalizar = s => s.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().trim();
    const cerrar = () => { lista.hidden = true; contenedor.classList.remove('abierto'); };
    const filtrar = () => {
        const texto = normalizar(entrada.value);
        if (!texto) { cerrar(); return; }
        let visibles = 0;
        opciones.forEach(o => {
            const visible = !seleccion.has(o.dataset.id) && normalizar(o.dataset.nombre).includes(texto);
            o.hidden = !visible; 
            if (visible) visibles++;
        });
        let aviso = lista.querySelector('.mensaje-sin-resultados');
        if (!aviso) { aviso = document.createElement('div'); aviso.className = 'mensaje-sin-resultados'; lista.append(aviso); }
        aviso.textContent = contenedor.dataset.modoSelector === 'danos' ? 'No hay artículos sin reporte abierto que coincidan.' : 'No hay artículos disponibles que coincidan.';
        aviso.hidden = visibles > 0;
        lista.hidden = false; contenedor.classList.add('abierto');
    };
    function agregar(o) {
        if (seleccion.has(o.dataset.id)) return;
        const ids = JSON.parse(o.dataset.unidades);
        const fila = document.createElement('div'); fila.className = 'prestamo-cantidad-fila';
        const nombre = document.createElement('strong'); nombre.textContent = o.dataset.nombre;
        const cantidad = document.createElement('input'); cantidad.type = 'number'; cantidad.min = '1'; cantidad.max = String(ids.length); cantidad.step = '1'; cantidad.value = '1'; cantidad.required = true;
        cantidad.setAttribute('aria-label', 'Cantidad de '+o.dataset.nombre);
        const info = document.createElement('small'); info.setAttribute('aria-live','polite');
        const quitar = document.createElement('button'); quitar.type = 'button'; quitar.className = 'boton-secundario prestamo-quitar'; quitar.textContent = '×'; quitar.setAttribute('aria-label', 'Quitar '+o.dataset.nombre); quitar.title = 'Quitar artículo';
        const ocultos = document.createElement('div'); ocultos.hidden = true;
        const actualizar = () => {
            const n = Number(cantidad.value);
            const valido = Number.isInteger(n) && n >= 1 && n <= ids.length;
            const mensaje = valido ? '' : `Introduce una cantidad entre 1 y ${ids.length}.`;
            cantidad.setCustomValidity(mensaje);
            info.textContent = valido ? `${ids.length-n} de ${ids.length} restantes` : mensaje;
            info.classList.toggle('prestamo-cantidad-error', !valido);
            ocultos.replaceChildren();
            if (valido) ids.slice(0,n).forEach(id => {
                const input = document.createElement('input'); input.type = 'hidden'; input.name = 'idUnidades[]'; input.value = id; ocultos.append(input);
            });
            resumen();
        };
        cantidad.addEventListener('input', actualizar);
        quitar.addEventListener('click', () => { seleccion.delete(o.dataset.id); fila.remove(); resumen(); filtrar(); });
        fila.append(nombre, cantidad, info, quitar, ocultos); filas.append(fila);
        seleccion.set(o.dataset.id, fila); actualizar(); entrada.value = ''; cerrar();
        if (ids.length > 1) { cantidad.focus(); cantidad.select(); }
    }
    opciones.forEach(o => o.addEventListener('click', () => agregar(o)));
    entrada.addEventListener('input', filtrar); entrada.addEventListener('focus', filtrar);
    entrada.addEventListener('keydown', e => { if(e.key === 'Enter') { e.preventDefault(); const o = opciones.find(o => !o.hidden && !lista.hidden); if(o) agregar(o); } if(e.key === 'Escape') cerrar(); });
    document.addEventListener('click', e => { if(!contenedor.contains(e.target)) cerrar(); });
    form.addEventListener('submit', e => { if (!seleccion.size) { e.preventDefault(); entrada.setCustomValidity('Selecciona al menos un artículo.'); entrada.reportValidity(); entrada.setCustomValidity(''); } });
    cerrar();
});

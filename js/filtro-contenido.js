// Filtra todas las filas, incluso las ocultas por la paginación.
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-busqueda-contenido]').forEach(entrada => {
        const tabla = document.querySelector(entrada.dataset.busquedaContenido);
        const estado = document.querySelector(`[data-resultados-contenido="${tabla.id}"]`);
        const cuerpo = tabla.tBodies[0];
        const filas = Array.from(cuerpo.rows).filter(f => !f.querySelector('.tabla-vacia'));
        const normalizar = texto => texto.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().trim();
        const textos = filas.map(f => normalizar(Array.from(f.cells).slice(0, tabla.id === 'tablaArticulosUbicacion' || tabla.id.startsWith('tablaCaja') ? 1 : 4).map(c => c.textContent).join(' ').replace(/\s+/g, ' ')));
        const filtrar = () => {
            const palabras = normalizar(entrada.value).split(/\s+/).filter(Boolean);
            let cantidad = 0;
            filas.forEach((fila, i) => {
                const coincide = palabras.every(p => textos[i].includes(p));
                fila.style.display = coincide ? '' : 'none';
                if (coincide) cantidad++;
            });
            estado.textContent = palabras.length && !cantidad ? 'No se encontraron coincidencias en esta ubicación.' : `${cantidad} resultado(s)`;
            tabla.dispatchEvent(new CustomEvent('labcontrol:filtrar-tabla'));
        };
        entrada.addEventListener('input', filtrar);
        estado.textContent = `${filas.length} resultado(s)`;
    });
});

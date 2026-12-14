'use strict';
const buscar = document.getElementById('buscar');
if (buscar) {
    const filas = Array.from(document.querySelectorAll('#articulos tr'));
    const paginas = document.getElementById('paginas');
    let pagina = 1;
    const normalizar = texto => texto.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLocaleLowerCase('es');
    function mostrar() {
        const texto = normalizar(buscar.value.trim());
        const visibles = filas.filter(f => normalizar(f.cells[0].textContent).includes(texto));
        const total = Math.max(1, Math.ceil(visibles.length / 10));
        pagina = Math.min(pagina, total);
        const actuales = new Set(visibles.slice((pagina - 1) * 10, pagina * 10));
        filas.forEach(f => { f.hidden = !actuales.has(f); });
        document.getElementById('sin-resultados').hidden = visibles.length !== 0;
        paginas.replaceChildren();
        if (total <= 1) return;
        function boton(texto, destino, deshabilitado) {
            const b = document.createElement('button'); b.type = 'button'; b.textContent = texto; b.disabled = deshabilitado;
            b.addEventListener('click', () => { pagina = destino; mostrar(); }); paginas.append(b);
        }
        boton('‹', pagina - 1, pagina === 1);
        const estado = document.createElement('span'); estado.textContent = `${pagina} / ${total}`; paginas.append(estado);
        boton('›', pagina + 1, pagina === total);
    }
    buscar.addEventListener('input', () => { pagina = 1; mostrar(); }); mostrar();
}

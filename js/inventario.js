/**
 * inventario.js — LabControl
 * Galería, imágenes y registro por lote de inventario.
 */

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
 * Alterna entre registro individual y registro por lote.
 * El lote se utiliza únicamente al crear artículos CONTABLES.
 */
function inicializarRegistroLoteInventario() {
    const tipo = document.getElementById('tipoInventarioSelect');
    const bloque = document.getElementById('bloqueLoteContable');
    const cantidad = document.getElementById('cantidadUnidades');
    const cuerpo = document.getElementById('filasIdentificadoresLote');
    const camposIndividuales = document.querySelectorAll('.campo-identificador-individual');

    const detalleLote = document.getElementById('identificadoresLote');
    const modelo = document.getElementById('marcaModeloArticulo');
    const serie = document.getElementById('serieArticulo');
    if (!tipo || !modelo || !serie) return;
    const clasificar = () => {
        tipo.value = !serie.value.trim() || (cantidad && Number(cantidad.value)>1) ? 'CONTABLE' : 'AUTO';
    };
    if (!bloque || !cantidad || !cuerpo) {
        modelo.addEventListener('input', clasificar); serie.addEventListener('input', clasificar); clasificar(); return;
    }

    const crearFila = (indice) => {
        const fila = document.createElement('tr');
        fila.innerHTML = `
            <td><strong>${indice + 1}</strong></td>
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
        clasificar();
        const esContable = true; 
        const esLote = esContable && Number(cantidad.value) > 1;

        bloque.hidden = !esContable;
        bloque.style.display = esContable ? '' : 'none';

        cantidad.disabled = !esContable;

        detalleLote.hidden = !esLote;
        if (!esLote) detalleLote.open = false;

        camposIndividuales.forEach((campo) => {
            const ocultar = esLote && !campo.contains(serie);
            campo.hidden = ocultar;
            campo.style.display = ocultar ? 'none' : '';
            campo.querySelectorAll('input').forEach((input) => {
                input.disabled = ocultar;
            });
        });

        if (!esContable) cantidad.value = 1;
        if (esContable && cuerpo.children.length !== Math.max(1, Math.min(100, parseInt(cantidad.value || '1', 10)))) {
            renderFilas();
        }
        cuerpo.querySelectorAll('input').forEach(input => { input.disabled = !esLote; });
    };

    modelo.addEventListener('input', actualizarModo);
    serie.addEventListener('input', actualizarModo);
    cantidad.addEventListener('input', actualizarModo);
    cantidad.addEventListener('change', actualizarModo);

    actualizarModo();
}

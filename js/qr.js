/**
 * qr.js — LabControl
 * Generación, descarga e impresión de códigos QR de ubicaciones y escaneo
 * con la cámara. Todo se procesa en el navegador con bibliotecas locales
 * (js/vendor); ningún dato se envía a servicios externos.
 *
 * Acepta etiquetas antiguas de texto y nuevas con URL. El lector integrado
 * extrae solo el código y consulta el servidor local, sin navegar a la URL leída.
 */

const PATRON_QR_UBICACION = /^(?:LABCONTROL:)?(UBI-\d{6})$/;

/**
 * Extrae el código de ubicación de un texto leído o escrito.
 * Devuelve null si no es un código de LabControl.
 */
function extraerCodigoUbicacion(texto) {
    const limpio = String(texto || '').trim().toUpperCase();
    const coincidencia = limpio.match(PATRON_QR_UBICACION);
    if (coincidencia) return coincidencia[1];
    try {
        const url = new URL(String(texto || '').trim());
        if (!['http:', 'https:'].includes(url.protocol) || url.username || url.password ||
            !['contenido_ubicacion.php', 'consulta_qr.php'].some(archivo => url.pathname.endsWith('/php/modulos/inventario/' + archivo))) return null;
        const codigos = url.searchParams.getAll('codigo');
        if (codigos.length !== 1) return null;
        const codigo = codigos[0].toUpperCase();
        return /^UBI-\d{6}$/.test(codigo) ? codigo : null;
    } catch { return null; }
}

/**
 * Dibuja un QR en un canvas con la biblioteca local qrcode-generator.
 */
function crearCanvasQr(contenido, tamanoModulo = 8, margen = 4) {
    if (typeof qrcode !== 'function') return null;

    const qr = qrcode(0, 'M');
    qr.addData(contenido);
    qr.make();

    const modulos = qr.getModuleCount();
    const tamano = (modulos + margen * 2) * tamanoModulo;
    const canvas = document.createElement('canvas');
    canvas.width = tamano;
    canvas.height = tamano;

    const contexto = canvas.getContext('2d');
    contexto.fillStyle = '#ffffff';
    contexto.fillRect(0, 0, tamano, tamano);
    contexto.fillStyle = '#000000';

    for (let fila = 0; fila < modulos; fila++) {
        for (let columna = 0; columna < modulos; columna++) {
            if (qr.isDark(fila, columna)) {
                contexto.fillRect((columna + margen) * tamanoModulo, (fila + margen) * tamanoModulo, tamanoModulo, tamanoModulo);
            }
        }
    }

    return canvas;
}

/**
 * Recorta un texto para que quepa en el ancho indicado.
 */
function ajustarTextoCanvas(contexto, texto, anchoMaximo) {
    if (contexto.measureText(texto).width <= anchoMaximo) return texto;
    let recortado = texto;
    while (recortado.length > 1 && contexto.measureText(recortado + '…').width > anchoMaximo) {
        recortado = recortado.slice(0, -1);
    }
    return recortado + '…';
}

/**
 * Crea la etiqueta completa (LABCONTROL, nombre, QR, código, superior)
 * como imagen PNG para descargar.
 */
function crearEtiquetaPng({ contenido, codigo, nombre, superior }) {
    const qr = crearCanvasQr(contenido, 10, 4);
    if (!qr) return null;

    const ancho = 600;
    const alto = 720;
    const canvas = document.createElement('canvas');
    canvas.width = ancho;
    canvas.height = alto;
    const contexto = canvas.getContext('2d');

    contexto.fillStyle = '#ffffff';
    contexto.fillRect(0, 0, ancho, alto);
    contexto.strokeStyle = '#c6d4e1';
    contexto.lineWidth = 4;
    contexto.strokeRect(2, 2, ancho - 4, alto - 4);

    contexto.fillStyle = '#000000';
    contexto.textAlign = 'center';
    contexto.font = '800 28px "Segoe UI", Arial, sans-serif';
    contexto.fillText('L A B C O N T R O L', ancho / 2, 56);

    contexto.font = '700 36px "Segoe UI", Arial, sans-serif';
    contexto.fillText(ajustarTextoCanvas(contexto, nombre.toUpperCase(), ancho - 60), ancho / 2, 110);

    const lado = 420;
    contexto.imageSmoothingEnabled = false;
    contexto.drawImage(qr, (ancho - lado) / 2, 135, lado, lado);

    contexto.font = '800 44px Consolas, "Courier New", monospace';
    contexto.fillText(codigo, ancho / 2, 610);

    if (superior) {
        contexto.font = '600 28px "Segoe UI", Arial, sans-serif';
        contexto.fillText(ajustarTextoCanvas(contexto, superior, ancho - 60), ancho / 2, 665);
    }

    return canvas;
}

/**
 * Botones "Ver QR" y "Descargar PNG" de la vista de contenido y QR de las
 * etiquetas imprimibles.
 */
function inicializarQrUbicacion() {
    /* Etiquetas imprimibles: dibuja todos los QR de la hoja. */
    document.querySelectorAll('.etiqueta-qr[data-qr-contenido]').forEach((contenedor) => {
        const canvas = crearCanvasQr(contenedor.dataset.qrContenido, 8, 4);
        if (canvas) contenedor.appendChild(canvas);
        else contenedor.textContent = 'No se pudo generar el QR';
    });

    document.querySelector('[data-imprimir-etiquetas]')?.addEventListener('click', () => window.print());

    const panel = document.getElementById('panelQrUbicacion');
    if (!panel) return;

    const datos = {
        contenido: panel.dataset.qrContenido,
        codigo: panel.dataset.qrCodigo,
        nombre: panel.dataset.qrNombre,
        superior: panel.dataset.qrSuperior
    };
    const destino = panel.querySelector('[data-qr-destino]');
    const botonVer = document.querySelector('[data-ver-qr]');

    const asegurarQr = () => {
        if (destino.childElementCount) return true;
        const canvas = crearCanvasQr(datos.contenido);
        if (!canvas) return false;
        canvas.setAttribute('role', 'img');
        canvas.setAttribute('aria-label', `Código QR de ${datos.codigo}`);
        destino.appendChild(canvas);
        return true;
    };

    botonVer?.addEventListener('click', () => {
        if (!asegurarQr()) {
            mostrarErrorQr('No se pudo cargar el generador de códigos QR.');
            return;
        }
        panel.hidden = !panel.hidden;
        botonVer.textContent = panel.hidden ? 'Ver QR' : 'Ocultar QR';
        botonVer.setAttribute('aria-expanded', String(!panel.hidden));
    });

    document.querySelector('[data-descargar-qr]')?.addEventListener('click', () => {
        const etiqueta = crearEtiquetaPng(datos);
        if (!etiqueta) {
            mostrarErrorQr('No se pudo cargar el generador de códigos QR.');
            return;
        }
        const enlace = document.createElement('a');
        enlace.download = `${datos.codigo}.png`;
        enlace.href = etiqueta.toDataURL('image/png');
        document.body.appendChild(enlace);
        enlace.click();
        enlace.remove();
        notificarBreve('success', `Etiqueta ${datos.codigo}.png descargada`);
    });
}

function mostrarErrorQr(mensaje) {
    if (window.Swal) Swal.fire({ icon: 'error', title: 'Código QR', text: mensaje });
    else alert(mensaje);
}


/* =========================================================
   ESCANEO
   ========================================================= */

/**
 * Página "Escanear QR": cámara (BarcodeDetector o jsQR), foto del QR,
 * captura manual o lector USB (que escribe el código y pulsa Enter).
 */
function inicializarEscanerQr() {
    const contenedor = document.getElementById('escanerQr');
    if (!contenedor) return;

    const urlResolver = contenedor.dataset.urlResolver;
    const video = document.getElementById('videoEscaner');
    const estadoCamara = document.getElementById('estadoCamara');
    const botonCamara = document.getElementById('iniciarCamara');
    const estado = document.getElementById('estadoEscaneo');
    const formularioManual = document.getElementById('formCodigoManual');
    const inputManual = document.getElementById('codigoManual');
    const inputFoto = document.getElementById('fotoQr');

    let flujo = null;
    let detector = null;
    let resolviendo = false;
    let ultimoTexto = '';
    const lienzo = document.createElement('canvas');
    const contextoLienzo = lienzo.getContext('2d', { willReadFrequently: true });

    const mostrarEstado = (mensaje, tipo = '') => {
        estado.textContent = mensaje;
        estado.className = `estado-escaneo ${tipo}`;
        /* Los errores también se avisan, para que no pasen desapercibidos. */
        if (tipo === 'error') notificarBreve('error', mensaje);
        if (tipo === 'exito') notificarBreve('success', mensaje);
    };

    /* Problemas con la cámara: se explican en el visor y en un aviso. */
    const avisarCamara = (mensaje) => {
        estadoCamara.hidden = false;
        estadoCamara.textContent = mensaje;
        notificar('info', 'Cámara no disponible', mensaje);
    };

    const detenerCamara = () => {
        flujo?.getTracks().forEach((pista) => pista.stop());
        flujo = null;
        video.srcObject = null;
        botonCamara.textContent = 'Activar cámara';
    };

    /* Consulta al servidor si el código existe y está activo. */
    const resolver = async (texto, origen) => {
        if (resolviendo) return;
        const codigo = extraerCodigoUbicacion(texto);

        if (!codigo) {
            if (texto !== ultimoTexto) {
                mostrarEstado(
                    origen === 'manual'
                        ? 'El código debe tener el formato UBI-000001.'
                        : 'Este QR no pertenece a LabControl. Usa una etiqueta generada por el sistema.',
                    'error'
                );
            }
            ultimoTexto = texto;
            return;
        }

        resolviendo = true;
        mostrarEstado(`Buscando ${codigo}...`);

        try {
            const respuesta = await fetch(`${urlResolver}?codigo=${encodeURIComponent(codigo)}`, {
                headers: { Accept: 'application/json' }
            });
            const resultado = await respuesta.json();

            if (!resultado.exito) {
                mostrarEstado(resultado.mensaje, 'error');
                ultimoTexto = texto;
                return;
            }

            mostrarEstado(`${resultado.nombre} encontrada. Abriendo...`, 'exito');
            detenerCamara();

            /* Solo se navega a la URL interna que construye el servidor. */
            const destino = new URL(resultado.url, window.location.href);
            if (destino.origin === window.location.origin) {
                window.location.href = destino.href;
            }
        } catch (_) {
            mostrarEstado('No fue posible consultar el servidor. Revisa la conexión e inténtalo de nuevo.', 'error');
        } finally {
            setTimeout(() => { resolviendo = false; }, 1200);
        }
    };

    const leerFotograma = async () => {
        if (!flujo || video.readyState < 2) return null;

        if (detector) {
            const codigos = await detector.detect(video);
            return codigos[0]?.rawValue || null;
        }

        if (typeof jsQR !== 'function') return null;

        const escala = Math.min(1, 640 / video.videoWidth);
        lienzo.width = Math.floor(video.videoWidth * escala);
        lienzo.height = Math.floor(video.videoHeight * escala);
        contextoLienzo.drawImage(video, 0, 0, lienzo.width, lienzo.height);
        const imagen = contextoLienzo.getImageData(0, 0, lienzo.width, lienzo.height);
        return jsQR(imagen.data, imagen.width, imagen.height, { inversionAttempts: 'dontInvert' })?.data || null;
    };

    const ciclo = async () => {
        if (!flujo) return;
        try {
            const texto = await leerFotograma();
            if (texto) await resolver(texto, 'camara');
        } catch (_) {
            /* Un fotograma ilegible no detiene el escaneo. */
        }
        if (flujo) setTimeout(() => requestAnimationFrame(ciclo), 180);
    };

    const iniciarCamara = async () => {
        if (flujo) {
            detenerCamara();
            estadoCamara.hidden = false;
            estadoCamara.textContent = 'Cámara detenida.';
            return;
        }

        if (!window.isSecureContext) {
            avisarCamara('El navegador solo permite la cámara en conexiones seguras (HTTPS o localhost). Usa la foto del QR o escribe el código.');
            return;
        }

        if (!navigator.mediaDevices?.getUserMedia) {
            avisarCamara('Este navegador no permite usar la cámara. Usa la foto del QR, un lector externo o escribe el código.');
            return;
        }

        if ('BarcodeDetector' in window) {
            try {
                const formatos = await BarcodeDetector.getSupportedFormats();
                if (formatos.includes('qr_code')) detector = new BarcodeDetector({ formats: ['qr_code'] });
            } catch (_) {
                detector = null;
            }
        }

        if (!detector && typeof jsQR !== 'function') {
            avisarCamara('No se pudo cargar el lector de QR. Escribe el código manualmente.');
            return;
        }

        try {
            estadoCamara.textContent = 'Solicitando permiso para usar la cámara...';
            flujo = await navigator.mediaDevices.getUserMedia({
                video: { facingMode: { ideal: 'environment' } },
                audio: false
            });
            video.srcObject = flujo;
            await video.play();
            estadoCamara.hidden = true;
            botonCamara.textContent = 'Detener cámara';
            mostrarEstado('Apunta la cámara al código QR de la ubicación.');
            ciclo();
        } catch (error) {
            detenerCamara();
            avisarCamara(error?.name === 'NotAllowedError'
                ? 'Se negó el permiso para usar la cámara. Puedes permitirlo en la configuración del navegador o escribir el código.'
                : error?.name === 'NotFoundError'
                    ? 'No se encontró ninguna cámara en este dispositivo. Usa un lector externo o escribe el código.'
                    : 'No fue posible iniciar la cámara (puede estar en uso por otra aplicación).');
        }
    };

    botonCamara.addEventListener('click', iniciarCamara);

    formularioManual.addEventListener('submit', (evento) => {
        evento.preventDefault();
        ultimoTexto = '';
        resolver(inputManual.value, 'manual');
    });

    inputFoto?.addEventListener('change', async () => {
        const archivo = inputFoto.files[0];
        if (!archivo) return;

        if (!archivo.type.startsWith('image/')) {
            mostrarEstado('Selecciona una imagen.', 'error');
            return;
        }

        mostrarEstado('Leyendo la imagen...');
        try {
            const mapa = await createImageBitmap(archivo);
            const escala = Math.min(1, 1200 / Math.max(mapa.width, mapa.height));
            lienzo.width = Math.floor(mapa.width * escala);
            lienzo.height = Math.floor(mapa.height * escala);
            contextoLienzo.drawImage(mapa, 0, 0, lienzo.width, lienzo.height);

            let texto = null;
            if (detector) {
                texto = (await detector.detect(lienzo))[0]?.rawValue || null;
            }
            if (!texto && typeof jsQR === 'function') {
                const imagen = contextoLienzo.getImageData(0, 0, lienzo.width, lienzo.height);
                texto = jsQR(imagen.data, imagen.width, imagen.height)?.data || null;
            }

            if (!texto) {
                mostrarEstado('No se encontró un QR legible en la imagen. Toma la foto más cerca y con buena luz, o escribe el código.', 'error');
                return;
            }

            ultimoTexto = '';
            resolver(texto, 'foto');
        } catch (_) {
            mostrarEstado('No fue posible leer la imagen seleccionada.', 'error');
        } finally {
            inputFoto.value = '';
        }
    });

    window.addEventListener('pagehide', detenerCamara);
    inputManual.focus();
}

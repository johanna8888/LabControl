<?php
require_once dirname(__DIR__, 2) . '/includes/encabezado.php';
?>

<section class="hero">
    <div>
        <p class="hero-etiqueta">Ubicaciones</p>
        <h1>Escanear QR</h1>
        <p>Consulta el contenido de una ubicación leyendo su etiqueta con la cámara, con una foto o escribiendo su código.</p>
    </div>
</section>

<section class="seccion">
    <div id="escanerQr" class="escaner-qr"
         data-url-resolver="<?= escaparTexto(construirUrl('php/modulos/inventario/resolver_codigo.php')) ?>">
        <div>
            <div class="visor-camara">
                <video id="videoEscaner" playsinline muted aria-label="Vista de la cámara"></video>
                <span class="marco-escaneo" aria-hidden="true"></span>
                <p id="estadoCamara" class="estado-camara">Pulsa “Activar cámara” para leer una etiqueta.</p>
            </div>
            <div class="acciones-ubicacion">
                <button type="button" class="boton" id="iniciarCamara">Activar cámara</button>
                <label class="boton boton-secundario" for="fotoQr">Usar una foto del QR</label>
                <input id="fotoQr" type="file" accept="image/*" capture="environment" hidden>
            </div>
        </div>

        <div class="bloque-traslado">
            <h3>Escribir o leer con lector externo</h3>
            <p class="texto-suave">
                Escribe el código impreso en la etiqueta. Si usas un lector de códigos USB o Bluetooth,
                deja el cursor en este campo y escanea: el lector escribe el código y presiona Enter.
            </p>
            <form id="formCodigoManual" class="formulario-grid" autocomplete="off">
                <div class="campo campo-completo">
                    <label for="codigoManual">Código de ubicación</label>
                    <input id="codigoManual" name="codigo" type="text" maxlength="2048" placeholder="UBI-000001" inputmode="text"
                           autocapitalize="characters" spellcheck="false">
                </div>
                <button class="boton" type="submit">Buscar ubicación</button>
            </form>
            <p id="estadoEscaneo" class="estado-escaneo" role="status" aria-live="polite"></p>
        </div>
    </div>
</section>

<script src="<?= escaparTexto(urlRecurso('js/vendor/jsQR.js')) ?>"></script>
<?php require_once dirname(__DIR__, 2) . '/includes/pie.php'; ?>

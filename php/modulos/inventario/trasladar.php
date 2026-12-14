<?php
/**
 * Formulario único para asociar artículos a una ubicación (destino fijo)
 * y para trasladarlos entre ubicaciones (origen fijo o libre).
 * Las cantidades y unidades se vuelven a validar en guardar_traslado.php.
 */
require_once dirname(__DIR__, 2) . '/includes/encabezado.php';

$idOrigenFijo = obtenerIdGet('origen');
$idDestinoFijo = obtenerIdGet('destino');
$idArticuloInicial = obtenerIdGet('articulo');

$origenFijo = $idOrigenFijo ? obtenerUbicacion($conexion, $idOrigenFijo) : null;
$destinoFijo = $idDestinoFijo ? obtenerUbicacion($conexion, $idDestinoFijo) : null;

$errorPagina = '';
if ($idOrigenFijo && (!$origenFijo || estadoUbicacion($origenFijo) === 'BAJA')) {
    $errorPagina = 'La ubicación de origen no existe.';
} elseif ($idDestinoFijo && (!$destinoFijo || estadoUbicacion($destinoFijo) !== 'ACTIVA')) {
    $errorPagina = 'La ubicación de destino no existe o está inactiva; no puede recibir artículos.';
}

if ($origenFijo && !$errorPagina) {
    $articulos = consultarArticulosDeUbicacion($conexion, $idOrigenFijo);
} else {
    $articulos = $conexion->query("
        SELECT articulo.idArticulo, articulo.vNombre, articulo.vMarcaModelo, articulo.eTipoInventario,
               MAX(unidad.vNumeroSerie) AS serieGrupo, COUNT(unidad.idUnidadInventario) AS total
        FROM tbl_articulos articulo
        INNER JOIN tbl_unidades_inventario unidad
            ON unidad.idArticulo = articulo.idArticulo AND unidad.bActivo = 1
        WHERE articulo.bActivo = 1
        GROUP BY articulo.idArticulo, articulo.vNombre, articulo.vMarcaModelo, articulo.eTipoInventario
        ORDER BY articulo.vNombre, articulo.vMarcaModelo
    ")->fetchAll();
}

$ubicacionesDestino = consultarUbicacionesParaSelect($conexion);

if ($destinoFijo) {
    $titulo = 'Asociar artículos';
    $descripcion = 'Agrega artículos a ' . rutaUbicacion($destinoFijo['vNombreUbicacion'], $destinoFijo['vNombreSuperior'])
        . '. Si el artículo ya está en otra ubicación, se registrará como traslado.';
} else {
    $titulo = 'Trasladar artículos';
    $descripcion = $origenFijo
        ? 'Mueve artículos de ' . rutaUbicacion($origenFijo['vNombreUbicacion'], $origenFijo['vNombreSuperior']) . ' a otra ubicación.'
        : 'Mueve artículos entre ubicaciones. Cada movimiento queda registrado en el historial.';
}

$idRetorno = $destinoFijo['idUbicacion'] ?? $origenFijo['idUbicacion'] ?? null;
$urlCancelar = $idRetorno
    ? 'contenido_ubicacion.php?id=' . (int)$idRetorno . ($esModoPopup ? '&popup=1' : '')
    : 'ubicaciones.php';
?>

<section class="hero">
    <div>
        <p class="hero-etiqueta">Ubicaciones</p>
        <h1><?= escaparTexto($titulo) ?></h1>
        <p><?= escaparTexto($descripcion) ?></p>
    </div>
</section>

<section class="seccion">
<?php if ($errorPagina): ?>
    <div class="mensaje mensaje-error"><?= escaparTexto($errorPagina) ?></div>
    <a class="boton boton-secundario" href="ubicaciones.php">Volver a Ubicaciones</a>
<?php elseif (!$articulos): ?>
    <p class="tabla-vacia">
        <?= $origenFijo ? 'Esta ubicación no tiene artículos para trasladar.' : 'No hay artículos registrados en el inventario.' ?>
    </p>
    <a class="boton boton-secundario" href="<?= escaparTexto($urlCancelar) ?>">Volver</a>
<?php else: ?>
    <form id="formTraslado" class="formulario-traslado" method="post" action="guardar_traslado.php" data-evitar-doble-envio data-avisar-cambios novalidate
          data-url-unidades="<?= escaparTexto(construirUrl('php/modulos/inventario/unidades_movibles.php')) ?>"
          data-origen-fijo="<?= $origenFijo ? (int)$origenFijo['idUbicacion'] : '' ?>"
          data-destino-fijo="<?= $destinoFijo ? (int)$destinoFijo['idUbicacion'] : '' ?>">
        <?= campoCsrf() ?>
        <input type="hidden" name="volver" value="<?= $idRetorno ? (int)$idRetorno : '' ?>">
        <?php if ($esModoPopup): ?><input type="hidden" name="popup" value="1"><?php endif; ?>

        <div class="bloque-traslado">
            <h3>1. Artículo</h3>
            <div class="formulario-grid">
                <div class="campo campo-completo">
                    <label for="articuloTraslado">Artículo</label>
                    <select id="articuloTraslado" name="idArticulo" required data-buscable="Escribe el nombre, la marca o el modelo...">
                        <option value="">Selecciona un artículo...</option>
                        <?php foreach (['CONTABLE' => 'Inventario contable', 'NO_CONTABLE' => 'Inventario no contable'] as $tipoInventario => $grupo): ?>
                            <optgroup label="<?= escaparTexto($grupo) ?>">
                                <?php foreach ($articulos as $articulo): ?>
                                    <?php if ($articulo['eTipoInventario'] !== $tipoInventario) continue; ?>
                                    <option value="<?= (int)$articulo['idArticulo'] ?>" <?= $idArticuloInicial === (int)$articulo['idArticulo'] ? 'selected' : '' ?>>
                                        <?= escaparTexto($articulo['vNombre'] . ($articulo['vMarcaModelo'] ? ' · ' . $articulo['vMarcaModelo'] : '') . (!empty($articulo['serieGrupo']) ? ' · Serie: '.$articulo['serieGrupo'] : '') . ' (' . (int)$articulo['total'] . ' u.)') ?>
                                    </option>
                                <?php endforeach; ?>
                            </optgroup>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
        </div>

        <div class="bloque-traslado" id="bloqueOrigenTraslado" hidden>
            <h3>2. Origen y unidades</h3>
            <div class="formulario-grid">
                <div class="campo campo-completo">
                    <label for="origenTraslado">Ubicación de origen</label>
                    <?php if ($origenFijo): ?>
                        <input type="text" readonly value="<?= escaparTexto(rutaUbicacion($origenFijo['vNombreUbicacion'], $origenFijo['vNombreSuperior']) . ' · ' . $origenFijo['vCodigoUbicacion']) ?>">
                        <input type="hidden" id="origenTraslado" name="origen" value="<?= (int)$origenFijo['idUbicacion'] ?>">
                    <?php else: ?>
                        <select id="origenTraslado" name="origen" required></select>
                    <?php endif; ?>
                </div>
            </div>

            <p class="texto-suave" id="ayudaUnidadesTraslado"></p>

            <div id="grupoUnidadesIdentificadas" hidden>
                <p><strong>Unidades identificadas</strong> (no contables o con inventario o resguardo individual): selecciónalas una por una.</p>
                <ul class="lista-unidades-traslado" id="listaUnidadesTraslado"></ul>
            </div>

            <div class="cantidad-sin-identificar" id="grupoCantidadTraslado" hidden>
                <label for="cantidadTraslado"><strong>Unidades sin identificar a mover</strong></label>
                <input id="cantidadTraslado" name="cantidad" type="number" min="0" step="1" value="0" inputmode="numeric">
                <span class="texto-suave" id="maximoCantidadTraslado"></span>
            </div>
        </div>

        <div class="bloque-traslado" id="bloqueDestinoTraslado" hidden>
            <h3>3. Destino y motivo</h3>
            <div class="formulario-grid">
                <div class="campo">
                    <label for="destinoTraslado">Ubicación de destino</label>
                    <?php if ($destinoFijo): ?>
                        <input type="text" readonly value="<?= escaparTexto(rutaUbicacion($destinoFijo['vNombreUbicacion'], $destinoFijo['vNombreSuperior']) . ' · ' . $destinoFijo['vCodigoUbicacion']) ?>">
                        <input type="hidden" id="destinoTraslado" name="destino" value="<?= (int)$destinoFijo['idUbicacion'] ?>">
                    <?php else: ?>
                        <select id="destinoTraslado" name="destino" required data-buscable="Escribe el nombre o el código de la ubicación...">
                            <option value="">Selecciona el destino...</option>
                            <?= renderizarOpcionesUbicacion($ubicacionesDestino) ?>
                        </select>
                        <small>Solo se muestran ubicaciones activas.</small>
                    <?php endif; ?>
                </div>

                <div class="campo">
                    <label for="motivoTraslado">Motivo</label>
                    <textarea id="motivoTraslado" name="motivo" rows="3" minlength="3" maxlength="255" required
                              placeholder="Ej. Reorganización del laboratorio"><?= $destinoFijo ? 'Asociación a ' . escaparTexto($destinoFijo['vNombreUbicacion']) : '' ?></textarea>
                </div>
            </div>
        </div>

        <div class="resumen-traslado incompleto" id="resumenTraslado" role="status" aria-live="polite">
            Selecciona un artículo para comenzar.
        </div>

        <div class="acciones-formulario">
            <button class="boton" type="submit" id="confirmarTraslado"><?= $destinoFijo ? 'Asociar' : 'Trasladar' ?></button>
            <a class="boton boton-secundario" href="<?= escaparTexto($urlCancelar) ?>">Cancelar</a>
        </div>
    </form>
<?php endif; ?>
</section>

<?php require_once dirname(__DIR__, 2) . '/includes/pie.php'; ?>

<?php
require_once dirname(__DIR__, 2) . '/includes/encabezado.php';

/* Se puede abrir por id (listado) o por código (escaneo / búsqueda manual). */
$idUbicacion = obtenerIdGet('id');
$ubicacion = null;

if ($idUbicacion) {
    $ubicacion = obtenerUbicacion($conexion, $idUbicacion);
} elseif (($codigo = normalizarCodigoUbicacion((string)($_GET['codigo'] ?? ''))) !== null) {
    $ubicacion = obtenerUbicacionPorCodigo($conexion, $codigo);
}

if (!$ubicacion) {
    ?>
    <section class="seccion estado-vacio-ubicacion">
        <h2>Ubicación no encontrada</h2>
        <p>El código o enlace no corresponde a ninguna ubicación registrada en LabControl.</p>
        <a class="boton" href="ubicaciones.php">Ir a Ubicaciones</a>
    </section>
    <?php
    require_once dirname(__DIR__, 2) . '/includes/pie.php';
    exit;
}

$idUbicacion = (int)$ubicacion['idUbicacion'];
$estado = estadoUbicacion($ubicacion);
$esPrincipal = $ubicacion['idUbicacionPadre'] === null;
$rutaCompleta = rutaUbicacion($ubicacion['vNombreUbicacion'], $ubicacion['vNombreSuperior']);

$resumen = resumenContenidoUbicacion($conexion, $idUbicacion);
$articulos = consultarArticulosDeUbicacion($conexion, $idUbicacion);
$unidades = consultarUnidadesDeUbicacion($conexion, $idUbicacion);
$dependientes = $esPrincipal ? consultarDependientesUbicacion($conexion, $idUbicacion) : [];
$resumenTotal = $dependientes ? resumenContenidoUbicacion($conexion, $idUbicacion, true) : null;

$unidadesPorArticulo = [];
foreach ($unidades as $unidad) {
    $unidadesPorArticulo[(int)$unidad['idArticulo']][] = $unidad;
}

$sufijoPopup = $esModoPopup ? '&popup=1' : '';
?>

<section class="hero hero-ubicacion">
    <div>
        <p class="hero-etiqueta"><?= escaparTexto(nombreTipoUbicacion($ubicacion['eTipoUbicacion'])) ?></p>
        <h1><?= escaparTexto($ubicacion['vNombreUbicacion']) ?></h1>
        <p>
            <code class="codigo-ubicacion"><?= escaparTexto($ubicacion['vCodigoUbicacion']) ?></code>
            <?php if (!$esPrincipal): ?>
                · en <a href="contenido_ubicacion.php?id=<?= (int)$ubicacion['idUbicacionPadre'] ?><?= $sufijoPopup ?>"><?= escaparTexto($ubicacion['vNombreSuperior']) ?></a>
            <?php endif; ?>
        </p>
    </div>
</section>

<?php if ($estado !== 'ACTIVA'): ?>
    <div class="mensaje mensaje-error aviso-ubicacion" role="status">
        <?= $estado === 'BAJA'
            ? 'Esta ubicación fue eliminada el ' . escaparTexto(date('d/m/Y', strtotime($ubicacion['dtFechaBaja']))) . '. Se muestra solo para consulta del historial.'
            : 'Esta ubicación está inactiva: no puede recibir artículos hasta que se active de nuevo.' ?>
    </div>
<?php endif; ?>

<section class="seccion">
    <div class="ficha-ubicacion">
        <div class="ficha-datos">
            <div class="ficha-dato"><strong>Código</strong><?= escaparTexto($ubicacion['vCodigoUbicacion']) ?></div>
            <div class="ficha-dato"><strong>Tipo</strong><?= escaparTexto(nombreTipoUbicacion($ubicacion['eTipoUbicacion'])) ?></div>
            <div class="ficha-dato"><strong>Ubicación principal</strong><?= escaparTexto($ubicacion['vNombreSuperior'] ?: '— (es principal)') ?></div>
            <div class="ficha-dato ficha-observaciones"><strong>Descripción de la posición</strong><?= escaparTexto($ubicacion['vDescripcionPosicion'] ?: 'Sin descripción') ?></div>
        </div>
        <?php if ($ubicacion['vRutaFoto']): ?>
            <img class="foto-ubicacion" src="<?= escaparTexto(construirUrl($ubicacion['vRutaFoto'])) ?>" alt="Fotografía de referencia de <?= escaparTexto($rutaCompleta) ?>">
        <?php endif; ?>
    </div>

    <div class="resumen-ubicacion" aria-label="Resumen del contenido">
        <article class="dashboard-card"><span class="numero"><?= $resumen['articulos'] ?></span><span class="texto">Artículos diferentes</span></article>
        <article class="dashboard-card"><span class="numero"><?= $resumen['unidades'] ?></span><span class="texto">Unidades asignadas</span></article>
        <article class="dashboard-card tarjeta-disponible"><span class="numero"><?= $resumen['disponibles'] ?></span><span class="texto">Disponibles aquí</span></article>
        <article class="dashboard-card tarjeta-prestada"><span class="numero"><?= $resumen['prestadas'] ?></span><span class="texto">Prestadas (fuera)</span></article>
        <article class="dashboard-card tarjeta-no-disponible"><span class="numero"><?= $resumen['noDisponibles'] ?></span><span class="texto">Dañadas / no disponibles</span></article>
    </div>
    <?php if ($resumenTotal): ?>
        <p class="texto-suave">
            Incluyendo sus gavetas y cajas: <strong><?= $resumenTotal['unidades'] ?></strong> unidades
            (<?= $resumenTotal['disponibles'] ?> disponibles, <?= $resumenTotal['prestadas'] ?> prestadas,
            <?= $resumenTotal['noDisponibles'] ?> no disponibles).
        </p>
    <?php endif; ?>

    <div class="acciones-ubicacion">
        <?php if ($estado === 'ACTIVA'): ?>
            <a class="boton" href="trasladar.php?destino=<?= $idUbicacion ?><?= $sufijoPopup ?>">Asociar artículos</a>
        <?php endif; ?>
        <?php if ($resumen['unidades'] > 0 && $estado !== 'BAJA'): ?>
            <a class="boton boton-secundario" href="trasladar.php?origen=<?= $idUbicacion ?><?= $sufijoPopup ?>">Trasladar artículos</a>
        <?php endif; ?>
        <?php if ($estado !== 'BAJA'): ?>
            <button type="button" class="boton boton-secundario" data-ver-qr>Ver QR</button>
            <button type="button" class="boton boton-secundario" data-descargar-qr>Descargar PNG</button>
            <a class="boton boton-secundario" href="etiquetas.php?ids[]=<?= $idUbicacion ?>" target="_blank" rel="noopener">Imprimir etiqueta</a>
        <?php endif; ?>
        <a class="boton boton-secundario" href="historial_movimientos.php?ubicacion=<?= $esPrincipal ? 'p' : '' ?><?= $idUbicacion ?><?= $sufijoPopup ?>">Historial</a>
    </div>

    <div id="panelQrUbicacion" class="panel-qr-ubicacion" hidden
         data-qr-contenido="<?= escaparTexto(contenidoQrUbicacion($ubicacion['vCodigoUbicacion'])) ?>"
         data-qr-codigo="<?= escaparTexto($ubicacion['vCodigoUbicacion']) ?>"
         data-qr-nombre="<?= escaparTexto($ubicacion['vNombreUbicacion']) ?>"
         data-qr-superior="<?= escaparTexto($ubicacion['vNombreSuperior'] ?? '') ?>">
        <div class="qr-lienzo" data-qr-destino></div>
        <p>
            El QR contiene únicamente <code><?= escaparTexto(contenidoQrUbicacion($ubicacion['vCodigoUbicacion'])) ?></code>.
            No cambia al modificar el nombre o el contenido de la ubicación.
        </p>
    </div>
</section>

<section class="seccion">
    <div class="cabecera-seccion-inline">
        <div>
            <h2>Artículos en esta ubicación</h2>
            <p>Las unidades <strong>prestadas</strong> tienen asignada esta ubicación, pero no están físicamente aquí hasta su devolución.</p>
        </div>
    </div>

    <div class="tabla-responsive">
        <table>
            <thead>
                <tr>
                    <th>Artículo</th>
                    <th>Inventario</th>
                    <th>Asignadas</th>
                    <th>Disponibles</th>
                    <th>Prestadas</th>
                    <th>No disponibles</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$articulos): ?>
                <tr><td colspan="7" class="tabla-vacia">Esta ubicación no tiene artículos asignados<?= $estado === 'ACTIVA' ? '. Usa “Asociar artículos” para agregar.' : '.' ?></td></tr>
            <?php else: ?>
                <?php foreach ($articulos as $articulo): ?>
                    <?php $idArticuloFila = (int)$articulo['idArticulo']; ?>
                    <tr>
                        <td>
                            <strong><?= escaparTexto($articulo['vNombre']) ?></strong>
                            <?php if ($articulo['vMarcaModelo']): ?><small class="texto-suave d-block"><?= escaparTexto($articulo['vMarcaModelo']) ?></small><?php endif; ?>
                        </td>
                        <td><?= $articulo['eTipoInventario'] === 'CONTABLE' ? 'Contable' : 'No contable' ?></td>
                        <td><strong><?= (int)$articulo['total'] ?></strong></td>
                        <td><span class="etiqueta etiqueta-verde"><?= (int)$articulo['disponibles'] ?></span></td>
                        <td><span class="etiqueta etiqueta-amarilla"><?= (int)$articulo['prestadas'] ?></span></td>
                        <td><span class="etiqueta etiqueta-roja"><?= (int)$articulo['noDisponibles'] ?></span></td>
                        <td>
                            <div class="acciones-tabla">
                                <a class="boton boton-secundario"
                                   href="detalle.php?<?= $articulo['eTipoInventario'] === 'CONTABLE' ? 'idArticulo=' . $idArticuloFila : 'idUnidad=' . (int)$articulo['idPrimeraUnidad'] ?><?= $sufijoPopup ?>">
                                    Detalles
                                </a>
                                <?php if ($estado !== 'BAJA' && (int)$articulo['total'] > (int)$articulo['prestadas']): ?>
                                    <a class="boton boton-secundario" href="trasladar.php?origen=<?= $idUbicacion ?>&articulo=<?= $idArticuloFila ?><?= $sufijoPopup ?>">Trasladar</a>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <tr class="fila-unidades-articulo">
                        <td colspan="7">
                            <details>
                                <summary>Ver <?= count($unidadesPorArticulo[$idArticuloFila] ?? []) ?> unidad(es)</summary>
                                <ul class="lista-unidades-ubicacion">
                                    <?php foreach ($unidadesPorArticulo[$idArticuloFila] ?? [] as $unidad): ?>
                                        <li>
                                            <span>#<?= (int)$unidad['idUnidadInventario'] ?></span>
                                            <span>Serie: <?= escaparTexto($unidad['vNumeroSerie'] ?: '—') ?></span>
                                            <span>Inv.: <?= escaparTexto($unidad['vNumeroInventario'] ?: '—') ?></span>
                                            <span><?= escaparTexto($unidad['vNombreEstado']) ?></span>
                                            <?php if ($unidad['eDisponibilidad'] === 'PRESTADO'): ?>
                                                <span class="etiqueta etiqueta-amarilla">Prestada<?= $unidad['prestadoA'] ? ' a ' . escaparTexto($unidad['prestadoA']) : '' ?></span>
                                            <?php elseif ($unidad['eDisponibilidad'] === 'NO_DISPONIBLE'): ?>
                                                <span class="etiqueta etiqueta-roja">No disponible</span>
                                            <?php else: ?>
                                                <span class="etiqueta etiqueta-verde">Disponible</span>
                                            <?php endif; ?>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            </details>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php if ($esPrincipal): ?>
<section class="seccion">
    <div class="cabecera-seccion-inline">
        <div>
            <h2>Ubicaciones dependientes</h2>
            <p>Gavetas y cajas que se encuentran dentro de <?= escaparTexto($ubicacion['vNombreUbicacion']) ?>.</p>
        </div>
    </div>

    <div class="tabla-responsive">
        <table>
            <thead>
                <tr><th>Código</th><th>Nombre</th><th>Tipo</th><th>Posición</th><th>Unidades</th><th>Estado</th><th></th></tr>
            </thead>
            <tbody>
            <?php if (!$dependientes): ?>
                <tr><td colspan="7" class="tabla-vacia">No hay gavetas ni cajas registradas en esta ubicación.</td></tr>
            <?php else: ?>
                <?php foreach ($dependientes as $dependiente): ?>
                    <tr>
                        <td><code class="codigo-ubicacion"><?= escaparTexto($dependiente['vCodigoUbicacion']) ?></code></td>
                        <td><?= escaparTexto($dependiente['vNombreUbicacion']) ?></td>
                        <td><?= escaparTexto(nombreTipoUbicacion($dependiente['eTipoUbicacion'])) ?></td>
                        <td><?= escaparTexto($dependiente['vDescripcionPosicion'] ?: '—') ?></td>
                        <td><?= (int)$dependiente['unidades'] ?></td>
                        <td><?= (int)$dependiente['bActivo'] === 1 ? '<span class="etiqueta etiqueta-verde">Activa</span>' : '<span class="etiqueta etiqueta-amarilla">Inactiva</span>' ?></td>
                        <td><a class="boton boton-secundario" href="contenido_ubicacion.php?id=<?= (int)$dependiente['idUbicacion'] ?><?= $sufijoPopup ?>">Ver contenido</a></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php endif; ?>

<script src="<?= escaparTexto(urlRecurso('js/vendor/qrcode-generator.js')) ?>"></script>
<?php require_once dirname(__DIR__, 2) . '/includes/pie.php'; ?>

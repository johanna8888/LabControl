<?php
require_once dirname(__DIR__, 2) . '/includes/encabezado.php';

$idUnidad = obtenerIdGet('idUnidad');
$idArticulo = obtenerIdGet('idArticulo');

if (!$idUnidad && !$idArticulo) {
    exit('No se indicó un artículo válido.');
}

$condicion = $idUnidad ? 'unidad.idUnidadInventario = ?' : 'articulo.idArticulo = ?';
$identificador = $idUnidad ?: $idArticulo;

$consulta = $conexion->prepare("
    SELECT
        unidad.idUnidadInventario,
        articulo.idArticulo,
        articulo.vNombre,
        articulo.vMarcaModelo,
        articulo.eTipoInventario,
        unidad.vNumeroSerie,
        unidad.vNumeroInventario,
        unidad.vNumeroResguardo,
        responsable.vNombreResponsable,
        estado.vNombreEstado,
        ubicacion.vNombreUbicacion,
        unidad.vObservaciones,
        unidad.vRutaImagen,
        unidad.eDisponibilidad,
        unidad.bPermitePrestamo,
        (SELECT COUNT(*) FROM tbl_prestamos prestamo WHERE prestamo.idUnidadInventario = unidad.idUnidadInventario) AS vecesPrestado,
        (SELECT COUNT(*) FROM tbl_reportes_dano reporte WHERE reporte.idUnidadInventario = unidad.idUnidadInventario) AS totalDanos
    FROM tbl_unidades_inventario unidad
    INNER JOIN tbl_articulos articulo ON articulo.idArticulo = unidad.idArticulo
    LEFT JOIN tbl_responsables responsable ON responsable.idResponsable = unidad.idResponsable
    LEFT JOIN tbl_estados_fisicos estado ON estado.idEstadoFisico = unidad.idEstadoFisico
    LEFT JOIN tbl_ubicaciones ubicacion ON ubicacion.idUbicacion = unidad.idUbicacion
    WHERE {$condicion} AND unidad.bActivo = 1
    ORDER BY unidad.idUnidadInventario ASC
    LIMIT 1
");
$consulta->execute([$identificador]);
$articulo = $consulta->fetch();

if (!$articulo) {
    exit('El artículo no existe.');
}

$qImagenes = $conexion->prepare("SELECT vRutaImagen FROM tbl_imagenes_inventario WHERE idUnidadInventario=? ORDER BY iOrden,idImagenInventario");
$qImagenes->execute([(int)$articulo['idUnidadInventario']]);
$imagenesArticulo = array_column($qImagenes->fetchAll(), 'vRutaImagen');
if (!$imagenesArticulo && !empty($articulo['vRutaImagen'])) $imagenesArticulo[] = $articulo['vRutaImagen'];

$prestamoActivo = null;
if ($articulo['eDisponibilidad'] === 'PRESTADO') {
    $q=$conexion->prepare("SELECT vNombrePersona,eTipoPersona,vIdentificador,dtFechaPrestamo,vFolioPrestamo FROM tbl_prestamos WHERE idUnidadInventario=? AND eEstadoPrestamo='ACTIVO' ORDER BY dtFechaPrestamo DESC LIMIT 1");
    $q->execute([(int)$articulo['idUnidadInventario']]); $prestamoActivo=$q->fetch() ?: null;
}
$q=$conexion->prepare("SELECT eOrigenReporte,vNombrePersona,eTipoPersona,vIdentificador,vMotivo,vDetalle,dtFechaReporte FROM tbl_reportes_dano WHERE idUnidadInventario=? AND eEstadoReporte='ABIERTO' ORDER BY dtFechaReporte DESC LIMIT 1");
$q->execute([(int)$articulo['idUnidadInventario']]); $danoActivo=$q->fetch() ?: null;
?>

<section class="hero">
    <div>
        <p class="hero-etiqueta">Ficha del artículo</p>
        <h1><?= escaparTexto($articulo['vNombre']) ?></h1>
        <p>Consulta la información completa del artículo, su uso y sus reportes de daño.</p>
    </div>
</section>

<section class="ficha-articulo">
    <aside class="ficha-imagen">
        <?php if ($imagenesArticulo): ?>
            <button type="button" class="boton-imagen-principal" data-abrir-galeria="0" aria-label="Ver imágenes en grande">
                <img class="imagen-articulo" src="<?= escaparTexto(construirUrl($imagenesArticulo[0])) ?>" alt="Imagen del artículo">
            </button>
            <?php if (count($imagenesArticulo) > 1): ?>
                <div class="galeria-miniaturas">
                    <?php foreach ($imagenesArticulo as $i=>$ruta): ?>
                        <button type="button" data-abrir-galeria="<?= $i ?>"><img src="<?= escaparTexto(construirUrl($ruta)) ?>" alt="Imagen <?= $i+1 ?>"></button>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <div class="imagen-articulo"></div>
        <?php endif; ?>
    </aside>

    <div class="ficha-contenido">
        <div class="ficha-resumen">
            <span class="etiqueta etiqueta-verde">
                <?= escaparTexto($articulo['vNombreEstado']) ?>
            </span>

            <span class="etiqueta <?= $articulo['eDisponibilidad'] === 'DISPONIBLE' ? 'etiqueta-verde' : 'etiqueta-amarilla' ?>">
                <?= escaparTexto($articulo['eDisponibilidad']) ?>
            </span>

            <span class="etiqueta etiqueta-amarilla">
                <?= escaparTexto($articulo['eTipoInventario']) ?>
            </span>
        </div>

        <div class="ficha-datos">
            <div class="ficha-dato">
                <strong>Marca / Modelo</strong>
                <?= escaparTexto($articulo['vMarcaModelo'] ?: '—') ?>
            </div>

            <div class="ficha-dato">
                <strong>Serie</strong>
                <?= escaparTexto($articulo['vNumeroSerie'] ?: '—') ?>
            </div>

            <div class="ficha-dato">
                <strong>No. inventario</strong>
                <?= escaparTexto($articulo['vNumeroInventario'] ?: '—') ?>
            </div>

            <div class="ficha-dato">
                <strong>No. resguardo</strong>
                <?= escaparTexto($articulo['vNumeroResguardo'] ?: '—') ?>
            </div>

            <div class="ficha-dato">
                <strong>Responsable</strong>
                <?= escaparTexto($articulo['vNombreResponsable'] ?: '—') ?>
            </div>

            <div class="ficha-dato">
                <strong>Ubicación</strong>
                <?= escaparTexto($articulo['vNombreUbicacion'] ?: '—') ?>
            </div>

            <div class="ficha-dato">
                <strong>Se puede prestar</strong>
                <?= (int)$articulo['bPermitePrestamo'] === 1 ? 'Sí' : 'No' ?>
            </div>

            <div class="ficha-dato">
                <strong>Veces prestado</strong>
                <?= (int)$articulo['vecesPrestado'] ?>
            </div>

            <div class="ficha-dato">
                <strong>Reportes de daño</strong>
                <?= (int)$articulo['totalDanos'] ?>
            </div>

            <div class="ficha-dato ficha-observaciones">
                <strong>Observaciones</strong>
                <?= escaparTexto($articulo['vObservaciones'] ?: 'Sin observaciones') ?>
            </div>
        </div>


        <?php if ($danoActivo || $prestamoActivo): ?>
        <div class="estado-contextual">
            <h3>Estado actual del artículo</h3>
            <?php if ($danoActivo): ?>
                <div class="estado-contextual-item estado-danado">
                    <strong>Dañado</strong>
                    <?php if (($danoActivo['eOrigenReporte'] ?? '') === 'PERSONA'): ?>
                        <span>
                            <b>Reportado por:</b>
                            <?= escaparTexto($danoActivo['vNombrePersona'] ?: 'Sin nombre') ?>
                            <?php if (!empty($danoActivo['vIdentificador'])): ?>
                                (<?= escaparTexto($danoActivo['vIdentificador']) ?>)
                            <?php endif; ?>
                        </span>
                        <?php if (!empty($danoActivo['eTipoPersona'])): ?>
                            <span><b>Tipo:</b> <?= escaparTexto($danoActivo['eTipoPersona']) ?></span>
                        <?php endif; ?>
                    <?php else: ?>
                        <span><b>Origen:</b> Otra causa</span>
                    <?php endif; ?>
                    <span><b>Motivo:</b> <?= escaparTexto($danoActivo['vMotivo']) ?></span>
                    <?php if (!empty($danoActivo['vDetalle'])): ?><span><b>Detalle:</b> <?= escaparTexto($danoActivo['vDetalle']) ?></span><?php endif; ?>
                </div>
            <?php endif; ?>
            <?php if ($prestamoActivo): ?>
                <div class="estado-contextual-item estado-prestado">
                    <strong>Prestado</strong>
                    <span><b>A:</b> <?= escaparTexto($prestamoActivo['vNombrePersona']) ?> (<?= escaparTexto($prestamoActivo['vIdentificador']) ?>)</span>
                    <span><b>Desde:</b> <?= escaparTexto($prestamoActivo['dtFechaPrestamo']) ?></span>
                </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <?php if ($idUnidad): ?>
            <div class="ficha-acciones">
                <a
                    class="boton"
                    href="formulario.php?id=<?= (int)$articulo['idUnidadInventario'] ?><?= $esModoPopup ? '&popup=1' : '' ?>"
                >
                    Editar artículo
                </a>
            </div>
        <?php endif; ?>
    </div>
</section>


<?php if ($imagenesArticulo): ?>
<div id="galeriaArticulo" class="galeria-modal" aria-hidden="true" data-imagenes='<?= escaparTexto(json_encode(array_map(fn($r)=>construirUrl($r), $imagenesArticulo), JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE)) ?>'>
    <button type="button" class="galeria-cerrar" data-cerrar-galeria>×</button>
    <button type="button" class="galeria-anterior" data-galeria-anterior>‹</button>
    <img id="galeriaImagenGrande" src="" alt="Imagen ampliada del artículo">
    <button type="button" class="galeria-siguiente" data-galeria-siguiente>›</button>
    <div id="galeriaContador" class="galeria-contador"></div>
</div>
<?php endif; ?>

<?php require_once dirname(__DIR__, 2) . '/includes/pie.php'; ?>

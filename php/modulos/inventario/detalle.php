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
        ubicacion.idUbicacion,
        ubicacion.vNombreUbicacion,
        ubicacion.vCodigoUbicacion,
        superiorUbicacion.vNombreUbicacion AS vNombreSuperiorUbicacion,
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
    LEFT JOIN tbl_ubicaciones superiorUbicacion ON superiorUbicacion.idUbicacion = ubicacion.idUbicacionPadre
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
    $q=$conexion->prepare("SELECT vNombrePersona,eTipoPersona,vIdentificador,dtFechaPrestamo,vFolioPrestamo FROM tbl_prestamos WHERE idUnidadInventario=? AND eEstadoPrestamo IN ('ACTIVO','ATRASADO') ORDER BY dtFechaPrestamo DESC LIMIT 1");
    $q->execute([(int)$articulo['idUnidadInventario']]); $prestamoActivo=$q->fetch() ?: null;
}
$q=$conexion->prepare("SELECT eOrigenReporte,vNombrePersona,eTipoPersona,vIdentificador,vMotivo,vDetalle,dtFechaReporte FROM tbl_reportes_dano WHERE idUnidadInventario=? AND eEstadoReporte='ABIERTO' ORDER BY dtFechaReporte DESC LIMIT 1");
$q->execute([(int)$articulo['idUnidadInventario']]); $danoActivo=$q->fetch() ?: null;

$unidadesContables = [];
if ($idArticulo && $articulo['eTipoInventario'] === 'CONTABLE') {
    $qUnidades = $conexion->prepare("
        SELECT
            unidad.idUnidadInventario,
            unidad.vNumeroSerie,
            unidad.vNumeroInventario,
            unidad.vNumeroResguardo,
            unidad.eDisponibilidad,
            estado.vNombreEstado,
            ubicacion.vNombreUbicacion,
            superiorUbicacion.vNombreUbicacion AS vNombreSuperiorUbicacion
        FROM tbl_unidades_inventario unidad
        LEFT JOIN tbl_estados_fisicos estado
            ON estado.idEstadoFisico = unidad.idEstadoFisico
        LEFT JOIN tbl_ubicaciones ubicacion ON ubicacion.idUbicacion = unidad.idUbicacion
        LEFT JOIN tbl_ubicaciones superiorUbicacion ON superiorUbicacion.idUbicacion = ubicacion.idUbicacionPadre
        WHERE unidad.idArticulo = ?
          AND unidad.bActivo = 1
        ORDER BY unidad.idUnidadInventario
    ");
    $qUnidades->execute([$idArticulo]);
    $unidadesContables = $qUnidades->fetchAll();
}

/* Distribución del artículo entre ubicaciones (todas sus unidades). */
$distribucionArticulo = consultarDistribucionArticulo($conexion, (int)$articulo['idArticulo']);
$sufijoPopup = $esModoPopup ? '&popup=1' : '';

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
        <?php
        $estadoPrincipal = 'DISPONIBLE';
        $claseEstadoPrincipal = 'etiqueta-verde';

        $estadoFisicoActual = mb_strtoupper(trim((string)($articulo['vNombreEstado'] ?? '')));

        if ($estadoFisicoActual === 'FUERA DE SERVICIO') {
            $estadoPrincipal = 'FUERA DE SERVICIO';
            $claseEstadoPrincipal = 'etiqueta-roja';
        } elseif ($estadoFisicoActual === 'DAÑADO' || $danoActivo) {
            $estadoPrincipal = 'DAÑADO';
            $claseEstadoPrincipal = 'etiqueta-roja';
        } elseif ($prestamoActivo) {
            $estadoPrincipal = 'PRESTADO';
            $claseEstadoPrincipal = 'etiqueta-amarilla';
        } elseif ($articulo['eDisponibilidad'] === 'NO_DISPONIBLE') {
            $estadoPrincipal = 'NO DISPONIBLE';
            $claseEstadoPrincipal = 'etiqueta-amarilla';
        }
        ?>

        <div class="estado-principal-articulo">
            <span class="estado-principal-titulo">Estado actual</span>
            <span class="etiqueta <?= $claseEstadoPrincipal ?>"><?= escaparTexto($estadoPrincipal) ?></span>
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
                <strong>Ubicación<?= $idArticulo && count($distribucionArticulo) > 1 ? ' (primera unidad)' : '' ?></strong>
                <?php if ($articulo['idUbicacion']): ?>
                    <a href="contenido_ubicacion.php?id=<?= (int)$articulo['idUbicacion'] ?><?= $sufijoPopup ?>">
                        <?= escaparTexto(rutaUbicacion($articulo['vNombreUbicacion'], $articulo['vNombreSuperiorUbicacion'])) ?>
                    </a>
                    <code class="codigo-ubicacion"><?= escaparTexto($articulo['vCodigoUbicacion']) ?></code>
                <?php else: ?>
                    Sin ubicación
                <?php endif; ?>
            </div>

            <div class="ficha-dato">
                <strong>Tipo de inventario</strong>
                <?= escaparTexto($articulo['eTipoInventario']) ?>
            </div>

            <div class="ficha-dato">
                <strong>Estado físico</strong>
                <?= escaparTexto($articulo['vNombreEstado'] ?: '—') ?>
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
                    <strong>Daño registrado</strong>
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

        <div class="ficha-acciones">
            <?php if ($idUnidad): ?>
                <a
                    class="boton"
                    href="formulario.php?id=<?= (int)$articulo['idUnidadInventario'] ?><?= $sufijoPopup ?>"
                >
                    Editar artículo
                </a>
            <?php endif; ?>
            <a class="boton boton-secundario"
               href="trasladar.php?articulo=<?= (int)$articulo['idArticulo'] ?><?= $idUnidad && $articulo['idUbicacion'] ? '&origen=' . (int)$articulo['idUbicacion'] : '' ?><?= $sufijoPopup ?>">
                Trasladar
            </a>
            <a class="boton boton-secundario" href="historial_movimientos.php?articulo=<?= urlencode($articulo['vNombre']) ?><?= $sufijoPopup ?>">
                Historial de ubicaciones
            </a>
        </div>
    </div>
</section>

<?php if ($distribucionArticulo): ?>
<section class="seccion">
    <div class="cabecera-seccion-inline">
        <div>
            <h2>Distribución por ubicación</h2>
            <p>Dónde se encuentran las unidades de este artículo. La suma coincide con el total del inventario.</p>
        </div>
    </div>

    <div class="tabla-responsive">
        <table>
            <thead>
                <tr><th>Ubicación</th><th>Unidades</th><th>Disponibles</th><th>Prestadas</th><th>No disponibles</th><th></th></tr>
            </thead>
            <tbody>
            <?php foreach ($distribucionArticulo as $fila): ?>
                <tr>
                    <td>
                        <?php if ($fila['idUbicacion']): ?>
                            <a href="contenido_ubicacion.php?id=<?= (int)$fila['idUbicacion'] ?><?= $sufijoPopup ?>"><?= escaparTexto(rutaUbicacion($fila['vNombreUbicacion'], $fila['vNombreSuperior'])) ?></a>
                            <code class="codigo-ubicacion"><?= escaparTexto($fila['vCodigoUbicacion']) ?></code>
                        <?php else: ?>
                            <span class="texto-suave">Sin ubicación</span>
                        <?php endif; ?>
                    </td>
                    <td><strong><?= (int)$fila['total'] ?></strong></td>
                    <td><span class="etiqueta etiqueta-verde"><?= (int)$fila['disponibles'] ?></span></td>
                    <td><span class="etiqueta etiqueta-amarilla"><?= (int)$fila['prestadas'] ?></span></td>
                    <td><span class="etiqueta etiqueta-roja"><?= (int)$fila['noDisponibles'] ?></span></td>
                    <td>
                        <?php if ((int)$fila['total'] > (int)$fila['prestadas']): ?>
                            <a class="boton boton-secundario"
                               href="trasladar.php?articulo=<?= (int)$articulo['idArticulo'] ?><?= $fila['idUbicacion'] ? '&origen=' . (int)$fila['idUbicacion'] : '' ?><?= $sufijoPopup ?>">
                                <?= $fila['idUbicacion'] ? 'Trasladar' : 'Asignar ubicación' ?>
                            </a>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php endif; ?>

<?php if ($unidadesContables): ?>
<section class="seccion seccion-unidades-contables">
    <div class="cabecera-seccion-inline">
        <div>
            <h2>Unidades registradas</h2>
            <p><?= count($unidadesContables) ?> unidad(es) forman parte de este artículo contable.</p>
        </div>
    </div>

    <div class="tabla-responsive">
        <table>
            <thead>
                <tr>
                    <th>Unidad</th>
                    <th>Serie</th>
                    <th>No. inventario</th>
                    <th>No. resguardo</th>
                    <th>Ubicación</th>
                    <th>Estado</th>
                    <th>Disponibilidad</th>
                    <th>Detalle</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($unidadesContables as $indiceUnidad => $unidadContable): ?>
                <tr>
                    <td><?= $indiceUnidad + 1 ?></td>
                    <td><?= escaparTexto($unidadContable['vNumeroSerie'] ?: '—') ?></td>
                    <td><?= escaparTexto($unidadContable['vNumeroInventario'] ?: '—') ?></td>
                    <td><?= escaparTexto($unidadContable['vNumeroResguardo'] ?: '—') ?></td>
                    <td><?= escaparTexto(rutaUbicacion($unidadContable['vNombreUbicacion'], $unidadContable['vNombreSuperiorUbicacion']) ?: 'Sin ubicación') ?></td>
                    <td><?= escaparTexto($unidadContable['vNombreEstado'] ?: '—') ?></td>
                    <td><?= escaparTexto($unidadContable['eDisponibilidad']) ?></td>
                    <td>
                        <a
                            class="boton boton-secundario"
                            href="detalle.php?idUnidad=<?= (int)$unidadContable['idUnidadInventario'] ?>"
                            data-popup-url="detalle.php?idUnidad=<?= (int)$unidadContable['idUnidadInventario'] ?>"
                        >
                            Ver unidad
                        </a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php endif; ?>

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

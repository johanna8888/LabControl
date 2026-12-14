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

require_once dirname(__DIR__, 2) . '/includes/componentes.php';
$unidadesContables = [];
if ($idArticulo && $articulo['eTipoInventario'] === 'CONTABLE') {
    $qUnidades = $conexion->prepare("
        SELECT
            unidad.idUnidadInventario,
            unidad.idUbicacion,
            unidad.vNumeroSerie,
            unidad.vNumeroInventario,
            unidad.vNumeroResguardo,
            unidad.vObservaciones,
            unidad.bPermitePrestamo,
            responsable.vNombreResponsable,
            unidad.eDisponibilidad,
            estado.vNombreEstado,
            ubicacion.vNombreUbicacion,
            superiorUbicacion.vNombreUbicacion AS vNombreSuperiorUbicacion
        FROM tbl_unidades_inventario unidad
        LEFT JOIN tbl_responsables responsable ON responsable.idResponsable = unidad.idResponsable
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

// Consultar todos los préstamos vigentes del grupo, no solo la unidad de referencia.
$prestamosGrupo = [];
if ($unidadesContables) {
    $qPrestamosGrupo = $conexion->prepare("
        SELECT p.vFolioPrestamo, p.vNombrePersona, p.eTipoPersona,
               p.vIdentificador, MIN(p.dtFechaPrestamo) AS dtFechaPrestamo,
               COUNT(DISTINCT p.idUnidadInventario) AS cantidad
        FROM tbl_prestamos p
        INNER JOIN tbl_unidades_inventario u ON u.idUnidadInventario = p.idUnidadInventario
        WHERE u.idArticulo = ? AND u.bActivo = 1
          AND p.eEstadoPrestamo IN ('ACTIVO', 'ATRASADO')
        GROUP BY p.vFolioPrestamo, p.vNombrePersona, p.eTipoPersona, p.vIdentificador,
                 CASE WHEN p.vFolioPrestamo IS NULL OR p.vFolioPrestamo = '' THEN p.idPrestamo ELSE 0 END
        ORDER BY dtFechaPrestamo DESC, p.vNombrePersona
    ");
    $qPrestamosGrupo->execute([(int)$articulo['idArticulo']]);
    $prestamosGrupo = $qPrestamosGrupo->fetchAll();
}
$cantidadPrestadaGrupo = count(array_filter($unidadesContables, fn($u) => $u['eDisponibilidad'] === 'PRESTADO'));

$mostrarIdentificadas = array_filter($unidadesContables, fn($u) => trim((string)$u['vNumeroInventario']) !== '' || trim((string)$u['vNumeroResguardo']) !== '');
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

<?php
$idsConsulta = $unidadesContables ? array_column($unidadesContables, 'idUnidadInventario') : [$articulo['idUnidadInventario']];
$cajasVisuales = consultarCajasVisuales($conexion,$idsConsulta);
$qPadre=$conexion->prepare('SELECT DISTINCT c.idUnidadPadre,a.vNombre FROM tbl_componentes_unidad c JOIN tbl_unidades_inventario u ON u.idUnidadInventario=c.idUnidadPadre JOIN tbl_articulos a ON a.idArticulo=u.idArticulo WHERE c.idUnidadHija IN ('.implode(',',array_fill(0,count($idsConsulta),'?')).') AND u.bActivo=1 ORDER BY a.vNombre,c.idUnidadPadre');
$qPadre->execute($idsConsulta); $padres=$qPadre->fetchAll();
?>
<?php if($padres): ?><section class="seccion"><h2>Cajas o kits que contienen este artículo</h2><?php foreach($padres as $padre): ?><p><a class="boton boton-secundario" href="detalle.php?idUnidad=<?= (int)$padre['idUnidadPadre'] ?><?= $sufijoPopup ?>"><?= escaparTexto($padre['vNombre']) ?> · #<?= (int)$padre['idUnidadPadre'] ?></a></p><?php endforeach; ?></section><?php endif; ?>
<?php $mostrarAccesoCaja=(bool)$unidadesContables; require dirname(__DIR__,2).'/includes/vista_contenido_cajas.php'; ?>
<script src="<?= escaparTexto(urlRecurso('js/filtro-contenido.js')) ?>"></script>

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

        <?php if (!$unidadesContables): ?>
        <div class="estado-principal-articulo">
            <span class="estado-principal-titulo">Estado actual</span>
            <span class="etiqueta <?= $claseEstadoPrincipal ?>"><?= escaparTexto($estadoPrincipal) ?></span>
        </div>

        <?php endif; ?>
        <?php if ($unidadesContables): ?>
        <div class="resumen-detalle-contable">
            <strong><?= count($unidadesContables) ?> unidades registradas</strong>
            <span><?= count(array_filter($unidadesContables, fn($u) => $u['eDisponibilidad'] === 'DISPONIBLE')) ?> disponibles</span>
            <span><?= $cantidadPrestadaGrupo ?> prestadas</span>
            <span><?= count(array_filter($unidadesContables, fn($u) => $u['eDisponibilidad'] === 'NO_DISPONIBLE')) ?> no disponibles</span>
        </div>
        <div class="ficha-datos">
            <div class="ficha-dato"><strong>Marca / Modelo</strong><?= escaparTexto($articulo['vMarcaModelo'] ?: '—') ?></div>
            <div class="ficha-dato"><strong>Tipo de inventario</strong>CONTABLE</div>
            <?php if ($articulo['vNumeroSerie']): ?><div class="ficha-dato"><strong>Serie compartida</strong><?= escaparTexto($articulo['vNumeroSerie']) ?></div><?php endif; ?>
            <?php foreach (['vNombreResponsable'=>'Responsable','vNombreEstado'=>'Estado físico','vObservaciones'=>'Observaciones','bPermitePrestamo'=>'Se puede prestar'] as $campo=>$titulo): ?>
                <?php $valores = array_values(array_unique(array_map(fn($u) => (string)($u[$campo] ?? ''), $unidadesContables))); $valores = array_map(fn($v) => $campo === 'bPermitePrestamo' ? ($v === '1' ? 'Sí' : 'No') : ($v !== '' ? $v : '—'), $valores); ?>
                <div class="ficha-dato"><strong><?= escaparTexto($titulo) ?></strong><?= escaparTexto(implode(' / ', $valores)) ?></div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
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

        <?php endif; ?>
        <div class="ficha-acciones">
            <a class="boton"
               href="<?= count($unidadesContables) > 1 ? 'formulario.php?id=' . (int)$articulo['idUnidadInventario'] . '&grupo=1' : 'formulario.php?id=' . (int)$articulo['idUnidadInventario'] ?><?= $sufijoPopup ?>">
                Editar artículo
            </a>
            <a class="boton boton-secundario"
               href="trasladar.php?articulo=<?= (int)$articulo['idArticulo'] ?><?= $idUnidad && $articulo['idUbicacion'] ? '&origen=' . (int)$articulo['idUbicacion'] : '' ?><?= $sufijoPopup ?>">
                Trasladar
            </a>
            <a class="boton boton-peligro" href="eliminar_unidades.php?articulo=<?= (int)$articulo['idArticulo'] ?><?= $idUnidad ? '&unidad=' . (int)$idUnidad : '' ?><?= $sufijoPopup ?>">Eliminar unidades</a>
        </div>
    </div>
</section>

<?php if ($unidadesContables && ($cantidadPrestadaGrupo || $prestamosGrupo)): ?>
<section class="seccion">
    <details class="panel-componentes panel-consulta-contenido">
        <summary>
            <span>Préstamos activos <small><?= $cantidadPrestadaGrupo ?> unidades prestadas</small></span>
            <span class="accion-contenido"><span class="texto-abrir-contenido">Ver préstamos</span><span class="texto-cerrar-contenido">Ocultar préstamos</span></span>
        </summary>
        <div class="contenido-componentes">
            <?php if ($prestamosGrupo): ?>
            <div class="tabla-responsive">
                <table data-paginar="10">
                    <thead><tr><th>Persona</th><th>Tipo</th><th>Matrícula / No. empleado</th><th>Cantidad</th><th>Fecha y hora</th><th>Folio</th></tr></thead>
                    <tbody>
                    <?php foreach ($prestamosGrupo as $prestamo): ?>
                        <tr>
                            <td><?= escaparTexto($prestamo['vNombrePersona']) ?></td>
                            <td><?= escaparTexto($prestamo['eTipoPersona']) ?></td>
                            <td><?= escaparTexto($prestamo['vIdentificador'] ?: '—') ?></td>
                            <td><strong><?= (int)$prestamo['cantidad'] ?></strong></td>
                            <td><?= escaparTexto($prestamo['dtFechaPrestamo']) ?></td>
                            <td><?= escaparTexto($prestamo['vFolioPrestamo'] ?: '—') ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
                <p>No se encontraron préstamos vigentes asociados a las unidades marcadas como prestadas.</p>
            <?php endif; ?>
        </div>
    </details>
</section>
<?php endif; ?>

<?php if ($distribucionArticulo): ?>
<section class="seccion">
    <div class="cabecera-seccion-inline">
        <div>
            <h2>Distribución por ubicación</h2>
            <p>Dónde se encuentran las unidades de este artículo. La suma coincide con el total del inventario.</p>
        </div>
    </div>

    <div class="tabla-responsive">
        <table data-paginar="10">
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

<?php if ($mostrarIdentificadas): ?>
<section class="seccion seccion-unidades-contables">
    <details class="panel-componentes panel-consulta-contenido">
        <summary><span>Unidades con identificadores <small>Consulta únicamente los registros con identificación propia.</small></span><span class="accion-contenido">Ver <?= count($mostrarIdentificadas) ?> identificadas</span></summary>
        <div class="contenido-componentes">
    <div class="tabla-responsive">
        <table data-paginar="10">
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
            <?php foreach (array_values($mostrarIdentificadas) as $indiceUnidad => $unidadContable): ?>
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
        </div>
    </details>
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

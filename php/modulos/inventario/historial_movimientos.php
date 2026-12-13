<?php
/**
 * Historial inmutable de asociaciones, traslados y correcciones.
 * Los registros no se editan ni se eliminan: un error se corrige con un
 * movimiento de CORRECCION que revierte el original y queda ligado a él.
 */
require_once dirname(__DIR__, 2) . '/includes/encabezado.php';

$textoArticulo = mb_substr(trim((string)($_GET['articulo'] ?? '')), 0, 120);
$ubicacionFiltro = preg_match('/^p?\d{1,10}$/', (string)($_GET['ubicacion'] ?? '')) ? (string)$_GET['ubicacion'] : '';
$idUsuarioFiltro = obtenerIdGet('usuario');
$tipoFiltro = in_array($_GET['tipo'] ?? '', ['ASIGNACION', 'TRASLADO', 'RETIRO', 'CORRECCION'], true) ? $_GET['tipo'] : '';
$desde = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_GET['desde'] ?? '')) ? $_GET['desde'] : '';
$hasta = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_GET['hasta'] ?? '')) ? $_GET['hasta'] : '';

$condiciones = ['1 = 1'];
$parametros = [];

if ($textoArticulo !== '') {
    $condiciones[] = "EXISTS (
        SELECT 1
        FROM tbl_movimientos_ubicacion_detalle detalleFiltro
        INNER JOIN tbl_unidades_inventario unidadFiltro ON unidadFiltro.idUnidadInventario = detalleFiltro.idUnidadInventario
        INNER JOIN tbl_articulos articuloFiltro ON articuloFiltro.idArticulo = unidadFiltro.idArticulo
        WHERE detalleFiltro.idMovimiento = movimiento.idMovimiento
          AND (articuloFiltro.vNombre LIKE ? OR unidadFiltro.vNumeroSerie LIKE ? OR unidadFiltro.vNumeroInventario LIKE ?)
    )";
    array_push($parametros, "%{$textoArticulo}%", "%{$textoArticulo}%", "%{$textoArticulo}%");
}

if ($ubicacionFiltro !== '' && str_starts_with($ubicacionFiltro, 'p')) {
    /* "pID": la ubicación principal junto con sus gavetas y cajas. */
    $idGrupo = (int)substr($ubicacionFiltro, 1);
    $condiciones[] = '(origen.idUbicacion = ? OR destino.idUbicacion = ? OR origen.idUbicacionPadre = ? OR destino.idUbicacionPadre = ?)';
    array_push($parametros, $idGrupo, $idGrupo, $idGrupo, $idGrupo);
} elseif ($ubicacionFiltro !== '') {
    $condiciones[] = '(origen.idUbicacion = ? OR destino.idUbicacion = ?)';
    array_push($parametros, (int)$ubicacionFiltro, (int)$ubicacionFiltro);
}

if ($idUsuarioFiltro) {
    $condiciones[] = 'movimiento.idUsuario = ?';
    $parametros[] = $idUsuarioFiltro;
}

if ($tipoFiltro !== '') {
    $condiciones[] = 'movimiento.eTipoMovimiento = ?';
    $parametros[] = $tipoFiltro;
}

if ($desde !== '') {
    $condiciones[] = 'movimiento.dtFechaMovimiento >= ?';
    $parametros[] = $desde . ' 00:00:00';
}

if ($hasta !== '') {
    $condiciones[] = 'movimiento.dtFechaMovimiento < DATE_ADD(?, INTERVAL 1 DAY)';
    $parametros[] = $hasta;
}

$desdeSql = "
    FROM tbl_movimientos_ubicacion movimiento
    LEFT JOIN tbl_ubicaciones origen ON origen.idUbicacion = movimiento.idUbicacionOrigen
    LEFT JOIN tbl_ubicaciones destino ON destino.idUbicacion = movimiento.idUbicacionDestino
    WHERE " . implode(' AND ', $condiciones);

$consultaTotal = $conexion->prepare('SELECT COUNT(*) ' . $desdeSql);
$consultaTotal->execute($parametros);
$paginacion = calcularPaginacion((int)$consultaTotal->fetchColumn(), obtenerPaginaActual(), 20);

$consulta = $conexion->prepare("
    SELECT
        movimiento.idMovimiento,
        movimiento.vFolioMovimiento,
        movimiento.eTipoMovimiento,
        movimiento.vMotivo,
        movimiento.dtFechaMovimiento,
        movimiento.idMovimientoCorregido,
        origen.idUbicacion AS idOrigen,
        origen.vNombreUbicacion AS nombreOrigen,
        origenSuperior.vNombreUbicacion AS superiorOrigen,
        destino.idUbicacion AS idDestino,
        destino.vNombreUbicacion AS nombreDestino,
        destinoSuperior.vNombreUbicacion AS superiorDestino,
        usuario.vNombreCompleto,
        usuario.vUsuario,
        corregido.vFolioMovimiento AS folioCorregido,
        correccion.vFolioMovimiento AS folioCorreccion,
        (SELECT COUNT(*) FROM tbl_movimientos_ubicacion_detalle detalle WHERE detalle.idMovimiento = movimiento.idMovimiento) AS cantidad,
        (
            SELECT GROUP_CONCAT(DISTINCT articulo.vNombre ORDER BY articulo.vNombre SEPARATOR ', ')
            FROM tbl_movimientos_ubicacion_detalle detalle
            INNER JOIN tbl_unidades_inventario unidad ON unidad.idUnidadInventario = detalle.idUnidadInventario
            INNER JOIN tbl_articulos articulo ON articulo.idArticulo = unidad.idArticulo
            WHERE detalle.idMovimiento = movimiento.idMovimiento
        ) AS articulos
    FROM tbl_movimientos_ubicacion movimiento
    LEFT JOIN tbl_ubicaciones origen ON origen.idUbicacion = movimiento.idUbicacionOrigen
    LEFT JOIN tbl_ubicaciones origenSuperior ON origenSuperior.idUbicacion = origen.idUbicacionPadre
    LEFT JOIN tbl_ubicaciones destino ON destino.idUbicacion = movimiento.idUbicacionDestino
    LEFT JOIN tbl_ubicaciones destinoSuperior ON destinoSuperior.idUbicacion = destino.idUbicacionPadre
    INNER JOIN tbl_usuarios usuario ON usuario.idUsuario = movimiento.idUsuario
    LEFT JOIN tbl_movimientos_ubicacion corregido ON corregido.idMovimiento = movimiento.idMovimientoCorregido
    LEFT JOIN tbl_movimientos_ubicacion correccion ON correccion.idMovimientoCorregido = movimiento.idMovimiento
    WHERE " . implode(' AND ', $condiciones) . "
    ORDER BY movimiento.dtFechaMovimiento DESC, movimiento.idMovimiento DESC
    LIMIT {$paginacion['porPagina']} OFFSET {$paginacion['desplazamiento']}
");
$consulta->execute($parametros);
$movimientos = $consulta->fetchAll();

$ubicacionesFiltro = consultarUbicacionesParaSelect($conexion, false);
$usuarios = $conexion->query("
    SELECT DISTINCT usuario.idUsuario, usuario.vNombreCompleto, usuario.vUsuario
    FROM tbl_usuarios usuario
    INNER JOIN tbl_movimientos_ubicacion movimiento ON movimiento.idUsuario = usuario.idUsuario
    ORDER BY usuario.vNombreCompleto
")->fetchAll();

$nombresTipo = [
    'ASIGNACION' => ['Asociación', 'etiqueta-verde'],
    'TRASLADO'   => ['Traslado', 'etiqueta-amarilla'],
    'RETIRO'     => ['Retiro de ubicación', 'etiqueta-roja'],
    'CORRECCION' => ['Corrección', 'etiqueta-roja']
];
$sufijoPopup = $esModoPopup ? '&popup=1' : '';
?>

<?php if (!$esModoPopup): ?>
<?= renderizarSubmenuUbicaciones('historial') ?>
<?php endif; ?>

<section class="hero">
    <div>
        <p class="hero-etiqueta">Ubicaciones</p>
        <h1>Historial de movimientos</h1>
        <p>Registro permanente de asociaciones y traslados. Los movimientos no se modifican; los errores se corrigen con un movimiento de corrección.</p>
    </div>
</section>

<section class="seccion">
    <form class="filtros-historial" method="get">
        <?php if ($esModoPopup): ?><input type="hidden" name="popup" value="1"><?php endif; ?>
        <div class="campo">
            <label for="filtroArticuloHistorial">Artículo, serie o inventario</label>
            <input id="filtroArticuloHistorial" type="search" name="articulo" maxlength="120" value="<?= escaparTexto($textoArticulo) ?>" placeholder="Ej. Switch">
        </div>
        <div class="campo">
            <label for="filtroUbicacionHistorial">Ubicación</label>
            <select id="filtroUbicacionHistorial" name="ubicacion">
                <option value="">Todas</option>
                <?= renderizarOpcionesUbicacion($ubicacionesFiltro, $ubicacionFiltro ?: null, null, true) ?>
            </select>
        </div>
        <div class="campo">
            <label for="filtroUsuarioHistorial">Usuario</label>
            <select id="filtroUsuarioHistorial" name="usuario">
                <option value="">Todos</option>
                <?php foreach ($usuarios as $usuario): ?>
                    <option value="<?= (int)$usuario['idUsuario'] ?>" <?= $idUsuarioFiltro === (int)$usuario['idUsuario'] ? 'selected' : '' ?>>
                        <?= escaparTexto($usuario['vNombreCompleto'] ?: $usuario['vUsuario']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="campo">
            <label for="filtroTipoHistorial">Tipo</label>
            <select id="filtroTipoHistorial" name="tipo">
                <option value="">Todos</option>
                <?php foreach ($nombresTipo as $clave => [$nombreTipo]): ?>
                    <option value="<?= $clave ?>" <?= $tipoFiltro === $clave ? 'selected' : '' ?>><?= escaparTexto($nombreTipo) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="campo">
            <label for="filtroDesdeHistorial">Desde</label>
            <input id="filtroDesdeHistorial" type="date" name="desde" value="<?= escaparTexto($desde) ?>">
        </div>
        <div class="campo">
            <label for="filtroHastaHistorial">Hasta</label>
            <input id="filtroHastaHistorial" type="date" name="hasta" value="<?= escaparTexto($hasta) ?>">
        </div>
        <button class="boton" type="submit">Filtrar</button>
    </form>

    <div id="foco-inventario" tabindex="-1"></div>

    <p class="resumen-historial">
        <?php $total = (int)$paginacion['totalRegistros']; ?>
        <strong><?= $total ?></strong> <?= $total === 1 ? 'movimiento' : 'movimientos' ?>
        <?php if ($textoArticulo !== '' || $ubicacionFiltro !== '' || $idUsuarioFiltro || $tipoFiltro !== '' || $desde !== '' || $hasta !== ''): ?>
            · <a href="historial_movimientos.php<?= $esModoPopup ? '?popup=1' : '' ?>">Quitar filtros</a>
        <?php endif; ?>
    </p>

    <div class="tabla-responsive">
        <table class="tabla-historial">
            <thead>
                <tr>
                    <th>Movimiento</th>
                    <th>Artículo</th>
                    <th>Recorrido</th>
                    <th>Registró y motivo</th>
                    <th><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$movimientos): ?>
                <tr><td colspan="5" class="tabla-vacia">No hay movimientos que coincidan con los filtros.</td></tr>
            <?php else: ?>
                <?php foreach ($movimientos as $movimiento): ?>
                    <?php
                    [$nombreTipo, $claseTipo] = $nombresTipo[$movimiento['eTipoMovimiento']];
                    $cantidad = (int)$movimiento['cantidad'];
                    $lugares = [
                        [$movimiento['idOrigen'], rutaUbicacion($movimiento['nombreOrigen'], $movimiento['superiorOrigen'])],
                        [$movimiento['idDestino'], rutaUbicacion($movimiento['nombreDestino'], $movimiento['superiorDestino'])]
                    ];
                    ?>
                    <tr>
                        <td class="celda-movimiento">
                            <span class="etiqueta <?= $claseTipo ?>"><?= escaparTexto($nombreTipo) ?></span>
                            <span class="fecha-movimiento"><?= escaparTexto(date('d/m/Y · H:i', strtotime($movimiento['dtFechaMovimiento']))) ?></span>
                            <span class="folio-movimiento"><?= escaparTexto($movimiento['vFolioMovimiento']) ?></span>
                            <?php if ($movimiento['folioCorregido']): ?>
                                <span class="nota-movimiento">Corrige el <?= escaparTexto($movimiento['folioCorregido']) ?></span>
                            <?php endif; ?>
                            <?php if ($movimiento['folioCorreccion']): ?>
                                <span class="nota-movimiento">Corregido con el <?= escaparTexto($movimiento['folioCorreccion']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <strong><?= escaparTexto($movimiento['articulos'] ?? '—') ?></strong>
                            <span class="texto-suave d-block"><?= $cantidad ?> <?= $cantidad === 1 ? 'unidad' : 'unidades' ?></span>
                        </td>
                        <td>
                            <div class="recorrido-movimiento">
                                <?php foreach ($lugares as $posicion => [$idLugar, $nombreLugar]): ?>
                                    <?php if ($posicion === 1): ?><span class="flecha-recorrido" aria-label="hacia">→</span><?php endif; ?>
                                    <?php if ($idLugar): ?>
                                        <a class="lugar-recorrido" href="contenido_ubicacion.php?id=<?= (int)$idLugar ?><?= $sufijoPopup ?>"
                                           <?= $esModoPopup ? '' : 'data-popup-url="contenido_ubicacion.php?id=' . (int)$idLugar . '"' ?>>
                                            <?= escaparTexto($nombreLugar) ?>
                                        </a>
                                    <?php else: ?>
                                        <span class="lugar-recorrido sin-lugar">Sin ubicación</span>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </div>
                        </td>
                        <td>
                            <strong><?= escaparTexto($movimiento['vNombreCompleto'] ?: $movimiento['vUsuario']) ?></strong>
                            <span class="motivo-movimiento"><?= escaparTexto($movimiento['vMotivo']) ?></span>
                        </td>
                        <td class="celda-accion-historial">
                            <?php if ($movimiento['eTipoMovimiento'] !== 'CORRECCION' && !$movimiento['folioCorreccion']): ?>
                                <form method="post" action="corregir_movimiento.php" class="form-en-linea">
                                    <?= campoCsrf() ?>
                                    <input type="hidden" name="id" value="<?= (int)$movimiento['idMovimiento'] ?>">
                                    <input type="hidden" name="motivo" value="">
                                    <input type="hidden" name="retorno" value="<?= escaparTexto(http_build_query($_GET)) ?>">
                                    <button type="submit" class="boton boton-secundario" data-corregir-movimiento="<?= escaparTexto($movimiento['vFolioMovimiento']) ?>"
                                            title="Regresa las unidades a donde estaban antes de este movimiento">
                                        Corregir
                                    </button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?= renderizarPaginacion($paginacion['paginaActual'], $paginacion['totalPaginas']) ?>
</section>

<?php require_once dirname(__DIR__, 2) . '/includes/pie.php'; ?>

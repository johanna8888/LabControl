<?php
/** Consulta de las unidades registradas en un movimiento, sin alterar su historial. */
require_once dirname(__DIR__, 2) . '/includes/encabezado.php';
$idMovimiento = obtenerIdGet('id');
$consulta = $conexion->prepare('SELECT vFolioMovimiento, dtFechaMovimiento FROM tbl_movimientos_ubicacion WHERE idMovimiento = ?');
$consulta->execute([$idMovimiento]);
$movimiento = $consulta->fetch();

?>
<section class="hero">
    <div><p class="hero-etiqueta">Ubicaciones / Historial</p><h1>Artículos del movimiento</h1>
    <?php if ($movimiento): ?><p><?= escaparTexto($movimiento['vFolioMovimiento']) ?> · <?= escaparTexto(date('d/m/Y H:i', strtotime($movimiento['dtFechaMovimiento']))) ?></p><?php endif; ?></div>
</section>
<section class="seccion">
    <?php if (!$movimiento): ?>
        <p class="tabla-vacia">El movimiento no existe.</p>
    <?php else:
        // Se agrupan solo las unidades contables del mismo artículo.
        // No se filtran unidades inactivas: forman parte del movimiento histórico.
        $grupo = "CASE WHEN a.eTipoInventario = 'CONTABLE' THEN 0 ELSE u.idUnidadInventario END";
        $base = " FROM tbl_movimientos_ubicacion_detalle d
            JOIN tbl_unidades_inventario u ON u.idUnidadInventario = d.idUnidadInventario
            JOIN tbl_articulos a ON a.idArticulo = u.idArticulo
            WHERE d.idMovimiento = ?";
        $agrupacion = " GROUP BY a.idArticulo, a.vNombre, a.vMarcaModelo, a.eTipoInventario, $grupo";
        $total = $conexion->prepare("SELECT COUNT(*) FROM (SELECT a.idArticulo $base $agrupacion) grupos");
        $total->execute([$idMovimiento]);
        $paginacion = calcularPaginacion((int)$total->fetchColumn(), obtenerPaginaActual(), 10);
        $totalUnidades = $conexion->prepare('SELECT COUNT(*) FROM tbl_movimientos_ubicacion_detalle WHERE idMovimiento = ?');
        $totalUnidades->execute([$idMovimiento]);
        $unidades = (int)$totalUnidades->fetchColumn();
        $consulta = $conexion->prepare("SELECT a.vNombre, a.vMarcaModelo, a.eTipoInventario, $grupo AS unidadIndividual,
            MAX(u.vNumeroSerie) AS serie,
            COUNT(*) AS cantidad $base $agrupacion
            ORDER BY a.vNombre, a.vMarcaModelo, a.idArticulo, unidadIndividual
            LIMIT {$paginacion['porPagina']} OFFSET {$paginacion['desplazamiento']}");
        $consulta->execute([$idMovimiento]);
        $articulos = $consulta->fetchAll();
    ?>
    <div id="foco-inventario" tabindex="-1"></div>
    <p class="resumen-historial"><strong><?= $unidades ?></strong> unidades en el movimiento</p>
    <div class="tabla-responsive">
        <table>
            <thead><tr><th>Artículo</th><th>Marca / modelo</th><th>Número de serie</th><th>Cantidad</th></tr></thead>
            <tbody>
            <?php if (!$articulos): ?><tr><td colspan="4" class="tabla-vacia">No hay artículos registrados en este movimiento.</td></tr><?php endif; ?>
            <?php foreach ($articulos as $articulo): ?>
                <tr><td><?= escaparTexto($articulo['vNombre']) ?></td><td><?= escaparTexto($articulo['vMarcaModelo'] ?: '—') ?></td><td><?= escaparTexto($articulo['serie'] ?: '—') ?></td><td><strong><?= (int)$articulo['cantidad'] ?></strong></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?= renderizarPaginacion($paginacion['paginaActual'], $paginacion['totalPaginas']) ?>
    <?php endif; ?>
</section>
<?php require_once dirname(__DIR__, 2) . '/includes/pie.php'; ?>

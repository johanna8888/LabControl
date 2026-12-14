<?php
require_once dirname(__DIR__, 2) . '/includes/encabezado.php';

$buscar = trim($_GET['buscar'] ?? '');
$paginaActual = obtenerPaginaActual();

$condiciones = ["UPPER(TRIM(estado.vNombreEstado)) = 'FUERA DE SERVICIO'", "unidad.bActivo = 1"];
$parametros = [];

if ($buscar !== '') {
    $condiciones[] = "(articulo.vNombre LIKE ? OR articulo.vMarcaModelo LIKE ? OR unidad.vNumeroInventario LIKE ? OR ubicacion.vNombreUbicacion LIKE ?)";
    $like = "%{$buscar}%";
    array_push($parametros, $like, $like, $like, $like);
}

$where = implode(' AND ', $condiciones);

$grupo = "articulo.idArticulo, CASE WHEN articulo.eTipoInventario='CONTABLE' THEN 0 ELSE unidad.idUnidadInventario END";
$qTotal = $conexion->prepare("
    SELECT COUNT(*) FROM (SELECT 1
    FROM tbl_unidades_inventario unidad
    INNER JOIN tbl_articulos articulo ON articulo.idArticulo = unidad.idArticulo
    INNER JOIN tbl_estados_fisicos estado ON estado.idEstadoFisico = unidad.idEstadoFisico
    LEFT JOIN tbl_ubicaciones ubicacion ON ubicacion.idUbicacion = unidad.idUbicacion
    WHERE {$where} GROUP BY {$grupo}) grupos
");
$qTotal->execute($parametros);
$paginacion = calcularPaginacion((int)$qTotal->fetchColumn(), $paginaActual, 12);

$q = $conexion->prepare("
    SELECT
        MIN(unidad.idUnidadInventario) AS idUnidadInventario,
        articulo.idArticulo, articulo.eTipoInventario,
        articulo.vNombre, articulo.vMarcaModelo,
        MAX(unidad.vNumeroSerie) AS serieGrupo,
        COUNT(*) AS cantidad,
        GROUP_CONCAT(DISTINCT ubicacion.vNombreUbicacion SEPARATOR ' · ') AS vNombreUbicacion
    FROM tbl_unidades_inventario unidad
    INNER JOIN tbl_articulos articulo ON articulo.idArticulo = unidad.idArticulo
    INNER JOIN tbl_estados_fisicos estado ON estado.idEstadoFisico = unidad.idEstadoFisico
    LEFT JOIN tbl_ubicaciones ubicacion ON ubicacion.idUbicacion = unidad.idUbicacion
    WHERE {$where}
    GROUP BY {$grupo}, articulo.vNombre, articulo.vMarcaModelo, articulo.eTipoInventario
    ORDER BY articulo.vNombre, MIN(unidad.idUnidadInventario)
    LIMIT {$paginacion['porPagina']} OFFSET {$paginacion['desplazamiento']}
");
$q->execute($parametros);
$equipos = $q->fetchAll();
?>

<nav class="submenu-modulo" aria-label="Opciones de daños">
    <a href="<?= escaparTexto(construirUrl('php/modulos/danos/index.php')) ?>">Daños registrados</a>
    <a href="<?= escaparTexto(construirUrl('php/modulos/danos/registrar.php')) ?>">Registrar daño</a>
    <a href="<?= escaparTexto(construirUrl('php/modulos/danos/historial.php')) ?>">Historial de reportes</a>
    <a class="activo" href="<?= escaparTexto(construirUrl('php/modulos/danos/fuera_servicio.php')) ?>">Fuera de servicio</a>
</nav>

<section class="hero">
    <div>
        <p class="hero-etiqueta">Daños</p>
        <h1>Fuera de servicio</h1>
    </div>
</section>

<section class="seccion">
    <form class="buscador-inventario-general" method="get">
        <div class="campo">
            <label for="buscarFueraServicio">Buscar equipo</label>
            <input id="buscarFueraServicio" type="search" name="buscar" value="<?= escaparTexto($buscar) ?>" placeholder="Nombre, marca, inventario o ubicación...">
        </div>
        <button class="boton" type="submit">Buscar</button>
    </form>

    <div class="tabla-responsive">
        <table>
            <thead>
                <tr>
                    <th>Equipo</th>
                    <th>Marca / Modelo</th>
                    <th>Cantidad</th>
                    <th>Ubicación</th>
                    <th>Estado</th>
                    <th>Detalle</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$equipos): ?>
                <tr><td colspan="6" class="tabla-vacia">No hay equipos fuera de servicio.</td></tr>
            <?php else: ?>
                <?php foreach ($equipos as $equipo): ?>
                <tr>
                    <td><?= escaparTexto($equipo['vNombre']) ?></td>
                    <td><?= escaparTexto($equipo['vMarcaModelo'] ?: '—') ?><?php if ($equipo['serieGrupo']): ?><small>Serie: <?= escaparTexto($equipo['serieGrupo']) ?></small><?php endif; ?></td>
                    <td><?= (int)$equipo['cantidad'] ?></td>
                    <td><?= escaparTexto($equipo['vNombreUbicacion'] ?: 'Sin ubicación') ?></td>
                    <td><span class="etiqueta etiqueta-roja">FUERA DE SERVICIO</span></td>
                    <td>
                        <?php $url = '../inventario/detalle.php?' . ($equipo['eTipoInventario']==='CONTABLE' ? 'idArticulo='.(int)$equipo['idArticulo'] : 'idUnidad='.(int)$equipo['idUnidadInventario']); ?>
                        <a class="boton boton-secundario" href="<?= escaparTexto($url) ?>" data-popup-url="<?= escaparTexto($url) ?>">Ver detalles</a>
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

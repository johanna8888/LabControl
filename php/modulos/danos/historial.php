<?php
require_once dirname(__DIR__, 2) . '/includes/encabezado.php';

$personaFiltro = trim($_GET['persona'] ?? '');
$tipoFiltro = trim($_GET['tipoPersona'] ?? '');
$estadoFiltro = trim($_GET['estado'] ?? '');
$paginaActual = obtenerPaginaActual();

$condiciones = ['1=1'];
$parametros = [];

if ($personaFiltro !== '') {
    $condiciones[] = 'reporte.vNombrePersona LIKE ?';
    $parametros[] = "%{$personaFiltro}%";
}
if (in_array($tipoFiltro, ['ESTUDIANTE','DOCENTE','OTRO'], true)) {
    $condiciones[] = 'reporte.eTipoPersona=?';
    $parametros[] = $tipoFiltro;
}
if (in_array($estadoFiltro, ['ABIERTO','CERRADO'], true)) {
    $condiciones[] = 'reporte.eEstadoReporte=?';
    $parametros[] = $estadoFiltro;
}

$where = implode(' AND ', $condiciones);

$consultaTotal = $conexion->prepare("SELECT COUNT(*) FROM tbl_reportes_dano reporte WHERE {$where}");
$consultaTotal->execute($parametros);
$paginacion = calcularPaginacion((int)$consultaTotal->fetchColumn(), $paginaActual, 12);

$consulta = $conexion->prepare("
    SELECT reporte.*, articulo.vNombre
    FROM tbl_reportes_dano reporte
    INNER JOIN tbl_unidades_inventario unidad ON unidad.idUnidadInventario=reporte.idUnidadInventario
    INNER JOIN tbl_articulos articulo ON articulo.idArticulo=unidad.idArticulo
    WHERE {$where}
    ORDER BY reporte.dtFechaReporte DESC
    LIMIT {$paginacion['porPagina']} OFFSET {$paginacion['desplazamiento']}
");
$consulta->execute($parametros);
$reportes = $consulta->fetchAll();
?>

<nav class="submenu-modulo" aria-label="Opciones de daños">
    <a href="<?= escaparTexto(construirUrl('php/modulos/danos/index.php')) ?>">Daños registrados</a>
    <a href="<?= escaparTexto(construirUrl('php/modulos/danos/registrar.php')) ?>">Registrar daño</a>
    <a class="activo" href="<?= escaparTexto(construirUrl('php/modulos/danos/historial.php')) ?>">Historial de reportes</a>
</nav>

<section class="hero">
    <div>
        <p class="hero-etiqueta">Historial</p>
        <h1>Historial de reportes de daño</h1>
        <p>Consulta reportes anteriores y filtra por persona, tipo o estado.</p>
    </div>
</section>

<section class="seccion">
<form class="filtros" method="get">
    <input type="search" name="persona" value="<?= escaparTexto($personaFiltro) ?>" placeholder="Nombre de persona">
    <select name="tipoPersona">
        <option value="">Todos los tipos</option>
        <option value="ESTUDIANTE" <?= $tipoFiltro==='ESTUDIANTE'?'selected':'' ?>>Estudiante</option>
        <option value="DOCENTE" <?= $tipoFiltro==='DOCENTE'?'selected':'' ?>>Docente</option>
        <option value="OTRO" <?= $tipoFiltro==='OTRO'?'selected':'' ?>>Otro</option>
    </select>
    <select name="estado">
        <option value="">Todos los estados</option>
        <option value="ABIERTO" <?= $estadoFiltro==='ABIERTO'?'selected':'' ?>>Abierto</option>
        <option value="CERRADO" <?= $estadoFiltro==='CERRADO'?'selected':'' ?>>Cerrado</option>
    </select>
    <button class="boton" type="submit">Filtrar</button>
</form>

<div class="tabla-responsive">
<table>
<thead><tr><th>Equipo</th><th>Persona</th><th>Tipo</th><th>Motivo</th><th>Estado</th><th>Fecha</th><th>Detalles</th></tr></thead>
<tbody>
<?php foreach ($reportes as $reporte): ?>
<tr>
    <td><?= escaparTexto($reporte['vNombre']) ?></td>
    <td><?= escaparTexto($reporte['eOrigenReporte'] === 'OTRA_CAUSA' ? 'Nadie' : ($reporte['vNombrePersona'] ?: 'Nadie')) ?></td>
    <td><?= escaparTexto($reporte['eOrigenReporte'] === 'OTRA_CAUSA' ? 'Ninguna' : ($reporte['eTipoPersona'] ?: 'Ninguna')) ?></td>
    <td><?= escaparTexto($reporte['vMotivo']) ?></td>
    <td><?= escaparTexto($reporte['eEstadoReporte']) ?></td>
    <td><?= escaparTexto($reporte['dtFechaReporte']) ?></td>
    <td>
        <a class="boton boton-secundario" href="detalle.php?id=<?= (int)$reporte['idReporteDano'] ?>"
            data-popup-url="detalle.php?id=<?= (int)$reporte['idReporteDano'] ?>"
        >
            Detalles
        </a>
    </td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>

<?= renderizarPaginacion($paginacion['paginaActual'], $paginacion['totalPaginas']) ?>
</section>

<?php require_once dirname(__DIR__, 2) . '/includes/pie.php'; ?>

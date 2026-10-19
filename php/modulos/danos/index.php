<?php
require_once dirname(__DIR__, 2) . '/includes/encabezado.php';
$buscar=trim($_GET['buscar']??''); $origen=trim($_GET['origen']??''); $paginaActual=obtenerPaginaActual();
$cond=["reporte.eEstadoReporte='ABIERTO'"]; $params=[];
if($buscar!==''){ $cond[]="(articulo.vNombre LIKE ? OR reporte.vNombrePersona LIKE ? OR reporte.vMotivo LIKE ?)"; $params=array_merge($params,["%$buscar%","%$buscar%","%$buscar%"]); }
if(in_array($origen,['PERSONA','OTRA_CAUSA'],true)){ $cond[]='reporte.eOrigenReporte=?'; $params[]=$origen; }
$where=implode(' AND ',$cond);
$q=$conexion->prepare("SELECT COUNT(*) FROM tbl_reportes_dano reporte INNER JOIN tbl_unidades_inventario unidad ON unidad.idUnidadInventario=reporte.idUnidadInventario INNER JOIN tbl_articulos articulo ON articulo.idArticulo=unidad.idArticulo WHERE $where"); $q->execute($params);
$paginacion=calcularPaginacion((int)$q->fetchColumn(),$paginaActual,10);
$q=$conexion->prepare("SELECT reporte.*,articulo.vNombre,unidad.eDisponibilidad,estado.vNombreEstado,unidad.vNumeroInventario FROM tbl_reportes_dano reporte INNER JOIN tbl_unidades_inventario unidad ON unidad.idUnidadInventario=reporte.idUnidadInventario INNER JOIN tbl_articulos articulo ON articulo.idArticulo=unidad.idArticulo INNER JOIN tbl_estados_fisicos estado ON estado.idEstadoFisico=unidad.idEstadoFisico WHERE $where ORDER BY reporte.dtFechaReporte DESC LIMIT {$paginacion['porPagina']} OFFSET {$paginacion['desplazamiento']}"); $q->execute($params); $reportes=$q->fetchAll();
?>

<nav class="submenu-modulo" aria-label="Opciones de daños">
    <a class="activo" href="<?= escaparTexto(construirUrl('php/modulos/danos/index.php')) ?>">Daños registrados</a>
    <a href="<?= escaparTexto(construirUrl('php/modulos/danos/registrar.php')) ?>">Registrar daño</a>
    <a href="<?= escaparTexto(construirUrl('php/modulos/danos/historial.php')) ?>">Historial de reportes</a>
    <a href="<?= escaparTexto(construirUrl('php/modulos/danos/fuera_servicio.php')) ?>">Fuera de servicio</a>
</nav>

<section class="hero">
    <div>
        <p class="hero-etiqueta">Daños</p>
        <h1>Daños registrados</h1>
        <p>La disponibilidad y el estado físico se muestran directamente desde el inventario relacionado.</p>
    </div>
</section>

<section class="seccion">
<form class="filtros filtros-danos" method="get">
    <input type="search" name="buscar" value="<?= escaparTexto($buscar) ?>" placeholder="Equipo, persona o motivo...">
    <select name="origen"><option value="">Todos los orígenes</option><option value="PERSONA" <?= $origen==='PERSONA'?'selected':'' ?>>Relacionado con persona</option><option value="OTRA_CAUSA" <?= $origen==='OTRA_CAUSA'?'selected':'' ?>>Otra causa</option></select>
    <button class="boton" type="submit">Filtrar</button>
</form>
<div class="tabla-responsive tabla-danos-resumen">
<table>
<thead>
    <tr>
        <th>Equipo</th>
        <th>Estado</th>
        <th>Fecha</th>
        <th>Detalles</th>
    </tr>
</thead>
<tbody>
<?php foreach ($reportes as $reporte): ?>
<tr>
    <td><?= escaparTexto($reporte['vNombre']) ?></td>
    <td>
        <span class="etiqueta etiqueta-roja">
            <?= escaparTexto($reporte['vNombreEstado']) ?>
        </span>
    </td>
    <td><?= escaparTexto($reporte['dtFechaReporte']) ?></td>
    <td>
        <a
            class="boton boton-secundario"
            href="detalle.php?id=<?= (int)$reporte['idReporteDano'] ?>"
data-popup-url="detalle.php?id=<?= (int)$reporte['idReporteDano'] ?>"
        >
            Ver detalles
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

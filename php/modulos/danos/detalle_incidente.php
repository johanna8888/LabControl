<?php
require_once dirname(__DIR__,2).'/includes/encabezado.php';
require_once dirname(__DIR__,2).'/includes/grupos_danos.php';
$id=obtenerIdGet('id'); $historial=isset($_GET['historial']);
$idGrupo=obtenerIdGet('articulo');
$clave=claveIncidenteDano();
$q=$conexion->prepare("SELECT r.*, $clave clave FROM tbl_reportes_dano r WHERE r.idReporteDano=?"); $q->execute([$id]); $base=$q->fetch();
if(!$base){http_response_code(404); exit('Reporte no encontrado.');}
$q=$conexion->prepare("SELECT r.idReporteDano,r.idUnidadInventario,r.eEstadoReporte,a.idArticulo,a.vNombre,a.vMarcaModelo,a.eTipoInventario,u.vNumeroSerie,u.vNumeroInventario,u.vNumeroResguardo FROM tbl_reportes_dano r JOIN tbl_unidades_inventario u ON u.idUnidadInventario=r.idUnidadInventario JOIN tbl_articulos a ON a.idArticulo=u.idArticulo WHERE $clave=? ORDER BY a.vNombre,r.idReporteDano"); $q->execute([$base['clave']]);
$grupos=[]; $total=0; $abiertos=0;
foreach($q->fetchAll() as $r){
 $total++; $abiertos+=($r['eEstadoReporte']==='ABIERTO');
 if(!$historial && $r['eEstadoReporte']!=='ABIERTO') continue;
 $contable=$r['eTipoInventario']==='CONTABLE'; $k=$contable?'a'.$r['idArticulo']:'r'.$r['idReporteDano'];
 $grupos[$k][]=$r;
}
if($idGrupo){
 $grupoSeleccionado=$grupos['a'.$idGrupo]??[];
 if(!$grupoSeleccionado){http_response_code(404); exit('Artículo no encontrado en este reporte.');}
 $grupos=['a'.$idGrupo=>$grupoSeleccionado];
}
$p=calcularPaginacion(count($grupos),obtenerPaginaActual(),10); $pagina=array_slice($grupos,$p['desplazamiento'],$p['porPagina'],true);
?>
<section class="hero"><div><p class="hero-etiqueta">Daños</p><h1><?= $idGrupo ? escaparTexto($grupoSeleccionado[0]['vNombre']) : 'Detalles del reporte' ?></h1><p><?= escaparTexto($base['dtFechaReporte']) ?></p></div></section>
<section class="seccion">
<div class="reporte-detalle-grid">
<div class="reporte-detalle-card"><strong>Persona</strong><?= escaparTexto($base['vNombrePersona']?:'Otra causa') ?></div>
<div class="reporte-detalle-card"><strong>Tipo / matrícula</strong><?= escaparTexto(trim(($base['eTipoPersona']??'').' '.($base['vIdentificador']??''))?:'No aplica') ?></div>
<div class="reporte-detalle-card"><strong>Unidades pendientes</strong><?= $abiertos ?> de <?= $total ?></div>
<div class="reporte-detalle-card reporte-detalle-amplio"><strong>Motivo</strong><?= escaparTexto($base['vMotivo']) ?></div>
<div class="reporte-detalle-card reporte-detalle-amplio"><strong>Descripción</strong><?= escaparTexto($base['vDetalle']?:'Sin descripción adicional') ?></div>
</div>
<?php if($base['vRutaEvidencia']): ?><div class="reporte-evidencia"><h3>Evidencia</h3><img src="<?= escaparTexto(construirUrl($base['vRutaEvidencia'])) ?>" alt="Evidencia del incidente"></div><?php endif; ?>
<h2 class="danos-titulo-articulos"><?= $idGrupo ? 'Resumen del artículo afectado' : 'Artículos afectados' ?></h2>
<div class="tabla-responsive danos-tabla"><table><thead><tr><th>Artículo</th><th>Cantidad</th><th>Abiertas</th><?php if(!$idGrupo): ?><th>Detalles</th><?php endif; ?></tr></thead><tbody>
<?php foreach($pagina as $grupo): $r=$grupo[0]; $n=count($grupo); $a=count(array_filter($grupo,fn($x)=>$x['eEstadoReporte']==='ABIERTO')); ?>
<tr><td><strong><?= escaparTexto($r['vNombre']) ?></strong><?php if($r['eTipoInventario']==='CONTABLE' && $r['vNumeroSerie']): ?><small>Serie: <?= escaparTexto($r['vNumeroSerie']) ?></small><?php endif; ?><?php if($r['vMarcaModelo']): ?><small><?= escaparTexto($r['vMarcaModelo']) ?></small><?php endif; ?></td><td><?= $n ?></td><td><?= $a ?></td><?php if(!$idGrupo): ?><td>
<?php
$url=$r['eTipoInventario']==='CONTABLE' ? 'detalle_incidente.php?id='.(int)$id.'&articulo='.(int)$r['idArticulo'].($historial?'&historial=1':'') : 'detalle.php?id='.(int)$r['idReporteDano'];
?>
<a class="boton boton-secundario" href="<?= escaparTexto($url) ?>" data-popup-url="<?= escaparTexto($url) ?>">Ver detalles</a></td><?php endif; ?></tr>
<?php endforeach; ?><?php if(!$pagina): ?><tr><td colspan="4">No quedan unidades abiertas.</td></tr><?php endif; ?></tbody></table></div>
<?php if($idGrupo && $abiertos && !$historial):
$pendientesGrupo=count(array_filter($grupoSeleccionado,fn($x)=>$x['eEstadoReporte']==='ABIERTO'));
$estados=$conexion->query("SELECT idEstadoFisico,vNombreEstado FROM tbl_estados_fisicos WHERE UPPER(TRIM(vNombreEstado)) IN ('BUENO','DAÑADO','FUERA DE SERVICIO') ORDER BY vNombreEstado")->fetchAll();
if($pendientesGrupo): ?>
<div class="gestor-estado-equipo"><div><h3>Actualizar estado por cantidad</h3><p>Selecciona cuántas unidades del artículo deseas actualizar. Se aplicará a los reportes abiertos más antiguos de este grupo.</p></div>
<form method="post" action="actualizar_estado_grupo.php" class="formulario">
<?= campoCsrf() ?><input type="hidden" name="id" value="<?= (int)$id ?>"><input type="hidden" name="articulo" value="<?= (int)$idGrupo ?>"><input type="hidden" name="popup" value="<?= $esModoPopup?'1':'0' ?>">
<div class="formulario-grid"><div class="campo"><label for="cantidadGrupo">Cantidad</label><input id="cantidadGrupo" type="number" name="cantidad" min="1" max="<?= $pendientesGrupo ?>" value="1" required></div><div class="campo"><label for="estadoGrupo">Estado físico</label><select id="estadoGrupo" name="estado" required><?php foreach($estados as $e): ?><option value="<?= (int)$e['idEstadoFisico'] ?>"><?= escaparTexto($e['vNombreEstado']) ?></option><?php endforeach; ?></select></div></div><button class="boton" type="submit">Actualizar estado</button></form></div>
<?php endif; endif; ?>
<?= renderizarPaginacion($p['paginaActual'],$p['totalPaginas'],'') ?>
</section>
<?php require_once dirname(__DIR__,2).'/includes/pie.php'; ?>

<?php
require_once dirname(__DIR__,2).'/includes/encabezado.php';
require_once dirname(__DIR__,2).'/includes/grupos_danos.php';
$soloAbiertos = $soloAbiertos ?? true;
$buscar = trim((string)($_GET['buscar'] ?? $_GET['persona'] ?? ''));
$origen = (string)($_GET['origen'] ?? '');
$tipo = (string)($_GET['tipoPersona'] ?? '');
$estado = (string)($_GET['estado'] ?? '');
$clave = claveIncidenteDano();
$cond=[]; $args=[];
if ($buscar !== '') { $cond[]='(a.vNombre LIKE ? OR a.vMarcaModelo LIKE ? OR r.vNombrePersona LIKE ? OR r.vIdentificador LIKE ? OR r.vMotivo LIKE ?)'; $args=array_fill(0,5,'%'.$buscar.'%'); }
if (in_array($origen,['PERSONA','OTRA_CAUSA'],true)) { $cond[]='r.eOrigenReporte=?'; $args[]=$origen; }
if (in_array($tipo,['ESTUDIANTE','DOCENTE','OTRO'],true)) { $cond[]='r.eTipoPersona=?'; $args[]=$tipo; }
$coincide=$cond?implode(' AND ',$cond):'1=1';
$sql="SELECT MIN(r.idReporteDano) id, MAX(r.dtFechaReporte) fecha, MAX(r.vNombrePersona) persona, MAX(r.eOrigenReporte) origen, MAX(r.eTipoPersona) tipo, MAX(r.vMotivo) motivo, COUNT(*) total, SUM(r.eEstadoReporte='ABIERTO') abiertos, COUNT(DISTINCT CASE WHEN r.eEstadoReporte='ABIERTO' THEN a.idArticulo END) tiposAbiertos, COUNT(DISTINCT a.idArticulo) tipos, MAX(CASE WHEN $coincide THEN 1 ELSE 0 END) coincide FROM tbl_reportes_dano r JOIN tbl_unidades_inventario u ON u.idUnidadInventario=r.idUnidadInventario JOIN tbl_articulos a ON a.idArticulo=u.idArticulo GROUP BY $clave";
$where='coincide=1';
if($soloAbiertos||$estado==='ABIERTO') $where.=' AND abiertos>0';
elseif($estado==='CERRADO') $where.=' AND abiertos=0';
$q=$conexion->prepare("SELECT COUNT(*) FROM ($sql) g WHERE $where"); $q->execute($args);
$p=calcularPaginacion((int)$q->fetchColumn(),obtenerPaginaActual(),10);
$q=$conexion->prepare("SELECT * FROM ($sql) g WHERE $where ORDER BY fecha DESC,id DESC LIMIT {$p['porPagina']} OFFSET {$p['desplazamiento']}"); $q->execute($args); $filas=$q->fetchAll();
?>
<nav class="submenu-modulo" aria-label="Opciones de daños">
<a class="<?= $soloAbiertos?'activo':'' ?>" href="index.php">Daños registrados</a><a href="registrar.php">Registrar daño</a><a class="<?= !$soloAbiertos?'activo':'' ?>" href="historial.php">Historial de reportes</a><a href="fuera_servicio.php">Fuera de servicio</a>
</nav>
<section class="hero"><div><p class="hero-etiqueta">Daños</p><h1><?= $soloAbiertos?'Daños registrados':'Historial de reportes de daño' ?></h1></div></section>
<section class="seccion danos-listado">
<form class="filtros danos-filtros" method="get">
<input type="search" name="buscar" value="<?= escaparTexto($buscar) ?>" placeholder="Artículo, persona, matrícula o motivo..." aria-label="Buscar reporte">
<select name="origen" aria-label="Origen"><option value="">Todos los orígenes</option><option value="PERSONA" <?= $origen==='PERSONA'?'selected':'' ?>>Relacionado con persona</option><option value="OTRA_CAUSA" <?= $origen==='OTRA_CAUSA'?'selected':'' ?>>Otra causa</option></select>
<?php if(!$soloAbiertos): ?><select name="tipoPersona" aria-label="Tipo de persona"><option value="">Todos los tipos</option><?php foreach(['ESTUDIANTE','DOCENTE','OTRO'] as $t): ?><option value="<?= $t ?>" <?= $tipo===$t?'selected':'' ?>><?= ucfirst(strtolower($t)) ?></option><?php endforeach; ?></select><select name="estado" aria-label="Estado del reporte"><option value="">Todos los estados</option><option value="ABIERTO" <?= $estado==='ABIERTO'?'selected':'' ?>>Abiertos</option><option value="CERRADO" <?= $estado==='CERRADO'?'selected':'' ?>>Cerrados</option></select><?php endif; ?>
<button class="boton" type="submit">Filtrar</button></form>
<div id="foco-inventario" tabindex="-1"></div>
<p class="danos-conteo"><strong><?= $p['totalRegistros'] ?></strong> <?= $p['totalRegistros']===1?'incidente':'incidentes' ?></p>
<div class="tabla-responsive danos-tabla"><table><thead><tr><th>Reporte</th><th>Persona / origen</th><th>Unidades <?= $soloAbiertos?'afectadas':'registradas' ?></th><th>Estado</th><th>Fecha</th><th>Acción</th></tr></thead><tbody>
<?php foreach($filas as $f): $url='detalle_incidente.php?id='.(int)$f['id'].($soloAbiertos?'':'&historial=1'); ?>
<tr><td><strong><?= escaparTexto($f['motivo']) ?></strong></td><td><?= escaparTexto($f['origen']==='PERSONA'?($f['persona']?:'Sin nombre'):'Otra causa') ?><?php if($f['origen']==='PERSONA'): ?><small><?= escaparTexto(ucfirst(strtolower($f['tipo']??''))) ?></small><?php endif; ?></td><td><strong><?= (int)($soloAbiertos?$f['abiertos']:$f['total']) ?></strong><small><?= (int)($soloAbiertos?$f['tiposAbiertos']:$f['tipos']) ?> tipos de artículos</small></td><td><span class="etiqueta <?= $f['abiertos']?'etiqueta-roja':'etiqueta-verde' ?>"><?= $f['abiertos']?($f['abiertos']<$f['total']?'PARCIAL':'ABIERTO'):'CERRADO' ?></span></td><td><?= escaparTexto(date('d/m/Y',strtotime($f['fecha']))) ?><small><?= escaparTexto(date('H:i',strtotime($f['fecha']))) ?></small></td><td><a class="boton boton-secundario" href="<?= escaparTexto($url) ?>" data-popup-url="<?= escaparTexto($url) ?>">Ver reporte</a></td></tr>
<?php endforeach; ?><?php if(!$filas): ?><tr><td colspan="6">No se encontraron reportes.</td></tr><?php endif; ?></tbody></table></div>
<?= renderizarPaginacion($p['paginaActual'],$p['totalPaginas']) ?>
</section>
<?php require_once dirname(__DIR__,2).'/includes/pie.php'; ?>

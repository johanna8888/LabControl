<?php
// Vista común: un folio por fila; los préstamos antiguos sin folio se mantienen separados.
require_once dirname(__DIR__, 2) . '/includes/encabezado.php';
$soloActivos = $soloActivos ?? true;
$busqueda = trim($_GET['nombre'] ?? '');
$tipo = $_GET['tipoPersona'] ?? '';
$estado = $soloActivos ? 'ACTIVO' : ($_GET['estado'] ?? '');
$clave = "CASE WHEN COALESCE(vFolioPrestamo,'')='' THEN CONCAT('id:',idPrestamo) ELSE CONCAT('folio:',vFolioPrestamo) END";
$sql = "SELECT MIN(idPrestamo) idPrestamo, MAX(vFolioPrestamo) folio, MAX(vNombrePersona) persona, MAX(eTipoPersona) tipo, MAX(vIdentificador) identificador, MIN(dtFechaPrestamo) salida, MAX(dtFechaDevolucionReal) regreso, COUNT(*) total, SUM(eEstadoPrestamo IN ('ACTIVO','ATRASADO')) pendientes, SUM(eEstadoPrestamo='DEVUELTO') devueltas, SUM(eEstadoPrestamo='ATRASADO') atrasadas, SUM(eEstadoPrestamo='CANCELADO') canceladas FROM tbl_prestamos GROUP BY $clave";
$cond = ['1=1']; $args = [];
if ($busqueda !== '') { $cond[] = '(persona LIKE ? OR identificador LIKE ? OR folio LIKE ?)'; $args = array_fill(0,3,'%'.$busqueda.'%'); }
if (in_array($tipo,['ESTUDIANTE','DOCENTE'],true)) { $cond[]='tipo=?'; $args[]=$tipo; }
if ($estado==='ACTIVO') $cond[]='pendientes>0';
if ($estado==='ATRASADO') $cond[]='atrasadas>0';
if ($estado==='DEVUELTO') $cond[]='pendientes=0 AND devueltas=total';
if ($estado==='CANCELADO') $cond[]='canceladas>0';
$where=implode(' AND ',$cond);
$q=$conexion->prepare("SELECT COUNT(*) FROM ($sql) f WHERE $where"); $q->execute($args);
$p=calcularPaginacion((int)$q->fetchColumn(),obtenerPaginaActual(),10);
$q=$conexion->prepare("SELECT * FROM ($sql) f WHERE $where ORDER BY salida DESC,idPrestamo DESC LIMIT {$p['porPagina']} OFFSET {$p['desplazamiento']}"); $q->execute($args); $filas=$q->fetchAll();
?>
<nav class="submenu-modulo" aria-label="Opciones de préstamos">
<a class="<?= $soloActivos?'activo':'' ?>" href="index.php">Préstamos activos</a><a href="registrar.php">Registrar préstamo</a><a class="<?= !$soloActivos?'activo':'' ?>" href="historial.php">Historial</a>
</nav>
<section class="hero"><div><p class="hero-etiqueta">Préstamos</p><h1><?= $soloActivos?'Préstamos activos':'Historial de préstamos' ?></h1></div></section>
<section class="seccion folio-listado">
<form class="filtros folio-filtros" method="get"><input type="search" name="nombre" value="<?= escaparTexto($busqueda) ?>" placeholder="Buscar por persona, matrícula o folio..." aria-label="Buscar préstamo"><select name="tipoPersona"><option value="">Todos los tipos</option><?php foreach(['ESTUDIANTE','DOCENTE'] as $t): ?><option <?= $tipo===$t?'selected':'' ?>><?= $t ?></option><?php endforeach; ?></select>
<?php if (!$soloActivos): ?><select name="estado"><option value="">Todos los estados</option><?php foreach(['ACTIVO','DEVUELTO','ATRASADO','CANCELADO'] as $e): ?><option <?= $estado===$e?'selected':'' ?>><?= $e ?></option><?php endforeach; ?></select><?php endif; ?><button class="boton">Filtrar</button></form>
<div id="foco-inventario" tabindex="-1"></div>
<p class="folio-conteo"><strong><?= $p['totalRegistros'] ?></strong> <?= $soloActivos?($p['totalRegistros']==1?'préstamo activo':'préstamos activos'):'préstamos' ?></p>
<div class="tabla-responsive folio-tabla folio-tabla-principal"><table><thead><tr><th>Folio</th><th>Persona</th><th><?= $soloActivos?'Unidades pendientes':'Unidades totales' ?></th><th>Salida</th><?php if (!$soloActivos): ?><th>Estado</th><?php endif; ?><th>Acción</th></tr></thead><tbody>
<?php foreach($filas as $f): 
    $url='detalle_folio.php?id='.(int)$f['idPrestamo'].(!$soloActivos?'&historial=1':'');
    $estadoTexto = $f['pendientes']?($f['atrasadas']?'ATRASADO':'ACTIVO'):((int)$f['devueltas']===(int)$f['total']?'DEVUELTO':((int)$f['canceladas']===(int)$f['total']?'CANCELADO':'FINALIZADO'));
    $claseEstado = $estadoTexto==='ATRASADO' ? 'estado-rojo' : (($estadoTexto==='ACTIVO'||$estadoTexto==='DEVUELTO') ? 'estado-verde' : 'estado-gris');
?>
<tr>
    <td class="folio-col-folio"><strong class="folio-id"><?= escaparTexto($f['folio'] ?: 'P-'.$f['idPrestamo']) ?></strong></td>
    <td class="folio-col-persona"><strong><?= escaparTexto($f['persona']) ?></strong><small><?= escaparTexto(ucfirst(strtolower($f['tipo']))) ?></small></td>
    <td class="folio-col-unidades"><span class="folio-cantidad-badge"><?= (int)($soloActivos?$f['pendientes']:$f['total']) ?></span></td>
    <td class="folio-col-salida"><strong><?= escaparTexto(date('d/m/Y',strtotime($f['salida']))) ?></strong><small><?= escaparTexto(date('H:i',strtotime($f['salida']))) ?></small></td>
    <?php if(!$soloActivos): ?><td class="folio-col-estado"><span class="folio-estado <?= $claseEstado ?>"><?= escaparTexto($estadoTexto) ?></span></td><?php endif; ?>
    <td class="folio-col-accion"><a class="boton boton-secundario" href="<?= escaparTexto($url) ?>" data-popup-url="<?= escaparTexto($url) ?>">Ver préstamo</a></td>
</tr>
<?php endforeach; ?><?php if (!$filas): ?><tr><td colspan="<?= $soloActivos?5:6 ?>">No hay préstamos que coincidan.</td></tr><?php endif; ?></tbody></table></div>
<?= renderizarPaginacion($p['paginaActual'],$p['totalPaginas']) ?>
</section><?php require_once dirname(__DIR__,2).'/includes/pie.php'; ?>

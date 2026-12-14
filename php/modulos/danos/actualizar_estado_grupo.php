<?php
require_once dirname(__DIR__,2).'/includes/config.php';
require_once dirname(__DIR__,2).'/includes/conexion.php';
require_once dirname(__DIR__,2).'/includes/funciones.php';
require_once dirname(__DIR__,2).'/includes/autenticacion.php';
require_once dirname(__DIR__,2).'/includes/grupos_danos.php';
exigirAutenticacion();
$id=(int)filter_input(INPUT_POST,'id',FILTER_VALIDATE_INT);
$art=(int)filter_input(INPUT_POST,'articulo',FILTER_VALIDATE_INT);
$n=(int)filter_input(INPUT_POST,'cantidad',FILTER_VALIDATE_INT);
$estado=(int)filter_input(INPUT_POST,'estado',FILTER_VALIDATE_INT);
$ruta='php/modulos/danos/detalle_incidente.php?id='.$id.'&articulo='.$art.(($_POST['popup']??'')==='1'?'&popup=1':'');
try {
 if($_SERVER['REQUEST_METHOD']!=='POST'||!tokenCsrfValido()||min($id,$art,$n,$estado)<1) throw new RuntimeException('Solicitud inválida.');
 $conexion->beginTransaction();
 $clave=claveIncidenteDano();
 $q=$conexion->prepare("SELECT $clave FROM tbl_reportes_dano r WHERE idReporteDano=?"); $q->execute([$id]); $c=$q->fetchColumn();
 if(!$c) throw new RuntimeException('Reporte inexistente.');
 $q=$conexion->prepare("SELECT r.idReporteDano,r.idUnidadInventario FROM tbl_reportes_dano r JOIN tbl_unidades_inventario u ON u.idUnidadInventario=r.idUnidadInventario JOIN tbl_articulos a ON a.idArticulo=u.idArticulo WHERE $clave=? AND a.idArticulo=? AND a.eTipoInventario='CONTABLE' AND r.eEstadoReporte='ABIERTO' AND u.bActivo=1 ORDER BY r.idReporteDano FOR UPDATE"); $q->execute([$c,$art]); $filas=$q->fetchAll();
 if(count($filas)<$n) throw new RuntimeException('La cantidad supera los reportes abiertos.');
 $q=$conexion->prepare('SELECT vNombreEstado FROM tbl_estados_fisicos WHERE idEstadoFisico=?'); $q->execute([$estado]); $nombre=mb_strtoupper(trim((string)$q->fetchColumn()));
 if(!in_array($nombre,['BUENO','DAÑADO','FUERA DE SERVICIO'],true)) throw new RuntimeException('Estado inválido.');
 $cerrar=$conexion->prepare("UPDATE tbl_reportes_dano SET eEstadoReporte='CERRADO',dtFechaCierre=NOW(),vObservacionCierre=? WHERE idReporteDano=? AND eEstadoReporte='ABIERTO'");
 $prest=$conexion->prepare("SELECT COUNT(*) FROM tbl_prestamos WHERE idUnidadInventario=? AND eEstadoPrestamo IN ('ACTIVO','ATRASADO')");
 $otros=$conexion->prepare("SELECT COUNT(*) FROM tbl_reportes_dano WHERE idUnidadInventario=? AND eEstadoReporte='ABIERTO'");
 $upd=$conexion->prepare('UPDATE tbl_unidades_inventario SET idEstadoFisico=?,eDisponibilidad=? WHERE idUnidadInventario=?');
 foreach(array_slice($filas,0,$n) as $r){
  if($nombre!=='DAÑADO') $cerrar->execute(['Estado actualizado a '.$nombre.' desde reporte agrupado.',$r['idReporteDano']]);
  $u=$r['idUnidadInventario']; $prest->execute([$u]); $p=(int)$prest->fetchColumn(); $otros->execute([$u]); $d=(int)$otros->fetchColumn();
  $disp=$nombre==='FUERA DE SERVICIO'?'NO_DISPONIBLE':($p?'PRESTADO':($nombre==='BUENO'&&!$d?'DISPONIBLE':'NO_DISPONIBLE'));
  $upd->execute([$estado,$disp,$u]);
 }
 $conexion->commit();
 $ruta='php/modulos/danos/detalle_incidente.php?id='.$id.'&historial=1'.(($_POST['popup']??'')==='1'?'&popup=1&actualizado_dano=1':'');
 redireccionar($ruta.'&mensaje='.urlencode('Estado actualizado para '.$n.' unidades.'));
} catch(Throwable $e){if($conexion->inTransaction())$conexion->rollBack();redireccionar($ruta.'&tipo=error&mensaje='.urlencode($e instanceof RuntimeException?$e->getMessage():'No fue posible actualizar el estado.'));}

<?php
require_once dirname(__DIR__, 2) . '/includes/config.php';
require_once dirname(__DIR__, 2) . '/includes/conexion.php';
require_once dirname(__DIR__, 2) . '/includes/funciones.php';
require_once dirname(__DIR__, 2) . '/includes/autenticacion.php';
require_once dirname(__DIR__, 2) . '/includes/ubicaciones.php';
exigirAutenticacion();
$idArticulo = obtenerIdGet('articulo');
$idUnidad = obtenerIdGet('unidad');
$popup = ($_GET['popup'] ?? '') === '1';
$q = $conexion->prepare('SELECT idArticulo,vNombre,eTipoInventario FROM tbl_articulos WHERE idArticulo=? AND bActivo=1');
$q->execute([$idArticulo]);
$articulo = $q->fetch();
if (!$articulo || (!$idUnidad && $articulo['eTipoInventario'] !== 'CONTABLE')) { http_response_code(404); exit('Artículo inválido.'); }
$ruta = 'php/modulos/inventario/eliminar_unidades.php?articulo='.$idArticulo.($idUnidad?'&unidad='.$idUnidad:'').($popup?'&popup=1':'');
$detalle = 'detalle.php?'.($idUnidad?'idUnidad='.$idUnidad:'idArticulo='.$idArticulo).($popup?'&popup=1':'');
function opcionesBaja(PDO $db, int $articulo, ?int $unidad, bool $bloquear = false): array {
    $q = $db->prepare('SELECT u.*, l.vNombreUbicacion, p.vNombreUbicacion AS superior FROM tbl_unidades_inventario u LEFT JOIN tbl_ubicaciones l ON l.idUbicacion=u.idUbicacion LEFT JOIN tbl_ubicaciones p ON p.idUbicacion=l.idUbicacionPadre WHERE u.idArticulo=? AND u.bActivo=1'.($unidad?' AND u.idUnidadInventario=?':'').' ORDER BY u.idUnidadInventario'.($bloquear?' FOR UPDATE':''));
    $q->execute($unidad?[$articulo,$unidad]:[$articulo]);
    $grupos=[]; $bloqueadas=0;
    $validar=$db->prepare("SELECT EXISTS(SELECT 1 FROM tbl_componentes_unidad WHERE idUnidadPadre=? OR idUnidadHija=?) OR EXISTS(SELECT 1 FROM tbl_prestamos WHERE idUnidadInventario=? AND eEstadoPrestamo IN ('ACTIVO','ATRASADO')) OR EXISTS(SELECT 1 FROM tbl_reportes_dano WHERE idUnidadInventario=? AND eEstadoReporte='ABIERTO')");
    foreach($q->fetchAll() as $u){
        $id=(int)$u['idUnidadInventario'];
        $validar->execute([$id,$id,$id,$id]);
        if($u['eDisponibilidad']==='PRESTADO'||$validar->fetchColumn()){ $bloqueadas++; continue; }
        $lugar=rutaUbicacion($u['vNombreUbicacion'],$u['superior']) ?: 'Sin ubicación';
        $identificadores=array_filter([$u['vNumeroInventario'],$u['vNumeroResguardo']],fn($v)=>trim((string)$v)!=='');
        // No mezclar unidades con datos particulares distintos.
        $datos=[$u['idUbicacion'],$u['idResponsable'],$u['idEstadoFisico'],$u['eDisponibilidad'],$u['bPermitePrestamo'],$u['vObservaciones'],$u['vRutaImagen']];
        $clave=($unidad||$identificadores)?'u'.$id:'g'.hash('sha256',serialize($datos));
        if(!isset($grupos[$clave])) $grupos[$clave]=['nombre'=>$lugar.' · '.$u['eDisponibilidad'].($identificadores?' · '.implode(' / ',$identificadores):'').($unidad||$identificadores?' · Unidad #'.$id:''),'ids'=>[]];
        $grupos[$clave]['ids'][]=$id;
    }
    return [$grupos,$bloqueadas];
}
if ($_SERVER['REQUEST_METHOD']==='POST') {
    exigirPostConCsrf($ruta);
    try {
        $cantidad=filter_var($_POST['cantidad']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
        $clave=(string)($_POST['grupo']??'');
        $conexion->beginTransaction();
        [$grupos]=opcionesBaja($conexion,$idArticulo,$idUnidad,true);
        if(!$cantidad||!isset($grupos[$clave])||$cantidad>count($grupos[$clave]['ids'])) throw new RuntimeException('Selecciona una cantidad válida de unidades que puedan retirarse.');
        $ids=array_slice($grupos[$clave]['ids'],0,$cantidad);
        $update=$conexion->prepare("UPDATE tbl_unidades_inventario SET bActivo=0,eDisponibilidad='NO_DISPONIBLE' WHERE idUnidadInventario=? AND bActivo=1 AND eDisponibilidad<>'PRESTADO'");
        foreach($ids as $id){ $update->execute([$id]); if($update->rowCount()!==1) throw new RuntimeException('La disponibilidad cambió. Intenta nuevamente.'); }
        $conexion->commit();
        $mensaje=$cantidad.' '.($cantidad===1?'unidad retirada':'unidades retiradas').' correctamente.';
        if($popup){ echo '<script>window.parent.postMessage({accion:"recargar-y-cerrar-popup",mensaje:'.json_encode($mensaje,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT).'},window.location.origin);</script>'; exit; }
        redireccionar('php/modulos/inventario/completo.php?mensaje='.urlencode($mensaje));
    } catch(Throwable $e){ if($conexion->inTransaction()) $conexion->rollBack(); redireccionar($ruta.'&tipo=error&mensaje='.urlencode(mensajeErrorSeguro($e,'No se pudieron retirar las unidades.'))); }
}
[$grupos,$bloqueadas]=opcionesBaja($conexion,$idArticulo,$idUnidad);
require_once dirname(__DIR__, 2) . '/includes/encabezado.php';
?>
<section class="hero"><div><p class="hero-etiqueta">Inventario</p><h1>Eliminar unidades</h1></div></section>
<section class="seccion">
<h2><?= escaparTexto($articulo['vNombre']) ?></h2>
<p>Selecciona las unidades que deseas retirar del inventario. Se conservará su historial.</p>
<?php if($bloqueadas): ?><p><?= $bloqueadas ?> unidades protegidas por préstamos, daños abiertos o asociaciones con cajas y kits. Resuelve esas relaciones antes de retirarlas.</p><?php endif; ?>
<?php if($grupos): ?>
<form class="formulario" method="post" data-evitar-doble-envio>
<?= campoCsrf() ?>
<div class="campo"><label for="grupoBaja">Ubicación / unidad</label><select id="grupoBaja" name="grupo" required>
<?php foreach($grupos as $clave=>$g): ?><option value="<?= escaparTexto($clave) ?>"><?= escaparTexto($g['nombre']) ?> (<?= count($g['ids']) ?> para retirar)</option><?php endforeach; ?>
</select></div>
<div class="campo"><label for="cantidadBaja">Cantidad a eliminar</label><input id="cantidadBaja" name="cantidad" type="number" min="1" step="1" value="1" required></div>
<div class="acciones-formulario"><button class="boton boton-peligro" type="submit" data-confirmar="¿Confirmas retirar la cantidad seleccionada del inventario?">Eliminar unidades</button><a class="boton boton-secundario" href="<?= escaparTexto($detalle) ?>">Cancelar</a></div>
</form>
<?php else: ?><p>No hay unidades que puedan retirarse en este momento.</p><a class="boton boton-secundario" href="<?= escaparTexto($detalle) ?>">Regresar</a><?php endif; ?>
</section>
<?php require_once dirname(__DIR__, 2) . '/includes/pie.php'; ?>

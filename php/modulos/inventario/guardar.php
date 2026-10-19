<?php
require_once dirname(__DIR__, 2) . '/includes/config.php';
require_once dirname(__DIR__, 2) . '/includes/conexion.php';
require_once dirname(__DIR__, 2) . '/includes/funciones.php';

$esModoPopup = ($_POST['popup'] ?? '') === '1';
$sufijoPopup = $esModoPopup ? '&popup=1' : '';
$idUnidad = obtenerIdPost('idUnidad');
$nombre = trim($_POST['nombre'] ?? '');
$marcaModelo = trim($_POST['marcaModelo'] ?? '');
$tipoInventario = $_POST['tipoInventario'] ?? 'NO_CONTABLE';
$idUbicacion = filter_var($_POST['idUbicacion'] ?? null, FILTER_VALIDATE_INT) ?: null;
$idResponsable = obtenerIdPost('idResponsable');
$permitePrestamo = ($_POST['permitePrestamo'] ?? '1') === '1' ? 1 : 0;
$serie = trim($_POST['serie'] ?? '');
$numeroInventario = trim($_POST['numeroInventario'] ?? '');
$numeroResguardo = trim($_POST['numeroResguardo'] ?? '');
$observaciones = trim($_POST['observaciones'] ?? '');
$eliminarImagenes = array_values(array_unique(array_filter(array_map('intval', $_POST['eliminarImagenes'] ?? []))));

if ($nombre === '' || !in_array($tipoInventario, ['CONTABLE','NO_CONTABLE'], true)) {
    redireccionar('php/modulos/inventario/formulario.php?tipo=error&mensaje='.urlencode('Datos inválidos').$sufijoPopup);
}

$conexion->beginTransaction();
try {
    if ($idUnidad) {
        $q=$conexion->prepare('SELECT idArticulo FROM tbl_unidades_inventario WHERE idUnidadInventario=? FOR UPDATE');
        $q->execute([$idUnidad]); $actual=$q->fetch();
        if (!$actual) throw new RuntimeException('Artículo inexistente');
        $conexion->prepare('UPDATE tbl_articulos SET vNombre=?,vMarcaModelo=?,eTipoInventario=? WHERE idArticulo=?')
                 ->execute([$nombre,$marcaModelo?:null,$tipoInventario,$actual['idArticulo']]);
        $conexion->prepare('UPDATE tbl_unidades_inventario SET idUbicacion=?,idResponsable=?,vNumeroSerie=?,vNumeroInventario=?,vNumeroResguardo=?,vObservaciones=?,bPermitePrestamo=? WHERE idUnidadInventario=?')
                 ->execute([$idUbicacion,$idResponsable,$serie?:null,$numeroInventario?:null,$numeroResguardo?:null,$observaciones?:null,$permitePrestamo,$idUnidad]);
    } else {
        $conexion->prepare('INSERT INTO tbl_articulos(vNombre,vMarcaModelo,eTipoInventario) VALUES(?,?,?)')->execute([$nombre,$marcaModelo?:null,$tipoInventario]);
        $idArticulo=(int)$conexion->lastInsertId();
        $conexion->prepare("INSERT INTO tbl_unidades_inventario(idArticulo,idUbicacion,idResponsable,idEstadoFisico,vNumeroSerie,vNumeroInventario,vNumeroResguardo,vObservaciones,bPermitePrestamo) VALUES(?,?,?,1,?,?,?,?,?)")
                 ->execute([$idArticulo,$idUbicacion,$idResponsable,$serie?:null,$numeroInventario?:null,$numeroResguardo?:null,$observaciones?:null,$permitePrestamo]);
        $idUnidad=(int)$conexion->lastInsertId();
    }

    if ($eliminarImagenes) {
        $marcas=implode(',',array_fill(0,count($eliminarImagenes),'?'));
        $params=array_merge([$idUnidad],$eliminarImagenes);
        $q=$conexion->prepare("SELECT idImagenInventario,vRutaImagen FROM tbl_imagenes_inventario WHERE idUnidadInventario=? AND idImagenInventario IN ($marcas)");
        $q->execute($params); $borrar=$q->fetchAll();
        $conexion->prepare("DELETE FROM tbl_imagenes_inventario WHERE idUnidadInventario=? AND idImagenInventario IN ($marcas)")->execute($params);
        foreach($borrar as $img){ $abs=dirname(__DIR__,3).'/'.$img['vRutaImagen']; if(is_file($abs)) @unlink($abs); }
    }

    $q=$conexion->prepare('SELECT COUNT(*) FROM tbl_imagenes_inventario WHERE idUnidadInventario=?'); $q->execute([$idUnidad]);
    $existentes=(int)$q->fetchColumn();
    $nuevas=guardarMultiplesImagenes($_FILES['imagenes'] ?? [], dirname(__DIR__,3).'/uploads/articulos','uploads/articulos', 5);
    if ($existentes + count($nuevas) > 5) throw new RuntimeException('El artículo no puede tener más de 5 imágenes.');
    $ins=$conexion->prepare('INSERT INTO tbl_imagenes_inventario(idUnidadInventario,vRutaImagen,iOrden) VALUES(?,?,?)');
    foreach($nuevas as $i=>$ruta) $ins->execute([$idUnidad,$ruta,$existentes+$i+1]);

    // Mantener vRutaImagen para compatibilidad con código anterior.
    $q=$conexion->prepare('SELECT vRutaImagen FROM tbl_imagenes_inventario WHERE idUnidadInventario=? ORDER BY iOrden,idImagenInventario LIMIT 1');
    $q->execute([$idUnidad]); $principal=$q->fetchColumn() ?: null;
    $conexion->prepare('UPDATE tbl_unidades_inventario SET vRutaImagen=? WHERE idUnidadInventario=?')->execute([$principal,$idUnidad]);

    $conexion->commit();
    $accion = obtenerIdPost('idUnidad') ? 'actualizado' : 'agregado';
    redireccionar('php/modulos/inventario/detalle.php?idUnidad='.$idUnidad.$sufijoPopup.'&mensaje='.urlencode("Artículo {$nombre} {$accion} correctamente"));
} catch(Throwable $e) {
    if($conexion->inTransaction()) $conexion->rollBack();
    $ruta='php/modulos/inventario/formulario.php?'.($idUnidad?'id='.$idUnidad.'&':'').'tipo=error&mensaje='.urlencode($e->getMessage() ?: 'No fue posible guardar el artículo').$sufijoPopup;
    redireccionar($ruta);
}

<?php
require_once dirname(__DIR__, 2) . '/includes/config.php';
require_once dirname(__DIR__, 2) . '/includes/funciones.php';
require_once dirname(__DIR__, 2) . '/includes/autenticacion.php';
exigirAutenticacion();
require_once dirname(__DIR__, 2) . '/includes/config.php';
require_once dirname(__DIR__, 2) . '/includes/conexion.php';
require_once dirname(__DIR__, 2) . '/includes/funciones.php';

$idUnidad = obtenerIdGet('id');
$esModoPopup = ($_GET['popup'] ?? '') === '1';

if (!$idUnidad) {
    redireccionar('php/modulos/inventario/completo.php?tipo=error&mensaje=' . urlencode('Artículo inválido'));
}

$consulta = $conexion->prepare("
    SELECT unidad.eDisponibilidad, articulo.vNombre
    FROM tbl_unidades_inventario unidad
    INNER JOIN tbl_articulos articulo ON articulo.idArticulo = unidad.idArticulo
    WHERE unidad.idUnidadInventario = ?
");
$consulta->execute([$idUnidad]);
$unidad = $consulta->fetch();

if (!$unidad || $unidad['eDisponibilidad'] === 'PRESTADO') {
    $ruta = 'php/modulos/inventario/formulario.php?id=' . $idUnidad
        . '&tipo=error&mensaje=' . urlencode('No se puede eliminar una unidad prestada')
        . ($esModoPopup ? '&popup=1' : '');
    redireccionar($ruta);
}

$conexion->prepare("
    UPDATE tbl_unidades_inventario
    SET bActivo = 0, eDisponibilidad = 'NO_DISPONIBLE'
    WHERE idUnidadInventario = ?
")->execute([$idUnidad]);

$mensaje = $unidad['vNombre'] . ' eliminado correctamente';

if ($esModoPopup) {
    echo '<script>window.parent.postMessage({accion:"recargar-y-cerrar-popup",mensaje:'
        . json_encode($mensaje, JSON_UNESCAPED_UNICODE)
        . '}, "*");</script>';
    exit;
}

redireccionar('php/modulos/inventario/completo.php?mensaje=' . urlencode($mensaje));

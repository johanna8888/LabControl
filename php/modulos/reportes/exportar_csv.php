<?php
require_once dirname(__DIR__, 2) . '/includes/config.php';
require_once dirname(__DIR__, 2) . '/includes/funciones.php';
require_once dirname(__DIR__, 2) . '/includes/autenticacion.php';
exigirAutenticacion();
require_once dirname(__DIR__, 2) . '/includes/config.php';
require_once dirname(__DIR__, 2) . '/includes/conexion.php';

$sql = "
    SELECT
        articulo.vNombre AS descripcion,
        articulo.vMarcaModelo AS marcaymodelo,
        unidad.vNumeroSerie AS serie,
        unidad.vNumeroInventario AS ninventario,
        unidad.vNumeroResguardo AS nresguardo,
        responsable.vNombreResponsable AS usuario,
        estado.vNombreEstado AS estado,
        ubicacion.vNombreUbicacion AS ubicacion,
        unidad.vObservaciones AS observaciones
    FROM tbl_unidades_inventario unidad
    INNER JOIN tbl_articulos articulo
        ON articulo.idArticulo = unidad.idArticulo
    LEFT JOIN tbl_responsables responsable
        ON responsable.idResponsable = unidad.idResponsable
    LEFT JOIN tbl_estados_fisicos estado
        ON estado.idEstadoFisico = unidad.idEstadoFisico
    LEFT JOIN tbl_ubicaciones ubicacion
        ON ubicacion.idUbicacion = unidad.idUbicacion
    WHERE unidad.bActivo = 1
      AND articulo.bActivo = 1
    ORDER BY articulo.vNombre, articulo.vMarcaModelo, unidad.idUnidadInventario
";

$registros = $conexion->query($sql)->fetchAll();

$nombreArchivo = 'RM-03_LabControl_' . date('Y-m-d') . '.csv';

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $nombreArchivo . '"');
header('Pragma: no-cache');
header('Expires: 0');

$salida = fopen('php://output', 'w');

/* BOM UTF-8 para que Excel abra correctamente acentos y ñ. */
fwrite($salida, "\xEF\xBB\xBF");

/* Orden exacto del RM-03 original. */
fputcsv($salida, [
    'descripcion',
    'marcaymodelo',
    'serie',
    'ninventario',
    'nresguardo',
    'usuario',
    'estado',
    'ubicacion',
    'observaciones'
]);

foreach ($registros as $fila) {
    fputcsv($salida, [
        $fila['descripcion'] ?? '',
        $fila['marcaymodelo'] ?? '',
        $fila['serie'] ?? '',
        $fila['ninventario'] ?? '',
        $fila['nresguardo'] ?? '',
        $fila['usuario'] ?? '',
        $fila['estado'] ?? '',
        $fila['ubicacion'] ?? '',
        $fila['observaciones'] ?? ''
    ]);
}

fclose($salida);
exit;

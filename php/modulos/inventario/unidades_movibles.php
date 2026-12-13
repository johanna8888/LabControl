<?php
/**
 * Devuelve (JSON) dónde están las unidades de un artículo y cuáles pueden
 * trasladarse. Lo usa el formulario de traslado.
 */
require_once dirname(__DIR__, 2) . '/includes/config.php';
require_once dirname(__DIR__, 2) . '/includes/conexion.php';
require_once dirname(__DIR__, 2) . '/includes/funciones.php';
require_once dirname(__DIR__, 2) . '/includes/autenticacion.php';
require_once dirname(__DIR__, 2) . '/includes/ubicaciones.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if (!usuarioAutenticado()) {
    http_response_code(401);
    echo json_encode(['exito' => false, 'mensaje' => 'Tu sesión expiró. Inicia sesión de nuevo.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$idArticulo = obtenerIdGet('articulo');

if (!$idArticulo) {
    echo json_encode(['exito' => false, 'mensaje' => 'Selecciona un artículo válido.'], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $consulta = $conexion->prepare('SELECT idArticulo, vNombre, eTipoInventario FROM tbl_articulos WHERE idArticulo = ? AND bActivo = 1');
    $consulta->execute([$idArticulo]);
    $articulo = $consulta->fetch();

    if (!$articulo) {
        echo json_encode(['exito' => false, 'mensaje' => 'El artículo no existe o fue retirado.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $ubicaciones = [];
    foreach (consultarDistribucionArticulo($conexion, $idArticulo) as $fila) {
        $idUbicacion = $fila['idUbicacion'] !== null ? (int)$fila['idUbicacion'] : null;
        $ubicaciones[] = [
            'id'       => $idUbicacion,
            'nombre'   => $idUbicacion ? rutaUbicacion($fila['vNombreUbicacion'], $fila['vNombreSuperior']) : 'Sin ubicación',
            'codigo'   => $fila['vCodigoUbicacion'],
            'unidades' => consultarUnidadesMovibles($conexion, $idArticulo, $idUbicacion)
        ];
    }

    echo json_encode([
        'exito'       => true,
        'articulo'    => [
            'id'     => (int)$articulo['idArticulo'],
            'nombre' => $articulo['vNombre'],
            'tipo'   => $articulo['eTipoInventario']
        ],
        'ubicaciones' => $ubicaciones
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $error) {
    error_log('[LabControl] unidades_movibles: ' . $error->getMessage());
    echo json_encode(['exito' => false, 'mensaje' => 'No fue posible consultar las unidades del artículo.'], JSON_UNESCAPED_UNICODE);
}

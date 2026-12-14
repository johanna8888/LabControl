<?php
/**
 * Resuelve un código de ubicación leído desde un QR o escrito a mano.
 * Responde en JSON con la URL interna de su contenido; nunca redirige a
 * direcciones contenidas en el QR.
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

$codigo = normalizarCodigoUbicacion(mb_substr((string)($_GET['codigo'] ?? ''), 0, 40));

if ($codigo === null) {
    echo json_encode(['exito' => false, 'mensaje' => 'El código no tiene el formato de LabControl (UBI-000001).'], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $ubicacion = obtenerUbicacionPorCodigo($conexion, $codigo);

    if (!$ubicacion) {
        echo json_encode(['exito' => false, 'mensaje' => "No existe ninguna ubicación con el código {$codigo}."], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $estado = estadoUbicacion($ubicacion);

    if ($estado === 'BAJA') {
        echo json_encode([
            'exito'   => false,
            'mensaje' => "La ubicación {$codigo} (" . $ubicacion['vNombreUbicacion'] . ') fue eliminada. Retira la etiqueta o consulta a un administrador.'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    echo json_encode([
        'exito'    => true,
        'codigo'   => $codigo,
        'nombre'   => rutaUbicacion($ubicacion['vNombreUbicacion'], $ubicacion['vNombreSuperior']),
        'inactiva' => $estado === 'INACTIVA',
        'url'      => construirUrl('php/modulos/inventario/contenido_ubicacion.php?id=' . (int)$ubicacion['idUbicacion'])
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $error) {
    error_log('[LabControl] resolver_codigo: ' . $error->getMessage());
    echo json_encode(['exito' => false, 'mensaje' => 'No fue posible consultar la ubicación.'], JSON_UNESCAPED_UNICODE);
}

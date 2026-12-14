<?php
/**
 * Modificación de ubicaciones (AJAX). El código permanente nunca cambia.
 */
require_once dirname(__DIR__, 2) . '/includes/config.php';
require_once dirname(__DIR__, 2) . '/includes/conexion.php';
require_once dirname(__DIR__, 2) . '/includes/funciones.php';
require_once dirname(__DIR__, 2) . '/includes/autenticacion.php';
require_once dirname(__DIR__, 2) . '/includes/ubicaciones.php';

exigirAutenticacion();

$idUbicacion = obtenerIdPost('idUbicacion');

if (!$idUbicacion) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['exito' => false, 'mensaje' => 'No se indicó una ubicación válida.'], JSON_UNESCAPED_UNICODE);
    exit;
}

responderGuardadoUbicacion($conexion, $idUbicacion);

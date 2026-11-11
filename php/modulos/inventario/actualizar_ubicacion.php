<?php
require_once dirname(__DIR__, 2) . '/includes/config.php';
require_once dirname(__DIR__, 2) . '/includes/funciones.php';
require_once dirname(__DIR__, 2) . '/includes/autenticacion.php';
exigirAutenticacion();
header('Content-Type: application/json; charset=utf-8');

require_once dirname(__DIR__, 2) . '/includes/config.php';
require_once dirname(__DIR__, 2) . '/includes/conexion.php';

$idUbicacion = filter_input(INPUT_POST, 'idUbicacion', FILTER_VALIDATE_INT);
$nombre = trim($_POST['nombre'] ?? '');

if (!$idUbicacion || mb_strlen($nombre) < 2 || mb_strlen($nombre) > 120) {
    echo json_encode(['exito'=>false,'mensaje'=>'Escribe un nombre válido entre 2 y 120 caracteres.'], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $q = $conexion->prepare("
        SELECT idUbicacion
        FROM tbl_ubicaciones
        WHERE LOWER(TRIM(vNombreUbicacion)) = LOWER(TRIM(?))
          AND idUbicacion <> ?
        LIMIT 1
    ");
    $q->execute([$nombre,$idUbicacion]);

    if ($q->fetch()) {
        echo json_encode(['exito'=>false,'mensaje'=>'Ya existe otra ubicación con ese nombre.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $q = $conexion->prepare("
        UPDATE tbl_ubicaciones
        SET vNombreUbicacion = ?, bActivo = 1
        WHERE idUbicacion = ?
    ");
    $q->execute([$nombre,$idUbicacion]);

    echo json_encode(['exito'=>true,'mensaje'=>'Ubicación actualizada correctamente.','nombre'=>$nombre], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    echo json_encode(['exito'=>false,'mensaje'=>'No fue posible actualizar la ubicación.'], JSON_UNESCAPED_UNICODE);
}

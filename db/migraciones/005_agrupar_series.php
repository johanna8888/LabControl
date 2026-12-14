<?php
// Ejecutar exclusivamente desde PHP CLI, con respaldo previo y el sistema en mantenimiento.
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
require_once __DIR__.'/../../php/includes/conexion.php';
require_once __DIR__.'/../../php/includes/clasificacion_inventario.php';
try {
    $conexion->beginTransaction();
    $mapa = reconciliarInventario($conexion);
    $conexion->commit();
    echo 'Actualizacion completada. Unidades verificadas: '.count($mapa).PHP_EOL;
} catch (Throwable $e) {
    if ($conexion->inTransaction()) $conexion->rollBack();
    fwrite(STDERR, 'No se aplicaron cambios: '.$e->getMessage().PHP_EOL); exit(1);
}

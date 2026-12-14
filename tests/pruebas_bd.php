<?php
/**
 * Pruebas de las restricciones de la base de datos (v1.1.0).
 *
 * Uso (solo consola, NUNCA sobre la base de producción):
 *   php tests/pruebas_bd.php db_laboratorio_pruebas
 *
 * Todas las operaciones se ejecutan dentro de una transacción que se
 * revierte al final, así que la base de pruebas queda sin cambios.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/utilidades_pruebas.php';

$pdo = conectarBasePruebas($argv[1] ?? '');
$pdo->beginTransaction();

try {
    $idUsuario = crearUsuarioPrueba($pdo);

    /* --- Ubicaciones ------------------------------------------------ */
    $pdo->exec("INSERT INTO tbl_ubicaciones (vNombreUbicacion, eTipoUbicacion) VALUES ('Lab Prueba A', 'LABORATORIO')");
    $idLab = (int)$pdo->lastInsertId();
    $codigo = $pdo->query("SELECT vCodigoUbicacion FROM tbl_ubicaciones WHERE idUbicacion = {$idLab}")->fetchColumn();
    comprobar('Código generado automáticamente con formato UBI-000000', (bool)preg_match('/^UBI-\d{6}$/', (string)$codigo));

    $pdo->exec("INSERT INTO tbl_ubicaciones (vNombreUbicacion, eTipoUbicacion) VALUES ('Almacén Prueba', 'ALMACEN')");
    $idAlmacen = (int)$pdo->lastInsertId();
    $pdo->exec("INSERT INTO tbl_ubicaciones (vNombreUbicacion, eTipoUbicacion) VALUES ('Aula Prueba', 'AULA')");
    $idAula = (int)$pdo->lastInsertId();

    $pdo->exec("INSERT INTO tbl_ubicaciones (vNombreUbicacion, eTipoUbicacion, idUbicacionPadre) VALUES ('Gaveta 01', 'GAVETA', {$idLab})");
    $idGaveta = (int)$pdo->lastInsertId();
    comprobar('Gaveta dentro de laboratorio se registra', $idGaveta > 0);

    $pdo->exec("INSERT INTO tbl_ubicaciones (vNombreUbicacion, eTipoUbicacion, idUbicacionPadre) VALUES ('Caja 01', 'CAJA', {$idAlmacen})");
    comprobar('Caja dentro de almacén se registra', (int)$pdo->lastInsertId() > 0);

    esperarError($pdo, 'Gaveta dentro de un aula es rechazada',
        "INSERT INTO tbl_ubicaciones (vNombreUbicacion, eTipoUbicacion, idUbicacionPadre) VALUES ('Gaveta X', 'GAVETA', {$idAula})");
    esperarError($pdo, 'Gaveta dentro de almacén es rechazada',
        "INSERT INTO tbl_ubicaciones (vNombreUbicacion, eTipoUbicacion, idUbicacionPadre) VALUES ('Gaveta X', 'GAVETA', {$idAlmacen})");
    esperarError($pdo, 'Caja dentro de otra caja/gaveta es rechazada',
        "INSERT INTO tbl_ubicaciones (vNombreUbicacion, eTipoUbicacion, idUbicacionPadre) VALUES ('Caja X', 'CAJA', {$idGaveta})");
    esperarError($pdo, 'Gaveta sin ubicación superior es rechazada (CHECK)',
        "INSERT INTO tbl_ubicaciones (vNombreUbicacion, eTipoUbicacion) VALUES ('Gaveta suelta', 'GAVETA')");
    esperarError($pdo, 'Laboratorio con ubicación superior es rechazado (CHECK)',
        "INSERT INTO tbl_ubicaciones (vNombreUbicacion, eTipoUbicacion, idUbicacionPadre) VALUES ('Lab hijo', 'LABORATORIO', {$idLab})");
    esperarError($pdo, 'Nombre duplicado dentro de la misma ubicación superior es rechazado',
        "INSERT INTO tbl_ubicaciones (vNombreUbicacion, eTipoUbicacion, idUbicacionPadre) VALUES ('GAVETA 01', 'GAVETA', {$idLab})");
    esperarError($pdo, 'Nombre duplicado entre ubicaciones principales es rechazado',
        "INSERT INTO tbl_ubicaciones (vNombreUbicacion, eTipoUbicacion) VALUES ('lab prueba a', 'LABORATORIO')");

    $pdo->exec("INSERT INTO tbl_ubicaciones (vNombreUbicacion, eTipoUbicacion) VALUES ('Lab Prueba B', 'LABORATORIO')");
    $idLabB = (int)$pdo->lastInsertId();
    $pdo->exec("INSERT INTO tbl_ubicaciones (vNombreUbicacion, eTipoUbicacion, idUbicacionPadre) VALUES ('Gaveta 01', 'GAVETA', {$idLabB})");
    comprobar('Mismo nombre permitido en otra ubicación superior', (int)$pdo->lastInsertId() > 0);

    esperarError($pdo, 'El código permanente no puede modificarse',
        "UPDATE tbl_ubicaciones SET vCodigoUbicacion = 'UBI-999999' WHERE idUbicacion = {$idLab}");
    esperarError($pdo, 'Código con formato inválido es rechazado (CHECK)',
        "INSERT INTO tbl_ubicaciones (vCodigoUbicacion, vNombreUbicacion, eTipoUbicacion) VALUES ('XYZ', 'Lab Z', 'LABORATORIO')");
    esperarError($pdo, 'Una ubicación no puede ser su propia superior',
        "UPDATE tbl_ubicaciones SET idUbicacionPadre = {$idGaveta} WHERE idUbicacion = {$idGaveta}");
    esperarError($pdo, 'Cambiar laboratorio con gavetas a almacén es rechazado',
        "UPDATE tbl_ubicaciones SET eTipoUbicacion = 'ALMACEN' WHERE idUbicacion = {$idLab}");
    esperarError($pdo, 'Desactivar ubicación con dependientes activas es rechazado',
        "UPDATE tbl_ubicaciones SET bActivo = 0 WHERE idUbicacion = {$idLab}");

    /* --- Unidades ---------------------------------------------------- */
    $idUnidad = (int)$pdo->query("SELECT idUnidadInventario FROM tbl_unidades_inventario WHERE bActivo = 1 ORDER BY idUnidadInventario LIMIT 1")->fetchColumn();
    $idUbicacionOriginal = $pdo->query("SELECT idUbicacion FROM tbl_unidades_inventario WHERE idUnidadInventario = {$idUnidad}")->fetchColumn();

    $pdo->exec("UPDATE tbl_unidades_inventario SET idUbicacion = {$idGaveta} WHERE idUnidadInventario = {$idUnidad}");
    comprobar('Unidad asignada a una gaveta activa', true);

    esperarError($pdo, 'Baja lógica de una ubicación con artículos es rechazada',
        "UPDATE tbl_ubicaciones SET dtFechaBaja = NOW() WHERE idUbicacion = {$idGaveta}");
    esperarError($pdo, 'Eliminar físicamente una ubicación con artículos es rechazado (FK RESTRICT)',
        "DELETE FROM tbl_ubicaciones WHERE idUbicacion = {$idGaveta}");

    $pdo->exec("UPDATE tbl_ubicaciones SET bActivo = 0 WHERE idUbicacion = {$idAula}");
    esperarError($pdo, 'Asignar una unidad a una ubicación inactiva es rechazado',
        "UPDATE tbl_unidades_inventario SET idUbicacion = {$idAula} WHERE idUnidadInventario = {$idUnidad}");

    /* --- Historial --------------------------------------------------- */
    $pdo->exec("INSERT INTO tbl_movimientos_ubicacion
        (vFolioMovimiento, eTipoMovimiento, idUbicacionOrigen, idUbicacionDestino, idUsuario, vMotivo)
        VALUES ('M-PRUEBA-1', 'TRASLADO', " . (int)$idUbicacionOriginal . ", {$idGaveta}, {$idUsuario}, 'Prueba de traslado')");
    $idMovimiento = (int)$pdo->lastInsertId();
    $pdo->exec("INSERT INTO tbl_movimientos_ubicacion_detalle (idMovimiento, idUnidadInventario) VALUES ({$idMovimiento}, {$idUnidad})");
    comprobar('Movimiento y detalle registrados', $idMovimiento > 0);

    esperarError($pdo, 'Unidad repetida en el mismo movimiento es rechazada (PK compuesta)',
        "INSERT INTO tbl_movimientos_ubicacion_detalle (idMovimiento, idUnidadInventario) VALUES ({$idMovimiento}, {$idUnidad})");
    esperarError($pdo, 'El historial no puede modificarse',
        "UPDATE tbl_movimientos_ubicacion SET vMotivo = 'cambiado' WHERE idMovimiento = {$idMovimiento}");
    esperarError($pdo, 'El historial no puede eliminarse',
        "DELETE FROM tbl_movimientos_ubicacion WHERE idMovimiento = {$idMovimiento}");
    esperarError($pdo, 'El detalle del historial no puede eliminarse',
        "DELETE FROM tbl_movimientos_ubicacion_detalle WHERE idMovimiento = {$idMovimiento}");
    esperarError($pdo, 'Traslado con origen igual al destino es rechazado (CHECK)',
        "INSERT INTO tbl_movimientos_ubicacion (vFolioMovimiento, eTipoMovimiento, idUbicacionOrigen, idUbicacionDestino, idUsuario, vMotivo)
         VALUES ('M-PRUEBA-2', 'TRASLADO', {$idGaveta}, {$idGaveta}, {$idUsuario}, 'Prueba')");
    esperarError($pdo, 'Corrección sin movimiento corregido es rechazada (CHECK)',
        "INSERT INTO tbl_movimientos_ubicacion (vFolioMovimiento, eTipoMovimiento, idUbicacionOrigen, idUbicacionDestino, idUsuario, vMotivo)
         VALUES ('M-PRUEBA-3', 'CORRECCION', {$idGaveta}, {$idLab}, {$idUsuario}, 'Prueba')");
    esperarError($pdo, 'Movimiento con usuario inexistente es rechazado (FK)',
        "INSERT INTO tbl_movimientos_ubicacion (vFolioMovimiento, eTipoMovimiento, idUbicacionOrigen, idUbicacionDestino, idUsuario, vMotivo)
         VALUES ('M-PRUEBA-4', 'TRASLADO', {$idGaveta}, {$idLab}, 999999, 'Prueba')");
    esperarError($pdo, 'Motivo vacío es rechazado (CHECK)',
        "INSERT INTO tbl_movimientos_ubicacion (vFolioMovimiento, eTipoMovimiento, idUbicacionOrigen, idUbicacionDestino, idUsuario, vMotivo)
         VALUES ('M-PRUEBA-5', 'TRASLADO', {$idGaveta}, {$idLab}, {$idUsuario}, '  ')");
} finally {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
}

finalizarPruebas();

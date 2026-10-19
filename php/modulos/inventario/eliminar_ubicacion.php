<?php
require_once dirname(__DIR__, 2) . '/includes/config.php';
require_once dirname(__DIR__, 2) . '/includes/conexion.php';
require_once dirname(__DIR__, 2) . '/includes/funciones.php';

$idUbicacion = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$idUbicacion) {
    redireccionar('php/modulos/inventario/ubicaciones.php?tipo=error&mensaje=' . urlencode('Ubicación inválida.'));
}

try {
    $conexion->beginTransaction();

    $consulta = $conexion->prepare("
        SELECT idUbicacion, vNombreUbicacion
        FROM tbl_ubicaciones
        WHERE idUbicacion = ?
        FOR UPDATE
    ");
    $consulta->execute([$idUbicacion]);
    $ubicacion = $consulta->fetch();

    if (!$ubicacion) {
        throw new RuntimeException('La ubicación ya no existe.');
    }

    $consultaUso = $conexion->prepare("
        SELECT COUNT(*)
        FROM tbl_unidades_inventario
        WHERE idUbicacion = ?
          AND bActivo = 1
    ");
    $consultaUso->execute([$idUbicacion]);

    if ((int)$consultaUso->fetchColumn() > 0) {
        throw new RuntimeException('No puedes eliminar esta ubicación porque todavía está asignada a uno o más artículos.');
    }

    $eliminar = $conexion->prepare("DELETE FROM tbl_ubicaciones WHERE idUbicacion = ?");
    $eliminar->execute([$idUbicacion]);

    $conexion->commit();

    redireccionar(
        'php/modulos/inventario/ubicaciones.php?mensaje=' .
        urlencode('Ubicación ' . $ubicacion['vNombreUbicacion'] . ' eliminada correctamente.')
    );
} catch (Throwable $e) {
    if ($conexion->inTransaction()) {
        $conexion->rollBack();
    }

    redireccionar(
        'php/modulos/inventario/ubicaciones.php?tipo=error&mensaje=' .
        urlencode($e->getMessage() ?: 'No fue posible eliminar la ubicación.')
    );
}

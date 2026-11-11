<?php
require_once dirname(__DIR__, 2) . '/includes/config.php';
require_once dirname(__DIR__, 2) . '/includes/funciones.php';
require_once dirname(__DIR__, 2) . '/includes/autenticacion.php';
exigirAutenticacion();
require_once dirname(__DIR__, 2) . '/includes/config.php';
require_once dirname(__DIR__, 2) . '/includes/conexion.php';
require_once dirname(__DIR__, 2) . '/includes/funciones.php';

$idResponsable = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$idResponsable) {
    redireccionar(
        'php/modulos/inventario/responsables.php?tipo=error&mensaje='
        . urlencode('Responsable inválido.')
    );
}

try {
    $conexion->beginTransaction();

    $consulta = $conexion->prepare("
        SELECT idResponsable, vNombreResponsable
        FROM tbl_responsables
        WHERE idResponsable = ?
        FOR UPDATE
    ");
    $consulta->execute([$idResponsable]);
    $responsable = $consulta->fetch();

    if (!$responsable) {
        throw new RuntimeException('El responsable ya no existe.');
    }

    /*
     * Los artículos quedan sin responsable.
     * La persona asociada NO se elimina de tbl_personas porque puede
     * seguir existiendo como estudiante/docente en préstamos o daños.
     */
    $conexion->prepare("
        UPDATE tbl_unidades_inventario
        SET idResponsable = NULL
        WHERE idResponsable = ?
    ")->execute([$idResponsable]);

    /*
     * Si este responsable tenía una cuenta de acceso, se desactiva
     * antes de eliminarlo del catálogo.
     */
    $conexion->prepare("
        UPDATE tbl_usuarios
        SET
            bActivo = 0,
            idResponsable = NULL
        WHERE idResponsable = ?
    ")->execute([$idResponsable]);

    $conexion->prepare("
        DELETE FROM tbl_responsables
        WHERE idResponsable = ?
    ")->execute([$idResponsable]);

    $conexion->commit();

    redireccionar(
        'php/modulos/inventario/responsables.php?mensaje='
        . urlencode(
            'Responsable "' . $responsable['vNombreResponsable']
            . '" eliminado. Los artículos asociados quedaron sin responsable.'
        )
    );
} catch (Throwable $e) {
    if ($conexion->inTransaction()) {
        $conexion->rollBack();
    }

    redireccionar(
        'php/modulos/inventario/responsables.php?tipo=error&mensaje='
        . urlencode($e->getMessage() ?: 'No fue posible eliminar al responsable.')
    );
}

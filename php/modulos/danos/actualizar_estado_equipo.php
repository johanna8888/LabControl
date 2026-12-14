<?php
require_once dirname(__DIR__, 2) . '/includes/config.php';
require_once dirname(__DIR__, 2) . '/includes/funciones.php';
require_once dirname(__DIR__, 2) . '/includes/autenticacion.php';
exigirAutenticacion();
require_once dirname(__DIR__, 2) . '/includes/config.php';
require_once dirname(__DIR__, 2) . '/includes/conexion.php';
require_once dirname(__DIR__, 2) . '/includes/funciones.php';

$idReporte = filter_input(INPUT_POST, 'idReporte', FILTER_VALIDATE_INT);
$idUnidad = filter_input(INPUT_POST, 'idUnidad', FILTER_VALIDATE_INT);
$idEstadoFisico = filter_input(INPUT_POST, 'idEstadoFisico', FILTER_VALIDATE_INT);
$esPopup = ($_POST['popup'] ?? '') === '1';

if (!$idReporte || !$idUnidad || !$idEstadoFisico) {
    redireccionar('php/modulos/danos/index.php?tipo=error&mensaje=' . urlencode('No se pudo identificar el equipo o el estado seleccionado.'));
}

try {
    $conexion->beginTransaction();

    $qEstado = $conexion->prepare("
        SELECT vNombreEstado, bPermitePrestamo
        FROM tbl_estados_fisicos
        WHERE idEstadoFisico = ?
        LIMIT 1
    ");
    $qEstado->execute([$idEstadoFisico]);
    $estado = $qEstado->fetch();

    if (!$estado) {
        throw new RuntimeException('El estado físico seleccionado no existe.');
    }

    $nombreEstado = mb_strtoupper(trim($estado['vNombreEstado']));

    if (!in_array($nombreEstado, ['BUENO','DAÑADO','FUERA DE SERVICIO'], true)) {
        throw new RuntimeException('El estado seleccionado no está permitido en esta versión del sistema.');
    }

    $qPrestamo = $conexion->prepare("
        SELECT COUNT(*)
        FROM tbl_prestamos
        WHERE idUnidadInventario = ?
          AND eEstadoPrestamo = 'ACTIVO'
    ");
    $qPrestamo->execute([$idUnidad]);
    $tienePrestamoActivo = (int)$qPrestamo->fetchColumn() > 0;

    $esBueno = $nombreEstado === 'BUENO';
    $esFueraServicio = $nombreEstado === 'FUERA DE SERVICIO';
    $reporteResuelto = $esBueno || $esFueraServicio;

    if ($reporteResuelto) {
        $observacionCierre = $esFueraServicio
            ? 'Equipo marcado como FUERA DE SERVICIO desde el detalle del reporte.'
            : 'Equipo marcado como BUENO desde el detalle del reporte.';

        $conexion->prepare("
            UPDATE tbl_reportes_dano
            SET eEstadoReporte = 'CERRADO',
                dtFechaCierre = COALESCE(dtFechaCierre, NOW()),
                vObservacionCierre = COALESCE(vObservacionCierre, ?)
            WHERE idReporteDano = ?
        ")->execute([$observacionCierre, $idReporte]);
    }

    if ($esFueraServicio) {
        $disponibilidad = 'NO_DISPONIBLE';
    } elseif ($tienePrestamoActivo) {
        $disponibilidad = 'PRESTADO';
    } elseif ($esBueno) {
        $disponibilidad = 'DISPONIBLE';
    } else {
        $disponibilidad = 'NO_DISPONIBLE';
    }

    $conexion->prepare("
        UPDATE tbl_unidades_inventario
        SET idEstadoFisico = ?,
            eDisponibilidad = ?
        WHERE idUnidadInventario = ?
    ")->execute([$idEstadoFisico, $disponibilidad, $idUnidad]);

    $conexion->commit();

    $mensaje = 'Estado del equipo actualizado a ' . $estado['vNombreEstado'] . '.';
    if ($esBueno && !$tienePrestamoActivo) {
        $mensaje .= ' El artículo vuelve a estar disponible.';
    } elseif ($esFueraServicio) {
        $mensaje .= ' El artículo quedó registrado en Fuera de servicio y permanecerá no disponible.';
    } else {
        $mensaje .= ' El artículo permanece no disponible.';
    }

    $ruta = 'php/modulos/danos/detalle.php?id=' . $idReporte
        . '&mensaje=' . urlencode($mensaje);

    if ($esPopup) {
        $ruta .= '&popup=1&actualizado_dano=1';
    }

    redireccionar($ruta);
} catch (Throwable $e) {
    if ($conexion->inTransaction()) {
        $conexion->rollBack();
    }

    $ruta = 'php/modulos/danos/detalle.php?id=' . $idReporte
        . '&tipo=error&mensaje=' . urlencode($e->getMessage() ?: 'No fue posible actualizar el estado del equipo.');

    if ($esPopup) {
        $ruta .= '&popup=1';
    }

    redireccionar($ruta);
}

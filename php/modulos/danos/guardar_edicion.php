<?php
require_once dirname(__DIR__, 2) . '/includes/config.php';
require_once dirname(__DIR__, 2) . '/includes/funciones.php';
require_once dirname(__DIR__, 2) . '/includes/autenticacion.php';
exigirAutenticacion();
require_once dirname(__DIR__, 2) . '/includes/config.php';
require_once dirname(__DIR__, 2) . '/includes/conexion.php';
require_once dirname(__DIR__, 2) . '/includes/funciones.php';

/* Datos recibidos desde el formulario de edición. */
$idReporte = obtenerIdPost('idReporte');
$origenReporte = $_POST['origenReporte'] ?? '';
$nombrePersona = trim($_POST['nombrePersona'] ?? '');
$tipoPersona = $_POST['tipoPersona'] ?? '';
$identificador = trim($_POST['identificador'] ?? '');
$motivo = trim($_POST['motivo'] ?? '');
$detalle = trim($_POST['detalle'] ?? '');
$esPopupFormulario = ($_POST['popup'] ?? '') === '1';

if (
    !$idReporte ||
    !in_array($origenReporte, ['PERSONA', 'OTRA_CAUSA'], true)
) {
    redireccionar(
        'php/modulos/danos/index.php?tipo=error&mensaje=Datos inválidos'
    );
}

if ($motivo === '' || mb_strlen($motivo) < 3 || mb_strlen($motivo) > 255) {
    redireccionar(
        'php/modulos/danos/editar.php?id='
        . $idReporte
        . '&tipo=error&mensaje='
        . urlencode('El motivo debe contener entre 3 y 255 caracteres.')
    );
}

if ($origenReporte === 'PERSONA') {
    $errorNombre = validarNombrePersona($nombrePersona, true);
    $errorIdentificador = validarIdentificadorNumerico($identificador, true);

    if (
        $errorNombre !== null ||
        $errorIdentificador !== null ||
        !in_array($tipoPersona, ['ESTUDIANTE', 'DOCENTE', 'OTRO'], true)
    ) {
        $mensajeError = $errorNombre
            ?? $errorIdentificador
            ?? 'Tipo de persona inválido.';

        redireccionar(
            'php/modulos/danos/editar.php?id='
            . $idReporte
            . '&tipo=error&mensaje='
            . urlencode($mensajeError)
        );
    }
} else {
    $nombrePersona = null;
    $tipoPersona = null;
    $identificador = null;
}

/* Consulta la evidencia actual para conservarla si no se sube otra. */
$consultaActual = $conexion->prepare("
    SELECT vRutaEvidencia
    FROM tbl_reportes_dano
    WHERE idReporteDano = ?
    LIMIT 1
");
$consultaActual->execute([$idReporte]);
$rutaEvidenciaActual = $consultaActual->fetchColumn();

if ($rutaEvidenciaActual === false) {
    redireccionar(
        'php/modulos/danos/index.php?tipo=error&mensaje=El reporte no existe'
    );
}

try {
    $nuevaEvidencia = guardarImagen(
        $_FILES['evidencia'] ?? [],
        dirname(__DIR__, 3) . '/uploads/danos',
        'uploads/danos'
    );

    $rutaEvidenciaFinal = $nuevaEvidencia ?: $rutaEvidenciaActual;

    $consultaActualizar = $conexion->prepare("
        UPDATE tbl_reportes_dano
        SET
            eOrigenReporte = ?,
            vNombrePersona = ?,
            eTipoPersona = ?,
            vIdentificador = ?,
            vMotivo = ?,
            vDetalle = ?,
            vRutaEvidencia = ?
        WHERE idReporteDano = ?
    ");

    $consultaActualizar->execute([
        $origenReporte,
        $nombrePersona,
        $tipoPersona,
        $identificador ?: null,
        $motivo,
        $detalle !== '' ? $detalle : null,
        $rutaEvidenciaFinal,
        $idReporte
    ]);

    $rutaDetalle = 'php/modulos/danos/detalle.php?id='
        . $idReporte
        . '&mensaje=Reporte actualizado correctamente';

    if ($esPopupFormulario) {
        $rutaDetalle .= '&popup=1';
    }

    redireccionar($rutaDetalle);
} catch (Throwable $excepcion) {
    redireccionar(
        'php/modulos/danos/editar.php?id='
        . $idReporte
        . '&tipo=error&mensaje='
        . urlencode('No fue posible actualizar el reporte.')
    );
}

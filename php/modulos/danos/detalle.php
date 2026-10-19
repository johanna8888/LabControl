<?php
require_once dirname(__DIR__, 2) . '/includes/encabezado.php';

/* Identificador del reporte solicitado. */
$idReporte = obtenerIdGet('id');

if (!$idReporte) {
    exit('El reporte seleccionado no es válido.');
}

/*
 * Consulta toda la información necesaria para mostrar el daño:
 * equipo, persona relacionada, motivo, detalle, estado y evidencia.
 */
$consultaReporte = $conexion->prepare("
    SELECT
        reporte.idReporteDano,
        reporte.idUnidadInventario,
        reporte.eOrigenReporte,
        reporte.vNombrePersona,
        reporte.eTipoPersona,
        reporte.vIdentificador,
        reporte.vMotivo,
        reporte.vDetalle,
        reporte.vRutaEvidencia,
        reporte.eEstadoReporte,
        reporte.dtFechaReporte,
        articulo.vNombre,
        articulo.vMarcaModelo,
        unidad.vNumeroSerie,
        unidad.vNumeroInventario,
        unidad.eDisponibilidad,
        estado.vNombreEstado,
        ubicacion.vNombreUbicacion
    FROM tbl_reportes_dano reporte
    INNER JOIN tbl_unidades_inventario unidad
        ON unidad.idUnidadInventario = reporte.idUnidadInventario
    INNER JOIN tbl_articulos articulo
        ON articulo.idArticulo = unidad.idArticulo
    LEFT JOIN tbl_estados_fisicos estado
        ON estado.idEstadoFisico = unidad.idEstadoFisico
    LEFT JOIN tbl_ubicaciones ubicacion
        ON ubicacion.idUbicacion = unidad.idUbicacion
    WHERE reporte.idReporteDano = ?
    LIMIT 1
");

$consultaReporte->execute([$idReporte]);
$reporte = $consultaReporte->fetch();

if (!$reporte) {
    exit('El reporte solicitado no existe.');
}

/* Valores amigables cuando el daño no fue causado por una persona. */
$nombrePersona = $reporte['eOrigenReporte'] === 'OTRA_CAUSA'
    ? 'Nadie'
    : ($reporte['vNombrePersona'] ?: 'Nadie');

$tipoPersona = $reporte['eOrigenReporte'] === 'OTRA_CAUSA'
    ? 'Ninguna'
    : ($reporte['eTipoPersona'] ?: 'Ninguna');

$identificadorPersona = $reporte['eOrigenReporte'] === 'OTRA_CAUSA'
    ? 'No aplica'
    : ($reporte['vIdentificador'] ?: 'No registrado');


$estadosFisicos = $conexion->query("
    SELECT idEstadoFisico, vNombreEstado, bPermitePrestamo
    FROM tbl_estados_fisicos
    WHERE UPPER(TRIM(vNombreEstado)) IN ('BUENO','DAÑADO','FUERA DE SERVICIO')
    ORDER BY FIELD(UPPER(TRIM(vNombreEstado)), 'BUENO','DAÑADO','FUERA DE SERVICIO')
")->fetchAll();

/* URL de edición conservando modo popup si aplica. */
$urlEditar = 'editar.php?id=' . (int)$reporte['idReporteDano'] . ($esModoPopup ? '&popup=1' : '');
?>

<section class="hero">
    <div>
        <p class="hero-etiqueta">Detalle del reporte</p>
        <h1><?= escaparTexto($reporte['vNombre']) ?></h1>
        <p>Información completa del daño registrado para esta unidad del inventario.</p>
    </div>
</section>

<section class="seccion">
    <div class="reporte-detalle-grid">
        <div class="reporte-detalle-card">
            <strong>Equipo</strong>
            <?= escaparTexto($reporte['vNombre']) ?>
        </div>

        <div class="reporte-detalle-card">
            <strong>Marca / Modelo</strong>
            <?= escaparTexto($reporte['vMarcaModelo'] ?: '—') ?>
        </div>

        <div class="reporte-detalle-card">
            <strong>No. serie</strong>
            <?= escaparTexto($reporte['vNumeroSerie'] ?: '—') ?>
        </div>

        <div class="reporte-detalle-card">
            <strong>No. inventario</strong>
            <?= escaparTexto($reporte['vNumeroInventario'] ?: '—') ?>
        </div>

        <div class="reporte-detalle-card">
            <strong>Estado físico</strong>
            <?= escaparTexto($reporte['vNombreEstado'] ?: '—') ?>
        </div>

        <div class="reporte-detalle-card">
            <strong>Disponibilidad</strong>
            <span class="etiqueta <?= $reporte['eDisponibilidad'] === 'DISPONIBLE' ? 'etiqueta-verde' : 'etiqueta-amarilla' ?>">
                <?= escaparTexto($reporte['eDisponibilidad']) ?>
            </span>
        </div>

        <div class="reporte-detalle-card">
            <strong>Ubicación</strong>
            <?= escaparTexto($reporte['vNombreUbicacion'] ?: '—') ?>
        </div>

        <div class="reporte-detalle-card">
            <strong>Persona</strong>
            <?= escaparTexto($nombrePersona) ?>
        </div>

        <div class="reporte-detalle-card">
            <strong>Tipo de persona</strong>
            <?= escaparTexto($tipoPersona) ?>
        </div>

        <div class="reporte-detalle-card">
            <strong>Matrícula / No. empleado</strong>
            <?= escaparTexto($identificadorPersona) ?>
        </div>

        <div class="reporte-detalle-card">
            <strong>Origen</strong>
            <?= escaparTexto(
                $reporte['eOrigenReporte'] === 'OTRA_CAUSA'
                    ? 'Otra causa'
                    : 'Relacionado con una persona'
            ) ?>
        </div>

        <div class="reporte-detalle-card">
            <strong>Fecha del reporte</strong>
            <?= escaparTexto($reporte['dtFechaReporte']) ?>
        </div>

        <div class="reporte-detalle-card reporte-detalle-amplio">
            <strong>Motivo</strong>
            <?= escaparTexto($reporte['vMotivo']) ?>
        </div>

        <div class="reporte-detalle-card reporte-detalle-amplio">
            <strong>Descripción / detalle</strong>
            <?= escaparTexto($reporte['vDetalle'] ?: 'Sin descripción adicional') ?>
        </div>
    </div>

    <?php if (!empty($reporte['vRutaEvidencia'])): ?>
        <div class="reporte-evidencia">
            <h3>Evidencia del daño</h3>
            <img
                src="<?= escaparTexto(construirUrl($reporte['vRutaEvidencia'])) ?>"
                alt="Evidencia del daño registrado"
            >
        </div>
    <?php endif; ?>


    <div class="gestor-estado-equipo">
        <div>
            <h3>Actualizar estado del equipo</h3>
            <p>
                Usa <strong>BUENO</strong> cuando el equipo ya funcione correctamente,
                <strong>DAÑADO</strong> si continúa con la falla o
                <strong>FUERA DE SERVICIO</strong> cuando ya no tenga reparación.
                El estado interno del reporte se administra automáticamente.
            </p>
        </div>

        <form action="actualizar_estado_equipo.php" method="post" class="formulario-estado-equipo">
            <input type="hidden" name="idReporte" value="<?= (int)$reporte['idReporteDano'] ?>">
            <input type="hidden" name="idUnidad" value="<?= (int)$reporte['idUnidadInventario'] ?>">
            <?php if ($esModoPopup): ?>
                <input type="hidden" name="popup" value="1">
            <?php endif; ?>

            <div class="campo">
                <label for="estadoFisicoEquipo">Estado físico actual</label>
                <select id="estadoFisicoEquipo" name="idEstadoFisico" required>
                    <?php foreach ($estadosFisicos as $estadoFisico): ?>
                        <option
                            value="<?= (int)$estadoFisico['idEstadoFisico'] ?>"
                            <?= $reporte['vNombreEstado'] === $estadoFisico['vNombreEstado'] ? 'selected' : '' ?>
                        >
                            <?= escaparTexto($estadoFisico['vNombreEstado']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <button type="submit" class="boton">Actualizar estado</button>
        </form>
    </div>

    <div class="acciones-reporte">
        <a class="boton" href="<?= escaparTexto($urlEditar) ?>">
            Editar reporte
        </a>
    </div>
</section>

<?php require_once dirname(__DIR__, 2) . '/includes/pie.php'; ?>

<?php
require_once dirname(__DIR__, 2) . '/includes/encabezado.php';

/* Identificador del reporte que se desea editar. */
$idReporte = obtenerIdGet('id');

if (!$idReporte) {
    exit('El reporte seleccionado no es válido.');
}

/* Consulta la información actual del reporte. */
$consultaReporte = $conexion->prepare("
    SELECT
        reporte.*,
        articulo.vNombre,
        unidad.vNumeroInventario
    FROM tbl_reportes_dano reporte
    INNER JOIN tbl_unidades_inventario unidad
        ON unidad.idUnidadInventario = reporte.idUnidadInventario
    INNER JOIN tbl_articulos articulo
        ON articulo.idArticulo = unidad.idArticulo
    WHERE reporte.idReporteDano = ?
    LIMIT 1
");

$consultaReporte->execute([$idReporte]);
$reporte = $consultaReporte->fetch();

if (!$reporte) {
    exit('El reporte solicitado no existe.');
}
?>

<section class="hero">
    <div>
        <p class="hero-etiqueta">Editar reporte</p>
        <h1><?= escaparTexto($reporte['vNombre']) ?></h1>
        <p>
            Actualiza la información del daño sin perder la relación con el equipo.
        </p>
    </div>
</section>

<section class="seccion">
    <form
        class="formulario"
        action="guardar_edicion.php"
        method="post"
        enctype="multipart/form-data"
    >
        <?php if ($esModoPopup): ?>
        <input type="hidden" name="popup" value="1">
        <?php endif; ?>

        <input
            type="hidden"
            name="idReporte"
            value="<?= (int)$reporte['idReporteDano'] ?>"
        >

        <div class="formulario-grid">
            <div class="campo">
                <label>Equipo</label>
                <input
                    type="text"
                    value="<?= escaparTexto(
                        $reporte['vNombre']
                        . ' - '
                        . ($reporte['vNumeroInventario'] ?: 'sin número de inventario')
                    ) ?>"
                    disabled
                >
            </div>

            <div class="campo">
                <label>Origen del daño</label>
                <select name="origenReporte" id="origenReporte" required>
                    <option
                        value="PERSONA"
                        <?= $reporte['eOrigenReporte'] === 'PERSONA' ? 'selected' : '' ?>
                    >
                        Relacionado con una persona
                    </option>

                    <option
                        value="OTRA_CAUSA"
                        <?= $reporte['eOrigenReporte'] === 'OTRA_CAUSA' ? 'selected' : '' ?>
                    >
                        Otra causa
                    </option>
                </select>
            </div>

            <div class="campo campo-persona">
                <label>Nombre de la persona</label>
                <input
                    type="text"
                    name="nombrePersona"
                    id="nombrePersona"
                    maxlength="150"
                    value="<?= escaparTexto($reporte['vNombrePersona'] ?? '') ?>"
                >
            </div>

            <div class="campo campo-persona">
                <label>Tipo de persona</label>
                <select name="tipoPersona" id="tipoPersona">
                    <option
                        value="ESTUDIANTE"
                        <?= $reporte['eTipoPersona'] === 'ESTUDIANTE' ? 'selected' : '' ?>
                    >
                        Estudiante
                    </option>
                    <option
                        value="DOCENTE"
                        <?= $reporte['eTipoPersona'] === 'DOCENTE' ? 'selected' : '' ?>
                    >
                        Docente
                    </option>
                    <option
                        value="OTRO"
                        <?= $reporte['eTipoPersona'] === 'OTRO' ? 'selected' : '' ?>
                    >
                        Otro
                    </option>
                </select>
            </div>

            <div class="campo campo-persona">
                <label>Matrícula / No. empleado</label>
                <input
                    type="text"
                    name="identificador"
                    id="identificadorDano"
                    inputmode="numeric"
                    pattern="[0-9]{1,8}"
                    maxlength="8"
                    value="<?= escaparTexto($reporte['vIdentificador'] ?? '') ?>"
                >
            </div>

            <div class="campo">
                <label>Estado del reporte</label>
                <select name="estadoReporte" required>
                    <option
                        value="ABIERTO"
                        <?= $reporte['eEstadoReporte'] === 'ABIERTO' ? 'selected' : '' ?>
                    >
                        Abierto
                    </option>
                    <option
                        value="CERRADO"
                        <?= $reporte['eEstadoReporte'] === 'CERRADO' ? 'selected' : '' ?>
                    >
                        Cerrado
                    </option>
                </select>
            </div>

            <div class="campo campo-completo">
                <label>Motivo</label>
                <input
                    type="text"
                    name="motivo"
                    required
                    minlength="3"
                    maxlength="255"
                    value="<?= escaparTexto($reporte['vMotivo']) ?>"
                >
            </div>

            <div class="campo campo-completo">
                <label>Descripción / detalle</label>
                <textarea
                    name="detalle"
                    maxlength="2000"
                ><?= escaparTexto($reporte['vDetalle'] ?? '') ?></textarea>
            </div>

            <div class="campo campo-completo">
                <label>Cambiar evidencia (opcional)</label>
                <input
                    type="file"
                    name="evidencia"
                    accept=".jpg,.jpeg,.png,.webp"
                >
            </div>
        </div>

        <div class="acciones-reporte">
            <button class="boton" type="submit">
                Guardar cambios
            </button>

            
        </div>
    </form>
</section>

<?php require_once dirname(__DIR__, 2) . '/includes/pie.php'; ?>

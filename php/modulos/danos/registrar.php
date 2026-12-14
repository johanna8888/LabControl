<?php
require_once dirname(__DIR__, 2) . '/includes/encabezado.php';

$consultaEquipos = $conexion->query("
    SELECT unidad.idUnidadInventario, articulo.idArticulo, articulo.eTipoInventario, unidad.vNumeroResguardo,
           EXISTS(SELECT 1 FROM tbl_componentes_unidad c WHERE c.idUnidadPadre=unidad.idUnidadInventario) AS esKit,
           articulo.vNombre, articulo.vMarcaModelo, unidad.vNumeroInventario, unidad.vNumeroSerie
    FROM tbl_unidades_inventario unidad
    INNER JOIN tbl_articulos articulo ON articulo.idArticulo=unidad.idArticulo
    WHERE unidad.bActivo=1 AND articulo.bActivo=1
      AND NOT EXISTS (
          SELECT 1
          FROM tbl_reportes_dano reporteAbierto
          WHERE reporteAbierto.idUnidadInventario = unidad.idUnidadInventario
            AND reporteAbierto.eEstadoReporte = 'ABIERTO'
      )
    ORDER BY articulo.vNombre, unidad.idUnidadInventario
");
$equipos = [];
foreach ($consultaEquipos->fetchAll() as $u) {
    $identificadores = array_filter(array_map('trim', [(string)$u['vNumeroInventario'], (string)$u['vNumeroSerie'], (string)$u['vNumeroResguardo']]), fn($v) => $v !== '');
    $agrupable = $u['eTipoInventario'] === 'CONTABLE';
    $clave = $agrupable ? 'a'.$u['idArticulo'] : 'u'.$u['idUnidadInventario'];
    if (!isset($equipos[$clave])) {
        $nombre = $u['vNombre'] . ($u['vMarcaModelo'] ? ' — '.$u['vMarcaModelo'] : '');
        if ($agrupable && trim((string)$u['vNumeroSerie']) !== '') $nombre .= ' — Serie: '.$u['vNumeroSerie'];
        if (!$agrupable) $nombre .= ' — '.($identificadores ? implode(' / ', $identificadores) : 'Unidad #'.$u['idUnidadInventario']);
        $equipos[$clave] = ['nombre'=>$nombre, 'ids'=>[], 'agrupable'=>$agrupable];
    }
    $equipos[$clave]['ids'][] = (int)$u['idUnidadInventario'];
}
?>

<nav class="submenu-modulo" aria-label="Opciones de daños">
    <a href="<?= escaparTexto(construirUrl('php/modulos/danos/index.php')) ?>">Daños registrados</a>
    <a class="activo" href="<?= escaparTexto(construirUrl('php/modulos/danos/registrar.php')) ?>">Registrar daño</a>
    <a href="<?= escaparTexto(construirUrl('php/modulos/danos/historial.php')) ?>">Historial de reportes</a>
    <a href="<?= escaparTexto(construirUrl('php/modulos/danos/fuera_servicio.php')) ?>">Fuera de servicio</a>
</nav>


<section class="hero">
    <div>
        <p class="hero-etiqueta">Daños</p>
        <h1>Registrar daño</h1>
        <p>Indica quién tenía el equipo, el tipo de persona, el motivo, detalles y evidencia fotográfica.</p>
    </div>
</section>

<section class="seccion">
<form class="formulario" action="guardar.php" method="post" enctype="multipart/form-data" data-avisar-cambios>
<div class="formulario-grid">
    <div class="campo campo-completo">
            <label for="entradaBusquedaEquipo">Equipos afectados</label>
            <div class="buscador-select buscador-multiple" data-buscador-prestamo-cantidad data-modo-selector="danos">
                <div class="prestamo-busqueda">
                <input id="entradaBusquedaEquipo" type="search" class="entrada-busqueda-equipo" placeholder="Busca artículos para reportar..." autocomplete="off">
                <div class="lista-resultados-equipo" hidden>
                    <?php foreach ($equipos as $clave => $equipo): ?>
                        <button type="button" class="opcion-equipo" data-id="<?= escaparTexto($clave) ?>" data-unidades="<?= escaparTexto(json_encode($equipo['ids'])) ?>" data-nombre="<?= escaparTexto($equipo['nombre']) ?>" data-grupo="<?= $equipo['agrupable'] ? '1' : '0' ?>">
                            <span><?= escaparTexto($equipo['nombre']) ?></span>
                            <span class="prestamo-disponibilidad"><?= count($equipo['ids']) ?> <?= count($equipo['ids']) === 1 ? 'para reportar' : 'para reportar' ?></span>
                        </button>
                    <?php endforeach; ?>
                </div>
                </div>
                <div class="equipos-seleccionados" hidden>
                    <div class="prestamo-cantidad-cabecera"><span>Artículo</span><span>Cantidad</span><span>Sin reporte abierto</span><span></span></div>
                    <div class="prestamo-filas"></div>
                    <div class="prestamo-resumen"><span>Total a reportar</span><strong data-total-prestamo aria-live="polite">0 unidades</strong></div>
                </div>
            </div>
            <small>Selecciona la cantidad afectada. Se incluyen unidades prestadas y otras unidades activas sin reporte de daño abierto.</small>
    </div>
    <div class="campo">
        <label>Origen del daño</label>
        <select name="origenReporte" id="origenReporte" required>
            <option value="PERSONA">Daño relacionado con una persona</option>
            <option value="OTRA_CAUSA">Otra causa</option>
        </select>
    </div>

    <div class="campo campo-persona">
        <label>Nombre de la persona</label>
        <input type="text" name="nombrePersona" id="nombrePersona" maxlength="150">
    </div>

    <div class="campo campo-persona">
        <label>Tipo de persona</label>
        <select name="tipoPersona" id="tipoPersona">
            <option value="ESTUDIANTE">Estudiante</option>
            <option value="DOCENTE">Docente</option>
            <option value="OTRO">Otro</option>
        </select>
    </div>

    <div class="campo campo-persona">
        <label>Matrícula / No. de control</label>
        <input
            type="text"
            name="identificador"
            id="identificadorDano"
            inputmode="numeric"
            pattern="[0-9]{1,8}"
            maxlength="8"
        >
    </div>

    <div class="campo campo-completo"><label>Motivo / causa</label><input type="text" name="motivo" required minlength="3" maxlength="255"></div>
    <div class="campo campo-completo"><label>Detalles</label><textarea name="detalle" maxlength="2000"></textarea></div>
    <div class="campo campo-completo"><label>Evidencia</label><input type="file" name="evidencia" accept=".jpg,.jpeg,.png,.webp"></div>
</div>
<button class="boton" type="submit">Registrar daño</button>
</form>
</section>

<script src="<?= escaparTexto(urlRecurso('js/prestamo-cantidad.js')) ?>" defer></script>
<?php require_once dirname(__DIR__, 2) . '/includes/pie.php'; ?>

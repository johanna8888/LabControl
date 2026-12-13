<?php
require_once dirname(__DIR__, 2) . '/includes/encabezado.php';

$equipos = $conexion->query("
    SELECT unidad.idUnidadInventario, articulo.vNombre, articulo.vMarcaModelo, unidad.vNumeroInventario, unidad.vNumeroSerie
    FROM tbl_unidades_inventario unidad
    INNER JOIN tbl_articulos articulo ON articulo.idArticulo=unidad.idArticulo
    WHERE unidad.bActivo=1
      AND NOT EXISTS (
          SELECT 1
          FROM tbl_reportes_dano reporteAbierto
          WHERE reporteAbierto.idUnidadInventario = unidad.idUnidadInventario
            AND reporteAbierto.eEstadoReporte = 'ABIERTO'
      )
    ORDER BY articulo.vNombre
")->fetchAll();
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
        <label>Equipos afectados</label>
        <div class="buscador-select buscador-multiple" data-buscador-equipo-multiple>
            <input type="search" class="entrada-busqueda-equipo" placeholder="Busca y selecciona uno o varios equipos..." autocomplete="off">
            <div class="equipos-seleccionados"></div>
            <div class="lista-resultados-equipo">
                <?php foreach ($equipos as $equipo): ?>
                    <button type="button" class="opcion-equipo" data-id="<?= (int)$equipo['idUnidadInventario'] ?>"
                        data-texto="<?= escaparTexto(strtolower(($equipo['vNombre']??'').' '.($equipo['vMarcaModelo']??'').' '.($equipo['vNumeroInventario']??'').' '.($equipo['vNumeroSerie']??''))) ?>">
                        <?= escaparTexto(($equipo['vNombre']??'Equipo').' - '.($equipo['vNumeroInventario'] ?: ($equipo['vNumeroSerie'] ?: 'Sin identificador'))) ?>
                    </button>
                <?php endforeach; ?>
            </div>
        </div>
        <small>Puedes registrar el mismo incidente para varias unidades.</small>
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

<?php require_once dirname(__DIR__, 2) . '/includes/pie.php'; ?>

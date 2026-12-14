<?php
require_once dirname(__DIR__, 2) . '/includes/encabezado.php';

/*
 * Consulta únicamente equipos activos, disponibles, autorizados para préstamo
 * y cuyo estado físico permita préstamo.
 */
$consultaEquipos = $conexion->query("
    SELECT
        unidad.idUnidadInventario,
        articulo.idArticulo, articulo.eTipoInventario, unidad.vNumeroResguardo,
        EXISTS(SELECT 1 FROM tbl_componentes_unidad c WHERE c.idUnidadPadre=unidad.idUnidadInventario) AS esKit,
        articulo.vNombre,
        articulo.vMarcaModelo,
        unidad.vNumeroInventario,
        unidad.vNumeroSerie
    FROM tbl_unidades_inventario unidad
    INNER JOIN tbl_articulos articulo ON articulo.idArticulo = unidad.idArticulo
    INNER JOIN tbl_estados_fisicos estado ON estado.idEstadoFisico = unidad.idEstadoFisico
    WHERE unidad.bActivo = 1
      AND articulo.bActivo = 1
      AND unidad.eDisponibilidad = 'DISPONIBLE'
      AND estado.bPermitePrestamo = 1
      AND unidad.bPermitePrestamo = 1
      AND NOT EXISTS (
          SELECT 1
          FROM tbl_reportes_dano reporte
          WHERE reporte.idUnidadInventario = unidad.idUnidadInventario
            AND reporte.eEstadoReporte = 'ABIERTO'
      )
    ORDER BY articulo.vNombre ASC, unidad.idUnidadInventario ASC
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

<?php if (!$esModoPopup): ?>
<nav class="submenu-modulo" aria-label="Opciones de préstamos">
    <a href="<?= escaparTexto(construirUrl('php/modulos/prestamos/index.php')) ?>">Préstamos activos</a>
    <a class="activo" href="<?= escaparTexto(construirUrl('php/modulos/prestamos/registrar.php')) ?>">Registrar préstamo</a>
    <a href="<?= escaparTexto(construirUrl('php/modulos/prestamos/historial.php')) ?>">Historial</a>
</nav>
<?php endif; ?>

<section class="hero">
    <div>
        <p class="hero-etiqueta">Préstamos</p>
        <h1>Registrar préstamo</h1>
        <p>Indica quién se lleva el equipo. La fecha y hora del préstamo se generan automáticamente al guardar.</p>
    </div>
</section>

<section class="seccion">
<form class="formulario" action="guardar.php" method="post" data-avisar-cambios>
    <div class="formulario-grid">
        <div class="campo">
            <label for="nombrePersona">Nombre</label>
            <input
                id="nombrePersona"
                type="text"
                name="nombrePersona"
                required
                minlength="2"
                maxlength="150"
                pattern="[A-Za-zÁÉÍÓÚáéíóúÑñ .'-]+"
                placeholder="Nombre completo"
            >
        </div>

        <div class="campo">
            <label for="tipoPersona">Tipo de persona</label>
            <select id="tipoPersona" name="tipoPersona" required>
                <option value="ESTUDIANTE">Estudiante</option>
                <option value="DOCENTE">Docente</option>
            </select>
        </div>

        <div class="campo">
            <label for="identificador">Matrícula / No. empleado</label>
            <input
                id="identificador"
                type="text"
                name="identificador"
                required
                inputmode="numeric"
                pattern="[0-9]{1,8}"
                maxlength="8"
                placeholder="Solo números, máx 8 dígitos"
            >
        </div>

        <div class="campo campo-completo">
            <label for="entradaBusquedaEquipo">Equipos del préstamo</label>
            <div class="buscador-select buscador-multiple" data-buscador-prestamo-cantidad>
                <div class="prestamo-busqueda">
                <input id="entradaBusquedaEquipo" type="search" class="entrada-busqueda-equipo" placeholder="Escribe para buscar equipos disponibles..." autocomplete="off">
                <div class="lista-resultados-equipo" hidden>
                    <?php foreach ($equipos as $clave => $equipo): ?>
                        <button type="button" class="opcion-equipo" data-id="<?= escaparTexto($clave) ?>" data-unidades="<?= escaparTexto(json_encode($equipo['ids'])) ?>" data-nombre="<?= escaparTexto($equipo['nombre']) ?>" data-grupo="<?= $equipo['agrupable'] ? '1' : '0' ?>">
                            <span><?= escaparTexto($equipo['nombre']) ?></span>
                            <span class="prestamo-disponibilidad"><?= count($equipo['ids']) ?> <?= count($equipo['ids']) === 1 ? 'disponible' : 'disponibles' ?></span>
                        </button>
                    <?php endforeach; ?>
                </div>
                </div>
                <div class="equipos-seleccionados" hidden>
                    <div class="prestamo-cantidad-cabecera"><span>Artículo</span><span>Cantidad</span><span>Disponibilidad</span><span></span></div>
                    <div class="prestamo-filas"></div>
                    <div class="prestamo-resumen"><span>Total a prestar</span><strong data-total-prestamo aria-live="polite">0 unidades</strong></div>
                </div>
            </div>
            <small>Busca un artículo y selecciona la cantidad a prestar. Solo aparecen unidades disponibles y autorizadas.</small>
        </div>

        <div class="campo campo-completo">
            <label for="observaciones">Observaciones</label>
            <textarea id="observaciones" name="observaciones" maxlength="1500" placeholder="Observaciones opcionales"></textarea>
        </div>
    </div>

    <div>
        <button class="boton" type="submit">Registrar préstamo</button>
    </div>
</form>
</section>

<script src="<?= escaparTexto(urlRecurso('js/prestamo-cantidad.js')) ?>" defer></script>
<?php require_once dirname(__DIR__, 2) . '/includes/pie.php'; ?>

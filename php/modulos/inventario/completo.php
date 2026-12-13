<?php
require_once dirname(__DIR__, 2) . '/includes/encabezado.php';

/* Filtros recibidos por GET (se validan en leerFiltrosInventario) */
$filtros = leerFiltrosInventario();
$busqueda = $filtros['buscar'];
$disponibilidad = $filtros['disponibilidad'];
$permitePrestamo = $filtros['prestamo'];
$tipoInventario = $filtros['tipoInventario'];
$paginaActual = obtenerPaginaActual();

/* Consulta general mediante función reutilizable */
$resultado = consultarInventarioCompleto($conexion, $filtros, $paginaActual, 15);

$inventario = $resultado['registros'];
$paginacion = $resultado['paginacion'];
?>

<?php if (!$esModoPopup): ?>
<nav class="submenu-modulo" aria-label="Opciones de inventario">
    <a class="activo" href="<?= escaparTexto(construirUrl('php/modulos/inventario/completo.php')) ?>">Inventario completo</a>
    <a href="<?= escaparTexto(construirUrl('php/modulos/inventario/contable.php')) ?>">Inventario contable</a>
    <a href="<?= escaparTexto(construirUrl('php/modulos/inventario/no_contable.php')) ?>">Inventario no contable</a>
    <a href="<?= escaparTexto(construirUrl('php/modulos/inventario/ubicaciones.php')) ?>">Ubicaciones</a>
    <a href="<?= escaparTexto(construirUrl('php/modulos/inventario/historial_movimientos.php')) ?>">Historial de movimientos</a>
</nav>
<?php endif; ?>

<section class="hero">
    <div>
        <p class="hero-etiqueta">Inventario</p>
        <h1>Inventario completo</h1>
        <p>
            Consulta en una sola lista unidades disponibles, prestadas y no disponibles,
            y combina los filtros para encontrar rápidamente un equipo.
        </p>
    </div>
</section>

<section class="seccion">
    <form class="filtros-inventario-avanzados filtros-amplios" method="get" data-tipo-inventario="completo">
        <div class="campo">
            <label for="campoBuscarCompleto">Buscar</label>
            <input
                id="campoBuscarCompleto"
                type="search"
                name="buscar"
                class="entrada-busqueda-inventario"
                maxlength="150"
                autocomplete="off"
                value="<?= escaparTexto($busqueda) ?>"
                placeholder="Nombre, serie, inventario, ubicación o código UBI-..."
            >
        </div>

        <div class="campo">
            <label for="selectDisponibilidad">Disponibilidad</label>
            <select id="selectDisponibilidad" name="disponibilidad">
                <option value="">Todas</option>
                <option value="DISPONIBLE" <?= $disponibilidad === 'DISPONIBLE' ? 'selected' : '' ?>>Disponible</option>
                <option value="PRESTADO" <?= $disponibilidad === 'PRESTADO' ? 'selected' : '' ?>>Prestado</option>
                <option value="NO_DISPONIBLE" <?= $disponibilidad === 'NO_DISPONIBLE' ? 'selected' : '' ?>>No disponible</option>
            </select>
        </div>

        <?= renderizarFiltrosUbicacionInventario($conexion, $filtros, 'filtroCompleto') ?>

        <div class="campo">
            <label for="selectTipoInventario">Inventario</label>
            <select id="selectTipoInventario" name="tipoInventario">
                <option value="">Todos</option>
                <option value="CONTABLE" <?= $tipoInventario === 'CONTABLE' ? 'selected' : '' ?>>Contable</option>
                <option value="NO_CONTABLE" <?= $tipoInventario === 'NO_CONTABLE' ? 'selected' : '' ?>>No contable</option>
            </select>
        </div>

        <div class="campo">
            <label for="selectPrestamo">Se puede prestar</label>
            <select id="selectPrestamo" name="prestamo">
                <option value="">Todos</option>
                <option value="SI" <?= $permitePrestamo === 'SI' ? 'selected' : '' ?>>Sí</option>
                <option value="NO" <?= $permitePrestamo === 'NO' ? 'selected' : '' ?>>No</option>
            </select>
        </div>

        <button class="boton" type="submit">Filtrar</button>
    </form>

    

    <div id="foco-inventario" tabindex="-1"></div>

    <div class="tabla-responsive inventario-completo-simple">
        <table id="tablaInventario">
            <thead>
                <tr>
                    <th>Nombre</th>
                    <th>Ubicación</th>
                    <th>Disponibilidad</th>
                    <th>Detalles</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($inventario)): ?>
                <tr>
                    <td colspan="4" style="text-align: center; padding: 24px; color: var(--texto-suave);">
                        No se encontraron artículos con los criterios seleccionados.
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($inventario as $unidad): ?>
                    <tr>
                        <td><?= escaparTexto($unidad['vNombre']) ?></td>
                        <td><?= escaparTexto(textoUbicacionListado($unidad)) ?></td>
                        <td>
                            <span class="etiqueta <?= $unidad['eDisponibilidad'] === 'DISPONIBLE' ? 'etiqueta-verde' : 'etiqueta-amarilla' ?>">
                                <?= escaparTexto($unidad['eDisponibilidad']) ?>
                            </span>
                        </td>
                        <td>
                            <a
                                class="boton boton-secundario"
                                href="detalle.php?idUnidad=<?= (int)$unidad['idUnidadInventario'] ?>"
                                data-popup-url="detalle.php?idUnidad=<?= (int)$unidad['idUnidadInventario'] ?>"
                            >
                                Ver detalles
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="contenedor-paginacion">
        <?= renderizarPaginacion($paginacion['paginaActual'], $paginacion['totalPaginas']) ?>
    </div>
</section>

<?php require_once dirname(__DIR__, 2) . '/includes/pie.php'; ?>

<?php
require_once dirname(__DIR__, 2) . '/includes/encabezado.php';

$filtros = leerFiltrosInventario();
$textoBusqueda = $filtros['buscar'];
$paginaActual = obtenerPaginaActual();

$resultado = consultarInventarioNoContable($conexion, $filtros, $paginaActual, 12);

$unidades = $resultado['registros'];
$paginacion = $resultado['paginacion'];
?>

<?php if (!$esModoPopup): ?>
<nav class="submenu-modulo" aria-label="Opciones de inventario">
    <a href="<?= escaparTexto(construirUrl('php/modulos/inventario/completo.php')) ?>">Inventario completo</a>
    <a href="<?= escaparTexto(construirUrl('php/modulos/inventario/contable.php')) ?>">Inventario contable</a>
    <a class="activo" href="<?= escaparTexto(construirUrl('php/modulos/inventario/no_contable.php')) ?>">Inventario no contable</a>
    <a href="<?= escaparTexto(construirUrl('php/modulos/inventario/ubicaciones.php')) ?>">Ubicaciones</a>
    <a href="<?= escaparTexto(construirUrl('php/modulos/inventario/historial_movimientos.php')) ?>">Historial de movimientos</a>
</nav>
<?php endif; ?>

<section class="hero">
    <div>
        <p class="hero-etiqueta">Inventario</p>
        <h1>Inventario no contable</h1>
        <p>Vista simplificada con nombre, ubicación, disponibilidad y acceso al detalle completo.</p>
    </div>
</section>

<section class="seccion">
    <form class="filtros-inventario-avanzados" method="get" data-tipo-inventario="no_contable">
        <div class="campo">
            <label for="campoBuscarNoContable">Buscar</label>
            <input
                id="campoBuscarNoContable"
                type="search"
                name="buscar"
                class="entrada-busqueda-inventario"
                maxlength="150"
                autocomplete="off"
                value="<?= escaparTexto($textoBusqueda) ?>"
                placeholder="Nombre, serie, inventario, ubicación o código UBI-..."
            >
        </div>
        <?= renderizarFiltrosUbicacionInventario($conexion, $filtros, 'filtroNoContable') ?>

        <div class="campo">
            <label for="filtroNoContableDisponibilidad">Disponibilidad</label>
            <select id="filtroNoContableDisponibilidad" name="disponibilidad">
                <option value="">Todas</option>
                <option value="DISPONIBLE" <?= $filtros['disponibilidad'] === 'DISPONIBLE' ? 'selected' : '' ?>>Disponible</option>
                <option value="PRESTADO" <?= $filtros['disponibilidad'] === 'PRESTADO' ? 'selected' : '' ?>>Prestado</option>
                <option value="NO_DISPONIBLE" <?= $filtros['disponibilidad'] === 'NO_DISPONIBLE' ? 'selected' : '' ?>>No disponible</option>
            </select>
        </div>

        <button class="boton" type="submit">Buscar</button>
    </form>

    

    <div id="foco-inventario" tabindex="-1"></div>

    <div class="tabla-responsive">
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
            <?php if (empty($unidades)): ?>
                <tr>
                    <td colspan="4" style="text-align: center; padding: 24px; color: var(--texto-suave);">
                        No se encontraron artículos.
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($unidades as $unidad): ?>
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

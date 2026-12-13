<?php
require_once dirname(__DIR__, 2) . '/includes/encabezado.php';

$filtros = leerFiltrosInventario();
$textoBusqueda = $filtros['buscar'];
$paginaActual = obtenerPaginaActual();

$resultado = consultarInventarioContable($conexion, $filtros, $paginaActual, 10);

$articulos = $resultado['registros'];
$paginacion = $resultado['paginacion'];
?>

<?php if (!$esModoPopup): ?>
<nav class="submenu-modulo" aria-label="Opciones de inventario">
    <a href="<?= escaparTexto(construirUrl('php/modulos/inventario/completo.php')) ?>">Inventario completo</a>
    <a class="activo" href="<?= escaparTexto(construirUrl('php/modulos/inventario/contable.php')) ?>">Inventario contable</a>
    <a href="<?= escaparTexto(construirUrl('php/modulos/inventario/no_contable.php')) ?>">Inventario no contable</a>
    <a href="<?= escaparTexto(construirUrl('php/modulos/inventario/ubicaciones.php')) ?>">Ubicaciones</a>
    <a href="<?= escaparTexto(construirUrl('php/modulos/inventario/historial_movimientos.php')) ?>">Historial de movimientos</a>
</nav>
<?php endif; ?>

<section class="hero">
    <div>
        <p class="hero-etiqueta">Inventario</p>
        <h1>Inventario contable</h1>
        <p>Se muestran los totales por artículo y cuántas unidades continúan disponibles.</p>
    </div>
</section>

<section class="seccion">
    <form class="filtros-inventario-avanzados" method="get" data-tipo-inventario="contable">
        <div class="campo">
            <label for="campoBuscarContable">Buscar</label>
            <input
                id="campoBuscarContable"
                type="search"
                name="buscar"
                class="entrada-busqueda-inventario"
                maxlength="150"
                autocomplete="off"
                value="<?= escaparTexto($textoBusqueda) ?>"
                placeholder="Nombre, serie, inventario, ubicación o código UBI-..."
            >
        </div>
        <?= renderizarFiltrosUbicacionInventario($conexion, $filtros, 'filtroContable') ?>

        <div class="campo">
            <label for="filtroContableDisponibilidad">Disponibilidad</label>
            <select id="filtroContableDisponibilidad" name="disponibilidad">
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
                    <th>Marca / Modelo</th>
                    <th>Ubicación</th>
                    <th>Total</th>
                    <th>Disponibles</th>
                    <th>Detalles</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($articulos)): ?>
                <tr>
                    <td colspan="6" style="text-align: center; padding: 24px; color: var(--texto-suave);">
                        No se encontraron artículos.
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($articulos as $articulo): ?>
                    <tr>
                        <td><?= escaparTexto($articulo['vNombre']) ?></td>
                        <td><?= escaparTexto($articulo['vMarcaModelo'] ?: '—') ?></td>
                        <td><?= escaparTexto($articulo['ubicaciones'] ?: 'Sin ubicación') ?></td>
                        <td><?= (int)$articulo['totalUnidades'] ?></td>
                        <td><span class="etiqueta etiqueta-verde"><?= (int)$articulo['totalDisponibles'] ?></span></td>
                        <td>
                            <a
                                class="boton boton-secundario"
                                href="detalle.php?idArticulo=<?= (int)$articulo['idArticulo'] ?>"
                                data-popup-url="detalle.php?idArticulo=<?= (int)$articulo['idArticulo'] ?>"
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

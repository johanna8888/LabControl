<?php
require_once dirname(__DIR__, 2) . '/includes/encabezado.php';

/* Filtros recibidos por GET */
$busqueda = trim($_GET['buscar'] ?? '');
$disponibilidad = trim($_GET['disponibilidad'] ?? '');
$idUbicacion = filter_input(INPUT_GET, 'ubicacion', FILTER_VALIDATE_INT) ?: null;
$permitePrestamo = trim($_GET['prestamo'] ?? '');
$paginaActual = obtenerPaginaActual();

/* Consulta general mediante función reutilizable */
$resultado = consultarInventarioCompleto($conexion, [
    'buscar'         => $busqueda,
    'disponibilidad' => $disponibilidad,
    'ubicacion'      => $idUbicacion,
    'prestamo'       => $permitePrestamo
], $paginaActual, 15);

$inventario = $resultado['registros'];
$paginacion = $resultado['paginacion'];

$ubicaciones = $conexion->query("
    SELECT idUbicacion, vNombreUbicacion
    FROM tbl_ubicaciones
    WHERE bActivo = 1
    ORDER BY vNombreUbicacion
")->fetchAll();
?>

<?php if (!$esModoPopup): ?>
<nav class="submenu-modulo" aria-label="Opciones de inventario">
    <a class="activo" href="<?= escaparTexto(construirUrl('php/modulos/inventario/completo.php')) ?>">Inventario completo</a>
    <a href="<?= escaparTexto(construirUrl('php/modulos/inventario/contable.php')) ?>">Inventario contable</a>
    <a href="<?= escaparTexto(construirUrl('php/modulos/inventario/no_contable.php')) ?>">Inventario no contable</a>
    <a href="<?= escaparTexto(construirUrl('php/modulos/inventario/formulario.php')) ?>">Agregar artículo</a>
    <a href="<?= escaparTexto(construirUrl('php/modulos/inventario/ubicaciones.php')) ?>">Ubicaciones</a>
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
    <form class="filtros-inventario-avanzados" method="get" data-tipo-inventario="completo">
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
                placeholder="Nombre, ubicación, marca, serie, responsable..."
            >
        </div>

        <div class="campo">
            <label for="selectDisponibilidad">Disponibilidad</label>
            <select id="selectDisponibilidad" name="disponibilidad">
                <option value="">Todas</option>
                <option value="DISPONIBLE" <?= $disponibilidad === 'DISPONIBLE' ? 'selected' : '' ?>>Disponible</option>
                <option value="PRESTADO" <?= $disponibilidad === 'PRESTADO' ? 'selected' : '' ?>>Prestado</option>
                <option value="NO_DISPONIBLE" <?= $disponibilidad === 'NO_DISPONIBLE' ? 'selected' : '' ?>>No disponible</option>
                <option value="DANADO" <?= $disponibilidad === 'DANADO' ? 'selected' : '' ?>>Dañado</option>
            </select>
        </div>

        <div class="campo">
            <label for="selectUbicacion">Ubicación</label>
            <select id="selectUbicacion" name="ubicacion">
                <option value="">Todas</option>
                <?php foreach ($ubicaciones as $ubicacion): ?>
                    <option
                        value="<?= (int)$ubicacion['idUbicacion'] ?>"
                        <?= (int)$idUbicacion === (int)$ubicacion['idUbicacion'] ? 'selected' : '' ?>
                    >
                        <?= escaparTexto($ubicacion['vNombreUbicacion']) ?>
                    </option>
                <?php endforeach; ?>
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
                        <td><?= escaparTexto($unidad['vNombreUbicacion'] ?: 'Sin ubicación') ?></td>
                        <td>
                            <span class="etiqueta <?= (int)($unidad['tieneDanoAbierto'] ?? 0) === 1 ? 'etiqueta-roja' : ($unidad['eDisponibilidad'] === 'DISPONIBLE' ? 'etiqueta-verde' : 'etiqueta-amarilla') ?>">
                                <?= (int)($unidad['tieneDanoAbierto'] ?? 0) === 1 ? 'DAÑADO' : escaparTexto($unidad['eDisponibilidad']) ?>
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

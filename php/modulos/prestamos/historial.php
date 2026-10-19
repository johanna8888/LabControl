<?php
require_once dirname(__DIR__, 2) . '/includes/encabezado.php';

$nombreFiltro = trim($_GET['nombre'] ?? '');
$tipoFiltro = trim($_GET['tipoPersona'] ?? '');
$estadoFiltro = trim($_GET['estado'] ?? '');
$paginaActual = obtenerPaginaActual();

$condiciones = ['1=1'];
$parametros = [];

if ($nombreFiltro !== '') {
    $condiciones[] = 'prestamo.vNombrePersona LIKE ?';
    $parametros[] = "%{$nombreFiltro}%";
}
if (in_array($tipoFiltro, ['ESTUDIANTE','DOCENTE'], true)) {
    $condiciones[] = 'prestamo.eTipoPersona=?';
    $parametros[] = $tipoFiltro;
}
if (in_array($estadoFiltro, ['ACTIVO','DEVUELTO','ATRASADO','CANCELADO'], true)) {
    $condiciones[] = 'prestamo.eEstadoPrestamo=?';
    $parametros[] = $estadoFiltro;
}

$where = implode(' AND ', $condiciones);

$consultaTotal = $conexion->prepare("SELECT COUNT(*) FROM tbl_prestamos prestamo WHERE {$where}");
$consultaTotal->execute($parametros);
$paginacion = calcularPaginacion((int)$consultaTotal->fetchColumn(), $paginaActual, 12);

$consulta = $conexion->prepare("
    SELECT
        prestamo.*,
        articulo.vNombre
    FROM tbl_prestamos prestamo
    INNER JOIN tbl_unidades_inventario unidad ON unidad.idUnidadInventario=prestamo.idUnidadInventario
    INNER JOIN tbl_articulos articulo ON articulo.idArticulo=unidad.idArticulo
    WHERE {$where}
    ORDER BY prestamo.dtFechaPrestamo DESC
    LIMIT {$paginacion['porPagina']} OFFSET {$paginacion['desplazamiento']}
");
$consulta->execute($parametros);
$historial = $consulta->fetchAll();
?>

<nav class="submenu-modulo" aria-label="Opciones de préstamos">
    <a href="<?= escaparTexto(construirUrl('php/modulos/prestamos/index.php')) ?>">Préstamos activos</a>
    <a href="<?= escaparTexto(construirUrl('php/modulos/prestamos/registrar.php')) ?>">Registrar préstamo</a>
    <a class="activo" href="<?= escaparTexto(construirUrl('php/modulos/prestamos/historial.php')) ?>">Historial</a>
</nav>

<section class="hero">
    <div>
        <p class="hero-etiqueta">Historial</p>
        <h1>Historial de préstamos</h1>
        <p>Filtra por nombre, tipo de persona y estado del préstamo.</p>
    </div>
</section>

<section class="seccion">
    <form class="filtros" method="get">
        <input type="search" name="nombre" value="<?= escaparTexto($nombreFiltro) ?>" placeholder="Nombre">
        <select name="tipoPersona">
            <option value="">Estudiante o docente</option>
            <option value="ESTUDIANTE" <?= $tipoFiltro==='ESTUDIANTE'?'selected':'' ?>>Estudiante</option>
            <option value="DOCENTE" <?= $tipoFiltro==='DOCENTE'?'selected':'' ?>>Docente</option>
        </select>
        <select name="estado">
            <option value="">Todos los estados</option>
            <?php foreach (['ACTIVO','DEVUELTO','ATRASADO','CANCELADO'] as $estado): ?>
                <option value="<?= $estado ?>" <?= $estadoFiltro===$estado?'selected':'' ?>><?= $estado ?></option>
            <?php endforeach; ?>
        </select>
        <button class="boton" type="submit">Filtrar</button>
    </form>

    <div class="tabla-responsive">
        <table>
            <thead><tr><th>Folio</th><th>Persona</th><th>Tipo</th><th>Equipo</th><th>Salida</th><th>Regreso</th><th>Estado</th></tr></thead>
            <tbody>
            <?php foreach ($historial as $registro): ?>
                <tr>
                    <td><?= escaparTexto($registro['vFolioPrestamo'] ?: ('P-'.(int)$registro['idPrestamo'])) ?></td><td><?= escaparTexto($registro['vNombrePersona']) ?></td>
                    <td><?= escaparTexto($registro['eTipoPersona']) ?></td>
                    <td><?= escaparTexto($registro['vNombre']) ?></td>
                    <td><?= escaparTexto($registro['dtFechaPrestamo']) ?></td>
                    <td><?= escaparTexto($registro['dtFechaDevolucionReal'] ?: 'Pendiente') ?></td>
                    <td><?= escaparTexto($registro['eEstadoPrestamo']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?= renderizarPaginacion($paginacion['paginaActual'], $paginacion['totalPaginas']) ?>
</section>

<?php require_once dirname(__DIR__, 2) . '/includes/pie.php'; ?>

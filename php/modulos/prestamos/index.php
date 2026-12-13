<?php
require_once dirname(__DIR__, 2) . '/includes/encabezado.php';

$prestamos = $conexion->query("
    SELECT
        prestamo.idPrestamo,
        prestamo.vFolioPrestamo,
        prestamo.vNombrePersona,
        prestamo.eTipoPersona,
        prestamo.dtFechaPrestamo,
        articulo.vNombre,
        unidad.vNumeroInventario
    FROM tbl_prestamos prestamo
    INNER JOIN tbl_unidades_inventario unidad ON unidad.idUnidadInventario = prestamo.idUnidadInventario
    INNER JOIN tbl_articulos articulo ON articulo.idArticulo = unidad.idArticulo
    WHERE prestamo.eEstadoPrestamo = 'ACTIVO'
    ORDER BY prestamo.dtFechaPrestamo DESC
")->fetchAll();
?>

<nav class="submenu-modulo" aria-label="Opciones de préstamos">
    <a class="activo" href="<?= escaparTexto(construirUrl('php/modulos/prestamos/index.php')) ?>">Préstamos activos</a>
    <a href="<?= escaparTexto(construirUrl('php/modulos/prestamos/registrar.php')) ?>">Registrar préstamo</a>
    <a href="<?= escaparTexto(construirUrl('php/modulos/prestamos/historial.php')) ?>">Historial</a>
</nav>

<section class="hero">
    <div>
        <p class="hero-etiqueta">Préstamos</p>
        <h1>Préstamos activos</h1>
        <p>La fecha y hora de salida se registran automáticamente al confirmar el préstamo.</p>
    </div>
</section>

<section class="seccion">
    <?php if (empty($prestamos)): ?>
        <div class="mensaje mensaje-exito">No hay préstamos activos en este momento.</div>
    <?php else: ?>
        <div class="tabla-responsive">
            <table data-paginar="10">
                <thead>
                    <tr>
                        <th>Folio</th><th>Persona</th>
                        <th>Tipo</th>
                        <th>Equipo</th>
                        <th>Fecha y hora de salida</th>
                        <th>Acción</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($prestamos as $prestamo): ?>
                    <tr>
                        <td><?= escaparTexto($prestamo['vFolioPrestamo'] ?: ('P-'.(int)$prestamo['idPrestamo'])) ?></td><td><?= escaparTexto($prestamo['vNombrePersona']) ?></td>
                        <td><?= escaparTexto($prestamo['eTipoPersona']) ?></td>
                        <td><?= escaparTexto($prestamo['vNombre']) ?></td>
                        <td><?= escaparTexto($prestamo['dtFechaPrestamo']) ?></td>
                        <td>
                            <a
                                class="boton boton-secundario"
                                href="devolver.php?id=<?= (int)$prestamo['idPrestamo'] ?>"
                                data-popup-url="devolver.php?id=<?= (int)$prestamo['idPrestamo'] ?>"
                            >
                                Registrar devolución
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php require_once dirname(__DIR__, 2) . '/includes/pie.php'; ?>

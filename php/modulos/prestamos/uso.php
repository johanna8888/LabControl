<?php
require_once dirname(__DIR__, 2) . '/includes/encabezado.php';

/*
 * Consulta únicamente artículos que ya han sido prestados al menos una vez.
 * El orden coloca primero los más utilizados y después los menos utilizados.
 */
$consultaUso = $conexion->query("
    SELECT
        articulo.idArticulo,
        articulo.vNombre,
        articulo.vMarcaModelo,
        COUNT(prestamo.idPrestamo) AS vecesPrestado,
        MAX(prestamo.dtFechaPrestamo) AS ultimoPrestamo
    FROM tbl_articulos AS articulo
    INNER JOIN tbl_unidades_inventario AS unidad
        ON unidad.idArticulo = articulo.idArticulo
    INNER JOIN tbl_prestamos AS prestamo
        ON prestamo.idUnidadInventario = unidad.idUnidadInventario
    WHERE articulo.bActivo = 1
    GROUP BY
        articulo.idArticulo,
        articulo.vNombre,
        articulo.vMarcaModelo
    HAVING COUNT(prestamo.idPrestamo) > 0
    ORDER BY
        vecesPrestado DESC,
        articulo.vNombre ASC
");

$equiposUtilizados = $consultaUso->fetchAll();
?>

<section class="hero">
    <div>
        <p class="hero-etiqueta">Analítica de uso</p>
        <h1>Equipos más utilizados</h1>
        <p>
            Solo se muestran equipos que ya tienen al menos un préstamo registrado.
            El listado comienza con el equipo más utilizado.
        </p>
    </div>
</section>

<section class="seccion">
    <?php if (!$equiposUtilizados): ?>
        <div class="mensaje">
            Todavía no existen equipos con préstamos registrados.
        </div>
    <?php else: ?>
        <div class="tabla-responsive">
            <table data-paginar="10">
                <thead>
                    <tr>
                        <th>Posición</th>
                        <th>Equipo</th>
                        <th>Marca / Modelo</th>
                        <th>Veces prestado</th>
                        <th>Último préstamo</th>
                        <th>Detalle</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($equiposUtilizados as $indice => $registroUso): ?>
                    <tr>
                        <td>
                            <span class="ranking-numero"><?= $indice + 1 ?></span>
                        </td>
                        <td><?= escaparTexto($registroUso['vNombre']) ?></td>
                        <td><?= escaparTexto($registroUso['vMarcaModelo'] ?: '—') ?></td>
                        <td><strong><?= (int)$registroUso['vecesPrestado'] ?></strong></td>
                        <td><?= escaparTexto($registroUso['ultimoPrestamo']) ?></td>
                        <td>
                            <a
                                class="boton boton-secundario"
                                href="../inventario/detalle.php?idArticulo=<?= (int)$registroUso['idArticulo'] ?>"
                                data-popup-url="../inventario/detalle.php?idArticulo=<?= (int)$registroUso['idArticulo'] ?>"
                            >
                                Ver detalles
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

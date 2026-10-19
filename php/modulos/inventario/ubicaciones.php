<?php
require_once dirname(__DIR__, 2) . '/includes/encabezado.php';

$consulta = $conexion->query("
    SELECT
        ubicacion.idUbicacion,
        ubicacion.vNombreUbicacion,
        ubicacion.bActivo,
        COUNT(unidad.idUnidadInventario) AS unidadesAsociadas
    FROM tbl_ubicaciones ubicacion
    LEFT JOIN tbl_unidades_inventario unidad
        ON unidad.idUbicacion = ubicacion.idUbicacion
       AND unidad.bActivo = 1
    WHERE ubicacion.bActivo = 1
    GROUP BY ubicacion.idUbicacion, ubicacion.vNombreUbicacion, ubicacion.bActivo
    ORDER BY ubicacion.vNombreUbicacion
");
$ubicaciones = $consulta->fetchAll();
?>

<?php if (!$esModoPopup): ?>
<nav class="submenu-modulo" aria-label="Opciones de inventario">
    <a href="<?= escaparTexto(construirUrl('php/modulos/inventario/completo.php')) ?>">Inventario completo</a>
    <a href="<?= escaparTexto(construirUrl('php/modulos/inventario/contable.php')) ?>">Inventario contable</a>
    <a href="<?= escaparTexto(construirUrl('php/modulos/inventario/no_contable.php')) ?>">Inventario no contable</a>
    <a href="<?= escaparTexto(construirUrl('php/modulos/inventario/formulario.php')) ?>">Agregar artículo</a>
    <a class="activo" href="<?= escaparTexto(construirUrl('php/modulos/inventario/ubicaciones.php')) ?>">Ubicaciones</a>
</nav>
<?php endif; ?>

<section class="hero">
    <div>
        <p class="hero-etiqueta">Inventario</p>
        <h1>Ubicaciones</h1>
        <p>Administra las ubicaciones disponibles para los artículos del inventario.</p>
    </div>
</section>

<section class="seccion">
    <div class="cabecera-seccion-inline">
        <div>
            <h2>Ubicaciones registradas</h2>
            <p>Solo puedes eliminar una ubicación cuando no está asignada a ningún artículo activo.</p>
        </div>
        <a class="boton" href="formulario.php">Agregar artículo</a>
    </div>

    <div class="tabla-responsive">
        <table>
            <thead>
                <tr>
                    <th>Ubicación</th>
                    <th>Artículos asociados</th>
                    <th>Acción</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$ubicaciones): ?>
                <tr>
                    <td colspan="3" class="tabla-vacia">No hay ubicaciones registradas.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($ubicaciones as $ubicacion): ?>
                    <tr>
                        <td><?= escaparTexto($ubicacion['vNombreUbicacion']) ?></td>
                        <td><?= (int)$ubicacion['unidadesAsociadas'] ?></td>
                        <td>
                            <?php if ((int)$ubicacion['unidadesAsociadas'] === 0): ?>
                                <a
                                    class="boton boton-peligro"
                                    data-confirmar="¿Deseas eliminar la ubicación <?= escaparTexto($ubicacion['vNombreUbicacion']) ?>?"
                                    href="eliminar_ubicacion.php?id=<?= (int)$ubicacion['idUbicacion'] ?>"
                                >
                                    Eliminar
                                </a>
                            <?php else: ?>
                                <span class="texto-suave">En uso</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php require_once dirname(__DIR__, 2) . '/includes/pie.php'; ?>

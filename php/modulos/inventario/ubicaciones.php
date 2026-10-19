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
    <a href="<?= escaparTexto(construirUrl('php/modulos/inventario/responsables.php')) ?>">Responsables</a>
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
        <button type="button" class="boton" id="abrirModalAgregarUbicacion">Agregar ubicación</button>
    </div>

    <div class="tabla-responsive">
        <table>
            <thead>
                <tr>
                    <th>Ubicación</th>
                    <th>Artículos asociados</th>
                    <th>Acciones</th>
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
                            <div class="acciones-tabla">
                                <button
                                    type="button"
                                    class="boton boton-secundario boton-modificar-ubicacion"
                                    data-id="<?= (int)$ubicacion['idUbicacion'] ?>"
                                    data-nombre="<?= escaparTexto($ubicacion['vNombreUbicacion']) ?>"
                                >
                                    Modificar
                                </button>

                                <a
                                    class="boton boton-peligro"
                                    data-confirmar="¿Eliminar la ubicación <?= escaparTexto($ubicacion['vNombreUbicacion']) ?>? <?= (int)$ubicacion['unidadesAsociadas'] ?> artículo(s) quedarán sin ubicación."
                                    href="eliminar_ubicacion.php?id=<?= (int)$ubicacion['idUbicacion'] ?>"
                                >
                                    Eliminar
                                </a>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<div id="modalAdministrarUbicacion" class="modal-interno modal-ubicacion" aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="tituloAdministrarUbicacion">
    <div class="modal-interno-contenido modal-ubicacion-contenido">
        <div class="modal-ubicacion-cabecera">
            <div>
                <span class="modal-ubicacion-icono" aria-hidden="true">⌖</span>
                <div>
                    <p class="modal-etiqueta">Inventario</p>
                    <h3 id="tituloAdministrarUbicacion">Agregar ubicación</h3>
                </div>
            </div>
            <button type="button" class="modal-interno-cerrar" data-cerrar-modal-ubicacion aria-label="Cerrar">×</button>
        </div>

        <p class="modal-ubicacion-descripcion" id="descripcionAdministrarUbicacion">
            Registra una nueva ubicación para utilizarla en el inventario.
        </p>

        <input type="hidden" id="idUbicacionAdministrar" value="">

        <div class="campo">
            <label for="nombreUbicacionAdministrar">Nombre de la ubicación</label>
            <input id="nombreUbicacionAdministrar" type="text" maxlength="120" autocomplete="off" placeholder="Ej. Laboratorio L1">
            <small>El nombre debe ser claro y no puede repetirse.</small>
        </div>

        <p id="mensajeAdministrarUbicacion" class="mensaje-modal-ubicacion" aria-live="polite"></p>

        <div class="acciones-modal-ubicacion">
            <button type="button" class="boton boton-secundario" data-cerrar-modal-ubicacion>Cancelar</button>
            <button type="button" class="boton" id="guardarUbicacionAdministrar">Guardar ubicación</button>
        </div>
    </div>
</div>

<?php require_once dirname(__DIR__, 2) . '/includes/pie.php'; ?>

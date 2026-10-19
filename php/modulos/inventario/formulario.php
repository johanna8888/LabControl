<?php
require_once dirname(__DIR__, 2) . '/includes/encabezado.php';

$idUnidad = obtenerIdGet('id');
$articulo = null;

if ($idUnidad) {
    $consulta = $conexion->prepare("
        SELECT unidad.*, articulo.vNombre, articulo.vMarcaModelo, articulo.eTipoInventario
        FROM tbl_unidades_inventario unidad
        INNER JOIN tbl_articulos articulo ON articulo.idArticulo = unidad.idArticulo
        WHERE unidad.idUnidadInventario = ?
    ");
    $consulta->execute([$idUnidad]);
    $articulo = $consulta->fetch();
}

$ubicaciones = $conexion->query("SELECT * FROM tbl_ubicaciones WHERE bActivo = 1 ORDER BY vNombreUbicacion")->fetchAll();
$responsables = $conexion->query("SELECT * FROM tbl_responsables WHERE bActivo = 1 ORDER BY vNombreResponsable")->fetchAll();

$imagenesArticulo = [];
if ($idUnidad) {
    $qImg = $conexion->prepare("SELECT idImagenInventario, vRutaImagen FROM tbl_imagenes_inventario WHERE idUnidadInventario=? ORDER BY iOrden, idImagenInventario");
    $qImg->execute([$idUnidad]);
    $imagenesArticulo = $qImg->fetchAll();
}
?>

<?php if (!$esModoPopup): ?>
<nav class="submenu-modulo" aria-label="Opciones de inventario">
    <a href="<?= escaparTexto(construirUrl('php/modulos/inventario/completo.php')) ?>">Inventario completo</a>
    <a href="<?= escaparTexto(construirUrl('php/modulos/inventario/contable.php')) ?>">Inventario contable</a>
    <a href="<?= escaparTexto(construirUrl('php/modulos/inventario/no_contable.php')) ?>">Inventario no contable</a>
    <a class="activo" href="<?= escaparTexto(construirUrl('php/modulos/inventario/formulario.php')) ?>">Agregar artículo</a>
    <a href="<?= escaparTexto(construirUrl('php/modulos/inventario/ubicaciones.php')) ?>">Ubicaciones</a>
</nav>
<?php endif; ?>

<section class="hero">
    <div>
        <p class="hero-etiqueta">Inventario</p>
        <h1><?= $articulo ? 'Editar artículo' : 'Agregar artículo' ?></h1>
        <p>Captura la información del equipo. La imagen es opcional.</p>
    </div>
</section>

<section class="seccion">
<form class="formulario" action="guardar.php" method="post" enctype="multipart/form-data">
    <input type="hidden" name="idUnidad" value="<?= $articulo ? (int)$articulo['idUnidadInventario'] : '' ?>">
    <?php if ($esModoPopup): ?>
        <input type="hidden" name="popup" value="1">
    <?php endif; ?>

    <div class="formulario-grid">
        <div class="campo">
            <label for="nombreArticulo">Nombre</label>
            <input id="nombreArticulo" type="text" name="nombre" required minlength="2" maxlength="150" value="<?= escaparTexto($articulo['vNombre'] ?? '') ?>">
        </div>

        <div class="campo">
            <label for="marcaModeloArticulo">Marca / Modelo</label>
            <input id="marcaModeloArticulo" type="text" name="marcaModelo" maxlength="150" value="<?= escaparTexto($articulo['vMarcaModelo'] ?? '') ?>">
        </div>

        <div class="campo">
            <label for="tipoInventarioSelect">Tipo de inventario</label>
            <select id="tipoInventarioSelect" name="tipoInventario" required>
                <option value="CONTABLE" <?= ($articulo['eTipoInventario'] ?? '') === 'CONTABLE' ? 'selected' : '' ?>>Contable</option>
                <option value="NO_CONTABLE" <?= ($articulo['eTipoInventario'] ?? '') === 'NO_CONTABLE' ? 'selected' : '' ?>>No contable</option>
            </select>
        </div>

        <div class="campo">
            <label for="permitePrestamoSelect">¿Se puede prestar?</label>
            <select id="permitePrestamoSelect" name="permitePrestamo" required>
                <option value="1" <?= (int)($articulo['bPermitePrestamo'] ?? 1) === 1 ? 'selected' : '' ?>>
                    Sí, se puede prestar
                </option>
                <option value="0" <?= (int)($articulo['bPermitePrestamo'] ?? 1) === 0 ? 'selected' : '' ?>>
                    No, permanece en el laboratorio
                </option>
            </select>
        </div>

        <div class="campo">
            <label for="ubicacionArticuloSelect">Ubicación</label>
            <select id="ubicacionArticuloSelect" name="idUbicacion">
                <option value="">Sin ubicación</option>
                <?php foreach ($ubicaciones as $ubicacion): ?>
                    <option value="<?= (int)$ubicacion['idUbicacion'] ?>" <?= (int)($articulo['idUbicacion'] ?? 0) === (int)$ubicacion['idUbicacion'] ? 'selected' : '' ?>>
                        <?= escaparTexto($ubicacion['vNombreUbicacion']) ?>
                    </option>
                <?php endforeach; ?>
                <option value="OTRA">+ Otra ubicación...</option>
            </select>
        </div>

        <div class="campo">
            <label for="responsableArticuloSelect">Responsable</label>
            <select id="responsableArticuloSelect" name="idResponsable">
                <option value="">Sin responsable</option>
                <?php foreach ($responsables as $responsable): ?>
                    <option value="<?= (int)$responsable['idResponsable'] ?>" <?= (int)($articulo['idResponsable'] ?? 0) === (int)$responsable['idResponsable'] ? 'selected' : '' ?>>
                        <?= escaparTexto($responsable['vNombreResponsable']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="campo">
            <label for="serieArticulo">Serie</label>
            <input id="serieArticulo" type="text" name="serie" maxlength="120" pattern="[A-Za-z0-9ÁÉÍÓÚáéíóúÑñ._/ -]*" value="<?= escaparTexto($articulo['vNumeroSerie'] ?? '') ?>">
        </div>

        <div class="campo">
            <label for="numeroInventarioArticulo">No. inventario</label>
            <input id="numeroInventarioArticulo" type="text" name="numeroInventario" maxlength="120" pattern="[A-Za-z0-9ÁÉÍÓÚáéíóúÑñ._/ -]*" value="<?= escaparTexto($articulo['vNumeroInventario'] ?? '') ?>">
        </div>

        <div class="campo">
            <label for="numeroResguardoArticulo">No. resguardo</label>
            <input id="numeroResguardoArticulo" type="text" name="numeroResguardo" maxlength="120" pattern="[A-Za-z0-9ÁÉÍÓÚáéíóúÑñ._/ -]*" value="<?= escaparTexto($articulo['vNumeroResguardo'] ?? '') ?>">
        </div>

        <div class="campo campo-completo">
            <label for="imagenesArticulo">Imágenes del artículo</label>
            <div class="cargador-imagenes-articulo">
                <input
                    id="imagenesArticulo"
                    type="file"
                    name="imagenes[]"
                    accept=".jpg,.jpeg,.png,.webp"
                    multiple
                    data-max-total="5"
                    data-imagenes-existentes="<?= count($imagenesArticulo) ?>"
                >
                <div>
                    <strong>Máximo 5 imágenes</strong>
                    <small>Puedes seleccionar imágenes varias veces. Las nuevas se acumulan y aparecen abajo antes de guardar.</small>
                </div>
            </div>
        </div>

        <div class="campo campo-completo">
            <div class="encabezado-imagenes-edicion">
                <label>Imágenes actuales</label>
                <small id="contadorImagenesArticulo"><?= count($imagenesArticulo) ?> / 5</small>
            </div>

            <div
                id="miniaturasEdicionArticulo"
                class="miniaturas-edicion"
                data-total-persistidas="<?= count($imagenesArticulo) ?>"
            >
                <?php foreach ($imagenesArticulo as $indiceImagen => $img): ?>
                    <article
                        class="tarjeta-imagen-edicion imagen-persistida"
                        data-id-imagen="<?= (int)$img['idImagenInventario'] ?>"
                        data-url="<?= escaparTexto(construirUrl($img['vRutaImagen'])) ?>"
                    >
                        <button
                            type="button"
                            class="boton-vista-imagen-edicion"
                            data-vista-imagen-edicion
                            aria-label="Ver imagen <?= $indiceImagen + 1 ?> en grande"
                        >
                            <img src="<?= escaparTexto(construirUrl($img['vRutaImagen'])) ?>" alt="Imagen actual del artículo">
                        </button>

                        <button
                            type="button"
                            class="quitar-imagen-edicion"
                            data-quitar-imagen-persistida
                            aria-label="Eliminar esta imagen"
                            title="Eliminar imagen"
                        >×</button>

                        <input
                            type="checkbox"
                            class="checkbox-eliminar-imagen"
                            name="eliminarImagenes[]"
                            value="<?= (int)$img['idImagenInventario'] ?>"
                            hidden
                        >
                    </article>
                <?php endforeach; ?>
            </div>

            <p id="sinImagenesArticulo" class="texto-ayuda-imagenes" <?= $imagenesArticulo ? 'hidden' : '' ?>>
                Todavía no hay imágenes. Selecciona una o más para verlas aquí antes de guardar.
            </p>
        </div>

        <div class="campo campo-completo">
            <label for="observacionesArticulo">Observaciones</label>
            <textarea id="observacionesArticulo" name="observaciones" maxlength="1500"><?= escaparTexto($articulo['vObservaciones'] ?? '') ?></textarea>
        </div>
    </div>

    <div class="acciones-formulario">
        <button class="boton" type="submit">Guardar</button>
        <?php if ($articulo): ?>
            <a class="boton boton-peligro" data-confirmar="¿Deseas retirar este artículo?" href="eliminar.php?id=<?= (int)$articulo['idUnidadInventario'] ?>">Eliminar</a>
        <?php endif; ?>
    </div>
</form>

<div id="modalNuevaUbicacion" class="modal-interno modal-ubicacion" aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="tituloNuevaUbicacion">
    <div class="modal-interno-contenido modal-ubicacion-contenido">
        <div class="modal-ubicacion-cabecera">
            <div>
                <span class="modal-ubicacion-icono" aria-hidden="true">⌖</span>
                <div>
                    <p class="modal-etiqueta">Inventario</p>
                    <h3 id="tituloNuevaUbicacion">Agregar nueva ubicación</h3>
                </div>
            </div>
            <button type="button" class="modal-interno-cerrar" data-cerrar-ubicacion aria-label="Cerrar">×</button>
        </div>

        <p class="modal-ubicacion-descripcion">
            Registra una ubicación nueva para usarla inmediatamente en este artículo.
            No se permiten nombres duplicados.
        </p>

        <div class="campo">
            <label for="nombreNuevaUbicacion">Nombre de la ubicación</label>
            <input
                id="nombreNuevaUbicacion"
                type="text"
                maxlength="120"
                autocomplete="off"
                placeholder="Ej. Laboratorio de Redes"
            >
            <small>Escribe entre 2 y 120 caracteres.</small>
        </div>

        <p id="mensajeNuevaUbicacion" class="mensaje-modal-ubicacion" aria-live="polite"></p>

        <div class="acciones-modal-ubicacion">
            <button type="button" class="boton boton-secundario" data-cerrar-ubicacion>Cancelar</button>
            <button type="button" class="boton" id="guardarNuevaUbicacion">Guardar ubicación</button>
        </div>
    </div>
</div>

<div id="galeriaEdicionArticulo" class="galeria-modal" aria-hidden="true">
    <button type="button" class="galeria-cerrar" data-cerrar-galeria-edicion aria-label="Cerrar">×</button>
    <button type="button" class="galeria-anterior" data-galeria-edicion-anterior aria-label="Anterior">‹</button>
    <img id="galeriaEdicionImagenGrande" src="" alt="Vista previa ampliada">
    <button type="button" class="galeria-siguiente" data-galeria-edicion-siguiente aria-label="Siguiente">›</button>
    <div id="galeriaEdicionContador" class="galeria-contador"></div>
</div>
</section>

<?php require_once dirname(__DIR__, 2) . '/includes/pie.php'; ?>

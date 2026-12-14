<?php
require_once dirname(__DIR__, 2) . '/includes/encabezado.php';

$idUnidad = obtenerIdGet('id');
$articulo = null;

if ($idUnidad) {
    $consulta = $conexion->prepare("
        SELECT unidad.*, articulo.vNombre, articulo.vMarcaModelo, articulo.eTipoInventario
        FROM tbl_unidades_inventario unidad
        INNER JOIN tbl_articulos articulo ON articulo.idArticulo = unidad.idArticulo
        WHERE unidad.idUnidadInventario = ? AND unidad.bActivo = 1 AND articulo.bActivo = 1
    ");
    $consulta->execute([$idUnidad]);
    $articulo = $consulta->fetch();
    if (!$articulo) { http_response_code(404); exit('El artículo no existe o está inactivo.'); }
}

$modoGrupo = $articulo && $articulo['eTipoInventario'] === 'CONTABLE' && ($_GET['grupo'] ?? '') === '1';
$unidadesGrupo = [];
if ($modoGrupo) {
    $qGrupo = $conexion->prepare('SELECT idUnidadInventario,vNumeroInventario,vNumeroResguardo FROM tbl_unidades_inventario WHERE idArticulo=? AND bActivo=1 ORDER BY idUnidadInventario');
    $qGrupo->execute([$articulo['idArticulo']]);
    $unidadesGrupo = $qGrupo->fetchAll();
    $modoGrupo = count($unidadesGrupo) > 1 && (int)$unidadesGrupo[0]['idUnidadInventario'] === (int)$idUnidad;
}
require_once dirname(__DIR__, 2) . '/includes/componentes.php';
$seleccionComponentes = $idUnidad ? array_column(componentesUnidad($conexion,$idUnidad),'idUnidadInventario') : [];
$candidatosComponentes = $conexion->query("SELECT u.idUnidadInventario,u.idArticulo,u.idUbicacion,u.vNumeroSerie,u.vNumeroInventario,u.vNumeroResguardo,u.eDisponibilidad,u.bActivo,a.vNombre,a.vMarcaModelo,a.eTipoInventario,l.vNombreUbicacion,superior.vNombreUbicacion AS vNombreSuperior,c.idUnidadPadre FROM tbl_unidades_inventario u JOIN tbl_articulos a ON a.idArticulo=u.idArticulo LEFT JOIN tbl_ubicaciones l ON l.idUbicacion=u.idUbicacion LEFT JOIN tbl_ubicaciones superior ON superior.idUbicacion=l.idUbicacionPadre LEFT JOIN tbl_componentes_unidad c ON c.idUnidadHija=u.idUnidadInventario WHERE (u.bActivo=1 AND a.bActivo=1 AND NOT EXISTS(SELECT 1 FROM tbl_componentes_unidad x WHERE x.idUnidadPadre=u.idUnidadInventario)) OR c.idUnidadPadre IS NOT NULL ORDER BY a.vNombre,u.idUnidadInventario")->fetchAll();
$ubicaciones = consultarUbicacionesParaSelect($conexion);
$idUbicacionActual = isset($articulo['idUbicacion']) ? (int)$articulo['idUbicacion'] : null;
$ubicacionActualInactiva = null;
if ($idUbicacionActual && !in_array($idUbicacionActual, array_map('intval', array_column($ubicaciones, 'idUbicacion')), true)) {
    $ubicacionActualInactiva = obtenerUbicacion($conexion, $idUbicacionActual);
}
$ubicacionesPrincipales = array_values(array_filter($ubicaciones, fn($ubicacion) => $ubicacion['idUbicacionPadre'] === null));
$responsables = $conexion->query("
    SELECT
        responsable.idResponsable,
        responsable.vNombreResponsable,
        responsable.idPersona,
        persona.eTipoPersona,
        persona.vIdentificador
    FROM tbl_responsables responsable
    LEFT JOIN tbl_personas persona
        ON persona.idPersona = responsable.idPersona
    WHERE responsable.bActivo = 1
    ORDER BY responsable.vNombreResponsable
")->fetchAll();

$imagenesArticulo = [];
if ($idUnidad) {
    $qImg = $conexion->prepare("SELECT idImagenInventario, vRutaImagen FROM tbl_imagenes_inventario WHERE idUnidadInventario=? ORDER BY iOrden, idImagenInventario");
    $qImg->execute([$idUnidad]);
    $imagenesArticulo = $qImg->fetchAll();
}
?>

<section class="hero">
    <div>
        <p class="hero-etiqueta">Inventario</p>
        <h1><?= $articulo ? 'Editar artículo' : 'Agregar artículo' ?></h1>
    </div>
</section>

<section class="seccion">
<form class="formulario" action="guardar.php" method="post" enctype="multipart/form-data" data-avisar-cambios>
    <?= campoCsrf() ?>
    <input type="hidden" name="idUnidad" value="<?= $articulo ? (int)$articulo['idUnidadInventario'] : '' ?>">
    <?php if ($esModoPopup): ?>
        <input type="hidden" name="popup" value="1">
    <?php endif; ?>

    <?php if ($modoGrupo): ?>
        <input type="hidden" name="editarGrupo" value="1">
        <p class="texto-suave">Nombre y modelo se aplican a las <?= count($unidadesGrupo) ?> unidades. Las imágenes de esta ficha se muestran en los detalles del grupo. Los demás datos corresponden a la unidad de referencia; para modificar otra unidad, usa la opción inferior.</p>
    <?php endif; ?>
    <div class="formulario-grid formulario-registro-articulo">
        <div class="campo">
            <label for="nombreArticulo">Nombre del artículo</label>
            <input id="nombreArticulo" type="text" name="nombre" required minlength="2" maxlength="150"
                   placeholder="Ej. Kit electrónica ESP32"
                   value="<?= escaparTexto($articulo['vNombre'] ?? '') ?>">
            <small>Escribe el nombre con el que identificarás este equipo en el inventario.</small>
        </div>

        <div class="campo">
            <label for="marcaModeloArticulo">Marca / modelo</label>
            <input id="marcaModeloArticulo" type="text" name="marcaModelo" maxlength="150"
                   placeholder="Ej. Cisco / ISR 4321"
                   value="<?= escaparTexto($articulo['vMarcaModelo'] ?? '') ?>">
            <small>Si no aplica, puedes dejar este campo vacío.</small>
        </div>

        <div class="campo">
            <label for="tipoInventarioSelect">Tipo de inventario</label>
            <select id="tipoInventarioSelect" name="tipoInventario" disabled>
                <option value="AUTO">Se determina al guardar</option>
                <option value="CONTABLE" <?= ($articulo['eTipoInventario'] ?? '') === 'CONTABLE' ? 'selected' : '' ?>>Contable</option>
                <option value="NO_CONTABLE" <?= ($articulo['eTipoInventario'] ?? '') === 'NO_CONTABLE' ? 'selected' : '' ?>>No contable</option>
            </select>
            <small>Automático al guardar: sin serie o con nombre, modelo y serie compartidos, contable. Serie única: no contable.</small>
        </div>


        <div class="campo campo-identificador-individual">
            <label for="serieArticulo">Número de serie</label>
            <input id="serieArticulo" type="text" name="serie" maxlength="120" <?= $modoGrupo ? 'readonly' : '' ?>
                   placeholder="Ej. VPL-DX140"
                   pattern="[A-Za-z0-9ÁÉÍÓÚáéíóúÑñ._\/ \-]*"
                   value="<?= escaparTexto($articulo['vNumeroSerie'] ?? '') ?>">
            <small>Si registras un lote, todas las unidades compartirán esta serie. Puede quedar vacío.</small>
        </div>

        <?php if (!$articulo): ?>
        <div
            class="campo campo-completo bloque-lote-contable"
            id="bloqueLoteContable"
            <?= ($articulo['eTipoInventario'] ?? 'CONTABLE') !== 'CONTABLE' ? 'hidden' : '' ?>
        >
            <div class="encabezado-lote">
                <div>
                    <span class="etiqueta-formulario">Registro por lote</span>
                    <h3>Agregar varias unidades del mismo artículo</h3>
                    <p>Indica cuántas unidades deseas registrar.</p>
                </div>

                <div class="campo cantidad-lote">
                    <label for="cantidadUnidades">Cantidad de unidades</label>
                    <input
                        id="cantidadUnidades"
                        type="number"
                        name="cantidadUnidades"
                        min="1"
                        max="100"
                        value="1"
                        inputmode="numeric"
                    >
                </div>
            </div>

            <details id="identificadoresLote" class="tabla-lote-identificadores" hidden>
                <summary>Agregar números de inventario o resguardo (opcional)</summary>
                <div class="tabla-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Unidad</th>
                                
                                <th>Número de inventario</th>
                                <th>Número de resguardo</th>
                            </tr>
                        </thead>
                        <tbody id="filasIdentificadoresLote"></tbody>
                    </table>
                </div>
                <small>
                    Los identificadores son opcionales, pero si capturas números de inventario deben ser únicos.
                </small>
            </details>
        </div>
        <?php endif; ?>

        <div class="campo">
            <label for="permitePrestamoSelect">¿Puede salir del laboratorio en préstamo?</label>
            <select id="permitePrestamoSelect" name="permitePrestamo" required>
                <option value="1" <?= (int)($articulo['bPermitePrestamo'] ?? 1) === 1 ? 'selected' : '' ?>>
                    Sí, se puede prestar
                </option>
                <option value="0" <?= (int)($articulo['bPermitePrestamo'] ?? 1) === 0 ? 'selected' : '' ?>>
                    No, permanece en el laboratorio
                </option>
            </select>
            <small>Selecciona “No, permanece en el laboratorio” para los equipos que no deben prestarse.</small>
        </div>

        <div class="campo">
            <label for="ubicacionArticuloSelect">Ubicación actual</label>
            <select id="ubicacionArticuloSelect" name="idUbicacion">
                <option value="">Sin ubicación</option>
                <?php if ($ubicacionActualInactiva): ?>
                    <option value="<?= $idUbicacionActual ?>" selected>
                        <?= escaparTexto(rutaUbicacion($ubicacionActualInactiva['vNombreUbicacion'], $ubicacionActualInactiva['vNombreSuperior']) . ' (inactiva)') ?>
                    </option>
                <?php endif; ?>
                <?= renderizarOpcionesUbicacion($ubicaciones, $idUbicacionActual) ?>
                <option value="OTRA">+ Otra ubicación...</option>
            </select>
            <small>Indica dónde se encuentra físicamente el artículo.</small>
        </div>

        <?php if ($articulo): ?>
            <div class="campo" id="campoMotivoCambioUbicacion" data-ubicacion-inicial="<?= $idUbicacionActual ?: '' ?>" hidden>
                <label for="motivoCambioUbicacion">Motivo del cambio de ubicación <span class="texto-opcional">(opcional)</span></label>
                <input id="motivoCambioUbicacion" name="motivoCambioUbicacion" type="text" maxlength="255" autocomplete="off"
                       placeholder="Se guardará en el historial de movimientos">
            </div>
        <?php endif; ?>

        <div class="campo">
            <label for="responsableArticuloSelect">Responsable del artículo</label>
            <select id="responsableArticuloSelect" name="idResponsable">
                <option value="">Sin responsable</option>
                <?php foreach ($responsables as $responsable): ?>
                    <option
                        value="<?= (int)$responsable['idResponsable'] ?>"
                        <?= (int)($articulo['idResponsable'] ?? 0) === (int)$responsable['idResponsable'] ? 'selected' : '' ?>
                    >
                        <?= escaparTexto($responsable['vNombreResponsable']) ?>
                        <?php if (!empty($responsable['eTipoPersona'])): ?>
                            · <?= escaparTexto($responsable['eTipoPersona']) ?>
                            · <?= escaparTexto($responsable['vIdentificador']) ?>
                        <?php endif; ?>
                    </option>
                <?php endforeach; ?>
                <option value="OTRO_RESPONSABLE">+ Registrar nuevo responsable...</option>
            </select>
            <small>
                Puedes seleccionar uno existente o registrar uno nuevo.
                Si es estudiante o docente, su identificador quedará asociado permanentemente con su nombre.
            </small>
        </div>

        <div class="campo campo-identificador-individual">
            <label for="numeroInventarioArticulo">Número de inventario</label>
            <input id="numeroInventarioArticulo" type="text" name="numeroInventario" maxlength="120"
                   placeholder="Ej. 000123"
                   pattern="[A-Za-z0-9ÁÉÍÓÚáéíóúÑñ._\/ \-]*"
                   value="<?= escaparTexto($articulo['vNumeroInventario'] ?? '') ?>">
            <small>Debe ser único. No puede repetirse en dos unidades diferentes.</small>
        </div>

        <div class="campo campo-identificador-individual">
            <label for="numeroResguardoArticulo">Número de resguardo</label>
            <input id="numeroResguardoArticulo" type="text" name="numeroResguardo" maxlength="120"
                   placeholder="Ej. R-2026-015"
                   pattern="[A-Za-z0-9ÁÉÍÓÚáéíóúÑñ._\/ \-]*"
                   value="<?= escaparTexto($articulo['vNumeroResguardo'] ?? '') ?>">
            <small>Captúralo únicamente si existe un número de resguardo asignado.</small>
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

    <details id="panelComponentes" class="panel-componentes" <?= $seleccionComponentes ? 'open' : '' ?>>
        <summary><span>Contenido del artículo <small>Opcional · cajas y kits · Clic para desplegar</small></span><span id="contadorComponentes" class="contador-componentes" aria-live="polite"><?= count($seleccionComponentes) ?> unidades</span></summary>
        <div class="contenido-componentes">
            <input type="hidden" name="editarComponentes" value="1">
            <p class="texto-suave">Busca artículos de la ubicación seleccionada o registra componentes nuevos.</p>
            <div class="campo">
                <label for="buscarComponente">Buscar artículos existentes</label>
                <div class="buscador-select" id="buscadorComponentes">
                    <input type="search" id="buscarComponente" class="entrada-busqueda-equipo" placeholder="Nombre, modelo, serie o inventario…" autocomplete="off" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="resultadosComponentes">
                    <div id="resultadosComponentes" class="lista-resultados-equipo" role="listbox" hidden></div>
                </div>
                <small id="ayudaComponentes">Escribe para ver coincidencias. Solo se ofrecen unidades disponibles de la misma ubicación.</small>
            </div>
            <select id="componentesUnidad" name="componentesUnidad[]" multiple hidden aria-hidden="true" tabindex="-1">
            <?php foreach($candidatosComponentes as $c):
                $id = (int)$c['idUnidadInventario'];
                $seleccionado = in_array($id,$seleccionComponentes);
                if ($id === (int)$idUnidad || (!$seleccionado && ($c['idUnidadPadre'] || !$c['bActivo'] || $c['eDisponibilidad'] !== 'DISPONIBLE'))) continue;
                $identificacion = implode(' · ',array_filter([$c['vNumeroSerie'],$c['vNumeroInventario'],$c['vNumeroResguardo']],fn($v)=>$v!==null && trim($v)!==''));
                $ruta = $c['vNombreUbicacion'] ? rutaUbicacion($c['vNombreUbicacion'],$c['vNombreSuperior']) : 'Sin ubicación';
            ?>
                <option value="<?= $id ?>" data-articulo="<?= (int)$c['idArticulo'] ?>" data-tipo="<?= escaparTexto($c['eTipoInventario']) ?>" data-serie="<?= escaparTexto($c['vNumeroSerie']??'') ?>" data-ubicacion="<?= escaparTexto((string)$c['idUbicacion']) ?>" data-nombre="<?= escaparTexto($c['vNombre']) ?>" data-modelo="<?= escaparTexto($c['vMarcaModelo']??'') ?>" data-identificacion="<?= escaparTexto($identificacion) ?>" data-ruta="<?= escaparTexto($ruta) ?>" data-estado="<?= escaparTexto($c['eDisponibilidad']) ?>" data-activo="<?= (int)$c['bActivo'] ?>" <?= $seleccionado ? 'selected' : '' ?>><?= escaparTexto($c['vNombre'].' · '.$ruta.' · #'.$id) ?></option>
            <?php endforeach; ?>
            </select>
            <div id="cantidadComponente" class="cantidad-componente" hidden>
                <div><strong id="nombreGrupoComponente"></strong><small id="maximoComponente"></small></div>
                <div class="campo"><label for="unidadesComponente">Cantidad</label><input id="unidadesComponente" type="number" min="1" value="1" step="1"></div>
                <button type="button" class="boton" id="confirmarComponente">Añadir</button>
                <button type="button" class="boton boton-secundario" id="cancelarComponente">Cancelar</button>
            </div>
            <div class="seleccion-componentes"><h3>Contenido seleccionado</h3><div id="seleccionComponentesVisual"></div></div>
            <div class="componentes-nuevos"><button type="button" class="boton boton-secundario" id="agregarComponente">+ Registrar componente nuevo</button>
                <div id="nuevosComponentes"></div>
                <template id="plantillaComponente"><div data-componente class="fila-componente-nuevo">
                    <div class="campo"><label>Nombre</label><input name="componenteNombre[]" maxlength="150" required></div>
                    <div class="campo"><label>Marca/modelo</label><input name="componenteModelo[]" maxlength="150"></div>
                    <div class="campo"><label>Cantidad</label><input type="number" name="componenteCantidad[]" min="1" max="100" value="1" required></div>
                    <button type="button" class="boton boton-secundario" data-quitar-componente aria-label="Quitar componente nuevo">Quitar</button>
                </div></template>
                <small>Para componentes con serie o inventario, regístralos individualmente y selecciónalos con el buscador.</small>
            </div>
        </div>
    </details>
    <div class="acciones-formulario">
        <button class="boton" type="submit">Guardar</button>
        <?php if ($articulo): ?>
            <a class="boton boton-peligro" href="eliminar_unidades.php?articulo=<?= (int)$articulo['idArticulo'] ?><?= !$modoGrupo ? '&unidad=' . (int)$articulo['idUnidadInventario'] : '' ?><?= $esModoPopup ? '&popup=1' : '' ?>">Eliminar unidades</a>
        <?php endif; ?>
    </div>
</form>
<?php if ($modoGrupo): ?>
<details class="panel-componentes">
    <summary>Editar otra unidad (opcional)</summary>
    <form class="formulario contenido-componentes" action="formulario.php" method="get">
        <?php if ($esModoPopup): ?><input type="hidden" name="popup" value="1"><?php endif; ?>
        <div class="campo"><label for="unidadGrupoEditar">Unidad</label><select id="unidadGrupoEditar" name="id" required>
        <?php foreach ($unidadesGrupo as $u): ?>
            <option value="<?= (int)$u['idUnidadInventario'] ?>"><?= escaparTexto('Unidad #'.$u['idUnidadInventario'].($u['vNumeroInventario'] ? ' · Inv. '.$u['vNumeroInventario'] : '').($u['vNumeroResguardo'] ? ' · Resg. '.$u['vNumeroResguardo'] : '')) ?></option>
        <?php endforeach; ?>
        </select></div><button class="boton boton-secundario" type="submit">Editar unidad</button>
    </form>
</details>
<?php endif; ?>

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
            El nombre no puede repetirse dentro de la misma ubicación.
        </p>

        <form id="formNuevaUbicacion" class="formulario-grid formulario-ubicacion" novalidate>
            <div class="campo">
                <label for="tipoNuevaUbicacion">Tipo de ubicación</label>
                <select id="tipoNuevaUbicacion" name="tipo">
                    <?php foreach (TIPOS_UBICACION as $clave => $nombreTipo): ?>
                        <option value="<?= $clave ?>"><?= escaparTexto($nombreTipo) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="campo" id="campoSuperiorNuevaUbicacion" hidden>
                <label for="superiorNuevaUbicacion">¿Dónde se encuentra?</label>
                <select id="superiorNuevaUbicacion" name="idSuperior">
                    <option value="">Selecciona...</option>
                    <?php foreach ($ubicacionesPrincipales as $principal): ?>
                        <option value="<?= (int)$principal['idUbicacion'] ?>" data-tipo="<?= escaparTexto($principal['eTipoUbicacion']) ?>">
                            <?= escaparTexto($principal['vNombreUbicacion'] . ' (' . nombreTipoUbicacion($principal['eTipoUbicacion']) . ')') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="campo campo-completo">
                <label for="nombreNuevaUbicacion">Nombre de la ubicación</label>
                <input id="nombreNuevaUbicacion" name="nombre" type="text" maxlength="120" autocomplete="off" placeholder="Ej. Laboratorio de Redes">
                <small>Escribe entre 2 y 120 caracteres.</small>
            </div>

            <div class="campo campo-completo">
                <label for="descripcionNuevaUbicacion">Descripción de la posición <span class="texto-opcional">(opcional)</span></label>
                <input id="descripcionNuevaUbicacion" name="descripcion" type="text" maxlength="255" autocomplete="off" placeholder="Ej. Caja encima de la Gaveta 03">
            </div>
        </form>

        <p id="mensajeNuevaUbicacion" class="mensaje-modal-ubicacion" aria-live="polite"></p>

        <div class="acciones-modal-ubicacion">
            <button type="button" class="boton boton-secundario" data-cerrar-ubicacion>Cancelar</button>
            <button type="button" class="boton" id="guardarNuevaUbicacion">Guardar ubicación</button>
        </div>
    </div>
</div>


<div id="modalNuevoResponsable" class="modal-interno modal-ubicacion" aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="tituloNuevoResponsable">
    <div class="modal-interno-contenido modal-ubicacion-contenido">
        <div class="modal-ubicacion-cabecera">
            <div>
                <span class="modal-ubicacion-icono" aria-hidden="true">👤</span>
                <div>
                    <p class="modal-etiqueta">Inventario</p>
                    <h3 id="tituloNuevoResponsable">Registrar responsable</h3>
                </div>
            </div>

            <button type="button" class="modal-interno-cerrar" data-cerrar-responsable aria-label="Cerrar">×</button>
        </div>

        <p class="modal-ubicacion-descripcion">
            Registra a la persona responsable del artículo.
            Para estudiantes y docentes, el número de control o número de empleado quedará ligado a su nombre.
        </p>

        <div class="formulario-grid formulario-responsable-modal">
            <div class="campo campo-completo">
                <label for="nombreNuevoResponsable">Nombre completo</label>
                <input
                    id="nombreNuevoResponsable"
                    type="text"
                    maxlength="150"
                    autocomplete="off"
                    placeholder="Ej. Juan Pérez López"
                >
            </div>

            <div class="campo campo-completo acceso-admin-opcion">
                <label class="opcion-acceso-admin" for="accesoAdminNuevoResponsable">
                    <input id="accesoAdminNuevoResponsable" type="checkbox">
                    <span class="opcion-acceso-admin-control" aria-hidden="true"></span>
                    <span>
                        <strong>Dar acceso al sistema como administrador</strong>
                        <small>
                            Si lo activas, esta persona también podrá iniciar sesión en LabControl.
                        </small>
                    </span>
                </label>
            </div>

            <div
                id="camposCuentaNuevoResponsable"
                class="campo-completo bloque-cuenta-responsable"
                hidden
            >
                <div class="formulario-grid">
                    <div class="campo">
                        <label for="usuarioNuevoResponsable">Usuario</label>
                        <input
                            id="usuarioNuevoResponsable"
                            type="text"
                            maxlength="60"
                            autocomplete="off"
                            placeholder="Ej. jperez"
                        >
                    </div>

                    <div class="campo">
                        <label for="passwordNuevoResponsable">Contraseña</label>
                        <div class="campo-contrasena">
                            <input
                                id="passwordNuevoResponsable"
                                type="password"
                                maxlength="255"
                                autocomplete="new-password"
                                placeholder="Mínimo 8 caracteres"
                            >
                            <button
                                type="button"
                                class="mostrar-contrasena"
                                id="mostrarPasswordNuevoResponsable"
                            >
                                Mostrar
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <p id="mensajeNuevoResponsable" class="mensaje-modal-ubicacion" aria-live="polite"></p>

        <div class="acciones-modal-ubicacion">
            <button type="button" class="boton boton-secundario" data-cerrar-responsable>Cancelar</button>
            <button type="button" class="boton" id="guardarNuevoResponsable">Guardar responsable</button>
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

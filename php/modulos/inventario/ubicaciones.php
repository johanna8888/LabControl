<?php
require_once dirname(__DIR__, 2) . '/includes/encabezado.php';

/* Filtros combinables recibidos por GET. */
$busqueda = mb_substr(trim((string)($_GET['buscar'] ?? '')), 0, 120);
$tipoFiltro = isset(TIPOS_UBICACION[$_GET['tipo'] ?? '']) ? $_GET['tipo'] : '';
$idPrincipalFiltro = obtenerIdGet('principal');
$estadoFiltro = in_array($_GET['estado'] ?? '', ['activas', 'inactivas', 'bajas', 'todas'], true) ? $_GET['estado'] : 'activas';
$contenidoFiltro = in_array($_GET['contenido'] ?? '', ['vacias', 'con'], true) ? $_GET['contenido'] : '';

$condiciones = [];
$parametros = [];

if ($busqueda !== '') {
    $condiciones[] = '(ubicacion.vNombreUbicacion LIKE ? OR ubicacion.vCodigoUbicacion LIKE ? OR superior.vNombreUbicacion LIKE ? OR ubicacion.vDescripcionPosicion LIKE ?)';
    array_push($parametros, "%{$busqueda}%", "%{$busqueda}%", "%{$busqueda}%", "%{$busqueda}%");
}

if ($tipoFiltro !== '') {
    $condiciones[] = 'ubicacion.eTipoUbicacion = ?';
    $parametros[] = $tipoFiltro;
}

if ($idPrincipalFiltro) {
    $condiciones[] = '(ubicacion.idUbicacion = ? OR ubicacion.idUbicacionPadre = ?)';
    array_push($parametros, $idPrincipalFiltro, $idPrincipalFiltro);
}

$condiciones[] = match ($estadoFiltro) {
    'activas'   => 'ubicacion.bActivo = 1 AND ubicacion.dtFechaBaja IS NULL',
    'inactivas' => 'ubicacion.bActivo = 0 AND ubicacion.dtFechaBaja IS NULL',
    'bajas'     => 'ubicacion.dtFechaBaja IS NOT NULL',
    default     => '1 = 1'
};

$having = match ($contenidoFiltro) {
    'vacias' => 'HAVING unidadesTotales = 0',
    'con'    => 'HAVING unidadesTotales > 0',
    default  => ''
};

$consulta = $conexion->prepare("
    SELECT
        ubicacion.idUbicacion,
        ubicacion.vCodigoUbicacion,
        ubicacion.vNombreUbicacion,
        ubicacion.eTipoUbicacion,
        ubicacion.idUbicacionPadre,
        ubicacion.vDescripcionPosicion,
        ubicacion.vRutaFoto,
        ubicacion.bActivo,
        ubicacion.dtFechaBaja,
        superior.vNombreUbicacion AS vNombreSuperior,
        COUNT(unidad.idUnidadInventario) AS unidades,
        COALESCE(SUM(unidad.eDisponibilidad = 'DISPONIBLE'), 0) AS disponibles,
        COALESCE(SUM(unidad.eDisponibilidad = 'PRESTADO'), 0) AS prestadas,
        COALESCE(SUM(unidad.eDisponibilidad = 'NO_DISPONIBLE'), 0) AS noDisponibles,
        (
            SELECT COUNT(*)
            FROM tbl_unidades_inventario unidadHija
            INNER JOIN tbl_ubicaciones hija ON hija.idUbicacion = unidadHija.idUbicacion
            WHERE hija.idUbicacionPadre = ubicacion.idUbicacion AND unidadHija.bActivo = 1
        ) AS unidadesDependientes,
        COUNT(unidad.idUnidadInventario) + (
            SELECT COUNT(*)
            FROM tbl_unidades_inventario unidadHija
            INNER JOIN tbl_ubicaciones hija ON hija.idUbicacion = unidadHija.idUbicacion
            WHERE hija.idUbicacionPadre = ubicacion.idUbicacion AND unidadHija.bActivo = 1
        ) AS unidadesTotales
    FROM tbl_ubicaciones ubicacion
    LEFT JOIN tbl_ubicaciones superior ON superior.idUbicacion = ubicacion.idUbicacionPadre
    LEFT JOIN tbl_unidades_inventario unidad
        ON unidad.idUbicacion = ubicacion.idUbicacion AND unidad.bActivo = 1
    WHERE " . implode(' AND ', $condiciones) . "
    GROUP BY ubicacion.idUbicacion
    {$having}
    ORDER BY
        COALESCE(superior.vNombreUbicacion, ubicacion.vNombreUbicacion),
        ubicacion.idUbicacionPadre IS NOT NULL,
        ubicacion.vNombreUbicacion
");
$consulta->execute($parametros);
$ubicaciones = $consulta->fetchAll();

/* Ubicaciones principales disponibles como superiores en el formulario. */
$principales = $conexion->query("
    SELECT idUbicacion, vNombreUbicacion, eTipoUbicacion, vCodigoUbicacion, bActivo
    FROM tbl_ubicaciones
    WHERE idUbicacionPadre IS NULL AND dtFechaBaja IS NULL
    ORDER BY vNombreUbicacion
")->fetchAll();

$hayFiltros = $busqueda !== '' || $tipoFiltro !== '' || $idPrincipalFiltro || $estadoFiltro !== 'activas' || $contenidoFiltro !== '';
?>

<?php if (!$esModoPopup): ?>
<nav class="submenu-modulo" aria-label="Opciones de inventario">
    <a href="<?= escaparTexto(construirUrl('php/modulos/inventario/completo.php')) ?>">Inventario completo</a>
    <a href="<?= escaparTexto(construirUrl('php/modulos/inventario/contable.php')) ?>">Inventario contable</a>
    <a href="<?= escaparTexto(construirUrl('php/modulos/inventario/no_contable.php')) ?>">Inventario no contable</a>
    <a class="activo" href="<?= escaparTexto(construirUrl('php/modulos/inventario/ubicaciones.php')) ?>">Ubicaciones</a>
    <a href="<?= escaparTexto(construirUrl('php/modulos/inventario/historial_movimientos.php')) ?>">Historial de movimientos</a>
</nav>
<?php endif; ?>

<section class="hero">
    <div>
        <p class="hero-etiqueta">Inventario</p>
        <h1>Ubicaciones</h1>
        <p>Administra laboratorios, aulas, almacenes, gavetas y cajas, consulta su contenido y genera sus códigos QR.</p>
    </div>
</section>

<section class="seccion">
    <div class="cabecera-seccion-inline">
        <div>
            <h2>Ubicaciones registradas</h2>
            <p>Las gavetas y cajas aparecen debajo de la ubicación que las contiene.</p>
        </div>
        <div class="acciones-tabla">
            <a class="boton boton-secundario" href="escanear_qr.php">Escanear QR</a>
            <button type="button" class="boton" id="abrirModalAgregarUbicacion">Agregar ubicación</button>
        </div>
    </div>

    <form class="filtros-inventario-avanzados filtros-ubicaciones" method="get">
        <div class="campo">
            <label for="buscarUbicacion">Buscar</label>
            <input id="buscarUbicacion" type="search" name="buscar" maxlength="120" autocomplete="off"
                   value="<?= escaparTexto($busqueda) ?>" placeholder="Nombre, código (UBI-000001) o descripción...">
        </div>

        <div class="campo">
            <label for="filtroTipoUbicacion">Tipo</label>
            <select id="filtroTipoUbicacion" name="tipo">
                <option value="">Todos</option>
                <?php foreach (TIPOS_UBICACION as $clave => $nombreTipo): ?>
                    <option value="<?= $clave ?>" <?= $tipoFiltro === $clave ? 'selected' : '' ?>><?= escaparTexto($nombreTipo) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="campo">
            <label for="filtroPrincipal">Ubicación principal</label>
            <select id="filtroPrincipal" name="principal">
                <option value="">Todas</option>
                <?php foreach ($principales as $principal): ?>
                    <option value="<?= (int)$principal['idUbicacion'] ?>" <?= $idPrincipalFiltro === (int)$principal['idUbicacion'] ? 'selected' : '' ?>>
                        <?= escaparTexto($principal['vNombreUbicacion']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="campo">
            <label for="filtroEstadoUbicacion">Estado</label>
            <select id="filtroEstadoUbicacion" name="estado">
                <option value="activas" <?= $estadoFiltro === 'activas' ? 'selected' : '' ?>>Activas</option>
                <option value="inactivas" <?= $estadoFiltro === 'inactivas' ? 'selected' : '' ?>>Inactivas</option>
                <option value="bajas" <?= $estadoFiltro === 'bajas' ? 'selected' : '' ?>>Eliminadas</option>
                <option value="todas" <?= $estadoFiltro === 'todas' ? 'selected' : '' ?>>Todas</option>
            </select>
        </div>

        <div class="campo">
            <label for="filtroContenidoUbicacion">Contenido</label>
            <select id="filtroContenidoUbicacion" name="contenido">
                <option value="">Todas</option>
                <option value="con" <?= $contenidoFiltro === 'con' ? 'selected' : '' ?>>Con artículos</option>
                <option value="vacias" <?= $contenidoFiltro === 'vacias' ? 'selected' : '' ?>>Vacías</option>
            </select>
        </div>

        <button class="boton" type="submit">Filtrar</button>
    </form>

    <?php if ($hayFiltros): ?>
        <p class="texto-suave filtros-activos-ubicacion">
            <?= count($ubicaciones) ?> resultado(s) con los filtros aplicados ·
            <a href="ubicaciones.php">Quitar filtros</a>
        </p>
    <?php endif; ?>

    <form id="formEtiquetasMultiples" action="etiquetas.php" method="get" target="_blank">
        <div class="barra-seleccion-ubicaciones" id="barraSeleccionUbicaciones" hidden>
            <span id="contadorSeleccionUbicaciones">0 seleccionadas</span>
            <button type="submit" class="boton">Imprimir etiquetas</button>
        </div>
    </form>

    <div class="tabla-responsive">
        <table class="tabla-ubicaciones">
            <thead>
                <tr>
                    <th class="columna-seleccion">
                        <input type="checkbox" id="seleccionarTodasUbicaciones" aria-label="Seleccionar todas las ubicaciones visibles">
                    </th>
                    <th>Código</th>
                    <th>Ubicación</th>
                    <th>Tipo</th>
                    <th>Unidades</th>
                    <th>Disp. · Prest. · No disp.</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$ubicaciones): ?>
                <tr>
                    <td colspan="8" class="tabla-vacia">
                        <?= $hayFiltros ? 'No hay ubicaciones que coincidan con los filtros.' : 'No hay ubicaciones registradas. Usa “Agregar ubicación” para crear la primera.' ?>
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($ubicaciones as $ubicacion): ?>
                    <?php
                    $estado = estadoUbicacion($ubicacion);
                    $esDependiente = $ubicacion['idUbicacionPadre'] !== null;
                    $nombreCompleto = rutaUbicacion($ubicacion['vNombreUbicacion'], $ubicacion['vNombreSuperior']);
                    ?>
                    <tr class="<?= $esDependiente ? 'fila-ubicacion-dependiente' : 'fila-ubicacion-principal' ?>">
                        <td class="columna-seleccion">
                            <?php if ($estado !== 'BAJA'): ?>
                                <input type="checkbox" name="ids[]" value="<?= (int)$ubicacion['idUbicacion'] ?>"
                                       form="formEtiquetasMultiples" class="seleccion-ubicacion"
                                       aria-label="Seleccionar <?= escaparTexto($nombreCompleto) ?>">
                            <?php endif; ?>
                        </td>
                        <td><code class="codigo-ubicacion"><?= escaparTexto($ubicacion['vCodigoUbicacion']) ?></code></td>
                        <td>
                            <div class="nombre-ubicacion">
                                <?php if ($esDependiente): ?><span class="sangria-ubicacion" aria-hidden="true">└</span><?php endif; ?>
                                <div>
                                    <strong><?= escaparTexto($ubicacion['vNombreUbicacion']) ?></strong>
                                    <?php if ($esDependiente): ?>
                                        <small class="texto-suave">en <?= escaparTexto($ubicacion['vNombreSuperior']) ?></small>
                                    <?php endif; ?>
                                    <?php if ($ubicacion['vDescripcionPosicion']): ?>
                                        <small class="texto-suave"><?= escaparTexto($ubicacion['vDescripcionPosicion']) ?></small>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </td>
                        <td><?= escaparTexto(nombreTipoUbicacion($ubicacion['eTipoUbicacion'])) ?></td>
                        <td>
                            <strong><?= (int)$ubicacion['unidades'] ?></strong>
                            <?php if ((int)$ubicacion['unidadesDependientes'] > 0): ?>
                                <small class="texto-suave d-block">+<?= (int)$ubicacion['unidadesDependientes'] ?> en gavetas/cajas</small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="conteo-disponibilidad">
                                <span class="etiqueta etiqueta-verde" title="Disponibles"><?= (int)$ubicacion['disponibles'] ?></span>
                                <span class="etiqueta etiqueta-amarilla" title="Prestadas"><?= (int)$ubicacion['prestadas'] ?></span>
                                <span class="etiqueta etiqueta-roja" title="No disponibles"><?= (int)$ubicacion['noDisponibles'] ?></span>
                            </span>
                        </td>
                        <td>
                            <?php if ($estado === 'ACTIVA'): ?>
                                <span class="etiqueta etiqueta-verde">Activa</span>
                            <?php elseif ($estado === 'INACTIVA'): ?>
                                <span class="etiqueta etiqueta-amarilla">Inactiva</span>
                            <?php else: ?>
                                <span class="etiqueta etiqueta-roja">Eliminada</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="acciones-tabla">
                                <a class="boton boton-secundario"
                                   href="contenido_ubicacion.php?id=<?= (int)$ubicacion['idUbicacion'] ?>"
                                   data-popup-url="contenido_ubicacion.php?id=<?= (int)$ubicacion['idUbicacion'] ?>">
                                    Ver contenido
                                </a>
                                <?php if ($estado !== 'BAJA'): ?>
                                    <button type="button" class="boton boton-secundario boton-modificar-ubicacion"
                                            data-id="<?= (int)$ubicacion['idUbicacion'] ?>"
                                            data-codigo="<?= escaparTexto($ubicacion['vCodigoUbicacion']) ?>"
                                            data-nombre="<?= escaparTexto($ubicacion['vNombreUbicacion']) ?>"
                                            data-tipo="<?= escaparTexto($ubicacion['eTipoUbicacion']) ?>"
                                            data-superior="<?= $ubicacion['idUbicacionPadre'] !== null ? (int)$ubicacion['idUbicacionPadre'] : '' ?>"
                                            data-descripcion="<?= escaparTexto($ubicacion['vDescripcionPosicion'] ?? '') ?>"
                                            data-activa="<?= (int)$ubicacion['bActivo'] ?>"
                                            data-foto="<?= $ubicacion['vRutaFoto'] ? escaparTexto(construirUrl($ubicacion['vRutaFoto'])) : '' ?>">
                                        Modificar
                                    </button>
                                    <form method="post" action="eliminar_ubicacion.php" class="form-en-linea">
                                        <?= campoCsrf() ?>
                                        <input type="hidden" name="id" value="<?= (int)$ubicacion['idUbicacion'] ?>">
                                        <input type="hidden" name="retorno" value="<?= escaparTexto(http_build_query($_GET)) ?>">
                                        <button type="submit" class="boton boton-peligro"
                                                data-confirmar="¿Eliminar la ubicación <?= escaparTexto($nombreCompleto) ?>? Solo es posible si no tiene artículos ni ubicaciones dependientes. Su código <?= escaparTexto($ubicacion['vCodigoUbicacion']) ?> no se reutilizará.">
                                            Eliminar
                                        </button>
                                    </form>
                                <?php endif; ?>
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
    <div class="modal-interno-contenido modal-ubicacion-contenido modal-ubicacion-amplio">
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
            Elige primero el tipo; solo se mostrarán los campos que correspondan.
        </p>

        <form id="formAdministrarUbicacion" class="formulario-grid formulario-ubicacion" enctype="multipart/form-data" novalidate>
            <input type="hidden" name="idUbicacion" id="idUbicacionAdministrar" value="">

            <div class="campo campo-completo" id="campoCodigoUbicacion" hidden>
                <label for="codigoUbicacionAdministrar">Código permanente</label>
                <input id="codigoUbicacionAdministrar" type="text" readonly>
                <small>No cambia aunque modifiques el nombre, así las etiquetas QR impresas siguen funcionando.</small>
            </div>

            <div class="campo">
                <label for="tipoUbicacionAdministrar">Tipo de ubicación</label>
                <select id="tipoUbicacionAdministrar" name="tipo" required>
                    <?php foreach (TIPOS_UBICACION as $clave => $nombreTipo): ?>
                        <option value="<?= $clave ?>"><?= escaparTexto($nombreTipo) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="campo" id="campoSuperiorUbicacion" hidden>
                <label for="superiorUbicacionAdministrar">¿Dónde se encuentra?</label>
                <select id="superiorUbicacionAdministrar" name="idSuperior">
                    <option value="">Selecciona...</option>
                    <?php foreach ($principales as $principal): ?>
                        <option value="<?= (int)$principal['idUbicacion'] ?>"
                                data-tipo="<?= escaparTexto($principal['eTipoUbicacion']) ?>"
                                data-activa="<?= (int)$principal['bActivo'] ?>">
                            <?= escaparTexto($principal['vNombreUbicacion'] . ' (' . nombreTipoUbicacion($principal['eTipoUbicacion']) . ')') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <small id="ayudaSuperiorUbicacion">Gavetas: dentro de un laboratorio. Cajas: en un laboratorio o almacén.</small>
            </div>

            <div class="campo campo-completo">
                <label for="nombreUbicacionAdministrar">Nombre de la ubicación</label>
                <input id="nombreUbicacionAdministrar" name="nombre" type="text" maxlength="120" minlength="2" required autocomplete="off" placeholder="Ej. Gaveta 01">
                <small>No puede repetirse dentro de la misma ubicación.</small>
            </div>

            <div class="campo campo-completo">
                <label for="descripcionUbicacionAdministrar">Descripción de la posición <span class="texto-opcional">(opcional)</span></label>
                <input id="descripcionUbicacionAdministrar" name="descripcion" type="text" maxlength="255" autocomplete="off"
                       placeholder="Ej. Caja azul encima de la Gaveta 03, lado izquierdo">
            </div>

            <div class="campo" id="campoEstadoUbicacion" hidden>
                <label for="estadoUbicacionAdministrar">Estado</label>
                <select id="estadoUbicacionAdministrar" name="activa">
                    <option value="1">Activa</option>
                    <option value="0">Inactiva (no recibe artículos)</option>
                </select>
            </div>

            <div class="campo campo-completo">
                <label for="fotoUbicacionAdministrar">Fotografía de referencia <span class="texto-opcional">(opcional)</span></label>
                <input id="fotoUbicacionAdministrar" name="foto" type="file" accept=".jpg,.jpeg,.png,.webp">
                <small>JPG, PNG o WEBP de hasta 5 MB.</small>
                <div id="fotoActualUbicacion" class="foto-actual-ubicacion" hidden>
                    <img src="" alt="Fotografía actual de la ubicación">
                    <label class="opcion-quitar-foto">
                        <input type="checkbox" name="quitarFoto" value="1"> Quitar fotografía actual
                    </label>
                </div>
            </div>
        </form>

        <p id="mensajeAdministrarUbicacion" class="mensaje-modal-ubicacion" aria-live="polite"></p>

        <div class="acciones-modal-ubicacion">
            <button type="button" class="boton boton-secundario" data-cerrar-modal-ubicacion>Cancelar</button>
            <button type="button" class="boton" id="guardarUbicacionAdministrar">Guardar ubicación</button>
        </div>
    </div>
</div>

<?php require_once dirname(__DIR__, 2) . '/includes/pie.php'; ?>

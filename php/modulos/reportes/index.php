<?php
require_once dirname(__DIR__, 2) . '/includes/encabezado.php';

$porPagina = 10;
$paginaActual = filter_input(INPUT_GET, 'pagina', FILTER_VALIDATE_INT) ?: 1;
$paginaActual = max(1, $paginaActual);

/*
 * Consulta completa del inventario.
 * El archivo Excel/CSV conserva el formato y orden original del RM-03.
 */
$sqlBase = "
    FROM tbl_unidades_inventario unidad
    INNER JOIN tbl_articulos articulo
        ON articulo.idArticulo = unidad.idArticulo
    LEFT JOIN tbl_responsables responsable
        ON responsable.idResponsable = unidad.idResponsable
    LEFT JOIN tbl_estados_fisicos estado
        ON estado.idEstadoFisico = unidad.idEstadoFisico
    LEFT JOIN tbl_ubicaciones ubicacion
        ON ubicacion.idUbicacion = unidad.idUbicacion
    WHERE unidad.bActivo = 1
      AND articulo.bActivo = 1
";

/* Totales generales. */
$totalRegistros = (int)$conexion->query("
    SELECT COUNT(*)
    {$sqlBase}
")->fetchColumn();

$totalContables = (int)$conexion->query("
    SELECT COUNT(*)
    {$sqlBase}
      AND articulo.eTipoInventario = 'CONTABLE'
")->fetchColumn();

$totalNoContables = (int)$conexion->query("
    SELECT COUNT(*)
    {$sqlBase}
      AND articulo.eTipoInventario = 'NO_CONTABLE'
")->fetchColumn();

/* Paginación de la vista previa. */
$totalPaginas = max(1, (int)ceil($totalRegistros / $porPagina));

if ($paginaActual > $totalPaginas) {
    $paginaActual = $totalPaginas;
}

$offset = ($paginaActual - 1) * $porPagina;

$consultaVista = $conexion->prepare("
    SELECT
        articulo.vNombre AS descripcion,
        articulo.vMarcaModelo AS marcaymodelo,
        unidad.vNumeroSerie AS serie,
        unidad.vNumeroInventario AS ninventario,
        unidad.vNumeroResguardo AS nresguardo,
        responsable.vNombreResponsable AS usuario,
        estado.vNombreEstado AS estado,
        ubicacion.vNombreUbicacion AS ubicacion,
        unidad.vObservaciones AS observaciones,
        articulo.eTipoInventario
    {$sqlBase}
    ORDER BY articulo.vNombre, articulo.vMarcaModelo, unidad.idUnidadInventario
    LIMIT :limite OFFSET :offset
");

$consultaVista->bindValue(':limite', $porPagina, PDO::PARAM_INT);
$consultaVista->bindValue(':offset', $offset, PDO::PARAM_INT);
$consultaVista->execute();
$registrosVista = $consultaVista->fetchAll();

/*
 * Para Excel se obtienen todos los registros, no solamente los 10
 * mostrados en la página actual.
 */
$consultaExportacion = $conexion->query("
    SELECT
        articulo.vNombre AS descripcion,
        articulo.vMarcaModelo AS marcaymodelo,
        unidad.vNumeroSerie AS serie,
        unidad.vNumeroInventario AS ninventario,
        unidad.vNumeroResguardo AS nresguardo,
        responsable.vNombreResponsable AS usuario,
        estado.vNombreEstado AS estado,
        ubicacion.vNombreUbicacion AS ubicacion,
        unidad.vObservaciones AS observaciones
    {$sqlBase}
    ORDER BY articulo.vNombre, articulo.vMarcaModelo, unidad.idUnidadInventario
");

$registrosExportacion = $consultaExportacion->fetchAll();

$datosExportacion = array_map(static function (array $fila): array {
    return [
        'descripcion'   => (string)($fila['descripcion'] ?? ''),
        'marcaymodelo'  => (string)($fila['marcaymodelo'] ?? ''),
        'serie'         => (string)($fila['serie'] ?? ''),
        'ninventario'   => (string)($fila['ninventario'] ?? ''),
        'nresguardo'    => (string)($fila['nresguardo'] ?? ''),
        'usuario'       => (string)($fila['usuario'] ?? ''),
        'estado'        => (string)($fila['estado'] ?? ''),
        'ubicacion'     => (string)($fila['ubicacion'] ?? ''),
        'observaciones' => (string)($fila['observaciones'] ?? '')
    ];
}, $registrosExportacion);

$inicioRegistro = $totalRegistros > 0 ? $offset + 1 : 0;
$finRegistro = min($offset + $porPagina, $totalRegistros);
?>

<section class="hero">
    <div>
        <p class="hero-etiqueta">Reportes</p>
        <h1>Exportar inventario</h1>
        <p>Genera reportes del inventario conservando el formato y orden de columnas del RM-03.</p>
    </div>
</section>

<section class="seccion reportes-seccion">
    <div class="cabecera-seccion-inline">
        <div>
            <h2>Reporte de inventario</h2>
            <p>Consulta el inventario completo y descárgalo en formato Excel o CSV.</p>
        </div>
    </div>

    <div class="resumen-reportes">
        <article>
            <span>Total</span>
            <strong><?= $totalRegistros ?></strong>
            <small>unidades registradas</small>
        </article>
        <article>
            <span>Contable</span>
            <strong><?= $totalContables ?></strong>
            <small>unidades</small>
        </article>
        <article>
            <span>No contable</span>
            <strong><?= $totalNoContables ?></strong>
            <small>unidades</small>
        </article>
    </div>

    <div class="barra-exportacion-reportes">
        <div>
            <h3>Descargar reporte</h3>
            <p>El Excel conservará las 9 columnas del RM-03 en su orden original.</p>
        </div>

        <div class="acciones-exportacion-reportes">
            <button
                type="button"
                class="boton"
                id="descargarReporteExcel"
                <?= $totalRegistros === 0 ? 'disabled' : '' ?>
            >
                Descargar Excel
            </button>

            <a
                class="boton boton-secundario <?= $totalRegistros === 0 ? 'boton-deshabilitado' : '' ?>"
                href="exportar_csv.php"
                <?= $totalRegistros === 0 ? 'aria-disabled="true" tabindex="-1"' : '' ?>
            >
                Descargar CSV
            </a>
        </div>
    </div>

    <div class="cabecera-vista-previa-reporte">
        <div>
            <h3>Vista previa</h3>
            <p>
                Mostrando <?= $inicioRegistro ?>–<?= $finRegistro ?>
                de <?= $totalRegistros ?> registros.
                La descarga incluye todo el inventario.
            </p>
        </div>
    </div>

    <div id="foco-reportes" class="ancla-paginacion-reportes"></div>

    <div class="tabla-responsive tabla-reporte-rm03">
        <table>
            <thead>
                <tr>
                    <th>Descripción</th>
                    <th>Marca y modelo</th>
                    <th>Serie</th>
                    <th>N.º inventario</th>
                    <th>N.º resguardo</th>
                    <th>Usuario</th>
                    <th>Estado</th>
                    <th>Ubicación</th>
                    <th>Observaciones</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$registrosVista): ?>
                <tr>
                    <td colspan="9" class="tabla-vacia">No hay artículos registrados.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($registrosVista as $fila): ?>
                    <tr>
                        <td><?= escaparTexto($fila['descripcion']) ?></td>
                        <td><?= escaparTexto($fila['marcaymodelo'] ?: '') ?></td>
                        <td><?= escaparTexto($fila['serie'] ?: '') ?></td>
                        <td><?= escaparTexto($fila['ninventario'] ?: '') ?></td>
                        <td><?= escaparTexto($fila['nresguardo'] ?: '') ?></td>
                        <td><?= escaparTexto($fila['usuario'] ?: '') ?></td>
                        <td><?= escaparTexto($fila['estado'] ?: '') ?></td>
                        <td><?= escaparTexto($fila['ubicacion'] ?: '') ?></td>
                        <td><?= escaparTexto($fila['observaciones'] ?: '') ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if ($totalPaginas > 1): ?>
    <nav class="paginacion paginacion-reportes" aria-label="Paginación del reporte">
        <?php if ($paginaActual > 1): ?>
            <a
                class="paginacion-enlace"
                href="?pagina=<?= $paginaActual - 1 ?>#foco-reportes"
            >
                ← Anterior
            </a>
        <?php else: ?>
            <span class="paginacion-enlace deshabilitado">← Anterior</span>
        <?php endif; ?>

        <div class="paginacion-numeros">
            <?php
            $inicioPagina = max(1, $paginaActual - 2);
            $finPagina = min($totalPaginas, $paginaActual + 2);

            if ($inicioPagina > 1): ?>
                <a class="paginacion-enlace" href="?pagina=1#foco-reportes">1</a>
                <?php if ($inicioPagina > 2): ?>
                    <span class="paginacion-separador">…</span>
                <?php endif; ?>
            <?php endif; ?>

            <?php for ($pagina = $inicioPagina; $pagina <= $finPagina; $pagina++): ?>
                <?php if ($pagina === $paginaActual): ?>
                    <span class="paginacion-enlace activo" aria-current="page"><?= $pagina ?></span>
                <?php else: ?>
                    <a
                        class="paginacion-enlace"
                        href="?pagina=<?= $pagina ?>#foco-reportes"
                    >
                        <?= $pagina ?>
                    </a>
                <?php endif; ?>
            <?php endfor; ?>

            <?php if ($finPagina < $totalPaginas): ?>
                <?php if ($finPagina < $totalPaginas - 1): ?>
                    <span class="paginacion-separador">…</span>
                <?php endif; ?>
                <a
                    class="paginacion-enlace"
                    href="?pagina=<?= $totalPaginas ?>#foco-reportes"
                >
                    <?= $totalPaginas ?>
                </a>
            <?php endif; ?>
        </div>

        <?php if ($paginaActual < $totalPaginas): ?>
            <a
                class="paginacion-enlace"
                href="?pagina=<?= $paginaActual + 1 ?>#foco-reportes"
            >
                Siguiente →
            </a>
        <?php else: ?>
            <span class="paginacion-enlace deshabilitado">Siguiente →</span>
        <?php endif; ?>
    </nav>
    <?php endif; ?>
</section>

<script src="https://cdn.jsdelivr.net/npm/exceljs@4.4.0/dist/exceljs.min.js"></script>
<script>
(() => {
    const boton = document.getElementById('descargarReporteExcel');
    if (!boton) return;

    const registros = <?= json_encode(
        $datosExportacion,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
    ) ?>;

    const encabezados = [
        'descripcion',
        'marcaymodelo',
        'serie',
        'ninventario',
        'nresguardo',
        'usuario',
        'estado',
        'ubicacion',
        'observaciones'
    ];

    const descargarBlob = (blob, nombreArchivo) => {
        const enlace = document.createElement('a');
        enlace.href = URL.createObjectURL(blob);
        enlace.download = nombreArchivo;
        document.body.appendChild(enlace);
        enlace.click();
        URL.revokeObjectURL(enlace.href);
        enlace.remove();
    };

    boton.addEventListener('click', async () => {
        if (!registros.length) return;

        if (typeof ExcelJS === 'undefined') {
            Swal.fire({
                icon: 'error',
                title: 'No fue posible generar el Excel',
                text: 'No se pudo cargar el generador de Excel. Puedes descargar el archivo CSV como alternativa.'
            });
            return;
        }

        boton.disabled = true;
        const textoOriginal = boton.textContent;
        boton.textContent = 'Generando...';

        try {
            const libro = new ExcelJS.Workbook();
            libro.creator = 'LabControl';
            libro.created = new Date();

            const hoja = libro.addWorksheet('RM-03', {
                views: [{ state: 'frozen', ySplit: 1 }]
            });

            hoja.columns = [
                { header: 'descripcion', key: 'descripcion', width: 30 },
                { header: 'marcaymodelo', key: 'marcaymodelo', width: 25 },
                { header: 'serie', key: 'serie', width: 20 },
                { header: 'ninventario', key: 'ninventario', width: 18 },
                { header: 'nresguardo', key: 'nresguardo', width: 18 },
                { header: 'usuario', key: 'usuario', width: 30 },
                { header: 'estado', key: 'estado', width: 20 },
                { header: 'ubicacion', key: 'ubicacion', width: 26 },
                { header: 'observaciones', key: 'observaciones', width: 45 }
            ];

            registros.forEach((registro) => {
                hoja.addRow(encabezados.map((campo) => registro[campo] ?? ''));
            });

            const cabecera = hoja.getRow(1);
            cabecera.height = 24;
            cabecera.font = { bold: true, color: { argb: 'FFFFFFFF' } };
            cabecera.fill = {
                type: 'pattern',
                pattern: 'solid',
                fgColor: { argb: 'FF0B2A4A' }
            };
            cabecera.alignment = { vertical: 'middle', horizontal: 'center' };

            hoja.autoFilter = {
                from: 'A1',
                to: 'I' + Math.max(1, registros.length + 1)
            };

            hoja.eachRow((fila, numeroFila) => {
                fila.alignment = {
                    vertical: 'top',
                    wrapText: numeroFila > 1
                };

                fila.eachCell((celda) => {
                    celda.border = {
                        top: { style: 'thin', color: { argb: 'FFDCE6EF' } },
                        left: { style: 'thin', color: { argb: 'FFDCE6EF' } },
                        bottom: { style: 'thin', color: { argb: 'FFDCE6EF' } },
                        right: { style: 'thin', color: { argb: 'FFDCE6EF' } }
                    };
                });
            });

            ['C', 'D', 'E'].forEach((columna) => {
                hoja.getColumn(columna).numFmt = '@';
            });

            const buffer = await libro.xlsx.writeBuffer();
            const fecha = new Date().toISOString().slice(0, 10);

            descargarBlob(
                new Blob(
                    [buffer],
                    { type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' }
                ),
                `RM-03_LabControl_${fecha}.xlsx`
            );
        } catch (error) {
            console.error(error);

            Swal.fire({
                icon: 'error',
                title: 'No fue posible generar el Excel',
                text: 'Intenta nuevamente o utiliza la descarga CSV.'
            });
        } finally {
            boton.disabled = false;
            boton.textContent = textoOriginal;
        }
    });
})();
</script>

<?php require_once dirname(__DIR__, 2) . '/includes/pie.php'; ?>

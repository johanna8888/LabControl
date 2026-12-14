<?php
/**
 * Etiquetas imprimibles con código QR (una o varias ubicaciones).
 * Página independiente y sin menú para que la impresión sea limpia.
 */
require_once dirname(__DIR__, 2) . '/includes/config.php';
require_once dirname(__DIR__, 2) . '/includes/conexion.php';
require_once dirname(__DIR__, 2) . '/includes/funciones.php';
require_once dirname(__DIR__, 2) . '/includes/autenticacion.php';
require_once dirname(__DIR__, 2) . '/includes/ubicaciones.php';

exigirAutenticacion();

$ids = array_slice(array_values(array_unique(array_filter(
    array_map('intval', (array)($_GET['ids'] ?? [])),
    fn($id) => $id > 0
))), 0, 200);

$ubicaciones = [];
if ($ids) {
    $marcas = implode(',', array_fill(0, count($ids), '?'));
    $consulta = $conexion->prepare("
        SELECT ubicacion.vCodigoUbicacion, ubicacion.vNombreUbicacion, ubicacion.eTipoUbicacion,
               superior.vNombreUbicacion AS vNombreSuperior
        FROM tbl_ubicaciones ubicacion
        LEFT JOIN tbl_ubicaciones superior ON superior.idUbicacion = ubicacion.idUbicacionPadre
        WHERE ubicacion.idUbicacion IN ({$marcas}) AND ubicacion.dtFechaBaja IS NULL
        ORDER BY COALESCE(superior.vNombreUbicacion, ubicacion.vNombreUbicacion),
                 ubicacion.idUbicacionPadre IS NOT NULL, ubicacion.vNombreUbicacion
    ");
    $consulta->execute($ids);
    $ubicaciones = $consulta->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Etiquetas de ubicaciones | LabControl</title>
    <link rel="stylesheet" href="<?= escaparTexto(urlRecurso('css/estilos.css')) ?>">
    <link rel="stylesheet" href="<?= escaparTexto(urlRecurso('css/ubicaciones.css')) ?>">
</head>
<body class="pagina-etiquetas">
    <header class="barra-impresion-etiquetas">
        <div>
            <strong>Etiquetas de ubicaciones</strong>
            <span><?= count($ubicaciones) ?> etiqueta(s) · tamaño sugerido 5 × 6 cm</span>
            <?php if (preg_match('~^https?://(?:localhost|127\.0\.0\.1|\[::1\])(?::\d+)?/~i', contenidoQrUbicacion('UBI-000001'))): ?>
                <span>Para escanear desde otro dispositivo, abre LabControl con la IP de red del servidor antes de imprimir.</span>
            <?php endif; ?>
        </div>
        <button type="button" class="boton" data-imprimir-etiquetas <?= $ubicaciones ? '' : 'disabled' ?>>Imprimir</button>
    </header>

    <?php if (!$ubicaciones): ?>
        <p class="estado-vacio-etiquetas">No se seleccionaron ubicaciones válidas. Vuelve a Ubicaciones y marca las que necesites.</p>
    <?php else: ?>
        <main class="hoja-etiquetas">
            <?php foreach ($ubicaciones as $ubicacion): ?>
                <article class="etiqueta-ubicacion">
                    <span class="etiqueta-marca">LABCONTROL</span>
                    <strong class="etiqueta-nombre"><?= escaparTexto(mb_strtoupper($ubicacion['vNombreUbicacion'])) ?></strong>
                    <div class="etiqueta-qr" data-qr-contenido="<?= escaparTexto(contenidoQrUbicacion($ubicacion['vCodigoUbicacion'])) ?>"
                         role="img" aria-label="Código QR de <?= escaparTexto($ubicacion['vCodigoUbicacion']) ?>"></div>
                    <span class="etiqueta-codigo"><?= escaparTexto($ubicacion['vCodigoUbicacion']) ?></span>
                    <span class="etiqueta-superior"><?= escaparTexto($ubicacion['vNombreSuperior'] ?: nombreTipoUbicacion($ubicacion['eTipoUbicacion'])) ?></span>
                </article>
            <?php endforeach; ?>
        </main>
    <?php endif; ?>

    <script src="<?= escaparTexto(urlRecurso('js/vendor/qrcode-generator.js')) ?>"></script>
    <script src="<?= escaparTexto(urlRecurso('js/qr.js')) ?>"></script>
    <script src="<?= escaparTexto(urlRecurso('js/etiquetas.js')) ?>"></script>
</body>
</html>

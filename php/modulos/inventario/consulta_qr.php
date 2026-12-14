<?php
// Consulta pública de solo lectura: no carga la sesión ni el menú administrativo.
require_once dirname(__DIR__, 2) . '/includes/config.php';
require_once dirname(__DIR__, 2) . '/includes/funciones.php';
require_once dirname(__DIR__, 2) . '/includes/ubicaciones.php';
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');
header('X-Content-Type-Options: nosniff');
if (!in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['GET', 'HEAD'], true)) {
    header('Allow: GET, HEAD'); http_response_code(405); exit;
}
$codigo = is_string($_GET['codigo'] ?? null) ? normalizarCodigoUbicacion($_GET['codigo']) : null;
$ubicacion = null; $articulos = []; $dependientes = [];
if ($codigo !== null) {
    require_once dirname(__DIR__, 2) . '/includes/conexion.php';
    $ubicacion = obtenerUbicacionPorCodigo($conexion, $codigo);
    if ($ubicacion && estadoUbicacion($ubicacion) !== 'ACTIVA') $ubicacion = null;
    if ($ubicacion) {
        $articulos = consultarArticulosDeUbicacion($conexion, (int)$ubicacion['idUbicacion']);
        $dependientes = array_filter(consultarDependientesUbicacion($conexion, (int)$ubicacion['idUbicacion']), static fn($d) => (int)$d['bActivo'] === 1);
    }
}
if (!$ubicacion) http_response_code(404);
?>
<!DOCTYPE html>
<html lang="es"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>LabControl | Consulta de ubicación</title><link rel="stylesheet" href="<?= escaparTexto(urlRecurso('css/consulta-qr.css')) ?>"></head>
<body><header><strong>LabControl</strong><span>Consulta de inventario</span></header><main>
<?php if (!$ubicacion): ?>
<section><h1>Ubicación no disponible</h1><p>El código no corresponde a una ubicación activa.</p></section>
<?php else: ?>
<section><p class="tipo"><?= escaparTexto(nombreTipoUbicacion($ubicacion['eTipoUbicacion'])) ?></p><h1><?= escaparTexto($ubicacion['vNombreUbicacion']) ?></h1><p><?= escaparTexto($ubicacion['vNombreSuperior'] ?? '') ?> · <?= escaparTexto($codigo) ?></p>
<div class="resumen"><div><strong><?= count($articulos) ?></strong>Tipos de artículos</div><div><strong><?= array_sum(array_column($articulos, 'total')) ?></strong>Unidades asignadas</div><div><strong><?= array_sum(array_column($articulos, 'disponibles')) ?></strong>Disponibles</div></div></section>
<section><h2>Artículos asignados</h2><p class="nota">Las unidades prestadas no se encuentran físicamente aquí hasta su devolución.</p>
<?php if (!$articulos): ?><p>No hay artículos asignados a esta ubicación.</p><?php else: ?>
<label for="buscar">Buscar artículo</label><input id="buscar" type="search" placeholder="Nombre, modelo o caja" autocomplete="off">
<div class="tabla"><table><thead><tr><th>Artículo</th><th>Total</th><th>Disponibles</th></tr></thead><tbody id="articulos">
<?php foreach ($articulos as $a): ?><tr><td><strong><?= escaparTexto($a['vNombre']) ?></strong><small><?= escaparTexto($a['vMarcaModelo'] ?? '') ?></small><?php if (!empty($a['nombresCajas'])): ?><small class="caja-articulo">En: <?= escaparTexto($a['nombresCajas']) ?><?php if ((int)$a['sinCaja'] > 0): ?> · También fuera de caja<?php endif; ?></small><?php endif; ?><?php if ((int)$a['prestadas'] || (int)$a['noDisponibles']): ?><small>Prestadas: <?= (int)$a['prestadas'] ?> · No disponibles: <?= (int)$a['noDisponibles'] ?></small><?php endif; ?></td><td><?= (int)$a['total'] ?></td><td><?= (int)$a['disponibles'] ?></td></tr><?php endforeach; ?>
</tbody></table></div><p id="sin-resultados" hidden>No se encontraron artículos.</p><nav id="paginas" aria-label="Paginación"></nav>
<?php endif; ?></section>
<?php if ($dependientes): ?><section><h2>Gavetas y cajas</h2><?php foreach ($dependientes as $d): ?><a class="dependiente" href="?codigo=<?= rawurlencode($d['vCodigoUbicacion']) ?>"><?= escaparTexto($d['vNombreUbicacion']) ?> →</a><?php endforeach; ?></section><?php endif; ?>
<?php endif; ?>
<footer>Solo consulta · Los datos se actualizan al recargar la página.</footer></main><script src="<?= escaparTexto(urlRecurso('js/consulta-qr.js')) ?>" defer></script></body></html>

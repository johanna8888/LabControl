<?php
/**
 * Eliminación controlada (baja lógica) de una ubicación.
 * Solo por POST con token CSRF. No se permite si la ubicación tiene
 * artículos o ubicaciones dependientes; el registro y su código se conservan.
 */
require_once dirname(__DIR__, 2) . '/includes/config.php';
require_once dirname(__DIR__, 2) . '/includes/conexion.php';
require_once dirname(__DIR__, 2) . '/includes/funciones.php';
require_once dirname(__DIR__, 2) . '/includes/autenticacion.php';
require_once dirname(__DIR__, 2) . '/includes/ubicaciones.php';

exigirAutenticacion();

/* Conserva los filtros del listado al volver. */
parse_str((string)($_POST['retorno'] ?? ''), $filtrosRetorno);
$filtrosRetorno = array_intersect_key($filtrosRetorno, array_flip(['buscar', 'tipo', 'principal', 'estado', 'contenido']));
$rutaListado = 'php/modulos/inventario/ubicaciones.php' . ($filtrosRetorno ? '?' . http_build_query($filtrosRetorno) : '');
$separador = $filtrosRetorno ? '&' : '?';

exigirPostConCsrf($rutaListado);

$idUbicacion = obtenerIdPost('id');

if (!$idUbicacion) {
    redireccionar($rutaListado . $separador . 'tipo=error&mensaje=' . urlencode('Ubicación inválida.'));
}

try {
    $ubicacion = darDeBajaUbicacion($conexion, $idUbicacion);

    redireccionar(
        $rutaListado . $separador . 'mensaje='
        . urlencode('Ubicación "' . $ubicacion['vNombreUbicacion'] . '" eliminada. Su historial se conserva.')
    );
} catch (Throwable $error) {
    redireccionar(
        $rutaListado . $separador . 'tipo=error&mensaje='
        . urlencode(mensajeErrorSeguro($error, 'No fue posible eliminar la ubicación.'))
    );
}

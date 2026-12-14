<?php
/**
 * Corrección controlada de un movimiento: registra un movimiento nuevo de
 * tipo CORRECCION que devuelve las unidades a su ubicación anterior.
 * El movimiento original se conserva sin cambios.
 */
require_once dirname(__DIR__, 2) . '/includes/config.php';
require_once dirname(__DIR__, 2) . '/includes/conexion.php';
require_once dirname(__DIR__, 2) . '/includes/funciones.php';
require_once dirname(__DIR__, 2) . '/includes/autenticacion.php';
require_once dirname(__DIR__, 2) . '/includes/ubicaciones.php';

exigirAutenticacion();

parse_str((string)($_POST['retorno'] ?? ''), $filtrosRetorno);
$filtrosRetorno = array_intersect_key($filtrosRetorno, array_flip(['articulo', 'ubicacion', 'usuario', 'tipo', 'desde', 'hasta', 'pagina', 'popup']));
$rutaHistorial = 'php/modulos/inventario/historial_movimientos.php?' . http_build_query($filtrosRetorno);

exigirPostConCsrf($rutaHistorial);

$idMovimiento = obtenerIdPost('id');

try {
    if (!$idMovimiento) {
        throw new RuntimeException('Movimiento inválido.');
    }

    $resultado = corregirMovimientoUbicacion(
        $conexion,
        $idMovimiento,
        datosUsuarioSesion()['id'],
        (string)($_POST['motivo'] ?? '')
    );

    redireccionar($rutaHistorial . '&mensaje=' . urlencode(
        'Corrección registrada con el folio ' . $resultado['folio'] . ': ' . $resultado['cantidad'] . ' unidad(es) regresaron a su ubicación anterior.'
    ));
} catch (Throwable $error) {
    redireccionar($rutaHistorial . '&tipo=error&mensaje=' . urlencode(mensajeErrorSeguro($error, 'No fue posible registrar la corrección.')));
}

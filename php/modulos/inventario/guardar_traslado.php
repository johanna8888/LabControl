<?php
/**
 * Registra una asociación o un traslado de unidades.
 * Todo se valida de nuevo aquí y se ejecuta en una transacción con
 * bloqueo de filas (ver ejecutarMovimientoUbicacion).
 */
require_once dirname(__DIR__, 2) . '/includes/config.php';
require_once dirname(__DIR__, 2) . '/includes/conexion.php';
require_once dirname(__DIR__, 2) . '/includes/funciones.php';
require_once dirname(__DIR__, 2) . '/includes/autenticacion.php';
require_once dirname(__DIR__, 2) . '/includes/ubicaciones.php';

exigirAutenticacion();

$popup = ($_POST['popup'] ?? '') === '1' ? '&popup=1' : '';
$idVolver = obtenerIdPost('volver');
$idArticulo = obtenerIdPost('idArticulo');
$origenTexto = (string)($_POST['origen'] ?? '');
$idOrigen = $origenTexto === 'sin' ? null : obtenerIdPost('origen');
$idDestino = obtenerIdPost('destino');

/* Al fallar, vuelve al formulario con los mismos datos fijos. */
$parametrosFormulario = array_filter([
    'articulo' => $idArticulo,
    'origen'   => $idVolver && $idVolver === $idOrigen ? $idOrigen : null,
    'destino'  => $idVolver && $idVolver === $idDestino ? $idDestino : null
]);
$rutaFormulario = 'php/modulos/inventario/trasladar.php?' . http_build_query($parametrosFormulario) . $popup;

exigirPostConCsrf($rutaFormulario);

try {
    if (!$idArticulo) {
        throw new RuntimeException('Selecciona el artículo que deseas mover.');
    }
    if ($origenTexto !== 'sin' && !$idOrigen) {
        throw new RuntimeException('Selecciona la ubicación de origen.');
    }
    if (!$idDestino) {
        throw new RuntimeException('Selecciona la ubicación de destino.');
    }

    $cantidadTexto = trim((string)($_POST['cantidad'] ?? '0'));
    if ($cantidadTexto === '') {
        $cantidadTexto = '0';
    }
    if (!preg_match('/^\d{1,5}$/', $cantidadTexto)) {
        throw new RuntimeException('La cantidad debe ser un número entero igual o mayor que cero.');
    }

    $unidades = [];
    foreach ((array)($_POST['unidades'] ?? []) as $valor) {
        $id = filter_var($valor, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false) {
            throw new RuntimeException('Se recibió una unidad no válida.');
        }
        $unidades[] = $id;
    }

    $resultado = ejecutarMovimientoUbicacion($conexion, [
        'idArticulo' => $idArticulo,
        'idOrigen'   => $idOrigen,
        'idDestino'  => $idDestino,
        'unidades'   => $unidades,
        'cantidad'   => (int)$cantidadTexto,
        'motivo'     => (string)($_POST['motivo'] ?? ''),
        'idUsuario'  => datosUsuarioSesion()['id']
    ]);

    $destino = obtenerUbicacion($conexion, $idDestino);
    $mensaje = ($resultado['tipo'] === 'ASIGNACION' ? 'Se asociaron ' : 'Se trasladaron ')
        . $resultado['cantidad'] . ' unidad(es) a ' . $destino['vNombreUbicacion']
        . '. Folio ' . $resultado['folio'] . '.';

    $idMostrar = $idVolver && in_array($idVolver, [$idOrigen, $idDestino], true) ? $idVolver : $idDestino;
    redireccionar('php/modulos/inventario/contenido_ubicacion.php?id=' . $idMostrar . $popup . '&mensaje=' . urlencode($mensaje));
} catch (Throwable $error) {
    redireccionar($rutaFormulario . '&tipo=error&mensaje=' . urlencode(mensajeErrorSeguro($error, 'No fue posible registrar el movimiento.')));
}

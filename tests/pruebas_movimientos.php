<?php
/**
 * Pruebas de la lógica de ubicaciones, traslados e historial
 * (php/includes/ubicaciones.php) contra una base de pruebas.
 *
 * Uso: php tests/pruebas_movimientos.php db_laboratorio_pruebas
 *
 * Crea datos propios con un sufijo aleatorio. Los movimientos del historial
 * no pueden borrarse (es inmutable), por eso solo debe usarse con bases cuyo
 * nombre termina en _pruebas.
 */
require_once __DIR__ . '/utilidades_pruebas.php';
require_once dirname(__DIR__) . '/php/includes/funciones.php';
require_once dirname(__DIR__) . '/php/includes/ubicaciones.php';

$nombreBase = $argv[1] ?? '';
$pdo = conectarBasePruebas($nombreBase);
$sufijo = strtoupper(bin2hex(random_bytes(3)));
$idUsuario = crearUsuarioPrueba($pdo);

function datosUbicacionPrueba(string $nombre, string $tipo, ?int $superior = null, bool $activa = true): array
{
    return [
        'nombre' => $nombre, 'tipo' => $tipo, 'idSuperior' => $superior,
        'descripcion' => '', 'activa' => $activa, 'quitarFoto' => false
    ];
}

function contarUnidadesEn(PDO $pdo, int $idArticulo, ?int $idUbicacion): int
{
    $consulta = $pdo->prepare('SELECT COUNT(*) FROM tbl_unidades_inventario WHERE idArticulo = ? AND idUbicacion <=> ? AND bActivo = 1');
    $consulta->execute([$idArticulo, $idUbicacion]);
    return (int)$consulta->fetchColumn();
}

function crearArticuloPrueba(PDO $pdo, string $nombre, string $tipo, int $sinIdentificar, array $series = []): array
{
    $pdo->prepare('INSERT INTO tbl_articulos (vNombre, eTipoInventario) VALUES (?, ?)')->execute([$nombre, $tipo]);
    $idArticulo = (int)$pdo->lastInsertId();
    $insertar = $pdo->prepare('INSERT INTO tbl_unidades_inventario (idArticulo, idEstadoFisico, vNumeroSerie) VALUES (?, 1, ?)');
    $ids = [];
    foreach (array_merge(array_fill(0, $sinIdentificar, null), $series) as $serie) {
        $insertar->execute([$idArticulo, $serie]);
        $ids[] = (int)$pdo->lastInsertId();
    }
    return ['id' => $idArticulo, 'unidades' => $ids];
}

echo '== Ubicaciones ==' . PHP_EOL;

$laboratorio = guardarUbicacion($pdo, datosUbicacionPrueba("Lab prueba {$sufijo}", 'LABORATORIO'));
comprobar('Se registra un laboratorio con código permanente', (bool)preg_match('/^UBI-\d{6}$/', $laboratorio['codigo']));

$almacen = guardarUbicacion($pdo, datosUbicacionPrueba("Almacén prueba {$sufijo}", 'ALMACEN'));
$gaveta = guardarUbicacion($pdo, datosUbicacionPrueba('Gaveta 01', 'GAVETA', $laboratorio['id']));
comprobar('Se registra una gaveta dentro del laboratorio', $gaveta['idSuperior'] === $laboratorio['id']);

$caja = guardarUbicacion($pdo, datosUbicacionPrueba('Caja 01', 'CAJA', $almacen['id']));
comprobar('Se registra una caja dentro del almacén', $caja['idSuperior'] === $almacen['id']);

$cajaLab = guardarUbicacion($pdo, datosUbicacionPrueba('Caja azul', 'CAJA', $laboratorio['id']));
comprobar('Se registra una caja directamente en el laboratorio', $cajaLab['idSuperior'] === $laboratorio['id']);

esperarExcepcion('Gaveta dentro de un almacén se rechaza', fn() => guardarUbicacion($pdo, datosUbicacionPrueba('Gaveta X', 'GAVETA', $almacen['id'])));
esperarExcepcion('Gaveta sin ubicación superior se rechaza', fn() => guardarUbicacion($pdo, datosUbicacionPrueba('Gaveta Y', 'GAVETA')));
esperarExcepcion('Nombre repetido en la misma ubicación se rechaza', fn() => guardarUbicacion($pdo, datosUbicacionPrueba('gaveta 01', 'GAVETA', $laboratorio['id'])));
esperarExcepcion('Caja dentro de una gaveta se rechaza', fn() => guardarUbicacion($pdo, datosUbicacionPrueba('Caja G', 'CAJA', $gaveta['id'])));
esperarExcepcion('Una ubicación no puede ser su propia superior', fn() => guardarUbicacion($pdo, datosUbicacionPrueba('Gaveta 01', 'GAVETA', $gaveta['id']), $gaveta['id']));
esperarExcepcion('Laboratorio con gavetas no puede convertirse en almacén', fn() => guardarUbicacion($pdo, datosUbicacionPrueba("Lab prueba {$sufijo}", 'ALMACEN'), $laboratorio['id']));
esperarExcepcion('Laboratorio con dependientes no puede convertirse en caja', fn() => guardarUbicacion($pdo, datosUbicacionPrueba("Lab prueba {$sufijo}", 'CAJA', $almacen['id']), $laboratorio['id']));

$mismoNombreOtroLugar = guardarUbicacion($pdo, datosUbicacionPrueba('Caja 01', 'CAJA', $laboratorio['id']));
comprobar('El mismo nombre se permite en otra ubicación superior', $mismoNombreOtroLugar['id'] > 0);

$renombrada = guardarUbicacion($pdo, datosUbicacionPrueba('Gaveta 01 (izquierda)', 'GAVETA', $laboratorio['id']), $gaveta['id']);
comprobar('Al renombrar, el código no cambia', $renombrada['codigo'] === $gaveta['codigo']);

echo PHP_EOL . '== Asociación y traslado ==' . PHP_EOL;

$cables = crearArticuloPrueba($pdo, "Cable prueba {$sufijo}", 'CONTABLE', 10);
$switch = crearArticuloPrueba($pdo, "Switch prueba {$sufijo}", 'NO_CONTABLE', 0, ["SW-A-{$sufijo}", "SW-B-{$sufijo}", "SW-C-{$sufijo}"]);

$asignacion = ejecutarMovimientoUbicacion($pdo, [
    'idArticulo' => $cables['id'], 'idOrigen' => null, 'idDestino' => $laboratorio['id'],
    'cantidad' => 10, 'motivo' => 'Registro inicial', 'idUsuario' => $idUsuario
]);
comprobar('Asociar 10 unidades sin ubicación genera una ASIGNACION', $asignacion['tipo'] === 'ASIGNACION' && $asignacion['cantidad'] === 10);
comprobar('Las 10 unidades quedan en el laboratorio', contarUnidadesEn($pdo, $cables['id'], $laboratorio['id']) === 10);

$traslado = ejecutarMovimientoUbicacion($pdo, [
    'idArticulo' => $cables['id'], 'idOrigen' => $laboratorio['id'], 'idDestino' => $gaveta['id'],
    'cantidad' => 4, 'motivo' => 'Ordenar gaveta', 'idUsuario' => $idUsuario
]);
comprobar('Trasladar 4 unidades genera un TRASLADO', $traslado['tipo'] === 'TRASLADO' && $traslado['cantidad'] === 4);
comprobar('Distribución 6 / 4 y la suma sigue siendo 10',
    contarUnidadesEn($pdo, $cables['id'], $laboratorio['id']) === 6
    && contarUnidadesEn($pdo, $cables['id'], $gaveta['id']) === 4
    && array_sum(array_column(consultarDistribucionArticulo($pdo, $cables['id']), 'total')) === 10);

$consulta = $pdo->prepare('SELECT COUNT(*) FROM tbl_movimientos_ubicacion_detalle WHERE idMovimiento = ?');
$consulta->execute([$traslado['idMovimiento']]);
comprobar('El historial guarda una fila por unidad movida', (int)$consulta->fetchColumn() === 4);

esperarExcepcion('Cantidad mayor que la existente se rechaza', fn() => ejecutarMovimientoUbicacion($pdo, [
    'idArticulo' => $cables['id'], 'idOrigen' => $gaveta['id'], 'idDestino' => $almacen['id'],
    'cantidad' => 5, 'motivo' => 'Prueba', 'idUsuario' => $idUsuario
]));
comprobar('Tras el rechazo no se movió ninguna unidad', contarUnidadesEn($pdo, $cables['id'], $gaveta['id']) === 4);

esperarExcepcion('Cantidad cero sin unidades se rechaza', fn() => ejecutarMovimientoUbicacion($pdo, [
    'idArticulo' => $cables['id'], 'idOrigen' => $gaveta['id'], 'idDestino' => $almacen['id'],
    'cantidad' => 0, 'motivo' => 'Prueba', 'idUsuario' => $idUsuario
]));
esperarExcepcion('Cantidad negativa se rechaza', fn() => ejecutarMovimientoUbicacion($pdo, [
    'idArticulo' => $cables['id'], 'idOrigen' => $gaveta['id'], 'idDestino' => $almacen['id'],
    'cantidad' => -2, 'motivo' => 'Prueba', 'idUsuario' => $idUsuario
]));
esperarExcepcion('Origen igual al destino se rechaza', fn() => ejecutarMovimientoUbicacion($pdo, [
    'idArticulo' => $cables['id'], 'idOrigen' => $gaveta['id'], 'idDestino' => $gaveta['id'],
    'cantidad' => 1, 'motivo' => 'Prueba', 'idUsuario' => $idUsuario
]));
esperarExcepcion('Motivo vacío se rechaza', fn() => ejecutarMovimientoUbicacion($pdo, [
    'idArticulo' => $cables['id'], 'idOrigen' => $gaveta['id'], 'idDestino' => $almacen['id'],
    'cantidad' => 1, 'motivo' => '  ', 'idUsuario' => $idUsuario
]));

$inactiva = guardarUbicacion($pdo, datosUbicacionPrueba("Aula inactiva {$sufijo}", 'AULA'));
guardarUbicacion($pdo, datosUbicacionPrueba("Aula inactiva {$sufijo}", 'AULA', null, false), $inactiva['id']);
esperarExcepcion('Trasladar hacia una ubicación inactiva se rechaza', fn() => ejecutarMovimientoUbicacion($pdo, [
    'idArticulo' => $cables['id'], 'idOrigen' => $gaveta['id'], 'idDestino' => $inactiva['id'],
    'cantidad' => 1, 'motivo' => 'Prueba', 'idUsuario' => $idUsuario
]));

esperarExcepcion('Unidad de otro artículo se rechaza', fn() => ejecutarMovimientoUbicacion($pdo, [
    'idArticulo' => $cables['id'], 'idOrigen' => null, 'idDestino' => $almacen['id'],
    'unidades' => [$switch['unidades'][0]], 'motivo' => 'Prueba', 'idUsuario' => $idUsuario
]));

$asignacionSwitch = ejecutarMovimientoUbicacion($pdo, [
    'idArticulo' => $switch['id'], 'idOrigen' => null, 'idDestino' => $laboratorio['id'],
    'unidades' => [$switch['unidades'][0], $switch['unidades'][1]], 'motivo' => 'Unidades identificadas', 'idUsuario' => $idUsuario
]);
comprobar('Se asocian unidades identificadas seleccionadas una por una', $asignacionSwitch['cantidad'] === 2);

esperarExcepcion('Cantidad sin identificar en artículo solo con series se rechaza', fn() => ejecutarMovimientoUbicacion($pdo, [
    'idArticulo' => $switch['id'], 'idOrigen' => $laboratorio['id'], 'idDestino' => $almacen['id'],
    'cantidad' => 1, 'motivo' => 'Prueba', 'idUsuario' => $idUsuario
]));

$pdo->prepare("UPDATE tbl_unidades_inventario SET eDisponibilidad = 'PRESTADO' WHERE idUnidadInventario = ?")->execute([$switch['unidades'][0]]);
esperarExcepcion('Una unidad prestada no se puede trasladar', fn() => ejecutarMovimientoUbicacion($pdo, [
    'idArticulo' => $switch['id'], 'idOrigen' => $laboratorio['id'], 'idDestino' => $almacen['id'],
    'unidades' => [$switch['unidades'][0]], 'motivo' => 'Prueba', 'idUsuario' => $idUsuario
]));
$movibles = consultarUnidadesMovibles($pdo, $switch['id'], $laboratorio['id']);
comprobar('La unidad prestada aparece como no movible con su motivo',
    count(array_filter($movibles, fn($u) => !$u['movible'] && str_starts_with($u['motivo'], 'Prestada'))) === 1);
$pdo->prepare("UPDATE tbl_unidades_inventario SET eDisponibilidad = 'DISPONIBLE' WHERE idUnidadInventario = ?")->execute([$switch['unidades'][0]]);

$pdo->prepare("UPDATE tbl_unidades_inventario SET eDisponibilidad = 'NO_DISPONIBLE' WHERE idUnidadInventario = ?")->execute([$cables['unidades'][0]]);
$resumen = resumenContenidoUbicacion($pdo, $laboratorio['id']);
comprobar('El resumen distingue disponibles y no disponibles', $resumen['unidades'] === $resumen['disponibles'] + $resumen['prestadas'] + $resumen['noDisponibles']);
$resumenTotal = resumenContenidoUbicacion($pdo, $laboratorio['id'], true);
comprobar('El resumen con dependientes suma las unidades de la gaveta', $resumenTotal['unidades'] === $resumen['unidades'] + 4);

echo PHP_EOL . '== Corrección e historial inmutable ==' . PHP_EOL;

$correccion = corregirMovimientoUbicacion($pdo, $traslado['idMovimiento'], $idUsuario, 'Se trasladó por error');
comprobar('La corrección devuelve las 4 unidades al laboratorio',
    $correccion['tipo'] === 'CORRECCION' && contarUnidadesEn($pdo, $cables['id'], $gaveta['id']) === 0
    && contarUnidadesEn($pdo, $cables['id'], $laboratorio['id']) === 10);
esperarExcepcion('Un movimiento no puede corregirse dos veces', fn() => corregirMovimientoUbicacion($pdo, $traslado['idMovimiento'], $idUsuario, 'Otra vez'));
esperarExcepcion('Una corrección no puede corregirse', fn() => corregirMovimientoUbicacion($pdo, $correccion['idMovimiento'], $idUsuario, 'Otra vez'));
esperarError($pdo, 'El historial no se puede modificar', "UPDATE tbl_movimientos_ubicacion SET vMotivo = 'x' WHERE idMovimiento = {$traslado['idMovimiento']}");
esperarError($pdo, 'El historial no se puede eliminar', "DELETE FROM tbl_movimientos_ubicacion_detalle WHERE idMovimiento = {$traslado['idMovimiento']}");

echo PHP_EOL . '== Eliminación controlada ==' . PHP_EOL;

esperarExcepcion('No se elimina un laboratorio con unidades', fn() => darDeBajaUbicacion($pdo, $laboratorio['id']));
esperarExcepcion('No se elimina un almacén con cajas', fn() => darDeBajaUbicacion($pdo, $almacen['id']));
darDeBajaUbicacion($pdo, $caja['id']);
$cajaBaja = obtenerUbicacion($pdo, $caja['id']);
comprobar('Una caja vacía se da de baja sin borrar el registro', $cajaBaja && estadoUbicacion($cajaBaja) === 'BAJA');
$restaurada = guardarUbicacion($pdo, datosUbicacionPrueba('Caja 01', 'CAJA', $almacen['id']));
comprobar('Registrar de nuevo el mismo nombre restaura la caja con su código', $restaurada['restaurada'] && $restaurada['codigo'] === $caja['codigo']);

echo PHP_EOL . '== Concurrencia (dos conexiones) ==' . PHP_EOL;

$pdoB = conectarBasePruebas($nombreBase);
$pdoB->exec('SET SESSION innodb_lock_wait_timeout = 1');

$pdo->beginTransaction();
ejecutarMovimientoUbicacion($pdo, [
    'idArticulo' => $cables['id'], 'idOrigen' => $laboratorio['id'], 'idDestino' => $almacen['id'],
    'cantidad' => 10, 'motivo' => 'Usuario A', 'idUsuario' => $idUsuario
]);

$bloqueado = false;
try {
    ejecutarMovimientoUbicacion($pdoB, [
        'idArticulo' => $cables['id'], 'idOrigen' => $laboratorio['id'], 'idDestino' => $gaveta['id'],
        'cantidad' => 10, 'motivo' => 'Usuario B', 'idUsuario' => $idUsuario
    ]);
} catch (Throwable $e) {
    $bloqueado = true;
}
comprobar('Mientras A no confirma, B no puede tomar las mismas unidades', $bloqueado);
$pdo->commit();

esperarExcepcion('Después de confirmar A, B ya no encuentra las unidades en el origen', fn() => ejecutarMovimientoUbicacion($pdoB, [
    'idArticulo' => $cables['id'], 'idOrigen' => $laboratorio['id'], 'idDestino' => $gaveta['id'],
    'cantidad' => 10, 'motivo' => 'Usuario B', 'idUsuario' => $idUsuario
]));
comprobar('Las 10 unidades terminaron solo en el destino de A',
    contarUnidadesEn($pdo, $cables['id'], $almacen['id']) === 10 && contarUnidadesEn($pdo, $cables['id'], $gaveta['id']) === 0);

echo PHP_EOL . '== Códigos ==' . PHP_EOL;

comprobar('Se acepta el contenido del QR', normalizarCodigoUbicacion('LABCONTROL:UBI-000007') === 'UBI-000007');
comprobar('Se acepta el código escrito en minúsculas', normalizarCodigoUbicacion(' ubi-000007 ') === 'UBI-000007');
comprobar('Se rechaza una URL externa', normalizarCodigoUbicacion('https://ejemplo.com/UBI-000007') === null);
comprobar('Se rechaza un código incompleto', normalizarCodigoUbicacion('UBI-07') === null);
comprobar('Se rechaza texto con inyección', normalizarCodigoUbicacion("UBI-000007' OR 1=1") === null);

finalizarPruebas();

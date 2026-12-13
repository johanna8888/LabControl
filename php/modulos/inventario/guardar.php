<?php
require_once dirname(__DIR__, 2) . '/includes/config.php';
require_once dirname(__DIR__, 2) . '/includes/funciones.php';
require_once dirname(__DIR__, 2) . '/includes/autenticacion.php';
exigirAutenticacion();
require_once dirname(__DIR__, 2) . '/includes/conexion.php';
require_once dirname(__DIR__, 2) . '/includes/ubicaciones.php';

$esModoPopup = ($_POST['popup'] ?? '') === '1';
$sufijoPopup = $esModoPopup ? '&popup=1' : '';
$idUnidad = obtenerIdPost('idUnidad');

exigirPostConCsrf(
    'php/modulos/inventario/formulario.php?' . ($idUnidad ? 'id=' . $idUnidad : '') . $sufijoPopup
);

$nombre = trim($_POST['nombre'] ?? '');
$marcaModelo = trim($_POST['marcaModelo'] ?? '');
$tipoInventario = $_POST['tipoInventario'] ?? 'NO_CONTABLE';
$idUbicacion = obtenerIdPost('idUbicacion');
$motivoCambioUbicacion = trim((string)($_POST['motivoCambioUbicacion'] ?? ''));
$idUsuarioSesion = datosUsuarioSesion()['id'];
$idResponsable = obtenerIdPost('idResponsable');
$permitePrestamo = ($_POST['permitePrestamo'] ?? '1') === '1' ? 1 : 0;
$serie = trim($_POST['serie'] ?? '');
$numeroInventario = trim($_POST['numeroInventario'] ?? '');
$numeroResguardo = trim($_POST['numeroResguardo'] ?? '');
$observaciones = trim($_POST['observaciones'] ?? '');
$eliminarImagenes = array_values(array_unique(array_filter(array_map('intval', $_POST['eliminarImagenes'] ?? []))));
$cantidadUnidades = max(1, min(100, (int)($_POST['cantidadUnidades'] ?? 1)));
$seriesLote = array_values($_POST['serieLote'] ?? []);
$inventariosLote = array_values($_POST['numeroInventarioLote'] ?? []);
$resguardosLote = array_values($_POST['numeroResguardoLote'] ?? []);
$esRegistroLote = !$idUnidad && $tipoInventario === 'CONTABLE' && $cantidadUnidades > 1;


/* Validación previa para mostrar mensajes entendibles y evitar números repetidos. */
$numerosInventarioAValidar = [];

if ($esRegistroLote) {
    for ($indice = 0; $indice < $cantidadUnidades; $indice++) {
        $valor = trim((string)($inventariosLote[$indice] ?? ''));
        if ($valor !== '') {
            $numerosInventarioAValidar[] = $valor;
        }
    }

    if (count($numerosInventarioAValidar) !== count(array_unique($numerosInventarioAValidar))) {
        redireccionar(
            'php/modulos/inventario/formulario.php?tipo=error&mensaje='
            . urlencode('Hay números de inventario repetidos dentro del mismo lote. Corrígelos antes de guardar.')
            . $sufijoPopup
        );
    }
} elseif ($numeroInventario !== '') {
    $numerosInventarioAValidar[] = $numeroInventario;
}

foreach ($numerosInventarioAValidar as $numeroAValidar) {
    $sqlDuplicado = "
        SELECT unidad.idUnidadInventario, articulo.vNombre
        FROM tbl_unidades_inventario unidad
        INNER JOIN tbl_articulos articulo ON articulo.idArticulo = unidad.idArticulo
        WHERE unidad.vNumeroInventario = ?
          AND unidad.bActivo = 1
    ";
    $parametrosDuplicado = [$numeroAValidar];

    if ($idUnidad) {
        $sqlDuplicado .= " AND unidad.idUnidadInventario <> ?";
        $parametrosDuplicado[] = $idUnidad;
    }

    $sqlDuplicado .= " LIMIT 1";

    $consultaDuplicado = $conexion->prepare($sqlDuplicado);
    $consultaDuplicado->execute($parametrosDuplicado);
    $duplicado = $consultaDuplicado->fetch();

    if ($duplicado) {
        $mensajeDuplicado = 'El número de inventario "' . $numeroAValidar
            . '" ya está registrado en el artículo "' . $duplicado['vNombre']
            . '". Usa otro número o edita el registro existente.';

        redireccionar(
            'php/modulos/inventario/formulario.php?'
            . ($idUnidad ? 'id=' . $idUnidad . '&' : '')
            . 'tipo=error&mensaje=' . urlencode($mensajeDuplicado)
            . $sufijoPopup
        );
    }
}


if ($nombre === '' || !in_array($tipoInventario, ['CONTABLE','NO_CONTABLE'], true)) {
    redireccionar('php/modulos/inventario/formulario.php?tipo=error&mensaje='.urlencode('Datos inválidos').$sufijoPopup);
}

$conexion->beginTransaction();
try {
    if ($idUnidad) {
        $q=$conexion->prepare('SELECT idArticulo, idUbicacion FROM tbl_unidades_inventario WHERE idUnidadInventario=? FOR UPDATE');
        $q->execute([$idUnidad]); $actual=$q->fetch();
        if (!$actual) throw new RuntimeException('Artículo inexistente');
        $conexion->prepare('UPDATE tbl_articulos SET vNombre=?,vMarcaModelo=?,eTipoInventario=? WHERE idArticulo=?')
                 ->execute([$nombre,$marcaModelo?:null,$tipoInventario,$actual['idArticulo']]);
        $conexion->prepare('UPDATE tbl_unidades_inventario SET idResponsable=?,vNumeroSerie=?,vNumeroInventario=?,vNumeroResguardo=?,vObservaciones=?,bPermitePrestamo=? WHERE idUnidadInventario=?')
                 ->execute([$idResponsable,$serie?:null,$numeroInventario?:null,$numeroResguardo?:null,$observaciones?:null,$permitePrestamo,$idUnidad]);

        /* El cambio de ubicación se registra como movimiento en el historial. */
        $idUbicacionAnterior = $actual['idUbicacion'] !== null ? (int)$actual['idUbicacion'] : null;
        if ($idUbicacionAnterior !== $idUbicacion) {
            ejecutarMovimientoUbicacion($conexion, [
                'idArticulo' => (int)$actual['idArticulo'],
                'idOrigen'   => $idUbicacionAnterior,
                'idDestino'  => $idUbicacion,
                'unidades'   => [$idUnidad],
                'motivo'     => $motivoCambioUbicacion !== '' ? $motivoCambioUbicacion : 'Cambio de ubicación desde la edición del artículo',
                'idUsuario'  => $idUsuarioSesion
            ]);
        }
    } else {
        /*
         * Los artículos CONTABLES pueden registrarse por lote.
         * Todas las unidades del mismo producto comparten un solo registro en tbl_articulos
         * y conservan unidades internas separadas para préstamos, daños y trazabilidad.
         */
        if ($tipoInventario === 'CONTABLE') {
            $qArticulo = $conexion->prepare("
                SELECT idArticulo
                FROM tbl_articulos
                WHERE LOWER(TRIM(vNombre)) = LOWER(TRIM(?))
                  AND COALESCE(LOWER(TRIM(vMarcaModelo)), '') = COALESCE(LOWER(TRIM(?)), '')
                  AND eTipoInventario = 'CONTABLE'
                LIMIT 1
            ");
            $qArticulo->execute([$nombre, $marcaModelo ?: null]);
            $idArticulo = (int)($qArticulo->fetchColumn() ?: 0);

            if (!$idArticulo) {
                $conexion->prepare(
                    'INSERT INTO tbl_articulos(vNombre,vMarcaModelo,eTipoInventario) VALUES(?,?,?)'
                )->execute([$nombre,$marcaModelo?:null,$tipoInventario]);
                $idArticulo=(int)$conexion->lastInsertId();
            }

            $cantidadInsertar = $esRegistroLote ? $cantidadUnidades : 1;
            $insertarUnidad = $conexion->prepare("
                INSERT INTO tbl_unidades_inventario(
                    idArticulo,idUbicacion,idResponsable,idEstadoFisico,
                    vNumeroSerie,vNumeroInventario,vNumeroResguardo,
                    vObservaciones,bPermitePrestamo
                )
                VALUES(?,?,?,1,?,?,?,?,?)
            ");

            $idsUnidadesCreadas = [];

            for ($indice = 0; $indice < $cantidadInsertar; $indice++) {
                $serieUnidad = $esRegistroLote
                    ? trim((string)($seriesLote[$indice] ?? ''))
                    : $serie;

                $inventarioUnidad = $esRegistroLote
                    ? trim((string)($inventariosLote[$indice] ?? ''))
                    : $numeroInventario;

                $resguardoUnidad = $esRegistroLote
                    ? trim((string)($resguardosLote[$indice] ?? ''))
                    : $numeroResguardo;

                $insertarUnidad->execute([
                    $idArticulo,
                    null,
                    $idResponsable,
                    $serieUnidad !== '' ? $serieUnidad : null,
                    $inventarioUnidad !== '' ? $inventarioUnidad : null,
                    $resguardoUnidad !== '' ? $resguardoUnidad : null,
                    $observaciones !== '' ? $observaciones : null,
                    $permitePrestamo
                ]);

                $idsUnidadesCreadas[] = (int)$conexion->lastInsertId();
            }

            $idUnidad = $idsUnidadesCreadas[0];
        } else {
            /* NO_CONTABLE conserva el registro individual tradicional. */
            $conexion->prepare(
                'INSERT INTO tbl_articulos(vNombre,vMarcaModelo,eTipoInventario) VALUES(?,?,?)'
            )->execute([$nombre,$marcaModelo?:null,$tipoInventario]);

            $idArticulo=(int)$conexion->lastInsertId();

            $conexion->prepare("
                INSERT INTO tbl_unidades_inventario(
                    idArticulo,idUbicacion,idResponsable,idEstadoFisico,
                    vNumeroSerie,vNumeroInventario,vNumeroResguardo,
                    vObservaciones,bPermitePrestamo
                )
                VALUES(?,?,?,1,?,?,?,?,?)
            ")->execute([
                $idArticulo,
                null,
                $idResponsable,
                $serie?:null,
                $numeroInventario?:null,
                $numeroResguardo?:null,
                $observaciones?:null,
                $permitePrestamo
            ]);

            $idUnidad=(int)$conexion->lastInsertId();
            $idsUnidadesCreadas = [$idUnidad];
        }

        /* Las unidades nuevas se asocian a su ubicación mediante un movimiento. */
        if ($idUbicacion) {
            ejecutarMovimientoUbicacion($conexion, [
                'idArticulo' => $idArticulo,
                'idOrigen'   => null,
                'idDestino'  => $idUbicacion,
                'unidades'   => $idsUnidadesCreadas,
                'motivo'     => 'Registro del artículo',
                'idUsuario'  => $idUsuarioSesion
            ]);
        }
    }

    if ($eliminarImagenes) {
        $marcas=implode(',',array_fill(0,count($eliminarImagenes),'?'));
        $params=array_merge([$idUnidad],$eliminarImagenes);
        $q=$conexion->prepare("SELECT idImagenInventario,vRutaImagen FROM tbl_imagenes_inventario WHERE idUnidadInventario=? AND idImagenInventario IN ($marcas)");
        $q->execute($params); $borrar=$q->fetchAll();
        $conexion->prepare("DELETE FROM tbl_imagenes_inventario WHERE idUnidadInventario=? AND idImagenInventario IN ($marcas)")->execute($params);
        foreach($borrar as $img){ $abs=dirname(__DIR__,3).'/'.$img['vRutaImagen']; if(is_file($abs)) @unlink($abs); }
    }

    $q=$conexion->prepare('SELECT COUNT(*) FROM tbl_imagenes_inventario WHERE idUnidadInventario=?'); $q->execute([$idUnidad]);
    $existentes=(int)$q->fetchColumn();
    $nuevas=guardarMultiplesImagenes($_FILES['imagenes'] ?? [], dirname(__DIR__,3).'/uploads/articulos','uploads/articulos', 5);
    if ($existentes + count($nuevas) > 5) throw new RuntimeException('El artículo no puede tener más de 5 imágenes.');
    $ins=$conexion->prepare('INSERT INTO tbl_imagenes_inventario(idUnidadInventario,vRutaImagen,iOrden) VALUES(?,?,?)');
    foreach($nuevas as $i=>$ruta) $ins->execute([$idUnidad,$ruta,$existentes+$i+1]);

    // Mantener vRutaImagen para compatibilidad con código anterior.
    $q=$conexion->prepare('SELECT vRutaImagen FROM tbl_imagenes_inventario WHERE idUnidadInventario=? ORDER BY iOrden,idImagenInventario LIMIT 1');
    $q->execute([$idUnidad]); $principal=$q->fetchColumn() ?: null;
    $conexion->prepare('UPDATE tbl_unidades_inventario SET vRutaImagen=? WHERE idUnidadInventario=?')->execute([$principal,$idUnidad]);

    $conexion->commit();
    $accion = obtenerIdPost('idUnidad') ? 'actualizado' : 'agregado';

    if ($esRegistroLote) {
        $mensajeExito = "Se registraron {$cantidadUnidades} unidades de {$nombre} correctamente.";
        redireccionar(
            'php/modulos/inventario/contable.php?mensaje=' . urlencode($mensajeExito)
        );
    }

    redireccionar(
        'php/modulos/inventario/detalle.php?idUnidad='
        . $idUnidad
        . $sufijoPopup
        . '&mensaje='
        . urlencode("Artículo {$nombre} {$accion} correctamente")
    );
} catch(Throwable $e) {
    if ($conexion->inTransaction()) {
        $conexion->rollBack();
    }

    if (
        $e instanceof PDOException
        && (string)$e->getCode() === '23000'
        && str_contains($e->getMessage(), 'uq_numero_inventario')
    ) {
        $mensajeError = 'Ese número de inventario ya está registrado. Cada unidad debe tener un número de inventario único.';
    } else {
        $mensajeError = mensajeErrorSeguro($e, 'No fue posible guardar el artículo.');
    }

    /* En un alta fallida no existe la unidad: se vuelve al formulario vacío. */
    $idUnidadEditada = obtenerIdPost('idUnidad');
    $ruta = 'php/modulos/inventario/formulario.php?'
        . ($idUnidadEditada ? 'id=' . $idUnidadEditada . '&' : '')
        . 'tipo=error&mensaje=' . urlencode($mensajeError)
        . $sufijoPopup;

    redireccionar($ruta);
}

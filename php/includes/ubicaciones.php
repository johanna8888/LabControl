<?php
/**
 * Lógica de ubicaciones de LabControl: jerarquía, contenido, traslados e
 * historial de movimientos.
 *
 * Reglas principales:
 * - Laboratorio, Aula y Almacén son ubicaciones principales (sin superior).
 * - Una Gaveta pertenece a un Laboratorio; una Caja a un Laboratorio o Almacén.
 * - Cada unidad física tiene, como máximo, una ubicación a la vez.
 * - Todo cambio de ubicación de una unidad se registra en el historial.
 *
 * La base de datos repite estas reglas mediante CHECK y triggers; aquí se
 * validan antes para mostrar mensajes claros al usuario.
 */

const TIPOS_UBICACION = [
    'LABORATORIO' => 'Laboratorio',
    'AULA'        => 'Aula',
    'ALMACEN'     => 'Almacén',
    'GAVETA'      => 'Gaveta',
    'CAJA'        => 'Caja'
];

const TIPOS_UBICACION_PRINCIPAL = ['LABORATORIO', 'AULA', 'ALMACEN'];

/* Tipos de ubicación superior permitidos para cada tipo dependiente. */
const SUPERIORES_PERMITIDAS = [
    'GAVETA' => ['LABORATORIO'],
    'CAJA'   => ['LABORATORIO', 'ALMACEN']
];

const PREFIJO_QR_UBICACION = 'LABCONTROL:';

function nombreTipoUbicacion(?string $tipo): string
{
    return TIPOS_UBICACION[$tipo ?? ''] ?? '—';
}

function esTipoPrincipal(string $tipo): bool
{
    return in_array($tipo, TIPOS_UBICACION_PRINCIPAL, true);
}

/**
 * Nombre completo para mostrar: "Laboratorio L1 / Gaveta 01".
 */
function rutaUbicacion(?string $nombre, ?string $nombreSuperior = null): string
{
    if ($nombre === null || $nombre === '') {
        return '';
    }

    return $nombreSuperior ? $nombreSuperior . ' / ' . $nombre : $nombre;
}

/**
 * Acepta "UBI-000001", "ubi-000001" o el contenido del QR
 * "LABCONTROL:UBI-000001". Devuelve el código normalizado o null.
 */
function normalizarCodigoUbicacion(string $texto): ?string
{
    $texto = strtoupper(trim($texto));

    if (str_starts_with($texto, PREFIJO_QR_UBICACION)) {
        $texto = substr($texto, strlen(PREFIJO_QR_UBICACION));
    }

    return preg_match('/^UBI-\d{6}$/', $texto) ? $texto : null;
}

function contenidoQrUbicacion(string $codigo): string
{
    // URL configurable para etiquetas permanentes; si no existe, usa el acceso actual.
    $base = rtrim(trim((string)(getenv('LABCONTROL_QR_BASE_URL') ?: '')), '/');
    if ($base === '') {
        $host = (string)($_SERVER['HTTP_HOST'] ?? 'localhost');
        if (!preg_match('/^(?:[a-zA-Z0-9.-]+|\[[0-9a-fA-F:]+\])(?::[0-9]+)?$/D', $host)) {
            $host = 'localhost';
        }
        $esHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
        $base = ($esHttps ? 'https://' : 'http://') . $host . rtrim(construirUrl(''), '/');
    }
    return $base . '/php/modulos/inventario/consulta_qr.php?codigo=' . rawurlencode($codigo);
}

/**
 * Estado legible de una ubicación a partir de sus columnas.
 */
function estadoUbicacion(array $ubicacion): string
{
    if (!empty($ubicacion['dtFechaBaja'])) {
        return 'BAJA';
    }

    return (int)$ubicacion['bActivo'] === 1 ? 'ACTIVA' : 'INACTIVA';
}

/**
 * Obtiene una ubicación con el nombre de su superior.
 */
function obtenerUbicacion(PDO $conexion, int $idUbicacion, bool $bloquear = false): ?array
{
    $consulta = $conexion->prepare("
        SELECT
            ubicacion.*,
            superior.vNombreUbicacion AS vNombreSuperior,
            superior.vCodigoUbicacion AS vCodigoSuperior,
            superior.eTipoUbicacion   AS eTipoSuperior,
            superior.bActivo          AS bActivoSuperior
        FROM tbl_ubicaciones ubicacion
        LEFT JOIN tbl_ubicaciones superior ON superior.idUbicacion = ubicacion.idUbicacionPadre
        WHERE ubicacion.idUbicacion = ?
        " . ($bloquear ? 'FOR UPDATE' : '')
    );
    $consulta->execute([$idUbicacion]);

    return $consulta->fetch() ?: null;
}

function obtenerUbicacionPorCodigo(PDO $conexion, string $codigo): ?array
{
    $consulta = $conexion->prepare('SELECT idUbicacion FROM tbl_ubicaciones WHERE vCodigoUbicacion = ? LIMIT 1');
    $consulta->execute([$codigo]);
    $idUbicacion = $consulta->fetchColumn();

    return $idUbicacion ? obtenerUbicacion($conexion, (int)$idUbicacion) : null;
}

/**
 * Lista de ubicaciones para selects, ordenada por ubicación principal y
 * con sus dependientes a continuación. Excluye las dadas de baja.
 */
function consultarUbicacionesParaSelect(PDO $conexion, bool $soloActivas = true): array
{
    $condicion = $soloActivas ? 'AND ubicacion.bActivo = 1' : '';

    return $conexion->query("
        SELECT
            ubicacion.idUbicacion,
            ubicacion.vCodigoUbicacion,
            ubicacion.vNombreUbicacion,
            ubicacion.eTipoUbicacion,
            ubicacion.idUbicacionPadre,
            ubicacion.bActivo,
            superior.vNombreUbicacion AS vNombreSuperior
        FROM tbl_ubicaciones ubicacion
        LEFT JOIN tbl_ubicaciones superior ON superior.idUbicacion = ubicacion.idUbicacionPadre
        WHERE ubicacion.dtFechaBaja IS NULL {$condicion}
        ORDER BY
            COALESCE(superior.vNombreUbicacion, ubicacion.vNombreUbicacion),
            ubicacion.idUbicacionPadre IS NOT NULL,
            ubicacion.vNombreUbicacion
    ")->fetchAll();
}

/**
 * Genera las opciones de un <select> agrupadas por ubicación principal.
 * $excluir permite omitir una ubicación (por ejemplo, el origen de un traslado).
 * Con $incluirGrupo, cada grupo empieza con la opción "pID", que representa la
 * ubicación principal junto con sus gavetas y cajas (para filtros).
 */
function renderizarOpcionesUbicacion(
    array $ubicaciones,
    int|string|null $seleccionada = null,
    ?int $excluir = null,
    bool $incluirGrupo = false
): string {
    $html = '';
    $grupoAbierto = false;
    $seleccionada = $seleccionada === null ? null : (string)$seleccionada;

    foreach ($ubicaciones as $ubicacion) {
        $id = (int)$ubicacion['idUbicacion'];
        $esPrincipal = $ubicacion['idUbicacionPadre'] === null;
        $sufijoInactiva = (int)($ubicacion['bActivo'] ?? 1) === 1 ? '' : ' (inactiva)';

        if ($esPrincipal) {
            if ($grupoAbierto) {
                $html .= '</optgroup>';
            }
            $html .= '<optgroup label="' . escaparTexto($ubicacion['vNombreUbicacion']
                . ' (' . nombreTipoUbicacion($ubicacion['eTipoUbicacion']) . ')') . '">';
            $grupoAbierto = true;

            if ($incluirGrupo) {
                $valorGrupo = 'p' . $id;
                $html .= '<option value="' . $valorGrupo . '"' . ($valorGrupo === $seleccionada ? ' selected' : '') . '>'
                    . escaparTexto('Todo ' . $ubicacion['vNombreUbicacion'] . ' (incluye gavetas y cajas)') . '</option>';
            }
        }

        if ($id === $excluir) {
            continue;
        }

        $texto = $esPrincipal
            ? $ubicacion['vNombreUbicacion'] . ' — directamente'
            : rutaUbicacion($ubicacion['vNombreUbicacion'], $ubicacion['vNombreSuperior']);

        $html .= '<option value="' . $id . '"' . ((string)$id === $seleccionada ? ' selected' : '') . '>'
            . escaparTexto($texto . ' · ' . $ubicacion['vCodigoUbicacion'] . $sufijoInactiva) . '</option>';
    }

    return $grupoAbierto ? $html . '</optgroup>' : $html;
}

/**
 * Campos "Ubicación" y "Tipo de ubicación" de los filtros del inventario.
 */
function renderizarFiltrosUbicacionInventario(PDO $conexion, array $filtros, string $prefijoId): string
{
    $ubicaciones = consultarUbicacionesParaSelect($conexion, false);
    $html = '<div class="campo"><label for="' . $prefijoId . 'Ubicacion">Ubicación</label>'
        . '<select id="' . $prefijoId . 'Ubicacion" name="ubicacion">'
        . '<option value="">Todas</option>'
        . '<option value="sin"' . (($filtros['ubicacion'] ?? '') === 'sin' ? ' selected' : '') . '>Sin ubicación</option>'
        . renderizarOpcionesUbicacion($ubicaciones, ($filtros['ubicacion'] ?? '') ?: null, null, true)
        . '</select></div>';

    $html .= '<div class="campo"><label for="' . $prefijoId . 'TipoUbicacion">Tipo de ubicación</label>'
        . '<select id="' . $prefijoId . 'TipoUbicacion" name="tipoUbicacion"><option value="">Todos</option>';
    foreach (TIPOS_UBICACION as $clave => $nombre) {
        $html .= '<option value="' . $clave . '"' . (($filtros['tipoUbicacion'] ?? '') === $clave ? ' selected' : '') . '>'
            . escaparTexto($nombre) . '</option>';
    }

    return $html . '</select></div>';
}

/**
 * Texto de ubicación para los listados: "Laboratorio L1 / Gaveta 01".
 */
function textoUbicacionListado(array $fila): string
{
    $ruta = rutaUbicacion($fila['vNombreUbicacion'] ?? null, $fila['vNombreSuperiorUbicacion'] ?? null) ?: 'Sin ubicación';
    return $ruta . (!empty($fila['vNombreCaja']) ? ' / ' . $fila['vNombreCaja'] : '');
}

/**
 * Submenú de la sección Ubicaciones: solo sus dos vistas.
 */
function renderizarSubmenuUbicaciones(string $activo): string
{
    $opciones = [
        'ubicaciones' => ['php/modulos/inventario/ubicaciones.php', 'Ubicaciones registradas'],
        'historial'   => ['php/modulos/inventario/historial_movimientos.php', 'Historial de movimientos']
    ];

    $html = '<nav class="submenu-modulo" aria-label="Opciones de ubicaciones">';
    foreach ($opciones as $clave => [$ruta, $texto]) {
        $html .= '<a' . ($clave === $activo ? ' class="activo" aria-current="page"' : '') . ' href="'
            . escaparTexto(construirUrl($ruta)) . '">' . escaparTexto($texto) . '</a>';
    }

    return $html . '</nav>';
}

/**
 * Valida los datos de una ubicación antes de guardarla.
 * Lanza RuntimeException con un mensaje claro si algo no es correcto.
 */
function validarDatosUbicacion(PDO $conexion, array $datos, ?array $actual = null): void
{
    $nombre = $datos['nombre'];
    $tipo = $datos['tipo'];
    $idSuperior = $datos['idSuperior'];

    if (mb_strlen($nombre) < 2 || mb_strlen($nombre) > 120) {
        throw new RuntimeException('El nombre de la ubicación debe tener entre 2 y 120 caracteres.');
    }

    if (!isset(TIPOS_UBICACION[$tipo])) {
        throw new RuntimeException('Selecciona un tipo de ubicación válido.');
    }

    if (mb_strlen($datos['descripcion']) > 255) {
        throw new RuntimeException('La descripción de la posición no debe superar 255 caracteres.');
    }

    if (esTipoPrincipal($tipo)) {
        if ($idSuperior !== null) {
            throw new RuntimeException(nombreTipoUbicacion($tipo) . ' es una ubicación principal y no lleva ubicación superior.');
        }
    } else {
        if ($idSuperior === null) {
            throw new RuntimeException('Indica en qué ubicación se encuentra la ' . mb_strtolower(nombreTipoUbicacion($tipo)) . '.');
        }

        if ($actual && $idSuperior === (int)$actual['idUbicacion']) {
            throw new RuntimeException('Una ubicación no puede ser su propia ubicación superior.');
        }

        $superior = obtenerUbicacion($conexion, $idSuperior, true);

        if (!$superior || !empty($superior['dtFechaBaja'])) {
            throw new RuntimeException('La ubicación superior seleccionada no existe.');
        }

        if ((int)$superior['bActivo'] !== 1) {
            throw new RuntimeException('La ubicación superior seleccionada está inactiva.');
        }

        if (!in_array($superior['eTipoUbicacion'], SUPERIORES_PERMITIDAS[$tipo], true)) {
            $permitidas = array_map('nombreTipoUbicacion', SUPERIORES_PERMITIDAS[$tipo]);
            throw new RuntimeException(
                'Una ' . mb_strtolower(nombreTipoUbicacion($tipo)) . ' solo puede ubicarse en: '
                . mb_strtolower(implode(' o ', $permitidas)) . '.'
            );
        }
    }

    if ($actual) {
        $consulta = $conexion->prepare("
            SELECT eTipoUbicacion
            FROM tbl_ubicaciones
            WHERE idUbicacionPadre = ? AND dtFechaBaja IS NULL
        ");
        $consulta->execute([(int)$actual['idUbicacion']]);
        $tiposDependientes = array_unique($consulta->fetchAll(PDO::FETCH_COLUMN));

        if ($tiposDependientes && !esTipoPrincipal($tipo)) {
            throw new RuntimeException(
                'Esta ubicación tiene ubicaciones dependientes; no puede convertirse en '
                . mb_strtolower(nombreTipoUbicacion($tipo)) . '.'
            );
        }

        foreach ($tiposDependientes as $tipoDependiente) {
            if (!in_array($tipo, SUPERIORES_PERMITIDAS[$tipoDependiente] ?? [], true)) {
                throw new RuntimeException(
                    'Esta ubicación contiene ' . mb_strtolower(nombreTipoUbicacion($tipoDependiente))
                    . 's, que no pueden pertenecer a un(a) ' . mb_strtolower(nombreTipoUbicacion($tipo)) . '.'
                );
            }
        }

        if (!$datos['activa'] && (int)$actual['bActivo'] === 1) {
            $consulta = $conexion->prepare("
                SELECT COUNT(*) FROM tbl_ubicaciones
                WHERE idUbicacionPadre = ? AND bActivo = 1 AND dtFechaBaja IS NULL
            ");
            $consulta->execute([(int)$actual['idUbicacion']]);

            if ((int)$consulta->fetchColumn() > 0) {
                throw new RuntimeException('Primero desactiva las ubicaciones que dependen de esta.');
            }
        }
    }

    /* Nombre único dentro de la misma ubicación superior. */
    $consulta = $conexion->prepare("
        SELECT idUbicacion, dtFechaBaja
        FROM tbl_ubicaciones
        WHERE iClavePadre = ?
          AND LOWER(TRIM(vNombreUbicacion)) = LOWER(TRIM(?))
          AND idUbicacion <> ?
        LIMIT 1
    ");
    $consulta->execute([$idSuperior ?? 0, $nombre, $actual ? (int)$actual['idUbicacion'] : 0]);
    $repetida = $consulta->fetch();

    if ($repetida && ($actual || empty($repetida['dtFechaBaja']))) {
        throw new RuntimeException(
            $idSuperior
                ? 'Ya existe una ubicación con ese nombre dentro de la misma ubicación superior.'
                : 'Ya existe una ubicación principal con ese nombre.'
        );
    }
}

/**
 * Lee y normaliza los campos de ubicación enviados por los formularios.
 * Si no se envía el tipo (alta rápida antigua), se asume Laboratorio.
 */
function leerDatosUbicacionDesdePost(): array
{
    $tipo = strtoupper(trim((string)($_POST['tipo'] ?? 'LABORATORIO')));
    $idSuperior = filter_var($_POST['idSuperior'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

    return [
        'nombre'      => preg_replace('/\s+/u', ' ', trim((string)($_POST['nombre'] ?? ''))),
        'tipo'        => $tipo,
        'idSuperior'  => esTipoPrincipal($tipo) ? null : ($idSuperior ?: null),
        'descripcion' => trim((string)($_POST['descripcion'] ?? '')),
        'activa'      => ($_POST['activa'] ?? '1') !== '0',
        'quitarFoto'  => ($_POST['quitarFoto'] ?? '') === '1'
    ];
}

/**
 * Procesa la petición AJAX de alta o modificación de una ubicación y
 * responde en JSON. La usan guardar_ubicacion.php y actualizar_ubicacion.php.
 */
function responderGuardadoUbicacion(PDO $conexion, ?int $idUbicacion): never
{
    header('Content-Type: application/json; charset=utf-8');
    exigirPostConCsrf('', true);

    $datos = leerDatosUbicacionDesdePost();
    $rutaFotoNueva = null;

    try {
        $rutaFotoNueva = guardarImagen(
            $_FILES['foto'] ?? [],
            dirname(__DIR__, 2) . '/uploads/ubicaciones',
            'uploads/ubicaciones'
        );
        $datos['rutaFoto'] = $rutaFotoNueva;

        $resultado = guardarUbicacion($conexion, $datos, $idUbicacion);

        if ($idUbicacion) {
            $mensaje = 'Ubicación actualizada correctamente.';
        } elseif ($resultado['restaurada']) {
            $mensaje = 'Se restauró la ubicación eliminada con ese nombre; conserva su código ' . $resultado['codigo'] . '.';
        } else {
            $mensaje = 'Ubicación registrada con el código ' . $resultado['codigo'] . '.';
        }

        echo json_encode(['exito' => true, 'mensaje' => $mensaje] + $resultado, JSON_UNESCAPED_UNICODE);
    } catch (Throwable $error) {
        eliminarArchivoSubido($rutaFotoNueva);
        echo json_encode([
            'exito'   => false,
            'mensaje' => mensajeErrorSeguro($error, 'No fue posible guardar la ubicación.')
        ], JSON_UNESCAPED_UNICODE);
    }
    exit;
}

/**
 * Registra o actualiza una ubicación. Devuelve el resultado con su id,
 * código y si se restauró una ubicación dada de baja con el mismo nombre.
 *
 * $datos: nombre, tipo, idSuperior, descripcion, activa, rutaFoto (opcional),
 *         quitarFoto (bool).
 */
function guardarUbicacion(PDO $conexion, array $datos, ?int $idUbicacion = null): array
{
    $propiaTransaccion = !$conexion->inTransaction();
    if ($propiaTransaccion) {
        $conexion->beginTransaction();
    }

    try {
        $actual = null;

        if ($idUbicacion) {
            $actual = obtenerUbicacion($conexion, $idUbicacion, true);
            if (!$actual || !empty($actual['dtFechaBaja'])) {
                throw new RuntimeException('La ubicación que intentas modificar ya no existe.');
            }
        }

        validarDatosUbicacion($conexion, $datos, $actual);

        $descripcion = $datos['descripcion'] !== '' ? $datos['descripcion'] : null;
        $restaurada = false;

        if ($actual) {
            $rutaFoto = $actual['vRutaFoto'];
            if (!empty($datos['quitarFoto'])) {
                $rutaFoto = null;
            }
            if (!empty($datos['rutaFoto'])) {
                $rutaFoto = $datos['rutaFoto'];
            }

            $conexion->prepare("
                UPDATE tbl_ubicaciones
                SET vNombreUbicacion = ?, eTipoUbicacion = ?, idUbicacionPadre = ?,
                    vDescripcionPosicion = ?, vRutaFoto = ?, bActivo = ?
                WHERE idUbicacion = ?
            ")->execute([
                $datos['nombre'], $datos['tipo'], $datos['idSuperior'],
                $descripcion, $rutaFoto, $datos['activa'] ? 1 : 0, $idUbicacion
            ]);

            $fotoAnterior = $rutaFoto !== $actual['vRutaFoto'] ? $actual['vRutaFoto'] : null;
        } else {
            /* Si existe una ubicación dada de baja con el mismo nombre en el
               mismo lugar, se restaura y conserva su código (y su QR). */
            $consulta = $conexion->prepare("
                SELECT idUbicacion FROM tbl_ubicaciones
                WHERE iClavePadre = ? AND LOWER(TRIM(vNombreUbicacion)) = LOWER(TRIM(?))
                  AND dtFechaBaja IS NOT NULL
                LIMIT 1 FOR UPDATE
            ");
            $consulta->execute([$datos['idSuperior'] ?? 0, $datos['nombre']]);
            $idDadaDeBaja = $consulta->fetchColumn();

            if ($idDadaDeBaja) {
                $idUbicacion = (int)$idDadaDeBaja;
                $restaurada = true;
                $conexion->prepare("
                    UPDATE tbl_ubicaciones
                    SET vNombreUbicacion = ?, eTipoUbicacion = ?, vDescripcionPosicion = ?,
                        vRutaFoto = COALESCE(?, vRutaFoto), bActivo = 1, dtFechaBaja = NULL
                    WHERE idUbicacion = ?
                ")->execute([$datos['nombre'], $datos['tipo'], $descripcion, $datos['rutaFoto'] ?? null, $idUbicacion]);
            } else {
                /* El código permanente lo asigna el trigger de la base de datos. */
                $conexion->prepare("
                    INSERT INTO tbl_ubicaciones (
                        vNombreUbicacion, eTipoUbicacion, idUbicacionPadre,
                        vDescripcionPosicion, vRutaFoto, bActivo
                    ) VALUES (?, ?, ?, ?, ?, 1)
                ")->execute([
                    $datos['nombre'], $datos['tipo'], $datos['idSuperior'],
                    $descripcion, $datos['rutaFoto'] ?? null
                ]);
                $idUbicacion = (int)$conexion->lastInsertId();
            }

            $fotoAnterior = null;
        }

        $guardada = obtenerUbicacion($conexion, $idUbicacion);

        if ($propiaTransaccion) {
            $conexion->commit();
        }

        if ($fotoAnterior) {
            eliminarArchivoSubido($fotoAnterior);
        }

        return [
            'id'         => $idUbicacion,
            'codigo'     => $guardada['vCodigoUbicacion'],
            'nombre'     => $guardada['vNombreUbicacion'],
            'tipo'       => $guardada['eTipoUbicacion'],
            'idSuperior' => $guardada['idUbicacionPadre'] !== null ? (int)$guardada['idUbicacionPadre'] : null,
            'ruta'       => rutaUbicacion($guardada['vNombreUbicacion'], $guardada['vNombreSuperior']),
            'restaurada' => $restaurada
        ];
    } catch (Throwable $error) {
        if ($propiaTransaccion && $conexion->inTransaction()) {
            $conexion->rollBack();
        }
        throw $error;
    }
}

/**
 * Elimina un archivo de uploads/ a partir de su ruta relativa guardada.
 */
function eliminarArchivoSubido(?string $rutaRelativa): void
{
    if (!$rutaRelativa || !str_starts_with($rutaRelativa, 'uploads/')) {
        return;
    }

    $rutaAbsoluta = dirname(__DIR__, 2) . '/' . $rutaRelativa;
    $carpetaUploads = realpath(dirname(__DIR__, 2) . '/uploads');
    $rutaReal = realpath($rutaAbsoluta);

    if ($rutaReal && $carpetaUploads && str_starts_with($rutaReal, $carpetaUploads) && is_file($rutaReal)) {
        @unlink($rutaReal);
    }
}

/**
 * Baja lógica controlada: solo si no tiene unidades ni dependientes.
 * Conserva el registro, su código y su historial.
 */
function darDeBajaUbicacion(PDO $conexion, int $idUbicacion): array
{
    $conexion->beginTransaction();

    try {
        $ubicacion = obtenerUbicacion($conexion, $idUbicacion, true);

        if (!$ubicacion || !empty($ubicacion['dtFechaBaja'])) {
            throw new RuntimeException('La ubicación ya no existe.');
        }

        $consulta = $conexion->prepare("
            SELECT COUNT(*) FROM tbl_unidades_inventario
            WHERE idUbicacion = ? AND bActivo = 1
        ");
        $consulta->execute([$idUbicacion]);
        $unidades = (int)$consulta->fetchColumn();

        if ($unidades > 0) {
            throw new RuntimeException(
                "No se puede eliminar \"{$ubicacion['vNombreUbicacion']}\": tiene {$unidades} unidad(es) asignada(s). "
                . 'Usa "Ver contenido" → "Trasladar" para moverlas a otra ubicación y vuelve a intentarlo.'
            );
        }

        $consulta = $conexion->prepare("
            SELECT vNombreUbicacion FROM tbl_ubicaciones
            WHERE idUbicacionPadre = ? AND dtFechaBaja IS NULL
            ORDER BY vNombreUbicacion
        ");
        $consulta->execute([$idUbicacion]);
        $dependientes = $consulta->fetchAll(PDO::FETCH_COLUMN);

        if ($dependientes) {
            throw new RuntimeException(
                "No se puede eliminar \"{$ubicacion['vNombreUbicacion']}\": contiene "
                . count($dependientes) . ' ubicación(es) dependiente(s) (' . implode(', ', array_slice($dependientes, 0, 5))
                . (count($dependientes) > 5 ? '…' : '') . '). Elimínalas o cámbialas de ubicación superior primero.'
            );
        }

        $conexion->prepare("
            UPDATE tbl_ubicaciones SET bActivo = 0, dtFechaBaja = NOW() WHERE idUbicacion = ?
        ")->execute([$idUbicacion]);

        $conexion->commit();

        return $ubicacion;
    } catch (Throwable $error) {
        if ($conexion->inTransaction()) {
            $conexion->rollBack();
        }
        throw $error;
    }
}

/**
 * Totales de una ubicación. Si $incluirDependientes es verdadero, también
 * cuenta lo que hay en sus gavetas y cajas.
 */
function resumenContenidoUbicacion(PDO $conexion, int $idUbicacion, bool $incluirDependientes = false): array
{
    $filtro = $incluirDependientes
        ? '(unidad.idUbicacion = ? OR ubicacion.idUbicacionPadre = ?)'
        : 'unidad.idUbicacion = ?';
    $parametros = $incluirDependientes ? [$idUbicacion, $idUbicacion] : [$idUbicacion];

    $consulta = $conexion->prepare("
        SELECT
            COUNT(DISTINCT unidad.idArticulo)                        AS articulos,
            COUNT(unidad.idUnidadInventario)                         AS unidades,
            COALESCE(SUM(unidad.eDisponibilidad = 'DISPONIBLE'), 0)    AS disponibles,
            COALESCE(SUM(unidad.eDisponibilidad = 'PRESTADO'), 0)      AS prestadas,
            COALESCE(SUM(unidad.eDisponibilidad = 'NO_DISPONIBLE'), 0) AS noDisponibles
        FROM tbl_unidades_inventario unidad
        INNER JOIN tbl_articulos articulo ON articulo.idArticulo = unidad.idArticulo
        INNER JOIN tbl_ubicaciones ubicacion ON ubicacion.idUbicacion = unidad.idUbicacion
        WHERE unidad.bActivo = 1 AND articulo.bActivo = 1 AND {$filtro}
    ");
    $consulta->execute($parametros);

    return array_map('intval', $consulta->fetch());
}

/**
 * Artículos de una ubicación con sus cantidades por disponibilidad.
 */
function consultarArticulosDeUbicacion(PDO $conexion, int $idUbicacion): array
{
    $consulta = $conexion->prepare("
        SELECT
            articulo.idArticulo,
            articulo.vNombre,
            articulo.vMarcaModelo,
            articulo.eTipoInventario,
            MAX(unidad.vNumeroSerie) AS serieGrupo,
            GROUP_CONCAT(DISTINCT articuloCaja.vNombre ORDER BY articuloCaja.vNombre SEPARATOR ' · ') AS nombresCajas,
            SUM(articuloCaja.idArticulo IS NULL) AS sinCaja,
            COUNT(*)                                   AS total,
            SUM(unidad.eDisponibilidad = 'DISPONIBLE')    AS disponibles,
            SUM(unidad.eDisponibilidad = 'PRESTADO')      AS prestadas,
            SUM(unidad.eDisponibilidad = 'NO_DISPONIBLE') AS noDisponibles,
            MIN(unidad.idUnidadInventario)             AS idPrimeraUnidad
        FROM tbl_unidades_inventario unidad
        INNER JOIN tbl_articulos articulo ON articulo.idArticulo = unidad.idArticulo
        LEFT JOIN tbl_componentes_unidad componenteCaja ON componenteCaja.idUnidadHija = unidad.idUnidadInventario
        LEFT JOIN tbl_unidades_inventario unidadCaja ON unidadCaja.idUnidadInventario = componenteCaja.idUnidadPadre AND unidadCaja.bActivo = 1
        LEFT JOIN tbl_articulos articuloCaja ON articuloCaja.idArticulo = unidadCaja.idArticulo AND articuloCaja.bActivo = 1
        WHERE unidad.idUbicacion = ? AND unidad.bActivo = 1 AND articulo.bActivo = 1
        GROUP BY articulo.idArticulo, articulo.vNombre, articulo.vMarcaModelo, articulo.eTipoInventario,
                 CASE WHEN articulo.eTipoInventario = 'CONTABLE' THEN 0 ELSE unidad.idUnidadInventario END
        ORDER BY articulo.vNombre, articulo.vMarcaModelo
    ");
    $consulta->execute([$idUbicacion]);

    return $consulta->fetchAll();
}

/**
 * Ubicaciones que dependen de otra, con su número de unidades.
 */
function consultarDependientesUbicacion(PDO $conexion, int $idUbicacion): array
{
    $consulta = $conexion->prepare("
        SELECT
            ubicacion.idUbicacion,
            ubicacion.vCodigoUbicacion,
            ubicacion.vNombreUbicacion,
            ubicacion.eTipoUbicacion,
            ubicacion.vDescripcionPosicion,
            ubicacion.bActivo,
            COUNT(unidad.idUnidadInventario) AS unidades
        FROM tbl_ubicaciones ubicacion
        LEFT JOIN tbl_unidades_inventario unidad
            ON unidad.idUbicacion = ubicacion.idUbicacion AND unidad.bActivo = 1
        WHERE ubicacion.idUbicacionPadre = ? AND ubicacion.dtFechaBaja IS NULL
        GROUP BY ubicacion.idUbicacion
        ORDER BY ubicacion.eTipoUbicacion DESC, ubicacion.vNombreUbicacion
    ");
    $consulta->execute([$idUbicacion]);

    return $consulta->fetchAll();
}

/**
 * Distribución de un artículo entre ubicaciones (incluye "Sin ubicación").
 */
function consultarDistribucionArticulo(PDO $conexion, int $idArticulo): array
{
    $consulta = $conexion->prepare("
        SELECT
            ubicacion.idUbicacion,
            ubicacion.vCodigoUbicacion,
            ubicacion.vNombreUbicacion,
            superior.vNombreUbicacion AS vNombreSuperior,
            COUNT(*)                                   AS total,
            SUM(unidad.eDisponibilidad = 'DISPONIBLE')    AS disponibles,
            SUM(unidad.eDisponibilidad = 'PRESTADO')      AS prestadas,
            SUM(unidad.eDisponibilidad = 'NO_DISPONIBLE') AS noDisponibles
        FROM tbl_unidades_inventario unidad
        LEFT JOIN tbl_ubicaciones ubicacion ON ubicacion.idUbicacion = unidad.idUbicacion
        LEFT JOIN tbl_ubicaciones superior ON superior.idUbicacion = ubicacion.idUbicacionPadre
        WHERE unidad.idArticulo = ? AND unidad.bActivo = 1
        GROUP BY ubicacion.idUbicacion, ubicacion.vCodigoUbicacion, ubicacion.vNombreUbicacion, superior.vNombreUbicacion
        ORDER BY ubicacion.idUbicacion IS NULL, COALESCE(superior.vNombreUbicacion, ubicacion.vNombreUbicacion), ubicacion.vNombreUbicacion
    ");
    $consulta->execute([$idArticulo]);

    return $consulta->fetchAll();
}

/**
 * Unidades de un artículo en un origen (null = sin ubicación), indicando
 * si pueden trasladarse y por qué no, cuando corresponda.
 */
function consultarUnidadesMovibles(PDO $conexion, int $idArticulo, ?int $idOrigen): array
{
    $consulta = $conexion->prepare("
        SELECT
            unidad.idUnidadInventario,
            articulo.eTipoInventario,
            unidad.vNumeroSerie,
            unidad.vNumeroInventario,
            unidad.vNumeroResguardo,
            unidad.eDisponibilidad,
            estado.vNombreEstado,
            prestamo.vNombrePersona AS prestadoA
        FROM tbl_unidades_inventario unidad
        INNER JOIN tbl_articulos articulo ON articulo.idArticulo=unidad.idArticulo
        INNER JOIN tbl_estados_fisicos estado ON estado.idEstadoFisico = unidad.idEstadoFisico
        LEFT JOIN tbl_prestamos prestamo
            ON prestamo.idUnidadInventario = unidad.idUnidadInventario
           AND prestamo.eEstadoPrestamo IN ('ACTIVO', 'ATRASADO')
        WHERE unidad.idArticulo = ?
          AND unidad.bActivo = 1
          AND unidad.idUbicacion <=> ?
        ORDER BY unidad.idUnidadInventario
    ");
    $consulta->execute([$idArticulo, $idOrigen]);

    $unidades = [];
    foreach ($consulta->fetchAll() as $unidad) {
        $identificada = $unidad['eTipoInventario'] !== 'CONTABLE'
            || trim((string)$unidad['vNumeroInventario']) !== ''
            || trim((string)$unidad['vNumeroResguardo']) !== '';
        $prestada = $unidad['eDisponibilidad'] === 'PRESTADO';

        $unidades[] = [
            'id'            => (int)$unidad['idUnidadInventario'],
            'serie'         => $unidad['vNumeroSerie'],
            'inventario'    => $unidad['vNumeroInventario'],
            'resguardo'     => $unidad['vNumeroResguardo'],
            'disponibilidad'=> $unidad['eDisponibilidad'],
            'estado'        => $unidad['vNombreEstado'],
            'identificada'  => $identificada,
            'movible'       => !$prestada,
            'motivo'        => $prestada
                ? 'Prestada' . ($unidad['prestadoA'] ? ' a ' . $unidad['prestadoA'] : '') . '; se podrá trasladar al devolverse.'
                : ''
        ];
    }

    return $unidades;
}

/**
 * Ejecuta un movimiento de unidades entre ubicaciones y lo registra en el
 * historial. Valida todo de nuevo en el servidor y bloquea las filas
 * involucradas para evitar que dos usuarios muevan las mismas unidades.
 *
 * $datos:
 *   idArticulo       ?int   artículo esperado (se valida en cada unidad)
 *   idOrigen         ?int   null = sin ubicación
 *   idDestino        ?int   null = retirar la ubicación
 *   unidades         int[]  unidades específicas
 *   cantidad         int    unidades SIN identificador a elegir automáticamente
 *   motivo           string
 *   idUsuario        int
 *   idCorregido      ?int   solo para correcciones
 *
 * Devuelve: idMovimiento, folio, cantidad y tipo.
 */
function ejecutarMovimientoUbicacion(PDO $conexion, array $datos): array
{
    $idOrigen = $datos['idOrigen'] ?? null;
    $idDestino = $datos['idDestino'] ?? null;
    $idArticulo = $datos['idArticulo'] ?? null;
    $idUsuario = (int)($datos['idUsuario'] ?? 0);
    $motivo = trim((string)($datos['motivo'] ?? ''));
    $cantidadSinIdentificar = (int)($datos['cantidad'] ?? 0);
    $idCorregido = $datos['idCorregido'] ?? null;
    $unidadesSolicitadas = array_values(array_unique(array_filter(
        array_map('intval', $datos['unidades'] ?? []),
        fn($id) => $id > 0
    )));

    if ($idUsuario <= 0) {
        throw new RuntimeException('No se identificó al usuario responsable del movimiento.');
    }
    if (mb_strlen($motivo) < 3 || mb_strlen($motivo) > 255) {
        throw new RuntimeException('Escribe el motivo del movimiento (entre 3 y 255 caracteres).');
    }
    if ($cantidadSinIdentificar < 0) {
        throw new RuntimeException('La cantidad no puede ser negativa.');
    }
    if (!$unidadesSolicitadas && $cantidadSinIdentificar === 0) {
        throw new RuntimeException('Selecciona al menos una unidad o indica una cantidad mayor que cero.');
    }
    if ($idOrigen === null && $idDestino === null) {
        throw new RuntimeException('Indica la ubicación de destino.');
    }
    if ($idOrigen !== null && $idOrigen === $idDestino) {
        throw new RuntimeException('La ubicación de origen y la de destino deben ser diferentes.');
    }

    $propiaTransaccion = !$conexion->inTransaction();
    if ($propiaTransaccion) {
        $conexion->beginTransaction();
    }

    try {
        /* Se bloquean las ubicaciones en orden de id para evitar interbloqueos. */
        $idsUbicaciones = array_values(array_filter([$idOrigen, $idDestino], fn($id) => $id !== null));
        sort($idsUbicaciones);
        $ubicaciones = [];
        foreach ($idsUbicaciones as $id) {
            $ubicaciones[$id] = obtenerUbicacion($conexion, $id, true);
        }

        if ($idOrigen !== null && (!$ubicaciones[$idOrigen] || !empty($ubicaciones[$idOrigen]['dtFechaBaja']))) {
            throw new RuntimeException('La ubicación de origen no existe.');
        }

        if ($idDestino !== null) {
            $destino = $ubicaciones[$idDestino];
            if (!$destino || !empty($destino['dtFechaBaja'])) {
                throw new RuntimeException('La ubicación de destino no existe.');
            }
            if ((int)$destino['bActivo'] !== 1) {
                throw new RuntimeException('La ubicación de destino "' . $destino['vNombreUbicacion'] . '" está inactiva.');
            }
        }

        $idsMovidos = [];

        if ($unidadesSolicitadas) {
            sort($unidadesSolicitadas);
            $marcas = implode(',', array_fill(0, count($unidadesSolicitadas), '?'));
            $consulta = $conexion->prepare("
                SELECT idUnidadInventario, idArticulo, idUbicacion, eDisponibilidad, bActivo
                FROM tbl_unidades_inventario
                WHERE idUnidadInventario IN ({$marcas})
                ORDER BY idUnidadInventario
                FOR UPDATE
            ");
            $consulta->execute($unidadesSolicitadas);
            $encontradas = $consulta->fetchAll();

            if (count($encontradas) !== count($unidadesSolicitadas)) {
                throw new RuntimeException('Una de las unidades seleccionadas ya no existe.');
            }

            foreach ($encontradas as $unidad) {
                validarUnidadMovible($unidad, $idArticulo, $idOrigen);
                $idsMovidos[] = (int)$unidad['idUnidadInventario'];
            }
        }

        if ($cantidadSinIdentificar > 0) {
            if (!$idArticulo) {
                throw new RuntimeException('Para trasladar por cantidad se necesita el artículo.');
            }

            $parametros = [$idArticulo, $idOrigen];
            $exclusion = '';
            if ($idsMovidos) {
                $exclusion = 'AND idUnidadInventario NOT IN (' . implode(',', array_fill(0, count($idsMovidos), '?')) . ')';
                $parametros = array_merge($parametros, $idsMovidos);
            }

            /* Primero las disponibles; después las no disponibles. */
            $consulta = $conexion->prepare("
                SELECT idUnidadInventario
                FROM tbl_unidades_inventario
                WHERE idArticulo = ?
                  AND idUbicacion <=> ?
                  AND bActivo = 1
                  AND eDisponibilidad <> 'PRESTADO'
                  AND EXISTS (SELECT 1 FROM tbl_articulos a WHERE a.idArticulo=tbl_unidades_inventario.idArticulo AND a.eTipoInventario='CONTABLE')
                  AND COALESCE(TRIM(vNumeroInventario), '') = ''
                  AND COALESCE(TRIM(vNumeroResguardo), '') = ''
                  {$exclusion}
                ORDER BY eDisponibilidad = 'DISPONIBLE' DESC, idUnidadInventario
                LIMIT {$cantidadSinIdentificar}
                FOR UPDATE
            ");
            $consulta->execute($parametros);
            $elegidas = array_map('intval', $consulta->fetchAll(PDO::FETCH_COLUMN));

            if (count($elegidas) < $cantidadSinIdentificar) {
                throw new RuntimeException(
                    'Solo hay ' . count($elegidas) . ' unidad(es) sin identificador que pueden trasladarse desde el origen; '
                    . "solicitaste {$cantidadSinIdentificar}."
                );
            }

            $idsMovidos = array_merge($idsMovidos, $elegidas);
        }

        require_once __DIR__ . '/componentes.php';
        $idsMovidos = ampliarConComponentes($conexion,$idsMovidos,true);
        $qComponente=$conexion->prepare('SELECT idUbicacion,eDisponibilidad,bActivo FROM tbl_unidades_inventario WHERE idUnidadInventario=? FOR UPDATE');
        foreach($idsMovidos as $idMovido){$qComponente->execute([$idMovido]);$u=$qComponente->fetch();if(!$u || !$u['bActivo'] || $u['eDisponibilidad']==='PRESTADO' || ($u['idUbicacion']===null?null:(int)$u['idUbicacion'])!==$idOrigen) throw new RuntimeException('El contenido no se puede trasladar completo.');}
        $tipo = $idCorregido ? 'CORRECCION' : ($idOrigen === null ? 'ASIGNACION' : ($idDestino === null ? 'RETIRO' : 'TRASLADO'));
        /* La fecha del folio sale del servidor de base de datos, igual que dtFechaMovimiento. */
        $folio = 'M-' . $conexion->query("SELECT DATE_FORMAT(NOW(), '%Y%m%d-%H%i%s')")->fetchColumn()
            . '-' . strtoupper(bin2hex(random_bytes(3)));

        $conexion->prepare("
            INSERT INTO tbl_movimientos_ubicacion (
                vFolioMovimiento, eTipoMovimiento, idUbicacionOrigen, idUbicacionDestino,
                idUsuario, vMotivo, idMovimientoCorregido
            ) VALUES (?, ?, ?, ?, ?, ?, ?)
        ")->execute([$folio, $tipo, $idOrigen, $idDestino, $idUsuario, $motivo, $idCorregido]);
        $idMovimiento = (int)$conexion->lastInsertId();

        $insertarDetalle = $conexion->prepare("
            INSERT INTO tbl_movimientos_ubicacion_detalle (idMovimiento, idUnidadInventario) VALUES (?, ?)
        ");
        foreach ($idsMovidos as $idUnidad) {
            $insertarDetalle->execute([$idMovimiento, $idUnidad]);
        }

        $marcas = implode(',', array_fill(0, count($idsMovidos), '?'));
        $conexion->prepare("
            UPDATE tbl_unidades_inventario SET idUbicacion = ? WHERE idUnidadInventario IN ({$marcas})
        ")->execute(array_merge([$idDestino], $idsMovidos));

        if ($propiaTransaccion) {
            $conexion->commit();
        }

        return [
            'idMovimiento' => $idMovimiento,
            'folio'        => $folio,
            'cantidad'     => count($idsMovidos),
            'tipo'         => $tipo,
            'unidades'     => $idsMovidos
        ];
    } catch (Throwable $error) {
        if ($propiaTransaccion && $conexion->inTransaction()) {
            $conexion->rollBack();
        }
        throw $error;
    }
}

/**
 * Reglas de una unidad para poder moverla (ya bloqueada con FOR UPDATE).
 */
function validarUnidadMovible(array $unidad, ?int $idArticulo, ?int $idOrigen): void
{
    $id = (int)$unidad['idUnidadInventario'];

    if ((int)$unidad['bActivo'] !== 1) {
        throw new RuntimeException("La unidad #{$id} fue retirada del inventario.");
    }
    if ($idArticulo && (int)$unidad['idArticulo'] !== $idArticulo) {
        throw new RuntimeException("La unidad #{$id} no pertenece al artículo seleccionado.");
    }
    if (($unidad['idUbicacion'] === null ? null : (int)$unidad['idUbicacion']) !== $idOrigen) {
        throw new RuntimeException(
            "La unidad #{$id} ya no se encuentra en la ubicación de origen (otro usuario pudo moverla). Actualiza la página."
        );
    }
    if ($unidad['eDisponibilidad'] === 'PRESTADO') {
        throw new RuntimeException("La unidad #{$id} está prestada; podrá trasladarse cuando se registre su devolución.");
    }
}

/**
 * Revierte un movimiento registrando una CORRECCION (el original se conserva).
 */
function corregirMovimientoUbicacion(PDO $conexion, int $idMovimiento, int $idUsuario, string $motivo): array
{
    $motivo = trim($motivo);
    if (mb_strlen($motivo) < 3 || mb_strlen($motivo) > 200) {
        throw new RuntimeException('Explica el motivo de la corrección (entre 3 y 200 caracteres).');
    }

    $conexion->beginTransaction();

    try {
        $consulta = $conexion->prepare("
            SELECT * FROM tbl_movimientos_ubicacion WHERE idMovimiento = ? FOR UPDATE
        ");
        $consulta->execute([$idMovimiento]);
        $original = $consulta->fetch();

        if (!$original) {
            throw new RuntimeException('El movimiento no existe.');
        }
        if ($original['eTipoMovimiento'] === 'CORRECCION') {
            throw new RuntimeException('Una corrección no se corrige: registra un traslado nuevo si es necesario.');
        }

        $consulta = $conexion->prepare("
            SELECT vFolioMovimiento FROM tbl_movimientos_ubicacion WHERE idMovimientoCorregido = ? LIMIT 1
        ");
        $consulta->execute([$idMovimiento]);
        if ($folioCorreccion = $consulta->fetchColumn()) {
            throw new RuntimeException("Este movimiento ya fue corregido (folio {$folioCorreccion}).");
        }

        $consulta = $conexion->prepare("
            SELECT idUnidadInventario FROM tbl_movimientos_ubicacion_detalle WHERE idMovimiento = ?
        ");
        $consulta->execute([$idMovimiento]);
        $unidades = array_map('intval', $consulta->fetchAll(PDO::FETCH_COLUMN));

        $resultado = ejecutarMovimientoUbicacion($conexion, [
            'idOrigen'    => $original['idUbicacionDestino'] !== null ? (int)$original['idUbicacionDestino'] : null,
            'idDestino'   => $original['idUbicacionOrigen'] !== null ? (int)$original['idUbicacionOrigen'] : null,
            'unidades'    => $unidades,
            'motivo'      => 'Corrección de ' . $original['vFolioMovimiento'] . ': ' . $motivo,
            'idUsuario'   => $idUsuario,
            'idCorregido' => $idMovimiento
        ]);

        $conexion->commit();
        return $resultado;
    } catch (Throwable $error) {
        if ($conexion->inTransaction()) {
            $conexion->rollBack();
        }
        throw $error;
    }
}

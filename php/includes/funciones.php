<?php
/**
 * Funciones compartidas entre todos los módulos del sistema LabControl.
 */

/**
 * Escapa texto de manera segura para evitar vulnerabilidades XSS en el HTML.
 */
function escaparTexto(?string $texto): string
{
    return htmlspecialchars($texto ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Construye una URL web absoluta a partir de la ruta base calculada.
 */
function construirUrl(string $ruta): string
{
    global $rutaBaseWeb;
    return rtrim($rutaBaseWeb ?? '', '/') . '/' . ltrim($ruta, '/');
}

/**
 * Redirecciona al usuario a una ruta interna del sistema y detiene la ejecución.
 */
function redireccionar(string $ruta): never
{
    header('Location: ' . construirUrl($ruta));
    exit;
}

/**
 * Obtiene y valida un número entero positivo recibido por GET.
 */
function obtenerIdGet(string $campo): ?int
{
    $valor = filter_input(INPUT_GET, $campo, FILTER_VALIDATE_INT);
    return ($valor && $valor > 0) ? $valor : null;
}

/**
 * Obtiene y valida un número entero positivo recibido por POST.
 */
function obtenerIdPost(string $campo): ?int
{
    $valor = filter_input(INPUT_POST, $campo, FILTER_VALIDATE_INT);
    return ($valor && $valor > 0) ? $valor : null;
}

/**
 * Obtiene el número de página actual desde GET (mínimo 1).
 */
function obtenerPaginaActual(): int
{
    $pagina = filter_input(INPUT_GET, 'pagina', FILTER_VALIDATE_INT);
    return ($pagina && $pagina > 0) ? $pagina : 1;
}

/**
 * Calcula el total de páginas, página actual válida y desplazamiento SQL.
 */
function calcularPaginacion(int $totalRegistros, int $paginaActual, int $porPagina = 10): array
{
    $totalPaginas = max(1, (int)ceil($totalRegistros / $porPagina));
    $paginaActual = min(max(1, $paginaActual), $totalPaginas);
    $desplazamiento = ($paginaActual - 1) * $porPagina;

    return [
        'totalRegistros' => $totalRegistros,
        'paginaActual'   => $paginaActual,
        'totalPaginas'   => $totalPaginas,
        'porPagina'      => $porPagina,
        'desplazamiento' => $desplazamiento
    ];
}

/**
 * Genera la estructura HTML para la barra de paginación.
 * Utiliza foco-inventario como ancla por defecto para mantener al usuario en la tabla.
 */
function renderizarPaginacion(
    int $paginaActual,
    int $totalPaginas,
    string $ancla = 'foco-inventario',
    array $parametrosBase = []
): string {
    if ($totalPaginas <= 1) {
        return '';
    }

    $parametrosActuales = !empty($parametrosBase) ? $parametrosBase : $_GET;
    unset($parametrosActuales['pagina']);

    

    $html = '<nav class="paginacion" aria-label="Paginación">';

    for ($pagina = 1; $pagina <= $totalPaginas; $pagina++) {
        $parametros = array_merge($parametrosActuales, ['pagina' => $pagina]);
        $url = '?' . http_build_query($parametros) . '#foco-inventario';

        if ($pagina === $paginaActual) {
            $html .= '<span class="actual" aria-current="page">' . $pagina . '</span>';
        } else {
            $html .= '<a href="' . escaparTexto($url) . '" data-pagina="' . $pagina . '">' . $pagina . '</a>';
        }
    }

    return $html . '</nav>';
}

/**
 * Renderiza el botón único y reutilizable "Regresar" en la parte superior izquierda.
 */
function renderizarBotonRegresar(): string
{
    global $esModoPopup;

    if (empty($esModoPopup)) {
        return '';
    }

    return '';
}

/**
 * Sube y valida una imagen enviada mediante formulario.
 * Acepta formatos JPG, PNG y WEBP con un peso máximo de 5 MB.
 */
function guardarImagen(
    array $archivo,
    string $carpetaDestino,
    string $rutaRelativa
): ?string {
    if (!isset($archivo['error']) || $archivo['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if ($archivo['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('No fue posible subir la imagen.');
    }

    if (($archivo['size'] ?? 0) > 5 * 1024 * 1024) {
        throw new RuntimeException('La imagen no debe superar 5 MB.');
    }

    $detectorMime = new finfo(FILEINFO_MIME_TYPE);
    $tipoMime = $detectorMime->file($archivo['tmp_name']);

    $extensiones = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp'
    ];

    if (!isset($extensiones[$tipoMime])) {
        throw new RuntimeException('Solo se permiten imágenes JPG, PNG o WEBP.');
    }

    if (!is_dir($carpetaDestino)) {
        mkdir($carpetaDestino, 0755, true);
    }

    $nombreArchivo = bin2hex(random_bytes(16)) . '.' . $extensiones[$tipoMime];
    $rutaCompleta = rtrim($carpetaDestino, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $nombreArchivo;

    if (!move_uploaded_file($archivo['tmp_name'], $rutaCompleta)) {
        throw new RuntimeException('No fue posible guardar la imagen.');
    }

    return rtrim($rutaRelativa, '/') . '/' . $nombreArchivo;
}

/**
 * Valida matrícula o número de empleado: solo dígitos numéricos, máximo 8 caracteres.
 */
function validarIdentificadorNumerico(
    string $identificador,
    bool $obligatorio = true
): ?string {
    $identificador = trim($identificador);

    if ($identificador === '') {
        return $obligatorio ? 'La matrícula o número de control es obligatorio.' : null;
    }

    if (!preg_match('/^[0-9]{1,8}$/', $identificador)) {
        return 'La matrícula o número de control debe contener únicamente números y máximo 8 dígitos.';
    }

    return null;
}

/**
 * Valida un nombre de persona (entre 2 y 150 caracteres, sin caracteres extraños).
 */
function validarNombrePersona(string $nombre, bool $obligatorio = true): ?string
{
    $nombre = trim($nombre);

    if ($nombre === '') {
        return $obligatorio ? 'El nombre es obligatorio.' : null;
    }

    if (mb_strlen($nombre) < 2 || mb_strlen($nombre) > 150) {
        return 'El nombre debe contener entre 2 y 150 caracteres.';
    }

    if (!preg_match('/^[\p{L}\s.\'-]+$/u', $nombre)) {
        return 'El nombre contiene caracteres no permitidos.';
    }

    return null;
}

/**
 * Consulta las unidades de Inventario Completo aplicando búsqueda general y filtros combinados.
 */
function consultarInventarioCompleto(
    PDO $conexion,
    array $filtros,
    int $paginaActual = 1,
    int $porPagina = 15
): array {
    $busqueda = trim($filtros['buscar'] ?? $filtros['q'] ?? '');
    $disponibilidad = trim($filtros['disponibilidad'] ?? '');
    $idUbicacion = !empty($filtros['ubicacion']) ? (int)$filtros['ubicacion'] : null;
    $permitePrestamo = trim($filtros['prestamo'] ?? '');

    if (mb_strlen($busqueda) > 150) {
        $busqueda = mb_substr($busqueda, 0, 150);
    }

    $condiciones = ['unidad.bActivo = 1', 'articulo.bActivo = 1'];
    $parametros = [];

    if ($busqueda !== '') {
        $condiciones[] = "(
            articulo.vNombre LIKE ? OR articulo.vMarcaModelo LIKE ? OR unidad.vNumeroSerie LIKE ?
            OR unidad.vNumeroInventario LIKE ? OR unidad.vNumeroResguardo LIKE ?
            OR ubicacion.vNombreUbicacion LIKE ? OR responsable.vNombreResponsable LIKE ?
        )";
        for ($i=0; $i<7; $i++) $parametros[] = "%{$busqueda}%";
    }

    if (in_array($disponibilidad, ['DISPONIBLE','PRESTADO','NO_DISPONIBLE'], true)) {
        $condiciones[] = 'unidad.eDisponibilidad = ?';
        $parametros[] = $disponibilidad;
    }

    if ($idUbicacion && $idUbicacion > 0) {
        $condiciones[] = 'unidad.idUbicacion = ?';
        $parametros[] = $idUbicacion;
    }
    if ($permitePrestamo === 'SI') $condiciones[] = 'unidad.bPermitePrestamo = 1';
    elseif ($permitePrestamo === 'NO') $condiciones[] = 'unidad.bPermitePrestamo = 0';

    $where = implode(' AND ', $condiciones);

    $sqlBase = "
        FROM tbl_unidades_inventario unidad
        INNER JOIN tbl_articulos articulo ON articulo.idArticulo = unidad.idArticulo
        INNER JOIN tbl_estados_fisicos estado ON estado.idEstadoFisico = unidad.idEstadoFisico
        LEFT JOIN tbl_ubicaciones ubicacion ON ubicacion.idUbicacion = unidad.idUbicacion
        LEFT JOIN tbl_responsables responsable ON responsable.idResponsable = unidad.idResponsable
        WHERE {$where}";

    $consultaTotal = $conexion->prepare('SELECT COUNT(*) ' . $sqlBase);
    $consultaTotal->execute($parametros);
    $paginacion = calcularPaginacion((int)$consultaTotal->fetchColumn(), $paginaActual, $porPagina);

    $consulta = $conexion->prepare("SELECT
            unidad.idUnidadInventario, articulo.vNombre, ubicacion.vNombreUbicacion,
            unidad.eDisponibilidad, estado.vNombreEstado,
            EXISTS(SELECT 1 FROM tbl_reportes_dano rd
                   WHERE rd.idUnidadInventario=unidad.idUnidadInventario
                     AND rd.eEstadoReporte='ABIERTO') AS tieneDanoAbierto
        {$sqlBase}
        ORDER BY articulo.vNombre ASC, unidad.idUnidadInventario ASC
        LIMIT {$paginacion['porPagina']} OFFSET {$paginacion['desplazamiento']}");
    $consulta->execute($parametros);

    return ['registros'=>$consulta->fetchAll(), 'paginacion'=>$paginacion];
}

/**
 * Consulta artículos de Inventario Contable agrupados con búsqueda en todos sus campos.
 */
function consultarInventarioContable(
    PDO $conexion,
    array $filtros,
    int $paginaActual = 1,
    int $porPagina = 10
): array {
    $busqueda = trim($filtros['buscar'] ?? $filtros['q'] ?? '');
    if (mb_strlen($busqueda) > 150) {
        $busqueda = mb_substr($busqueda, 0, 150);
    }

    $condiciones = [
        "articulo.eTipoInventario = 'CONTABLE'",
        "articulo.bActivo = 1",
        "unidad.bActivo = 1"
    ];
    $parametros = [];

    if ($busqueda !== '') {
        $condiciones[] = "(
            articulo.vNombre LIKE ?
            OR articulo.vMarcaModelo LIKE ?
            OR unidad.vNumeroSerie LIKE ?
            OR unidad.vNumeroInventario LIKE ?
            OR unidad.vNumeroResguardo LIKE ?
            OR ubicacion.vNombreUbicacion LIKE ?
            OR responsable.vNombreResponsable LIKE ?
        )";
        for ($indice = 0; $indice < 7; $indice++) {
            $parametros[] = "%{$busqueda}%";
        }
    }

    $where = implode(' AND ', $condiciones);

    $consultaTotal = $conexion->prepare("
        SELECT COUNT(DISTINCT articulo.idArticulo)
        FROM tbl_articulos articulo
        INNER JOIN tbl_unidades_inventario unidad ON unidad.idArticulo = articulo.idArticulo
        LEFT JOIN tbl_ubicaciones ubicacion ON ubicacion.idUbicacion = unidad.idUbicacion
        LEFT JOIN tbl_responsables responsable ON responsable.idResponsable = unidad.idResponsable
        WHERE {$where}
    ");
    $consultaTotal->execute($parametros);
    $totalRegistros = (int)$consultaTotal->fetchColumn();

    $paginacion = calcularPaginacion($totalRegistros, $paginaActual, $porPagina);

    $consulta = $conexion->prepare("
        SELECT
            articulo.idArticulo,
            articulo.vNombre,
            articulo.vMarcaModelo,
            GROUP_CONCAT(DISTINCT ubicacion.vNombreUbicacion ORDER BY ubicacion.vNombreUbicacion SEPARATOR ', ') AS ubicaciones,
            COUNT(unidad.idUnidadInventario) AS totalUnidades,
            SUM(unidad.eDisponibilidad = 'DISPONIBLE') AS totalDisponibles
        FROM tbl_articulos articulo
        INNER JOIN tbl_unidades_inventario unidad ON unidad.idArticulo = articulo.idArticulo
        LEFT JOIN tbl_ubicaciones ubicacion ON ubicacion.idUbicacion = unidad.idUbicacion
        LEFT JOIN tbl_responsables responsable ON responsable.idResponsable = unidad.idResponsable
        WHERE {$where}
        GROUP BY articulo.idArticulo, articulo.vNombre, articulo.vMarcaModelo
        ORDER BY articulo.vNombre ASC
        LIMIT {$paginacion['porPagina']}
        OFFSET {$paginacion['desplazamiento']}
    ");
    $consulta->execute($parametros);
    $registros = $consulta->fetchAll();

    return [
        'registros'  => $registros,
        'paginacion' => $paginacion
    ];
}

/**
 * Consulta unidades de Inventario No Contable con búsqueda en todos sus campos.
 */
function consultarInventarioNoContable(
    PDO $conexion,
    array $filtros,
    int $paginaActual = 1,
    int $porPagina = 12
): array {
    $busqueda = trim($filtros['buscar'] ?? $filtros['q'] ?? '');
    if (mb_strlen($busqueda) > 150) {
        $busqueda = mb_substr($busqueda, 0, 150);
    }

    $condiciones = [
        "articulo.eTipoInventario = 'NO_CONTABLE'",
        "articulo.bActivo = 1",
        "unidad.bActivo = 1"
    ];
    $parametros = [];

    if ($busqueda !== '') {
        $condiciones[] = "(
            articulo.vNombre LIKE ?
            OR articulo.vMarcaModelo LIKE ?
            OR unidad.vNumeroSerie LIKE ?
            OR unidad.vNumeroInventario LIKE ?
            OR unidad.vNumeroResguardo LIKE ?
            OR ubicacion.vNombreUbicacion LIKE ?
            OR responsable.vNombreResponsable LIKE ?
        )";
        for ($indice = 0; $indice < 7; $indice++) {
            $parametros[] = "%{$busqueda}%";
        }
    }

    $where = implode(' AND ', $condiciones);

    $consultaTotal = $conexion->prepare("
        SELECT COUNT(*)
        FROM tbl_unidades_inventario unidad
        INNER JOIN tbl_articulos articulo ON articulo.idArticulo = unidad.idArticulo
        LEFT JOIN tbl_ubicaciones ubicacion ON ubicacion.idUbicacion = unidad.idUbicacion
        LEFT JOIN tbl_responsables responsable ON responsable.idResponsable = unidad.idResponsable
        WHERE {$where}
    ");
    $consultaTotal->execute($parametros);
    $totalRegistros = (int)$consultaTotal->fetchColumn();

    $paginacion = calcularPaginacion($totalRegistros, $paginaActual, $porPagina);

    $consulta = $conexion->prepare("
        SELECT
            unidad.idUnidadInventario,
            articulo.vNombre,
            ubicacion.vNombreUbicacion,
            unidad.eDisponibilidad
        FROM tbl_unidades_inventario unidad
        INNER JOIN tbl_articulos articulo ON articulo.idArticulo = unidad.idArticulo
        LEFT JOIN tbl_ubicaciones ubicacion ON ubicacion.idUbicacion = unidad.idUbicacion
        LEFT JOIN tbl_responsables responsable ON responsable.idResponsable = unidad.idResponsable
        WHERE {$where}
        ORDER BY articulo.vNombre ASC, unidad.idUnidadInventario ASC
        LIMIT {$paginacion['porPagina']}
        OFFSET {$paginacion['desplazamiento']}
    ");
    $consulta->execute($parametros);
    $registros = $consulta->fetchAll();

    return [
        'registros'  => $registros,
        'paginacion' => $paginacion
    ];
}


/**
 * Guarda hasta $maximo imágenes enviadas mediante un input multiple.
 */
function guardarMultiplesImagenes(array $archivos, string $carpetaDestino, string $rutaRelativa, int $maximo = 5): array
{
    if (!isset($archivos['name']) || !is_array($archivos['name'])) return [];
    $total = count(array_filter($archivos['name'], fn($n) => trim((string)$n) !== ''));
    if ($total > $maximo) throw new RuntimeException("Solo puedes adjuntar un máximo de {$maximo} imágenes.");

    $rutas = [];
    foreach ($archivos['name'] as $i => $nombre) {
        if (trim((string)$nombre) === '') continue;
        $archivo = [
            'name'=>$archivos['name'][$i] ?? '', 'type'=>$archivos['type'][$i] ?? '',
            'tmp_name'=>$archivos['tmp_name'][$i] ?? '', 'error'=>$archivos['error'][$i] ?? UPLOAD_ERR_NO_FILE,
            'size'=>$archivos['size'][$i] ?? 0,
        ];
        $ruta = guardarImagen($archivo, $carpetaDestino, $rutaRelativa);
        if ($ruta) $rutas[] = $ruta;
    }
    return $rutas;
}


/**
 * Asocia una persona registrada como estudiante o docente con el catálogo
 * de responsables. Si el responsable no existe, lo crea automáticamente.
 */
function asociarPersonaConResponsable(PDO $conexion, int $idPersona, string $nombrePersona): int
{
    $consulta = $conexion->prepare("
        SELECT idResponsable, idPersona
        FROM tbl_responsables
        WHERE LOWER(TRIM(vNombreResponsable)) = LOWER(TRIM(?))
        LIMIT 1
        FOR UPDATE
    ");
    $consulta->execute([$nombrePersona]);
    $responsable = $consulta->fetch();

    if ($responsable) {
        $idResponsable = (int)$responsable['idResponsable'];

        if ($responsable['idPersona'] === null) {
            $conexion->prepare("
                UPDATE tbl_responsables
                SET idPersona = ?, bActivo = 1
                WHERE idResponsable = ?
            ")->execute([$idPersona, $idResponsable]);
        } elseif ((int)$responsable['idPersona'] !== $idPersona) {
            throw new RuntimeException(
                'Existe un responsable con el mismo nombre asociado a otra persona.'
            );
        } else {
            $conexion->prepare("
                UPDATE tbl_responsables
                SET bActivo = 1
                WHERE idResponsable = ?
            ")->execute([$idResponsable]);
        }

        return $idResponsable;
    }

    $insertar = $conexion->prepare("
        INSERT INTO tbl_responsables (
            vNombreResponsable,
            idPersona,
            bActivo
        )
        VALUES (?, ?, 1)
    ");
    $insertar->execute([$nombrePersona, $idPersona]);

    return (int)$conexion->lastInsertId();
}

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
 * URL de un archivo CSS o JS con su fecha de modificación como versión,
 * para que el navegador descargue la copia nueva tras una actualización.
 */
function urlRecurso(string $ruta): string
{
    $archivo = dirname(__DIR__, 2) . '/' . ltrim($ruta, '/');
    $version = is_file($archivo) ? (string)filemtime($archivo) : '1';

    return construirUrl($ruta) . '?v=' . $version;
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

    $parametrosActuales = $parametrosBase ?: $_GET;
    unset($parametrosActuales['pagina']);
    $paginaActual = max(1, min($paginaActual, $totalPaginas));
    $inicio = max(1, min($paginaActual - 1, $totalPaginas - 2));
    $paginas = array_unique(array_merge([1, $totalPaginas], range($inicio, min($inicio + 2, $totalPaginas))));
    sort($paginas);
    $enlace = function ($pagina, $texto, $etiqueta) use ($parametrosActuales, $ancla) {
        $url = '?' . http_build_query(array_merge($parametrosActuales, ['pagina' => $pagina])) . ($ancla ? '#' . rawurlencode($ancla) : '');
        return '<a href="' . escaparTexto($url) . '" data-pagina="' . $pagina . '" aria-label="' . escaparTexto($etiqueta) . '">' . $texto . '</a>';
    };
    $html = '<nav class="paginacion" aria-label="Paginación">';
    $html .= $paginaActual > 1 ? $enlace($paginaActual - 1, '‹', 'Página anterior') : '<span class="deshabilitado" aria-disabled="true" aria-label="Página anterior">‹</span>';
    $anterior = 0;
    foreach ($paginas as $pagina) {
        if ($pagina - $anterior > 1) $html .= '<span class="separador-paginacion" aria-hidden="true">…</span>';
        $html .= $pagina === $paginaActual ? '<span class="actual" aria-current="page">' . $pagina . '</span>' : $enlace($pagina, $pagina, 'Página ' . $pagina);
        $anterior = $pagina;
    }
    $html .= $paginaActual < $totalPaginas ? $enlace($paginaActual + 1, '›', 'Página siguiente') : '<span class="deshabilitado" aria-disabled="true" aria-label="Página siguiente">›</span>';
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
 * Aplica la búsqueda general y los filtros de ubicación compartidos por los
 * listados de inventario. Requiere los alias unidad, articulo, ubicacion,
 * superiorUbicacion y responsable en la consulta.
 *
 * Filtros admitidos:
 *   buscar          texto en artículo, serie, inventario, resguardo, responsable,
 *                   nombre o código de la ubicación y nombre de su ubicación superior
 *   ubicacion       "123" ubicación exacta, "p123" ubicación principal con sus
 *                   gavetas y cajas, "sin" unidades sin ubicación
 *   tipoUbicacion   LABORATORIO, AULA, ALMACEN, GAVETA o CAJA
 *   disponibilidad  DISPONIBLE, PRESTADO o NO_DISPONIBLE
 *   tipoInventario  CONTABLE o NO_CONTABLE
 */
function aplicarFiltrosInventario(array $filtros, array &$condiciones, array &$parametros): void
{
    $busqueda = mb_substr(trim((string)($filtros['buscar'] ?? $filtros['q'] ?? '')), 0, 150);

    if ($busqueda !== '') {
        $condiciones[] = "(
            articulo.vNombre LIKE ? OR articulo.vMarcaModelo LIKE ? OR unidad.vNumeroSerie LIKE ?
            OR unidad.vNumeroInventario LIKE ? OR unidad.vNumeroResguardo LIKE ?
            OR ubicacion.vNombreUbicacion LIKE ? OR ubicacion.vCodigoUbicacion LIKE ?
            OR superiorUbicacion.vNombreUbicacion LIKE ? OR responsable.vNombreResponsable LIKE ? OR articuloCaja.vNombre LIKE ?
        )";
        for ($indice = 0; $indice < 10; $indice++) {
            $parametros[] = "%{$busqueda}%";
        }
    }

    $ubicacion = strtolower(trim((string)($filtros['ubicacion'] ?? '')));
    if ($ubicacion === 'sin') {
        $condiciones[] = 'unidad.idUbicacion IS NULL';
    } elseif (preg_match('/^p(\d{1,10})$/', $ubicacion, $coincidencia)) {
        $condiciones[] = '(ubicacion.idUbicacion = ? OR ubicacion.idUbicacionPadre = ?)';
        array_push($parametros, (int)$coincidencia[1], (int)$coincidencia[1]);
    } elseif (preg_match('/^\d{1,10}$/', $ubicacion) && (int)$ubicacion > 0) {
        $condiciones[] = 'unidad.idUbicacion = ?';
        $parametros[] = (int)$ubicacion;
    }

    $tipoUbicacion = (string)($filtros['tipoUbicacion'] ?? '');
    if (in_array($tipoUbicacion, ['LABORATORIO', 'AULA', 'ALMACEN', 'GAVETA', 'CAJA'], true)) {
        $condiciones[] = 'ubicacion.eTipoUbicacion = ?';
        $parametros[] = $tipoUbicacion;
    }

    $disponibilidad = (string)($filtros['disponibilidad'] ?? '');
    if (in_array($disponibilidad, ['DISPONIBLE', 'PRESTADO', 'NO_DISPONIBLE'], true)) {
        $condiciones[] = 'unidad.eDisponibilidad = ?';
        $parametros[] = $disponibilidad;
    }

    $tipoInventario = (string)($filtros['tipoInventario'] ?? '');
    if (in_array($tipoInventario, ['CONTABLE', 'NO_CONTABLE'], true)) {
        $condiciones[] = 'articulo.eTipoInventario = ?';
        $parametros[] = $tipoInventario;
    }
}

/**
 * Lee de $_GET los filtros de inventario admitidos, ya normalizados.
 */
function leerFiltrosInventario(): array
{
    return [
        'buscar'         => mb_substr(trim((string)($_GET['buscar'] ?? $_GET['q'] ?? '')), 0, 150),
        'ubicacion'      => preg_match('/^(sin|p?\d{1,10})$/', (string)($_GET['ubicacion'] ?? '')) ? (string)$_GET['ubicacion'] : '',
        'tipoUbicacion'  => in_array($_GET['tipoUbicacion'] ?? '', ['LABORATORIO', 'AULA', 'ALMACEN', 'GAVETA', 'CAJA'], true) ? $_GET['tipoUbicacion'] : '',
        'disponibilidad' => in_array($_GET['disponibilidad'] ?? '', ['DISPONIBLE', 'PRESTADO', 'NO_DISPONIBLE'], true) ? $_GET['disponibilidad'] : '',
        'tipoInventario' => in_array($_GET['tipoInventario'] ?? '', ['CONTABLE', 'NO_CONTABLE'], true) ? $_GET['tipoInventario'] : '',
        'prestamo'       => in_array($_GET['prestamo'] ?? '', ['SI', 'NO'], true) ? $_GET['prestamo'] : ''
    ];
}

/**
 * Resumen de ubicaciones de varios artículos, sin repetir cantidades:
 * "Laboratorio L1 / Gaveta 01 · Almacén · Sin ubicación".
 */
function consultarResumenDistribucion(PDO $conexion, array $idsArticulos): array
{
    $idsArticulos = array_values(array_unique(array_map('intval', $idsArticulos)));
    if (!$idsArticulos) {
        return [];
    }

    $marcas = implode(',', array_fill(0, count($idsArticulos), '?'));
    $consulta = $conexion->prepare("
        SELECT unidad.idArticulo, ubicacion.vNombreUbicacion, superiorUbicacion.vNombreUbicacion AS vNombreSuperior, articuloCaja.vNombre AS vNombreCaja
        FROM tbl_unidades_inventario unidad
        LEFT JOIN tbl_ubicaciones ubicacion ON ubicacion.idUbicacion = unidad.idUbicacion
        LEFT JOIN tbl_ubicaciones superiorUbicacion ON superiorUbicacion.idUbicacion = ubicacion.idUbicacionPadre
        LEFT JOIN tbl_componentes_unidad componenteCaja ON componenteCaja.idUnidadHija = unidad.idUnidadInventario
        LEFT JOIN tbl_unidades_inventario unidadCaja ON unidadCaja.idUnidadInventario = componenteCaja.idUnidadPadre AND unidadCaja.bActivo = 1
        LEFT JOIN tbl_articulos articuloCaja ON articuloCaja.idArticulo = unidadCaja.idArticulo AND articuloCaja.bActivo = 1
        WHERE unidad.bActivo = 1 AND unidad.idArticulo IN ({$marcas})
        GROUP BY unidad.idArticulo, unidad.idUbicacion, ubicacion.vNombreUbicacion, superiorUbicacion.vNombreUbicacion, articuloCaja.vNombre
        ORDER BY unidad.idArticulo, unidad.idUbicacion IS NULL, COALESCE(superiorUbicacion.vNombreUbicacion, ubicacion.vNombreUbicacion), ubicacion.vNombreUbicacion
    ");
    $consulta->execute($idsArticulos);

    $resumen = [];
    foreach ($consulta->fetchAll() as $fila) {
        $nombre = $fila['vNombreUbicacion'] === null
            ? 'Sin ubicación'
            : ($fila['vNombreSuperior'] ? $fila['vNombreSuperior'] . ' / ' . $fila['vNombreUbicacion'] : $fila['vNombreUbicacion']);
        if (!empty($fila['vNombreCaja'])) $nombre .= ' / ' . $fila['vNombreCaja'];
        $resumen[(int)$fila['idArticulo']][] = $nombre;
    }

    return array_map(fn($partes) => implode(' · ', $partes), $resumen);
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
    $permitePrestamo = trim($filtros['prestamo'] ?? '');

    $condiciones = ['unidad.bActivo = 1', 'articulo.bActivo = 1'];
    $parametros = [];

    aplicarFiltrosInventario($filtros, $condiciones, $parametros);

    if ($permitePrestamo === 'SI') $condiciones[] = 'unidad.bPermitePrestamo = 1';
    elseif ($permitePrestamo === 'NO') $condiciones[] = 'unidad.bPermitePrestamo = 0';

    $where = implode(' AND ', $condiciones);

    $sqlBase = "
        FROM tbl_unidades_inventario unidad
        INNER JOIN tbl_articulos articulo ON articulo.idArticulo = unidad.idArticulo
        INNER JOIN tbl_estados_fisicos estado ON estado.idEstadoFisico = unidad.idEstadoFisico
        LEFT JOIN tbl_ubicaciones ubicacion ON ubicacion.idUbicacion = unidad.idUbicacion
        LEFT JOIN tbl_ubicaciones superiorUbicacion ON superiorUbicacion.idUbicacion = ubicacion.idUbicacionPadre
        LEFT JOIN tbl_componentes_unidad componenteCaja ON componenteCaja.idUnidadHija = unidad.idUnidadInventario
        LEFT JOIN tbl_unidades_inventario unidadCaja ON unidadCaja.idUnidadInventario = componenteCaja.idUnidadPadre AND unidadCaja.bActivo = 1
        LEFT JOIN tbl_articulos articuloCaja ON articuloCaja.idArticulo = unidadCaja.idArticulo AND articuloCaja.bActivo = 1
        LEFT JOIN tbl_responsables responsable ON responsable.idResponsable = unidad.idResponsable
        WHERE {$where}";

    // Una fila por artículo contable o por unidad no contable, antes de paginar.
    $grupo = "articulo.idArticulo, CASE WHEN articulo.eTipoInventario='CONTABLE' THEN 0 ELSE unidad.idUnidadInventario END";
    $consultaTotal = $conexion->prepare("SELECT COUNT(*) FROM (SELECT 1 {$sqlBase} GROUP BY {$grupo}) grupos");
    $consultaTotal->execute($parametros);
    $paginacion = calcularPaginacion((int)$consultaTotal->fetchColumn(), $paginaActual, $porPagina);
    $consulta = $conexion->prepare("SELECT
        MIN(unidad.idUnidadInventario) AS idUnidadInventario, articulo.idArticulo,
        articulo.vNombre, articulo.vMarcaModelo, articulo.eTipoInventario, MAX(unidad.vNumeroSerie) AS serieGrupo,
        GROUP_CONCAT(DISTINCT CONCAT(CONCAT(CASE WHEN superiorUbicacion.vNombreUbicacion IS NOT NULL THEN CONCAT(superiorUbicacion.vNombreUbicacion, ' / ') ELSE '' END, COALESCE(ubicacion.vNombreUbicacion, 'Sin ubicación')), CASE WHEN articuloCaja.vNombre IS NOT NULL THEN CONCAT(' / ', articuloCaja.vNombre) ELSE '' END) SEPARATOR ' · ') AS ubicaciones,
        COUNT(*) AS totalUnidades, SUM(unidad.eDisponibilidad='DISPONIBLE') AS totalDisponibles,
        SUM(unidad.eDisponibilidad='PRESTADO') AS totalPrestadas,
        SUM(unidad.eDisponibilidad='NO_DISPONIBLE') AS totalNoDisponibles,
        MIN(unidad.eDisponibilidad) AS eDisponibilidad
        {$sqlBase}
        GROUP BY {$grupo}, articulo.vNombre, articulo.vMarcaModelo, articulo.eTipoInventario
        ORDER BY articulo.vNombre, articulo.idArticulo, MIN(unidad.idUnidadInventario)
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

    $condiciones = [
        "articulo.eTipoInventario = 'CONTABLE'",
        "articulo.bActivo = 1",
        "unidad.bActivo = 1"
    ];
    $parametros = [];

    unset($filtros['tipoInventario']);
    aplicarFiltrosInventario($filtros, $condiciones, $parametros);

    $where = implode(' AND ', $condiciones);

    $consultaTotal = $conexion->prepare("
        SELECT COUNT(DISTINCT articulo.idArticulo)
        FROM tbl_articulos articulo
        INNER JOIN tbl_unidades_inventario unidad ON unidad.idArticulo = articulo.idArticulo
        LEFT JOIN tbl_ubicaciones ubicacion ON ubicacion.idUbicacion = unidad.idUbicacion
        LEFT JOIN tbl_ubicaciones superiorUbicacion ON superiorUbicacion.idUbicacion = ubicacion.idUbicacionPadre
        LEFT JOIN tbl_componentes_unidad componenteCaja ON componenteCaja.idUnidadHija = unidad.idUnidadInventario
        LEFT JOIN tbl_unidades_inventario unidadCaja ON unidadCaja.idUnidadInventario = componenteCaja.idUnidadPadre AND unidadCaja.bActivo = 1
        LEFT JOIN tbl_articulos articuloCaja ON articuloCaja.idArticulo = unidadCaja.idArticulo AND articuloCaja.bActivo = 1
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
            MAX(unidad.vNumeroSerie) AS serieGrupo,
            GROUP_CONCAT(DISTINCT CONCAT(CONCAT(CASE WHEN superiorUbicacion.vNombreUbicacion IS NOT NULL THEN CONCAT(superiorUbicacion.vNombreUbicacion, ' / ') ELSE '' END, COALESCE(ubicacion.vNombreUbicacion, 'Sin ubicación')), CASE WHEN articuloCaja.vNombre IS NOT NULL THEN CONCAT(' / ', articuloCaja.vNombre) ELSE '' END) SEPARATOR ' · ') AS ubicaciones,
            COUNT(unidad.idUnidadInventario) AS totalUnidades,
            SUM(unidad.eDisponibilidad = 'DISPONIBLE') AS totalDisponibles
        FROM tbl_articulos articulo
        INNER JOIN tbl_unidades_inventario unidad ON unidad.idArticulo = articulo.idArticulo
        LEFT JOIN tbl_ubicaciones ubicacion ON ubicacion.idUbicacion = unidad.idUbicacion
        LEFT JOIN tbl_ubicaciones superiorUbicacion ON superiorUbicacion.idUbicacion = ubicacion.idUbicacionPadre
        LEFT JOIN tbl_componentes_unidad componenteCaja ON componenteCaja.idUnidadHija = unidad.idUnidadInventario
        LEFT JOIN tbl_unidades_inventario unidadCaja ON unidadCaja.idUnidadInventario = componenteCaja.idUnidadPadre AND unidadCaja.bActivo = 1
        LEFT JOIN tbl_articulos articuloCaja ON articuloCaja.idArticulo = unidadCaja.idArticulo AND articuloCaja.bActivo = 1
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

    $condiciones = [
        "articulo.eTipoInventario = 'NO_CONTABLE'",
        "articulo.bActivo = 1",
        "unidad.bActivo = 1"
    ];
    $parametros = [];

    unset($filtros['tipoInventario']);
    aplicarFiltrosInventario($filtros, $condiciones, $parametros);

    $where = implode(' AND ', $condiciones);

    $consultaTotal = $conexion->prepare("
        SELECT COUNT(*)
        FROM tbl_unidades_inventario unidad
        INNER JOIN tbl_articulos articulo ON articulo.idArticulo = unidad.idArticulo
        LEFT JOIN tbl_ubicaciones ubicacion ON ubicacion.idUbicacion = unidad.idUbicacion
        LEFT JOIN tbl_ubicaciones superiorUbicacion ON superiorUbicacion.idUbicacion = ubicacion.idUbicacionPadre
        LEFT JOIN tbl_componentes_unidad componenteCaja ON componenteCaja.idUnidadHija = unidad.idUnidadInventario
        LEFT JOIN tbl_unidades_inventario unidadCaja ON unidadCaja.idUnidadInventario = componenteCaja.idUnidadPadre AND unidadCaja.bActivo = 1
        LEFT JOIN tbl_articulos articuloCaja ON articuloCaja.idArticulo = unidadCaja.idArticulo AND articuloCaja.bActivo = 1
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
            ubicacion.vCodigoUbicacion,
            superiorUbicacion.vNombreUbicacion AS vNombreSuperiorUbicacion,
            articuloCaja.vNombre AS vNombreCaja,
            unidad.eDisponibilidad
        FROM tbl_unidades_inventario unidad
        INNER JOIN tbl_articulos articulo ON articulo.idArticulo = unidad.idArticulo
        LEFT JOIN tbl_ubicaciones ubicacion ON ubicacion.idUbicacion = unidad.idUbicacion
        LEFT JOIN tbl_ubicaciones superiorUbicacion ON superiorUbicacion.idUbicacion = ubicacion.idUbicacionPadre
        LEFT JOIN tbl_componentes_unidad componenteCaja ON componenteCaja.idUnidadHija = unidad.idUnidadInventario
        LEFT JOIN tbl_unidades_inventario unidadCaja ON unidadCaja.idUnidadInventario = componenteCaja.idUnidadPadre AND unidadCaja.bActivo = 1
        LEFT JOIN tbl_articulos articuloCaja ON articuloCaja.idArticulo = unidadCaja.idArticulo AND articuloCaja.bActivo = 1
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
 * Devuelve el token CSRF de la sesión actual (lo crea si no existe).
 * Se envía en los formularios y peticiones que modifican información.
 */
function obtenerTokenCsrf(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

/**
 * Campo oculto con el token CSRF para incluirlo dentro de un <form>.
 */
function campoCsrf(): string
{
    return '<input type="hidden" name="csrf" value="' . escaparTexto(obtenerTokenCsrf()) . '">';
}

/**
 * Comprueba el token CSRF recibido por POST o en la cabecera X-CSRF-Token.
 */
function tokenCsrfValido(): bool
{
    $tokenRecibido = (string)($_POST['csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    $tokenSesion = (string)($_SESSION['csrf_token'] ?? '');

    return $tokenSesion !== '' && $tokenRecibido !== '' && hash_equals($tokenSesion, $tokenRecibido);
}

/**
 * Exige que la petición sea POST y que tenga un token CSRF válido.
 * Si falla, responde en JSON (peticiones AJAX) o redirige con un mensaje.
 */
function exigirPostConCsrf(string $rutaRetorno, bool $respuestaJson = false): void
{
    $esPost = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';

    if ($esPost && tokenCsrfValido()) {
        return;
    }

    $mensaje = 'La solicitud no es válida o la sesión expiró. Recarga la página e inténtalo de nuevo.';

    if ($respuestaJson) {
        http_response_code(403);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['exito' => false, 'mensaje' => $mensaje], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $separador = str_contains($rutaRetorno, '?') ? '&' : '?';
    redireccionar($rutaRetorno . $separador . 'tipo=error&mensaje=' . urlencode($mensaje));
}

/**
 * Convierte una excepción en un mensaje apto para el usuario.
 * Solo se muestran los mensajes de validación propios del sistema
 * (RuntimeException) y los de las reglas de la base de datos
 * (SQLSTATE 45000). Lo demás se registra en el log del servidor.
 */
function mensajeErrorSeguro(Throwable $error, string $mensajeGenerico): string
{
    if ($error instanceof PDOException) {
        $estadoSql = (string)($error->errorInfo[0] ?? $error->getCode());

        if ($estadoSql === '45000' && !empty($error->errorInfo[2])) {
            return (string)$error->errorInfo[2];
        }

        error_log('[LabControl] ' . $error->getMessage());
        return $mensajeGenerico;
    }

    if ($error instanceof RuntimeException && $error->getMessage() !== '') {
        return $error->getMessage();
    }

    error_log('[LabControl] ' . $error->getMessage());
    return $mensajeGenerico;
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

/** Fila compartida por el inventario completo y su búsqueda AJAX. */
function renderizarFilaInventarioCompleto(array $u): string {
    $contable = $u['eTipoInventario'] === 'CONTABLE';
    $url = 'detalle.php?' . ($contable ? 'idArticulo=' . (int)$u['idArticulo'] : 'idUnidad=' . (int)$u['idUnidadInventario']);
    $nombre = escaparTexto($u['vNombre']);
    if ($u['vMarcaModelo']) $nombre .= '<br><small>' . escaparTexto($u['vMarcaModelo']) . '</small>';
    if (!empty($u['serieGrupo'])) $nombre .= '<br><small>Serie: ' . escaparTexto($u['serieGrupo']) . '</small>';
    // Mostrar un único estado: disponible si queda alguna unidad disponible.
    // Los conteos detallados se conservan en la ficha del artículo.
    $disponibilidad = $contable
        ? ((int)$u['totalDisponibles'] > 0 ? 'DISPONIBLE' : ((int)$u['totalPrestadas'] > 0 ? 'PRESTADO' : 'NO_DISPONIBLE'))
        : $u['eDisponibilidad'];
    $etiquetas = [
        'DISPONIBLE' => ['etiqueta-verde', 'Disponible'],
        'PRESTADO' => ['etiqueta-amarilla', 'Prestado'],
        'NO_DISPONIBLE' => ['etiqueta-roja', 'No disponible'],
    ];
    [$clase, $texto] = $etiquetas[$disponibilidad] ?? $etiquetas['NO_DISPONIBLE'];
    $estado = '<span class="etiqueta ' . $clase . '">' . $texto . '</span>';
    return '<tr><td>' . $nombre . '</td><td>' . escaparTexto($u['ubicaciones']) . '</td><td>' . (int)$u['totalUnidades'] . '</td><td>' . $estado . '</td><td><a class="boton boton-secundario" href="' . $url . '" data-popup-url="' . $url . '">Ver detalles</a></td></tr>';
}

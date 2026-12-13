<?php
require_once dirname(__DIR__, 2) . '/includes/config.php';
require_once dirname(__DIR__, 2) . '/includes/conexion.php';
require_once dirname(__DIR__, 2) . '/includes/funciones.php';
require_once dirname(__DIR__, 2) . '/includes/autenticacion.php';
require_once dirname(__DIR__, 2) . '/includes/ubicaciones.php';
exigirAutenticacion();
/**
 * Endpoint AJAX único para búsqueda en tiempo real sobre toda la base de datos.
 * Responde a consultas con debounce actualizando resultados y paginación en vivo.
 */

header('Content-Type: application/json; charset=utf-8');

$tipo = trim($_GET['tipo'] ?? 'completo');
$paginaActual = obtenerPaginaActual();

try {
    $parametrosFiltro = leerFiltrosInventario();
    $busqueda = $parametrosFiltro['buscar'];

    /* Filtros que se conservan en los enlaces de paginación. */
    $parametrosBase = array_filter($parametrosFiltro, fn($valor) => $valor !== '');

    if ($tipo === 'contable') {
        $resultado = consultarInventarioContable($conexion, $parametrosFiltro, $paginaActual, 10);
        $registros = $resultado['registros'];
        $paginacion = $resultado['paginacion'];

        $htmlFilas = '';
        if (empty($registros)) {
            $htmlFilas = '<tr><td colspan="6" style="text-align:center; padding: 26px; color: var(--texto-suave);">No se encontraron artículos.</td></tr>';
        } else {
            foreach ($registros as $articulo) {
                $htmlFilas .= '<tr>';
                $htmlFilas .= '<td>' . escaparTexto($articulo['vNombre']) . '</td>';
                $htmlFilas .= '<td>' . escaparTexto($articulo['vMarcaModelo'] ?: '—') . '</td>';
                $htmlFilas .= '<td>' . escaparTexto($articulo['ubicaciones'] ?: 'Sin ubicación') . '</td>';
                $htmlFilas .= '<td>' . (int)$articulo['totalUnidades'] . '</td>';
                $htmlFilas .= '<td><span class="etiqueta etiqueta-verde">' . (int)$articulo['totalDisponibles'] . '</span></td>';
                $htmlFilas .= '<td><a class="boton boton-secundario" href="detalle.php?idArticulo=' . (int)$articulo['idArticulo'] . '" data-popup-url="detalle.php?idArticulo=' . (int)$articulo['idArticulo'] . '">Ver detalles</a></td>';
                $htmlFilas .= '</tr>';
            }
        }

    } elseif ($tipo === 'no_contable') {
        $resultado = consultarInventarioNoContable($conexion, $parametrosFiltro, $paginaActual, 12);
        $registros = $resultado['registros'];
        $paginacion = $resultado['paginacion'];

        $htmlFilas = '';
        if (empty($registros)) {
            $htmlFilas = '<tr><td colspan="4" style="text-align:center; padding: 26px; color: var(--texto-suave);">No se encontraron artículos.</td></tr>';
        } else {
            foreach ($registros as $unidad) {
                $claseEtiqueta = ($unidad['eDisponibilidad'] === 'DISPONIBLE') ? 'etiqueta-verde' : 'etiqueta-amarilla';
                $htmlFilas .= '<tr>';
                $htmlFilas .= '<td>' . escaparTexto($unidad['vNombre']) . '</td>';
                $htmlFilas .= '<td>' . escaparTexto(textoUbicacionListado($unidad)) . '</td>';
                $htmlFilas .= '<td><span class="etiqueta ' . $claseEtiqueta . '">' . escaparTexto($unidad['eDisponibilidad']) . '</span></td>';
                $htmlFilas .= '<td><a class="boton boton-secundario" href="detalle.php?idUnidad=' . (int)$unidad['idUnidadInventario'] . '" data-popup-url="detalle.php?idUnidad=' . (int)$unidad['idUnidadInventario'] . '">Ver detalles</a></td>';
                $htmlFilas .= '</tr>';
            }
        }

    } else {
        // Inventario completo con filtros combinados
        $resultado = consultarInventarioCompleto($conexion, $parametrosFiltro, $paginaActual, 15);
        $registros = $resultado['registros'];
        $paginacion = $resultado['paginacion'];

        $htmlFilas = '';
        if (empty($registros)) {
            $htmlFilas = '<tr><td colspan="4" style="text-align:center; padding: 26px; color: var(--texto-suave);">No se encontraron artículos con los criterios seleccionados.</td></tr>';
        } else {
            foreach ($registros as $unidad) {
                $estadoVisual = $unidad['eDisponibilidad'];
                $claseEtiqueta = $estadoVisual === 'DISPONIBLE' ? 'etiqueta-verde' : 'etiqueta-amarilla';
                $htmlFilas .= '<tr>';
                $htmlFilas .= '<td>' . escaparTexto($unidad['vNombre']) . '</td>';
                $htmlFilas .= '<td>' . escaparTexto(textoUbicacionListado($unidad)) . '</td>';
                $htmlFilas .= '<td><span class="etiqueta ' . $claseEtiqueta . '">' . escaparTexto($estadoVisual) . '</span></td>';
                $htmlFilas .= '<td><a class="boton boton-secundario" href="detalle.php?idUnidad=' . (int)$unidad['idUnidadInventario'] . '" data-popup-url="detalle.php?idUnidad=' . (int)$unidad['idUnidadInventario'] . '">Ver detalles</a></td>';
                $htmlFilas .= '</tr>';
            }
        }

    }

    $htmlPaginacion = renderizarPaginacion(
        $paginacion['paginaActual'],
        $paginacion['totalPaginas'],
        'foco-inventario',
        $parametrosBase
    );

    echo json_encode([
        'exito'          => true,
        'total'          => $paginacion['totalRegistros'],
        'paginaActual'   => $paginacion['paginaActual'],
        'totalPaginas'   => $paginacion['totalPaginas'],
        'porPagina'      => $paginacion['porPagina'],
        'htmlFilas'      => $htmlFilas,
        'htmlPaginacion' => $htmlPaginacion
    ], JSON_UNESCAPED_UNICODE);
    exit;

} catch (Throwable $error) {
    error_log('[LabControl] buscar_inventario: ' . $error->getMessage());
    http_response_code(500);
    echo json_encode([
        'exito'   => false,
        'mensaje' => 'No fue posible procesar la búsqueda.'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

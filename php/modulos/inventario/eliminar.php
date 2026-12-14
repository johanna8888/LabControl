<?php
require_once dirname(__DIR__, 2) . '/includes/config.php';
require_once dirname(__DIR__, 2) . '/includes/conexion.php';
require_once dirname(__DIR__, 2) . '/includes/funciones.php';
require_once dirname(__DIR__, 2) . '/includes/autenticacion.php';
exigirAutenticacion();
$id = obtenerIdGet('id');
$q=$conexion->prepare('SELECT idArticulo FROM tbl_unidades_inventario WHERE idUnidadInventario=? AND bActivo=1');
$q->execute([$id]);
$articulo=$q->fetchColumn();
if (!$articulo) { http_response_code(404); exit('Unidad inválida.'); }
redireccionar('php/modulos/inventario/eliminar_unidades.php?articulo='.(int)$articulo.'&unidad='.(int)$id.(($_GET['popup']??'')==='1'?'&popup=1':''));

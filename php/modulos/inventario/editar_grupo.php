<?php
require_once dirname(__DIR__, 2) . '/includes/config.php';
require_once dirname(__DIR__, 2) . '/includes/funciones.php';
require_once dirname(__DIR__, 2) . '/includes/autenticacion.php';
exigirAutenticacion();
require_once dirname(__DIR__, 2) . '/includes/conexion.php';
require_once dirname(__DIR__, 2) . '/includes/clasificacion_inventario.php';
$idArticulo = obtenerIdGet('idArticulo');
$popup = ($_GET['popup'] ?? '') === '1' ? '&popup=1' : '';
$ruta = 'php/modulos/inventario/editar_grupo.php?idArticulo=' . (int)$idArticulo . $popup;
if (!$idArticulo) { http_response_code(400); exit('Artículo inválido.'); }
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    exigirPostConCsrf($ruta);
    $nombre = trim((string)($_POST['nombre'] ?? ''));
    $modelo = trim((string)($_POST['marcaModelo'] ?? ''));
    try {
        if (mb_strlen($nombre) < 2 || mb_strlen($nombre) > 150 || mb_strlen($modelo) > 150) throw new RuntimeException('Revisa el nombre y modelo del artículo.');
        $conexion->beginTransaction();
        $q = $conexion->prepare("SELECT idArticulo FROM tbl_articulos WHERE idArticulo=? AND bActivo=1 AND eTipoInventario='CONTABLE' FOR UPDATE");
        $q->execute([$idArticulo]);
        if (!$q->fetchColumn()) throw new RuntimeException('El artículo contable no existe.');
        $q = $conexion->prepare("SELECT idUnidadInventario, vNumeroSerie FROM tbl_unidades_inventario WHERE idArticulo=? AND bActivo=1 FOR UPDATE");
        $q->execute([$idArticulo]);
        $unidades = $q->fetchAll();
        if (!$unidades) throw new RuntimeException('El grupo no tiene unidades contables válidas.');
        $conexion->prepare('UPDATE tbl_articulos SET vNombre=?,vMarcaModelo=? WHERE idArticulo=?')->execute([$nombre,$modelo !== '' ? $modelo : null,$idArticulo]);
        $mapa = reconciliarInventario($conexion);
        $idArticulo = $mapa[(int)$unidades[0]['idUnidadInventario']] ?? $idArticulo;
        $conexion->commit();
        redireccionar('php/modulos/inventario/detalle.php?idArticulo='.$idArticulo.$popup.'&mensaje='.urlencode('Artículo actualizado correctamente.'));
    } catch (Throwable $e) {
        if ($conexion->inTransaction()) $conexion->rollBack();
        redireccionar($ruta.'&tipo=error&mensaje='.urlencode(mensajeErrorSeguro($e,'No fue posible actualizar el artículo.')));
    }
}
$q=$conexion->prepare("SELECT vNombre,vMarcaModelo FROM tbl_articulos WHERE idArticulo=? AND bActivo=1 AND eTipoInventario='CONTABLE'");
$q->execute([$idArticulo]); $articulo=$q->fetch();
if (!$articulo) { http_response_code(404); exit('Artículo no encontrado.'); }
$q=$conexion->prepare("SELECT u.idUnidadInventario,u.vNumeroInventario,u.vNumeroResguardo,u.eDisponibilidad,l.vNombreUbicacion,p.vNombreUbicacion AS superior FROM tbl_unidades_inventario u LEFT JOIN tbl_ubicaciones l ON l.idUbicacion=u.idUbicacion LEFT JOIN tbl_ubicaciones p ON p.idUbicacion=l.idUbicacionPadre WHERE u.idArticulo=? AND u.bActivo=1 ORDER BY u.idUnidadInventario");
$q->execute([$idArticulo]); $unidades=$q->fetchAll();
require_once dirname(__DIR__, 2) . '/includes/encabezado.php';
?>
<section class="hero"><div><p class="hero-etiqueta">Inventario</p><h1>Editar artículo</h1></div></section>
<section class="seccion">
<form class="formulario" method="post" action="?idArticulo=<?= (int)$idArticulo ?><?= escaparTexto($popup) ?>" data-avisar-cambios>
    <?= campoCsrf() ?>
    <p>Los cambios de nombre y modelo se aplicarán a las <?= count($unidades) ?> unidades del artículo.</p>
    <div class="formulario-grid">
        <div class="campo"><label for="nombreGrupo">Nombre del artículo</label><input id="nombreGrupo" name="nombre" required minlength="2" maxlength="150" value="<?= escaparTexto($articulo['vNombre']) ?>"></div>
        <div class="campo"><label for="modeloGrupo">Marca / modelo</label><input id="modeloGrupo" name="marcaModelo" maxlength="150" value="<?= escaparTexto($articulo['vMarcaModelo'] ?? '') ?>"></div>
    </div>
    <div class="ficha-acciones"><button class="boton" type="submit">Guardar cambios</button><a class="boton boton-secundario" href="detalle.php?idArticulo=<?= (int)$idArticulo ?><?= escaparTexto($popup) ?>">Cancelar</a></div>
</form>
</section>
<?php if ($unidades): ?>
<section class="seccion">
<details class="panel-componentes panel-consulta-contenido">
<summary><span>Editar datos de una unidad <small>Solo si necesitas modificar sus identificadores, ubicación, imágenes o componentes.</small></span></summary>
<div class="contenido-componentes">
<form class="formulario" action="formulario.php" method="get">
<?php if ($popup): ?><input type="hidden" name="popup" value="1"><?php endif; ?>
<div class="campo"><label for="unidadEditar">Seleccionar unidad</label><select id="unidadEditar" name="id" required>
<?php foreach ($unidades as $u): ?>
<option value="<?= (int)$u['idUnidadInventario'] ?>"><?= escaparTexto('Unidad #'.$u['idUnidadInventario'].' · '.($u['superior'] ? $u['superior'].' / ' : '').($u['vNombreUbicacion'] ?: 'Sin ubicación').($u['vNumeroInventario'] ? ' · Inv. '.$u['vNumeroInventario'] : '').($u['vNumeroResguardo'] ? ' · Resg. '.$u['vNumeroResguardo'] : '').' · '.$u['eDisponibilidad']) ?></option>
<?php endforeach; ?>
</select></div><button class="boton boton-secundario" type="submit">Editar unidad seleccionada</button>
</form></div></details>
</section>
<?php endif; ?>
<?php require_once dirname(__DIR__, 2) . '/includes/pie.php'; ?>

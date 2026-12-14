<?php
// Vista compartida de consulta administrativa; las cantidades pertenecen a cada caja física.
foreach ($cajasVisuales as $cajaVisual):
    $idCajaVisual=(int)$cajaVisual['idUnidadInventario'];
    $gruposCaja=agruparContenidoVisual($cajaVisual['contenido']);
    $tablaCaja='tablaCaja'.$idCajaVisual;
    $notaCaja=trim((string)$cajaVisual['vObservaciones']);
?>
<section class="seccion contenido-caja-visible">
    <div class="cabecera-seccion-inline">
        <div><h2><?= escaparTexto($cajaVisual['vNombre']) ?> — Contenido</h2>
        <p class="texto-suave"><?= count($gruposCaja) ?> registros de componentes · <?= count($cajaVisual['contenido']) ?> unidades vinculadas<?= count($cajasVisuales)>1 ? ' · Caja / kit #'.$idCajaVisual : '' ?></p></div>
        <?php if (!empty($mostrarAccesoCaja)): ?><a class="boton boton-secundario" href="detalle.php?idUnidad=<?= $idCajaVisual ?><?= $sufijoPopup ?>">Ver detalles de la caja</a><?php endif; ?>
    </div>
    <?php if ($notaCaja !== '' && mb_strtolower($notaCaja) !== 'sin observaciones'): ?>
    <div class="nota-contenido-caja"><strong>Observaciones registradas de la caja</strong><p><?= nl2br(escaparTexto($notaCaja)) ?></p></div>
    <?php endif; ?>
    <?php if (!$gruposCaja): ?>
        <p class="texto-suave">No hay componentes vinculados individualmente. Las observaciones, si existen, describen el contenido registrado; no representan existencias verificadas por el sistema.</p>
    <?php else: ?>
        <div class="campo filtro-contenido-ubicacion"><label for="buscar<?= $tablaCaja ?>">Buscar dentro de esta caja</label><input id="buscar<?= $tablaCaja ?>" type="search" placeholder="Artículo, modelo o serie..." data-busqueda-contenido="#<?= $tablaCaja ?>"><p class="texto-suave" data-resultados-contenido="<?= $tablaCaja ?>" aria-live="polite"></p></div>
        <div class="tabla-responsive"><table id="<?= $tablaCaja ?>" data-paginar="10"><thead><tr><th>Artículo</th><th>Cantidad</th><th>Disponibles</th><th>Prestadas</th><th>No disponibles</th><th>Detalles</th></tr></thead><tbody>
        <?php foreach($gruposCaja as $grupoCaja): $uCaja=$grupoCaja['unidades'][0]; $contableCaja=$uCaja['eTipoInventario']==='CONTABLE'; $urlCaja='detalle.php?'.($contableCaja?'idArticulo='.(int)$uCaja['idArticulo']:'idUnidad='.(int)$uCaja['idUnidadInventario']); ?>
        <tr><td><strong><?= escaparTexto($grupoCaja['nombre']) ?></strong><?php if($grupoCaja['modelo']): ?><small><?= escaparTexto($grupoCaja['modelo']) ?></small><?php endif; ?><?php if($uCaja['vNumeroSerie']): ?><small>Serie: <?= escaparTexto($uCaja['vNumeroSerie']) ?></small><?php endif; ?><?php if(!$contableCaja && ($uCaja['vNumeroInventario'] || $uCaja['vNumeroResguardo'])): ?><small><?= escaparTexto(implode(' / ',array_filter([$uCaja['vNumeroInventario'],$uCaja['vNumeroResguardo']]))) ?></small><?php endif; ?></td><td><strong><?= count($grupoCaja['unidades']) ?></strong></td><td><span class="etiqueta etiqueta-verde"><?= $grupoCaja['disponibles'] ?></span></td><td><?= $grupoCaja['prestadas'] ?></td><td><?= $grupoCaja['noDisponibles'] ?></td><td><a class="boton boton-secundario" href="<?= escaparTexto($urlCaja.$sufijoPopup) ?>" data-popup-url="<?= escaparTexto($urlCaja) ?>">Ver detalles</a></td></tr>
        <?php endforeach; ?></tbody></table></div>
        <p class="texto-suave">Las cantidades corresponden únicamente a esta caja. Ver detalles abre la ficha general del artículo.</p>
    <?php endif; ?>
</section>
<?php endforeach; ?>

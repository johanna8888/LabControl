<?php
require_once dirname(__DIR__,2).'/includes/config.php';
require_once dirname(__DIR__,2).'/includes/conexion.php';
require_once dirname(__DIR__,2).'/includes/funciones.php';
require_once dirname(__DIR__,2).'/includes/autenticacion.php';
exigirAutenticacion();
$id=obtenerIdGet('id');
$historial=isset($_GET['historial']);
$popup=($_GET['popup']??'')==='1';
$q=$conexion->prepare('SELECT * FROM tbl_prestamos WHERE idPrestamo=?'); $q->execute([$id]); $base=$q->fetch();
if(!$base){http_response_code(404); exit('Préstamo no encontrado.');}
function filasFolio(PDO $db,array $base,bool $lock=false): array {
    $f=$base['vFolioPrestamo'];
    $where=$f?'p.vFolioPrestamo=?':'p.idPrestamo=?';
    $q=$db->prepare("SELECT p.*,u.vNumeroSerie,u.vNumeroInventario,u.vNumeroResguardo,a.idArticulo,a.vNombre,a.vMarcaModelo,a.eTipoInventario, EXISTS(SELECT 1 FROM tbl_componentes_unidad c WHERE c.idUnidadPadre=u.idUnidadInventario OR c.idUnidadHija=u.idUnidadInventario) vinculado FROM tbl_prestamos p JOIN tbl_unidades_inventario u ON u.idUnidadInventario=p.idUnidadInventario JOIN tbl_articulos a ON a.idArticulo=u.idArticulo WHERE $where ORDER BY p.idPrestamo".($lock?' FOR UPDATE':''));
    $q->execute([$f?:$base['idPrestamo']]); return $q->fetchAll();
}
function gruposFolio(array $filas): array {
    $g=[]; foreach($filas as $r){
        $ids=array_filter(array_map('trim',[(string)$r['vNumeroSerie'],(string)$r['vNumeroInventario'],(string)$r['vNumeroResguardo']]),fn($s)=>$s!=='');
        $esContable=strtoupper((string)$r['eTipoInventario'])==='CONTABLE';
        $k=$esContable?'a'.$r['idArticulo']:'u'.$r['idUnidadInventario'];
        if(!isset($g[$k])) $g[$k]=[
            'nombre'=>$r['vNombre'],
            'modelo'=>$r['vMarcaModelo']?:'',
            'serie'=>$esContable?(string)$r['vNumeroSerie']:'',
            'ident'=>$esContable?'':($ids?implode(' / ',$ids):'Unidad #'.$r['idUnidadInventario']),
            'agrupado'=>$esContable,
            'total'=>0,
            'pend'=>[],
            'dev'=>0,
            'cancel'=>0
        ];
        $g[$k]['total']++;
        if(in_array($r['eEstadoPrestamo'],['ACTIVO','ATRASADO'],true)) $g[$k]['pend'][]=$r;
        elseif($r['eEstadoPrestamo']==='DEVUELTO') $g[$k]['dev']++;
        else $g[$k]['cancel']++;
    }
    return $g;
}
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
    try {
        if(!tokenCsrfValido()||$historial) throw new RuntimeException('Solicitud no válida.');
        $cant=$_POST['cantidad']??[]; if(!is_array($cant)) throw new RuntimeException('Cantidades inválidas.');
        $conexion->beginTransaction();
        $grupos=gruposFolio(filasFolio($conexion,$base,true)); $seleccion=[];
        foreach($cant as $k=>$n){
            if(!isset($grupos[$k])||!is_string($n)||!preg_match('/^\d+$/D',$n)|| (int)$n>count($grupos[$k]['pend'])) throw new RuntimeException('Las cantidades superan las unidades pendientes o el préstamo cambió.');
            foreach(array_slice($grupos[$k]['pend'],0,(int)$n) as $r) $seleccion[]=$r;
        }
        if(!$seleccion) throw new RuntimeException('Selecciona al menos una unidad.');
        $obs=trim($_POST['observaciones']??''); if(mb_strlen($obs)>1500) throw new RuntimeException('Observaciones demasiado largas.');
        $actualizar=$conexion->prepare("UPDATE tbl_prestamos SET eEstadoPrestamo='DEVUELTO',dtFechaDevolucionReal=NOW(),vObservacionesDevolucion=? WHERE idPrestamo=? AND eEstadoPrestamo IN ('ACTIVO','ATRASADO')");
        $dano=$conexion->prepare("SELECT COUNT(*) FROM tbl_reportes_dano WHERE idUnidadInventario=? AND eEstadoReporte='ABIERTO'");
        $unidad=$conexion->prepare('UPDATE tbl_unidades_inventario SET eDisponibilidad=? WHERE idUnidadInventario=?');
        foreach($seleccion as $r){$actualizar->execute([$obs?:null,$r['idPrestamo']]); if($actualizar->rowCount()!==1) throw new RuntimeException('El préstamo cambió.'); $dano->execute([$r['idUnidadInventario']]); $unidad->execute([(int)$dano->fetchColumn()>0?'NO_DISPONIBLE':'DISPONIBLE',$r['idUnidadInventario']]);}
        $conexion->commit();
        if($popup){ echo '<script>window.parent.postMessage({accion:"recargar-y-cerrar-popup",mensaje:"Devolución registrada correctamente"},"*");</script>'; exit; }
        redireccionar('php/modulos/prestamos/index.php?mensaje='.urlencode('Devolución registrada correctamente'));
    }catch(Throwable $e){if($conexion->inTransaction())$conexion->rollBack(); $error=$e instanceof RuntimeException?$e->getMessage():'No fue posible registrar la devolución.';}
}
$grupos=gruposFolio(filasFolio($conexion,$base)); uasort($grupos,fn($a,$b)=>strnatcasecmp($a['nombre'],$b['nombre']));
require_once dirname(__DIR__,2).'/includes/encabezado.php';
?>
<section class="hero hero-prestamo-detalle">
    <div>
        <p class="hero-etiqueta">Préstamos</p>
        <h1>Detalles del préstamo</h1>
        <p>Folio: <?= escaparTexto($base['vFolioPrestamo']?:'P-'.$id) ?></p>
    </div>
</section>
<section class="seccion folio-detalle">
<?php if(!$popup): ?><div class="folio-encabezado-acciones"><a class="boton boton-secundario" href="<?= $historial?'historial.php':'index.php' ?>">Regresar</a></div><?php endif; ?>
<?php if($error): ?><div class="mensaje mensaje-error" role="alert"><?= escaparTexto($error) ?></div><?php endif; ?>
<div class="folio-persona folio-persona-card">
<div><span>Nombre</span><strong><?= escaparTexto($base['vNombrePersona']) ?></strong></div>
<div><span>Tipo de persona</span><strong><?= escaparTexto(ucfirst(strtolower($base['eTipoPersona']))) ?></strong></div>
<div><span>Matrícula / No. empleado</span><strong><?= escaparTexto($base['vIdentificador']) ?></strong></div>
<div><span>Fecha de salida</span><strong><?= escaparTexto(date('d/m/Y · H:i',strtotime($base['dtFechaPrestamo']))) ?></strong></div>
</div>
<?php $pendientes=array_sum(array_map(fn($g)=>count($g['pend']),$grupos)); ?>
<div class="folio-subseccion-titulo"><h2>Artículos prestados</h2><p><?= $historial ? 'Consulta el resumen del folio y el estado de sus artículos.' : 'Indica cuántas unidades deseas devolver de este préstamo.' ?></p></div>
<form method="post" class="formulario formulario-folio" id="formDevolucionFolio">
<?= campoCsrf() ?>
<div class="tabla-responsive folio-tabla"><table><thead><tr><th>Artículo</th><th>Prestadas</th><?php if(!$historial): ?><th>Por devolver</th><?php else: ?><th>Devueltas</th><th>Pendientes</th><?php endif; ?></tr></thead><tbody>
<?php foreach($grupos as $k=>$g): $n=count($g['pend']); if(!$historial&&!$n) continue; ?>
<tr>
<td>
    <strong><?= escaparTexto($g['nombre']) ?></strong>
    <?php if(!empty($g['serie'])): ?><small>Serie: <?= escaparTexto($g['serie']) ?></small><?php endif; ?><?php if($g['modelo']): ?><small>Marca / modelo: <?= escaparTexto($g['modelo']) ?></small><?php endif; ?>
    <?php if($g['ident']): ?><small><?= escaparTexto($g['ident']) ?></small><?php elseif($g['agrupado']): ?><small><?= $historial ? ('Unidades registradas: '.(int)$g['total']) : ('Unidades agrupadas: '.(int)$n) ?></small><?php endif; ?>
    <?php if($historial&&$g['cancel']): ?><small>Canceladas: <?= (int)$g['cancel'] ?></small><?php endif; ?>
</td>
<td><span class="folio-cantidad"><?= $historial?(int)$g['total']:(int)$n ?></span></td>
<?php if(!$historial): ?>
<td><input class="cantidad-devolucion" aria-label="Cantidad a devolver de <?= escaparTexto($g['nombre']) ?>" type="number" name="cantidad[<?= $k ?>]" min="0" max="<?= $n ?>" step="1" value="0" required></td>
<?php else: ?>
<td><span class="folio-cantidad"><?= (int)$g['dev'] ?></span></td><td><span class="folio-cantidad"><?= (int)$n ?></span></td>
<?php endif; ?>
</tr>
<?php endforeach; ?><?php if(!$historial&&!$pendientes): ?><tr><td colspan="3">No quedan unidades pendientes.</td></tr><?php endif; ?></tbody></table></div>
<?php if(!$historial && $pendientes): ?>
<div class="folio-resumen" data-pendientes="<?= $pendientes ?>"><div><span>Total a devolver</span><strong><span id="totalDevolucion">0</span> unidades</strong></div><div><span>Unidades pendientes</span><strong><span id="restantesDevolucion"><?= $pendientes ?></span> unidades</strong></div></div>
<div class="campo"><label for="obsFolio">Observaciones de devolución (opcional)</label><textarea name="observaciones" id="obsFolio" maxlength="1500" rows="2"></textarea></div>
<div class="acciones-devolucion folio-acciones"><button class="boton boton-secundario" type="button" id="seleccionarDevolucion">Seleccionar todo</button><button class="boton" type="submit" id="confirmarDevolucion" disabled>Registrar devolución</button></div>
<?php endif; ?></form></section>
<script src="<?= escaparTexto(urlRecurso('js/devolucion-folio.js')) ?>"></script>
<?php require_once dirname(__DIR__,2).'/includes/pie.php'; ?>

<?php
/** Contenido físico de una unidad, no del modelo compartido. */
function componentesUnidad(PDO $db, int $id, bool $soloActivos = false): array {
    $q=$db->prepare('SELECT u.idUnidadInventario,a.idArticulo,a.vNombre,a.vMarcaModelo,a.eTipoInventario,u.vNumeroSerie,u.vNumeroInventario,u.vNumeroResguardo,u.eDisponibilidad FROM tbl_componentes_unidad c JOIN tbl_unidades_inventario u ON u.idUnidadInventario=c.idUnidadHija JOIN tbl_articulos a ON a.idArticulo=u.idArticulo WHERE c.idUnidadPadre=?'.($soloActivos?' AND u.bActivo=1 AND a.bActivo=1':'').' ORDER BY a.vNombre,u.idUnidadInventario');
    $q->execute([$id]); return $q->fetchAll();
}
/** Agrupa únicamente unidades contables; conserva los identificadores individuales. */
function agruparContenidoVisual(array $unidades): array {
    $grupos = [];
    foreach ($unidades as $unidad) {
        $contable = ($unidad['eTipoInventario'] ?? '') === 'CONTABLE';
        $clave = $contable ? 'a:' . (int)$unidad['idArticulo'] : 'u:' . (int)$unidad['idUnidadInventario'];
        if (!isset($grupos[$clave])) {
            $grupos[$clave] = ['nombre'=>$unidad['vNombre'], 'modelo'=>$unidad['vMarcaModelo'], 'unidades'=>[], 'disponibles'=>0, 'prestadas'=>0, 'noDisponibles'=>0];
        }
        $grupos[$clave]['unidades'][] = $unidad;
        $campo = match($unidad['eDisponibilidad']) { 'DISPONIBLE'=>'disponibles', 'PRESTADO'=>'prestadas', default=>'noDisponibles' };
        $grupos[$clave][$campo]++;
    }
    return array_values($grupos);
}
/** Contenedores con componentes activos o nombre de caja/kit; las notas no crean existencias. */
function consultarCajasVisuales(PDO $db, array $ids = [], ?int $ubicacion = null): array {
    if (!$ids && $ubicacion === null) return [];
    $where = $ubicacion !== null ? 'p.idUbicacion = ?' : 'p.idUnidadInventario IN ('.implode(',',array_fill(0,count($ids),'?')).')';
    $q=$db->prepare("SELECT p.idUnidadInventario,p.idArticulo,p.vObservaciones,p.vNumeroSerie,p.vNumeroInventario,p.vNumeroResguardo,a.vNombre,a.vMarcaModelo,a.eTipoInventario FROM tbl_unidades_inventario p JOIN tbl_articulos a ON a.idArticulo=p.idArticulo WHERE $where AND p.bActivo=1 AND a.bActivo=1 AND (LOWER(a.vNombre) REGEXP '^(caja|kit)( |$)' OR EXISTS (SELECT 1 FROM tbl_componentes_unidad c JOIN tbl_unidades_inventario h ON h.idUnidadInventario=c.idUnidadHija WHERE c.idUnidadPadre=p.idUnidadInventario AND h.bActivo=1)) ORDER BY a.vNombre,p.idUnidadInventario");
    $q->execute($ubicacion !== null ? [$ubicacion] : $ids);
    $cajas=[];
    foreach($q->fetchAll() as $caja) { $caja['contenido']=componentesUnidad($db,(int)$caja['idUnidadInventario'],true); $cajas[]=$caja; }
    return $cajas;
}
function ampliarConComponentes(PDO $db,array $ids,bool $traslado=false): array {
    $ids=array_values(array_unique(array_map('intval',$ids)));
    foreach ($ids as $id) {
        $q=$db->prepare('SELECT idUnidadInventario FROM tbl_unidades_inventario WHERE idUnidadInventario=? FOR UPDATE'); $q->execute([$id]); $q->fetchColumn();
        if ($traslado) {
            $q=$db->prepare('SELECT idUnidadPadre FROM tbl_componentes_unidad WHERE idUnidadHija=?'); $q->execute([$id]); $padre=$q->fetchColumn();
            if ($padre && !in_array((int)$padre,$ids,true)) throw new RuntimeException('Retira el componente de su caja antes de trasladarlo individualmente.');
        }
        foreach(componentesUnidad($db,$id) as $c) {
            if($c['eDisponibilidad']==='PRESTADO') throw new RuntimeException('Hay componentes prestados. Devuélvelos antes de continuar.');
            $ids[]=(int)$c['idUnidadInventario'];
        }
    }
    return array_values(array_unique($ids));
}
function guardarComponentesUnidad(PDO $db,int $padre,array $hijas): void {
    $hijas=array_values(array_unique(array_map('intval',$hijas)));
    if(count($hijas)>500 || in_array($padre,$hijas,true) || in_array(0,$hijas,true)) throw new RuntimeException('Selección de componentes inválida.');
    $actuales=array_map('intval',array_column(componentesUnidad($db,$padre),'idUnidadInventario'));
    $ids=array_unique(array_merge([$padre],$hijas,$actuales)); sort($ids);
    $q=$db->prepare('SELECT idUnidadInventario,eDisponibilidad,bActivo FROM tbl_unidades_inventario WHERE idUnidadInventario=? FOR UPDATE');
    foreach($ids as $id){$q->execute([$id]);$u=$q->fetch();if(!$u || !$u['bActivo'] || $u['eDisponibilidad']!=='DISPONIBLE') throw new RuntimeException('Para cambiar el contenido, todas las unidades deben estar disponibles.');}
    $del=$db->prepare('DELETE FROM tbl_componentes_unidad WHERE idUnidadPadre=? AND idUnidadHija=?');
    foreach(array_diff($actuales,$hijas) as $id) $del->execute([$padre,$id]);
    $ins=$db->prepare('INSERT INTO tbl_componentes_unidad(idUnidadPadre,idUnidadHija) VALUES(?,?)');
    foreach(array_diff($hijas,$actuales) as $id) $ins->execute([$padre,$id]);
}

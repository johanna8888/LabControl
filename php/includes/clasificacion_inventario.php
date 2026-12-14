<?php
/** La identidad de catálogo incluye nombre, modelo y serie compartida. */
function claveInventario(string $nombre, string $modelo, string $serie): string {
    return json_encode(array_map(static fn($v)=>(function_exists('mb_strtolower') ? mb_strtolower(trim($v),'UTF-8') : strtolower(strtr(trim($v), ['Á'=>'á','É'=>'é','Í'=>'í','Ó'=>'ó','Ú'=>'ú','Ñ'=>'ñ','Ü'=>'ü']))), [$nombre,$modelo,$serie]), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
}
function clasificarInventario(string $modelo, string $serie, int $cantidad = 1): string {
    return trim($serie) === '' || $cantidad > 1 ? 'CONTABLE' : 'NO_CONTABLE';
}
/** Crea un catálogo provisional; la reconciliación transaccional lo unifica antes del commit. */
function resolverArticuloInventario(PDO $conexion, string $nombre, string $modelo, string $tipo): int {
    $conexion->prepare('INSERT INTO tbl_articulos(vNombre,vMarcaModelo,eTipoInventario) VALUES(?,?,?)')->execute([$nombre,$modelo?:null,$tipo]);
    return (int)$conexion->lastInsertId();
}
/** Conserva los IDs físicos y reutiliza el catálogo existente siempre que no mezcle claves. */
function reconciliarInventario(PDO $db): array {
    if (!$db->inTransaction()) throw new LogicException('Se requiere una transacción.');
    $filas=$db->query('SELECT u.idUnidadInventario,u.idArticulo,u.vNumeroSerie,a.vNombre,a.vMarcaModelo,a.eTipoInventario FROM tbl_unidades_inventario u JOIN tbl_articulos a ON a.idArticulo=u.idArticulo WHERE a.bActivo=1 ORDER BY u.idArticulo,u.idUnidadInventario FOR UPDATE')->fetchAll();
    $grupos=[]; $clavesPorArticulo=[];
    foreach($filas as $r){
        $k=claveInventario($r['vNombre'],(string)$r['vMarcaModelo'],(string)$r['vNumeroSerie']);
        $grupos[$k][]=$r; $clavesPorArticulo[$r['idArticulo']][$k]=true;
    }
    $actualizar=$db->prepare('UPDATE tbl_unidades_inventario SET idArticulo=? WHERE idUnidadInventario=? AND idArticulo<>?');
    $tipo=$db->prepare('UPDATE tbl_articulos SET eTipoInventario=? WHERE idArticulo=?');
    $mapa=[];
    foreach($grupos as $k=>$grupo){
        $r=$grupo[0]; $t=clasificarInventario((string)$r['vMarcaModelo'],(string)$r['vNumeroSerie'],count($grupo));
        $destino=0;
        foreach($grupo as $u){if(count($clavesPorArticulo[$u['idArticulo']])===1){$destino=(int)$u['idArticulo'];break;}}
        if(!$destino) $destino=resolverArticuloInventario($db,$r['vNombre'],(string)$r['vMarcaModelo'],$t);
        $tipo->execute([$t,$destino]);
        foreach($grupo as $u){$actualizar->execute([$destino,$u['idUnidadInventario'],$destino]); $mapa[(int)$u['idUnidadInventario']]=$destino;}
    }
    $db->exec('UPDATE tbl_articulos a SET a.bActivo=0 WHERE a.bActivo=1 AND NOT EXISTS (SELECT 1 FROM tbl_unidades_inventario u WHERE u.idArticulo=a.idArticulo)');
    return $mapa;
}

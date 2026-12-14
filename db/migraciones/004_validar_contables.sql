-- Las primeras dos consultas deben devolver cero filas.
SELECT u.idUnidadInventario FROM tbl_unidades_inventario u JOIN tbl_articulos a ON a.idArticulo=u.idArticulo WHERE u.bActivo=1 AND a.bActivo=1 AND a.eTipoInventario <> IF(COALESCE(TRIM(u.vNumeroSerie),'')='','CONTABLE','NO_CONTABLE');
SELECT LOWER(TRIM(a.vNombre)) nombre, LOWER(TRIM(COALESCE(a.vMarcaModelo,''))) modelo, COUNT(DISTINCT a.idArticulo) grupos FROM tbl_articulos a JOIN tbl_unidades_inventario u ON u.idArticulo=a.idArticulo WHERE a.bActivo=1 AND u.bActivo=1 AND a.eTipoInventario='CONTABLE' GROUP BY nombre,modelo HAVING grupos>1;
SELECT a.vNombre,a.vMarcaModelo,COUNT(*) unidades FROM tbl_articulos a JOIN tbl_unidades_inventario u ON u.idArticulo=a.idArticulo WHERE a.bActivo=1 AND u.bActivo=1 AND a.vNombre LIKE '%Keystone%' GROUP BY a.idArticulo,a.vNombre,a.vMarcaModelo;
SELECT COUNT(*) total_unidades FROM tbl_unidades_inventario;

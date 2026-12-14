-- Todas las consultas de anomalías deben devolver cero filas.
SELECT u.idUnidadInventario FROM tbl_unidades_inventario u LEFT JOIN tbl_articulos a ON a.idArticulo=u.idArticulo WHERE a.idArticulo IS NULL;
SELECT u.idUnidadInventario FROM tbl_unidades_inventario u JOIN tbl_articulos a ON a.idArticulo=u.idArticulo WHERE u.bActivo=1 AND a.bActivo=1 AND a.eTipoInventario='CONTABLE' AND (COALESCE(TRIM(u.vNumeroSerie),'')<>'' OR COALESCE(TRIM(a.vMarcaModelo),'')='' OR LOWER(TRIM(a.vMarcaModelo)) REGEXP '^(n/?a|s/?m|sin modelo|no aplica|desconocido|generico|genérico|benq|cisco|epson|honor|ic network|intellinet|kenwood|lenovo|linksys|optronics|panduit|qian|sony|tp[- ]link|transcend|ubiquiti|[-.]+)$');
SELECT a.idArticulo,COUNT(*) AS unidades FROM tbl_articulos a JOIN tbl_unidades_inventario u ON a.idArticulo=u.idArticulo WHERE a.eTipoInventario='NO_CONTABLE' AND a.bActivo=1 AND u.bActivo=1 GROUP BY a.idArticulo HAVING COUNT(*)>1;
SELECT COUNT(*) AS total_unidades FROM tbl_unidades_inventario;

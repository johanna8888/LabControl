-- LabControl: agrupación sin serie, incluso sin modelo. Ejecutar en una copia respaldada y sin usuarios conectados.
-- No elimina unidades ni registros históricos. El modelo se toma del campo marca/modelo existente.
DELIMITER $$
DROP PROCEDURE IF EXISTS lc_reclasificar_sin_serie$$
CREATE PROCEDURE lc_reclasificar_sin_serie()
BEGIN
    DECLARE fin INT DEFAULT 0;
    DECLARE unidad, anterior, destino, cantidad INT UNSIGNED;
    DECLARE nombre, modelo VARCHAR(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
    DECLARE serie VARCHAR(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
    DECLARE tipo, tipoAnterior VARCHAR(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
    DECLARE activo TINYINT;
    DECLARE fecha DATETIME;
    DECLARE cur CURSOR FOR SELECT u.idUnidadInventario, u.idArticulo, a.vNombre, a.vMarcaModelo, u.vNumeroSerie, a.eTipoInventario, a.bActivo, a.dtFechaRegistro FROM tbl_unidades_inventario u JOIN tbl_articulos a ON a.idArticulo=u.idArticulo WHERE u.bActivo=1 AND a.bActivo=1 ORDER BY u.idUnidadInventario;
    DECLARE CONTINUE HANDLER FOR NOT FOUND SET fin=1;
    DECLARE EXIT HANDLER FOR SQLEXCEPTION BEGIN ROLLBACK; RESIGNAL; END;
    START TRANSACTION;
    OPEN cur;
    bucle: LOOP
        FETCH cur INTO unidad, anterior, nombre, modelo, serie, tipoAnterior, activo, fecha;
        IF fin=1 THEN LEAVE bucle; END IF;
        SET tipo=IF(COALESCE(TRIM(serie),'')='','CONTABLE','NO_CONTABLE');
        SET destino=NULL;
        IF tipo='CONTABLE' THEN
            SELECT MIN(a.idArticulo) INTO destino FROM tbl_articulos a WHERE a.bActivo=1 AND a.eTipoInventario='CONTABLE' AND LOWER(TRIM(a.vNombre)) COLLATE utf8mb4_unicode_ci = LOWER(TRIM(nombre)) COLLATE utf8mb4_unicode_ci AND LOWER(TRIM(COALESCE(a.vMarcaModelo,''))) COLLATE utf8mb4_unicode_ci = LOWER(TRIM(COALESCE(modelo,''))) COLLATE utf8mb4_unicode_ci AND NOT EXISTS (SELECT 1 FROM tbl_unidades_inventario u WHERE u.idArticulo=a.idArticulo AND COALESCE(TRIM(u.vNumeroSerie),'')<>'');
        ELSE
            SELECT COUNT(*) INTO cantidad FROM tbl_unidades_inventario WHERE idArticulo=anterior;
            IF cantidad=1 AND tipoAnterior='NO_CONTABLE' THEN SET destino=anterior; END IF;
        END IF;
        IF destino IS NULL THEN
            INSERT INTO tbl_articulos(vNombre,vMarcaModelo,eTipoInventario,bActivo,dtFechaRegistro) VALUES(nombre,modelo,tipo,activo,fecha);
            SET destino=LAST_INSERT_ID();
        END IF;
        IF destino<>anterior THEN
            UPDATE tbl_unidades_inventario SET idArticulo=destino WHERE idUnidadInventario=unidad;
            UPDATE tbl_articulos SET bActivo=0 WHERE idArticulo=anterior AND NOT EXISTS (SELECT 1 FROM tbl_unidades_inventario WHERE idArticulo=anterior);
        END IF;
    END LOOP;
    CLOSE cur;
    COMMIT;
END$$
DELIMITER ;
CALL lc_reclasificar_sin_serie();
DROP PROCEDURE lc_reclasificar_sin_serie;

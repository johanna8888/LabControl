-- =====================================================================
-- LabControl v1.1.0 — Reversión de la migración de ubicaciones y QR.
--
-- ATENCIÓN: elimina el historial de movimientos y los datos nuevos de las
-- ubicaciones (tipo, jerarquía, código, posición, foto). Las gavetas y
-- cajas creadas después de la migración se conservan como ubicaciones
-- simples. La forma más segura de volver atrás es restaurar el respaldo
-- previo (ver docs/INSTALACION.md, sección "Reversión").
--
-- tbl_usuarios NO se elimina: la usa el inicio de sesión.
--   mysql -u root -p db_laboratorio < db/migraciones/2026_12_ubicaciones_qr_reversion.sql
-- =====================================================================

SET NAMES utf8mb4;

DROP TRIGGER IF EXISTS trg_movimientos_no_actualizar;
DROP TRIGGER IF EXISTS trg_movimientos_no_eliminar;
DROP TRIGGER IF EXISTS trg_movimientos_detalle_no_actualizar;
DROP TRIGGER IF EXISTS trg_movimientos_detalle_no_eliminar;
DROP TRIGGER IF EXISTS trg_ubicaciones_antes_insertar;
DROP TRIGGER IF EXISTS trg_ubicaciones_antes_actualizar;
DROP TRIGGER IF EXISTS trg_unidades_antes_insertar_ubicacion;
DROP TRIGGER IF EXISTS trg_unidades_antes_actualizar_ubicacion;
DROP PROCEDURE IF EXISTS lc_validar_ubicacion_superior;

DROP TABLE IF EXISTS tbl_movimientos_ubicacion_detalle;
DROP TABLE IF EXISTS tbl_movimientos_ubicacion;

DELIMITER $$

DROP PROCEDURE IF EXISTS lc_reversion_v110 $$
CREATE PROCEDURE lc_reversion_v110()
BEGIN
    /* El nombre vuelve a ser único global: se detiene si hay repetidos. */
    IF EXISTS (SELECT 1 FROM tbl_ubicaciones
               GROUP BY LOWER(TRIM(vNombreUbicacion)) HAVING COUNT(*) > 1) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Reversión detenida: hay nombres de ubicación repetidos (p. ej. "Gaveta 01" en dos laboratorios). Renómbralos o restaura el respaldo.';
    END IF;

    /* Las ubicaciones dadas de baja vuelven a su estado anterior (inactivas). */
    IF EXISTS (SELECT 1 FROM information_schema.COLUMNS
               WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tbl_ubicaciones'
                 AND COLUMN_NAME = 'dtFechaBaja') THEN
        UPDATE tbl_ubicaciones SET bActivo = 0 WHERE dtFechaBaja IS NOT NULL;
    END IF;

    IF EXISTS (SELECT 1 FROM information_schema.TABLE_CONSTRAINTS
               WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'tbl_ubicaciones'
                 AND CONSTRAINT_NAME = 'fk_ubicacion_padre') THEN
        ALTER TABLE tbl_ubicaciones DROP FOREIGN KEY fk_ubicacion_padre;
    END IF;

    IF EXISTS (SELECT 1 FROM information_schema.TABLE_CONSTRAINTS
               WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'tbl_ubicaciones'
                 AND CONSTRAINT_NAME = 'chk_ubicacion_jerarquia') THEN
        ALTER TABLE tbl_ubicaciones
            DROP CHECK chk_ubicacion_jerarquia,
            DROP CHECK chk_ubicacion_codigo,
            DROP CHECK chk_ubicacion_activo,
            DROP CHECK chk_ubicacion_nombre;
    END IF;

    IF EXISTS (SELECT 1 FROM information_schema.STATISTICS
               WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tbl_ubicaciones'
                 AND INDEX_NAME = 'uq_ubicacion_codigo') THEN
        ALTER TABLE tbl_ubicaciones
            DROP INDEX uq_ubicacion_codigo,
            DROP INDEX uq_ubicacion_padre_nombre,
            DROP INDEX idx_ubicacion_padre,
            DROP INDEX idx_ubicacion_tipo,
            DROP INDEX idx_ubicacion_estado;
    END IF;

    IF EXISTS (SELECT 1 FROM information_schema.COLUMNS
               WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tbl_ubicaciones'
                 AND COLUMN_NAME = 'vCodigoUbicacion') THEN
        ALTER TABLE tbl_ubicaciones
            DROP COLUMN iClavePadre,
            DROP COLUMN vCodigoUbicacion,
            DROP COLUMN eTipoUbicacion,
            DROP COLUMN idUbicacionPadre,
            DROP COLUMN vDescripcionPosicion,
            DROP COLUMN vRutaFoto,
            DROP COLUMN dtFechaBaja,
            DROP COLUMN dtFechaRegistro,
            DROP COLUMN dtFechaActualizacion;
    END IF;

    IF NOT EXISTS (SELECT 1 FROM information_schema.STATISTICS
                   WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tbl_ubicaciones'
                     AND INDEX_NAME = 'vNombreUbicacion') THEN
        ALTER TABLE tbl_ubicaciones ADD UNIQUE KEY vNombreUbicacion (vNombreUbicacion);
    END IF;

    /* Clave foránea original de unidades (ON DELETE SET NULL). */
    IF EXISTS (SELECT 1 FROM information_schema.REFERENTIAL_CONSTRAINTS
               WHERE CONSTRAINT_SCHEMA = DATABASE()
                 AND CONSTRAINT_NAME = 'fk_unidad_ubicacion'
                 AND DELETE_RULE <> 'SET NULL') THEN
        ALTER TABLE tbl_unidades_inventario DROP FOREIGN KEY fk_unidad_ubicacion;
        ALTER TABLE tbl_unidades_inventario
            ADD CONSTRAINT fk_unidad_ubicacion FOREIGN KEY (idUbicacion)
                REFERENCES tbl_ubicaciones (idUbicacion)
                ON DELETE SET NULL ON UPDATE CASCADE;
    END IF;

    /* Índice original de responsables. */
    IF NOT EXISTS (SELECT 1 FROM information_schema.STATISTICS
                   WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tbl_responsables'
                     AND INDEX_NAME = 'idx_responsable_persona') THEN
        ALTER TABLE tbl_responsables ADD KEY idx_responsable_persona (idPersona);
    END IF;

    IF EXISTS (SELECT 1 FROM information_schema.STATISTICS
               WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tbl_responsables'
                 AND INDEX_NAME = 'uq_responsable_persona') THEN
        ALTER TABLE tbl_responsables DROP INDEX uq_responsable_persona;
    END IF;
END $$

DELIMITER ;

CALL lc_reversion_v110();
DROP PROCEDURE IF EXISTS lc_reversion_v110;

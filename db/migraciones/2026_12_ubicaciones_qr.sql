-- =====================================================================
-- LabControl v1.1.0 — Migración: ubicaciones jerárquicas, historial de
-- movimientos y códigos QR.
--
-- * Conserva todos los registros existentes.
-- * Se puede ejecutar más de una vez: cada paso comprueba si ya fue aplicado.
-- * Requiere MySQL 8.0.16 o superior (CHECK, columnas generadas).
--
-- Ejecución recomendada (consola):
--   mysql -u root -p db_laboratorio < db/migraciones/2026_12_ubicaciones_qr.sql
-- En phpMyAdmin: pestaña "Importar" con la base db_laboratorio seleccionada.
--
-- ANTES de ejecutarla: respalda la base de datos (ver docs/INSTALACION.md).
-- =====================================================================

SET NAMES utf8mb4;

DELIMITER $$

DROP PROCEDURE IF EXISTS lc_migracion_v110 $$
CREATE PROCEDURE lc_migracion_v110()
BEGIN
    /* -------------------------------------------------------------
       0. Comprobaciones previas de compatibilidad con los datos
       ------------------------------------------------------------- */
    IF EXISTS (
        SELECT idPersona
        FROM tbl_responsables
        WHERE idPersona IS NOT NULL
        GROUP BY idPersona
        HAVING COUNT(*) > 1
    ) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Migración detenida: una persona está asociada a varios responsables. Corrígelo antes de continuar.';
    END IF;

    IF EXISTS (
        SELECT 1
        FROM tbl_unidades_inventario unidad
        LEFT JOIN tbl_ubicaciones ubicacion ON ubicacion.idUbicacion = unidad.idUbicacion
        WHERE unidad.idUbicacion IS NOT NULL
          AND ubicacion.idUbicacion IS NULL
    ) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Migración detenida: existen unidades con ubicaciones inexistentes.';
    END IF;

    /* -------------------------------------------------------------
       1. Usuarios del sistema (la usa el inicio de sesión; faltaba en
          el volcado). Relación 1:1 opcional con tbl_responsables.
       ------------------------------------------------------------- */
    CREATE TABLE IF NOT EXISTS tbl_usuarios (
        idUsuario       INT UNSIGNED NOT NULL AUTO_INCREMENT,
        idResponsable   INT UNSIGNED NULL DEFAULT NULL,
        vUsuario        VARCHAR(60)  COLLATE utf8mb4_unicode_ci NOT NULL,
        vNombreCompleto VARCHAR(150) COLLATE utf8mb4_unicode_ci NOT NULL,
        vPasswordHash   VARCHAR(255) COLLATE utf8mb4_unicode_ci NOT NULL,
        eRol            ENUM('ADMINISTRADOR') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'ADMINISTRADOR',
        bActivo         TINYINT(1)   NOT NULL DEFAULT 1,
        dtUltimoAcceso  DATETIME     NULL DEFAULT NULL,
        dtFechaRegistro DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (idUsuario),
        UNIQUE KEY uq_usuario_nombre (vUsuario),
        UNIQUE KEY uq_usuario_responsable (idResponsable),
        CONSTRAINT fk_usuario_responsable FOREIGN KEY (idResponsable)
            REFERENCES tbl_responsables (idResponsable)
            ON DELETE SET NULL ON UPDATE CASCADE,
        CONSTRAINT chk_usuario_activo CHECK (bActivo IN (0, 1))
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

    /* -------------------------------------------------------------
       2. Ampliación de tbl_ubicaciones
       ------------------------------------------------------------- */
    IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS
                   WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tbl_ubicaciones'
                     AND COLUMN_NAME = 'vCodigoUbicacion') THEN
        ALTER TABLE tbl_ubicaciones
            ADD COLUMN vCodigoUbicacion CHAR(10) COLLATE utf8mb4_unicode_ci NULL AFTER idUbicacion;
    END IF;

    IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS
                   WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tbl_ubicaciones'
                     AND COLUMN_NAME = 'eTipoUbicacion') THEN
        ALTER TABLE tbl_ubicaciones
            ADD COLUMN eTipoUbicacion ENUM('LABORATORIO','AULA','ALMACEN','GAVETA','CAJA')
                COLLATE utf8mb4_unicode_ci NULL AFTER vNombreUbicacion;
    END IF;

    IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS
                   WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tbl_ubicaciones'
                     AND COLUMN_NAME = 'idUbicacionPadre') THEN
        ALTER TABLE tbl_ubicaciones
            ADD COLUMN idUbicacionPadre INT UNSIGNED NULL DEFAULT NULL AFTER eTipoUbicacion,
            ADD COLUMN iClavePadre INT UNSIGNED
                GENERATED ALWAYS AS (IFNULL(idUbicacionPadre, 0)) STORED AFTER idUbicacionPadre,
            ADD COLUMN vDescripcionPosicion VARCHAR(255) COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL AFTER iClavePadre,
            ADD COLUMN vRutaFoto VARCHAR(255) COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL AFTER vDescripcionPosicion,
            ADD COLUMN dtFechaBaja DATETIME NULL DEFAULT NULL AFTER bActivo,
            ADD COLUMN dtFechaRegistro DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP AFTER dtFechaBaja,
            ADD COLUMN dtFechaActualizacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
                ON UPDATE CURRENT_TIMESTAMP AFTER dtFechaRegistro;
    END IF;

    /* Código permanente para las ubicaciones existentes (orden de registro). */
    UPDATE tbl_ubicaciones
    SET vCodigoUbicacion = CONCAT('UBI-', LPAD(idUbicacion, 6, '0'))
    WHERE vCodigoUbicacion IS NULL;

    /* Clasificación de las ubicaciones existentes. Todas eran espacios
       principales; las que no se reconocen quedan como LABORATORIO y el
       script de validación las lista para revisarlas. */
    UPDATE tbl_ubicaciones
    SET eTipoUbicacion = CASE
        WHEN vNombreUbicacion LIKE 'Aula%'     THEN 'AULA'
        WHEN vNombreUbicacion LIKE 'Almac%'    THEN 'ALMACEN'
        ELSE 'LABORATORIO'
    END
    WHERE eTipoUbicacion IS NULL;

    ALTER TABLE tbl_ubicaciones
        MODIFY vCodigoUbicacion CHAR(10) COLLATE utf8mb4_unicode_ci NOT NULL,
        MODIFY eTipoUbicacion ENUM('LABORATORIO','AULA','ALMACEN','GAVETA','CAJA')
            COLLATE utf8mb4_unicode_ci NOT NULL;

    /* El nombre deja de ser único global: ahora es único dentro de la
       misma ubicación superior (permite "Gaveta 01" en L1 y en L2). */
    IF EXISTS (SELECT 1 FROM information_schema.STATISTICS
               WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tbl_ubicaciones'
                 AND INDEX_NAME = 'vNombreUbicacion') THEN
        ALTER TABLE tbl_ubicaciones DROP INDEX vNombreUbicacion;
    END IF;

    IF NOT EXISTS (SELECT 1 FROM information_schema.STATISTICS
                   WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tbl_ubicaciones'
                     AND INDEX_NAME = 'uq_ubicacion_codigo') THEN
        ALTER TABLE tbl_ubicaciones
            ADD UNIQUE KEY uq_ubicacion_codigo (vCodigoUbicacion),
            ADD UNIQUE KEY uq_ubicacion_padre_nombre (iClavePadre, vNombreUbicacion),
            ADD KEY idx_ubicacion_padre (idUbicacionPadre),
            ADD KEY idx_ubicacion_tipo (eTipoUbicacion),
            ADD KEY idx_ubicacion_estado (bActivo, dtFechaBaja);
    END IF;

    IF NOT EXISTS (SELECT 1 FROM information_schema.TABLE_CONSTRAINTS
                   WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'tbl_ubicaciones'
                     AND CONSTRAINT_NAME = 'fk_ubicacion_padre') THEN
        /* RESTRICT: una ubicación con dependientes no puede eliminarse.
           Los identificadores nunca cambian, por eso ON UPDATE RESTRICT
           (además MySQL no permite CHECK sobre columnas con CASCADE). */
        ALTER TABLE tbl_ubicaciones
            ADD CONSTRAINT fk_ubicacion_padre FOREIGN KEY (idUbicacionPadre)
                REFERENCES tbl_ubicaciones (idUbicacion)
                ON DELETE RESTRICT ON UPDATE RESTRICT;
    END IF;

    IF NOT EXISTS (SELECT 1 FROM information_schema.TABLE_CONSTRAINTS
                   WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'tbl_ubicaciones'
                     AND CONSTRAINT_NAME = 'chk_ubicacion_jerarquia') THEN
        ALTER TABLE tbl_ubicaciones
            ADD CONSTRAINT chk_ubicacion_jerarquia CHECK (
                (eTipoUbicacion IN ('LABORATORIO','AULA','ALMACEN') AND idUbicacionPadre IS NULL)
                OR (eTipoUbicacion IN ('GAVETA','CAJA') AND idUbicacionPadre IS NOT NULL)
            ),
            ADD CONSTRAINT chk_ubicacion_codigo CHECK (vCodigoUbicacion REGEXP '^UBI-[0-9]{6}$'),
            ADD CONSTRAINT chk_ubicacion_activo CHECK (bActivo IN (0, 1)),
            ADD CONSTRAINT chk_ubicacion_nombre CHECK (CHAR_LENGTH(TRIM(vNombreUbicacion)) >= 2);
    END IF;

    /* -------------------------------------------------------------
       3. Unidades: ya no se permite borrar una ubicación con unidades
          (antes: ON DELETE SET NULL).
       ------------------------------------------------------------- */
    IF EXISTS (SELECT 1 FROM information_schema.REFERENTIAL_CONSTRAINTS
               WHERE CONSTRAINT_SCHEMA = DATABASE()
                 AND CONSTRAINT_NAME = 'fk_unidad_ubicacion'
                 AND DELETE_RULE <> 'RESTRICT') THEN
        ALTER TABLE tbl_unidades_inventario DROP FOREIGN KEY fk_unidad_ubicacion;
        ALTER TABLE tbl_unidades_inventario
            ADD CONSTRAINT fk_unidad_ubicacion FOREIGN KEY (idUbicacion)
                REFERENCES tbl_ubicaciones (idUbicacion)
                ON DELETE RESTRICT ON UPDATE CASCADE;
    END IF;

    /* -------------------------------------------------------------
       4. Responsables: una persona corresponde a un solo responsable
          (el código ya lo asumía). Formaliza la relación 1:1.
       ------------------------------------------------------------- */
    IF NOT EXISTS (SELECT 1 FROM information_schema.STATISTICS
                   WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tbl_responsables'
                     AND INDEX_NAME = 'uq_responsable_persona') THEN
        ALTER TABLE tbl_responsables ADD UNIQUE KEY uq_responsable_persona (idPersona);
    END IF;

    IF EXISTS (SELECT 1 FROM information_schema.STATISTICS
               WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tbl_responsables'
                 AND INDEX_NAME = 'idx_responsable_persona') THEN
        /* Índice redundante: el UNIQUE anterior cubre la clave foránea. */
        ALTER TABLE tbl_responsables DROP INDEX idx_responsable_persona;
    END IF;

    /* -------------------------------------------------------------
       5. Historial de movimientos (cabecera + unidades movidas)
       ------------------------------------------------------------- */
    CREATE TABLE IF NOT EXISTS tbl_movimientos_ubicacion (
        idMovimiento          INT UNSIGNED NOT NULL AUTO_INCREMENT,
        vFolioMovimiento      VARCHAR(30)  COLLATE utf8mb4_unicode_ci NOT NULL,
        eTipoMovimiento       ENUM('ASIGNACION','TRASLADO','RETIRO','CORRECCION')
                              COLLATE utf8mb4_unicode_ci NOT NULL,
        idUbicacionOrigen     INT UNSIGNED NULL DEFAULT NULL,
        idUbicacionDestino    INT UNSIGNED NULL DEFAULT NULL,
        idUsuario             INT UNSIGNED NOT NULL,
        vMotivo               VARCHAR(255) COLLATE utf8mb4_unicode_ci NOT NULL,
        idMovimientoCorregido INT UNSIGNED NULL DEFAULT NULL,
        dtFechaMovimiento     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (idMovimiento),
        UNIQUE KEY uq_movimiento_folio (vFolioMovimiento),
        KEY idx_movimiento_fecha (dtFechaMovimiento),
        KEY idx_movimiento_origen (idUbicacionOrigen),
        KEY idx_movimiento_destino (idUbicacionDestino),
        KEY idx_movimiento_usuario (idUsuario),
        KEY idx_movimiento_corregido (idMovimientoCorregido),
        CONSTRAINT fk_movimiento_origen FOREIGN KEY (idUbicacionOrigen)
            REFERENCES tbl_ubicaciones (idUbicacion) ON DELETE RESTRICT ON UPDATE RESTRICT,
        CONSTRAINT fk_movimiento_destino FOREIGN KEY (idUbicacionDestino)
            REFERENCES tbl_ubicaciones (idUbicacion) ON DELETE RESTRICT ON UPDATE RESTRICT,
        CONSTRAINT fk_movimiento_usuario FOREIGN KEY (idUsuario)
            REFERENCES tbl_usuarios (idUsuario) ON DELETE RESTRICT ON UPDATE RESTRICT,
        CONSTRAINT fk_movimiento_corregido FOREIGN KEY (idMovimientoCorregido)
            REFERENCES tbl_movimientos_ubicacion (idMovimiento) ON DELETE RESTRICT ON UPDATE RESTRICT,
        CONSTRAINT chk_movimiento_ubicaciones CHECK (
            (eTipoMovimiento = 'ASIGNACION' AND idUbicacionOrigen IS NULL AND idUbicacionDestino IS NOT NULL)
            OR (eTipoMovimiento = 'TRASLADO' AND idUbicacionOrigen IS NOT NULL AND idUbicacionDestino IS NOT NULL
                AND idUbicacionOrigen <> idUbicacionDestino)
            OR (eTipoMovimiento = 'RETIRO' AND idUbicacionOrigen IS NOT NULL AND idUbicacionDestino IS NULL)
            OR (eTipoMovimiento = 'CORRECCION'
                AND (idUbicacionOrigen IS NOT NULL OR idUbicacionDestino IS NOT NULL)
                AND (idUbicacionOrigen IS NULL OR idUbicacionDestino IS NULL
                     OR idUbicacionOrigen <> idUbicacionDestino))
        ),
        CONSTRAINT chk_movimiento_correccion CHECK (
            (eTipoMovimiento = 'CORRECCION') = (idMovimientoCorregido IS NOT NULL)
        ),
        CONSTRAINT chk_movimiento_motivo CHECK (CHAR_LENGTH(TRIM(vMotivo)) >= 3)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

    /* Tabla asociativa N:N movimiento–unidad. La PK compuesta impide
       registrar dos veces la misma unidad en un movimiento. */
    CREATE TABLE IF NOT EXISTS tbl_movimientos_ubicacion_detalle (
        idMovimiento       INT UNSIGNED NOT NULL,
        idUnidadInventario INT UNSIGNED NOT NULL,
        PRIMARY KEY (idMovimiento, idUnidadInventario),
        KEY idx_movimiento_detalle_unidad (idUnidadInventario),
        CONSTRAINT fk_movimiento_detalle_movimiento FOREIGN KEY (idMovimiento)
            REFERENCES tbl_movimientos_ubicacion (idMovimiento) ON DELETE RESTRICT ON UPDATE RESTRICT,
        CONSTRAINT fk_movimiento_detalle_unidad FOREIGN KEY (idUnidadInventario)
            REFERENCES tbl_unidades_inventario (idUnidadInventario) ON DELETE RESTRICT ON UPDATE RESTRICT
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
END $$

DELIMITER ;

CALL lc_migracion_v110();
DROP PROCEDURE IF EXISTS lc_migracion_v110;

-- =====================================================================
-- 6. Triggers de integridad (reglas que un CHECK no puede expresar
--    porque dependen de otras filas)
-- =====================================================================
DELIMITER $$

/* Reglas comunes de la ubicación superior. */
DROP PROCEDURE IF EXISTS lc_validar_ubicacion_superior $$
CREATE PROCEDURE lc_validar_ubicacion_superior(
    IN pIdUbicacion INT UNSIGNED,
    IN pTipo VARCHAR(20),
    IN pIdPadre INT UNSIGNED,
    IN pActiva TINYINT
)
BEGIN
    DECLARE vTipoPadre VARCHAR(20) DEFAULT NULL;
    DECLARE vPadreActivo TINYINT DEFAULT NULL;
    DECLARE vPadreBaja DATETIME DEFAULT NULL;

    IF pIdPadre IS NOT NULL THEN
        IF pIdUbicacion IS NOT NULL AND pIdPadre = pIdUbicacion THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Una ubicación no puede ser su propia ubicación superior.';
        END IF;

        SELECT eTipoUbicacion, bActivo, dtFechaBaja
        INTO vTipoPadre, vPadreActivo, vPadreBaja
        FROM tbl_ubicaciones
        WHERE idUbicacion = pIdPadre;

        IF vTipoPadre IS NULL OR vPadreBaja IS NOT NULL THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'La ubicación superior no existe o fue dada de baja.';
        END IF;

        IF pTipo = 'GAVETA' AND vTipoPadre <> 'LABORATORIO' THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Una gaveta solo puede pertenecer a un laboratorio.';
        END IF;

        IF pTipo = 'CAJA' AND vTipoPadre NOT IN ('LABORATORIO','ALMACEN') THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Una caja solo puede pertenecer a un laboratorio o a un almacén.';
        END IF;

        IF pActiva = 1 AND vPadreActivo = 0 THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'No se puede activar una ubicación cuya ubicación superior está inactiva.';
        END IF;
    END IF;
END $$

DROP TRIGGER IF EXISTS trg_ubicaciones_antes_insertar $$
CREATE TRIGGER trg_ubicaciones_antes_insertar
BEFORE INSERT ON tbl_ubicaciones
FOR EACH ROW
BEGIN
    /* El código permanente lo asigna la base de datos si no se envía. */
    IF NEW.vCodigoUbicacion IS NULL OR NEW.vCodigoUbicacion = '' THEN
        SET NEW.vCodigoUbicacion = CONCAT('UBI-', LPAD(
            (SELECT COALESCE(MAX(CAST(SUBSTRING(vCodigoUbicacion, 5) AS UNSIGNED)), 0) + 1
             FROM tbl_ubicaciones), 6, '0'));
    END IF;

    CALL lc_validar_ubicacion_superior(NEW.idUbicacion, NEW.eTipoUbicacion, NEW.idUbicacionPadre, NEW.bActivo);
END $$

DROP TRIGGER IF EXISTS trg_ubicaciones_antes_actualizar $$
CREATE TRIGGER trg_ubicaciones_antes_actualizar
BEFORE UPDATE ON tbl_ubicaciones
FOR EACH ROW
BEGIN
    IF NEW.vCodigoUbicacion <> OLD.vCodigoUbicacion THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'El código de una ubicación es permanente y no puede modificarse.';
    END IF;

    IF NOT (NEW.idUbicacionPadre <=> OLD.idUbicacionPadre)
       OR NEW.eTipoUbicacion <> OLD.eTipoUbicacion
       OR (NEW.bActivo = 1 AND OLD.bActivo = 0) THEN
        CALL lc_validar_ubicacion_superior(NEW.idUbicacion, NEW.eTipoUbicacion, NEW.idUbicacionPadre, NEW.bActivo);
    END IF;

    /* Un espacio principal con dependientes no puede cambiar a un tipo
       incompatible con ellos. */
    IF NEW.eTipoUbicacion <> OLD.eTipoUbicacion AND EXISTS (
        SELECT 1 FROM tbl_ubicaciones hija
        WHERE hija.idUbicacionPadre = OLD.idUbicacion
          AND hija.dtFechaBaja IS NULL
          AND NOT (
              (hija.eTipoUbicacion = 'GAVETA' AND NEW.eTipoUbicacion = 'LABORATORIO')
              OR (hija.eTipoUbicacion = 'CAJA' AND NEW.eTipoUbicacion IN ('LABORATORIO','ALMACEN'))
          )
    ) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'El nuevo tipo no es compatible con las ubicaciones que dependen de esta.';
    END IF;

    /* Desactivar o dar de baja exige que no haya dependientes activos. */
    IF ((NEW.bActivo = 0 AND OLD.bActivo = 1)
        OR (NEW.dtFechaBaja IS NOT NULL AND OLD.dtFechaBaja IS NULL))
       AND EXISTS (
        SELECT 1 FROM tbl_ubicaciones hija
        WHERE hija.idUbicacionPadre = OLD.idUbicacion
          AND hija.bActivo = 1
          AND hija.dtFechaBaja IS NULL
    ) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Primero desactiva o traslada las ubicaciones que dependen de esta.';
    END IF;

    /* La baja lógica exige que no tenga unidades asignadas. */
    IF NEW.dtFechaBaja IS NOT NULL AND OLD.dtFechaBaja IS NULL AND EXISTS (
        SELECT 1 FROM tbl_unidades_inventario unidad
        WHERE unidad.idUbicacion = OLD.idUbicacion
          AND unidad.bActivo = 1
    ) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'La ubicación tiene artículos asignados. Trasládalos antes de eliminarla.';
    END IF;
END $$

/* Una unidad solo puede asignarse a una ubicación activa. */
DROP TRIGGER IF EXISTS trg_unidades_antes_insertar_ubicacion $$
CREATE TRIGGER trg_unidades_antes_insertar_ubicacion
BEFORE INSERT ON tbl_unidades_inventario
FOR EACH ROW
BEGIN
    IF NEW.idUbicacion IS NOT NULL AND NOT EXISTS (
        SELECT 1 FROM tbl_ubicaciones
        WHERE idUbicacion = NEW.idUbicacion AND bActivo = 1 AND dtFechaBaja IS NULL
    ) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'La ubicación seleccionada no existe o está inactiva.';
    END IF;
END $$

DROP TRIGGER IF EXISTS trg_unidades_antes_actualizar_ubicacion $$
CREATE TRIGGER trg_unidades_antes_actualizar_ubicacion
BEFORE UPDATE ON tbl_unidades_inventario
FOR EACH ROW
BEGIN
    IF NEW.idUbicacion IS NOT NULL
       AND NOT (NEW.idUbicacion <=> OLD.idUbicacion)
       AND NOT EXISTS (
        SELECT 1 FROM tbl_ubicaciones
        WHERE idUbicacion = NEW.idUbicacion AND bActivo = 1 AND dtFechaBaja IS NULL
    ) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'La ubicación seleccionada no existe o está inactiva.';
    END IF;
END $$

/* El historial no se modifica ni se elimina: las correcciones se
   registran como movimientos nuevos de tipo CORRECCION. */
DROP TRIGGER IF EXISTS trg_movimientos_no_actualizar $$
CREATE TRIGGER trg_movimientos_no_actualizar
BEFORE UPDATE ON tbl_movimientos_ubicacion
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'El historial de movimientos no puede modificarse. Registra una corrección.';
END $$

DROP TRIGGER IF EXISTS trg_movimientos_no_eliminar $$
CREATE TRIGGER trg_movimientos_no_eliminar
BEFORE DELETE ON tbl_movimientos_ubicacion
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'El historial de movimientos no puede eliminarse.';
END $$

DROP TRIGGER IF EXISTS trg_movimientos_detalle_no_actualizar $$
CREATE TRIGGER trg_movimientos_detalle_no_actualizar
BEFORE UPDATE ON tbl_movimientos_ubicacion_detalle
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'El historial de movimientos no puede modificarse.';
END $$

DROP TRIGGER IF EXISTS trg_movimientos_detalle_no_eliminar $$
CREATE TRIGGER trg_movimientos_detalle_no_eliminar
BEFORE DELETE ON tbl_movimientos_ubicacion_detalle
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'El historial de movimientos no puede eliminarse.';
END $$

DELIMITER ;

-- Fin de la migración. Ejecuta después:
--   db/migraciones/2026_12_ubicaciones_qr_validacion.sql

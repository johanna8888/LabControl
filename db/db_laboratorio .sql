-- =========================================================================
-- LabControl v1.1.0 — Base de datos completa (estructura + datos base)
-- Generado el 13-12-2026 a partir de la base local ya migrada.
--
-- Incluye: tablas, llaves, CHECK, índices, triggers y procedimientos de la
-- versión 1.1.0 (ubicaciones jerárquicas, historial de movimientos y QR).
-- No incluye cuentas de usuario (crea la primera con
--   php db/crear_administrador.php) ni movimientos de prueba.
--
-- Para ACTUALIZAR una base existente sin perder datos usa en su lugar:
--   db/migraciones/2026_12_ubicaciones_qr.sql (ver docs/INSTALACION.md).
-- =========================================================================

CREATE DATABASE IF NOT EXISTS `db_laboratorio` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `db_laboratorio`;


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `tbl_articulos` (
  `idArticulo` int unsigned NOT NULL AUTO_INCREMENT,
  `vNombre` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `vMarcaModelo` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `eTipoInventario` enum('CONTABLE','NO_CONTABLE') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'CONTABLE',
  `bActivo` tinyint(1) NOT NULL DEFAULT '1',
  `dtFechaRegistro` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`idArticulo`),
  KEY `idx_articulo_nombre` (`vNombre`),
  KEY `idx_articulo_tipo` (`eTipoInventario`)
) ENGINE=InnoDB AUTO_INCREMENT=20 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `tbl_estados_fisicos` (
  `idEstadoFisico` tinyint unsigned NOT NULL AUTO_INCREMENT,
  `vNombreEstado` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `bPermitePrestamo` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`idEstadoFisico`),
  UNIQUE KEY `vNombreEstado` (`vNombreEstado`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `tbl_imagenes_inventario` (
  `idImagenInventario` int unsigned NOT NULL AUTO_INCREMENT,
  `idUnidadInventario` int unsigned NOT NULL,
  `vRutaImagen` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `iOrden` tinyint unsigned NOT NULL DEFAULT '1',
  `dtFechaRegistro` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`idImagenInventario`),
  KEY `idx_imagen_unidad` (`idUnidadInventario`),
  CONSTRAINT `fk_imagen_unidad` FOREIGN KEY (`idUnidadInventario`) REFERENCES `tbl_unidades_inventario` (`idUnidadInventario`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `tbl_movimientos_ubicacion` (
  `idMovimiento` int unsigned NOT NULL AUTO_INCREMENT,
  `vFolioMovimiento` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `eTipoMovimiento` enum('ASIGNACION','TRASLADO','RETIRO','CORRECCION') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `idUbicacionOrigen` int unsigned DEFAULT NULL,
  `idUbicacionDestino` int unsigned DEFAULT NULL,
  `idUsuario` int unsigned NOT NULL,
  `vMotivo` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `idMovimientoCorregido` int unsigned DEFAULT NULL,
  `dtFechaMovimiento` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`idMovimiento`),
  UNIQUE KEY `uq_movimiento_folio` (`vFolioMovimiento`),
  KEY `idx_movimiento_fecha` (`dtFechaMovimiento`),
  KEY `idx_movimiento_origen` (`idUbicacionOrigen`),
  KEY `idx_movimiento_destino` (`idUbicacionDestino`),
  KEY `idx_movimiento_usuario` (`idUsuario`),
  KEY `idx_movimiento_corregido` (`idMovimientoCorregido`),
  CONSTRAINT `fk_movimiento_corregido` FOREIGN KEY (`idMovimientoCorregido`) REFERENCES `tbl_movimientos_ubicacion` (`idMovimiento`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_movimiento_destino` FOREIGN KEY (`idUbicacionDestino`) REFERENCES `tbl_ubicaciones` (`idUbicacion`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_movimiento_origen` FOREIGN KEY (`idUbicacionOrigen`) REFERENCES `tbl_ubicaciones` (`idUbicacion`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_movimiento_usuario` FOREIGN KEY (`idUsuario`) REFERENCES `tbl_usuarios` (`idUsuario`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `chk_movimiento_correccion` CHECK (((`eTipoMovimiento` = _utf8mb4'CORRECCION') = (`idMovimientoCorregido` is not null))),
  CONSTRAINT `chk_movimiento_motivo` CHECK ((char_length(trim(`vMotivo`)) >= 3)),
  CONSTRAINT `chk_movimiento_ubicaciones` CHECK ((((`eTipoMovimiento` = _utf8mb4'ASIGNACION') and (`idUbicacionOrigen` is null) and (`idUbicacionDestino` is not null)) or ((`eTipoMovimiento` = _utf8mb4'TRASLADO') and (`idUbicacionOrigen` is not null) and (`idUbicacionDestino` is not null) and (`idUbicacionOrigen` <> `idUbicacionDestino`)) or ((`eTipoMovimiento` = _utf8mb4'RETIRO') and (`idUbicacionOrigen` is not null) and (`idUbicacionDestino` is null)) or ((`eTipoMovimiento` = _utf8mb4'CORRECCION') and ((`idUbicacionOrigen` is not null) or (`idUbicacionDestino` is not null)) and ((`idUbicacionOrigen` is null) or (`idUbicacionDestino` is null) or (`idUbicacionOrigen` <> `idUbicacionDestino`)))))
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = '' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 */ /*!50003 TRIGGER `trg_movimientos_no_actualizar` BEFORE UPDATE ON `tbl_movimientos_ubicacion` FOR EACH ROW BEGIN
    SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'El historial de movimientos no puede modificarse. Registra una corrección.';
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = '' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 */ /*!50003 TRIGGER `trg_movimientos_no_eliminar` BEFORE DELETE ON `tbl_movimientos_ubicacion` FOR EACH ROW BEGIN
    SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'El historial de movimientos no puede eliminarse.';
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `tbl_movimientos_ubicacion_detalle` (
  `idMovimiento` int unsigned NOT NULL,
  `idUnidadInventario` int unsigned NOT NULL,
  PRIMARY KEY (`idMovimiento`,`idUnidadInventario`),
  KEY `idx_movimiento_detalle_unidad` (`idUnidadInventario`),
  CONSTRAINT `fk_movimiento_detalle_movimiento` FOREIGN KEY (`idMovimiento`) REFERENCES `tbl_movimientos_ubicacion` (`idMovimiento`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_movimiento_detalle_unidad` FOREIGN KEY (`idUnidadInventario`) REFERENCES `tbl_unidades_inventario` (`idUnidadInventario`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = '' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 */ /*!50003 TRIGGER `trg_movimientos_detalle_no_actualizar` BEFORE UPDATE ON `tbl_movimientos_ubicacion_detalle` FOR EACH ROW BEGIN
    SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'El historial de movimientos no puede modificarse.';
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = '' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 */ /*!50003 TRIGGER `trg_movimientos_detalle_no_eliminar` BEFORE DELETE ON `tbl_movimientos_ubicacion_detalle` FOR EACH ROW BEGIN
    SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'El historial de movimientos no puede eliminarse.';
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `tbl_personas` (
  `idPersona` int unsigned NOT NULL AUTO_INCREMENT,
  `vNombrePersona` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `eTipoPersona` enum('ESTUDIANTE','DOCENTE') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `vIdentificador` varchar(8) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `bActivo` tinyint(1) NOT NULL DEFAULT '1',
  `dtFechaRegistro` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`idPersona`),
  UNIQUE KEY `uq_persona_tipo_identificador` (`eTipoPersona`,`vIdentificador`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `tbl_prestamos` (
  `idPrestamo` int unsigned NOT NULL AUTO_INCREMENT,
  `vFolioPrestamo` varchar(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `idUnidadInventario` int unsigned NOT NULL,
  `vNombrePersona` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `eTipoPersona` enum('ESTUDIANTE','DOCENTE') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `vIdentificador` varchar(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `dtFechaPrestamo` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `dtFechaEsperadaDevolucion` datetime DEFAULT NULL,
  `dtFechaDevolucionReal` datetime DEFAULT NULL,
  `eEstadoPrestamo` enum('ACTIVO','DEVUELTO','ATRASADO','CANCELADO') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'ACTIVO',
  `vObservacionesPrestamo` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `vObservacionesDevolucion` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `vRutaEvidenciaDevolucion` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`idPrestamo`),
  KEY `fk_prestamo_unidad` (`idUnidadInventario`),
  KEY `idx_prestamo_persona` (`vNombrePersona`),
  KEY `idx_prestamo_tipo` (`eTipoPersona`),
  KEY `idx_prestamo_estado` (`eEstadoPrestamo`),
  KEY `idx_prestamo_fecha` (`dtFechaPrestamo`),
  KEY `idx_prestamo_folio` (`vFolioPrestamo`),
  CONSTRAINT `fk_prestamo_unidad` FOREIGN KEY (`idUnidadInventario`) REFERENCES `tbl_unidades_inventario` (`idUnidadInventario`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `tbl_reportes_dano` (
  `idReporteDano` int unsigned NOT NULL AUTO_INCREMENT,
  `idUnidadInventario` int unsigned NOT NULL,
  `eOrigenReporte` enum('PERSONA','OTRA_CAUSA') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'PERSONA',
  `vNombrePersona` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `eTipoPersona` enum('ESTUDIANTE','DOCENTE','OTRO') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `vIdentificador` varchar(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `vMotivo` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `vDetalle` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `vRutaEvidencia` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `eEstadoReporte` enum('ABIERTO','CERRADO') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'ABIERTO',
  `dtFechaReporte` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `dtFechaCierre` datetime DEFAULT NULL,
  `vObservacionCierre` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  PRIMARY KEY (`idReporteDano`),
  KEY `fk_reporte_unidad` (`idUnidadInventario`),
  KEY `idx_reporte_fecha` (`dtFechaReporte`),
  KEY `idx_reporte_persona` (`vNombrePersona`),
  KEY `idx_reporte_tipo` (`eTipoPersona`),
  KEY `idx_reporte_estado` (`eEstadoReporte`),
  CONSTRAINT `fk_reporte_unidad` FOREIGN KEY (`idUnidadInventario`) REFERENCES `tbl_unidades_inventario` (`idUnidadInventario`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `tbl_responsables` (
  `idResponsable` int unsigned NOT NULL AUTO_INCREMENT,
  `idPersona` int unsigned DEFAULT NULL,
  `vNombreResponsable` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `vTipoResponsable` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'OTRO',
  `bActivo` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`idResponsable`),
  UNIQUE KEY `vNombreResponsable` (`vNombreResponsable`),
  UNIQUE KEY `uq_responsable_persona` (`idPersona`),
  CONSTRAINT `fk_responsable_persona` FOREIGN KEY (`idPersona`) REFERENCES `tbl_personas` (`idPersona`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `tbl_ubicaciones` (
  `idUbicacion` int unsigned NOT NULL AUTO_INCREMENT,
  `vCodigoUbicacion` char(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `vNombreUbicacion` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `eTipoUbicacion` enum('LABORATORIO','AULA','ALMACEN','GAVETA','CAJA') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `idUbicacionPadre` int unsigned DEFAULT NULL,
  `iClavePadre` int unsigned GENERATED ALWAYS AS (ifnull(`idUbicacionPadre`,0)) STORED,
  `vDescripcionPosicion` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `vRutaFoto` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `bActivo` tinyint(1) NOT NULL DEFAULT '1',
  `dtFechaBaja` datetime DEFAULT NULL,
  `dtFechaRegistro` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `dtFechaActualizacion` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`idUbicacion`),
  UNIQUE KEY `uq_ubicacion_codigo` (`vCodigoUbicacion`),
  UNIQUE KEY `uq_ubicacion_padre_nombre` (`iClavePadre`,`vNombreUbicacion`),
  KEY `idx_ubicacion_padre` (`idUbicacionPadre`),
  KEY `idx_ubicacion_tipo` (`eTipoUbicacion`),
  KEY `idx_ubicacion_estado` (`bActivo`,`dtFechaBaja`),
  CONSTRAINT `fk_ubicacion_padre` FOREIGN KEY (`idUbicacionPadre`) REFERENCES `tbl_ubicaciones` (`idUbicacion`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `chk_ubicacion_activo` CHECK ((`bActivo` in (0,1))),
  CONSTRAINT `chk_ubicacion_codigo` CHECK (regexp_like(`vCodigoUbicacion`,_utf8mb4'^UBI-[0-9]{6}$')),
  CONSTRAINT `chk_ubicacion_jerarquia` CHECK ((((`eTipoUbicacion` in (_utf8mb4'LABORATORIO',_utf8mb4'AULA',_utf8mb4'ALMACEN')) and (`idUbicacionPadre` is null)) or ((`eTipoUbicacion` in (_utf8mb4'GAVETA',_utf8mb4'CAJA')) and (`idUbicacionPadre` is not null)))),
  CONSTRAINT `chk_ubicacion_nombre` CHECK ((char_length(trim(`vNombreUbicacion`)) >= 2))
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = '' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 */ /*!50003 TRIGGER `trg_ubicaciones_antes_insertar` BEFORE INSERT ON `tbl_ubicaciones` FOR EACH ROW BEGIN
    /* El código permanente lo asigna la base de datos si no se envía. */
    IF NEW.vCodigoUbicacion IS NULL OR NEW.vCodigoUbicacion = '' THEN
        SET NEW.vCodigoUbicacion = CONCAT('UBI-', LPAD(
            (SELECT COALESCE(MAX(CAST(SUBSTRING(vCodigoUbicacion, 5) AS UNSIGNED)), 0) + 1
             FROM tbl_ubicaciones), 6, '0'));
    END IF;

    CALL lc_validar_ubicacion_superior(NEW.idUbicacion, NEW.eTipoUbicacion, NEW.idUbicacionPadre, NEW.bActivo);
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = '' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 */ /*!50003 TRIGGER `trg_ubicaciones_antes_actualizar` BEFORE UPDATE ON `tbl_ubicaciones` FOR EACH ROW BEGIN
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
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `tbl_unidades_inventario` (
  `idUnidadInventario` int unsigned NOT NULL AUTO_INCREMENT,
  `idArticulo` int unsigned NOT NULL,
  `idUbicacion` int unsigned DEFAULT NULL,
  `idResponsable` int unsigned DEFAULT NULL,
  `idEstadoFisico` tinyint unsigned NOT NULL DEFAULT '1',
  `vNumeroSerie` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `vNumeroInventario` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `vNumeroResguardo` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `vObservaciones` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `vRutaImagen` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `bPermitePrestamo` tinyint(1) NOT NULL DEFAULT '1',
  `eDisponibilidad` enum('DISPONIBLE','PRESTADO','NO_DISPONIBLE') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'DISPONIBLE',
  `bActivo` tinyint(1) NOT NULL DEFAULT '1',
  `dtFechaRegistro` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `dtFechaActualizacion` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`idUnidadInventario`),
  UNIQUE KEY `uq_numero_inventario` (`vNumeroInventario`),
  KEY `fk_unidad_articulo` (`idArticulo`),
  KEY `fk_unidad_ubicacion` (`idUbicacion`),
  KEY `fk_unidad_responsable` (`idResponsable`),
  KEY `fk_unidad_estado` (`idEstadoFisico`),
  KEY `idx_unidad_disponibilidad` (`eDisponibilidad`),
  CONSTRAINT `fk_unidad_articulo` FOREIGN KEY (`idArticulo`) REFERENCES `tbl_articulos` (`idArticulo`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_unidad_estado` FOREIGN KEY (`idEstadoFisico`) REFERENCES `tbl_estados_fisicos` (`idEstadoFisico`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_unidad_responsable` FOREIGN KEY (`idResponsable`) REFERENCES `tbl_responsables` (`idResponsable`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_unidad_ubicacion` FOREIGN KEY (`idUbicacion`) REFERENCES `tbl_ubicaciones` (`idUbicacion`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=60 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = '' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 */ /*!50003 TRIGGER `trg_unidades_antes_insertar_ubicacion` BEFORE INSERT ON `tbl_unidades_inventario` FOR EACH ROW BEGIN
    IF NEW.idUbicacion IS NOT NULL AND NOT EXISTS (
        SELECT 1 FROM tbl_ubicaciones
        WHERE idUbicacion = NEW.idUbicacion AND bActivo = 1 AND dtFechaBaja IS NULL
    ) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'La ubicación seleccionada no existe o está inactiva.';
    END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = '' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 */ /*!50003 TRIGGER `trg_unidades_antes_actualizar_ubicacion` BEFORE UPDATE ON `tbl_unidades_inventario` FOR EACH ROW BEGIN
    IF NEW.idUbicacion IS NOT NULL
       AND NOT (NEW.idUbicacion <=> OLD.idUbicacion)
       AND NOT EXISTS (
        SELECT 1 FROM tbl_ubicaciones
        WHERE idUbicacion = NEW.idUbicacion AND bActivo = 1 AND dtFechaBaja IS NULL
    ) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'La ubicación seleccionada no existe o está inactiva.';
    END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `tbl_usuarios` (
  `idUsuario` int unsigned NOT NULL AUTO_INCREMENT,
  `idResponsable` int unsigned DEFAULT NULL,
  `vUsuario` varchar(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `vNombreCompleto` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `vPasswordHash` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `eRol` enum('ADMINISTRADOR','USUARIO') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'USUARIO',
  `bActivo` tinyint(1) NOT NULL DEFAULT '1',
  `dtUltimoAcceso` datetime DEFAULT NULL,
  `dtCreacion` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `dtActualizacion` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`idUsuario`),
  UNIQUE KEY `uq_usuario` (`vUsuario`),
  UNIQUE KEY `uq_usuario_responsable` (`idResponsable`),
  CONSTRAINT `fk_usuario_responsable` FOREIGN KEY (`idResponsable`) REFERENCES `tbl_responsables` (`idResponsable`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = '' */ ;
DELIMITER ;;
CREATE  PROCEDURE `lc_validar_ubicacion_superior`(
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
END ;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;


-- ------------------------------------------------------------ Datos

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

LOCK TABLES `tbl_estados_fisicos` WRITE;
/*!40000 ALTER TABLE `tbl_estados_fisicos` DISABLE KEYS */;
INSERT INTO `tbl_estados_fisicos` (`idEstadoFisico`, `vNombreEstado`, `bPermitePrestamo`) VALUES (1,'BUENO',1),(2,'DAÑADO',0),(5,'FUERA DE SERVICIO',0);
/*!40000 ALTER TABLE `tbl_estados_fisicos` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `tbl_personas` WRITE;
/*!40000 ALTER TABLE `tbl_personas` DISABLE KEYS */;
INSERT INTO `tbl_personas` (`idPersona`, `vNombrePersona`, `eTipoPersona`, `vIdentificador`, `bActivo`, `dtFechaRegistro`) VALUES (1,'johanna','DOCENTE','00000000',1,'2026-10-19 14:37:19');
/*!40000 ALTER TABLE `tbl_personas` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `tbl_responsables` WRITE;
/*!40000 ALTER TABLE `tbl_responsables` DISABLE KEYS */;
INSERT INTO `tbl_responsables` (`idResponsable`, `idPersona`, `vNombreResponsable`, `vTipoResponsable`, `bActivo`) VALUES (2,NULL,'HECTOR MANUEL ARREOLA MAGAÑA','OTRO',1),(3,NULL,'HUGO ALBERTO TORRES BÁEZ','OTRO',1),(4,NULL,'johannna','OTRO',1);
/*!40000 ALTER TABLE `tbl_responsables` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `tbl_articulos` WRITE;
/*!40000 ALTER TABLE `tbl_articulos` DISABLE KEYS */;
INSERT INTO `tbl_articulos` (`idArticulo`, `vNombre`, `vMarcaModelo`, `eTipoInventario`, `bActivo`, `dtFechaRegistro`) VALUES (1,'Proyector','Benq','NO_CONTABLE',1,'2026-10-19 15:24:46'),(2,'Proyector','Sony','NO_CONTABLE',1,'2026-10-19 15:24:46'),(3,'Proyector','Epson','NO_CONTABLE',1,'2026-10-19 15:24:46'),(4,'Rack organizador','Genérico','NO_CONTABLE',1,'2026-10-19 15:24:46'),(5,'Pantalla de proyección','Genérico','NO_CONTABLE',1,'2026-10-19 15:24:46'),(6,'Telefono IP','TP Link','NO_CONTABLE',1,'2026-10-19 15:24:46'),(7,'Access points','TP Link','NO_CONTABLE',1,'2026-10-19 15:24:46'),(8,'Empalmadora fibra optica','Genérico','NO_CONTABLE',1,'2026-10-19 15:24:46'),(9,'Panel de conexiones de 24 puertos','Genérico','NO_CONTABLE',1,'2026-10-19 15:24:46'),(10,'Router de seguridad serie 800','TP Link','NO_CONTABLE',1,'2026-10-19 15:24:46'),(11,'Router Cisco','Cisco','NO_CONTABLE',1,'2026-10-19 15:24:46'),(12,'Switches Cisco','Cisco','NO_CONTABLE',1,'2026-10-19 15:24:46'),(13,'Servidor Lenovo','Lenovo','NO_CONTABLE',1,'2026-10-19 15:24:46'),(14,'Tabletas Honor','Honor','NO_CONTABLE',1,'2026-10-19 15:24:46'),(15,'Kit electronica ESP32','Genérico','CONTABLE',1,'2026-10-19 15:24:46'),(16,'Raspberry Pi 5','Genérico','NO_CONTABLE',1,'2026-10-19 15:24:46'),(17,'Raspberry Pi 5','Ubiquiti','NO_CONTABLE',1,'2026-10-19 15:24:46'),(18,'Router ubiquiti','Ubiquiti','NO_CONTABLE',1,'2026-10-19 15:24:46'),(19,'Amarillo','Genérico','NO_CONTABLE',1,'2026-11-12 07:24:40');
/*!40000 ALTER TABLE `tbl_articulos` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

LOCK TABLES `tbl_ubicaciones` WRITE;
/*!40000 ALTER TABLE `tbl_ubicaciones` DISABLE KEYS */;
INSERT INTO `tbl_ubicaciones` (`idUbicacion`, `vCodigoUbicacion`, `vNombreUbicacion`, `eTipoUbicacion`, `idUbicacionPadre`, `vDescripcionPosicion`, `vRutaFoto`, `bActivo`, `dtFechaBaja`, `dtFechaRegistro`, `dtFechaActualizacion`) VALUES (1,'UBI-000001','Aula B14','AULA',NULL,NULL,NULL,1,NULL,'2026-12-13 12:49:04','2026-12-13 12:49:04'),(2,'UBI-000002','Aula B3','AULA',NULL,NULL,NULL,1,NULL,'2026-12-13 12:49:04','2026-12-13 12:49:04'),(3,'UBI-000003','Aula B4','AULA',NULL,NULL,NULL,1,NULL,'2026-12-13 12:49:04','2026-12-13 12:49:04'),(4,'UBI-000004','Aula B5','AULA',NULL,NULL,NULL,1,NULL,'2026-12-13 12:49:04','2026-12-13 12:49:04'),(5,'UBI-000005','Laboratorio L1','LABORATORIO',NULL,NULL,NULL,1,NULL,'2026-12-13 12:49:04','2026-12-13 12:49:04'),(6,'UBI-000006','Laboratorio de Redes','LABORATORIO',NULL,NULL,NULL,1,NULL,'2026-12-13 12:49:04','2026-12-13 12:49:04');
/*!40000 ALTER TABLE `tbl_ubicaciones` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

LOCK TABLES `tbl_unidades_inventario` WRITE;
/*!40000 ALTER TABLE `tbl_unidades_inventario` DISABLE KEYS */;
INSERT INTO `tbl_unidades_inventario` (`idUnidadInventario`, `idArticulo`, `idUbicacion`, `idResponsable`, `idEstadoFisico`, `vNumeroSerie`, `vNumeroInventario`, `vNumeroResguardo`, `vObservaciones`, `vRutaImagen`, `bPermitePrestamo`, `eDisponibilidad`, `bActivo`, `dtFechaRegistro`, `dtFechaActualizacion`) VALUES (1,1,2,3,1,NULL,NULL,NULL,'CABLE FALLA',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:46','2026-10-19 15:24:46'),(2,2,3,3,1,'VPL-DX140',NULL,NULL,'SE APAGA EL PROYECTOR, CABLE FALLA',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:46','2026-10-19 15:24:46'),(3,2,4,3,1,'VPL-DX140',NULL,NULL,'CABLE FALLA',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:46','2026-10-19 15:24:46'),(4,3,1,3,1,'H842A',NULL,NULL,'CABLE FALLA',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:46','2026-10-19 15:24:46'),(5,3,6,3,1,'H981A',NULL,NULL,'CABLE FALLA',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:46','2026-10-19 15:24:46'),(6,3,5,3,1,NULL,NULL,NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:46','2026-10-19 15:24:46'),(7,4,6,2,1,'LPCV21URM',NULL,NULL,'UN RAG',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:46','2026-10-19 15:24:46'),(8,5,6,2,1,'LPCV21URM',NULL,NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(9,6,6,2,1,NULL,NULL,NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(10,7,6,2,1,NULL,NULL,NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(11,8,6,2,1,NULL,NULL,NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(12,9,6,2,1,NULL,NULL,NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(13,10,6,2,1,NULL,NULL,NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(14,11,6,2,1,'R1','FTX1828ALUJ',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-12-13 12:53:12'),(15,11,6,2,1,'R1','FTX1828ALUT',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(16,11,6,2,1,'R1','FTX1828ALUL',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(17,11,6,2,1,'R2','FTX1828ALV4',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(18,11,6,2,1,'R2','FTX1828ALV6',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(19,11,6,2,1,'R2','FTX1828ALUK',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(20,11,6,2,1,'R3','FTX1749AN58',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(21,11,6,2,1,'R3','FTX1828ALV3',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(22,11,6,2,1,'R3','FTX1828ALUN',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(23,11,6,2,1,'R4','FTX1828ALV7',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(24,11,6,2,1,'R4','FTX1828ALUR',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(25,11,6,2,1,'R4','FTX1828ALUZ',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(26,11,6,2,1,'R5','FTX1828ALUX',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(27,11,6,2,1,'R5','FTX1828ALV1',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(28,11,6,2,1,'R5','FTX1828ALUV',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(29,11,6,2,1,'R6','FTX1844AHAM',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(30,11,6,2,1,'R6','FTX1844AHAA',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(31,11,6,2,1,'R6','FTX1844AHAL',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(32,11,6,2,1,'R7','FJC1903A364',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(33,11,6,2,1,'R7','FTX1844AHAF',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(34,11,6,2,1,'R7','FTX1850AKVD',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(35,11,6,2,1,NULL,NULL,NULL,NULL,NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(36,12,6,2,1,'R1','FOC1825Z148',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(37,12,6,2,1,'R1','FOC1825Z17F',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(38,12,6,2,1,'R2','FOC1825Z0WP',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(39,12,6,2,1,'R2','FOC1825Z13K',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(40,12,6,2,1,'R2','FOC1825Z175',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(41,12,6,2,1,'R3','FOC1825Z157',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(42,12,6,2,1,'R3','FOC1825Z17K',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(43,12,6,2,1,'R3','FOC1822Y1CE',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(44,12,6,2,1,'R4',NULL,NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(45,12,6,2,1,'R5','FOC1145X1DZ',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(46,12,6,2,1,'R5','FOC1145W0FX',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(47,12,6,2,1,'R6',NULL,NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(48,12,6,2,1,'R6','fcq1742y5kj',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(49,12,6,2,1,'R7','foc1848y212',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(50,12,6,2,1,'R7','foc1848y1kt',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(51,12,6,2,1,'R7','foc1848y1zb',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(52,12,6,2,1,NULL,NULL,NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(53,13,6,2,1,NULL,NULL,NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(54,14,6,2,1,NULL,NULL,NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(55,15,6,2,1,NULL,NULL,NULL,'Sin observaciones',NULL,1,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(56,16,6,2,1,NULL,NULL,NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(57,17,6,2,1,NULL,NULL,NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(58,18,6,2,1,NULL,NULL,NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(59,19,6,2,1,'johannana','yuriiii',NULL,NULL,NULL,0,'DISPONIBLE',1,'2026-11-12 07:24:40','2026-11-12 07:24:40');
/*!40000 ALTER TABLE `tbl_unidades_inventario` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `tbl_imagenes_inventario` WRITE;
/*!40000 ALTER TABLE `tbl_imagenes_inventario` DISABLE KEYS */;
/*!40000 ALTER TABLE `tbl_imagenes_inventario` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `tbl_prestamos` WRITE;
/*!40000 ALTER TABLE `tbl_prestamos` DISABLE KEYS */;
/*!40000 ALTER TABLE `tbl_prestamos` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `tbl_reportes_dano` WRITE;
/*!40000 ALTER TABLE `tbl_reportes_dano` DISABLE KEYS */;
/*!40000 ALTER TABLE `tbl_reportes_dano` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;


-- =========================================================================
-- LabControl v1.1.0 — Base de datos completa (estructura + datos base)
-- Generado el 13-12-2026 a partir de la base local ya migrada.
--
-- Incluye: tablas, llaves, CHECK, índices, triggers y procedimientos de la
-- versión 1.1.0 (ubicaciones jerárquicas, historial de movimientos y QR) y el
-- inventario de las gavetas 01 a 04 de Laboratorio de Redes.
-- No incluye cuentas de usuario (crea la primera con
--   php db/crear_administrador.php) ni el historial de movimientos.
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
) ENGINE=InnoDB AUTO_INCREMENT=146 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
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
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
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
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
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
) ENGINE=InnoDB AUTO_INCREMENT=402 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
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
INSERT INTO `tbl_articulos` (`idArticulo`, `vNombre`, `vMarcaModelo`, `eTipoInventario`, `bActivo`, `dtFechaRegistro`) VALUES (1,'Proyector','Benq','NO_CONTABLE',1,'2026-10-19 15:24:46'),(2,'Proyector','Sony','NO_CONTABLE',1,'2026-10-19 15:24:46'),(3,'Proyector','Epson','NO_CONTABLE',1,'2026-10-19 15:24:46'),(4,'Rack organizador','Genérico','NO_CONTABLE',1,'2026-10-19 15:24:46'),(5,'Pantalla de proyección','Genérico','NO_CONTABLE',1,'2026-10-19 15:24:46'),(6,'Telefono IP','TP Link','NO_CONTABLE',1,'2026-10-19 15:24:46'),(7,'Access points','TP Link','NO_CONTABLE',1,'2026-10-19 15:24:46'),(8,'Empalmadora fibra optica','Genérico','NO_CONTABLE',1,'2026-10-19 15:24:46'),(9,'Panel de conexiones de 24 puertos','Genérico','NO_CONTABLE',1,'2026-10-19 15:24:46'),(10,'Router de seguridad serie 800','TP Link','NO_CONTABLE',1,'2026-10-19 15:24:46'),(11,'Router Cisco','Cisco','NO_CONTABLE',1,'2026-10-19 15:24:46'),(12,'Switches Cisco','Cisco','NO_CONTABLE',1,'2026-10-19 15:24:46'),(13,'Servidor Lenovo','Lenovo','NO_CONTABLE',1,'2026-10-19 15:24:46'),(14,'Tabletas Honor','Honor','NO_CONTABLE',1,'2026-10-19 15:24:46'),(15,'Kit electronica ESP32','Genérico','CONTABLE',1,'2026-10-19 15:24:46'),(16,'Raspberry Pi 5','Genérico','NO_CONTABLE',1,'2026-10-19 15:24:46'),(17,'Raspberry Pi 5','Ubiquiti','NO_CONTABLE',1,'2026-10-19 15:24:46'),(18,'Router ubiquiti','Ubiquiti','NO_CONTABLE',1,'2026-10-19 15:24:46'),(19,'Amarillo','Genérico','NO_CONTABLE',1,'2026-11-12 07:24:40'),(20,'Cable de toma de corriente',NULL,'NO_CONTABLE',1,'2026-12-13 13:42:54'),(21,'Pistola para silicón',NULL,'NO_CONTABLE',1,'2026-12-13 13:42:54'),(22,'Base de carga para radios',NULL,'NO_CONTABLE',1,'2026-12-13 13:42:54'),(23,'Caja de registro para instalación eléctrica',NULL,'NO_CONTABLE',1,'2026-12-13 13:42:54'),(24,'Bote de pintura café',NULL,'NO_CONTABLE',1,'2026-12-13 13:42:54'),(25,'Cable de alimentación eléctrica para cómputo',NULL,'NO_CONTABLE',1,'2026-12-13 13:42:54'),(26,'Adaptador de corriente AC/DC',NULL,'NO_CONTABLE',1,'2026-12-13 13:42:54'),(27,'Cable de alimentación eléctrica tipo IEC',NULL,'NO_CONTABLE',1,'2026-12-13 13:42:54'),(28,'Cable VGA',NULL,'NO_CONTABLE',1,'2026-12-13 13:42:54'),(29,'Cable VGA macho a macho',NULL,'NO_CONTABLE',1,'2026-12-13 13:42:54'),(30,'Cable USB',NULL,'NO_CONTABLE',1,'2026-12-13 13:42:54'),(31,'Adaptador para teléfonos analógicos',NULL,'NO_CONTABLE',1,'2026-12-13 13:42:54'),(32,'Adaptador de telefonía IP','Linksys','NO_CONTABLE',1,'2026-12-13 13:42:54'),(33,'Equipo TP-Link','TP-Link','NO_CONTABLE',1,'2026-12-13 13:42:54'),(34,'Router inalámbrico con firewall',NULL,'NO_CONTABLE',1,'2026-12-13 13:42:54'),(35,'Punto de acceso inalámbrico',NULL,'NO_CONTABLE',1,'2026-12-13 13:42:54'),(36,'Inyector PoE',NULL,'NO_CONTABLE',1,'2026-12-13 13:42:54'),(37,'Kit de instalación y montaje para punto de acceso',NULL,'CONTABLE',1,'2026-12-13 13:42:54'),(38,'Disco duro interno',NULL,'NO_CONTABLE',1,'2026-12-13 13:42:54'),(39,'Tarjeta de red inalámbrica PCI',NULL,'NO_CONTABLE',1,'2026-12-13 13:42:54'),(40,'Adaptador de red inalámbrica','Linksys','NO_CONTABLE',1,'2026-12-13 13:42:54'),(41,'Adaptador de red inalámbrica USB',NULL,'NO_CONTABLE',1,'2026-12-13 13:42:54'),(42,'Tarjeta inalámbrica Wi-Fi PCI',NULL,'NO_CONTABLE',1,'2026-12-13 13:42:54'),(43,'Adaptador de fuente',NULL,'NO_CONTABLE',1,'2026-12-13 13:42:54'),(44,'Adaptador de red PCI',NULL,'NO_CONTABLE',1,'2026-12-13 13:42:54'),(45,'Teléfono alámbrico',NULL,'NO_CONTABLE',1,'2026-12-13 13:42:54'),(46,'Adaptador de teléfono',NULL,'NO_CONTABLE',1,'2026-12-13 13:42:54'),(47,'Equipo IP Linksys','Linksys','NO_CONTABLE',1,'2026-12-13 13:42:54'),(48,'Teléfono Wi-Fi',NULL,'NO_CONTABLE',1,'2026-12-13 13:42:54'),(49,'Servidor para redes LAN',NULL,'NO_CONTABLE',1,'2026-12-13 13:42:54'),(50,'Caja de manuales y guías',NULL,'NO_CONTABLE',1,'2026-12-13 13:42:54'),(51,'Caja de placas de pared',NULL,'NO_CONTABLE',1,'2026-12-13 13:42:54'),(52,'Switch de 24 puertos',NULL,'NO_CONTABLE',1,'2026-12-13 13:42:54'),(53,'Caja de cargadores de router Wi-Fi',NULL,'NO_CONTABLE',1,'2026-12-13 13:42:54'),(54,'Punto de acceso inalámbrico','Cisco','NO_CONTABLE',1,'2026-12-13 13:42:54'),(55,'Caja de piezas de canaleta',NULL,'NO_CONTABLE',1,'2026-12-13 13:42:54'),(56,'Organizador vertical de cables para rack',NULL,'NO_CONTABLE',1,'2026-12-13 13:42:55'),(57,'Caja de accesorios para antenas caseras',NULL,'NO_CONTABLE',1,'2026-12-13 13:42:55'),(58,'Panel de parcheo',NULL,'NO_CONTABLE',1,'2026-12-13 13:42:55'),(59,'Canaleta para cables',NULL,'NO_CONTABLE',1,'2026-12-13 13:42:55'),(60,'Pila de 9 V',NULL,'NO_CONTABLE',1,'2026-12-13 13:42:55'),(61,'Protoboard',NULL,'NO_CONTABLE',1,'2026-12-13 13:42:55'),(62,'Kit de accesorios para Arduino',NULL,'CONTABLE',1,'2026-12-13 13:42:55'),(63,'Bolsa de LEDs',NULL,'NO_CONTABLE',1,'2026-12-13 13:42:55'),(64,'Bolsa de kit de tubos termorretráctiles',NULL,'NO_CONTABLE',1,'2026-12-13 13:42:55'),(65,'Pantalla LCD 16x2','Modelo 1602A','NO_CONTABLE',1,'2026-12-13 13:42:55'),(66,'Punta intercambiable para cautín',NULL,'NO_CONTABLE',1,'2026-12-13 13:42:55'),(67,'Cajita de cables puente rígidos para protoboard',NULL,'NO_CONTABLE',1,'2026-12-13 13:42:55'),(68,'Cargador de baterías recargables de 12 compartimentos',NULL,'NO_CONTABLE',1,'2026-12-13 13:42:55'),(69,'Kit de soldadura electrónica',NULL,'CONTABLE',1,'2026-12-13 13:42:55'),(70,'Kit de herramientas para redes y cableado estructurado UTP',NULL,'CONTABLE',1,'2026-12-13 13:42:55'),(71,'Caja de tornillos',NULL,'NO_CONTABLE',1,'2026-12-13 13:42:55'),(72,'Adaptador de corriente USB-C para Raspberry Pi 5',NULL,'NO_CONTABLE',1,'2026-12-13 13:42:55'),(73,'Carrete de alambre de estaño',NULL,'NO_CONTABLE',1,'2026-12-13 13:42:55'),(74,'Kit de componentes electrónicos y cables jumper para prototipado',NULL,'CONTABLE',1,'2026-12-13 13:42:55'),(75,'Caja de jacks','Optronics','NO_CONTABLE',1,'2026-12-13 13:42:55'),(76,'Toma de red doble RJ45',NULL,'NO_CONTABLE',1,'2026-12-13 13:42:55'),(77,'Bobina de cable de red UTP Cat 5e',NULL,'NO_CONTABLE',1,'2026-12-13 13:42:55'),(78,'Bobina de cable de red UTP Cat 6',NULL,'NO_CONTABLE',1,'2026-12-13 13:42:55'),(79,'Respaldo de silla',NULL,'NO_CONTABLE',1,'2026-12-13 13:42:55'),(80,'Caja de tornillería',NULL,'NO_CONTABLE',1,'2026-12-13 13:42:55'),(81,'Quita soldadura',NULL,'NO_CONTABLE',1,'2026-12-13 13:42:55'),(82,'Soporte para cautín',NULL,'NO_CONTABLE',1,'2026-12-13 13:42:55'),(83,'Regla',NULL,'NO_CONTABLE',1,'2026-12-13 13:42:55'),(84,'Kit de terminación de fibra óptica de pulido en campo','Panduit','CONTABLE',1,'2026-12-13 13:42:55'),(85,'Kit universal de terminación de fibra óptica con horno de curado epóxico',NULL,'CONTABLE',1,'2026-12-13 13:42:55'),(86,'Kit de ligas para fibra óptica',NULL,'CONTABLE',1,'2026-12-13 13:42:55'),(87,'Kit profesional de herramientas para fibra óptica (terminación y pulido)',NULL,'CONTABLE',1,'2026-12-13 13:42:55'),(88,'Switch de oficina Fast Ethernet de 8 puertos','Intellinet','NO_CONTABLE',1,'2026-12-13 13:42:55'),(89,'Convertidor de medios de fibra óptica','TRENDnet TFC-110MSC','NO_CONTABLE',1,'2026-12-13 13:42:55'),(90,'NanoStation M2','Ubiquiti','NO_CONTABLE',1,'2026-12-13 13:42:55'),(91,'Sellador Duracril',NULL,'NO_CONTABLE',1,'2026-12-13 13:42:55'),(92,'Paquete de conectores de fibra óptica',NULL,'NO_CONTABLE',1,'2026-12-13 13:42:55'),(93,'Memoria USB de 32 GB',NULL,'NO_CONTABLE',1,'2026-12-13 13:42:55'),(94,'Adaptador de corriente',NULL,'NO_CONTABLE',1,'2026-12-13 13:42:55'),(95,'Soporte para tablet',NULL,'NO_CONTABLE',1,'2026-12-13 13:42:55'),(96,'Adaptador de corriente CA/CC','Cisco EADP-18FB','NO_CONTABLE',1,'2026-12-13 13:42:55'),(97,'Radio','Kenwood','NO_CONTABLE',1,'2026-12-13 13:42:55'),(98,'Panel de parcheo Cat 6 de 24 puertos',NULL,'NO_CONTABLE',1,'2026-12-13 13:42:55'),(99,'Panel de parcheo DP5e de 24 puertos','Panduit','NO_CONTABLE',1,'2026-12-13 13:42:55'),(100,'Memoria RAM 1 GB','Kingston ValueRAM KVR533D2N4/1G','NO_CONTABLE',1,'2026-12-13 13:42:55'),(101,'Memoria RAM 2 GB','Samsung M378T5663QZ3-CF7','NO_CONTABLE',1,'2026-12-13 13:42:55'),(102,'Memoria RAM 512 MB DDR2','Transcend','NO_CONTABLE',1,'2026-12-13 13:42:55'),(103,'Control remoto inalámbrico (RF)','Qian','NO_CONTABLE',1,'2026-12-13 13:42:55'),(104,'Cargador inteligente','Steren CRG-250','NO_CONTABLE',1,'2026-12-13 13:42:55'),(105,'Caja de plugs RJ45 y botas protectoras',NULL,'NO_CONTABLE',1,'2026-12-13 13:42:55'),(106,'Probador de cables de red (Enhanced Network Cable Tester)',NULL,'NO_CONTABLE',1,'2026-12-13 13:42:55'),(107,'Probador multired de cables (Multi-Network Cable Tester)','IC Network','NO_CONTABLE',1,'2026-12-13 13:42:55'),(108,'Probador de cables','ELE-GATE MS-468','NO_CONTABLE',1,'2026-12-13 13:42:55'),(109,'Probador LAN/USB','CT-168 / CF-168','NO_CONTABLE',1,'2026-12-13 13:42:55'),(110,'Kit de fibra óptica (negro)',NULL,'CONTABLE',1,'2026-12-13 13:42:55'),(111,'Caja de placas de pared blancas para red',NULL,'NO_CONTABLE',1,'2026-12-13 13:42:55'),(112,'Caja de jumpers de fibra óptica, breakouts, fanouts y toallas húmedas',NULL,'NO_CONTABLE',1,'2026-12-13 13:42:55'),(113,'Caja de fibra óptica',NULL,'NO_CONTABLE',1,'2026-12-13 13:42:55'),(114,'Caja de cajas de pared (plato)',NULL,'NO_CONTABLE',1,'2026-12-13 13:42:55'),(115,'Caja de cables de consola',NULL,'NO_CONTABLE',1,'2026-12-13 13:42:55'),(116,'Caja de cables UTP Ethernet',NULL,'NO_CONTABLE',1,'2026-12-13 13:42:55'),(117,'Bobina de cable UTP Cat 5e (trenzado sin blindaje)',NULL,'NO_CONTABLE',1,'2026-12-13 13:42:55'),(118,'Bobina de cable telefónico de 6 hilos',NULL,'NO_CONTABLE',1,'2026-12-13 13:42:55'),(119,'Kit multifunción de cables de red y fibra óptica (azul)',NULL,'CONTABLE',1,'2026-12-13 13:42:55'),(120,'Reflectómetro óptico en el dominio del tiempo (OTDR)','Mini-Pro Series OTDR','NO_CONTABLE',1,'2026-12-13 13:42:55'),(121,'Caja de herramientas (roja)',NULL,'NO_CONTABLE',1,'2026-12-13 13:42:55'),(122,'Pinza de corte',NULL,'NO_CONTABLE',1,'2026-12-13 13:42:55'),(123,'Ponchadora de impacto',NULL,'NO_CONTABLE',1,'2026-12-13 13:42:55'),(124,'Ponchadora',NULL,'NO_CONTABLE',1,'2026-12-13 13:42:55'),(125,'Peladora de cables',NULL,'NO_CONTABLE',1,'2026-12-13 13:42:55'),(126,'Desarmador plano',NULL,'NO_CONTABLE',1,'2026-12-13 13:42:55'),(127,'Mini pelacables',NULL,'NO_CONTABLE',1,'2026-12-13 13:42:55'),(128,'Base de apoyo para ponchar jacks Keystone',NULL,'NO_CONTABLE',1,'2026-12-13 13:42:55'),(129,'Borrador para pizarrón',NULL,'NO_CONTABLE',1,'2026-12-13 13:42:55'),(130,'Cierre de contacto',NULL,'NO_CONTABLE',1,'2026-12-13 13:42:55'),(131,'Manual de Cisco',NULL,'NO_CONTABLE',1,'2026-12-13 13:42:55'),(132,'Caja de cables Ethernet',NULL,'NO_CONTABLE',1,'2026-12-13 13:42:55'),(133,'NanoStation 5','Ubiquiti','NO_CONTABLE',1,'2026-12-13 13:42:55'),(134,'Paquete de etiquetas',NULL,'NO_CONTABLE',1,'2026-12-13 13:42:55'),(135,'Cable de corriente para fuente de poder',NULL,'NO_CONTABLE',1,'2026-12-13 13:42:55'),(136,'Cable de datos SATA',NULL,'NO_CONTABLE',1,'2026-12-13 13:42:55'),(137,'Tubo termocontráctil',NULL,'NO_CONTABLE',1,'2026-12-13 13:42:55'),(138,'Sensor digital de temperatura y humedad',NULL,'NO_CONTABLE',1,'2026-12-13 13:42:55'),(139,'Cable de fibra óptica',NULL,'NO_CONTABLE',1,'2026-12-13 13:42:55'),(140,'Fuente de poder para electrónica',NULL,'NO_CONTABLE',1,'2026-12-13 13:42:55'),(141,'Soldador',NULL,'NO_CONTABLE',1,'2026-12-13 13:42:55'),(142,'Cable DTE',NULL,'NO_CONTABLE',1,'2026-12-13 13:42:55'),(143,'Ratón',NULL,'NO_CONTABLE',1,'2026-12-13 13:42:55'),(144,'Caja de accesorios de tapas',NULL,'NO_CONTABLE',1,'2026-12-13 13:42:55'),(145,'Caja de jacks',NULL,'NO_CONTABLE',1,'2026-12-13 13:42:55');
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
INSERT INTO `tbl_ubicaciones` (`idUbicacion`, `vCodigoUbicacion`, `vNombreUbicacion`, `eTipoUbicacion`, `idUbicacionPadre`, `vDescripcionPosicion`, `vRutaFoto`, `bActivo`, `dtFechaBaja`, `dtFechaRegistro`, `dtFechaActualizacion`) VALUES (1,'UBI-000001','Aula B14','AULA',NULL,NULL,NULL,1,NULL,'2026-12-13 12:49:04','2026-12-13 12:49:04'),(2,'UBI-000002','Aula B3','AULA',NULL,NULL,NULL,1,NULL,'2026-12-13 12:49:04','2026-12-13 12:49:04'),(3,'UBI-000003','Aula B4','AULA',NULL,NULL,NULL,1,NULL,'2026-12-13 12:49:04','2026-12-13 12:49:04'),(4,'UBI-000004','Aula B5','AULA',NULL,NULL,NULL,1,NULL,'2026-12-13 12:49:04','2026-12-13 12:49:04'),(5,'UBI-000005','Laboratorio L1','LABORATORIO',NULL,NULL,NULL,1,NULL,'2026-12-13 12:49:04','2026-12-13 12:49:04'),(6,'UBI-000006','Laboratorio de Redes','LABORATORIO',NULL,NULL,NULL,1,NULL,'2026-12-13 12:49:04','2026-12-13 12:49:04'),(7,'UBI-000007','Gaveta 01','GAVETA',6,NULL,NULL,1,NULL,'2026-12-13 12:49:35','2026-12-13 13:18:19'),(8,'UBI-000008','Gaveta 02','GAVETA',6,NULL,NULL,1,NULL,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(9,'UBI-000009','Gaveta 03','GAVETA',6,NULL,NULL,1,NULL,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(10,'UBI-000010','Gaveta 04','GAVETA',6,NULL,NULL,1,NULL,'2026-12-13 13:42:55','2026-12-13 13:42:55');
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
INSERT INTO `tbl_unidades_inventario` (`idUnidadInventario`, `idArticulo`, `idUbicacion`, `idResponsable`, `idEstadoFisico`, `vNumeroSerie`, `vNumeroInventario`, `vNumeroResguardo`, `vObservaciones`, `vRutaImagen`, `bPermitePrestamo`, `eDisponibilidad`, `bActivo`, `dtFechaRegistro`, `dtFechaActualizacion`) VALUES (1,1,2,3,1,NULL,NULL,NULL,'CABLE FALLA',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:46','2026-10-19 15:24:46'),(2,2,3,3,1,'VPL-DX140',NULL,NULL,'SE APAGA EL PROYECTOR, CABLE FALLA',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:46','2026-10-19 15:24:46'),(3,2,4,3,1,'VPL-DX140',NULL,NULL,'CABLE FALLA',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:46','2026-10-19 15:24:46'),(4,3,1,3,1,'H842A',NULL,NULL,'CABLE FALLA',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:46','2026-10-19 15:24:46'),(5,3,1,3,1,'H981A',NULL,NULL,'CABLE FALLA',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:46','2026-12-13 13:28:40'),(6,3,5,3,1,NULL,NULL,NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:46','2026-10-19 15:24:46'),(7,4,6,2,1,'LPCV21URM',NULL,NULL,'UN RAG',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:46','2026-10-19 15:24:46'),(8,5,6,2,1,'LPCV21URM',NULL,NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(9,6,7,2,1,NULL,NULL,NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-12-13 13:42:54'),(10,7,7,2,1,NULL,NULL,NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-12-13 13:20:48'),(11,8,8,2,1,NULL,NULL,NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-12-13 13:42:55'),(12,9,7,2,1,NULL,NULL,NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-12-13 13:42:54'),(13,10,10,2,1,NULL,NULL,NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-12-13 13:42:55'),(14,11,6,2,1,'R1','FTX1828ALUJ',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-12-13 12:53:12'),(15,11,6,2,1,'R1','FTX1828ALUT',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(16,11,6,2,1,'R1','FTX1828ALUL',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(17,11,6,2,1,'R2','FTX1828ALV4',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(18,11,6,2,1,'R2','FTX1828ALV6',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(19,11,6,2,1,'R2','FTX1828ALUK',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(20,11,6,2,1,'R3','FTX1749AN58',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(21,11,6,2,1,'R3','FTX1828ALV3',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(22,11,6,2,1,'R3','FTX1828ALUN',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(23,11,6,2,1,'R4','FTX1828ALV7',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(24,11,6,2,1,'R4','FTX1828ALUR',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(25,11,6,2,1,'R4','FTX1828ALUZ',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(26,11,6,2,1,'R5','FTX1828ALUX',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(27,11,6,2,1,'R5','FTX1828ALV1',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(28,11,6,2,1,'R5','FTX1828ALUV',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(29,11,6,2,1,'R6','FTX1844AHAM',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(30,11,6,2,1,'R6','FTX1844AHAA',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(31,11,6,2,1,'R6','FTX1844AHAL',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(32,11,6,2,1,'R7','FJC1903A364',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(33,11,6,2,1,'R7','FTX1844AHAF',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(34,11,6,2,1,'R7','FTX1850AKVD',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(35,11,6,2,1,NULL,NULL,NULL,NULL,NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(36,12,6,2,1,'R1','FOC1825Z148',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(37,12,6,2,1,'R1','FOC1825Z17F',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(38,12,6,2,1,'R2','FOC1825Z0WP',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(39,12,6,2,1,'R2','FOC1825Z13K',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(40,12,6,2,1,'R2','FOC1825Z175',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(41,12,6,2,1,'R3','FOC1825Z157',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(42,12,6,2,1,'R3','FOC1825Z17K',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(43,12,6,2,1,'R3','FOC1822Y1CE',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(44,12,6,2,1,'R4',NULL,NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(45,12,6,2,1,'R5','FOC1145X1DZ',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(46,12,6,2,1,'R5','FOC1145W0FX',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(47,12,6,2,1,'R6',NULL,NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(48,12,6,2,1,'R6','fcq1742y5kj',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(49,12,6,2,1,'R7','foc1848y212',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(50,12,6,2,1,'R7','foc1848y1kt',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(51,12,6,2,1,'R7','foc1848y1zb',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(52,12,6,2,1,NULL,NULL,NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(53,13,6,2,1,NULL,NULL,NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(54,14,9,2,1,NULL,NULL,NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-12-13 13:42:55'),(55,15,6,2,1,NULL,NULL,NULL,'Sin observaciones',NULL,1,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(56,16,8,2,1,NULL,NULL,NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-12-13 13:42:55'),(57,17,8,2,1,NULL,NULL,NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-12-13 13:42:55'),(58,18,6,2,1,NULL,NULL,NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(59,19,6,2,1,'johannana','yuriiii',NULL,NULL,NULL,0,'DISPONIBLE',1,'2026-11-12 07:24:40','2026-11-12 07:24:40'),(60,20,7,NULL,1,NULL,NULL,NULL,'En la lista la cantidad está corregida a 27.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(61,20,7,NULL,1,NULL,NULL,NULL,'En la lista la cantidad está corregida a 27.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(62,20,7,NULL,1,NULL,NULL,NULL,'En la lista la cantidad está corregida a 27.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(63,20,7,NULL,1,NULL,NULL,NULL,'En la lista la cantidad está corregida a 27.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(64,20,7,NULL,1,NULL,NULL,NULL,'En la lista la cantidad está corregida a 27.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(65,20,7,NULL,1,NULL,NULL,NULL,'En la lista la cantidad está corregida a 27.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(66,20,7,NULL,1,NULL,NULL,NULL,'En la lista la cantidad está corregida a 27.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(67,20,7,NULL,1,NULL,NULL,NULL,'En la lista la cantidad está corregida a 27.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(68,20,7,NULL,1,NULL,NULL,NULL,'En la lista la cantidad está corregida a 27.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(69,20,7,NULL,1,NULL,NULL,NULL,'En la lista la cantidad está corregida a 27.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(70,20,7,NULL,1,NULL,NULL,NULL,'En la lista la cantidad está corregida a 27.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(71,20,7,NULL,1,NULL,NULL,NULL,'En la lista la cantidad está corregida a 27.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(72,20,7,NULL,1,NULL,NULL,NULL,'En la lista la cantidad está corregida a 27.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(73,20,7,NULL,1,NULL,NULL,NULL,'En la lista la cantidad está corregida a 27.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(74,20,7,NULL,1,NULL,NULL,NULL,'En la lista la cantidad está corregida a 27.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(75,20,7,NULL,1,NULL,NULL,NULL,'En la lista la cantidad está corregida a 27.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(76,20,7,NULL,1,NULL,NULL,NULL,'En la lista la cantidad está corregida a 27.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(77,20,7,NULL,1,NULL,NULL,NULL,'En la lista la cantidad está corregida a 27.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(78,20,7,NULL,1,NULL,NULL,NULL,'En la lista la cantidad está corregida a 27.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(79,20,7,NULL,1,NULL,NULL,NULL,'En la lista la cantidad está corregida a 27.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(80,20,7,NULL,1,NULL,NULL,NULL,'En la lista la cantidad está corregida a 27.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(81,20,7,NULL,1,NULL,NULL,NULL,'En la lista la cantidad está corregida a 27.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(82,20,7,NULL,1,NULL,NULL,NULL,'En la lista la cantidad está corregida a 27.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(83,20,7,NULL,1,NULL,NULL,NULL,'En la lista la cantidad está corregida a 27.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(84,20,7,NULL,1,NULL,NULL,NULL,'En la lista la cantidad está corregida a 27.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(85,20,7,NULL,1,NULL,NULL,NULL,'En la lista la cantidad está corregida a 27.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(86,20,7,NULL,1,NULL,NULL,NULL,'En la lista la cantidad está corregida a 27.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(87,21,7,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(88,22,7,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(89,22,7,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(90,23,7,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(91,23,7,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(92,23,7,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(93,23,7,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(94,24,7,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(95,24,7,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(96,25,7,NULL,1,NULL,NULL,NULL,'La lista no indica la cantidad; verificar.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(97,26,7,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(98,27,7,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(99,28,7,NULL,1,NULL,NULL,NULL,'En la lista la cantidad está sobrescrita (21 o 24); verificar.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(100,28,7,NULL,1,NULL,NULL,NULL,'En la lista la cantidad está sobrescrita (21 o 24); verificar.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(101,28,7,NULL,1,NULL,NULL,NULL,'En la lista la cantidad está sobrescrita (21 o 24); verificar.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(102,28,7,NULL,1,NULL,NULL,NULL,'En la lista la cantidad está sobrescrita (21 o 24); verificar.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(103,28,7,NULL,1,NULL,NULL,NULL,'En la lista la cantidad está sobrescrita (21 o 24); verificar.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(104,28,7,NULL,1,NULL,NULL,NULL,'En la lista la cantidad está sobrescrita (21 o 24); verificar.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(105,28,7,NULL,1,NULL,NULL,NULL,'En la lista la cantidad está sobrescrita (21 o 24); verificar.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(106,28,7,NULL,1,NULL,NULL,NULL,'En la lista la cantidad está sobrescrita (21 o 24); verificar.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(107,28,7,NULL,1,NULL,NULL,NULL,'En la lista la cantidad está sobrescrita (21 o 24); verificar.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(108,28,7,NULL,1,NULL,NULL,NULL,'En la lista la cantidad está sobrescrita (21 o 24); verificar.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(109,28,7,NULL,1,NULL,NULL,NULL,'En la lista la cantidad está sobrescrita (21 o 24); verificar.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(110,28,7,NULL,1,NULL,NULL,NULL,'En la lista la cantidad está sobrescrita (21 o 24); verificar.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(111,28,7,NULL,1,NULL,NULL,NULL,'En la lista la cantidad está sobrescrita (21 o 24); verificar.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(112,28,7,NULL,1,NULL,NULL,NULL,'En la lista la cantidad está sobrescrita (21 o 24); verificar.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(113,28,7,NULL,1,NULL,NULL,NULL,'En la lista la cantidad está sobrescrita (21 o 24); verificar.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(114,28,7,NULL,1,NULL,NULL,NULL,'En la lista la cantidad está sobrescrita (21 o 24); verificar.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(115,28,7,NULL,1,NULL,NULL,NULL,'En la lista la cantidad está sobrescrita (21 o 24); verificar.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(116,28,7,NULL,1,NULL,NULL,NULL,'En la lista la cantidad está sobrescrita (21 o 24); verificar.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(117,28,7,NULL,1,NULL,NULL,NULL,'En la lista la cantidad está sobrescrita (21 o 24); verificar.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(118,28,7,NULL,1,NULL,NULL,NULL,'En la lista la cantidad está sobrescrita (21 o 24); verificar.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(119,28,7,NULL,1,NULL,NULL,NULL,'En la lista la cantidad está sobrescrita (21 o 24); verificar.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(120,28,7,NULL,1,NULL,NULL,NULL,'En la lista la cantidad está sobrescrita (21 o 24); verificar.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(121,28,7,NULL,1,NULL,NULL,NULL,'En la lista la cantidad está sobrescrita (21 o 24); verificar.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(122,28,7,NULL,1,NULL,NULL,NULL,'En la lista la cantidad está sobrescrita (21 o 24); verificar.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(123,29,7,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(124,29,7,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(125,30,7,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(126,6,7,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(127,6,7,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(128,6,7,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(129,6,7,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(130,6,7,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(131,6,7,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(132,6,7,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(133,6,7,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(134,31,7,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(135,32,7,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(136,32,7,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(137,32,7,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(138,33,7,NULL,1,NULL,NULL,NULL,'En la lista aparece solo como «TP-links»; verificar qué equipo es.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(139,33,7,NULL,1,NULL,NULL,NULL,'En la lista aparece solo como «TP-links»; verificar qué equipo es.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(140,7,7,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(141,34,7,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(142,35,7,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(143,35,7,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(144,35,7,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(145,36,7,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(146,36,7,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(147,36,7,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(148,36,7,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(149,36,7,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(150,36,7,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(151,36,7,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(152,37,7,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(153,37,7,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(154,38,7,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(155,39,7,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(156,39,7,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(157,39,7,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(158,39,7,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(159,39,7,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(160,39,7,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(161,39,7,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(162,39,7,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(163,39,7,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(164,40,7,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(165,40,7,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(166,40,7,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(167,40,7,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(168,40,7,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(169,40,7,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(170,41,7,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(171,41,7,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(172,41,7,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(173,42,7,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(174,42,7,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(175,42,7,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(176,43,7,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(177,43,7,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(178,43,7,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(179,44,7,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(180,44,7,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(181,44,7,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(182,44,7,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(183,44,7,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(184,45,7,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(185,45,7,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(186,45,7,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(187,45,7,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(188,45,7,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(189,46,7,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(190,47,7,NULL,1,NULL,NULL,NULL,'En la lista aparece como «IP Linksys»; verificar qué equipo es.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(191,48,7,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(192,49,7,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(193,50,7,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(194,9,7,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(195,9,7,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(196,51,7,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(197,52,7,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(198,53,7,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(199,54,7,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(200,55,7,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:54','2026-12-13 13:42:54'),(201,56,8,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(202,56,8,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(203,56,8,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(204,56,8,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(205,57,8,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(206,58,8,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(207,59,8,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(208,60,8,NULL,1,NULL,NULL,NULL,'Dentro de las 2 cajas de accesorios de electrónica.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(209,60,8,NULL,1,NULL,NULL,NULL,'Dentro de las 2 cajas de accesorios de electrónica.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(210,60,8,NULL,1,NULL,NULL,NULL,'Dentro de las 2 cajas de accesorios de electrónica.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(211,60,8,NULL,1,NULL,NULL,NULL,'Dentro de las 2 cajas de accesorios de electrónica.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(212,60,8,NULL,1,NULL,NULL,NULL,'Dentro de las 2 cajas de accesorios de electrónica.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(213,61,8,NULL,1,NULL,NULL,NULL,'Dentro de las 2 cajas de accesorios de electrónica.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(214,61,8,NULL,1,NULL,NULL,NULL,'Dentro de las 2 cajas de accesorios de electrónica.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(215,62,8,NULL,1,NULL,NULL,NULL,'Dentro de las 2 cajas de accesorios de electrónica.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(216,62,8,NULL,1,NULL,NULL,NULL,'Dentro de las 2 cajas de accesorios de electrónica.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(217,63,8,NULL,1,NULL,NULL,NULL,'Dentro de las 2 cajas de accesorios de electrónica.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(218,64,8,NULL,1,NULL,NULL,NULL,'Dentro de las 2 cajas de accesorios de electrónica.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(219,64,8,NULL,1,NULL,NULL,NULL,'Dentro de las 2 cajas de accesorios de electrónica.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(220,65,8,NULL,1,NULL,NULL,NULL,'Dentro de las 2 cajas de accesorios de electrónica.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(221,66,8,NULL,1,NULL,NULL,NULL,'Dentro de las 2 cajas de accesorios de electrónica.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(222,66,8,NULL,1,NULL,NULL,NULL,'Dentro de las 2 cajas de accesorios de electrónica.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(223,66,8,NULL,1,NULL,NULL,NULL,'Dentro de las 2 cajas de accesorios de electrónica.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(224,67,8,NULL,1,NULL,NULL,NULL,'Dentro de las 2 cajas de accesorios de electrónica.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(225,67,8,NULL,1,NULL,NULL,NULL,'Dentro de las 2 cajas de accesorios de electrónica.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(226,67,8,NULL,1,NULL,NULL,NULL,'Dentro de las 2 cajas de accesorios de electrónica.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(227,68,8,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(228,69,8,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(229,69,8,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(230,69,8,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(231,69,8,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(232,69,8,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(233,70,8,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(234,70,8,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(235,70,8,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(236,70,8,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(237,70,8,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(238,70,8,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(239,71,8,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(240,72,8,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(241,72,8,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(242,73,8,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(243,73,8,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(244,73,8,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(245,73,8,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(246,74,8,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(247,74,8,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(248,74,8,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(249,74,8,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(250,74,8,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(251,74,8,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(252,8,8,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(253,75,8,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(254,76,8,NULL,1,NULL,NULL,NULL,'Dentro de la caja de jacks Optronics.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(255,76,8,NULL,1,NULL,NULL,NULL,'Dentro de la caja de jacks Optronics.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(256,76,8,NULL,1,NULL,NULL,NULL,'Dentro de la caja de jacks Optronics.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(257,77,8,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(258,78,8,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(259,79,8,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(260,79,8,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(261,79,8,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(262,79,8,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(263,79,8,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(264,79,8,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(265,79,8,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(266,79,8,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(267,79,8,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(268,79,8,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(269,79,8,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(270,79,8,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(271,79,8,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(272,79,8,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(273,79,8,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(274,80,8,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(275,81,8,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(276,82,8,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(277,82,8,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(278,82,8,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(279,82,8,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(280,83,8,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(281,84,9,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(282,85,9,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(283,86,9,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(284,87,9,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(285,14,9,NULL,1,NULL,NULL,NULL,'Honor Pad 8.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(286,88,9,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(287,89,9,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(288,89,9,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(289,89,9,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(290,89,9,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(291,90,9,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(292,91,9,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(293,92,9,NULL,1,NULL,NULL,NULL,'Cantidad dudosa en la lista en papel; verificar.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(294,92,9,NULL,1,NULL,NULL,NULL,'Cantidad dudosa en la lista en papel; verificar.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(295,92,9,NULL,1,NULL,NULL,NULL,'Cantidad dudosa en la lista en papel; verificar.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(296,92,9,NULL,1,NULL,NULL,NULL,'Cantidad dudosa en la lista en papel; verificar.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(297,92,9,NULL,1,NULL,NULL,NULL,'Cantidad dudosa en la lista en papel; verificar.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(298,93,9,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(299,94,9,NULL,1,NULL,NULL,NULL,'Cantidad dudosa en la lista en papel; verificar.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(300,94,9,NULL,1,NULL,NULL,NULL,'Cantidad dudosa en la lista en papel; verificar.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(301,95,9,NULL,1,NULL,NULL,NULL,'Cantidad dudosa en la lista en papel; verificar.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(302,95,9,NULL,1,NULL,NULL,NULL,'Cantidad dudosa en la lista en papel; verificar.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(303,96,10,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(304,97,10,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(305,97,10,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(306,98,10,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(307,99,10,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(308,100,10,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(309,100,10,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(310,100,10,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(311,101,10,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(312,102,10,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(313,103,10,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(314,104,10,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(315,105,10,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(316,106,10,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(317,106,10,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(318,107,10,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(319,108,10,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(320,108,10,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(321,109,10,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(322,110,10,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(323,110,10,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(324,111,10,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(325,112,10,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(326,113,10,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(327,114,10,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(328,115,10,NULL,1,NULL,NULL,NULL,'Contiene 15 cables grises y 3 azules.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(329,116,10,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(330,117,10,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(331,118,10,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(332,118,10,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(333,118,10,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(334,119,10,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(335,120,10,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(336,120,10,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(337,121,10,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(338,122,10,NULL,1,NULL,NULL,NULL,'Dentro de la caja de herramientas roja.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(339,122,10,NULL,1,NULL,NULL,NULL,'Dentro de la caja de herramientas roja.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(340,122,10,NULL,1,NULL,NULL,NULL,'Dentro de la caja de herramientas roja.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(341,122,10,NULL,1,NULL,NULL,NULL,'Dentro de la caja de herramientas roja.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(342,122,10,NULL,1,NULL,NULL,NULL,'Dentro de la caja de herramientas roja.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(343,122,10,NULL,1,NULL,NULL,NULL,'Dentro de la caja de herramientas roja.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(344,122,10,NULL,1,NULL,NULL,NULL,'Dentro de la caja de herramientas roja.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(345,123,10,NULL,1,NULL,NULL,NULL,'Dentro de la caja de herramientas roja.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(346,123,10,NULL,1,NULL,NULL,NULL,'Dentro de la caja de herramientas roja.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(347,123,10,NULL,1,NULL,NULL,NULL,'Dentro de la caja de herramientas roja.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(348,123,10,NULL,1,NULL,NULL,NULL,'Dentro de la caja de herramientas roja.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(349,123,10,NULL,1,NULL,NULL,NULL,'Dentro de la caja de herramientas roja.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(350,123,10,NULL,1,NULL,NULL,NULL,'Dentro de la caja de herramientas roja.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(351,123,10,NULL,1,NULL,NULL,NULL,'Dentro de la caja de herramientas roja.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(352,123,10,NULL,1,NULL,NULL,NULL,'Dentro de la caja de herramientas roja.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(353,124,10,NULL,1,NULL,NULL,NULL,'Dentro de la caja de herramientas roja. En la lista la cantidad está corregida a 10.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(354,124,10,NULL,1,NULL,NULL,NULL,'Dentro de la caja de herramientas roja. En la lista la cantidad está corregida a 10.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(355,124,10,NULL,1,NULL,NULL,NULL,'Dentro de la caja de herramientas roja. En la lista la cantidad está corregida a 10.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(356,124,10,NULL,1,NULL,NULL,NULL,'Dentro de la caja de herramientas roja. En la lista la cantidad está corregida a 10.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(357,124,10,NULL,1,NULL,NULL,NULL,'Dentro de la caja de herramientas roja. En la lista la cantidad está corregida a 10.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(358,124,10,NULL,1,NULL,NULL,NULL,'Dentro de la caja de herramientas roja. En la lista la cantidad está corregida a 10.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(359,124,10,NULL,1,NULL,NULL,NULL,'Dentro de la caja de herramientas roja. En la lista la cantidad está corregida a 10.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(360,124,10,NULL,1,NULL,NULL,NULL,'Dentro de la caja de herramientas roja. En la lista la cantidad está corregida a 10.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(361,124,10,NULL,1,NULL,NULL,NULL,'Dentro de la caja de herramientas roja. En la lista la cantidad está corregida a 10.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(362,124,10,NULL,1,NULL,NULL,NULL,'Dentro de la caja de herramientas roja. En la lista la cantidad está corregida a 10.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(363,125,10,NULL,1,NULL,NULL,NULL,'Dentro de la caja de herramientas roja.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(364,125,10,NULL,1,NULL,NULL,NULL,'Dentro de la caja de herramientas roja.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(365,125,10,NULL,1,NULL,NULL,NULL,'Dentro de la caja de herramientas roja.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(366,126,10,NULL,1,NULL,NULL,NULL,'Dentro de la caja de herramientas roja.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(367,127,10,NULL,1,NULL,NULL,NULL,'Dentro de la caja de herramientas roja. La lista indica 4, con 1 faltante.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(368,127,10,NULL,1,NULL,NULL,NULL,'Dentro de la caja de herramientas roja. La lista indica 4, con 1 faltante.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(369,127,10,NULL,1,NULL,NULL,NULL,'Dentro de la caja de herramientas roja. La lista indica 4, con 1 faltante.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(370,128,10,NULL,1,NULL,NULL,NULL,'Dentro de la caja de herramientas roja.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(371,128,10,NULL,1,NULL,NULL,NULL,'Dentro de la caja de herramientas roja.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(372,128,10,NULL,1,NULL,NULL,NULL,'Dentro de la caja de herramientas roja.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(373,129,10,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(374,130,10,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(375,130,10,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(376,131,10,NULL,1,NULL,NULL,NULL,'Cantidad dudosa en la lista en papel; verificar.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(377,131,10,NULL,1,NULL,NULL,NULL,'Cantidad dudosa en la lista en papel; verificar.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(378,131,10,NULL,1,NULL,NULL,NULL,'Cantidad dudosa en la lista en papel; verificar.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(379,131,10,NULL,1,NULL,NULL,NULL,'Cantidad dudosa en la lista en papel; verificar.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(380,132,10,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(381,133,10,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(382,10,10,NULL,1,NULL,NULL,NULL,'Router Cisco 805.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(383,134,10,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(384,135,10,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(385,136,10,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(386,136,10,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(387,137,10,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(388,137,10,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(389,138,10,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(390,139,10,NULL,1,NULL,NULL,NULL,'Cantidad dudosa en la lista en papel; verificar.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(391,140,10,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(392,141,10,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(393,141,10,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(394,142,10,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(395,142,10,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(396,142,10,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(397,142,10,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(398,143,10,NULL,1,NULL,NULL,NULL,'La lista no indica la cantidad; verificar.',NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(399,144,10,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(400,144,10,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55'),(401,145,10,NULL,1,NULL,NULL,NULL,NULL,NULL,1,'DISPONIBLE',1,'2026-12-13 13:42:55','2026-12-13 13:42:55');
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


-- LabControl: reclasificación conservadora. Ejecutar en una copia respaldada y sin usuarios conectados.
-- No elimina unidades ni registros históricos. El modelo se toma del campo marca/modelo existente.
DELIMITER $$
DROP PROCEDURE IF EXISTS lc_reclasificar_inventario$$
CREATE PROCEDURE lc_reclasificar_inventario()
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
        SET tipo=IF(COALESCE(TRIM(serie),'')='' AND COALESCE(TRIM(modelo),'')<>'' AND LOWER(TRIM(modelo)) NOT REGEXP '^(n/?a|s/?m|sin modelo|no aplica|desconocido|generico|genérico|benq|cisco|epson|honor|ic network|intellinet|kenwood|lenovo|linksys|optronics|panduit|qian|sony|tp[- ]link|transcend|ubiquiti|[-.]+)$','CONTABLE','NO_CONTABLE');
        SET destino=NULL;
        IF tipo='CONTABLE' THEN
            SELECT MIN(a.idArticulo) INTO destino FROM tbl_articulos a WHERE a.bActivo=1 AND a.eTipoInventario='CONTABLE' AND LOWER(TRIM(a.vNombre))=LOWER(TRIM(nombre)) AND LOWER(TRIM(a.vMarcaModelo))=LOWER(TRIM(modelo)) AND NOT EXISTS (SELECT 1 FROM tbl_unidades_inventario u WHERE u.idArticulo=a.idArticulo AND COALESCE(TRIM(u.vNumeroSerie),'')<>'');
        ELSE
            SELECT COUNT(*) INTO cantidad FROM tbl_unidades_inventario WHERE idArticulo=anterior;
            IF cantidad=1 AND tipoAnterior='NO_CONTABLE' THEN SET destino=anterior; END IF;
        END IF;
        IF destino IS NULL THEN
            INSERT INTO tbl_articulos(vNombre,vMarcaModelo,eTipoInventario,bActivo,dtFechaRegistro) VALUES(nombre,modelo,tipo,activo,fecha);
            SET destino=LAST_INSERT_ID();
        END IF;
        IF destino<>anterior THEN UPDATE tbl_unidades_inventario SET idArticulo=destino WHERE idUnidadInventario=unidad; END IF;
    END LOOP;
    CLOSE cur;
    COMMIT;
END$$
DELIMITER ;
CALL lc_reclasificar_inventario();
DROP PROCEDURE lc_reclasificar_inventario;
-- Ejecutar una vez, después de 002. No elimina ni renumera unidades.
CREATE TABLE tbl_componentes_unidad (
 idUnidadHija INT UNSIGNED NOT NULL PRIMARY KEY,
 idUnidadPadre INT UNSIGNED NOT NULL,
 dtFechaRegistro DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 KEY idx_componente_padre (idUnidadPadre),
 CONSTRAINT fk_componente_hija FOREIGN KEY (idUnidadHija) REFERENCES tbl_unidades_inventario(idUnidadInventario) ON DELETE RESTRICT,
 CONSTRAINT fk_componente_padre FOREIGN KEY (idUnidadPadre) REFERENCES tbl_unidades_inventario(idUnidadInventario) ON DELETE RESTRICT,
 CONSTRAINT chk_componente_distinto CHECK (idUnidadHija <> idUnidadPadre)
) ENGINE=InnoDB;
DELIMITER $$
CREATE TRIGGER trg_componente_insertar BEFORE INSERT ON tbl_componentes_unidad FOR EACH ROW
BEGIN
 IF EXISTS (SELECT 1 FROM tbl_componentes_unidad WHERE idUnidadHija=NEW.idUnidadPadre OR idUnidadPadre=NEW.idUnidadHija) THEN
 SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='No se permite anidar contenedores.';
 END IF;
 IF NOT EXISTS (SELECT 1 FROM tbl_unidades_inventario p JOIN tbl_unidades_inventario h ON h.idUnidadInventario=NEW.idUnidadHija WHERE p.idUnidadInventario=NEW.idUnidadPadre AND p.bActivo=1 AND h.bActivo=1 AND p.idUbicacion <=> h.idUbicacion AND p.eDisponibilidad='DISPONIBLE' AND h.eDisponibilidad='DISPONIBLE') THEN
 SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Las unidades deben estar activas, disponibles y en la misma ubicación.';
 END IF;
END$$
CREATE TRIGGER trg_componente_no_editar BEFORE UPDATE ON tbl_componentes_unidad FOR EACH ROW
BEGIN
 SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Retire la asociación antes de cambiarla.';
END$$
CREATE TRIGGER trg_componente_proteger_baja BEFORE UPDATE ON tbl_unidades_inventario FOR EACH ROW
BEGIN
 IF NEW.bActivo=0 AND OLD.bActivo=1 AND EXISTS (SELECT 1 FROM tbl_componentes_unidad WHERE idUnidadPadre=OLD.idUnidadInventario OR idUnidadHija=OLD.idUnidadInventario) THEN
 SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Retire las asociaciones de componentes antes de dar de baja.';
 END IF;
END$$
DELIMITER ;
-- Vincular registros existentes solo cuando coinciden sus identificadores y notas.
INSERT INTO tbl_componentes_unidad(idUnidadPadre,idUnidadHija)
SELECT p.idUnidadInventario,h.idUnidadInventario FROM tbl_unidades_inventario p JOIN tbl_articulos a ON a.idArticulo=p.idArticulo JOIN tbl_unidades_inventario h ON h.idUbicacion=p.idUbicacion WHERE p.idUnidadInventario=337 AND a.vNombre='Caja de herramientas (roja)' AND h.idUnidadInventario BETWEEN 338 AND 372 AND h.vObservaciones LIKE 'Dentro de la caja de herramientas roja.%' AND p.bActivo=1 AND h.bActivo=1 AND p.eDisponibilidad='DISPONIBLE' AND h.eDisponibilidad='DISPONIBLE';
INSERT INTO tbl_componentes_unidad(idUnidadPadre,idUnidadHija)
SELECT p.idUnidadInventario,h.idUnidadInventario FROM tbl_unidades_inventario p JOIN tbl_articulos a ON a.idArticulo=p.idArticulo JOIN tbl_unidades_inventario h ON h.idUbicacion=p.idUbicacion WHERE p.idUnidadInventario=253 AND a.vNombre='Caja de jacks' AND h.idUnidadInventario BETWEEN 254 AND 256 AND h.vObservaciones LIKE 'Dentro de la caja de jacks Optronics.%' AND p.bActivo=1 AND h.bActivo=1 AND p.eDisponibilidad='DISPONIBLE' AND h.eDisponibilidad='DISPONIBLE';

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

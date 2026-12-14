-- MySQL dump 10.13  Distrib 9.1.0, for Win64 (x86_64)
--
-- Host: localhost    Database: db_laboratorio
-- ------------------------------------------------------
-- Server version	9.1.0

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

--
-- Table structure for table `tbl_articulos`
--

DROP TABLE IF EXISTS `tbl_articulos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `tbl_articulos` (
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

--
-- Dumping data for table `tbl_articulos`
--

LOCK TABLES `tbl_articulos` WRITE;
/*!40000 ALTER TABLE `tbl_articulos` DISABLE KEYS */;
INSERT INTO `tbl_articulos` VALUES (1,'Proyector','Benq','NO_CONTABLE',1,'2026-10-19 15:24:46'),(2,'Proyector','Sony','NO_CONTABLE',1,'2026-10-19 15:24:46'),(3,'Proyector','Epson','NO_CONTABLE',1,'2026-10-19 15:24:46'),(4,'Rack organizador','Genérico','NO_CONTABLE',1,'2026-10-19 15:24:46'),(5,'Pantalla de proyección','Genérico','NO_CONTABLE',1,'2026-10-19 15:24:46'),(6,'Telefono IP','TP Link','NO_CONTABLE',1,'2026-10-19 15:24:46'),(7,'Access points','TP Link','NO_CONTABLE',1,'2026-10-19 15:24:46'),(8,'Empalmadora fibra optica','Genérico','NO_CONTABLE',1,'2026-10-19 15:24:46'),(9,'Panel de conexiones de 24 puertos','Genérico','NO_CONTABLE',1,'2026-10-19 15:24:46'),(10,'Router de seguridad serie 800','TP Link','NO_CONTABLE',1,'2026-10-19 15:24:46'),(11,'Router Cisco','Cisco','NO_CONTABLE',1,'2026-10-19 15:24:46'),(12,'Switches Cisco','Cisco','NO_CONTABLE',1,'2026-10-19 15:24:46'),(13,'Servidor Lenovo','Lenovo','NO_CONTABLE',1,'2026-10-19 15:24:46'),(14,'Tabletas Honor','Honor','NO_CONTABLE',1,'2026-10-19 15:24:46'),(15,'Kit electronica ESP32','Genérico','CONTABLE',1,'2026-10-19 15:24:46'),(16,'Raspberry Pi 5','Genérico','NO_CONTABLE',1,'2026-10-19 15:24:46'),(17,'Raspberry Pi 5','Ubiquiti','NO_CONTABLE',1,'2026-10-19 15:24:46'),(18,'Router ubiquiti','Ubiquiti','NO_CONTABLE',1,'2026-10-19 15:24:46'),(19,'Amarillo','Genérico','NO_CONTABLE',1,'2026-11-12 07:24:40');
/*!40000 ALTER TABLE `tbl_articulos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tbl_estados_fisicos`
--

DROP TABLE IF EXISTS `tbl_estados_fisicos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `tbl_estados_fisicos` (
  `idEstadoFisico` tinyint unsigned NOT NULL AUTO_INCREMENT,
  `vNombreEstado` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `bPermitePrestamo` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`idEstadoFisico`),
  UNIQUE KEY `vNombreEstado` (`vNombreEstado`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tbl_estados_fisicos`
--

LOCK TABLES `tbl_estados_fisicos` WRITE;
/*!40000 ALTER TABLE `tbl_estados_fisicos` DISABLE KEYS */;
INSERT INTO `tbl_estados_fisicos` VALUES (1,'BUENO',1),(2,'DAÑADO',0),(5,'FUERA DE SERVICIO',0);
/*!40000 ALTER TABLE `tbl_estados_fisicos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tbl_imagenes_inventario`
--

DROP TABLE IF EXISTS `tbl_imagenes_inventario`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `tbl_imagenes_inventario` (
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

--
-- Dumping data for table `tbl_imagenes_inventario`
--

LOCK TABLES `tbl_imagenes_inventario` WRITE;
/*!40000 ALTER TABLE `tbl_imagenes_inventario` DISABLE KEYS */;
/*!40000 ALTER TABLE `tbl_imagenes_inventario` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tbl_personas`
--

DROP TABLE IF EXISTS `tbl_personas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `tbl_personas` (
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

--
-- Dumping data for table `tbl_personas`
--

LOCK TABLES `tbl_personas` WRITE;
/*!40000 ALTER TABLE `tbl_personas` DISABLE KEYS */;
INSERT INTO `tbl_personas` VALUES (1,'johanna','DOCENTE','00000000',1,'2026-10-19 14:37:19');
/*!40000 ALTER TABLE `tbl_personas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tbl_prestamos`
--

DROP TABLE IF EXISTS `tbl_prestamos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `tbl_prestamos` (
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

--
-- Dumping data for table `tbl_prestamos`
--

LOCK TABLES `tbl_prestamos` WRITE;
/*!40000 ALTER TABLE `tbl_prestamos` DISABLE KEYS */;
/*!40000 ALTER TABLE `tbl_prestamos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tbl_reportes_dano`
--

DROP TABLE IF EXISTS `tbl_reportes_dano`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `tbl_reportes_dano` (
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

--
-- Dumping data for table `tbl_reportes_dano`
--

LOCK TABLES `tbl_reportes_dano` WRITE;
/*!40000 ALTER TABLE `tbl_reportes_dano` DISABLE KEYS */;
/*!40000 ALTER TABLE `tbl_reportes_dano` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tbl_responsables`
--

DROP TABLE IF EXISTS `tbl_responsables`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `tbl_responsables` (
  `idResponsable` int unsigned NOT NULL AUTO_INCREMENT,
  `idPersona` int unsigned DEFAULT NULL,
  `vNombreResponsable` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `vTipoResponsable` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'OTRO',
  `bActivo` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`idResponsable`),
  UNIQUE KEY `vNombreResponsable` (`vNombreResponsable`),
  KEY `idx_responsable_persona` (`idPersona`),
  CONSTRAINT `fk_responsable_persona` FOREIGN KEY (`idPersona`) REFERENCES `tbl_personas` (`idPersona`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tbl_responsables`
--

LOCK TABLES `tbl_responsables` WRITE;
/*!40000 ALTER TABLE `tbl_responsables` DISABLE KEYS */;
INSERT INTO `tbl_responsables` VALUES (2,NULL,'HECTOR MANUEL ARREOLA MAGAÑA','OTRO',1),(3,NULL,'HUGO ALBERTO TORRES BÁEZ','OTRO',1),(4,NULL,'johannna','OTRO',1);
/*!40000 ALTER TABLE `tbl_responsables` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tbl_ubicaciones`
--

DROP TABLE IF EXISTS `tbl_ubicaciones`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `tbl_ubicaciones` (
  `idUbicacion` int unsigned NOT NULL AUTO_INCREMENT,
  `vNombreUbicacion` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `bActivo` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`idUbicacion`),
  UNIQUE KEY `vNombreUbicacion` (`vNombreUbicacion`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tbl_ubicaciones`
--

LOCK TABLES `tbl_ubicaciones` WRITE;
/*!40000 ALTER TABLE `tbl_ubicaciones` DISABLE KEYS */;
INSERT INTO `tbl_ubicaciones` VALUES (1,'Aula B14',1),(2,'Aula B3',1),(3,'Aula B4',1),(4,'Aula B5',1),(5,'Laboratorio L1',1),(6,'Laboratorio de Redes',1);
/*!40000 ALTER TABLE `tbl_ubicaciones` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tbl_unidades_inventario`
--

DROP TABLE IF EXISTS `tbl_unidades_inventario`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `tbl_unidades_inventario` (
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
  CONSTRAINT `fk_unidad_ubicacion` FOREIGN KEY (`idUbicacion`) REFERENCES `tbl_ubicaciones` (`idUbicacion`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=60 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tbl_unidades_inventario`
--

LOCK TABLES `tbl_unidades_inventario` WRITE;
/*!40000 ALTER TABLE `tbl_unidades_inventario` DISABLE KEYS */;
INSERT INTO `tbl_unidades_inventario` VALUES (1,1,2,3,1,NULL,NULL,NULL,'CABLE FALLA',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:46','2026-10-19 15:24:46'),(2,2,3,3,1,'VPL-DX140',NULL,NULL,'SE APAGA EL PROYECTOR, CABLE FALLA',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:46','2026-10-19 15:24:46'),(3,2,4,3,1,'VPL-DX140',NULL,NULL,'CABLE FALLA',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:46','2026-10-19 15:24:46'),(4,3,1,3,1,'H842A',NULL,NULL,'CABLE FALLA',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:46','2026-10-19 15:24:46'),(5,3,6,3,1,'H981A',NULL,NULL,'CABLE FALLA',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:46','2026-10-19 15:24:46'),(6,3,5,3,1,NULL,NULL,NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:46','2026-10-19 15:24:46'),(7,4,6,2,1,'LPCV21URM',NULL,NULL,'UN RAG',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:46','2026-10-19 15:24:46'),(8,5,6,2,1,'LPCV21URM',NULL,NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(9,6,6,2,1,NULL,NULL,NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(10,7,6,2,1,NULL,NULL,NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(11,8,6,2,1,NULL,NULL,NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(12,9,6,2,1,NULL,NULL,NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(13,10,6,2,1,NULL,NULL,NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(14,11,6,2,1,'R1','FTX1828ALUJ',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(15,11,6,2,1,'R1','FTX1828ALUT',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(16,11,6,2,1,'R1','FTX1828ALUL',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(17,11,6,2,1,'R2','FTX1828ALV4',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(18,11,6,2,1,'R2','FTX1828ALV6',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(19,11,6,2,1,'R2','FTX1828ALUK',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(20,11,6,2,1,'R3','FTX1749AN58',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(21,11,6,2,1,'R3','FTX1828ALV3',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(22,11,6,2,1,'R3','FTX1828ALUN',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(23,11,6,2,1,'R4','FTX1828ALV7',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(24,11,6,2,1,'R4','FTX1828ALUR',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(25,11,6,2,1,'R4','FTX1828ALUZ',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(26,11,6,2,1,'R5','FTX1828ALUX',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(27,11,6,2,1,'R5','FTX1828ALV1',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(28,11,6,2,1,'R5','FTX1828ALUV',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(29,11,6,2,1,'R6','FTX1844AHAM',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(30,11,6,2,1,'R6','FTX1844AHAA',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(31,11,6,2,1,'R6','FTX1844AHAL',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(32,11,6,2,1,'R7','FJC1903A364',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(33,11,6,2,1,'R7','FTX1844AHAF',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(34,11,6,2,1,'R7','FTX1850AKVD',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(35,11,6,2,1,NULL,NULL,NULL,NULL,NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(36,12,6,2,1,'R1','FOC1825Z148',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(37,12,6,2,1,'R1','FOC1825Z17F',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(38,12,6,2,1,'R2','FOC1825Z0WP',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(39,12,6,2,1,'R2','FOC1825Z13K',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(40,12,6,2,1,'R2','FOC1825Z175',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(41,12,6,2,1,'R3','FOC1825Z157',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(42,12,6,2,1,'R3','FOC1825Z17K',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(43,12,6,2,1,'R3','FOC1822Y1CE',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(44,12,6,2,1,'R4',NULL,NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(45,12,6,2,1,'R5','FOC1145X1DZ',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(46,12,6,2,1,'R5','FOC1145W0FX',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(47,12,6,2,1,'R6',NULL,NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(48,12,6,2,1,'R6','fcq1742y5kj',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(49,12,6,2,1,'R7','foc1848y212',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(50,12,6,2,1,'R7','foc1848y1kt',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(51,12,6,2,1,'R7','foc1848y1zb',NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(52,12,6,2,1,NULL,NULL,NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(53,13,6,2,1,NULL,NULL,NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(54,14,6,2,1,NULL,NULL,NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(55,15,6,2,1,NULL,NULL,NULL,'Sin observaciones',NULL,1,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(56,16,6,2,1,NULL,NULL,NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(57,17,6,2,1,NULL,NULL,NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(58,18,6,2,1,NULL,NULL,NULL,'Sin observaciones',NULL,0,'DISPONIBLE',1,'2026-10-19 15:24:47','2026-10-19 15:24:47'),(59,19,6,2,1,'johannana','yuriiii',NULL,NULL,NULL,0,'DISPONIBLE',1,'2026-11-12 07:24:40','2026-11-12 07:24:40');
/*!40000 ALTER TABLE `tbl_unidades_inventario` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tbl_usuarios`
--

DROP TABLE IF EXISTS `tbl_usuarios`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `tbl_usuarios` (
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
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tbl_usuarios`
--

LOCK TABLES `tbl_usuarios` WRITE;
/*!40000 ALTER TABLE `tbl_usuarios` DISABLE KEYS */;
INSERT INTO `tbl_usuarios` VALUES (1,NULL,'admin','Administrador','$2y$12$rY08OdqC6HkaI.OxRHKDdOLvS4xSifvAVJHOAJqKh.AlJPMeIVi5i','ADMINISTRADOR',1,'2026-11-11 12:21:05','2026-11-11 12:08:44','2026-11-11 12:21:05'),(2,4,'johanna','johannna','$2y$10$NKwq2ohoSzuVXGUDQv98cehfDS9ZADZ1m4z4eO4gE8SYtOvn.rxqW','ADMINISTRADOR',1,'2026-11-11 12:30:55','2026-11-11 12:23:39','2026-11-11 12:30:55'),(3,3,'hector','HUGO ALBERTO TORRES BÁEZ','$2y$10$/LgCYQZv5Bz.OIwtTDtTlOaLfFUPnlPt/2QypXxSr9QF3k8C80A.K','ADMINISTRADOR',1,'2026-12-13 12:41:53','2026-11-11 12:38:09','2026-12-13 12:41:53');
/*!40000 ALTER TABLE `tbl_usuarios` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping routines for database 'db_laboratorio'
--
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-13 12:48:07

-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1:3306
-- Tiempo de generación: 19-10-2026 a las 21:26:32
-- Versión del servidor: 8.4.7
-- Versión de PHP: 8.3.28

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `db_laboratorio`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `tbl_articulos`
--

DROP TABLE IF EXISTS `tbl_articulos`;
CREATE TABLE IF NOT EXISTS `tbl_articulos` (
  `idArticulo` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `vNombre` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `vMarcaModelo` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `eTipoInventario` enum('CONTABLE','NO_CONTABLE') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'CONTABLE',
  `bActivo` tinyint(1) NOT NULL DEFAULT '1',
  `dtFechaRegistro` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`idArticulo`),
  KEY `idx_articulo_nombre` (`vNombre`),
  KEY `idx_articulo_tipo` (`eTipoInventario`)
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `tbl_articulos`
--

INSERT INTO `tbl_articulos` (`idArticulo`, `vNombre`, `vMarcaModelo`, `eTipoInventario`, `bActivo`, `dtFechaRegistro`) VALUES
(1, 'Proyector', 'Benq', 'NO_CONTABLE', 1, '2026-10-19 15:24:46'),
(2, 'Proyector', 'Sony', 'NO_CONTABLE', 1, '2026-10-19 15:24:46'),
(3, 'Proyector', 'Epson', 'NO_CONTABLE', 1, '2026-10-19 15:24:46'),
(4, 'Rack organizador', 'Genérico', 'NO_CONTABLE', 1, '2026-10-19 15:24:46'),
(5, 'Pantalla de proyección', 'Genérico', 'NO_CONTABLE', 1, '2026-10-19 15:24:46'),
(6, 'Telefono IP', 'TP Link', 'NO_CONTABLE', 1, '2026-10-19 15:24:46'),
(7, 'Access points', 'TP Link', 'NO_CONTABLE', 1, '2026-10-19 15:24:46'),
(8, 'Empalmadora fibra optica', 'Genérico', 'NO_CONTABLE', 1, '2026-10-19 15:24:46'),
(9, 'Panel de conexiones de 24 puertos', 'Genérico', 'NO_CONTABLE', 1, '2026-10-19 15:24:46'),
(10, 'Router de seguridad serie 800', 'TP Link', 'NO_CONTABLE', 1, '2026-10-19 15:24:46'),
(11, 'Router Cisco', 'Cisco', 'NO_CONTABLE', 1, '2026-10-19 15:24:46'),
(12, 'Switches Cisco', 'Cisco', 'NO_CONTABLE', 1, '2026-10-19 15:24:46'),
(13, 'Servidor Lenovo', 'Lenovo', 'NO_CONTABLE', 1, '2026-10-19 15:24:46'),
(14, 'Tabletas Honor', 'Honor', 'NO_CONTABLE', 1, '2026-10-19 15:24:46'),
(15, 'Kit electronica ESP32', 'Genérico', 'CONTABLE', 1, '2026-10-19 15:24:46'),
(16, 'Raspberry Pi 5', 'Genérico', 'NO_CONTABLE', 1, '2026-10-19 15:24:46'),
(17, 'Raspberry Pi 5', 'Ubiquiti', 'NO_CONTABLE', 1, '2026-10-19 15:24:46'),
(18, 'Router ubiquiti', 'Ubiquiti', 'NO_CONTABLE', 1, '2026-10-19 15:24:46');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `tbl_estados_fisicos`
--

DROP TABLE IF EXISTS `tbl_estados_fisicos`;
CREATE TABLE IF NOT EXISTS `tbl_estados_fisicos` (
  `idEstadoFisico` tinyint UNSIGNED NOT NULL AUTO_INCREMENT,
  `vNombreEstado` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `bPermitePrestamo` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`idEstadoFisico`),
  UNIQUE KEY `vNombreEstado` (`vNombreEstado`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `tbl_estados_fisicos`
--

INSERT INTO `tbl_estados_fisicos` (`idEstadoFisico`, `vNombreEstado`, `bPermitePrestamo`) VALUES
(1, 'BUENO', 1),
(2, 'DAÑADO', 0),
(5, 'FUERA DE SERVICIO', 0);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `tbl_imagenes_inventario`
--

DROP TABLE IF EXISTS `tbl_imagenes_inventario`;
CREATE TABLE IF NOT EXISTS `tbl_imagenes_inventario` (
  `idImagenInventario` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `idUnidadInventario` int UNSIGNED NOT NULL,
  `vRutaImagen` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `iOrden` tinyint UNSIGNED NOT NULL DEFAULT '1',
  `dtFechaRegistro` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`idImagenInventario`),
  KEY `idx_imagen_unidad` (`idUnidadInventario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `tbl_personas`
--

DROP TABLE IF EXISTS `tbl_personas`;
CREATE TABLE IF NOT EXISTS `tbl_personas` (
  `idPersona` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `vNombrePersona` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `eTipoPersona` enum('ESTUDIANTE','DOCENTE') COLLATE utf8mb4_unicode_ci NOT NULL,
  `vIdentificador` varchar(8) COLLATE utf8mb4_unicode_ci NOT NULL,
  `bActivo` tinyint(1) NOT NULL DEFAULT '1',
  `dtFechaRegistro` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`idPersona`),
  UNIQUE KEY `uq_persona_tipo_identificador` (`eTipoPersona`,`vIdentificador`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `tbl_personas`
--

INSERT INTO `tbl_personas` (`idPersona`, `vNombrePersona`, `eTipoPersona`, `vIdentificador`, `bActivo`, `dtFechaRegistro`) VALUES
(1, 'johanna', 'DOCENTE', '00000000', 1, '2026-10-19 14:37:19');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `tbl_prestamos`
--

DROP TABLE IF EXISTS `tbl_prestamos`;
CREATE TABLE IF NOT EXISTS `tbl_prestamos` (
  `idPrestamo` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `vFolioPrestamo` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `idUnidadInventario` int UNSIGNED NOT NULL,
  `vNombrePersona` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `eTipoPersona` enum('ESTUDIANTE','DOCENTE') COLLATE utf8mb4_unicode_ci NOT NULL,
  `vIdentificador` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `dtFechaPrestamo` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `dtFechaEsperadaDevolucion` datetime DEFAULT NULL,
  `dtFechaDevolucionReal` datetime DEFAULT NULL,
  `eEstadoPrestamo` enum('ACTIVO','DEVUELTO','ATRASADO','CANCELADO') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'ACTIVO',
  `vObservacionesPrestamo` text COLLATE utf8mb4_unicode_ci,
  `vObservacionesDevolucion` text COLLATE utf8mb4_unicode_ci,
  `vRutaEvidenciaDevolucion` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`idPrestamo`),
  KEY `fk_prestamo_unidad` (`idUnidadInventario`),
  KEY `idx_prestamo_persona` (`vNombrePersona`),
  KEY `idx_prestamo_tipo` (`eTipoPersona`),
  KEY `idx_prestamo_estado` (`eEstadoPrestamo`),
  KEY `idx_prestamo_fecha` (`dtFechaPrestamo`),
  KEY `idx_prestamo_folio` (`vFolioPrestamo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `tbl_reportes_dano`
--

DROP TABLE IF EXISTS `tbl_reportes_dano`;
CREATE TABLE IF NOT EXISTS `tbl_reportes_dano` (
  `idReporteDano` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `idUnidadInventario` int UNSIGNED NOT NULL,
  `eOrigenReporte` enum('PERSONA','OTRA_CAUSA') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'PERSONA',
  `vNombrePersona` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `eTipoPersona` enum('ESTUDIANTE','DOCENTE','OTRO') COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `vIdentificador` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `vMotivo` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `vDetalle` text COLLATE utf8mb4_unicode_ci,
  `vRutaEvidencia` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `eEstadoReporte` enum('ABIERTO','CERRADO') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'ABIERTO',
  `dtFechaReporte` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `dtFechaCierre` datetime DEFAULT NULL,
  `vObservacionCierre` text COLLATE utf8mb4_unicode_ci,
  PRIMARY KEY (`idReporteDano`),
  KEY `fk_reporte_unidad` (`idUnidadInventario`),
  KEY `idx_reporte_fecha` (`dtFechaReporte`),
  KEY `idx_reporte_persona` (`vNombrePersona`),
  KEY `idx_reporte_tipo` (`eTipoPersona`),
  KEY `idx_reporte_estado` (`eEstadoReporte`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `tbl_responsables`
--

DROP TABLE IF EXISTS `tbl_responsables`;
CREATE TABLE IF NOT EXISTS `tbl_responsables` (
  `idResponsable` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `idPersona` int UNSIGNED DEFAULT NULL,
  `vNombreResponsable` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `vTipoResponsable` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'OTRO',
  `bActivo` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`idResponsable`),
  UNIQUE KEY `vNombreResponsable` (`vNombreResponsable`),
  KEY `idx_responsable_persona` (`idPersona`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `tbl_responsables`
--

INSERT INTO `tbl_responsables` (`idResponsable`, `idPersona`, `vNombreResponsable`, `vTipoResponsable`, `bActivo`) VALUES
(1, 1, 'johanna', 'DOCENTE', 1),
(2, NULL, 'HECTOR MANUEL ARREOLA MAGAÑA', 'OTRO', 1),
(3, NULL, 'HUGO ALBERTO TORRES BÁEZ', 'OTRO', 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `tbl_ubicaciones`
--

DROP TABLE IF EXISTS `tbl_ubicaciones`;
CREATE TABLE IF NOT EXISTS `tbl_ubicaciones` (
  `idUbicacion` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `vNombreUbicacion` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `bActivo` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`idUbicacion`),
  UNIQUE KEY `vNombreUbicacion` (`vNombreUbicacion`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `tbl_ubicaciones`
--

INSERT INTO `tbl_ubicaciones` (`idUbicacion`, `vNombreUbicacion`, `bActivo`) VALUES
(1, 'Aula B14', 1),
(2, 'Aula B3', 1),
(3, 'Aula B4', 1),
(4, 'Aula B5', 1),
(5, 'Laboratorio L1', 1),
(6, 'Laboratorio de Redes', 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `tbl_unidades_inventario`
--

DROP TABLE IF EXISTS `tbl_unidades_inventario`;
CREATE TABLE IF NOT EXISTS `tbl_unidades_inventario` (
  `idUnidadInventario` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `idArticulo` int UNSIGNED NOT NULL,
  `idUbicacion` int UNSIGNED DEFAULT NULL,
  `idResponsable` int UNSIGNED DEFAULT NULL,
  `idEstadoFisico` tinyint UNSIGNED NOT NULL DEFAULT '1',
  `vNumeroSerie` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `vNumeroInventario` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `vNumeroResguardo` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `vObservaciones` text COLLATE utf8mb4_unicode_ci,
  `vRutaImagen` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `bPermitePrestamo` tinyint(1) NOT NULL DEFAULT '1',
  `eDisponibilidad` enum('DISPONIBLE','PRESTADO','NO_DISPONIBLE') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'DISPONIBLE',
  `bActivo` tinyint(1) NOT NULL DEFAULT '1',
  `dtFechaRegistro` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `dtFechaActualizacion` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`idUnidadInventario`),
  UNIQUE KEY `uq_numero_inventario` (`vNumeroInventario`),
  KEY `fk_unidad_articulo` (`idArticulo`),
  KEY `fk_unidad_ubicacion` (`idUbicacion`),
  KEY `fk_unidad_responsable` (`idResponsable`),
  KEY `fk_unidad_estado` (`idEstadoFisico`),
  KEY `idx_unidad_disponibilidad` (`eDisponibilidad`)
) ENGINE=InnoDB AUTO_INCREMENT=59 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `tbl_unidades_inventario`
--

INSERT INTO `tbl_unidades_inventario` (`idUnidadInventario`, `idArticulo`, `idUbicacion`, `idResponsable`, `idEstadoFisico`, `vNumeroSerie`, `vNumeroInventario`, `vNumeroResguardo`, `vObservaciones`, `vRutaImagen`, `bPermitePrestamo`, `eDisponibilidad`, `bActivo`, `dtFechaRegistro`, `dtFechaActualizacion`) VALUES
(1, 1, 2, 3, 1, NULL, NULL, NULL, 'CABLE FALLA', NULL, 0, 'DISPONIBLE', 1, '2026-10-19 15:24:46', '2026-10-19 15:24:46'),
(2, 2, 3, 3, 1, 'VPL-DX140', NULL, NULL, 'SE APAGA EL PROYECTOR, CABLE FALLA', NULL, 0, 'DISPONIBLE', 1, '2026-10-19 15:24:46', '2026-10-19 15:24:46'),
(3, 2, 4, 3, 1, 'VPL-DX140', NULL, NULL, 'CABLE FALLA', NULL, 0, 'DISPONIBLE', 1, '2026-10-19 15:24:46', '2026-10-19 15:24:46'),
(4, 3, 1, 3, 1, 'H842A', NULL, NULL, 'CABLE FALLA', NULL, 0, 'DISPONIBLE', 1, '2026-10-19 15:24:46', '2026-10-19 15:24:46'),
(5, 3, 6, 3, 1, 'H981A', NULL, NULL, 'CABLE FALLA', NULL, 0, 'DISPONIBLE', 1, '2026-10-19 15:24:46', '2026-10-19 15:24:46'),
(6, 3, 5, 3, 1, NULL, NULL, NULL, 'Sin observaciones', NULL, 0, 'DISPONIBLE', 1, '2026-10-19 15:24:46', '2026-10-19 15:24:46'),
(7, 4, 6, 2, 1, 'LPCV21URM', NULL, NULL, 'UN RAG', NULL, 0, 'DISPONIBLE', 1, '2026-10-19 15:24:46', '2026-10-19 15:24:46'),
(8, 5, 6, 2, 1, 'LPCV21URM', NULL, NULL, 'Sin observaciones', NULL, 0, 'DISPONIBLE', 1, '2026-10-19 15:24:47', '2026-10-19 15:24:47'),
(9, 6, 6, 2, 1, NULL, NULL, NULL, 'Sin observaciones', NULL, 0, 'DISPONIBLE', 1, '2026-10-19 15:24:47', '2026-10-19 15:24:47'),
(10, 7, 6, 2, 1, NULL, NULL, NULL, 'Sin observaciones', NULL, 0, 'DISPONIBLE', 1, '2026-10-19 15:24:47', '2026-10-19 15:24:47'),
(11, 8, 6, 2, 1, NULL, NULL, NULL, 'Sin observaciones', NULL, 0, 'DISPONIBLE', 1, '2026-10-19 15:24:47', '2026-10-19 15:24:47'),
(12, 9, 6, 2, 1, NULL, NULL, NULL, 'Sin observaciones', NULL, 0, 'DISPONIBLE', 1, '2026-10-19 15:24:47', '2026-10-19 15:24:47'),
(13, 10, 6, 2, 1, NULL, NULL, NULL, 'Sin observaciones', NULL, 0, 'DISPONIBLE', 1, '2026-10-19 15:24:47', '2026-10-19 15:24:47'),
(14, 11, 6, 2, 1, 'R1', 'FTX1828ALUJ', NULL, 'Sin observaciones', NULL, 0, 'DISPONIBLE', 1, '2026-10-19 15:24:47', '2026-10-19 15:24:47'),
(15, 11, 6, 2, 1, 'R1', 'FTX1828ALUT', NULL, 'Sin observaciones', NULL, 0, 'DISPONIBLE', 1, '2026-10-19 15:24:47', '2026-10-19 15:24:47'),
(16, 11, 6, 2, 1, 'R1', 'FTX1828ALUL', NULL, 'Sin observaciones', NULL, 0, 'DISPONIBLE', 1, '2026-10-19 15:24:47', '2026-10-19 15:24:47'),
(17, 11, 6, 2, 1, 'R2', 'FTX1828ALV4', NULL, 'Sin observaciones', NULL, 0, 'DISPONIBLE', 1, '2026-10-19 15:24:47', '2026-10-19 15:24:47'),
(18, 11, 6, 2, 1, 'R2', 'FTX1828ALV6', NULL, 'Sin observaciones', NULL, 0, 'DISPONIBLE', 1, '2026-10-19 15:24:47', '2026-10-19 15:24:47'),
(19, 11, 6, 2, 1, 'R2', 'FTX1828ALUK', NULL, 'Sin observaciones', NULL, 0, 'DISPONIBLE', 1, '2026-10-19 15:24:47', '2026-10-19 15:24:47'),
(20, 11, 6, 2, 1, 'R3', 'FTX1749AN58', NULL, 'Sin observaciones', NULL, 0, 'DISPONIBLE', 1, '2026-10-19 15:24:47', '2026-10-19 15:24:47'),
(21, 11, 6, 2, 1, 'R3', 'FTX1828ALV3', NULL, 'Sin observaciones', NULL, 0, 'DISPONIBLE', 1, '2026-10-19 15:24:47', '2026-10-19 15:24:47'),
(22, 11, 6, 2, 1, 'R3', 'FTX1828ALUN', NULL, 'Sin observaciones', NULL, 0, 'DISPONIBLE', 1, '2026-10-19 15:24:47', '2026-10-19 15:24:47'),
(23, 11, 6, 2, 1, 'R4', 'FTX1828ALV7', NULL, 'Sin observaciones', NULL, 0, 'DISPONIBLE', 1, '2026-10-19 15:24:47', '2026-10-19 15:24:47'),
(24, 11, 6, 2, 1, 'R4', 'FTX1828ALUR', NULL, 'Sin observaciones', NULL, 0, 'DISPONIBLE', 1, '2026-10-19 15:24:47', '2026-10-19 15:24:47'),
(25, 11, 6, 2, 1, 'R4', 'FTX1828ALUZ', NULL, 'Sin observaciones', NULL, 0, 'DISPONIBLE', 1, '2026-10-19 15:24:47', '2026-10-19 15:24:47'),
(26, 11, 6, 2, 1, 'R5', 'FTX1828ALUX', NULL, 'Sin observaciones', NULL, 0, 'DISPONIBLE', 1, '2026-10-19 15:24:47', '2026-10-19 15:24:47'),
(27, 11, 6, 2, 1, 'R5', 'FTX1828ALV1', NULL, 'Sin observaciones', NULL, 0, 'DISPONIBLE', 1, '2026-10-19 15:24:47', '2026-10-19 15:24:47'),
(28, 11, 6, 2, 1, 'R5', 'FTX1828ALUV', NULL, 'Sin observaciones', NULL, 0, 'DISPONIBLE', 1, '2026-10-19 15:24:47', '2026-10-19 15:24:47'),
(29, 11, 6, 2, 1, 'R6', 'FTX1844AHAM', NULL, 'Sin observaciones', NULL, 0, 'DISPONIBLE', 1, '2026-10-19 15:24:47', '2026-10-19 15:24:47'),
(30, 11, 6, 2, 1, 'R6', 'FTX1844AHAA', NULL, 'Sin observaciones', NULL, 0, 'DISPONIBLE', 1, '2026-10-19 15:24:47', '2026-10-19 15:24:47'),
(31, 11, 6, 2, 1, 'R6', 'FTX1844AHAL', NULL, 'Sin observaciones', NULL, 0, 'DISPONIBLE', 1, '2026-10-19 15:24:47', '2026-10-19 15:24:47'),
(32, 11, 6, 2, 1, 'R7', 'FJC1903A364', NULL, 'Sin observaciones', NULL, 0, 'DISPONIBLE', 1, '2026-10-19 15:24:47', '2026-10-19 15:24:47'),
(33, 11, 6, 2, 1, 'R7', 'FTX1844AHAF', NULL, 'Sin observaciones', NULL, 0, 'DISPONIBLE', 1, '2026-10-19 15:24:47', '2026-10-19 15:24:47'),
(34, 11, 6, 2, 1, 'R7', 'FTX1850AKVD', NULL, 'Sin observaciones', NULL, 0, 'DISPONIBLE', 1, '2026-10-19 15:24:47', '2026-10-19 15:24:47'),
(35, 11, 6, 2, 1, NULL, NULL, NULL, NULL, NULL, 0, 'DISPONIBLE', 1, '2026-10-19 15:24:47', '2026-10-19 15:24:47'),
(36, 12, 6, 2, 1, 'R1', 'FOC1825Z148', NULL, 'Sin observaciones', NULL, 0, 'DISPONIBLE', 1, '2026-10-19 15:24:47', '2026-10-19 15:24:47'),
(37, 12, 6, 2, 1, 'R1', 'FOC1825Z17F', NULL, 'Sin observaciones', NULL, 0, 'DISPONIBLE', 1, '2026-10-19 15:24:47', '2026-10-19 15:24:47'),
(38, 12, 6, 2, 1, 'R2', 'FOC1825Z0WP', NULL, 'Sin observaciones', NULL, 0, 'DISPONIBLE', 1, '2026-10-19 15:24:47', '2026-10-19 15:24:47'),
(39, 12, 6, 2, 1, 'R2', 'FOC1825Z13K', NULL, 'Sin observaciones', NULL, 0, 'DISPONIBLE', 1, '2026-10-19 15:24:47', '2026-10-19 15:24:47'),
(40, 12, 6, 2, 1, 'R2', 'FOC1825Z175', NULL, 'Sin observaciones', NULL, 0, 'DISPONIBLE', 1, '2026-10-19 15:24:47', '2026-10-19 15:24:47'),
(41, 12, 6, 2, 1, 'R3', 'FOC1825Z157', NULL, 'Sin observaciones', NULL, 0, 'DISPONIBLE', 1, '2026-10-19 15:24:47', '2026-10-19 15:24:47'),
(42, 12, 6, 2, 1, 'R3', 'FOC1825Z17K', NULL, 'Sin observaciones', NULL, 0, 'DISPONIBLE', 1, '2026-10-19 15:24:47', '2026-10-19 15:24:47'),
(43, 12, 6, 2, 1, 'R3', 'FOC1822Y1CE', NULL, 'Sin observaciones', NULL, 0, 'DISPONIBLE', 1, '2026-10-19 15:24:47', '2026-10-19 15:24:47'),
(44, 12, 6, 2, 1, 'R4', NULL, NULL, 'Sin observaciones', NULL, 0, 'DISPONIBLE', 1, '2026-10-19 15:24:47', '2026-10-19 15:24:47'),
(45, 12, 6, 2, 1, 'R5', 'FOC1145X1DZ', NULL, 'Sin observaciones', NULL, 0, 'DISPONIBLE', 1, '2026-10-19 15:24:47', '2026-10-19 15:24:47'),
(46, 12, 6, 2, 1, 'R5', 'FOC1145W0FX', NULL, 'Sin observaciones', NULL, 0, 'DISPONIBLE', 1, '2026-10-19 15:24:47', '2026-10-19 15:24:47'),
(47, 12, 6, 2, 1, 'R6', NULL, NULL, 'Sin observaciones', NULL, 0, 'DISPONIBLE', 1, '2026-10-19 15:24:47', '2026-10-19 15:24:47'),
(48, 12, 6, 2, 1, 'R6', 'fcq1742y5kj', NULL, 'Sin observaciones', NULL, 0, 'DISPONIBLE', 1, '2026-10-19 15:24:47', '2026-10-19 15:24:47'),
(49, 12, 6, 2, 1, 'R7', 'foc1848y212', NULL, 'Sin observaciones', NULL, 0, 'DISPONIBLE', 1, '2026-10-19 15:24:47', '2026-10-19 15:24:47'),
(50, 12, 6, 2, 1, 'R7', 'foc1848y1kt', NULL, 'Sin observaciones', NULL, 0, 'DISPONIBLE', 1, '2026-10-19 15:24:47', '2026-10-19 15:24:47'),
(51, 12, 6, 2, 1, 'R7', 'foc1848y1zb', NULL, 'Sin observaciones', NULL, 0, 'DISPONIBLE', 1, '2026-10-19 15:24:47', '2026-10-19 15:24:47'),
(52, 12, 6, 2, 1, NULL, NULL, NULL, 'Sin observaciones', NULL, 0, 'DISPONIBLE', 1, '2026-10-19 15:24:47', '2026-10-19 15:24:47'),
(53, 13, 6, 2, 1, NULL, NULL, NULL, 'Sin observaciones', NULL, 0, 'DISPONIBLE', 1, '2026-10-19 15:24:47', '2026-10-19 15:24:47'),
(54, 14, 6, 2, 1, NULL, NULL, NULL, 'Sin observaciones', NULL, 0, 'DISPONIBLE', 1, '2026-10-19 15:24:47', '2026-10-19 15:24:47'),
(55, 15, 6, 2, 1, NULL, NULL, NULL, 'Sin observaciones', NULL, 1, 'DISPONIBLE', 1, '2026-10-19 15:24:47', '2026-10-19 15:24:47'),
(56, 16, 6, 2, 1, NULL, NULL, NULL, 'Sin observaciones', NULL, 0, 'DISPONIBLE', 1, '2026-10-19 15:24:47', '2026-10-19 15:24:47'),
(57, 17, 6, 2, 1, NULL, NULL, NULL, 'Sin observaciones', NULL, 0, 'DISPONIBLE', 1, '2026-10-19 15:24:47', '2026-10-19 15:24:47'),
(58, 18, 6, 2, 1, NULL, NULL, NULL, 'Sin observaciones', NULL, 0, 'DISPONIBLE', 1, '2026-10-19 15:24:47', '2026-10-19 15:24:47');

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `tbl_imagenes_inventario`
--
ALTER TABLE `tbl_imagenes_inventario`
  ADD CONSTRAINT `fk_imagen_unidad` FOREIGN KEY (`idUnidadInventario`) REFERENCES `tbl_unidades_inventario` (`idUnidadInventario`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Filtros para la tabla `tbl_prestamos`
--
ALTER TABLE `tbl_prestamos`
  ADD CONSTRAINT `fk_prestamo_unidad` FOREIGN KEY (`idUnidadInventario`) REFERENCES `tbl_unidades_inventario` (`idUnidadInventario`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Filtros para la tabla `tbl_reportes_dano`
--
ALTER TABLE `tbl_reportes_dano`
  ADD CONSTRAINT `fk_reporte_unidad` FOREIGN KEY (`idUnidadInventario`) REFERENCES `tbl_unidades_inventario` (`idUnidadInventario`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Filtros para la tabla `tbl_responsables`
--
ALTER TABLE `tbl_responsables`
  ADD CONSTRAINT `fk_responsable_persona` FOREIGN KEY (`idPersona`) REFERENCES `tbl_personas` (`idPersona`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Filtros para la tabla `tbl_unidades_inventario`
--
ALTER TABLE `tbl_unidades_inventario`
  ADD CONSTRAINT `fk_unidad_articulo` FOREIGN KEY (`idArticulo`) REFERENCES `tbl_articulos` (`idArticulo`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_unidad_estado` FOREIGN KEY (`idEstadoFisico`) REFERENCES `tbl_estados_fisicos` (`idEstadoFisico`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_unidad_responsable` FOREIGN KEY (`idResponsable`) REFERENCES `tbl_responsables` (`idResponsable`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_unidad_ubicacion` FOREIGN KEY (`idUbicacion`) REFERENCES `tbl_ubicaciones` (`idUbicacion`) ON DELETE SET NULL ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

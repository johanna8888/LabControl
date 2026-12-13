<?php
/**
 * Alta de ubicaciones (AJAX). Se usa desde "Ubicaciones" y desde el alta
 * rápida del formulario de artículos.
 */
require_once dirname(__DIR__, 2) . '/includes/config.php';
require_once dirname(__DIR__, 2) . '/includes/conexion.php';
require_once dirname(__DIR__, 2) . '/includes/funciones.php';
require_once dirname(__DIR__, 2) . '/includes/autenticacion.php';
require_once dirname(__DIR__, 2) . '/includes/ubicaciones.php';

exigirAutenticacion();

responderGuardadoUbicacion($conexion, null);

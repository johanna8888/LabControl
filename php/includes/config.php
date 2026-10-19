<?php
/**
 * Configuración general del proyecto.
 * Calcula automáticamente la ruta web del proyecto para que CSS, JS y enlaces
 * funcionen aunque el sistema esté dentro de otra carpeta en WAMP/XAMPP.
 */

$scriptActual = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
$posicionPhp = strpos($scriptActual, '/php/');

if ($posicionPhp !== false) {
    $rutaBaseWeb = substr($scriptActual, 0, $posicionPhp);
} else {
    $rutaBaseWeb = rtrim(dirname($scriptActual), '/');
}

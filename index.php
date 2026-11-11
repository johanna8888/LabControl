<?php
/**
 * Puerta de entrada principal de LabControl.
 *
 * Abrir siempre:
 *   http://localhost/LabControl/
 *
 * Si no existe una sesión válida -> login.
 * Si ya inició sesión -> panel principal.
 */

require_once __DIR__ . '/php/includes/config.php';
require_once __DIR__ . '/php/includes/funciones.php';
require_once __DIR__ . '/php/includes/autenticacion.php';

if (usuarioAutenticado()) {
    header('Location: ' . construirUrl('php/index.php'));
    exit;
}

header('Location: ' . construirUrl('php/login.php'));
exit;

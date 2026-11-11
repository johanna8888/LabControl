<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/funciones.php';
require_once __DIR__ . '/includes/autenticacion.php';

cerrarSesionLabControl();

header('Location: ' . construirUrl('php/login.php'));
exit;

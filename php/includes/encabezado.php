<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/funciones.php';

$mensaje = trim($_GET['mensaje'] ?? '');
$tipoMensaje = ($_GET['tipo'] ?? '') === 'error' ? 'error' : 'exito';

/* Indica si la página se está mostrando dentro de una ventana emergente. */
$esModoPopup = ($_GET['popup'] ?? '') === '1';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LabControl</title>
    <link rel="stylesheet" href="<?= escaparTexto(construirUrl('css/estilos.css')) ?>">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body class="<?= $esModoPopup ? 'modo-popup' : '' ?>">
<?php if (!$esModoPopup): ?>
<header class="barra-superior">
    <div class="barra-contenido">
        <a class="marca" href="<?= escaparTexto(construirUrl('php/index.php')) ?>">LABCONTROL</a>

        <nav class="menu-principal">
            <a class="<?= str_contains($_SERVER['REQUEST_URI'] ?? '', '/php/index.php') ? 'activo' : '' ?>" href="<?= escaparTexto(construirUrl('php/index.php')) ?>">Inicio</a>
            <a class="<?= str_contains($_SERVER['REQUEST_URI'] ?? '', '/inventario/') ? 'activo' : '' ?>" href="<?= escaparTexto(construirUrl('php/modulos/inventario/completo.php')) ?>">Inventario</a>
            <a class="<?= str_contains($_SERVER['REQUEST_URI'] ?? '', '/prestamos/') && !str_contains($_SERVER['REQUEST_URI'] ?? '', 'uso.php') ? 'activo' : '' ?>" href="<?= escaparTexto(construirUrl('php/modulos/prestamos/index.php')) ?>">Préstamos</a>
            <a class="<?= str_contains($_SERVER['REQUEST_URI'] ?? '', '/danos/') ? 'activo' : '' ?>" href="<?= escaparTexto(construirUrl('php/modulos/danos/index.php')) ?>">Daños</a>
            <a href="<?= escaparTexto(construirUrl('php/modulos/prestamos/uso.php')) ?>">Uso de equipos</a>
        </nav>
    </div>
</header>
<?php endif; ?>

<main class="contenedor">
<?php if ($mensaje !== ''): ?>
    <div id="mensajeSistema" class="mensaje <?= $tipoMensaje === 'error' ? 'mensaje-error' : 'mensaje-exito' ?>" data-tipo="<?= escaparTexto($tipoMensaje) ?>" data-mensaje="<?= escaparTexto($mensaje) ?>">
        <?= escaparTexto($mensaje) ?>
    </div>
<?php endif; ?>

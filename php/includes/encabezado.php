<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/funciones.php';
require_once __DIR__ . '/autenticacion.php';
require_once __DIR__ . '/ubicaciones.php';

exigirAutenticacion();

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
    <meta name="csrf-token" content="<?= escaparTexto(obtenerTokenCsrf()) ?>">
    <title>LabControl</title>
    <link rel="stylesheet" href="<?= escaparTexto(construirUrl('css/estilos.css')) ?>">
    <link rel="stylesheet" href="<?= escaparTexto(construirUrl('css/inicio-inventario.css')) ?>">
    <link rel="stylesheet" href="<?= escaparTexto(construirUrl('css/prestamos.css')) ?>">
    <link rel="stylesheet" href="<?= escaparTexto(construirUrl('css/danos.css')) ?>">
    <link rel="stylesheet" href="<?= escaparTexto(construirUrl('css/popups.css')) ?>">
    <link rel="stylesheet" href="<?= escaparTexto(construirUrl('css/inventario.css')) ?>">
    <link rel="stylesheet" href="<?= escaparTexto(construirUrl('css/reportes.css')) ?>">
    <link rel="stylesheet" href="<?= escaparTexto(construirUrl('css/autenticacion.css')) ?>">
    <link rel="stylesheet" href="<?= escaparTexto(construirUrl('css/ajustes.css')) ?>">
    <link rel="stylesheet" href="<?= escaparTexto(construirUrl('css/navegacion.css')) ?>">
    <link rel="stylesheet" href="<?= escaparTexto(construirUrl('css/ubicaciones.css')) ?>">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body class="<?= $esModoPopup ? 'modo-popup' : '' ?>">
<?php if (!$esModoPopup): ?>
<header class="barra-superior" id="barraPrincipal">
    <?php $usuarioSesion = datosUsuarioSesion(); ?>

    <div class="barra-contenido barra-contenido-redisenada">
        <div class="barra-zona-marca">
            <button
                type="button"
                class="boton-menu-lateral"
                id="botonMenuLateral"
                aria-label="Abrir o cerrar menú"
                title="Abrir o cerrar menú"
            >
                ☰
            </button>

            <a class="marca" href="<?= escaparTexto(construirUrl('php/index.php')) ?>">
                LABCONTROL
            </a>
        </div>

        <div class="barra-zona-navegacion" id="contenedorMenuPrincipal">
            <nav class="menu-principal">
            <a class="<?= str_contains($_SERVER['REQUEST_URI'] ?? '', '/php/index.php') ? 'activo' : '' ?>"
               href="<?= escaparTexto(construirUrl('php/index.php')) ?>">Inicio</a>

            <a class="<?= str_contains($_SERVER['REQUEST_URI'] ?? '', '/inventario/completo.php')
                || str_contains($_SERVER['REQUEST_URI'] ?? '', '/inventario/contable.php')
                || str_contains($_SERVER['REQUEST_URI'] ?? '', '/inventario/no_contable.php')
                ? 'activo' : '' ?>"
               href="<?= escaparTexto(construirUrl('php/modulos/inventario/completo.php')) ?>">Inventario</a>

            <a class="<?= str_contains($_SERVER['REQUEST_URI'] ?? '', '/inventario/formulario.php') ? 'activo' : '' ?>"
               href="<?= escaparTexto(construirUrl('php/modulos/inventario/formulario.php')) ?>">Agregar artículo</a>

            <a class="<?= str_contains($_SERVER['REQUEST_URI'] ?? '', '/inventario/ubicaciones.php')
                || str_contains($_SERVER['REQUEST_URI'] ?? '', '/inventario/contenido_ubicacion.php')
                || str_contains($_SERVER['REQUEST_URI'] ?? '', '/inventario/historial_movimientos.php')
                || str_contains($_SERVER['REQUEST_URI'] ?? '', '/inventario/escanear_qr.php')
                || str_contains($_SERVER['REQUEST_URI'] ?? '', '/inventario/trasladar.php')
                ? 'activo' : '' ?>"
               href="<?= escaparTexto(construirUrl('php/modulos/inventario/ubicaciones.php')) ?>">Ubicaciones</a>

            <a class="<?= str_contains($_SERVER['REQUEST_URI'] ?? '', '/inventario/responsables.php') ? 'activo' : '' ?>"
               href="<?= escaparTexto(construirUrl('php/modulos/inventario/responsables.php')) ?>">Responsables</a>

            <a class="<?= str_contains($_SERVER['REQUEST_URI'] ?? '', '/prestamos/')
                && !str_contains($_SERVER['REQUEST_URI'] ?? '', 'uso.php')
                ? 'activo' : '' ?>"
               href="<?= escaparTexto(construirUrl('php/modulos/prestamos/index.php')) ?>">Préstamos</a>

            <a class="<?= str_contains($_SERVER['REQUEST_URI'] ?? '', '/danos/') ? 'activo' : '' ?>"
               href="<?= escaparTexto(construirUrl('php/modulos/danos/index.php')) ?>">Daños</a>

            <a class="<?= str_contains($_SERVER['REQUEST_URI'] ?? '', '/prestamos/uso.php') ? 'activo' : '' ?>"
               href="<?= escaparTexto(construirUrl('php/modulos/prestamos/uso.php')) ?>">Uso de equipos</a>

            <a class="<?= str_contains($_SERVER['REQUEST_URI'] ?? '', '/reportes/') ? 'activo' : '' ?>"
               href="<?= escaparTexto(construirUrl('php/modulos/reportes/index.php')) ?>">Reportes</a>
        </nav>
        </div>

        <div class="barra-zona-usuario">
            <div class="perfil-usuario-menu">
                <button
                    type="button"
                    class="perfil-usuario-boton"
                    id="perfilUsuarioBoton"
                    aria-expanded="false"
                    aria-controls="perfilUsuarioPanel"
                >
                    <span class="usuario-sesion-avatar" aria-hidden="true">
                        <?= strtoupper(substr($usuarioSesion['nombre'] ?: $usuarioSesion['usuario'], 0, 1)) ?>
                    </span>

                    <span class="perfil-usuario-texto">
                        <strong><?= escaparTexto($usuarioSesion['nombre'] ?: $usuarioSesion['usuario']) ?></strong>
                        <small><?= escaparTexto($usuarioSesion['rol'] ?: 'Usuario') ?></small>
                    </span>

                    <span class="perfil-usuario-flecha">▾</span>
                </button>

                <div
                    class="perfil-usuario-panel"
                    id="perfilUsuarioPanel"
                    hidden
                >
                    <div class="perfil-panel-cabecera">
                        <div class="perfil-avatar-profesional" aria-hidden="true">
                            <span><?= strtoupper(substr($usuarioSesion['nombre'] ?: $usuarioSesion['usuario'], 0, 1)) ?></span>
                        </div>

                        <div class="perfil-panel-identidad">
                            <strong><?= escaparTexto($usuarioSesion['nombre'] ?: $usuarioSesion['usuario']) ?></strong>
                            <span class="perfil-rol-badge"><?= escaparTexto($usuarioSesion['rol'] ?: 'Usuario') ?></span>
                        </div>
                    </div>

                    <div class="perfil-panel-seccion">
                        <span class="perfil-panel-etiqueta">Diseño del menú</span>

                        <div class="selector-orientacion-profesional" role="group" aria-label="Orientación del menú">
                            <button
                                type="button"
                                class="orientacion-opcion"
                                data-menu-orientacion="horizontal"
                            >
                                <span class="orientacion-icono orientacion-horizontal" aria-hidden="true"></span>
                                Horizontal
                            </button>

                            <button
                                type="button"
                                class="orientacion-opcion"
                                data-menu-orientacion="vertical"
                            >
                                <span class="orientacion-icono orientacion-vertical" aria-hidden="true"></span>
                                Vertical
                            </button>
                        </div>
                    </div>

                    <div class="perfil-panel-pie">
                        <a
                            class="perfil-panel-cerrar"
                            href="<?= escaparTexto(construirUrl('php/logout.php')) ?>"
                        >
                            <span aria-hidden="true">↪</span>
                            Cerrar sesión
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</header>
<?php endif; ?>

<main class="contenedor">
<?php if ($mensaje !== ''): ?>
    <div id="mensajeSistema" class="mensaje <?= $tipoMensaje === 'error' ? 'mensaje-error' : 'mensaje-exito' ?>" data-tipo="<?= escaparTexto($tipoMensaje) ?>" data-mensaje="<?= escaparTexto($mensaje) ?>">
        <?= escaparTexto($mensaje) ?>
    </div>
<?php endif; ?>
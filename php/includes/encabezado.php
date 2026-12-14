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
    <link rel="stylesheet" href="<?= escaparTexto(urlRecurso('css/estilos.css')) ?>">
    <link rel="stylesheet" href="<?= escaparTexto(urlRecurso('css/inicio-inventario.css')) ?>">
    <link rel="stylesheet" href="<?= escaparTexto(urlRecurso('css/prestamos.css')) ?>">
    <link rel="stylesheet" href="<?= escaparTexto(urlRecurso('css/danos.css')) ?>">
    <link rel="stylesheet" href="<?= escaparTexto(urlRecurso('css/popups.css')) ?>">
    <link rel="stylesheet" href="<?= escaparTexto(urlRecurso('css/inventario.css')) ?>">
    <link rel="stylesheet" href="<?= escaparTexto(urlRecurso('css/reportes.css')) ?>">
    <link rel="stylesheet" href="<?= escaparTexto(urlRecurso('css/autenticacion.css')) ?>">
    <link rel="stylesheet" href="<?= escaparTexto(urlRecurso('css/ajustes.css')) ?>">
    <link rel="stylesheet" href="<?= escaparTexto(urlRecurso('css/navegacion.css')) ?>">
    <link rel="stylesheet" href="<?= escaparTexto(urlRecurso('css/ubicaciones.css')) ?>">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body class="<?= $esModoPopup ? 'modo-popup' : '' ?>">
<?php if (!$esModoPopup): ?>
<script src="<?= escaparTexto(urlRecurso('js/disposicion-inicial.js')) ?>"></script>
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
               href="<?= escaparTexto(construirUrl('php/index.php')) ?>" title="Inicio" aria-label="Inicio"><svg class="menu-icono" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 10l9-7 9 7v11h-6v-7H9v7H3z"/></svg><span class="menu-etiqueta">Inicio</span></a>

            <a class="<?= str_contains($_SERVER['REQUEST_URI'] ?? '', '/inventario/completo.php')
                || str_contains($_SERVER['REQUEST_URI'] ?? '', '/inventario/contable.php')
                || str_contains($_SERVER['REQUEST_URI'] ?? '', '/inventario/no_contable.php')
                ? 'activo' : '' ?>"
               href="<?= escaparTexto(construirUrl('php/modulos/inventario/completo.php')) ?>" title="Inventario" aria-label="Inventario"><svg class="menu-icono" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 5h18v15H3z M3 9h18 M9 13h6"/></svg><span class="menu-etiqueta">Inventario</span></a>

            <a class="<?= str_contains($_SERVER['REQUEST_URI'] ?? '', '/inventario/formulario.php') ? 'activo' : '' ?>"
               href="<?= escaparTexto(construirUrl('php/modulos/inventario/formulario.php')) ?>" title="Agregar artículo" aria-label="Agregar artículo"><svg class="menu-icono" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14 M5 12h14"/></svg><span class="menu-etiqueta">Agregar artículo</span></a>

            <a class="<?= str_contains($_SERVER['REQUEST_URI'] ?? '', '/inventario/ubicaciones.php')
                || str_contains($_SERVER['REQUEST_URI'] ?? '', '/inventario/contenido_ubicacion.php')
                || str_contains($_SERVER['REQUEST_URI'] ?? '', '/inventario/historial_movimientos.php')
                || str_contains($_SERVER['REQUEST_URI'] ?? '', '/inventario/escanear_qr.php')
                || str_contains($_SERVER['REQUEST_URI'] ?? '', '/inventario/trasladar.php')
                ? 'activo' : '' ?>"
               href="<?= escaparTexto(construirUrl('php/modulos/inventario/ubicaciones.php')) ?>" title="Ubicaciones" aria-label="Ubicaciones"><svg class="menu-icono" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-7 8-13a8 8 0 0 0-16 0c0 6 8 13 8 13z M12 6a3 3 0 1 0 0 6 3 3 0 0 0 0-6"/></svg><span class="menu-etiqueta">Ubicaciones</span></a>

            <a class="<?= str_contains($_SERVER['REQUEST_URI'] ?? '', '/inventario/responsables.php') ? 'activo' : '' ?>"
               href="<?= escaparTexto(construirUrl('php/modulos/inventario/responsables.php')) ?>" title="Responsables" aria-label="Responsables"><svg class="menu-icono" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-3a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v3 M10 3a4 4 0 1 0 0 8 4 4 0 0 0 0-8 M17 14a4 4 0 0 1 3 4v3"/></svg><span class="menu-etiqueta">Responsables</span></a>

            <a class="<?= str_contains($_SERVER['REQUEST_URI'] ?? '', '/prestamos/')
                && !str_contains($_SERVER['REQUEST_URI'] ?? '', 'uso.php')
                ? 'activo' : '' ?>"
               href="<?= escaparTexto(construirUrl('php/modulos/prestamos/index.php')) ?>" title="Préstamos" aria-label="Préstamos"><svg class="menu-icono" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 7h18 M16 2l5 5-5 5 M21 17H3 M8 12l-5 5 5 5"/></svg><span class="menu-etiqueta">Préstamos</span></a>

            <a class="<?= str_contains($_SERVER['REQUEST_URI'] ?? '', '/danos/') ? 'activo' : '' ?>"
               href="<?= escaparTexto(construirUrl('php/modulos/danos/index.php')) ?>" title="Daños" aria-label="Daños"><svg class="menu-icono" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3 2 21h20z M12 9v5 M12 17h.01"/></svg><span class="menu-etiqueta">Daños</span></a>

            <a class="<?= str_contains($_SERVER['REQUEST_URI'] ?? '', '/prestamos/uso.php') ? 'activo' : '' ?>"
               href="<?= escaparTexto(construirUrl('php/modulos/prestamos/uso.php')) ?>" title="Uso de equipos" aria-label="Uso de equipos"><svg class="menu-icono" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 4h18v13H3z M12 17v4 M8 21h8"/></svg><span class="menu-etiqueta">Uso de equipos</span></a>

            <a class="<?= str_contains($_SERVER['REQUEST_URI'] ?? '', '/reportes/') ? 'activo' : '' ?>"
               href="<?= escaparTexto(construirUrl('php/modulos/reportes/index.php')) ?>" title="Reportes" aria-label="Reportes"><svg class="menu-icono" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 3h16v18H4z M8 16v-3 M12 16V8 M16 16v-5"/></svg><span class="menu-etiqueta">Reportes</span></a>
        </nav>
        </div>

        <div class="barra-zona-usuario">
            <div class="perfil-usuario-menu">
                <button
                    type="button"
                    class="perfil-usuario-boton"
                    id="perfilUsuarioBoton"
                    aria-label="Perfil de usuario y administrador"
                    title="Perfil de usuario"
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
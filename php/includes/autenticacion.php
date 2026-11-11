<?php
/**
 * Funciones de autenticación de LabControl.
 */

if (session_status() !== PHP_SESSION_ACTIVE) {
    /*
     * Sesión exclusiva de LabControl.
     * Evita reutilizar una sesión PHP de otra copia/version del sistema.
     */
    session_name('LABCONTROLSESSID');

    $rutaCookie = !empty($rutaBaseWeb)
        ? rtrim($rutaBaseWeb, '/') . '/'
        : '/';

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => $rutaCookie,
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax'
    ]);

    session_start();

    /*
     * Versión de sesión de esta instalación.
     * Si cambias el sistema y quieres invalidar sesiones anteriores,
     * basta con cambiar este valor.
     */
    $versionSesionLabControl = 'LOGIN_V2_2026_11_11';

    if (
        isset($_SESSION['labcontrol_version'])
        && $_SESSION['labcontrol_version'] !== $versionSesionLabControl
    ) {
        $_SESSION = [];
        session_regenerate_id(true);
    }

    if (!isset($_SESSION['labcontrol_version'])) {
        $_SESSION['labcontrol_version'] = $versionSesionLabControl;
    }
}

function usuarioAutenticado(): bool
{
    $versionEsperada = 'LOGIN_V2_2026_11_11';

    return isset($_SESSION['usuario_id'])
        && (int)$_SESSION['usuario_id'] > 0
        && isset($_SESSION['labcontrol_version'])
        && $_SESSION['labcontrol_version'] === $versionEsperada;
}

function exigirAutenticacion(): void
{
    if (usuarioAutenticado()) {
        return;
    }

    $rutaActual = $_SERVER['REQUEST_URI'] ?? '';
    $destino = construirUrl('php/login.php');

    if ($rutaActual !== '') {
        $destino .= '?redir=' . urlencode($rutaActual);
    }

    header('Location: ' . $destino);
    exit;
}

function datosUsuarioSesion(): array
{
    return [
        'id' => (int)($_SESSION['usuario_id'] ?? 0),
        'usuario' => (string)($_SESSION['usuario_nombre'] ?? ''),
        'nombre' => (string)($_SESSION['usuario_nombre_completo'] ?? ''),
        'rol' => (string)($_SESSION['usuario_rol'] ?? '')
    ];
}


function usuarioActualEsAdministrador(): bool
{
    return strtoupper((string)($_SESSION['usuario_rol'] ?? '')) === 'ADMINISTRADOR';
}

function cerrarSesionLabControl(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $parametros = session_get_cookie_params();

        setcookie(
            session_name(),
            '',
            time() - 42000,
            $parametros['path'],
            $parametros['domain'],
            $parametros['secure'],
            $parametros['httponly']
        );
    }

    session_destroy();
}

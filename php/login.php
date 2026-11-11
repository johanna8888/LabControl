<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/conexion.php';
require_once __DIR__ . '/includes/funciones.php';
require_once __DIR__ . '/includes/autenticacion.php';

if (usuarioAutenticado()) {
    redireccionar('php/index.php');
}

$error = '';
$usuarioIngresado = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuarioIngresado = trim((string)($_POST['usuario'] ?? ''));
    $contrasena = (string)($_POST['contrasena'] ?? '');
    $redir = trim((string)($_POST['redir'] ?? ''));

    if ($usuarioIngresado === '' || $contrasena === '') {
        $error = 'Ingresa tu usuario y contraseña.';
    } else {
        $consulta = $conexion->prepare("
            SELECT
                idUsuario,
                vUsuario,
                vNombreCompleto,
                vPasswordHash,
                eRol,
                bActivo
            FROM tbl_usuarios
            WHERE vUsuario = ?
            LIMIT 1
        ");
        $consulta->execute([$usuarioIngresado]);
        $usuario = $consulta->fetch();

        if (
            !$usuario
            || (int)$usuario['bActivo'] !== 1
            || !password_verify($contrasena, $usuario['vPasswordHash'])
        ) {
            $error = 'Usuario o contraseña incorrectos.';
        } else {
            session_regenerate_id(true);

            $_SESSION['usuario_id'] = (int)$usuario['idUsuario'];
            $_SESSION['usuario_nombre'] = $usuario['vUsuario'];
            $_SESSION['usuario_nombre_completo'] = $usuario['vNombreCompleto'];
            $_SESSION['usuario_rol'] = $usuario['eRol'];

            $actualizar = $conexion->prepare("
                UPDATE tbl_usuarios
                SET dtUltimoAcceso = NOW()
                WHERE idUsuario = ?
            ");
            $actualizar->execute([(int)$usuario['idUsuario']]);

            /*
             * Solo permitimos redirecciones internas del mismo sitio.
             */
            if (
                $redir !== ''
                && str_starts_with($redir, '/')
                && !str_starts_with($redir, '//')
            ) {
                header('Location: ' . $redir);
                exit;
            }

            redireccionar('php/index.php');
        }
    }
}

$redir = trim((string)($_GET['redir'] ?? $_POST['redir'] ?? ''));
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar sesión | LabControl</title>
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
</head>
<body class="pagina-login">
    <main class="login-contenedor">
        <section class="login-tarjeta">
            <div class="login-marca">
                <div class="login-logo">LC</div>
                <div>
                    <span>LABCONTROL</span>
                    <small>Control de laboratorio</small>
                </div>
            </div>

            <div class="login-cabecera">
                <p class="hero-etiqueta">Acceso al sistema</p>
                <h1>Iniciar sesión</h1>
                <p>Ingresa tus credenciales para acceder al sistema.</p>
            </div>

            <?php if ($error !== ''): ?>
                <div class="login-error" role="alert">
                    <?= escaparTexto($error) ?>
                </div>
            <?php endif; ?>

            <form method="post" class="login-formulario" autocomplete="on">
                <input type="hidden" name="redir" value="<?= escaparTexto($redir) ?>">

                <div class="campo">
                    <label for="usuarioLogin">Usuario</label>
                    <input
                        id="usuarioLogin"
                        type="text"
                        name="usuario"
                        maxlength="60"
                        autocomplete="username"
                        required
                        autofocus
                        placeholder="Escribe tu usuario"
                        value="<?= escaparTexto($usuarioIngresado) ?>"
                    >
                </div>

                <div class="campo">
                    <label for="contrasenaLogin">Contraseña</label>
                    <div class="campo-contrasena">
                        <input
                            id="contrasenaLogin"
                            type="password"
                            name="contrasena"
                            maxlength="255"
                            autocomplete="current-password"
                            required
                            placeholder="Escribe tu contraseña"
                        >
                        <button
                            type="button"
                            class="mostrar-contrasena"
                            id="mostrarContrasenaLogin"
                            aria-label="Mostrar contraseña"
                        >
                            Mostrar
                        </button>
                    </div>
                </div>

                <button type="submit" class="boton login-boton">
                    Entrar al sistema
                </button>
            </form>
        </section>
    </main>

    <script>
    (() => {
        const boton = document.getElementById('mostrarContrasenaLogin');
        const campo = document.getElementById('contrasenaLogin');

        if (!boton || !campo) return;

        boton.addEventListener('click', () => {
            const mostrar = campo.type === 'password';
            campo.type = mostrar ? 'text' : 'password';
            boton.textContent = mostrar ? 'Ocultar' : 'Mostrar';
            boton.setAttribute(
                'aria-label',
                mostrar ? 'Ocultar contraseña' : 'Mostrar contraseña'
            );
        });
    })();
    </script>
</body>
</html>

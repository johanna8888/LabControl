<?php
/**
 * Crea (o restablece) una cuenta de administrador de LabControl.
 *
 * Solo se ejecuta desde la consola; nunca desde el navegador:
 *   php db/crear_administrador.php
 *
 * Es necesario la primera vez, porque las cuentas solo pueden crearse
 * desde el sistema estando autenticado como administrador.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once dirname(__DIR__) . '/php/includes/conexion.php';

/**
 * Lee un dato desde la consola. Si $oculto es verdadero intenta no
 * mostrar lo que se escribe (Windows no lo permite sin extensiones).
 */
function leerDato(string $pregunta, bool $oculto = false): string
{
    echo $pregunta;

    if ($oculto && DIRECTORY_SEPARATOR === '/') {
        system('stty -echo');
        $valor = trim((string)fgets(STDIN));
        system('stty echo');
        echo PHP_EOL;
        return $valor;
    }

    return trim((string)fgets(STDIN));
}

$usuario = leerDato('Usuario (4 a 60 caracteres: letras, números, punto, guion): ');
if (!preg_match('/^[A-Za-z0-9._-]{4,60}$/', $usuario)) {
    exit("Usuario no válido.\n");
}

$nombre = leerDato('Nombre completo: ');
if (mb_strlen($nombre) < 2 || mb_strlen($nombre) > 150) {
    exit("El nombre debe tener entre 2 y 150 caracteres.\n");
}

$contrasena = leerDato('Contraseña (mínimo 8 caracteres): ', true);
if (strlen($contrasena) < 8) {
    exit("La contraseña debe tener al menos 8 caracteres.\n");
}

$hash = password_hash($contrasena, PASSWORD_DEFAULT);

$consulta = $conexion->prepare('SELECT idUsuario FROM tbl_usuarios WHERE vUsuario = ? LIMIT 1');
$consulta->execute([$usuario]);
$idExistente = $consulta->fetchColumn();

if ($idExistente) {
    $conexion->prepare("
        UPDATE tbl_usuarios
        SET vNombreCompleto = ?, vPasswordHash = ?, eRol = 'ADMINISTRADOR', bActivo = 1
        WHERE idUsuario = ?
    ")->execute([$nombre, $hash, (int)$idExistente]);

    echo "La cuenta {$usuario} fue restablecida y activada.\n";
    exit(0);
}

$conexion->prepare("
    INSERT INTO tbl_usuarios (vUsuario, vNombreCompleto, vPasswordHash, eRol, bActivo)
    VALUES (?, ?, ?, 'ADMINISTRADOR', 1)
")->execute([$usuario, $nombre, $hash]);

echo "Administrador {$usuario} creado correctamente.\n";

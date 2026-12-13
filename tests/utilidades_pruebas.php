<?php
/**
 * Utilidades mínimas para las pruebas de consola de LabControl.
 * No se usa ningún framework: cada prueba informa OK / FALLA.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$GLOBALS['resultadosPruebas'] = ['ok' => 0, 'falla' => 0];

/**
 * Conecta con una base de pruebas. Se niega a usar la base principal.
 */
function conectarBasePruebas(string $nombreBase): PDO
{
    if (!preg_match('/^[A-Za-z0-9_]+_pruebas$/', $nombreBase)) {
        fwrite(STDERR, "Indica una base cuyo nombre termine en _pruebas. Ejemplo: php tests/pruebas_bd.php db_laboratorio_pruebas\n");
        exit(2);
    }

    return new PDO(
        "mysql:host=127.0.0.1;port=3306;dbname={$nombreBase};charset=utf8mb4",
        'root',
        '',
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
}

function comprobar(string $descripcion, bool $resultado, string $detalle = ''): void
{
    $GLOBALS['resultadosPruebas'][$resultado ? 'ok' : 'falla']++;
    echo ($resultado ? '  [OK]    ' : '  [FALLA] ') . $descripcion
        . ($detalle !== '' && !$resultado ? " — {$detalle}" : '') . PHP_EOL;
}

/**
 * Ejecuta una sentencia que DEBE fallar por una restricción.
 */
function esperarError(PDO $pdo, string $descripcion, string $sql): void
{
    try {
        $pdo->exec($sql);
        comprobar($descripcion, false, 'la sentencia se ejecutó sin error');
    } catch (PDOException $e) {
        comprobar($descripcion, true);
    }
}

/**
 * Ejecuta una función que DEBE lanzar una excepción de validación.
 */
function esperarExcepcion(string $descripcion, callable $funcion): void
{
    try {
        $funcion();
        comprobar($descripcion, false, 'no se lanzó ninguna excepción');
    } catch (Throwable $e) {
        comprobar($descripcion . ' → "' . $e->getMessage() . '"', true);
    }
}

function crearUsuarioPrueba(PDO $pdo): int
{
    $pdo->prepare("
        INSERT INTO tbl_usuarios (vUsuario, vNombreCompleto, vPasswordHash, eRol, bActivo)
        VALUES (?, 'Usuario de pruebas automáticas', ?, 'ADMINISTRADOR', 1)
    ")->execute(['prueba_auto_' . bin2hex(random_bytes(3)), password_hash(bin2hex(random_bytes(8)), PASSWORD_DEFAULT)]);

    return (int)$pdo->lastInsertId();
}

function finalizarPruebas(): void
{
    $r = $GLOBALS['resultadosPruebas'];
    echo PHP_EOL . "Resultado: {$r['ok']} correctas, {$r['falla']} con falla." . PHP_EOL;
    exit($r['falla'] > 0 ? 1 : 0);
}

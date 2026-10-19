<?php
/**
 * Conexión única y reutilizable a MySQL mediante PDO.
 */

$servidorBaseDatos = '127.0.0.1';
$puertoBaseDatos = '3306';
$nombreBaseDatos = 'db_laboratorio';
$usuarioBaseDatos = 'root';
$contrasenaBaseDatos = '';

try {
    $conexion = new PDO(
        "mysql:host={$servidorBaseDatos};port={$puertoBaseDatos};dbname={$nombreBaseDatos};charset=utf8mb4",
        $usuarioBaseDatos,
        $contrasenaBaseDatos,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
} catch (PDOException $excepcion) {
    exit('No fue posible conectar con la base de datos.');
}

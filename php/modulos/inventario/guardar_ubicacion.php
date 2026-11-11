<?php
require_once dirname(__DIR__, 2) . '/includes/config.php';
require_once dirname(__DIR__, 2) . '/includes/funciones.php';
require_once dirname(__DIR__, 2) . '/includes/autenticacion.php';
exigirAutenticacion();
require_once dirname(__DIR__, 2) . '/includes/config.php';
require_once dirname(__DIR__, 2) . '/includes/conexion.php';
require_once dirname(__DIR__, 2) . '/includes/funciones.php';
header('Content-Type: application/json; charset=utf-8');
$nombre = trim($_POST['nombre'] ?? '');
if ($nombre === '' || mb_strlen($nombre) < 2 || mb_strlen($nombre) > 120) {
    echo json_encode(['exito'=>false,'mensaje'=>'Escribe una ubicación válida (2 a 120 caracteres).']); exit;
}
try {
    $q=$conexion->prepare('SELECT idUbicacion,vNombreUbicacion,bActivo FROM tbl_ubicaciones WHERE LOWER(TRIM(vNombreUbicacion))=LOWER(TRIM(?)) LIMIT 1');
    $q->execute([$nombre]); $existe=$q->fetch();
    if ($existe) {
        if ((int)$existe['bActivo'] === 0) {
            $conexion->prepare('UPDATE tbl_ubicaciones SET bActivo=1 WHERE idUbicacion=?')->execute([(int)$existe['idUbicacion']]);
            echo json_encode([
                'exito'=>true,
                'reactivada'=>true,
                'id'=>(int)$existe['idUbicacion'],
                'nombre'=>$existe['vNombreUbicacion']
            ]);
            exit;
        }

        echo json_encode([
            'exito'=>false,
            'duplicada'=>true,
            'mensaje'=>'La ubicación "' . $existe['vNombreUbicacion'] . '" ya está registrada.',
            'id'=>(int)$existe['idUbicacion']
        ]);
        exit;
    }
    $q=$conexion->prepare('INSERT INTO tbl_ubicaciones(vNombreUbicacion,bActivo) VALUES(?,1)'); $q->execute([$nombre]);
    echo json_encode(['exito'=>true,'id'=>(int)$conexion->lastInsertId(),'nombre'=>$nombre]);
} catch (Throwable $e) { echo json_encode(['exito'=>false,'mensaje'=>'No fue posible guardar la ubicación.']); }

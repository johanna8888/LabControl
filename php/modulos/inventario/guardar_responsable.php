<?php
header('Content-Type: application/json; charset=utf-8');

require_once dirname(__DIR__, 2) . '/includes/config.php';
require_once dirname(__DIR__, 2) . '/includes/conexion.php';
require_once dirname(__DIR__, 2) . '/includes/funciones.php';

$idResponsable = filter_input(INPUT_POST, 'idResponsable', FILTER_VALIDATE_INT);
$nombre = trim($_POST['nombre'] ?? '');
$tipoSeleccionado = strtoupper(trim($_POST['tipo'] ?? 'OTRO'));
$identificador = trim($_POST['identificador'] ?? '');

$errorNombre = validarNombrePersona($nombre, true);

if ($errorNombre) {
    echo json_encode(['exito'=>false,'mensaje'=>$errorNombre], JSON_UNESCAPED_UNICODE);
    exit;
}

if (!in_array($tipoSeleccionado, ['ESTUDIANTE','DOCENTE','OTRO'], true)) {
    echo json_encode(['exito'=>false,'mensaje'=>'Selecciona un tipo de responsable válido.'], JSON_UNESCAPED_UNICODE);
    exit;
}

/* Tipo fijo del responsable. */
$tipoResponsable = $tipoSeleccionado;

/*
 * El número de control / empleado es opcional.
 * Si se proporciona, sí debe cumplir el formato y se asocia con el nombre.
 */
if ($identificador !== '') {
    $errorIdentificador = validarIdentificadorNumerico($identificador, true);

    if ($errorIdentificador) {
        echo json_encode(['exito'=>false,'mensaje'=>$errorIdentificador], JSON_UNESCAPED_UNICODE);
        exit;
    }
}

try {
    $conexion->beginTransaction();

    $idPersona = null;

    /*
     * Solo se crea/asocia tbl_personas cuando:
     * - es ESTUDIANTE o DOCENTE, y
     * - se proporcionó identificador.
     *
     * Si el identificador está vacío, el responsable sigue siendo válido.
     */
    if (
        in_array($tipoSeleccionado, ['ESTUDIANTE','DOCENTE'], true)
        && $identificador !== ''
    ) {
        $consultaPersona = $conexion->prepare("
            SELECT idPersona, vNombrePersona, bActivo
            FROM tbl_personas
            WHERE eTipoPersona = ?
              AND vIdentificador = ?
            FOR UPDATE
        ");
        $consultaPersona->execute([$tipoSeleccionado, $identificador]);
        $persona = $consultaPersona->fetch();

        if ($persona) {
            if (
                mb_strtolower(trim($persona['vNombrePersona']))
                !== mb_strtolower(trim($nombre))
            ) {
                throw new RuntimeException(
                    'El número ' . $identificador
                    . ' ya está asociado con "' . $persona['vNombrePersona']
                    . '". Verifica el nombre o deja el identificador vacío.'
                );
            }

            $idPersona = (int)$persona['idPersona'];

            $conexion->prepare("
                UPDATE tbl_personas
                SET bActivo = 1
                WHERE idPersona = ?
            ")->execute([$idPersona]);
        } else {
            $insertarPersona = $conexion->prepare("
                INSERT INTO tbl_personas (
                    vNombrePersona,
                    eTipoPersona,
                    vIdentificador,
                    bActivo
                )
                VALUES (?, ?, ?, 1)
            ");
            $insertarPersona->execute([
                $nombre,
                $tipoSeleccionado,
                $identificador
            ]);

            $idPersona = (int)$conexion->lastInsertId();
        }
    }

    /* No permitir dos responsables con el mismo nombre. */
    $consultaDuplicado = $conexion->prepare("
        SELECT idResponsable
        FROM tbl_responsables
        WHERE LOWER(TRIM(vNombreResponsable)) = LOWER(TRIM(?))
          AND (? IS NULL OR idResponsable <> ?)
        LIMIT 1
    ");
    $consultaDuplicado->execute([
        $nombre,
        $idResponsable ?: null,
        $idResponsable ?: null
    ]);

    if ($consultaDuplicado->fetch()) {
        throw new RuntimeException('Ya existe otro responsable registrado con ese nombre.');
    }

    if ($idResponsable) {
        $consultaActual = $conexion->prepare("
            SELECT idResponsable
            FROM tbl_responsables
            WHERE idResponsable = ?
            FOR UPDATE
        ");
        $consultaActual->execute([$idResponsable]);

        if (!$consultaActual->fetch()) {
            throw new RuntimeException('El responsable que intentas modificar ya no existe.');
        }

        $actualizar = $conexion->prepare("
            UPDATE tbl_responsables
            SET
                vNombreResponsable = ?,
                vTipoResponsable = ?,
                idPersona = ?,
                bActivo = 1
            WHERE idResponsable = ?
        ");
        $actualizar->execute([
            $nombre,
            $tipoResponsable,
            $idPersona,
            $idResponsable
        ]);

        $mensaje = 'Responsable actualizado correctamente.';
    } else {
        $insertar = $conexion->prepare("
            INSERT INTO tbl_responsables (
                vNombreResponsable,
                vTipoResponsable,
                idPersona,
                bActivo
            )
            VALUES (?, ?, ?, 1)
        ");
        $insertar->execute([
            $nombre,
            $tipoResponsable,
            $idPersona
        ]);

        $idResponsable = (int)$conexion->lastInsertId();
        $mensaje = 'Responsable registrado correctamente.';
    }

    $conexion->commit();

    echo json_encode([
        'exito'=>true,
        'id'=>(int)$idResponsable,
        'nombre'=>$nombre,
        'tipo'=>$tipoSeleccionado,
                'identificador'=>$identificador,
        'mensaje'=>$mensaje
    ], JSON_UNESCAPED_UNICODE);

} catch (Throwable $e) {
    if ($conexion->inTransaction()) {
        $conexion->rollBack();
    }

    echo json_encode([
        'exito'=>false,
        'mensaje'=>$e->getMessage() ?: 'No fue posible guardar al responsable.'
    ], JSON_UNESCAPED_UNICODE);
}

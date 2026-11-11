<?php
require_once dirname(__DIR__, 2) . '/includes/config.php';
require_once dirname(__DIR__, 2) . '/includes/conexion.php';
require_once dirname(__DIR__, 2) . '/includes/funciones.php';
require_once dirname(__DIR__, 2) . '/includes/autenticacion.php';

exigirAutenticacion();

header('Content-Type: application/json; charset=utf-8');

$idResponsable = filter_input(INPUT_POST, 'idResponsable', FILTER_VALIDATE_INT);
$nombre = trim((string)($_POST['nombre'] ?? ''));

$darAccesoAdmin = (string)($_POST['darAccesoAdmin'] ?? '0') === '1';
$usuarioAcceso = trim((string)($_POST['usuarioAcceso'] ?? ''));
$passwordAcceso = (string)($_POST['passwordAcceso'] ?? '');

$errorNombre = validarNombrePersona($nombre, true);

if ($errorNombre) {
    echo json_encode(['exito' => false, 'mensaje' => $errorNombre], JSON_UNESCAPED_UNICODE);
    exit;
}

/*
 * Solo un administrador puede crear, reactivar, modificar o desactivar
 * cuentas administrativas.
 */
if (!usuarioActualEsAdministrador()) {
    echo json_encode([
        'exito' => false,
        'mensaje' => 'Solo un administrador puede modificar accesos al sistema.'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($darAccesoAdmin) {
    if (!preg_match('/^[A-Za-z0-9._-]{4,60}$/', $usuarioAcceso)) {
        echo json_encode([
            'exito' => false,
            'mensaje' => 'El usuario debe tener entre 4 y 60 caracteres y solo puede contener letras, números, punto, guion o guion bajo.'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($passwordAcceso !== '' && strlen($passwordAcceso) < 8) {
        echo json_encode([
            'exito' => false,
            'mensaje' => 'La contraseña debe tener al menos 8 caracteres.'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
}

try {
    $conexion->beginTransaction();

    /* Evitar responsables duplicados por nombre. */
    $consultaDuplicado = $conexion->prepare("
        SELECT idResponsable
        FROM tbl_responsables
        WHERE LOWER(TRIM(vNombreResponsable)) = LOWER(TRIM(?))
          AND (? IS NULL OR idResponsable <> ?)
        LIMIT 1
        FOR UPDATE
    ");
    $consultaDuplicado->execute([
        $nombre,
        $idResponsable ?: null,
        $idResponsable ?: null
    ]);

    if ($consultaDuplicado->fetch()) {
        throw new RuntimeException('Ya existe otro responsable registrado con ese nombre.');
    }

    $cuentaActual = null;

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

        $consultaCuenta = $conexion->prepare("
            SELECT idUsuario, vUsuario, vPasswordHash, bActivo
            FROM tbl_usuarios
            WHERE idResponsable = ?
            LIMIT 1
            FOR UPDATE
        ");
        $consultaCuenta->execute([$idResponsable]);
        $cuentaActual = $consultaCuenta->fetch() ?: null;

        $actualizar = $conexion->prepare("
            UPDATE tbl_responsables
            SET
                vNombreResponsable = ?,
                vTipoResponsable = 'OTRO',
                idPersona = NULL,
                bActivo = 1
            WHERE idResponsable = ?
        ");
        $actualizar->execute([$nombre, $idResponsable]);

        $mensaje = 'Responsable actualizado correctamente.';
    } else {
        $insertar = $conexion->prepare("
            INSERT INTO tbl_responsables (
                vNombreResponsable,
                vTipoResponsable,
                idPersona,
                bActivo
            )
            VALUES (?, 'OTRO', NULL, 1)
        ");
        $insertar->execute([$nombre]);

        $idResponsable = (int)$conexion->lastInsertId();
        $mensaje = 'Responsable registrado correctamente.';
    }

    if ($darAccesoAdmin) {
        /*
         * El usuario debe ser único, exceptuando la cuenta ya vinculada
         * con este mismo responsable.
         */
        $consultaUsuarioDuplicado = $conexion->prepare("
            SELECT idUsuario
            FROM tbl_usuarios
            WHERE LOWER(TRIM(vUsuario)) = LOWER(TRIM(?))
              AND (? IS NULL OR idUsuario <> ?)
            LIMIT 1
            FOR UPDATE
        ");

        $idCuentaActual = $cuentaActual ? (int)$cuentaActual['idUsuario'] : null;

        $consultaUsuarioDuplicado->execute([
            $usuarioAcceso,
            $idCuentaActual,
            $idCuentaActual
        ]);

        if ($consultaUsuarioDuplicado->fetch()) {
            throw new RuntimeException('Ese nombre de usuario ya está registrado. Escribe uno diferente.');
        }

        if ($cuentaActual) {
            if ($passwordAcceso !== '') {
                $hash = password_hash($passwordAcceso, PASSWORD_DEFAULT);

                $actualizarCuenta = $conexion->prepare("
                    UPDATE tbl_usuarios
                    SET
                        vUsuario = ?,
                        vNombreCompleto = ?,
                        vPasswordHash = ?,
                        eRol = 'ADMINISTRADOR',
                        bActivo = 1
                    WHERE idUsuario = ?
                ");
                $actualizarCuenta->execute([
                    $usuarioAcceso,
                    $nombre,
                    $hash,
                    (int)$cuentaActual['idUsuario']
                ]);
            } else {
                $actualizarCuenta = $conexion->prepare("
                    UPDATE tbl_usuarios
                    SET
                        vUsuario = ?,
                        vNombreCompleto = ?,
                        eRol = 'ADMINISTRADOR',
                        bActivo = 1
                    WHERE idUsuario = ?
                ");
                $actualizarCuenta->execute([
                    $usuarioAcceso,
                    $nombre,
                    (int)$cuentaActual['idUsuario']
                ]);
            }

            $mensaje .= ' El acceso administrativo quedó actualizado.';
        } else {
            if ($passwordAcceso === '') {
                throw new RuntimeException(
                    'Escribe una contraseña para crear la cuenta de administrador.'
                );
            }

            $hash = password_hash($passwordAcceso, PASSWORD_DEFAULT);

            $insertarCuenta = $conexion->prepare("
                INSERT INTO tbl_usuarios (
                    idResponsable,
                    vUsuario,
                    vNombreCompleto,
                    vPasswordHash,
                    eRol,
                    bActivo
                )
                VALUES (?, ?, ?, ?, 'ADMINISTRADOR', 1)
            ");
            $insertarCuenta->execute([
                $idResponsable,
                $usuarioAcceso,
                $nombre,
                $hash
            ]);

            $mensaje .= ' Se creó su cuenta de administrador.';
        }
    } elseif ($cuentaActual) {
        /*
         * No borramos la cuenta para conservar el registro.
         * Solo desactivamos el acceso.
         */
        $conexion->prepare("
            UPDATE tbl_usuarios
            SET
                vNombreCompleto = ?,
                bActivo = 0
            WHERE idUsuario = ?
        ")->execute([
            $nombre,
            (int)$cuentaActual['idUsuario']
        ]);

        $mensaje .= ' Su acceso al sistema quedó desactivado.';
    }

    $conexion->commit();

    echo json_encode([
        'exito' => true,
        'id' => (int)$idResponsable,
        'nombre' => $nombre,
        'darAccesoAdmin' => $darAccesoAdmin,
        'usuario' => $darAccesoAdmin ? $usuarioAcceso : '',
        'mensaje' => $mensaje
    ], JSON_UNESCAPED_UNICODE);

} catch (Throwable $e) {
    if ($conexion->inTransaction()) {
        $conexion->rollBack();
    }

    echo json_encode([
        'exito' => false,
        'mensaje' => $e->getMessage() ?: 'No fue posible guardar al responsable.'
    ], JSON_UNESCAPED_UNICODE);
}

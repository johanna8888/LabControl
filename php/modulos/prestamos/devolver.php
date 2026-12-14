<?php
require_once dirname(__DIR__, 2) . '/includes/encabezado.php';

$idPrestamo = obtenerIdGet('id');

$consulta = $conexion->prepare("
    SELECT
        prestamo.*,
        articulo.vNombre,
        unidad.idUnidadInventario
    FROM tbl_prestamos prestamo
    INNER JOIN tbl_unidades_inventario unidad ON unidad.idUnidadInventario = prestamo.idUnidadInventario
    INNER JOIN tbl_articulos articulo ON articulo.idArticulo = unidad.idArticulo
    WHERE prestamo.idPrestamo = ? AND prestamo.eEstadoPrestamo IN ('ACTIVO','ATRASADO')
");
$consulta->execute([$idPrestamo]);
$prestamo = $consulta->fetch();

if (!$prestamo) {
    exit('Préstamo no encontrado o ya fue devuelto.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $observaciones = trim($_POST['observaciones'] ?? '');
    $reportarDanoDevolucion = isset($_POST['reportarDanoDevolucion']);
    $detalleDano = trim($_POST['detalleDano'] ?? '');

    $conexion->beginTransaction();
    try {
        $rutaEvidenciaDevolucion = guardarImagen(
            $_FILES['imagenDano'] ?? [],
            dirname(__DIR__, 3) . '/uploads/danos',
            'uploads/danos'
        );

        $conexion->prepare("
            UPDATE tbl_prestamos
            SET dtFechaDevolucionReal = NOW(),
                eEstadoPrestamo = 'DEVUELTO',
                vObservacionesDevolucion = ?,
                vRutaEvidenciaDevolucion = ?
            WHERE idPrestamo = ? AND eEstadoPrestamo IN ('ACTIVO','ATRASADO')
        ")->execute([
            $observaciones ?: null,
            $rutaEvidenciaDevolucion,
            $idPrestamo
        ]);

        if ($reportarDanoDevolucion) {
            if ($detalleDano === '' || mb_strlen($detalleDano) < 3) {
                throw new RuntimeException('Debes describir el daño detectado.');
            }

            /*
             * El daño detectado en devolución conserva los datos de la persona
             * que tenía el préstamo para que el reporte quede completo.
             */
            $conexion->prepare("
                INSERT INTO tbl_reportes_dano(
                    idUnidadInventario,
                    eOrigenReporte,
                    vNombrePersona,
                    eTipoPersona,
                    vIdentificador,
                    vMotivo,
                    vDetalle,
                    vRutaEvidencia
                )
                VALUES(?, 'PERSONA', ?, ?, ?, ?, ?, ?)
            ")->execute([
                $prestamo['idUnidadInventario'],
                $prestamo['vNombrePersona'],
                $prestamo['eTipoPersona'],
                $prestamo['vIdentificador'],
                'Daño detectado durante la devolución',
                $detalleDano,
                $rutaEvidenciaDevolucion
            ]);

            $conexion->prepare("
                UPDATE tbl_unidades_inventario
                SET idEstadoFisico = 2
                WHERE idUnidadInventario = ?
            ")->execute([$prestamo['idUnidadInventario']]);
        }

        /* Determinar la nueva disponibilidad según daños abiertos. */
        $consultaDanos = $conexion->prepare("
            SELECT COUNT(*) FROM tbl_reportes_dano
            WHERE idUnidadInventario = ? AND eEstadoReporte = 'ABIERTO'
        ");
        $consultaDanos->execute([$prestamo['idUnidadInventario']]);
        $tieneDano = (int)$consultaDanos->fetchColumn() > 0;

        $nuevaDisponibilidad = $tieneDano ? 'NO_DISPONIBLE' : 'DISPONIBLE';

        $conexion->prepare("
            UPDATE tbl_unidades_inventario SET eDisponibilidad = ?
            WHERE idUnidadInventario = ?
        ")->execute([$nuevaDisponibilidad, $prestamo['idUnidadInventario']]);

        $conexion->commit();

        /* Si está en popup, cierra y recarga la ventana padre. */
        if ($esModoPopup) {
            echo '<script>window.parent.postMessage({accion:"recargar-y-cerrar-popup",mensaje:"Devolución de ' . addslashes($prestamo['vNombre']) . ' registrada correctamente"}, "*");</script>'; 
            exit;
        }

        redireccionar('php/modulos/prestamos/index.php?mensaje=' . urlencode('Devolución registrada correctamente'));
    } catch (Throwable $excepcion) {
        if ($conexion->inTransaction()) {
            $conexion->rollBack();
        }
        $mensajeError = $excepcion->getMessage() ?: 'No fue posible registrar la devolución';
        if ($esModoPopup) {
            echo '<p style="color:red;padding:20px">' . escaparTexto($mensajeError) . '</p>';
            exit;
        }
        redireccionar('php/modulos/prestamos/devolver.php?id=' . $idPrestamo . '&tipo=error&mensaje=' . urlencode($mensajeError));
    }
}
?>

<section class="hero">
    <div>
        <p class="hero-etiqueta">Devolución</p>
        <h1><?= escaparTexto($prestamo['vNombre']) ?></h1>
        <p>
            Persona: <strong><?= escaparTexto($prestamo['vNombrePersona']) ?></strong>
            &nbsp;·&nbsp;
            <?= escaparTexto($prestamo['eTipoPersona']) ?>.
            La fecha y hora de regreso se registrarán automáticamente.
        </p>
    </div>
</section>

<section class="seccion">
    <form class="formulario devolucion-grid" method="post" enctype="multipart/form-data">

        <section class="devolucion-bloque">
            <h3>Estado general de la devolución</h3>
            <p>Puedes agregar una observación general sobre cómo se recibió el equipo.</p>

            <div class="campo">
                <label for="observacionesDevolucion">Observaciones de devolución</label>
                <textarea
                    id="observacionesDevolucion"
                    name="observaciones"
                    maxlength="1500"
                    placeholder="Ejemplo: equipo recibido completo y en buen estado"
                ></textarea>
            </div>
        </section>

        <section class="devolucion-bloque">
            <h3>¿El equipo presenta un daño?</h3>
            <p>Solo marca esta opción si realmente detectaste un daño durante la devolución.</p>

            <label class="opcion-dano-devolucion">
                <input
                    type="checkbox"
                    id="checkboxDanoDevolucion"
                    name="reportarDanoDevolucion"
                    value="1"
                >
                Sí, el equipo presenta un daño
            </label>

            <div id="camposDanoDevolucion" class="campos-dano-devolucion">
                <div class="campo">
                    <label for="detalleDanoDevolucion">Detalle del daño</label>
                    <textarea
                        id="detalleDanoDevolucion"
                        name="detalleDano"
                        minlength="3"
                        maxlength="2000"
                        placeholder="Describe qué daño se detectó"
                    ></textarea>
                </div>

                <div class="campo">
                    <label for="imagenDanoDevolucion">Imagen del daño (opcional)</label>
                    <input
                        id="imagenDanoDevolucion"
                        type="file"
                        name="imagenDano"
                        accept=".jpg,.jpeg,.png,.webp"
                    >
                </div>
            </div>
        </section>

        <div class="acciones-devolucion">
            <button class="boton" type="submit">
                Confirmar devolución
            </button>
        </div>
    </form>
</section>

<?php require_once dirname(__DIR__, 2) . '/includes/pie.php'; ?>

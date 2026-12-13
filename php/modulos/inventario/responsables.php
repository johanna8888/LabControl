<?php
require_once dirname(__DIR__, 2) . '/includes/encabezado.php';

$consulta = $conexion->query("
    SELECT
        responsable.idResponsable,
        responsable.vNombreResponsable,
        responsable.bActivo,
        usuario.idUsuario,
        usuario.vUsuario,
        usuario.eRol,
        usuario.bActivo AS usuarioActivo,
        COUNT(unidad.idUnidadInventario) AS articulosAsociados
    FROM tbl_responsables responsable
    LEFT JOIN tbl_usuarios usuario
        ON usuario.idResponsable = responsable.idResponsable
    LEFT JOIN tbl_unidades_inventario unidad
        ON unidad.idResponsable = responsable.idResponsable
       AND unidad.bActivo = 1
    WHERE responsable.bActivo = 1
    GROUP BY
        responsable.idResponsable,
        responsable.vNombreResponsable,
        responsable.bActivo,
        usuario.idUsuario,
        usuario.vUsuario,
        usuario.eRol,
        usuario.bActivo
    ORDER BY responsable.vNombreResponsable
");
$responsables = $consulta->fetchAll();
?>

<?php if (!$esModoPopup): ?>
<nav class="submenu-modulo" aria-label="Opciones de inventario">
    <a href="<?= escaparTexto(construirUrl('php/modulos/inventario/completo.php')) ?>">Inventario completo</a>
    <a href="<?= escaparTexto(construirUrl('php/modulos/inventario/contable.php')) ?>">Inventario contable</a>
    <a href="<?= escaparTexto(construirUrl('php/modulos/inventario/no_contable.php')) ?>">Inventario no contable</a>
</nav>
<?php endif; ?>

<section class="hero">
    <div>
        <p class="hero-etiqueta">Inventario</p>
        <h1>Responsables</h1>
    </div>
</section>

<section class="seccion">
    <div class="cabecera-seccion-inline">
        <div>
            <h2>Responsables registrados</h2>
            <p>
                Administra a las personas responsables de los artículos y, si lo necesitas,
                concédeles acceso al sistema como administradores.
            </p>
        </div>

        <button type="button" class="boton" id="abrirModalAgregarResponsable">
            Agregar responsable
        </button>
    </div>

    <div class="tabla-responsive">
        <table data-paginar="10">
            <thead>
                <tr>
                    <th>Responsable</th>
                    <th>Acceso al sistema</th>
                    <th>Usuario</th>
                    <th>Artículos asociados</th>
                    <th>Acciones</th>
                </tr>
            </thead>

            <tbody>
            <?php if (!$responsables): ?>
                <tr>
                    <td colspan="5" class="tabla-vacia">
                        No hay responsables registrados.
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($responsables as $responsable): ?>
                    <?php
                    $tieneCuenta = !empty($responsable['idUsuario']);
                    $accesoActivo = $tieneCuenta && (int)$responsable['usuarioActivo'] === 1;
                    ?>
                    <tr>
                        <td><?= escaparTexto($responsable['vNombreResponsable']) ?></td>

                        <td>
                            <?php if ($accesoActivo): ?>
                                <span class="etiqueta etiqueta-verde">Administrador</span>
                            <?php elseif ($tieneCuenta): ?>
                                <span class="etiqueta etiqueta-amarilla">Acceso desactivado</span>
                            <?php else: ?>
                                <span class="texto-suave">Sin acceso</span>
                            <?php endif; ?>
                        </td>

                        <td><?= escaparTexto($responsable['vUsuario'] ?: '—') ?></td>

                        <td><?= (int)$responsable['articulosAsociados'] ?></td>

                        <td>
                            <div class="acciones-tabla">
                                <button
                                    type="button"
                                    class="boton boton-secundario boton-modificar-responsable"
                                    data-id="<?= (int)$responsable['idResponsable'] ?>"
                                    data-nombre="<?= escaparTexto($responsable['vNombreResponsable']) ?>"
                                    data-tiene-cuenta="<?= $tieneCuenta ? '1' : '0' ?>"
                                    data-acceso="<?= $accesoActivo ? '1' : '0' ?>"
                                    data-usuario="<?= escaparTexto($responsable['vUsuario'] ?: '') ?>"
                                >
                                    Modificar
                                </button>

                                <a
                                    class="boton boton-peligro"
                                    data-confirmar="¿Eliminar al responsable <?= escaparTexto($responsable['vNombreResponsable']) ?>? Sus artículos quedarán sin responsable y su acceso al sistema será desactivado."
                                    href="eliminar_responsable.php?id=<?= (int)$responsable['idResponsable'] ?>"
                                >
                                    Eliminar
                                </a>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<div
    id="modalAdministrarResponsable"
    class="modal-interno modal-ubicacion"
    aria-hidden="true"
    role="dialog"
    aria-modal="true"
    aria-labelledby="tituloAdministrarResponsable"
>
    <div class="modal-interno-contenido modal-ubicacion-contenido">
        <div class="modal-ubicacion-cabecera">
            <div>
                <span class="modal-ubicacion-icono" aria-hidden="true">👤</span>

                <div>
                    <p class="modal-etiqueta">Inventario</p>
                    <h3 id="tituloAdministrarResponsable">Agregar responsable</h3>
                </div>
            </div>

            <button
                type="button"
                class="modal-interno-cerrar"
                data-cerrar-modal-responsable
                aria-label="Cerrar"
            >
                ×
            </button>
        </div>

        <p class="modal-ubicacion-descripcion" id="descripcionAdministrarResponsable">
            Registra a la persona responsable de uno o más artículos.
        </p>

        <input type="hidden" id="idResponsableAdministrar" value="">

        <div class="formulario-grid formulario-responsable-modal">
            <div class="campo campo-completo">
                <label for="nombreResponsableAdministrar">Nombre completo</label>
                <input
                    id="nombreResponsableAdministrar"
                    type="text"
                    maxlength="150"
                    autocomplete="off"
                    placeholder="Ej. Juan Pérez López"
                >
            </div>

            <div class="campo campo-completo acceso-admin-opcion">
                <label class="opcion-acceso-admin" for="accesoAdminResponsable">
                    <input
                        id="accesoAdminResponsable"
                        type="checkbox"
                    >
                    <span class="opcion-acceso-admin-control" aria-hidden="true"></span>
                    <span>
                        <strong>Dar acceso al sistema como administrador</strong>
                        <small>
                            Actívalo solamente si esta persona debe poder iniciar sesión y administrar LabControl.
                        </small>
                    </span>
                </label>
            </div>

            <div
                id="camposCuentaResponsable"
                class="campo-completo bloque-cuenta-responsable"
                hidden
            >
                <div class="formulario-grid">
                    <div class="campo">
                        <label for="usuarioResponsableAdministrar">Usuario</label>
                        <input
                            id="usuarioResponsableAdministrar"
                            type="text"
                            maxlength="60"
                            autocomplete="off"
                            placeholder="Ej. jperez"
                        >
                        <small>Debe ser único. Puedes modificarlo posteriormente.</small>
                    </div>

                    <div class="campo">
                        <label for="passwordResponsableAdministrar">
                            Contraseña
                            <span id="textoPasswordResponsable" class="texto-opcional"></span>
                        </label>

                        <div class="campo-contrasena">
                            <input
                                id="passwordResponsableAdministrar"
                                type="password"
                                maxlength="255"
                                autocomplete="new-password"
                                placeholder="Mínimo 8 caracteres"
                            >
                            <button
                                type="button"
                                class="mostrar-contrasena"
                                id="mostrarPasswordResponsable"
                            >
                                Mostrar
                            </button>
                        </div>

                        <small id="ayudaPasswordResponsable">
                            La contraseña se guarda de forma segura y no puede mostrarse después.
                        </small>
                    </div>
                </div>

                <div id="avisoCuentaExistente" class="aviso-cuenta-responsable" hidden>
                    <strong>Cuenta existente</strong>
                    <span>
                        Para restablecer una contraseña olvidada, escribe una nueva.
                        Si dejas el campo vacío, se conserva la contraseña actual.
                    </span>
                </div>
            </div>
        </div>

        <p
            id="mensajeAdministrarResponsable"
            class="mensaje-modal-ubicacion"
            aria-live="polite"
        ></p>

        <div class="acciones-modal-ubicacion">
            <button
                type="button"
                class="boton boton-secundario"
                data-cerrar-modal-responsable
            >
                Cancelar
            </button>

            <button
                type="button"
                class="boton"
                id="guardarResponsableAdministrar"
            >
                Guardar responsable
            </button>
        </div>
    </div>
</div>

<?php require_once dirname(__DIR__, 2) . '/includes/pie.php'; ?>

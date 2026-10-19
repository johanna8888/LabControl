<?php
require_once dirname(__DIR__, 2) . '/includes/encabezado.php';

$consulta = $conexion->query("
    SELECT
        responsable.idResponsable,
        responsable.vNombreResponsable,
        responsable.vTipoResponsable,
        responsable.idPersona,
        responsable.bActivo,
        persona.eTipoPersona,
        persona.vIdentificador,
        COUNT(unidad.idUnidadInventario) AS articulosAsociados
    FROM tbl_responsables responsable
    LEFT JOIN tbl_personas persona
        ON persona.idPersona = responsable.idPersona
    LEFT JOIN tbl_unidades_inventario unidad
        ON unidad.idResponsable = responsable.idResponsable
       AND unidad.bActivo = 1
    WHERE responsable.bActivo = 1
    GROUP BY
        responsable.idResponsable,
        responsable.vNombreResponsable,
        responsable.vTipoResponsable,
        responsable.idPersona,
        responsable.bActivo,
        persona.eTipoPersona,
        persona.vIdentificador
    ORDER BY responsable.vNombreResponsable
");
$responsables = $consulta->fetchAll();
?>

<?php if (!$esModoPopup): ?>
<nav class="submenu-modulo" aria-label="Opciones de inventario">
    <a href="<?= escaparTexto(construirUrl('php/modulos/inventario/completo.php')) ?>">Inventario completo</a>
    <a href="<?= escaparTexto(construirUrl('php/modulos/inventario/contable.php')) ?>">Inventario contable</a>
    <a href="<?= escaparTexto(construirUrl('php/modulos/inventario/no_contable.php')) ?>">Inventario no contable</a>
    <a href="<?= escaparTexto(construirUrl('php/modulos/inventario/formulario.php')) ?>">Agregar artículo</a>
    <a href="<?= escaparTexto(construirUrl('php/modulos/inventario/ubicaciones.php')) ?>">Ubicaciones</a>
    <a class="activo" href="<?= escaparTexto(construirUrl('php/modulos/inventario/responsables.php')) ?>">Responsables</a>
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
                Los estudiantes y docentes registrados en préstamos o daños se asocian
                automáticamente con este catálogo.
            </p>
        </div>

        <button type="button" class="boton" id="abrirModalAgregarResponsable">
            Agregar responsable
        </button>
    </div>

    <div class="tabla-responsive">
        <table>
            <thead>
                <tr>
                    <th>Responsable</th>
                    <th>Tipo</th>
                    <th>No. control / empleado</th>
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
                    <tr>
                        <td><?= escaparTexto($responsable['vNombreResponsable']) ?></td>

                        <td>
                            <?= escaparTexto(
                                in_array(($responsable['vTipoResponsable'] ?? ''), ['ESTUDIANTE','DOCENTE'], true)
                                    ? $responsable['vTipoResponsable']
                                    : 'OTRO'
                            ) ?>
                        </td>

                        <td>
                            <?= escaparTexto($responsable['vIdentificador'] ?: 'No aplica') ?>
                        </td>

                        <td><?= (int)$responsable['articulosAsociados'] ?></td>

                        <td>
                            <div class="acciones-tabla">
                                <button
                                    type="button"
                                    class="boton boton-secundario boton-modificar-responsable"
                                    data-id="<?= (int)$responsable['idResponsable'] ?>"
                                    data-nombre="<?= escaparTexto($responsable['vNombreResponsable']) ?>"
                                    data-tipo="<?= escaparTexto(
                                in_array(($responsable['vTipoResponsable'] ?? ''), ['ESTUDIANTE','DOCENTE'], true)
                                    ? $responsable['vTipoResponsable']
                                    : 'OTRO'
                            ) ?>"
                                    data-identificador="<?= escaparTexto($responsable['vIdentificador'] ?: '') ?>"
                                >
                                    Modificar
                                </button>

                                <a
                                    class="boton boton-peligro"
                                    data-confirmar="¿Eliminar al responsable <?= escaparTexto($responsable['vNombreResponsable']) ?>? Los artículos asociados quedarán sin responsable."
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

            <div class="campo">
                <label for="tipoResponsableAdministrar">Tipo de responsable</label>
                <select id="tipoResponsableAdministrar">
                    <option value="ESTUDIANTE">Estudiante</option>
                    <option value="DOCENTE">Docente</option>
                    <option value="OTRO">Otro</option>
                </select>
            </div>

            <div class="campo" id="campoIdentificadorResponsableAdministrar">
                <label for="identificadorResponsableAdministrar">
                    Número de control / empleado <span class="texto-opcional">(opcional)</span>
                </label>
                <input
                    id="identificadorResponsableAdministrar"
                    type="text"
                    inputmode="numeric"
                    maxlength="8"
                    pattern="[0-9]{1,8}"
                    placeholder="Ej. 23123456"
                >
                <small>
                    No es obligatorio. Si lo registras, queda asociado permanentemente con el nombre de la persona.
                </small>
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

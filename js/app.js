/**
 * app.js — Punto de entrada de LabControl.
 *
 * Las funciones se encuentran separadas por responsabilidad
 * en los demás archivos de /js.
 */

document.addEventListener('DOMContentLoaded', () => {
    // Ventanas emergentes.
    aplicarModoPopup();
    inicializarPopupGlobal();
    inicializarBotonRegresarPopup();
    inicializarMensajesSweetAlert();
    inicializarMensajesPopup();
    registrarListenersPopup(document);

    // Búsquedas.
    inicializarBusquedaTabla();
    inicializarBusquedaInventario();
    inicializarBuscadorEquipos();
    inicializarBuscadoresMultiples();

    // Inventario y catálogos.
    inicializarNuevaUbicacion();
    inicializarNuevoResponsable();
    inicializarAdministracionUbicaciones();
    inicializarAdministracionResponsables();
    inicializarGaleriaArticulo();
    inicializarEditorImagenesArticulo();
    inicializarRegistroLoteInventario();

    // Daños.
    inicializarCamposOrigenDano();
    inicializarCamposDanoDevolucion();

    // Validaciones.
    inicializarValidacionArchivos();
    inicializarConfirmaciones();

    // Navegación.
    inicializarDisposicionMenuPrincipal();
    inicializarPerfilUsuarioMenu();
});

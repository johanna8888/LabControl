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
    inicializarRecargaAlVolver();
    inicializarMensajesSweetAlert();
    inicializarMensajesPopup();
    registrarListenersPopup(document);

    // Búsquedas.
    inicializarBusquedaTabla();
    inicializarBusquedaInventario();
    inicializarBuscadorEquipos();
    inicializarBuscadoresMultiples();
    inicializarFiltrosEnVivo();
    inicializarPaginacionTablas();

    // Inventario y catálogos.
    inicializarNuevaUbicacion();
    inicializarNuevoResponsable();
    inicializarAdministracionUbicaciones();
    inicializarSeleccionEtiquetas();
    inicializarAdministracionResponsables();
    inicializarGaleriaArticulo();
    inicializarEditorImagenesArticulo();
    inicializarRegistroLoteInventario();
    inicializarComponentes();

    // Daños.
    inicializarCamposOrigenDano();
    inicializarCamposDanoDevolucion();

    // Traslados, historial y códigos QR de ubicaciones.
    inicializarSelectsBuscables();
    inicializarFormularioTraslado();
    inicializarCorreccionMovimientos();
    inicializarQrUbicacion();
    inicializarEscanerQr();

    // Validaciones.
    inicializarValidacionArchivos();
    inicializarConfirmaciones();
    inicializarEnvioUnico();
    inicializarAvisosEnVentanas();
    inicializarAvisoCambiosSinGuardar();

    // Navegación.
    inicializarDisposicionMenuPrincipal();
    inicializarPerfilUsuarioMenu();
});

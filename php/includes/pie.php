
</main>
<?php if (!$esModoPopup): ?>
<div id="popupGlobal" class="popup-overlay" aria-hidden="true">
  <div class="popup-contenido" role="dialog" aria-modal="true">
    <button
            type="button"
            class="popup-regresar"
            id="popupRegresar"
            aria-label="Regresar"
        >
            ← Regresar
        </button>

        <button
            type="button"
            class="popup-cerrar"
            id="popupCerrar"
            aria-label="Cerrar"
        >
            ×
        </button>
    <iframe id="popupIframe" class="popup-iframe" title="Ventana emergente"></iframe>
  </div>
</div>
<?php endif; ?>
<script src="<?= escaparTexto(urlRecurso('js/popup.js')) ?>"></script>
<script src="<?= escaparTexto(urlRecurso('js/busqueda.js')) ?>"></script>
<script src="<?= escaparTexto(urlRecurso('js/filtros.js')) ?>"></script>
<script src="<?= escaparTexto(urlRecurso('js/paginacion-tablas.js')) ?>"></script>
<script src="<?= escaparTexto(urlRecurso('js/danos.js')) ?>"></script>
<script src="<?= escaparTexto(urlRecurso('js/avisos.js')) ?>"></script>
<script src="<?= escaparTexto(urlRecurso('js/validaciones.js')) ?>"></script>
<script src="<?= escaparTexto(urlRecurso('js/ubicaciones.js')) ?>"></script>
<script src="<?= escaparTexto(urlRecurso('js/inventario.js')) ?>"></script>
<script src="<?= escaparTexto(urlRecurso('js/responsables.js')) ?>"></script>
<script src="<?= escaparTexto(urlRecurso('js/select-buscable.js')) ?>"></script>
<script src="<?= escaparTexto(urlRecurso('js/traslados.js')) ?>"></script>
<script src="<?= escaparTexto(urlRecurso('js/qr.js')) ?>"></script>
<script src="<?= escaparTexto(urlRecurso('js/navegacion.js')) ?>"></script>
<script src="<?= escaparTexto(urlRecurso('js/componentes.js')) ?>"></script>
<script src="<?= escaparTexto(urlRecurso('js/app.js')) ?>"></script>
</body>
</html>

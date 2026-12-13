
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
<script src="<?= escaparTexto(construirUrl('js/popup.js')) ?>"></script>
<script src="<?= escaparTexto(construirUrl('js/busqueda.js')) ?>"></script>
<script src="<?= escaparTexto(construirUrl('js/danos.js')) ?>"></script>
<script src="<?= escaparTexto(construirUrl('js/validaciones.js')) ?>"></script>
<script src="<?= escaparTexto(construirUrl('js/ubicaciones.js')) ?>"></script>
<script src="<?= escaparTexto(construirUrl('js/inventario.js')) ?>"></script>
<script src="<?= escaparTexto(construirUrl('js/responsables.js')) ?>"></script>
<script src="<?= escaparTexto(construirUrl('js/traslados.js')) ?>"></script>
<script src="<?= escaparTexto(construirUrl('js/qr.js')) ?>"></script>
<script src="<?= escaparTexto(construirUrl('js/navegacion.js')) ?>"></script>
<script src="<?= escaparTexto(construirUrl('js/app.js')) ?>"></script>
</body>
</html>

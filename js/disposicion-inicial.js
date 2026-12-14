/** Aplica la preferencia antes de dibujar el menú y el contenido. */
(() => {
    try {
        const vertical = localStorage.getItem('labcontrol_menu_orientacion') === 'vertical';
        const cerrado = vertical && localStorage.getItem('labcontrol_menu_vertical_abierto') === '0';
        document.body.classList.toggle('menu-vertical-activo', vertical);
        document.body.classList.toggle('menu-lateral-cerrado', cerrado);
    } catch (_) {
        // Si el almacenamiento no está disponible, se conserva el menú horizontal.
    }
})();

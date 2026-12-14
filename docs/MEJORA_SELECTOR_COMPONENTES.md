# Mejora del selector de componentes

Se sustituye la selección múltiple con Ctrl por el buscador de coincidencias del estilo de Trasladar artículos. Los resultados se muestran al escribir, limitados a 20 grupos de coincidencias. Solo se ofrecen unidades disponibles y libres en la ubicación elegida; las ya asociadas se conservan al editar. Se puede seleccionar por cantidad dentro del mismo registro de catálogo si las unidades no tienen identificadores individuales. Esto no cambia la clasificación contable. Para unidades con serie, inventario o resguardo se selecciona cada unidad explícitamente.

La selección se muestra en un resumen de altura limitada. Se puede retirar una unidad o todo un grupo. Cambiar ubicación descarta las nuevas selecciones incompatibles, conservando los componentes originalmente asociados para el traslado existente. Los componentes nuevos se añaden con el botón de registro.

Archivos: php/modulos/inventario/formulario.php, js/componentes.js, js/app.js, css/inventario.css, CHANGELOG.md y esta documentación.

No se modifica el SQL, los datos ni el mecanismo de guardado. Si ya se aplicó la migración 003, no se debe volver a importar. Las validaciones del servidor permanecen vigentes.

Validación: sintaxis PHP/JS y prueba de interacción con Chromium usando datos simulados y el marcado del selector: búsqueda con acentos, selección por cantidad, selección por teclado, retiro, datos del formulario, filtro por ubicación y registro de filas nuevas. Pendiente: ejecución integral con autenticación y MySQL reales.

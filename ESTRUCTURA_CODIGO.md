# Organización del código de LabControl

## JavaScript

`js/app.js` es únicamente el punto de entrada. Las funciones están divididas así:

- `popup.js`: popups y comunicación entre ventanas.
- `busqueda.js`: búsqueda de inventario, tablas y equipos.
- `inventario.js`: galería, imágenes y registro por lote.
- `ubicaciones.js`: creación y administración de ubicaciones.
- `responsables.js`: creación y administración de responsables.
- `danos.js`: comportamiento de formularios de daños.
- `validaciones.js`: confirmaciones y archivos.
- `navegacion.js`: menú horizontal/vertical y perfil.
- `app.js`: inicializa todos los módulos.

## CSS

Los estilos se cargan en orden para conservar la cascada original:

1. `estilos.css`
2. `inicio-inventario.css`
3. `prestamos.css`
4. `danos.css`
5. `popups.css`
6. `inventario.css`
7. `reportes.css`
8. `autenticacion.css`
9. `ajustes.css`
10. `navegacion.css`

No se modificó la base de datos para esta reorganización.

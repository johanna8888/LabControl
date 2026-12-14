# Bibliotecas de terceros (locales)

Se incluyen sin modificaciones para no depender de servicios externos al
generar o leer los códigos QR de las ubicaciones. Ningún dato del inventario
sale del servidor de LabControl.

| Archivo | Biblioteca | Versión | Licencia | Origen |
|---|---|---|---|---|
| `qrcode-generator.js` | qrcode-generator (Kazuhiko Arase) | 2.0.4 | MIT (aviso en la cabecera del archivo) | registro npm, `dist/qrcode.js` |
| `jsQR.js` | jsQR (Cosmo Wolfe) | 1.4.0 | Apache-2.0 (`LICENSE-jsQR.txt`) | registro npm, `dist/jsQR.js` |

Para actualizarlas, reemplaza el archivo por la versión nueva del mismo
paquete y vuelve a probar: generación, descarga PNG, impresión y escaneo.

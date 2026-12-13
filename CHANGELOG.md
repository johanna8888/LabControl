# Registro de cambios

Todos los cambios importantes de LabControl se documentan en este archivo.
El formato se basa en [Keep a Changelog](https://keepachangelog.com/es-ES/1.1.0/)
y el proyecto usa [versionado semántico](https://semver.org/lang/es/).

## [1.1.0] — 2026-12-13 (rama `feature/ubicaciones-qr`, pendiente de aprobación)

### Agregado
- **Ubicaciones jerárquicas:** laboratorio, aula y almacén como ubicaciones
  principales; gavetas (dentro de un laboratorio) y cajas (en un laboratorio o
  almacén). No es obligatorio crear gavetas ni cajas para registrar artículos.
- Formulario de ubicación dinámico según el tipo, con descripción de la
  posición, fotografía opcional, estado activo/inactivo y **código permanente**
  `UBI-000001` generado automáticamente.
- Listado de ubicaciones con jerarquía, conteos (disponibles, prestadas, no
  disponibles, incluidas las de sus gavetas y cajas) y filtros por texto, tipo,
  ubicación principal, estado y contenido.
- Vista **Ver contenido** de cada ubicación: resumen, artículos con sus
  unidades, quién tiene las unidades prestadas, ubicaciones dependientes y
  acciones (asociar, trasladar, QR, etiqueta, historial).
- **Asociación y traslado** de artículos: unidades identificadas una por una y
  unidades sin identificador por cantidad, con resumen y confirmación.
  Se ejecuta en una transacción con bloqueo de filas.
- **Historial de movimientos** inmutable (folio, tipo, artículos, cantidad,
  origen, destino, usuario, fecha y motivo) con filtros y **corrección
  controlada** que revierte un movimiento sin borrarlo.
- **Códigos QR** generados en el navegador con bibliotecas locales
  (qrcode-generator 2.0.4 y jsQR 1.4.0, sin servicios externos): ver, descargar
  PNG, imprimir una etiqueta o varias seleccionadas.
- **Escanear QR** con cámara, con una foto, con lector USB/Bluetooth o
  escribiendo el código, con mensajes para cada caso de error.
- Distribución por ubicación en la ficha del artículo y en el inventario
  contable (por ejemplo `Laboratorio L1 / Gaveta 01 (5) · Almacén (2)`).
- Búsqueda por código de ubicación y por ubicación superior; filtros por
  ubicación (con o sin sus dependientes, o "sin ubicación"), tipo de ubicación,
  disponibilidad y tipo de inventario en los tres listados de inventario.
- Base de datos: tablas `tbl_movimientos_ubicacion` y
  `tbl_movimientos_ubicacion_detalle`, columnas nuevas en `tbl_ubicaciones`,
  restricciones CHECK, índices, 8 triggers de integridad y un procedimiento.
- Migración idempotente, script de validación de integridad, script de
  reversión documentado y `db/crear_administrador.php` (solo consola).
- Protección CSRF y mensajes de error seguros en las operaciones nuevas y
  modificadas; `uploads/.htaccess` impide ejecutar scripts subidos.
- **Filtros en tiempo real:** en Ubicaciones, Historial de movimientos,
  inventario completo, contable y no contable, Daños y el historial de
  Préstamos, los resultados se actualizan al escribir o al cambiar una lista,
  sin pulsar "Filtrar". La URL conserva los filtros.
- **Paginación en todas las tablas de consulta** (10 filas por página): ubicaciones
  registradas, contenido de una ubicación, ficha del artículo, responsables,
  préstamos activos y uso de equipos, además de las que ya se paginaban en el
  servidor.
- **Buscador escribible** en el formulario de traslado: el artículo y el destino
  se buscan escribiendo nombre, marca, modelo o código, con navegación por
  teclado.
- Inventario de las gavetas 01 a 04 de Laboratorio de Redes (342 unidades nuevas
  y 7 equipos existentes trasladados), cargado desde las listas en papel. Ver
  `docs/INVENTARIO_GAVETAS.md`.
- Pruebas automáticas de consola: `tests/pruebas_bd.php` (29) y
  `tests/pruebas_movimientos.php` (49).

### Cambiado
- Eliminar una ubicación ahora es una **baja lógica** por POST con token CSRF y
  solo procede si no tiene artículos ni ubicaciones dependientes (antes se
  borraba y sus unidades quedaban sin ubicación).
- El registro y la edición de artículos registran el cambio de ubicación como
  movimiento del historial (con motivo opcional al editar).
- El nombre de una ubicación ya no tiene que ser único en todo el sistema,
  solo dentro de la misma ubicación superior.
- La llave foránea unidad → ubicación pasa de `ON DELETE SET NULL` a
  `ON DELETE RESTRICT`.
- `tbl_responsables.idPersona` es único (formaliza la relación 1:1 que el
  código ya suponía).
- Submenús más simples: Inventario solo muestra sus tres listados; Ubicaciones
  solo "Ubicaciones registradas" e "Historial de movimientos"; Agregar artículo
  y Responsables ya no repiten el submenú de Inventario.
- "Ver contenido" ya no despliega las unidades (se consultan en Detalles) ni
  tiene el botón "Historial", y la ficha del artículo ya no tiene "Historial de
  ubicaciones". El historial se consulta en Ubicaciones → Historial de
  movimientos.
- La tabla "Ubicaciones registradas" ya no muestra disponibles, prestadas y no
  disponibles; ese detalle está en "Ver contenido".
- CSS y JS se cargan con un parámetro de versión para evitar copias viejas en
  la caché del navegador.

### Corregido
- Después de trasladar, guardar o corregir dentro de una ventana emergente, la
  página de atrás seguía mostrando los datos anteriores (por ejemplo, 0 unidades
  en una gaveta que ya tenía 1). Ahora se actualiza al cerrar la ventana; si
  solo se consultó, no se recarga. Al usar "Atrás" del navegador también se
  piden los datos de nuevo.
- El botón "Regresar" de la ventana emergente la cerraba por completo; ahora
  vuelve a la pantalla anterior (por ejemplo, de Detalles a Ver contenido).
- El historial de movimientos se veía apretado (10 columnas): ahora usa 5
  columnas con el recorrido "origen → destino" y filtros en dos filas.
- Las ventanas emergentes (Ver detalles, Ver contenido) se mostraban pegadas a
  la izquierda: una regla de `popups.css` anulaba el centrado.
- Todos los botones registraban sus eventos dos veces (`navegacion.js`
  repetía el punto de entrada de `app.js`) y enviaban peticiones duplicadas.
- La ficha del artículo mostraba dos veces la sección "Unidades registradas".
- Los préstamos en estado ATRASADO no se mostraban como préstamo activo en la
  ficha del artículo.
- El patrón de validación de serie, inventario y resguardo era inválido en los
  navegadores actuales y se ignoraba.
- `buscar_inventario.php` y `guardar.php` mostraban mensajes internos de la
  base de datos al usuario.
- Un alta de artículo fallida regresaba a un formulario con un id inexistente.
- `validaciones.js` tenía la función `inicializarValidacionArchivos` duplicada.

### Seguridad
- Token CSRF (`csrf` o cabecera `X-CSRF-Token`) en ubicaciones, traslados,
  correcciones y el formulario de artículos.
- Los QR contienen solo `LABCONTROL:UBI-000001`; el escáner nunca sigue
  direcciones contenidas en un QR.

## [1.0.0] — 2026-12-13

Versión estable previa a esta actualización (etiqueta `v1.0.0` sobre `main`).

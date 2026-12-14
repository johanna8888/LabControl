## Caja en consulta pública QR
- Reutiliza la consulta agrupada de ubicaciones, muestra la caja vinculada debajo del artículo y permite buscar por caja. Conserva navegación de ubicaciones dependientes y acceso sin sesión. Sin cambios SQL.

## Caja en la tabla de contenido de ubicaciones
- Muestra las cajas o kits vinculados debajo del nombre del artículo, conserva cantidades y agrupación, y elimina la sección duplicada de contenido de cajas de todas las fichas de ubicación. Sin migración SQL.

## Devolución simplificada
- Se retira el apartado de devolución con daño de la ficha del préstamo; se conserva el módulo de daños y la devolución por cantidades. Sin cambios SQL.

## Búsqueda dentro del contenido de ubicaciones
- Filtros independientes de artículos y ubicaciones dependientes, con búsqueda sin acentos, contador y paginación actualizada. Sin cambios SQL.

## Consulta de préstamos desde la ficha contable
- Sección desplegable con préstamos vigentes agrupados por folio y persona, cantidades y paginación. Solo en la ficha autenticada. Sin cambios SQL.

## Diseño compacto del registro de préstamos
- Selector con disponibilidad separada y tabla compacta de cantidades, total y eliminación. Se corrige un bloque CSS sin cerrar. Sin cambios SQL ni en el guardado.

## Ubicaciones sin botón de escaneo
- Se retira el acceso Escanear QR de Ubicaciones; se conservan las etiquetas y la consulta pública desde el celular. Sin cambios SQL.

## Avisos breves sin fondo oscuro
- Las notificaciones tipo toast, incluida la descarga PNG de QR, no usan fondo de oscurecimiento y tienen una sombra suave. Se conserva el contraste de las confirmaciones modales. Sin cambios SQL.

## QR con cámara del celular
- Etiquetas con URL absoluta a la ficha autenticada, usando el acceso actual o LABCONTROL_QR_BASE_URL.
- Compatibilidad del lector integrado con etiquetas antiguas y nuevas; margen QR de cuatro módulos.
- Avisos para etiquetas generadas desde localhost. Sin cambios SQL.

## Contraste de ventanas emergentes
- Fondo exterior oscurecido, superficies sólidas, marco y sombra más definidos en popups, modales internos y SweetAlert2; marco de galería reforzado. Sin cambios SQL.

## Retiro de unidades
- Retiro por cantidad y ubicación, o por unidad identificada, con POST, CSRF y transacción.
- Conservación del historial mediante baja lógica; protección de préstamos, daños abiertos y componentes asociados.

## Recuperación de edición de artículos
- Restablece Editar artículo en fichas contables agrupadas.
- Edición del nombre y modelo compartidos sin alterar las unidades; acceso opcional a edición individual.
- Rechaza identificadores inactivos o inexistentes en el formulario. No requiere migración SQL.

## Navegación sin desplazamiento animado
- Elimina las transiciones de ancho de la barra y padding del contenido.
- Restaura la orientación y el estado del menú antes de dibujar el contenido, también en Reportes y Agregar artículo. Sin cambios SQL.

## Ajuste del menú vertical
- Iconos y etiquetas accesibles para identificar cada apartado, incluso con el menú plegado.
- Perfil fijo dentro del ancho y altura de la barra lateral.

# Simplificación de ubicaciones del inventario contable

- El listado y la búsqueda dinámica muestran los nombres de las ubicaciones sin cantidades entre paréntesis. Los totales y disponibles, así como la distribución detallada, se conservan. Sin cambios SQL.

# Corrección visual del historial de movimientos

- Mantiene la primera columna como celda de tabla y aplica la cuadrícula únicamente a su contenido.
- Ajusta anchos y evita cortes de fecha y tipo de movimiento. Sin cambios SQL.

# Historial de movimientos compacto

- Sustituye la lista de nombres por un botón Ver artículos y el total de unidades.
- Consulta independiente paginada en servidor, agrupada por artículo contable; conserva unidades históricas y filtros al regresar.
- Sin cambios SQL.

# Acceso a detalles de componentes

- Todos los componentes muestran Ver detalles; los contables abren la ficha agrupada y los no contables su ficha individual.

# Simplificación del inventario completo

- Una etiqueta de disponibilidad por fila, también en búsqueda y filtros AJAX. Los conteos se conservan en detalles.

# Mejoras de consulta de artículos y componentes

- Contenido de cajas agrupado por artículo contable, con cantidades y estados.
- Detalles de unidades individuales plegados por defecto.
- Indicadores de interacción, hover y foco en los paneles de contenido.
- Corrección de collations de las migraciones 002 y 004 incluidas.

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

## Actualización propuesta — paginación y clasificación
- Paginación compacta compartida en PHP y JavaScript.
- Clasificación por modelo/especificación y ausencia de serie; agrupación del inventario completo.
- Migración conservadora y pruebas de regresión básicas.

## Artículos compuestos (candidato)
- Relación física de componentes, alta y edición, detalle y expansión de traslados y préstamos.
- Migración 003; pruebas de integración pendientes.

### Mejora de experiencia de usuario — selección de componentes
- Buscador de coincidencias por nombre, modelo, ubicación e identificadores, con selección múltiple sin Ctrl.
- Selección por cantidad de unidades sin identificadores del mismo registro de catálogo, sin modificar su clasificación.
- Resumen compacto y eliminación de una unidad o un grupo; se conservan las asociaciones al editar.
- Sin modificaciones al esquema ni scripts SQL adicionales.

## Agrupación sin modelo
- Los artículos sin serie son contables aunque no tengan modelo.
- Migración 004 consolida grupos conservando unidades y asociaciones.

## Ajuste de experiencia de registro
- Serie junto a la clasificación automática; cantidad en el bloque de lote compacto.
- Identificadores por unidad desplegables y opcionales. Se conserva el selector de componentes.
- Sin cambios SQL.

## Simplificación de fichas de consulta
- Los contables sin identificadores individuales muestran cantidades y datos comunes, sin tablas repetidas de unidades.
- El contenido agrupado elimina el desplegable de unidades repetidas. Se mantienen las fichas de unidades identificadas y la composición de cada caja.
- Sin cambios SQL.

## Mejora de inicio de sesión
- Aviso SweetAlert2 de credenciales incorrectas con mensaje de sesión de un solo uso y redirección HTTP 303.

## Corrección de navegación de detalles
- Los enlaces de detalles abiertos dentro de una ventana emergente navegan en el mismo iframe, conservando el historial de regreso.
- No requiere migración SQL.

## Simplificacion de articulos del movimiento
- Elimina el boton redundante Volver al historial; se conserva el cierre de la ventana emergente y la paginacion.
- Sin cambios SQL.

## Edición completa de artículos contables
- Reutiliza el formulario completo de inventario para grupos contables, incluidas imágenes.
- Nombre y modelo se actualizan en el catálogo; los datos particulares y fotos se editan en la unidad de referencia.
- Mantiene la edición individual opcional y retorna a la ficha agrupada al guardar.
- Sin cambios SQL.

## Consulta QR sin sesión
- Vista móvil independiente de solo lectura con artículos agrupados, cantidades, búsqueda y paginación.
- Las etiquetas URL anteriores redirigen a la nueva vista; la administración conserva su autenticación.

## Préstamos por cantidad
- Selector agrupado de unidades contables sin identificadores; cantidades limitadas a disponibilidad y comprobación transaccional al guardar.
- Kits e identificadores individuales conservados.

## Préstamos agrupados por folio
- Activos e historial con una fila por folio, filtros y paginación de 10.
- Detalles y devoluciones parciales o completas, conservando el reporte individual de daños.

## Diseño fiel de préstamos agrupados
- Ficha compacta de tres columnas para devoluciones, datos en cuadrícula, resumen de pendientes y daños en sección independiente. Listado con fecha y hora separadas. Sin cambios SQL.

## Corrección de visualización de préstamos
- El ancla de paginación de 1 px se separa del panel de préstamos; se recupera la altura natural y se reutilizan los estilos generales de tablas y ventanas.

## Selector de daños por cantidad
- Reutiliza el selector de préstamos para agrupar contables sin identificadores ni kits; conserva unidades individuales y permite reportar equipos prestados.
- Valida unidades activas sin reporte abierto al guardar.

- Daños: listado e historial resumidos por coincidencia exacta de datos del incidente, ficha con artículos contables agrupados, filtros y paginación. Fecha común por registro múltiple; sin cambio de esquema.

- Daños: botón Ver detalles uniforme; los grupos abren una ficha de unidades paginada.

- Daños: ficha contable agrupada y actualización de estado por cantidad.

### Actualización inmediata de daños
- Tras guardar correctamente un estado individual o agrupado, la ventana emergente se cierra y la lista se vuelve a consultar automáticamente antes de mostrar el aviso de éxito. Se conservan los filtros y la página; los errores permanecen en la ficha.

- Ajuste del modal de responsables: altura limitada, desplazamiento interno y acciones visibles; campos de cuenta alineados y adaptables.

- Responsables: corrección de regla CSS restringida accidentalmente a pantallas pequeñas; límite de altura y desplazamiento interno aplicables a cualquier resolución.

### Clasificación uniforme por nombre, modelo y serie
- Serie vacía o repetida en la misma clave: contable; serie única: no contable. Se conservan IDs de unidades, préstamos, daños y movimientos.
- Registro por lote con serie compartida; reconciliación transaccional al guardar y migración CLI 005 para datos existentes.
- Selectores, componentes, inventario, ubicaciones, QR, devoluciones e incidentes consultan el catálogo unificado. Se conservan selecciones individuales para identificadores físicos en operaciones que lo requieren.
- El formato institucional RM-03 conserva su detalle físico por unidad.

- Contenido de cajas y kits visible directamente en fichas y ubicaciones, con agrupación por catálogo, serie, búsqueda, paginación y observaciones claramente separadas de las existencias vinculadas.

## Ubicación de componentes en inventario
- Mostrar la caja o kit asociado en la ruta de ubicación de los tres inventarios y permitir buscar por su nombre.
- Conservar la agrupación y cantidades según los filtros activos.

# Entrega — LabControl v1.1.0

Rama: `feature/ubicaciones-qr` (a partir de `main`, marcado con la etiqueta
`v1.0.0`). **No se ha publicado ni fusionado con `main`.**

| Documento | Contenido |
|---|---|
| `CHANGELOG.md` | Cambios de la versión |
| `docs/INSTALACION.md` | Instalación, actualización, validación y reversión |
| `docs/BASE_DE_DATOS.md` | Diagramas ER anterior y actual, diccionario, normalización, FK, CHECK, índices, triggers y concurrencia |
| `docs/FUNCIONALIDADES.md` | Guía de uso |
| `docs/PRUEBAS.md` | Pruebas ejecutadas y pendientes |
| `docs/FASE1_DIAGNOSTICO_Y_PLAN.md` | Diagnóstico inicial y plan aprobado |

## 1. Qué se hizo

Se amplió el sistema existente **sin reconstruirlo**: se conservan el diseño,
los colores, los componentes, las ventanas emergentes, SweetAlert y la
estructura de módulos. La lógica nueva está en `php/includes/ubicaciones.php`,
que usan todas las páginas nuevas:

- **Ubicaciones jerárquicas** en la misma tabla, con tipo, superior, código
  permanente y baja lógica.
- **Modelo de cantidades:** se mantiene el modelo por unidad física. Cada
  unidad tiene una sola ubicación y la cantidad de un artículo en un lugar es
  el número de sus unidades ahí; así la suma por ubicación siempre coincide con
  el total. Las unidades sin serie, inventario ni resguardo se trasladan por
  cantidad y el servidor elige cuáles.
- **Historial:** cada cambio de ubicación, incluido el del formulario de
  artículos, pasa por `ejecutarMovimientoUbicacion()`. Esa función valida,
  bloquea filas y registra el movimiento en la misma transacción.
- **QR local:** el QR solo contiene `LABCONTROL:UBI-000001`; se genera y se lee
  en el navegador con bibliotecas incluidas en `js/vendor/`.
- **Búsqueda:** se ampliaron los buscadores y filtros existentes con una
  función compartida (`aplicarFiltrosInventario`) en lugar de crear otro
  buscador.
- **Seguridad:** CSRF por sesión, POST en operaciones que modifican datos,
  consultas preparadas, escape de salida, validación de ids en el servidor y
  mensajes de error sin detalles internos. No se agregaron roles.

Fases y commits: Git (etiqueta, rama, `.gitignore`), base de datos, gestión de
ubicaciones, traslados e historial, QR, búsqueda, pruebas, correcciones y
documentación. Ver `git log v1.0.0..feature/ubicaciones-qr`.

## 2. Archivos nuevos

| Archivo | Propósito |
|---|---|
| `.gitignore` | Excluye respaldos, credenciales de prueba e imágenes subidas |
| `CHANGELOG.md`, `docs/*.md` | Documentación |
| `css/ubicaciones.css` | Estilos de ubicaciones, traslados, historial, QR y etiquetas |
| `db/crear_administrador.php` | Crea o restablece un administrador (solo consola) |
| `db/migraciones/2026_12_ubicaciones_qr.sql` | Migración idempotente |
| `db/migraciones/2026_12_ubicaciones_qr_validacion.sql` | Validación de integridad |
| `db/migraciones/2026_12_ubicaciones_qr_reversion.sql` | Reversión |
| `js/qr.js` | Generación, descarga, impresión y escaneo de QR |
| `js/traslados.js` | Formulario de traslado y corrección de movimientos |
| `js/etiquetas.js` | Punto de entrada de la hoja de etiquetas |
| `js/filtros.js` | Filtros en tiempo real de los formularios de búsqueda |
| `js/paginacion-tablas.js` | Paginación de 10 filas en las tablas que no se paginan en el servidor |
| `js/select-buscable.js` | Listas desplegables en las que se puede escribir para buscar |
| `js/vendor/qrcode-generator.js` (MIT), `js/vendor/jsQR.js` (Apache-2.0), `LEEME.md`, `LICENSE-jsQR.txt` | Bibliotecas QR locales |
| `php/includes/ubicaciones.php` | Lógica de ubicaciones, contenido, traslados y correcciones |
| `php/modulos/inventario/contenido_ubicacion.php` | Ver contenido |
| `php/modulos/inventario/trasladar.php`, `guardar_traslado.php`, `unidades_movibles.php` | Asociar y trasladar |
| `php/modulos/inventario/historial_movimientos.php`, `corregir_movimiento.php` | Historial y corrección |
| `php/modulos/inventario/etiquetas.php`, `escanear_qr.php`, `resolver_codigo.php` | Etiquetas y escaneo |
| `tests/utilidades_pruebas.php`, `pruebas_bd.php`, `pruebas_movimientos.php` | Pruebas de consola |
| `uploads/.htaccess`, `uploads/*/.gitkeep` | Protección y estructura de carpetas de carga |

## 3. Archivos modificados

| Archivo | Cambio |
|---|---|
| `db/db_laboratorio .sql` | Estructura completa v1.1.0 + datos base, sin cuentas ni movimientos |
| `php/includes/funciones.php` | CSRF, `mensajeErrorSeguro`, `urlRecurso`, filtros compartidos y distribución por ubicación |
| `php/includes/encabezado.php`, `pie.php` | Carga del CSS y JS nuevos con versión, meta CSRF, menú activo |
| `php/modulos/inventario/ubicaciones.php` | Listado jerárquico, filtros, selección para etiquetas, modal dinámico |
| `guardar_ubicacion.php`, `actualizar_ubicacion.php` | Campos nuevos, foto, CSRF, restauración de bajas |
| `eliminar_ubicacion.php` | POST + CSRF + baja lógica controlada (antes borraba por GET) |
| `formulario.php` | Selector agrupado por ubicación principal, alta rápida con tipo y superior, motivo del cambio, CSRF, patrón corregido |
| `guardar.php` | CSRF, ubicación registrada como movimiento, errores seguros |
| `detalle.php` | Ruta y código de la ubicación, distribución, botón Trasladar, sección duplicada eliminada |
| `completo.php`, `contable.php`, `no_contable.php`, `buscar_inventario.php` | Filtros nuevos, ruta de ubicación, distribución, error seguro |
| `js/app.js` | Inicialización de las funciones nuevas |
| `js/ubicaciones.js` | Modal dinámico, alta rápida con tipo, selección de etiquetas |
| `js/validaciones.js` | Confirmación que envía formularios POST, envío único, función duplicada eliminada |
| `js/navegacion.js` | Se quitó el punto de entrada duplicado |
| `js/busqueda.js` | Los filtros de lista del inventario se aplican al cambiar |
| `css/popups.css` | Centrado de la ventana emergente global |
| `css/estilos.css` | Estilos de los filtros en tiempo real |

No se modificaron los módulos de préstamos, devoluciones, daños, reportes ni
responsables.

## 4. Errores corregidos

| # | Error | Origen |
|---|---|---|
| 1 | Los botones registraban sus eventos dos veces y enviaban peticiones duplicadas | v1.0.0 (`navegacion.js`) |
| 2 | Eliminar una ubicación la borraba y dejaba unidades sin ubicación | v1.0.0 |
| 3 | Eliminación de ubicaciones por GET, sin protección CSRF | v1.0.0 |
| 4 | "Unidades registradas" aparecía dos veces en la ficha | v1.0.0 |
| 5 | Préstamos ATRASADO no se mostraban como préstamo activo en la ficha | v1.0.0 |
| 6 | Patrón de validación inválido en serie, inventario y resguardo | v1.0.0 |
| 7 | `buscar_inventario.php` y `guardar.php` mostraban mensajes internos de la base | v1.0.0 |
| 8 | Un alta fallida regresaba a `formulario.php?id=` de una unidad inexistente | v1.0.0 |
| 9 | Función `inicializarValidacionArchivos` duplicada | v1.0.0 |
| 10 | `uploads/` permitía ejecutar scripts si se lograba subir uno | v1.0.0 |
| 11–14 | Etiquetas sin QR, folio en UTC, filtro del historial y JS en caché | Detectados al probar esta versión; corregidos antes de la entrega |

## 5. Limitaciones y pendientes

- **Pruebas pendientes:** cámara real, impresión física, lector USB, Firefox
  y Safari, lector de pantalla, registro de un artículo nuevo y foto de
  ubicación desde el navegador. Ver `docs/PRUEBAS.md`, sección 2.
- **Cámara:** solo funciona en `localhost` o con HTTPS. En la red local sin
  HTTPS quedan disponibles la foto, el lector externo y la captura manual.
- **Unidades prestadas:** no se pueden trasladar; conservan su ubicación
  asignada hasta que se devuelven.
- **Selección por cantidad:** si un artículo mezcla unidades con y sin
  identificador, las identificadas siempre se eligen una por una.
- **Dos niveles de jerarquía** (principal → gaveta o caja). Una caja sobre una
  gaveta se describe en "Descripción de la posición", como se pidió.
- **El historial empieza con esta versión.** Las ubicaciones anteriores no
  tienen movimientos de origen, porque no había usuario ni fecha reales.
- **Movimientos de prueba en la base local:** 2 traslados y 1 corrección de la
  unidad #14, y la Gaveta 01 (UBI-000007) eliminada lógicamente. No se pueden
  borrar porque el historial es inmutable.
- **Token CSRF por sesión**, no de un solo uso. El envío doble se evita
  deshabilitando el botón y con las validaciones del servidor.
- La base local fue **reimportada a las 12:32** durante el trabajo, lo que
  deshizo la primera migración; se volvió a migrar con respaldo previo
  (`db/respaldos/`).

### Recomendaciones fuera del alcance (decisión D8)

- Agregar CSRF y POST a `eliminar.php` (artículos), `eliminar_responsable.php`
  y los formularios de préstamos y daños.
- `prestamos/registrar.php`: el `pattern` del nombre (`…'-]+`) tiene el mismo
  problema que se corrigió en el formulario de artículos.
- `prestamos/devolver.php`: reemplazar `addslashes` dentro de `<script>` por
  `json_encode`.
- `popup.js`: validar `evento.origin` en `postMessage` y eliminar las funciones
  duplicadas.
- SweetAlert2 y ExcelJS se cargan desde CDN; para trabajar sin Internet,
  copiarlos a `js/vendor/`.
- 3FN: los préstamos y daños copian los datos de la persona (ver
  `BASE_DE_DATOS.md`, sección 4).
- `vNumeroSerie` contiene valores como R1…R7 que parecen posiciones de rack,
  no números de serie.

## 6. Publicar en Git (cuando lo apruebes)

Nada de esto se ha ejecutado.

1. Revisa los cambios:

   ```powershell
   git -C C:\wamp64\www\LabControl log --oneline v1.0.0..feature/ubicaciones-qr
   ```

2. Sube la rama de trabajo (no toca `main`):

   ```powershell
   git -C C:\wamp64\www\LabControl push -u origin feature/ubicaciones-qr
   ```

3. Abre un pull request de `feature/ubicaciones-qr` hacia `main` en GitHub y
   revísalo.
4. Después de aprobarlo, fusiona en `main` desde GitHub, o localmente:

   ```powershell
   git -C C:\wamp64\www\LabControl switch main
   ```

   ```powershell
   git -C C:\wamp64\www\LabControl merge --no-ff feature/ubicaciones-qr
   ```

5. Etiqueta y publica la versión:

   ```powershell
   git -C C:\wamp64\www\LabControl tag -a v1.1.0 -m "LabControl v1.1.0: ubicaciones, traslados, historial y QR"
   ```

   ```powershell
   git -C C:\wamp64\www\LabControl push origin main v1.0.0 v1.1.0
   ```

No uses `push --force` ni `reset --hard`: el historial de `main` se conserva
intacto.

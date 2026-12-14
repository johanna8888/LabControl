# Guía de uso — Ubicaciones, traslados y QR (v1.1.0)

Todo se encuentra en **Ubicaciones** del menú principal, que tiene dos
apartados: **Ubicaciones registradas** e **Historial de movimientos**.

## 1. Tipos de ubicación

| Tipo | ¿Dónde puede estar? | Ejemplo |
|---|---|---|
| Laboratorio | Es principal | Laboratorio de Redes |
| Aula | Es principal | Aula B14 |
| Almacén | Es principal | Almacén general |
| Gaveta | Dentro de un laboratorio | Gaveta 01 |
| Caja | En un laboratorio o en un almacén | Caja azul |

- Las cajas que están **encima de una gaveta** se registran en el laboratorio
  y su lugar se describe en "Descripción de la posición" (por ejemplo, "Encima
  de la Gaveta 03, lado izquierdo").
- **No es obligatorio** crear gavetas o cajas: un artículo puede estar
  directamente en el laboratorio, el aula o el almacén.
- No hay muebles ni estantes como tipo de ubicación.

## 2. Administrar ubicaciones

**Ubicaciones → Agregar ubicación**
1. Elige el tipo. Si es gaveta o caja aparece "¿Dónde se encuentra?" con solo
   las ubicaciones compatibles.
2. Escribe el nombre (no puede repetirse dentro de la misma ubicación) y,
   si quieres, la descripción de la posición y una foto (JPG, PNG o WEBP de
   hasta 5 MB).
3. Al guardar, el sistema asigna un **código permanente** (`UBI-000008`).
   Ese código no cambia aunque renombres la ubicación, así que las etiquetas
   impresas siguen funcionando.

**Modificar:** permite cambiar nombre, descripción, foto, estado y tipo. El
tipo solo cambia si es compatible: por ejemplo, un laboratorio con gavetas no
puede convertirse en almacén. Una ubicación **inactiva** se conserva, pero no
recibe artículos.

**Eliminar:** pide confirmación y solo procede si la ubicación no tiene
artículos ni ubicaciones dependientes. Si los tiene, el mensaje dice cuántos
son y qué hacer. La ubicación no se borra: queda como "Eliminada" (filtro
Estado → Eliminadas) con su código e historial. Si después registras una
ubicación con el mismo nombre en el mismo lugar, se restaura con su código
original.

**Filtros del listado:** texto (nombre, código o descripción), tipo, ubicación
principal (incluye sus gavetas y cajas), estado y contenido (vacías o con
artículos). Los resultados cambian **mientras escribes** o al elegir una
opción, sin pulsar ningún botón. La columna Unidades muestra el total y
"+N en gavetas/cajas"; la disponibilidad (disponibles, prestadas y dañadas) se
consulta en **Ver contenido**.

## 3. Ver contenido

Muestra:
- Datos de la ubicación y su foto.
- Resumen: artículos diferentes, unidades, disponibles, prestadas y
  dañadas/no disponibles. En un laboratorio también incluye el total con sus
  gavetas y cajas.
- Tabla de artículos con sus cantidades. **Detalles** abre la ficha del
  artículo (series, estado y, si está prestado, a quién) y **Trasladar** lo
  mueve a otra ubicación.
- Las unidades **prestadas** conservan esta ubicación como su lugar asignado,
  pero no están físicamente ahí hasta que se devuelvan.
- Botones: Asociar artículos, Trasladar artículos, Ver QR, Descargar PNG e
  Imprimir etiqueta.
- Las tablas muestran 10 filas por página; usa los números o ‹ › debajo de la
  tabla para cambiar de página.

El escáner integrado abre la ficha administrativa; los enlaces QR por código abren una consulta pública de solo lectura.

**Dentro de la ventana emergente**, "← Regresar" vuelve a la pantalla
anterior (por ejemplo, de Detalles a Ver contenido) sin cerrar la ventana.
Solo aparece cuando hay a dónde regresar; la X cierra la ventana. Si dentro de
la ventana guardaste o trasladaste algo, al cerrarla la página de atrás se
actualiza sola con los datos nuevos.

## 4. Asociar y trasladar artículos

Se usa el mismo formulario:
- **Asociar** (desde el contenido de una ubicación): el destino ya está fijo y
  eliges el artículo y de dónde viene. Si viene de otra ubicación, se registra
  como traslado.
- **Trasladar** (desde el contenido, la ficha del artículo o "Trasladar" de una
  fila): el origen ya está fijo y eliges el destino.

Pasos:
1. Escribe parte del nombre, la marca o el modelo del artículo y elígelo de la
   lista (con el ratón o con las flechas y Enter).
2. Elige el origen; cada opción muestra cuántas unidades hay y cuántas se
   pueden mover.
3. Las **unidades identificadas** (con serie, inventario o resguardo) se
   marcan una por una. Las **unidades sin identificar** se mueven por cantidad
   y el sistema elige cuáles, primero las disponibles.
4. Escribe el nombre o el código del destino (solo aparecen ubicaciones
   activas y distintas del origen) y escribe el motivo.
5. Revisa el resumen y confirma.

Reglas que el servidor vuelve a comprobar al guardar:
- La cantidad no puede ser 0, negativa ni mayor que la disponible.
- El origen y el destino deben ser distintos, y el destino debe estar activo.
- Las unidades **prestadas no se mueven**; se podrán mover al devolverse.
- Si otro usuario movió las unidades mientras tanto, la operación se cancela
  completa y se pide actualizar la página.

**Desde el formulario de artículos:** al registrar, la ubicación elegida se
guarda como "Asociación" en el historial. Al editar, cambiar la ubicación
registra un traslado y aparece un campo opcional para el motivo.

## 5. Historial de movimientos

**Ubicaciones → Historial de movimientos** muestra cada movimiento en una fila:
tipo, fecha y folio; artículo y cantidad; el recorrido "origen → destino" (al
pulsar una ubicación se abre su contenido); quién lo registró y el motivo.

Filtros:
- Artículo, serie o número de inventario.
- Ubicación: exacta, o "Todo …" para incluir sus gavetas y cajas.
- Usuario, tipo y rango de fechas.

Los movimientos **no se editan ni se borran**. Si uno fue un error, usa
**Corregir**, escribe el motivo y el sistema devuelve las unidades a su
ubicación anterior con un movimiento nuevo de tipo "Corrección" ligado al
original. Un movimiento solo se puede corregir una vez y las correcciones no se
corrigen; para otro cambio registra un traslado nuevo.

## 6. Códigos QR

- **Ver QR / Descargar PNG** (en Ver contenido): la etiqueta descargada incluye
  LABCONTROL, el nombre, el QR, el código y la ubicación superior.
- **Imprimir varias:** en Ubicaciones marca las casillas y pulsa "Imprimir
  etiquetas". Se abre una hoja con etiquetas de 5 × 6 cm.
- El QR contiene una URL a la ubicación, sin datos del inventario. La cámara normal del celular puede abrirla; no se requiere autenticación para la consulta de solo lectura. El lector integrado sigue aceptando etiquetas antiguas. Consulta `QR_CELULAR.md`.

## 7. Escanear QR

**Ubicaciones → Escanear QR**:
- **Activar cámara:** apunta a la etiqueta y se abre su contenido.
- **Usar una foto del QR:** en un celular puede abrir directamente la cámara.
- **Lector USB o Bluetooth:** deja el cursor en "Código de ubicación" y
  escanea; el lector escribe el código y presiona Enter.
- **Manual:** escribe `UBI-000001` y pulsa "Buscar ubicación".

| Situación | Qué muestra |
|---|---|
| Sin permiso de cámara | Explica cómo permitirlo y ofrece las otras opciones. |
| Sin cámara o navegador sin soporte | Sugiere el lector externo o la captura manual. |
| Página sin HTTPS (fuera de localhost) | Explica que el navegador lo exige. |
| QR de otro sistema o dañado | "Este QR no pertenece a LabControl" o "No se encontró un QR legible". |
| Código inexistente | "No existe ninguna ubicación con el código …". |
| Ubicación eliminada | Indica que fue eliminada y sugiere retirar la etiqueta. |
| Ubicación inactiva | Abre su contenido con el aviso de que está inactiva. |

## 8. Búsqueda y filtros del inventario

En **Inventario completo, contable y no contable** (y también en Historial de
movimientos, Daños y el historial de Préstamos) los resultados se actualizan
al escribir o al cambiar un filtro:
- El buscador también encuentra por código (`UBI-000005`) y por ubicación
  superior: al buscar "Laboratorio de Redes" aparecen también las unidades de
  sus gavetas.
- **Ubicación:** "Todo Laboratorio X" incluye sus gavetas y cajas,
  "Laboratorio X — directamente" solo lo que está en el laboratorio, y
  "Sin ubicación" muestra lo que no tiene lugar asignado.
- También hay filtros por tipo de ubicación y disponibilidad. El inventario
  completo agrega el filtro Inventario (contable o no contable).
- El inventario contable muestra la distribución, por ejemplo
  `Laboratorio L1 / Gaveta 01 (5) · Almacén (2)`.
- La ficha del artículo muestra la tabla **Distribución por ubicación** con
  botones para trasladar.

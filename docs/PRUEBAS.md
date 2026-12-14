# Resultados de pruebas — LabControl v1.1.0

Fecha: 13-12-2026. Entorno: Windows 11, WAMP (Apache 2.4.62, PHP 8.3.14,
MySQL 9.1.0) y el navegador integrado de la aplicación de escritorio de Claude,
basado en Chromium.

Se separan las pruebas **ejecutadas**, con su resultado real, de las
**pendientes**, que no se pudieron hacer en este entorno.

## 1. Pruebas ejecutadas

### 1.1 Sintaxis
| Prueba | Resultado |
|---|---|
| `php -l` en todos los archivos PHP nuevos y modificados | Sin errores |
| `node --check` en todos los JS nuevos y modificados | Sin errores |

### 1.2 Base de datos (`tests/pruebas_bd.php`, en `db_laboratorio_pruebas`)
**29 de 29 correctas.**

Cubre:
- Generación y formato del código.
- Código inmutable.
- Jerarquías inválidas: gaveta en almacén, caja en gaveta, principal con
  superior, ubicación como su propia superior.
- Nombres duplicados por ubicación superior.
- Baja con unidades o dependientes.
- Unidad asignada a una ubicación inactiva.
- CHECK de movimientos.
- Historial que no se puede actualizar ni borrar.
- FK RESTRICT.

### 1.3 Lógica de ubicaciones y traslados (`tests/pruebas_movimientos.php`)
**49 de 49 correctas.** La misma prueba se repitió después de las
correcciones, otra vez con 49 de 49.

| Grupo | Casos |
|---|---|
| Ubicaciones | Altas válidas, 7 rechazos de jerarquía o nombre, mismo nombre en otra superior, renombrar conserva el código |
| Asociación y traslado | Asociación de 10 unidades, traslado de 4, distribución 6/4 con suma 10, una fila de historial por unidad |
| Validaciones | Cantidad mayor que la existente (y nada se movió), 0, negativa, origen = destino, motivo vacío, destino inactivo, unidad de otro artículo, cantidad sin identificar en artículo con series, unidad prestada |
| Contenido | Resumen por disponibilidad, resumen con dependientes |
| Corrección | Revierte las unidades, no se corrige dos veces, una corrección no se corrige, historial inmutable |
| Eliminación | Bloqueo con unidades, bloqueo con dependientes, baja lógica, restauración con el mismo código |
| Concurrencia (dos conexiones) | B queda bloqueada mientras A no confirma; al confirmar A, B recibe "ya no se encuentra en el origen"; las 10 unidades quedan solo en el destino de A |
| Códigos | Acepta `LABCONTROL:UBI-…` y minúsculas; rechaza URL externa, código incompleto e inyección |

### 1.4 Migración
| Prueba | Resultado |
|---|---|
| Migración sobre copia de la base (dos veces, idempotente) | Correcta |
| Validación tras migrar (24 comprobaciones) | Todas OK |
| Reversión sobre copia y comparación de estructura con la original | Idéntica en las 3 tablas afectadas |
| Migración de la base local `db_laboratorio` (con respaldo previo) | Correcta, 24 comprobaciones OK |
| `db/db_laboratorio .sql` importado en una base vacía + validación + `pruebas_bd.php` | Correcta; única ADVERTENCIA esperada: sin administrador |

### 1.5 Navegador (con `localhost` y un administrador de prueba)
| Prueba | Resultado |
|---|---|
| Listado de ubicaciones con conteos y filtros | Correcto |
| Alta de gaveta con el modal (el selector oculta aulas como superiores) | Correcto, código UBI-000007 |
| Modificar ubicación | Correcto; el código no cambia |
| **XSS:** nombre `<img src=x onerror=…>` | Se muestra escapado; no se crea ninguna imagen |
| **CSRF:** modificar o eliminar sin token, y eliminar por GET | Rechazado con mensaje genérico |
| Id no numérico o inexistente | Mensaje claro, sin errores internos |
| Eliminar laboratorio con 54 unidades | Bloqueado con explicación |
| Eliminar gaveta vacía con confirmación | Baja lógica correcta; conserva los filtros |
| Ver contenido (laboratorio y gaveta) | Correcto |
| QR en pantalla y PNG de la etiqueta, decodificados con jsQR | Ambos leen `LABCONTROL:UBI-000006` |
| Hoja de etiquetas con ids válidos e inválidos | Ignora los inválidos; ambos QR se leen bien |
| Resolución de códigos | Válido, minúsculas, inexistente, URL externa, incompleto e HTML: todos con la respuesta esperada |
| Escaneo desde la **foto** de una etiqueta PNG | Decodifica y abre el contenido de UBI-000007 |
| Asociar 1 unidad identificada a la gaveta (resumen + confirmación) | Correcto |
| Corrección del movimiento desde el historial | Correcto; el original queda marcado "Corregido por …" |
| Filtros del historial: ubicación exacta, grupo, valor inválido | Correctos |
| Editar artículo cambiando su ubicación, con motivo, y revertir | Correcto; queda en el historial y en la distribución |
| Alta rápida de ubicación desde el formulario de artículos | Validación y cancelación correctas (no se guardó) |
| Inventario completo, contable y no contable con los filtros nuevos y búsqueda AJAX por código | Correctos |
| Búsqueda AJAX con `' OR 1=1 --` y ubicación `1 OR 1=1` | 0 resultados, sin errores |
| Páginas existentes (inicio, préstamos, uso, daños, fuera de servicio, reportes, CSV, responsables, formulario, ficha) | Responden 200 sin errores PHP |
| Ventana emergente global (Ver contenido) a 1280 px | Centrada: 80 px a cada lado, 40 px arriba y abajo |
| Filtro en tiempo real en Ubicaciones (escribir "aula", cambiar el tipo, borrar) | La tabla cambia sin pulsar Filtrar; el foco se queda en el campo; la URL guarda los filtros |
| Modificar, casillas y Eliminar con confirmación después de filtrar | Funcionan; la confirmación aparece una sola vez |
| Filtros en tiempo real en Historial, Inventario completo, Daños e historial de Préstamos | Correctos |
| Buscador escribible en Trasladar ("swit", flechas + Enter, código "ubi-000005", sin coincidencias) | Correcto |
| Ventana emergente: Ver contenido → Detalles → Editar → Regresar → Regresar | Vuelve a Detalles y luego a Ver contenido sin cerrar; "Regresar" se oculta en la primera pantalla |
| Ventana emergente: Ver contenido → Trasladar → Regresar | Vuelve a Ver contenido |
| Submenús de Inventario, Agregar artículo, Ubicaciones e Historial | Solo muestran las opciones de su sección |
| Historial rediseñado a 1366 px | 5 columnas legibles, filtros en dos filas |
| Paginación en Ver contenido (16 artículos) | 2 páginas (10 + 6) con ‹ › y "1–10 de 16"; acciones en una línea |
| Paginación en Ubicaciones (tamaño 3 solo para la prueba) + "seleccionar todas" + filtro en vivo | Selecciona solo la página visible; al filtrar se vuelve a paginar |
| Responsables, Préstamos activos, Uso de equipos y ficha del artículo | Cargan sin errores; Préstamos y Uso no tienen registros en la base local, así que su paginación no se vio |
| Cerrar la ventana emergente después de una operación (página con aviso de éxito) | La página de atrás se recarga y muestra la Gaveta 01 con 1 unidad |
| Cerrar la ventana después de solo consultar (Ver contenido → Detalles) | No se recarga |
| Vista móvil 375 px (ubicaciones, contenido, traslado, historial, escaneo, inventario) | Sin desbordamiento horizontal |

Movimientos que quedaron en la base local por estas pruebas (el historial no
se puede borrar): 2 traslados y 1 corrección de la unidad #14 (Router Cisco),
todos con motivos que dicen "prueba". La unidad terminó en su lugar original.
La Gaveta 01 (UBI-000007) quedó eliminada lógicamente.

### 1.6 Errores encontrados durante las pruebas y ya corregidos
1. Cada botón enviaba **dos** peticiones: `navegacion.js` repetía la
   inicialización de `app.js`. Ya existía en v1.0.0.
2. La hoja de etiquetas no dibujaba los QR, porque no carga `app.js`.
3. El folio usaba la hora UTC de PHP en lugar de la hora local de MySQL.
4. El filtro de ubicación del historial no distinguía ubicación exacta de
   ubicación con dependientes.
5. El navegador conservaba JS viejo en caché; ahora los recursos llevan
   versión.
6. El patrón de validación de serie, inventario y resguardo era inválido
   (ya existía).

## 2. Pruebas pendientes (no ejecutadas)

| Prueba | Por qué no se ejecutó | Cómo hacerla |
|---|---|---|
| Escaneo con **cámara real** | El navegador de pruebas no tiene cámara | Abrir *Escanear QR* en un celular o laptop con cámara (localhost o HTTPS) y leer una etiqueta impresa |
| Mensajes de **permiso denegado** y **sin cámara** | Requieren hardware y diálogos del navegador | Negar el permiso o usar un equipo sin cámara |
| **Impresión física** de etiquetas (tamaño 5 × 6 cm) | Sin impresora | Imprimir la hoja a escala 100 % y medir |
| **Lector USB o Bluetooth** | Sin lector | Escanear con el cursor en "Código de ubicación" |
| Navegadores Firefox y Safari | Solo hubo Chromium disponible | Repetir 1.5 en esos navegadores |
| Lector de pantalla (NVDA o VoiceOver) | No disponible | Recorrer los formularios con teclado y lector |
| **Registro de un artículo nuevo** por el formulario (crea una ASIGNACION) | Se evitó crear artículos en la base real; la lógica sí se probó en consola | Registrar un artículo con ubicación y revisar el historial |
| Traslado de unidades **prestadas** o dañadas en el navegador | No hay préstamos en la base local; se probó en consola | Prestar una unidad e intentar trasladarla |
| Foto de ubicación (subir, reemplazar, quitar) | El navegador de pruebas no permite elegir archivos | Subir una imagen desde Modificar ubicación |
| Recorrido completo de préstamos, devoluciones y daños | Solo se verificó que las páginas cargan | Hacer un préstamo, devolverlo y reportar un daño |

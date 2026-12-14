# LabControl — Fase 1: Diagnóstico y plan de implementación

> Documento original de la fase 1 (13-12-2026). Las decisiones D1–D8 de la sección 14 se aprobaron con las recomendaciones. Diferencias con lo implementado: se agregó el tipo de movimiento RETIRO; el token CSRF es por sesión (no de un solo uso); `tbl_usuarios` ya existía en la base local y se conservó su estructura. El resultado final está en `ENTREGA_v1.1.0.md`.

**Actualización:** ubicaciones jerárquicas, asociación y traslado de artículos, historial y códigos QR
**Fecha del análisis:** 13-12-2026 · **Estado:** pendiente de aprobación (no se ha modificado ningún archivo ni la base de datos)

---

## 0. Resumen ejecutivo

1. **El inventario de LabControl ya es "por unidad física".** Cada fila de `tbl_unidades_inventario` es una pieza física, y las cantidades se calculan con `COUNT(*)`. Esto resuelve casi todo el requerimiento de distribución: *"Cable HDMI 10 = Gaveta 01: 5, Caja 02: 3, Almacén: 2"* son 10 unidades con distinta `idUbicacion`. **No hace falta (ni conviene) crear una tabla de cantidades por ubicación**; la suma siempre coincide con el inventario porque no existe un dato redundante que pueda desincronizarse.
2. **Hallazgo crítico:** el código usa la tabla `tbl_usuarios` (login, responsables), pero **no existe** ni en `db/db_laboratorio .sql` ni en la base local `db_laboratorio`. Con lo que hay en el repositorio **no es posible iniciar sesión**. El historial de movimientos necesita esa tabla (usuario responsable), así que la migración debe resolverlo.
3. La administración de ubicaciones actual es mínima (solo nombre + `bActivo`), y su **eliminación es física y deja artículos sin ubicación**, lo contrario a lo que pide esta actualización.
4. **No existe protección CSRF** en ninguna operación y las eliminaciones se hacen por enlaces GET.
5. Propuesta: ampliar `tbl_ubicaciones` (tipo, ubicación superior, código permanente, posición, foto), agregar **2 tablas** de historial (`tbl_movimientos_ubicacion` + detalle por unidad), crear `tbl_usuarios` si no existe, y extender las pantallas existentes de *Ubicaciones*, *Formulario de artículo*, *Detalle* y los buscadores. QR generado y leído **localmente** (sin servicios externos).

---

## 1. Revisión de Git (Fase 2 se ejecuta solo tras aprobación)

| Aspecto | Estado actual |
|---|---|
| Repositorio | Sí existe (`C:\wamp64\www\LabControl\.git`). **No se reinicializará.** |
| Rama | `main` (única), limpia, sincronizada con `origin/main` |
| Remoto | `https://github.com/johanna8888/LabControl.git` |
| Commits | 4 (`9712` primera versión → `76b9` 11-11-2026) |
| Etiquetas | **Ninguna** (no existe `v1.0.0`) |
| `.gitignore` | **No existe** |
| ZIP entregado | Idéntico a la carpeta (verificado con `diff`, excluyendo `.git`) |
| Archivos sensibles versionados | `php/includes/conexion.php` (usuario `root`, contraseña vacía — local), `uploads/**` (imágenes reales de artículos y daños) |
| Otros | `.git/gk/` (configuración de GitKraken, local) |

**Propuesta:** etiquetar el `main` actual como `v1.0.0` (solo local), crear `feature/ubicaciones-qr`, agregar `.gitignore` (respaldos SQL, `uploads/*` nuevos, archivos de entorno). No haré `push` ni merge a `main` sin tu aprobación. Que `uploads/` deje de versionarse es decisión tuya (ver §12).

---

## 2. Arquitectura actual

```
LabControl/
├── index.php                  → redirige a login o panel
├── .htaccess                  → solo DirectoryIndex
├── css/  (10 hojas, cargadas en orden fijo desde encabezado.php)
├── js/   (app.js = punto de entrada; un archivo por responsabilidad)
├── db/db_laboratorio .sql     → volcado (DESACTUALIZADO: sin tbl_usuarios)
├── php/
│   ├── includes/ config, conexion (PDO), funciones, autenticacion, encabezado, pie
│   ├── index.php, login.php, logout.php
│   └── modulos/ inventario/ prestamos/ danos/ reportes/
└── uploads/ articulos/ danos/
```

- **Stack:** PHP 8.3 (WAMP) + PDO MySQL (prepares reales, `ERRMODE_EXCEPTION`), HTML/CSS/JS sin frameworks. SweetAlert2 y ExcelJS desde CDN.
- **Servidor local:** MySQL 9.1.0. El volcado proviene de MySQL 8.4.7 → los scripts se escribirán compatibles con **MySQL ≥ 8.0.16** (soporte real de `CHECK`).
- **Patrones de la UI que reutilizaré:** `hero`, `seccion`, `cabecera-seccion-inline`, `tabla-responsive`, `etiqueta etiqueta-verde/amarilla/roja`, `boton / boton-secundario / boton-peligro`, `modal-interno` + `modal-ubicacion`, popup global con `iframe` (`data-popup-url`, `?popup=1`, `postMessage('recargar-y-cerrar-popup')`), confirmaciones `data-confirmar` con SweetAlert, mensajes `?mensaje=&tipo=error`, paginación `renderizarPaginacion()`, búsqueda AJAX con debounce (`buscar_inventario.php` + `busqueda.js`).
- **Paleta:** variables `--azul-*`, `--verde`, `--amarillo`, `--rojo`, `--radio: 16px`, tipografía "Segoe UI". Se usarán sin cambios.
- **Convenciones de nombres:** tablas `tbl_` plural; PK `id<Entidad>`; prefijos húngaros `v` (varchar/text), `e` (enum), `b` (booleano), `dt` (fecha), `i` (entero); restricciones `fk_`, `uq_`, `idx_`; funciones PHP/JS en español camelCase (`consultarInventarioCompleto`, `inicializarNuevaUbicacion`).

---

## 3. Cómo funciona hoy

### 3.1 Ubicaciones
- `tbl_ubicaciones(idUbicacion, vNombreUbicacion UNIQUE, bActivo)` — 6 registros: Aula B14, Aula B3, Aula B4, Aula B5, Laboratorio L1, Laboratorio de Redes (53 de las 58 unidades están aquí).
- `ubicaciones.php`: listado con conteo de unidades, modal para agregar/modificar nombre.
- `guardar_ubicacion.php` / `actualizar_ubicacion.php`: AJAX JSON, validan nombre duplicado (sin distinguir mayúsculas), reactivan si `bActivo = 0`.
- `eliminar_ubicacion.php`: **GET**, pone `idUbicacion = NULL` en las unidades y hace **`DELETE` físico**.
- `formulario.php`: select "Ubicación actual" + opción "+ Otra ubicación…" que abre un modal de alta rápida.
- Filtro por ubicación solo en *Inventario completo*; las vistas contable/no contable buscan por nombre de ubicación con `LIKE`.

### 3.2 Inventario contable / no contable
- `tbl_articulos` = el "producto" (nombre, marca/modelo, tipo de inventario).
- `tbl_unidades_inventario` = cada pieza física (serie, número de inventario único, resguardo, ubicación, responsable, estado físico, disponibilidad).
- **CONTABLE:** se registra por lote (hasta 100 unidades bajo el mismo artículo); la vista contable agrupa y cuenta.
- **NO_CONTABLE:** `guardar.php` crea un artículo nuevo por cada alta, **pero** los datos existentes tienen artículos no contables con varias unidades (Router Cisco = 22, Switches Cisco = 17). El sistema debe seguir tolerando ambos casos.
- **Préstamos y daños se vinculan a la unidad** (`idUnidadInventario`), y la disponibilidad (`eDisponibilidad`) la mantienen esos módulos:
  - préstamo → `PRESTADO`; devolución → `DISPONIBLE` o `NO_DISPONIBLE` si hay daño abierto;
  - daño → `idEstadoFisico = 2 (DAÑADO)` + `NO_DISPONIBLE`; "Fuera de servicio" → `NO_DISPONIBLE`.

### 3.3 Conclusión para "artículos por cantidad" vs "identificados"
No existen hoy artículos administrados por cantidad sin filas individuales: **todo** está modelado por unidad. Lo que sí existe son unidades **sin identificadores** (sin serie ni número de inventario). Por eso propongo:
- **Unidades con identificador** (serie / inventario / resguardo): se seleccionan una a una (casillas).
- **Unidades sin identificador:** se indica una **cantidad** y el servidor elige N unidades movibles de ese artículo en ese origen (bloqueadas con `FOR UPDATE`).

Así se cumple el requerimiento sin una estructura paralela que rompa préstamos y daños (que apuntan a unidades concretas).

---

## 4. Análisis de la base de datos actual

### 4.1 Relaciones existentes

| # | Relación | Cardinalidad | FK / acción | Evaluación |
|---|---|---|---|---|
| R1 | Artículo → Unidades | 1:N (1..1 — 0..N) | `fk_unidad_articulo` RESTRICT / CASCADE | Correcta |
| R2 | Ubicación → Unidades | 1:N (0..1 — 0..N) | `fk_unidad_ubicacion` **SET NULL** / CASCADE | Cardinalidad correcta; **la acción SET NULL contradice** "no eliminar ubicaciones con artículos" → cambiar a RESTRICT |
| R3 | Responsable → Unidades | 1:N (0..1 — 0..N) | SET NULL / CASCADE | Correcta (fuera de alcance) |
| R4 | Estado físico → Unidades | 1:N (1..1 — 0..N) | RESTRICT / CASCADE | Correcta |
| R5 | Unidad → Imágenes | 1:N (1..1 — 0..N) | CASCADE / CASCADE | Aceptable: la imagen depende de la unidad y las unidades no se borran físicamente |
| R6 | Unidad → Préstamos | 1:N (1..1 — 0..N) | RESTRICT / CASCADE | Correcta; la **devolución** está en la misma fila del préstamo (1:1 implícito) |
| R7 | Unidad → Reportes de daño | 1:N (1..1 — 0..N) | RESTRICT / CASCADE | Correcta |
| R8 | Persona → Responsable | 1:N en BD (sin UNIQUE) | SET NULL / CASCADE | El código lo trata como **1:1** (`asociarPersonaConResponsable`) → falta `UNIQUE(idPersona)` |
| R9 | Responsable → Usuario | 1:1 (0..1 — 0..1) en código | **tabla inexistente** | Ver hallazgo crítico |
| R10 | Persona ↔ Préstamo / Daño | Implícita (se copian nombre, tipo, identificador) | **sin FK** | Viola 3FN (datos de persona repetidos). Fuera de alcance; se documenta |

### 4.2 Normalización

- **1FN:** cumple en general (sin listas separadas por comas almacenadas; `GROUP_CONCAT` solo se usa en consultas). Observación de datos: `vNumeroSerie` contiene valores como `R1…R7` repetidos en muchas unidades, que parecen **posición en rack**, no números de serie. No se tocará (no se agregan estantes como ubicación), pero conviene revisarlo.
- **2FN:** cumple (no hay claves compuestas en uso).
- **3FN — desviaciones encontradas (documentadas, no se corrigen en esta actualización salvo R2/R8):**
  - `tbl_prestamos` y `tbl_reportes_dano` repiten nombre / tipo / identificador de la persona.
  - `tbl_responsables.vTipoResponsable` es derivable de `tbl_personas.eTipoPersona`.
  - `tbl_unidades_inventario.vRutaImagen` duplica la primera imagen de `tbl_imagenes_inventario` (desnormalización intencional "por compatibilidad", mantenida por `guardar.php`).
  - `eDisponibilidad` es un estado derivado de préstamos y daños; está desnormalizado a propósito y lo mantienen los módulos. **Lo reutilizaré** como fuente de verdad para distinguir disponibles / prestadas / no disponibles.
- **Tipos:** `tbl_personas.vIdentificador` es `varchar(8)` y en préstamos/daños es `varchar(60)` (inconsistente, fuera de alcance).
- **Sin `CHECK`, sin triggers, sin procedimientos almacenados.**

### 4.3 Integridad de los datos actuales (consultas de solo lectura ejecutadas)
- 0 unidades sin ubicación · 0 FK huérfanas · 58 unidades activas · 0 préstamos · 0 daños · 0 imágenes en BD.
- Nombres de ubicación únicos → compatibles con la nueva restricción por ubicación superior.

### 4.4 Diagrama ER **actual** (pata de cuervo, notación Mermaid)

```mermaid
erDiagram
    tbl_articulos ||--o{ tbl_unidades_inventario : "tiene (1..1 / 0..N)"
    tbl_ubicaciones |o--o{ tbl_unidades_inventario : "aloja (0..1 / 0..N)"
    tbl_responsables |o--o{ tbl_unidades_inventario : "resguarda (0..1 / 0..N)"
    tbl_estados_fisicos ||--o{ tbl_unidades_inventario : "califica (1..1 / 0..N)"
    tbl_unidades_inventario ||--o{ tbl_imagenes_inventario : "ilustra"
    tbl_unidades_inventario ||--o{ tbl_prestamos : "se presta (incluye devolución)"
    tbl_unidades_inventario ||--o{ tbl_reportes_dano : "se reporta"
    tbl_personas |o--o{ tbl_responsables : "es (sin UNIQUE)"
    tbl_responsables |o--o| tbl_usuarios : "tiene cuenta (TABLA FALTANTE)"

    tbl_articulos { int idArticulo PK
        varchar vNombre
        varchar vMarcaModelo
        enum eTipoInventario "CONTABLE|NO_CONTABLE"
        tinyint bActivo }
    tbl_unidades_inventario { int idUnidadInventario PK
        int idArticulo FK
        int idUbicacion FK "NULL"
        int idResponsable FK "NULL"
        tinyint idEstadoFisico FK
        varchar vNumeroSerie
        varchar vNumeroInventario UK
        varchar vNumeroResguardo
        enum eDisponibilidad "DISPONIBLE|PRESTADO|NO_DISPONIBLE"
        tinyint bActivo }
    tbl_ubicaciones { int idUbicacion PK
        varchar vNombreUbicacion UK
        tinyint bActivo }
    tbl_responsables { int idResponsable PK
        int idPersona FK "NULL"
        varchar vNombreResponsable UK }
    tbl_personas { int idPersona PK
        enum eTipoPersona
        varchar vIdentificador }
    tbl_estados_fisicos { tinyint idEstadoFisico PK
        varchar vNombreEstado UK
        tinyint bPermitePrestamo }
    tbl_prestamos { int idPrestamo PK
        int idUnidadInventario FK
        varchar vNombrePersona "copia"
        enum eEstadoPrestamo }
    tbl_reportes_dano { int idReporteDano PK
        int idUnidadInventario FK
        enum eEstadoReporte }
    tbl_imagenes_inventario { int idImagenInventario PK
        int idUnidadInventario FK }
    tbl_usuarios { int idUsuario PK
        int idResponsable FK "inferida del código"
        varchar vUsuario }
```

---

## 5. Hallazgos (diagnóstico)

### 5.1 Críticos
| ID | Hallazgo | Impacto | Propuesta |
|---|---|---|---|
| C1 | `tbl_usuarios` no existe en el SQL ni en la BD local, pero `login.php`, `responsables.php`, `guardar_responsable.php` y `eliminar_responsable.php` la usan | No se puede iniciar sesión con el repo actual; el historial no puede registrar al usuario | La migración la crea **solo si no existe**, con la estructura deducida del código (§7.3), y un script CLI para crear el primer administrador (no hay forma de crearlo desde la UI sin estar autenticado) |
| C2 | `eliminar_ubicacion.php` borra físicamente y deja unidades sin ubicación | Pérdida de información | Eliminación controlada + baja lógica (§7.1) |
| C3 | Sin protección CSRF; eliminaciones por GET (`eliminar.php`, `eliminar_ubicacion.php`, `eliminar_responsable.php`) | Un enlace externo puede ejecutar acciones con la sesión del usuario | Token CSRF en todo lo nuevo y lo que se modifique; eliminaciones por POST |

### 5.2 Seguridad (adicionales)
- `buscar_inventario.php` devuelve `$error->getMessage()` al cliente (puede exponer SQL); `guardar.php` y otros muestran mensajes de `PDOException`. → Se corrige en los archivos que se modifiquen (mensajes genéricos + `error_log`).
- `devolver.php` inserta un nombre dentro de `<script>` con `addslashes` (riesgo XSS menor). Fuera de alcance; se documenta.
- El receptor de `postMessage` no valida `evento.origin` (riesgo bajo). Se documenta; se puede corregir al tocar `popup.js`.
- `uploads/` no impide la ejecución de scripts (mitigado porque `guardarImagen()` valida MIME y renombra). → Agregar `uploads/.htaccess` que bloquee PHP.
- Dependencias por CDN (SweetAlert2, ExcelJS). Las bibliotecas QR serán **locales**.
- Autorización: el único rol es `ADMINISTRADOR`; todos los usuarios autenticados operan inventario. **No se agregan roles**; las nuevas acciones exigen sesión válida + CSRF.

### 5.3 Calidad de código detectada (se corrige solo lo que se toque)
- `popup.js`: `registrarListenersPopup` (×3), `aplicarModoPopup`, `inicializarMensajesPopup`, `inicializarPopupGlobal` definidas más de una vez (la última gana). `validaciones.js`: `inicializarValidacionArchivos` duplicada.
- `detalle.php`: la sección "Unidades registradas" se imprime **dos veces** (una dentro de `<aside class="ficha-imagen">`). → Se corrige porque ese archivo se modifica.
- `require_once` repetidos al inicio de varios endpoints (inofensivo).

---

## 6. Qué existe, qué se reutiliza y qué se amplía

| Requerimiento | Existe hoy | Acción |
|---|---|---|
| Administración de ubicaciones | Parcial (nombre) | **Ampliar** `ubicaciones.php` y sus endpoints |
| Tipos y jerarquía | No | Nuevas columnas en `tbl_ubicaciones` |
| Asociar artículos a ubicación | Parcial (1 select en el formulario) | Ampliar formulario + acción en "Ver contenido" usando el **mismo procedimiento de traslado** |
| Distribución de un artículo en varias ubicaciones | Sí, implícita (unidades) | Mostrarla (detalle y buscadores) |
| Traslados / historial | No | Nuevas pantallas + 2 tablas |
| QR / etiquetas / escaneo | No | Nuevo (bibliotecas locales) |
| Buscadores y filtros | Sí (`consultarInventario*`, `busqueda.js`) | **Ampliar** las funciones existentes, sin buscador paralelo |
| Ventanas emergentes, confirmaciones, mensajes | Sí | Reutilizar tal cual |
| Carga de imágenes validada | Sí (`guardarImagen`) | Reutilizar para la foto de la ubicación |

---

## 7. Diseño propuesto de base de datos

### 7.1 `tbl_ubicaciones` (ampliación, sin perder datos)

| Campo | Tipo | Nulo | Default | Notas |
|---|---|---|---|---|
| idUbicacion | INT UNSIGNED AI | NO | — | PK (existente) |
| vCodigoUbicacion | CHAR(10) | NO | — | **UNIQUE**, formato `UBI-000001`, permanente; un trigger impide modificarlo |
| vNombreUbicacion | VARCHAR(120) | NO | — | existente; único **dentro de la misma ubicación superior** |
| eTipoUbicacion | ENUM('LABORATORIO','ALMACEN','GAVETA','CAJA' [, 'AULA'?]) | NO | — | ver decisión D2 |
| idUbicacionPadre | INT UNSIGNED | SÍ | NULL | FK recursiva → `tbl_ubicaciones` ON DELETE RESTRICT ON UPDATE RESTRICT |
| iClavePadre | INT UNSIGNED (generada STORED) | NO | `IFNULL(idUbicacionPadre,0)` | Solo para `UNIQUE(iClavePadre, vNombreUbicacion)` (MySQL permite varios NULL en UNIQUE; esto evita dos "Laboratorio L1" principales) |
| vDescripcionPosicion | VARCHAR(255) | SÍ | NULL | "Caja azul encima de la Gaveta 03" |
| vRutaFoto | VARCHAR(255) | SÍ | NULL | foto de referencia opcional (`uploads/ubicaciones/`) |
| bActivo | TINYINT(1) | NO | 1 | existente: **estado** activa / inactiva |
| dtFechaBaja | DATETIME | SÍ | NULL | **baja lógica** (eliminada); conserva código y trazabilidad |
| dtFechaRegistro / dtFechaActualizacion | DATETIME | NO | CURRENT_TIMESTAMP | auditoría |

**Reglas de jerarquía (máximo 2 niveles → no pueden existir ciclos):**

| Tipo | Ubicación superior permitida |
|---|---|
| LABORATORIO, ALMACEN (y AULA si se aprueba) | ninguna (principal) |
| GAVETA | LABORATORIO (¿también ALMACEN? → D5) |
| CAJA | LABORATORIO o ALMACEN (su posición sobre una gaveta se describe en `vDescripcionPosicion`) |

Cómo se garantiza:
- `CHECK` (nivel de fila): principales con `idUbicacionPadre IS NULL`; gavetas/cajas con `idUbicacionPadre IS NOT NULL`. *(MySQL prohíbe `CHECK` sobre columnas con acciones FK CASCADE/SET NULL y sobre columnas AUTO_INCREMENT; por eso la FK recursiva usa RESTRICT y la regla "no ser su propia superior" va en trigger.)*
- Triggers `BEFORE INSERT/UPDATE`: la superior debe existir, ser de tipo principal compatible y no estar dada de baja; una ubicación no puede ser su propia superior; no se puede convertir en gaveta/caja una ubicación que tiene dependientes.
- Las mismas reglas se validan antes en PHP para dar mensajes claros (la BD es la red de seguridad).

**Código permanente:** se genera en el servidor dentro de la transacción como siguiente consecutivo (`UBI-` + 6 dígitos); `UNIQUE` evita duplicados ante concurrencia (reintento); no depende del nombre, por lo que **renombrar no invalida el QR impreso**. Los códigos de ubicaciones dadas de baja **no se reutilizan**.

**Migración de las 6 existentes:** `Laboratorio L1` y `Laboratorio de Redes` → LABORATORIO; `Aula B3/B4/B5/B14` → según D2. Todas reciben código `UBI-000001…000006` en orden de `idUbicacion`.

### 7.2 Historial: `tbl_movimientos_ubicacion` + `tbl_movimientos_ubicacion_detalle`

Un movimiento (cabecera) traslada **una o más unidades** de un origen a un destino → relación **N:N** entre movimientos y unidades, resuelta con tabla asociativa.

**`tbl_movimientos_ubicacion`**
| Campo | Tipo | Nulo | Notas |
|---|---|---|---|
| idMovimiento | INT UNSIGNED AI | NO | PK |
| vFolioMovimiento | VARCHAR(30) | NO | UNIQUE, `M-20261213-153000-A1B2C3` (mismo estilo que `vFolioPrestamo`) |
| eTipoMovimiento | ENUM('ASIGNACION','TRASLADO','CORRECCION') | NO | ASIGNACION = desde "sin ubicación" |
| idUbicacionOrigen | INT UNSIGNED | SÍ | FK → ubicaciones RESTRICT (NULL = sin ubicación) |
| idUbicacionDestino | INT UNSIGNED | SÍ | FK → ubicaciones RESTRICT (NULL = se retira la ubicación) |
| idUsuario | INT UNSIGNED | NO | FK → `tbl_usuarios` RESTRICT |
| vMotivo | VARCHAR(255) | NO | obligatorio |
| idMovimientoCorregido | INT UNSIGNED | SÍ | FK recursiva RESTRICT (solo en CORRECCION) |
| dtFechaMovimiento | DATETIME | NO | DEFAULT CURRENT_TIMESTAMP, índice |

`CHECK`: origen ≠ destino; al menos uno no nulo; `CORRECCION ⇔ idMovimientoCorregido NOT NULL`.

**`tbl_movimientos_ubicacion_detalle`**
| Campo | Tipo | Notas |
|---|---|---|
| idMovimiento | INT UNSIGNED | PK compuesta + FK RESTRICT |
| idUnidadInventario | INT UNSIGNED | PK compuesta + FK RESTRICT; índice propio |

- **Cantidad** = `COUNT(detalle)` (no se almacena → 3FN). El artículo se obtiene de la unidad.
- **Inmutabilidad:** triggers `BEFORE UPDATE` / `BEFORE DELETE` en ambas tablas que lanzan `SIGNAL SQLSTATE '45000'`. Una corrección es un **nuevo** movimiento `CORRECCION` que referencia al original y devuelve las unidades (si siguen donde las dejó el original).
- El historial empieza con la migración (no se inventan movimientos "iniciales" sin usuario real).

### 7.3 `tbl_usuarios` (solo si no existe; estructura deducida del código)
`idUsuario` PK · `idResponsable` INT UNSIGNED NULL **UNIQUE** FK → responsables ON DELETE SET NULL (relación **1:1**, 0..1 — 0..1) · `vUsuario` VARCHAR(60) UNIQUE · `vNombreCompleto` VARCHAR(150) · `vPasswordHash` VARCHAR(255) · `eRol` ENUM('ADMINISTRADOR') · `bActivo` · `dtUltimoAcceso` NULL · `dtFechaRegistro`.
Si tienes otra base con esa tabla, **usaré la tuya** en lugar de deducirla (D1).

### 7.4 Cambios menores
- `fk_unidad_ubicacion`: ON DELETE **SET NULL → RESTRICT** (la BD también impide borrar ubicaciones con unidades).
- `tbl_responsables`: `UNIQUE(idPersona)` (formaliza el 1:1 que el código ya asume) — se verifica antes que no haya duplicados (hoy no los hay).
- Índices nuevos: `uq_ubicacion_codigo`, `uq_ubicacion_padre_nombre`, `idx_ubicacion_tipo`, `idx_ubicacion_padre` (FK); en movimientos: fecha, origen, destino, usuario; en detalle: unidad. **No** se indexan `vNumeroSerie` ni nombres para `LIKE '%…%'` (no usarían el índice).
- **No** se agregan columnas a préstamos, devoluciones ni daños: su ubicación se obtiene de la unidad (evita redundancia).

### 7.5 Diagrama ER **propuesto**

```mermaid
erDiagram
    tbl_ubicaciones |o--o{ tbl_ubicaciones : "contiene (recursiva, 0..1 / 0..N)"
    tbl_ubicaciones |o--o{ tbl_unidades_inventario : "aloja (0..1 / 0..N) RESTRICT"
    tbl_articulos ||--o{ tbl_unidades_inventario : "tiene (1..1 / 0..N)"
    tbl_estados_fisicos ||--o{ tbl_unidades_inventario : "califica"
    tbl_responsables |o--o{ tbl_unidades_inventario : "resguarda"
    tbl_personas |o--o| tbl_responsables : "es (UNIQUE, 1:1)"
    tbl_responsables |o--o| tbl_usuarios : "tiene cuenta (1:1)"
    tbl_usuarios ||--o{ tbl_movimientos_ubicacion : "realiza (1..1 / 0..N)"
    tbl_ubicaciones |o--o{ tbl_movimientos_ubicacion : "es origen"
    tbl_ubicaciones |o--o{ tbl_movimientos_ubicacion : "es destino"
    tbl_movimientos_ubicacion |o--o{ tbl_movimientos_ubicacion : "corrige"
    tbl_movimientos_ubicacion ||--|{ tbl_movimientos_ubicacion_detalle : "incluye (1..N)"
    tbl_unidades_inventario ||--o{ tbl_movimientos_ubicacion_detalle : "se mueve (0..N)"
    tbl_unidades_inventario ||--o{ tbl_prestamos : "se presta / devuelve"
    tbl_unidades_inventario ||--o{ tbl_reportes_dano : "se reporta"
    tbl_unidades_inventario ||--o{ tbl_imagenes_inventario : "ilustra"

    tbl_ubicaciones { int idUbicacion PK
        char vCodigoUbicacion UK "UBI-000001"
        varchar vNombreUbicacion
        enum eTipoUbicacion
        int idUbicacionPadre FK "NULL"
        int iClavePadre "generada"
        varchar vDescripcionPosicion
        varchar vRutaFoto
        tinyint bActivo
        datetime dtFechaBaja }
    tbl_movimientos_ubicacion { int idMovimiento PK
        varchar vFolioMovimiento UK
        enum eTipoMovimiento
        int idUbicacionOrigen FK "NULL"
        int idUbicacionDestino FK "NULL"
        int idUsuario FK
        varchar vMotivo
        int idMovimientoCorregido FK "NULL"
        datetime dtFechaMovimiento }
    tbl_movimientos_ubicacion_detalle { int idMovimiento PK,FK
        int idUnidadInventario PK,FK }
    tbl_usuarios { int idUsuario PK
        int idResponsable FK,UK "NULL"
        varchar vUsuario UK
        varchar vPasswordHash
        enum eRol }
    tbl_unidades_inventario { int idUnidadInventario PK
        int idArticulo FK
        int idUbicacion FK "NULL"
        enum eDisponibilidad }
```

**Justificación de las relaciones solicitadas (§14.3 del requerimiento):**
| Relación | Implementación | Por qué |
|---|---|---|
| Laboratorio/Almacén → Gavetas/Cajas | Recursiva 1:N en `tbl_ubicaciones` | Mismos atributos para los 4 tipos → una sola entidad con `eTipoUbicacion` (subtipos en tabla única); evita 4 tablas y 4 módulos |
| Ubicación → Unidades | 1:N, unidad 0..1 | "Cada unidad física solo puede tener una ubicación a la vez" → la FK en la unidad lo garantiza estructuralmente |
| Artículo → Unidades → Ubicaciones | 1:N + 1:N | La distribución de un artículo entre ubicaciones es una consulta, no un dato almacenado |
| Unidad ↔ Movimiento | N:N vía `_detalle` con PK compuesta | Una unidad tiene muchos movimientos en el tiempo; un movimiento agrupa varias unidades; la PK impide duplicar la unidad en el mismo movimiento |
| Usuario → Movimientos | 1:N obligatoria | Todo movimiento tiene responsable; RESTRICT porque los usuarios se desactivan, no se borran |
| Ubicación → Movimientos (origen/destino) | 2 × 1:N opcionales | NULL representa "sin ubicación" |
| Préstamos, devoluciones, daños | Sin cambios; se relacionan con la ubicación **a través de la unidad** | Evita guardar la ubicación dos veces |

### 7.6 Reglas de negocio del traslado (validadas en el servidor, dentro de la transacción)
- Cantidad > 0 y ≤ unidades movibles; origen ≠ destino; destino activo y sin baja; origen debe coincidir con la ubicación **actual** de cada unidad (re-verificado con `SELECT … FOR UPDATE`).
- **No se trasladan unidades `PRESTADO`** (su ubicación asignada se conserva y se muestran como "prestadas" en el contenido). Sí se permiten unidades `NO_DISPONIBLE`/dañadas (p. ej., mandarlas al almacén), mostrando la advertencia.
- Unidades inactivas (`bActivo = 0`) no se mueven.
- Concurrencia: bloqueo de las filas de unidades y ubicaciones con `FOR UPDATE`; si otro usuario ya las movió, se rechaza con mensaje claro. Doble envío: botón deshabilitado + token CSRF de un solo uso por formulario.

---

## 8. Archivos a crear y modificar

### 8.1 Nuevos
| Archivo | Propósito |
|---|---|
| `db/migraciones/2026_12_ubicaciones_qr.sql` | Migración idempotente sobre la BD existente (no borra datos) |
| `db/migraciones/2026_12_ubicaciones_qr_validacion.sql` | Comprobaciones de integridad antes/después |
| `db/migraciones/2026_12_ubicaciones_qr_reversion.sql` | Reversión de la migración |
| `db/crear_administrador.php` | Script **CLI** para crear el primer administrador (solo ejecutable desde consola) |
| `php/includes/ubicaciones.php` | Funciones de dominio: validar jerarquía, generar código, ruta "L1 / Gaveta 01", resumen de contenido, ejecutar traslado + historial (justificado: `funciones.php` ya tiene ~500 líneas y esto es un dominio cohesivo) |
| `php/modulos/inventario/contenido_ubicacion.php` | "Ver contenido" (también destino del escaneo) |
| `php/modulos/inventario/trasladar.php` | Formulario único para **asociar** (destino fijo) y **trasladar** (origen fijo) |
| `php/modulos/inventario/guardar_traslado.php` | Procesa el traslado (POST + CSRF + transacción) |
| `php/modulos/inventario/unidades_movibles.php` | JSON: unidades de un artículo en un origen, con estado |
| `php/modulos/inventario/historial_movimientos.php` | Historial con filtros (artículo, ubicación, usuario, fechas) y acción "Corregir" |
| `php/modulos/inventario/etiquetas.php` | Etiqueta(s) imprimibles (una o varias ubicaciones) |
| `php/modulos/inventario/escanear_qr.php` | Cámara + alternativas |
| `js/traslados.js`, `js/qr.js` | Lógica del traslado; generación/descarga/impresión y escaneo de QR |
| `js/vendor/qrcode-generator.js` (MIT), `js/vendor/jsQR.js` (Apache-2.0) | Bibliotecas locales, sin servicios externos |
| `css/ubicaciones.css` | Estilos nuevos (jerarquía, tarjetas de resumen, escáner, etiqueta `@media print`) |
| `uploads/ubicaciones/` + `uploads/.htaccess` | Fotos de referencia; bloqueo de ejecución de scripts |
| `.gitignore`, `CHANGELOG.md` | Control de versiones |
| `docs/` (ER, diccionario de datos, instalación/actualización, pruebas) | Documentación entregable |

### 8.2 Modificados
| Archivo | Cambio |
|---|---|
| `php/modulos/inventario/ubicaciones.php` | Listado jerárquico, filtros, "Ver contenido", QR, selección múltiple para etiquetas, botón "Escanear QR", modal ampliado y dinámico |
| `guardar_ubicacion.php`, `actualizar_ubicacion.php` | Nuevos campos, validación de jerarquía, foto, CSRF, mensajes seguros |
| `eliminar_ubicacion.php` | Eliminación controlada por POST + baja lógica (ya no `DELETE` ni `SET NULL`) |
| `formulario.php`, `guardar.php` | Select jerárquico (agrupado por ubicación principal); alta rápida de ubicación con tipo/superior; si cambia la ubicación, se registra el movimiento (asignación o traslado); CSRF |
| `detalle.php` | Ubicación con ruta completa + "Distribución por ubicación" + acción "Trasladar"; se elimina la sección duplicada |
| `php/includes/funciones.php` | Ampliar `consultarInventario*` (código y ruta de ubicación, tipo de ubicación, ubicación principal, tipo de inventario); helpers CSRF |
| `completo.php`, `contable.php`, `no_contable.php`, `buscar_inventario.php`, `js/busqueda.js` | Nuevos filtros combinables; distribución "L1 / Gaveta 01 (5) · Almacén (2)"; sin exponer errores internos |
| `js/ubicaciones.js`, `js/app.js` | Formulario dinámico por tipo; inicializaciones nuevas |
| `php/includes/encabezado.php`, `pie.php` | Cargar `ubicaciones.css` y los nuevos JS (orden de cascada respetado) |
| `db/db_laboratorio .sql` | Volcado completo actualizado (incluyendo `tbl_usuarios`) |

**No se tocan:** préstamos, daños, reportes, login (salvo que una prueba de integración revele una incompatibilidad).

---

## 9. Propuesta de interfaz (misma apariencia actual)

**Ubicaciones (pantalla existente ampliada)**
```
[Inventario] Ubicaciones                                   [Escanear QR] [Agregar ubicación]
Buscar [nombre o código____] Tipo [Todos▾] Principal [Todas▾] Estado [Activas▾] Contenido [Todas▾] [Filtrar]
┌──┬────────────┬─────────────────────┬────────────┬──────────┬────────────────────┬────────┬─────────────────────────────┐
│☐ │ Código     │ Ubicación           │ Tipo       │ Unidades │ Disp · Prest · N/D │ Estado │ Acciones                    │
├──┼────────────┼─────────────────────┼────────────┼──────────┼────────────────────┼────────┼─────────────────────────────┤
│☐ │ UBI-000005 │ Laboratorio L1      │ Laboratorio│ 9        │ 7 · 1 · 1          │ Activa │ [Ver contenido] [Modificar] [⋯]│
│☐ │ UBI-000007 │   └ Gaveta 01       │ Gaveta     │ 5        │ 5 · 0 · 0          │ Activa │ [Ver contenido] [Modificar] [⋯]│
│☐ │ UBI-000008 │   └ Caja 02         │ Caja       │ 3        │ 2 · 1 · 0          │ Activa │ ...                          │
└──┴────────────┴─────────────────────┴────────────┴──────────┴────────────────────┴────────┴─────────────────────────────┘
(al marcar casillas) 3 seleccionadas → [Imprimir etiquetas]        [⋯] = Ver QR · Descargar PNG · Imprimir etiqueta · Historial · Eliminar
```
**Modal Agregar/Modificar (dinámico):** Tipo (primero) → si es Gaveta/Caja aparece "Ubicación superior" (solo las compatibles) y "Descripción de la posición"; Nombre; Estado; Foto opcional. El código se muestra como solo lectura al modificar.

**Ver contenido (popup global existente)**
```
GAVETA 01                                  UBI-000007 · Gaveta · en Laboratorio L1
"Gaveta metálica izquierda, junto a la ventana"
[ 3 artículos ] [ 5 asignadas ] [ 4 disponibles ] [ 1 prestada ] [ 0 no disponibles ]
[Asociar artículos] [Trasladar] [Ver QR] [Descargar PNG] [Imprimir etiqueta] [Historial]
Artículo           Tipo        Asignadas  Disponibles  Prestadas  No disp.   Acciones
Cable HDMI         Contable    3          2            1 (con quién) 0        [Detalle] [Trasladar]
...
Ubicaciones dependientes (solo laboratorio/almacén): tabla corta con enlace a su contenido
```
**Trasladar / Asociar (popup):** Artículo → Origen (con conteo) → *casillas por unidad* (serie/inventario/estado; las prestadas aparecen deshabilitadas con el motivo) **o** *cantidad* si no tienen identificador → Destino (agrupado por ubicación principal; excluye origen e inactivas) → Motivo → **Resumen** ("Se trasladarán 3 unidades de Cable HDMI de L1 / Gaveta 01 a Almacén / Caja 02") → [Confirmar] con SweetAlert.

**Escanear QR:** área de cámara + [Iniciar cámara]; alternativas siempre visibles: **[Tomar o subir foto del QR]** (funciona sin HTTPS), **campo "Código de ubicación"** (acepta lector USB que escribe + Enter). Mensajes específicos: sin cámara, permiso denegado, navegador incompatible, QR ilegible, QR ajeno a LabControl, ubicación inexistente/inactiva.

**Etiqueta (impresión, ~5 × 6 cm):**
```
LABCONTROL
GAVETA 01
[ QR con zona blanca de 4 módulos, alto contraste ]
UBI-000007
Laboratorio L1
```

---

## 10. QR: decisiones técnicas
- **Generación en el navegador** con `qrcode-generator` (MIT, sin dependencias, archivo local). PNG por `canvas.toBlob()` → descarga; impresión por página `etiquetas.php` con CSS de impresión. Ningún dato sale del servidor local.
- **Contenido del QR (D3):** recomiendo `LABCONTROL:UBI-000007` (texto). No depende de la IP/dominio del servidor, así que la etiqueta impresa nunca caduca. El escáner solo acepta `^LABCONTROL:UBI-\d{6}$` → nunca redirige a URLs arbitrarias ni ejecuta nada; el servidor vuelve a validar existencia, estado y sesión.
- **Lectura:** `BarcodeDetector` nativo cuando exista; si no, `jsQR` sobre los cuadros del video o sobre la foto subida.
- **Limitación importante:** los navegadores solo permiten la cámara en **HTTPS o `localhost`**. Desde un teléfono que entre por `http://192.168.x.x/LabControl` la cámara en vivo **no** funcionará; por eso la alternativa "tomar foto del QR" (que sí funciona por HTTP) y la entrada manual/lector USB. Para cámara en vivo en el teléfono haría falta HTTPS en WAMP (lo documentaré).

---

## 11. Plan por fases y commits (rama `feature/ubicaciones-qr`)

| Fase | Trabajo | Commits previstos |
|---|---|---|
| 2 Preparación | Tag `v1.0.0` en `main`, rama de trabajo, `.gitignore`, respaldo `mysqldump` (fuera del repo) | `chore: agregar gitignore` |
| 3 Base de datos | Migración, validación, reversión; ensayo primero sobre una **copia** (`db_laboratorio_pruebas`), luego sobre la local; volcado completo actualizado; diccionario y ER | `feat: agregar ubicaciones jerarquicas` (SQL) · `docs: diccionario de datos y diagramas ER` |
| 4 Ubicaciones | Listado, modal dinámico, eliminación controlada, "Ver contenido" | `feat: implementar gestion de gavetas y cajas` |
| 5 Asociación y traslado | Formulario único, endpoint transaccional, historial, integración con formulario/detalle | `feat: incorporar asociacion de articulos` · `feat: implementar traslado de articulos` · `feat: agregar historial de movimientos` |
| 6 QR | Generación, PNG, etiquetas (una/varias), escaneo + alternativas | `feat: agregar generacion de codigos QR` · `feat: implementar escaneo de ubicaciones` |
| 7 Búsqueda/UX | Filtros combinados, distribución por ubicación, móvil, accesibilidad | `feat: ampliar buscadores y filtros` |
| 8 Pruebas | Funcionales, integración, validación, seguridad | `test: agregar pruebas de las nuevas funcionalidades` · `fix: …` |
| 9 Entrega | CHANGELOG (v1.1.0), docs, ZIP **en ruta nueva** (no se sobrescribe `LabControl.zip`) | `docs: actualizar documentacion del sistema` |

Al terminar cada fase te informo: qué se hizo, archivos, decisiones y pruebas ejecutadas.

## 12. Pruebas que puedo ejecutar en este entorno
- **Sí:** `php -l` de todos los archivos; migración/validación/reversión sobre copia de la BD; pruebas CLI de las funciones de dominio (traslados válidos/ inválidos, concurrencia con dos conexiones, triggers de inmutabilidad); pruebas en el navegador integrado sobre `http://localhost/LabControl` (formularios, filtros, popups, CSRF, XSS en nombres, IDs manipulados, vista móvil emulada); lectura de QR desde **imagen** generada.
- **Limitado / pendiente de ti:** cámara real en teléfono/tableta, impresión física de etiquetas y lectura con lector USB. Lo dejaré marcado como "pendiente" en el reporte; no afirmaré resultados no ejecutados.
- Necesito un usuario administrador **de prueba** en la BD local para entrar al sistema (lo crea el script CLI; las credenciales quedarán en un archivo de ejemplo fuera del repo, no en el chat).

## 13. Riesgos
| Riesgo | Mitigación |
|---|---|
| Falta `tbl_usuarios` (estructura real desconocida) | D1; migración con `IF NOT EXISTS`; la estructura deducida es compatible con todas las consultas actuales |
| Migración sobre datos reales | Respaldo previo, ensayo en copia, script de validación y de reversión |
| Restricciones nuevas incompatibles con datos | La validación corre antes de agregar cada `UNIQUE`/`CHECK`/FK |
| Triggers en phpMyAdmin (`DELIMITER`) | Se documenta la ejecución por consola `mysql` y por phpMyAdmin |
| Cámara sin HTTPS | Alternativas foto/manual/USB; guía para HTTPS |
| Artículos de consumo masivo (ej. 300 cables) = 300 filas | El modelo actual ya funciona así; el registro por lote tiene tope de 100 → se documenta como limitación |

---

## 14. Decisiones que necesito que confirmes

| # | Decisión | Mi recomendación |
|---|---|---|
| **D1** | `tbl_usuarios`: ¿tienes una base de datos (servidor/otra PC) con esa tabla? | Si la tienes, compártela y la integro tal cual; si no, la creo con la estructura deducida del código + script CLI para el primer administrador |
| **D2** | Las 4 **aulas** existentes (B3, B4, B5, B14) no encajan en Laboratorio/Gaveta/Caja/Almacén | Agregar el tipo **AULA** (espacio principal, igual que laboratorio). Alternativa: clasificarlas como Laboratorio |
| **D3** | Contenido del QR | `LABCONTROL:UBI-000007` (texto permanente, independiente del servidor) en lugar de una URL |
| **D4** | Modelo de cantidades | Mantener el modelo por unidad (cantidad = unidades sin identificador seleccionadas automáticamente); **no** crear tabla de existencias por ubicación |
| **D5** | ¿Puede haber **gavetas dentro del almacén**? | Permitirlo solo si existe físicamente; por defecto: Gaveta → solo Laboratorio; Caja → Laboratorio o Almacén |
| **D6** | ¿Puedo **migrar tu BD local** `db_laboratorio` (tras respaldo y ensayo en copia)? | Sí, para poder probar la aplicación completa en el navegador |
| **D7** | Git: crear tag local `v1.0.0` y dejar de versionar imágenes nuevas de `uploads/` | Sí al tag; `uploads/` ignorado salvo `.gitkeep` (las imágenes ya versionadas no se borran del historial) |
| **D8** | CSRF y mensajes de error seguros en **módulos ajenos** (préstamos, daños, responsables) | En esta actualización solo en lo nuevo y lo modificado; lo demás queda listado como recomendación |

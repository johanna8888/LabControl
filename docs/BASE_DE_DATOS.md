# Base de datos — LabControl v1.1.0

Base: `db_laboratorio` (MySQL 8/9, InnoDB, `utf8mb4`).
Archivos relacionados:

| Archivo | Uso |
|---|---|
| `db/db_laboratorio .sql` | Instalación nueva: estructura completa + datos base (sin cuentas ni movimientos de prueba). |
| `db/migraciones/2026_12_ubicaciones_qr.sql` | Actualiza una base v1.0.0 **sin perder datos**. Se puede ejecutar varias veces. |
| `db/migraciones/2026_12_ubicaciones_qr_validacion.sql` | Comprobaciones de integridad (solo lectura). |
| `db/migraciones/2026_12_ubicaciones_qr_reversion.sql` | Regresa la estructura a v1.0.0 (ver `INSTALACION.md`). |

---

## 1. Diagrama entidad-relación **anterior** (v1.0.0)

Notación pata de cuervo: `||` exactamente uno, `|o` cero o uno, `o{` cero o
muchos, `|{` uno o muchos.

```mermaid
erDiagram
    tbl_articulos ||--o{ tbl_unidades_inventario : "tiene"
    tbl_ubicaciones |o--o{ tbl_unidades_inventario : "aloja (SET NULL)"
    tbl_responsables |o--o{ tbl_unidades_inventario : "resguarda"
    tbl_estados_fisicos ||--o{ tbl_unidades_inventario : "califica"
    tbl_unidades_inventario ||--o{ tbl_imagenes_inventario : "ilustra"
    tbl_unidades_inventario ||--o{ tbl_prestamos : "se presta y devuelve"
    tbl_unidades_inventario ||--o{ tbl_reportes_dano : "se reporta"
    tbl_personas |o--o{ tbl_responsables : "es (sin UNIQUE)"
    tbl_responsables |o--o| tbl_usuarios : "tiene cuenta"

    tbl_ubicaciones {
        int idUbicacion PK
        varchar vNombreUbicacion UK "único en todo el sistema"
        tinyint bActivo
    }
    tbl_unidades_inventario {
        int idUnidadInventario PK
        int idArticulo FK
        int idUbicacion FK "NULL"
        int idResponsable FK "NULL"
        tinyint idEstadoFisico FK
        varchar vNumeroInventario UK
        enum eDisponibilidad
    }
```

Problemas de ese modelo para la nueva funcionalidad:
- No había jerarquía, tipo ni código permanente de ubicación.
- Borrar una ubicación dejaba sus unidades sin ubicación (`SET NULL`) y no
  quedaba rastro de dónde estuvieron.
- No existía historial de cambios de ubicación.

## 2. Diagrama entidad-relación **actual** (v1.1.0)

```mermaid
erDiagram
    tbl_ubicaciones |o--o{ tbl_ubicaciones : "contiene (gaveta/caja)"
    tbl_ubicaciones |o--o{ tbl_unidades_inventario : "aloja (RESTRICT)"
    tbl_articulos ||--o{ tbl_unidades_inventario : "tiene"
    tbl_estados_fisicos ||--o{ tbl_unidades_inventario : "califica"
    tbl_responsables |o--o{ tbl_unidades_inventario : "resguarda"
    tbl_personas |o--o| tbl_responsables : "es (1:1)"
    tbl_responsables |o--o| tbl_usuarios : "tiene cuenta (1:1)"
    tbl_usuarios ||--o{ tbl_movimientos_ubicacion : "registra"
    tbl_ubicaciones |o--o{ tbl_movimientos_ubicacion : "es origen"
    tbl_ubicaciones |o--o{ tbl_movimientos_ubicacion : "es destino"
    tbl_movimientos_ubicacion |o--o| tbl_movimientos_ubicacion : "corrige"
    tbl_movimientos_ubicacion ||--|{ tbl_movimientos_ubicacion_detalle : "incluye"
    tbl_unidades_inventario ||--o{ tbl_movimientos_ubicacion_detalle : "se mueve"
    tbl_unidades_inventario ||--o{ tbl_prestamos : "se presta y devuelve"
    tbl_unidades_inventario ||--o{ tbl_reportes_dano : "se reporta"
    tbl_unidades_inventario ||--o{ tbl_imagenes_inventario : "ilustra"

    tbl_ubicaciones {
        int idUbicacion PK
        char vCodigoUbicacion UK "UBI-000001"
        varchar vNombreUbicacion
        enum eTipoUbicacion
        int idUbicacionPadre FK "NULL"
        int iClavePadre "generada"
        varchar vDescripcionPosicion
        varchar vRutaFoto
        tinyint bActivo
        datetime dtFechaBaja
    }
    tbl_movimientos_ubicacion {
        int idMovimiento PK
        varchar vFolioMovimiento UK
        enum eTipoMovimiento
        int idUbicacionOrigen FK "NULL"
        int idUbicacionDestino FK "NULL"
        int idUsuario FK
        varchar vMotivo
        int idMovimientoCorregido FK "NULL"
        datetime dtFechaMovimiento
    }
    tbl_movimientos_ubicacion_detalle {
        int idMovimiento PK
        int idUnidadInventario PK
    }
    tbl_usuarios {
        int idUsuario PK
        int idResponsable FK "NULL, único"
        varchar vUsuario UK
        enum eRol
    }
    tbl_unidades_inventario {
        int idUnidadInventario PK
        int idArticulo FK
        int idUbicacion FK "NULL"
        enum eDisponibilidad
    }
```

### Relaciones y su justificación

| Relación | Cardinalidad | Implementación | Motivo |
|---|---|---|---|
| Ubicación principal → gavetas y cajas | 1:N recursiva, máximo 2 niveles | `idUbicacionPadre` en la misma tabla | Los cinco tipos tienen los mismos atributos: una sola entidad con `eTipoUbicacion` evita cinco tablas y cinco módulos. Con dos niveles no pueden existir ciclos. |
| Ubicación → unidades | 1:N; la unidad tiene 0 o 1 ubicación | FK `idUbicacion` en la unidad | Garantiza en la estructura que una unidad física está en un solo lugar a la vez. |
| Artículo → ubicaciones | Se obtiene por consulta | Artículo → unidades → ubicación | La distribución nunca se guarda dos veces; la suma por ubicación siempre coincide con el total. |
| Movimiento ↔ unidad | N:N | `tbl_movimientos_ubicacion_detalle` con PK compuesta | Un movimiento agrupa varias unidades y una unidad tiene muchos movimientos; la PK impide repetir una unidad en el mismo movimiento. |
| Usuario → movimientos | 1:N obligatoria | `idUsuario NOT NULL` | Todo movimiento tiene responsable. |
| Movimiento → corrección | 0..1 : 0..1 | `idMovimientoCorregido` + validación en PHP | Una corrección referencia al original; el original no se modifica. |
| Préstamos, devoluciones y daños | Sin cambios | Se relacionan con la ubicación a través de la unidad | Evita guardar la ubicación en tres lugares. |

## 3. Diccionario de datos (tablas nuevas o modificadas)

### `tbl_ubicaciones`

| Campo | Tipo | Nulo | Predeterminado | Descripción |
|---|---|---|---|---|
| idUbicacion | INT UNSIGNED AI | No | — | Llave primaria. |
| vCodigoUbicacion | CHAR(10) | No | Lo asigna un trigger | Código permanente `UBI-` + 6 dígitos. Único, no se modifica y no se reutiliza. Es lo que contiene el QR. |
| vNombreUbicacion | VARCHAR(120) | No | — | Nombre visible; único dentro de la misma ubicación superior. |
| eTipoUbicacion | ENUM('LABORATORIO','AULA','ALMACEN','GAVETA','CAJA') | No | — | Tipo. Los tres primeros son principales. |
| idUbicacionPadre | INT UNSIGNED | Sí | NULL | Ubicación superior (solo gavetas y cajas). |
| iClavePadre | INT UNSIGNED, generada STORED | — | `IFNULL(idUbicacionPadre, 0)` | Auxiliar para la unicidad del nombre: MySQL admite varios NULL en un índice único. |
| vDescripcionPosicion | VARCHAR(255) | Sí | NULL | Por ejemplo "Caja azul encima de la Gaveta 03". |
| vRutaFoto | VARCHAR(255) | Sí | NULL | Ruta relativa en `uploads/ubicaciones/`. |
| bActivo | TINYINT(1) | No | 1 | 1 = activa, 0 = inactiva (no recibe artículos). |
| dtFechaBaja | DATETIME | Sí | NULL | Fecha de eliminación lógica. Con valor, la ubicación se considera eliminada. |
| dtFechaRegistro | DATETIME | No | CURRENT_TIMESTAMP | Auditoría. |
| dtFechaActualizacion | DATETIME | No | CURRENT_TIMESTAMP ON UPDATE | Auditoría. |

### `tbl_movimientos_ubicacion`

| Campo | Tipo | Nulo | Descripción |
|---|---|---|---|
| idMovimiento | INT UNSIGNED AI | No | Llave primaria. |
| vFolioMovimiento | VARCHAR(30) | No | Único, `M-AAAAMMDD-HHMMSS-XXXXXX` (hora del servidor MySQL). |
| eTipoMovimiento | ENUM('ASIGNACION','TRASLADO','RETIRO','CORRECCION') | No | ASIGNACION: desde "sin ubicación". TRASLADO: entre ubicaciones. RETIRO: queda sin ubicación. CORRECCION: revierte otro movimiento. |
| idUbicacionOrigen | INT UNSIGNED | Sí | NULL = sin ubicación. |
| idUbicacionDestino | INT UNSIGNED | Sí | NULL = sin ubicación. |
| idUsuario | INT UNSIGNED | No | Usuario que registró el movimiento. |
| vMotivo | VARCHAR(255) | No | Obligatorio (mínimo 3 caracteres). |
| idMovimientoCorregido | INT UNSIGNED | Sí | Solo en CORRECCION. |
| dtFechaMovimiento | DATETIME | No | CURRENT_TIMESTAMP. |

La **cantidad** no se guarda: es el número de filas del detalle (3FN).

### `tbl_movimientos_ubicacion_detalle`

| Campo | Tipo | Descripción |
|---|---|---|
| idMovimiento | INT UNSIGNED | PK compuesta y FK al movimiento. |
| idUnidadInventario | INT UNSIGNED | PK compuesta y FK a la unidad movida. |

### Otros cambios
- `tbl_unidades_inventario.fk_unidad_ubicacion`: `ON DELETE RESTRICT ON UPDATE CASCADE`.
- `tbl_responsables`: índice único `uq_responsable_persona (idPersona)`.
- `tbl_usuarios`: la migración la crea solo si no existe. La base local ya la
  tenía con `eRol ENUM('ADMINISTRADOR','USUARIO')`; se conserva tal cual.

## 4. Normalización

- **1FN:** todos los atributos son atómicos; las listas (ubicaciones de un
  artículo, artículos de un movimiento) se obtienen con consultas y no se
  guardan como texto separado por comas.
- **2FN:** la única llave compuesta nueva (`_detalle`) no tiene atributos que
  dependan de una parte de la llave.
- **3FN:** la cantidad de un movimiento, el artículo de un movimiento, la
  ruta "Laboratorio / Gaveta" y los conteos por ubicación son datos derivados y
  no se guardan.
- Desviaciones existentes que **no** se modificaron (fuera del alcance): los
  préstamos y daños copian nombre, tipo e identificador de la persona;
  `tbl_responsables.vTipoResponsable` puede derivarse de `tbl_personas`;
  `tbl_unidades_inventario.vRutaImagen` duplica la primera imagen;
  `eDisponibilidad` es un estado derivado que mantienen préstamos y daños.

## 5. Llaves foráneas: acciones elegidas

| FK | ON DELETE | ON UPDATE | Por qué |
|---|---|---|---|
| fk_ubicacion_padre | RESTRICT | RESTRICT | No se puede borrar una ubicación con dependientes. MySQL no permite CHECK sobre columnas con CASCADE/SET NULL. |
| fk_unidad_ubicacion | RESTRICT | CASCADE | Antes SET NULL: borrar una ubicación dejaba unidades sin ubicación. Ahora las ubicaciones solo se dan de baja lógicamente. |
| fk_movimiento_origen / destino | RESTRICT | RESTRICT | El historial debe poder mostrar siempre de dónde y hacia dónde. |
| fk_movimiento_usuario | RESTRICT | RESTRICT | Los usuarios se desactivan, no se borran. |
| fk_movimiento_corregido | RESTRICT | RESTRICT | Una corrección siempre apunta a su original. |
| fk_movimiento_detalle_* | RESTRICT | RESTRICT | Historial inmutable. |

## 6. Restricciones CHECK

| Restricción | Regla |
|---|---|
| chk_ubicacion_jerarquia | Laboratorio, aula y almacén sin superior; gaveta y caja con superior. |
| chk_ubicacion_codigo | `vCodigoUbicacion` cumple `^UBI-[0-9]{6}$`. |
| chk_ubicacion_activo | `bActivo` es 0 o 1. |
| chk_ubicacion_nombre | Nombre de al menos 2 caracteres sin espacios sobrantes. |
| chk_movimiento_ubicaciones | ASIGNACION: sin origen y con destino. TRASLADO: ambos y distintos. RETIRO: con origen y sin destino. CORRECCION: al menos uno y distintos. |
| chk_movimiento_correccion | Solo una CORRECCION tiene `idMovimientoCorregido`, y siempre lo tiene. |
| chk_movimiento_motivo | Motivo de al menos 3 caracteres. |

## 7. Triggers y procedimiento

| Objeto | Qué garantiza |
|---|---|
| `lc_validar_ubicacion_superior` (procedimiento) | La superior existe, no está eliminada, es compatible (gaveta → laboratorio; caja → laboratorio o almacén), no es la propia ubicación y no se activa una ubicación bajo una superior inactiva. |
| trg_ubicaciones_antes_insertar | Genera el código si no se envía y valida la superior. |
| trg_ubicaciones_antes_actualizar | El código no cambia; el tipo nuevo es compatible con sus dependientes; no se desactiva ni elimina con dependientes activos; no se elimina con unidades activas. |
| trg_unidades_antes_insertar_ubicacion / actualizar | Una unidad solo puede asignarse a una ubicación activa y no eliminada. |
| trg_movimientos_no_actualizar / no_eliminar (y de detalle) | El historial no se puede modificar ni borrar (`SQLSTATE 45000`). |

PHP valida las mismas reglas antes, para mostrar mensajes claros; la base de
datos es la segunda barrera si alguien escribe directamente en ella.

## 8. Índices

| Tabla | Índice | Uso |
|---|---|---|
| tbl_ubicaciones | uq_ubicacion_codigo | Búsqueda por código y escaneo. |
| tbl_ubicaciones | uq_ubicacion_padre_nombre (iClavePadre, vNombreUbicacion) | Nombre único por ubicación superior. |
| tbl_ubicaciones | idx_ubicacion_padre, idx_ubicacion_tipo, idx_ubicacion_estado | Jerarquía y filtros. |
| tbl_movimientos_ubicacion | uq_movimiento_folio, idx_movimiento_fecha / origen / destino / usuario / corregido | Filtros del historial y llaves foráneas. |
| tbl_movimientos_ubicacion_detalle | PK (idMovimiento, idUnidadInventario), idx_movimiento_detalle_unidad | Historial por unidad o por artículo. |

No se indexaron nombres ni números de serie para búsquedas `LIKE '%texto%'`,
porque ese tipo de búsqueda no aprovecha un índice B-tree.

## 9. Transacciones y concurrencia

`ejecutarMovimientoUbicacion()` (`php/includes/ubicaciones.php`):

1. Abre una transacción, o usa la del registro o la edición del artículo.
2. Bloquea con `SELECT … FOR UPDATE` las ubicaciones de origen y destino, en
   orden de id para evitar interbloqueos.
3. Bloquea las unidades seleccionadas y vuelve a verificar que siguen en el
   origen, activas, del artículo indicado y no prestadas.
4. En el modo por cantidad elige unidades sin identificador, primero las
   disponibles, también con `FOR UPDATE`.
5. Inserta la cabecera y el detalle, actualiza las unidades y confirma.
   Cualquier error revierte todo.

Prueba ejecutada: con dos conexiones, mientras la primera no confirma, la
segunda no puede tomar las mismas unidades; al confirmar la primera, la segunda
recibe "ya no se encuentra en la ubicación de origen". Ver `PRUEBAS.md`.

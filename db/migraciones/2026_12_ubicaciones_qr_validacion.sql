-- =====================================================================
-- LabControl v1.1.0 — Validación de integridad del modelo relacional.
-- Solo realiza consultas (no modifica datos). Cada fila del resultado
-- indica la comprobación, el número de problemas y su estado.
--   mysql -u root -p db_laboratorio < db/migraciones/2026_12_ubicaciones_qr_validacion.sql
-- =====================================================================

SET NAMES utf8mb4;

/* 1. Estructura esperada */
SELECT 'Tablas nuevas existen (usuarios, movimientos, detalle)' AS comprobacion,
       3 - COUNT(*) AS problemas, IF(COUNT(*) = 3, 'OK', 'ERROR') AS estado
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME IN ('tbl_usuarios','tbl_movimientos_ubicacion','tbl_movimientos_ubicacion_detalle')
UNION ALL
SELECT 'Todas las tablas tienen clave primaria',
       COUNT(*), IF(COUNT(*) = 0, 'OK', 'ERROR')
FROM information_schema.TABLES t
WHERE t.TABLE_SCHEMA = DATABASE() AND t.TABLE_TYPE = 'BASE TABLE'
  AND NOT EXISTS (SELECT 1 FROM information_schema.TABLE_CONSTRAINTS c
                  WHERE c.TABLE_SCHEMA = t.TABLE_SCHEMA AND c.TABLE_NAME = t.TABLE_NAME
                    AND c.CONSTRAINT_TYPE = 'PRIMARY KEY')
UNION ALL
SELECT 'Triggers de integridad instalados (8)',
       8 - COUNT(*), IF(COUNT(*) = 8, 'OK', 'ERROR')
FROM information_schema.TRIGGERS
WHERE TRIGGER_SCHEMA = DATABASE()
  AND TRIGGER_NAME IN ('trg_ubicaciones_antes_insertar','trg_ubicaciones_antes_actualizar',
                       'trg_unidades_antes_insertar_ubicacion','trg_unidades_antes_actualizar_ubicacion',
                       'trg_movimientos_no_actualizar','trg_movimientos_no_eliminar',
                       'trg_movimientos_detalle_no_actualizar','trg_movimientos_detalle_no_eliminar')
UNION ALL
SELECT 'FK unidad→ubicación es ON DELETE RESTRICT',
       COUNT(*), IF(COUNT(*) = 0, 'OK', 'ERROR')
FROM information_schema.REFERENTIAL_CONSTRAINTS
WHERE CONSTRAINT_SCHEMA = DATABASE() AND CONSTRAINT_NAME = 'fk_unidad_ubicacion'
  AND DELETE_RULE <> 'RESTRICT'
UNION ALL
/* 2. Ubicaciones */
SELECT 'Ubicaciones sin código o con código inválido',
       COUNT(*), IF(COUNT(*) = 0, 'OK', 'ERROR')
FROM tbl_ubicaciones
WHERE vCodigoUbicacion IS NULL OR vCodigoUbicacion NOT REGEXP '^UBI-[0-9]{6}$'
UNION ALL
SELECT 'Códigos de ubicación duplicados',
       COUNT(*), IF(COUNT(*) = 0, 'OK', 'ERROR')
FROM (SELECT vCodigoUbicacion FROM tbl_ubicaciones GROUP BY vCodigoUbicacion HAVING COUNT(*) > 1) d
UNION ALL
SELECT 'Nombres duplicados dentro de la misma ubicación superior',
       COUNT(*), IF(COUNT(*) = 0, 'OK', 'ERROR')
FROM (SELECT 1 FROM tbl_ubicaciones
      GROUP BY IFNULL(idUbicacionPadre, 0), LOWER(TRIM(vNombreUbicacion)) HAVING COUNT(*) > 1) d
UNION ALL
SELECT 'Ubicación que es su propia superior',
       COUNT(*), IF(COUNT(*) = 0, 'OK', 'ERROR')
FROM tbl_ubicaciones WHERE idUbicacionPadre = idUbicacion
UNION ALL
SELECT 'Jerarquías incompatibles con el tipo',
       COUNT(*), IF(COUNT(*) = 0, 'OK', 'ERROR')
FROM tbl_ubicaciones hija
LEFT JOIN tbl_ubicaciones padre ON padre.idUbicacion = hija.idUbicacionPadre
WHERE (hija.eTipoUbicacion IN ('LABORATORIO','AULA','ALMACEN') AND hija.idUbicacionPadre IS NOT NULL)
   OR (hija.eTipoUbicacion = 'GAVETA' AND (padre.eTipoUbicacion IS NULL OR padre.eTipoUbicacion <> 'LABORATORIO'))
   OR (hija.eTipoUbicacion = 'CAJA' AND (padre.eTipoUbicacion IS NULL OR padre.eTipoUbicacion NOT IN ('LABORATORIO','ALMACEN')))
UNION ALL
SELECT 'Dependientes activas de una ubicación inactiva o dada de baja',
       COUNT(*), IF(COUNT(*) = 0, 'OK', 'ADVERTENCIA')
FROM tbl_ubicaciones hija
INNER JOIN tbl_ubicaciones padre ON padre.idUbicacion = hija.idUbicacionPadre
WHERE hija.bActivo = 1 AND hija.dtFechaBaja IS NULL
  AND (padre.bActivo = 0 OR padre.dtFechaBaja IS NOT NULL)
UNION ALL
SELECT 'Ubicaciones clasificadas automáticamente como LABORATORIO (revisar tipo)',
       COUNT(*), IF(COUNT(*) = 0, 'OK', 'REVISAR')
FROM tbl_ubicaciones
WHERE eTipoUbicacion = 'LABORATORIO' AND vNombreUbicacion NOT LIKE 'Lab%'
UNION ALL
/* 3. Unidades e inventario */
SELECT 'Unidades con ubicación inexistente (huérfanas)',
       COUNT(*), IF(COUNT(*) = 0, 'OK', 'ERROR')
FROM tbl_unidades_inventario unidad
LEFT JOIN tbl_ubicaciones ubicacion ON ubicacion.idUbicacion = unidad.idUbicacion
WHERE unidad.idUbicacion IS NOT NULL AND ubicacion.idUbicacion IS NULL
UNION ALL
SELECT 'Unidades activas en ubicaciones dadas de baja',
       COUNT(*), IF(COUNT(*) = 0, 'OK', 'ERROR')
FROM tbl_unidades_inventario unidad
INNER JOIN tbl_ubicaciones ubicacion ON ubicacion.idUbicacion = unidad.idUbicacion
WHERE unidad.bActivo = 1 AND ubicacion.dtFechaBaja IS NOT NULL
UNION ALL
SELECT 'Unidades activas sin ubicación',
       COUNT(*), IF(COUNT(*) = 0, 'OK', 'ADVERTENCIA')
FROM tbl_unidades_inventario WHERE bActivo = 1 AND idUbicacion IS NULL
UNION ALL
SELECT 'Unidades con artículo inexistente',
       COUNT(*), IF(COUNT(*) = 0, 'OK', 'ERROR')
FROM tbl_unidades_inventario unidad
LEFT JOIN tbl_articulos articulo ON articulo.idArticulo = unidad.idArticulo
WHERE articulo.idArticulo IS NULL
UNION ALL
SELECT 'Números de inventario duplicados',
       COUNT(*), IF(COUNT(*) = 0, 'OK', 'ERROR')
FROM (SELECT vNumeroInventario FROM tbl_unidades_inventario
      WHERE vNumeroInventario IS NOT NULL GROUP BY vNumeroInventario HAVING COUNT(*) > 1) d
UNION ALL
SELECT 'Unidades PRESTADO sin préstamo activo',
       COUNT(*), IF(COUNT(*) = 0, 'OK', 'ERROR')
FROM tbl_unidades_inventario unidad
WHERE unidad.eDisponibilidad = 'PRESTADO'
  AND NOT EXISTS (SELECT 1 FROM tbl_prestamos p
                  WHERE p.idUnidadInventario = unidad.idUnidadInventario AND p.eEstadoPrestamo = 'ACTIVO')
UNION ALL
SELECT 'Préstamos activos de unidades no marcadas como PRESTADO',
       COUNT(*), IF(COUNT(*) = 0, 'OK', 'ERROR')
FROM tbl_prestamos p
INNER JOIN tbl_unidades_inventario unidad ON unidad.idUnidadInventario = p.idUnidadInventario
WHERE p.eEstadoPrestamo = 'ACTIVO' AND unidad.eDisponibilidad <> 'PRESTADO'
UNION ALL
SELECT 'Cantidades: suma por ubicación = total del inventario',
       ABS((SELECT COUNT(*) FROM tbl_unidades_inventario WHERE bActivo = 1)
           - (SELECT COUNT(*) FROM tbl_unidades_inventario u
              LEFT JOIN tbl_ubicaciones b ON b.idUbicacion = u.idUbicacion
              WHERE u.bActivo = 1 AND (u.idUbicacion IS NULL OR b.idUbicacion IS NOT NULL))),
       IF((SELECT COUNT(*) FROM tbl_unidades_inventario WHERE bActivo = 1)
          = (SELECT COUNT(*) FROM tbl_unidades_inventario u
             LEFT JOIN tbl_ubicaciones b ON b.idUbicacion = u.idUbicacion
             WHERE u.bActivo = 1 AND (u.idUbicacion IS NULL OR b.idUbicacion IS NOT NULL)), 'OK', 'ERROR')
UNION ALL
/* 4. Historial */
SELECT 'Movimientos sin unidades (cabecera vacía)',
       COUNT(*), IF(COUNT(*) = 0, 'OK', 'ERROR')
FROM tbl_movimientos_ubicacion m
WHERE NOT EXISTS (SELECT 1 FROM tbl_movimientos_ubicacion_detalle d WHERE d.idMovimiento = m.idMovimiento)
UNION ALL
SELECT 'Movimientos con usuario inexistente',
       COUNT(*), IF(COUNT(*) = 0, 'OK', 'ERROR')
FROM tbl_movimientos_ubicacion m
LEFT JOIN tbl_usuarios u ON u.idUsuario = m.idUsuario
WHERE u.idUsuario IS NULL
UNION ALL
SELECT 'Ubicación actual distinta del último movimiento de la unidad',
       COUNT(*), IF(COUNT(*) = 0, 'OK', 'ERROR')
FROM tbl_unidades_inventario unidad
INNER JOIN (
    SELECT d.idUnidadInventario, MAX(m.idMovimiento) AS idUltimo
    FROM tbl_movimientos_ubicacion_detalle d
    INNER JOIN tbl_movimientos_ubicacion m ON m.idMovimiento = d.idMovimiento
    GROUP BY d.idUnidadInventario
) ultimo ON ultimo.idUnidadInventario = unidad.idUnidadInventario
INNER JOIN tbl_movimientos_ubicacion m ON m.idMovimiento = ultimo.idUltimo
WHERE NOT (unidad.idUbicacion <=> m.idUbicacionDestino)
UNION ALL
/* 5. Usuarios y responsables */
SELECT 'Responsables con persona duplicada',
       COUNT(*), IF(COUNT(*) = 0, 'OK', 'ERROR')
FROM (SELECT idPersona FROM tbl_responsables WHERE idPersona IS NOT NULL
      GROUP BY idPersona HAVING COUNT(*) > 1) d
UNION ALL
SELECT 'Administradores activos (se necesita al menos uno)',
       IF(COUNT(*) = 0, 1, 0), IF(COUNT(*) > 0, 'OK', 'ADVERTENCIA')
FROM tbl_usuarios WHERE bActivo = 1;

/* Detalle de ubicaciones para revisar su tipo y jerarquía. */
SELECT
    ubicacion.vCodigoUbicacion AS codigo,
    ubicacion.vNombreUbicacion AS ubicacion,
    ubicacion.eTipoUbicacion   AS tipo,
    padre.vNombreUbicacion     AS ubicacion_superior,
    IF(ubicacion.dtFechaBaja IS NOT NULL, 'BAJA', IF(ubicacion.bActivo = 1, 'ACTIVA', 'INACTIVA')) AS estado,
    (SELECT COUNT(*) FROM tbl_unidades_inventario u
     WHERE u.idUbicacion = ubicacion.idUbicacion AND u.bActivo = 1) AS unidades
FROM tbl_ubicaciones ubicacion
LEFT JOIN tbl_ubicaciones padre ON padre.idUbicacion = ubicacion.idUbicacionPadre
ORDER BY IFNULL(padre.vNombreUbicacion, ubicacion.vNombreUbicacion), ubicacion.idUbicacionPadre IS NOT NULL, ubicacion.vNombreUbicacion;

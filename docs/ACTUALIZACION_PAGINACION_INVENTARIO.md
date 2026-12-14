# Actualización de paginación y clasificación

1. Respaldar la base de datos y usar una copia de pruebas sin usuarios conectados.
2. Copiar los archivos del ZIP al proyecto conservando `.git` y configuración local.
3. En la base existente ejecutar `db/migraciones/002_clasificacion_inventario.sql` (requiere permiso CREATE ROUTINE); después `002_validar_clasificacion.sql`. La base completa `db/db_laboratorio .sql` ya incluye la migración, solo para instalación vacía. No ejecutar ambos caminos.
4. Comparar el total de unidades antes y después. Los identificadores físicos, ubicaciones y referencias históricas se conservan; los identificadores del catálogo pueden cambiar. Se conservan las filas anteriores del catálogo sin unidades activas.
5. Regla actualizada en migración 004: sin serie se considera contable, incluso sin modelo. Se agrupa por nombre y marca/modelo (NULL y vacío equivalen).
6. Probar préstamos, daños, QR, traslados, filtros y navegación antes de publicar. Los reportes de inventario físico siguen mostrando unidades individuales.

Cardinalidades conservadas: artículo 1:N unidades; ubicación 1:N unidades (ubicación opcional por unidad); artículo N:N ubicación mediante unidades; movimientos N:N unidades mediante detalle. No se agregan tablas permanentes.

Pruebas ejecutadas: sintaxis PHP y JavaScript, pruebas PHP de paginación y clasificación. Pendientes: ejecución de migración en MySQL, pruebas de navegador e integración. No se efectuaron cambios en repositorio remoto ni en una base real.

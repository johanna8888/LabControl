# Instalación y actualización — LabControl v1.1.0

Requisitos: Apache con PHP 8.1 o superior (probado con PHP 8.3.14) y MySQL 8
o superior (probado con MySQL 9.1.0), como los que incluye WAMP.

Las rutas de este documento suponen WAMP en `C:\wamp64`. Si tu versión de
MySQL es otra, cambia `mysql9.1.0` por la carpeta que tengas.

## A. Instalación nueva

1. Copia el proyecto en `C:\wamp64\www\LabControl`.
2. Crea la base con estructura y datos base:

   ```powershell
   cmd /c '"C:\wamp64\bin\mysql\mysql9.1.0\bin\mysql.exe" -u root -p < "C:\wamp64\www\LabControl\db\db_laboratorio .sql"'
   ```

3. Crea la primera cuenta de administrador (solo funciona desde la consola):

   ```powershell
   C:\wamp64\bin\php\php8.3.14\php.exe C:\wamp64\www\LabControl\db\crear_administrador.php
   ```

4. Si tu usuario de MySQL no es `root` sin contraseña, edita
   `php/includes/conexion.php`.
5. Abre `http://localhost/LabControl/`.

## B. Actualizar una instalación v1.0.0 (sin perder datos)

1. **Respaldo** (obligatorio):

   ```powershell
   cmd /c '"C:\wamp64\bin\mysql\mysql9.1.0\bin\mysqldump.exe" -u root -p --routines --triggers --single-transaction db_laboratorio > C:\wamp64\www\LabControl\db\respaldos\antes_v1.1.0.sql'
   ```

   La carpeta `db/respaldos/` está excluida de Git.

2. **Ensayo opcional en una copia** (recomendado). Las pruebas solo aceptan
   bases cuyo nombre termina en `_pruebas`:

   ```powershell
   cmd /c '"C:\wamp64\bin\mysql\mysql9.1.0\bin\mysql.exe" -u root -p -e "CREATE DATABASE db_laboratorio_pruebas CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"'
   ```

   ```powershell
   cmd /c '"C:\wamp64\bin\mysql\mysql9.1.0\bin\mysql.exe" -u root -p db_laboratorio_pruebas < C:\wamp64\www\LabControl\db\respaldos\antes_v1.1.0.sql'
   ```

   Después repite los pasos 3 a 5 con `db_laboratorio_pruebas`.

3. **Migración** (se puede ejecutar más de una vez sin duplicar cambios):

   ```powershell
   cmd /c '"C:\wamp64\bin\mysql\mysql9.1.0\bin\mysql.exe" -u root -p db_laboratorio < C:\wamp64\www\LabControl\db\migraciones\2026_12_ubicaciones_qr.sql'
   ```

   Antes de cambiar nada, la migración verifica que no haya responsables con
   la misma persona ni unidades con ubicación inexistente. Si encuentra alguno,
   se detiene con un mensaje y no modifica la base.

   Qué hace con los datos existentes:
   - Asigna códigos `UBI-000001…` en orden de id.
   - Clasifica como AULA los nombres que empiezan con "Aula", como ALMACEN los
     que empiezan con "Almac" y como LABORATORIO todos los demás.
   - No mueve ninguna unidad.

4. **Validación** (solo lectura): todas las filas deben decir `OK`.

   ```powershell
   cmd /c '"C:\wamp64\bin\mysql\mysql9.1.0\bin\mysql.exe" -u root -p db_laboratorio < C:\wamp64\www\LabControl\db\migraciones\2026_12_ubicaciones_qr_validacion.sql'
   ```

   - **ADVERTENCIA en "Administradores activos":** crea uno con
     `db/crear_administrador.php`.
   - **REVISAR en "clasificadas automáticamente como LABORATORIO":** corrige el
     tipo desde *Ubicaciones → Modificar*.

5. **Pruebas** (solo sobre una base `_pruebas`, nunca sobre la real):

   ```powershell
   C:\wamp64\bin\php\php8.3.14\php.exe C:\wamp64\www\LabControl\tests\pruebas_bd.php db_laboratorio_pruebas
   ```

   ```powershell
   C:\wamp64\bin\php\php8.3.14\php.exe C:\wamp64\www\LabControl\tests\pruebas_movimientos.php db_laboratorio_pruebas
   ```

   `pruebas_bd.php` revierte sus cambios. `pruebas_movimientos.php` deja datos
   con un sufijo aleatorio, porque el historial no se puede borrar.

6. Si el navegador sigue mostrando la versión anterior, recarga con Ctrl+F5.
   Los CSS y JS ya llevan un parámetro de versión, así que normalmente no hace
   falta.

## C. Reversión (volver a v1.0.0)

**Opción 1, recomendada: restaurar el respaldo** del paso B.1. Se pierde todo
lo registrado después del respaldo.

```powershell
cmd /c '"C:\wamp64\bin\mysql\mysql9.1.0\bin\mysql.exe" -u root -p db_laboratorio < C:\wamp64\www\LabControl\db\respaldos\antes_v1.1.0.sql'
```

**Opción 2: script de reversión.** Conserva artículos, unidades y ubicaciones,
y quita la estructura nueva:

```powershell
cmd /c '"C:\wamp64\bin\mysql\mysql9.1.0\bin\mysql.exe" -u root -p db_laboratorio < C:\wamp64\www\LabControl\db\migraciones\2026_12_ubicaciones_qr_reversion.sql'
```

- **Elimina** las tablas de historial (se pierden los movimientos), los
  triggers, el procedimiento, las columnas nuevas de `tbl_ubicaciones` y las
  restricciones nuevas.
- **Restaura** el nombre único global de ubicación, la acción `SET NULL` de la
  FK unidad → ubicación y el índice anterior de responsables.
- Las ubicaciones eliminadas lógicamente quedan como inactivas.
- `tbl_usuarios` se conserva, porque el inicio de sesión la necesita.
- Se niega a continuar si hay dos ubicaciones con el mismo nombre en lugares
  distintos (en v1.0.0 eso no estaba permitido). Renombra una y repite.
- Probado en una copia: la estructura resultante de `tbl_ubicaciones`,
  `tbl_unidades_inventario` y `tbl_responsables` fue idéntica a la original.

Después de revertir la base, vuelve también al código v1.0.0:

```powershell
git -C C:\wamp64\www\LabControl switch main
```

## D. Configuración

- `uploads/.htaccess` impide ejecutar scripts en las carpetas de carga
  (requiere `AllowOverride` habilitado en Apache, como en WAMP).
- La cámara del escáner QR solo funciona en `localhost` o con HTTPS (regla de
  los navegadores). Desde otro equipo de la red usa HTTPS, o en su lugar la
  foto, el lector USB o la captura manual.
- La impresión de etiquetas está pensada para 5 × 6 cm; en el diálogo de
  impresión elige escala 100 % y sin encabezados ni pies.

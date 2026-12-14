# Actualización de clasificación

1. Hacer un respaldo de la base db_laboratorio y de los archivos, y cerrar las sesiones de trabajo.
2. Sustituir los archivos por esta versión, sin sobrescribir la configuración de conexión ni las imágenes de la instalación.
3. Con MySQL iniciado, abrir PowerShell y ejecutar:

```powershell
cd C:\wamp64\www\LabControl
& "C:\wamp64\bin\php\php8.3.14\php.exe" ".\db\migraciones\005_agrupar_series.php"
```

El script reutiliza la conexión configurada en el proyecto. No importar el respaldo SQL del proyecto sobre la base en uso. Si la ruta de PHP difiere, utilizar la versión instalada de WampServer. El script solo funciona desde la terminal. La migración no añade columnas ni elimina unidades. Puede cambiar identificadores de catálogo; las referencias de unidades, préstamos, daños y movimientos se conservan. Los grupos se determinan por nombre, marca/modelo y serie, sin distinguir mayúsculas y espacios exteriores. Las unidades sin serie son contables; las series compartidas también; una serie individual se clasifica como no contable. Las unidades dadas de baja se consideran para preservar agrupaciones históricas. Los identificadores de inventario o resguardo siguen disponibles para operaciones individuales. El formato institucional RM-03 mantiene el detalle por unidad.

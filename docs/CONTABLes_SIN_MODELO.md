# Contables sin modelo
Respaldar la base y ejecutar 004_contables_sin_modelo.sql con el sistema fuera de servicio, después de las migraciones previas. Ejecutar 004_validar_contables.sql. No importar el volcado completo sobre datos reales.
Sin serie: contable. Con serie: individual. Agrupación por nombre y marca/modelo, sin mezclar modelos distintos ni modelo conocido con vacío. Se conservan IDs de unidades, préstamos, componentes, ubicaciones y movimientos. La equivalencia física sin modelo se asume por nombre según la regla solicitada.

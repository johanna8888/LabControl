<?php
require_once __DIR__ . '/includes/encabezado.php';

/* Total de unidades activas registradas actualmente. */
$totalUnidades = (int)$conexion->query("
    SELECT COUNT(*)
    FROM tbl_unidades_inventario
    WHERE bActivo = 1
")->fetchColumn();

/* Total de unidades que pueden prestarse en este momento. */
$totalDisponibles = (int)$conexion->query("
    SELECT COUNT(*)
    FROM tbl_unidades_inventario
    WHERE bActivo = 1
      AND eDisponibilidad = 'DISPONIBLE'
")->fetchColumn();

/* Total de préstamos que todavía no tienen devolución registrada. */
$totalPrestamosActivos = (int)$conexion->query("
    SELECT COUNT(*)
    FROM tbl_prestamos
    WHERE eEstadoPrestamo = 'ACTIVO'
")->fetchColumn();

/* Total de reportes de daño que continúan abiertos. */
$totalDanosAbiertos = (int)$conexion->query("
    SELECT COUNT(*)
    FROM tbl_reportes_dano
    WHERE eEstadoReporte = 'ABIERTO'
")->fetchColumn();
?>

<section class="dashboard-bienvenida">
    <h1>Inventario de Laboratorio</h1>
    <p>
        Controla el inventario, los préstamos, las devoluciones, los daños
        y el uso de los equipos desde un mismo sistema.
    </p>
</section>

<section class="dashboard-grid">
    <article class="dashboard-card">
        <span class="numero"><?= $totalUnidades ?></span>
        <span class="texto">Unidades activas</span>
    </article>

    <article class="dashboard-card">
        <span class="numero"><?= $totalDisponibles ?></span>
        <span class="texto">Equipos disponibles</span>
    </article>

    <article class="dashboard-card">
        <span class="numero"><?= $totalPrestamosActivos ?></span>
        <span class="texto">Préstamos activos</span>
    </article>

    <article class="dashboard-card">
        <span class="numero"><?= $totalDanosAbiertos ?></span>
        <span class="texto">Daños abiertos</span>
    </article>
</section>

<section class="dashboard-accesos">
    <a class="dashboard-acceso" href="<?= escaparTexto(construirUrl('php/modulos/inventario/completo.php')) ?>">
        <h3>Inventario</h3>
        <p>Consulta artículos contables y no contables, disponibilidad y detalles.</p>
    </a>

    <a class="dashboard-acceso" href="<?= escaparTexto(construirUrl('php/modulos/prestamos/index.php')) ?>">
        <h3>Préstamos</h3>
        <p>Consulta préstamos activos, devoluciones e historial.</p>
    </a>

    <a class="dashboard-acceso" href="<?= escaparTexto(construirUrl('php/modulos/danos/index.php')) ?>">
        <h3>Daños</h3>
        <p>Consulta daños registrados y el historial de reportes.</p>
    </a>

    <a class="dashboard-acceso" href="<?= escaparTexto(construirUrl('php/modulos/prestamos/uso.php')) ?>">
        <h3>Uso de equipos</h3>
        <p>Identifica qué equipos se utilizan con mayor frecuencia.</p>
    </a>

    <a class="dashboard-acceso" href="<?= escaparTexto(construirUrl('php/modulos/reportes/index.php')) ?>">
        <h3>Reportes</h3>
        <p>Filtra y descarga el inventario con el formato RM-03.</p>
    </a>
</section>

<?php require_once __DIR__ . '/includes/pie.php'; ?>

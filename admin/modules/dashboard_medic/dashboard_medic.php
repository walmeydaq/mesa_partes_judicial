<?php
    declare(strict_types=1);
    
require_once __DIR__ . '/../../../includes/security_helper.php';
security_session_start();
    if (!isset($_SESSION['usuario']) || ($_SESSION['usuario']['rol'] ?? '') !== 'admin') {
        header('Location: ../../index.php'); exit;
    }
    require_once __DIR__ . '/../../../core/config_load.php';
    include '../../includes/head_setup.php'; 
    $usuario = $_SESSION['usuario'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Dashboard - SISMYPE</title>
</head>
<body>
    <div class="admin-layout">
        <?php $currentPage = 'dashboard_medic'; include '../../includes/sidebar.php'; ?>
        <main class="admin-main">
            <header class="admin-header">
                <h1>Dashboard</h1>
                <p class="admin-subtitle">Resumen General del Sistema Médico</p>
            </header>

            <section class="admin-content">
                <div id="admin-message" class="admin-message" style="display:none;"></div>

                <div class="cards-grid">
                    <article class="kpi-card">
                        <h3>Citas Hoy</h3>
                        <p class="kpi-number" id="kpi-citas-hoy">-</p>
                        <span class="kpi-label">Citas pendientes para hoy</span>
                    </article>
                    <article class="kpi-card">
                        <h3>Sesiones Hoy</h3>
                        <p class="kpi-number" id="kpi-sesiones-hoy" style="color: #2ecc71;">-</p>
                        <span class="kpi-label">Sesiones pendientes para hoy</span>
                    </article>
                    <article class="kpi-card">
                        <h3>Atenciones Hoy</h3>
                        <p class="kpi-number" id="kpi-atenciones-hoy">-</p>
                        <span class="kpi-label">Atenciones realizadas hoy</span>
                    </article>                    
                    <article class="kpi-card">
                        <h3>Citas Pendientes</h3>
                        <p class="kpi-number" id="kpi-citas-pendientes">-</p>
                        <span class="kpi-label">Total de citas pendientes</span>
                    </article>
                    <article class="kpi-card">
                        <h3>Atenciones Mes</h3>
                        <p class="kpi-number warning" id="kpi-atenciones-mes">-</p>
                        <span class="kpi-label">Total de atenciones en el mes</span>
                    </article>
                </div>

                <div class="admin-panel">
                    <div class="admin-filters admin-filters--inline-title" data-admin-filters>
                        <div class="panel-header admin-filters__header">
                            <h2>Citas Pendientes para Hoy</h2>
                            <button type="button" class="btn secondary small admin-filters__toggle" aria-expanded="false" aria-controls="dm-citas-filters">
                                <i class="fas fa-filter"></i> Filtros
                            </button>
                        </div>
                        <div class="admin-filters__panel filters-bar" id="dm-citas-filters" hidden>
                            <div class="filter-group">
                                <label for="dm-f-q">Buscar paciente</label>
                                <input type="search" id="dm-f-q" class="filter-input" placeholder="Nombre o celular...">
                            </div>
                        </div>
                    </div>
                    <div class="admin-table-wrapper">
                        <table class="admin-table" id="tabla-citas-hoy">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Paciente</th>
                                    <th>Fecha/Hora Cita</th>
                                    <th>Celular</th>
                                    <th>Estado</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                    <div id="pagination-citas-hoy" class="pagination-container"></div>
                </div>

                <div class="admin-panel" style="margin-top: 20px;">
                    <div class="panel-header"><h2>Sesiones Pendientes para Hoy</h2></div>
                    <div class="admin-table-wrapper">
                        <table class="admin-table" id="tabla-sesiones-hoy">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Paciente</th>
                                    <th>Fecha/Hora Sesión</th>
                                    <th>N° Sesión</th>
                                    <th>Estado</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                    <div id="pagination-sesiones-hoy" class="pagination-container"></div>
                </div>

                <div class="admin-panel" style="margin-top: 20px;">
                    <div class="panel-header"><h2>Citas Registradas Hoy</h2></div>
                    <div class="admin-table-wrapper">
                        <table class="admin-table" id="tabla-citas-registradas-hoy">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Paciente</th>
                                    <th>Registrado el</th>
                                    <th>Programada Para</th>
                                    <th>Estado</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                    <div id="pagination-citas-registradas-hoy" class="pagination-container"></div>
                </div>

                <div class="admin-panel" style="margin-top: 20px;">
                    <div class="panel-header">
                        <h2>🎂 Cumpleañeros (Próximos 30 días)</h2>
                    </div>
                    <div class="admin-table-wrapper">
                        <table class="admin-table" id="tabla-cumpleaneros">
                            <thead>
                                <tr>
                                    <th>Paciente</th>
                                    <th>Fecha Nac.</th>
                                    <th>Día/Mes</th>
                                    <th>Acción</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                    <div id="pagination-cumpleaneros" class="pagination-container"></div>
                </div>
            </section>
        </main>
    </div>
    <script src="<?= autoVer('js/dashboard_medic.js') ?>" defer></script>
</body>
</html>

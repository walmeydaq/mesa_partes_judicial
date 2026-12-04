<?php
    
require_once __DIR__ . '/../../../includes/security_helper.php';
security_session_start();
    if (!isset($_SESSION['usuario']) || ($_SESSION['usuario']['rol'] ?? '') !== 'admin') {
        header('Location: ../../index.php'); exit;
    }
    require_once __DIR__ . '/../../../core/config_load.php';
    include '../../includes/head_setup.php';
?>
<div class="admin-layout">
    <?php $currentPage = 'transito'; include '../../includes/sidebar.php'; ?>
    <main class="admin-main">
        <header class="admin-header">
            <h1>Carga en Tránsito</h1>
            <p>Manifiestos que se dirigen a esta sede.</p>
        </header>

        <section class="admin-content">
            <div class="admin-panel">
                <div class="admin-filters admin-filters--inline-title" data-admin-filters>
                    <div class="panel-header admin-filters__header">
                        <h2>Manifiestos en tránsito</h2>
                        <button type="button" class="btn secondary small admin-filters__toggle" aria-expanded="false" aria-controls="transito-filters">
                            <i class="fas fa-filter"></i> Filtros
                        </button>
                    </div>
                    <div class="admin-filters__panel filters-bar" id="transito-filters" hidden>
                        <div class="filter-group">
                            <label for="f-transito-q">Buscar</label>
                            <input type="search" id="f-transito-q" class="filter-input" placeholder="Documento, placa o conductor...">
                        </div>
                        <div class="filter-group filter-actions">
                            <button type="button" id="btn-transito-filtrar" class="btn primary small" data-filters-apply>Filtrar</button>
                            <button type="button" id="btn-transito-limpiar" class="btn secondary small">Limpiar</button>
                        </div>
                    </div>
                </div>
                <div class="admin-table-wrapper">
                    <table class="admin-table" id="tabla-transito">
                        <thead>
                            <tr>
                                <th class="sortable" data-sort="documento">Documento <span class="sort-icon"></span></th>
                                <th class="sortable" data-sort="origen">Origen <span class="sort-icon"></span></th>
                                <th class="sortable" data-sort="vehiculo">Vehículo <span class="sort-icon"></span></th>
                                <th class="sortable" data-sort="conductor">Conductor <span class="sort-icon"></span></th>
                                <th class="sortable desc" data-sort="fecha_creacion">Fecha Salida <span class="sort-icon"></span></th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="tbody-transito">
                            <tr><td colspan="6" style="text-align:center;">Cargando tramos...</td></tr>
                        </tbody>
                    </table>
                </div>
                <div id="pagination-container"></div>
            </div>
        </section>
    </main>
</div>
<script src="<?= autoVer('js/transito.js') ?>" defer></script>
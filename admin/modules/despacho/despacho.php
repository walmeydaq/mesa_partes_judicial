<?php
    
require_once __DIR__ . '/../../../includes/security_helper.php';
security_session_start();
    if (!isset($_SESSION['usuario']) || ($_SESSION['usuario']['rol'] ?? '') !== 'admin') {
        header('Location: ../../index.php'); exit;
    }
    require_once __DIR__ . '/../../../core/config_load.php';
    include '../../includes/head_setup.php';
?>
<style>
    .grid-2-col { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
    .bloque-admision { margin-bottom: 25px; padding: 20px; background: #fff; border-radius: 8px; border: 1px solid #e5e7eb; box-shadow: 0 2px 4px rgba(0,0,0,0.02); }
    .bloque-titulo { font-size: 1rem; font-weight: 700; color: #0369a1; margin-bottom: 15px; border-bottom: 1px solid #eee; padding-bottom: 8px; display: flex; align-items: center; gap: 10px; }
    .table-container { max-height: 350px; overflow-y: auto; border: 1px solid #eee; border-radius: 6px; }
    @media (max-width: 768px) { .grid-2-col { grid-template-columns: 1fr; } }
</style>

<div class="admin-layout">
    <?php $currentPage = 'despacho'; include '../../includes/sidebar.php'; ?>
    <main class="admin-main">
        <header class="admin-header">
            <h1>Despacho de Encomiendas</h1>
            <p>Salida de carga y generación de manifiesto de despacho.</p>
        </header>

        <section class="admin-content">
            <form id="form-despacho" class="panel-form">
                
                <div class="bloque-admision">
                    <div class="bloque-titulo"><i class="fas fa-truck-moving"></i> Datos del Transporte</div>
                    <div class="form-inline">
                        <div class="filter-group">
                            <label>Agencia Destino</label>
                            <select name="id_agencia_destino" id="id_agencia_destino" class="filter-input" required>
                                <option value="">Cargando sedes...</option>
                            </select>
                        </div>
                        <div class="filter-group">
                            <label>Placa Vehículo</label>
                            <input type="text" name="vehiculo_placa" class="filter-input" placeholder="ABC-123" required>
                        </div>
                        <div class="filter-group">
                            <label>Conductor</label>
                            <input type="text" name="conductor_nombre" class="filter-input" placeholder="Nombre completo" required>
                        </div>
                    </div>
                </div>

                <div class="bloque-admision">
                    <div class="bloque-titulo"><i class="fas fa-boxes"></i> Encomiendas en Almacén (Origen)</div>
                    <div class="admin-filters" data-admin-filters>
                        <button type="button" class="admin-filters__toggle btn secondary small" aria-expanded="false" aria-controls="despacho-filters">
                            <i class="fas fa-filter"></i> Filtros
                        </button>
                        <div class="admin-filters__panel filters-bar" id="despacho-filters" hidden>
                            <div class="filter-group">
                                <label for="f-despacho-q">Buscar</label>
                                <input type="search" id="f-despacho-q" class="filter-input" placeholder="Código, destinatario...">
                            </div>
                        </div>
                    </div>
                    <div class="table-container">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th style="width: 40px;"><input type="checkbox" id="check-all"></th>
                                    <th>Cod.Seg</th>
                                    <th>Destinatario</th>
                                    <th>Agencia Destino</th>
                                    <th>Peso</th>
                                </tr>
                            </thead>
                            <tbody id="tbody-pendientes"></tbody>
                        </table>
                    </div>
                    <div id="pagination-container"></div>
                </div>

                <div style="padding: 10px 0;">
                    <button type="submit" class="btn primary lg" style="width: 100%; height: 50px; font-weight: bold;">
                        <i class="fas fa-shipping-fast"></i> GENERAR CONTROL DE DESPACHO
                    </button>
                </div>
            </form>
        </section>
    </main>
</div>
<script src="<?= autoVer('js/despacho.js') ?>" defer></script>
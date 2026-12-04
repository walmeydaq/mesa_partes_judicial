<?php
    
require_once __DIR__ . '/../../../includes/security_helper.php';
security_session_start();
    if (!isset($_SESSION['usuario'])) { header('Location: ../../index.php'); exit; }
    require_once __DIR__ . '/../../../core/config_load.php';
    include '../../includes/head_setup.php';
    
    // Capturamos el ID del manifiesto que viene de la vista de Tránsito
    $id_despacho = $_GET['id_despacho'] ?? 0;
?>
<style>
    /* Estilos unificados con Despacho */
    .grid-2-col { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
    .bloque-admision { margin-bottom: 25px; padding: 20px; background: #fff; border-radius: 8px; border: 1px solid #e5e7eb; box-shadow: 0 2px 4px rgba(0,0,0,0.02); }
    .bloque-titulo { font-size: 1rem; font-weight: 700; color: #0369a1; margin-bottom: 15px; border-bottom: 1px solid #eee; padding-bottom: 8px; display: flex; align-items: center; gap: 10px; }
    .table-container { max-height: 350px; overflow-y: auto; border: 1px solid #eee; border-radius: 6px; }
    @media (max-width: 768px) { .grid-2-col { grid-template-columns: 1fr; } }
</style>

<div class="admin-layout">
    <?php $currentPage = 'transito'; include '../../includes/sidebar.php'; ?>
    <main class="admin-main">
        <header class="admin-header">
            <h1>Recepcionar Carga</h1>
            <a href="../transito/transito.php" class="btn secondary small">
                <i class="fas fa-arrow-left"></i> Volver a Tránsito
            </a>
        </header>

        <section class="admin-content">
            <form id="form-recepcion" class="panel-form">
                <input type="hidden" name="id_despacho" value="<?= $id_despacho ?>">
                
                <div class="bloque-admision">
                    <div class="bloque-titulo"><i class="fas fa-file-invoice"></i> Detalle del Manifiesto de Entrada</div>
                    <div id="info-manifiesto" class="form-inline">
                        <div class="filter-group">
                            <label>Cargando información del viaje...</label>
                        </div>
                    </div>
                </div>

                <div class="bloque-admision">
                    <div class="bloque-titulo"><i class="fas fa-boxes"></i> Encomiendas para Validar (Arribo)</div>
                    <div class="admin-filters" data-admin-filters>
                        <button type="button" class="admin-filters__toggle btn secondary small" aria-expanded="false" aria-controls="recepcion-filters">
                            <i class="fas fa-filter"></i> Filtros
                        </button>
                        <div class="admin-filters__panel filters-bar" id="recepcion-filters" hidden>
                            <div class="filter-group">
                                <label for="f-recepcion-q">Buscar</label>
                                <input type="search" id="f-recepcion-q" class="filter-input" placeholder="Código, remitente, destinatario...">
                            </div>
                        </div>
                    </div>
                    <div class="table-container">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th style="width: 40px;"><input type="checkbox" id="check-all" checked></th>
                                    <th>Cod.Seg.</th>
                                    <th>Remitente</th>
                                    <th>Destinatario</th>
                                    <th>Peso</th>
                                </tr>
                            </thead>
                            <tbody id="tbody-items-recepcion">
                                <tr><td colspan="5" style="text-align:center;">Buscando bultos vinculados...</td></tr>
                            </tbody>
                        </table>
                    </div>
                    <div id="pagination-container"></div>
                </div>

                <div style="padding: 10px 0;">
                    <button type="submit" class="btn primary lg" style="width: 100%; height: 55px; font-size: 1.1rem; font-weight: bold;">
                        <i class="fas fa-check-double"></i> CONFIRMAR RECEPCIÓN EN ALMACÉN
                    </button>
                </div>
            </form>
        </section>
    </main>
</div>
<script src="<?= autoVer('js/recepcion.js') ?>" defer></script>
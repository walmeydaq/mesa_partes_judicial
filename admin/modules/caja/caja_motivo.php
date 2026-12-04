<?php
    declare(strict_types=1);
    
require_once __DIR__ . '/../../../includes/security_helper.php';
security_session_start();
    if (!isset($_SESSION['usuario']) || ($_SESSION['usuario']['rol'] ?? '') !== 'admin') {
        header('Location: ../../index.php'); exit;
    }
    require_once __DIR__ . '/../../../core/config_load.php';
    include '../../includes/head_setup.php'; 
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Motivos caja - SISMYPE</title>
</head>
<body>
    <div class="admin-layout">
        <?php $currentPage = 'caja'; include '../../includes/sidebar.php'; ?>
        <main class="admin-main">
            <header class="admin-header">
                <div>
                    <h1>Motivos de Movimientos</h1>
                    <p>Configure las categorías para ingresos y egresos de caja</p>
                </div>
                <div class="admin-toolbar">
                    <button type="button" id="btn-nuevo-motivo" class="btn primary">
                        <i class="fas fa-plus"></i> Nuevo Motivo
                    </button>
                    <a href="/admin/caja" class="btn secondary">
                        <i class="fas fa-arrow-left"></i> Volver a Caja
                    </a>
                </div>
            </header>

            <section class="admin-content">
                <div class="admin-panel" id="panel-motivos-list">
                    <div class="admin-filters admin-filters--inline-title" id="motivos-filters-root" data-admin-filters>
                        <div class="panel-header admin-filters__header">
                            <div class="panel-header__title-row">
                                <h2>Motivos registrados</h2>
                                <button type="button" class="btn secondary small admin-filters__toggle" aria-expanded="false" aria-controls="mot-filters-panel">
                                    <i class="fas fa-filter" aria-hidden="true"></i> Filtros
                                </button>
                            </div>
                        </div>
                        <div class="admin-filters__panel filters-bar" id="mot-filters-panel" hidden>
                            <div class="filter-group">
                                <label for="mot-f-q">Buscar</label>
                                <input type="search" id="mot-f-q" class="filter-input" placeholder="Nombre del motivo...">
                            </div>
                            <div class="filter-group">
                                <label for="mot-f-tipo">Tipo</label>
                                <select id="mot-f-tipo" class="filter-input filter-input--sm">
                                    <option value="">Todos</option>
                                    <option value="ingreso">Ingreso</option>
                                    <option value="egreso">Egreso</option>
                                </select>
                            </div>
                            <div class="filter-group filter-group--actions">
                                <button type="button" id="mot-btn-filtrar" class="btn primary small">Aplicar</button>
                                <button type="button" id="mot-btn-limpiar" class="btn secondary small">Limpiar</button>
                            </div>
                        </div>
                    </div>
                    <div class="admin-table-wrapper">
                        <table class="admin-table" id="tabla-motivos">
                            <thead>
                                <tr>
                                    <th class="sortable" data-sort="id_movimiento_tipo">ID <span class="sort-icon"></span></th>
                                    <th class="sortable" data-sort="nombre">Descripción <span class="sort-icon"></span></th>
                                    <th class="sortable" data-sort="tipo">Tipo de flujo <span class="sort-icon"></span></th>
                                    <th style="text-align:right">Acciones</th>
                                </tr>
                            </thead>
                            <tbody id="lista-motivos-body"></tbody>
                        </table>
                    </div>
                    <div id="pagination-motivos"></div>
                </div>

                <div class="admin-panel" id="panel-motivo-gestion" style="display:none;">
                    <div class="panel-header">
                        <h2 id="modal-titulo">Gestionar Motivo de Caja</h2>
                    </div>
                    <form id="form-gestion-motivo" class="panel-form">
                        <input type="hidden" name="id_movimiento_tipo" id="motivo_id">
                        <fieldset class="form-section">
                            <legend>Datos del motivo</legend>
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="motivo_nombre">Nombre / descripción</label>
                                    <input type="text" name="nombre" id="motivo_nombre" class="filter-input" required placeholder="Ej: Pago de alquiler">
                                </div>
                                <div class="form-group">
                                    <label for="motivo_tipo">Tipo de movimiento</label>
                                    <select name="tipo" id="motivo_tipo" class="filter-input" required>
                                        <option value="ingreso">INGRESO (+)</option>
                                        <option value="egreso">EGRESO (-)</option>
                                    </select>
                                </div>
                            </div>
                        </fieldset>
                        <div class="form-actions" style="justify-content:flex-start;">
                            <button type="submit" class="btn primary"><i class="fas fa-save" aria-hidden="true"></i> Guardar</button>
                            <button type="button" class="btn secondary" id="btn-cancelar-motivo">Cancelar</button>
                        </div>
                    </form>
                </div>
            </section>
        </main>
    </div>

    <script src="<?= autoVer('js/caja_motivo.js') ?>" defer></script>
</body>
</html>

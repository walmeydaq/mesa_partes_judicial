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
    <title>Comparación de Tarifas - DELIVERY CHINCHA</title>
</head>
<body>
<div class="admin-layout">
    <?php $currentPage = 'tarifas_km'; include '../../includes/sidebar.php'; ?>
    <main class="admin-main">
        <header class="admin-header">
            <h1>Comparación de Tarifas</h1>
            <p class="admin-subtitle">Compara precios entre combinaciones de vehículo y tipo de envío para tomar decisiones de ajuste.</p>
        </header>

        <section class="admin-content">
            <div class="admin-panel">
                <div class="panel-header">
                    <h2>Configuración</h2>
                    <a href="tarifas_km.php" class="btn secondary" title="Volver a tarifas"><i class="fas fa-arrow-left"></i> Volver</a>
                </div>

                <form class="panel-form" id="form-cmp-config" onsubmit="return false;">
                    <fieldset class="form-section">
                        <legend>Combinaciones a comparar</legend>
                        <div id="cmp-chips" style="display:flex; flex-wrap:wrap; gap:6px; margin-bottom:8px;"></div>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="cmp-add-vehiculo">Vehículo</label>
                                <select id="cmp-add-vehiculo"></select>
                            </div>
                            <div class="form-group">
                                <label for="cmp-add-envio">Tipo de envío</label>
                                <select id="cmp-add-envio"></select>
                            </div>
                            <div class="form-group">
                                <label>&nbsp;</label>
                                <button type="button" class="btn primary" id="cmp-btn-add"><i class="fas fa-plus"></i> Agregar</button>
                            </div>
                            <div class="form-group">
                                <label>&nbsp;</label>
                                <button type="button" class="btn secondary" id="cmp-btn-clear" title="Quitar todas"><i class="fas fa-eraser"></i> Limpiar</button>
                            </div>
                        </div>
                    </fieldset>

                    <fieldset class="form-section">
                        <legend>KM a evaluar</legend>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="cmp-kms">Lista (separados por coma)</label>
                                <input type="text" id="cmp-kms" value="1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12">
                            </div>
                            <div class="form-group">
                                <label>&nbsp;</label>
                                <button type="button" class="btn secondary" id="cmp-btn-reset-kms" title="Restaurar valores por defecto"><i class="fas fa-rotate-left"></i> Restaurar</button>
                            </div>
                        </div>
                    </fieldset>
                </form>
            </div>

            <div class="admin-panel">
                <div class="panel-header">
                    <h2>Matriz de precios</h2>
                    <span id="cmp-resumen" style="color:#64748b; font-size:0.85rem;"></span>
                </div>

                <div class="admin-table-wrapper">
                    <table class="admin-table" id="cmp-matriz">
                        <thead></thead>
                        <tbody></tbody>
                    </table>
                </div>

                <div style="margin-top:8px; font-size:0.78rem; color:#64748b;">
                    <span style="background:#d1fae5; color:#065f46; padding:1px 6px; border-radius:4px;">verde</span> = precio mínimo de la fila ·
                    <span style="background:#fee2e2; color:#991b1b; padding:1px 6px; border-radius:4px;">rojo</span> = precio máximo ·
                    <strong>Δ%</strong> es la variación de cada columna vs. la primera combinación.
                </div>
            </div>

            <div class="admin-panel" id="panel-listado-cmp">
                <div class="admin-filters admin-filters--inline-title" data-admin-filters>
                    <div class="panel-header admin-filters__header">
                        <div class="panel-header__title-row">
                            <h2>Listado de tarifas activas</h2>
                            <button type="button"
                                    class="btn secondary small admin-filters__toggle"
                                    aria-expanded="false"
                                    aria-controls="cmp-lista-filters-panel">
                                <i class="fas fa-filter" aria-hidden="true"></i> Filtros
                                <span class="admin-filters__badge" hidden>0</span>
                            </button>
                        </div>
                    </div>
                    <div class="admin-filters__panel filters-bar" id="cmp-lista-filters-panel" hidden>
                        <div class="filter-group">
                            <label for="cmp-f-q">Buscar</label>
                            <input type="search" id="cmp-f-q" class="filter-input" placeholder="Vehículo o tipo de envío...">
                        </div>
                        <div class="filter-group">
                            <label for="cmp-f-vehiculo">Vehículo</label>
                            <select id="cmp-f-vehiculo" class="filter-input filter-input--md">
                                <option value="">Todos</option>
                            </select>
                        </div>
                        <div class="filter-group">
                            <label for="cmp-f-envio">Tipo de envío</label>
                            <select id="cmp-f-envio" class="filter-input filter-input--md">
                                <option value="">Todos</option>
                            </select>
                        </div>
                        <div class="filter-group filter-group--actions">
                            <button type="button" id="cmp-btn-filtrar-lista" class="btn primary small" data-filters-apply>Aplicar</button>
                            <button type="button" id="cmp-btn-limpiar-lista" class="btn secondary small">Limpiar</button>
                        </div>
                    </div>
                </div>

                <div class="admin-table-wrapper">
                    <table class="admin-table" id="tabla-lista-tarifas-cmp">
                        <thead>
                            <tr>
                                <th class="sortable" data-sort="id_tarifa_km">ID <span class="sort-icon"></span></th>
                                <th class="sortable asc" data-sort="vehiculo_nombre">Vehículo <span class="sort-icon"></span></th>
                                <th class="sortable" data-sort="envio_nombre">Tipo envío <span class="sort-icon"></span></th>
                                <th class="sortable" data-sort="km_desde">Rango KM <span class="sort-icon"></span></th>
                                <th class="sortable" data-sort="precio_rango">Precio <span class="sort-icon"></span></th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
                <div id="pagination-container"></div>
            </div>
        </section>
    </main>
</div>
<div id="modal-edit-precio" class="modal">
    <div class="modal-content" style="max-width:480px;">
        <div class="modal-header" style="display:flex; justify-content:space-between; align-items:center; border-bottom:1px solid #e5e7eb; padding-bottom:10px; margin-bottom:14px;">
            <h3 style="margin:0;">Editar precio del rango</h3>
            <button type="button" class="close-btn" data-modal-close="modal-edit-precio" style="background:none; border:none; font-size:24px; cursor:pointer; color:#64748b;">&times;</button>
        </div>
        <form id="form-edit-precio" class="panel-form">
            <input type="hidden" id="ep-id" name="id_tarifa_km">
            <fieldset class="form-section">
                <legend>Datos del rango</legend>
                <p style="margin:0 0 12px; color:#475569; font-size:0.9rem;">
                    Vas a actualizar el <strong>precio del rango</strong>. Afecta a todos los KM dentro del rango (no solo al KM evaluado).
                </p>
                <div class="form-row">
                    <div class="form-group">
                        <label for="ep-vehiculo">Vehículo</label>
                        <input type="text" id="ep-vehiculo" readonly>
                    </div>
                    <div class="form-group">
                        <label for="ep-envio">Tipo de envío</label>
                        <input type="text" id="ep-envio" readonly>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="ep-rango">Rango (KM)</label>
                        <input type="text" id="ep-rango" readonly>
                    </div>
                    <div class="form-group">
                        <label for="ep-km">KM evaluado</label>
                        <input type="text" id="ep-km" readonly>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="ep-precio">Nuevo precio (S/)</label>
                        <input type="number" id="ep-precio" name="precio_rango" step="0.01" min="0" required>
                    </div>
                </div>
            </fieldset>
            <div class="form-actions" style="display:flex; gap:10px; justify-content:flex-end; margin-top:14px;">
                <button type="button" class="btn secondary" data-modal-close="modal-edit-precio">Cancelar</button>
                <button type="submit" class="btn primary"><i class="fas fa-save"></i> Guardar</button>
            </div>
        </form>
    </div>
</div>
<script src="<?= autoVer('js/tarifas_comparacion.js') ?>" defer></script>
</body>
</html>

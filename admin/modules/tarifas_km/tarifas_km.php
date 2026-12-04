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
    <title>Tarifas por Kilometraje - DELIVERY CHINCHA</title>
</head>
<body>
<div class="admin-layout">
    <?php $currentPage = 'tarifas_km'; include '../../includes/sidebar.php'; ?>
    <main class="admin-main">
        <header class="admin-header">
            <h1>Tarifas por Kilometraje</h1>
            <p class="admin-subtitle">Gestión de costos por rangos de distancia real, por vehículo y tipo de envío.</p>
        </header>

        <section class="admin-content">
            <div class="admin-panel">
                <div class="panel-header"><h2>Simulador de Ruta</h2></div>
                <div id="map" style="width: 100%; height: 400px; border-radius: 8px;"></div>
                <div class="filters-bar" style="margin-top:15px;">
                    <div class="filter-group">
                        <label for="sim-vehiculo">Tipo de vehículo</label>
                        <select id="sim-vehiculo" class="filter-input" title="Tarifa según vehículo y distancia"></select>
                    </div>
                    <div class="filter-group">
                        <label for="sim-envio">Tipo de envío</label>
                        <select id="sim-envio" class="filter-input" title="Tarifa según tipo de envío"></select>
                    </div>
                    <div class="filter-group">
                        <label>KM Estimados:</label>
                        <input type="text" id="info-distancia" class="filter-input" readonly>
                    </div>
                    <div class="filter-group">
                        <label>Precio Estimado:</label>
                        <input type="text" id="info-precio" class="filter-input" readonly style="font-weight:bold; color:#1e40af;">
                    </div>
                </div>
            </div>

            <div class="admin-panel" id="panel-listado">
                <div class="admin-filters admin-filters--inline-title" data-admin-filters>
                    <div class="panel-header admin-filters__header">
                        <div class="panel-header__title-row">
                            <h2>Configuración de Tarifas por Rango</h2>
                            <button type="button"
                                    class="btn secondary small admin-filters__toggle"
                                    aria-expanded="false"
                                    aria-controls="tarifas-filters-panel">
                                <i class="fas fa-filter" aria-hidden="true"></i> Filtros
                                <span class="admin-filters__badge" hidden>0</span>
                            </button>
                        </div>
                        <div style="display:flex; gap:8px; flex-wrap:wrap;">
                            <a href="vehiculos.php" class="btn secondary" title="Vehículo predeterminado para envíos programados" style="text-decoration:none;"><i class="fas fa-motorcycle"></i> Vehículos</a>
                            <a href="envio_tipos.php" class="btn secondary" title="Mantenimiento de tipos de envío" style="text-decoration:none;"><i class="fas fa-shipping-fast"></i> Tipos de envío</a>
                            <a href="tarifas_comparacion.php" class="btn secondary" title="Comparar precios entre combinaciones" style="text-decoration:none;"><i class="fas fa-balance-scale"></i> Comparar</a>
                            <button id="btn-copiar-tarifa" class="btn secondary" type="button" title="Copiar rangos de una combinación a otra"><i class="fas fa-copy"></i> Copiar</button>
                            <button id="btn-nueva-tarifa" class="btn primary" type="button"><i class="fas fa-plus"></i> Nueva Tarifa</button>
                        </div>
                    </div>
                    <div class="admin-filters__panel filters-bar" id="tarifas-filters-panel" hidden>
                        <div class="filter-group">
                            <label for="f-vehiculo">Vehículo</label>
                            <select id="f-vehiculo" class="filter-input">
                                <option value="">Todos</option>
                            </select>
                        </div>
                        <div class="filter-group">
                            <label for="f-envio">Tipo de envío</label>
                            <select id="f-envio" class="filter-input">
                                <option value="">Todos</option>
                            </select>
                        </div>
                        <div class="filter-group">
                            <label for="f-km">KM en rango</label>
                            <input type="number" step="0.01" min="0" id="f-km" class="filter-input" placeholder="Ej: 3.5">
                        </div>
                        <div class="filter-group">
                            <label for="f-precio-min">Precio desde (S/)</label>
                            <input type="number" step="0.01" min="0" id="f-precio-min" class="filter-input" placeholder="0.00">
                        </div>
                        <div class="filter-group">
                            <label for="f-precio-max">Precio hasta (S/)</label>
                            <input type="number" step="0.01" min="0" id="f-precio-max" class="filter-input" placeholder="0.00">
                        </div>
                        <div class="filter-group">
                            <label for="f-estado">Estado</label>
                            <select id="f-estado" class="filter-input">
                                <option value="">Todos</option>
                                <option value="activo">Activo</option>
                                <option value="inactivo">Inactivo</option>
                            </select>
                        </div>
                        <div class="filter-group filter-group--actions">
                            <button id="btn-filtrar-tarifas" class="btn primary small" type="button" data-filters-apply>Buscar</button>
                            <button id="btn-limpiar-tarifas" class="btn secondary small" type="button">Limpiar</button>
                        </div>
                    </div>
                </div>

                <div class="admin-table-wrapper">
                    <table class="admin-table" id="tabla-tarifas-km">
                        <thead>
                            <tr>
                                <th class="sortable asc" data-sort="vehiculo_nombre">Vehículo <span class="sort-icon"></span></th>
                                <th class="sortable" data-sort="envio_nombre">Tipo envío <span class="sort-icon"></span></th>
                                <th class="sortable" data-sort="km_desde">Rango (KM) <span class="sort-icon"></span></th>
                                <th class="sortable" data-sort="precio_rango">Precio (S/) <span class="sort-icon"></span></th>
                                <th class="sortable" data-sort="recargo">Recargo (S/) <span class="sort-icon"></span></th>
                                <th class="sortable" data-sort="estado">Estado <span class="sort-icon"></span></th>
                                <th style="text-align:left;">Acciones</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
                <div id="pagination-container"></div>
            </div>

            <div class="admin-panel" id="panel-form-tarifa" style="display:none; margin-top:20px;">
                <div class="panel-header">
                    <h2 id="tarifa-form-title">Nueva Configuración por Rango</h2>
                </div>
                <form id="form-tarifa-km" class="panel-form">
                    <input type="hidden" id="tarifa-id" name="id_tarifa_km">
                    <fieldset class="form-section">
                        <legend>Combinación y rango</legend>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="tarifa-vehiculo">Tipo de Vehículo</label>
                                <select name="id_vehiculo" id="tarifa-vehiculo" required></select>
                            </div>
                            <div class="form-group">
                                <label for="tarifa-envio">Tipo de Envío</label>
                                <select name="id_envio_tipo" id="tarifa-envio" required></select>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="tarifa-desde">KM Desde</label>
                                <input type="number" step="0.01" min="0" name="km_desde" id="tarifa-desde" value="0.00" required>
                            </div>
                            <div class="form-group">
                                <label for="tarifa-hasta">KM Hasta</label>
                                <input type="number" step="0.01" min="0" name="km_hasta" id="tarifa-hasta" value="1.00" required>
                            </div>
                        </div>
                    </fieldset>
                    <fieldset class="form-section">
                        <legend>Precios y estado</legend>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="tarifa-precio">Precio del Rango (S/)</label>
                                <input type="number" step="0.01" min="0" name="precio_rango" id="tarifa-precio" value="0.00" required>
                            </div>
                            <div class="form-group">
                                <label for="tarifa-recargo">Recargo del Rango (S/)</label>
                                <input type="number" step="0.01" min="0" name="recargo" id="tarifa-recargo" value="0.00" required>
                            </div>
                            <div class="form-group">
                                <label for="tarifa-estado">Estado</label>
                                <select name="estado" id="tarifa-estado">
                                    <option value="activo">Activo</option>
                                    <option value="inactivo">Inactivo</option>
                                </select>
                            </div>
                        </div>
                    </fieldset>
                    <div class="form-actions" style="justify-content: flex-start;">
                        <button type="submit" class="btn primary"><i class="fas fa-save"></i> Guardar Rango</button>
                        <button type="button" id="btn-cancelar-tarifa" class="btn secondary">Cancelar</button>
                    </div>
                </form>
            </div>
        </section>
    </main>
</div>
<div id="modal-copiar-tarifa" class="modal">
    <div class="modal-content" style="max-width:640px;">
        <div class="modal-header" style="display:flex; justify-content:space-between; align-items:center; border-bottom:1px solid #e5e7eb; padding-bottom:10px; margin-bottom:14px;">
            <h3 style="margin:0;">Copiar tarifas a otra combinación</h3>
            <button type="button" class="close-btn" data-modal-close="modal-copiar-tarifa" style="background:none; border:none; font-size:24px; cursor:pointer; color:#64748b;">&times;</button>
        </div>
        <form id="form-copiar-tarifa" class="panel-form">
            <p style="margin:0 0 12px; color:#475569; font-size:0.9rem;">
                Copia todos los rangos <strong>activos</strong> del origen al destino. Útil cuando varias combinaciones comparten la misma tabla de precios.
            </p>

            <fieldset class="form-section">
                <legend>Origen</legend>
                <div class="form-row">
                    <div class="form-group">
                        <label for="cop-origen-vehiculo">Vehículo origen</label>
                        <select id="cop-origen-vehiculo" required></select>
                    </div>
                    <div class="form-group">
                        <label for="cop-origen-envio">Tipo de envío origen</label>
                        <select id="cop-origen-envio" required></select>
                    </div>
                </div>
                <div id="cop-resumen-origen" style="margin-top:6px; font-size:0.85rem; color:#64748b;"></div>
            </fieldset>

            <fieldset class="form-section">
                <legend>Destino</legend>
                <div class="form-row">
                    <div class="form-group">
                        <label for="cop-destino-vehiculo">Vehículo destino</label>
                        <select id="cop-destino-vehiculo" required></select>
                    </div>
                    <div class="form-group">
                        <label for="cop-destino-envio">Tipo de envío destino</label>
                        <select id="cop-destino-envio" required></select>
                    </div>
                </div>
            </fieldset>

            <fieldset class="form-section">
                <legend>Opciones</legend>
                <div class="form-row">
                    <div class="form-group">
                        <label for="cop-ajuste">Variación de precio (S/)</label>
                        <input type="number" step="0.01" id="cop-ajuste" value="0" placeholder="Ej: 2 (+S/ 2.00) o -1.5 (-S/ 1.50)">
                        <small style="color:#6b7280; font-size:0.75rem;">Importe a sumar (o restar) a cada precio. Si el resultado fuera negativo, se ajusta a S/ 0.00.</small>
                    </div>
                    <div class="form-group">
                        <label for="cop-conflicto">Si destino ya tiene rangos</label>
                        <select id="cop-conflicto">
                            <option value="skip" selected>Omitir los traslapes</option>
                            <option value="replace">Reemplazar todos los del destino</option>
                        </select>
                    </div>
                </div>
            </fieldset>

            <div class="form-actions" style="justify-content: flex-start;">
                <button type="submit" class="btn primary"><i class="fas fa-copy"></i> Copiar</button>
                <button type="button" class="btn secondary" data-modal-close="modal-copiar-tarifa">Cancelar</button>
            </div>
        </form>
    </div>
</div>

<script src="https://maps.googleapis.com/maps/api/js?key=<?= google_maps_api_key_attr() ?>&libraries=places" defer></script>
<script src="<?= autoVer('js/tarifas_km.js') ?>" defer></script>
</body>
</html>

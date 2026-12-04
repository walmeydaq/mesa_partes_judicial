<?php
    declare(strict_types=1);
    
require_once __DIR__ . '/../../../includes/security_helper.php';
security_session_start();
    if (!isset($_SESSION['usuario']) || ($_SESSION['usuario']['rol'] ?? '') !== 'admin') {
        header('Location: ../../index.php'); exit;
    }
    require_once __DIR__ . '/../../../core/config_load.php';
    include '../../includes/head_setup.php';
    
    $servicios = $pdo->query("SELECT * FROM servicios_medicos WHERE estado = 'activo' ORDER BY nombre ASC")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Cotizaciones SM - SISMYPE</title>
    <style>
        /* Ajustes específicos para evitar el desbordamiento en el modal */
        .form-row-services {
            display: flex; 
            gap: 8px; 
            align-items: flex-end; 
            flex-wrap: nowrap;
        }
        .col-service { flex: 1; min-width: 0; }
        .col-small { width: 80px; flex-shrink: 0; }
        .col-btn { flex-shrink: 0; }
        
        .form-row-services .filter-input {
            width: 100%;
            box-sizing: border-box;
        }
    </style>
</head>
<body>
    <div class="admin-layout">
        <?php $currentPage = 'atenciones'; include '../../includes/sidebar.php'; ?>

        <main class="admin-main">
            <header class="admin-header">
                <h1>Cotizaciones de Servicios Médicos</h1>
                <div class="admin-toolbar">
                    <a href="../atenciones/atenciones.php" class="btn secondary" style="background-color: #6c757d; color:white; margin-right: 10px;">
                        <i class="fas fa-arrow-left"></i> Atrás
                    </a>
                    <button type="button" id="btn-nueva-cotizacion" class="btn primary">
                        <i class="fas fa-file-invoice-dollar"></i> Nueva Cotización
                    </button>
                </div>
            </header>

            <section class="admin-content">
                <div class="admin-panel">
                    <div class="admin-filters admin-filters--inline-title" data-admin-filters>
                        <div class="panel-header admin-filters__header">
                            <div class="panel-header__title-row">
                                <h2>Listado de cotizaciones</h2>
                                <button type="button"
                                        class="btn secondary small admin-filters__toggle"
                                        aria-expanded="false"
                                        aria-controls="cotizacion-filters-panel">
                                    <i class="fas fa-filter" aria-hidden="true"></i> Filtros
                                    <span class="admin-filters__badge" hidden>0</span>
                                </button>
                            </div>
                        </div>
                        <div class="admin-filters__panel filters-bar" id="cotizacion-filters-panel" hidden>
                            <div class="filter-group">
                                <label for="f-busqueda">Buscador</label>
                                <input type="text" id="f-busqueda" class="filter-input" placeholder="Nombre o DNI del cliente...">
                            </div>
                            <div class="filter-group filter-actions">
                                <button type="button" id="btn-filtrar" class="btn primary small" data-filters-apply>Actualizar</button>
                            </div>
                        </div>
                    </div>

                    <div class="admin-table-wrapper">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th class="sortable" data-sort="codigo">Código <span class="sort-icon"></span></th>
                                    <th class="sortable desc" data-sort="fecha">Fecha <span class="sort-icon"></span></th>
                                    <th class="sortable" data-sort="cliente">Cliente <span class="sort-icon"></span></th>
                                    <th class="sortable" data-sort="total">Total <span class="sort-icon"></span></th>
                                    <th>Servicios</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody id="lista-cotizaciones"></tbody>
                        </table>
                    </div>
                    <div id="pagination-container"></div>
                </div>
            </section>
        </main>
    </div>

    <div id="modal-cotizacion" class="modal">
        <div class="modal-content" style="max-width:750px;">
            <div class="modal-header">
                <h3>Crear Cotización</h3>
                <button type="button" class="close-btn" data-modal-close="modal-cotizacion">&times;</button>
            </div>
            <form id="form-cotizacion">
                <div class="form-row" style="display:flex; gap:10px; margin-bottom: 15px;">
                    <div class="form-group" style="flex:2;">
                        <label>Nombre del Cliente</label>
                        <input type="text" name="cliente_nombre" class="filter-input" required>
                    </div>
                    <div class="form-group" style="flex:1;">
                        <label>DNI</label>
                        <input type="text" name="cliente_dni" class="filter-input">
                    </div>
                </div>
                
                <hr style="margin: 15px 0;">
                <h4 style="margin-bottom: 10px;">Agregar Servicios</h4>
                
                <div class="form-row-services" style="margin-bottom: 10px;">
                    <div class="form-group col-service">
                        <label>Seleccionar Servicio</label>
                        <select id="sel-serv" class="filter-input">
                            <option value="">Elija...</option>
                            <?php foreach($servicios as $s): ?>
                                <option value="<?= $s['id_servicio'] ?>" data-nombre="<?= $s['nombre'] ?>" data-precio="<?= $s['precio'] ?>" data-sesiones="<?= $s['sesiones'] ?>">
                                    <?= $s['nombre'] ?> (S/ <?= $s['precio'] ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group col-small">
                        <label>Precio</label>
                        <input type="number" id="temp-precio" class="filter-input" step="0.01">
                    </div>
                    <div class="form-group col-small">
                        <label>Sesiones</label>
                        <input type="number" id="temp-sesiones" class="filter-input">
                    </div>
                </div>

                <div style="display: flex; gap: 8px; align-items: flex-end; margin-bottom: 15px;">
                    <div class="form-group" style="flex: 1;">
                        <label>Indicaciones del Servicio</label>
                        <input type="text" id="temp-indicaciones" class="filter-input" placeholder="Ej: Ayunas, traer orden médica...">
                    </div>
                    <div class="form-group col-btn">
                        <button type="button" id="btn-agregar-servicio-cot" class="btn primary" style="padding: 10px 15px;">
                            <i class="fas fa-plus"></i> Agregar
                        </button>
                    </div>
                </div>

                <div class="admin-table-wrapper" style="margin-top:20px; max-height: 250px; overflow-y: auto;">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Servicio</th>
                                <th style="text-align:center; width: 60px;">Sesiones</th>
                                <th style="text-align:right; width: 100px;">Subtotal</th>
                                <th style="text-align:center; width: 50px;">-</th>
                            </tr>
                        </thead>
                        <tbody id="tabla-items-cotizacion"></tbody>
                        <tfoot>
                            <tr>
                                <th colspan="2" style="text-align: right;">TOTAL:</th>
                                <th id="txt-total-cot" style="text-align: right;">S/ 0.00</th>
                                <th></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <div class="modal-actions" style="margin-top: 20px;">
                    <button type="submit" class="btn primary" style="padding: 10px 25px;">Guardar Cotización</button>
                    <button type="button" class="btn secondary" data-modal-close="modal-cotizacion">Cerrar</button>
                </div>
            </form>
        </div>
    </div>

    <script src="<?= autoVer('js/cotizacion_sm.js') ?>" defer></script>
</body>
</html>

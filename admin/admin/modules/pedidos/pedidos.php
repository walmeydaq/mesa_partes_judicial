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
  <title>Pedidos - SISMYPE</title>
</head>
<body>
  <div class="admin-layout">

    <?php $currentPage = 'pedidos'; include '../../includes/sidebar.php'; ?>

    <main class="admin-main">
      <header class="admin-header">
        <h1>Pedidos</h1>
        <p class="admin-subtitle">Gestiona pedidos, estados y detalles.</p>
      </header>

      <section class="admin-content">
        <div id="ped-message" class="admin-message" style="display:none;"></div>

        <div class="admin-panel" id="panel-listado">
          <div class="admin-filters admin-filters--inline-title" data-admin-filters>
            <div class="panel-header admin-filters__header">
              <div class="panel-header__title-row">
                <h2>Listado de pedidos</h2>
                <button type="button"
                        class="btn secondary small admin-filters__toggle"
                        aria-expanded="false"
                        aria-controls="ped-filters-panel">
                  <i class="fas fa-filter" aria-hidden="true"></i> Filtros
                  <span class="admin-filters__badge" hidden>0</span>
                </button>
              </div>
            </div>
            <div class="admin-filters__panel filters-bar" id="ped-filters-panel" hidden>
            <div class="filter-group">
                <label for="f-establecimiento">Establecimiento</label>
                <select id="f-establecimiento" class="filter-input filter-input--md">
                    <option value="">Todos</option>
                </select>
            </div>
            <div class="filter-group">
                <label for="f-estado">Estado</label>
                <select id="f-estado" class="filter-input filter-input--sm">
                    <option value="">Todos</option>
                    <option value="pendiente">Pendiente</option>
                    <option value="confirmado">Confirmado</option>
                    <option value="entregado">Entregado</option>
                    <option value="cancelado">Cancelado</option>
                </select>
            </div>
            <div class="filter-group">
                <label for="f-cliente">Cliente</label>
                <input type="text" id="f-cliente" class="filter-input filter-input--sm" placeholder="Nombre...">
            </div>
            <div class="filter-group">
                <label for="f-fecha-ini">Desde</label>
                <input type="date" id="f-fecha-ini" class="filter-input">
            </div>
            <div class="filter-group">
                <label for="f-fecha-fin">Hasta</label>
                <input type="date" id="f-fecha-fin" class="filter-input">
            </div>
            <div class="filter-group">
                <label for="f-min-total">Imp. Min</label>
                <input type="number" id="f-min-total" class="filter-input filter-input--xs" placeholder="0.00">
            </div>
            <div class="filter-group">
                <label for="f-max-total">Imp. Max</label>
                <input type="number" id="f-max-total" class="filter-input filter-input--xs" placeholder="0.00">
            </div>
            <div class="filter-group filter-actions">
                <button type="button" id="btn-filtrar" class="btn primary small" data-filters-apply>Filtrar</button>
                <button type="button" id="btn-limpiar" class="btn secondary small">Limpiar</button>
            </div>
            </div>
          </div>
          
          <div class="admin-table-wrapper">
            <table class="admin-table" id="tabla-pedidos">
              <thead>
                <tr>
                  <th class="sortable" data-sort="id_pedido">ID <span class="sort-icon"></span></th>
                  <th class="sortable" data-sort="cliente">Cliente <span class="sort-icon"></span></th>
                  <th class="sortable" data-sort="tipo_cliente">Tipo <span class="sort-icon"></span></th>
                  <th class="sortable" data-sort="establecimiento">Establecimiento <span class="sort-icon"></span></th> 
                  <th class="sortable desc" data-sort="fecha_pedido">Fecha <span class="sort-icon"></span></th>
                  <th class="sortable" data-sort="total">Total <span class="sort-icon"></span></th>
                  <th class="sortable" data-sort="estado">Estado <span class="sort-icon"></span></th>
                  <th>Acciones</th>
                </tr>
              </thead>
              <tbody></tbody>
            </table>
          </div>

          <div id="pagination-container"></div>
        </div>

        <div class="admin-panel" id="panel-detalle" style="display:none;">
          <div class="panel-header">
            <h2 id="detalle-titulo">Detalle del Pedido</h2>
            <button class="btn secondary small" id="btn-volver-listado">Cerrar</button>
          </div>

          <div class="detalle-info-grid" style="background:#f9fafb; padding:15px; border-radius:8px; border:1px solid #e5e7eb; margin-bottom:20px; display:grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap:15px;">
            <div><strong>Cliente:</strong> <span id="lbl-cliente"></span></div>
            <div><strong>Tipo:</strong> <span id="lbl-tipo-cliente"></span></div>
            <div><strong>Teléfono:</strong> <span id="lbl-telefono"></span></div>
            <div><strong>Establecimiento:</strong> <span id="lbl-establecimiento" style="color:var(--admin-primary);"></span></div>
            <div><strong>Entrega:</strong> <span id="lbl-tipo-entrega" style="text-transform: uppercase;"></span></div>
            <div><strong>Fecha:</strong> <span id="lbl-fecha"></span></div>
            <div><strong>Código seguimiento:</strong> <span id="lbl-codigo-seguimiento" style="font-family:monospace; letter-spacing:0.08em;"></span></div>
          </div>

          <form id="form-detalle" class="panel-form">
            <input type="hidden" id="edit-id-pedido" name="id_pedido">

            <fieldset class="form-section">
              <legend>Estado del pedido</legend>
            <div class="form-row" style="margin-top:15px; margin-bottom:15px;">
              <div class="form-group" style="max-width:200px;">
                <label for="edit-estado">Estado del Pedido</label>
                <select id="edit-estado" name="estado">
                  <option value="pendiente">Pendiente</option>
                  <option value="confirmado">Confirmado</option>
                  <option value="entregado">Entregado</option>
                  <option value="cancelado">Cancelado</option>
                </select>
              </div>
            </div>
            </fieldset>

            <fieldset class="form-section">
              <legend>Ítems del pedido</legend>
            <div class="admin-table-wrapper">
                <table class="admin-table" id="tabla-detalle-items">
                  <thead>
                    <tr>
                      <th>Producto</th>
                      <th>Precio Unit.</th>
                      <th>Cant.</th>
                      <th>Subtotal</th>
                      <th>Acción</th>
                    </tr>
                  </thead>
                  <tbody></tbody>
                  <tfoot>
                    <tr>
                      <td colspan="3" style="text-align:right;"><strong>TOTAL:</strong></td>
                      <td colspan="2"><strong id="lbl-total-calc">S/ 0.00</strong></td>
                    </tr>
                  </tfoot>
                </table>
            </div>
            </fieldset>

            <div class="form-actions" id="actions-editar" style="justify-content:flex-start;">
              <button type="submit" class="btn primary"><i class="fas fa-save" aria-hidden="true"></i> Guardar cambios</button>
              <button type="button" class="btn secondary" id="btn-cancelar-detalle">Cancelar</button>
            </div>
            <div class="form-actions" id="actions-ver" style="display:none; flex-wrap:wrap; gap:10px; align-items:center;">
                <button type="button" class="btn primary" id="btn-whatsapp-detalle" style="background-color:#25D366; border-color:#25D366;">Enviar a WhatsApp ð??±</button>
                <span style="display:inline-flex; flex-wrap:wrap; gap:8px; align-items:center;">
                  <button type="button" class="btn secondary small" id="btn-print-a4" title="Vista previa e impresión en hoja A4">Imprimir A4</button>
                  <button type="button" class="btn secondary small" id="btn-print-ticket" title="Ticket térmico ancho 80 mm">Ticket 80&nbsp;mm</button>
                </span>
            </div>
          </form>
        </div>

      </section>
    </main>
  </div>
  <script src="<?= autoVer('js/pedidos.js') ?>" defer></script>
</body>
</html>

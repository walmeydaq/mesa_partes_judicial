<?php
declare(strict_types=1);

require_once __DIR__ . '/../../../includes/security_helper.php';
security_session_start();

if (!isset($_SESSION['usuario']) || ($_SESSION['usuario']['rol'] ?? '') !== 'admin') {
    header('Location: ../../index.php');
    exit;
}

require_once __DIR__ . '/../../../core/config_load.php';
require_once __DIR__ . '/../../includes/panel_auth.php';
require_once __DIR__ . '/../../includes/authz_menu.php';

// Asegurar establecimiento en sesión antes de pintar la vista / JS
$idEstSesion = (int) ($_SESSION['id_establecimiento'] ?? 0);
if ($idEstSesion <= 0) {
    $uid = resolveSessionUserId($_SESSION['usuario'] ?? []);
    if ($uid > 0) {
        assignPrincipalEstablecimientoIfEmpty($pdo, $uid);
        $stEst = $pdo->prepare(
            'SELECT id_establecimiento FROM usuario_establecimientos
              WHERE id_usuario = ? ORDER BY es_principal DESC, id_establecimiento ASC LIMIT 1'
        );
        $stEst->execute([$uid]);
        $idEstSesion = (int) ($stEst->fetchColumn() ?: 0);
        if ($idEstSesion > 0) {
            $_SESSION['id_establecimiento'] = $idEstSesion;
        }
    }
}

include '../../includes/head_setup.php';

$hoy = (new DateTime('now', new DateTimeZone('America/Lima')))->format('Y-m-d');
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Ventas</title>
  <script>window.VENTAS_ID_ESTABLECIMIENTO = <?= (int) $idEstSesion ?>;</script>
  <style>
    .ventas-items-empty {
      border: 2px dashed #cbd5e1;
      border-radius: 8px;
      padding: 28px 16px;
      text-align: center;
      color: #64748b;
      margin: 12px 0;
    }
    .ventas-totales {
      display: flex;
      flex-wrap: wrap;
      gap: 12px 24px;
      justify-content: flex-end;
      margin-top: 12px;
      font-size: 0.95rem;
    }
    .ventas-totales strong { font-size: 1.15rem; }
    .ventas-suggest {
      position: absolute;
      z-index: 20;
      left: 0; right: 0;
      background: #fff;
      border: 1px solid #cbd5e1;
      border-radius: 6px;
      max-height: 220px;
      overflow: auto;
      box-shadow: 0 8px 20px rgba(0,0,0,.08);
    }
    .ventas-suggest button {
      display: block;
      width: 100%;
      text-align: left;
      border: 0;
      background: transparent;
      padding: 8px 12px;
      cursor: pointer;
    }
    .ventas-suggest button:hover { background: #f1f5f9; }
    .panel-form .form-group { position: relative; }
    .badge-sunat {
      display: inline-block;
      padding: 2px 8px;
      border-radius: 999px;
      font-size: 0.78rem;
      font-weight: 600;
    }
    .badge-sunat.aceptado { background: #dcfce7; color: #166534; }
    .badge-sunat.pendiente { background: #fef9c3; color: #854d0e; }
    .badge-sunat.enviado { background: #dbeafe; color: #1e40af; }
    .badge-sunat.registrado { background: #e0e7ff; color: #3730a3; }
    .badge-sunat.observado { background: #ffedd5; color: #9a3412; }
    .badge-sunat.rechazado { background: #fee2e2; color: #991b1b; }
    .badge-sunat.anulado,
    .badge-sunat.por_anular { background: #f1f5f9; color: #475569; }
    .badge-sunat.no_aplica { background: #f1f5f9; color: #475569; }
    .ventas-saldo { color: #c2410c; font-weight: 600; }
    .ventas-acciones { white-space: nowrap; vertical-align: middle; }
    .ventas-acciones__btns {
      display: flex;
      flex-wrap: wrap;
      gap: 4px;
      align-items: center;
    }
    #modal-item .modal-content.panel-form { max-width: 560px; }
    #modal-cliente .modal-content.panel-form { max-width: 560px; }
    .ventas-cliente-search {
      display: flex;
      gap: 8px;
      align-items: stretch;
    }
    .ventas-cliente-search input { flex: 1; min-width: 0; }
    .ventas-cliente-search #btn-nuevo-cliente {
      flex: 0 0 auto;
      min-width: 42px;
      padding-left: 12px;
      padding-right: 12px;
    }
    .ventas-tabs {
      display: flex;
      flex-wrap: wrap;
      gap: 6px;
      margin-bottom: -16px;
    }
    .ventas-tab {
      padding: 8px 14px;
      border: 1px solid #e2e8f0;
      background: #fff;
      border-radius: 8px;
      cursor: pointer;
      font-weight: 600;
      color: #475569;
    }
    .ventas-tab.active {
      background: var(--admin-primary, #B9984B);
      color: #fff;
      border-color: var(--admin-primary, #B9984B);
    }
    body.ventas-ambito-interna .col-sunat,
    body.ventas-ambito-interna #wrap-f-tipo,
    body.ventas-ambito-interna #wrap-f-sunat {
      display: none !important;
    }
  </style>
</head>
<body>
<div class="admin-layout">
  <?php $currentPage = 'ventas'; include '../../includes/sidebar.php'; ?>
  <main class="admin-main">
    <header class="admin-header">
      <h1>Ventas</h1>
      <p class="admin-subtitle" id="ventas-subtitle">Boletas y facturas electrónicas. Las series se toman del establecimiento (Establecimientos → Series).</p>
    </header>
    <section class="admin-content">
      <div id="ventas-msg" class="admin-message" style="display:none;"></div>

      <nav class="ventas-tabs" role="tablist" aria-label="Ámbito de ventas">
        <button type="button" class="ventas-tab active" data-ambito="cpe" role="tab" aria-selected="true">
          <i class="fas fa-file-invoice" aria-hidden="true"></i> Comprobantes (boleta / factura)
        </button>
        <button type="button" class="ventas-tab" data-ambito="interna" role="tab" aria-selected="false">
          <i class="fas fa-store" aria-hidden="true"></i> Ventas internas (nota de venta)
        </button>
      </nav>

      <!-- LISTADO -->
      <div class="admin-panel" id="panel-listado">
        <div class="admin-filters admin-filters--inline-title" data-admin-filters>
          <div class="panel-header admin-filters__header">
            <div class="panel-header__title-row">
              <h2 id="listado-title">Comprobantes de pago</h2>
              <button type="button" class="btn secondary small admin-filters__toggle"
                      aria-expanded="false" aria-controls="ventas-filters">
                <i class="fas fa-filter"></i> Filtros
              </button>
            </div>
            <button type="button" id="btn-nuevo" class="btn primary">
              <i class="fas fa-plus"></i> <span id="btn-nuevo-label">Nuevo comprobante</span>
            </button>
          </div>
          <div class="admin-filters__panel filters-bar" id="ventas-filters" hidden>
            <div class="filter-group">
              <label for="f-q">Buscar</label>
              <input type="search" id="f-q" class="filter-input" placeholder="Cliente, series-número...">
            </div>
            <div class="filter-group" id="wrap-f-tipo">
              <label for="f-tipo">Tipo</label>
              <select id="f-tipo" class="filter-input">
                <option value="">Todos</option>
                <option value="factura">Factura</option>
                <option value="boleta">Boleta</option>
              </select>
            </div>
            <div class="filter-group">
              <label for="f-estado">Estado</label>
              <select id="f-estado" class="filter-input">
                <option value="">Todos</option>
                <option value="registrado">Registrado</option>
                <option value="anulado">Anulado</option>
              </select>
            </div>
            <div class="filter-group" id="wrap-f-sunat">
              <label for="f-sunat">SUNAT</label>
              <select id="f-sunat" class="filter-input">
                <option value="">Todos</option>
                <option value="pendiente">Pendiente</option>
                <option value="enviado">Enviado</option>
                <option value="aceptado">Aceptado</option>
                <option value="rechazado">Rechazado</option>
                <option value="no_aplica">No aplica</option>
              </select>
            </div>
            <div class="filter-group">
              <label for="f-fecha-ini">Desde</label>
              <input type="date" id="f-fecha-ini" class="filter-input">
            </div>
            <div class="filter-group">
              <label for="f-fecha-fin">Hasta</label>
              <input type="date" id="f-fecha-fin" class="filter-input">
            </div>
            <div class="filter-group filter-group--actions">
              <button type="button" id="btn-filtrar" class="btn primary small">Aplicar</button>
              <button type="button" id="btn-limpiar" class="btn secondary small">Limpiar</button>
            </div>
          </div>
        </div>
        <div class="admin-table-wrapper">
          <table class="admin-table" id="tabla-ventas">
            <thead>
              <tr>
                <th class="sortable" data-sort="fecha_emision">Emisión <span class="sort-icon"></span></th>
                <th class="sortable" data-sort="cliente_razon_social">Cliente <span class="sort-icon"></span></th>
                <th class="sortable" data-sort="tipo_documento">Tipo <span class="sort-icon"></span></th>
                <th class="col-sunat">SUNAT</th>
                <th class="sortable" data-sort="total">Total <span class="sort-icon"></span></th>
                <th class="sortable" data-sort="saldo_pendiente">Saldo <span class="sort-icon"></span></th>
                <th>Acciones</th>
              </tr>
            </thead>
            <tbody></tbody>
          </table>
        </div>
        <div id="pagination-container"></div>
      </div>

      <!-- FORMULARIO NUEVO -->
      <div class="admin-panel" id="panel-form" style="display:none;">
        <div class="panel-header">
          <h2 id="form-title">Nuevo comprobante</h2>
        </div>

        <form id="form-venta" class="panel-form panel-form-wide" autocomplete="off">
          <fieldset class="form-section">
            <legend>Documento</legend>
            <div class="form-row">
              <div class="form-group">
                <label for="v-tipo">Tipo documento</label>
                <select id="v-tipo" name="tipo_documento" required>
                  <option value="">Cargando...</option>
                </select>
                <small id="v-tipo-hint" style="color:#6b7280; font-size:0.75rem;">Solo boleta o factura con series en este establecimiento.</small>
              </div>
              <div class="form-group">
                <label for="v-serie">Serie</label>
                <select id="v-serie" name="serie" required></select>
                <small style="color:#6b7280; font-size:0.75rem;">Series del establecimiento actual.</small>
              </div>
              <div class="form-group">
                <label for="v-fecha-emision">Fec. emisión</label>
                <input type="date" id="v-fecha-emision" name="fecha_emision" value="<?= htmlspecialchars($hoy) ?>" required>
              </div>
              <div class="form-group">
                <label for="v-fecha-venc">Fec. vencimiento</label>
                <input type="date" id="v-fecha-venc" name="fecha_vencimiento" value="<?= htmlspecialchars($hoy) ?>" required>
              </div>
            </div>
            <div class="form-row">
              <div class="form-group">
                <label for="v-condicion">Condición de pago</label>
                <select id="v-condicion" name="condicion_pago">
                  <option value="contado">Contado</option>
                  <option value="credito">Crédito</option>
                </select>
              </div>
              <div class="form-group" id="wrap-metodo-pago">
                <label for="v-metodo">Método de pago</label>
                <select id="v-metodo" name="metodo_pago">
                  <option value="efectivo">Efectivo</option>
                  <option value="yape">Yape</option>
                  <option value="plin">Plin</option>
                  <option value="transferencia">Transferencia</option>
                </select>
              </div>
            </div>
          </fieldset>

          <fieldset class="form-section">
            <legend>Cliente</legend>
            <div class="form-row">
              <div class="form-group">
                <label for="v-cliente-q">Cliente</label>
                <div class="ventas-cliente-search">
                  <input type="search" id="v-cliente-q" placeholder="Buscar por nombre o documento..." autocomplete="off">
                  <button type="button" id="btn-nuevo-cliente" class="btn secondary" title="Crear cliente">
                    <i class="fas fa-user-plus" aria-hidden="true"></i>
                  </button>
                </div>
                <div id="v-cliente-suggest" class="ventas-suggest" style="display:none;"></div>
                <small style="color:#6b7280; font-size:0.75rem;">Escriba al menos 2 caracteres y seleccione un cliente.</small>
              </div>
            </div>
            <div class="form-row" id="wrap-cli-dir" hidden>
              <div class="form-group">
                <label for="v-cli-dir">Dirección</label>
                <input type="text" id="v-cli-dir" name="cliente_direccion" placeholder="Se completa al seleccionar el cliente">
              </div>
            </div>
            <input type="hidden" id="v-id-cliente" name="id_cliente" value="">
            <input type="hidden" id="v-cli-tipo" name="cliente_tipo_doc" value="1">
            <input type="hidden" id="v-cli-num" name="cliente_numero_doc" value="">
            <input type="hidden" id="v-cli-razon" name="cliente_razon_social" value="">
            <input type="hidden" id="v-cli-email" name="cliente_email" value="">
          </fieldset>

          <fieldset class="form-section">
            <legend>Productos</legend>
            <div class="form-row">
              <div class="form-group">
                <button type="button" id="btn-agregar-item" class="btn primary small">
                  <i class="fas fa-plus"></i> Agregar producto (F2)
                </button>
              </div>
            </div>
            <div id="ventas-items-empty" class="ventas-items-empty">
              Sin ítems. Pulse «Agregar producto» (F2).
            </div>
            <div class="admin-table-wrapper" id="wrap-items-table" style="display:none;">
              <table class="admin-table" id="tabla-items">
                <thead>
                  <tr>
                    <th>Producto</th>
                    <th>Cant.</th>
                    <th>P. unit.</th>
                    <th>Afectación</th>
                    <th>Total</th>
                    <th></th>
                  </tr>
                </thead>
                <tbody></tbody>
              </table>
            </div>
            <div class="ventas-totales">
              <span>Gravadas: S/ <span id="tot-grav">0.00</span></span>
              <span>IGV: S/ <span id="tot-igv">0.00</span></span>
              <span><strong>Total: S/ <span id="tot-total">0.00</span></strong></span>
            </div>
          </fieldset>

          <fieldset class="form-section">
            <legend>Observaciones</legend>
            <div class="form-row">
              <div class="form-group">
                <label for="v-obs">Observaciones</label>
                <textarea id="v-obs" name="observaciones" rows="2" placeholder="Opcional"></textarea>
              </div>
            </div>
          </fieldset>

          <div class="form-actions" style="justify-content: flex-start;">
            <button type="submit" id="btn-guardar-venta" class="btn primary">
              <i class="fas fa-save"></i> Guardar
            </button>
            <button type="button" id="btn-cancelar" class="btn secondary">Cancelar</button>
          </div>
        </form>
      </div>
    </section>
  </main>
</div>

<!-- Modal agregar producto -->
<div id="modal-item" class="modal" style="display:none;">
  <div class="modal-content panel-form" style="max-width:560px;">
    <div class="panel-header">
      <h3>Agregar producto</h3>
      <button type="button" class="btn small" id="modal-item-close" title="Cerrar"><i class="fas fa-times"></i></button>
    </div>
    <div class="form-row">
      <div class="form-group">
        <label for="item-q">Producto / Servicio</label>
        <input type="search" id="item-q" placeholder="Código o nombre..." autocomplete="off">
        <div id="item-suggest" class="ventas-suggest" style="display:none;"></div>
      </div>
    </div>
    <div class="form-row">
      <div class="form-group">
        <label for="item-cant">Cantidad</label>
        <input type="number" id="item-cant" min="0.0001" step="0.0001" value="1">
      </div>
      <div class="form-group">
        <label for="item-precio">Precio unitario (inc. IGV)</label>
        <input type="number" id="item-precio" min="0" step="0.01" value="0">
      </div>
    </div>
    <div class="form-row">
      <div class="form-group">
        <label for="item-afect">Afectación IGV</label>
        <select id="item-afect">
          <option value="10">Gravado - Operación onerosa</option>
          <option value="20">Exonerado</option>
          <option value="30">Inafecto</option>
        </select>
      </div>
    </div>
    <input type="hidden" id="item-id-producto" value="">
    <input type="hidden" id="item-codigo" value="">
    <input type="hidden" id="item-desc" value="">
    <input type="hidden" id="item-unidad" value="NIU">
    <div class="form-actions" style="justify-content: flex-start;">
      <button type="button" class="btn primary" id="modal-item-add">Agregar</button>
      <button type="button" class="btn secondary" id="modal-item-cancel">Cerrar</button>
    </div>
  </div>
</div>

<!-- Modal nuevo cliente -->
<div id="modal-cliente" class="modal" style="display:none;">
  <div class="modal-content panel-form" style="max-width:560px;">
    <div class="panel-header">
      <h3>Nuevo cliente</h3>
      <button type="button" class="btn small" id="modal-cliente-close" title="Cerrar"><i class="fas fa-times"></i></button>
    </div>
    <div class="form-row">
      <div class="form-group">
        <label for="mc-tipo">Tipo documento</label>
        <select id="mc-tipo">
          <option value="1">DNI</option>
          <option value="6">RUC</option>
          <option value="4">CE</option>
          <option value="0">Otros</option>
        </select>
      </div>
      <div class="form-group">
        <label for="mc-num">Nº documento</label>
        <div class="ventas-cliente-search">
          <input type="text" id="mc-num" inputmode="numeric" autocomplete="off" placeholder="DNI u RUC">
          <button type="button" class="btn secondary" id="mc-btn-consultar" title="Consultar DNI/RUC">
            <i class="fas fa-search" aria-hidden="true"></i>
          </button>
        </div>
      </div>
    </div>
    <div class="form-row">
      <div class="form-group">
        <label for="mc-razon">Nombre / Razón social</label>
        <input type="text" id="mc-razon" autocomplete="off">
      </div>
    </div>
    <div class="form-row">
      <div class="form-group">
        <label for="mc-dir">Dirección</label>
        <input type="text" id="mc-dir" autocomplete="off">
      </div>
    </div>
    <div class="form-row">
      <div class="form-group">
        <label for="mc-email">Email</label>
        <input type="email" id="mc-email" autocomplete="off">
      </div>
      <div class="form-group">
        <label for="mc-celular">Celular</label>
        <input type="text" id="mc-celular" inputmode="tel" autocomplete="off">
      </div>
    </div>
    <div class="form-actions" style="justify-content: flex-start;">
      <button type="button" class="btn primary" id="modal-cliente-guardar">
        <i class="fas fa-save"></i> Guardar cliente
      </button>
      <button type="button" class="btn secondary" id="modal-cliente-cancel">Cerrar</button>
    </div>
  </div>
</div>

<script src="<?= autoVer('js/ventas.js') ?>" defer></script>
</body>
</html>

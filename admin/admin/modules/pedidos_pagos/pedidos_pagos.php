<?php
declare(strict_types=1);

require_once __DIR__ . '/../../../includes/security_helper.php';
security_session_start();

$usuarioSesion = $_SESSION['usuario'] ?? null;
$rol = (string) ($usuarioSesion['rol'] ?? '');
if (!$usuarioSesion || $rol !== 'admin') {
    header('Location: ../../index.php');
    exit;
}

require_once __DIR__ . '/../../../core/config_load.php';
include '../../includes/head_setup.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Revisión de pagos — Administración</title>
  <style>
    .ped-tabs { display:flex; gap:6px; margin-bottom:14px; flex-wrap:wrap; }
    .ped-tab {
      background:#f1f5f9; border:1px solid #e2e8f0; border-radius:8px;
      padding:8px 14px; cursor:pointer; font-weight:600; color:#475569;
      display:inline-flex; align-items:center; gap:6px; font-size:0.86rem;
    }
    .ped-tab:hover { background:#e2e8f0; }
    .ped-tab.active { background:#0d9488; color:#fff; border-color:#0d9488; }
    .ped-tab .badge {
      background:#fff; color:#0d9488; border-radius:10px; padding:1px 7px;
      font-size:0.72rem; font-weight:700; min-width:20px; text-align:center;
    }
    .ped-tab.active .badge { background:#0f172a; color:#fff; }

    /* Alerta: pestaña En revisión palpita cuando hay pedidos pendientes (> 0) */
    .ped-tab.ped-tab-pulse-revision {
      animation: pedPagosTabPulse 0.95s ease-in-out infinite !important;
      transition: none !important;
    }
    .ped-tab.ped-tab-pulse-revision:hover {
      animation: pedPagosTabPulse 0.95s ease-in-out infinite !important;
    }
    .ped-tab.ped-tab-pulse-revision .badge {
      animation: pedPagosBadgePulse 0.95s ease-in-out infinite !important;
    }
    @keyframes pedPagosTabPulse {
      0%, 100% {
        background-color: #fef3c7 !important;
        border-color: #f59e0b !important;
        color: #92400e !important;
        box-shadow: 0 0 0 0 rgba(245, 158, 11, 0.55);
      }
      50% {
        background-color: #ef4444 !important;
        border-color: #dc2626 !important;
        color: #fff !important;
        box-shadow: 0 0 0 5px rgba(239, 68, 68, 0.45);
      }
    }
    @keyframes pedPagosBadgePulse {
      0%, 100% {
        background-color: #f59e0b !important;
        color: #fff !important;
        transform: scale(1);
      }
      50% {
        background-color: #dc2626 !important;
        color: #fff !important;
        transform: scale(1.15);
      }
    }

    .ped-card {
      background:#fff; border-radius:10px; border:1px solid #e2e8f0;
      padding:12px 14px; margin-bottom:10px; box-shadow:0 2px 5px rgba(0,0,0,.04);
      cursor:pointer; transition:box-shadow .15s;
    }
    .ped-card:hover { box-shadow:0 4px 12px rgba(0,0,0,.08); }
    .ped-card-head { display:flex; justify-content:space-between; align-items:flex-start; gap:10px; flex-wrap:wrap; }
    .ped-card-head .pid { font-weight:700; color:#0f172a; font-size:1rem; }
    .ped-codigo-seg { font-family: ui-monospace, monospace; letter-spacing: 0.06em; font-size: 0.88em; color: #475569; }
    .ped-card-head .cliente { font-size:0.85rem; color:#475569; margin-top:2px; }
    .ped-card-head .total { font-size:1.1rem; font-weight:700; color:#c0b302; }
    .pago-badge {
      display:inline-block; padding:3px 10px; border-radius:12px; font-size:0.7rem;
      font-weight:700; color:#fff; text-transform:uppercase;
    }
    .pago-badge.s-en_revision { background:#f59e0b; }
    .pago-badge.s-pendiente { background:#64748b; }
    .pago-badge.s-pagado { background:#22c55e; }
    .pago-badge.s-rechazado { background:#ef4444; }
    .ped-estado-badge {
      display:inline-block; padding:2px 8px; border-radius:10px; font-size:0.68rem;
      font-weight:700; color:#fff; text-transform:uppercase; margin-left:6px; vertical-align:middle;
    }
    .ped-estado-badge.e-pagado { background:#3b82f6; }
    .ped-estado-badge.e-por_recoger { background:#8b5cf6; }
    .ped-estado-badge.e-recogido { background:#6366f1; }
    .ped-estado-badge.e-en_camino { background:#0ea5e9; }
    .ped-estado-badge.e-pendiente_pago { background:#64748b; }
    .ped-estado-badge.e-default { background:#475569; }
    .ped-envio-badge {
      display:inline-block; padding:2px 8px; border-radius:10px; font-size:0.68rem;
      font-weight:700; margin-top:4px;
    }
    .ped-envio-badge.conf { background:#dbeafe; color:#1e40af; border:1px solid #93c5fd; }
    .ped-envio-badge.sin-conf { background:#fef3c7; color:#92400e; border:1px solid #fcd34d; }
    @keyframes pedPagosBadgePulseAtrasado {
      0%, 100% {
        background-color: #fb923c !important;
        color: #fff !important;
        transform: scale(1);
      }
      50% {
        background-color: #dc2626 !important;
        color: #fff !important;
        transform: scale(1.15);
      }
    }

    .ped-card--atrasado {
      background: #fff7ed !important;
      border-color: #fb923c !important;
      box-shadow: 0 0 0 1px rgba(251, 146, 60, 0.45), 0 4px 14px rgba(234, 88, 12, 0.12) !important;
    }
    .ped-card.ped-card--revision.ped-card--atrasado,
    .ped-card.ped-card--selectable.ped-card--atrasado {
      background: #fff7ed !important;
      border-color: #fb923c !important;
      box-shadow: 0 0 0 1px rgba(251, 146, 60, 0.45), 0 4px 14px rgba(234, 88, 12, 0.12) !important;
    }
    .ped-card--atrasado:hover,
    .ped-card.ped-card--revision.ped-card--atrasado:hover,
    .ped-card.ped-card--selectable.ped-card--atrasado:hover {
      box-shadow: 0 0 0 1px rgba(251, 146, 60, 0.55), 0 6px 18px rgba(234, 88, 12, 0.18) !important;
    }
    .ped-meta--atrasado {
      color: #c2410c !important;
      font-weight: 600;
    }
    .ped-meta--atrasado span {
      color: #ea580c;
      font-weight: 700;
    }
    .ped-tab.ped-tab-pulse-atrasado {
      animation: pedPagosTabPulseAtrasado 0.95s ease-in-out infinite !important;
      transition: none !important;
    }
    .ped-tab.ped-tab-pulse-atrasado:hover {
      animation: pedPagosTabPulseAtrasado 0.95s ease-in-out infinite !important;
    }
    .ped-tab.ped-tab-pulse-atrasado .badge {
      animation: pedPagosBadgePulseAtrasado 0.95s ease-in-out infinite !important;
    }
    @keyframes pedPagosTabPulseAtrasado {
      0%, 100% {
        background-color: #ffedd5 !important;
        border-color: #fb923c !important;
        color: #9a3412 !important;
        box-shadow: 0 0 0 0 rgba(251, 146, 60, 0.45);
      }
      50% {
        background-color: #ef4444 !important;
        border-color: #dc2626 !important;
        color: #fff !important;
        box-shadow: 0 0 0 5px rgba(239, 68, 68, 0.35);
      }
    }

    .ped-meta { font-size:0.8rem; color:#64748b; margin-top:6px; }
    .ped-meta--tiempo { color:#475569; }
    .ped-meta--tiempo b { color:#0f172a; font-weight:600; }
    .ped-empty { text-align:center; padding:30px; color:#94a3b8; background:#f9fafb; border:1px dashed #cbd5e0; border-radius:8px; }
    .live-dot { display:inline-block; width:8px; height:8px; border-radius:50%; background:#22c55e; animation:pulse 1.4s infinite; margin-right:4px; }
    @keyframes pulse { 0%,100%{transform:scale(1)} 50%{transform:scale(1.3)} }

    .modal-overlay {
      display:none; position:fixed; inset:0; background:rgba(15,23,42,.55);
      z-index:2000; align-items:flex-start; justify-content:center; padding:24px 12px; overflow-y:auto;
    }
    .modal-overlay.open { display:flex; }
    .modal-box {
      background:#fff; border-radius:12px; max-width:720px; width:100%;
      box-shadow:0 20px 50px rgba(0,0,0,.2); padding:20px 22px; margin:auto;
    }
    .modal-box h2 { margin:0 0 12px; font-size:1.15rem; color:#0f172a; }
    .modal-close { float:right; background:none; border:none; font-size:1.4rem; cursor:pointer; color:#64748b; }
    .detail-grid { display:grid; grid-template-columns:1fr 1fr; gap:8px 16px; font-size:0.88rem; margin-bottom:14px; }
    .detail-grid .lbl { color:#64748b; font-size:0.78rem; }
    .voucher-img { max-width:100%; max-height:280px; border-radius:8px; border:1px solid #e2e8f0; margin:10px 0; }
    .detail-table { width:100%; border-collapse:collapse; font-size:0.82rem; margin:10px 0; }
    .detail-table th, .detail-table td { padding:6px 8px; border-bottom:1px solid #e5e7eb; text-align:left; }
    .detail-table th { background:#f8fafc; }
    .modal-actions {
      display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between;
      gap:8px; margin-top:14px; padding-top:14px; border-top:1px solid #e2e8f0;
    }
    .ped-actions-left,
    .ped-actions-right {
      display:flex; flex-wrap:wrap; gap:6px; align-items:center;
    }
    .ped-actions-right { margin-left:auto; }
    .btn-action {
      border:none; cursor:pointer; padding:8px 14px; border-radius:6px;
      font-weight:600; font-size:0.84rem; color:#fff; display:inline-flex; align-items:center; gap:6px;
    }
    .btn-aprobar { background:#22c55e; }
    .btn-aprobar:hover { background:#16a34a; }
    .btn-anular { background:#ef4444; }
    .btn-anular:hover { background:#dc2626; }
    .cel-wa-wrap { display:inline-flex; align-items:center; gap:6px; flex-wrap:wrap; }
    .wa-icon-link {
      color:#25d366; font-size:1.1rem; line-height:1;
      display:inline-flex; align-items:center; justify-content:center;
      min-width:26px; min-height:26px; border-radius:4px;
      text-decoration:none; transition:background 0.15s ease, color 0.15s ease;
    }
    .wa-icon-link:hover { background:#dcfce7; color:#128c7e; }
    .wa-icon-link:focus-visible { outline:2px solid #25d366; outline-offset:1px; }
    .btn-secondary { background:#64748b; }
    .assign-row { display:flex; gap:8px; align-items:center; flex-wrap:wrap; margin-top:10px; }
    .assign-row select { flex:1; min-width:180px; padding:8px; border-radius:6px; border:1px solid #cbd5e0; }
    .prog-row { display:flex; gap:8px; align-items:center; flex-wrap:wrap; margin-top:10px; }
    .prog-row input[type="datetime-local"] {
      flex:1; min-width:180px; padding:8px; border-radius:6px; border:1px solid #cbd5e0;
    }
    .detail-estado-box {
      margin:10px 0 12px; padding:10px 12px; background:#f8fafc; border:1px solid #e2e8f0;
      border-radius:8px; font-size:0.84rem;
    }
    .detail-estado-box .row { display:flex; justify-content:space-between; gap:8px; padding:3px 0; flex-wrap:wrap; }
    .detail-estado-box .lbl { color:#64748b; font-size:0.76rem; }
    .info-hint {
      margin-top:8px; padding:8px 10px; background:#eff6ff; border:1px solid #bfdbfe;
      border-radius:6px; color:#1e40af; font-size:0.8rem; line-height:1.4;
    }
    .log-list { font-size:0.78rem; color:#475569; max-height:120px; overflow-y:auto; background:#f8fafc; padding:8px; border-radius:6px; }
    .log-list li { margin-bottom:4px; }

    .despacho-grupo-bar {
      display:none; flex-wrap:wrap; align-items:center; gap:10px;
      padding:12px 14px; margin-bottom:12px; background:#fffbeb;
      border:1px solid #fcd34d; border-radius:10px;
    }
    .despacho-grupo-bar.visible { display:flex; }
    .despacho-grupo-bar__info {
      font-size:0.84rem; font-weight:600; color:#92400e; min-width:140px;
    }
    .despacho-grupo-bar select,
    .despacho-grupo-bar input[type="datetime-local"],
    .despacho-grupo-bar input[type="text"] {
      padding:8px 10px; border-radius:6px; border:1px solid #cbd5e0;
      font-size:0.84rem; min-width:160px;
    }
    .despacho-grupo-bar input[type="text"] { flex:1; min-width:180px; }
    .btn-despacho-grupo {
      border:none; cursor:pointer; padding:8px 14px; border-radius:6px;
      font-weight:600; font-size:0.84rem; color:#fff; background:#0d9488;
      display:inline-flex; align-items:center; gap:6px;
    }
    .btn-despacho-grupo:hover { background:#0f766e; }
    .btn-despacho-grupo:disabled { opacity:0.55; cursor:not-allowed; }
    .btn-despacho-grupo-clear {
      border:1px solid #cbd5e0; background:#fff; color:#475569;
      padding:8px 12px; border-radius:6px; cursor:pointer; font-size:0.84rem;
    }
    .ped-card--selectable { display:flex; gap:10px; align-items:flex-start; cursor:default; }
    .ped-card--selectable .ped-card-body { flex:1; min-width:0; cursor:pointer; }
    .ped-card-check {
      flex-shrink:0; padding-top:4px;
    }
    .ped-card-check input { width:18px; height:18px; cursor:pointer; accent-color:#0d9488; }
    .ped-card--revision { cursor:default; }
    .ped-card--revision .ped-card-body { cursor:pointer; }
    .ped-card-head-right {
      display:flex; flex-direction:column; align-items:flex-end; gap:6px; text-align:right;
    }
    .ped-voucher-thumb {
      border:1px solid #e2e8f0; border-radius:8px; padding:2px; background:#fff;
      cursor:pointer; line-height:0; transition:box-shadow .15s, border-color .15s;
    }
    .ped-voucher-thumb:hover {
      border-color:#0d9488; box-shadow:0 2px 8px rgba(13,148,136,.25);
    }
    .ped-voucher-thumb img {
      width:52px; height:52px; object-fit:cover; border-radius:6px; display:block;
    }
    .ped-card-actions {
      display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between;
      gap:8px; margin-top:10px; padding-top:10px; border-top:1px solid #e2e8f0;
    }
    .ped-card-actions .btn-action {
      padding:6px 12px; font-size:0.78rem; text-decoration:none;
    }
    .voucher-lightbox-box {
      position:relative; max-width:min(920px, 96vw); margin:auto;
      padding:12px; background:#fff; border-radius:12px;
      box-shadow:0 20px 50px rgba(0,0,0,.25);
    }
    .voucher-lightbox-box img {
      display:block; max-width:100%; max-height:85vh; border-radius:8px;
    }
    #modal-voucher { z-index:2100; }
    @media (max-width:768px) {
      .despacho-grupo-bar { flex-direction:column; align-items:stretch; }
      .despacho-grupo-bar select,
      .despacho-grupo-bar input[type="datetime-local"],
      .despacho-grupo-bar input[type="text"] { width:100%; }
    }
  </style>
</head>
<body>
<div class="admin-layout">
  <?php $currentPage = 'pedidos_pagos'; include '../../includes/sidebar.php'; ?>

  <main class="admin-main">
    <header class="admin-header">
      <h1><i class="fas fa-money-check-alt"></i> Revisión de pagos</h1>
      <p class="admin-subtitle admin-subtitle--actions">
        <span class="live-dot"></span> Aprueba vouchers, asigna repartidor manualmente y programa recojos según el tipo de envío.
        <span class="admin-alert-toggles">
          <button type="button" id="btn-alert-notify" class="btn-alert-notify" aria-pressed="false"></button>
          <button type="button" id="btn-alert-sound" class="btn-alert-sound" aria-pressed="true"></button>
        </span>
      </p>
    </header>

    <section class="admin-content">
      <div id="ped-message" class="admin-message" style="display:none;"></div>

      <div class="admin-panel">
        <div class="admin-filters admin-filters--inline-title" data-admin-filters>
          <div class="panel-header admin-filters__header">
            <div class="panel-header__title-row">
              <h2>Bandeja de pagos</h2>
              <button type="button" class="btn secondary small admin-filters__toggle" aria-expanded="false" aria-controls="pp-filters-panel">
                <i class="fas fa-filter" aria-hidden="true"></i> Filtros
              </button>
            </div>
          </div>
          <div class="admin-filters__panel filters-bar" id="pp-filters-panel" hidden>
            <div class="filter-group">
              <label for="pp-f-q">Buscar</label>
              <input type="search" id="pp-f-q" class="filter-input" placeholder="ID, cliente, código...">
            </div>
            <div class="filter-group">
              <label for="pp-f-sort">Ordenar por</label>
              <select id="pp-f-sort" class="filter-input filter-input--md">
                <option value="fecha_pedido">Fecha pedido</option>
                <option value="id_pedido">ID pedido</option>
                <option value="cliente">Cliente</option>
                <option value="total">Total</option>
                <option value="pago_estado">Estado pago</option>
              </select>
            </div>
            <div class="filter-group filter-group--actions">
              <button type="button" id="pp-btn-filtrar" class="btn primary small">Aplicar</button>
              <button type="button" id="pp-btn-limpiar" class="btn secondary small">Limpiar</button>
            </div>
          </div>
        </div>
        <div class="ped-tabs" id="ped-tabs">
          <button type="button" class="ped-tab active" id="tab-revision_conf" data-tab="revision_conf">
            <i class="fas fa-user-check"></i> Entregas Inmediatas <span class="badge" id="cnt-revision_conf">0</span>
          </button>
          <button type="button" class="ped-tab" id="tab-revision_sin_conf" data-tab="revision_sin_conf">
            <i class="fas fa-calendar-check"></i> Programar Despacho <span class="badge" id="cnt-revision_sin_conf">0</span>
          </button>
          <button type="button" class="ped-tab" id="tab-pendiente" data-tab="pendiente">
            <i class="fas fa-clock"></i> Pendiente de pago <span class="badge" id="cnt-pendiente">0</span>
          </button>
          <button type="button" class="ped-tab" id="tab-pagados" data-tab="pagados">
            <i class="fas fa-check-circle"></i> Pagados (7 días) <span class="badge" id="cnt-pagados">0</span>
          </button>
        </div>

        <div id="despacho-grupo-bar" class="despacho-grupo-bar" aria-hidden="true">
          <div class="despacho-grupo-bar__info"><span id="despacho-grupo-count">0</span> pedido(s) seleccionado(s)</div>
          <select id="despacho-grupo-rep" aria-label="Repartidor">
            <option value="">— Repartidor —</option>
          </select>
          <input type="datetime-local" id="despacho-grupo-hora" aria-label="Fecha y hora de despacho (opcional)">
          <input type="text" id="despacho-grupo-obs" maxlength="500" placeholder="Observación (opcional)">
          <button type="button" class="btn-despacho-grupo" id="btn-despacho-grupo-rep" disabled>
            <i class="fas fa-motorcycle"></i> Solo repartidor
          </button>
          <button type="button" class="btn-despacho-grupo" id="btn-despacho-grupo" disabled>
            <i class="fas fa-truck-loading"></i> Repartidor y fecha/hora
          </button>
          <button type="button" class="btn-despacho-grupo-clear" id="btn-despacho-grupo-clear">Limpiar</button>
        </div>

        <div id="ped-list">
          <div class="ped-empty">Cargando pedidos...</div>
        </div>
        <div id="pagination-container"></div>
      </div>
    </section>
  </main>
</div>

<div class="modal-overlay" id="modal-detalle" aria-hidden="true">
  <div class="modal-box" role="dialog">
    <button type="button" class="modal-close" id="modal-close" aria-label="Cerrar">&times;</button>
    <h2 id="modal-titulo">Pedido #—</h2>
    <div id="modal-body"></div>
    <div class="modal-actions" id="modal-actions"></div>
  </div>
</div>

<div class="modal-overlay" id="modal-voucher" aria-hidden="true">
  <div class="voucher-lightbox-box" role="dialog" aria-label="Voucher de pago">
    <button type="button" class="modal-close" id="voucher-lightbox-close" aria-label="Cerrar">&times;</button>
    <img id="voucher-lightbox-img" src="" alt="Voucher de pago ampliado">
  </div>
</div>

<script src="<?= autoVer('../../js/admin_pedido_alert.js') ?>"></script>
<script src="<?= autoVer('js/pedidos_pagos.js') ?>" defer></script>
<script>
(function () {
  var PULSE_TABS = [
    { badge: 'cnt-revision_conf', tab: 'tab-revision_conf', cls: 'ped-tab-pulse-revision', key: 'revision_conf' },
    { badge: 'cnt-revision_sin_conf', tab: 'tab-revision_sin_conf', cls: 'ped-tab-pulse-revision', key: 'revision_sin_conf' }
  ];
  window.syncPedPagosPulse = AdminPedidoAlert.initPulseWatcher(PULSE_TABS, 600, {
    backgroundAlerts: true,
    pageTitle: document.title,
    notifyTitle: 'Revisión de pagos',
    notifyKeys: ['revision_conf', 'revision_sin_conf'],
    notifyLabels: {
      revision_conf: 'Entregas inmediatas',
      revision_sin_conf: 'Programar despacho'
    },
    onNotifyClick: function (cfg) {
      var tabBtn = document.querySelector('#ped-tabs .ped-tab[data-tab="' + cfg.key + '"]');
      if (tabBtn) tabBtn.click();
    }
  });
})();
</script>
</body>
</html>

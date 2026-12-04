<?php
declare(strict_types=1);

require_once __DIR__ . '/../../../includes/security_helper.php';
security_session_start();

$usuarioSesion = $_SESSION['usuario'] ?? null;
$rol = $usuarioSesion['rol'] ?? '';
if (!$usuarioSesion || !in_array($rol, ['admin', 'repartidor'], true)) {
    header('Location: ../../index.php'); exit;
}

require_once __DIR__ . '/../../../core/config_load.php';
include '../../includes/head_setup.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Pedidos Repartidor — Atención en tiempo real</title>
  <style>
    .ped-tabs { display:flex; gap:6px; margin-bottom:14px; flex-wrap:wrap; }
    .ped-tab {
      background:#f1f5f9; border:1px solid #e2e8f0; border-radius:8px;
      padding:8px 14px; cursor:pointer; font-weight:600; color:#475569;
      display:inline-flex; align-items:center; gap:6px; font-size:0.86rem;
    }
    .ped-tab:hover { background:#e2e8f0; }
    .ped-tab.active { background:#10b981; color:#fff; border-color:#10b981; }
    .ped-tab .badge {
      background:#fff; color:#10b981; border-radius:10px; padding:1px 7px; font-size:0.72rem; font-weight:700;
      min-width:20px; text-align:center;
    }
    .ped-tab.active .badge { background:#0f172a; color:#fff; }

    /* Alerta: palpita cuando hay pedidos (> 0) */
    .ped-tab.ped-tab-pulse-warn {
      animation: pedRepTabPulseWarn 0.95s ease-in-out infinite !important;
      transition: none !important;
    }
    .ped-tab.ped-tab-pulse-warn:hover {
      animation: pedRepTabPulseWarn 0.95s ease-in-out infinite !important;
    }
    .ped-tab.ped-tab-pulse-warn .badge {
      animation: pedRepBadgePulseWarn 0.95s ease-in-out infinite !important;
    }
    @keyframes pedRepTabPulseWarn {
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
    @keyframes pedRepBadgePulseWarn {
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

    .ped-tab.ped-tab-pulse-ready {
      animation: pedRepTabPulseReady 0.95s ease-in-out infinite !important;
      transition: none !important;
    }
    .ped-tab.ped-tab-pulse-ready:hover {
      animation: pedRepTabPulseReady 0.95s ease-in-out infinite !important;
    }
    .ped-tab.ped-tab-pulse-ready .badge {
      animation: pedRepBadgePulseReady 0.95s ease-in-out infinite !important;
    }
    @keyframes pedRepTabPulseReady {
      0%, 100% {
        background-color: #ede9fe !important;
        border-color: #8b5cf6 !important;
        color: #5b21b6 !important;
        box-shadow: 0 0 0 0 rgba(139, 92, 246, 0.5);
      }
      50% {
        background-color: #6366f1 !important;
        border-color: #4f46e5 !important;
        color: #fff !important;
        box-shadow: 0 0 0 5px rgba(99, 102, 241, 0.45);
      }
    }
    @keyframes pedRepBadgePulseReady {
      0%, 100% {
        background-color: #8b5cf6 !important;
        color: #fff !important;
        transform: scale(1);
      }
      50% {
        background-color: #4f46e5 !important;
        color: #fff !important;
        transform: scale(1.15);
      }
    }

    .ped-tab.ped-tab-pulse-atrasado {
      animation: pedRepTabPulseAtrasado 0.95s ease-in-out infinite !important;
      transition: none !important;
    }
    .ped-tab.ped-tab-pulse-atrasado:hover {
      animation: pedRepTabPulseAtrasado 0.95s ease-in-out infinite !important;
    }
    .ped-tab.ped-tab-pulse-atrasado .badge {
      animation: pedRepBadgePulseAtrasado 0.95s ease-in-out infinite !important;
    }
    @keyframes pedRepTabPulseAtrasado {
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
    @keyframes pedRepBadgePulseAtrasado {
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
    .ped-meta { font-size:0.78rem; color:#64748b; margin-top:4px; }
    .ped-meta--tiempo { color:#475569; }
    .ped-meta--tiempo b { color:#0f172a; font-weight:600; }
    .ped-meta--atrasado {
      color: #c2410c !important;
      font-weight: 600;
    }
    .ped-meta--atrasado span {
      color: #ea580c;
      font-weight: 700;
    }

    .ped-card { background:#fff; border-radius:10px; border:1px solid #e2e8f0; padding:12px 14px; margin-bottom:10px; box-shadow:0 2px 5px rgba(0,0,0,.04); }
    .ped-card-head { display:flex; justify-content:space-between; align-items:flex-start; gap:10px; margin-bottom:8px; flex-wrap:wrap; }
    .ped-card-head .left .pid { font-weight:700; color:#0f172a; font-size:1rem; }
    .ped-codigo-seg { font-family: ui-monospace, monospace; letter-spacing: 0.06em; font-size: 0.88em; color: #475569; }
    .ped-card-head .left .cliente { font-size:0.85rem; color:#475569; margin-top:2px; }
    .cliente-dir {
      display:flex; align-items:flex-start; gap:6px; flex-wrap:wrap; margin-top:2px;
    }
    .cliente-dir__text { flex:1; min-width:0; line-height:1.4; }
    .cliente-nombre {
      display:flex; align-items:center; flex-wrap:wrap; gap:6px;
    }
    .cliente-nombre > span { line-height:1.35; }
    .cliente-contact-wrap {
      display:inline-flex; align-items:center; gap:4px; margin-left:2px;
    }
    .cliente-contact-btn {
      text-decoration:none;
    }
    .cliente-call-btn {
      border:none; background:transparent; color:#2563eb; cursor:pointer;
      padding:2px 5px; border-radius:4px; font-size:0.88rem; line-height:1;
      display:inline-flex; align-items:center; justify-content:center;
      min-width:26px; min-height:26px;
    }
    .cliente-call-btn:hover { background:#dbeafe; color:#1d4ed8; }
    .cliente-call-btn:focus-visible { outline:2px solid #2563eb; outline-offset:1px; }
    .cliente-ruta-btn { color:#7c3aed; }
    .cliente-ruta-btn:hover { background:#ede9fe; color:#5b21b6; }
    .cliente-ruta-btn:focus-visible { outline:2px solid #7c3aed; outline-offset:1px; }
    .ped-card-head .right .total { font-size:1.15rem; font-weight:700; color:#c0b302; text-align:right; white-space:nowrap; }
    .ped-card-head .right .total--entregado { font-size:0.95rem; color:#15803d; }

    .ped-detalle-wrap { margin-bottom:8px; }
    .btn-detalle-ped {
      border:1px solid #cbd5e1; background:#fff; color:#334155;
      padding:6px 12px; border-radius:6px; font-size:0.82rem; font-weight:600;
      cursor:pointer; display:inline-flex; align-items:center; gap:6px;
      transition:background 0.15s ease, border-color 0.15s ease;
    }
    .btn-detalle-ped:hover { background:#f1f5f9; border-color:#94a3b8; color:#0f172a; }
    .btn-detalle-ped:focus-visible { outline:2px solid #10b981; outline-offset:2px; }
    .ped-detalle-panel { margin-top:8px; }
    .ped-detalle-panel[hidden] { display:none !important; }

    .ped-items {
      background:#f8fafc; border-radius:6px; padding:8px 10px;
      font-size:0.82rem; color:#475569; margin-bottom:8px;
    }
    .ped-items table { width:100%; border-collapse:collapse; }
    .ped-items th, .ped-items td { padding:4px 6px; text-align:left; border-bottom:1px solid #e5e7eb; }
    .ped-items th { background:#f1f5f9; font-size:0.75rem; color:#1e293b; }
    .ped-cost-summary {
      background:#f8fafc; border-radius:6px; padding:8px 10px;
      margin-bottom:8px; font-size:0.82rem; border:1px solid #e2e8f0;
    }
    .ped-cost-line {
      display:flex; justify-content:space-between; align-items:center;
      gap:12px; padding:3px 0; color:#475569;
    }
    .ped-cost-line span:last-child { text-align:right; min-width:5rem; color:#1e293b; }
    .ped-cost-line--total {
      margin-top:6px; padding-top:6px; border-top:1px solid #e2e8f0;
      color:#0f172a; font-size:0.9rem;
    }
    .ped-cost-line--total span:last-child { color:#c0b302; }
    @media (max-width: 640px) {
      .ped-cost-line { font-size:0.8rem; }
      .ped-card-head .right .total { text-align:left; }
    }
    .ped-cant-entregar-num {
      display:inline-block; min-width:28px; text-align:center; font-weight:700; color:#1e293b;
    }

    .estado-badge { display:inline-block; padding:3px 10px; border-radius:12px; font-size:0.7rem; font-weight:700; color:#fff; background:#64748b; text-transform:uppercase; letter-spacing:.03em; }
    .estado-badge.s-por_recoger { background:#8b5cf6; }
    .estado-badge.s-aceptado_asociado { background:#f59e0b; }
    .estado-badge.s-recogido { background:#14b8a6; }
    .estado-badge.s-en_camino { background:#06b6d4; }
    .estado-badge.s-entregado { background:#22c55e; }

    .ped-actions { display:flex; gap:8px; flex-wrap:wrap; align-items:center; }
    .ped-actions input[type="datetime-local"] {
      padding:6px 8px; border:1px solid #cbd5e0; border-radius:6px; font-size:0.85rem;
    }
    .btn-action { border:none; cursor:pointer; padding:7px 14px; border-radius:6px; font-weight:600; font-size:0.82rem; color:#fff; display:inline-flex; align-items:center; gap:6px; }
    .btn-prog { background:#9333ea; }
    .btn-prog:hover { background:#7e22ce; }
    .btn-recogido { background:#14b8a6; }
    .btn-recogido:hover { background:#0d9488; }
    .btn-entregado { background:#22c55e; }
    .btn-entregado:hover { background:#16a34a; }
    .ped-empty { text-align:center; padding:30px; color:#94a3b8; background:#f9fafb; border:1px dashed #cbd5e0; border-radius:8px; }
    .live-dot { display:inline-block; width:8px; height:8px; border-radius:50%; background:#22c55e; animation:pulse 1.4s infinite; margin-right:4px; }
    @keyframes pulse { 0%,100%{transform:scale(1)} 50%{transform:scale(1.3)} }

    .asoc-mini { display:flex; gap:6px; flex-wrap:wrap; margin-top:4px; align-items:center; }
    .asoc-mini .chip-wrap { display:inline-flex; align-items:center; gap:2px; }
    .asoc-mini .chip { background:#f1f5f9; border:1px solid #e2e8f0; padding:2px 8px; border-radius:14px; font-size:0.74rem; color:#334155; }
    .asoc-mini .chip.s-recogido { background:#ccfbf1; border-color:#14b8a6; color:#0f766e; }
    .asoc-mini .chip.s-por_recoger { background:#ede9fe; border-color:#8b5cf6; color:#6d28d9; }
    .asoc-map-btn {
      border:none; background:transparent; color:#2563eb; cursor:pointer;
      padding:2px 5px; border-radius:4px; font-size:0.82rem; line-height:1;
      display:inline-flex; align-items:center; justify-content:center;
      min-width:26px; min-height:26px;
    }
    .asoc-map-btn:hover { background:#dbeafe; color:#1d4ed8; }
    .asoc-map-btn:focus-visible { outline:2px solid #2563eb; outline-offset:1px; }
    .asoc-wa-btn {
      border:none; background:transparent; color:#25d366; cursor:pointer;
      padding:2px 5px; border-radius:4px; font-size:0.88rem; line-height:1;
      display:inline-flex; align-items:center; justify-content:center;
      min-width:26px; min-height:26px;
    }
    .asoc-wa-btn:hover { background:#dcfce7; color:#128c7e; }
    .asoc-wa-btn:focus-visible { outline:2px solid #25d366; outline-offset:1px; }

    /* Reporte de tiempos */
    .reporte-grid { display:grid; grid-template-columns:repeat(auto-fit, minmax(220px, 1fr)); gap:12px; margin-bottom:16px; }
    .reporte-card { background:#fff; border:1px solid #e2e8f0; border-radius:10px; padding:14px 16px; text-align:center; }
    .reporte-card .label { font-size:0.78rem; color:#64748b; text-transform:uppercase; font-weight:600; }
    .reporte-card .valor { font-size:1.6rem; font-weight:700; color:#0f172a; margin:4px 0; }
    .reporte-card .unidad { font-size:0.8rem; color:#475569; }
    .reporte-card.bg-blue { background:#eff6ff; border-color:#bfdbfe; }
    .reporte-card.bg-purple { background:#f5f3ff; border-color:#ddd6fe; }
    .reporte-card.bg-teal { background:#f0fdfa; border-color:#99f6e4; }
    .reporte-card.bg-green { background:#f0fdf4; border-color:#bbf7d0; }
    .reporte-card.bg-amber { background:#fffbeb; border-color:#fde68a; }

    .descansos-toolbar {
      display:flex; flex-wrap:wrap; gap:10px; align-items:center; justify-content:space-between;
      margin-bottom:14px; padding:12px 14px; background:#f8fafc; border:1px solid #e2e8f0; border-radius:10px;
    }
    .descansos-estado {
      font-size:0.86rem; color:#334155; display:flex; align-items:center; gap:8px; flex-wrap:wrap;
    }
    .descansos-estado .badge-log {
      display:inline-flex; align-items:center; gap:5px; padding:4px 10px; border-radius:999px;
      font-size:0.78rem; font-weight:700; text-transform:uppercase;
    }
    .descansos-estado .badge-log.s-stand-by { background:#dbeafe; color:#1d4ed8; }
    .descansos-estado .badge-log.s-descanso { background:#fef3c7; color:#b45309; }
    .descansos-estado .badge-log.s-en-ruta { background:#dcfce7; color:#15803d; }
    .descansos-estado .badge-log.s-offline { background:#f1f5f9; color:#64748b; }
    .descansos-actions { display:flex; gap:8px; flex-wrap:wrap; }
    .btn-descanso { background:#f59e0b; color:#fff; border:none; border-radius:8px; padding:8px 14px; font-weight:600; cursor:pointer; }
    .btn-descanso:hover { background:#d97706; }
    .btn-descanso:disabled { opacity:0.55; cursor:not-allowed; }
    .btn-standby { background:#2563eb; color:#fff; border:none; border-radius:8px; padding:8px 14px; font-weight:600; cursor:pointer; }
    .btn-standby:hover { background:#1d4ed8; }
    .btn-standby:disabled { opacity:0.55; cursor:not-allowed; }

    .descansos-table-wrap { overflow-x:auto; }
    .descansos-table { width:100%; border-collapse:collapse; background:#fff; border-radius:8px; overflow:hidden; }
    .descansos-table th, .descansos-table td { padding:9px 10px; text-align:left; border-bottom:1px solid #e5e7eb; font-size:0.84rem; }
    .descansos-table th { background:#f1f5f9; color:#1e293b; font-size:0.76rem; text-transform:uppercase; }
    .descansos-table .estado-activo { color:#b45309; font-weight:700; }
    .descansos-table .estado-finalizado { color:#15803d; font-weight:600; }

    .reporte-table { width:100%; border-collapse:collapse; background:#fff; border-radius:8px; overflow:hidden; }
    .reporte-table th, .reporte-table td { padding:8px 10px; text-align:left; border-bottom:1px solid #e5e7eb; font-size:0.85rem; }
    .reporte-table th { background:#f1f5f9; color:#1e293b; font-size:0.78rem; }

    .ped-calif { font-size:0.78rem; color:#475569; margin-top:5px; display:flex; flex-wrap:wrap; align-items:center; gap:6px; }
    .ped-calif--none { color:#94a3b8; }
    .ped-calif-label { font-weight:600; color:#334155; }
    .ped-calif-com { color:#64748b; font-style:italic; font-size:0.74rem; }
    .ped-stars { display:inline-flex; gap:2px; }
    .ped-star { color:#e2e8f0; font-size:0.82rem; }
    .ped-star.is-on { color:#f59e0b; }
  </style>
</head>
<body>
<div class="admin-layout">
  <?php $currentPage = 'pedidos_repartidor'; include '../../includes/sidebar.php'; ?>

  <main class="admin-main">
    <header class="admin-header">
      <h1><i class="fas fa-motorcycle"></i> Pedidos a Atender (Repartidor)</h1>
      <p class="admin-subtitle admin-subtitle--actions">
        <span class="live-dot"></span> Actualización automática cada 5 segundos.
        <?= $rol === 'admin' ? 'Estás viendo todos los pedidos.' : 'Estás viendo los pedidos asignados a ti.' ?>
        <button type="button" id="btn-alert-sound" class="btn-alert-sound" aria-pressed="true"></button>
      </p>
    </header>

    <section class="admin-content">
      <div id="ped-message" class="admin-message" style="display:none;"></div>

      <div class="admin-panel">
        <div class="admin-filters admin-filters--inline-title" data-admin-filters>
          <div class="panel-header admin-filters__header">
            <div class="panel-header__title-row">
              <h2>Pedidos repartidor</h2>
              <button type="button" class="btn secondary small admin-filters__toggle" aria-expanded="false" aria-controls="pr-filters-panel">
                <i class="fas fa-filter" aria-hidden="true"></i> Filtros
              </button>
            </div>
          </div>
          <div class="admin-filters__panel filters-bar" id="pr-filters-panel" hidden>
            <div class="filter-group">
              <label for="pr-f-q">Buscar</label>
              <input type="search" id="pr-f-q" class="filter-input" placeholder="ID, cliente, código...">
            </div>
            <div class="filter-group">
              <label for="pr-f-sort">Ordenar por</label>
              <select id="pr-f-sort" class="filter-input filter-input--md">
                <option value="fecha_pedido">Fecha pedido</option>
                <option value="id_pedido">ID</option>
                <option value="cliente">Cliente</option>
                <option value="total">Total</option>
                <option value="estado">Estado</option>
              </select>
            </div>
            <div class="filter-group filter-group--actions">
              <button type="button" id="pr-btn-filtrar" class="btn primary small">Aplicar</button>
              <button type="button" id="pr-btn-limpiar" class="btn secondary small">Limpiar</button>
            </div>
          </div>
        </div>
        <div class="ped-tabs" id="ped-tabs">
          <button type="button" class="ped-tab active" id="tab-sin_asignar" data-estado="sin_asignar">
            <i class="fas fa-hand-pointer"></i> Sin repartidor <span class="badge" id="cnt-sin_asignar">0</span>
          </button>
          <button type="button" class="ped-tab" id="tab-esperando_preparacion" data-estado="esperando_preparacion">
            <i class="fas fa-hourglass-half"></i> Esperando preparación <span class="badge" id="cnt-esperando_preparacion">0</span>
          </button>
          <button type="button" class="ped-tab" id="tab-listo_recoger" data-estado="listo_recoger">
            <i class="fas fa-box-open"></i> Listo para recoger <span class="badge" id="cnt-listo_recoger">0</span>
          </button>
          <button type="button" class="ped-tab" id="tab-en_curso" data-estado="en_curso">
            <i class="fas fa-route"></i> En curso <span class="badge" id="cnt-en_curso">0</span>
          </button>
          <button class="ped-tab" data-estado="entregado_hoy">
            <i class="fas fa-check-double"></i> Entregados hoy <span class="badge" id="cnt-entregado_hoy">0</span>
          </button>
          <button type="button" class="ped-tab" data-estado="descansos">
            <i class="fas fa-mug-hot"></i> Descansos
          </button>
          <button class="ped-tab" data-estado="reporte">
            <i class="fas fa-chart-line"></i> Reporte de tiempos
          </button>
        </div>

        <div id="ped-list">
          <div class="ped-empty">Cargando...</div>
        </div>
        <div id="pagination-container"></div>
        <div id="reporte-area" style="display:none;"></div>
      </div>
    </section>
  </main>
</div>
<script src="<?= autoVer('../../js/admin_pedido_alert.js') ?>"></script>
<script src="<?= autoVer('js/pedidos_repartidor.js') ?>" defer></script>
<script>
(function () {
  var PULSE_TABS = [
    { badge: 'cnt-sin_asignar', tab: 'tab-sin_asignar', cls: 'ped-tab-pulse-warn', key: 'sin_asignar' },
    { badge: 'cnt-listo_recoger', tab: 'tab-listo_recoger', cls: 'ped-tab-pulse-ready', key: 'listo_recoger' }
  ];
  window.syncPedRepPulse = AdminPedidoAlert.initPulseWatcher(PULSE_TABS, 600, {
    backgroundAlerts: true,
    pageTitle: document.title,
    titleBlinkSuffix: 'pendientes',
  });
})();
</script>
</body>
</html>

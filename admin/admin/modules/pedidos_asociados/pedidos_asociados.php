<?php
declare(strict_types=1);

require_once __DIR__ . '/../../../includes/security_helper.php';
security_session_start();

$usuarioSesion = $_SESSION['usuario'] ?? null;
$rol = $usuarioSesion['rol'] ?? '';
if (!$usuarioSesion || !in_array($rol, ['admin', 'asociado', 'repartidor'], true)) {
    header('Location: ../../index.php'); exit;
}

require_once __DIR__ . '/../../../core/config_load.php';
include '../../includes/head_setup.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Pedidos Asociados — Atención en tiempo real</title>
  <style>
    .ped-tabs { display:flex; gap:6px; margin-bottom:14px; flex-wrap:wrap; }
    .ped-tab {
      background:#f1f5f9; border:1px solid #e2e8f0; border-radius:8px;
      padding:8px 14px; cursor:pointer; font-weight:600; color:#475569;
      display:inline-flex; align-items:center; gap:6px; font-size:0.86rem;
    }
    .ped-tab:hover { background:#e2e8f0; }
    .ped-tab.active { background:#2563eb; color:#fff; border-color:#2563eb; }
    .ped-tab .badge {
      background:#fff; color:#2563eb; border-radius:10px; padding:1px 7px; font-size:0.72rem; font-weight:700;
      min-width:20px; text-align:center;
    }
    .ped-tab.active .badge { background:#0f172a; color:#fff; }

    /* Alerta: palpita cuando hay pedidos (> 0) */
    .ped-tab.ped-tab-pulse-warn {
      animation: pedAsocTabPulseWarn 0.95s ease-in-out infinite !important;
      transition: none !important;
    }
    .ped-tab.ped-tab-pulse-warn:hover {
      animation: pedAsocTabPulseWarn 0.95s ease-in-out infinite !important;
    }
    .ped-tab.ped-tab-pulse-warn .badge {
      animation: pedAsocBadgePulseWarn 0.95s ease-in-out infinite !important;
    }
    @keyframes pedAsocTabPulseWarn {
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
    @keyframes pedAsocBadgePulseWarn {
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

    .ped-tab.ped-tab-pulse-prep {
      animation: pedAsocTabPulsePrep 0.95s ease-in-out infinite !important;
      transition: none !important;
    }
    .ped-tab.ped-tab-pulse-prep:hover {
      animation: pedAsocTabPulsePrep 0.95s ease-in-out infinite !important;
    }
    .ped-tab.ped-tab-pulse-prep .badge {
      animation: pedAsocBadgePulsePrep 0.95s ease-in-out infinite !important;
    }
    @keyframes pedAsocTabPulsePrep {
      0%, 100% {
        background-color: #dbeafe !important;
        border-color: #3b82f6 !important;
        color: #1e40af !important;
        box-shadow: 0 0 0 0 rgba(59, 130, 246, 0.5);
      }
      50% {
        background-color: #2563eb !important;
        border-color: #1d4ed8 !important;
        color: #fff !important;
        box-shadow: 0 0 0 5px rgba(37, 99, 235, 0.45);
      }
    }
    @keyframes pedAsocBadgePulsePrep {
      0%, 100% {
        background-color: #3b82f6 !important;
        color: #fff !important;
        transform: scale(1);
      }
      50% {
        background-color: #1d4ed8 !important;
        color: #fff !important;
        transform: scale(1.15);
      }
    }

    .ped-tab.ped-tab-pulse-ready {
      animation: pedAsocTabPulseReady 0.95s ease-in-out infinite !important;
      transition: none !important;
    }
    .ped-tab.ped-tab-pulse-ready:hover {
      animation: pedAsocTabPulseReady 0.95s ease-in-out infinite !important;
    }
    .ped-tab.ped-tab-pulse-ready .badge {
      animation: pedAsocBadgePulseReady 0.95s ease-in-out infinite !important;
    }
    @keyframes pedAsocTabPulseReady {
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
    @keyframes pedAsocBadgePulseReady {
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
      animation: pedAsocTabPulseAtrasado 0.95s ease-in-out infinite !important;
      transition: none !important;
    }
    .ped-tab.ped-tab-pulse-atrasado:hover {
      animation: pedAsocTabPulseAtrasado 0.95s ease-in-out infinite !important;
    }
    .ped-tab.ped-tab-pulse-atrasado .badge {
      animation: pedAsocBadgePulseAtrasado 0.95s ease-in-out infinite !important;
    }
    @keyframes pedAsocTabPulseAtrasado {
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
    @keyframes pedAsocBadgePulseAtrasado {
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

    .ped-card {
      background:#fff; border-radius:10px; border:1px solid #e2e8f0;
      padding:12px 14px; margin-bottom:10px;
      box-shadow:0 2px 5px rgba(0,0,0,.04);
    }
    .ped-card-head {
      display:flex; justify-content:space-between; align-items:flex-start; gap:10px;
      margin-bottom:8px; flex-wrap:wrap;
    }
    .ped-card-head .left .pid {
      font-weight:700; color:#0f172a; font-size:1rem;
    }
    .ped-codigo-seg {
      font-family: ui-monospace, monospace;
      letter-spacing: 0.06em;
      font-size: 0.88em;
      color: #475569;
    }
    .ped-card-head .left .cliente { font-size:0.85rem; color:#475569; margin-top:2px; }
    .ped-card-head .right { text-align:right; }
    .ped-card-head .right .total {
      font-size:1.15rem; font-weight:700; color:#c0b302;
    }
    .ped-card-head .right .time {
      font-size:0.75rem; color:#64748b;
    }
    .ped-card-head .right .time--entregado {
      white-space:nowrap;
    }
    .estado-badge {
      display:inline-block; padding:3px 10px; border-radius:12px;
      font-size:0.7rem; font-weight:700; color:#fff; background:#64748b;
      text-transform:uppercase; letter-spacing:.03em;
    }
    .estado-badge.s-pendiente { background:#f59e0b; }
    .estado-badge.s-aceptado { background:#3b82f6; }
    .estado-badge.s-por_recoger { background:#8b5cf6; }
    .estado-badge.s-recogido { background:#14b8a6; }
    .estado-badge.s-cancelado { background:#ef4444; }
    .estado-badge.s-entregado { background:#22c55e; }
    .estado-badge.s-en_camino { background:#06b6d4; }
    .estado-badge.s-pagado { background:#10b981; }
    .estado-badge.s-pendiente_pago { background:#f97316; }
    .estado-badge.s-aceptado_asociado { background:#f59e0b; }
    .estado-badge.s-confirmado { background:#6366f1; }
    .ped-estados-line {
      display:flex; flex-wrap:wrap; gap:8px 14px; align-items:center;
      margin-top:6px; margin-bottom:2px;
    }
    .ped-estado-item {
      display:inline-flex; align-items:center; gap:5px; flex-wrap:wrap;
    }
    .ped-estado-lbl {
      font-size:0.68rem; font-weight:700; text-transform:uppercase;
      letter-spacing:0.04em; color:#64748b;
    }

    .ped-items {
      background:#f8fafc; border-radius:6px; padding:8px 10px;
      font-size:0.82rem; color:#475569; margin-bottom:8px;
    }
    .ped-items table { width:100%; border-collapse:collapse; }
    .ped-items th, .ped-items td { padding:4px 6px; text-align:left; border-bottom:1px solid #e5e7eb; }
    .ped-items th { background:#f1f5f9; font-size:0.75rem; color:#1e293b; }

    .ped-cant-atender,
    .ped-cant-solicitada-num {
      display: inline-block;
      min-width: 28px;
      text-align: center;
      font-weight: 700;
      color: #1e293b;
    }
    .ped-cant-atender-input {
      width: 54px;
      padding: 5px 6px;
      border: 1px solid #cbd5e1;
      border-radius: 6px;
      text-align: center;
      font-size: 0.82rem;
      background: #fff;
    }
    .ped-cant-atender-input:focus {
      outline: 2px solid #93c5fd;
      border-color: #3b82f6;
    }
    .ped-line-actions {
      display: inline-flex;
      align-items: center;
      justify-content: center;
    }
    .ped-btn-quitar {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 5px;
      min-width: 36px;
      height: 32px;
      padding: 0 10px;
      border: none;
      border-radius: 8px;
      background: linear-gradient(145deg, #f87171, #dc2626);
      color: #fff;
      font-size: 0.78rem;
      font-weight: 700;
      cursor: pointer;
      box-shadow: 0 2px 6px rgba(220, 38, 38, 0.28);
      transition: transform 0.12s ease, box-shadow 0.12s ease;
    }
    .ped-btn-quitar:hover {
      background: linear-gradient(145deg, #ef4444, #b91c1c);
      box-shadow: 0 3px 8px rgba(185, 28, 28, 0.35);
      transform: translateY(-1px);
    }
    .ped-btn-quitar:active { transform: translateY(0); }
    .ped-btn-quitar:disabled { opacity: 0.55; cursor: not-allowed; transform: none; }
    .ped-btn-quitar i { font-size: 0.95rem; }
    .ped-dev-pend {
      display: block;
      margin-top: 4px;
      font-size: 0.72rem;
      color: #b45309;
      font-weight: 600;
    }
    .ped-acciones-empty { color: #94a3b8; font-size: 0.78rem; }

    @media (max-width: 640px) {
      .ped-btn-quitar__label { display: none; }
      .ped-btn-quitar { padding: 0 8px; min-width: 32px; }
      .ped-cant-atender-input { width: 48px; }
    }

    .ped-actions {
      display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between;
      gap:8px; margin-top:4px;
    }
    .ped-actions-left,
    .ped-actions-right {
      display:flex; flex-wrap:wrap; gap:8px; align-items:center;
    }
    .ped-actions-right { margin-left:auto; }
    .ped-actions .btn-action {
      border:none; cursor:pointer; padding:7px 14px; border-radius:6px;
      font-weight:600; font-size:0.82rem; color:#fff;
      display:inline-flex; align-items:center; gap:6px;
    }
    .ped-actions .btn-aceptar { background:#3b82f6; }
    .ped-actions .btn-aceptar:hover { background:#2563eb; }
    .ped-actions .btn-recoger { background:#8b5cf6; }
    .ped-actions .btn-recoger:hover { background:#7c3aed; }
    .ped-actions .btn-cancelar { background:#ef4444; }
    .ped-actions .btn-cancelar:hover { background:#dc2626; }
    .ped-actions .btn-disabled { background:#cbd5e0; cursor:not-allowed; }
    .ped-empty { text-align:center; padding:30px; color:#94a3b8; background:#f9fafb; border:1px dashed #cbd5e0; border-radius:8px; }
    .live-dot { display:inline-block; width:8px; height:8px; border-radius:50%; background:#22c55e; animation:pulse 1.4s infinite; margin-right:4px; }
    @keyframes pulse { 0%,100%{transform:scale(1)} 50%{transform:scale(1.3)} }

    .ped-calif { font-size:0.78rem; color:#475569; margin-top:5px; display:flex; flex-wrap:wrap; align-items:center; gap:6px; }
    .ped-calif--sec { font-size:0.74rem; color:#64748b; margin-top:3px; }
    .ped-calif--none { color:#94a3b8; }
    .ped-calif-label { font-weight:600; color:#334155; }
    .ped-stars { display:inline-flex; gap:2px; }
    .ped-star { color:#e2e8f0; font-size:0.82rem; }
    .ped-star.is-on { color:#f59e0b; }

    .ped-hint-preparacion {
      font-size: 0.82rem;
      color: #475569;
      background: #eff6ff;
      border: 1px solid #bfdbfe;
      border-radius: 8px;
      padding: 10px 12px;
      margin: 0 0 12px;
      line-height: 1.45;
    }
    .ped-hint-preparacion i { color: #2563eb; margin-right: 6px; }
    @media (max-width: 640px) {
      .ped-hint-preparacion { font-size: 0.78rem; padding: 8px 10px; }
    }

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
  </style>
</head>
<body>
<div class="admin-layout">
  <?php $currentPage = 'pedidos_asociados'; include '../../includes/sidebar.php'; ?>

  <main class="admin-main">
    <header class="admin-header">
      <h1><i class="fas fa-store"></i> Pedidos a Atender (Asociado)</h1>
      <p class="admin-subtitle admin-subtitle--actions">
        <span class="live-dot"></span> Actualización automática cada 5 segundos.
        <?= $rol === 'admin' ? 'Estás viendo todos los pedidos.' : 'Estás viendo los pedidos de tu asociado.' ?>
        <button type="button" id="btn-alert-sound" class="btn-alert-sound" aria-pressed="true"></button>
      </p>
    </header>

    <section class="admin-content">
      <div id="ped-message" class="admin-message" style="display:none;"></div>

      <div class="admin-panel">
        <div class="admin-filters admin-filters--inline-title" data-admin-filters>
          <div class="panel-header admin-filters__header">
            <div class="panel-header__title-row">
              <h2>Pedidos asociados</h2>
              <button type="button" class="btn secondary small admin-filters__toggle" aria-expanded="false" aria-controls="pa-filters-panel">
                <i class="fas fa-filter" aria-hidden="true"></i> Filtros
              </button>
            </div>
          </div>
          <div class="admin-filters__panel filters-bar" id="pa-filters-panel" hidden>
            <div class="filter-group">
              <label for="pa-f-q">Buscar</label>
              <input type="search" id="pa-f-q" class="filter-input" placeholder="ID, cliente, asociado...">
            </div>
            <div class="filter-group">
              <label for="pa-f-sort">Ordenar por</label>
              <select id="pa-f-sort" class="filter-input filter-input--md">
                <option value="fecha_pedido">Fecha pedido</option>
                <option value="id_pedido">ID pedido</option>
                <option value="cliente">Cliente</option>
                <option value="asociado_nombre">Asociado</option>
                <option value="total">Total</option>
              </select>
            </div>
            <div class="filter-group filter-group--actions">
              <button type="button" id="pa-btn-filtrar" class="btn primary small">Aplicar</button>
              <button type="button" id="pa-btn-limpiar" class="btn secondary small">Limpiar</button>
            </div>
          </div>
        </div>
        <div class="ped-tabs" id="ped-tabs">
          <button type="button" class="ped-tab active" id="tab-por_aceptar" data-estado="por_aceptar">
            <i class="fas fa-bell"></i> Por aceptar <span class="badge" id="cnt-por_aceptar">0</span>
          </button>
          <button type="button" class="ped-tab" id="tab-en_preparacion" data-estado="en_preparacion">
            <i class="fas fa-utensils"></i> En preparación <span class="badge" id="cnt-en_preparacion">0</span>
          </button>
          <button type="button" class="ped-tab" id="tab-por_recoger" data-estado="por_recoger">
            <i class="fas fa-box"></i> Listos para recoger <span class="badge" id="cnt-por_recoger">0</span>
          </button>
          <button class="ped-tab" data-estado="recogido">
            <i class="fas fa-truck"></i> Recogidos <span class="badge" id="cnt-recogido">0</span>
          </button>
          <button class="ped-tab" data-estado="entregado_hoy">
            <i class="fas fa-check-double"></i> Entregados hoy <span class="badge" id="cnt-entregado_hoy">0</span>
          </button>
          <button type="button" class="ped-tab" data-estado="descansos">
            <i class="fas fa-mug-hot"></i> Descansos
          </button>
        </div>

        <p id="ped-hint-preparacion" class="ped-hint-preparacion" style="display:none;" role="note">
          <i class="fas fa-info-circle" aria-hidden="true"></i>
          Al marcar <em>Listo para recoger</em>, las unidades no atendidas se registran automáticamente como devolución (abono al monedero tras aprobación del administrador).
        </p>

        <div id="ped-list">
          <div class="ped-empty">Cargando pedidos...</div>
        </div>
        <div id="pagination-container"></div>
      </div>
    </section>
  </main>
</div>
<script src="<?= autoVer('../../js/admin_pedido_alert.js') ?>"></script>
<script src="<?= autoVer('js/pedidos_asociados.js') ?>" defer></script>
<script>
(function () {
  var PULSE_TABS = [
    { badge: 'cnt-por_aceptar', tab: 'tab-por_aceptar', cls: 'ped-tab-pulse-warn', key: 'por_aceptar' },
    { badge: 'cnt-en_preparacion', tab: 'tab-en_preparacion', cls: 'ped-tab-pulse-prep', key: 'en_preparacion' },
    { badge: 'cnt-por_recoger', tab: 'tab-por_recoger', cls: 'ped-tab-pulse-ready', key: 'por_recoger' }
  ];
  window.syncPedAsocPulse = AdminPedidoAlert.initPulseWatcher(PULSE_TABS, 600, {
    backgroundAlerts: true,
    pageTitle: document.title,
    titleBlinkSuffix: 'pendientes',
  });
})();
</script>
</body>
</html>

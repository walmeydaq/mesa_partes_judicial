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
  <title>Programación de envíos — Administración</title>
  <style>
    .env-toolbar {
      display:flex; flex-wrap:wrap; gap:10px; align-items:flex-end;
      margin-bottom:14px; padding:12px; background:#f8fafc; border-radius:8px; border:1px solid #e2e8f0;
    }
    .env-toolbar label { font-size:0.78rem; font-weight:600; color:#475569; display:block; margin-bottom:4px; }
    .env-toolbar select, .env-toolbar input[type="datetime-local"] {
      padding:8px 10px; border:1px solid #cbd5e0; border-radius:6px; font-size:0.88rem; min-width:160px;
    }
    .env-grid { display:grid; grid-template-columns:1fr 320px; gap:16px; }
    @media (max-width: 960px) { .env-grid { grid-template-columns: 1fr; } }
    .env-card {
      background:#fff; border:1px solid #e2e8f0; border-radius:10px; padding:12px 14px;
      margin-bottom:8px; display:flex; gap:10px; align-items:flex-start;
    }
    .env-card input[type="checkbox"] { margin-top:4px; width:18px; height:18px; cursor:pointer; }
    .env-card .info { flex:1; }
    .env-card .pid { font-weight:700; color:#0f172a; }
    .env-card .meta { font-size:0.82rem; color:#64748b; margin-top:2px; }
    .env-lote {
      background:#fff; border:1px solid #e2e8f0; border-radius:10px; padding:12px; margin-bottom:10px;
    }
    .env-lote h4 { margin:0 0 6px; font-size:0.92rem; color:#0f172a; }
    .env-lote .meta { font-size:0.8rem; color:#64748b; }
    .env-empty { text-align:center; padding:24px; color:#94a3b8; border:1px dashed #cbd5e0; border-radius:8px; }
    .env-tabs { display:flex; gap:6px; margin-bottom:12px; }
    .env-tab {
      padding:7px 12px; border-radius:6px; border:1px solid #e2e8f0; background:#f1f5f9;
      cursor:pointer; font-weight:600; font-size:0.84rem; color:#475569;
    }
    .env-tab.active { background:#0d9488; color:#fff; border-color:#0d9488; }
  </style>
</head>
<body>
<div class="admin-layout">
  <?php $currentPage = 'pedidos_envio_programado'; include '../../includes/sidebar.php'; ?>

  <main class="admin-main">
    <header class="admin-header">
      <h1><i class="fas fa-truck-loading"></i> Programación de envíos</h1>
      <p class="admin-subtitle">Agrupa pedidos delivery sin confirmación para el repartidor predeterminado.</p>
    </header>

    <section class="admin-content">
      <div id="env-message" class="admin-message" style="display:none;"></div>

      <div class="admin-panel">
        <div class="admin-filters admin-filters--inline-title" data-admin-filters>
          <div class="panel-header admin-filters__header">
            <div class="panel-header__title-row">
              <h2>Programación de envíos</h2>
              <button type="button"
                      class="btn secondary small admin-filters__toggle"
                      aria-expanded="false"
                      aria-controls="env-filters-panel">
                <i class="fas fa-filter" aria-hidden="true"></i> Filtros
                <span class="admin-filters__badge" hidden>0</span>
              </button>
            </div>
          </div>
          <div class="admin-filters__panel filters-bar" id="env-filters-panel" hidden>
            <div class="filter-group">
              <label for="filtro-repartidor">Repartidor</label>
              <select id="filtro-repartidor" class="filter-input filter-input--md"><option value="">Cargando...</option></select>
            </div>
            <div class="filter-group">
              <label for="hora-salida">Hora salida / recojo</label>
              <input type="datetime-local" id="hora-salida" class="filter-input">
            </div>
            <div class="filter-group">
              <label for="obs-lote">Observación (opcional)</label>
              <input type="text" id="obs-lote" maxlength="500" placeholder="Ej. Ruta zona centro" class="filter-input filter-input--md">
            </div>
            <div class="filter-group filter-group--actions">
              <button type="button" id="env-btn-filtrar" class="btn primary small" data-filters-apply>Aplicar</button>
              <button type="button" id="env-btn-limpiar" class="btn secondary small">Limpiar</button>
            </div>
            <div class="filter-group filter-group--actions">
              <button type="button" class="btn primary small" id="btn-programar" disabled title="Programar seleccionados">
                <i class="fas fa-calendar-check"></i>
              </button>
            </div>
          </div>
        </div>

      <div class="env-tabs">
        <button type="button" class="env-tab active" data-modo="pendiente">Pendientes de programar</button>
        <button type="button" class="env-tab" data-modo="programado">Ya programados</button>
      </div>

      <div class="env-grid">
        <div>
          <h3 style="margin:0 0 10px; font-size:1rem;"><i class="fas fa-box"></i> Pedidos</h3>
          <div id="env-pedidos"><div class="env-empty">Cargando...</div></div>
          <div id="pagination-env-pedidos"></div>
        </div>
        <div>
          <h3 style="margin:0 0 10px; font-size:1rem;"><i class="fas fa-layer-group"></i> Lotes activos</h3>
          <div id="env-lotes"><div class="env-empty">—</div></div>
          <div id="pagination-env-lotes"></div>
        </div>
      </div>
      </div>
    </section>
  </main>
</div>
<script src="<?= autoVer('js/pedidos_envio_programado.js') ?>" defer></script>
</body>
</html>

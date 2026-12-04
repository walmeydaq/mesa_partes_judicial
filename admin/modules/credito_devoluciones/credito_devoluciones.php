<?php
declare(strict_types=1);

require_once __DIR__ . '/../../../includes/security_helper.php';
security_session_start();
$usuarioSesion = $_SESSION['usuario'] ?? null;
if (!$usuarioSesion || (string) ($usuarioSesion['rol'] ?? '') !== 'admin') {
    header('Location: ../../index.php');
    exit;
}
require_once __DIR__ . '/../../../core/config_load.php';
$currentPage = 'credito_devoluciones';
include '../../includes/head_setup.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Devoluciones monedero</title>
  <style>
    .cred-tabs { display:flex; gap:6px; margin-bottom:14px; flex-wrap:wrap; }
    .cred-tab { background:#f1f5f9; border:1px solid #e2e8f0; border-radius:8px; padding:8px 14px; cursor:pointer; font-weight:600; color:#475569; }
    .cred-tab.active { background:#7c3aed; color:#fff; border-color:#7c3aed; }
    .cred-card { background:#fff; border:1px solid #e2e8f0; border-radius:10px; padding:12px 14px; margin-bottom:10px; }
    .cred-actions { display:flex; gap:8px; flex-wrap:wrap; margin-top:8px; }
    .voucher-thumb { max-width:120px; max-height:120px; border-radius:8px; border:1px solid #e2e8f0; }
    .tipo-badge { font-size:0.75rem; background:#ede9fe; color:#5b21b6; padding:2px 8px; border-radius:999px; }
  </style>
</head>
<body>
<div class="admin-layout">
  <?php include '../../includes/sidebar.php'; ?>
  <main class="admin-main">
    <header class="admin-header">
      <h1><i class="fas fa-undo-alt"></i> Devoluciones monedero</h1>
      <p class="admin-subtitle">Aprueba, marca recogida y abona al monedero del usuario. Sin reembolso en efectivo.</p>
    </header>
    <section class="admin-content">
      <div id="dev-message" class="admin-message" style="display:none;"></div>
      <div class="admin-panel">
        <div class="admin-filters admin-filters--inline-title" data-admin-filters>
          <div class="panel-header admin-filters__header">
            <div class="panel-header__title-row">
              <h2>Devoluciones</h2>
              <button type="button" class="btn secondary small admin-filters__toggle" aria-expanded="false" aria-controls="dev-filters-panel">
                <i class="fas fa-filter" aria-hidden="true"></i> Filtros
              </button>
            </div>
          </div>
          <div class="admin-filters__panel filters-bar" id="dev-filters-panel" hidden>
            <div class="filter-group">
              <label for="dev-f-q">Buscar</label>
              <input type="search" id="dev-f-q" class="filter-input" placeholder="Usuario, pedido, producto...">
            </div>
            <div class="filter-group">
              <label for="dev-f-sort">Ordenar por</label>
              <select id="dev-f-sort" class="filter-input filter-input--md">
                <option value="fecha_solicitud">Fecha solicitud</option>
                <option value="id_devolucion">ID</option>
                <option value="id_pedido">Pedido</option>
                <option value="monto_credito">Monto</option>
                <option value="usuario_nombre">Usuario</option>
              </select>
            </div>
            <div class="filter-group filter-group--actions">
              <button type="button" id="dev-btn-filtrar" class="btn primary small">Aplicar</button>
              <button type="button" id="dev-btn-limpiar" class="btn secondary small">Limpiar</button>
            </div>
          </div>
        </div>
      <div class="cred-tabs" id="dev-tabs">
        <button type="button" class="cred-tab active" data-tab="pendiente">Pendientes <span id="cnt-pendiente">0</span></button>
        <button type="button" class="cred-tab" data-tab="aprobada">Aprobadas</button>
        <button type="button" class="cred-tab" data-tab="recogida">Recogidas</button>
        <button type="button" class="cred-tab" data-tab="acreditada">Abonadas</button>
        <button type="button" class="cred-tab" data-tab="rechazada">Rechazadas</button>
      </div>
      <div id="dev-list"></div>
      <div id="pagination-container"></div>
      </div>
    </section>
  </main>
</div>
<script src="<?= autoVer('js/credito_devoluciones.js') ?>" defer></script>
</body>
</html>

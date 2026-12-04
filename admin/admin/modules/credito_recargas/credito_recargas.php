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
$currentPage = 'credito_recargas';
include '../../includes/head_setup.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Recargas de monedero</title>
  <style>
    .cred-tabs { display:flex; gap:6px; margin-bottom:14px; flex-wrap:wrap; }
    .cred-tab { background:#f1f5f9; border:1px solid #e2e8f0; border-radius:8px; padding:8px 14px; cursor:pointer; font-weight:600; color:#475569; }
    .cred-tab.active { background:#0d9488; color:#fff; border-color:#0d9488; }
    .cred-card { background:#fff; border:1px solid #e2e8f0; border-radius:10px; padding:12px 14px; margin-bottom:10px; }
    .cred-actions { display:flex; gap:8px; flex-wrap:wrap; margin-top:8px; }
    .voucher-thumb { max-width:120px; max-height:120px; border-radius:8px; border:1px solid #e2e8f0; }
  </style>
</head>
<body>
<div class="admin-layout">
  <?php include '../../includes/sidebar.php'; ?>
  <main class="admin-main">
    <header class="admin-header">
      <h1><i class="fas fa-wallet"></i> Recargas de monedero</h1>
      <p class="admin-subtitle">Aprueba vouchers Yape/Plin. Culqi se abona automáticamente al monedero.</p>
    </header>
    <section class="admin-content">
      <div id="cred-message" class="admin-message" style="display:none;"></div>
      <div class="admin-panel">
        <div class="admin-filters admin-filters--inline-title" data-admin-filters>
          <div class="panel-header admin-filters__header">
            <div class="panel-header__title-row">
              <h2>Recargas</h2>
              <button type="button" class="btn secondary small admin-filters__toggle" aria-expanded="false" aria-controls="cred-filters-panel">
                <i class="fas fa-filter" aria-hidden="true"></i> Filtros
              </button>
            </div>
          </div>
          <div class="admin-filters__panel filters-bar" id="cred-filters-panel" hidden>
            <div class="filter-group">
              <label for="cred-f-q">Buscar</label>
              <input type="search" id="cred-f-q" class="filter-input" placeholder="Usuario, email, ID...">
            </div>
            <div class="filter-group">
              <label for="cred-f-sort">Ordenar por</label>
              <select id="cred-f-sort" class="filter-input filter-input--md">
                <option value="fecha_solicitud">Fecha solicitud</option>
                <option value="id_recarga">ID</option>
                <option value="monto">Monto</option>
                <option value="usuario_nombre">Usuario</option>
                <option value="pago_metodo">Método</option>
              </select>
            </div>
            <div class="filter-group filter-group--actions">
              <button type="button" id="cred-btn-filtrar" class="btn primary small">Aplicar</button>
              <button type="button" id="cred-btn-limpiar" class="btn secondary small">Limpiar</button>
            </div>
          </div>
        </div>
      <div class="cred-tabs" id="cred-tabs">
        <button type="button" class="cred-tab active" data-tab="en_revision">En revisión <span id="cnt-revision">0</span></button>
        <button type="button" class="cred-tab" data-tab="pagadas">Abonadas</button>
        <button type="button" class="cred-tab" data-tab="rechazadas">Rechazadas</button>
      </div>
      <div id="cred-list"></div>
      <div id="pagination-container"></div>
      </div>
    </section>
  </main>
</div>
<script src="<?= autoVer('js/credito_recargas.js') ?>" defer></script>
</body>
</html>

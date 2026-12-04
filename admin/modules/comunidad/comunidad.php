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
$currentPage = 'comunidad';
include '../../includes/head_setup.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Comunidad</title>
  <style>
    .comu-tabs { display:flex; gap:6px; margin-bottom:-16px; flex-wrap:wrap; }
    .comu-tab { background:#fff; border:1px solid #e2e8f0; border-radius:8px; padding:8px 14px; cursor:pointer; font-weight:600; color:#475569; }
    .comu-tab.active { background:var(--admin-primary,#B9984B); color:#fff; border-color:var(--admin-primary,#B9984B); }
    .comu-voucher-thumb { max-width:56px; max-height:56px; border-radius:6px; border:1px solid #e2e8f0; cursor:zoom-in; vertical-align:middle; }
    .comu-badge { display:inline-block; padding:2px 8px; border-radius:999px; font-size:0.75rem; font-weight:700; }
    .comu-badge--activo { background:#dcfce7; color:#166534; }
    .comu-badge--vencido, .comu-badge--cancelado, .comu-badge--terminado { background:#fee2e2; color:#991b1b; }
    .comu-badge--pendiente { background:#fef9c3; color:#854d0e; }
    .comu-modal { position:fixed; inset:0; z-index:1000; display:flex; align-items:center; justify-content:center; }
    .comu-modal__backdrop { position:absolute; inset:0; background:rgba(15,23,42,.8); }
    .comu-modal__img { position:relative; max-width:90vw; max-height:90vh; width:auto; height:auto; border-radius:10px; box-shadow:0 10px 40px rgba(0,0,0,.5); background:#fff; }
    .comu-modal__close { position:absolute; top:18px; right:24px; width:44px; height:44px; border-radius:999px; border:none; background:#fff; color:#111; font-size:1.8rem; line-height:1; cursor:pointer; box-shadow:0 4px 12px rgba(0,0,0,.3); z-index:2; display:flex; align-items:center; justify-content:center; }
    .comu-modal__close:hover { background:#f1f5f9; }
    .comu-stat { display:inline-flex; align-items:center; gap:6px; background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:6px 12px; font-weight:700; margin:0; }
    .comu-header-actions { display:flex; align-items:center; gap:14px; flex-wrap:wrap; }
    .comu-motivo { color:#991b1b; font-size:0.8rem; margin-top:4px; }
  </style>
</head>
<body>
<div class="admin-layout">
  <?php include '../../includes/sidebar.php'; ?>
  <main class="admin-main">
    <header class="admin-header">
      <h1><i class="fas fa-users"></i> Comunidad</h1>
      <p class="admin-subtitle">Verifica los pagos de membresía y configura precios (mensual/anual) y beneficios.</p>
    </header>
    <section class="admin-content">
      <div id="comu-message" class="admin-message" style="display:none;"></div>

      <div class="comu-tabs" id="comu-tabs">
        <button type="button" class="comu-tab" data-tab="pendientes"><i class="fas fa-user-clock" aria-hidden="true"></i> Unidos sin pago <span id="comu-cnt-pendientes">0</span></button>
        <button type="button" class="comu-tab active" data-tab="en_revision">En revisión <span id="comu-cnt-revision">0</span></button>
        <button type="button" class="comu-tab" data-tab="miembros">Miembros <span id="comu-cnt-miembros">0</span></button>
        <button type="button" class="comu-tab" data-tab="rechazadas">Rechazadas</button>
        <button type="button" class="comu-tab" data-tab="terminados">Terminados</button>
      </div>

      <div class="admin-panel" id="panel-comu-list">
        <div class="admin-filters admin-filters--inline-title" data-admin-filters>
          <div class="panel-header admin-filters__header">
            <div class="panel-header__title-row">
              <h2>Suscripciones</h2>
              <button type="button" class="btn secondary small admin-filters__toggle" aria-expanded="false" aria-controls="comu-filters-panel">
                <i class="fas fa-filter" aria-hidden="true"></i> Filtros
              </button>
            </div>
            <div class="comu-header-actions">
              <div class="comu-stat"><i class="fas fa-user-check" aria-hidden="true"></i> Miembros activos: <span id="comu-cnt-activos">0</span></div>
              <button type="button" id="btn-config-comunidad" class="btn primary">
                <i class="fas fa-cog" aria-hidden="true"></i> Configuración
              </button>
            </div>
          </div>
          <div class="admin-filters__panel filters-bar" id="comu-filters-panel" hidden>
            <div class="filter-group">
              <label for="comu-f-q">Buscar</label>
              <input type="search" id="comu-f-q" class="filter-input" placeholder="Usuario, email, ID...">
            </div>
            <div class="filter-group">
              <label for="comu-f-sort">Ordenar por</label>
              <select id="comu-f-sort" class="filter-input filter-input--md">
                <option value="fecha_solicitud">Fecha solicitud</option>
                <option value="id_pago">ID</option>
                <option value="monto">Monto</option>
                <option value="usuario_nombre">Usuario</option>
                <option value="pago_metodo">Método</option>
              </select>
            </div>
            <div class="filter-group filter-group--actions">
              <button type="button" id="comu-btn-filtrar" class="btn primary small">Aplicar</button>
              <button type="button" id="comu-btn-limpiar" class="btn secondary small">Limpiar</button>
            </div>
          </div>
        </div>
        <div class="admin-table-wrapper">
          <table class="admin-table" id="tabla-comunidad">
            <thead id="comu-thead"></thead>
            <tbody id="comu-list"></tbody>
          </table>
        </div>
        <div id="pagination-container"></div>
      </div>

      <div class="admin-panel" id="panel-config-comunidad" style="display:none;">
        <div class="panel-header">
          <h2>Configuración de la comunidad</h2>
        </div>
        <form id="comu-config-form" class="panel-form panel-form-wide">
          <fieldset class="form-section">
            <legend>Membresía</legend>
            <div class="form-row">
              <div class="form-group">
                <label for="comu-precio-mensual">Precio mensual (S/) *</label>
                <input type="number" id="comu-precio-mensual" name="precio_mensual" min="0" step="0.01" required>
              </div>
              <div class="form-group">
                <label for="comu-precio">Precio anual (S/) *</label>
                <input type="number" id="comu-precio" name="precio_anual" min="0" step="0.01" required>
              </div>
            </div>
            <div class="form-row">
              <div class="form-group" style="flex:1;">
                <label for="comu-beneficios">Beneficios (uno por línea)</label>
                <textarea id="comu-beneficios" name="beneficios" rows="4" placeholder="Un beneficio por línea..."></textarea>
              </div>
            </div>
          </fieldset>
          <div class="form-actions" style="justify-content:flex-start;">
            <button type="submit" class="btn primary"><i class="fas fa-save" aria-hidden="true"></i> Guardar configuración</button>
            <button type="button" id="comu-config-cancelar" class="btn secondary">Cancelar</button>
          </div>
        </form>
      </div>
    </section>
  </main>
</div>

<div id="comu-voucher-modal" class="comu-modal" style="display:none;" role="dialog" aria-modal="true" aria-label="Comprobante de pago">
  <div class="comu-modal__backdrop" data-close></div>
  <button type="button" class="comu-modal__close" id="comu-voucher-close" aria-label="Cerrar">&times;</button>
  <img id="comu-voucher-img" class="comu-modal__img" src="" alt="Comprobante de pago">
</div>
<script src="<?= autoVer('js/comunidad.js') ?>" defer></script>
</body>
</html>

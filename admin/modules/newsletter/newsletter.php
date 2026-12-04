<?php
declare(strict_types=1);

require_once __DIR__ . '/../../../includes/security_helper.php';
security_session_start();
if (!isset($_SESSION['usuario']) || ($_SESSION['usuario']['rol'] ?? '') !== 'admin') {
    header('Location: ../../index.php');
    exit;
}
require_once __DIR__ . '/../../../core/config_load.php';
include '../../includes/head_setup.php';
$csrf = htmlspecialchars(security_csrf_token(), ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Newsletter - SISMYPE</title>
</head>
<body>
  <div class="admin-layout">
    <?php $currentPage = 'newsletter'; include '../../includes/sidebar.php'; ?>

    <main class="admin-main">
      <header class="admin-header">
        <h1>Newsletter</h1>
        <p class="admin-subtitle">Suscriptores del pie de página y campañas de promociones.</p>
      </header>

      <section class="admin-content">
        <div id="nl-message" class="admin-message" style="display:none;"></div>

        <div class="admin-panel" style="margin-bottom:12px;">
          <div class="panel-header" style="display:flex;gap:8px;flex-wrap:wrap;">
            <button type="button" class="btn primary small" id="nl-tab-subs" data-tab="subs">Suscriptores</button>
            <button type="button" class="btn secondary small" id="nl-tab-camp" data-tab="camp">Campañas</button>
          </div>
        </div>

        <div class="admin-panel" id="panel-nl-subs">
          <div class="admin-filters admin-filters--inline-title" data-admin-filters>
            <div class="panel-header admin-filters__header">
              <div class="panel-header__title-row">
                <h2>Suscriptores</h2>
                <button type="button" class="btn secondary small admin-filters__toggle" aria-expanded="false" aria-controls="nl-subs-filters">
                  <i class="fas fa-filter" aria-hidden="true"></i> Filtros
                  <span class="admin-filters__badge" hidden>0</span>
                </button>
              </div>
              <div style="display:flex;gap:8px;flex-wrap:wrap;">
                <a href="#" id="nl-btn-export" class="btn secondary small"><i class="fas fa-file-csv"></i> CSV</a>
                <button type="button" id="nl-btn-refresh-subs" class="btn secondary small" title="Actualizar"><i class="fas fa-rotate"></i></button>
              </div>
            </div>
            <div class="admin-filters__panel filters-bar" id="nl-subs-filters" hidden>
              <div class="filter-group">
                <label for="nl-f-busqueda">Buscar</label>
                <input type="text" id="nl-f-busqueda" class="filter-input filter-input--md" placeholder="Correo…">
              </div>
              <div class="filter-group">
                <label for="nl-f-estado">Estado</label>
                <select id="nl-f-estado" class="filter-input">
                  <option value="">Todos</option>
                  <option value="pendiente">Pendiente</option>
                  <option value="activo">Activo</option>
                  <option value="baja">Baja</option>
                </select>
              </div>
              <div class="filter-group filter-group--actions">
                <button type="button" id="nl-btn-filtrar" class="btn primary small" data-filters-apply>Aplicar</button>
                <button type="button" id="nl-btn-limpiar" class="btn secondary small">Limpiar</button>
              </div>
            </div>
          </div>
          <div class="admin-table-wrapper">
            <table class="admin-table" id="tabla-nl-subs">
              <thead>
                <tr>
                  <th class="sortable desc" data-sort="fecha_alta">Alta <span class="sort-icon"></span></th>
                  <th class="sortable" data-sort="email">Correo <span class="sort-icon"></span></th>
                  <th class="sortable" data-sort="estado">Estado <span class="sort-icon"></span></th>
                  <th>Confirmación</th>
                  <th style="text-align:center;">Acciones</th>
                </tr>
              </thead>
              <tbody></tbody>
            </table>
          </div>
          <div id="pagination-subs"></div>
        </div>

        <div class="admin-panel" id="panel-nl-camp" style="display:none;">
          <div class="panel-header" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;">
            <h2>Campañas</h2>
            <button type="button" id="nl-btn-nueva-camp" class="btn primary"><i class="fas fa-plus"></i> Nueva campaña</button>
          </div>
          <div class="admin-table-wrapper">
            <table class="admin-table" id="tabla-nl-camp">
              <thead>
                <tr>
                  <th>Fecha</th>
                  <th>Asunto</th>
                  <th>Estado</th>
                  <th>Enviados / fallidos</th>
                  <th style="text-align:center;">Acciones</th>
                </tr>
              </thead>
              <tbody></tbody>
            </table>
          </div>
          <div id="pagination-camp"></div>
        </div>

        <div class="admin-panel" id="panel-nl-form-camp" style="display:none;">
          <div class="panel-header">
            <h2 id="nl-form-camp-title">Nueva campaña</h2>
            <button type="button" id="nl-btn-cancel-camp" class="btn secondary small">Volver</button>
          </div>
          <form id="form-nl-camp" class="panel-form panel-form-wide">
            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
            <input type="hidden" name="id_campana" id="nl-camp-id" value="">
            <fieldset class="form-section">
              <legend>Contenido</legend>
              <div class="form-group">
                <label for="nl-camp-asunto">Asunto *</label>
                <input type="text" id="nl-camp-asunto" name="asunto" maxlength="200" required class="filter-input" style="width:100%;">
              </div>
              <div class="form-group">
                <label for="nl-camp-html">Cuerpo HTML *</label>
                <textarea id="nl-camp-html" name="cuerpo_html" rows="12" required placeholder="<p>Hola…</p>" style="width:100%;font-family:monospace;"></textarea>
              </div>
              <p class="form-hint">Se añadirá automáticamente el pie con enlace de baja y la firma Equipo Chincha.pe.</p>
            </fieldset>
            <div class="form-actions" style="justify-content:flex-start;gap:8px;flex-wrap:wrap;">
              <button type="submit" class="btn primary" name="guardar">Guardar borrador</button>
              <button type="button" id="nl-btn-guardar-enviar" class="btn secondary">Guardar y enviar</button>
            </div>
            <div id="nl-envio-progreso" class="form-hint" style="display:none;margin-top:12px;"></div>
          </form>
        </div>
      </section>
    </main>
  </div>

  <script>
    window.NL_CSRF = <?= json_encode(security_csrf_token(), JSON_UNESCAPED_UNICODE) ?>;
  </script>
  <script src="<?= autoVer('js/newsletter.js') ?>" defer></script>
</body>
</html>

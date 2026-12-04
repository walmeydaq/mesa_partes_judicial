<?php
declare(strict_types=1);

require_once __DIR__ . '/../../../includes/security_helper.php';
security_session_start();

if (!isset($_SESSION['usuario']) || ($_SESSION['usuario']['rol'] ?? '') !== 'admin') {
    header('Location: ../../index.php');
    exit;
}

require_once __DIR__ . '/../../../core/config_load.php';
require_once __DIR__ . '/../../../includes/se_busca_helper.php';
include '../../includes/head_setup.php';

$tiposSeBusca = se_busca_tipos();
$csrfToken = htmlspecialchars((string) ($_SESSION['csrf_token'] ?? ''), ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Se busca</title>
  <style>
    .sb-tipo-badge {
      display: inline-block;
      padding: 4px 8px;
      border-radius: 6px;
      font-size: 0.8rem;
      font-weight: 600;
      background: color-mix(in srgb, var(--sb-color, #6b7280) 18%, #fff);
      color: var(--sb-color, #6b7280);
    }
    #sb-msg { order: -2; }
    #panel-sb-list { order: -1; }
  </style>
</head>
<body>
<div class="admin-layout">
  <?php $currentPage = 'se_busca'; include '../../includes/sidebar.php'; ?>
  <main class="admin-main">
    <header class="admin-header">
      <h1>Se busca</h1>
      <p class="admin-subtitle">Moderación de avisos de personas y animales perdidos.</p>
    </header>

    <section class="admin-content">
      <div id="sb-msg" class="admin-message" style="display:none" role="status"></div>

      <div class="admin-panel" id="panel-sb-list">
        <div class="admin-filters admin-filters--inline-title" data-admin-filters>
          <div class="panel-header admin-filters__header">
            <div class="panel-header__title-row">
              <h2>Listado</h2>
              <button type="button" class="btn secondary small admin-filters__toggle" aria-expanded="false" aria-controls="sb-filters">
                <i class="fas fa-filter" aria-hidden="true"></i> Filtros
                <span class="admin-filters__badge" hidden>0</span>
              </button>
            </div>
          </div>
          <div class="admin-filters__panel filters-bar" id="sb-filters" hidden>
            <div class="filter-group">
              <label for="sb-busqueda">Buscar</label>
              <input type="search" id="sb-busqueda" class="filter-input" placeholder="Título, nombre, usuario...">
            </div>
            <div class="filter-group">
              <label for="sb-f-estado">Estado</label>
              <select id="sb-f-estado" class="filter-input filter-input--sm">
                <option value="">Todos</option>
                <option value="pendiente">Pendiente</option>
                <option value="publicado">Publicado</option>
                <option value="rechazado">Rechazado</option>
                <option value="encontrado">Encontrado</option>
                <option value="cerrado">Cerrado</option>
              </select>
            </div>
            <div class="filter-group">
              <label for="sb-f-tipo">Tipo</label>
              <select id="sb-f-tipo" class="filter-input filter-input--sm">
                <option value="">Todos</option>
                <?php foreach ($tiposSeBusca as $slug => $meta): ?>
                <option value="<?= htmlspecialchars($slug, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($meta['label'], ENT_QUOTES, 'UTF-8') ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="filter-group filter-group--actions">
              <button type="button" id="sb-btn-filtrar" class="btn primary small">Aplicar</button>
              <button type="button" id="sb-btn-limpiar" class="btn secondary small">Limpiar</button>
            </div>
          </div>
        </div>

        <div class="admin-table-wrapper">
          <table class="admin-table" id="tabla-sb">
            <thead>
              <tr>
                <th class="sortable" data-sort="fecha_registro">Fecha <span class="sort-icon"></span></th>
                <th class="sortable" data-sort="tipo">Tipo <span class="sort-icon"></span></th>
                <th>Aviso</th>
                <th>Usuario</th>
                <th class="sortable" data-sort="estado">Estado <span class="sort-icon"></span></th>
                <th style="text-align:center;">Acciones</th>
              </tr>
            </thead>
            <tbody></tbody>
          </table>
        </div>
        <div id="pagination-container"></div>
      </div>
    </section>
  </main>
</div>

<script>
  window.ADMIN_CSRF = <?= json_encode($_SESSION['csrf_token'] ?? '') ?>;
</script>
<script src="<?= autoVer('js/se_busca.js') ?>" defer></script>
</body>
</html>

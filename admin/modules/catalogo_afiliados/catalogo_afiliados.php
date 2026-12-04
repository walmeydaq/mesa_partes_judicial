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
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Catálogo Afiliados</title>
</head>
<body>
<div class="admin-layout">
  <?php $currentPage = 'catalogo_afiliados'; include '../../includes/sidebar.php'; ?>
  <main class="admin-main">
    <header class="admin-header">
      <h1>Catálogo de Afiliados</h1>
      <p class="admin-subtitle">Supervisión y gestión de catálogos por afiliado.</p>
    </header>
    <section class="admin-content">
      <div id="cat-af-msg" class="admin-message" style="display:none;"></div>
      <div class="admin-panel">
        <div class="admin-filters admin-filters--inline-title" data-admin-filters>
          <div class="panel-header admin-filters__header">
            <div class="panel-header__title-row">
              <h2>Afiliados con catálogo</h2>
              <button type="button" class="btn secondary small admin-filters__toggle" aria-expanded="false" aria-controls="cat-af-filters">
                <i class="fas fa-filter"></i> Filtros
              </button>
            </div>
          </div>
          <div class="admin-filters__panel filters-bar" id="cat-af-filters" hidden>
            <div class="filter-group">
              <label for="cat-af-q">Buscar</label>
              <input type="search" id="cat-af-q" class="filter-input" placeholder="Nombre, slug...">
            </div>
            <div class="filter-group">
              <label for="cat-af-activo">Catálogo activo</label>
              <select id="cat-af-activo" class="filter-input">
                <option value="">Todos</option>
                <option value="1">Sí</option>
                <option value="0">No</option>
              </select>
            </div>
            <div class="filter-group filter-group--actions">
              <button type="button" id="cat-af-filtrar" class="btn primary small">Aplicar</button>
              <button type="button" id="cat-af-limpiar" class="btn secondary small">Limpiar</button>
            </div>
          </div>
        </div>
        <div class="admin-table-wrapper">
          <table class="admin-table" id="tabla-cat-af">
            <thead>
              <tr>
                <th class="sortable" data-sort="nombre_comercial">Afiliado <span class="sort-icon"></span></th>
                <th class="sortable" data-sort="rubro_nombre">Rubro <span class="sort-icon"></span></th>
                <th class="sortable" data-sort="items_activos">Ítems activos <span class="sort-icon"></span></th>
                <th class="sortable" data-sort="catalogo_visitas">Visitas <span class="sort-icon"></span></th>
                <th class="sortable" data-sort="catalogo_activo">Catálogo activo <span class="sort-icon"></span></th>
                <th>Acciones</th>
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
<script src="<?= autoVer('js/catalogo_afiliados.js') ?>" defer></script>
</body>
</html>

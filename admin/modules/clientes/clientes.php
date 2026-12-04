<?php
declare(strict_types=1);

require_once __DIR__ . '/../../../includes/security_helper.php';
security_session_start();

if (!isset($_SESSION['usuario']) || ($_SESSION['usuario']['rol'] ?? '') !== 'admin') {
    header('Location: ../../index.php');
    exit;
}

require_once __DIR__ . '/../../../core/config_load.php';
require_once __DIR__ . '/../../includes/panel_auth.php';
require_once __DIR__ . '/../../includes/authz_menu.php';

include '../../includes/head_setup.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Clientes</title>
  <style>
    .admin-table__actions {
      display: flex;
      flex-wrap: wrap;
      gap: 6px;
      white-space: nowrap;
    }
    .admin-table__actions .btn {
      min-width: 36px;
      padding: 6px 10px;
    }
    .clientes-doc-search {
      display: flex;
      gap: 8px;
      align-items: stretch;
    }
    .clientes-doc-search input { flex: 1; min-width: 0; }
    .clientes-doc-search #btn-consultar-doc {
      flex: 0 0 auto;
      min-width: 42px;
      padding-left: 12px;
      padding-right: 12px;
    }
    .clientes-badge-web {
      display: inline-block;
      margin-left: 6px;
      padding: 1px 8px;
      border-radius: 999px;
      font-size: 0.72rem;
      font-weight: 600;
      background: #e0e7ff;
      color: #3730a3;
    }
    .clientes-ventas-count {
      font-variant-numeric: tabular-nums;
      font-weight: 600;
    }
  </style>
</head>
<body>
<div class="admin-layout">
  <?php $currentPage = 'clientes'; include '../../includes/sidebar.php'; ?>
  <main class="admin-main">
    <header class="admin-header">
      <h1>Clientes</h1>
      <p class="admin-subtitle">Catálogo de clientes para ventas (boletas, facturas y notas de venta). El documento es único.</p>
    </header>

    <section class="admin-content">
      <div id="clientes-msg" class="admin-message" style="display:none" role="status"></div>

      <div class="admin-panel" id="panel-listado">
        <div class="admin-filters admin-filters--inline-title" data-admin-filters>
          <div class="panel-header admin-filters__header">
            <div class="panel-header__title-row">
              <h2>Listado de clientes</h2>
              <button type="button" class="btn secondary small admin-filters__toggle" aria-expanded="false" aria-controls="cli-filters">
                <i class="fas fa-filter" aria-hidden="true"></i> Filtros
                <span class="admin-filters__badge" hidden>0</span>
              </button>
            </div>
            <button type="button" id="btn-nuevo" class="btn primary"><i class="fas fa-plus" aria-hidden="true"></i> Nuevo cliente</button>
          </div>
          <div class="admin-filters__panel filters-bar" id="cli-filters" hidden>
            <div class="filter-group">
              <label for="f-q">Buscar</label>
              <input type="search" id="f-q" class="filter-input" placeholder="Nombre, DNI/RUC, email o celular...">
            </div>
            <div class="filter-group">
              <label for="f-tipo">Tipo doc.</label>
              <select id="f-tipo" class="filter-input filter-input--sm">
                <option value="">Todos</option>
                <option value="1">DNI</option>
                <option value="6">RUC</option>
                <option value="otro">Otros</option>
              </select>
            </div>
            <div class="filter-group filter-group--actions">
              <button type="button" id="btn-filtrar" class="btn primary small">Aplicar</button>
              <button type="button" id="btn-limpiar" class="btn secondary small">Limpiar</button>
            </div>
          </div>
        </div>
        <div class="admin-table-wrapper">
          <table class="admin-table" id="tabla-clientes">
            <thead>
              <tr>
                <th class="sortable" data-sort="dni_ruc">Documento <span class="sort-icon"></span></th>
                <th class="sortable asc" data-sort="nombres_razon">Nombre / Razón <span class="sort-icon"></span></th>
                <th>Celular</th>
                <th>Email</th>
                <th>Dirección</th>
                <th class="sortable" data-sort="ventas_count">Ventas <span class="sort-icon"></span></th>
                <th class="sortable" data-sort="fecha_registro">Registro <span class="sort-icon"></span></th>
                <th style="text-align:left;">Acciones</th>
              </tr>
            </thead>
            <tbody></tbody>
          </table>
        </div>
        <div id="pagination-container"></div>
      </div>

      <div class="admin-panel" id="panel-form" style="display:none;">
        <div class="panel-header">
          <h2 id="form-title">Nuevo cliente</h2>
        </div>
        <form id="form-cliente" class="panel-form panel-form-wide" autocomplete="off">
          <input type="hidden" name="id_cliente" id="c-id" value="">

          <fieldset class="form-section">
            <legend>Identificación</legend>
            <div class="form-row">
              <div class="form-group">
                <label for="c-tipo">Tipo documento</label>
                <select id="c-tipo" name="tipo_doc">
                  <option value="1">DNI</option>
                  <option value="6">RUC</option>
                  <option value="4">CE</option>
                  <option value="0">Otros</option>
                </select>
              </div>
              <div class="form-group">
                <label for="c-doc">Nº documento *</label>
                <div class="clientes-doc-search">
                  <input type="text" id="c-doc" name="dni_ruc" required maxlength="15" inputmode="numeric" placeholder="DNI u RUC">
                  <button type="button" class="btn secondary" id="btn-consultar-doc" title="Consultar DNI/RUC">
                    <i class="fas fa-search" aria-hidden="true"></i>
                  </button>
                </div>
                <small style="color:#6b7280;font-size:0.75rem;">Use la lupa para DNI (8) o RUC (11).</small>
              </div>
            </div>
            <div class="form-row">
              <div class="form-group">
                <label for="c-razon">Nombre / Razón social *</label>
                <input type="text" id="c-razon" name="nombres_razon" required maxlength="150">
              </div>
            </div>
          </fieldset>

          <fieldset class="form-section">
            <legend>Contacto y dirección</legend>
            <div class="form-row">
              <div class="form-group">
                <label for="c-dir">Dirección frecuente</label>
                <input type="text" id="c-dir" name="direccion_frecuente" maxlength="255" placeholder="Se usa al emitir ventas">
              </div>
            </div>
            <div class="form-row">
              <div class="form-group">
                <label for="c-celular">Celular</label>
                <input type="text" id="c-celular" name="celular" maxlength="20" inputmode="tel">
              </div>
              <div class="form-group">
                <label for="c-email">Email</label>
                <input type="email" id="c-email" name="email" maxlength="100">
              </div>
            </div>
            <p id="c-web-info" style="display:none;margin:0;color:#64748b;font-size:0.85rem;">
              <i class="fas fa-link" aria-hidden="true"></i>
              Vinculado a cuenta web <span id="c-web-id"></span>.
            </p>
          </fieldset>

          <div class="form-actions" style="justify-content: flex-start;">
            <button type="submit" class="btn primary" id="btn-guardar"><i class="fas fa-save"></i> Guardar</button>
            <button type="button" id="btn-cancelar" class="btn secondary">Cancelar</button>
          </div>
        </form>
      </div>
    </section>
  </main>
</div>

<script src="<?= autoVer('js/clientes.js') ?>" defer></script>
</body>
</html>

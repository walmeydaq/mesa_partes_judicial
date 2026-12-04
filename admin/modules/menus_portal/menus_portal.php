<?php
    declare(strict_types=1);
    
require_once __DIR__ . '/../../../includes/security_helper.php';
security_session_start();
    if (!isset($_SESSION['usuario']) || ($_SESSION['usuario']['rol'] ?? '') !== 'admin') {
        header('Location: ../../index.php'); exit;
    }
    require_once __DIR__ . '/../../../core/config_load.php';
    include '../../includes/head_setup.php';
    $usuario = $_SESSION['usuario'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Menús - SISMYPE</title>
</head>
<body>
  <div class="admin-layout">
    
    <?php $currentPage = 'menus_portal'; include '../../includes/sidebar.php'; ?>

    <main class="admin-main">
      <header class="admin-header">
        <h1>Gestión de Menús</h1>
        <p class="admin-subtitle">Administra los enlaces del menú principal y la versión móvil.</p>
      </header>

      <section class="admin-content">
        <div id="msg-message" class="admin-message" style="display:none;"></div>

        <div class="admin-panel" id="panel-listado">
          <div class="admin-filters admin-filters--inline-title" data-admin-filters>
            <div class="panel-header admin-filters__header">
              <div class="panel-header__title-row">
                <h2>Listado de menús</h2>
                <button type="button"
                        class="btn secondary small admin-filters__toggle"
                        aria-expanded="false"
                        aria-controls="mp-filters-panel">
                  <i class="fas fa-filter" aria-hidden="true"></i> Filtros
                  <span class="admin-filters__badge" hidden>0</span>
                </button>
              </div>
              <button type="button" id="btn-nuevo" class="btn primary"><i class="fas fa-plus"></i> Nuevo menú</button>
            </div>
            <div class="admin-filters__panel filters-bar" id="mp-filters-panel" hidden>
              <div class="filter-group">
                <label for="mp-f-estado">Estado</label>
                <select id="mp-f-estado" class="filter-input filter-input--sm">
                  <option value="">Todos</option>
                  <option value="activo" selected>Activo</option>
                  <option value="inactivo">Inactivo</option>
                </select>
              </div>
              <div class="filter-group filter-group--actions">
                <button type="button" id="mp-btn-filtrar" class="btn primary small">Aplicar</button>
                <button type="button" id="mp-btn-limpiar" class="btn secondary small">Limpiar</button>
              </div>
            </div>
          </div>
          
          <div class="admin-table-wrapper">
            <table class="admin-table" id="tabla-menus">
              <thead>
                <tr>
                  <th class="sortable asc" data-sort="orden" style="width: 90px;">Orden <span class="sort-icon"></span></th>
                  <th class="sortable" data-sort="nombre">Nombre Visible <span class="sort-icon"></span></th>
                  <th class="sortable" data-sort="url">URL Destino <span class="sort-icon"></span></th>
                  <th class="sortable" data-sort="seccion">Sección (Active) <span class="sort-icon"></span></th>
                  <th class="sortable" data-sort="estado">Estado <span class="sort-icon"></span></th>
                  <th style="text-align:center;">Acciones</th>
                </tr>
              </thead>
              <tbody>
                  </tbody>
            </table>
          </div>
          <div id="pagination-container"></div>
        </div>

        <div class="admin-panel" id="panel-form-menu" style="display:none;">
          <div class="panel-header">
            <h2 id="form-title">Registrar Menú</h2>
          </div>
          
          <form id="form-menu" class="panel-form">
            <input type="hidden" id="id_menu" name="id_menu">

            <fieldset class="form-section">
              <legend>Datos del menú</legend>
              <div class="form-row">
                <div class="form-group">
                  <label for="nombre">Nombre del Menú *</label>
                  <input type="text" id="nombre" name="nombre" placeholder="Ej: Contacto" required>
                </div>
                <div class="form-group">
                  <label for="url">URL de Destino *</label>
                  <input type="text" id="url" name="url" placeholder="Ej: contacto.php" required>
                </div>
              </div>
              <div class="form-row">
                <div class="form-group">
                  <label for="seccion">Sección ID</label>
                  <input type="text" id="seccion" name="seccion" placeholder="Ej: contacto">
                  <small style="color:#6b7280; font-size:0.75rem;">Coincide con $currentPage.</small>
                </div>
                <div class="form-group">
                  <label for="orden">Orden</label>
                  <input type="number" id="orden" name="orden" value="0">
                </div>
                <div class="form-group">
                  <label for="estado">Estado</label>
                  <select id="estado" name="estado">
                    <option value="activo">Activo</option>
                    <option value="inactivo">Inactivo</option>
                  </select>
                </div>
              </div>
            </fieldset>

            <div class="form-actions" style="justify-content: flex-start;">
                <button type="submit" class="btn primary"><i class="fas fa-save"></i> Guardar</button>
                <button type="button" id="btn-cancelar" class="btn secondary">Cancelar</button>
            </div>
          </form>
        </div>

      </section>
    </main>
  </div>
  <script src="<?= autoVer('js/menus_portal.js') ?>" defer></script>
</body>
</html>

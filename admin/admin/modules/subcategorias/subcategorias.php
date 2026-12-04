<?php
declare(strict_types=1);

require_once __DIR__ . '/../../../includes/security_helper.php';
security_session_start();
if (!isset($_SESSION['usuario']) || ($_SESSION['usuario']['rol'] ?? '') !== 'admin') {
    header('Location: ../../index.php');
    exit;
}
require_once __DIR__ . '/../../../core/config_load.php';
require_once __DIR__ . '/../../includes/media_tile_helper.php';
include '../../includes/head_setup.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Subcategorías - SISMYPE</title>
</head>
<body>
  <div class="admin-layout">
    <?php $currentPage = 'subcategorias'; include '../../includes/sidebar.php'; ?>
    <main class="admin-main">
      <header class="admin-header">
        <h1>Subcategorías</h1>
        <p class="admin-subtitle">Gestiona las subdivisiones de tus categorías.</p>
      </header>

      <section class="admin-content">
        <div id="subcat-message" class="admin-message" style="display:none;"></div>

        <div class="admin-panel" id="panel-listado">
          <div class="admin-filters admin-filters--inline-title" data-admin-filters>
            <div class="panel-header admin-filters__header">
              <div class="panel-header__title-row">
                <h2>Listado de subcategorías</h2>
                <button type="button" class="btn secondary small admin-filters__toggle" aria-expanded="false" aria-controls="subcat-filters-panel">
                  <i class="fas fa-filter" aria-hidden="true"></i> Filtros
                  <span class="admin-filters__badge" hidden>0</span>
                </button>
              </div>
              <button type="button" id="btn-nueva-subcategoria" class="btn primary"><i class="fas fa-plus" aria-hidden="true"></i> Nueva subcategoría</button>
            </div>
            <div class="admin-filters__panel filters-bar" id="subcat-filters-panel" hidden>
              <div class="filter-group">
                <label for="subcat-f-q">Buscar</label>
                <input type="search" id="subcat-f-q" class="filter-input" placeholder="Nombre...">
              </div>
              <div class="filter-group">
                <label for="subcat-f-categoria">Categoría</label>
                <select id="subcat-f-categoria" class="filter-input filter-input--sm">
                  <option value="">Todas</option>
                </select>
              </div>
              <div class="filter-group">
                <label for="subcat-f-estado">Estado</label>
                <select id="subcat-f-estado" class="filter-input filter-input--sm">
                  <option value="">Todos</option>
                  <option value="activo">Activo</option>
                  <option value="inactivo">Inactivo</option>
                </select>
              </div>
              <div class="filter-group filter-group--actions">
                <button type="button" id="subcat-btn-filtrar" class="btn primary small">Aplicar</button>
                <button type="button" id="subcat-btn-limpiar" class="btn secondary small">Limpiar</button>
              </div>
            </div>
          </div>

          <div class="admin-table-wrapper">
            <table class="admin-table" id="tabla-subcategorias">
              <thead>
                <tr>
                  <th class="sortable" data-sort="id_subcategoria">ID <span class="sort-icon"></span></th>
                  <th>Imagen</th>
                  <th class="sortable" data-sort="nombre">Nombre <span class="sort-icon"></span></th>
                  <th class="sortable" data-sort="categoria_nombre">Categoría <span class="sort-icon"></span></th>
                  <th class="sortable asc" data-sort="orden">Orden <span class="sort-icon"></span></th>
                  <th class="sortable" data-sort="estado">Estado <span class="sort-icon"></span></th>
                  <th>Acciones</th>
                </tr>
              </thead>
              <tbody></tbody>
            </table>
          </div>
          <div id="pagination-container"></div>
        </div>

        <div class="admin-panel" id="panel-form-subcategoria" style="display:none; margin-top:20px;">
          <div class="panel-header">
            <h2 id="subcat-form-title">Registrar subcategoría</h2>
          </div>
          <form id="form-subcategoria" class="panel-form" enctype="multipart/form-data">
            <input type="hidden" id="subcat-id" name="id_subcategoria">

            <fieldset class="form-section">
              <legend>Datos generales</legend>
              <div class="form-row">
                <div class="form-group">
                  <label for="subcat-id-categoria">Categoría principal *</label>
                  <select id="subcat-id-categoria" name="id_categoria" required></select>
                </div>
                <div class="form-group">
                  <label for="subcat-nombre">Nombre *</label>
                  <input type="text" id="subcat-nombre" name="nombre" required>
                </div>
              </div>
              <div class="form-row">
                <div class="form-group">
                  <label for="subcat-descripcion">Descripción</label>
                  <input type="text" id="subcat-descripcion" name="descripcion">
                </div>
              </div>
              <div class="form-row" id="subcat-slug-wrap" style="display:none;">
                <div class="form-group">
                  <label for="subcat-slug">Slug URL</label>
                  <input type="text" id="subcat-slug" name="slug" placeholder="slug-de-subcategoria">
                </div>
              </div>
            </fieldset>

            <fieldset class="form-section">
              <legend>Configuración</legend>
              <div class="form-row">
                <div class="form-group">
                  <label for="subcat-orden">Orden</label>
                  <input type="number" id="subcat-orden" name="orden" value="0">
                </div>
                <div class="form-group">
                  <label for="subcat-estado">Estado *</label>
                  <select id="subcat-estado" name="estado" required>
                    <option value="activo">Activo</option>
                    <option value="inactivo">Inactivo</option>
                  </select>
                </div>
              </div>
            </fieldset>

            <fieldset class="form-section">
              <legend>Imagen</legend>
              <?php admin_media_tile([
                'id' => 'subcat-imagen',
                'name' => 'imagen',
                'label' => 'Imagen (opcional)',
                'hint' => 'Formatos: JPG, PNG, WEBP.',
                'wrapper_id' => 'subcat-imagen-media',
              ]); ?>
            </fieldset>

            <div class="form-actions" style="justify-content:flex-start;">
              <button type="submit" class="btn primary"><i class="fas fa-save" aria-hidden="true"></i> Guardar</button>
              <button type="button" id="btn-subcat-cancelar" class="btn secondary">Cancelar</button>
            </div>
          </form>
        </div>
      </section>
    </main>
  </div>
  <script src="<?= autoVer('js/subcategorias.js') ?>" defer></script>
</body>
</html>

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
  <title>Categorías - SISMYPE</title>
</head>
<body>
  <div class="admin-layout">
    <?php $currentPage = 'categorias'; include '../../includes/sidebar.php'; ?>
    <main class="admin-main">
      <header class="admin-header">
        <h1>Categorías</h1>
        <p class="admin-subtitle">Crea, edita y desactiva categorías para organizar el catálogo.</p>
      </header>

      <section class="admin-content">
        <div id="cat-message" class="admin-message" style="display:none;"></div>

        <div class="admin-panel" id="panel-listado">
          <div class="admin-filters admin-filters--inline-title" data-admin-filters>
            <div class="panel-header admin-filters__header">
              <div class="panel-header__title-row">
                <h2>Listado de categorías</h2>
                <button type="button" class="btn secondary small admin-filters__toggle" aria-expanded="false" aria-controls="cat-filters-panel">
                  <i class="fas fa-filter" aria-hidden="true"></i> Filtros
                  <span class="admin-filters__badge" hidden>0</span>
                </button>
              </div>
              <button type="button" id="btn-nueva-categoria" class="btn primary"><i class="fas fa-plus" aria-hidden="true"></i> Nueva categoría</button>
            </div>
            <div class="admin-filters__panel filters-bar" id="cat-filters-panel" hidden>
              <div class="filter-group">
                <label for="cat-f-q">Buscar</label>
                <input type="search" id="cat-f-q" class="filter-input" placeholder="Nombre o descripción...">
              </div>
              <div class="filter-group">
                <label for="cat-f-estado">Estado</label>
                <select id="cat-f-estado" class="filter-input filter-input--sm">
                  <option value="">Todos</option>
                  <option value="activo">Activo</option>
                  <option value="inactivo">Inactivo</option>
                </select>
              </div>
              <div class="filter-group filter-group--actions">
                <button type="button" id="cat-btn-filtrar" class="btn primary small">Aplicar</button>
                <button type="button" id="cat-btn-limpiar" class="btn secondary small">Limpiar</button>
              </div>
            </div>
          </div>

          <div class="admin-table-wrapper">
            <table class="admin-table" id="tabla-categorias">
              <thead>
                <tr>
                  <th class="sortable" data-sort="id_categoria">ID <span class="sort-icon"></span></th>
                  <th>Imagen</th>
                  <th class="sortable asc" data-sort="orden">Orden <span class="sort-icon"></span></th>
                  <th class="sortable" data-sort="nombre">Nombre <span class="sort-icon"></span></th>
                  <th class="sortable" data-sort="descripcion">Descripción <span class="sort-icon"></span></th>
                  <th class="sortable" data-sort="destacado">Destacado <span class="sort-icon"></span></th>
                  <th class="sortable" data-sort="estado">Estado <span class="sort-icon"></span></th>
                  <th class="sortable" data-sort="fecha_creacion">Creación <span class="sort-icon"></span></th>
                  <th>Acciones</th>
                </tr>
              </thead>
              <tbody></tbody>
            </table>
          </div>
          <div id="pagination-container"></div>
        </div>

        <div class="admin-panel" id="panel-form-categoria" style="display:none; margin-top:20px;">
          <div class="panel-header">
            <h2 id="cat-form-title">Registrar categoría</h2>
          </div>
          <form id="form-categoria" class="panel-form" enctype="multipart/form-data">
            <input type="hidden" id="cat-id" name="id_categoria">

            <fieldset class="form-section">
              <legend>Datos generales</legend>
              <div class="form-row">
                <div class="form-group">
                  <label for="cat-nombre">Nombre *</label>
                  <input type="text" id="cat-nombre" name="nombre" required>
                </div>
                <div class="form-group">
                  <label for="cat-descripcion">Descripción</label>
                  <input type="text" id="cat-descripcion" name="descripcion">
                </div>
              </div>
              <div class="form-row" id="cat-slug-wrap" style="display:none;">
                <div class="form-group">
                  <label for="cat-slug">Slug URL</label>
                  <input type="text" id="cat-slug" name="slug" placeholder="slug-de-categoria">
                </div>
              </div>
            </fieldset>

            <fieldset class="form-section">
              <legend>Configuración</legend>
              <div class="form-row">
                <div class="form-group">
                  <label for="cat-orden">Nº Orden</label>
                  <input type="number" id="cat-orden" name="orden" value="0" required>
                </div>
                <div class="form-group">
                  <label for="cat-destacado">¿Destacado?</label>
                  <select id="cat-destacado" name="destacado">
                    <option value="0">No</option>
                    <option value="1">Sí, destacar</option>
                  </select>
                </div>
                <div class="form-group">
                  <label for="cat-estado">Estado</label>
                  <select id="cat-estado" name="estado" required>
                    <option value="activo">Activo</option>
                    <option value="inactivo">Inactivo</option>
                  </select>
                </div>
              </div>
            </fieldset>

            <fieldset class="form-section">
              <legend>Imagen</legend>
              <?php admin_media_tile([
                'id' => 'cat-imagen',
                'name' => 'imagen',
                'label' => 'Imagen (opcional)',
                'hint' => 'Formatos: JPG, PNG, WEBP.',
                'wrapper_id' => 'cat-imagen-media',
              ]); ?>
            </fieldset>

            <div class="form-actions" style="justify-content:flex-start;">
              <button type="submit" class="btn primary"><i class="fas fa-save" aria-hidden="true"></i> Guardar</button>
              <button type="button" id="btn-cat-cancelar" class="btn secondary">Cancelar</button>
            </div>
          </form>
        </div>
      </section>
    </main>
  </div>
  <script src="<?= autoVer('js/categorias.js') ?>" defer></script>
</body>
</html>

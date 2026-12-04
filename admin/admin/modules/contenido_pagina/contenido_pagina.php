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
  <title>Contenido Páginas</title>
</head>
<body>
<div class="admin-layout">
  <?php $currentPage = 'contenido_pagina'; include '../../includes/sidebar.php'; ?>
  <main class="admin-main">
    <header class="admin-header">
      <h1>Contenido de Páginas</h1>
      <p class="admin-subtitle">Gestión de páginas estáticas: Conoce Chincha, comunidad y más. La sección agrupa el menú público (ej. conoce_chincha).</p>
    </header>

    <section class="admin-content">
      <div id="cont-msg" class="admin-message" style="display:none" role="status"></div>

      <div class="admin-panel" id="panel-listado">
        <div class="admin-filters admin-filters--inline-title" data-admin-filters>
          <div class="panel-header admin-filters__header">
            <div class="panel-header__title-row">
              <h2>Listado de páginas</h2>
              <button type="button" class="btn secondary small admin-filters__toggle" aria-expanded="false" aria-controls="cont-filters">
                <i class="fas fa-filter" aria-hidden="true"></i> Filtros
                <span class="admin-filters__badge" hidden>0</span>
              </button>
            </div>
            <button type="button" id="btn-nuevo-cont" class="btn primary"><i class="fas fa-plus" aria-hidden="true"></i> Nueva página</button>
          </div>
          <div class="admin-filters__panel filters-bar" id="cont-filters" hidden>
            <div class="filter-group">
              <label for="cont-busqueda">Buscar</label>
              <input type="search" id="cont-busqueda" class="filter-input" placeholder="Slug, título o sección...">
            </div>
            <div class="filter-group">
              <label for="cont-f-seccion">Sección</label>
              <input type="text" id="cont-f-seccion" class="filter-input filter-input--sm" list="cont-secciones" placeholder="conoce_chincha">
              <datalist id="cont-secciones">
                <option value="conoce_chincha"></option>
                <option value="comunidad"></option>
              </datalist>
            </div>
            <div class="filter-group">
              <label for="cont-f-estado">Estado</label>
              <select id="cont-f-estado" class="filter-input filter-input--sm">
                <option value="">Todos</option>
                <option value="activo">Activo</option>
                <option value="inactivo">Inactivo</option>
              </select>
            </div>
            <div class="filter-group filter-group--actions">
              <button type="button" id="cont-btn-filtrar" class="btn primary small">Aplicar</button>
              <button type="button" id="cont-btn-limpiar" class="btn secondary small">Limpiar</button>
            </div>
          </div>
        </div>
        <div class="admin-table-wrapper">
          <table class="admin-table" id="tabla-cont">
            <thead>
              <tr>
                <th>Imagen</th>
                <th class="sortable" data-sort="seccion">Sección <span class="sort-icon"></span></th>
                <th class="sortable" data-sort="slug">Slug <span class="sort-icon"></span></th>
                <th class="sortable" data-sort="titulo">Título <span class="sort-icon"></span></th>
                <th class="sortable asc" data-sort="orden">Orden <span class="sort-icon"></span></th>
                <th class="sortable" data-sort="estado">Estado <span class="sort-icon"></span></th>
                <th class="sortable" data-sort="fecha_actualizacion">Actualización <span class="sort-icon"></span></th>
                <th style="text-align:left;">Acciones</th>
              </tr>
            </thead>
            <tbody></tbody>
          </table>
        </div>
        <div id="pagination-container"></div>
      </div>

      <div class="admin-panel" id="panel-form-cont" style="display:none;">
        <div class="panel-header">
          <h2 id="cont-form-title">Registrar página</h2>
        </div>
        <form id="form-cont" class="panel-form panel-form-wide" enctype="multipart/form-data">
          <input type="hidden" name="id_contenido" id="c-id">

          <fieldset class="form-section">
            <legend>Datos de la página</legend>
            <div class="form-grid-3">
              <div class="form-group">
                <label for="c-seccion">Sección *</label>
                <input name="seccion" id="c-seccion" required maxlength="80" list="cont-secciones-form" placeholder="conoce_chincha">
                <datalist id="cont-secciones-form">
                  <option value="conoce_chincha"></option>
                  <option value="comunidad"></option>
                </datalist>
                <small class="form-hint">Agrupa páginas en el menú público (ej. /conoce_chincha).</small>
              </div>
              <div class="form-group">
                <label for="c-slug">Slug *</label>
                <input name="slug" id="c-slug" required maxlength="80" placeholder="origenes_chincha">
              </div>
              <div class="form-group">
                <label for="c-titulo">Título *</label>
                <input name="titulo" id="c-titulo" required maxlength="200">
              </div>
              <div class="form-group">
                <label for="c-orden">Orden</label>
                <input type="number" name="orden" id="c-orden" value="0" min="0" step="1">
              </div>
              <div class="form-group">
                <label for="c-estado">Estado</label>
                <select name="estado" id="c-estado">
                  <option value="activo">Activo</option>
                  <option value="inactivo">Inactivo</option>
                </select>
              </div>
              <div class="form-group span-full">
                <label for="c-html">Contenido HTML</label>
                <textarea name="contenido_html" id="c-html" rows="14" placeholder="Escribe el HTML de la página..."></textarea>
                <small class="form-hint">Ocupa todo el ancho del bloque. Puedes usar etiquetas HTML válidas.</small>
              </div>
            </div>
          </fieldset>

          <fieldset class="form-section" id="c-seccion-galeria">
            <legend>Galería de fotos</legend>
            <p class="form-hint" id="c-galeria-hint">Guarda la página primero para subir fotos ilimitadas (JPG, PNG o WebP → WebP).</p>
            <div id="c-galeria-panel" hidden>
              <div class="admin-galeria" id="c-galeria-wrap">
                <div id="c-galeria-grid" class="admin-galeria__items"></div>
                <button type="button" class="admin-galeria__add" id="c-galeria-add" title="Agregar fotos" aria-label="Agregar fotos">
                  <span class="admin-media-tile__plus" aria-hidden="true"><i class="fas fa-plus"></i></span>
                </button>
              </div>
              <input type="file" id="c-galeria-files" accept="image/jpeg,image/png,image/webp" multiple hidden>
            </div>
          </fieldset>

          <fieldset class="form-section">
            <legend>SEO</legend>
            <div class="form-grid-2">
              <div class="form-group">
                <label for="c-meta-titulo">Meta título</label>
                <input name="meta_titulo" id="c-meta-titulo" maxlength="200">
              </div>
              <div class="form-group">
                <label for="c-meta-desc">Meta descripción</label>
                <input name="meta_descripcion" id="c-meta-desc" maxlength="300">
              </div>
            </div>
          </fieldset>

          <div class="form-actions" style="justify-content: flex-start;">
            <button type="submit" class="btn primary"><i class="fas fa-save"></i> Guardar</button>
            <button type="button" id="btn-cancel-cont" class="btn secondary">Cancelar</button>
          </div>
        </form>
      </div>
    </section>
  </main>
</div>

<script src="<?= autoVer('js/contenido_pagina.js') ?>" defer></script>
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
  .cont-thumb {
    width: 44px;
    height: 44px;
    object-fit: cover;
    border-radius: 6px;
    background: #f3f4f6;
  }
  .cont-thumb--empty {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    color: #9ca3af;
    font-size: 0.7rem;
    border: 1px dashed #d1d5db;
  }
</style>
</body>
</html>

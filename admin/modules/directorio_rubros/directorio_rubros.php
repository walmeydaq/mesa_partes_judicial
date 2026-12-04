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
  <title>Rubros Directorio</title>
  <style>
    .rubros-tabs { display:flex; gap:6px; margin-bottom:-16px; flex-wrap:wrap; }
    .rubros-tab { background:#fff; border:1px solid #e2e8f0; border-radius:8px; padding:8px 14px; cursor:pointer; font-weight:600; color:#475569; }
    .rubros-tab.active { background:var(--admin-primary,#B9984B); color:#fff; border-color:var(--admin-primary,#B9984B); }
    .rubros-tab-panel { display:none; }
    .rubros-tab-panel.active { display:block; }
  </style>
</head>
<body>
  <div class="admin-layout">
    <?php $currentPage = 'directorio_rubros'; include '../../includes/sidebar.php'; ?>
    <main class="admin-main">
      <header class="admin-header">
        <h1>Rubros del Directorio</h1>
        <p class="admin-subtitle">Grupos de rubros para la portada y rubros individuales del directorio.</p>
      </header>

      <section class="admin-content">
        <div id="rubro-message" class="admin-message" style="display:none;"></div>

        <nav class="rubros-tabs" role="tablist" aria-label="Rubros y grupos">
          <button type="button" class="rubros-tab active" data-tab="grupos" role="tab" aria-selected="true">Grupos de rubros</button>
          <button type="button" class="rubros-tab" data-tab="rubros" role="tab" aria-selected="false">Rubros</button>
        </nav>

        <div class="rubros-tab-panel active" id="tab-panel-grupos" role="tabpanel">
          <div class="admin-panel" id="panel-listado-grupos">
            <div class="admin-filters admin-filters--inline-title" data-admin-filters>
              <div class="panel-header admin-filters__header">
                <div class="panel-header__title-row">
                  <h2>Listado de grupos</h2>
                  <button type="button" class="btn secondary small admin-filters__toggle" aria-expanded="false" aria-controls="grupo-filters">
                    <i class="fas fa-filter" aria-hidden="true"></i> Filtros
                    <span class="admin-filters__badge" hidden>0</span>
                  </button>
                </div>
                <button type="button" id="btn-nuevo-grupo" class="btn primary"><i class="fas fa-plus" aria-hidden="true"></i> Nuevo grupo</button>
              </div>

              <div class="admin-filters__panel filters-bar" id="grupo-filters" hidden>
                <div class="filter-group">
                  <label for="grupo-filtro-q">Buscar</label>
                  <input type="search" id="grupo-filtro-q" class="filter-input" placeholder="Nombre o slug..." autocomplete="off">
                </div>
                <div class="filter-group">
                  <label for="grupo-filtro-estado">Estado</label>
                  <select id="grupo-filtro-estado" class="filter-input">
                    <option value="">Todos</option>
                    <option value="activo">Activo</option>
                    <option value="inactivo">Inactivo</option>
                  </select>
                </div>
                <div class="filter-group filter-group--actions">
                  <button type="button" id="grupo-btn-filtrar" class="btn primary small">Aplicar</button>
                  <button type="button" id="grupo-btn-limpiar" class="btn secondary small">Limpiar</button>
                </div>
              </div>
            </div>

            <div class="admin-table-wrapper">
              <table class="admin-table" id="tabla-grupos">
                <thead>
                  <tr>
                    <th class="sortable" data-sort="id_grupo">ID <span class="sort-icon"></span></th>
                    <th>Icono</th>
                    <th class="sortable asc" data-sort="orden">Orden <span class="sort-icon"></span></th>
                    <th class="sortable" data-sort="nombre">Nombre <span class="sort-icon"></span></th>
                    <th class="sortable" data-sort="slug">Slug <span class="sort-icon"></span></th>
                    <th class="sortable" data-sort="total_rubros" title="Rubros asignados al grupo">Rubros <span class="sort-icon"></span></th>
                    <th class="sortable" data-sort="estado">Estado <span class="sort-icon"></span></th>
                    <th class="sortable" data-sort="mostrar_portada" title="Chip en portada">Portada <span class="sort-icon"></span></th>
                    <th>Acciones</th>
                  </tr>
                </thead>
                <tbody></tbody>
              </table>
            </div>
            <div id="pagination-container-grupos"></div>
          </div>

          <div class="admin-panel" id="panel-form-grupo" style="display:none; margin-top:20px;">
            <h2 id="grupo-form-title">Registrar grupo</h2>
            <form id="form-grupo" class="panel-form">
              <input type="hidden" id="grupo-id" name="id_grupo">

              <div class="form-row">
                <div class="form-group">
                  <label for="grupo-nombre">Nombre *</label>
                  <input type="text" id="grupo-nombre" name="nombre" required maxlength="80">
                </div>
              </div>

              <div class="form-row" id="grupo-slug-wrap" style="display:none;">
                <div class="form-group">
                  <label for="grupo-slug">Slug URL</label>
                  <input type="text" id="grupo-slug" name="slug" placeholder="slug-del-grupo" maxlength="80" pattern="[a-z0-9\-]+">
                  <small style="color:#6b7280;">Solo minúsculas, números y guiones.</small>
                </div>
              </div>

              <div class="form-row">
                <div class="form-group">
                  <label for="grupo-icono">Icono Font Awesome</label>
                  <div class="admin-icon-field">
                    <div class="admin-icon-field__preview" aria-hidden="true">
                      <i id="grupo-icono-preview" class="fa-solid fa-layer-group"></i>
                    </div>
                    <input type="text" id="grupo-icono" name="icono" value="fa-layer-group" placeholder="fa-utensils" maxlength="60">
                    <button type="button" id="btn-grupo-icono-picker" class="btn secondary">Seleccionar icono</button>
                  </div>
                  <small class="form-hint">Busca por nombre (ej. utensils, car, store) o escribe la clase <code>fa-nombre</code>.</small>
                </div>
              </div>

              <div class="form-row">
                <div class="form-group">
                  <label for="grupo-orden">Nº Orden</label>
                  <input type="number" id="grupo-orden" name="orden" value="0" required>
                </div>
                <div class="form-group">
                  <label for="grupo-estado">Estado</label>
                  <select id="grupo-estado" name="estado" required>
                    <option value="activo">Activo</option>
                    <option value="inactivo">Inactivo</option>
                  </select>
                </div>
              </div>

              <div class="form-row">
                <div class="form-group">
                  <label class="form-check" style="display:flex;align-items:center;gap:8px;margin-top:8px;cursor:pointer;">
                    <input type="checkbox" id="grupo-mostrar-portada" name="mostrar_portada" value="1" checked>
                    <span>Mostrar chip en la portada (debajo del buscador)</span>
                  </label>
                </div>
              </div>

              <div class="form-actions">
                <button type="submit" class="btn primary">Guardar</button>
                <button type="button" id="btn-grupo-cancelar" class="btn secondary">Cancelar</button>
              </div>
            </form>
          </div>
        </div>

        <div class="rubros-tab-panel" id="tab-panel-rubros" role="tabpanel">
          <div class="admin-panel" id="panel-listado">
            <div class="admin-filters admin-filters--inline-title" data-admin-filters>
              <div class="panel-header admin-filters__header">
                <div class="panel-header__title-row">
                  <h2>Listado de rubros</h2>
                  <button type="button" class="btn secondary small admin-filters__toggle" aria-expanded="false" aria-controls="rubro-filters">
                    <i class="fas fa-filter" aria-hidden="true"></i> Filtros
                    <span class="admin-filters__badge" hidden>0</span>
                  </button>
                </div>
                <button type="button" id="btn-nuevo-rubro" class="btn primary"><i class="fas fa-plus" aria-hidden="true"></i> Nuevo rubro</button>
              </div>

              <div class="admin-filters__panel filters-bar" id="rubro-filters" hidden>
                <div class="filter-group">
                  <label for="rubro-filtro-q">Buscar</label>
                  <input type="search" id="rubro-filtro-q" class="filter-input" placeholder="Nombre o slug..." autocomplete="off">
                </div>
                <div class="filter-group">
                  <label for="rubro-filtro-estado">Estado</label>
                  <select id="rubro-filtro-estado" class="filter-input">
                    <option value="">Todos</option>
                    <option value="activo">Activo</option>
                    <option value="inactivo">Inactivo</option>
                  </select>
                </div>
                <div class="filter-group filter-group--actions">
                  <button type="button" id="rubro-btn-filtrar" class="btn primary small">Aplicar</button>
                  <button type="button" id="rubro-btn-limpiar" class="btn secondary small">Limpiar</button>
                </div>
              </div>
            </div>

            <div class="admin-table-wrapper">
              <table class="admin-table" id="tabla-rubros">
                <thead>
                  <tr>
                    <th class="sortable" data-sort="id_rubro">ID <span class="sort-icon"></span></th>
                    <th>Icono</th>
                    <th class="sortable asc" data-sort="orden">Orden <span class="sort-icon"></span></th>
                    <th class="sortable" data-sort="nombre">Nombre <span class="sort-icon"></span></th>
                    <th class="sortable" data-sort="slug">Slug <span class="sort-icon"></span></th>
                    <th class="sortable" data-sort="grupo_nombre">Grupo <span class="sort-icon"></span></th>
                    <th class="sortable" data-sort="total_afiliados" title="Afiliados asignados al rubro">Afiliados <span class="sort-icon"></span></th>
                    <th class="sortable" data-sort="estado">Estado <span class="sort-icon"></span></th>
                    <th>Acciones</th>
                  </tr>
                </thead>
                <tbody></tbody>
              </table>
            </div>
            <div id="pagination-container"></div>
          </div>

          <div class="admin-panel" id="panel-form-rubro" style="display:none; margin-top:20px;">
            <h2 id="rubro-form-title">Registrar rubro</h2>
            <form id="form-rubro" class="panel-form">
              <input type="hidden" id="rubro-id" name="id_rubro">

              <div class="form-row">
                <div class="form-group">
                  <label for="rubro-nombre">Nombre *</label>
                  <input type="text" id="rubro-nombre" name="nombre" required maxlength="80">
                </div>
                <div class="form-group">
                  <label for="rubro-id-grupo">Grupo *</label>
                  <select id="rubro-id-grupo" name="id_grupo" required>
                    <option value="">Seleccione grupo...</option>
                  </select>
                </div>
              </div>

              <div class="form-row" id="rubro-slug-wrap" style="display:none;">
                <div class="form-group">
                  <label for="rubro-slug">Slug URL</label>
                  <input type="text" id="rubro-slug" name="slug" placeholder="slug-del-rubro" maxlength="80" pattern="[a-z0-9\-]+">
                  <small style="color:#6b7280;">Solo minúsculas, números y guiones.</small>
                </div>
              </div>

              <div class="form-row">
                <div class="form-group">
                  <label for="rubro-icono">Icono Font Awesome</label>
                  <div class="admin-icon-field">
                    <div class="admin-icon-field__preview" aria-hidden="true">
                      <i id="rubro-icono-preview" class="fa-solid fa-store"></i>
                    </div>
                    <input type="text" id="rubro-icono" name="icono" value="fa-store" placeholder="fa-store" maxlength="60">
                    <button type="button" id="btn-rubro-icono-picker" class="btn secondary">Seleccionar icono</button>
                  </div>
                  <small class="form-hint">Busca por nombre (ej. burger, stethoscope, car) o escribe la clase <code>fa-nombre</code>.</small>
                </div>
              </div>

              <div class="form-row">
                <div class="form-group">
                  <label for="rubro-orden">Nº Orden</label>
                  <input type="number" id="rubro-orden" name="orden" value="0" required>
                </div>
                <div class="form-group">
                  <label for="rubro-estado">Estado</label>
                  <select id="rubro-estado" name="estado" required>
                    <option value="activo">Activo</option>
                    <option value="inactivo">Inactivo</option>
                  </select>
                </div>
              </div>

              <div class="form-actions">
                <button type="submit" class="btn primary">Guardar</button>
                <button type="button" id="btn-rubro-cancelar" class="btn secondary">Cancelar</button>
              </div>
            </form>
          </div>
        </div>
      </section>
    </main>
  </div>
  <script src="<?= autoVer('../../js/admin_icon_picker.js') ?>"></script>
  <script src="<?= autoVer('js/rubros.js') ?>" defer></script>
</body>
</html>

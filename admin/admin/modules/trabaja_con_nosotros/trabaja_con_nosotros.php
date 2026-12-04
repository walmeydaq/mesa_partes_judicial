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
  <title>Trabaja con nosotros</title>
  <style>
    .tcn-tab { background:#fff; border:1px solid #e2e8f0; border-radius:8px; padding:8px 14px; cursor:pointer; font-weight:600; color:#475569; }
    .tcn-tab.active { background:var(--admin-primary,#B9984B); color:#fff; border-color:var(--admin-primary,#B9984B); }
  </style>
</head>
<body>
<div class="admin-layout">
  <?php $currentPage = 'trabaja_con_nosotros'; include '../../includes/sidebar.php'; ?>
  <main class="admin-main">
    <header class="admin-header">
      <h1>Trabaja con nosotros</h1>
      <p class="admin-subtitle">Puestos vigentes del portal y postulaciones con CV (calificación solo admin).</p>
    </header>

    <section class="admin-content">
      <div id="tcn-msg" class="admin-message" style="display:none;" role="status"></div>

      <div class="admin-tabs" style="display:flex; gap:6px; margin-bottom:-16px; flex-wrap:wrap;">
        <button type="button" class="tcn-tab active" id="tcn-tab-postulaciones" data-tcn-tab="postulaciones">Postulantes</button>
        <button type="button" class="tcn-tab" id="tcn-tab-puestos" data-tcn-tab="puestos">Puestos</button>
      </div>

      <!-- ========== POSTULACIONES ========== -->
      <div id="tcn-panel-postulaciones">
        <div class="admin-panel" id="tcn-list-post">
          <div class="admin-filters admin-filters--inline-title" data-admin-filters>
            <div class="panel-header admin-filters__header">
              <div class="panel-header__title-row">
                <h2>Postulantes</h2>
                <button type="button" class="btn secondary small admin-filters__toggle" aria-expanded="false" aria-controls="tcn-filters-post">
                  <i class="fas fa-filter"></i> Filtros
                </button>
              </div>
              <button type="button" id="tcn-btn-refresh-post" class="btn secondary small" title="Actualizar"><i class="fas fa-rotate"></i></button>
            </div>
            <div class="admin-filters__panel filters-bar" id="tcn-filters-post" hidden>
              <div class="filter-group">
                <label for="tcn-f-q">Búsqueda</label>
                <input type="text" id="tcn-f-q" class="filter-input filter-input--md" placeholder="Nombre, DNI o email…">
              </div>
              <div class="filter-group">
                <label for="tcn-f-puesto">Puesto</label>
                <select id="tcn-f-puesto" class="filter-input"><option value="">Todos</option></select>
              </div>
              <div class="filter-group">
                <label for="tcn-f-estado">Estado revisión</label>
                <select id="tcn-f-estado" class="filter-input">
                  <option value="">Todos</option>
                  <option value="nuevo">Nuevo</option>
                  <option value="revisado">Revisado</option>
                  <option value="interesante">Interesante</option>
                  <option value="descartado">Descartado</option>
                </select>
              </div>
              <div class="filter-group">
                <label for="tcn-f-desde">Desde</label>
                <input type="date" id="tcn-f-desde" class="filter-input">
              </div>
              <div class="filter-group">
                <label for="tcn-f-hasta">Hasta</label>
                <input type="date" id="tcn-f-hasta" class="filter-input">
              </div>
              <div class="filter-group filter-actions">
                <button type="button" id="tcn-btn-filtrar-post" class="btn primary small" data-filters-apply>Aplicar</button>
                <button type="button" id="tcn-btn-limpiar-post" class="btn secondary small">Limpiar</button>
              </div>
            </div>
          </div>
          <div class="admin-table-wrapper">
            <table class="admin-table" id="tcn-tabla-post">
              <thead>
                <tr>
                  <th class="sortable desc" data-sort="fecha_registro">Fecha <span class="sort-icon"></span></th>
                  <th class="sortable" data-sort="nombres">Postulante <span class="sort-icon"></span></th>
                  <th class="sortable" data-sort="dni">DNI <span class="sort-icon"></span></th>
                  <th>Puestos</th>
                  <th class="sortable" data-sort="estado_revision">Estado <span class="sort-icon"></span></th>
                  <th>Nota</th>
                  <th>Acciones</th>
                </tr>
              </thead>
              <tbody></tbody>
            </table>
          </div>
          <div id="tcn-pagination-post"></div>
        </div>

        <div class="admin-panel" id="tcn-form-post" style="display:none; margin-top:20px;">
          <div class="panel-header">
            <h2>Detalle de postulación</h2>
            <button type="button" id="tcn-btn-volver-post" class="btn secondary small"><i class="fas fa-arrow-left"></i> Volver</button>
          </div>
          <form id="form-tcn-post" class="panel-form panel-form-wide">
            <input type="hidden" name="id_postulacion" id="tcn-post-id" value="0">

            <fieldset class="form-section">
              <legend>Datos del postulante</legend>
              <div class="form-grid-3">
                <div class="form-group"><label>Nombres</label><input type="text" id="tcn-post-nombres" readonly></div>
                <div class="form-group"><label>Apellidos</label><input type="text" id="tcn-post-apellidos" readonly></div>
                <div class="form-group"><label>DNI</label><input type="text" id="tcn-post-dni" readonly></div>
                <div class="form-group"><label>Email</label><input type="text" id="tcn-post-email" readonly></div>
                <div class="form-group"><label>Teléfono</label><input type="text" id="tcn-post-telefono" readonly></div>
                <div class="form-group"><label>Fecha</label><input type="text" id="tcn-post-fecha" readonly></div>
                <div class="form-group span-3">
                  <label>Mensaje</label>
                  <textarea id="tcn-post-mensaje" rows="3" readonly></textarea>
                </div>
                <div class="form-group span-3">
                  <label>Currículum</label>
                  <div>
                    <a href="#" id="tcn-post-cv-link" class="btn secondary small" target="_blank" rel="noopener">
                      <i class="fas fa-file-pdf"></i> Ver / descargar CV
                    </a>
                    <span id="tcn-post-cv-nombre" style="margin-left:8px;color:#666;"></span>
                  </div>
                </div>
              </div>
            </fieldset>

            <fieldset class="form-section">
              <legend>Puestos de la postulación</legend>
              <div class="form-group">
                <label>Selecciona uno o varios puestos</label>
                <div id="tcn-post-puestos" class="tcn-checkboxes" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:8px;"></div>
              </div>
            </fieldset>

            <fieldset class="form-section">
              <legend>Calificación (solo administrador)</legend>
              <div class="form-grid-3">
                <div class="form-group">
                  <label for="tcn-post-estado">Estado de revisión</label>
                  <select name="estado_revision" id="tcn-post-estado">
                    <option value="nuevo">Nuevo</option>
                    <option value="revisado">Revisado</option>
                    <option value="interesante">Interesante</option>
                    <option value="descartado">Descartado</option>
                  </select>
                </div>
                <div class="form-group span-2">
                  <label for="tcn-post-nota">Nota</label>
                  <input type="text" name="nota" id="tcn-post-nota" maxlength="255" placeholder="Ej. 16/20 o resumen corto">
                </div>
                <div class="form-group span-3">
                  <label for="tcn-post-obs">Observación</label>
                  <textarea name="observacion" id="tcn-post-obs" rows="4" placeholder="Observaciones internas de la evaluación"></textarea>
                </div>
              </div>
            </fieldset>

            <div class="form-actions">
              <button type="submit" class="btn primary"><i class="fas fa-save"></i> Guardar evaluación</button>
            </div>
          </form>
        </div>
      </div>

      <!-- ========== PUESTOS ========== -->
      <div id="tcn-panel-puestos" style="display:none;">
        <div class="admin-panel" id="tcn-list-puestos">
          <div class="admin-filters admin-filters--inline-title" data-admin-filters>
            <div class="panel-header admin-filters__header">
              <div class="panel-header__title-row">
                <h2>Puestos de trabajo</h2>
                <button type="button" class="btn secondary small admin-filters__toggle" aria-expanded="false" aria-controls="tcn-filters-puestos">
                  <i class="fas fa-filter"></i> Filtros
                </button>
              </div>
              <button type="button" id="tcn-btn-nuevo-puesto" class="btn primary"><i class="fas fa-plus"></i> Nuevo puesto</button>
            </div>
            <div class="admin-filters__panel filters-bar" id="tcn-filters-puestos" hidden>
              <div class="filter-group">
                <label for="tcn-pf-q">Búsqueda</label>
                <input type="text" id="tcn-pf-q" class="filter-input filter-input--md" placeholder="Nombre…">
              </div>
              <div class="filter-group">
                <label for="tcn-pf-estado">Estado</label>
                <select id="tcn-pf-estado" class="filter-input">
                  <option value="">Todos</option>
                  <option value="vigente">Vigente</option>
                  <option value="inactivo">Inactivo</option>
                </select>
              </div>
              <div class="filter-group filter-actions">
                <button type="button" id="tcn-btn-filtrar-puestos" class="btn primary small" data-filters-apply>Aplicar</button>
              </div>
            </div>
          </div>
          <div class="admin-table-wrapper">
            <table class="admin-table" id="tcn-tabla-puestos">
              <thead>
                <tr>
                  <th>ID</th>
                  <th>Nombre</th>
                  <th>Estado</th>
                  <th>Acciones</th>
                </tr>
              </thead>
              <tbody></tbody>
            </table>
          </div>
          <div id="tcn-pagination-puestos"></div>
        </div>

        <div class="admin-panel" id="tcn-form-puestos" style="display:none; margin-top:20px;">
          <div class="panel-header">
            <h2 id="tcn-puesto-form-title">Nuevo puesto</h2>
            <button type="button" id="tcn-btn-volver-puesto" class="btn secondary small"><i class="fas fa-arrow-left"></i> Volver</button>
          </div>
          <form id="form-tcn-puesto" class="panel-form panel-form-wide">
            <input type="hidden" name="id_puesto" id="tcn-puesto-id" value="0">
            <fieldset class="form-section">
              <legend>Datos del puesto</legend>
              <div class="form-grid-3">
                <div class="form-group span-2">
                  <label for="tcn-puesto-nombre">Nombre *</label>
                  <input type="text" name="nombre" id="tcn-puesto-nombre" maxlength="120" required>
                </div>
                <div class="form-group">
                  <label for="tcn-puesto-estado">Estado</label>
                  <select name="estado" id="tcn-puesto-estado">
                    <option value="vigente">Vigente</option>
                    <option value="inactivo">Inactivo</option>
                  </select>
                </div>
                <div class="form-group span-3">
                  <label for="tcn-puesto-desc">Descripción (opcional)</label>
                  <textarea name="descripcion" id="tcn-puesto-desc" rows="3"></textarea>
                </div>
              </div>
            </fieldset>
            <div class="form-actions">
              <button type="submit" class="btn primary"><i class="fas fa-save"></i> Guardar puesto</button>
            </div>
          </form>
        </div>
      </div>
    </section>
  </main>
</div>
<script src="<?= htmlspecialchars(autoVer('js/trabaja_con_nosotros.js'), ENT_QUOTES, 'UTF-8') ?>"></script>
</body>
</html>

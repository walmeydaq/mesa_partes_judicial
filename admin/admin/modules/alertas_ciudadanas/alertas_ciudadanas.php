<?php

declare(strict_types=1);


require_once __DIR__ . '/../../../includes/security_helper.php';
security_session_start();

if (!isset($_SESSION['usuario']) || ($_SESSION['usuario']['rol'] ?? '') !== 'admin') {
    header('Location: ../../index.php');
    exit;
}

require_once __DIR__ . '/../../../core/config_load.php';
require_once __DIR__ . '/../../../includes/alerta_ciudadana_helper.php';
include '../../includes/head_setup.php';

$tiposAlerta = alerta_ciudadana_tipos();
$csrfToken = htmlspecialchars((string) ($_SESSION['csrf_token'] ?? ''), ENT_QUOTES, 'UTF-8');

?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Alertas Ciudadanas</title>
  <style>
    .ac-tipo-badge {
      display: inline-block;
      padding: 4px 8px;
      border-radius: 6px;
      font-size: 0.8rem;
      font-weight: 600;
      background: color-mix(in srgb, var(--ac-color, #6b7280) 18%, #fff);
      color: var(--ac-color, #6b7280);
    }
    #ac-msg { order: -2; }
    #panel-ac-list { order: -1; }
    .ac-anon-badge {
      display: inline-block;
      margin-left: 4px;
      padding: 2px 6px;
      border-radius: 6px;
      font-size: 0.7rem;
      font-weight: 600;
      background: #f3f4f6;
      color: #4b5563;
      vertical-align: middle;
    }
  </style>
</head>
<body>
<div class="admin-layout">
  <?php $currentPage = 'alertas_ciudadanas'; include '../../includes/sidebar.php'; ?>
  <main class="admin-main">
    <header class="admin-header">
      <h1>Alertas Ciudadanas</h1>
      <p class="admin-subtitle">Moderación de reportes ciudadanos antes de publicarlos en el mapa.</p>
    </header>

    <section class="admin-content">
      <div id="ac-msg" class="admin-message" style="display:none" role="status"></div>

      <div class="admin-panel" id="panel-ac-config" style="display:none;">
        <div class="panel-header" style="display:flex; justify-content:space-between; align-items:center; gap:12px; flex-wrap:wrap;">
          <h2>Configuración</h2>
          <button type="button" id="btn-ac-config-cerrar" class="btn secondary small">Volver</button>
        </div>
        <form id="form-ac-config" class="panel-form" style="padding:12px 0;">
          <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
          <div class="form-group" style="max-width:320px;">
            <label for="ac-dias-vigencia">Días de vigencia (0 = sin auto-cierre)</label>
            <input type="number" id="ac-dias-vigencia" name="dias_vigencia" min="0" max="365" value="30" class="filter-input">
          </div>
          <button type="submit" class="btn primary small"><i class="fas fa-save" aria-hidden="true"></i> Guardar</button>
        </form>
      </div>

      <div class="admin-panel" id="panel-ac-tipos" style="display:none;">
        <div class="panel-header" style="display:flex; justify-content:space-between; align-items:center; gap:12px; flex-wrap:wrap;">
          <h2>Tipos de alerta</h2>
          <div style="display:flex; gap:8px; flex-wrap:wrap;">
            <button type="button" id="btn-ac-tipo-nuevo" class="btn primary small"><i class="fas fa-plus" aria-hidden="true"></i> Nuevo tipo</button>
            <button type="button" id="btn-ac-tipos-cerrar" class="btn secondary small">Volver</button>
          </div>
        </div>
        <p class="admin-subtitle" style="margin:0 0 12px; padding:0 16px;">Define los tipos que el ciudadano puede elegir al publicar una alerta.</p>

        <div class="admin-table-wrapper">
          <table class="admin-table" id="tabla-ac-tipos">
            <thead>
              <tr>
                <th style="width:100px;">Orden</th>
                <th>Nombre</th>
                <th>Slug</th>
                <th>Icono</th>
                <th>Color</th>
                <th>Estado</th>
                <th style="text-align:center;">Acciones</th>
              </tr>
            </thead>
            <tbody></tbody>
          </table>
        </div>

        <div class="admin-panel" id="panel-ac-tipo-form" style="display:none; margin:16px; border:1px solid var(--color-border-light, #e5e7eb);">
          <div class="panel-header">
            <h2 id="ac-tipo-form-title">Nuevo tipo</h2>
          </div>
          <form id="form-ac-tipo" class="panel-form">
            <input type="hidden" id="ac-tipo-id" name="id_tipo">
            <fieldset class="form-section">
              <legend>Datos del tipo</legend>
              <div class="form-row">
                <div class="form-group">
                  <label for="ac-tipo-label">Nombre visible *</label>
                  <input type="text" id="ac-tipo-label" name="label" maxlength="100" required placeholder="Ej. Calle sin luz">
                </div>
                <div class="form-group">
                  <label for="ac-tipo-slug">Slug (solo al crear)</label>
                  <input type="text" id="ac-tipo-slug" name="slug" maxlength="50" placeholder="calle_sin_luz">
                  <small class="form-hint">Identificador interno. No se puede cambiar después.</small>
                </div>
              </div>
              <div class="form-row">
                <div class="form-group">
                  <label for="ac-tipo-icon">Icono Font Awesome</label>
                  <input type="text" id="ac-tipo-icon" name="icon" maxlength="64" placeholder="fa-lightbulb">
                </div>
                <div class="form-group">
                  <label for="ac-tipo-color">Color</label>
                  <input type="color" id="ac-tipo-color" name="color" value="#6b7280">
                </div>
                <div class="form-group">
                  <label for="ac-tipo-estado">Estado</label>
                  <select id="ac-tipo-estado" name="estado">
                    <option value="activo">Activo</option>
                    <option value="inactivo">Inactivo</option>
                  </select>
                </div>
              </div>
            </fieldset>
            <div class="form-actions" style="justify-content:flex-start;">
              <button type="submit" class="btn primary small"><i class="fas fa-save" aria-hidden="true"></i> Guardar tipo</button>
              <button type="button" id="btn-ac-tipo-cancelar" class="btn secondary small">Cancelar</button>
            </div>
          </form>
        </div>
      </div>

      <div class="admin-panel" id="panel-ac-list">
        <div class="admin-filters admin-filters--inline-title" data-admin-filters>
          <div class="panel-header admin-filters__header">
            <div class="panel-header__title-row">
              <h2>Listado</h2>
              <button type="button" class="btn secondary small admin-filters__toggle" aria-expanded="false" aria-controls="ac-filters">
                <i class="fas fa-filter" aria-hidden="true"></i> Filtros
                <span class="admin-filters__badge" hidden>0</span>
              </button>
            </div>
            <div style="display:flex; gap:12px; flex-wrap:wrap;">
              <button type="button" id="btn-ac-tipos" class="btn secondary">
                <i class="fas fa-tags" aria-hidden="true"></i> Tipos de alerta
              </button>
              <button type="button" id="btn-ac-config" class="btn primary">
                <i class="fas fa-cog" aria-hidden="true"></i> Configuración
              </button>
            </div>
          </div>
          <div class="admin-filters__panel filters-bar" id="ac-filters" hidden>
            <div class="filter-group">
              <label for="ac-busqueda">Buscar</label>
              <input type="search" id="ac-busqueda" class="filter-input" placeholder="Descripción, usuario...">
            </div>
            <div class="filter-group">
              <label for="ac-f-estado">Estado</label>
              <select id="ac-f-estado" class="filter-input filter-input--sm">
                <option value="">Todos</option>
                <option value="pendiente">Pendiente</option>
                <option value="publicado">Publicado</option>
                <option value="rechazado">Rechazado</option>
                <option value="cerrado">Cerrado</option>
              </select>
            </div>
            <div class="filter-group">
              <label for="ac-f-tipo">Tipo</label>
              <select id="ac-f-tipo" class="filter-input filter-input--sm">
                <option value="">Todos</option>
                <?php foreach ($tiposAlerta as $slug => $meta): ?>
                <option value="<?= htmlspecialchars($slug, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($meta['label'], ENT_QUOTES, 'UTF-8') ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="filter-group filter-group--actions">
              <button type="button" id="ac-btn-filtrar" class="btn primary small">Aplicar</button>
              <button type="button" id="ac-btn-limpiar" class="btn secondary small">Limpiar</button>
            </div>
          </div>
        </div>

        <div class="admin-table-wrapper">
          <table class="admin-table" id="tabla-ac">
            <thead>
              <tr>
                <th class="sortable" data-sort="fecha_registro">Fecha <span class="sort-icon"></span></th>
                <th class="sortable" data-sort="tipo">Tipo <span class="sort-icon"></span></th>
                <th>Descripción</th>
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
<script src="<?= autoVer('js/alertas_ciudadanas.js') ?>" defer></script>
</body>
</html>

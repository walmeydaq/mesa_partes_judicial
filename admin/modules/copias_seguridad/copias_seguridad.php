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
  <title>Copias de seguridad</title>
  <style>
    .form-check-label {
      display: flex;
      align-items: center;
      gap: 8px;
      font-weight: 600;
      cursor: pointer;
    }
    .form-check-label input[type="checkbox"] {
      width: 18px;
      height: 18px;
    }
    .cs-gen-row {
      display: flex;
      flex-wrap: wrap;
      gap: 16px 24px;
      align-items: center;
    }
    .cs-status {
      margin: 0 16px 16px;
      font-size: 0.9rem;
      color: #4b5563;
    }
    .cs-restore-hint {
      margin: 0 0 12px;
      font-size: 0.88rem;
      color: #6b7280;
    }
  </style>
</head>
<body>
<div class="admin-layout">
  <?php $currentPage = 'copias_seguridad'; include '../../includes/sidebar.php'; ?>
  <main class="admin-main">
    <header class="admin-header">
      <h1>Copias de seguridad</h1>
      <p class="admin-subtitle">Genere y restaure la base de datos y los archivos subidos (imágenes). Descargue una copia fuera del servidor.</p>
    </header>

    <section class="admin-content">
      <div id="cs-msg" class="admin-message" style="display:none" role="status"></div>

      <div class="admin-panel" id="panel-cs-generar">
        <div class="panel-header">
          <h2>Nueva copia</h2>
        </div>
        <form id="form-cs-generar" class="panel-form">
          <fieldset class="form-section">
            <legend>Qué incluir</legend>
            <p class="form-hint">Puede generar solo la base, solo archivos, o ambos. La base recupera el sitio; los archivos son fotos y adjuntos.</p>
            <div class="cs-gen-row">
              <label class="form-check-label" for="cs-incluir-bd">
                <input type="checkbox" id="cs-incluir-bd" name="incluir_bd" value="1" checked>
                Base de datos
              </label>
              <label class="form-check-label" for="cs-incluir-archivos">
                <input type="checkbox" id="cs-incluir-archivos" name="incluir_archivos" value="1">
                Archivos (img y uploads)
              </label>
              <button type="submit" class="btn primary" id="btn-cs-generar">
                <i class="fas fa-plus" aria-hidden="true"></i> Generar copia
              </button>
            </div>
          </fieldset>
        </form>
        <p class="cs-status" id="cs-progress" hidden>Generando copia, espere…</p>
      </div>

      <div class="admin-panel" style="margin-top:20px;">
        <div class="admin-filters admin-filters--inline-title" data-admin-filters>
          <div class="panel-header admin-filters__header">
            <div class="panel-header__title-row">
              <h2>Copias guardadas</h2>
              <button type="button" class="btn secondary small admin-filters__toggle" aria-expanded="false" aria-controls="cs-filters">
                <i class="fas fa-filter" aria-hidden="true"></i> Filtros
                <span class="admin-filters__badge" hidden>0</span>
              </button>
            </div>
            <button type="button" id="btn-cs-actualizar" class="btn secondary small" title="Actualizar listado">
              <i class="fas fa-rotate" aria-hidden="true"></i>
            </button>
          </div>
          <div class="admin-filters__panel filters-bar" id="cs-filters" hidden>
            <div class="filter-group">
              <label for="cs-f-tipo">Tipo</label>
              <select id="cs-f-tipo" class="filter-input">
                <option value="">Todos</option>
                <option value="bd">Base de datos</option>
                <option value="archivos">Archivos</option>
                <option value="completo">Completo</option>
              </select>
            </div>
            <div class="filter-group">
              <label for="cs-f-estado">Estado</label>
              <select id="cs-f-estado" class="filter-input">
                <option value="">Todos</option>
                <option value="ok">Correcta</option>
                <option value="error">Error</option>
              </select>
            </div>
            <div class="filter-group filter-actions">
              <button type="button" class="btn primary small" data-filters-apply>Aplicar</button>
              <button type="button" id="cs-btn-limpiar" class="btn secondary small">Limpiar</button>
            </div>
          </div>
        </div>

        <div class="admin-table-wrapper">
          <table class="admin-table" id="tabla-cs">
            <thead>
              <tr>
                <th class="sortable desc" data-sort="fecha_creacion">Fecha <span class="sort-icon"></span></th>
                <th class="sortable" data-sort="tipo">Tipo <span class="sort-icon"></span></th>
                <th>Tamaño</th>
                <th>Usuario</th>
                <th class="sortable" data-sort="estado">Estado <span class="sort-icon"></span></th>
                <th>Detalle</th>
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

<div id="modal-cs-restaurar" class="modal">
  <div class="modal-content" style="max-width:520px;">
    <div class="panel-header">
      <h2>Restaurar copia</h2>
      <button type="button" class="btn secondary small" id="cs-restore-cerrar" title="Cerrar"><i class="fas fa-times"></i></button>
    </div>
    <form id="form-cs-restaurar" class="panel-form">
      <input type="hidden" id="cs-restore-id" value="">
      <p class="cs-restore-hint">Se creará un snapshot de lo actual antes de pisar datos. Esta acción no se puede deshacer salvo ese snapshot.</p>
      <fieldset class="form-section">
        <legend>Qué restaurar</legend>
        <div class="cs-gen-row">
          <label class="form-check-label" for="cs-restore-bd">
            <input type="checkbox" id="cs-restore-bd" value="1">
            Base de datos
          </label>
          <label class="form-check-label" for="cs-restore-archivos">
            <input type="checkbox" id="cs-restore-archivos" value="1">
            Archivos
          </label>
        </div>
      </fieldset>
      <fieldset class="form-section">
        <legend>Confirmación</legend>
        <div class="form-group">
          <label for="cs-restore-confirm">Escriba RESTAURAR</label>
          <input type="text" id="cs-restore-confirm" autocomplete="off" placeholder="RESTAURAR">
        </div>
      </fieldset>
      <div class="form-actions" style="justify-content:flex-start;">
        <button type="submit" class="btn primary" id="btn-cs-restaurar">Restaurar</button>
        <button type="button" class="btn secondary" id="cs-restore-cancelar">Cancelar</button>
      </div>
    </form>
  </div>
</div>

<script src="<?= autoVer('js/copias_seguridad.js') ?>" defer></script>
</body>
</html>

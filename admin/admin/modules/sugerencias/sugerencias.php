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
$usuario = $_SESSION['usuario'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Sugerencias - SISMYPE</title>
</head>
<body>
  <div class="admin-layout">
    <?php $currentPage = 'sugerencias'; include '../../includes/sidebar.php'; ?>

    <main class="admin-main">
      <header class="admin-header">
        <h1>Sugerencias</h1>
        <p class="admin-subtitle">Ideas, recomendaciones y mejoras enviadas desde la web.</p>
      </header>

      <section class="admin-content">
        <div id="msg-message" class="admin-message" style="display:none;"></div>

        <div class="admin-panel">
          <div class="admin-filters admin-filters--inline-title" data-admin-filters>
            <div class="panel-header admin-filters__header">
              <div class="panel-header__title-row">
                <h2>Listado de sugerencias</h2>
                <button type="button"
                        class="btn secondary small admin-filters__toggle"
                        aria-expanded="false"
                        aria-controls="sugerencias-filters-panel">
                  <i class="fas fa-filter" aria-hidden="true"></i> Filtros
                  <span class="admin-filters__badge" hidden>0</span>
                </button>
              </div>
              <button type="button" id="btn-actualizar-sugerencias" class="btn secondary small" title="Actualizar listado"><i class="fas fa-rotate"></i></button>
            </div>
            <div class="admin-filters__panel filters-bar" id="sugerencias-filters-panel" hidden>
              <div class="filter-group">
                <label for="sug-f-busqueda">Buscar</label>
                <input type="text" id="sug-f-busqueda" class="filter-input filter-input--md" placeholder="Nombre, email, título o mensaje...">
              </div>
              <div class="filter-group">
                <label for="sug-f-tipo">Tipo</label>
                <select id="sug-f-tipo" class="filter-input">
                  <option value="">Todos</option>
                  <option value="sugerencia">Sugerencia</option>
                  <option value="recomendacion">Recomendación</option>
                  <option value="mejora">Mejora</option>
                </select>
              </div>
              <div class="filter-group">
                <label for="sug-f-estado">Estado</label>
                <select id="sug-f-estado" class="filter-input">
                  <option value="">Todos</option>
                  <option value="pendiente">Pendiente</option>
                  <option value="leida">Leída</option>
                  <option value="archivada">Archivada</option>
                </select>
              </div>
              <div class="filter-group">
                <label for="sug-f-desde">Desde</label>
                <input type="date" id="sug-f-desde" class="filter-input">
              </div>
              <div class="filter-group">
                <label for="sug-f-hasta">Hasta</label>
                <input type="date" id="sug-f-hasta" class="filter-input">
              </div>
              <div class="filter-group filter-group--actions">
                <button type="button" id="sug-btn-filtrar" class="btn primary small" data-filters-apply>Aplicar</button>
                <button type="button" id="sug-btn-limpiar" class="btn secondary small">Limpiar</button>
              </div>
            </div>
          </div>

          <div class="admin-table-wrapper">
            <table class="admin-table" id="tabla-sugerencias">
              <thead>
                <tr>
                  <th class="sortable desc" data-sort="fecha_envio">Fecha <span class="sort-icon"></span></th>
                  <th class="sortable" data-sort="tipo">Tipo <span class="sort-icon"></span></th>
                  <th class="sortable" data-sort="nombre">Remitente <span class="sort-icon"></span></th>
                  <th>Título / mensaje</th>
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

  <div id="modal-sugerencia" class="modal">
    <div class="modal-content" style="max-width: 640px;">
      <div class="panel-header">
        <h2>Detalle de sugerencia</h2>
        <button type="button" class="btn secondary small" id="btn-close-modal" title="Cerrar"><i class="fas fa-times"></i></button>
      </div>
      <div id="modal-body-content"></div>
      <div class="modal-actions" style="display:flex; flex-wrap:wrap; gap:8px; align-items:center;">
        <label for="modal-estado" style="font-size:0.9rem;">Estado</label>
        <select id="modal-estado" class="filter-input" style="width:auto; min-width:140px;">
          <option value="pendiente">Pendiente</option>
          <option value="leida">Leída</option>
          <option value="archivada">Archivada</option>
        </select>
        <button type="button" class="btn primary" id="btn-guardar-estado">Guardar estado</button>
        <a href="#" target="_blank" rel="noopener noreferrer" id="btn-whatsapp-modal" class="btn primary" style="background-color:#25D366; border-color:#25D366; display:none;">
          <i class="fab fa-whatsapp"></i> WhatsApp
        </a>
        <button type="button" class="btn secondary" id="btn-cerrar-modal-action">Cerrar</button>
      </div>
    </div>
  </div>
  <script src="<?= autoVer('js/sugerencias.js') ?>" defer></script>
</body>
</html>

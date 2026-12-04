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
$vistaDetalle = isset($_GET['id']) && is_numeric($_GET['id']);
$idCelebracion = $vistaDetalle ? (int) $_GET['id'] : 0;
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Celebraciones - SISMYPE</title>
</head>
<body>
  <div class="admin-layout">
    <?php $currentPage = 'celebraciones'; include '../../includes/sidebar.php'; ?>
    <main class="admin-main">
      <header class="admin-header">
        <h1>Gestión de Celebraciones</h1>
        <p class="admin-subtitle">Control de listas de regalos, reservas y cierres de venta.</p>
      </header>

      <section class="admin-content">
        <?php if (!$vistaDetalle): ?>
        <div class="admin-panel" id="view-list">
          <div class="admin-filters admin-filters--inline-title" data-admin-filters>
            <div class="panel-header admin-filters__header">
              <div class="panel-header__title-row">
                <h2>Listado de celebraciones</h2>
                <button type="button" class="btn secondary small admin-filters__toggle" aria-expanded="false" aria-controls="cel-filters-panel">
                  <i class="fas fa-filter" aria-hidden="true"></i> Filtros
                  <span class="admin-filters__badge" hidden>0</span>
                </button>
              </div>
              <button type="button" id="btn-actualizar-eventos" class="btn secondary small" title="Actualizar listado"><i class="fas fa-sync-alt" aria-hidden="true"></i></button>
            </div>
            <div class="admin-filters__panel filters-bar" id="cel-filters-panel" hidden>
              <div class="filter-group">
                <label for="cel-f-q">Buscar</label>
                <input type="search" id="cel-f-q" class="filter-input" placeholder="Título u organizador...">
              </div>
              <div class="filter-group">
                <label for="cel-f-estado">Estado</label>
                <select id="cel-f-estado" class="filter-input filter-input--sm">
                  <option value="">Todos</option>
                  <option value="activo">Activo</option>
                  <option value="finalizado">Finalizado</option>
                </select>
              </div>
              <div class="filter-group filter-group--actions">
                <button type="button" id="cel-btn-filtrar" class="btn primary small">Aplicar</button>
                <button type="button" id="cel-btn-limpiar" class="btn secondary small">Limpiar</button>
              </div>
            </div>
          </div>
          <div class="admin-table-wrapper">
            <table class="admin-table" id="tabla-eventos">
              <thead>
                <tr>
                  <th class="sortable desc" data-sort="fecha_evento">Fecha <span class="sort-icon"></span></th>
                  <th class="sortable" data-sort="titulo">Celebración / Tipo <span class="sort-icon"></span></th>
                  <th class="sortable" data-sort="organizador">Organizador <span class="sort-icon"></span></th>
                  <th>Métricas</th>
                  <th class="sortable" data-sort="estado">Estado <span class="sort-icon"></span></th>
                  <th style="text-align:center;">Acciones</th>
                </tr>
              </thead>
              <tbody></tbody>
            </table>
          </div>
          <div id="pagination-container"></div>
        </div>
        <?php else: ?>
        <div class="admin-panel" id="view-detail" data-id="<?php echo $idCelebracion; ?>">
          <div class="panel-header" style="justify-content: flex-start; gap: 15px;">
             <a href="celebraciones.php" class="btn secondary small" style="text-decoration:none;">
                <i class="fas fa-arrow-left"></i> Volver
             </a>
             <h2 id="detail-title" style="margin:0;">Cargando detalles...</h2>
          </div>
          <div style="padding: 20px; background: #f9fafb; border-bottom: 1px solid #e5e7eb;">
             <div id="detail-info" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 15px; color: #374151; font-size: 0.95rem;"></div>
          </div>
          <div class="admin-table-wrapper">
            <table class="admin-table" id="tabla-reservas">
              <thead>
                <tr>
                  <th>Fecha Reserva</th>
                  <th>Producto</th>
                  <th>Precio</th>
                  <th>Interesado / Contacto</th>
                  <th>Estado Reserva</th>
                  <th style="text-align:center;">WhatsApp</th>
                </tr>
              </thead>
              <tbody></tbody>
            </table>
          </div>
          <div id="pagination-container"></div>
        </div>
        <?php endif; ?>
      </section>
    </main>
  </div>
  <script src="<?= autoVer('admin/modules/celebraciones/js/celebraciones.js') ?>" defer></script>
</body>
</html>

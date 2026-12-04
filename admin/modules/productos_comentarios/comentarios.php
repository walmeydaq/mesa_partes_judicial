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
$csrfToken = htmlspecialchars((string)($_SESSION['csrf_token'] ?? ''), ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Comentarios de productos - SISMYPE</title>
</head>
<body>
  <div class="admin-layout">
    <?php $currentPage = 'productos'; include '../../includes/sidebar.php'; ?>
    <main class="admin-main">
      <header class="admin-header">
        <h1>Comentarios de productos</h1>
        <p class="admin-subtitle">Comentarios enviados por los clientes sobre productos del catálogo.</p>
      </header>

      <section class="admin-content">
        <div id="coment-msg" class="admin-message" style="display:none;"></div>

        <div class="admin-panel" id="panel-listado">
          <div class="admin-filters admin-filters--inline-title" data-admin-filters>
            <div class="panel-header admin-filters__header">
              <div class="panel-header__title-row">
                <h2>Listado de comentarios</h2>
                <button type="button"
                        class="btn secondary small admin-filters__toggle"
                        aria-expanded="false"
                        aria-controls="coment-filters-panel">
                  <i class="fas fa-filter" aria-hidden="true"></i> Filtros
                  <span class="admin-filters__badge" hidden>0</span>
                </button>
              </div>
              <a href="../productos/productos.php" class="btn secondary">Volver a productos</a>
            </div>
            <div class="admin-filters__panel filters-bar" id="coment-filters-panel" hidden>
            <div class="filter-group">
              <label for="f-estado">Estado</label>
              <select id="f-estado" class="filter-input filter-input--sm">
                <option value="">Todos</option>
                <option value="pendiente">Pendiente</option>
                <option value="respondido">Respondido</option>
              </select>
            </div>
            <div class="filter-group">
              <label for="f-busqueda">Buscar</label>
              <input type="text" id="f-busqueda" class="filter-input filter-input--md" placeholder="Producto, usuario, texto...">
            </div>
            <div class="filter-group filter-actions">
              <button type="button" id="btn-filtrar" class="btn primary small" data-filters-apply>Filtrar</button>
              <button type="button" id="btn-limpiar" class="btn secondary small">Limpiar</button>
            </div>
            </div>
          </div>

          <div class="admin-table-wrapper">
            <table class="admin-table" id="tabla-comentarios">
              <thead>
                <tr>
                  <th class="sortable desc" data-sort="fecha_comentario">Fecha <span class="sort-icon"></span></th>
                  <th class="sortable" data-sort="usuario">Usuario <span class="sort-icon"></span></th>
                  <th class="sortable" data-sort="producto">Producto <span class="sort-icon"></span></th>
                  <th>Comentario</th>
                  <th class="sortable" data-sort="estado">Estado <span class="sort-icon"></span></th>
                  <th style="text-align:center;">Acciones</th>
                </tr>
              </thead>
              <tbody></tbody>
            </table>
          </div>
          <div id="pagination-container"></div>
        </div>

        <div class="admin-panel" id="panel-responder" style="display:none;">
          <div class="panel-header" style="justify-content:flex-start; gap:12px;">
            <button type="button" id="btn-volver-listado" class="btn secondary small">
              <i class="fas fa-arrow-left"></i> Volver
            </button>
            <h2 style="margin:0;">Responder comentario</h2>
          </div>

          <div id="responder-detalle" class="panel-form" style="padding:16px 0;"></div>

          <form id="form-responder" class="panel-form">
            <input type="hidden" id="resp-id" name="id_comentario" value="">
            <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
            <fieldset class="form-section">
              <legend>Respuesta</legend>
              <div class="form-group">
                <label for="resp-texto">Respuesta del administrador</label>
                <textarea id="resp-texto" name="respuesta" rows="5" class="filter-input" style="width:100%; max-width:720px;" maxlength="500" required placeholder="Escribe la respuesta para el cliente..."></textarea>
              </div>
            </fieldset>
            <div class="form-actions" style="justify-content:flex-start;">
              <button type="submit" class="btn primary"><i class="fas fa-save" aria-hidden="true"></i> Guardar respuesta</button>
              <button type="button" id="btn-cancelar-responder" class="btn secondary">Cancelar</button>
            </div>
          </form>
        </div>
      </section>
    </main>
  </div>
  <script>
    window.ADMIN_CSRF = <?= json_encode($_SESSION['csrf_token'] ?? '') ?>;
  </script>
  <script src="<?= autoVer('js/producto_comentarios.js') ?>" defer></script>
</body>
</html>

<?php
    declare(strict_types=1);
    
require_once __DIR__ . '/../../../includes/security_helper.php';
security_session_start();
    if (!isset($_SESSION['usuario']) || ($_SESSION['usuario']['rol'] ?? '') !== 'admin') {
        header('Location: ../../index.php'); exit;
    }
    require_once __DIR__ . '/../../../core/config_load.php';
    include '../../includes/head_setup.php';
    $usuario = $_SESSION['usuario'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Mensajes - SISMYPE</title>
</head>
<body>
  <div class="admin-layout">
    
    <?php $currentPage = 'contacto'; include '../../includes/sidebar.php'; ?>

    <main class="admin-main">
      <header class="admin-header">
        <h1>Buzón de Contacto</h1>
        <p class="admin-subtitle">Consultas enviadas por usuarios desde la web.</p>
      </header>

      <section class="admin-content">
        <div id="msg-message" class="admin-message" style="display:none;"></div>

        <div class="admin-panel">
          <div class="admin-filters admin-filters--inline-title" data-admin-filters>
            <div class="panel-header admin-filters__header">
              <div class="panel-header__title-row">
                <h2>Listado de mensajes</h2>
                <button type="button"
                        class="btn secondary small admin-filters__toggle"
                        aria-expanded="false"
                        aria-controls="contacto-filters-panel">
                  <i class="fas fa-filter" aria-hidden="true"></i> Filtros
                  <span class="admin-filters__badge" hidden>0</span>
                </button>
              </div>
              <button type="button" id="btn-actualizar-mensajes" class="btn secondary small" title="Actualizar listado"><i class="fas fa-rotate"></i></button>
            </div>
            <div class="admin-filters__panel filters-bar" id="contacto-filters-panel" hidden>
              <div class="filter-group">
                <label for="contacto-f-busqueda">Buscar</label>
                <input type="text" id="contacto-f-busqueda" class="filter-input filter-input--md" placeholder="Nombre, email, asunto o mensaje...">
              </div>
              <div class="filter-group">
                <label for="contacto-f-desde">Desde</label>
                <input type="date" id="contacto-f-desde" class="filter-input">
              </div>
              <div class="filter-group">
                <label for="contacto-f-hasta">Hasta</label>
                <input type="date" id="contacto-f-hasta" class="filter-input">
              </div>
              <div class="filter-group filter-group--actions">
                <button type="button" id="contacto-btn-filtrar" class="btn primary small" data-filters-apply>Aplicar</button>
                <button type="button" id="contacto-btn-limpiar" class="btn secondary small">Limpiar</button>
              </div>
            </div>
          </div>
          
          <div class="admin-table-wrapper">
            <table class="admin-table" id="tabla-mensajes">
              <thead>
                <tr>
                  <th class="sortable desc" data-sort="fecha_envio">Fecha <span class="sort-icon"></span></th>
                  <th class="sortable" data-sort="nombre">Remitente <span class="sort-icon"></span></th>
                  <th class="sortable" data-sort="dni">DNI <span class="sort-icon"></span></th>
                  <th class="sortable" data-sort="celular">Celular <span class="sort-icon"></span></th>
                  <th>Asunto</th>
                  <th>Mensaje</th>
                  <th style="text-align:center;">Acciones</th>
                </tr>
              </thead>
              <tbody>
                </tbody>
            </table>
          </div>
          <div id="pagination-container"></div>
        </div>
      </section>
    </main>
  </div>

  <div id="modal-mensaje" class="modal">
    <div class="modal-content" style="max-width: 600px;">
        <div class="panel-header">
            <h2>Detalle de Consulta</h2>
            <button type="button" class="btn secondary small" id="btn-close-modal" title="Cerrar"><i class="fas fa-times"></i></button>
        </div>
        
        <div id="modal-body-content">
            </div>

        <div class="modal-actions">
            <a href="#" target="_blank" id="btn-whatsapp-modal" class="btn primary" style="background-color: #25D366; border-color:#25D366; display:none;">
                <i class="fab fa-whatsapp"></i> Responder WhatsApp
            </a>
            <button type="button" class="btn secondary" id="btn-cerrar-modal-action">Cerrar</button>
        </div>
    </div>
  </div>
  <script src="<?= autoVer('js/contacto.js') ?>" defer></script>
</body>
</html>

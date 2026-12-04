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
  <title>Panel Administrador - Dashboard</title>
</head>
<body>
  <div class="admin-layout">

    <?php $currentPage = 'dashboard_ventas'; include '../../includes/sidebar.php'; ?>

    <main class="admin-main">
      <header class="admin-header">
        <h1>Dashboard</h1>
        <p class="admin-subtitle">Resumen general del sistema</p>
      </header>

      <section class="admin-content" id="dashboard-content">
        <div id="admin-message" class="admin-message" style="display:none;"></div>

        <div class="dashboard-kpi-block">
          <h2 class="dashboard-kpi-block__title">Productos y pedidos</h2>
          <div class="cards-grid">
            <article class="kpi-card">
              <h3>Total productos</h3>
              <p class="kpi-number" id="kpi-productos">-</p>
              <span class="kpi-label">Productos activos en catálogo</span>
            </article>

            <article class="kpi-card">
              <h3>Categorías</h3>
              <p class="kpi-number" id="kpi-categorias">-</p>
              <span class="kpi-label">Agrupaciones de productos</span>
            </article>

            <article class="kpi-card">
              <h3>Clientes registrados</h3>
              <p class="kpi-number" id="kpi-clientes">-</p>
              <span class="kpi-label">Usuarios con rol usuario</span>
            </article>

            <article class="kpi-card">
              <h3>Pedidos pendientes</h3>
              <p class="kpi-number warning" id="kpi-pedidos-pendientes">-</p>
              <span class="kpi-label">Por confirmar o atender</span>
            </article>

            <article class="kpi-card">
              <h3>Pedidos del mes</h3>
              <p class="kpi-number" id="kpi-pedidos-mes">-</p>
              <span class="kpi-label">Pedidos registrados este mes</span>
            </article>

            <article class="kpi-card">
              <h3>Comentarios pendientes</h3>
              <p class="kpi-number warning" id="kpi-comentarios-pendientes">-</p>
              <span class="kpi-label">Comentarios de productos por responder</span>
            </article>
          </div>
        </div>

        <div class="dashboard-kpi-block">
          <h2 class="dashboard-kpi-block__title">Visitantes y usuarios</h2>
          <div class="cards-grid">
            <article class="kpi-card">
              <h3>Usuarios conectados</h3>
              <p class="kpi-number" id="kpi-usuarios-conectados">-</p>
              <span class="kpi-label">Actividad en los últimos 15 minutos</span>
            </article>

            <article class="kpi-card">
              <h3>Visitantes activos</h3>
              <p class="kpi-number" id="kpi-visitantes-activos">-</p>
              <span class="kpi-label">IPs sin sesión (últimos 15 min)</span>
            </article>

            <article class="kpi-card">
              <h3>Usuarios hoy</h3>
              <p class="kpi-number" id="kpi-usuarios-hoy">-</p>
              <span class="kpi-label">Visitas únicas con sesión (hoy)</span>
            </article>

            <article class="kpi-card">
              <h3>Visitantes hoy</h3>
              <p class="kpi-number" id="kpi-visitantes-hoy">-</p>
              <span class="kpi-label">Visitas únicas sin sesión (hoy)</span>
            </article>

            <article class="kpi-card">
              <h3>Usuarios en el mes</h3>
              <p class="kpi-number" id="kpi-usuarios-mes">-</p>
              <span class="kpi-label">Visitas únicas con sesión (mes actual)</span>
            </article>

            <article class="kpi-card">
              <h3>Visitantes en el mes</h3>
              <p class="kpi-number" id="kpi-visitantes-mes">-</p>
              <span class="kpi-label">IPs únicas sin sesión (mes actual)</span>
            </article>
          </div>
        </div>

        <div class="admin-panel dashboard-panel-section" style="margin-top:24px;">
          <div class="admin-filters admin-filters--inline-title" data-admin-filters>
            <div class="panel-header admin-filters__header">
              <h2>Últimos pedidos pendientes</h2>
              <button type="button" class="btn secondary small admin-filters__toggle" aria-expanded="false" aria-controls="dv-pedidos-filters">
                <i class="fas fa-filter"></i> Filtros
              </button>
            </div>
            <div class="admin-filters__panel filters-bar" id="dv-pedidos-filters" hidden>
              <div class="filter-group">
                <label for="dv-f-q">Buscar</label>
                <input type="search" id="dv-f-q" class="filter-input" placeholder="Cliente o ID pedido...">
              </div>
            </div>
          </div>

          <div class="admin-table-wrapper">
            <table class="admin-table" id="tabla-ultimos-pedidos">
              <thead>
                <tr>
                  <th>ID</th>
                  <th>Cliente</th>
                  <th>Fecha</th>
                  <th>Hace</th> <th>Total</th>
                  <th>Estado</th>
                </tr>
              </thead>
              <tbody>
                </tbody>
            </table>
          </div>
          <div id="pagination-ultimos-pedidos" class="pagination-container"></div>
        </div>

        <div class="admin-panel dashboard-panel-section" style="margin-top:24px;">
          <div class="panel-header">
            <h2>Comentarios de productos por responder</h2>
          </div>

          <div class="admin-table-wrapper">
            <table class="admin-table" id="tabla-comentarios-pendientes">
              <thead>
                <tr>
                  <th>Fecha</th>
                  <th>Usuario</th>
                  <th>Producto</th>
                  <th>Comentario</th>
                  <th style="text-align:center;">Acciones</th>
                </tr>
              </thead>
              <tbody></tbody>
            </table>
          </div>
          <div id="pagination-comentarios-pendientes" class="pagination-container"></div>
        </div>

        <div class="admin-panel dashboard-panel-section dashboard-panel-section--audience">
          <div class="panel-header">
            <h2>Actividad reciente en la web — usuarios</h2>
          </div>
          <div class="admin-table-wrapper">
            <table class="admin-table" id="tabla-web-usuarios">
              <thead>
                <tr>
                  <th>Usuario</th>
                  <th>IP</th>
                  <th>Fecha</th>
                  <th>Hace</th>
                </tr>
              </thead>
              <tbody></tbody>
            </table>
          </div>
          <div id="pagination-web-usuarios" class="pagination-container"></div>
        </div>

        <div class="admin-panel dashboard-panel-section dashboard-panel-section--audience">
          <div class="panel-header">
            <h2>Actividad reciente en la web — visitantes</h2>
          </div>
          <div class="admin-table-wrapper">
            <table class="admin-table" id="tabla-web-visitantes">
              <thead>
                <tr>
                  <th>IP</th>
                  <th>Fecha</th>
                  <th>Hace</th>
                </tr>
              </thead>
              <tbody></tbody>
            </table>
          </div>
          <div id="pagination-web-visitantes" class="pagination-container"></div>
        </div>

        <div class="admin-panel dashboard-panel-section dashboard-panel-section--audience" style="margin-top:24px;">
          <div class="panel-header">
            <h2>Últimas visitas a productos — usuarios</h2>
          </div>
          <div class="admin-table-wrapper">
            <table class="admin-table" id="tabla-visitas-usuarios">
              <thead>
                <tr>
                  <th>Usuario</th>
                  <th>Producto</th>
                  <th>Fecha</th>
                  <th>Hace</th>
                </tr>
              </thead>
              <tbody></tbody>
            </table>
          </div>
          <div id="pagination-visitas-usuarios" class="pagination-container"></div>
        </div>

        <div class="admin-panel dashboard-panel-section dashboard-panel-section--audience">
          <div class="panel-header">
            <h2>Últimas visitas a productos — visitantes</h2>
          </div>
          <div class="admin-table-wrapper">
            <table class="admin-table" id="tabla-visitas-visitantes">
              <thead>
                <tr>
                  <th>IP</th>
                  <th>Producto</th>
                  <th>Fecha</th>
                  <th>Hace</th>
                </tr>
              </thead>
              <tbody></tbody>
            </table>
          </div>
          <div id="pagination-visitas-visitantes" class="pagination-container"></div>
        </div>
      </section>
    </main>
  </div>
  <script src="<?= autoVer('js/dashboard_ventas.js') ?>" defer></script>
</body>
</html>

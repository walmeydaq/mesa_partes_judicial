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
  <title>Panel Administrador - Dashboard Directorio</title>
  <style>
    .dd-tabs { display:flex; gap:6px; margin-bottom:16px; flex-wrap:wrap; }
    .dd-tab { background:#fff; border:1px solid #e2e8f0; border-radius:8px; padding:8px 14px; cursor:pointer; font-weight:600; color:#475569; }
    .dd-tab.active { background:var(--admin-primary,#B9984B); color:#fff; border-color:var(--admin-primary,#B9984B); }
    .dd-tab-panel { display:none; }
    .dd-tab-panel.active { display:block; }
    .dd-tab-panel > .dashboard-kpi-block { margin-bottom: 15px; }
    .dd-tab-panel > .admin-panel + .admin-panel { margin-top: 15px; }
  </style>
</head>
<body>
  <div class="admin-layout">

    <?php $currentPage = 'dashboard_directorio'; include '../../includes/sidebar.php'; ?>

    <main class="admin-main">
      <header class="admin-header">
        <h1>Dashboard Directorio</h1>
        <p class="admin-subtitle">Resumen del directorio, eventos, afiliados y actividad en la web</p>
      </header>

      <section class="admin-content" id="dashboard-directorio-content">
        <div id="admin-message" class="admin-message" style="display:none;"></div>

        <div class="dd-tabs" id="dd-tabs" role="tablist">
          <button type="button" class="dd-tab active" data-tab="visitantes" role="tab" aria-selected="true">Visitantes</button>
          <button type="button" class="dd-tab" data-tab="usuarios" role="tab" aria-selected="false">Usuarios</button>
          <button type="button" class="dd-tab" data-tab="afiliados" role="tab" aria-selected="false">Afiliados</button>
          <button type="button" class="dd-tab" data-tab="app" role="tab" aria-selected="false">Instalaciones App</button>
          <button type="button" class="dd-tab" data-tab="busquedas" role="tab" aria-selected="false">Búsquedas</button>
          <button type="button" class="dd-tab" data-tab="eventos" role="tab" aria-selected="false">Eventos</button>
        </div>

        <div class="dd-tab-panel active" data-tab-panel="visitantes" role="tabpanel">
          <div class="dashboard-kpi-block">
            <div class="cards-grid">
              <article class="kpi-card">
                <h3>Visitantes conectados</h3>
                <p class="kpi-number" id="kpi-visitantes-activos">-</p>
                <span class="kpi-label">IPs sin sesión (últimos 15 min)</span>
              </article>

              <article class="kpi-card">
                <h3>Visitantes hoy</h3>
                <p class="kpi-number" id="kpi-visitantes-hoy">-</p>
                <span class="kpi-label">Visitas únicas sin sesión (hoy)</span>
              </article>

              <article class="kpi-card">
                <h3>Visitantes en el mes</h3>
                <p class="kpi-number" id="kpi-visitantes-mes">-</p>
                <span class="kpi-label">IPs únicas sin sesión (mes actual)</span>
              </article>
            </div>
          </div>

          <div class="admin-panel dashboard-panel-section dashboard-panel-section--audience">
            <div class="panel-header">
              <h2>Actividad reciente — visitantes</h2>
            </div>
            <div class="admin-table-wrapper">
              <table class="admin-table" id="tabla-web-visitantes">
                <thead>
                  <tr>
                    <th>IP</th>
                    <th>Fecha / hora</th>
                    <th>Hace</th>
                  </tr>
                </thead>
                <tbody></tbody>
              </table>
            </div>
            <div id="pagination-web-visitantes" class="pagination-container"></div>
          </div>
        </div>

        <div class="dd-tab-panel" data-tab-panel="usuarios" role="tabpanel">
          <div class="dashboard-kpi-block">
            <div class="cards-grid">
              <article class="kpi-card">
                <h3>Usuarios conectados</h3>
                <p class="kpi-number" id="kpi-usuarios-conectados">-</p>
                <span class="kpi-label">Actividad en los últimos 15 minutos</span>
              </article>

              <article class="kpi-card">
                <h3>Usuarios hoy</h3>
                <p class="kpi-number" id="kpi-usuarios-hoy">-</p>
                <span class="kpi-label">Visitas únicas con sesión (hoy)</span>
              </article>

              <article class="kpi-card">
                <h3>Usuarios en el mes</h3>
                <p class="kpi-number" id="kpi-usuarios-mes">-</p>
                <span class="kpi-label">Visitas únicas con sesión (mes actual)</span>
              </article>

              <article class="kpi-card">
                <h3>Usuarios registrados</h3>
                <p class="kpi-number" id="kpi-usuarios-registrados">-</p>
                <span class="kpi-label">Clientes activos en el portal</span>
              </article>
            </div>
          </div>

          <div class="admin-panel dashboard-panel-section dashboard-panel-section--audience">
            <div class="panel-header">
              <h2>Actividad reciente — usuarios</h2>
            </div>
            <div class="admin-table-wrapper">
              <table class="admin-table" id="tabla-web-usuarios">
                <thead>
                  <tr>
                    <th>Usuario</th>
                    <th>IP</th>
                    <th>Fecha / hora</th>
                    <th>Hace</th>
                  </tr>
                </thead>
                <tbody></tbody>
              </table>
            </div>
            <div id="pagination-web-usuarios" class="pagination-container"></div>
          </div>
        </div>

        <div class="dd-tab-panel" data-tab-panel="afiliados" role="tabpanel">
          <div class="dashboard-kpi-block">
            <div class="cards-grid">
              <article class="kpi-card">
                <h3>Afiliados activos</h3>
                <p class="kpi-number" id="kpi-afiliados-activos">-</p>
                <span class="kpi-label">Negocios publicados en el directorio</span>
              </article>

              <article class="kpi-card">
                <h3>Afiliados pendiente pago</h3>
                <p class="kpi-number danger" id="kpi-afiliados-pendiente-pago">-</p>
                <span class="kpi-label">
                  Con saldo por cobrar —
                  <a href="../afiliados/afiliados.php">Ver afiliados</a>
                </span>
              </article>

              <article class="kpi-card">
                <h3>Visitas totales afiliados</h3>
                <p class="kpi-number" id="kpi-visitas-afiliados-total">-</p>
                <span class="kpi-label">Acumulado de vistas a negocios</span>
              </article>
            </div>
          </div>

          <div class="admin-panel dashboard-panel-section">
            <div class="panel-header">
              <h2>Últimas visitas a afiliados</h2>
            </div>
            <div class="admin-table-wrapper">
              <table class="admin-table" id="tabla-visitas-afiliados">
                <thead>
                  <tr>
                    <th>Afiliado</th>
                    <th>Usuario / IP</th>
                    <th>Fecha</th>
                    <th>Hace</th>
                  </tr>
                </thead>
                <tbody></tbody>
              </table>
            </div>
            <div id="pagination-visitas-afiliados" class="pagination-container"></div>
          </div>
        </div>

        <div class="dd-tab-panel" data-tab-panel="app" role="tabpanel">
          <div class="dashboard-kpi-block">
            <div class="cards-grid">
              <article class="kpi-card">
                <h3>Aperturas hoy</h3>
                <p class="kpi-number" id="kpi-pwa-aperturas-hoy">-</p>
                <span class="kpi-label">Usuarios que abrieron la app instalada</span>
              </article>

              <article class="kpi-card">
                <h3>Hoy</h3>
                <p class="kpi-number" id="kpi-pwa-hoy">-</p>
                <span class="kpi-label">Nuevas instalaciones hoy</span>
              </article>

              <article class="kpi-card">
                <h3>Este mes</h3>
                <p class="kpi-number" id="kpi-pwa-mes">-</p>
                <span class="kpi-label">Instalaciones del mes actual</span>
              </article>

              <article class="kpi-card">
                <h3>Total instalaciones</h3>
                <p class="kpi-number" id="kpi-pwa-total">-</p>
                <span class="kpi-label">Dispositivos con la app instalada</span>
              </article>
            </div>
          </div>

          <div class="admin-panel dashboard-panel-section">
            <div class="admin-table-wrapper">
              <table class="admin-table" id="tabla-pwa-plataformas">
                <thead>
                  <tr>
                    <th>Plataforma</th>
                    <th>Instalaciones</th>
                  </tr>
                </thead>
                <tbody></tbody>
              </table>
            </div>
            <div id="pagination-pwa-plataformas" class="pagination-container"></div>
          </div>

          <div class="admin-panel dashboard-panel-section">
            <div class="panel-header">
              <h2>Últimas instalaciones</h2>
            </div>
            <div class="admin-table-wrapper">
              <table class="admin-table" id="tabla-pwa-ultimas">
                <thead>
                  <tr>
                    <th>Fecha</th>
                    <th>Plataforma</th>
                    <th>Navegador</th>
                  </tr>
                </thead>
                <tbody></tbody>
              </table>
            </div>
            <div id="pagination-pwa-ultimas" class="pagination-container"></div>
          </div>
        </div>

        <div class="dd-tab-panel" data-tab-panel="busquedas" role="tabpanel">
          <div class="admin-panel dashboard-panel-section">
            <div class="admin-filters admin-filters--inline-title" data-admin-filters>
              <div class="panel-header admin-filters__header">
                <h2>Búsquedas realizadas</h2>
                <div class="admin-filters__actions">
                  <button type="button" class="btn secondary small admin-filters__toggle" aria-expanded="false" aria-controls="dd-busquedas-filters">
                    <i class="fas fa-filter"></i> Filtros
                    <span class="admin-filters__badge" hidden>0</span>
                  </button>
                </div>
              </div>

              <div class="admin-filters__panel filters-bar" id="dd-busquedas-filters" hidden>
                <div class="filter-group">
                  <label for="filtro-termino">Término</label>
                  <input type="text" id="filtro-termino" class="filter-input" placeholder="Buscar término…" maxlength="255">
                </div>
                <div class="filter-group">
                  <label for="filtro-fecha-desde">Desde</label>
                  <input type="date" id="filtro-fecha-desde" class="filter-input">
                </div>
                <div class="filter-group">
                  <label for="filtro-fecha-hasta">Hasta</label>
                  <input type="date" id="filtro-fecha-hasta" class="filter-input">
                </div>
                <div class="filter-group filter-actions">
                  <button type="button" class="btn primary small" id="btn-filtrar-busquedas" data-filters-apply>Filtrar</button>
                  <button type="button" class="btn secondary small" id="btn-limpiar-busquedas">Limpiar</button>
                </div>
              </div>
            </div>

            <div class="admin-table-wrapper">
              <table class="admin-table" id="tabla-busquedas">
                <thead>
                  <tr>
                    <th>Término</th>
                    <th>Resultados</th>
                    <th>Origen</th>
                    <th>Usuario / IP</th>
                    <th>Fecha</th>
                    <th>Hace</th>
                  </tr>
                </thead>
                <tbody></tbody>
              </table>
            </div>
            <div id="pagination-busquedas" class="pagination-container"></div>
          </div>
        </div>

        <div class="dd-tab-panel" data-tab-panel="eventos" role="tabpanel">
          <div class="dashboard-kpi-block">
            <div class="cards-grid">
              <article class="kpi-card">
                <h3>Eventos activos</h3>
                <p class="kpi-number" id="kpi-eventos-activos">-</p>
                <span class="kpi-label">
                  Publicados y visibles —
                  <a href="../eventos_locales/eventos_locales.php">Ver eventos</a>
                </span>
              </article>

              <article class="kpi-card">
                <h3>Solicitudes eventos</h3>
                <p class="kpi-number warning" id="kpi-solicitudes-eventos">-</p>
                <span class="kpi-label">
                  Pendientes de revisión —
                  <a href="../eventos_locales/eventos_locales.php">Ver eventos</a>
                </span>
              </article>
            </div>
          </div>
        </div>
      </section>
    </main>
  </div>
  <script src="<?= autoVer('js/dashboard_directorio.js') ?>" defer></script>
</body>
</html>

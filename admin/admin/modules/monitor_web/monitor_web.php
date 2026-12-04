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
  <title>Panel Administrador - Monitor Web</title>
</head>
<body>
  <div class="admin-layout">

    <?php $currentPage = 'monitor_web'; include '../../includes/sidebar.php'; ?>

    <main class="admin-main">
      <header class="admin-header">
        <div class="admin-header__row">
          <div>
            <h1>Monitor Web</h1>
            <p class="admin-subtitle">Diagnóstico de base de datos, almacenamiento, sistema, baneo de IP y puntos críticos</p>
          </div>
          <div class="admin-header__actions">
            <button type="button" class="btn secondary small" id="btn-monitor-limpiar-cache" title="Vaciar caché de aplicación (core/cache/data)">
              <i class="fas fa-broom" aria-hidden="true"></i> Limpiar caché
            </button>
            <button type="button" class="btn secondary small" id="btn-monitor-refresh" title="Forzar nuevo escaneo">
              <i class="fas fa-rotate" aria-hidden="true"></i>
            </button>
          </div>
        </div>
        <p class="admin-meta" id="monitor-scanned-at" aria-live="polite"></p>
      </header>

      <section class="admin-content" id="monitor-web-content">
        <div id="admin-message" class="admin-message" style="display:none;" role="alert"></div>

        <div class="dashboard-kpi-block">
          <h2 class="dashboard-kpi-block__title">Resumen</h2>
          <div class="cards-grid">
            <article class="kpi-card">
              <h3>Base de datos</h3>
              <p class="kpi-number" id="kpi-db-size">—</p>
              <span class="kpi-label" id="kpi-db-tables">Tablas: —</span>
            </article>
            <article class="kpi-card">
              <h3>Imágenes (img/)</h3>
              <p class="kpi-number" id="kpi-img-size">—</p>
              <span class="kpi-label">Almacenamiento de archivos subidos</span>
            </article>
            <article class="kpi-card">
              <h3>Caché archivo</h3>
              <p class="kpi-number" id="kpi-cache-size">—</p>
              <span class="kpi-label">core/cache/data</span>
            </article>
            <article class="kpi-card">
              <h3>Disco libre</h3>
              <p class="kpi-number" id="kpi-disk-free">—</p>
              <span class="kpi-label" id="kpi-disk-total">Total: —</span>
            </article>
            <article class="kpi-card">
              <h3>PHP</h3>
              <p class="kpi-number" id="kpi-php-version" style="font-size:1.4rem;">—</p>
              <span class="kpi-label" id="kpi-memcached">Memcached: —</span>
            </article>
            <article class="kpi-card">
              <h3>Alertas críticas</h3>
              <p class="kpi-number warning" id="kpi-alertas-count">—</p>
              <span class="kpi-label">Puntos que requieren atención</span>
            </article>
            <article class="kpi-card">
              <h3>IPs ban activas</h3>
              <p class="kpi-number" id="kpi-ip-ban-count">—</p>
              <span class="kpi-label">Bloqueos de acceso vigentes</span>
            </article>
          </div>
        </div>

        <div class="admin-panel dashboard-panel-section" style="margin-top:24px;">
          <div class="panel-header">
            <h2>Puntos críticos</h2>
          </div>
          <div id="monitor-criticos-list" class="monitor-alert-list" aria-live="polite">
            <p class="admin-muted">Cargando alertas…</p>
          </div>
        </div>

        <div class="admin-panel dashboard-panel-section" style="margin-top:24px;">
          <div class="admin-filters admin-filters--inline-title" data-admin-filters>
            <div class="panel-header admin-filters__header">
              <div class="panel-header__title-row">
                <h2>Base de datos — tablas</h2>
                <button type="button"
                        class="btn secondary small admin-filters__toggle"
                        aria-expanded="false"
                        aria-controls="monitor-tablas-filters">
                  <i class="fas fa-filter" aria-hidden="true"></i> Filtros
                  <span class="admin-filters__badge" hidden>0</span>
                </button>
              </div>
            </div>
            <div class="admin-filters__panel filters-bar" id="monitor-tablas-filters" hidden>
              <div class="filter-group">
                <label for="filter-tabla-nombre">Nombre de tabla</label>
                <input type="search" id="filter-tabla-nombre" class="filter-input filter-input--md" placeholder="Buscar tabla…" autocomplete="off">
              </div>
              <div class="filter-group filter-group--actions">
                <button type="button" class="btn primary small" id="btn-filtrar-tablas" data-filters-apply>Aplicar</button>
                <button type="button" class="btn secondary small" id="btn-limpiar-tablas">Limpiar</button>
              </div>
            </div>
          </div>
          <p class="admin-muted" id="monitor-tablas-nota" style="margin:0 0 12px;font-size:0.85rem;"></p>
          <div class="admin-table-wrapper">
            <table class="admin-table" id="tabla-monitor-db">
              <thead>
                <tr>
                  <th class="sortable" data-sort="table_name">Tabla <span class="sort-icon"></span></th>
                  <th class="sortable" data-sort="approx_rows">Filas ~ <span class="sort-icon"></span></th>
                  <th class="sortable" data-sort="data_bytes">Datos <span class="sort-icon"></span></th>
                  <th class="sortable" data-sort="index_bytes">Índices <span class="sort-icon"></span></th>
                  <th class="sortable desc" data-sort="total_bytes">Total <span class="sort-icon"></span></th>
                  <th class="sortable" data-sort="engine">Motor <span class="sort-icon"></span></th>
                  <th class="sortable" data-sort="nivel">Estado <span class="sort-icon"></span></th>
                </tr>
              </thead>
              <tbody>
                <tr><td colspan="7">Cargando…</td></tr>
              </tbody>
            </table>
          </div>
          <div id="pagination-container" class="pagination-container"></div>
        </div>

        <div class="admin-panel dashboard-panel-section" style="margin-top:24px;">
          <div class="panel-header">
            <h2>Almacenamiento por carpetas</h2>
          </div>
          <p class="admin-muted" id="monitor-img-total" style="margin:0 0 12px;font-size:0.85rem;"></p>
          <div class="admin-table-wrapper">
            <table class="admin-table" id="tabla-monitor-carpetas">
              <thead>
                <tr>
                  <th class="sortable" data-sort="path">Carpeta <span class="sort-icon"></span></th>
                  <th class="sortable" data-sort="files">Archivos <span class="sort-icon"></span></th>
                  <th class="sortable desc" data-sort="bytes">Tamaño <span class="sort-icon"></span></th>
                  <th class="sortable" data-sort="pct_img">% de img/ <span class="sort-icon"></span></th>
                  <th class="sortable" data-sort="nivel">Estado <span class="sort-icon"></span></th>
                </tr>
              </thead>
              <tbody>
                <tr><td colspan="5">Cargando…</td></tr>
              </tbody>
            </table>
          </div>
        </div>

        <div class="admin-panel dashboard-panel-section" style="margin-top:24px;">
          <div class="panel-header">
            <h2>Sistema y caché</h2>
          </div>
          <div class="admin-table-wrapper">
            <table class="admin-table" id="tabla-monitor-sistema">
              <thead>
                <tr>
                  <th>Check</th>
                  <th>Valor</th>
                  <th>Detalle</th>
                  <th>Estado</th>
                </tr>
              </thead>
              <tbody>
                <tr><td colspan="4">Cargando…</td></tr>
              </tbody>
            </table>
          </div>
        </div>

        <div class="admin-panel dashboard-panel-section" style="margin-top:24px;" id="monitor-ip-ban-panel">
          <div class="panel-header">
            <h2>Baneo de IP</h2>
          </div>
          <p class="admin-muted" style="margin:0 0 12px;font-size:0.85rem;">
            Bloqueo manual o automático ante ataques y abusos. El panel admin no se bloquea. Localhost no se puede banear.
          </p>

          <form id="form-ip-ban" class="panel-form" style="margin-bottom:20px;">
            <fieldset class="form-section">
              <legend>Banear IP</legend>
              <div class="form-row">
                <div class="form-group">
                  <label for="ban-ip">Dirección IP</label>
                  <input type="text" id="ban-ip" name="ip" class="filter-input" placeholder="Ej. 203.0.113.10" required maxlength="45" autocomplete="off">
                </div>
                <div class="form-group">
                  <label for="ban-duracion">Duración</label>
                  <select id="ban-duracion" name="duracion" class="filter-input">
                    <option value="indefinido">Indefinido</option>
                    <option value="6h">6 horas</option>
                    <option value="24h" selected>24 horas</option>
                    <option value="7d">7 días</option>
                  </select>
                </div>
              </div>
              <div class="form-row">
                <div class="form-group" style="flex:1;">
                  <label for="ban-motivo">Motivo</label>
                  <input type="text" id="ban-motivo" name="motivo" class="filter-input" placeholder="Motivo del bloqueo" maxlength="500" autocomplete="off">
                </div>
                <div class="form-group filter-group--actions" style="align-self:flex-end;">
                  <button type="submit" class="btn primary small" id="btn-banear-ip">Banear</button>
                </div>
              </div>
            </fieldset>
          </form>

          <div class="admin-table-wrapper">
            <table class="admin-table" id="tabla-ip-bans">
              <thead>
                <tr>
                  <th>IP</th>
                  <th>Motivo</th>
                  <th>Origen</th>
                  <th>Expira</th>
                  <th>Creado</th>
                  <th>Acciones</th>
                </tr>
              </thead>
              <tbody>
                <tr><td colspan="6">Cargando…</td></tr>
              </tbody>
            </table>
          </div>

          <div class="panel-header" style="margin-top:20px;">
            <h3 style="margin:0;font-size:1rem;">Eventos recientes (seguimiento)</h3>
          </div>
          <div class="form-row" style="margin:8px 0 12px;gap:8px;align-items:flex-end;">
            <div class="form-group">
              <label for="filter-eventos-ip">Filtrar por IP</label>
              <input type="search" id="filter-eventos-ip" class="filter-input filter-input--md" placeholder="Opcional…" autocomplete="off">
            </div>
            <div class="form-group filter-group--actions">
              <button type="button" class="btn secondary small" id="btn-cargar-eventos">Ver eventos</button>
            </div>
          </div>
          <div class="admin-table-wrapper">
            <table class="admin-table" id="tabla-ip-eventos">
              <thead>
                <tr>
                  <th>Fecha</th>
                  <th>IP</th>
                  <th>Tipo</th>
                  <th>Detalle</th>
                  <th>Ruta</th>
                </tr>
              </thead>
              <tbody>
                <tr><td colspan="5">Usa «Ver eventos» para cargar el seguimiento.</td></tr>
              </tbody>
            </table>
          </div>
        </div>
      </section>
    </main>
  </div>
  <style>
    .admin-header__row { display:flex; flex-wrap:wrap; align-items:flex-start; justify-content:space-between; gap:12px; }
    .admin-header__actions { flex-shrink:0; display:flex; flex-wrap:wrap; gap:8px; align-items:center; }
    .admin-meta { margin:8px 0 0; font-size:0.85rem; color:var(--color-text-medium,#666); }
    .admin-muted { color:var(--color-text-medium,#666); }
    .monitor-alert-list { display:flex; flex-direction:column; gap:10px; padding:0 4px 8px; }
    .monitor-alert { border:1px solid var(--color-border-light,#e8e8e8); border-radius:10px; padding:12px 14px; background:#fff; border-left-width:4px; }
    .monitor-alert--alta { border-left-color:#b42318; }
    .monitor-alert--media { border-left-color:#b54708; }
    .monitor-alert--baja { border-left-color:#b9984b; }
    .monitor-alert__title { margin:0 0 4px; font-weight:700; font-size:0.95rem; }
    .monitor-alert__detail { margin:0 0 6px; font-size:0.88rem; color:var(--color-text-medium,#666); }
    .monitor-alert__rec { margin:0; font-size:0.85rem; }
    .monitor-badge { display:inline-block; padding:2px 8px; border-radius:999px; font-size:0.75rem; font-weight:600; text-transform:uppercase; }
    .monitor-badge--ok { background:#ecfdf3; color:#027a48; }
    .monitor-badge--media { background:#fff6ed; color:#b54708; }
    .monitor-badge--alta { background:#fef3f2; color:#b42318; }
    .monitor-badge--baja { background:#fffaeb; color:#93370d; }
    .monitor-badge--off { background:#f2f4f7; color:#667085; }
  </style>
  <script src="<?= autoVer('js/monitor_web.js') ?>" defer></script>
</body>
</html>

<?php
declare(strict_types=1);

require_once __DIR__ . '/../../../includes/security_helper.php';
security_session_start();
if (!isset($_SESSION['usuario']) || (string) ($_SESSION['usuario']['rol'] ?? '') !== 'admin') {
    header('Location: ../../index.php');
    exit;
}
require_once __DIR__ . '/../../../core/config_load.php';
include '../../includes/head_setup.php';
$currentPage = 'marketplace';
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Marketplace</title>
  <style>
    .mp-tabs { display:flex; gap:6px; margin-bottom:-16px; flex-wrap:wrap; }
    .mp-tab { background:#fff; border:1px solid #e2e8f0; border-radius:8px; padding:8px 14px; cursor:pointer; font-weight:600; color:#475569; }
    .mp-tab.active { background:var(--admin-primary,#B9984B); color:#fff; border-color:var(--admin-primary,#B9984B); }
    .mp-thumb { width:48px; height:48px; object-fit:cover; border-radius:6px; border:1px solid #e2e8f0; display:block; }
    .mp-thumb--lg { width:80px; height:80px; }
    .mp-thumb-btn {
      display:inline-block; padding:0; border:0; background:none; cursor:zoom-in;
      border-radius:6px; line-height:0; vertical-align:middle;
    }
    .mp-thumb-btn:hover .mp-thumb { box-shadow: 0 0 0 2px var(--admin-primary,#B9984B); }
    body.mp-admin-lightbox-open { overflow: hidden; }
    .mp-admin-lightbox {
      position:fixed; inset:0; z-index:10050; display:flex; align-items:center; justify-content:center;
      padding:16px; box-sizing:border-box;
    }
    .mp-admin-lightbox[hidden] { display:none !important; }
    .mp-admin-lightbox__backdrop {
      position:absolute; inset:0; background:rgba(15,15,15,.82); cursor:pointer;
    }
    .mp-admin-lightbox__box {
      position:relative; z-index:1; width:90vw; height:90vh;
      max-width:calc(100vw - 32px); max-height:calc(100vh - 32px);
      display:flex; align-items:center; justify-content:center;
    }
    .mp-admin-lightbox__box img {
      max-width:90vw; max-height:90vh; object-fit:contain; display:block;
    }
    .mp-admin-lightbox__close,
    .mp-admin-lightbox__nav {
      position:absolute; z-index:2; width:40px; height:40px; border:0; border-radius:999px;
      background:rgba(15,23,42,.7); color:#fff; cursor:pointer;
    }
    .mp-admin-lightbox__close { top:12px; right:12px; }
    .mp-admin-lightbox__nav { top:50%; transform:translateY(-50%); }
    .mp-admin-lightbox__nav--prev { left:12px; }
    .mp-admin-lightbox__nav--next { right:12px; }
    .mp-badge { display:inline-block; padding:2px 8px; border-radius:999px; font-size:0.75rem; font-weight:700; }
    .mp-badge--activo { background:#dcfce7; color:#166534; }
    .mp-badge--pausado { background:#f1f5f9; color:#475569; }
    .mp-badge--suspendido { background:#fee2e2; color:#991b1b; }
    .mp-badge--nuevo { background:#dc2626; color:#fff; }
    tr.mp-row-nuevo { background:#fff7ed; }
    .mp-titulo-link { font-weight:700; color:#1e293b; text-decoration:none; }
    .mp-titulo-link:hover { color:var(--admin-primary,#B9984B); text-decoration:underline; }
  </style>
</head>
<body>
<div class="admin-layout">
  <?php include '../../includes/sidebar.php'; ?>
  <main class="admin-main">
    <header class="admin-header">
      <h1><i class="fas fa-store"></i> Marketplace</h1>
      <p class="admin-subtitle">Los anuncios se publican solos. El globo rojo marca los nuevos para que puedas revisarlos.</p>
    </header>
    <section class="admin-content">
      <div id="mp-message" class="admin-message" style="display:none;"></div>

      <div class="mp-tabs" id="mp-tabs">
        <button type="button" class="mp-tab active" data-tab="productos">Productos</button>
        <button type="button" class="mp-tab" data-tab="categorias">Categorías</button>
        <button type="button" class="mp-tab" data-tab="valoraciones">Valoraciones</button>
        <button type="button" class="mp-tab" data-tab="reportes">Reportes</button>
        <button type="button" class="mp-tab" data-tab="config">Configuración</button>
      </div>

      <div class="admin-panel" id="panel-mp-productos">
        <div class="admin-filters admin-filters--inline-title" data-admin-filters>
          <div class="panel-header admin-filters__header">
            <div class="panel-header__title-row">
              <h2>Anuncios</h2>
              <button type="button" class="btn secondary small admin-filters__toggle" aria-expanded="false" aria-controls="mp-filters">
                <i class="fas fa-filter" aria-hidden="true"></i> Filtros
              </button>
            </div>
          </div>
          <div class="admin-filters__panel filters-bar" id="mp-filters" hidden>
            <div class="filter-group">
              <label for="mp-f-q">Buscar</label>
              <input type="search" id="mp-f-q" class="filter-input" placeholder="Título, vendedor…">
            </div>
            <div class="filter-group">
              <label for="mp-f-estado">Estado</label>
              <select id="mp-f-estado" class="filter-input">
                <option value="">Todos</option>
                <option value="activo">Activo</option>
                <option value="pausado">Pausado</option>
                <option value="suspendido">Suspendido</option>
              </select>
            </div>
            <div class="filter-group">
              <label for="mp-f-categoria">Categoría</label>
              <select id="mp-f-categoria" class="filter-input"><option value="0">Todas</option></select>
            </div>
            <div class="filter-group">
              <label for="mp-f-revision">Revisión</label>
              <select id="mp-f-revision" class="filter-input">
                <option value="">Todos</option>
                <option value="nuevos">Nuevos</option>
              </select>
            </div>
            <div class="filter-group filter-group--actions">
              <button type="button" id="mp-btn-filtrar" class="btn primary small">Aplicar</button>
              <button type="button" id="mp-btn-limpiar" class="btn secondary small">Limpiar</button>
            </div>
          </div>
        </div>
        <div class="admin-table-wrapper">
          <table class="admin-table" id="tabla-mp">
            <thead>
              <tr>
                <th></th>
                <th>Título</th>
                <th>Vendedor</th>
                <th>Precio</th>
                <th>Estado</th>
                <th>Visitas</th>
                <th>Acciones</th>
              </tr>
            </thead>
            <tbody></tbody>
          </table>
        </div>
        <div id="pagination-mp"></div>
      </div>

      <div class="admin-panel" id="panel-mp-categorias" style="display:none;">
        <div class="panel-header">
          <h2>Categorías</h2>
          <button type="button" class="btn primary" id="btn-mp-cat-nueva"><i class="fas fa-plus"></i> Nueva categoría</button>
        </div>
        <div id="mp-cat-list"></div>
      </div>

      <div class="admin-panel" id="panel-mp-cat-form" style="display:none;">
        <div class="panel-header"><h2 id="mp-cat-form-title">Nueva categoría</h2></div>
        <form id="form-mp-cat" class="panel-form">
          <input type="hidden" name="id_categoria" id="mp-cat-id" value="0">
          <fieldset class="form-section">
            <legend>Datos</legend>
            <div class="form-row">
              <div class="form-group"><label for="mp-cat-nombre">Nombre *</label><input type="text" id="mp-cat-nombre" name="nombre" required maxlength="120"></div>
              <div class="form-group"><label for="mp-cat-icono">Icono FA</label><input type="text" id="mp-cat-icono" name="icono" maxlength="64" placeholder="fa-tag"></div>
              <div class="form-group"><label for="mp-cat-orden">Orden</label><input type="number" id="mp-cat-orden" name="orden" min="0" value="0"></div>
              <div class="form-group"><label for="mp-cat-estado">Estado</label>
                <select id="mp-cat-estado" name="estado"><option value="activo">Activo</option><option value="inactivo">Inactivo</option></select>
              </div>
            </div>
          </fieldset>
          <div class="form-actions">
            <button type="submit" class="btn primary">Guardar</button>
            <button type="button" class="btn secondary" id="mp-cat-cancelar">Cancelar</button>
          </div>
        </form>
      </div>

      <div class="admin-panel" id="panel-mp-valoraciones" style="display:none;">
        <div class="admin-filters admin-filters--inline-title" data-admin-filters data-mp-val-filters>
          <div class="panel-header admin-filters__header">
            <div class="panel-header__title-row">
              <h2>Valoraciones a vendedores</h2>
              <button type="button" class="btn secondary small admin-filters__toggle" aria-expanded="false" aria-controls="mp-val-filters">
                <i class="fas fa-filter" aria-hidden="true"></i> Filtros
              </button>
            </div>
          </div>
          <div class="admin-filters__panel filters-bar" id="mp-val-filters" hidden>
            <div class="filter-group">
              <label for="mp-val-q">Buscar</label>
              <input type="search" id="mp-val-q" class="filter-input" placeholder="Vendedor, autor, comentario…">
            </div>
            <div class="filter-group">
              <label for="mp-val-estado">Estado</label>
              <select id="mp-val-estado" class="filter-input">
                <option value="">Todos</option>
                <option value="activo">Activo</option>
                <option value="oculto">Oculto</option>
              </select>
            </div>
            <div class="filter-group filter-group--actions">
              <button type="button" id="mp-val-filtrar" class="btn primary small">Aplicar</button>
              <button type="button" id="mp-val-limpiar" class="btn secondary small">Limpiar</button>
            </div>
          </div>
        </div>
        <div class="admin-table-wrapper">
          <table class="admin-table" id="tabla-mp-val">
            <thead>
              <tr>
                <th>Vendedor</th>
                <th>Autor</th>
                <th>Nota</th>
                <th>Comentario</th>
                <th>Estado</th>
                <th>Fecha</th>
                <th>Acciones</th>
              </tr>
            </thead>
            <tbody></tbody>
          </table>
        </div>
        <div id="pagination-mp-val"></div>
      </div>

      <div class="admin-panel" id="panel-mp-reportes" style="display:none;">
        <div class="admin-filters admin-filters--inline-title" data-admin-filters data-mp-rep-filters>
          <div class="panel-header admin-filters__header">
            <div class="panel-header__title-row">
              <h2>Reportes de vendedores</h2>
              <button type="button" class="btn secondary small admin-filters__toggle" aria-expanded="false" aria-controls="mp-rep-filters">
                <i class="fas fa-filter" aria-hidden="true"></i> Filtros
              </button>
            </div>
          </div>
          <div class="admin-filters__panel filters-bar" id="mp-rep-filters" hidden>
            <div class="filter-group">
              <label for="mp-rep-q">Buscar</label>
              <input type="search" id="mp-rep-q" class="filter-input" placeholder="Vendedor, autor…">
            </div>
            <div class="filter-group">
              <label for="mp-rep-estado">Estado</label>
              <select id="mp-rep-estado" class="filter-input">
                <option value="">Todos</option>
                <option value="pendiente" selected>Pendiente</option>
                <option value="revisado">Revisado</option>
              </select>
            </div>
            <div class="filter-group filter-group--actions">
              <button type="button" id="mp-rep-filtrar" class="btn primary small">Aplicar</button>
              <button type="button" id="mp-rep-limpiar" class="btn secondary small">Limpiar</button>
            </div>
          </div>
        </div>
        <div class="admin-table-wrapper">
          <table class="admin-table" id="tabla-mp-rep">
            <thead>
              <tr>
                <th>Vendedor</th>
                <th>Reportado por</th>
                <th>Motivo</th>
                <th>Detalle</th>
                <th>Anuncio</th>
                <th>Estado</th>
                <th>Fecha</th>
                <th>Acciones</th>
              </tr>
            </thead>
            <tbody></tbody>
          </table>
        </div>
        <div id="pagination-mp-rep"></div>
      </div>

      <div class="admin-panel" id="panel-mp-config" style="display:none;">
        <div class="panel-header"><h2>Configuración</h2></div>
        <form id="form-mp-config" class="panel-form">
          <fieldset class="form-section">
            <legend>Marketplace</legend>
            <div class="form-row">
              <div class="form-group">
                <label><input type="checkbox" id="mp-cfg-activo" name="activo" value="1"> Marketplace activo</label>
              </div>
              <div class="form-group">
                <label for="mp-cfg-max">Máx. publicaciones por usuario</label>
                <input type="number" id="mp-cfg-max" name="max_publicaciones" min="1" max="200" value="20">
              </div>
            </div>
          </fieldset>
          <div class="form-actions">
            <button type="submit" class="btn primary"><i class="fas fa-save"></i> Guardar</button>
          </div>
        </form>
      </div>

      <div class="admin-panel" id="panel-mp-detalle" style="display:none;">
        <div class="panel-header"><h2 id="mp-det-titulo">Detalle</h2></div>
        <div id="mp-det-body"></div>
        <div class="form-actions" style="margin-top:14px;">
          <button type="button" class="btn secondary" id="mp-det-cerrar">Cerrar</button>
        </div>
      </div>
    </section>
  </main>
</div>
<div class="mp-admin-lightbox" id="mp-admin-lightbox" hidden>
  <div class="mp-admin-lightbox__backdrop" data-mp-lb-close tabindex="-1"></div>
  <div class="mp-admin-lightbox__box" role="dialog" aria-modal="true" aria-label="Imagen ampliada">
    <button type="button" class="mp-admin-lightbox__close" data-mp-lb-close aria-label="Cerrar">
      <i class="fas fa-times" aria-hidden="true"></i>
    </button>
    <button type="button" class="mp-admin-lightbox__nav mp-admin-lightbox__nav--prev" id="mp-admin-lb-prev" hidden aria-label="Imagen anterior">
      <i class="fas fa-chevron-left" aria-hidden="true"></i>
    </button>
    <button type="button" class="mp-admin-lightbox__nav mp-admin-lightbox__nav--next" id="mp-admin-lb-next" hidden aria-label="Imagen siguiente">
      <i class="fas fa-chevron-right" aria-hidden="true"></i>
    </button>
    <img id="mp-admin-lightbox-img" alt="">
  </div>
</div>
<script src="<?= autoVer('js/marketplace.js') ?>" defer></script>
</body>
</html>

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
  <title>Guía Turística</title>
<link rel="stylesheet" href="<?= autoVer('/themes/' . THEME_NAME . '/styles/afiliado-qr.css') ?>">
<style>
.admin-table__actions { white-space: nowrap; vertical-align: middle; }
.admin-table__actions .btn { min-width: 36px; padding: 6px 10px; }
#tabla-guia td { vertical-align: middle; }
#panel-gp-list #tabla-guia tbody tr:last-child td { border-bottom: none; }
.tabla-guia-thumb { width:56px; height:36px; object-fit:cover; border-radius:4px; }
.gp-map-wrap { position:relative; width:100%; margin-top:8px; }
.gp-map { width:100%; height:320px; border-radius:8px; border:1px solid #e5e7eb; background:#f3f4f6; }
.gp-map-pin { position:absolute; left:50%; top:50%; transform:translate(-50%,-100%); font-size:2rem; line-height:1; color:#dc2626; pointer-events:none; z-index:2; filter:drop-shadow(0 2px 3px rgba(0,0,0,.28)); }
.gp-gestor-row { display:flex; gap:8px; align-items:center; flex-wrap:wrap; }
.gp-gestor-row .filter-input { flex:1; min-width:200px; }
.gp-codigo-row { display:flex; gap:8px; align-items:center; flex-wrap:wrap; }
.gp-codigo-row .filter-input { flex:1; min-width:160px; font-family:ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; letter-spacing:0.08em; }
.gp-gestor-sugerencias { list-style:none; margin:6px 0 0; padding:0; border:1px solid #e5e7eb; border-radius:8px; max-height:180px; overflow:auto; background:#fff; }
.gp-gestor-sugerencias li button { display:block; width:100%; text-align:left; padding:8px 12px; border:none; background:transparent; cursor:pointer; }
.gp-gestor-sugerencias li button:hover { background:#f3f4f6; }
.gp-qr-row { display:flex; flex-wrap:wrap; gap:10px; align-items:center; margin-top:4px; }
</style>
</head>
<body>
<div class="admin-layout">
<?php $currentPage = 'guia_turistica'; include '../../includes/sidebar.php'; ?>
<main class="admin-main">
  <header class="admin-header">
    <h1>Guía Turística</h1>
    <p class="admin-subtitle">Puntos de interés turístico en el mapa de Chincha.</p>
  </header>
  <section class="admin-content">
    <div id="gp-msg" class="admin-message" style="display:none"></div>

    <div class="admin-panel" id="panel-gp-list">
      <div class="admin-filters admin-filters--inline-title" data-admin-filters>
        <div class="panel-header admin-filters__header">
          <div class="panel-header__title-row">
            <h2>Listado de puntos</h2>
            <button type="button" class="btn secondary small admin-filters__toggle" aria-expanded="false" aria-controls="gp-filters">
              <i class="fas fa-filter" aria-hidden="true"></i> Filtros
            </button>
          </div>
          <button type="button" id="btn-nuevo-gp" class="btn primary"><i class="fas fa-plus"></i> Nuevo punto</button>
        </div>
        <div class="admin-filters__panel filters-bar" id="gp-filters" hidden>
          <div class="filter-group">
            <label for="gp-busqueda">Búsqueda</label>
            <input type="text" id="gp-busqueda" class="filter-input filter-input--md" placeholder="Nombre o slug...">
          </div>
          <div class="filter-group">
            <label for="gp-filtro-tipo">Tipo</label>
            <select id="gp-filtro-tipo" class="filter-input">
              <option value="">Todos</option>
              <option value="turismo">Turismo</option>
              <option value="arqueologico">Arqueológico</option>
              <option value="comercial">Gastronómico</option>
              <option value="estatal">Estatal</option>
              <option value="otro">Otro</option>
            </select>
          </div>
          <div class="filter-group">
            <label for="gp-filtro-estado">Estado</label>
            <select id="gp-filtro-estado" class="filter-input">
              <option value="">Todos</option>
              <option value="activo">Activo</option>
              <option value="inactivo">Inactivo</option>
            </select>
          </div>
          <div class="filter-group filter-actions">
            <button type="button" id="btn-buscar-gp" class="btn primary small"><i class="fas fa-search"></i> Buscar</button>
          </div>
        </div>
      </div>

      <div class="admin-table-wrapper">
        <table class="admin-table" id="tabla-guia">
          <thead>
            <tr>
              <th style="width:72px;">Imagen</th>
              <th class="sortable" data-sort="nombre">Nombre <span class="sort-icon"></span></th>
              <th class="sortable" data-sort="tipo">Tipo <span class="sort-icon"></span></th>
              <th class="sortable asc" data-sort="orden">Orden <span class="sort-icon"></span></th>
              <th class="sortable" data-sort="estado">Estado <span class="sort-icon"></span></th>
              <th class="sortable" data-sort="visitas">Visitas <span class="sort-icon"></span></th>
              <th>Gestor</th>
              <th>Acciones</th>
            </tr>
          </thead>
          <tbody></tbody>
        </table>
      </div>
      <div id="pagination-container"></div>
    </div>

    <div class="admin-panel" id="panel-gp-form" style="display:none;">
      <div class="panel-header">
        <h2 id="gp-form-title">Punto de interés</h2>
      </div>
      <form id="form-guia" class="panel-form panel-form-wide" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(security_csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="id_punto" id="gp-id" value="0">
        <input type="hidden" name="latitud" id="gp-lat">
        <input type="hidden" name="longitud" id="gp-lng">

        <fieldset class="form-section">
          <legend>Datos del punto</legend>
          <div class="form-row">
            <div class="form-group">
              <label for="gp-nombre">Nombre *</label>
              <input type="text" name="nombre" id="gp-nombre" required>
            </div>
            <div class="form-group">
              <label for="gp-slug">Slug</label>
              <input type="text" name="slug" id="gp-slug" placeholder="Se genera automáticamente si está vacío">
            </div>
          </div>
          <div class="form-row">
            <div class="form-group">
              <label for="gp-tipo">Tipo</label>
              <select name="tipo" id="gp-tipo">
                <option value="turismo">Turismo</option>
                <option value="arqueologico">Arqueológico</option>
                <option value="comercial">Gastronómico</option>
                <option value="estatal">Estatal</option>
                <option value="otro">Otro</option>
              </select>
            </div>
            <div class="form-group">
              <label for="gp-estado">Estado</label>
              <select name="estado" id="gp-estado">
                <option value="activo">Activo</option>
                <option value="inactivo">Inactivo</option>
              </select>
            </div>
            <div class="form-group">
              <label for="gp-orden">Orden</label>
              <input type="number" name="orden" id="gp-orden" value="0" min="0">
            </div>
          </div>
          <div class="form-row">
            <div class="form-group">
              <label for="gp-desc">Descripción</label>
              <textarea name="descripcion" id="gp-desc" rows="4"></textarea>
            </div>
          </div>
          <div class="form-row">
            <div class="form-group">
              <label for="gp-gestor-buscar">Usuario gestor (opcional)</label>
              <div class="gp-gestor-row">
                <input type="search" id="gp-gestor-buscar" class="filter-input" placeholder="Buscar por nombre o email..." autocomplete="off">
                <button type="button" class="btn secondary small" id="gp-gestor-quitar" title="Quitar gestor"><i class="fas fa-times" aria-hidden="true"></i></button>
              </div>
              <input type="hidden" name="id_usuario" id="gp-id-usuario" value="">
              <small class="form-hint" id="gp-gestor-label">Sin gestor asignado (solo admin edita el punto).</small>
              <ul id="gp-gestor-sugerencias" class="gp-gestor-sugerencias" hidden></ul>
            </div>
            <div class="form-group">
              <label for="gp-codigo-asociacion">Código de asociación</label>
              <div class="gp-codigo-row">
                <input type="text" id="gp-codigo-asociacion" class="filter-input" readonly autocomplete="off" placeholder="Se genera al guardar">
                <button type="button" class="btn secondary small" id="gp-codigo-copiar" title="Copiar código" disabled><i class="fas fa-copy" aria-hidden="true"></i></button>
                <button type="button" class="btn secondary small" id="gp-codigo-regenerar" title="Regenerar código" disabled><i class="fas fa-rotate" aria-hidden="true"></i></button>
              </div>
              <small class="form-hint" id="gp-codigo-hint">Comparte este código con quien gestionará el punto. Solo funciona mientras no haya gestor asignado.</small>
            </div>
          </div>
          <div class="form-row" id="gp-qr-wrap" hidden>
            <div class="form-group">
              <label>Código QR de la ficha pública</label>
              <div class="gp-qr-row">
                <button type="button" class="btn secondary small afiliado-qr-btn" id="gp-btn-qr" title="Ver código QR">
                  <i class="fas fa-qrcode" aria-hidden="true"></i> Ver código QR
                </button>
                <small class="form-hint" style="margin:0;">Mismo modal que la ficha de afiliado: descargar, imprimir o compartir el enlace del punto.</small>
              </div>
            </div>
          </div>
          <div class="form-row">
            <div class="form-group">
              <label for="gp-maps-360">Vista Google Maps 360°</label>
              <input type="url" name="url_maps_360" id="gp-maps-360" placeholder="https://maps.app.goo.gl/... o enlace de Street View">
              <small style="color:#6b7280; font-size:0.75rem;">Opcional. Pega el enlace de compartir de Google Maps (Street View / vista 360°) para mostrarlo en la ficha.</small>
            </div>
          </div>
        </fieldset>

        <fieldset class="form-section" id="gp-seccion-videos">
          <legend>Galería de videos</legend>
          <p class="form-hint" id="gp-videos-hint">Guarda el punto primero para agregar enlaces de YouTube a la galería.</p>
          <div id="gp-videos-panel" hidden>
            <div class="form-row gp-videos-add">
              <div class="form-group">
                <label for="gp-video-url">Enlace de YouTube</label>
                <input type="url" id="gp-video-url" placeholder="https://www.youtube.com/watch?v=... o https://youtu.be/..." autocomplete="off">
                <small style="color:#6b7280; font-size:0.75rem;">Pega el enlace del video. Puedes agregar varios.</small>
              </div>
              <div class="form-group gp-videos-add__action">
                <label aria-hidden="true">&nbsp;</label>
                <button type="button" class="btn secondary" id="gp-video-add-btn"><i class="fab fa-youtube" aria-hidden="true"></i> Agregar video</button>
              </div>
            </div>
            <div id="gp-videos-list" class="gp-videos-list" aria-live="polite"></div>
          </div>
        </fieldset>

        <fieldset class="form-section">
          <legend>Ubicación en el mapa</legend>
          <p class="form-hint">Mueve el mapa para colocar el indicador sobre la ubicación del punto turístico.</p>
          <div class="gp-map-wrap">
            <div id="map-gp" class="gp-map" role="application" aria-label="Mapa para seleccionar ubicación"></div>
            <i class="fas fa-map-marker-alt gp-map-pin" aria-hidden="true"></i>
          </div>
          <p class="form-hint" id="gp-coords-label" style="margin-top:8px"></p>
        </fieldset>

        <fieldset class="form-section" id="gp-seccion-imagen">
          <legend>Imagen principal</legend>
          <p class="form-hint" id="gp-imagen-hint">Guarda el punto primero para subir la imagen principal (WebP, máx. 5 MB).</p>
          <div id="gp-imagen-panel" hidden>
            <div class="form-group">
              <label for="gp-imagen-file">Imagen principal</label>
              <small style="color:#6b7280; font-size:0.75rem; display:block; margin-bottom:6px;">WebP, JPG o PNG. Clic en el recuadro para elegir archivo.</small>
              <div class="admin-media" data-gp-imagen-media>
                <label class="admin-media-tile" for="gp-imagen-file" title="Agregar o cambiar imagen">
                  <input type="file" id="gp-imagen-file" accept="image/jpeg,image/png,image/webp" class="admin-media-tile__input">
                  <span class="admin-media-tile__plus" aria-hidden="true"><i class="fas fa-plus"></i></span>
                  <img src="" alt="" class="admin-media-tile__img" id="gp-imagen-preview" hidden data-image-path="">
                </label>
                <button type="button" class="admin-media-clear" id="gp-imagen-clear" hidden aria-label="Quitar imagen" title="Quitar">&times;</button>
              </div>
            </div>
          </div>
        </fieldset>

        <fieldset class="form-section" id="gp-seccion-galeria">
          <legend>Galería de fotos</legend>
          <p class="form-hint" id="gp-galeria-hint">Guarda el punto primero para subir fotos a la galería (WebP, máx. 5 MB c/u).</p>
          <div id="gp-galeria-panel" hidden>
            <div class="admin-galeria" id="gp-galeria-wrap">
              <div id="gp-galeria-grid" class="admin-galeria__items"></div>
              <button type="button" class="admin-galeria__add" id="gp-galeria-add" title="Agregar fotos" aria-label="Agregar fotos">
                <span class="admin-media-tile__plus" aria-hidden="true"><i class="fas fa-plus"></i></span>
              </button>
            </div>
            <input type="file" id="gp-galeria-files" accept="image/jpeg,image/png,image/webp" multiple hidden>
          </div>
        </fieldset>

        <div class="form-actions" style="justify-content: flex-start;">
          <button type="submit" class="btn primary"><i class="fas fa-save"></i> Guardar</button>
          <button type="button" id="btn-cancel-gp" class="btn secondary">Cancelar</button>
        </div>
      </form>
    </div>
  </section>
</main>
</div>

<div id="gp-invitacion-modal" class="gp-invitacion-modal" hidden role="dialog" aria-modal="true" aria-labelledby="gp-invitacion-title">
  <div class="gp-invitacion-modal__backdrop" data-gp-invitacion-close aria-hidden="true"></div>
  <div class="gp-invitacion-modal__box">
    <button type="button" class="gp-invitacion-modal__close" data-gp-invitacion-close aria-label="Cerrar">&times;</button>
    <h2 id="gp-invitacion-title" class="gp-invitacion-modal__title">Enviar invitación de asociación</h2>
    <p class="gp-invitacion-modal__intro">Se enviará una carta de invitación con el código de asociación, el QR de la ficha y el enlace para crear cuenta en el portal.</p>
    <p class="gp-invitacion-modal__punto" id="gp-invitacion-punto"></p>
    <form id="gp-invitacion-form" novalidate>
      <input type="hidden" id="gp-invitacion-id" value="0">
      <label for="gp-invitacion-email">Correo del destinatario</label>
      <input type="email" id="gp-invitacion-email" class="filter-input" maxlength="255" autocomplete="email" placeholder="correo@ejemplo.com" required>
      <p id="gp-invitacion-msg" class="gp-invitacion-modal__msg" hidden role="alert"></p>
      <div class="gp-invitacion-modal__actions">
        <button type="button" class="btn secondary" data-gp-invitacion-close>Cancelar</button>
        <button type="submit" class="btn primary" id="gp-invitacion-submit"><i class="fas fa-paper-plane" aria-hidden="true"></i> Enviar invitación</button>
      </div>
    </form>
  </div>
</div>

<script>
function initMapGp() {
  if (typeof window._onGuiaMapReady === 'function') {
    window._onGuiaMapReady();
  }
}
</script>
<script src="https://maps.googleapis.com/maps/api/js?key=<?= google_maps_api_key_attr() ?>&callback=initMapGp" async defer></script>
<script src="<?= autoVer('/themes/' . THEME_NAME . '/assets/vendor/qrcode/qrcode.min.js') ?>" defer></script>
<script src="<?= autoVer('/js/afiliado_qr.js') ?>" defer></script>
<script src="<?= autoVer('js/guia_turistica.js') ?>" defer></script>
<style>
.gp-invitacion-modal {
  position: fixed;
  inset: 0;
  z-index: 12000;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 20px;
}
.gp-invitacion-modal[hidden] { display: none !important; }
.gp-invitacion-modal__backdrop {
  position: absolute;
  inset: 0;
  background: rgba(15, 23, 42, 0.5);
}
.gp-invitacion-modal__box {
  position: relative;
  width: min(100%, 440px);
  background: #fff;
  border-radius: 12px;
  padding: 22px 22px 18px;
  box-shadow: 0 20px 50px rgba(15, 23, 42, 0.25);
  box-sizing: border-box;
}
.gp-invitacion-modal__close {
  position: absolute;
  top: 10px;
  right: 12px;
  width: 34px;
  height: 34px;
  border: none;
  border-radius: 50%;
  background: #f3f4f6;
  color: #374151;
  font-size: 1.35rem;
  line-height: 1;
  cursor: pointer;
}
.gp-invitacion-modal__title {
  margin: 0 36px 8px 0;
  font-size: 1.15rem;
}
.gp-invitacion-modal__intro {
  margin: 0 0 10px;
  color: #4b5563;
  font-size: 0.92rem;
  line-height: 1.45;
}
.gp-invitacion-modal__punto {
  margin: 0 0 14px;
  font-weight: 600;
  color: #111827;
}
.gp-invitacion-modal__box label {
  display: block;
  margin-bottom: 6px;
  font-weight: 600;
}
.gp-invitacion-modal__box .filter-input {
  width: 100%;
  box-sizing: border-box;
}
.gp-invitacion-modal__msg {
  margin: 10px 0 0;
  font-size: 0.9rem;
}
.gp-invitacion-modal__msg.is-error { color: #b91c1c; }
.gp-invitacion-modal__msg.is-success { color: #047857; }
.gp-invitacion-modal__actions {
  display: flex;
  justify-content: flex-end;
  flex-wrap: wrap;
  gap: 10px;
  margin-top: 16px;
}
#gp-invitacion-submit.is-loading {
  display: inline-flex;
  align-items: center;
  gap: 8px;
}
body.gp-invitacion-modal-open { overflow: hidden; }
.gp-videos-add { align-items: flex-end; }
.gp-videos-add__action .btn { white-space: nowrap; }
.gp-videos-list { display: flex; flex-direction: column; gap: 10px; margin-top: 12px; }
.gp-video-card {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 10px 12px;
  border: 1px solid #e5e7eb;
  border-radius: 8px;
  background: #f9fafb;
}
.gp-video-card__icon {
  flex: 0 0 36px;
  width: 36px;
  height: 36px;
  display: flex;
  align-items: center;
  justify-content: center;
  border-radius: 8px;
  background: #fee2e2;
  color: #dc2626;
  font-size: 1.1rem;
}
.gp-video-card__main { flex: 1; min-width: 0; }
.gp-video-card__url {
  margin: 0;
  font-size: 0.85rem;
  word-break: break-all;
}
.gp-video-card__actions {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
}
@media (max-width: 640px) {
  .gp-video-card { flex-wrap: wrap; }
  .gp-video-card__actions { width: 100%; justify-content: flex-end; }
}
</style>
</body>
</html>

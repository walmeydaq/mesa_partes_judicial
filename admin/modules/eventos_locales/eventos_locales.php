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
require_once __DIR__ . '/../../../core/db.php';
require_once __DIR__ . '/../../../includes/evento_local_helper.php';
require_once __DIR__ . '/../../includes/media_tile_helper.php';
require_once __DIR__ . '/eventos_locales_model.php';

$solicitudes = eventos_locales_solicitudes_pendientes($pdo);
$categorias = eventos_locales_categorias_listar($pdo);

?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Eventos Locales</title>
</head>
<body>
<div class="admin-layout">
  <?php $currentPage = 'eventos_locales'; include '../../includes/sidebar.php'; ?>
  <main class="admin-main">
    <header class="admin-header">
      <h1>Eventos Locales</h1>
      <p class="admin-subtitle">Gestión de eventos publicados y solicitudes de la comunidad.</p>
    </header>

    <section class="admin-content">
      <div id="ev-msg" class="admin-message" style="display:none" role="status"></div>

      <div class="admin-panel" id="panel-ev-categorias" style="display:none;">
        <div class="panel-header" style="display:flex; justify-content:space-between; align-items:center; gap:12px; flex-wrap:wrap;">
          <h2>Tipos de evento</h2>
          <div style="display:flex; gap:8px; flex-wrap:wrap;">
            <button type="button" id="btn-ev-categoria-nuevo" class="btn primary small"><i class="fas fa-plus" aria-hidden="true"></i> Nuevo tipo</button>
            <button type="button" id="btn-ev-categorias-cerrar" class="btn secondary small">Volver</button>
          </div>
        </div>
        <p class="admin-subtitle" style="margin:0 0 12px; padding:0 16px;">Categorías que el usuario puede elegir al publicar un evento local.</p>

        <div class="admin-table-wrapper">
          <table class="admin-table" id="tabla-ev-categorias">
            <thead>
              <tr>
                <th>Nombre</th>
                <th>Slug</th>
                <th>Eventos</th>
                <th>Estado</th>
                <th style="text-align:center;">Acciones</th>
              </tr>
            </thead>
            <tbody></tbody>
          </table>
        </div>

        <div class="admin-panel" id="panel-ev-categoria-form" style="display:none; margin:16px; border:1px solid var(--color-border-light, #e5e7eb);">
          <div class="panel-header">
            <h2 id="ev-categoria-form-title">Nuevo tipo</h2>
          </div>
          <form id="form-ev-categoria" class="panel-form">
            <input type="hidden" id="ev-categoria-id" name="id_categoria" value="">
            <fieldset class="form-section">
              <legend>Datos del tipo</legend>
              <div class="form-grid-3">
                <div class="form-group">
                  <label for="ev-categoria-nombre">Nombre visible *</label>
                  <input type="text" id="ev-categoria-nombre" name="nombre" maxlength="100" required placeholder="Ej. Cultural">
                </div>
                <div class="form-group">
                  <label for="ev-categoria-slug">Slug (solo al crear)</label>
                  <input type="text" id="ev-categoria-slug" name="slug" maxlength="100" placeholder="cultural">
                  <small class="form-hint">Identificador en URL. No se puede cambiar después.</small>
                </div>
                <div class="form-group">
                  <label for="ev-categoria-estado">Estado</label>
                  <select id="ev-categoria-estado" name="estado">
                    <option value="activo">Activo</option>
                    <option value="inactivo">Inactivo</option>
                  </select>
                </div>
              </div>
            </fieldset>
            <div class="form-actions" style="justify-content:flex-start;">
              <button type="submit" class="btn primary small"><i class="fas fa-save" aria-hidden="true"></i> Guardar tipo</button>
              <button type="button" id="btn-ev-categoria-cancelar" class="btn secondary small">Cancelar</button>
            </div>
          </form>
        </div>
      </div>

      <div class="admin-panel" id="panel-ev-list">
        <div class="admin-filters admin-filters--inline-title" data-admin-filters>
          <div class="panel-header admin-filters__header">
            <div class="panel-header__title-row">
              <h2>Eventos publicados</h2>
              <button type="button" class="btn secondary small admin-filters__toggle" aria-expanded="false" aria-controls="ev-filters">
                <i class="fas fa-filter" aria-hidden="true"></i> Filtros
                <span class="admin-filters__badge" hidden>0</span>
              </button>
            </div>
            <button type="button" id="btn-ev-nuevo" class="btn primary">
              <i class="fas fa-plus" aria-hidden="true"></i> Nuevo
            </button>
            <button type="button" id="btn-ev-categorias" class="btn secondary">
              <i class="fas fa-tags" aria-hidden="true"></i> Tipos de evento
            </button>
          </div>
          <div class="admin-filters__panel filters-bar" id="ev-filters" hidden>
            <div class="filter-group">
              <label for="ev-busqueda">Buscar</label>
              <input type="search" id="ev-busqueda" class="filter-input" placeholder="Título, lugar, organizador...">
            </div>
            <div class="filter-group">
              <label for="ev-f-estado">Estado</label>
              <select id="ev-f-estado" class="filter-input filter-input--sm">
                <option value="">Todos</option>
                <option value="publicado">Publicado</option>
                <option value="borrador">Borrador</option>
                <option value="cancelado">Suspendido</option>
              </select>
            </div>
            <div class="filter-group">
              <label for="ev-f-tipo">Tipo</label>
              <select id="ev-f-tipo" class="filter-input filter-input--sm">
                <option value="">Todos</option>
                <option value="eventos">Eventos</option>
                <option value="festividades">Festividades</option>
              </select>
            </div>
            <div class="filter-group filter-group--actions">
              <button type="button" id="ev-btn-filtrar" class="btn primary small">Aplicar</button>
              <button type="button" id="ev-btn-limpiar" class="btn secondary small">Limpiar</button>
            </div>
          </div>
        </div>
        <div class="admin-table-wrapper">
          <table class="admin-table" id="tabla-ev">
            <thead>
              <tr>
                <th class="sortable" data-sort="titulo">Título <span class="sort-icon"></span></th>
                <th class="sortable" data-sort="categoria">Tipo <span class="sort-icon"></span></th>
                <th class="sortable asc" data-sort="fecha_evento">Fecha <span class="sort-icon"></span></th>
                <th class="sortable" data-sort="visitas">Visitas <span class="sort-icon"></span></th>
                <th class="sortable" data-sort="estado">Estado <span class="sort-icon"></span></th>
                <th style="text-align:left;">Acciones</th>
              </tr>
            </thead>
            <tbody></tbody>
          </table>
        </div>
        <div id="pagination-ev-container"></div>
      </div>

      <div class="admin-panel" id="panel-ev-form" style="display:none;">
        <div class="panel-header">
          <h2 id="ev-form-title">Editar evento</h2>
        </div>
        <form id="form-evento" class="panel-form panel-form-wide" enctype="multipart/form-data">
          <input type="hidden" name="id_evento" id="ev-id" value="0">
          <input type="hidden" name="url_imagen" id="ev-url-imagen" value="">
          <input type="hidden" name="url_banner_publicidad" id="ev-url-banner-pub" value="">

          <fieldset class="form-section">
            <legend>Datos del evento</legend>
            <?php admin_media_tile([
              'id' => 'ev-banner-input',
              'name' => 'banner_imagen',
              'label' => 'Banner de cabecera (opcional)',
              'hint' => 'JPG, PNG o WEBP — máx. 5 MB. Se muestra arriba en la ficha.',
              'accept' => 'image/jpeg,image/png,image/webp',
              'wrapper_id' => 'ev-banner-media',
              'preview_id' => 'ev-banner-preview',
              'clear_id' => 'ev-banner-clear',
              'title' => 'Agregar o cambiar banner de cabecera',
            ]); ?>
            <?php admin_media_tile([
              'id' => 'ev-banner-pub-input',
              'name' => 'banner_publicidad',
              'label' => 'Banner de publicidad (opcional)',
              'hint' => 'JPG, PNG o WEBP — máx. 5 MB. Se muestra encima del mapa en la ficha.',
              'accept' => 'image/jpeg,image/png,image/webp',
              'wrapper_id' => 'ev-banner-pub-media',
              'preview_id' => 'ev-banner-pub-preview',
              'clear_id' => 'ev-banner-pub-clear',
              'title' => 'Agregar o cambiar banner de publicidad',
            ]); ?>
            <div class="form-grid-3">
              <div class="form-group span-2"><label for="ev-titulo">Título *</label><input name="titulo" id="ev-titulo" required maxlength="200"></div>
              <div class="form-group">
                <label for="ev-categoria">Tipo *</label>
                <select name="id_categoria" id="ev-categoria" required>
                  <option value="">Seleccione</option>
                  <?php foreach ($categorias as $cat): ?>
                  <option value="<?= (int) $cat['id_categoria'] ?>"><?= htmlspecialchars((string) $cat['nombre'], ENT_QUOTES, 'UTF-8') ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="form-group span-full"><label for="ev-descripcion">Descripción</label><textarea name="descripcion" id="ev-descripcion" rows="4"></textarea></div>
              <div class="form-group"><label for="ev-fecha-evento">Fecha del evento *</label><input type="datetime-local" name="fecha_evento" id="ev-fecha-evento" required></div>
              <div class="form-group"><label for="ev-fecha-inicio">Disponible desde *</label><input type="datetime-local" name="fecha_inicio" id="ev-fecha-inicio" required></div>
              <div class="form-group"><label for="ev-fecha-fin">Disponible hasta</label><input type="datetime-local" name="fecha_fin" id="ev-fecha-fin"></div>
              <div class="form-group span-full">
                <label for="ev-es-festividad" class="form-check-label">
                  <input type="checkbox" name="es_festividad" id="ev-es-festividad" value="1">
                  Festividades (se repite cada año)
                </label>
                <small class="form-hint">Se mostrará todos los años el mismo día y mes. En Eventos solo aparece cuando toque esa fecha.</small>
              </div>
              <div class="form-group span-full">
                <label for="ev-mostrar-mapa" class="form-check-label">
                  <input type="checkbox" name="mostrar_mapa" id="ev-mostrar-mapa" value="1" checked>
                  Registrar y mostrar el mapa
                </label>
                <small class="form-hint">Si está marcado y hay pin, el mapa se ve en la ficha y en el listado de Eventos.</small>
              </div>
              <div class="form-group span-full">
                <label for="ev-permitir-comentarios" class="form-check-label">
                  <input type="checkbox" name="permitir_comentarios" id="ev-permitir-comentarios" value="1">
                  Permitir comentarios
                </label>
                <small class="form-hint">Los visitantes con cuenta iniciada podrán comentar en la ficha pública.</small>
              </div>
              <div class="form-group span-full">
                <label for="ev-mostrar-publicador" class="form-check-label">
                  <input type="checkbox" name="mostrar_publicador" id="ev-mostrar-publicador" value="1">
                  Publicar el nombre del usuario que lo publicó
                </label>
                <small class="form-hint">Si está marcado, en la ficha pública se muestra el nombre de quien lo publicó.</small>
              </div>
              <div class="form-group"><label for="ev-estado">Estado</label>
                <select name="estado" id="ev-estado">
                  <option value="publicado">Publicado</option>
                  <option value="borrador">Borrador</option>
                  <option value="cancelado">Suspendido</option>
                </select>
              </div>
              <div class="form-group"><label for="ev-lugar">Lugar</label><input name="lugar" id="ev-lugar" maxlength="255"></div>
              <div class="form-group"><label for="ev-organizador">Organizador</label><input name="organizador" id="ev-organizador" maxlength="150"></div>
            </div>
          </fieldset>

          <fieldset class="form-section">
            <legend>Ubicación en el mapa</legend>
            <p class="form-hint">Mueva el mapa hasta que el pin quede sobre el lugar del evento. Opcional.</p>
            <input type="hidden" name="latitud" id="ev-lat" value="">
            <input type="hidden" name="longitud" id="ev-lng" value="">
            <input type="hidden" name="map_actualizado" id="ev-map-actualizado" value="0">
            <div class="ev-admin-map-wrap">
              <div id="ev-admin-map" class="ev-admin-map" role="application" aria-label="Mapa para ubicar el evento"></div>
              <i class="fas fa-map-marker-alt ev-admin-map-pin" aria-hidden="true"></i>
            </div>
            <p class="form-hint" id="ev-coords-label">Sin ubicación en mapa.</p>
            <button type="button" class="btn secondary small" id="ev-map-clear">Quitar ubicación</button>
          </fieldset>

          <div class="form-actions">
            <button type="submit" class="btn primary">Guardar cambios</button>
            <button type="button" class="btn secondary" id="btn-ev-cancelar">Cancelar</button>
          </div>
        </form>
      </div>

      <div class="admin-panel" id="panel-ev-solicitudes">
        <div class="panel-header">
          <h2>Solicitudes pendientes</h2>
        </div>
        <div class="admin-table-wrapper">
          <table class="admin-table" id="tabla-solicitudes">
            <thead>
              <tr>
                <th>Banner</th>
                <th>Título</th>
                <th>Tipo</th>
                <th>Email</th>
                <th>Fecha</th>
                <th>Mapa</th>
                <th>Comentarios</th>
                <th>Acción</th>
              </tr>
            </thead>
            <tbody>
<?php foreach ($solicitudes as $s): ?>
              <?php
                $thumb = evento_local_imagen_url($s['url_imagen'] ?? null);
                $tieneMapa = evento_local_coords_validas(
                    evento_local_parse_coord($s['latitud'] ?? null),
                    evento_local_parse_coord($s['longitud'] ?? null)
                );
                $mostrarMapaSol = !isset($s['mostrar_mapa']) || (int) $s['mostrar_mapa'] === 1;
                $permitirComentariosSol = isset($s['permitir_comentarios']) && (int) $s['permitir_comentarios'] === 1;
                if ($tieneMapa && $mostrarMapaSol) {
                    $mapaLabel = 'Sí';
                } elseif ($tieneMapa) {
                    $mapaLabel = 'Oculto';
                } else {
                    $mapaLabel = '—';
                }
              ?>
              <tr data-id-solicitud="<?= (int) $s['id_solicitud'] ?>">
                <td><?php if ($thumb !== ''): ?><img src="<?= htmlspecialchars($thumb, ENT_QUOTES, 'UTF-8') ?>" alt="" style="width:72px;height:48px;object-fit:cover;border-radius:6px"><?php else: ?>—<?php endif; ?></td>
                <td><?= htmlspecialchars((string) $s['titulo'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars((string) ($s['categoria_nombre'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars((string) $s['contacto_email'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars((string) $s['fecha_solicitud'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($mapaLabel, ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= $permitirComentariosSol ? 'Sí' : '—' ?></td>
                <td>
                  <button type="button" class="btn small primary btn-publicar" data-id="<?= (int) $s['id_solicitud'] ?>">Publicar</button>
                </td>
              </tr>
<?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </section>
  </main>
</div>

<style>
  #ev-msg { order: -2; }
  #panel-ev-list { order: -1; }
  .admin-table__actions {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    white-space: nowrap;
  }
  .admin-table__actions .btn {
    min-width: 36px;
    padding: 6px 10px;
  }
  .ev-estado-badge {
    display: inline-block;
    padding: 3px 8px;
    border-radius: 999px;
    font-size: 0.78rem;
    font-weight: 600;
    text-transform: capitalize;
  }
  .ev-estado-badge.is-publicado { background: #e8f5e9; color: #2e7d32; }
  .ev-estado-badge.is-cancelado { background: #fff3e0; color: #e65100; }
  .ev-estado-badge.is-borrador { background: #eceff1; color: #546e7a; }
  .ev-fest-badge {
    display: inline-block;
    margin-left: 6px;
    padding: 2px 8px;
    border-radius: 999px;
    font-size: 0.72rem;
    font-weight: 600;
    background: #f3e8c6;
    color: #7a5c12;
    vertical-align: middle;
  }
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
  .ev-admin-map-wrap { position: relative; width: 100%; margin-top: 8px; }
  .ev-admin-map { width: 100%; height: 320px; border-radius: 8px; border: 1px solid #e5e7eb; background: #f3f4f6; }
  .ev-admin-map-pin { position: absolute; left: 50%; top: 50%; transform: translate(-50%, -100%); font-size: 2rem; line-height: 1; color: #dc2626; pointer-events: none; z-index: 2; filter: drop-shadow(0 2px 3px rgba(0,0,0,.28)); }
</style>
<script>
function initMapEvAdmin() {
  if (typeof window._onEvAdminMapReady === 'function') {
    window._onEvAdminMapReady();
  }
}
</script>
<script src="https://maps.googleapis.com/maps/api/js?key=<?= google_maps_api_key_attr() ?>&callback=initMapEvAdmin" async defer></script>
<script src="<?= autoVer('js/eventos_locales.js') ?>" defer></script>
</body>
</html>

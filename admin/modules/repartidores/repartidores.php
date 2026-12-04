<?php
    declare(strict_types=1);
    
require_once __DIR__ . '/../../../includes/security_helper.php';
security_session_start();
    if (!isset($_SESSION['usuario']) || ($_SESSION['usuario']['rol'] ?? '') !== 'admin') {
        header('Location: ../../index.php'); exit;
    }
    require_once __DIR__ . '/../../../core/config_load.php';
    include '../../includes/head_setup.php';
    require_once __DIR__ . '/../../includes/media_tile_helper.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Repartidores - Delivery Chincha</title>
  <style>
    .rep-thumb { width:42px; height:42px; object-fit:cover; border-radius:50%; border:1px solid #e5e7eb; background:#f3f4f6; }
    .rep-placeholder { display:inline-flex; align-items:center; justify-content:center; width:42px; height:42px; border-radius:50%; background:#e5e7eb; color:#6b7280; font-weight:bold; }
    .rep-photo-box { display:flex; gap:12px; align-items:center; }
    .rep-photo-preview { width:120px; height:120px; object-fit:cover; border-radius:8px; border:1px solid #e5e7eb; background:#f9fafb; }
    .rep-gallery-grid { display:grid; grid-template-columns:repeat(auto-fill, minmax(120px, 1fr)); gap:10px; margin-top:8px; }
    .rep-gallery-card { position:relative; border:1px solid #e5e7eb; border-radius:8px; overflow:hidden; background:#f9fafb; }
    .rep-gallery-card img { width:100%; height:100px; object-fit:cover; display:block; }
    .rep-gallery-card .badge-nuevo { position:absolute; top:4px; left:4px; background:#22c55e; color:#fff; font-size:10px; padding:2px 6px; border-radius:4px; }
    .rep-gallery-card .btn-del-foto { position:absolute; top:4px; right:4px; background:rgba(220,38,38,.92); color:#fff; border:none; width:24px; height:24px; border-radius:50%; cursor:pointer; display:flex; align-items:center; justify-content:center; }
    .rep-section-title { margin:18px 0 8px; padding-bottom:6px; border-bottom:1px solid #e5e7eb; color:#0f172a; font-weight:600; }
  </style>
</head>
<body>
  <div class="admin-layout">
    <?php $currentPage = 'repartidores'; include '../../includes/sidebar.php'; ?>
    <main class="admin-main">
      <header class="admin-header">
        <h1>Flota de Repartidores</h1>
        <p class="admin-subtitle">Gestión de conductores, vehículos y estados de entrega.</p>
      </header>

      <section class="admin-content">
        <div id="rep-message" class="admin-message" style="display:none;"></div>

        <div class="admin-panel" id="panel-listado">
          <div class="admin-filters admin-filters--inline-title" data-admin-filters>
            <div class="panel-header admin-filters__header">
              <div class="panel-header__title-row">
                <h2>Personal de Reparto</h2>
                <button type="button"
                        class="btn secondary small admin-filters__toggle"
                        aria-expanded="false"
                        aria-controls="rep-filters-panel">
                  <i class="fas fa-filter" aria-hidden="true"></i> Filtros
                  <span class="admin-filters__badge" hidden>0</span>
                </button>
              </div>
              <button type="button" id="btn-nuevo" class="btn primary"><i class="fas fa-plus"></i> Nuevo Repartidor</button>
            </div>
            <div class="admin-filters__panel filters-bar" id="rep-filters-panel" hidden>
              <div class="filter-group">
                <label for="rep-f-busqueda">Buscador</label>
                <input type="text" id="rep-f-busqueda" class="filter-input filter-input--md" placeholder="Nombre, placa o DNI...">
              </div>
              <div class="filter-group">
                <label for="rep-f-vehiculo">Vehículo</label>
                <select id="rep-f-vehiculo" class="filter-input filter-input--sm">
                  <option value="">Todos</option>
                </select>
              </div>
              <div class="filter-group">
                <label for="rep-f-estado">Estado</label>
                <select id="rep-f-estado" class="filter-input filter-input--sm">
                  <option value="">Todos</option>
                  <option value="activo">Activo</option>
                  <option value="en_proceso">En proceso</option>
                  <option value="inactivo">Inactivo</option>
                </select>
              </div>
              <div class="filter-group">
                <label for="rep-f-estado-log">Estado logístico</label>
                <select id="rep-f-estado-log" class="filter-input filter-input--sm">
                  <option value="">Todos</option>
                  <option value="offline">Offline</option>
                  <option value="stand-by">Stand-by</option>
                  <option value="en-ruta">En ruta</option>
                  <option value="descanso">Descanso</option>
                </select>
              </div>
              <div class="filter-group filter-group--actions">
                <button type="button" id="rep-btn-filtrar" class="btn primary small" data-filters-apply>Aplicar</button>
                <button type="button" id="rep-btn-limpiar" class="btn secondary small">Limpiar</button>
              </div>
            </div>
          </div>
          <div class="admin-table-wrapper">
            <table class="admin-table" id="tabla-repartidores">
              <thead>
                <tr>
                  <th style="width:52px;">Foto</th>
                  <th class="sortable desc" data-sort="id_repartidor">ID <span class="sort-icon"></span></th>
                  <th class="sortable" data-sort="nombre_u">Nombre <span class="sort-icon"></span></th>
                  <th class="sortable" data-sort="vehiculo_nombre">Vehículo <span class="sort-icon"></span></th>
                  <th class="sortable" data-sort="placa">Placa <span class="sort-icon"></span></th>
                  <th>Color</th>
                  <th class="sortable" data-sort="porcentaje_comision">Comisión <span class="sort-icon"></span></th>
                  <th>Fotos veh.</th>
                  <th class="sortable" data-sort="estado_logistico">Estado Logístico <span class="sort-icon"></span></th>
                  <th class="sortable" data-sort="estado">Estado <span class="sort-icon"></span></th>
                  <th style="text-align:left;">Acciones</th>
                </tr>
              </thead>
              <tbody></tbody>
            </table>
          </div>
          <div id="pagination-container"></div>
        </div>

        <div class="admin-panel" id="panel-form" style="display:none; margin-top:20px;">
          <div class="panel-header">
            <h2 id="form-title">Configurar Repartidor</h2>
          </div>
          <form id="form-repartidor" class="panel-form" enctype="multipart/form-data">
            <input type="hidden" id="rep-id" name="id_repartidor">

            <fieldset class="form-section">
              <legend>Datos del repartidor</legend>
              <div class="form-row">
                <div class="form-group">
                  <label for="rep-usuario">Vincular Usuario *</label>
                  <select id="rep-usuario" name="id_usuario" required></select>
                  <small style="color:#6b7280; font-size:0.75rem;">Solo usuarios con rol repartidor disponibles.</small>
                </div>
                <div class="form-group">
                  <label for="rep-vehiculo">Tipo de Vehículo *</label>
                  <select name="id_vehiculo" id="rep-vehiculo" required></select>
                </div>
              </div>
              <div class="form-row">
                <div class="form-group">
                  <label for="rep-placa">Placa</label>
                  <input type="text" name="placa" id="rep-placa" placeholder="ABC-123">
                </div>
                <div class="form-group">
                  <label for="rep-color">Color del Vehículo</label>
                  <input type="text" name="color_vehiculo" id="rep-color" maxlength="50" list="rep-colores-comunes" placeholder="Ej: Rojo, Negro mate...">
                  <datalist id="rep-colores-comunes">
                    <option value="Blanco">
                    <option value="Negro">
                    <option value="Gris">
                    <option value="Plata">
                    <option value="Rojo">
                    <option value="Azul">
                    <option value="Verde">
                    <option value="Amarillo">
                    <option value="Naranja">
                    <option value="Marrón">
                    <option value="Beige">
                    <option value="Vino">
                  </datalist>
                </div>
                <div class="form-group">
                  <label for="rep-comision">Porcentaje Comisión (%)</label>
                  <input type="number" name="porcentaje_comision" id="rep-comision" step="0.01" min="0" max="100" value="0">
                </div>
              </div>
              <div class="form-row">
                <div class="form-group">
                  <label for="rep-estado">Estado</label>
                  <select name="estado" id="rep-estado">
                    <option value="activo">Activo</option>
                    <option value="en_proceso">En proceso</option>
                    <option value="inactivo">Inactivo</option>
                  </select>
                </div>
                <div class="form-group">
                  <label for="rep-estado-log">Estado Logístico (Tiempo Real)</label>
                  <select name="estado_logistico" id="rep-estado-log">
                    <option value="offline">Offline (Desconectado)</option>
                    <option value="stand-by">Stand-by (Listo para Flash)</option>
                    <option value="en-ruta">En Ruta (Ocupado)</option>
                    <option value="descanso">Descanso</option>
                  </select>
                </div>
                <div class="form-group">
                  <label for="rep-soat">SOAT vence</label>
                  <input type="date" name="soat_vence" id="rep-soat">
                </div>
              </div>
            </fieldset>

            <fieldset class="form-section">
              <legend>Documentación / Fotos</legend>
              <div class="form-row">
              <div class="form-group">
                <?php admin_media_tile([
                  'id' => 'rep-foto-personal',
                  'name' => 'foto_personal',
                  'label' => 'Foto personal',
                  'hint' => 'JPG, PNG o WEBP. Máx. 5 MB.',
                  'wrapper_id' => 'rep-media-personal',
                ]); ?>
              </div>
              <div class="form-group">
                <?php admin_media_tile([
                  'id' => 'rep-foto-licencia',
                  'name' => 'foto_licencia',
                  'label' => 'Licencia de conducir',
                  'hint' => 'Foto clara, JPG/PNG/WEBP. Máx. 5 MB.',
                  'wrapper_id' => 'rep-media-licencia',
                ]); ?>
              </div>
              <div class="form-group">
                <?php admin_media_tile([
                  'id' => 'rep-foto-soat',
                  'name' => 'foto_soat',
                  'label' => 'SOAT',
                  'hint' => 'Foto del SOAT vigente. Máx. 5 MB.',
                  'wrapper_id' => 'rep-media-soat',
                ]); ?>
              </div>
            </div>

              <div class="form-group">
                <label>Galería de fotos del vehículo</label>
                <small style="color:#6b7280; font-size:0.75rem; display:block; margin-bottom:6px;">Varias imágenes; se guardan optimizadas como WebP.</small>
                <?php admin_galeria_add_button('rep-galeria-add', 'rep-galeria-grid'); ?>
                <input type="file" id="rep-galeria-input" accept="image/jpeg,image/png,image/webp" multiple hidden>
              </div>
            </fieldset>

            <div class="form-actions" style="justify-content: flex-start;">
              <button type="submit" class="btn primary"><i class="fas fa-save"></i> Guardar</button>
              <button type="button" class="btn secondary" id="btn-cancelar">Cancelar</button>
            </div>
          </form>
        </div>
      </section>
    </main>
  </div>
  <script src="<?= autoVer('js/repartidores.js') ?>" defer></script>
</body>
</html>

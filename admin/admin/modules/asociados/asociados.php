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
  <title>Asociados - SISMYPE</title>
</head>
<body>
  <div class="admin-layout">
    <?php $currentPage = 'asociados'; include '../../includes/sidebar.php'; ?>
    <main class="admin-main">
      <header class="admin-header">
        <h1>Asociados</h1>
        <p class="admin-subtitle">Gestión de identidad comercial y capacidades logísticas.</p>
      </header>

      <section class="admin-content">
        <div id="asoc-message" class="admin-message" style="display:none;"></div>

        <div class="admin-panel" id="panel-listado">
          <div class="admin-filters admin-filters--inline-title" data-admin-filters>
            <div class="panel-header admin-filters__header">
              <div class="panel-header__title-row">
                <h2>Listado de Asociados</h2>
                <button type="button"
                        class="btn secondary small admin-filters__toggle"
                        aria-expanded="false"
                        aria-controls="asoc-filters-panel">
                  <i class="fas fa-filter" aria-hidden="true"></i> Filtros
                  <span class="admin-filters__badge" hidden>0</span>
                </button>
              </div>
              <button type="button" id="btn-nuevo" class="btn primary"><i class="fas fa-plus"></i> Nuevo Asociado</button>
            </div>
            <div class="admin-filters__panel filters-bar" id="asoc-filters-panel" hidden>
            <div class="filter-group">
              <label for="asoc-busqueda">Buscador</label>
              <input type="text" id="asoc-busqueda" class="filter-input filter-input--md" placeholder="Razón social, comercial, RUC o WhatsApp...">
            </div>
            <div class="filter-group filter-group--actions">
              <button type="button" id="btn-buscar-asoc" class="btn primary small" data-filters-apply>Aplicar</button>
              <button type="button" id="btn-limpiar-asoc" class="btn secondary small">Limpiar</button>
            </div>
            </div>
          </div>
          <div class="admin-table-wrapper">
            <table class="admin-table" id="tabla-asoc">
              <thead>
                <tr>
                  <th>Logo</th>
                  <th class="sortable desc" data-sort="id_asociado">ID <span class="sort-icon"></span></th>
                  <th class="sortable" data-sort="nombre_comercial">Asociado <span class="sort-icon"></span></th>
                  <th class="sortable" data-sort="porcentaje_comision">Comisión (%) <span class="sort-icon"></span></th>
                  <th>Métodos Envío</th>
                  <th class="sortable" data-sort="estado">Estado <span class="sort-icon"></span></th>
                  <th class="sortable" data-sort="estado_logistico">Estado logístico <span class="sort-icon"></span></th>
                  <th>Acciones</th>
                </tr>
              </thead>
              <tbody></tbody>
            </table>
          </div>
          <div id="pagination-container"></div>
        </div>

        <div class="admin-panel" id="panel-form" style="display:none; margin-top:20px;">
          <div class="panel-header">
            <h2 id="form-title">Registrar Asociado</h2>
          </div>
          <form id="form-asociado" class="panel-form panel-form-wide" enctype="multipart/form-data">
              <input type="hidden" id="asoc-id" name="id_asociado">
              <input type="hidden" id="asoc-lat" name="latitud">
              <input type="hidden" id="asoc-lng" name="longitud">
              <input type="hidden" name="logotipo_actual" id="asoc-logo-actual">

              <fieldset class="form-section">
                  <legend>Datos Principales</legend>
                  <div class="form-grid-3">
                      <div class="form-group"><label>Razón Social *</label><input type="text" id="asoc-razon" name="razon_social" required></div>
                      <div class="form-group"><label>Nombre Comercial *</label><input type="text" id="asoc-comercial" name="nombre_comercial" required></div>
                      <div class="form-group"><label>RUC</label><input type="text" name="ruc" id="asoc-ruc" maxlength="15"></div>
                      <div class="form-group"><label>Usuario Asociado *</label><select id="asoc-usuario" name="id_usuario" required></select></div>
                      <div class="form-group"><label>Categoría</label><select name="id_asoc_categoria" id="asoc-categoria"></select></div>
                      <div class="form-group"><label>Porcentaje Comisión (%) *</label><input type="number" name="porcentaje_comision" id="asoc-porcentaje" step="0.01" min="0" required></div>
                      <div class="form-group span-full"><label>Detalle del Negocio</label><textarea name="detalle_negocio" id="asoc-detalle" rows="2"></textarea></div>
                  </div>
              </fieldset>

              <fieldset class="form-section">
                  <legend>Contacto y Canales Digitales</legend>
                  <div class="form-grid-3">
                      <div class="form-group"><label>WhatsApp</label><input type="text" name="whatsapp" id="asoc-whatsapp"></div>
                      <div class="form-group"><label>Correo</label><input type="email" name="correo" id="asoc-correo"></div>
                      <div class="form-group"><label>Enlace Externo (Web / Catálogo)</label><input type="url" name="enlace_externo" id="asoc-enlace"></div>
                  </div>
                  <div class="form-grid-4">
                      <div class="form-group"><label>Facebook</label><input type="text" name="facebook" id="asoc-facebook"></div>
                      <div class="form-group"><label>Instagram</label><input type="text" name="instagram" id="asoc-instagram"></div>
                      <div class="form-group"><label>TikTok</label><input type="text" name="tiktok" id="asoc-tiktok"></div>
                      <div class="form-group"><label>YouTube</label><input type="text" name="youtube" id="asoc-youtube"></div>
                  </div>
              </fieldset>

              <fieldset class="form-section">
                  <legend>Ubicación</legend>
                  <div class="form-grid-3">
                      <div class="form-group"><label>Departamento</label><select name="id_departamento" id="asoc-departamento"></select></div>
                      <div class="form-group"><label>Provincia</label><select name="id_provincia" id="asoc-provincia"></select></div>
                      <div class="form-group"><label>Distrito</label><select name="id_distrito" id="asoc-distrito"></select></div>
                      <div class="form-group span-full"><label>Dirección</label><input type="text" name="direccion" id="asoc-direccion"></div>
                  </div>
              </fieldset>

              <fieldset class="form-section">
                  <legend>Operación y Pagos</legend>
                  <div class="form-grid-3">
                      <div class="form-group"><label>Método de Pago</label><select name="id_metodo_pago" id="asoc-metodo-pago"></select></div>
                      <div class="form-group"><label>Número / Cuenta</label><input type="text" name="numero_metodo_pago" id="asoc-numero-pago"></div>
                      <div class="form-group"><label>Estado</label><select name="estado" id="asoc-estado"><option value="activo">Activo</option><option value="inactivo">Inactivo</option></select></div>
                      <div class="form-group"><label>Estado logístico</label>
                        <select name="estado_logistico" id="asoc-estado-log">
                          <option value="offline">Offline</option>
                          <option value="stand-by">Stand-by</option>
                          <option value="en-ruta">En ruta</option>
                          <option value="descanso">Descanso</option>
                        </select>
                      </div>
                  </div>
                  <div class="form-group">
                      <label>Métodos de Envío</label>
                      <div id="contenedor-envios" class="checkbox-list" style="display:flex; gap:15px; flex-wrap:wrap; padding:8px 10px; background:#f9fafb; border:1px solid #e5e7eb; border-radius:8px;"></div>
                  </div>
              </fieldset>

              <fieldset class="form-section">
                  <legend>Logotipo y Ubicación en Mapa</legend>
                  <div class="form-grid-2">
                      <?php admin_media_tile([
                        'id' => 'asoc-logo',
                        'name' => 'logotipo',
                        'label' => 'Logotipo',
                        'hint' => 'JPG, PNG o WEBP — se optimiza y guarda como WebP automáticamente. Máx. 5 MB.',
                        'wrapper_id' => 'asoc-logo-media',
                      ]); ?>
                      <div class="form-group">
                          <label>Ubicación en el Mapa</label>
                          <div id="map-asoc" style="width:100%; height:280px; border-radius:8px; border:1px solid #e5e7eb;"></div>
                      </div>
                  </div>
              </fieldset>

              <div class="form-actions" style="justify-content: flex-start;">
                  <button type="submit" class="btn primary"><i class="fas fa-save"></i> Guardar</button>
                  <button type="button" id="btn-cancelar-form" class="btn secondary">Cancelar</button>
              </div>
          </form>
        </div>
        
      </section>
    </main>
  </div>
  <script src="https://maps.googleapis.com/maps/api/js?key=<?= google_maps_api_key_attr() ?>&callback=initMap" async defer></script>
  <script src="<?= autoVer('js/asociados.js') ?>" defer></script>
</body>
</html>
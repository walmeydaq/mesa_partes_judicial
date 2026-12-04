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
    // Acción para cargar tipos de documentos en el modal
    $tipos_docs = $pdo->query("SELECT * FROM tipo_docs ORDER BY descripcion ASC")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Establecimientos - SISMYPE</title>
</head>
<body>
  <div class="admin-layout">
    <?php $currentPage = 'establecimientos'; include '../../includes/sidebar.php'; ?>
    <main class="admin-main">
      <header class="admin-header">
        <h1>Gestión de Establecimientos</h1>
        <p class="admin-subtitle">Tiendas físicas y zonas de reparto.</p>
      </header>

      <section class="admin-content">
        <div id="est-message" class="admin-message" style="display:none;"></div>

        <div class="admin-panel" id="panel-listado">
          <div class="admin-filters admin-filters--inline-title" data-admin-filters>
            <div class="panel-header admin-filters__header">
              <div class="panel-header__title-row">
                <h2>Establecimientos actuales</h2>
                <button type="button" class="btn secondary small admin-filters__toggle" aria-expanded="false" aria-controls="est-filters-panel">
                  <i class="fas fa-filter" aria-hidden="true"></i> Filtros
                  <span class="admin-filters__badge" hidden>0</span>
                </button>
              </div>
              <button type="button" id="btn-nuevo" class="btn primary"><i class="fas fa-plus" aria-hidden="true"></i> Nuevo establecimiento</button>
            </div>
            <div class="admin-filters__panel filters-bar" id="est-filters-panel" hidden>
              <div class="filter-group">
                <label for="est-f-q">Buscar</label>
                <input type="search" id="est-f-q" class="filter-input" placeholder="Nombre, dirección...">
              </div>
              <div class="filter-group">
                <label for="est-f-estado">Estado</label>
                <select id="est-f-estado" class="filter-input filter-input--sm">
                  <option value="">Todos</option>
                  <option value="1">Activo</option>
                  <option value="0">Inactivo</option>
                </select>
              </div>
              <div class="filter-group filter-group--actions">
                <button type="button" id="est-btn-filtrar" class="btn primary small">Aplicar</button>
                <button type="button" id="est-btn-limpiar" class="btn secondary small">Limpiar</button>
              </div>
            </div>
          </div>

          <div class="admin-table-wrapper">
            <table class="admin-table" id="tabla-establecimientos">
              <thead>
                <tr>
                  <th class="sortable" data-sort="id_establecimiento"># <span class="sort-icon"></span></th>
                  <th class="sortable" data-sort="nombre">Nombre <span class="sort-icon"></span></th>
                  <th class="sortable" data-sort="ubigeo">Ubigeo <span class="sort-icon"></span></th>
                  <th class="sortable" data-sort="direccion">Dirección <span class="sort-icon"></span></th>
                  <th class="sortable" data-sort="telefono">Teléfono <span class="sort-icon"></span></th>
                  <th>Opciones</th>
                  <th class="sortable" data-sort="estado">Estado <span class="sort-icon"></span></th>
                  <th>Acciones</th>
                </tr>
              </thead>
              <tbody></tbody>
            </table>
          </div>
          <div id="pagination-container"></div>
        </div>

        <div id="modal-series" class="modal">
            <div class="modal-content" style="max-width:800px;">
                <div class="modal-header">
                    <h3 id="series-title">Series por Establecimiento</h3>
                    <button type="button" class="close-btn" data-modal-close="modal-series">&times;</button>
                </div>
                <div style="padding:15px;">
                    <form id="form-nueva-serie" class="panel-form" style="max-width:none; margin-bottom:16px;">
                        <input type="hidden" id="serie-est-id">
                        <div class="form-row" style="align-items:flex-end; flex-wrap:wrap;">
                            <div class="form-group" style="flex:2 1 200px; min-width:0;">
                                <label for="serie-tipo">Tipo Documento</label>
                                <select id="serie-tipo" required>
                                    <option value="">Seleccione...</option>
                                    <?php foreach($tipos_docs as $td): ?>
                                        <option value="<?= $td['id_tipo_doc'] ?>"><?= htmlspecialchars($td['descripcion'], ENT_QUOTES, 'UTF-8') ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group" style="flex:0 1 110px; min-width:0;">
                                <label for="serie-val">Serie</label>
                                <input type="text" id="serie-val" required placeholder="0001" maxlength="5">
                            </div>
                            <div class="form-group" style="flex:0 1 120px; min-width:0;">
                                <label for="serie-corr">Inicio</label>
                                <input type="number" id="serie-corr" required value="1" min="1">
                            </div>
                            <div class="form-group" style="flex:0 0 auto;">
                                <button type="submit" class="btn primary">Agregar</button>
                            </div>
                        </div>
                    </form>
                    
                    <div class="admin-table-wrapper">
                        <table class="admin-table" id="tabla-series">
                            <thead>
                                <tr>
                                    <th>Documento</th>
                                    <th>Serie</th>
                                    <th>Correlativo Actual</th>
                                    <th>Acción</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="admin-panel" id="panel-form-establecimiento" style="display:none;">
          <div class="panel-header">
            <h2 id="form-title">Registrar establecimiento</h2>
          </div>
          <form id="form-establecimiento" class="panel-form">
            <input type="hidden" name="id_establecimiento" id="est-id">

            <fieldset class="form-section">
              <legend>Datos del local</legend>
              <div class="form-row">
                <div class="form-group">
                  <label for="est-nombre">Nombre *</label>
                  <input type="text" id="est-nombre" name="nombre" required>
                </div>
                <div class="form-group">
                  <label for="est-ubigeo">Ubigeo (Perú) *</label>
                  <input type="text" id="est-ubigeo" name="ubigeo" maxlength="6" required>
                </div>
              </div>
              <div class="form-row">
                <div class="form-group">
                  <label for="est-direccion">Dirección *</label>
                  <input type="text" id="est-direccion" name="direccion" required>
                </div>
                <div class="form-group">
                  <label for="est-telefono">Teléfono</label>
                  <input type="text" id="est-telefono" name="telefono">
                </div>
                <div class="form-group">
                  <label for="est-correo">Correo</label>
                  <input type="email" id="est-correo" name="correo">
                </div>
              </div>
            </fieldset>

            <fieldset class="form-section">
              <legend>Operación y entrega</legend>
              <div class="form-row">
                <div class="form-group">
                  <label class="checkbox-inline"><input type="checkbox" id="est-sin-registro" name="permite_checkout_sin_registro" value="1"> Checkout por WhatsApp</label>
                </div>
                <div class="form-group">
                  <label class="checkbox-inline"><input type="checkbox" id="est-fisica" name="tiene_tienda_fisica" value="1"> Recojo en tienda</label>
                </div>
                <div class="form-group">
                  <label class="checkbox-inline"><input type="checkbox" id="est-delivery" name="envio_domicilio" value="1"> Envío a domicilio</label>
                </div>
              </div>
              <div class="form-row">
                <div class="form-group">
                  <label for="est-monto">Monto mín. delivery (S/)</label>
                  <input type="number" step="0.01" id="est-monto" name="monto_min_delivery" min="0">
                </div>
                <div class="form-group">
                  <label for="est-principal">¿Es principal?</label>
                  <select id="est-principal" name="es_principal">
                    <option value="0">No</option>
                    <option value="1">Sí</option>
                  </select>
                </div>
                <div class="form-group">
                  <label for="est-estado">Estado</label>
                  <select id="est-estado" name="estado">
                    <option value="1">Activo</option>
                    <option value="0">Inactivo</option>
                  </select>
                </div>
              </div>
            </fieldset>

            <div class="form-actions" style="justify-content:flex-start;">
              <button type="submit" class="btn primary"><i class="fas fa-save" aria-hidden="true"></i> Guardar</button>
              <button type="button" id="btn-cancelar" class="btn secondary">Cancelar</button>
            </div>
          </form>
        </div>
      </section>
    </main>
  </div>
  <script src="<?= autoVer('js/establecimientos.js') ?>" defer></script>
</body>
</html>

<?php
    declare(strict_types=1);
    
require_once __DIR__ . '/../../../includes/security_helper.php';
security_session_start();
    if (!isset($_SESSION['usuario']) || ($_SESSION['usuario']['rol'] ?? '') !== 'admin') {
        header('Location: ../../index.php'); exit;
    }
    require_once __DIR__ . '/../../../core/config_load.php';
    require_once __DIR__ . '/../../includes/media_tile_helper.php';
    include '../../includes/head_setup.php';
    $usuario = $_SESSION['usuario'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Sorteos - SISMYPE</title>
</head>
<body>
  <div class="admin-layout">
    <?php $currentPage = 'sorteos'; include '../../includes/sidebar.php'; ?>
    <main class="admin-main">
      <header class="admin-header">
        <h1>Gestión de Sorteos</h1>
        <p class="admin-subtitle">Administra sorteos, aprueba publicaciones de afiliados y participaciones. Al aprobar un sorteo se envía un ticket a cada miembro de la Comunidad.</p>
      </header>

      <section class="admin-content">
        
        <div class="admin-panel" id="panel-listado-sorteos">
          <div class="admin-filters admin-filters--inline-title" data-admin-filters>
            <div class="panel-header admin-filters__header">
              <div class="panel-header__title-row">
                <h2>Listado de Sorteos</h2>
                <button type="button"
                        class="btn secondary small admin-filters__toggle"
                        aria-expanded="false"
                        aria-controls="sorteos-filters-panel">
                  <i class="fas fa-filter" aria-hidden="true"></i> Filtros
                  <span class="admin-filters__badge" hidden>0</span>
                </button>
              </div>
              <button type="button" class="btn primary" id="btn-nuevo-sorteo"><i class="fas fa-plus"></i> Nuevo Sorteo</button>
            </div>
            <div class="admin-filters__panel filters-bar" id="sorteos-filters-panel" hidden>
              <div class="filter-group">
                <label for="sorteos-f-busqueda">Buscar</label>
                <input type="text" id="sorteos-f-busqueda" class="filter-input filter-input--md" placeholder="Título del sorteo...">
              </div>
              <div class="filter-group">
                <label for="sorteos-f-estado">Estado</label>
                <select id="sorteos-f-estado" class="filter-input filter-input--sm">
                  <option value="">Todos</option>
                  <option value="pendiente">Pendiente</option>
                  <option value="activo">Activo</option>
                  <option value="finalizado">Finalizado</option>
                  <option value="inactivo">Inactivo</option>
                  <option value="rechazado">Rechazado</option>
                </select>
              </div>
              <div class="filter-group filter-group--actions">
                <button type="button" id="sorteos-btn-filtrar" class="btn primary small" data-filters-apply>Aplicar</button>
                <button type="button" id="sorteos-btn-limpiar" class="btn secondary small">Limpiar</button>
              </div>
            </div>
          </div>
          
          <div class="admin-table-wrapper">
              <table class="admin-table" id="tabla-sorteos">
                  <thead>
                    <tr>
                          <th>Banner</th>
                          <th class="sortable" data-sort="titulo">Título <span class="sort-icon"></span></th>
                          <th>Responsable</th>
                          <th class="sortable desc" data-sort="fecha_fin">Fechas <span class="sort-icon"></span></th>
                          <th>Configuración</th>
                          <th class="sortable" data-sort="total_participantes">Participantes <span class="sort-icon"></span></th>
                          <th class="sortable" data-sort="total_pendientes">Pendientes <span class="sort-icon"></span></th>
                          <th class="sortable" data-sort="estado">Estado <span class="sort-icon"></span></th>
                          <th>Acciones</th>
                    </tr>
                  </thead>
                  <tbody></tbody>
              </table>
          </div>
          <div id="pagination-container"></div>
        </div>

        <div id="panel-form-sorteo" class="admin-panel" style="display:none;">
            <div class="panel-header">
                <h2 id="form-title-sorteo">Crear Nuevo Sorteo</h2>
            </div>
            
            <form id="form-sorteo" class="panel-form" enctype="multipart/form-data">
                <input type="hidden" name="id_sorteo" id="input-id-sorteo">
                
                <fieldset class="form-section">
                <legend>Datos generales</legend>
                <div class="form-row">
                    <div class="form-group" style="flex:2;">
                        <label for="input-titulo">Título del Sorteo</label>
                        <input type="text" name="titulo" id="input-titulo" required placeholder="Ej: Sorteo Promocional">
                    </div>
                    <div class="form-group">
                        <label for="input-estado">Estado</label>
                        <select name="estado" id="input-estado">
                            <option value="pendiente">Pendiente</option>
                            <option value="activo">Activo</option>
                            <option value="finalizado">Finalizado</option>
                            <option value="inactivo">Inactivo</option>
                            <option value="rechazado">Rechazado</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label for="input-descripcion">Descripción</label>
                    <textarea name="descripcion" id="input-descripcion" rows="3" placeholder="Detalles del sorteo..." style="width:100%; padding:8px 9px; border-radius:7px; border:1px solid #d1d5db;"></textarea>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="input-fecha-inicio">Fecha Inicio</label>
                        <input type="datetime-local" name="fecha_inicio" id="input-fecha-inicio" required>
                    </div>
                    <div class="form-group">
                        <label for="input-fecha-fin">Fecha Fin</label>
                        <input type="datetime-local" name="fecha_fin" id="input-fecha-fin" required>
                    </div>
                    <div class="form-group">
                        <label for="input-precio"><i class="fas fa-money-bill-wave"></i> Precio Ticket (Ref.)</label>
                        <input type="number" step="0.01" name="precio_ticket" id="input-precio" required>
                    </div>
                    <div class="form-group">
                        <label for="input-monto-min"><i class="fas fa-receipt"></i> Monto Min. de Compra</label>
                        <input type="number" step="0.01" name="monto_min_boleta" id="input-monto-min" required>
                    </div>
                </div>
                </fieldset>

                <fieldset class="form-section">
                <legend>Modalidades y reglas</legend>
                <div class="form-grid" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:10px;">
                    <label class="checkbox-label-wrapper"><input type="checkbox" name="mod_pedido_tienda" id="mod-pedido-tienda" value="1"> Pedido recojo en tienda (online)</label>
                    <label class="checkbox-label-wrapper"><input type="checkbox" name="mod_compra_tickets" id="mod-compra-tickets" value="1"> Compra tickets individuales</label>
                    <label class="checkbox-label-wrapper"><input type="checkbox" name="mod_pedido_delivery" id="mod-pedido-delivery" value="1"> Pedido delivery online</label>
                    <label class="checkbox-label-wrapper"><input type="checkbox" name="mod_gratis" id="mod-gratis" value="1"> Participación gratuita</label>
                    <label class="checkbox-label-wrapper"><input type="checkbox" name="mod_productos_asociado" id="mod-productos-asociado" value="1"> Productos de asociado(s)</label>
                </div>
                <div class="form-row" style="margin-top:10px;">
                    <div class="form-group">
                        <label>Máx. tickets gratis por usuario</label>
                        <input type="number" name="gratis_max_tickets_usuario" id="gratis-max-tickets" min="1" value="1">
                    </div>
                    <div class="form-group" style="display:flex;align-items:center;padding-top:24px;">
                        <label><input type="checkbox" name="gratis_aprobacion_auto" id="gratis-aprobacion-auto" value="1" checked> Ticket gratis sin aprobación admin</label>
                    </div>
                </div>
                <div class="form-group">
                    <label>Asociados permitidos (si aplica)</label>
                    <select id="select-asociados" name="asociados_ids[]" multiple style="min-height:100px;width:100%;"></select>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Tipo de cálculo de tickets</label>
                        <select name="tipo_calculo_ticket" id="tipo-calculo-ticket">
                            <option value="por_acumulado_monto">Por acumulado de importe</option>
                            <option value="por_compra_total">Por compra total (1 ticket si supera mínimo)</option>
                        </select>
                    </div>
                    <div class="form-group" style="display:flex;align-items:center;padding-top:24px;">
                        <label><input type="checkbox" name="incluye_delivery" id="incluye-delivery" value="1"> Incluir delivery en monto/total</label>
                    </div>
                </div>
                <input type="hidden" name="es_acumulable" id="input-es-acumulable" value="0">
                <div class="form-checkbox-card" style="margin-top: 10px;">
                    <label class="checkbox-label-wrapper">
                        <input type="checkbox" name="requiere_confirmacion_ticket" id="requiere-confirmacion-ticket" value="1">
                        <span class="checkbox-text">Requiere que el participante confirme su ticket en su cuenta</span>
                    </label>
                </div>
                <div class="form-group">
                    <label for="mensaje-whatsapp">Mensaje WhatsApp (confirmación)</label>
                    <textarea name="mensaje_whatsapp_confirmacion" id="mensaje-whatsapp" rows="2" placeholder="Hola {nombre}, confirma tu ticket: {link} — Sorteo: {titulo}"></textarea>
                </div>
                </fieldset>

                <fieldset class="form-section">
                <legend>Premios e imagen</legend>
                <div class="form-group">
                    <label>Premios a sortear</label>
                    <div id="lista-premios"></div>
                    <button type="button" class="btn secondary small" id="btn-add-premio"><i class="fas fa-plus"></i> Agregar premio</button>
                    <input type="hidden" name="premios_json" id="premios-json" value="[]">
                </div>

                <div class="form-group" style="margin-top: 15px;">
                    <label>Número Inicial de Ticket (Correlativo)</label>
                    <input type="number" name="numero_incial" id="input-numero-inicial" value="1">
                </div>

                <div class="form-group">
                    <?php admin_media_tile([
                        'id' => 'input-imagen',
                        'name' => 'imagen_banner',
                        'label' => 'Imagen Banner (Horizontal)',
                        'hint' => 'WebP, JPG o PNG. Clic en el recuadro para elegir archivo.',
                        'wrapper_id' => 'sorteo-banner-media',
                    ]); ?>
                </div>
                </fieldset>

                <div class="form-actions" style="justify-content:flex-start;">
                    <button type="submit" class="btn primary"><i class="fas fa-save"></i> Guardar Sorteo</button>
                    <button type="button" class="btn secondary" id="btn-cancelar-sorteo">Cancelar</button>
                </div>
            </form>
        </div>

        <div id="panel-participantes" class="admin-panel" style="display:none;">
            <div class="panel-header">
               <h3 id="titulo-participantes" style="font-size: 1.25rem;">Participantes</h3>
               <button type="button" class="btn secondary small" id="btn-volver-listado" title="Volver al listado"><i class="fas fa-arrow-left"></i></button>
            </div>
            <div class="admin-table-wrapper">
                <table class="admin-table" id="tabla-participantes">
                    <thead>
                        <tr>
                            <th class="sortable" data-sort="apellidos">Usuario <span class="sort-icon"></span></th>
                            <th class="sortable" data-sort="modalidad">Modalidad <span class="sort-icon"></span></th>
                            <th class="sortable" data-sort="monto_declarado">Monto <span class="sort-icon"></span></th>
                            <th>Evidencia</th>
                            <th>Tickets</th>
                            <th>Confirmación</th>
                            <th class="sortable" data-sort="estado">Estado <span class="sort-icon"></span></th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>

      </section>
    </main>
  </div>

  <div id="modal-evidencia" class="modal">
      <div class="modal-content" style="text-align:center;">
          <img id="img-evidencia-full" src="" style="max-width:100%; height:auto; border-radius:8px; margin:15px 0;">
          <div class="modal-actions" style="justify-content:center;">
              <button type="button" class="btn secondary" data-modal-close="modal-evidencia">Cerrar</button>
          </div>
      </div>
  </div>

  <div id="modal-tickets-fisicos" class="modal">
      <div class="modal-content" style="max-width:700px; width:95%;">
          <div class="panel-header">
             <h3><i class="fas fa-ticket-alt"></i> Cargar Fotos de Tickets Físicos</h3>
             <button type="button" class="btn small secondary" data-modal-close="modal-tickets-fisicos" title="Cerrar"><i class="fas fa-times"></i></button>
          </div>
          <p style="margin-bottom:15px; color:#666; font-size:0.9rem;">Sube la foto del ticket físico correspondiente a cada código generado.</p>
          
          <div class="admin-table-wrapper" style="max-height:60vh; overflow-y:auto;">
              <table id="tabla-tickets-modal">
                  <thead>
                      <tr>
                          <th>Código Ticket</th>
                          <th>Foto Actual</th>
                          <th>Acción</th>
                      </tr>
                  </thead>
                  <tbody id="tbody-tickets-fisicos">
                      </tbody>
              </table>
          </div>
      </div>
  </div>
  <script src="<?= autoVer('js/sorteos.js') ?>" defer></script>
</body>
</html>

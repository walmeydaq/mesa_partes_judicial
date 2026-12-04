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
  <title>Cupones Directorio</title>
</head>
<body>
<div class="admin-layout">
  <?php $currentPage = 'cupones'; include '../../includes/sidebar.php'; ?>
  <main class="admin-main">
    <header class="admin-header">
      <h1>Cupones</h1>
      <p class="admin-subtitle">Códigos de descuento (6 caracteres) para un módulo a la vez: Directorio o Comunidad. Los de monto fijo solo se consumen si el precio coincide exactamente con el valor del cupón.</p>
    </header>

    <section class="admin-content">
      <div id="cup-msg" class="admin-message" style="display:none" role="status"></div>

      <div class="cup-tabs" id="cup-tabs" style="display:flex;gap:6px;margin-bottom:12px;flex-wrap:wrap;">
        <button type="button" class="btn secondary small cup-tab" data-view="cupones">Cupones</button>
        <button type="button" class="btn primary small cup-tab active" data-view="solicitudes">Solicitudes <span id="cup-cnt-sol-pend">0</span></button>
      </div>

      <div class="admin-panel" id="panel-cup-solicitudes">
        <div class="admin-filters admin-filters--inline-title" data-admin-filters-sol>
          <div class="panel-header admin-filters__header">
            <div class="panel-header__title-row">
              <h2>Solicitudes de cupón</h2>
              <button type="button" class="btn secondary small admin-filters__toggle" aria-expanded="false" aria-controls="cup-sol-filters">
                <i class="fas fa-filter" aria-hidden="true"></i> Filtros
                <span class="admin-filters__badge" hidden>0</span>
              </button>
            </div>
          </div>
          <div class="admin-filters__panel filters-bar" id="cup-sol-filters" hidden>
            <div class="filter-group">
              <label for="cup-sol-q">Buscar</label>
              <input type="search" id="cup-sol-q" class="filter-input" placeholder="Usuario, email...">
            </div>
            <div class="filter-group">
              <label for="cup-sol-estado">Estado</label>
              <select id="cup-sol-estado" class="filter-input filter-input--sm">
                <option value="pendiente">Pendiente</option>
                <option value="aprobada">Aprobada</option>
                <option value="rechazada">Rechazada</option>
                <option value="">Todos</option>
              </select>
            </div>
            <div class="filter-group">
              <label for="cup-sol-modulo">Módulo</label>
              <select id="cup-sol-modulo" class="filter-input filter-input--sm">
                <option value="">Todos</option>
                <option value="directorio">Directorio</option>
                <option value="comunidad">Comunidad</option>
              </select>
            </div>
            <div class="filter-group filter-group--actions">
              <button type="button" id="cup-sol-filtrar" class="btn primary small">Aplicar</button>
              <button type="button" id="cup-sol-limpiar" class="btn secondary small">Limpiar</button>
            </div>
          </div>
        </div>
        <div class="admin-table-wrapper">
          <table class="admin-table" id="tabla-cup-solicitudes">
            <thead>
              <tr>
                <th>Fecha</th>
                <th>Usuario</th>
                <th>Módulo</th>
                <th>Mensaje</th>
                <th>Estado</th>
                <th>Cupón</th>
                <th>Acciones</th>
              </tr>
            </thead>
            <tbody></tbody>
          </table>
        </div>
        <div id="pagination-cup-sol"></div>
      </div>

      <div class="admin-panel" id="panel-cup-list" style="display:none;">
        <div class="admin-filters admin-filters--inline-title" data-admin-filters>
          <div class="panel-header admin-filters__header">
            <div class="panel-header__title-row">
              <h2>Listado de cupones</h2>
              <button type="button" class="btn secondary small admin-filters__toggle" aria-expanded="false" aria-controls="cup-filters">
                <i class="fas fa-filter" aria-hidden="true"></i> Filtros
                <span class="admin-filters__badge" hidden>0</span>
              </button>
            </div>
            <div style="display:flex;gap:8px;flex-wrap:wrap;">
              <button type="button" id="btn-cupones-masivos" class="btn secondary"><i class="fas fa-layer-group" aria-hidden="true"></i> Crear masivos</button>
              <button type="button" id="btn-nuevo-cupon" class="btn primary"><i class="fas fa-plus" aria-hidden="true"></i> Nuevo cupón</button>
            </div>
          </div>
          <div class="admin-filters__panel filters-bar" id="cup-filters" hidden>
            <div class="filter-group">
              <label for="cup-busqueda">Buscar</label>
              <input type="search" id="cup-busqueda" class="filter-input" placeholder="Código o lote...">
            </div>
            <div class="filter-group">
              <label for="cup-f-estado">Estado</label>
              <select id="cup-f-estado" class="filter-input filter-input--sm">
                <option value="">Todos</option>
                <option value="activo">Activo</option>
                <option value="inactivo">Inactivo</option>
              </select>
            </div>
            <div class="filter-group">
              <label for="cup-f-modulo">Módulo</label>
              <select id="cup-f-modulo" class="filter-input filter-input--sm">
                <option value="">Todos</option>
                <option value="directorio">Directorio</option>
                <option value="comunidad">Comunidad</option>
              </select>
            </div>
            <div class="filter-group">
              <label for="cup-f-tipo">Tipo</label>
              <select id="cup-f-tipo" class="filter-input filter-input--sm">
                <option value="">Todos</option>
                <option value="porcentaje">Porcentaje</option>
                <option value="monto_fijo">Monto fijo</option>
              </select>
            </div>
            <div class="filter-group filter-group--actions">
              <button type="button" id="cup-btn-filtrar" class="btn primary small">Aplicar</button>
              <button type="button" id="cup-btn-limpiar" class="btn secondary small">Limpiar</button>
            </div>
          </div>
        </div>

        <div class="admin-table-wrapper">
          <table class="admin-table" id="tabla-cupones">
            <thead>
              <tr>
                <th class="sortable" data-sort="codigo">Código <span class="sort-icon"></span></th>
                <th class="sortable" data-sort="modulo">Módulo <span class="sort-icon"></span></th>
                <th class="sortable" data-sort="tipo_descuento">Tipo <span class="sort-icon"></span></th>
                <th class="sortable" data-sort="valor">Valor <span class="sort-icon"></span></th>
                <th>Vigencia</th>
                <th>Usos</th>
                <th class="sortable" data-sort="lote">Lote <span class="sort-icon"></span></th>
                <th class="sortable" data-sort="estado">Estado <span class="sort-icon"></span></th>
                <th class="sortable desc" data-sort="fecha_creacion">Creado <span class="sort-icon"></span></th>
                <th>Acciones</th>
              </tr>
            </thead>
            <tbody></tbody>
          </table>
        </div>
        <div id="pagination-container"></div>
      </div>

      <div class="admin-panel" id="panel-cup-form" style="display:none;">
        <div class="panel-header">
          <h2 id="cup-form-title">Registrar cupón</h2>
        </div>
        <form id="form-cupon" class="panel-form panel-form-wide">
          <input type="hidden" name="id_cupon" id="cup-id">
          <fieldset class="form-section">
            <legend>Datos del cupón</legend>
            <div class="form-row">
              <div class="form-group">
                <label for="cup-codigo">Código (6 caracteres)</label>
                <div style="display:flex;gap:8px;align-items:center;">
                  <input type="text" name="codigo" id="cup-codigo" maxlength="6" pattern="[A-Za-z0-9]{6}" inputmode="text" autocomplete="off" placeholder="Auto" style="text-transform:uppercase; letter-spacing:0.08em;">
                  <button type="button" id="cup-btn-regen" class="btn secondary small" title="Generar código">Regenerar</button>
                </div>
                <small class="form-hint">Letras y números. Si queda vacío se genera automáticamente.</small>
              </div>
              <div class="form-group">
                <label for="cup-modulo">Módulo de uso *</label>
                <select name="modulo" id="cup-modulo" required>
                  <option value="">Seleccione…</option>
                  <option value="directorio">Directorio</option>
                  <option value="comunidad">Comunidad</option>
                </select>
                <small class="form-hint">Solo podrá usarse en el módulo elegido.</small>
              </div>
              <div class="form-group">
                <label for="cup-tipo">Tipo de descuento *</label>
                <select name="tipo_descuento" id="cup-tipo" required>
                  <option value="porcentaje">Porcentaje (%)</option>
                  <option value="monto_fijo">Monto fijo (S/)</option>
                </select>
              </div>
              <div class="form-group">
                <label for="cup-valor">Valor *</label>
                <input type="number" name="valor" id="cup-valor" step="0.01" min="0" value="10" required>
                <small class="form-hint" id="cup-valor-hint">En monto fijo debe coincidir exactamente con el precio del plan o membresía.</small>
              </div>
              <div class="form-group">
                <label for="cup-estado">Estado</label>
                <select name="estado" id="cup-estado">
                  <option value="activo">Activo</option>
                  <option value="inactivo">Inactivo</option>
                </select>
              </div>
            </div>
            <div class="form-row">
              <div class="form-group">
                <label for="cup-fecha-inicio">Fecha inicio</label>
                <input type="date" name="fecha_inicio" id="cup-fecha-inicio">
              </div>
              <div class="form-group">
                <label for="cup-fecha-fin">Fecha fin</label>
                <input type="date" name="fecha_fin" id="cup-fecha-fin">
              </div>
              <div class="form-group">
                <label for="cup-usos-max">Usos máximos</label>
                <input type="number" name="usos_max" id="cup-usos-max" min="1" step="1" placeholder="Ilimitado">
              </div>
            </div>
          </fieldset>
          <div class="form-actions" style="justify-content:flex-start;">
            <button type="submit" class="btn primary"><i class="fas fa-save"></i> Guardar</button>
            <button type="button" id="btn-cancel-cup" class="btn secondary">Cancelar</button>
          </div>
        </form>
      </div>

      <div class="admin-panel" id="panel-cup-masivos" style="display:none;">
        <div class="panel-header">
          <h2>Crear cupones masivos</h2>
        </div>
        <form id="form-cupones-masivos" class="panel-form panel-form-wide">
          <fieldset class="form-section">
            <legend>Parámetros del lote</legend>
            <div class="form-row">
              <div class="form-group">
                <label for="mas-cantidad">Cantidad *</label>
                <input type="number" id="mas-cantidad" name="cantidad" min="1" max="500" value="10" required>
              </div>
              <div class="form-group">
                <label for="mas-modulo">Módulo de uso *</label>
                <select id="mas-modulo" name="modulo" required>
                  <option value="">Seleccione…</option>
                  <option value="directorio">Directorio</option>
                  <option value="comunidad">Comunidad</option>
                </select>
              </div>
              <div class="form-group">
                <label for="mas-tipo">Tipo *</label>
                <select id="mas-tipo" name="tipo_descuento" required>
                  <option value="porcentaje">Porcentaje (%)</option>
                  <option value="monto_fijo">Monto fijo (S/)</option>
                </select>
              </div>
              <div class="form-group">
                <label for="mas-valor">Valor *</label>
                <input type="number" id="mas-valor" name="valor" step="0.01" min="0" value="10" required>
              </div>
            </div>
            <div class="form-row">
              <div class="form-group">
                <label for="mas-fecha-inicio">Fecha inicio</label>
                <input type="date" id="mas-fecha-inicio" name="fecha_inicio">
              </div>
              <div class="form-group">
                <label for="mas-fecha-fin">Fecha fin</label>
                <input type="date" id="mas-fecha-fin" name="fecha_fin">
              </div>
              <div class="form-group">
                <label for="mas-usos-max">Usos por cupón</label>
                <input type="number" id="mas-usos-max" name="usos_max" min="1" step="1" placeholder="Ilimitado" value="1">
              </div>
            </div>
          </fieldset>
          <div class="form-actions" style="justify-content:flex-start;">
            <button type="submit" class="btn primary">Generar códigos</button>
            <button type="button" class="btn secondary" id="btn-cancel-masivos">Cancelar</button>
          </div>
        </form>
      </div>
    </section>
  </main>
</div>

<div id="cup-hist-modal" class="cup-hist-modal" style="display:none;" role="dialog" aria-modal="true" aria-labelledby="cup-hist-title">
  <div class="cup-hist-modal__backdrop" data-close></div>
  <div class="cup-hist-modal__dialog admin-panel">
    <div class="panel-header" style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;">
      <h2 id="cup-hist-title" style="margin:0;">Historial de usos</h2>
      <button type="button" id="cup-hist-close" class="btn secondary small">Cerrar</button>
    </div>
    <p id="cup-hist-subtitle" class="admin-subtitle" style="margin-top:0;"></p>
    <div class="admin-table-wrapper">
      <table class="admin-table" id="tabla-cup-hist">
        <thead>
          <tr>
            <th>Fecha</th>
            <th>Módulo</th>
            <th>Usuario</th>
            <th>Detalle</th>
            <th>Lista</th>
            <th>Dto.</th>
            <th>Cobrado</th>
          </tr>
        </thead>
        <tbody id="cup-hist-tbody"></tbody>
      </table>
    </div>
    <div id="cup-hist-pagination"></div>
  </div>
</div>

<div id="cup-gen-modal" class="cup-hist-modal" style="display:none;" role="dialog" aria-modal="true" aria-labelledby="cup-gen-title">
  <div class="cup-hist-modal__backdrop" data-close-gen></div>
  <div class="cup-hist-modal__dialog admin-panel" style="width:min(480px,100%);">
    <div class="panel-header" style="display:flex;align-items:center;justify-content:space-between;gap:12px;">
      <h2 id="cup-gen-title" style="margin:0;">Aprobar y crear cupón</h2>
      <button type="button" id="cup-gen-close" class="btn secondary small">Cerrar</button>
    </div>
    <form id="form-cup-gen" class="panel-form">
      <input type="hidden" id="cup-gen-id-solicitud" value="">
      <input type="hidden" id="cup-gen-modulo" value="">
      <input type="hidden" id="cup-gen-plan" value="">
      <input type="hidden" id="cup-gen-periodo" value="">
      <p id="cup-gen-subtitle" class="admin-subtitle" style="margin-top:0;"></p>
      <div class="form-group" id="cup-gen-wrap-plan" hidden>
        <label for="cup-gen-plan-opcion">Plan *</label>
        <select id="cup-gen-plan-opcion">
          <option value="">Seleccione…</option>
        </select>
      </div>
      <div class="form-group" id="cup-gen-wrap-periodo" hidden>
        <label for="cup-gen-periodo-sel">Periodo *</label>
        <select id="cup-gen-periodo-sel">
          <option value="">Seleccione…</option>
          <option value="mensual">Mensual</option>
          <option value="anual">Anual</option>
        </select>
      </div>
      <p id="cup-gen-precio-preview" class="form-hint" style="margin:0 0 12px;"></p>
      <small class="form-hint">Se creará un cupón de monto fijo (1 uso) igual al precio seleccionado, vinculado al usuario de la solicitud.</small>
      <div class="form-actions" style="justify-content:flex-start;">
        <button type="submit" class="btn primary"><i class="fab fa-whatsapp" aria-hidden="true"></i> Crear cupón y WhatsApp</button>
      </div>
    </form>
  </div>
</div>
<style>
  .cup-hist-modal { position:fixed; inset:0; z-index:1000; display:flex; align-items:center; justify-content:center; padding:16px; }
  .cup-hist-modal__backdrop { position:absolute; inset:0; background:rgba(15,23,42,.55); }
  .cup-hist-modal__dialog { position:relative; z-index:1; width:min(920px,100%); max-height:90vh; overflow:auto; margin:0; }
  .cup-tab.active { pointer-events:none; }
</style>
<script src="<?= autoVer('js/cupones.js') ?>" defer></script>
</body>
</html>

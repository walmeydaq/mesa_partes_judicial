<?php
declare(strict_types=1);

require_once __DIR__ . '/../../../includes/security_helper.php';
security_session_start();
if (!isset($_SESSION['usuario']) || ($_SESSION['usuario']['rol'] ?? '') !== 'admin') {
    header('Location: ../../index.php');
    exit;
}
require_once __DIR__ . '/../../../core/config_load.php';
require_once __DIR__ . '/../../../includes/libro_reclamaciones_helper.php';
include '../../includes/head_setup.php';

$csrf = htmlspecialchars(security_csrf_token(), ENT_QUOTES, 'UTF-8');
$estados = libro_reclamaciones_estados();
$tipos = libro_reclamaciones_tipos();
$prov = libro_reclamaciones_proveedor($pdo);
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Libro de reclamaciones</title>
</head>
<body>
  <div class="admin-layout">
    <?php $currentPage = 'libro_reclamaciones'; include '../../includes/sidebar.php'; ?>

    <main class="admin-main">
      <header class="admin-header">
        <h1>Libro de reclamaciones</h1>
        <p class="admin-subtitle">Hojas virtuales registradas desde el portal (Ley 29571).</p>
      </header>

      <section class="admin-content">
        <div id="lr-message" class="admin-message" style="display:none;"></div>

        <div class="admin-panel" id="panel-lr-list">
          <div class="admin-filters admin-filters--inline-title" data-admin-filters>
            <div class="panel-header admin-filters__header">
              <div class="panel-header__title-row">
                <h2>Hojas registradas</h2>
                <button type="button" class="btn secondary small admin-filters__toggle" aria-expanded="false" aria-controls="lr-filters-panel">
                  <i class="fas fa-filter" aria-hidden="true"></i> Filtros
                  <span class="admin-filters__badge" hidden>0</span>
                </button>
              </div>
              <div style="display:flex;gap:8px;flex-wrap:wrap;">
                <button type="button" id="lr-btn-actualizar" class="btn secondary small" title="Actualizar"><i class="fas fa-rotate"></i></button>
                <button type="button" id="btn-lr-config" class="btn primary">
                  <i class="fas fa-cog" aria-hidden="true"></i> Configuración
                </button>
              </div>
            </div>
            <div class="admin-filters__panel filters-bar" id="lr-filters-panel" hidden>
              <div class="filter-group">
                <label for="lr-f-busqueda">Buscar</label>
                <input type="text" id="lr-f-busqueda" class="filter-input filter-input--md" placeholder="Código, nombre, email, documento…">
              </div>
              <div class="filter-group">
                <label for="lr-f-tipo">Tipo</label>
                <select id="lr-f-tipo" class="filter-input">
                  <option value="">Todos</option>
                  <?php foreach ($tipos as $k => $lab): ?>
                  <option value="<?= htmlspecialchars($k, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($lab, ENT_QUOTES, 'UTF-8') ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="filter-group">
                <label for="lr-f-estado">Estado</label>
                <select id="lr-f-estado" class="filter-input">
                  <option value="">Todos</option>
                  <?php foreach ($estados as $k => $lab): ?>
                  <option value="<?= htmlspecialchars($k, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($lab, ENT_QUOTES, 'UTF-8') ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="filter-group">
                <label for="lr-f-desde">Desde</label>
                <input type="date" id="lr-f-desde" class="filter-input">
              </div>
              <div class="filter-group">
                <label for="lr-f-hasta">Hasta</label>
                <input type="date" id="lr-f-hasta" class="filter-input">
              </div>
              <div class="filter-group filter-group--actions">
                <button type="button" id="lr-btn-filtrar" class="btn primary small" data-filters-apply>Aplicar</button>
                <button type="button" id="lr-btn-limpiar" class="btn secondary small">Limpiar</button>
              </div>
            </div>
          </div>

          <div class="admin-table-wrapper">
            <table class="admin-table" id="tabla-libro">
              <thead>
                <tr>
                  <th class="sortable desc" data-sort="fecha_registro">Fecha <span class="sort-icon"></span></th>
                  <th class="sortable" data-sort="codigo">Código <span class="sort-icon"></span></th>
                  <th>Tipo</th>
                  <th class="sortable" data-sort="nombres">Consumidor <span class="sort-icon"></span></th>
                  <th>Estado</th>
                  <th style="text-align:center;">Acciones</th>
                </tr>
              </thead>
              <tbody></tbody>
            </table>
          </div>
          <div id="pagination-container"></div>
        </div>

        <div class="admin-panel" id="panel-lr-config" style="display:none;">
          <div class="panel-header">
            <h2>Datos del proveedor</h2>
            <button type="button" id="lr-config-cancelar" class="btn secondary small">Volver al listado</button>
          </div>
          <div class="panel-form panel-form-wide">
            <p class="form-hint" style="margin:0 0 1rem;">
              La identificación del proveedor en el Libro de reclamaciones usa los mismos datos de
              <strong>Configuración → Privacidad / ARCO</strong> (razón social, RUC y domicilio).
            </p>
            <fieldset class="form-section">
              <legend>Vista previa (solo lectura)</legend>
              <p><strong>Razón social:</strong> <?= htmlspecialchars($prov['razon_social'], ENT_QUOTES, 'UTF-8') ?></p>
              <p><strong>RUC:</strong> <?= htmlspecialchars($prov['ruc'] !== '' ? $prov['ruc'] : '—', ENT_QUOTES, 'UTF-8') ?></p>
              <p><strong>Dirección:</strong> <?= htmlspecialchars(
                  trim(implode(', ', array_filter([
                      $prov['direccion'],
                      $prov['distrito'],
                      $prov['provincia'],
                      $prov['departamento'],
                  ], static fn ($v) => $v !== ''))),
                  ENT_QUOTES,
                  'UTF-8'
              ) ?: '—' ?></p>
            </fieldset>
            <div class="form-actions" style="justify-content:flex-start;">
              <a href="<?= htmlspecialchars(admin_url('modules/configuracion/configuracion.php'), ENT_QUOTES, 'UTF-8') ?>" class="btn primary">
                <i class="fas fa-user-shield" aria-hidden="true"></i> Editar en Privacidad / ARCO
              </a>
            </div>
          </div>
        </div>
      </section>
    </main>
  </div>

  <div id="modal-libro" class="modal" style="display:none;">
    <div class="modal-content" style="max-width:720px;">
      <div class="panel-header">
        <h2 id="modal-libro-title">Detalle de hoja</h2>
        <button type="button" class="btn secondary small" id="lr-btn-close-modal" title="Cerrar"><i class="fas fa-times"></i></button>
      </div>
      <div id="modal-libro-body"></div>
      <form id="lr-form-respuesta" class="panel-form" style="padding:12px 16px 16px; border-top:1px solid #e5e7eb;">
        <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
        <input type="hidden" name="action" value="responder">
        <input type="hidden" name="id_reclamacion" id="lr-id-reclamacion" value="">
        <div class="form-group">
          <label for="lr-estado">Estado</label>
          <select id="lr-estado" name="estado" required>
            <?php foreach ($estados as $k => $lab): ?>
            <option value="<?= htmlspecialchars($k, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($lab, ENT_QUOTES, 'UTF-8') ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label for="lr-respuesta">Respuesta del proveedor</label>
          <textarea id="lr-respuesta" name="respuesta_admin" rows="5" maxlength="8000" placeholder="Redacta la respuesta al consumidor…"></textarea>
        </div>
        <div class="modal-actions" style="display:flex;gap:8px;flex-wrap:wrap;">
          <button type="submit" class="btn primary">Guardar respuesta</button>
          <a href="#" target="_blank" rel="noopener" id="lr-link-hoja" class="btn secondary" style="display:none;">Ver hoja</a>
          <button type="button" class="btn secondary" id="lr-btn-cerrar-modal-action">Cerrar</button>
        </div>
      </form>
    </div>
  </div>

  <script>
    window.LR_CSRF = <?= json_encode(security_csrf_token(), JSON_UNESCAPED_UNICODE) ?>;
  </script>
  <script src="<?= autoVer('js/libro_reclamaciones.js') ?>" defer></script>
</body>
</html>

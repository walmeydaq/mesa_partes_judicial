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
  <title>Legajos</title>
</head>
<body>
<div class="admin-layout">
<?php $currentPage = 'legajos'; include '../../includes/sidebar.php'; ?>
<main class="admin-main">
  <header class="admin-header">
    <h1>Legajos</h1>
    <p class="admin-subtitle">Listado de legajos creados y cambio de estado.</p>
  </header>
  <section class="admin-content">
    <div id="lg-msg" class="admin-message" style="display:none"></div>
    <div class="admin-panel" id="panel-lg-list">
      <div class="admin-filters admin-filters--inline-title" data-admin-filters>
        <div class="panel-header admin-filters__header">
          <div class="panel-header__title-row">
            <h2>Listado</h2>
            <button type="button" class="btn secondary small admin-filters__toggle" aria-expanded="false" aria-controls="lg-filters">
              <i class="fas fa-filter" aria-hidden="true"></i> Filtros
            </button>
          </div>
        </div>
        <div class="admin-filters__panel filters-bar" id="lg-filters" hidden>
          <div class="filter-group">
            <label for="lg-q">Número</label>
            <input type="text" id="lg-q" class="filter-input filter-input--md" maxlength="20">
          </div>
          <div class="filter-group">
            <label for="lg-tipo">Tipo</label>
            <select id="lg-tipo" class="filter-input">
              <option value="">Todos</option>
              <option value="LG">Juzgado</option>
              <option value="LF">Fiscalía</option>
            </select>
          </div>
          <div class="filter-group">
            <label for="lg-estado">Estado</label>
            <select id="lg-estado" class="filter-input">
              <option value="">Todos</option>
              <option value="02">En trámite</option>
              <option value="03">Anulado</option>
              <option value="04">Archivo</option>
              <option value="05">En ejecución</option>
              <option value="06">Acumulado</option>
            </select>
          </div>
        </div>
      </div>
      <div class="table-responsive">
        <table class="admin-table" id="tabla-legajos">
          <thead>
            <tr>
              <th class="sortable" data-sort="numero">Número</th>
              <th class="sortable" data-sort="tipo">Tipo</th>
              <th class="sortable" data-sort="anio">Año</th>
              <th class="sortable" data-sort="estado_id">Estado</th>
              <th>Usuario</th>
              <th class="sortable" data-sort="fecha_ing">Ingreso</th>
              <th>Acciones</th>
            </tr>
          </thead>
          <tbody></tbody>
        </table>
      </div>
      <div id="pagination-container"></div>
    </div>

    <div class="admin-panel" id="panel-lg-estado" style="display:none; margin-top:20px;">
      <div class="panel-header"><h2>Cambiar estado</h2></div>
      <form id="form-lg-estado" class="panel-form panel-form-wide">
        <fieldset class="form-section">
          <legend>Estado del legajo <span id="lg-estado-id"></span></legend>
          <div class="form-row">
            <div class="form-group">
              <label for="lg-nuevo-estado">Nuevo estado</label>
              <select id="lg-nuevo-estado" name="estado_id" required>
                <option value="02">En trámite</option>
                <option value="03">Anulado</option>
                <option value="05">En ejecución</option>
              </select>
            </div>
            <div class="form-group">
              <label for="lg-motivo">Motivo</label>
              <input type="text" id="lg-motivo" name="motivo" maxlength="100" required>
            </div>
          </div>
        </fieldset>
        <div class="form-actions" style="justify-content: flex-start;">
          <button type="submit" class="btn primary"><i class="fas fa-save"></i> Guardar</button>
          <button type="button" class="btn secondary" id="lg-cancelar">Cancelar</button>
        </div>
      </form>
    </div>
  </section>
</main>
</div>
<script src="<?= htmlspecialchars(autoVer('js/legajos.js')) ?>" defer></script>
</body>
</html>

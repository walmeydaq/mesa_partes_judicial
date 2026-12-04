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
  <title>Catálogos de legajo</title>
</head>
<body>
<div class="admin-layout">
<?php $currentPage = 'legajo_catalogos'; include '../../includes/sidebar.php'; ?>
<main class="admin-main">
  <header class="admin-header">
    <h1>Catálogos de legajo</h1>
    <p class="admin-subtitle">Maestros que usa el registro de legajos. Los estados del trámite son fijos.</p>
  </header>
  <section class="admin-content">
    <div id="cat-msg" class="admin-message" style="display:none"></div>
    <div class="admin-panel">
      <div class="admin-filters" data-admin-filters>
        <div class="panel-header admin-filters__header">
          <div class="panel-header__title-row">
            <h2 id="cat-titulo">Catálogo</h2>
            <button type="button" class="btn secondary small admin-filters__toggle" aria-expanded="false" aria-controls="cat-filters">
              <i class="fas fa-filter" aria-hidden="true"></i> Filtros
            </button>
          </div>
          <button type="button" class="btn primary" id="cat-nuevo"><i class="fas fa-plus"></i> Nuevo</button>
        </div>
        <div class="admin-filters__panel filters-bar" id="cat-filters" hidden>
          <div class="filter-group">
            <label for="cat-tabla">Catálogo</label>
            <select id="cat-tabla" class="filter-input"></select>
          </div>
          <div class="filter-group">
            <label for="cat-q">Búsqueda</label>
            <input type="text" id="cat-q" class="filter-input filter-input--md" maxlength="80">
          </div>
        </div>
      </div>
      <div class="table-responsive">
        <table class="admin-table" id="tabla-cat">
          <thead><tr id="cat-head"></tr></thead>
          <tbody></tbody>
        </table>
      </div>
      <div id="pagination-container"></div>
    </div>

    <div class="admin-panel" id="panel-cat-form" style="display:none; margin-top:20px;">
      <div class="panel-header"><h2 id="cat-form-titulo">Registrar</h2></div>
      <form id="form-cat" class="panel-form panel-form-wide">
        <input type="hidden" id="cat-id" name="id" value="">
        <fieldset class="form-section">
          <legend>Datos</legend>
          <div class="form-row">
            <div class="form-group">
              <label for="cat-codigo">Código</label>
              <input type="text" id="cat-codigo" name="codigo" maxlength="12" required>
            </div>
            <div class="form-group" id="wrap-desc">
              <label for="cat-desc">Descripción</label>
              <input type="text" id="cat-desc" name="descripcion" maxlength="200">
            </div>
            <div class="form-group">
              <label for="cat-estado">Estado</label>
              <select id="cat-estado" name="estado">
                <option value="activo">Activo</option>
                <option value="inactivo">Inactivo</option>
              </select>
            </div>
          </div>
          <div id="cat-extra-personal" hidden>
            <div class="form-row">
              <div class="form-group"><label for="cat-nombres">Nombres</label><input type="text" id="cat-nombres" maxlength="80"></div>
              <div class="form-group"><label for="cat-pat">Apellido paterno</label><input type="text" id="cat-pat" maxlength="80"></div>
              <div class="form-group"><label for="cat-mat">Apellido materno</label><input type="text" id="cat-mat" maxlength="80"></div>
            </div>
            <div class="form-row">
              <div class="form-group"><label for="cat-area">Área</label><select id="cat-area"></select></div>
              <div class="form-group"><label for="cat-cargo">Cargo</label><select id="cat-cargo"></select></div>
            </div>
          </div>
          <div id="cat-extra-parte" hidden>
            <div class="form-row">
              <div class="form-group">
                <label for="cat-persona">Tipo</label>
                <select id="cat-persona">
                  <option value="natural">Natural</option>
                  <option value="juridica">Jurídica</option>
                </select>
              </div>
              <div class="form-group"><label for="cat-doc">Documento</label><input type="text" id="cat-doc" maxlength="11"></div>
              <div class="form-group"><label for="cat-razon">Razón social</label><input type="text" id="cat-razon" maxlength="150"></div>
            </div>
            <div class="form-row">
              <div class="form-group"><label for="cat-pnombres">Nombres</label><input type="text" id="cat-pnombres" maxlength="150"></div>
              <div class="form-group"><label for="cat-ppat">Apellido paterno</label><input type="text" id="cat-ppat" maxlength="150"></div>
              <div class="form-group"><label for="cat-pmat">Apellido materno</label><input type="text" id="cat-pmat" maxlength="150"></div>
            </div>
            <div class="form-row">
              <div class="form-group"><label for="cat-dir">Dirección</label><input type="text" id="cat-dir" maxlength="120"></div>
              <div class="form-group"><label for="cat-tel">Teléfono</label><input type="text" id="cat-tel" maxlength="120"></div>
              <div class="form-group"><label for="cat-correo">Correo</label><input type="email" id="cat-correo" maxlength="120"></div>
            </div>
          </div>
        </fieldset>
        <div class="form-actions" style="justify-content: flex-start;">
          <button type="submit" class="btn primary"><i class="fas fa-save"></i> Guardar</button>
          <button type="button" class="btn secondary" id="cat-cancelar">Cancelar</button>
        </div>
      </form>
    </div>
  </section>
</main>
</div>
<script src="<?= htmlspecialchars(autoVer('js/legajo_catalogos.js')) ?>" defer></script>
</body>
</html>

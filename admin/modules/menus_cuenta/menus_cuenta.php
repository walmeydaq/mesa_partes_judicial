<?php
declare(strict_types=1);


require_once __DIR__ . '/../../../includes/security_helper.php';
security_session_start();

if (!isset($_SESSION['usuario']) || ($_SESSION['usuario']['rol'] ?? '') !== 'admin') {
    header('Location: ../../index.php');
    exit;
}

require_once __DIR__ . '/../../../core/config_load.php';
require_once __DIR__ . '/../../../includes/cuenta_menus_helper.php';
require_once __DIR__ . '/../../../includes/usuario_rol_helper.php';
include '../../includes/head_setup.php';

$rolesCuenta = cuenta_menus_roles($pdo);
$rolesEtiquetas = cuenta_menus_roles_etiquetas($pdo);
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Menús de cuenta</title>
</head>
<body>
<div class="admin-layout">
  <?php $currentPage = 'menus_cuenta'; include '../../includes/sidebar.php'; ?>
  <main class="admin-main">
    <header class="admin-header">
      <h1>Menús del panel de cuenta</h1>
      <p class="admin-subtitle">Configura qué módulos ve cada tipo de usuario en <code>/cuenta</code>. Perfil, desactivar cuenta y cerrar sesión siempre están visibles.</p>
    </header>

    <section class="admin-content">
      <div id="mc-msg" class="admin-message" style="display:none;"></div>

      <div class="admin-panel" id="panel-listado">
        <div class="admin-filters admin-filters--inline-title" data-admin-filters>
          <div class="panel-header admin-filters__header">
            <div class="panel-header__title-row">
              <h2>Módulos configurables</h2>
              <button type="button" class="btn secondary small admin-filters__toggle" aria-expanded="false" aria-controls="mc-filters">
                <i class="fas fa-filter" aria-hidden="true"></i> Filtros
                <span class="admin-filters__badge" hidden>0</span>
              </button>
            </div>
          </div>
          <div class="admin-filters__panel filters-bar" id="mc-filters" hidden>
            <div class="filter-group">
              <label for="mc-f-estado">Estado global</label>
              <select id="mc-f-estado" class="filter-input filter-input--sm">
                <option value="">Todos</option>
                <option value="activo" selected>Activo</option>
                <option value="inactivo">Inactivo</option>
              </select>
            </div>
            <div class="filter-group">
              <label for="mc-f-rol">Rol (activo)</label>
              <select id="mc-f-rol" class="filter-input filter-input--md">
                <option value="">Todos</option>
                <?php foreach ($rolesCuenta as $rol): ?>
                <option value="<?= htmlspecialchars($rol, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($rolesEtiquetas[$rol] ?? ucfirst($rol), ENT_QUOTES, 'UTF-8') ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="filter-group filter-group--actions">
              <button type="button" id="mc-btn-filtrar" class="btn primary small">Aplicar</button>
              <button type="button" id="mc-btn-limpiar" class="btn secondary small">Limpiar</button>
            </div>
          </div>
        </div>

        <div class="admin-table-wrapper">
          <table class="admin-table" id="tabla-menus-cuenta">
            <thead>
              <tr>
                <th class="sortable asc" data-sort="orden">Orden <span class="sort-icon"></span></th>
                <th class="sortable" data-sort="nombre">Menú <span class="sort-icon"></span></th>
                <th class="sortable" data-sort="slug">Slug <span class="sort-icon"></span></th>
                <th class="sortable" data-sort="estado">Estado <span class="sort-icon"></span></th>
                <th>Roles activos</th>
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
          <h2 id="mc-form-title">Editar módulo</h2>
        </div>
        <form id="form-menus-cuenta" class="panel-form">
          <input type="hidden" id="mc-id-menu" name="id_menu">

          <fieldset class="form-section">
            <legend>Datos del módulo</legend>
            <div class="form-row">
              <div class="form-group">
                <label for="mc-slug">Slug</label>
                <input type="text" id="mc-slug" name="slug" readonly>
              </div>
              <div class="form-group">
                <label for="mc-nombre">Nombre visible</label>
                <input type="text" id="mc-nombre" name="nombre" required maxlength="120">
              </div>
            </div>
            <div class="form-row">
              <div class="form-group">
                <label for="mc-icono">Icono (Font Awesome)</label>
                <div class="admin-icon-field">
                  <div class="admin-icon-field__preview" aria-hidden="true">
                    <i id="mc-icono-preview" class="fa-solid fa-circle"></i>
                  </div>
                  <input type="text" id="mc-icono" name="icono" placeholder="fa-user" maxlength="64">
                  <button type="button" id="mc-btn-icono-picker" class="btn secondary">Seleccionar icono</button>
                </div>
                <p class="form-hint">Clase sin prefijo, por ejemplo <code>fa-user</code>. También puede escribirla manualmente.</p>
              </div>
              <div class="form-group">
                <label for="mc-orden">Orden</label>
                <input type="number" id="mc-orden" name="orden" min="0" value="0">
                <p class="form-hint">Activos: 1 en adelante. Inactivos: 0. Al reactivar, el módulo pasa al final.</p>
              </div>
              <div class="form-group">
                <label for="mc-estado">Estado global</label>
                <select id="mc-estado" name="estado">
                  <option value="activo">Activo</option>
                  <option value="inactivo">Inactivo</option>
                </select>
              </div>
            </div>
          </fieldset>

          <fieldset class="form-section">
            <legend>Permisos por rol</legend>
            <p class="form-hint">Marca los roles activos del catálogo de usuarios que pueden ver este módulo.</p>
            <div class="form-row" id="mc-roles-checkboxes" style="display:flex; flex-wrap:wrap; gap:12px 20px;">
              <?php foreach ($rolesCuenta as $rol): ?>
              <label class="checkbox-inline">
                <input type="checkbox" name="roles[]" value="<?= htmlspecialchars($rol, ENT_QUOTES, 'UTF-8') ?>">
                <?= htmlspecialchars($rolesEtiquetas[$rol] ?? ucfirst($rol), ENT_QUOTES, 'UTF-8') ?>
              </label>
              <?php endforeach; ?>
            </div>
          </fieldset>

          <div class="form-actions">
            <button type="submit" class="btn primary">Guardar</button>
            <button type="button" id="mc-btn-cancelar" class="btn secondary">Cancelar</button>
          </div>
        </form>
      </div>
    </section>
  </main>
</div>
<script>
  window.MC_ROL_LABELS = <?= json_encode($rolesEtiquetas, JSON_UNESCAPED_UNICODE) ?>;
</script>
<script src="<?= autoVer('../../js/admin_icon_picker.js') ?>"></script>
<script src="<?= autoVer('js/menus_cuenta.js') ?>" defer></script>
</body>
</html>

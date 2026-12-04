<?php
    declare(strict_types=1);
    
require_once __DIR__ . '/../../../includes/security_helper.php';
security_session_start();
    if (!isset($_SESSION['usuario']) || ($_SESSION['usuario']['rol'] ?? '') !== 'admin') {
        header('Location: ../../index.php'); exit;
    }
    require_once __DIR__ . '/../../../core/config_load.php';
    require_once __DIR__ . '/../../../includes/usuario_rol_helper.php';
    include '../../includes/head_setup.php';
    $usuario = $_SESSION['usuario'];
    $usuarioRolesMap = usuario_roles_map($pdo);
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Usuarios - SISMYPE</title>
</head>
<body>
  <div class="admin-layout">
    <?php $currentPage = 'usuarios'; include '../../includes/sidebar.php'; ?>
    <main class="admin-main">
      <header class="admin-header">
        <h1>Gestión de Usuarios</h1>
        <p class="admin-subtitle">Filtra, ordena y administra los accesos.</p>
      </header>

      <section class="admin-content">
        <div id="user-message" class="admin-message" style="display:none;"></div>

        <div class="admin-panel" id="panel-usuario-roles" style="display:none; margin-bottom:20px;">
          <div class="panel-header" style="display:flex; justify-content:space-between; align-items:center; gap:12px; flex-wrap:wrap;">
            <h2>Roles de usuario</h2>
            <div style="display:flex; gap:8px; flex-wrap:wrap;">
              <button type="button" id="btn-rol-nuevo" class="btn primary small"><i class="fas fa-plus" aria-hidden="true"></i> Nuevo rol</button>
              <button type="button" id="btn-roles-cerrar" class="btn secondary small">Volver al listado</button>
            </div>
          </div>
          <p class="admin-subtitle" style="margin:0 0 12px; padding:0 16px;">
            Define los roles disponibles al crear o editar usuarios. Los roles de sistema (Cliente, Administrador) no se pueden eliminar.
          </p>
          <div class="admin-table-wrapper">
            <table class="admin-table" id="tabla-usuario-roles">
              <thead>
                <tr>
                  <th style="width:70px;">Orden</th>
                  <th>Nombre</th>
                  <th>Código</th>
                  <th>Usuarios</th>
                  <th>Estado</th>
                  <th style="text-align:center;">Acciones</th>
                </tr>
              </thead>
              <tbody></tbody>
            </table>
          </div>
          <div class="admin-panel" id="panel-rol-form" style="display:none; margin:16px; border:1px solid var(--color-border-light, #e5e7eb);">
            <div class="panel-header"><h2 id="rol-form-title">Nuevo rol</h2></div>
            <form id="form-rol-usuario" class="panel-form">
              <input type="hidden" id="rol-id" name="id_rol" value="0">
              <fieldset class="form-section">
                <legend>Datos del rol</legend>
                <div class="form-row">
                  <div class="form-group">
                    <label for="rol-nombre">Nombre visible *</label>
                    <input type="text" id="rol-nombre" name="nombre" maxlength="100" required placeholder="Ej. Supervisor">
                  </div>
                  <div class="form-group">
                    <label for="rol-codigo">Código (solo al crear)</label>
                    <input type="text" id="rol-codigo" name="codigo" maxlength="32" placeholder="supervisor">
                    <small class="form-hint">Identificador interno en minúsculas. No se puede cambiar después.</small>
                  </div>
                  <div class="form-group">
                    <label for="rol-estado">Estado</label>
                    <select id="rol-estado" name="estado">
                      <option value="activo">Activo</option>
                      <option value="inactivo">Inactivo</option>
                    </select>
                  </div>
                </div>
              </fieldset>
              <div class="form-actions" style="justify-content:flex-start;">
                <button type="submit" class="btn primary small"><i class="fas fa-save" aria-hidden="true"></i> Guardar rol</button>
                <button type="button" id="btn-rol-cancelar" class="btn secondary small">Cancelar</button>
              </div>
            </form>
          </div>
        </div>

        <div class="admin-panel" id="panel-listado">
            <div class="admin-filters admin-filters--inline-title" data-admin-filters>
              <div class="panel-header admin-filters__header">
                <div class="panel-header__title-row">
                  <h2>Listado de usuarios</h2>
                  <button type="button"
                          class="btn secondary small admin-filters__toggle"
                          aria-expanded="false"
                          aria-controls="user-filters-panel">
                    <i class="fas fa-filter" aria-hidden="true"></i> Filtros
                    <span class="admin-filters__badge" hidden>0</span>
                  </button>
                </div>
                <div style="display:flex; gap:8px; flex-wrap:wrap;">
                  <button type="button" id="btn-admin-roles" class="btn secondary">
                    <i class="fas fa-user-tag" aria-hidden="true"></i> Administrar roles
                  </button>
                  <button type="button" id="btn-nuevo-usuario" class="btn primary">Nuevo usuario</button>
                </div>
              </div>
              <div class="admin-filters__panel filters-bar" id="user-filters-panel" hidden>
                <div class="filter-group">
                    <label for="f-nombre">Nombre / Email / DNI</label>
                    <input type="text" id="f-nombre" class="filter-input filter-input--md" placeholder="Buscar...">
                </div>
                <div class="filter-group">
                    <label for="f-telefono">Celular</label>
                    <input type="text" id="f-telefono" class="filter-input filter-input--sm" placeholder="999...">
                </div>
                <div class="filter-group">
                    <label for="f-rol">Rol</label>
                    <select id="f-rol" class="filter-input filter-input--sm">
                        <?= usuario_roles_options_html($pdo, '', true, 'Todos') ?>
                    </select>
                </div>
                <div class="filter-group">
                    <label for="f-estado">Estado</label>
                    <select id="f-estado" class="filter-input filter-input--sm">
                        <option value="">Todos</option>
                        <option value="activo">Activo</option>
                        <option value="inactivo">Inactivo</option>
                    </select>
                </div>
                <div class="filter-group">
                    <label for="f-fec-ini">Conexión (Desde)</label>
                    <input type="date" id="f-fec-ini" class="filter-input">
                </div>
                <div class="filter-group">
                    <label for="f-fec-fin">Conexión (Hasta)</label>
                    <input type="date" id="f-fec-fin" class="filter-input">
                </div>
                <div class="filter-group filter-actions">
                    <button type="button" id="btn-filtrar" class="btn primary small" data-filters-apply>Filtrar</button>
                    <button type="button" id="btn-limpiar" class="btn secondary small">Limpiar</button>
                </div>
              </div>
            </div>

            <div class="admin-table-wrapper">
                <table class="admin-table" id="tabla-usuarios">
                <thead>
                    <tr>
                    <th style="width:64px;">Foto</th>
                    <th class="sortable" data-sort="nombres">Nombre <span class="sort-icon"></span></th>
                    <th class="sortable" data-sort="dni">DNI <span class="sort-icon"></span></th>
                    <th class="sortable" data-sort="rol">Rol <span class="sort-icon"></span></th>
                    <th class="sortable" data-sort="telefono">Celular <span class="sort-icon"></span></th>
                    <th class="sortable" data-sort="estado">Estado <span class="sort-icon"></span></th>
                    <th class="sortable" data-sort="fecha_ult_acceso" style="min-width: 140px;">Ult. Conexión <span class="sort-icon"></span></th>
                    <th>Acciones</th>
                    </tr>
                </thead>
                <tbody></tbody>
                </table>
            </div>

            <div id="pagination-container"></div>
        </div>

        <div class="admin-panel" id="panel-form-usuario" style="display:none;">
          <div class="panel-header"><h2 id="user-form-title">Registrar usuario</h2></div>
          <form id="form-usuario" class="panel-form" style="max-width: 100%;">
            <input type="hidden" id="user-id" name="id_usuario">
            <fieldset class="form-section">
              <legend>Datos personales</legend>
              <div class="form-row">
                <div class="form-group">
                  <label for="user-dni">DNI *</label>
                  <input type="text" id="user-dni" name="dni" maxlength="8" required placeholder="8 dígitos">
                </div>
                <div class="form-group">
                  <label for="user-nombres">Nombres *</label>
                  <input type="text" id="user-nombres" name="nombres" required>
                </div>
                <div class="form-group">
                  <label for="user-apellidos">Apellidos *</label>
                  <input type="text" id="user-apellidos" name="apellidos" required>
                </div>
              </div>
            </fieldset>
            <fieldset class="form-section">
              <legend>Contacto y acceso</legend>
              <div class="form-row">
                <div class="form-group">
                  <label for="user-sexo">Sexo *</label>
                  <select id="user-sexo" name="id_sexo" required>
                    <option value="M">Masculino</option>
                    <option value="F">Femenino</option>
                  </select>
                </div>
                <div class="form-group">
                  <label for="user-email">Email *</label>
                  <input type="email" id="user-email" name="email" required>
                </div>
                <div class="form-group">
                  <label for="user-telefono">Teléfono</label>
                  <input type="text" id="user-telefono" name="telefono" maxlength="20" placeholder="Solo registro">
                </div>
                <div class="form-group">
                  <label for="user-whatsapp">WhatsApp</label>
                  <input type="text" id="user-whatsapp" name="whatsapp" maxlength="20" inputmode="numeric" placeholder="Para mensajes">
                </div>
              </div>
              <div class="form-row">
                <div class="form-group">
                  <label for="user-rol">Rol</label>
                  <select id="user-rol" name="rol">
                    <?= usuario_roles_options_html($pdo, 'usuario') ?>
                  </select>
                </div>
                <div class="form-group">
                  <label for="user-estado">Estado</label>
                  <select id="user-estado" name="estado">
                    <option value="activo">Activo</option>
                    <option value="inactivo">Inactivo</option>
                  </select>
                </div>
                <div class="form-group">
                  <label for="user-password">Contraseña</label>
                  <div class="input-group" style="display:flex; gap:5px;">
                    <input type="password" id="user-password" name="password" placeholder="Dejar vacío si no cambia">
                    <button type="button" id="btn-gen-pass" class="btn secondary small" title="Generar segura"><i class="fas fa-key"></i></button>
                  </div>
                  <small style="color:#6b7280; font-size:0.75rem;">Mínimo 6 caracteres si se cambia.</small>
                </div>
              </div>
            </fieldset>
            <div class="form-actions" style="justify-content: flex-start;">
                <button type="submit" class="btn primary"><i class="fas fa-save"></i> Guardar</button>
                <button type="button" id="btn-user-cancelar" class="btn secondary">Cancelar</button>
            </div>
          </form>
        </div>
      </section>
    </main>
  </div>

  <div id="modal-establecimientos" class="modal">
      <div class="modal-content" style="max-width: 500px;">
          <header class="panel-header">
              <h2>Accesos: <span id="est-nombre-usuario"></span></h2>
              <button type="button" class="btn small" data-modal-close="modal-establecimientos"><i class="fas fa-times"></i></button>
          </header>
          <form id="form-establecimientos">
              <input type="hidden" id="est-id-usuario" name="id_usuario">
              <p style="font-size: 0.85rem; color: #666; margin-bottom: 15px;">Selecciona los establecimientos permitidos y marca cuál será el principal.</p>
              
              <div id="container-checkbox-establecimientos" style="max-height: 350px; overflow-y: auto; padding-right: 5px;">
                  </div>

              <div class="modal-actions">
                  <button type="submit" class="btn primary">Guardar Cambios</button>
                  <button type="button" class="btn secondary" data-modal-close="modal-establecimientos">Cerrar</button>
              </div>
          </form>
      </div>
  </div>

  <div id="modal-permisos-menu" class="modal">
      <div class="modal-content" style="max-width: 680px;">
          <header class="panel-header">
              <h2>Permisos de menú: <span id="perm-nombre-usuario"></span></h2>
              <button type="button" class="btn small" data-modal-close="modal-permisos-menu"><i class="fas fa-times"></i></button>
          </header>
          <form id="form-permisos-menu">
              <input type="hidden" id="perm-id-usuario" name="id_usuario">
              <p style="font-size:0.85rem; color:#666; margin-bottom:8px;">
                  Marca los módulos que podrá ver el usuario y, opcionalmente, si tiene edición.
              </p>
              <p id="perm-giro-info" style="font-size:0.82rem; color:#2563eb; margin-bottom:15px; display:none;"></p>
              <div id="container-permisos-menu" style="max-height: 360px; overflow-y: auto; padding-right: 5px;">
              </div>
              <div class="modal-actions">
                  <button type="submit" class="btn primary">Guardar permisos</button>
                  <button type="button" class="btn secondary" data-modal-close="modal-permisos-menu">Cerrar</button>
              </div>
          </form>
      </div>
  </div>
  <script>
    window.USUARIO_ROLES_LABELS = <?= json_encode($usuarioRolesMap, JSON_UNESCAPED_UNICODE) ?>;
    <?php
      require_once __DIR__ . '/../../../includes/seo_helper.php';
      $tituloWa = trim((string) ($webConfig['titulo_web'] ?? 'Chincha.pe'));
      $baseWa = rtrim(seo_base_url(is_array($webConfig ?? null) ? $webConfig : null), '/');
      $usuariosWaCfg = [
          'titulo' => $tituloWa !== '' ? $tituloWa : 'Chincha.pe',
          'cuenta' => $baseWa . '/cuenta',
          'comunidad' => $baseWa . '/comunidad',
          'terminos' => $baseWa . site_url('terminos'),
          'privacidad' => $baseWa . site_url('privacidad'),
      ];
    ?>
    window.USUARIO_WA = <?= json_encode($usuariosWaCfg, JSON_UNESCAPED_UNICODE) ?>;
  </script>
  <script src="<?= autoVer('js/usuarios.js') ?>" defer></script>
</body>
</html>

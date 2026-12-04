<?php
    declare(strict_types=1);
    
require_once __DIR__ . '/../../../includes/security_helper.php';
security_session_start();
    if (!isset($_SESSION['usuario']) || ($_SESSION['usuario']['rol'] ?? '') !== 'admin') {
        header('Location: ../../index.php'); exit;
    }
    require_once __DIR__ . '/../../../core/config_load.php';
    require_once __DIR__ . '/../../includes/panel_auth.php';
    include '../../includes/head_setup.php';
    $girosFiltro = $pdo->query('SELECT id_giro, nombre FROM giros ORDER BY nombre ASC')->fetchAll(PDO::FETCH_ASSOC);
    $idGiroConfig = getConfiguracionIdGiro($pdo);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Configuración de Menús Admin - SISMYPE</title>
</head>
<body>
    <div class="admin-layout">
        <?php $currentPage = 'menus_admin'; include '../../includes/sidebar.php'; ?>

        <main class="admin-main">
            <header class="admin-header">
                <h1>Menús del Sistema</h1>
                <p class="admin-subtitle">Gestiona los accesos del panel de administración.</p>
            </header>

            <section class="admin-content">
                <div id="msg-admin" class="admin-message" style="display:none;"></div>

                <div class="admin-panel" id="panel-listado">
                    <div class="admin-filters admin-filters--inline-title" data-admin-filters>
                      <div class="panel-header admin-filters__header">
                        <div class="panel-header__title-row">
                          <h2>Listado de Accesos</h2>
                          <button type="button"
                                  class="btn secondary small admin-filters__toggle"
                                  aria-expanded="false"
                                  aria-controls="menus-filters-panel">
                            <i class="fas fa-filter" aria-hidden="true"></i> Filtros
                            <span class="admin-filters__badge" hidden>0</span>
                          </button>
                        </div>
                        <button type="button" id="btn-nuevo" class="btn primary"><i class="fas fa-plus"></i> Nuevo Menú</button>
                      </div>
                      <div class="admin-filters__panel filters-bar" id="menus-filters-panel" hidden>
                        <div class="filter-group">
                            <label for="f-giro">Giro</label>
                            <select id="f-giro" class="filter-input filter-input--md">
                                <option value="">Todos los giros</option>
                                <?php foreach ($girosFiltro as $g): ?>
                                  <option value="<?= (int) $g['id_giro'] ?>"<?= $idGiroConfig === (int) $g['id_giro'] ? ' selected' : '' ?>>
                                    <?= htmlspecialchars((string) $g['nombre'], ENT_QUOTES, 'UTF-8') ?>
                                  </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="filter-group">
                            <label for="f-estado">Estado</label>
                            <select id="f-estado" class="filter-input filter-input--sm">
                                <option value="">Todos</option>
                                <option value="activo" selected>Activo</option>
                                <option value="inactivo">Inactivo</option>
                            </select>
                        </div>
                        <div class="filter-group filter-actions">
                            <button type="button" id="btn-filtrar" class="btn primary small" data-filters-apply>Filtrar</button>
                            <button type="button" id="btn-limpiar" class="btn secondary small">Limpiar</button>
                            <button type="button" id="btn-reindex-orden" class="btn secondary small" title="Renumerar del 1 al último según el giro filtrado">
                                <i class="fas fa-sort-numeric-down" aria-hidden="true"></i> Reindexar orden
                            </button>
                        </div>
                      </div>
                    </div>
                    <div class="admin-table-wrapper">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th class="sortable asc" data-sort="orden">Orden <span class="sort-icon"></span></th>
                                    <th class="sortable" data-sort="nombre">Menú <span class="sort-icon"></span></th>
                                    <th class="sortable" data-sort="current_page">Identificador <span class="sort-icon"></span></th>
                                    <th>Inicio</th>
                                    <th class="sortable" data-sort="estado">Estado <span class="sort-icon"></span></th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody id="lista-menus-admin"></tbody>
                        </table>
                    </div>
                    <div id="pagination-container"></div>
                </div>

                <div class="admin-panel" id="panel-form" style="display:none;">
                    <div class="panel-header">
                        <h2 id="form-title">Registrar Menú</h2>
                    </div>
                    <form id="form-menu-admin" class="panel-form">
                        <input type="hidden" id="id_menu" name="id_menu">
                        <fieldset class="form-section">
                            <legend>Datos del menú</legend>
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="nombre">Nombre mostrar</label>
                                    <input type="text" id="nombre" name="nombre" required placeholder="Ej: Atenciones">
                                </div>
                                <div class="form-group">
                                    <label for="url">Archivo URL (.php)</label>
                                    <input type="text" id="url" name="url" required placeholder="Ej: atenciones.php">
                                </div>
                            </div>
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="current_page">Current page</label>
                                    <input type="text" id="current_page" name="current_page" required placeholder="Ej: atenciones">
                                    <small style="color:#6b7280; font-size:0.75rem;">Variable <code>$currentPage</code> del sidebar.</small>
                                </div>
                                <div class="form-group">
                                    <label for="icono">Icono (FontAwesome)</label>
                                    <input type="text" id="icono" name="icono" placeholder="Ej: fas fa-notes-medical">
                                </div>
                            </div>
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="orden">Orden</label>
                                    <input type="number" id="orden" name="orden" value="0">
                                </div>
                                <div class="form-group">
                                    <label for="estado">Estado</label>
                                    <select id="estado" name="estado">
                                        <option value="activo">Activo</option>
                                        <option value="inactivo">Inactivo</option>
                                    </select>
                                </div>
                            </div>
                        </fieldset>
                        <div class="form-actions" style="justify-content: flex-start;">
                            <button type="submit" class="btn primary"><i class="fas fa-save"></i> Guardar</button>
                            <button type="button" id="btn-cancelar" class="btn secondary">Cancelar</button>
                        </div>
                    </form>
                </div>

                <div class="admin-panel" id="panel-form-giros" style="display:none;">
                    <div class="panel-header">
                        <h2 id="form-title-giros">Asignar Giros</h2>
                    </div>
                    <form id="form-giros-admin" class="panel-form">
                        <input type="hidden" id="id_menu_giro" name="id_menu">
                        <fieldset class="form-section">
                            <legend>Giros asignados</legend>
                            <div class="form-group" id="giros-container"></div>
                        </fieldset>
                        <div class="form-actions" style="justify-content: flex-start;">
                            <button type="submit" class="btn primary"><i class="fas fa-save"></i> Guardar</button>
                            <button type="button" id="btn-cancelar-giros" class="btn secondary">Cancelar</button>
                        </div>
                    </form>
                </div>
                
            </section>
        </main>
    </div>
    <script src="<?= autoVer('js/menus_admin.js') ?>" defer></script>
</body>
</html>
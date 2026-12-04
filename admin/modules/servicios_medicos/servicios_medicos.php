<?php
declare(strict_types=1);

require_once __DIR__ . '/../../../includes/security_helper.php';
// admin/modules/servicios_medicos/servicios_medicos.php
    
    security_session_start();
    if (!isset($_SESSION['usuario']) || ($_SESSION['usuario']['rol'] ?? '') !== 'admin') {
        header('Location: ../../index.php'); exit;
    }
    require_once __DIR__ . '/../../../core/config_load.php';
    include '../../includes/head_setup.php';
    $usuario = $_SESSION['usuario'];
    $stmtAreas = $pdo->query("SELECT id_area, nombre_area FROM areas WHERE estado='activo' ORDER BY nombre_area ASC");
    $areas = $stmtAreas->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Servicios Médicos - SISMYPE</title>
</head>
<body>
    <div class="admin-layout">
        <?php $currentPage = 'servicios_medicos'; include '../../includes/sidebar.php'; ?>

        <main class="admin-main">
            <header class="admin-header">
                <h1>Servicios Médicos</h1>
                <p>Listado de servicios médicos</p>
            </header>

            <section class="admin-content">
                <div id="panel-lista" class="admin-panel">
                    <div class="admin-filters admin-filters--inline-title" data-admin-filters>
                        <div class="panel-header admin-filters__header">
                            <div class="panel-header__title-row">
                                <h2>Listado de servicios</h2>
                                <button type="button" class="btn secondary small admin-filters__toggle" aria-expanded="false" aria-controls="sm-filters">
                                    <i class="fas fa-filter"></i> Filtros
                                </button>
                            </div>
                            <button id="btn-nuevo-servicio" class="btn primary"><i class="fas fa-plus"></i> Nuevo Servicio</button>
                        </div>
                        <div class="admin-filters__panel filters-bar" id="sm-filters" hidden>
                            <div class="filter-group">
                                <label for="f-sm-q">Buscar</label>
                                <input type="search" id="f-sm-q" class="filter-input" placeholder="Nombre del servicio...">
                            </div>
                            <div class="filter-group">
                                <label for="f-sm-estado">Estado</label>
                                <select id="f-sm-estado" class="filter-input">
                                    <option value="">Todos</option>
                                    <option value="activo">Activo</option>
                                    <option value="inactivo">Inactivo</option>
                                </select>
                            </div>
                            <div class="filter-group filter-actions">
                                <button type="button" id="btn-sm-filtrar" class="btn primary small" data-filters-apply>Filtrar</button>
                                <button type="button" id="btn-sm-limpiar" class="btn secondary small">Limpiar</button>
                            </div>
                        </div>
                    </div>
                    <div class="admin-table-wrapper">
                        <table class="admin-table" id="tabla-servicios">
                            <thead>
                                <tr>
                                    <th class="sortable" data-sort="id_servicio">ID <span class="sort-icon"></span></th>
                                    <th class="sortable" data-sort="nombre">Nombre del Servicio <span class="sort-icon"></span></th>
                                    <th class="sortable" data-sort="nombre_area">Área <span class="sort-icon"></span></th>
                                    <th class="sortable" data-sort="precio">Precio (S/) <span class="sort-icon"></span></th>
                                    <th class="sortable" data-sort="sesiones">N° Sesiones <span class="sort-icon"></span></th>
                                    <th class="sortable" data-sort="duracion">Duración (Min) <span class="sort-icon"></span></th>
                                    <th class="sortable" data-sort="estado">Estado <span class="sort-icon"></span></th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody id="lista-servicios-body"></tbody>
                        </table>
                    </div>
                    <div id="pagination-container"></div>
                </div>

                <div id="modal-servicio" class="modal">
                    <div class="modal-content" style="max-width: 700px;">
                        <h2 id="modal-titulo">Registrar Servicio</h2>
                        <form id="form-servicio" class="panel-form">
                            <input type="hidden" name="id_servicio" id="id_servicio_hidden">
                            <fieldset class="form-section">
                                <legend>Datos del servicio</legend>
                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="s-nombre">Nombre del servicio *</label>
                                        <input type="text" name="nombre" id="s-nombre" placeholder="Ej: Lipoescultura sin cirugía" required>
                                    </div>
                                    <div class="form-group">
                                        <label for="s-area">Área de atención *</label>
                                        <select name="id_area" id="s-area" required>
                                    <option value="">Seleccione área...</option>
                                    <?php foreach($areas as $a): ?>
                                        <option value="<?= $a['id_area'] ?>"><?= $a['nombre_area'] ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="form-row">
                                <div class="form-group">
                                    <label>Precio (S/) *</label>
                                    <input type="number" step="0.01" name="precio" id="s-precio" class="filter-input" placeholder="0.00" required>
                                </div>
                                <div class="form-group">
                                    <label>N° Sesiones *</label>
                                    <input type="number" name="sesiones" id="s-sesiones" class="filter-input" value="1" min="1" required>
                                </div>
                            </div>

                            <div class="form-row">
                                <div class="form-group">
                                    <label>Duración por Sesión (Minutos) *</label>
                                    <input type="number" name="duracion" id="s-duracion" class="filter-input" placeholder="Ej: 30" required>
                                </div>
                                <div class="form-group">
                                    <label>Estado</label>
                                    <select name="estado" id="s-estado" class="filter-input">
                                        <option value="activo">Activo</option>
                                        <option value="inactivo">Inactivo</option>
                                    </select>
                                </div>
                            </div>
                            </fieldset>
                            <div class="modal-actions">
                                <button type="submit" class="btn primary">Guardar Datos</button>
                                <button type="button" class="btn secondary" data-modal-close="modal-servicio">Cancelar</button>
                            </div>
                        </form>
                    </div>
                </div>
            </section>
        </main>
    </div>
    <script src="<?= autoVer('js/servicios_medicos.js') ?>" defer></script>
</body>
</html>

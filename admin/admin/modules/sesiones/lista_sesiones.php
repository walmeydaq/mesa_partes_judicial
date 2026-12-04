<?php
    declare(strict_types=1);
    
require_once __DIR__ . '/../../../includes/security_helper.php';
security_session_start();
    if (!isset($_SESSION['usuario']) || ($_SESSION['usuario']['rol'] ?? '') !== 'admin') {
        header('Location: ../../index.php'); exit;
    }
    require_once __DIR__ . '/../../../core/config_load.php';
    include '../../includes/head_setup.php';
    $hoy = date('Y-m-d');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Sesiones - SISMYPE</title>
    <style>
        .filter-bar { background: #fff; padding: 20px; border-radius: 8px; margin-bottom: 20px; display: flex; gap: 15px; align-items: flex-end; box-shadow: 0 2px 4px rgba(0,0,0,0.05); }
        .table-container { background: #fff; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 4px rgba(0,0,0,0.05); }
        .badge { padding: 4px 8px; border-radius: 4px; font-weight: bold; font-size: 0.7rem; text-transform: uppercase; }
        .badge-pendiente { background: #fef3c7; color: #92400e; }
        .badge-realizado { background: #dcfce7; color: #166534; }
        .badge-reprogramado { background: #dbeafe; color: #1e40af; }
        .badge-cancelado { background: #fee2e2; color: #991b1b; }
        .indicaciones-text { max-width: 250px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; color: #666; font-style: italic; }
        #edit-indicaciones-modal { width: 100%; box-sizing: border-box; resize: vertical; }
    </style>
</head>
<body>
    <div class="admin-layout">
        <?php $currentPage = 'sesiones_lista'; include '../../includes/sidebar.php'; ?>

        <main class="admin-main">
            <header class="admin-header">
                <div>
                    <h1>Sesiones</h1>
                    <p>Listado de sesiones programadas y seguimiento de indicaciones</p>
                </div>
            </header>

            <section class="admin-content">
                <div class="admin-panel">
                    <div class="admin-filters admin-filters--inline-title" data-admin-filters>
                        <div class="panel-header admin-filters__header">
                            <div class="panel-header__title-row">
                                <h2>Listado de sesiones</h2>
                                <button type="button"
                                        class="btn secondary small admin-filters__toggle"
                                        aria-expanded="false"
                                        aria-controls="sesiones-filters-panel">
                                    <i class="fas fa-filter" aria-hidden="true"></i> Filtros
                                    <span class="admin-filters__badge" hidden>0</span>
                                </button>
                            </div>
                        </div>
                        <div class="admin-filters__panel filters-bar" id="sesiones-filters-panel" hidden>
                            <div class="filter-group">
                                <label for="filtro-busqueda">Buscador en tiempo real</label>
                                <input type="text" id="filtro-busqueda" class="filter-input" placeholder="Nombre, DNI o HC...">
                            </div>
                            <div class="filter-group">
                                <label for="filtro-desde">Desde</label>
                                <input type="date" id="filtro-desde" class="filter-input" value="<?= $hoy ?>">
                            </div>
                            <div class="filter-group">
                                <label for="filtro-hasta">Hasta</label>
                                <input type="date" id="filtro-hasta" class="filter-input" value="<?= $hoy ?>">
                            </div>
                            <div class="filter-group">
                                <label for="filtro-estado">Estado</label>
                                <select id="filtro-estado" class="filter-input">
                                    <option value="">Todos</option>
                                    <option value="pendiente">Pendiente</option>
                                    <option value="realizado">Realizado</option>
                                    <option value="reprogramado">Reprogramado</option>
                                    <option value="cancelado">Anulado</option>
                                </select>
                            </div>
                            <div class="filter-group filter-actions">
                                <button type="button" class="btn primary small" id="btn-buscar" data-filters-apply>
                                    <i class="fas fa-search"></i> Buscar
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="admin-table-wrapper">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th class="sortable asc" data-sort="fecha_programada">Fecha/Hora <span class="sort-icon"></span></th>
                                    <th class="sortable" data-sort="codigo_atencion">Atención <span class="sort-icon"></span></th>
                                    <th class="sortable" data-sort="paciente">Paciente <span class="sort-icon"></span></th>
                                    <th class="sortable" data-sort="servicio">Servicio <span class="sort-icon"></span></th>
                                    <th class="sortable" data-sort="numero_sesion">N° Sesión <span class="sort-icon"></span></th>
                                    <th class="sortable" data-sort="estado">Estado <span class="sort-icon"></span></th>
                                    <th>Indicaciones</th>
                                    <th>Editor</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody id="tbody-sesiones"></tbody>
                        </table>
                    </div>
                    <div id="pagination-container"></div>
                </div>
            </section>
        </main>
    </div>

    <!-- MODAL EDICIÓN -->
    <div id="modal-editar-sesion-gral" class="modal">
        <div class="modal-content" style="max-width: 600px;">
            <h2>Editar Sesión</h2>
            <form id="form-edit-sesion-gral">
                <input type="hidden" name="id_sesion" id="id_sesion_hidden">
                <div class="form-row">
                    <div class="form-group">
                        <label>Fecha Programada</label>
                        <input type="datetime-local" name="fecha_programada" id="edit-fecha" class="filter-input">
                    </div>
                    <div class="form-group">
                        <label>Estado</label>
                        <select name="estado" id="edit-estado" class="filter-input">
                            <option value="pendiente">Pendiente</option>
                            <option value="realizado">Realizado</option>
                            <option value="reprogramado">Reprogramado</option>
                            <option value="cancelado">Anulado</option>
                        </select>
                    </div>
                </div>
                <div class="form-group" style="margin-top:15px; width: 100%;">
                    <label>Indicaciones / Observaciones</label>
                    <textarea name="indicaciones" id="edit-indicaciones-modal" class="filter-input" rows="6" placeholder="Escriba las indicaciones aquí..." style="width:100%"></textarea>
                </div>
                <div class="modal-actions">
                    <button type="submit" class="btn primary">Guardar Cambios</button>
                    <button type="button" class="btn secondary" data-modal-close="modal-editar-sesion-gral">Cancelar</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL IMPRESIÓN -->
    <div id="modal-impresion-sesion" class="modal">
        <div class="modal-content" style="max-width:400px; text-align:center;">
            <div class="modal-header">
                <h3>Imprimir Sesión</h3>
                <button type="button" class="close-btn" data-modal-close="modal-impresion-sesion">&times;</button>
            </div>
            <div style="padding: 20px;">
                <input type="hidden" id="print_id_sesion">
                <p>Seleccione el formato:</p>
                <div style="display:flex; justify-content:center; gap:15px; margin-top:15px;">
                    <button type="button" class="btn primary" data-print-format="a4">
                        <i class="fas fa-file-pdf"></i> A4
                    </button>
                    <button type="button" class="btn secondary" data-print-format="ticket">
                        <i class="fas fa-receipt"></i> Ticket
                    </button>
                </div>
            </div>
        </div>
    </div>
    <script src="<?= autoVer('js/lista_sesiones.js') ?>" defer></script>
</body>
</html>

<?php
    declare(strict_types=1);
    
require_once __DIR__ . '/../../../includes/security_helper.php';
security_session_start();
    if (!isset($_SESSION['usuario']) || ($_SESSION['usuario']['rol'] ?? '') !== 'admin') {
        header('Location: ../../index.php'); exit;
    }
    require_once __DIR__ . '/../../../core/config_load.php';
    include '../../includes/head_setup.php';
    $usuario = $_SESSION['usuario'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Programar Cita - SISMYPE</title>
</head>
<body>
    <div class="admin-layout">
        <?php $currentPage = 'programar_cita'; include '../../includes/sidebar.php'; ?>
        <main class="admin-main">
            <header class="admin-header">
                <h1>Programación de Citas</h1>
                <div class="admin-toolbar">
                    <button id="btn-nueva-cita" class="btn primary"><i class="fas fa-plus"></i> Nueva Cita</button>
                </div>
            </header>

            <section class="admin-content">
                <div class="admin-panel">
                    <div class="admin-filters admin-filters--inline-title" data-admin-filters>
                        <div class="panel-header admin-filters__header">
                            <div class="panel-header__title-row">
                                <h2>Listado de citas</h2>
                                <button type="button"
                                        class="btn secondary small admin-filters__toggle"
                                        aria-expanded="false"
                                        aria-controls="citas-filters-panel">
                                    <i class="fas fa-filter" aria-hidden="true"></i> Filtros
                                    <span class="admin-filters__badge" hidden>0</span>
                                </button>
                            </div>
                        </div>
                        <div class="admin-filters__panel filters-bar" id="citas-filters-panel" hidden>
                            <div class="filter-group">
                                <label for="f-desde">Desde</label>
                                <input type="date" id="f-desde" class="filter-input" value="<?= date('Y-m-d') ?>">
                            </div>
                            <div class="filter-group">
                                <label for="f-hasta">Hasta</label>
                                <input type="date" id="f-hasta" class="filter-input" value="<?= date('Y-m-d') ?>">
                            </div>
                            <div class="filter-group">
                                <label for="f-busqueda">Buscador</label>
                                <input type="text" id="f-busqueda" class="filter-input" placeholder="DNI, Nombre o Celular">
                            </div>
                            <div class="filter-group">
                                <label for="f-estado">Estado</label>
                                <select id="f-estado" class="filter-input">
                                    <option value="">TODOS</option>
                                    <option value="PROGRAMADO">PROGRAMADO</option>
                                    <option value="REPROGRAMADO">REPROGRAMADO</option>
                                    <option value="NO ASISTIO">NO ASISTIO</option>
                                    <option value="ASISTIO">ASISTIO</option>
                                    <option value="ANULADO">ANULADO</option>
                                </select>
                            </div>
                            <div class="filter-group filter-actions">
                                <button type="button" id="btn-filtrar" class="btn secondary small" data-filters-apply>Filtrar</button>
                            </div>
                        </div>
                    </div>

                    <div class="admin-table-wrapper">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th class="sortable desc" data-sort="fecha_cita">Fecha Cita <span class="sort-icon"></span></th>
                                    <th class="sortable" data-sort="dni">DNI <span class="sort-icon"></span></th>
                                    <th class="sortable" data-sort="nombre_paciente">Consultante <span class="sort-icon"></span></th>
                                    <th class="sortable" data-sort="celular">Celular <span class="sort-icon"></span></th>
                                    <th class="sortable" data-sort="fecha_registro">Registro <span class="sort-icon"></span></th>
                                    <th>Tipo</th>
                                    <th class="sortable" data-sort="estado">Estado <span class="sort-icon"></span></th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody id="lista-citas-body"></tbody>
                        </table>
                    </div>
                    <div id="pagination-container"></div>
                </div>
            </section>
        </main>
    </div>

    <div id="modal-cita" class="modal">
        <div class="modal-content" style="max-width:550px;">
            <h2 style="margin-bottom:20px;">Nueva Cita</h2>
            <form id="form-nueva-cita">
                <div class="modal-row">
                    <label>DNI:</label>
                    <div class="search-container">
                        <input type="text" name="dni" id="input_dni" required class="filter-input">
                        <button type="button" id="btn-buscar-paciente" class="btn-search"><i class="fas fa-search"></i> BUSCAR</button>
                    </div>
                </div>
                <div class="modal-row"><label>Consultante:</label><input type="text" name="nombre" id="input_nombre" required class="filter-input"></div>
                <div class="modal-row"><label>Celular:</label><input type="text" name="celular" id="input_celular" class="filter-input"></div>
                <div class="modal-row"><label>Fecha/Hora:</label><input type="datetime-local" name="fecha" required class="filter-input"></div>
                <div class="modal-row">
                    <label>Atención:</label>
                    <select name="tipo" id="tipo_atencion_select" class="filter-input">
                        <option value="">Cargando...</option>
                    </select>
                </div>
                <div class="modal-actions">
                    <button type="submit" class="btn primary">Guardar</button>
                    <button type="button" class="btn secondary" data-cerrar-modales>Cerrar</button>
                </div>
            </form>
        </div>
    </div>

    <div id="modal-reprogramar" class="modal">
        <div class="modal-content" style="max-width:450px;">
            <h2 style="margin-bottom:20px;">Reprogramar Cita</h2>
            <form id="form-reprogramar">
                <input type="hidden" id="repro_id_cita">
                <div class="modal-row"><label>Nueva Fecha:</label><input type="datetime-local" id="repro_nueva_fecha" required class="filter-input"></div>
                <div class="modal-actions">
                    <button type="submit" class="btn primary">Confirmar</button>
                    <button type="button" class="btn secondary" data-cerrar-modales>Cerrar</button>
                </div>
            </form>
        </div>
    </div>
    <script src="<?= autoVer('js/programar_cita.js') ?>" defer></script>
</body>
</html>

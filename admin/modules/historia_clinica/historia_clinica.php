<?php
    declare(strict_types=1);
    
require_once __DIR__ . '/../../../includes/security_helper.php';
security_session_start();
    if (!isset($_SESSION['usuario']) || ($_SESSION['usuario']['rol'] ?? '') !== 'admin') {
        header('Location: ../../index.php'); exit;
    }
    require_once __DIR__ . '/../../../core/config_load.php';
    include '../../includes/head_setup.php'; 
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Historia Clínica - SISMYPE</title>
</head>
<body>
    <div class="admin-layout">
        <?php $currentPage = 'historia_clinica'; include '../../includes/sidebar.php'; ?>

        <main class="admin-main">
            <header class="admin-header">
                <h1>Historias Clínicas</h1>
                <p>Consulta la historia clínica de los pacientes</p>
            </header>

            <section class="admin-content">
                <div class="admin-panel">
                    <div class="admin-filters admin-filters--inline-title" data-admin-filters>
                        <div class="panel-header admin-filters__header">
                            <div class="panel-header__title-row">
                                <h2>Listado de historias clínicas</h2>
                                <button type="button"
                                        class="btn secondary small admin-filters__toggle"
                                        aria-expanded="false"
                                        aria-controls="hc-filters-panel">
                                    <i class="fas fa-filter" aria-hidden="true"></i> Filtros
                                    <span class="admin-filters__badge" hidden>0</span>
                                </button>
                            </div>
                        </div>
                        <div class="admin-filters__panel filters-bar" id="hc-filters-panel" hidden>
                            <div class="filter-group">
                                <label for="f-paciente-busq">Buscador</label>
                                <input type="text" id="f-paciente-busq" class="filter-input" placeholder="DNI, Nombre o HC...">
                            </div>
                            <div class="filter-group filter-actions">
                                <button type="button" id="btn-filtrar-pac" class="btn secondary small" data-filters-apply>Buscar</button>
                            </div>
                        </div>
                    </div>
                    <div class="admin-table-wrapper">
                        <table class="admin-table">
                                <thead>
                                    <tr>
                                        <th class="sortable" data-sort="codigo_historia">HC <span class="sort-icon"></span></th>
                                        <th class="sortable" data-sort="dni">DNI <span class="sort-icon"></span></th>
                                        <th class="sortable" data-sort="paciente">Paciente <span class="sort-icon"></span></th>
                                        <th class="sortable" data-sort="celular">Celular <span class="sort-icon"></span></th>
                                        <th class="sortable" data-sort="fecha_nacimiento">F. Nacimiento <span class="sort-icon"></span></th>
                                        <th class="sortable desc" data-sort="fecha_alta">F. Alta <span class="sort-icon"></span></th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                            <tbody id="lista-hc-body"></tbody>
                        </table>
                    </div>
                    <div id="pagination-container"></div>
                </div>
            </section>
        </main>
    </div>

    <div id="modal-impresion-hc" class="modal">
        <div class="modal-content" style="max-width:500px; text-align:center;">
            <div class="modal-header">
                <h3>Imprimir Documento</h3>
                <button type="button" class="close-btn" data-modal-close="modal-impresion-hc">&times;</button>
            </div>
            <div style="padding: 20px;">
                <input type="hidden" id="print_id_hc">
                <p>Seleccione el formato a imprimir:</p>
                <div style="display:flex; justify-content:center; gap:10px; margin-top:15px; flex-wrap: wrap;">
                    <button type="button" class="btn primary" data-print-format="a4">
                        <i class="fas fa-file-pdf"></i> HC A4
                    </button>
                    <button type="button" class="btn secondary" data-print-format="ticket">
                        <i class="fas fa-receipt"></i> HC Ticket
                    </button>
                    <button type="button" class="btn info" style="background-color: #17a2b8; color: white;" data-print-format="ficha">
                        <i class="fas fa-id-card"></i> Ficha de Datos
                    </button>
                </div>
            </div>
        </div>
    </div>
    <script src="<?= autoVer('js/historia_clinica.js') ?>" defer></script>
</body>
</html>

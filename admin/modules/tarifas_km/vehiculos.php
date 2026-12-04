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

    <title>Vehículos - DELIVERY CHINCHA</title>

</head>

<body>

<div class="admin-layout">

    <?php $currentPage = 'tarifas_km'; include '../../includes/sidebar.php'; ?>

    <main class="admin-main">

        <header class="admin-header">

            <h1>Vehículos</h1>

            <p class="admin-subtitle">Catálogo de vehículos. El marcado como <strong>Predeterminado programado</strong> se asigna a tipos de envío no inmediatos (<em>inmediato = 0</em>).</p>

        </header>



        <section class="admin-content">

            <div id="vehiculos-message" class="admin-message" style="display:none;"></div>



            <div class="admin-panel" id="panel-listado-vehiculos">

                <div class="admin-filters admin-filters--inline-title" data-admin-filters>

                    <div class="panel-header admin-filters__header">

                        <div class="panel-header__title-row">

                            <h2>Listado</h2>

                            <button type="button"
                                    class="btn secondary small admin-filters__toggle"
                                    aria-expanded="false"
                                    aria-controls="veh-filters-panel">
                                <i class="fas fa-filter" aria-hidden="true"></i> Filtros
                                <span class="admin-filters__badge" hidden>0</span>
                            </button>

                        </div>

                        <div style="display:flex; gap:8px; flex-wrap:wrap;">

                            <a href="tarifas_km.php" class="btn secondary" title="Volver a tarifas" style="text-decoration:none;">

                                <i class="fas fa-arrow-left"></i> Volver

                            </a>

                        </div>

                    </div>

                    <div class="admin-filters__panel filters-bar" id="veh-filters-panel" hidden>

                        <div class="filter-group">

                            <label for="veh-f-q">Buscar</label>

                            <input type="search" id="veh-f-q" class="filter-input" placeholder="Nombre o slug...">

                        </div>

                        <div class="filter-group">

                            <label for="veh-f-estado">Estado</label>

                            <select id="veh-f-estado" class="filter-input filter-input--sm">

                                <option value="">Todos</option>

                                <option value="activo">Activo</option>

                                <option value="inactivo">Inactivo</option>

                            </select>

                        </div>

                        <div class="filter-group filter-group--actions">

                            <button type="button" id="veh-btn-filtrar" class="btn primary small" data-filters-apply>Aplicar</button>

                            <button type="button" id="veh-btn-limpiar" class="btn secondary small">Limpiar</button>

                        </div>

                    </div>

                </div>



                <div class="admin-table-wrapper">

                    <table class="admin-table" id="tabla-vehiculos">

                        <thead>

                            <tr>

                                <th class="sortable" data-sort="id_vehiculo">ID <span class="sort-icon"></span></th>

                                <th class="sortable" data-sort="nombre">Nombre <span class="sort-icon"></span></th>

                                <th class="sortable asc" data-sort="orden">Orden <span class="sort-icon"></span></th>

                                <th class="sortable" data-sort="predeterminado_prog">Pred. programado <span class="sort-icon"></span></th>

                                <th class="sortable" data-sort="estado">Estado <span class="sort-icon"></span></th>

                                <th style="text-align:left;">Acciones</th>

                            </tr>

                        </thead>

                        <tbody></tbody>

                    </table>

                </div>

                <div id="pagination-container"></div>

            </div>

        </section>

    </main>

</div>

<script src="<?= autoVer('js/vehiculos.js') ?>" defer></script>

</body>

</html>


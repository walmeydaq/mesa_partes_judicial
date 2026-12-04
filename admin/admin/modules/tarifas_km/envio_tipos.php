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

    <title>Tipos de Envío - DELIVERY CHINCHA</title>

</head>

<body>

<div class="admin-layout">

    <?php $currentPage = 'tarifas_km'; include '../../includes/sidebar.php'; ?>

    <main class="admin-main">

        <header class="admin-header">

            <h1>Tipos de Envío</h1>

            <p class="admin-subtitle">Mantenimiento de la tabla envio_tipos (Flash, Estándar, Eco-Ahorro, etc.).</p>

        </header>



        <section class="admin-content">

            <div id="envio-tipos-message" class="admin-message" style="display:none;"></div>



            <div class="admin-panel" id="panel-listado-envio-tipos">

                <div class="admin-filters admin-filters--inline-title" data-admin-filters>

                    <div class="panel-header admin-filters__header">

                        <div class="panel-header__title-row">

                            <h2>Listado</h2>

                            <button type="button"
                                    class="btn secondary small admin-filters__toggle"
                                    aria-expanded="false"
                                    aria-controls="et-filters-panel">
                                <i class="fas fa-filter" aria-hidden="true"></i> Filtros
                                <span class="admin-filters__badge" hidden>0</span>
                            </button>

                        </div>

                        <div style="display:flex; gap:8px; flex-wrap:wrap;">

                            <a href="tarifas_km.php" class="btn secondary" title="Volver a tarifas" style="text-decoration:none;">

                                <i class="fas fa-arrow-left"></i> Volver

                            </a>

                            <button id="btn-nuevo-envio-tipo" class="btn primary" type="button"><i class="fas fa-plus"></i> Nuevo tipo</button>

                        </div>

                    </div>

                    <div class="admin-filters__panel filters-bar" id="et-filters-panel" hidden>

                        <div class="filter-group">

                            <label for="et-f-q">Buscar</label>

                            <input type="search" id="et-f-q" class="filter-input" placeholder="Nombre o descripción...">

                        </div>

                        <div class="filter-group">

                            <label for="et-f-estado">Estado</label>

                            <select id="et-f-estado" class="filter-input filter-input--sm">

                                <option value="">Todos</option>

                                <option value="activo">Activo</option>

                                <option value="inactivo">Inactivo</option>

                            </select>

                        </div>

                        <div class="filter-group">

                            <label for="et-f-inmediato">Inmediato</label>

                            <select id="et-f-inmediato" class="filter-input filter-input--sm">

                                <option value="">Todos</option>

                                <option value="1">Sí</option>

                                <option value="0">No</option>

                            </select>

                        </div>

                        <div class="filter-group filter-group--actions">

                            <button type="button" id="et-btn-filtrar" class="btn primary small" data-filters-apply>Aplicar</button>

                            <button type="button" id="et-btn-limpiar" class="btn secondary small">Limpiar</button>

                        </div>

                    </div>

                </div>



                <div class="admin-table-wrapper">

                    <table class="admin-table" id="tabla-envio-tipos">

                        <thead>

                            <tr>

                                <th class="sortable" data-sort="id_envio_tipo">ID <span class="sort-icon"></span></th>

                                <th class="sortable" data-sort="nombre">Nombre <span class="sort-icon"></span></th>

                                <th class="sortable asc" data-sort="minutos_envio">Minutos <span class="sort-icon"></span></th>

                                <th>Tiempo ref.</th>

                                <th class="sortable" data-sort="descripcion_envio">Descripción <span class="sort-icon"></span></th>

                                <th class="sortable" data-sort="inmediato">Inmediato <span class="sort-icon"></span></th>

                                <th class="sortable" data-sort="estado">Estado <span class="sort-icon"></span></th>

                                <th style="text-align:left;">Acciones</th>

                            </tr>

                        </thead>

                        <tbody></tbody>

                    </table>

                </div>

                <div id="pagination-container"></div>

            </div>



            <div class="admin-panel" id="panel-form-envio-tipo" style="display:none; margin-top:20px;">

                <div class="panel-header">

                    <h2 id="envio-tipo-form-title">Nuevo tipo de envío</h2>

                </div>

                <form id="form-envio-tipo" class="panel-form">

                    <input type="hidden" id="envio-tipo-id" name="id_envio_tipo">

                    <fieldset class="form-section">

                        <legend>Datos del tipo</legend>

                        <div class="form-row">

                            <div class="form-group">

                                <label for="et-nombre">Nombre <span style="color:red">*</span></label>

                                <input type="text" id="et-nombre" name="nombre" maxlength="50" required placeholder="Ej: Flash">

                            </div>

                            <div class="form-group">

                                <label for="et-minutos">Minutos de envío <span style="color:red">*</span></label>

                                <input type="number" id="et-minutos" name="minutos_envio" min="0" step="1" required placeholder="Ej: 60">

                                <small style="color:#6b7280; font-size:0.75rem;">Tiempo máximo estimado (orden en listados y tarifas).</small>

                            </div>

                        </div>

                        <div class="form-row">

                            <div class="form-group">

                                <label for="et-descripcion">Descripción</label>

                                <textarea id="et-descripcion" name="descripcion_envio" rows="3" placeholder="Texto visible para el cliente"></textarea>

                            </div>

                        </div>

                    </fieldset>

                    <fieldset class="form-section">

                        <legend>Configuración</legend>

                        <div class="form-row">

                            <div class="form-group">

                                <label for="et-inmediato">¿Es inmediato?</label>

                                <select id="et-inmediato" name="inmediato">

                                    <option value="0">No (programado)</option>

                                    <option value="1">Sí (inmediato)</option>

                                </select>

                                <small style="color:#6b7280; font-size:0.75rem;">Inmediato asigna repartidor disponible; programado usa vehículo predeterminado.</small>

                            </div>

                            <div class="form-group">

                                <label for="et-estado">Estado</label>

                                <select id="et-estado" name="estado">

                                    <option value="activo">Activo</option>

                                    <option value="inactivo">Inactivo</option>

                                </select>

                            </div>

                        </div>

                    </fieldset>

                    <div class="form-actions" style="justify-content: flex-start;">

                        <button type="submit" class="btn primary"><i class="fas fa-save"></i> Guardar</button>

                        <button type="button" id="btn-cancelar-envio-tipo" class="btn secondary">Cancelar</button>

                    </div>

                </form>

            </div>

        </section>

    </main>

</div>

<script src="<?= autoVer('js/envio_tipos.js') ?>" defer></script>

</body>

</html>


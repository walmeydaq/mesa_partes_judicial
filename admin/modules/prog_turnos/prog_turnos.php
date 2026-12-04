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

    <title>Programación de Turnos - SISMYPE</title>

<style>

    .tabs-container { 

        display: flex; 

        gap: 10px; 

        margin-bottom: 20px; 

        border-bottom: 2px solid #eee; 

        padding-bottom: 10px; 

        overflow-x: auto;

        white-space: nowrap;

    }

    .tab-btn { 

        padding: 10px 20px; 

        border: none; 

        background: #f5f5f5; 

        cursor: pointer; 

        border-radius: 5px; 

        font-weight: bold; 

        flex-shrink: 0;

    }

    .tab-btn.active { background: #0369a1; color: white; }

    .tab-content { display: none; }

    .tab-content.active { display: block; }

    @media (max-width: 600px) {

        .admin-main { padding: 10px; }

    }

</style>

</head>

<body>

    <div class="admin-layout">

        <?php $currentPage = 'prog_turnos'; include '../../includes/sidebar.php'; ?>



        <main class="admin-main">

            <header class="admin-header">

                <h1>Gestión de Turnos y Personal</h1>

                <p class="admin-subtitle">Listado de programación de turnos para los médicos</p>

            </header>



            <section class="admin-content">

                <div class="tabs-container">

                    <button class="tab-btn active" data-tab="turnos">Programar Turnos</button>

                    <button class="tab-btn" data-tab="medicos">Médicos</button>

                    <button class="tab-btn" data-tab="espe">Especialidades</button>

                    <button class="tab-btn" data-tab="areas">Áreas</button>

                </div>



                <div id="tab-turnos" class="tab-content active">

                    <div class="admin-panel" id="panel-listado-turnos">

                        <div class="admin-filters admin-filters--inline-title" data-admin-filters data-tab-filters="turnos">

                            <div class="panel-header admin-filters__header">

                                <div class="panel-header__title-row">

                                    <h2>Turnos programados</h2>

                                    <button type="button" class="btn secondary small admin-filters__toggle" aria-expanded="false" aria-controls="turnos-filters-panel">

                                        <i class="fas fa-filter" aria-hidden="true"></i> Filtros

                                        <span class="admin-filters__badge" hidden>0</span>

                                    </button>

                                </div>

                                <button type="button" id="btn-nuevo-turno" class="btn primary"><i class="fas fa-plus"></i> Programar turno</button>

                            </div>

                            <div class="admin-filters__panel filters-bar" id="turnos-filters-panel" hidden>

                                <div class="filter-group">

                                    <label for="turnos-f-desde">Desde</label>

                                    <input type="date" id="turnos-f-desde" class="filter-input">

                                </div>

                                <div class="filter-group">

                                    <label for="turnos-f-hasta">Hasta</label>

                                    <input type="date" id="turnos-f-hasta" class="filter-input">

                                </div>

                                <div class="filter-group filter-group--actions">

                                    <button type="button" id="turnos-btn-filtrar" class="btn primary small" data-filters-apply>Aplicar</button>

                                    <button type="button" id="turnos-btn-limpiar" class="btn secondary small">Limpiar</button>

                                </div>

                            </div>

                        </div>

                        <div class="admin-table-wrapper">

                            <table class="admin-table" id="tabla-turnos">

                                <thead>

                                    <tr>

                                        <th class="sortable" data-sort="fecha_turno">Fecha <span class="sort-icon"></span></th>

                                        <th class="sortable" data-sort="medico_nom">Médico <span class="sort-icon"></span></th>

                                        <th class="sortable" data-sort="nombre_area">Área <span class="sort-icon"></span></th>

                                        <th>Horario</th>

                                        <th class="sortable" data-sort="cupos_max">Cupos <span class="sort-icon"></span></th>

                                        <th class="sortable" data-sort="estado">Estado <span class="sort-icon"></span></th>

                                        <th>Acciones</th>

                                    </tr>

                                </thead>

                                <tbody id="lista-turnos-body"></tbody>

                            </table>

                        </div>

                        <div id="pagination-container-turnos"></div>

                    </div>



                    <div class="admin-panel" id="panel-form-turno" style="display:none; margin-top:20px;">

                        <div class="panel-header">

                            <h2 id="form-title-turno">Programar turno</h2>

                        </div>

                        <form id="form-programar-turno" class="panel-form">

                            <fieldset class="form-section">

                                <legend>Datos del turno</legend>

                                <div class="form-row">

                                    <div class="form-group">

                                        <label for="select-medicos-turnos">Médico</label>

                                        <select name="id_medico" id="select-medicos-turnos" required></select>

                                    </div>

                                    <div class="form-group">

                                        <label for="select-areas-turnos">Área</label>

                                        <select name="id_area" id="select-areas-turnos" required></select>

                                    </div>

                                    <div class="form-group">

                                        <label for="turno-fecha">Fecha</label>

                                        <input type="date" name="fecha_turno" id="turno-fecha" required value="<?= date('Y-m-d') ?>">

                                    </div>

                                </div>

                                <div class="form-row">

                                    <div class="form-group">

                                        <label for="turno-h-ini">H. Inicio</label>

                                        <input type="time" name="hora_inicio" id="turno-h-ini" required>

                                    </div>

                                    <div class="form-group">

                                        <label for="turno-h-fin">H. Fin</label>

                                        <input type="time" name="hora_fin" id="turno-h-fin" required>

                                    </div>

                                    <div class="form-group">

                                        <label for="turno-cupos">Cupos</label>

                                        <input type="number" name="cupos_max" id="turno-cupos" value="1" min="1" required>

                                    </div>

                                </div>

                            </fieldset>

                            <div class="form-actions" style="justify-content:flex-start;">

                                <button type="submit" class="btn primary"><i class="fas fa-save"></i> Programar</button>

                                <button type="button" id="btn-cancelar-turno" class="btn secondary">Cancelar</button>

                            </div>

                        </form>

                    </div>

                </div>



                <div id="tab-medicos" class="tab-content">

                    <div class="admin-panel" id="panel-listado-medicos">

                        <div class="admin-filters admin-filters--inline-title" data-admin-filters data-tab-filters="medicos">

                            <div class="panel-header admin-filters__header">

                                <div class="panel-header__title-row">

                                    <h2>Médicos</h2>

                                    <button type="button" class="btn secondary small admin-filters__toggle" aria-expanded="false" aria-controls="medicos-filters-panel">

                                        <i class="fas fa-filter" aria-hidden="true"></i> Filtros

                                        <span class="admin-filters__badge" hidden>0</span>

                                    </button>

                                </div>

                                <button type="button" id="btn-nuevo-medico" class="btn primary"><i class="fas fa-plus"></i> Nuevo médico</button>

                            </div>

                            <div class="admin-filters__panel filters-bar" id="medicos-filters-panel" hidden>

                                <div class="filter-group">

                                    <label for="medicos-f-busqueda">Buscar</label>

                                    <input type="text" id="medicos-f-busqueda" class="filter-input filter-input--md" placeholder="DNI, nombre o apellido...">

                                </div>

                                <div class="filter-group filter-group--actions">

                                    <button type="button" id="medicos-btn-filtrar" class="btn primary small" data-filters-apply>Aplicar</button>

                                    <button type="button" id="medicos-btn-limpiar" class="btn secondary small">Limpiar</button>

                                </div>

                            </div>

                        </div>

                        <div class="admin-table-wrapper">

                            <table class="admin-table" id="tabla-medicos">

                                <thead>

                                    <tr>

                                        <th class="sortable" data-sort="dni">DNI <span class="sort-icon"></span></th>

                                        <th class="sortable" data-sort="apellidos">Médico <span class="sort-icon"></span></th>

                                        <th class="sortable" data-sort="nombre_especialidad">Especialidad <span class="sort-icon"></span></th>

                                        <th class="sortable" data-sort="celular">Celular <span class="sort-icon"></span></th>

                                        <th>Usuario</th>

                                        <th class="sortable" data-sort="estado">Estado <span class="sort-icon"></span></th>

                                        <th>Acciones</th>

                                    </tr>

                                </thead>

                                <tbody id="lista-medicos-body"></tbody>

                            </table>

                        </div>

                        <div id="pagination-container-medicos"></div>

                    </div>



                    <div class="admin-panel" id="panel-form-medico" style="display:none; margin-top:20px;">

                        <div class="panel-header"><h2 id="form-title-medico">Registrar médico</h2></div>

                        <form id="form-medico" class="panel-form">

                            <input type="hidden" name="id_medico" id="id_medico_hidden">

                            <fieldset class="form-section">

                                <legend>Datos del médico</legend>

                                <div class="form-row">

                                    <div class="form-group"><label for="med-dni">DNI</label><input type="text" name="dni" id="med-dni" required maxlength="8"></div>

                                    <div class="form-group"><label for="med-nombres">Nombres</label><input type="text" name="nombres" id="med-nombres" required></div>

                                    <div class="form-group"><label for="med-apellidos">Apellidos</label><input type="text" name="apellidos" id="med-apellidos" required></div>

                                </div>

                                <div class="form-row">

                                    <div class="form-group"><label for="med-celular">Celular</label><input type="text" name="celular" id="med-celular"></div>

                                    <div class="form-group"><label for="select-espe-medico">Especialidad</label><select name="id_especialidad" id="select-espe-medico"><option value="">Especialidad...</option></select></div>

                                    <div class="form-group"><label for="select-user-medico">Usuario</label><select name="id_usuario" id="select-user-medico"><option value="">Vincular Usuario...</option></select></div>

                                </div>

                            </fieldset>

                            <div class="form-actions" style="justify-content:flex-start;">

                                <button type="submit" class="btn primary"><i class="fas fa-save"></i> Guardar</button>

                                <button type="button" id="btn-cancelar-medico" class="btn secondary">Cancelar</button>

                            </div>

                        </form>

                    </div>

                </div>



                <div id="tab-espe" class="tab-content">

                    <div class="admin-panel" id="panel-listado-espe">

                        <div class="admin-filters admin-filters--inline-title" data-admin-filters data-tab-filters="espe">

                            <div class="panel-header admin-filters__header">

                                <div class="panel-header__title-row">

                                    <h2>Especialidades</h2>

                                    <button type="button" class="btn secondary small admin-filters__toggle" aria-expanded="false" aria-controls="espe-filters-panel">

                                        <i class="fas fa-filter" aria-hidden="true"></i> Filtros

                                        <span class="admin-filters__badge" hidden>0</span>

                                    </button>

                                </div>

                                <button type="button" id="btn-nueva-espe" class="btn primary"><i class="fas fa-plus"></i> Nueva</button>

                            </div>

                            <div class="admin-filters__panel filters-bar" id="espe-filters-panel" hidden>

                                <div class="filter-group">

                                    <label for="espe-f-busqueda">Nombre</label>

                                    <input type="text" id="espe-f-busqueda" class="filter-input filter-input--md" placeholder="Buscar especialidad...">

                                </div>

                                <div class="filter-group filter-group--actions">

                                    <button type="button" id="espe-btn-filtrar" class="btn primary small" data-filters-apply>Aplicar</button>

                                    <button type="button" id="espe-btn-limpiar" class="btn secondary small">Limpiar</button>

                                </div>

                            </div>

                        </div>

                        <div class="admin-table-wrapper">

                            <table class="admin-table" id="tabla-espe">

                                <thead>

                                    <tr>

                                        <th class="sortable" data-sort="id_especialidad">ID <span class="sort-icon"></span></th>

                                        <th class="sortable" data-sort="nombre_especialidad">Especialidad <span class="sort-icon"></span></th>

                                        <th class="sortable" data-sort="estado">Estado <span class="sort-icon"></span></th>

                                        <th>Acciones</th>

                                    </tr>

                                </thead>

                                <tbody id="lista-espe-body"></tbody>

                            </table>

                        </div>

                        <div id="pagination-container-especialidades"></div>

                    </div>



                    <div class="admin-panel" id="panel-form-espe" style="display:none; margin-top:20px;">

                        <div class="panel-header"><h2 id="form-title-espe">Registrar especialidad</h2></div>

                        <form id="form-especialidad" class="panel-form">

                            <fieldset class="form-section">

                                <legend>Datos</legend>

                                <div class="form-row">

                                    <div class="form-group">

                                        <label for="espe-nombre">Nombre especialidad</label>

                                        <input type="text" name="nombre_especialidad" id="espe-nombre" required>

                                    </div>

                                </div>

                            </fieldset>

                            <div class="form-actions" style="justify-content:flex-start;">

                                <button type="submit" class="btn primary"><i class="fas fa-save"></i> Guardar</button>

                                <button type="button" id="btn-cancelar-espe" class="btn secondary">Cancelar</button>

                            </div>

                        </form>

                    </div>

                </div>



                <div id="tab-areas" class="tab-content">

                    <div class="admin-panel" id="panel-listado-areas">

                        <div class="admin-filters admin-filters--inline-title" data-admin-filters data-tab-filters="areas">

                            <div class="panel-header admin-filters__header">

                                <div class="panel-header__title-row">

                                    <h2>Áreas</h2>

                                    <button type="button" class="btn secondary small admin-filters__toggle" aria-expanded="false" aria-controls="areas-filters-panel">

                                        <i class="fas fa-filter" aria-hidden="true"></i> Filtros

                                        <span class="admin-filters__badge" hidden>0</span>

                                    </button>

                                </div>

                                <button type="button" id="btn-nueva-area" class="btn primary"><i class="fas fa-plus"></i> Nueva</button>

                            </div>

                            <div class="admin-filters__panel filters-bar" id="areas-filters-panel" hidden>

                                <div class="filter-group">

                                    <label for="areas-f-busqueda">Nombre</label>

                                    <input type="text" id="areas-f-busqueda" class="filter-input filter-input--md" placeholder="Buscar área...">

                                </div>

                                <div class="filter-group filter-group--actions">

                                    <button type="button" id="areas-btn-filtrar" class="btn primary small" data-filters-apply>Aplicar</button>

                                    <button type="button" id="areas-btn-limpiar" class="btn secondary small">Limpiar</button>

                                </div>

                            </div>

                        </div>

                        <div class="admin-table-wrapper">

                            <table class="admin-table" id="tabla-areas">

                                <thead>

                                    <tr>

                                        <th class="sortable" data-sort="id_area">ID <span class="sort-icon"></span></th>

                                        <th class="sortable" data-sort="nombre_area">Nombre de Área <span class="sort-icon"></span></th>

                                        <th class="sortable" data-sort="estado">Estado <span class="sort-icon"></span></th>

                                        <th>Acciones</th>

                                    </tr>

                                </thead>

                                <tbody id="lista-areas-body"></tbody>

                            </table>

                        </div>

                        <div id="pagination-container-areas"></div>

                    </div>



                    <div class="admin-panel" id="panel-form-area" style="display:none; margin-top:20px;">

                        <div class="panel-header"><h2 id="form-title-area">Registrar área</h2></div>

                        <form id="form-area" class="panel-form">

                            <input type="hidden" name="id_area" id="id_area_hidden">

                            <fieldset class="form-section">

                                <legend>Datos</legend>

                                <div class="form-row">

                                    <div class="form-group">

                                        <label for="area-nombre">Nombre del área</label>

                                        <input type="text" name="nombre_area" id="area-nombre" required>

                                    </div>

                                </div>

                            </fieldset>

                            <div class="form-actions" style="justify-content:flex-start;">

                                <button type="submit" class="btn primary"><i class="fas fa-save"></i> Guardar</button>

                                <button type="button" id="btn-cancelar-area" class="btn secondary">Cancelar</button>

                            </div>

                        </form>

                    </div>

                </div>



            </section>

        </main>

    </div>

    <script src="<?= autoVer('js/prog_turnos.js') ?>" defer></script>

</body>

</html>


<?php
    declare(strict_types=1);
    
require_once __DIR__ . '/../../../includes/security_helper.php';
security_session_start();

    $usuarioSesion = $_SESSION['usuario'] ?? null;
    $rol = (string) ($usuarioSesion['rol'] ?? '');
    if (!$usuarioSesion || !in_array($rol, ['admin', 'repartidor'], true)) {
        header('Location: ../../index.php');
        exit;
    }

    require_once __DIR__ . '/../../../core/config_load.php';
    include '../../includes/head_setup.php';
    $esAdminHorarios = ($rol === 'admin');
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Horarios de Repartidores - SISMYPE</title>
</head>
<body>
  <div class="admin-layout">
    <?php $currentPage = 'repartidores_horarios'; include '../../includes/sidebar.php'; ?>
    <main class="admin-main">
      <header class="admin-header">
        <h1>Horarios de Repartidores</h1>
        <p class="admin-subtitle">
          <?= $esAdminHorarios
              ? 'Programa la disponibilidad horaria de cada repartidor.'
              : 'Gestiona tus horarios de disponibilidad para entregas.' ?>
        </p>
      </header>

      <section class="admin-content">
        <div id="hor-message" class="admin-message" style="display:none;"></div>

        <div class="admin-panel" id="panel-listado">
          <div class="admin-filters admin-filters--inline-title" data-admin-filters>
            <div class="panel-header admin-filters__header">
              <div class="panel-header__title-row">
                <h2>Cronograma de Disponibilidad</h2>
                <button type="button"
                        class="btn secondary small admin-filters__toggle"
                        aria-expanded="false"
                        aria-controls="hor-filters-panel">
                  <i class="fas fa-filter" aria-hidden="true"></i> Filtros
                  <span class="admin-filters__badge" hidden>0</span>
                </button>
              </div>
              <button type="button" id="btn-nuevo-horario" class="btn primary"><i class="fas fa-plus"></i> Programar Horario</button>
            </div>
            <div class="admin-filters__panel filters-bar" id="hor-filters-panel" hidden>
            <?php if ($esAdminHorarios): ?>
            <div class="filter-group">
              <label for="f-repartidor">Repartidor</label>
              <select id="f-repartidor" class="filter-input filter-input--md">
                <option value="">Todos</option>
              </select>
            </div>
            <?php endif; ?>
            <div class="filter-group">
              <label for="f-dia">Día</label>
              <select id="f-dia" class="filter-input filter-input--sm">
                <option value="">Todos</option>
                <option value="Lunes">Lunes</option>
                <option value="Martes">Martes</option>
                <option value="Miércoles">Miércoles</option>
                <option value="Jueves">Jueves</option>
                <option value="Viernes">Viernes</option>
                <option value="Sábado">Sábado</option>
                <option value="Domingo">Domingo</option>
              </select>
            </div>
            <div class="filter-group">
              <label for="f-hora-desde">Hora desde</label>
              <input type="time" id="f-hora-desde" class="filter-input filter-input--sm">
            </div>
            <div class="filter-group">
              <label for="f-hora-hasta">Hora hasta</label>
              <input type="time" id="f-hora-hasta" class="filter-input filter-input--sm">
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
            </div>
            </div>
          </div>
          <div class="admin-table-wrapper">
            <table class="admin-table" id="tabla-horarios">
              <thead>
                <tr>
                  <?php if ($esAdminHorarios): ?>
                  <th class="sortable" data-sort="nombre_repartidor">Repartidor <span class="sort-icon"></span></th>
                  <?php endif; ?>
                  <th class="sortable asc" data-sort="dia_semana">Día <span class="sort-icon"></span></th>
                  <th class="sortable" data-sort="hora_inicio">Rango Horario <span class="sort-icon"></span></th>
                  <th class="sortable" data-sort="estado">Estado <span class="sort-icon"></span></th>
                  <th style="text-align:left;">Acciones</th>
                </tr>
              </thead>
              <tbody></tbody>
            </table>
          </div>
          <div id="pagination-container"></div>
        </div>

        <div class="admin-panel" id="panel-form-horario" style="display:none; margin-top:20px;">
          <div class="panel-header">
            <h2 id="hor-form-title">Programar Nuevo Horario</h2>
          </div>
          <form id="form-horario" class="panel-form">
            <input type="hidden" id="hor-id" name="id_horario">
            <fieldset class="form-section">
              <legend>Datos del horario</legend>
              <?php if ($esAdminHorarios): ?>
              <div class="form-row">
                <div class="form-group" id="grp-hor-repartidor">
                  <label for="hor-repartidor">Repartidor <span style="color:red">*</span></label>
                  <select id="hor-repartidor" name="id_repartidor" required></select>
                </div>
              </div>
              <?php else: ?>
              <input type="hidden" id="hor-repartidor" name="id_repartidor" value="">
              <?php endif; ?>
              <div class="form-row">
                <div class="form-group">
                  <label for="hor-dia">Día de la Semana <span style="color:red">*</span></label>
                  <select id="hor-dia" name="dia_semana" required>
                    <option value="Lunes">Lunes</option>
                    <option value="Martes">Martes</option>
                    <option value="Miércoles">Miércoles</option>
                    <option value="Jueves">Jueves</option>
                    <option value="Viernes">Viernes</option>
                    <option value="Sábado">Sábado</option>
                    <option value="Domingo">Domingo</option>
                  </select>
                </div>
                <div class="form-group">
                  <label for="hor-inicio">Hora Inicio <span style="color:red">*</span></label>
                  <input type="time" name="hora_inicio" id="hor-inicio" required>
                </div>
                <div class="form-group">
                  <label for="hor-fin">Hora Fin <span style="color:red">*</span></label>
                  <input type="time" name="hora_fin" id="hor-fin" required>
                </div>
                <div class="form-group">
                  <label for="hor-estado">Estado <span style="color:red">*</span></label>
                  <select id="hor-estado" name="estado" required>
                    <option value="activo">Activo</option>
                    <option value="inactivo">Inactivo</option>
                  </select>
                </div>
              </div>
            </fieldset>
            <div class="form-actions" style="justify-content: flex-start;">
              <button type="submit" class="btn primary"><i class="fas fa-save"></i> Guardar Horario</button>
              <button type="button" id="btn-hor-cancelar" class="btn secondary">Cancelar</button>
            </div>
          </form>
        </div>
      </section>
    </main>
  </div>
  <script>
    window.REP_HORARIOS_CTX = { esAdmin: <?= $esAdminHorarios ? 'true' : 'false' ?> };
  </script>
  <script src="<?= autoVer('js/repartidores_horarios.js') ?>" defer></script>
</body>
</html>

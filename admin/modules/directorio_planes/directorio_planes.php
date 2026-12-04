<?php

declare(strict_types=1);

require_once __DIR__ . '/../../../includes/security_helper.php';
security_session_start();

if (!isset($_SESSION['usuario']) || ($_SESSION['usuario']['rol'] ?? '') !== 'admin') {

    header('Location: ../../index.php');

    exit;

}

require_once __DIR__ . '/../../../core/config_load.php';
require_once __DIR__ . '/../../../includes/directorio_plan_helper.php';

$planCaracteristicasCatalogo = directorio_plan_caracteristicas_catalogo();
$planCaracteristicasObligatorias = directorio_plan_caracteristicas_obligatorias();
$planCaracteristicasGrupos = directorio_plan_caracteristicas_grupos();

include '../../includes/head_setup.php';

?>

<!DOCTYPE html>

<html lang="es">

<head><meta charset="UTF-8"><title>Planes Directorio</title></head>

<body>

<div class="admin-layout">

  <?php $currentPage = 'directorio_planes'; include '../../includes/sidebar.php'; ?>

  <main class="admin-main">

    <header class="admin-header">

      <h1>Planes del Directorio</h1>

      <p class="admin-subtitle">Gestión de planes de suscripción para afiliados.</p>

    </header>

    <section class="admin-content">

      <div id="plan-msg" class="admin-message" style="display:none"></div>

      <div class="admin-panel" id="panel-plan-list">
        <div class="admin-filters admin-filters--inline-title" data-admin-filters>
          <div class="panel-header admin-filters__header">
            <div class="panel-header__title-row">
              <h2>Listado</h2>
              <button type="button"
                      class="btn secondary small admin-filters__toggle"
                      aria-expanded="false"
                      aria-controls="plan-filters-panel">
                <i class="fas fa-filter" aria-hidden="true"></i> Filtros
              </button>
            </div>
            <button type="button" id="btn-nuevo-plan" class="btn primary"><i class="fas fa-plus"></i> Nuevo</button>
          </div>
          <div class="admin-filters__panel filters-bar" id="plan-filters-panel" hidden>
            <div class="filter-group">
              <label for="plan-filtro-estado">Estado</label>
              <select id="plan-filtro-estado" class="filter-input filter-input--sm">
                <option value="">Todos</option>
                <option value="activo">Activo</option>
                <option value="inactivo">Inactivo</option>
              </select>
            </div>
            <div class="filter-group filter-actions">
              <button type="button" id="plan-btn-filtrar" class="btn primary small" data-filters-apply>Filtrar</button>
              <button type="button" id="plan-btn-limpiar" class="btn secondary small">Limpiar</button>
            </div>
          </div>
        </div>

        <div class="admin-table-wrapper">

          <table class="admin-table" id="tabla-planes">

            <thead>

              <tr>

                <th class="sortable" data-sort="id_plan">ID <span class="sort-icon"></span></th>

                <th class="sortable" data-sort="nombre">Nombre <span class="sort-icon"></span></th>

                <th class="sortable" data-sort="slug">Slug <span class="sort-icon"></span></th>

                <th class="sortable" data-sort="precio_mensual">Precio mes <span class="sort-icon"></span></th>

                <th class="sortable" data-sort="precio_trimestral">Precio trim. <span class="sort-icon"></span></th>

                <th class="sortable" data-sort="precio_anual">Precio año <span class="sort-icon"></span></th>

                <th class="sortable asc" data-sort="orden">Orden <span class="sort-icon"></span></th>

                <th>Características</th>

                <th class="sortable" data-sort="estado">Estado <span class="sort-icon"></span></th>

                <th>Acciones</th>

              </tr>

            </thead>

            <tbody></tbody>

          </table>

        </div>

        <div id="pagination-container"></div>

      </div>



      <div class="admin-panel" id="panel-plan-form" style="display:none;">

        <div class="panel-header">
          <h2 id="plan-form-title">Plan</h2>
        </div>

        <form id="form-plan" class="panel-form panel-form-wide">

          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(security_csrf_token(), ENT_QUOTES, 'UTF-8') ?>">

          <input type="hidden" name="id_plan" id="plan-id">

          <fieldset class="form-section">
            <legend>Datos del plan</legend>
            <div class="form-row">
              <div class="form-group">
                <label for="plan-nombre">Nombre *</label>
                <input type="text" name="nombre" id="plan-nombre" required>
              </div>
              <div class="form-group">
                <label for="plan-slug">Slug</label>
                <input type="text" name="slug" id="plan-slug" placeholder="auto si está vacío">
              </div>
            </div>
            <div class="form-row">
              <div class="form-group">
                <label for="plan-precio">Precio mensual (S/)</label>
                <input type="number" step="0.01" min="0" name="precio_mensual" id="plan-precio" value="0">
              </div>
              <div class="form-group">
                <label for="plan-precio-trimestral">Precio trimestral (S/)</label>
                <input type="number" step="0.01" min="0" name="precio_trimestral" id="plan-precio-trimestral" value="0">
              </div>
              <div class="form-group">
                <label for="plan-precio-anual">Precio anual (S/)</label>
                <input type="number" step="0.01" min="0" name="precio_anual" id="plan-precio-anual" value="0">
              </div>
              <div class="form-group">
                <label for="plan-orden">Orden</label>
                <input type="number" min="0" name="orden" id="plan-orden" value="0">
              </div>
              <div class="form-group">
                <label for="plan-estado">Estado</label>
                <select name="estado" id="plan-estado">
                  <option value="activo">Activo</option>
                  <option value="inactivo">Inactivo</option>
                </select>
              </div>
            </div>
            <div class="form-row">
              <div class="form-group">
                <label for="plan-destacado">Destacado</label>
                <select name="destacado" id="plan-destacado"><option value="0">No</option><option value="1">Sí</option></select>
              </div>
              <div class="form-group">
                <label for="plan-banner">Banner</label>
                <select name="banner" id="plan-banner"><option value="0">No</option><option value="1">Sí</option></select>
              </div>
              <div class="form-group">
                <label for="plan-verificado">Verificado</label>
                <select name="verificado" id="plan-verificado"><option value="0">No</option><option value="1">Sí</option></select>
              </div>
            </div>
          </fieldset>

          <fieldset class="form-section" id="plan-caracteristicas-section">
            <legend>Características visibles</legend>
            <p class="form-hint">Define qué secciones verán los afiliados con este plan en su perfil público y en el directorio.</p>
            <?php foreach ($planCaracteristicasGrupos as $grupoKey => $grupoLabel): ?>
            <div class="plan-caracteristicas-grupo">
              <h3 class="plan-caracteristicas-grupo__title"><?= htmlspecialchars($grupoLabel, ENT_QUOTES, 'UTF-8') ?></h3>
              <div class="plan-caracteristicas-grid">
                <?php foreach ($planCaracteristicasCatalogo as $featKey => $featMeta): ?>
                  <?php if (($featMeta['grupo'] ?? '') !== $grupoKey) continue; ?>
                  <?php $esObligatoria = in_array($featKey, $planCaracteristicasObligatorias, true); ?>
                <label class="plan-caracteristica-check<?= $esObligatoria ? ' plan-caracteristica-check--locked' : '' ?>">
                  <?php if ($esObligatoria): ?>
                  <input type="hidden" name="caracteristicas[<?= htmlspecialchars($featKey, ENT_QUOTES) ?>]" value="1">
                  <?php endif; ?>
                  <input type="checkbox" name="<?= $esObligatoria ? '' : 'caracteristicas[' . htmlspecialchars($featKey, ENT_QUOTES) . ']' ?>" value="1" data-feat="<?= htmlspecialchars($featKey, ENT_QUOTES) ?>"<?= $esObligatoria ? ' checked disabled data-locked="1"' : '' ?>>
                  <span class="plan-caracteristica-check__label"><?= htmlspecialchars($featMeta['label'], ENT_QUOTES, 'UTF-8') ?><?= $esObligatoria ? ' (obligatorio)' : '' ?></span>
                  <span class="plan-caracteristica-check__hint"><?= htmlspecialchars($featMeta['hint'], ENT_QUOTES, 'UTF-8') ?></span>
                </label>
                <?php endforeach; ?>
              </div>
              <?php if ($grupoKey === 'imagen'): ?>
              <div class="plan-galeria-limite" id="plan-max-fotos-wrap" hidden>
                <label for="plan-max-fotos">Límite de fotos en galería</label>
                <input type="number" min="1" max="999" step="1" name="max_fotos" id="plan-max-fotos" value="3" inputmode="numeric" disabled>
                <p class="form-hint">Número máximo de imágenes que puede subir un afiliado con este plan. Solo aplica si «Galería de fotos» está activa.</p>
              </div>
              <?php endif; ?>
            </div>
            <?php endforeach; ?>
            <p class="form-hint plan-caracteristicas-warning" id="plan-perfil-publico-warning" hidden>
              Sin página de perfil público, el afiliado solo aparecerá en las búsquedas del directorio (sin enlace a su perfil).
            </p>
          </fieldset>

          <div class="form-actions" style="justify-content: flex-start;">

            <button type="submit" class="btn primary"><i class="fas fa-save"></i> Guardar</button>

            <button type="button" id="btn-cancel-plan" class="btn secondary">Cancelar</button>

          </div>

        </form>

      </div>

    </section>

  </main>

</div>

<script src="<?= autoVer('js/planes.js') ?>" defer></script>

<style>

  .admin-table__actions {

    display: flex;

    flex-wrap: wrap;

    gap: 6px;

    white-space: nowrap;

  }

  .admin-table__actions .btn {

    min-width: 36px;

    padding: 6px 10px;

  }

  .plan-caracteristicas-grupo {
    margin-bottom: 18px;
  }

  .plan-caracteristicas-grupo__title {
    margin: 0 0 10px;
    font-size: 0.92rem;
    font-weight: 700;
    color: #374151;
  }

  .plan-caracteristicas-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
    gap: 10px;
  }

  .plan-caracteristica-check {
    display: flex;
    flex-direction: column;
    gap: 4px;
    padding: 10px 12px;
    border: 1px solid #e5e7eb;
    border-radius: 8px;
    background: #fafafa;
    cursor: pointer;
  }

  .plan-caracteristica-check input {
    margin: 0;
  }

  .plan-caracteristica-check__label {
    font-weight: 600;
    font-size: 0.88rem;
  }

  .plan-caracteristica-check__hint {
    font-size: 0.78rem;
    color: #6b7280;
    line-height: 1.35;
  }

  .plan-caracteristicas-warning {
    color: #b45309;
    font-weight: 600;
  }

  .plan-caracteristica-check--locked {
    background: #f0fdf4;
    border-color: #bbf7d0;
    cursor: default;
  }

  .plan-caracteristica-check--locked input[disabled] {
    cursor: default;
  }

  .plan-galeria-limite {
    margin-top: 14px;
    padding: 14px 16px;
    border: 1px dashed #d1d5db;
    border-radius: 8px;
    background: #fff;
    max-width: 320px;
  }

  .plan-galeria-limite label {
    display: block;
    font-weight: 600;
    font-size: 0.88rem;
    margin-bottom: 6px;
  }

  .plan-galeria-limite input {
    width: 100%;
    max-width: 120px;
    padding: 8px 10px;
    border: 1px solid #d1d5db;
    border-radius: 6px;
  }

</style>

</body>

</html>


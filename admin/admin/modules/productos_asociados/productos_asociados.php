<?php
declare(strict_types=1);

require_once __DIR__ . '/../../../includes/security_helper.php';
//admin/modules/productos_asociados/productos_asociados.php

security_session_start();

$usuarioSesion = $_SESSION['usuario'] ?? null;
$rol = (string) ($usuarioSesion['rol'] ?? '');
if (!$usuarioSesion || !in_array($rol, ['admin', 'asociado'], true)) {
    header('Location: ../../index.php');
    exit;
}

require_once __DIR__ . '/../../../core/config_load.php';
include '../../includes/head_setup.php';
require_once __DIR__ . '/../../includes/media_tile_helper.php';

$esAdminProdAsoc = ($rol === 'admin');
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Productos Asociados - SISMYPE</title>
</head>
<body>
  <div class="admin-layout">
    <?php $currentPage = 'productos_asociados'; include '../../includes/sidebar.php'; ?>
    <main class="admin-main">
      <header class="admin-header">
        <h1>Productos Asociados</h1>
        <p class="admin-subtitle">
          <?php if ($esAdminProdAsoc): ?>
            Gestión de productos vinculados a asociados. Puedes asignar el asociado al crear o editar.
          <?php else: ?>
            Gestión de tu catálogo, precios y stock como asociado.
          <?php endif; ?>
        </p>
      </header>

      <section class="admin-content">
        <div id="prod-message" class="admin-message" style="display:none;"></div>

        <div class="admin-panel" id="panel-listado">
          <div class="admin-filters admin-filters--inline-title" data-admin-filters>
            <div class="panel-header admin-filters__header">
              <div class="panel-header__title-row">
                <h2>Listado de productos</h2>
                <button type="button"
                        class="btn secondary small admin-filters__toggle"
                        aria-expanded="false"
                        aria-controls="prod-filters-panel">
                  <i class="fas fa-filter" aria-hidden="true"></i> Filtros
                  <span class="admin-filters__badge" hidden>0</span>
                </button>
              </div>
              <button type="button" id="btn-nuevo-producto" class="btn primary">Nuevo producto</button>
            </div>
            <div class="admin-filters__panel filters-bar" id="prod-filters-panel" hidden>
            <div class="filter-group">
                <label for="f-nombre">Nombre</label>
                <input type="text" id="f-nombre" class="filter-input filter-input--md" placeholder="Buscar...">
            </div>
            <div class="filter-group">
                <label for="f-categoria">Categoría</label>
                <select id="f-categoria" class="filter-input filter-input--sm">
                    <option value="">Todas</option>
                </select>
            </div>
            <?php if ($esAdminProdAsoc): ?>
            <div class="filter-group" id="grp-f-asociado">
                <label for="f-asociado">Asociado</label>
                <select id="f-asociado" class="filter-input filter-input--md">
                    <option value="">Todos</option>
                </select>
            </div>
            <?php endif; ?>
            <div class="filter-group">
                <label for="f-estado">Estado</label>
                <select id="f-estado" class="filter-input filter-input--sm">
                    <option value="">Todos</option>
                    <option value="activo">Activo</option>
                    <option value="inactivo">Inactivo</option>
                </select>
            </div>
            <div class="filter-group">
                <label for="f-stock">Stock</label>
                <select id="f-stock" class="filter-input filter-input--sm">
                    <option value="">Todos</option>
                    <option value="con_stock">Con Stock</option>
                    <option value="sin_stock">Sin Stock</option>
                </select>
            </div>
            <div class="filter-group">
                <label for="f-stock-exacto">Stock Exacto</label>
                <input type="number" id="f-stock-exacto" class="filter-input filter-input--xs" placeholder="0">
            </div>
            <?php if ($esAdminProdAsoc): ?>
            <div class="filter-group">
                <label for="f-destacado">Destacado</label>
                <select id="f-destacado" class="filter-input filter-input--sm">
                    <option value="">Todos</option>
                    <option value="1">Sí</option>
                    <option value="0">No</option>
                </select>
            </div>
            <?php endif; ?>
            <div class="filter-group">
                <label for="f-imagen">Imagen</label>
                <select id="f-imagen" class="filter-input filter-input--sm">
                    <option value="">Todos</option>
                    <option value="con_imagen">Con Imagen</option>
                    <option value="sin_imagen">Sin Imagen</option>
                </select>
            </div>
            <div class="filter-group">
                <label for="f-min-precio">Precio Min</label>
                <input type="number" id="f-min-precio" class="filter-input filter-input--xs" placeholder="0.00">
            </div>
            <div class="filter-group">
                <label for="f-max-precio">Precio Max</label>
                <input type="number" id="f-max-precio" class="filter-input filter-input--xs" placeholder="0.00">
            </div>
            <div class="filter-group">
                <label for="f-con-descuento">Descuento</label>
                <select id="f-con-descuento" class="filter-input filter-input--sm">
                    <option value="">Todos</option>
                    <option value="si">Sí</option>
                    <option value="no">No</option>
                </select>
            </div>
            <div class="filter-group filter-actions">
                <button type="button" id="btn-filtrar" class="btn primary small" data-filters-apply>Filtrar</button>
                <button type="button" id="btn-limpiar" class="btn secondary small">Limpiar</button>
            </div>
            </div>
          </div>

          <div class="admin-table-wrapper">
            <table class="admin-table" id="tabla-productos">
              <thead>
                <tr>
                  <th class="sortable" data-sort="id_producto">ID <span class="sort-icon"></span></th>
                  <th>Imagen</th>
                  <th class="sortable" data-sort="nombre">Nombre <span class="sort-icon"></span></th>
                  <th class="sortable" data-sort="categoria">Categoría <span class="sort-icon"></span></th>
                  <th class="sortable" data-sort="subcategoria">SubCat. <span class="sort-icon"></span></th>
                  <?php if ($esAdminProdAsoc): ?>
                  <th class="sortable" data-sort="asociado">Asociado <span class="sort-icon"></span></th>
                  <?php endif; ?>
                  <th class="sortable" data-sort="precio">Precio <span class="sort-icon"></span></th>
                  <th class="sortable" data-sort="descuento">Desc. <span class="sort-icon"></span></th>
                  <th class="sortable" data-sort="stock">Stock <span class="sort-icon"></span></th>
                  <?php if ($esAdminProdAsoc): ?>
                  <th class="sortable" data-sort="destacado">Desta. <span class="sort-icon"></span></th>
                  <?php endif; ?>
                  <th class="sortable" data-sort="estado">Estado <span class="sort-icon"></span></th>
                  <th>Acciones</th>
                </tr>
              </thead>
              <tbody></tbody>
            </table>
          </div>

          <div id="pagination-container"></div>
        </div>

        <div class="admin-panel" id="panel-form-producto" style="display:none; margin-top:20px;">
          <div class="panel-header">
            <h2 id="prod-form-title">Registrar Producto</h2>
          </div>

          <form id="form-producto" class="panel-form" enctype="multipart/form-data">
            <input type="hidden" id="prod-id" name="id_producto">
            <div id="form-message" class="admin-message" style="display:none; margin-bottom: 15px;"></div>

            <fieldset class="form-section">
              <legend>Datos del producto</legend>
            <div class="form-grid">
              <div class="form-column">
                <div class="form-group">
                  <label>Nombre del Producto *</label>
                  <input type="text" id="prod-nombre" name="nombre" required placeholder="Ej: Torta de Chocolate">
                </div>

                <div class="form-group" id="prod-slug-wrap" style="display:none;">
                  <label for="prod-slug">URL amigable (slug)</label>
                  <input type="text" id="prod-slug" name="slug" placeholder="Ej: torta-de-chocolate" autocomplete="off">
                  <small id="prod-slug-hint" style="color:#6b7280; display:block; margin-top:2px;">Solo letras minúsculas, números y guiones. Debe ser único.</small>
                  <small id="prod-slug-status" style="display:none; margin-top:4px;"></small>
                </div>

                <?php if ($esAdminProdAsoc): ?>
                <div class="form-group" id="grp-prod-asociado">
                  <label>Asociado *</label>
                  <select id="prod-asociado" name="id_asociado" required>
                    <option value="">Cargando asociados...</option>
                  </select>
                </div>
                <?php endif; ?>

                <div class="form-group">
                  <label>Categoría *</label>
                  <select id="prod-categoria" name="id_categoria" required>
                      <option value="">Cargando...</option>
                  </select>
                </div>

                <div class="form-group">
                  <label>Subcategoría</label>
                  <select id="prod-subcategoria" name="id_subcategoria">
                      <option value="">Sin subcategoría</option>
                  </select>
                </div>

                <div class="form-group">
                  <label>Unidad de Medida *</label>
                  <select id="prod-medida" name="id_medida" required>
                      <option value="">Cargando unidades...</option>
                  </select>
                </div>

                <div class="form-row">
                    <div class="form-group">
                      <label>Precio (S/) *</label>
                      <input type="number" step="0.01" min="0" id="prod-precio" name="precio" required>
                    </div>
                    <div class="form-group">
                      <label>Stock *</label>
                      <input type="number" min="0" id="prod-stock" name="stock" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                      <label>Valor Descuento</label>
                      <input type="number" step="0.01" min="0" id="prod-descuento-valor" name="descuento_valor" value="0.00">
                    </div>
                    <div class="form-group">
                        <label>Tipo Descuento</label>
                        <select id="prod-descuento-tipo" name="descuento_tipo">
                          <option value="ninguno">Ninguno</option>
                          <option value="soles">Soles (S/)</option>
                          <option value="porcentaje">Porcentaje (%)</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                  <label>Descripción</label>
                  <input type="text" id="prod-descripcion" name="descripcion" placeholder="Breve descripción...">
                </div>
              </div>

              <div class="form-column">
                <div class="form-row">
                    <div class="form-group">
                      <label>ID Interno</label>
                      <input type="text" id="prod-id-interno" name="id_interno">
                    </div>
                    <div class="form-group">
                        <label>Estado</label>
                        <select id="prod-estado" name="estado">
                          <option value="activo">Activo</option>
                          <option value="inactivo">Inactivo</option>
                        </select>
                    </div>
                </div>

                <?php if ($esAdminProdAsoc): ?>
                <div class="form-group">
                    <label>¿Destacado en Portada?</label>
                    <select id="prod-destacado" name="destacado">
                      <option value="0">No</option>
                      <option value="1">Sí, destacar</option>
                    </select>
                </div>
                <?php else: ?>
                <input type="hidden" id="prod-destacado" name="destacado" value="0">
                <?php endif; ?>

                <?php admin_media_tile([
                  'id' => 'prod-imagen',
                  'name' => 'imagen',
                  'label' => 'Imagen principal (tarjetas y catálogo)',
                  'hint' => 'WebP, JPG o PNG. Clic en el recuadro para elegir archivo.',
                  'wrapper_id' => 'prod-imagen-media',
                ]); ?>
              </div>
            </div>
            </fieldset>

            <input type="hidden" name="imagenes_eliminar" id="imagenes-eliminadas-json" value="[]">

            <fieldset class="form-section">
              <legend>Galería de fotos</legend>
              <p style="color:#6b7280; font-size:0.9rem; margin:0 0 1rem 0;">
                Fotos adicionales para la ficha del producto (la imagen principal sigue arriba). Mismo formato WebP y carpeta <code>img/productos</code>.
              </p>
              <div class="form-group">
                <?php admin_galeria_add_button('prod-galeria-add', 'prod-galeria-grid'); ?>
                <input type="file" id="prod-imagenes-extra" name="imagenes_extra[]" accept="image/jpeg,image/png,image/webp" multiple hidden>
              </div>
            </fieldset>

            <input type="hidden" name="caracteristicas_json" id="caracteristicas-json" value="[]">

            <fieldset class="form-section">
              <legend>Características del producto</legend>
              <p style="color:#6b7280; font-size:0.9rem; margin:0 0 1rem 0;">
                Campos adicionales para la ficha del producto: título para pedido, pregunta en ficha, tipo de respuesta, importe por opción y obligatorio.
              </p>
              <button type="button" class="btn secondary small" id="btn-add-caracteristica">+ Agregar campo</button>
              <div id="prod-caracteristicas-list" style="margin-top:1rem; display:flex; flex-direction:column; gap:12px;"></div>
            </fieldset>

            <div class="form-actions" style="justify-content:flex-start;">
                <button type="submit" class="btn primary"><i class="fas fa-save" aria-hidden="true"></i> Guardar</button>
                <button type="button" id="btn-prod-cancelar" class="btn secondary">Cancelar</button>
            </div>
          </form>
        </div>

      </section>
    </main>
  </div>

  <script>
    window.ES_ADMIN = <?= $esAdminProdAsoc ? 'true' : 'false' ?>;
  </script>
  <script src="<?= autoVer('js/productos_asociados.js') ?>" defer></script>
</body>
</html>

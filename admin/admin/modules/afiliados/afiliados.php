<?php

declare(strict_types=1);


require_once __DIR__ . '/../../../includes/security_helper.php';
security_session_start();

if (!isset($_SESSION['usuario']) || ($_SESSION['usuario']['rol'] ?? '') !== 'admin') {

    header('Location: ../../index.php'); exit;

}

require_once __DIR__ . '/../../../core/config_load.php';

include '../../includes/head_setup.php';
require_once __DIR__ . '/../../includes/media_tile_helper.php';

?>

<!DOCTYPE html>

<html lang="es">

<head><meta charset="UTF-8"><title>Afiliados Directorio</title>
<link rel="stylesheet" href="<?= autoVer('../../../themes/chincha/styles/doc-file-picker.css') ?>">
</head>

<body>

<div class="admin-layout">

  <?php $currentPage = 'afiliados_dir'; include '../../includes/sidebar.php'; ?>

  <main class="admin-main">

    <header class="admin-header">

      <h1>Afiliados del Directorio</h1>

      <p class="admin-subtitle">Gestión de perfiles comerciales del directorio virtual.</p>

    </header>

    <section class="admin-content">

      <div id="af-msg" class="admin-message" style="display:none"></div>

      <div class="af-tabs" id="af-tabs" role="tablist">
        <button type="button" class="af-tab active" data-tab="cuentas" role="tab" aria-selected="true">Cuentas</button>
        <button type="button" class="af-tab" data-tab="estado" role="tab" aria-selected="false">Estado de cuenta</button>
        <button type="button" class="af-tab" data-tab="busqueda" role="tab" aria-selected="false">Búsqueda Internet</button>
      </div>

      <div class="admin-panel af-tab-panel active" id="panel-af-list" data-tab-panel="cuentas">

        <div class="admin-filters admin-filters--inline-title" data-admin-filters>

          <div class="panel-header admin-filters__header">

            <div class="panel-header__title-row">

              <h2>Listado de Afiliados</h2>

              <button type="button" class="btn secondary small admin-filters__toggle" aria-expanded="false" aria-controls="af-filters">

                <i class="fas fa-filter" aria-hidden="true"></i> Filtros

              </button>

            </div>

            <button type="button" id="btn-nuevo-af" class="btn primary"><i class="fas fa-plus"></i> Nuevo Afiliado</button>

          </div>

          <div class="admin-filters__panel filters-bar" id="af-filters" hidden>

            <div class="filter-group"><label for="af-busqueda">Búsqueda</label><input type="text" id="af-busqueda" class="filter-input filter-input--md" placeholder="Nombre, slug o correo..."></div>

            <div class="filter-group"><label for="af-estado">Estado</label>

              <select id="af-estado" class="filter-input"><option value="">Todos</option><option value="activo">Activo</option><option value="pendiente">Pendiente</option><option value="inactivo">Inactivo</option><option value="rechazado">Rechazado</option></select>

            </div>

            <div class="filter-group filter-actions">

              <button type="button" id="btn-buscar-af" class="btn primary small"><i class="fas fa-search"></i> Buscar</button>

            </div>

          </div>

        </div>

        <div class="admin-table-wrapper">

          <table class="admin-table" id="tabla-af">

            <thead>

              <tr>

                <th>Logo</th>

                <th class="sortable desc" data-sort="id_afiliado">ID <span class="sort-icon"></span></th>

                <th class="sortable" data-sort="nombre_comercial">Afiliado <span class="sort-icon"></span></th>

                <th>Rubro</th>

                <th>Plan</th>

                <th>Visitas</th>

                <th class="sortable" data-sort="fecha_actualizacion">Actualización <span class="sort-icon"></span></th>

                <th>Recomendado</th>

                <th class="sortable" data-sort="estado">Estado <span class="sort-icon"></span></th>

                <th>Acciones</th>

              </tr>

            </thead>

            <tbody></tbody>

          </table>

        </div>

        <div id="pagination-container"></div>

      </div>

      <div class="admin-panel af-tab-panel" id="panel-af-estado" data-tab-panel="estado" style="display:none;">
        <div class="admin-filters admin-filters--inline-title" data-admin-filters data-af-estado-filters>
          <div class="panel-header admin-filters__header">
            <div class="panel-header__title-row">
              <h2>Estado de cuenta</h2>
              <button type="button" class="btn secondary small admin-filters__toggle" aria-expanded="false" aria-controls="af-ec-filters">
                <i class="fas fa-filter" aria-hidden="true"></i> Filtros
              </button>
            </div>
          </div>
          <div class="admin-filters__panel filters-bar" id="af-ec-filters" hidden>
            <div class="filter-group">
              <label for="af-ec-busqueda">Búsqueda</label>
              <input type="text" id="af-ec-busqueda" class="filter-input filter-input--md" placeholder="Nombre, slug, ID...">
            </div>
            <div class="filter-group">
              <label for="af-ec-facturado">Facturado</label>
              <select id="af-ec-facturado" class="filter-input">
                <option value="">Todos</option>
                <option value="0">Pendiente</option>
                <option value="1">Facturado</option>
              </select>
            </div>
            <div class="filter-group filter-actions">
              <button type="button" id="btn-buscar-af-ec" class="btn primary small"><i class="fas fa-search"></i> Buscar</button>
            </div>
          </div>
        </div>
        <div class="admin-table-wrapper">
          <table class="admin-table" id="tabla-af-estado">
            <thead>
              <tr>
                <th>Logo</th>
                <th class="sortable" data-sort="id_afiliado">ID <span class="sort-icon"></span></th>
                <th class="sortable" data-sort="nombre_comercial">Afiliado <span class="sort-icon"></span></th>
                <th class="sortable" data-sort="plan_nombre">Plan <span class="sort-icon"></span></th>
                <th class="sortable" data-sort="importe_cobrar">Importe <span class="sort-icon"></span></th>
                <th class="sortable" data-sort="descuento">Descuento <span class="sort-icon"></span></th>
                <th>Saldo</th>
                <th class="sortable asc" data-sort="fecha_fin">Vencimiento <span class="sort-icon"></span></th>
                <th>Facturado</th>
                <th>Acciones</th>
              </tr>
            </thead>
            <tbody></tbody>
          </table>
        </div>
        <div id="pagination-estado-container"></div>
      </div>

      <div class="admin-panel af-tab-panel" id="panel-af-busqueda" data-tab-panel="busqueda" style="display:none;">
        <div class="admin-filters admin-filters--inline-title" data-admin-filters data-af-bi-filters>
          <div class="panel-header admin-filters__header">
            <div class="panel-header__title-row">
              <h2>Búsqueda Internet</h2>
              <button type="button" class="btn secondary small admin-filters__toggle" aria-expanded="false" aria-controls="af-bi-filters">
                <i class="fas fa-filter" aria-hidden="true"></i> Filtros
              </button>
            </div>
            <div class="af-bi-header-actions">
              <a class="btn secondary small" id="btn-af-bi-plantilla" href="<?= htmlspecialchars(admin_module_base_url() . 'models/afiliados_model.php?action=plantilla_busqueda_internet&formato=xlsx', ENT_QUOTES, 'UTF-8') ?>">
                <i class="fas fa-download" aria-hidden="true"></i> Descargar plantilla
              </a>
            </div>
          </div>
          <div class="admin-filters__panel filters-bar" id="af-bi-filters" hidden>
            <div class="filter-group">
              <label for="af-bi-busqueda">Búsqueda</label>
              <input type="text" id="af-bi-busqueda" class="filter-input filter-input--md" placeholder="Nombre, rubro, celular o URL...">
            </div>
            <div class="filter-group filter-actions">
              <button type="button" id="btn-buscar-af-bi" class="btn primary small"><i class="fas fa-search"></i> Buscar</button>
            </div>
          </div>
        </div>

        <fieldset class="form-section af-bi-import">
          <legend>Importar Excel / CSV</legend>
          <p class="form-hint">Columnas obligatorias: nombre_comercial y rubro (nombre exacto). Celular y url_fuente son opcionales; si el celular ya existe en el directorio, esa fila se omite y el resto sí se carga.</p>
          <form id="form-af-bi-import">
            <span class="trabaja-file-field-label" id="af-bi-file-label">Archivo Excel o CSV (máx. 5 MB)</span>
            <div class="trabaja-file">
              <input type="file" id="af-bi-archivo" class="trabaja-file__input" name="archivo"
                accept=".xlsx,.csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,text/csv"
                aria-labelledby="af-bi-file-label">
              <label for="af-bi-archivo" class="trabaja-file__trigger">
                <i class="fas fa-file-excel" aria-hidden="true"></i>
                <span>Seleccionar Excel</span>
              </label>
              <span class="trabaja-file__name" id="af-bi-archivo-name" aria-live="polite">Sin archivo seleccionado</span>
            </div>
            <div class="form-actions" style="margin-top:12px;justify-content:flex-start;">
              <button type="submit" class="btn primary" id="btn-af-bi-importar"><i class="fas fa-file-import"></i> Importar</button>
            </div>
          </form>
          <div id="af-bi-import-resumen" class="af-bi-import-resumen" hidden></div>
        </fieldset>

        <div class="admin-table-wrapper">
          <table class="admin-table" id="tabla-af-bi">
            <thead>
              <tr>
                <th class="sortable" data-sort="nombre_comercial">Nombre <span class="sort-icon"></span></th>
                <th>Rubro</th>
                <th class="sortable" data-sort="celular">Celular <span class="sort-icon"></span></th>
                <th class="sortable" data-sort="url_fuente">URL fuente <span class="sort-icon"></span></th>
                <th class="sortable desc" data-sort="fecha_registro">Fecha <span class="sort-icon"></span></th>
                <th>Acciones</th>
              </tr>
            </thead>
            <tbody></tbody>
          </table>
        </div>
        <div id="pagination-bi-container"></div>
      </div>

      <div class="admin-panel" id="panel-af-form" style="display:none">

        <h2 id="af-form-title">Afiliado</h2>
        <p id="af-form-bi-hint" class="form-hint" hidden>Completa los datos que falten. Este registro no es un afiliado ni un plan; no se vincula a una cuenta.</p>

        <form id="form-af" enctype="multipart/form-data" class="panel-form panel-form-wide">

          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(security_csrf_token(), ENT_QUOTES, 'UTF-8') ?>">

          <input type="hidden" name="id_afiliado" id="af-id">

          <input type="hidden" name="logotipo_actual" id="af-logo-act">

          <input type="hidden" name="portada_actual" id="af-port-act">

          <input type="hidden" name="latitud" id="af-lat">

          <input type="hidden" name="longitud" id="af-lng">



          <fieldset class="form-section" id="af-seccion-datos-principales">
            <legend>Datos principales</legend>
            <div class="form-grid-3">
              <div class="form-group"><label for="af-comercial">Nombre comercial *</label><input name="nombre_comercial" id="af-comercial" required></div>
              <div class="form-group" id="af-grupo-ruc"><label for="af-ruc">RUC</label><input name="ruc" id="af-ruc" maxlength="15"></div>
              <div class="form-group" id="af-grupo-razon"><label for="af-razon">Razón social</label><input name="razon_social" id="af-razon"></div>
              <div class="form-group" id="af-grupo-rubro">
                <label for="af-rubro">Rubro *</label>
                <div class="af-rubro-row">
                  <select name="id_rubro" id="af-rubro" required></select>
                  <button type="button" class="btn secondary small" id="btn-af-rubro-nuevo" title="Crear rubro" aria-label="Crear rubro"><i class="fas fa-plus" aria-hidden="true"></i></button>
                </div>
                <div id="af-rubro-nuevo-box" class="af-rubro-nuevo" hidden>
                  <input type="text" id="af-rubro-nuevo-nombre" maxlength="80" placeholder="Nombre del nuevo rubro" autocomplete="off">
                  <button type="button" class="btn primary small" id="btn-af-rubro-nuevo-guardar">Crear</button>
                  <button type="button" class="btn secondary small" id="btn-af-rubro-nuevo-cancelar">Cancelar</button>
                </div>
              </div>
              <div class="form-group" id="af-grupo-plan"><label for="af-plan">Plan</label><select name="id_plan" id="af-plan"><option value="1">Gratuito</option></select></div>
              <div class="form-group">
                <label for="af-slug">Slug</label>
                <input name="slug" id="af-slug" placeholder="Se genera automáticamente si está vacío" autocomplete="off">
                <small id="af-slug-hint" class="form-hint">Solo letras minúsculas, números y guiones. Debe ser único.</small>
                <small id="af-slug-status" class="form-hint" hidden></small>
              </div>
              <div class="form-group"><label for="af-estado-f">Estado</label><select name="estado" id="af-estado-f"><option value="pendiente">Pendiente</option><option value="activo">Activo</option><option value="inactivo">Inactivo</option><option value="rechazado">Rechazado</option></select></div>
              <div class="form-group span-full" id="af-grupo-usuario">
                <label for="af-usuario-buscar">Usuario de cuenta (opcional)</label>
                <div class="af-usuario-row">
                  <input type="search" id="af-usuario-buscar" class="filter-input" placeholder="Buscar por nombre o email..." autocomplete="off">
                  <button type="button" class="btn secondary small" id="btn-af-usuario-quitar" title="Quitar usuario">Quitar</button>
                </div>
                <input type="hidden" name="id_usuario" id="af-id-usuario" value="">
                <p class="form-hint" id="af-usuario-label">Sin usuario vinculado.</p>
                <ul id="af-usuario-sugerencias" class="af-usuario-sugerencias" hidden></ul>
                <small class="form-hint">Si lo vinculas, el negocio aparecerá en <strong>Mi Directorio</strong> de ese usuario.</small>
              </div>
              <div class="form-group span-full" id="af-grupo-etiquetas">
                <label for="af-etiquetas">Etiquetas (separadas por coma)</label>
                <input name="etiquetas" id="af-etiquetas" placeholder="Ej. herramientas, ferretería, delivery">
              </div>
            </div>
          </fieldset>

          <fieldset class="form-section" id="af-seccion-contacto">
            <legend>Contacto</legend>

            <div class="form-grid-3" id="af-grupo-telefonos">
              <div class="form-group"><label for="af-wa"><i class="fa-brands fa-whatsapp" aria-hidden="true"></i> WhatsApp</label><input name="whatsapp" id="af-wa" placeholder="Ej. 987654321"></div>
              <div class="form-group"><label for="af-celular"><i class="fa-solid fa-mobile-screen-button" aria-hidden="true"></i> Celular</label><input name="celular" id="af-celular" placeholder="Ej. 987654321"></div>
            </div>

            <div class="form-grid-3" id="af-grupo-correo-web">
              <div class="form-group" id="af-grupo-correo"><label for="af-correo">Correo</label><input type="email" name="correo" id="af-correo"></div>
              <div class="form-group" id="af-grupo-web"><label for="af-web">Sitio web</label><input type="text" name="enlace_externo" id="af-web" placeholder="https://www.minegocio.com"></div>
              <div class="form-group" id="af-grupo-url-fuente" hidden>
                <label for="af-url-fuente">URL fuente</label>
                <input type="text" name="url_fuente" id="af-url-fuente" placeholder="https://…" maxlength="500">
              </div>
            </div>

            <div class="form-grid-3" id="af-grupo-datos-contacto">

              <div class="form-group"><label for="af-facebook">Facebook</label><input type="text" name="facebook" id="af-facebook" placeholder="https://facebook.com/tu-pagina"></div>

              <div class="form-group"><label for="af-instagram">Instagram</label><input type="text" name="instagram" id="af-instagram" placeholder="https://instagram.com/tu-cuenta"></div>

              <div class="form-group"><label for="af-tiktok">TikTok</label><input type="text" name="tiktok" id="af-tiktok" placeholder="https://tiktok.com/@tu-cuenta"></div>

              <div class="form-group"><label for="af-youtube">YouTube</label><input type="text" name="youtube" id="af-youtube" placeholder="https://youtube.com/@tu-canal"></div>

              <div class="form-group"><label for="af-linkedin">LinkedIn</label><input type="text" name="linkedin" id="af-linkedin" placeholder="https://linkedin.com/company/tu-empresa"></div>

            </div>

          </fieldset>



          <fieldset class="form-section" id="af-seccion-visibilidad">

            <legend>Visibilidad en directorio</legend>

            <div class="form-grid-3">

              <div class="form-group"><label for="af-recomendado">Recomendado</label><select name="recomendado" id="af-recomendado"><option value="0">No</option><option value="1">Sí</option></select></div>

              <div class="form-group"><label for="af-verificado">Verificado</label><select name="verificado" id="af-verificado"><option value="0">No</option><option value="1">Sí</option></select></div>

            </div>

          </fieldset>



          <fieldset class="form-section" id="af-seccion-ubicacion">
            <legend>Ubicación</legend>

            <div class="form-grid-3">

              <div class="form-group"><label for="af-departamento">Departamento</label><select name="id_departamento" id="af-departamento"><option value="">Seleccione...</option></select></div>

              <div class="form-group"><label for="af-provincia">Provincia</label><select name="id_provincia" id="af-provincia"><option value="">Seleccione...</option></select></div>

              <div class="form-group"><label for="af-distrito">Distrito</label><select name="id_distrito" id="af-distrito"><option value="">Seleccione...</option></select></div>

              <div class="form-group span-full"><label for="af-dir">Dirección</label><input name="direccion" id="af-dir" placeholder="Av., calle, número, referencia..."></div>

            </div>

          </fieldset>



          <fieldset class="form-section" id="af-seccion-perfil">
            <legend>Contenido del perfil</legend>

            <div class="form-grid-2">

              <div class="form-group span-full"><label for="af-detalle">Detalle</label><textarea name="detalle" id="af-detalle" rows="4" placeholder="Descripción breve del negocio"></textarea></div>

            </div>

          </fieldset>



          <fieldset class="form-section" id="af-seccion-imagenes">
            <legend>Imágenes y ubicación en mapa</legend>
            <div class="form-grid-2">
              <div class="form-group" id="af-grupo-logotipo">
                <?php admin_media_tile([
                  'id' => 'af-logo-file',
                  'name' => 'logotipo',
                  'label' => 'Logotipo',
                  'hint' => 'JPG, PNG o WEBP — se optimiza y guarda como WebP. Máx. 5 MB.',
                  'wrapper_id' => 'af-logo-media',
                ]); ?>
              </div>

              <div class="form-group" id="af-grupo-mapa">
                <label for="map-af">Ubicación en el mapa</label>
                <small class="form-hint">Mueve el mapa para colocar el indicador sobre la ubicación. La dirección se completará arriba y podrás editarla.</small>
                <div class="af-map-wrap">
                  <div id="map-af" class="af-map" role="application" aria-label="Mapa para seleccionar ubicación"></div>
                  <i class="fas fa-map-marker-alt af-map-pin" aria-hidden="true"></i>
                </div>
              </div>

              <div class="form-group span-full" id="af-grupo-portada">
                <?php admin_media_tile([
                  'id' => 'af-port-file',
                  'name' => 'imagen_portada',
                  'label' => 'Imagen de portada',
                  'hint' => 'Imagen horizontal para la ficha del afiliado. Máx. 5 MB.',
                  'wrapper_id' => 'af-port-media',
                ]); ?>
              </div>

            </div>

          </fieldset>

          <fieldset class="form-section" id="af-seccion-horarios">
            <legend>Horarios de atención</legend>
            <p id="af-horarios-hint" class="form-hint">Guarda el afiliado primero para programar horarios de atención.</p>
            <div id="af-horarios-panel" hidden>
              <div class="admin-table-wrapper af-horarios-table-wrap">
                <table class="admin-table" id="tabla-af-horarios">
                  <thead>
                    <tr>
                      <th>Día</th>
                      <th>Rango horario</th>
                      <th>Estado</th>
                      <th>Acciones</th>
                    </tr>
                  </thead>
                  <tbody></tbody>
                </table>
              </div>
              <div class="af-horarios-toolbar">
                <button type="button" id="btn-af-hor-add" class="btn primary small" title="Agregar horario">
                  <i class="fas fa-plus" aria-hidden="true"></i> Agregar horario
                </button>
              </div>
              <div id="af-horarios-form" class="af-subform" hidden>
                <input type="hidden" id="af-hor-id" value="">
                <div class="form-grid-4">
                  <div class="form-group">
                    <label for="af-hor-dia">Día *</label>
                    <select id="af-hor-dia">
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
                    <label for="af-hor-inicio">Hora inicio *</label>
                    <input type="time" id="af-hor-inicio">
                  </div>
                  <div class="form-group">
                    <label for="af-hor-fin">Hora fin *</label>
                    <input type="time" id="af-hor-fin">
                  </div>
                  <div class="form-group">
                    <label for="af-hor-estado">Estado *</label>
                    <select id="af-hor-estado">
                      <option value="activo">Activo</option>
                      <option value="inactivo">Inactivo</option>
                    </select>
                  </div>
                </div>
                <div class="af-subform__actions">
                  <button type="button" id="btn-af-hor-guardar" class="btn primary small"><i class="fas fa-save"></i> Guardar horario</button>
                  <button type="button" id="btn-af-hor-quitar" class="btn secondary small"><i class="fas fa-minus"></i> Quitar</button>
                </div>
              </div>
            </div>
          </fieldset>

          <fieldset class="form-section" id="af-seccion-catalogo">
            <legend>Catálogo</legend>
            <p id="af-catalogo-hint" class="form-hint">Disponible según el plan del afiliado.</p>
            <div id="af-catalogo-panel" hidden>
              <label class="af-catalogo-toggle">
                <input type="checkbox" id="af-catalogo-activo" value="1">
                Catálogo activo (visible en /{slug}/catalogo)
              </label>
              <p style="margin-top:12px;">
                <a id="af-catalogo-gestionar" class="btn secondary small" href="#" hidden>
                  <i class="fas fa-book-open"></i> Gestionar catálogo
                </a>
              </p>
            </div>
          </fieldset>

          <fieldset class="form-section" id="af-seccion-galeria">
            <legend>Galería de fotos</legend>
            <p id="af-galeria-hint" class="form-hint">Guarda el afiliado primero para subir fotos a la galería (WebP, máx. 5 MB c/u).</p>
            <div id="af-galeria-panel" hidden>
              <div class="form-group">
                <?php admin_galeria_add_button('af-galeria-add', 'af-galeria-grid'); ?>
                <input type="file" id="af-galeria-files" accept="image/jpeg,image/png,image/webp" multiple hidden>
              </div>
            </div>
          </fieldset>

          <div class="form-actions">

            <button type="submit" class="btn primary"><i class="fas fa-save"></i> Guardar</button>

            <button type="button" id="btn-cancel-af" class="btn secondary"><i class="fas fa-times"></i> Cancelar</button>

          </div>

        </form>

      </div>

    </section>

  </main>

</div>

<script src="https://maps.googleapis.com/maps/api/js?key=<?= google_maps_api_key_attr() ?>&callback=initMapAf" async defer></script>

<script src="<?= autoVer('js/afiliados.js') ?>" defer></script>

<style>

  #tabla-af td {
    vertical-align: middle;
  }

  .admin-table__actions {
    white-space: nowrap;
    vertical-align: middle;
  }

  .admin-table__actions .btn {
    min-width: 36px;
    padding: 6px 10px;
    margin-right: 6px;
    vertical-align: middle;
  }

  .admin-table__actions .btn:last-child {
    margin-right: 0;
  }

  .af-badge-rec {

    display: inline-block;

    padding: 2px 8px;

    border-radius: 4px;

    font-size: 0.72rem;

    font-weight: 600;

  }

  .af-badge-rec--yes { background: #fee2e2; color: #991b1b; }

  .af-badge-rec--no { background: #f1f5f9; color: #64748b; }

  .form-hint {

    display: block;

    margin-top: 4px;

    color: #6b7280;

    font-size: 0.8rem;

  }

  .af-preview-box {

    margin-top: 10px;

    min-height: 160px;

    display: flex;

    align-items: center;

    justify-content: center;

    background: #f9fafb;

    border: 1px dashed #d1d5db;

    border-radius: 8px;

    overflow: hidden;

  }

  .af-preview-box--wide { min-height: 120px; }

  .af-preview-img {

    max-width: 100%;

    max-height: 200px;

    border-radius: 6px;

    object-fit: contain;

  }

  .af-preview-empty { color: #9ca3af; font-size: 0.85rem; }

  .af-map-wrap {
    position: relative;
    width: 100%;
    margin-top: 8px;
  }
  .af-map {
    width: 100%;
    height: 280px;
    border-radius: 8px;
    border: 1px solid #e5e7eb;
    background: #f3f4f6;
  }
  .af-map-pin {
    position: absolute;
    left: 50%;
    top: 50%;
    transform: translate(-50%, -100%);
    font-size: 2rem;
    line-height: 1;
    color: #dc2626;
    pointer-events: none;
    z-index: 2;
    filter: drop-shadow(0 2px 3px rgba(0, 0, 0, 0.28));
  }
  .af-subform {
    margin-top: 16px;
    padding-top: 16px;
    border-top: 1px dashed #e5e7eb;
  }
  .af-subform__actions {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin-top: 12px;
  }
  .af-horarios-table-wrap { margin-bottom: 8px; }
  .af-horarios-toolbar {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin: 12px 0 0;
  }
  .af-galeria-grid {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    margin-top: 12px;
    min-height: 48px;
  }
  .af-galeria-thumb {
    position: relative;
    width: 96px;
    height: 96px;
    border: 1px solid #e5e7eb;
    border-radius: 8px;
    overflow: hidden;
    background: #f9fafb;
  }
  .af-galeria-thumb img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
  }
  .af-galeria-thumb__del {
    position: absolute;
    top: 3px;
    right: 3px;
    width: 24px;
    height: 24px;
    padding: 0;
    border: none;
    border-radius: 4px;
    background: rgba(220, 38, 38, 0.95);
    color: #fff;
    font-size: 16px;
    line-height: 1;
    cursor: pointer;
  }
  .af-badge-estado--activo { background: #d1fae5; color: #065f46; }
  .af-badge-estado--inactivo { background: #fee2e2; color: #991b1b; }

  .panel-form textarea {

    width: 100%;

    padding: 8px 10px;

    border: 1px solid #e5e7eb;

    border-radius: 8px;

    font-family: inherit;

    resize: vertical;

  }

  .af-rubro-row {
    display: flex;
    align-items: stretch;
    gap: 8px;
  }
  .af-rubro-row select {
    flex: 1;
    min-width: 0;
  }
  .af-rubro-row #btn-af-rubro-nuevo {
    min-width: 36px;
    padding: 6px 10px;
    flex-shrink: 0;
  }
  .af-rubro-nuevo {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
    margin-top: 8px;
  }
  .af-rubro-nuevo[hidden] {
    display: none !important;
  }
  .af-rubro-nuevo input {
    flex: 1;
    min-width: 160px;
  }

  .af-usuario-row {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
  }

  .af-usuario-row .filter-input {
    flex: 1;
    min-width: 200px;
  }

  .af-usuario-sugerencias {
    list-style: none;
    margin: 6px 0 0;
    padding: 0;
    border: 1px solid #e5e7eb;
    border-radius: 8px;
    max-height: 180px;
    overflow: auto;
    background: #fff;
  }

  .af-usuario-sugerencias li button {
    display: block;
    width: 100%;
    text-align: left;
    padding: 8px 12px;
    border: none;
    background: transparent;
    cursor: pointer;
  }

  .af-usuario-sugerencias li button:hover {
    background: #f3f4f6;
  }

  .af-tabs {
    display: flex;
    gap: 6px;
    margin-bottom: -16px;
    flex-wrap: wrap;
  }
  .af-tab {
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    padding: 8px 14px;
    cursor: pointer;
    font-weight: 600;
    color: #475569;
  }
  .af-tab.active {
    background: var(--admin-primary, #B9984B);
    color: #fff;
    border-color: var(--admin-primary, #B9984B);
  }
  .af-logo-thumb {
    width: 40px;
    height: 40px;
    object-fit: cover;
    border-radius: 6px;
    background: #f3f4f6;
  }
  .af-logo-empty {
    display: inline-flex;
    width: 40px;
    height: 40px;
    align-items: center;
    justify-content: center;
    color: #9ca3af;
    border: 1px dashed #d1d5db;
    border-radius: 6px;
    font-size: 0.7rem;
  }
  .af-facturar-modal {
    position: fixed;
    inset: 0;
    background: rgba(15, 23, 42, 0.45);
    z-index: 1300;
    display: none;
    align-items: center;
    justify-content: center;
    padding: 16px;
  }
  .af-facturar-modal.is-open { display: flex; }
  .af-facturar-modal__box {
    background: #fff;
    border-radius: 10px;
    padding: 18px 20px;
    width: 100%;
    max-width: 440px;
    box-shadow: 0 12px 40px rgba(0,0,0,.18);
  }
  .af-facturar-radios label {
    display: flex;
    align-items: center;
    gap: 8px;
    margin: 8px 0;
    cursor: pointer;
  }
  .af-bi-header-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
  }
  .af-bi-import {
    margin: 16px 0 20px;
  }
  .af-bi-import-resumen {
    margin-top: 12px;
    padding: 10px 12px;
    border-radius: 8px;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    font-size: 0.88rem;
  }
  .af-bi-import-resumen ul {
    margin: 8px 0 0;
    padding-left: 18px;
    max-height: 180px;
    overflow: auto;
  }
  .af-bi-url {
    max-width: 220px;
    display: inline-block;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    vertical-align: bottom;
  }

</style>

<div id="modal-af-facturar" class="af-facturar-modal" aria-modal="true" role="dialog" aria-labelledby="modal-af-facturar-title">
  <div class="af-facturar-modal__box">
    <div class="panel-header" style="margin-bottom:12px;display:flex;justify-content:space-between;align-items:center;">
      <h2 id="modal-af-facturar-title" style="margin:0;font-size:1.1rem;">Facturar afiliado</h2>
      <button type="button" class="btn secondary small" id="modal-af-facturar-close" aria-label="Cerrar">&times;</button>
    </div>
    <p id="af-facturar-resumen" style="margin:0 0 12px;color:#64748b;font-size:0.9rem;"></p>
    <fieldset class="af-facturar-radios" style="border:0;padding:0;margin:0 0 14px;">
      <legend style="font-weight:600;margin-bottom:6px;">Tipo de comprobante</legend>
      <label><input type="radio" name="af-facturar-tipo" value="nota_venta" checked> Nota de venta</label>
      <label><input type="radio" name="af-facturar-tipo" value="boleta"> Boleta</label>
      <label><input type="radio" name="af-facturar-tipo" value="factura"> Factura</label>
    </fieldset>
    <div class="form-actions" style="justify-content:flex-start;gap:8px;">
      <button type="button" class="btn primary" id="af-facturar-confirm"><i class="fas fa-file-invoice"></i> Emitir</button>
      <button type="button" class="btn secondary" id="af-facturar-cancel">Cancelar</button>
    </div>
  </div>
</div>

</body></html>



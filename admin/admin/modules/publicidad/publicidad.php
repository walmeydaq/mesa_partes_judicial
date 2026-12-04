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
    <title>Publicidad - SISMYPE </title>
</head>
<body>
  <div class="admin-layout">
    <?php $currentPage = 'publicidad'; include '../../includes/sidebar.php'; ?>
    <main class="admin-main">
      <header class="admin-header">
        <h1>Gestión de Publicidad</h1>
        <p class="admin-subtitle">Administra los banners y promociones visuales de la tienda.</p>
      </header>

      <section class="admin-content">
        <div id="pub-message" class="admin-message" style="display:none;"></div>

        <div class="admin-panel">
          <div class="admin-filters admin-filters--inline-title" data-admin-filters>
            <div class="panel-header admin-filters__header">
              <div class="panel-header__title-row">
                <h2>Banners Actuales</h2>
                <button type="button"
                        class="btn secondary small admin-filters__toggle"
                        aria-expanded="false"
                        aria-controls="pub-filters-panel">
                  <i class="fas fa-filter" aria-hidden="true"></i> Filtros
                  <span class="admin-filters__badge" hidden>0</span>
                </button>
              </div>
              <button type="button" id="btn-nuevo-banner" class="btn primary">
                <i class="fas fa-plus"></i> Nuevo Banner
              </button>
            </div>
            <div class="admin-filters__panel filters-bar" id="pub-filters-panel" hidden>
              <div class="filter-group">
                <label for="pub-f-ubicacion">Ubicación</label>
                <select id="pub-f-ubicacion" class="filter-input filter-input--md">
                  <option value="">Todas</option>
                  <option value="principal">Banner Portada Carrusel</option>
                  <option value="ofertas">Banner Ofertas</option>
                  <option value="pie_pagina">Banner en Pie de Página</option>
                  <option value="cuenta_usuario">Banner en Cuenta del Usuario</option>
                  <option value="login">Banner en Login</option>
                  <option value="noticias_sidebar">Noticias (sidebar)</option>
                  <option value="perfil_afiliado">Banner Perfil Afiliado</option>
                </select>
              </div>
              <div class="filter-group">
                <label for="pub-f-estado">Estado</label>
                <select id="pub-f-estado" class="filter-input filter-input--sm">
                  <option value="">Todos</option>
                  <option value="activo">Publicado</option>
                  <option value="inactivo">Oculto</option>
                </select>
              </div>
              <div class="filter-group filter-group--actions">
                <button type="button" id="pub-btn-filtrar" class="btn primary small">Aplicar</button>
                <button type="button" id="pub-btn-limpiar" class="btn secondary small">Limpiar</button>
              </div>
            </div>
          </div>
          
          <div class="admin-table-wrapper">
            <table class="admin-table" id="tabla-banners">
              <thead>
                <tr>
                  <th style="width:120px;">Imagen</th>
                  <th class="sortable" data-sort="titulo">Título <span class="sort-icon"></span></th>
                  <th class="sortable" data-sort="ubicacion">Ubicación <span class="sort-icon"></span></th>
                  <th class="sortable asc" data-sort="orden">Orden <span class="sort-icon"></span></th>
                  <th class="sortable" data-sort="estado">Estado <span class="sort-icon"></span></th>
                  <th style="text-align:left;">Acciones</th>
                </tr>
              </thead>
              <tbody>
                <tr><td colspan="6" style="text-align:center;">Cargando...</td></tr>
              </tbody>
            </table>
          </div>
          <div id="pagination-container"></div>
        </div>

        <div class="admin-panel" id="panel-form-banner" style="display:none;"> 
          <div class="panel-header">
             <h2 id="form-title">Registrar Banner</h2>
          </div>

          <form id="form-banner" class="panel-form" enctype="multipart/form-data">
            <input type="hidden" id="ban-id" name="id_banner">

            <fieldset class="form-section">
              <legend>Datos del banner</legend>
              <div class="form-row">
                <div class="form-group">
                  <label for="ban-titulo">Título / Descripción <span style="color:red">*</span></label>
                  <input type="text" id="ban-titulo" name="titulo" required placeholder="Ej: Oferta de Verano">
                </div>
                <div class="form-group">
                  <label for="ban-url">Link de Redirección (Opcional)</label>
                  <input type="text" id="ban-url" name="url_seccion" placeholder="Ej: catalogo.php?categoria=5">
                  <small style="color:#6b7280; font-size:0.75rem;">Al hacer clic, el cliente irá a esta ruta.</small>
                </div>
              </div>
              <div class="form-row">
                <div class="form-group">
                  <label for="ban-ubicacion">Ubicación</label>
                  <select id="ban-ubicacion" name="ubicacion">
                    <option value="principal">Banner Portada Carrusel (1340 x 400 px)</option>
                    <option value="ofertas">Banner Ofertas (600 x 220 px)</option>
                    <option value="pie_pagina">Banner en Pie de Página (650 x 150 px)</option>
                    <option value="cuenta_usuario">Banner en Cuenta del Usuario (750 x 200 px)</option>
                    <option value="login">Banner en Login (800 x 800 px)</option>
                    <option value="noticias_sidebar">Noticias sidebar (300 x 250 px)</option>
                    <option value="perfil_afiliado">Banner Perfil Afiliado (620 x 620 px)</option>
                  </select>
                </div>
                <div class="form-group">
                  <label for="ban-orden">Orden</label>
                  <input type="number" id="ban-orden" name="orden" value="0" min="0">
                </div>
                <div class="form-group">
                  <label for="ban-estado">Estado</label>
                  <select id="ban-estado" name="estado">
                    <option value="activo">Publicado</option>
                    <option value="inactivo">Oculto</option>
                  </select>
                </div>
              </div>
            </fieldset>

            <fieldset class="form-section">
              <legend>Imagen</legend>
              <div class="form-row">
                <div class="form-group">
                  <label for="ban-imagen">Imagen del Banner</label>
                  <small style="color:#6b7280; font-size:0.75rem; display:block; margin-bottom:6px;">Recomendado WebP, JPG o PNG. Clic en el recuadro para elegir archivo.</small>
                  <div class="admin-media" data-ban-media>
                    <label class="admin-media-tile" for="ban-imagen" title="Agregar o cambiar imagen">
                      <input type="file" id="ban-imagen" name="imagen" accept="image/png,image/jpeg,image/webp" class="admin-media-tile__input">
                      <span class="admin-media-tile__plus" aria-hidden="true"><i class="fas fa-plus"></i></span>
                      <img src="" alt="" class="admin-media-tile__img" id="ban-preview" hidden data-image-path="">
                    </label>
                    <button type="button" class="admin-media-clear" id="ban-imagen-clear" hidden aria-label="Quitar imagen" title="Quitar">&times;</button>
                  </div>
                  <input type="hidden" name="eliminar_imagen" id="ban-eliminar-imagen" value="0">
                </div>
              </div>
            </fieldset>

            <div class="form-actions" style="justify-content: flex-start;">
              <button type="submit" class="btn primary">
                  <i class="fas fa-save"></i> Guardar Banner
              </button>
              <button type="button" id="btn-cancelar" class="btn secondary">Cancelar</button>
            </div>
          </form>
        </div>

      </section>
    </main>
  </div>
  <script src="<?= autoVer('js/publicidad.js') ?>" defer></script>
</body>
</html>

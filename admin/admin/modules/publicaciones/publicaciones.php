<?php

declare(strict_types=1);


require_once __DIR__ . '/../../../includes/security_helper.php';
security_session_start();

$rolSesion = (string) ($_SESSION['usuario']['rol'] ?? '');
if (!isset($_SESSION['usuario']) || !in_array($rolSesion, ['admin', 'reportero'], true)) {

    header('Location: ../../index.php');

    exit;

}

$esReportero = $rolSesion === 'reportero';

require_once __DIR__ . '/../../../core/config_load.php';
require_once __DIR__ . '/../../includes/media_tile_helper.php';
require_once __DIR__ . '/../../../includes/directorio_publicacion_helper.php';

$categoriasNoticia = noticia_categorias_activas($pdo);

include '../../includes/head_setup.php';

?>

<!DOCTYPE html>

<html lang="es">

<head>

  <meta charset="UTF-8">

  <title>Publicaciones</title>

  <link rel="stylesheet" href="<?= autoVer('../../../themes/' . THEME_NAME . '/styles/cuenta-publicaciones.css') ?>">

</head>

<body>

<div class="admin-layout">

  <?php $currentPage = 'publicaciones_dir'; include '../../includes/sidebar.php'; ?>

  <main class="admin-main">

    <header class="admin-header">

      <h1>Publicaciones</h1>

      <p class="admin-subtitle"><?= $esReportero
        ? 'Gestión de noticias del portal.'
        : 'Moderación del feed de publicaciones del directorio, guía turística y noticias.' ?></p>

    </header>

    <section class="admin-content">

      <div id="pub-msg" class="admin-message" style="display:none"></div>



      <div class="admin-panel" id="panel-pub-list">

        <div class="admin-filters admin-filters--inline-title" data-admin-filters>

          <div class="panel-header admin-filters__header">

            <div class="panel-header__title-row">

              <h2>Listado</h2>

              <button type="button" class="btn secondary small admin-filters__toggle" aria-expanded="false" aria-controls="pub-filters">

                <i class="fas fa-filter"></i> Filtros

              </button>

            </div>

            <div style="display:flex; gap:12px; flex-wrap:wrap;">

              <button type="button" id="btn-config-moderacion" class="btn secondary"<?= $esReportero ? ' hidden' : '' ?>><i class="fas fa-cog"></i> Moderación</button>

              <button type="button" id="btn-nuevo-pub" class="btn primary"><i class="fas fa-plus"></i> <?= $esReportero ? 'Nueva noticia' : 'Nueva publicación' ?></button>

            </div>

          </div>

          <div class="admin-filters__panel filters-bar" id="pub-filters" hidden>

            <div class="filter-group">

              <label for="pub-busqueda">Búsqueda</label>

              <input type="text" id="pub-busqueda" class="filter-input filter-input--md" placeholder="Contenido o autor...">

            </div>

            <div class="filter-group">

              <label for="pub-estado">Estado</label>

              <select id="pub-estado" class="filter-input">

                <option value="">Todos</option>

                <option value="activo">Activo</option>

                <option value="pendiente">Pendiente</option>

                <option value="oculto">Oculto</option>

              </select>

            </div>

            <div class="filter-group"<?= $esReportero ? ' hidden' : '' ?>>

              <label for="pub-cola">Cola</label>

              <select id="pub-cola" class="filter-input">

                <option value="">—</option>

                <option value="reportadas">Reportadas</option>

              </select>

            </div>

            <div class="filter-group">

              <label for="pub-tipo-contenido">Tipo contenido</label>

              <select id="pub-tipo-contenido" class="filter-input"<?= $esReportero ? ' disabled' : '' ?>>

                <?php if ($esReportero): ?>
                <option value="noticia" selected>Noticia</option>
                <?php else: ?>
                <option value="">Todos</option>
                <option value="social">Social</option>
                <option value="noticia">Noticia</option>
                <?php endif; ?>

              </select>

            </div>

            <div class="filter-group">

              <label for="pub-categoria-filtro">Categoría</label>

              <select id="pub-categoria-filtro" class="filter-input">

                <option value="">Todas</option>
                <?php foreach ($categoriasNoticia as $cat): ?>
                <option value="<?= (int) $cat['id_categoria'] ?>"><?= htmlspecialchars($cat['nombre'], ENT_QUOTES, 'UTF-8') ?></option>
                <?php endforeach; ?>

              </select>

            </div>

            <div class="filter-group">

              <label for="pub-tipo">Tipo autor</label>

              <select id="pub-tipo" class="filter-input"<?= $esReportero ? ' disabled' : '' ?>>

                <option value="">Todos</option>

                <option value="usuario">Usuario</option>

                <option value="afiliado">Afiliado</option>

                <option value="guia">Guía turística</option>

              </select>

            </div>

            <div class="filter-group"<?= $esReportero ? ' hidden' : '' ?>>

              <label for="pub-afiliado">Afiliado</label>

              <select id="pub-afiliado" class="filter-input"><option value="">Todos</option></select>

            </div>

            <div class="filter-group filter-actions">

              <button type="button" id="btn-buscar-pub" class="btn primary small"><i class="fas fa-search"></i> Buscar</button>

            </div>

          </div>

        </div>

        <div class="admin-table-wrapper">

          <table class="admin-table" id="tabla-pub">

            <thead>

              <tr>

                <th class="sortable" data-sort="id_publicacion">ID <span class="sort-icon"></span></th>

                <th class="sortable" data-sort="autor">Autor <span class="sort-icon"></span></th>

                <th class="sortable" data-sort="tipo_autor">Tipo <span class="sort-icon"></span></th>

                <th>Contenido</th>

                <th class="sortable" data-sort="likes">Likes <span class="sort-icon"></span></th>

                <th>Com.</th>

                <th>Comp.</th>

                <th class="sortable" data-sort="estado">Estado <span class="sort-icon"></span></th>

                <th class="sortable" data-sort="reportes">Repo <span class="sort-icon"></span></th>

                <th>Motivo</th>

                <th class="sortable desc" data-sort="fecha_publicacion">Fecha <span class="sort-icon"></span></th>

                <th>Acciones</th>

              </tr>

            </thead>

            <tbody></tbody>

          </table>

        </div>

        <div id="pagination-container"></div>

      </div>



      <div class="admin-panel admin-pub-form-panel" id="panel-pub-form" style="display:none">

        <div class="panel-header admin-pub-form-panel__header">

          <h2 id="pub-form-title">Nueva publicación</h2>

          <button type="button" id="btn-volver-pub" class="btn secondary small"><i class="fas fa-arrow-left" aria-hidden="true"></i> Volver al listado</button>

        </div>



        <form id="form-pub" class="panel-form admin-pub-composer-form" enctype="multipart/form-data">

          <input type="hidden" name="action" value="guardar">

          <input type="hidden" name="id_publicacion" id="pub-id" value="0">

          <input type="hidden" name="imagen_actual" id="pub-imagen-actual" value="">



          <div class="cuenta-pub-composer admin-pub-composer">

            <h3 class="cuenta-pub-composer__title" id="pub-composer-heading">Crear publicación</h3>



            <div class="cuenta-pub-composer__head" id="pub-autor-wrap">

              <div id="pub-avatar" class="cuenta-pub-composer__avatar-wrap" aria-hidden="true">

                <span class="cuenta-pub-composer__avatar cuenta-pub-composer__avatar--initial">N</span>

              </div>

              <div class="cuenta-pub-composer__meta">

                <label class="cuenta-pub-composer__autor-label" for="pub-form-tipo-contenido">Tipo</label>

                <select name="tipo_contenido" id="pub-form-tipo-contenido" class="form-control cuenta-pub-composer__autor-select" aria-label="Tipo de publicación"<?= $esReportero ? ' disabled' : '' ?>>

                  <?php if ($esReportero): ?>
                  <option value="noticia" selected>Noticia</option>
                  <?php else: ?>
                  <option value="social">Publicación social</option>
                  <option value="noticia">Noticia</option>
                  <?php endif; ?>

                </select>

                <?php if ($esReportero): ?>
                <input type="hidden" name="tipo_contenido" value="noticia">
                <?php endif; ?>

                <label class="cuenta-pub-composer__autor-label" for="pub-form-afiliado" id="pub-form-afiliado-label">Publicar como</label>

                <select name="id_afiliado" id="pub-form-afiliado" class="form-control cuenta-pub-composer__autor-select" aria-label="Publicar como">

                  <option value="">Seleccione…</option>

                </select>

              </div>

            </div>

            <div class="form-row" id="pub-noticia-fields" hidden>

              <div class="form-group">

                <label for="pub-form-titulo">Título</label>

                <input type="text" name="titulo" id="pub-form-titulo" class="form-control" maxlength="200" placeholder="Titular de la noticia">

              </div>

              <div class="form-group">

                <label for="pub-form-categoria">Categoría</label>

                <select name="id_categoria" id="pub-form-categoria" class="form-control">

                  <option value="">Seleccione…</option>
                  <?php foreach ($categoriasNoticia as $cat): ?>
                  <option value="<?= (int) $cat['id_categoria'] ?>"><?= htmlspecialchars($cat['nombre'], ENT_QUOTES, 'UTF-8') ?></option>
                  <?php endforeach; ?>

                </select>

              </div>

            </div>



            <label class="sr-only" for="pub-form-contenido">Contenido de la publicación</label>

            <textarea name="contenido" id="pub-form-contenido" rows="2" maxlength="2000" required placeholder="¿Qué novedades quieres compartir?"></textarea>



            <?php admin_media_tile([
              'id' => 'pub-form-imagen',
              'name' => 'imagen',
              'label' => 'Imagen',
              'hint' => 'Opcional. WebP, JPG o PNG.',
              'wrapper_id' => 'pub-imagen-media',
            ]); ?>



            <div class="cuenta-pub-composer__actions">

              <div class="cuenta-pub-composer__footer">

                <button type="submit" class="cuenta-pub-composer__submit" id="pub-submit" disabled>Publicar</button>

              </div>

            </div>

          </div>



          <fieldset class="form-section admin-pub-estado-fieldset" id="pub-estado-wrap" hidden>

            <legend>Moderación</legend>

            <div class="form-group">

              <label for="pub-form-estado">Estado</label>

              <select name="estado" id="pub-form-estado" class="filter-input">

                <option value="activo">Activo</option>

                <option value="pendiente">Pendiente</option>

                <option value="oculto">Oculto</option>

              </select>

            </div>

          </fieldset>

          <fieldset class="form-section admin-pub-estado-fieldset" id="pub-sin-revision-wrap">

            <legend>Publicación admin</legend>

            <label class="admin-checkbox-label">

              <input type="checkbox" name="pub_sin_revision" id="pub-sin-revision" value="1">

              Publicar sin revisión (omitir moderación automática)

            </label>

          </fieldset>

        </form>

      </div>



      <div class="admin-panel" id="panel-pub-config" style="display:none">

        <div class="panel-header admin-pub-form-panel__header">

          <h2>Configuración de moderación</h2>

          <button type="button" id="btn-volver-config" class="btn secondary small"><i class="fas fa-arrow-left"></i> Volver al listado</button>

        </div>

        <form id="form-pub-config" class="admin-pub-config-form">

          <fieldset class="form-section">

            <legend>Modos</legend>

            <label class="admin-checkbox-label"><input type="checkbox" name="pub_premoderacion" id="cfg-premoderacion" value="1"> Pre-moderación (nuevas publicaciones → pendiente)</label>

            <label class="admin-checkbox-label"><input type="checkbox" name="pub_reportes_activo" id="cfg-reportes" value="1"> Permitir reportes de usuarios</label>

            <label class="admin-checkbox-label"><input type="checkbox" name="pub_api_fallo_pendiente" id="cfg-api-fallo" value="1"> Si falla API → marcar pendiente</label>

            <div class="form-group">

              <label for="cfg-filtro-texto">Filtro de texto</label>

              <select name="pub_filtro_texto" id="cfg-filtro-texto" class="filter-input">

                <option value="off">Desactivado</option>

                <option value="local">Lista local</option>

                <option value="api">API (Perspective)</option>

                <option value="local_y_api">Lista local + API</option>

              </select>

            </div>

            <div class="form-group">

              <label for="cfg-filtro-imagen">Filtro de imagen</label>

              <select name="pub_filtro_imagen" id="cfg-filtro-imagen" class="filter-input">

                <option value="off">Desactivado</option>

                <option value="api">API (Sightengine)</option>

              </select>

            </div>

            <div class="form-group">

              <label for="cfg-umbral-reportes">Umbral auto-ocultar (reportes)</label>

              <input type="number" name="pub_reportes_umbral_ocultar" id="cfg-umbral-reportes" class="filter-input" min="1" max="100" value="3">

            </div>

            <div class="form-group">

              <label for="cfg-texto-umbral">Umbral toxicidad texto (0–1)</label>

              <input type="number" name="pub_texto_umbral" id="cfg-texto-umbral" class="filter-input" min="0" max="1" step="0.01" value="0.75">

            </div>

            <div class="form-group">

              <label for="cfg-cooldown-seg">Cooldown entre publicaciones (segundos)</label>

              <input type="number" name="pub_cooldown_seg" id="cfg-cooldown-seg" class="filter-input" min="0" max="3600" value="60">

            </div>

            <div class="form-group">

              <label for="cfg-max-hora">Máximo publicaciones por hora (usuario)</label>

              <input type="number" name="pub_max_por_hora" id="cfg-max-hora" class="filter-input" min="1" max="100" value="10">

            </div>

          </fieldset>

          <fieldset class="form-section">

            <legend>API keys (sisprocu.env)</legend>

            <p class="form-hint" style="margin:0 0 0.75rem">
              Perspective y Sightengine se configuran en <code>C:\xampp\sisprocu.env</code>
              (<code>PERSPECTIVE_API_KEY</code>, <code>SIGHTENGINE_API_USER</code>, <code>SIGHTENGINE_API_SECRET</code>).
              Aquí solo se eligen los modos de filtro.
            </p>

            <p id="cfg-api-status" class="form-hint" style="margin:0"></p>

          </fieldset>

          <button type="submit" class="btn primary">Guardar configuración</button>

        </form>



        <fieldset class="form-section admin-pub-palabras-fieldset">

          <legend>Palabras prohibidas</legend>

          <div class="admin-pub-palabras-add">

            <input type="text" id="palabra-nueva" class="filter-input" maxlength="100" placeholder="Nueva palabra…">

            <button type="button" id="btn-add-palabra" class="btn secondary small"><i class="fas fa-plus"></i> Agregar</button>

          </div>

          <table class="admin-table" id="tabla-palabras">

            <thead><tr><th>Palabra</th><th>Estado</th><th>Acciones</th></tr></thead>

            <tbody></tbody>

          </table>

        </fieldset>

      </div>

    </section>

  </main>

</div>

<script>
window.PUB_ES_REPORTERO = <?= $esReportero ? 'true' : 'false' ?>;
</script>
<script src="<?= autoVer('js/publicaciones.js') ?>" defer></script>

<style>

.admin-table__actions { white-space: nowrap; vertical-align: middle; }

.admin-table__actions .btn { min-width: 36px; padding: 6px 10px; }

#tabla-pub td { vertical-align: middle; }

.admin-pub-form-panel__header {

  display: flex;

  align-items: center;

  justify-content: space-between;

  gap: 12px;

  flex-wrap: wrap;

  margin-bottom: 16px;

}

.admin-pub-composer-form {

  max-width: 680px;

}

.admin-pub-composer .cuenta-pub-composer__autor-select {

  border: 1px solid #e5e7eb;

  background: #fff;

}

.admin-pub-composer textarea,
.admin-pub-composer-form #pub-form-contenido {

  border: 1px solid #d1d5db;

  border-radius: 7px;

  padding: 8px 9px;

  background: #fff;

  min-height: 120px;

  resize: vertical;

  font-size: 0.9rem;

  line-height: 1.45;

  outline: none;

  transition: border 0.15s ease, box-shadow 0.15s ease;

  box-sizing: border-box;

}

.admin-pub-composer textarea:focus,
.admin-pub-composer-form #pub-form-contenido:focus {

  border-color: var(--admin-primary, #1d4ed8);

  box-shadow: 0 0 0 1px var(--admin-primary-soft, rgba(29, 78, 216, 0.2));

}

.admin-pub-estado-fieldset {

  margin-top: 18px;

  max-width: 680px;

}

.admin-checkbox-label,
.panel-form .admin-checkbox-label {

  display: inline-flex;

  align-items: center;

  gap: 8px;

  margin-bottom: 10px;

  cursor: pointer;

  width: auto;

  max-width: 100%;

  line-height: 1.35;

}

.admin-checkbox-label input[type="checkbox"],
.panel-form .admin-checkbox-label input[type="checkbox"] {

  width: auto;

  height: auto;

  margin: 0;

  padding: 0;

  flex-shrink: 0;

  align-self: center;

  border: none;

  box-shadow: none;

  cursor: pointer;

}

.admin-pub-config-form {

  max-width: 680px;

}

.admin-pub-palabras-fieldset {

  margin-top: 24px;

  max-width: 680px;

}

.admin-pub-palabras-add {

  display: flex;

  gap: 8px;

  margin-bottom: 12px;

  flex-wrap: wrap;

}

.admin-pub-palabras-add .filter-input {

  flex: 1;

  min-width: 180px;

}

.pub-estado-badge {

  display: inline-block;

  padding: 2px 8px;

  border-radius: 999px;

  font-size: 0.75rem;

  font-weight: 600;

  text-transform: capitalize;

}

.pub-estado-badge--pendiente { background: #fef3c7; color: #92400e; }

.pub-estado-badge--oculto { background: #fee2e2; color: #991b1b; }

.pub-estado-badge--activo { background: #d1fae5; color: #065f46; }

.pub-reportes-badge {

  display: inline-block;

  background: #fee2e2;

  color: #991b1b;

  font-weight: 700;

  padding: 2px 8px;

  border-radius: 999px;

  font-size: 0.8rem;

}

.sr-only {

  position: absolute;

  width: 1px;

  height: 1px;

  padding: 0;

  margin: -1px;

  overflow: hidden;

  clip: rect(0, 0, 0, 0);

  white-space: nowrap;

  border: 0;

}

</style>

</body>

</html>


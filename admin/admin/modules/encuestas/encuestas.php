<?php
declare(strict_types=1);

require_once __DIR__ . '/../../../includes/security_helper.php';
security_session_start();
$usuarioSesion = $_SESSION['usuario'] ?? null;
if (!$usuarioSesion || (string) ($usuarioSesion['rol'] ?? '') !== 'admin') {
    header('Location: ../../index.php');
    exit;
}
require_once __DIR__ . '/../../../core/config_load.php';
require_once __DIR__ . '/../../../includes/encuesta_helper.php';
require_once __DIR__ . '/../../../admin/includes/media_tile_helper.php';
$currentPage = 'encuestas';
include '../../includes/head_setup.php';
$csrf = htmlspecialchars(security_csrf_token(), ENT_QUOTES, 'UTF-8');
$tipos = encuesta_tipos_pregunta();
$ambitos = encuesta_ambitos();
$estados = encuesta_estados();
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Encuestas</title>
  <link rel="stylesheet" href="<?= htmlspecialchars(autoVer('admin/styles/admin-media-tile.css'), ENT_QUOTES, 'UTF-8') ?>">
  <style>
    .enc-tabs { display:flex; gap:6px; margin-bottom:-16px; flex-wrap:wrap; }
    .enc-tab { background:#fff; border:1px solid #e2e8f0; border-radius:8px; padding:8px 14px; cursor:pointer; font-weight:600; color:#475569; }
    .enc-tab.active { background:var(--admin-primary,#B9984B); color:#fff; border-color:var(--admin-primary,#B9984B); }
    .enc-badge { display:inline-block; padding:2px 8px; border-radius:999px; font-size:0.75rem; font-weight:700; }
    .enc-badge--publico { background:#e0f2fe; color:#075985; }
    .enc-badge--portal { background:#f3e8ff; color:#6b21a8; }
    .enc-badge--borrador { background:#f1f5f9; color:#475569; }
    .enc-badge--activa { background:#dcfce7; color:#166534; }
    .enc-badge--cerrada { background:#fee2e2; color:#991b1b; }
    .enc-pregunta { border:1px solid #e2e8f0; border-radius:10px; padding:12px; margin-bottom:10px; background:#f8fafc; }
    .enc-pregunta__ops { margin-top:8px; }
    .enc-pregunta__ops input { margin-bottom:6px; }
    .enc-pregunta__media { margin-top:10px; }
    .enc-pregunta .admin-media-tile { width:120px; height:120px; }
    .enc-pregunta .admin-media-tile__plus { width:44px; height:44px; font-size:1rem; }
    .enc-op-row { display:flex; align-items:center; gap:10px; margin-bottom:10px; flex-wrap:wrap; }
    .enc-op-row .enc-op-input { flex:1 1 180px; min-width:140px; margin-bottom:0 !important; }
    .enc-op-media.admin-media { margin-top:0; }
    .enc-op-media .admin-media-tile { width:72px; height:72px; border-radius:10px; }
    .enc-op-media .admin-media-tile__plus { width:34px; height:34px; font-size:0.85rem; }
    .enc-op-media .admin-media-clear { width:24px; height:24px; top:4px; right:4px; font-size:0.95rem; }
    .enc-result-block { border:1px solid #e2e8f0; border-radius:10px; padding:12px 14px; margin-bottom:12px; background:#fff; }
  </style>
</head>
<body>
<div class="admin-layout">
  <?php include '../../includes/sidebar.php'; ?>
  <main class="admin-main">
    <header class="admin-header">
      <h1><i class="fas fa-poll"></i> Encuestas</h1>
      <p class="admin-subtitle">Sondeos de temas públicos y feedback del portal.</p>
    </header>
    <section class="admin-content">
      <div id="enc-message" class="admin-message" style="display:none;"></div>

      <div class="enc-tabs" id="enc-tabs">
        <button type="button" class="enc-tab active" data-ambito="">Todas</button>
        <button type="button" class="enc-tab" data-ambito="publico">Públicas</button>
        <button type="button" class="enc-tab" data-ambito="portal">Portal</button>
      </div>

      <div class="admin-panel" id="panel-enc-list">
        <div class="admin-filters admin-filters--inline-title" data-admin-filters>
          <div class="panel-header admin-filters__header">
            <div class="panel-header__title-row">
              <h2>Listado de encuestas</h2>
              <button type="button" class="btn secondary small admin-filters__toggle" aria-expanded="false" aria-controls="enc-filters">
                <i class="fas fa-filter" aria-hidden="true"></i> Filtros
              </button>
            </div>
            <button type="button" id="btn-enc-nueva" class="btn primary"><i class="fas fa-plus"></i> Nueva encuesta</button>
          </div>
          <div class="admin-filters__panel filters-bar" id="enc-filters" hidden>
            <div class="filter-group">
              <label for="enc-f-q">Buscar</label>
              <input type="search" id="enc-f-q" class="filter-input" placeholder="Título o slug…">
            </div>
            <div class="filter-group">
              <label for="enc-f-estado">Estado</label>
              <select id="enc-f-estado" class="filter-input">
                <option value="">Todos</option>
                <?php foreach ($estados as $k => $lab): ?>
                <option value="<?= htmlspecialchars($k, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($lab, ENT_QUOTES, 'UTF-8') ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="filter-group filter-group--actions">
              <button type="button" id="enc-btn-filtrar" class="btn primary small">Aplicar</button>
              <button type="button" id="enc-btn-limpiar" class="btn secondary small">Limpiar</button>
            </div>
          </div>
        </div>
        <div class="admin-table-wrapper">
          <table class="admin-table" id="tabla-encuestas">
            <thead>
              <tr>
                <th>Título</th>
                <th>Ámbito</th>
                <th>Estado</th>
                <th>Vigencia</th>
                <th>Respuestas</th>
                <th>Acciones</th>
              </tr>
            </thead>
            <tbody></tbody>
          </table>
        </div>
        <div id="pagination-container"></div>
      </div>

      <div class="admin-panel" id="panel-enc-form" style="display:none;">
        <div class="panel-header">
          <h2 id="enc-form-title">Nueva encuesta</h2>
        </div>
        <form id="enc-form" class="panel-form panel-form-wide" enctype="multipart/form-data">
          <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
          <input type="hidden" name="id_encuesta" id="enc-id" value="0">
          <fieldset class="form-section">
            <legend>Datos</legend>
            <div class="form-row">
              <div class="form-group">
                <label for="enc-ambito">Ámbito *</label>
                <select id="enc-ambito" name="ambito" required>
                  <?php foreach ($ambitos as $k => $lab): ?>
                  <option value="<?= htmlspecialchars($k, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($lab, ENT_QUOTES, 'UTF-8') ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="form-group">
                <label for="enc-estado">Estado</label>
                <select id="enc-estado" name="estado">
                  <?php foreach ($estados as $k => $lab): ?>
                  <option value="<?= htmlspecialchars($k, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($lab, ENT_QUOTES, 'UTF-8') ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="form-group">
                <label for="enc-titulo">Título *</label>
                <input type="text" id="enc-titulo" name="titulo" maxlength="200" required>
              </div>
              <div class="form-group">
                <label for="enc-slug">Slug (URL)</label>
                <input type="text" id="enc-slug" name="slug" maxlength="220" placeholder="auto">
              </div>
            </div>
            <div class="form-row">
              <div class="form-group">
                <label for="enc-desc">Descripción</label>
                <textarea id="enc-desc" name="descripcion" rows="3"></textarea>
              </div>
            </div>
            <div class="form-row">
              <?php
              admin_media_tile([
                  'id' => 'enc-imagen',
                  'name' => 'imagen',
                  'label' => 'Imagen de la encuesta (opcional)',
                  'hint' => 'JPG, PNG o WEBP — máx. 5 MB.',
                  'accept' => 'image/jpeg,image/png,image/webp,image/gif',
                  'wrapper_id' => 'enc-imagen-media',
                  'preview_id' => 'enc-imagen-preview',
                  'clear_id' => 'enc-imagen-clear',
                  'title' => 'Agregar o cambiar imagen de la encuesta',
              ]);
              ?>
              <input type="hidden" name="quitar_imagen" id="enc-quitar-imagen" value="0">
            </div>
            <div class="form-row">
              <div class="form-group">
                <label for="enc-fi">Fecha inicio</label>
                <input type="datetime-local" id="enc-fi" name="fecha_inicio">
              </div>
              <div class="form-group">
                <label for="enc-ff">Fecha fin</label>
                <input type="datetime-local" id="enc-ff" name="fecha_fin">
              </div>
              <div class="form-group">
                <label><input type="checkbox" id="enc-mostrar" name="mostrar_resultados" value="1"> Mostrar resultados al público tras responder</label>
              </div>
              <div class="form-group">
                <label><input type="checkbox" id="enc-login" name="exige_login" value="1" checked> Exige iniciar sesión</label>
              </div>
            </div>
          </fieldset>
          <fieldset class="form-section">
            <legend>Preguntas</legend>
            <p id="enc-lock-msg" class="form-hint" style="display:none;color:#991b1b;">Hay respuestas: no se pueden editar las preguntas.</p>
            <div id="enc-preguntas"></div>
            <button type="button" id="enc-add-pregunta" class="btn secondary small"><i class="fas fa-plus"></i> Añadir pregunta</button>
          </fieldset>
          <div class="form-actions" style="justify-content:flex-start;">
            <button type="submit" class="btn primary"><i class="fas fa-save"></i> Guardar</button>
            <button type="button" id="enc-form-cancelar" class="btn secondary">Cancelar</button>
          </div>
        </form>
      </div>

      <div class="admin-panel" id="panel-enc-resultados" style="display:none;">
        <div class="panel-header">
          <h2 id="enc-res-title">Resultados</h2>
          <div style="display:flex;gap:8px;">
            <a href="#" id="enc-res-csv" class="btn secondary small" target="_blank" rel="noopener"><i class="fas fa-file-csv"></i> CSV</a>
            <button type="button" id="enc-res-cerrar" class="btn secondary small">Cerrar</button>
          </div>
        </div>
        <div id="enc-res-body"></div>
      </div>
    </section>
  </main>
</div>
<script>
  window.ENC_TIPOS = <?= json_encode($tipos, JSON_UNESCAPED_UNICODE) ?>;
  window.ENC_CSRF = <?= json_encode(security_csrf_token(), JSON_UNESCAPED_UNICODE) ?>;
</script>
<script src="<?= htmlspecialchars(autoVer('admin/js/admin_media_tile.js'), ENT_QUOTES, 'UTF-8') ?>" defer></script>
<script src="<?= autoVer('js/encuestas.js') ?>" defer></script>
</body>
</html>

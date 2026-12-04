<?php
/**
 * Página pública Sugerencias — buzón de ideas y mejoras.
 */
if (!defined('THEME_NAME')) {
    http_response_code(403);
    exit('Acceso denegado.');
}

require_once __DIR__ . '/../../../admin/includes/media_tile_helper.php';

$tituloWeb = htmlspecialchars((string) ($webConfig['titulo_web'] ?? 'Chincha.pe'), ENT_QUOTES, 'UTF-8');
$csrf = htmlspecialchars((string) ($_SESSION['csrf_token'] ?? ''), ENT_QUOTES, 'UTF-8');
?>
<nav class="dir-breadcrumb" aria-label="Breadcrumb">
  <div class="dir-container">
    <a href="/">Inicio</a><span class="dir-breadcrumb__sep">•</span>
    <span class="dir-breadcrumb__current">Sugerencias</span>
  </div>
</nav>

<main class="module-static-page">
  <div class="dir-container">
    <article class="register-card module-content-panel legal-page-panel sugerencias-page-panel">
      <div class="legal-page-panel__header">
        <a href="/" class="btn-back-page"><i class="fas fa-arrow-left" aria-hidden="true"></i> Regresar</a>
        <h1>Sugerencias</h1>
      </div>

      <p class="legal-page-panel__intro">
        ¿Tienes una idea para mejorar <?= $tituloWeb ?>? Cuéntanos sugerencias, recomendaciones o mejoras.
        Revisamos cada mensaje; no sustituye el <a href="<?= htmlspecialchars(site_url('contacto'), ENT_QUOTES, 'UTF-8') ?>">contacto</a>
        ni el <a href="<?= htmlspecialchars(site_url('libro_reclamaciones'), ENT_QUOTES, 'UTF-8') ?>">libro de reclamaciones</a>.
      </p>

      <div id="form-status" class="alert" style="display:none;" role="status"></div>

      <form id="form-sugerencias" class="contacto-form sugerencias-form" enctype="multipart/form-data" novalidate>
        <input type="hidden" name="csrf_token" id="sugerencias-csrf" value="<?= $csrf ?>">

        <div class="contacto-form__grid">
          <div class="form-group span-2">
            <label for="tipo">Tipo *</label>
            <select id="tipo" name="tipo" required>
              <option value="sugerencia">Sugerencia</option>
              <option value="recomendacion">Recomendación</option>
              <option value="mejora">Mejora</option>
            </select>
          </div>
          <div class="form-group span-2">
            <label for="nombre">Nombre completo *</label>
            <input type="text" id="nombre" name="nombre" maxlength="150" required autocomplete="name">
          </div>
          <div class="form-group">
            <label for="email">Correo electrónico *</label>
            <input type="email" id="email" name="email" maxlength="150" required autocomplete="email">
          </div>
          <div class="form-group">
            <label for="celular">Teléfono / WhatsApp (opcional)</label>
            <input type="tel" id="celular" name="celular" maxlength="15" inputmode="tel" autocomplete="tel">
          </div>
          <div class="form-group span-2">
            <label for="titulo">Título (opcional)</label>
            <input type="text" id="titulo" name="titulo" maxlength="200" placeholder="Resumen breve de tu idea">
          </div>
          <div class="form-group span-2">
            <label for="mensaje">Tu mensaje *</label>
            <textarea id="mensaje" name="mensaje" rows="6" maxlength="4000" required placeholder="Describe tu sugerencia, recomendación o mejora con el mayor detalle posible"></textarea>
          </div>
          <?php
          admin_media_tile([
              'id' => 'imagen',
              'name' => 'imagen',
              'label' => 'Imagen (opcional)',
              'hint' => 'JPG, PNG o WEBP — máx. 5 MB.',
              'accept' => 'image/jpeg,image/png,image/webp,image/gif',
              'wrapper_id' => 'sug-imagen-media',
              'preview_id' => 'sug-imagen-preview',
              'clear_id' => 'sug-imagen-clear',
              'title' => 'Agregar o cambiar imagen',
              'required' => false,
          ]);
          ?>
        </div>

        <div class="form-group captcha-group sugerencias-captcha">
          <div class="captcha-box sugerencias-captcha__row">
            <label for="captcha" class="sugerencias-captcha__label">Código de seguridad *</label>
            <img src="/includes/captcha.php" alt="Captcha" id="captcha-img" width="120" height="40">
            <button type="button" id="btn-refresh-captcha" class="btn-refresh" title="Recargar código" aria-label="Recargar código">&#x21bb;</button>
            <input type="text" id="captcha" name="captcha" placeholder="Código" required maxlength="12" autocomplete="off">
          </div>
        </div>

        <button type="submit" class="btn btn-block" id="sugerencias-btn-enviar">Enviar sugerencia</button>
      </form>
    </article>
  </div>
</main>

<link rel="stylesheet" href="<?= htmlspecialchars(autoVer('themes/' . THEME_NAME . '/styles/contacto.css'), ENT_QUOTES, 'UTF-8') ?>">
<link rel="stylesheet" href="<?= htmlspecialchars(autoVer('admin/styles/admin-media-tile.css'), ENT_QUOTES, 'UTF-8') ?>">
<link rel="stylesheet" href="<?= htmlspecialchars(autoVer('themes/' . THEME_NAME . '/styles/sugerencias.css'), ENT_QUOTES, 'UTF-8') ?>">
<script src="<?= htmlspecialchars(autoVer('admin/js/admin_media_tile.js'), ENT_QUOTES, 'UTF-8') ?>" defer></script>
<script src="<?= htmlspecialchars(autoVer('js/sugerencias.js'), ENT_QUOTES, 'UTF-8') ?>" defer></script>

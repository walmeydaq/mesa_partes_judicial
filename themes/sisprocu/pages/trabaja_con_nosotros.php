<?php
/**
 * Formulario público Trabaja con nosotros.
 */
if (!defined('THEME_NAME')) {
    http_response_code(403);
    exit('Acceso denegado.');
}

$tituloWeb = htmlspecialchars($webConfig['titulo_web'] ?? 'ELON', ENT_QUOTES, 'UTF-8');
$csrf = htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8');
?>
<nav class="dir-breadcrumb" aria-label="Breadcrumb">
  <div class="dir-container">
    <a href="/">Inicio</a><span class="dir-breadcrumb__sep">•</span>
    <span class="dir-breadcrumb__current">Trabaja con nosotros</span>
  </div>
</nav>

<main class="module-static-page">
  <div class="dir-container">
    <article class="register-card module-content-panel legal-page-panel trabaja-page-panel">
      <div class="legal-page-panel__header">
        <a href="/" class="btn-back-page"><i class="fas fa-arrow-left" aria-hidden="true"></i> Regresar</a>
        <h1>Trabaja con nosotros</h1>
      </div>

      <p class="legal-page-panel__intro">
        Únete al equipo de <?= $tituloWeb ?>. Completa tus datos, elige el o los puestos a los que postulas y adjunta tu currículum en PDF.
      </p>

      <div id="trabaja-form-status" class="alert" style="display:none;" role="status"></div>

      <form id="form-trabaja" class="trabaja-form" enctype="multipart/form-data" novalidate>
        <input type="hidden" name="csrf_token" id="trabaja-csrf" value="<?= $csrf ?>">
        <input type="hidden" name="action" value="enviar">

        <div class="trabaja-form__grid">
          <div class="form-group">
            <label for="trabaja-nombres">Nombres *</label>
            <input type="text" id="trabaja-nombres" name="nombres" maxlength="100" required autocomplete="given-name">
          </div>
          <div class="form-group">
            <label for="trabaja-apellidos">Apellidos *</label>
            <input type="text" id="trabaja-apellidos" name="apellidos" maxlength="100" required autocomplete="family-name">
          </div>
          <div class="form-group">
            <label for="trabaja-dni">DNI *</label>
            <input type="text" id="trabaja-dni" name="dni" maxlength="8" inputmode="numeric" required autocomplete="off">
          </div>
          <div class="form-group">
            <label for="trabaja-telefono">Teléfono / WhatsApp *</label>
            <input type="tel" id="trabaja-telefono" name="telefono" maxlength="15" inputmode="numeric" required autocomplete="tel">
          </div>
          <div class="form-group span-2">
            <label for="trabaja-email">Correo electrónico *</label>
            <input type="email" id="trabaja-email" name="email" maxlength="150" required autocomplete="email">
          </div>
        </div>

        <fieldset class="trabaja-puestos-fieldset">
          <legend>¿A qué puesto(s) postulas? *</legend>
          <p class="trabaja-puestos-hint">Puedes seleccionar uno o varios puestos vigentes.</p>
          <div id="trabaja-puestos-list" class="trabaja-puestos-list" role="group" aria-label="Puestos disponibles">
            <p class="trabaja-puestos-loading">Cargando puestos…</p>
          </div>
        </fieldset>

        <div class="form-group">
          <label for="trabaja-mensaje">Mensaje (opcional)</label>
          <textarea id="trabaja-mensaje" name="mensaje" rows="4" maxlength="2000" placeholder="Cuéntanos brevemente tu experiencia o motivación"></textarea>
        </div>

        <div class="form-group">
          <span class="trabaja-file-field-label" id="trabaja-cv-label">Currículum (PDF, máx. 5 MB) *</span>
          <div class="trabaja-file">
            <input type="file" id="trabaja-cv" class="trabaja-file__input" name="cv" accept="application/pdf,.pdf" required aria-labelledby="trabaja-cv-label">
            <label for="trabaja-cv" class="trabaja-file__trigger">
              <i class="fas fa-file-pdf" aria-hidden="true"></i>
              <span>Seleccionar PDF</span>
            </label>
            <span class="trabaja-file__name" id="trabaja-cv-name" aria-live="polite">Sin archivo seleccionado</span>
          </div>
        </div>

        <div class="form-group captcha-group">
          <label for="trabaja-captcha">Código de seguridad *</label>
          <div class="captcha-box">
            <img src="/includes/captcha.php" alt="Captcha" id="trabaja-captcha-img" width="120" height="40">
            <button type="button" id="trabaja-btn-refresh-captcha" class="btn-refresh" title="Recargar código" aria-label="Recargar código">&#x21bb;</button>
            <input type="text" id="trabaja-captcha" name="captcha" placeholder="Código" required maxlength="12" autocomplete="off">
          </div>
        </div>

        <aside class="trabaja-privacy-notice" role="note">
          <p>
            Al enviar tu postulación, tus datos personales y el CV en PDF serán tratados solo para evaluación de vacantes internas del portal.
            Los revisará el <strong>área de Personal</strong> y <strong>Administración</strong>.
            Conservamos la postulación y el archivo durante <strong><?= (int) trabaja_postulacion_dias_retencion() ?> días</strong>
            desde el envío; luego se <strong>eliminan totalmente</strong> de la base de datos y del panel administrativo (incluido el PDF).
            Más información en la
            <a href="/privacidad/">Política de privacidad</a>.
            Para ejercer tus derechos ARCO usa
            <a href="/contacto/">Contacto</a>.
          </p>
        </aside>

        <button type="submit" class="btn btn-block" id="trabaja-btn-enviar">Enviar postulación</button>
      </form>
    </article>
  </div>
</main>

<link rel="stylesheet" href="<?= htmlspecialchars(autoVer('themes/' . THEME_NAME . '/styles/trabaja-con-nosotros.css'), ENT_QUOTES, 'UTF-8') ?>">
<script src="<?= htmlspecialchars(autoVer('js/trabaja_con_nosotros.js'), ENT_QUOTES, 'UTF-8') ?>" defer></script>

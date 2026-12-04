<?php
/**
 * Página pública Contacto — mismo shell que Trabaja con nosotros.
 */
if (!defined('THEME_NAME')) {
    http_response_code(403);
    exit('Acceso denegado.');
}

$tituloWeb = htmlspecialchars((string) ($webConfig['titulo_web'] ?? 'Chincha.pe'), ENT_QUOTES, 'UTF-8');
$csrf = htmlspecialchars((string) ($_SESSION['csrf_token'] ?? ''), ENT_QUOTES, 'UTF-8');
$asuntoPrefill = htmlspecialchars((string) ($contactoAsuntoPrefill ?? ''), ENT_QUOTES, 'UTF-8');
?>
<nav class="dir-breadcrumb" aria-label="Breadcrumb">
  <div class="dir-container">
    <a href="/">Inicio</a><span class="dir-breadcrumb__sep">•</span>
    <span class="dir-breadcrumb__current">Contacto</span>
  </div>
</nav>

<main class="module-static-page">
  <div class="dir-container">
    <article class="register-card module-content-panel legal-page-panel contacto-page-panel">
      <div class="legal-page-panel__header">
        <a href="/" class="btn-back-page"><i class="fas fa-arrow-left" aria-hidden="true"></i> Regresar</a>
        <h1>Contáctanos</h1>
      </div>

      <p class="legal-page-panel__intro">
        Estamos aquí para ayudarte. Envíanos un mensaje a <?= $tituloWeb ?> o consulta nuestras ubicaciones en el mapa.
      </p>

      <div class="contacto-layout">
        <div class="contacto-layout__form">
          <div id="form-status" class="alert" style="display:none;" role="status"></div>

          <form id="form-contacto" class="contacto-form" novalidate>
            <input type="hidden" name="csrf_token" id="contacto-csrf" value="<?= $csrf ?>">

            <div class="contacto-form__grid">
              <div class="form-group span-2">
                <label for="nombre">Nombre completo *</label>
                <input type="text" id="nombre" name="nombre" maxlength="150" required autocomplete="name">
              </div>
              <div class="form-group">
                <label for="dni">DNI / RUC *</label>
                <input type="text" id="dni" name="dni" maxlength="15" inputmode="numeric" required autocomplete="off">
              </div>
              <div class="form-group">
                <label for="celular">Teléfono / WhatsApp *</label>
                <input type="tel" id="celular" name="celular" maxlength="15" inputmode="tel" required autocomplete="tel">
              </div>
              <div class="form-group span-2">
                <label for="email">Correo electrónico *</label>
                <input type="email" id="email" name="email" maxlength="150" required autocomplete="email">
              </div>
              <div class="form-group span-2">
                <label for="asunto">Asunto *</label>
                <input type="text" id="asunto" name="asunto" maxlength="200" required placeholder="Ej. Consulta general, solicitud de perfil…" value="<?= $asuntoPrefill ?>">
              </div>
              <div class="form-group span-2">
                <label for="mensaje">Tu mensaje *</label>
                <textarea id="mensaje" name="mensaje" rows="5" maxlength="4000" required placeholder="Cuéntanos en qué podemos ayudarte"></textarea>
              </div>
            </div>

            <div class="form-group captcha-group">
              <label for="captcha">Código de seguridad *</label>
              <div class="captcha-box">
                <img src="/includes/captcha.php" alt="Captcha" id="captcha-img" width="120" height="40">
                <button type="button" id="btn-refresh-captcha" class="btn-refresh" title="Recargar código" aria-label="Recargar código">&#x21bb;</button>
                <input type="text" id="captcha" name="captcha" placeholder="Código" required maxlength="12" autocomplete="off">
              </div>
            </div>

            <button type="submit" class="btn btn-block" id="contacto-btn-enviar">Enviar mensaje</button>
          </form>
        </div>

        <aside class="contacto-layout__map" aria-label="Ubicaciones">
          <div class="contacto-map-card">
            <h2 class="contacto-map-card__title">Nuestras ubicaciones</h2>
            <p class="contacto-map-card__text">Encuentra la sede más cercana en el mapa.</p>
            <div id="mapa-tiendas" data-chincha-map-host role="application" aria-label="Mapa Google de ubicaciones"></div>
          </div>
        </aside>
      </div>
    </article>
  </div>
</main>

<link rel="stylesheet" href="<?= htmlspecialchars(autoVer('themes/' . THEME_NAME . '/styles/contacto.css'), ENT_QUOTES, 'UTF-8') ?>">
<script src="<?= htmlspecialchars(autoVer('js/contacto.js'), ENT_QUOTES, 'UTF-8') ?>" defer></script>

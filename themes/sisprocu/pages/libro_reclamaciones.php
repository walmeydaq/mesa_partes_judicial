<?php
/**
 * Formulario público — Libro de reclamaciones.
 */
if (!defined('THEME_NAME')) {
    http_response_code(403);
    exit('Acceso denegado.');
}

$tituloWebEsc = htmlspecialchars((string) ($tituloWeb ?? $webConfig['titulo_web'] ?? 'Chincha.pe'), ENT_QUOTES, 'UTF-8');
$csrf = htmlspecialchars((string) ($_SESSION['csrf_token'] ?? ''), ENT_QUOTES, 'UTF-8');
$prov = is_array($libroProveedor ?? null) ? $libroProveedor : [];
$razon = htmlspecialchars((string) ($prov['razon_social'] ?? $tituloWebEsc), ENT_QUOTES, 'UTF-8');
$ruc = htmlspecialchars((string) ($prov['ruc'] ?? ''), ENT_QUOTES, 'UTF-8');
$dirParts = array_filter([
    trim((string) ($prov['direccion'] ?? '')),
    trim((string) ($prov['distrito'] ?? '')),
    trim((string) ($prov['provincia'] ?? '')),
    trim((string) ($prov['departamento'] ?? '')),
], static fn ($p) => $p !== '');
$dir = htmlspecialchars(implode(', ', $dirParts), ENT_QUOTES, 'UTF-8');
?>
<nav class="dir-breadcrumb" aria-label="Breadcrumb">
  <div class="dir-container">
    <a href="/">Inicio</a><span class="dir-breadcrumb__sep">•</span>
    <span class="dir-breadcrumb__current">Libro de reclamaciones</span>
  </div>
</nav>

<main class="module-static-page">
  <div class="dir-container">
    <article class="register-card module-content-panel legal-page-panel libro-page-panel">
      <div class="legal-page-panel__header">
        <a href="/" class="btn-back-page"><i class="fas fa-arrow-left" aria-hidden="true"></i> Regresar</a>
        <h1>Libro de reclamaciones</h1>
      </div>

      <p class="legal-page-panel__intro">
        Conforme al Código de Protección y Defensa del Consumidor (Ley 29571), puedes registrar un
        <strong>reclamo</strong> (disconformidad vinculada a un producto o servicio) o una
        <strong>queja</strong> (malestar o disconformidad no relacionada necesariamente a un producto).
        El proveedor responderá en el plazo legal orientativo: <strong>15 días hábiles</strong> (reclamo)
        o <strong>30 días hábiles</strong> (queja).
      </p>

      <div class="libro-proveedor-card" aria-label="Identificación del proveedor">
        <h2 class="libro-proveedor-card__title"><i class="fas fa-building" aria-hidden="true"></i> Proveedor</h2>
        <p><strong>Razón social:</strong> <?= $razon ?></p>
        <?php if ($ruc !== ''): ?><p><strong>RUC:</strong> <?= $ruc ?></p><?php endif; ?>
        <?php if ($dir !== ''): ?><p><strong>Dirección:</strong> <?= $dir ?></p><?php endif; ?>
        <p class="libro-proveedor-card__hint">Portal: <?= $tituloWebEsc ?></p>
      </div>

      <div id="libro-form-status" class="alert" style="display:none;" role="status"></div>
      <div id="libro-form-success" class="libro-success" style="display:none;" role="status"></div>

      <form id="form-libro-reclamaciones" class="libro-form" novalidate>
        <input type="hidden" name="csrf_token" id="libro-csrf" value="<?= $csrf ?>">
        <input type="hidden" name="action" value="enviar">

        <fieldset class="libro-fieldset">
          <legend>Tipo de hoja *</legend>
          <div class="libro-tipo-row">
            <label class="libro-tipo-option">
              <input type="radio" name="tipo" value="reclamo" required checked>
              <span><strong>Reclamo</strong> — disconformidad relacionada a un producto o servicio</span>
            </label>
            <label class="libro-tipo-option">
              <input type="radio" name="tipo" value="queja" required>
              <span><strong>Queja</strong> — malestar o disconformidad no necesariamente ligada a un producto</span>
            </label>
          </div>
        </fieldset>

        <h2 class="libro-section-title">Datos del consumidor</h2>
        <div class="libro-form__grid">
          <div class="form-group span-2 libro-doc-row">
            <div class="libro-doc-row__tipo">
              <label for="libro-doc-tipo">Tipo de documento *</label>
              <select id="libro-doc-tipo" name="documento_tipo" required>
                <option value="DNI">DNI</option>
                <option value="CE">Carné de extranjería</option>
                <option value="PASAPORTE">Pasaporte</option>
                <option value="RUC">RUC</option>
              </select>
            </div>
            <div class="libro-doc-row__nro">
              <label for="libro-doc-nro">N.º de documento *</label>
              <div class="libro-doc-nro-group">
                <input type="text" id="libro-doc-nro" name="documento_nro" maxlength="20" required autocomplete="off" inputmode="numeric">
                <button type="button" id="libro-btn-consultar-dni" class="libro-btn-consultar-dni" title="Consultar en RENIEC">
                  <i class="fas fa-search" aria-hidden="true"></i> Consultar DNI
                </button>
              </div>
            </div>
          </div>
          <div class="form-group span-2">
            <label for="libro-nombres">Nombre completo *</label>
            <div class="libro-nombre-group">
              <input type="text" id="libro-nombres" name="nombres" maxlength="150" required autocomplete="name" readonly class="libro-field-reniec" placeholder="Consulte el DNI">
              <span class="libro-nombre-check" id="libro-nombre-check" title="DNI validado" aria-hidden="true">
                <i class="fas fa-check" aria-hidden="true"></i>
              </span>
            </div>
          </div>
          <div class="form-group span-2">
            <label for="libro-domicilio">Domicilio *</label>
            <input type="text" id="libro-domicilio" name="domicilio" maxlength="255" required autocomplete="street-address">
          </div>
          <div class="form-group">
            <label for="libro-distrito">Distrito</label>
            <input type="text" id="libro-distrito" name="distrito" maxlength="100" autocomplete="address-level2">
          </div>
          <div class="form-group">
            <label for="libro-telefono">Teléfono / WhatsApp *</label>
            <input type="tel" id="libro-telefono" name="telefono" maxlength="20" required autocomplete="tel">
          </div>
          <div class="form-group span-2">
            <label for="libro-email">Correo electrónico *</label>
            <input type="email" id="libro-email" name="email" maxlength="150" required autocomplete="email">
          </div>
        </div>

        <h2 class="libro-section-title">Identificación del bien o servicio</h2>
        <div class="libro-form__grid">
          <div class="form-group span-2">
            <label for="libro-bien">Descripción del bien o servicio *</label>
            <input type="text" id="libro-bien" name="descripcion_bien" maxlength="500" required placeholder="Ej. Pedido web, membresía Comunidad, afiliación…">
          </div>
          <div class="form-group">
            <label for="libro-monto">Monto reclamado (S/)</label>
            <input type="text" id="libro-monto" name="monto" inputmode="decimal" placeholder="Opcional">
          </div>
          <div class="form-group">
            <label for="libro-pedido-ref">N.º de pedido / referencia</label>
            <input type="text" id="libro-pedido-ref" name="pedido_ref" maxlength="80" placeholder="Opcional">
          </div>
          <div class="form-group span-2">
            <label for="libro-detalle">Detalle del reclamo o queja *</label>
            <textarea id="libro-detalle" name="detalle" rows="5" maxlength="5000" required placeholder="Describe los hechos con claridad"></textarea>
          </div>
          <div class="form-group span-2">
            <label for="libro-pedido-cons">Pedido del consumidor</label>
            <textarea id="libro-pedido-cons" name="pedido_consumidor" rows="3" maxlength="3000" placeholder="¿Qué solicitas? (cambio, devolución, disculpas, etc.)"></textarea>
          </div>
        </div>

        <div class="form-group captcha-group">
          <label for="libro-captcha">Código de seguridad *</label>
          <div class="captcha-box">
            <img src="/includes/captcha.php" alt="Captcha" id="libro-captcha-img" width="120" height="40">
            <button type="button" id="libro-btn-refresh-captcha" class="btn-refresh" title="Recargar código" aria-label="Recargar código">&#x21bb;</button>
            <input type="text" id="libro-captcha" name="captcha" placeholder="Código" required maxlength="12" autocomplete="off">
          </div>
        </div>

        <p class="libro-legal-note">
          Al enviar declaras que la información es veraz. Conserva el número de hoja y la constancia generada.
          Este formulario no sustituye otras vías legales a las que tengas derecho.
        </p>

        <button type="submit" class="btn btn-block" id="libro-btn-enviar">Registrar hoja</button>
      </form>
    </article>
  </div>
</main>

<link rel="stylesheet" href="<?= htmlspecialchars(autoVer('themes/' . THEME_NAME . '/styles/libro-reclamaciones.css'), ENT_QUOTES, 'UTF-8') ?>">
<script src="<?= htmlspecialchars(autoVer('js/libro_reclamaciones.js'), ENT_QUOTES, 'UTF-8') ?>" defer></script>

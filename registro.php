<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/security_helper.php';
security_session_start();

if (!empty($_SESSION['usuario'])) {
    header('Location: /cuenta/');
    exit;
}

$currentPage = 'registro';
$bodyPageClass = 'page-auth page-registro';
require_once 'core/config_load.php';
$seoMetaTitle = 'Registrarse | ' . ($webConfig['titulo_web'] ?? 'Chincha.pe');
$seoMetaDescription = 'Crea tu cuenta en ' . ($webConfig['titulo_web'] ?? 'Chincha.pe') . '.';
$metaRobots = 'noindex, nofollow';

$imgRegistro = 'img/default_login.png';
try {
    $stmtBanner = $pdo->prepare("SELECT url_imagen FROM banner WHERE estado = 'activo' AND ubicacion = 'login' LIMIT 1");
    $stmtBanner->execute();
    $resBanner = $stmtBanner->fetch(PDO::FETCH_ASSOC);
    if ($resBanner) {
        $imgRegistro = $resBanner['url_imagen'];
    }
} catch (Exception $e) {
    error_log('Error cargando banner registro: ' . $e->getMessage());
}

$registroAbsAsset = static function (string $url): string {
    $url = trim($url);
    if ($url === '' || preg_match('/^https?:\/\//i', $url)) {
        return $url;
    }
    return '/' . ltrim($url, '/');
};
$imgRegistro = $registroAbsAsset((string) $imgRegistro);

$registroIntentos = (int) ($_SESSION['registro_intentos'] ?? 0);
$showCaptchaInitially = $registroIntentos >= 1;

$logoRegistro = $registroAbsAsset((string) ($webConfig['url_logo'] ?? ''));
?>
<?php include 'themes/' . THEME_NAME . '/header.php'; ?>

<style>
  .incorporacion-wrapper {
    display: flex;
    width: 100%;
    min-height: calc(100vh - var(--site-header-offset, 120px));
    background: #fff;
    flex-wrap: nowrap;
    margin: 0;
    padding: 0;
  }

  .incorporacion-form-side {
    flex: 0 0 40%;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 40px;
    background: var(--color-brand-gold, #B9984B);
    color: #fff;
  }

  .incorporacion-visual {
    flex: 0 0 60%;
    display: flex;
    align-items: stretch;
    justify-content: center;
    background: #f4f4f4;
    overflow: hidden;
  }

  .incorporacion-visual img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
    border: none;
    max-width: 100%;
  }

  .incorporacion-form-container {
    width: 100%;
    max-width: 380px;
    text-align: center;
    transform: translateY(-10px);
  }

  /* Blanco + texto negro; gana a .register-form input del tema */
  .incorporacion-form-side .register-form .input-login-custom,
  .incorporacion-form-side .input-login-custom {
    width: 100%;
    padding: 14px;
    background: #fff;
    border: 1px solid #ffffff80;
    border-radius: 12px;
    color: #111;
    margin-bottom: 15px;
    box-sizing: border-box;
    outline: none;
    box-shadow: none;
    font-size: 1rem;
  }

  .incorporacion-form-side .register-form .input-login-custom:focus,
  .incorporacion-form-side .input-login-custom:focus {
    border-color: #fff;
    box-shadow: 0 0 0 2px rgba(255, 255, 255, 0.35);
  }

  .incorporacion-form-side .register-form .input-login-custom::placeholder,
  .incorporacion-form-side .input-login-custom::placeholder {
    color: #6b7280;
  }

  .incorporacion-form-side .register-form .input-login-custom.register-field-reniec[readonly],
  .incorporacion-form-side .input-login-custom.register-field-reniec[readonly] {
    background: #f3f4f6;
    color: #111;
    cursor: default;
  }

  .register-input-group-dni {
    display: flex;
    gap: 8px;
    align-items: stretch;
    margin-bottom: 15px;
  }

  .incorporacion-form-side .register-input-group-dni .input-login-custom {
    flex: 1;
    min-width: 0;
    margin-bottom: 0;
    height: 48px;
    padding-top: 0;
    padding-bottom: 0;
  }

  .btn-consultar-dni {
    flex-shrink: 0;
    align-self: stretch;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 48px;
    height: 48px;
    padding: 0;
    border-radius: 12px;
    border: 1px solid #ffffff80;
    box-sizing: border-box;
    background: var(--color-surface, #fff);
    color: var(--color-brand-gold-dark, #947A3C);
    font-weight: 700;
    font-size: 0.95rem;
    line-height: 1;
    cursor: pointer;
    transition: opacity 0.15s ease, background 0.15s ease, color 0.15s ease;
  }

  .btn-consultar-dni:hover:not(:disabled) {
    filter: brightness(1.05);
  }

  .btn-consultar-dni:disabled {
    opacity: 0.55;
    cursor: not-allowed;
  }

  .register-nombre-group {
    display: flex;
    gap: 8px;
    align-items: stretch;
    margin-bottom: 15px;
  }

  .incorporacion-form-side .register-nombre-group .input-login-custom {
    flex: 1;
    min-width: 0;
    margin-bottom: 0;
    height: 48px;
    padding-top: 0;
    padding-bottom: 0;
  }

  .register-nombre-check {
    flex-shrink: 0;
    width: 48px;
    height: 48px;
    border-radius: 12px;
    box-sizing: border-box;
    display: none;
    align-items: center;
    justify-content: center;
    background: #22c55e;
    border: 1px solid #16a34a;
    color: #fff;
    font-size: 1.25rem;
  }

  .register-nombre-check.is-visible {
    display: inline-flex;
  }

  .register-error {
    display: none;
    background: rgba(178, 15, 15, 0.35);
    border: 1px solid rgba(255, 255, 255, 0.35);
    padding: 10px 12px;
    border-radius: 10px;
    margin-bottom: 15px;
    font-size: 0.85rem;
    text-align: left;
    color: #fff;
    scroll-margin-top: calc(var(--site-header-offset, 120px) + 12px);
  }

  .register-error.is-success {
    background: rgba(34, 197, 94, 0.35);
    border-color: rgba(255, 255, 255, 0.4);
    color: #fff;
  }

  .btn-generar-clave-registro {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    width: 100%;
    margin: 0 0 15px;
    padding: 12px 14px;
    border-radius: 12px;
    border: 1px solid #ffffff40;
    background: #ffffff14;
    color: #fff;
    font-weight: 700;
    font-size: 0.9rem;
    cursor: pointer;
    transition: background 0.15s ease, border-color 0.15s ease;
  }

  .btn-generar-clave-registro:hover {
    background: #ffffff22;
    border-color: var(--color-surface, #fff);
    color: var(--color-surface, #fff);
  }

  .register-pass-generada-hint {
    display: block;
    margin: -8px 0 15px;
    font-size: 0.78rem;
    line-height: 1.35;
    color: #ffffffb3;
    text-align: left;
  }

  .register-pass-field {
    position: relative;
    margin-bottom: 0;
  }

  .register-pass-field .input-login-custom {
    margin-bottom: 15px;
  }

  .incorporacion-form-side .register-pass-field.is-invalid .input-login-custom {
    border-color: #f87171;
    box-shadow: 0 0 0 1px rgba(248, 113, 113, 0.35);
  }

  .register-pass-bubble {
    display: none;
    position: absolute;
    left: 0;
    right: 0;
    top: calc(100% - 8px);
    z-index: 5;
    margin: 0;
    padding: 12px 14px 10px;
    border-radius: 12px;
    background: #fff8e6;
    color: #3f2e0a;
    text-align: left;
    box-shadow: 0 10px 24px rgba(0, 0, 0, 0.22);
    border: 1px solid #f0d48a;
  }

  .register-pass-bubble::before {
    content: '';
    position: absolute;
    top: -7px;
    left: 22px;
    width: 12px;
    height: 12px;
    background: #fff8e6;
    border-left: 1px solid #f0d48a;
    border-top: 1px solid #f0d48a;
    transform: rotate(45deg);
  }

  .register-pass-bubble.is-visible {
    display: block;
  }

  .register-pass-bubble__title {
    margin: 0 0 8px;
    font-size: 0.82rem;
    font-weight: 700;
    color: #7a5a10;
  }

  .register-pass-bubble__list {
    list-style: none;
    margin: 0;
    padding: 0;
  }

  .register-pass-bubble__list li {
    display: flex;
    align-items: flex-start;
    gap: 8px;
    margin: 0 0 6px;
    font-size: 0.8rem;
    line-height: 1.35;
    color: #5b4a1e;
  }

  .register-pass-bubble__list li:last-child {
    margin-bottom: 0;
  }

  .register-pass-bubble__list li i {
    width: 1em;
    margin-top: 2px;
    flex-shrink: 0;
    color: #b45309;
  }

  .register-pass-bubble__list li.is-ok {
    color: #166534;
  }

  .register-pass-bubble__list li.is-ok i {
    color: #16a34a;
  }

  .register-pass-field.has-bubble-open {
    margin-bottom: 118px;
  }

  .btn-continue-custom {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 100%;
    padding: 14px;
    background: var(--color-surface, #fff);
    color: var(--color-brand-gold-dark, #947A3C);
    font-weight: 700;
    border-radius: 50px;
    border: 1px solid transparent;
    cursor: pointer;
    font-size: 1rem;
    line-height: 1.2;
    margin-bottom: 16px;
    box-sizing: border-box;
  }

  .btn-continue-custom:hover {
    background: var(--color-brand-primary, #B20F0F);
    color: #fff;
  }

  .login-footer-links {
    margin-top: 15px;
    font-size: 0.9rem;
    color: #ffffffb0;
  }

  .login-footer-links a {
    color: var(--color-surface, #fff);
    text-decoration: underline;
    text-decoration-color: rgba(255, 255, 255, 0.5);
    font-weight: 600;
  }

  .login-footer-links a:hover {
    text-decoration: underline;
  }

  .register-captcha-wrap {
    background: #ffffff10;
    padding: 12px;
    border-radius: 12px;
    margin-bottom: 15px;
    text-align: left;
  }

  .register-captcha-wrap label {
    display: block;
    font-size: 0.85rem;
    margin-bottom: 8px;
    color: #ffffffc0;
  }

  .register-captcha-row {
    display: flex;
    gap: 10px;
    align-items: center;
    flex-wrap: wrap;
  }

  .register-captcha-row img {
    border-radius: 6px;
    height: 40px;
    border: 1px solid #ffffff30;
  }

  .register-captcha-row input[type='text'] {
    flex: 1;
    min-width: 80px;
    max-width: 120px;
    padding: 8px 10px;
    border-radius: 8px;
    border: 1px solid #ffffff40;
    background: #ffffff15;
    color: #fff;
    text-transform: uppercase;
  }

  #btn-refresh-captcha {
    background: none;
    border: none;
    color: var(--color-surface, #fff);
    cursor: pointer;
    font-size: 1.1rem;
    padding: 4px;
  }

  label.register-label {
    display: block;
    text-align: left;
    font-size: 0.8rem;
    color: #ffffffb0;
    margin-bottom: 4px;
  }

  .register-terms-wrap {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    margin-bottom: 18px;
    text-align: left;
  }

  .register-terms-wrap input[type='checkbox'] {
    margin-top: 4px;
    flex-shrink: 0;
    width: 18px;
    height: 18px;
    cursor: pointer;
    accent-color: var(--color-brand-primary, #B20F0F);
  }

  /* Sobre .register-form label del tema (color oscuro); texto del check en blanco */
  .register-form .register-terms-wrap label.register-terms-label {
    font-size: 0.82rem;
    line-height: 1.45;
    color: #ffffff !important;
    cursor: pointer;
    margin: 0;
    font-weight: 400;
    display: block;
    flex: 1;
    min-width: 0;
    margin-bottom: 0;
  }

  .register-form .register-terms-wrap label.register-terms-label a {
    color: var(--color-surface, #fff) !important;
    font-weight: 600;
    text-decoration: underline;
    text-decoration-color: rgba(255, 255, 255, 0.5);
  }

  .register-form .register-terms-wrap label.register-terms-label a:hover {
    color: #fff !important;
    text-decoration-color: #fff;
  }

  @media (max-width: 1024px) {
    .incorporacion-wrapper {
      flex-wrap: wrap;
    }
    .incorporacion-form-side,
    .incorporacion-visual {
      flex: 0 0 100%;
    }
    .incorporacion-visual {
      height: 45vh;
    }
  }

  @media (min-width: 1025px) {
    .incorporacion-wrapper {
      overflow: hidden;
    }
    .incorporacion-visual {
      min-width: 0;
      overflow: hidden;
    }
  }
</style>

<main class="auth-page auth-page--split">
  <div class="incorporacion-wrapper">
    <div class="incorporacion-form-side">
      <div class="incorporacion-form-container">
        <div style="margin-bottom: 18px;">
          <?php if ($logoRegistro !== ''): ?>
          <img src="<?= htmlspecialchars($logoRegistro, ENT_QUOTES, 'UTF-8') ?>" alt="Logo" style="width: 140px; margin-bottom: 12px;">
          <?php endif; ?>
          <h2 style="color: #fff; margin: 0; font-size: 1.75rem; font-weight: 700;">Crea tu Cuenta</h2>
          <p style="color: #ffffffb0; font-size: 0.95rem; margin: 4px 0 0;">Regístrate con tu DNI y datos de contacto.</p>
        </div>

        <div id="register-error" class="register-error" role="alert"></div>

        <form id="form-register-secure" class="register-form" autocomplete="off">
          <label class="register-label" for="reg-dni">DNI</label>
          <div class="register-input-group-dni">
            <input
              type="text"
              id="reg-dni"
              name="dni"
              class="input-login-custom"
              placeholder="8 dígitos"
              maxlength="8"
              required
              inputmode="numeric"
              oninput="this.value = this.value.replace(/[^0-9]/g, '')"
            >
            <button type="button" id="btn-consultar-dni" class="btn-consultar-dni" title="Consultar en RENIEC">
              <i class="fas fa-search"></i>
            </button>
          </div>

          <label class="register-label" for="reg-nombre-completo">Apellidos y nombres</label>
          <div class="register-nombre-group">
            <input
              type="text"
              id="reg-nombre-completo"
              class="input-login-custom register-field-reniec"
              placeholder="Consulte el DNI"
              maxlength="240"
              readonly
              required
              aria-required="true"
              autocomplete="off"
              title="Datos según RENIEC (apellidos y nombres se registran por separado)"
            >
            <span class="register-nombre-check" id="reg-nombre-check" title="DNI validado" aria-hidden="true">
              <i class="fas fa-check" aria-hidden="true"></i>
            </span>
          </div>
          <input type="hidden" name="apellidos" id="reg-apellidos" value="">
          <input type="hidden" name="nombres" id="reg-nombres" value="">

          <label class="register-label" for="reg-email">Correo electrónico</label>
          <input type="email" id="reg-email" name="email" class="input-login-custom" placeholder="tucorreo@ejemplo.com" required autocomplete="email">

          <label class="register-label" for="reg-whatsapp">Número de WhatsApp</label>
          <input type="tel" id="reg-whatsapp" name="whatsapp" class="input-login-custom" placeholder="Número de WhatsApp" required autocomplete="tel" maxlength="20" inputmode="numeric">

          <label class="register-label" for="reg-pass">Contraseña</label>
          <div class="register-pass-field" id="reg-pass-field">
            <input type="password" id="reg-pass" name="password" class="input-login-custom" placeholder="Mínimo 8 caracteres (letras y números)" required minlength="8" pattern="(?=.*[A-Za-z])(?=.*\d).{8,}" title="Al menos 8 caracteres, con letras y números" autocomplete="new-password" aria-describedby="reg-pass-bubble">
            <div class="register-pass-bubble" id="reg-pass-bubble" role="status" aria-live="polite" hidden>
              <p class="register-pass-bubble__title">La contraseña debe cumplir:</p>
              <ul class="register-pass-bubble__list">
                <li id="reg-pass-req-len" data-req="len"><i class="fas fa-circle" aria-hidden="true"></i> Mínimo 8 caracteres</li>
                <li id="reg-pass-req-letter" data-req="letter"><i class="fas fa-circle" aria-hidden="true"></i> Al menos una letra</li>
                <li id="reg-pass-req-digit" data-req="digit"><i class="fas fa-circle" aria-hidden="true"></i> Al menos un número</li>
              </ul>
            </div>
          </div>

          <button type="button" id="btn-generar-clave-registro" class="btn-generar-clave-registro">
            <i class="fas fa-dice" aria-hidden="true"></i> Generar clave segura
          </button>
          <small id="reg-pass-generada-hint" class="register-pass-generada-hint" hidden></small>

          <label class="register-label" for="reg-pass2">Repite la contraseña</label>
          <input type="password" id="reg-pass2" name="password2" class="input-login-custom" placeholder="Vuelve a escribirla" required minlength="8" autocomplete="new-password">

          <div class="register-terms-wrap">
            <input type="checkbox" id="reg-acepto-terminos" name="acepto_terminos" value="1">
            <label for="reg-acepto-terminos" class="register-terms-label">
              Declaro ser mayor de 18 años y acepto los
              <a href="/terminos.php" target="_blank" rel="noopener noreferrer">Términos de servicio</a>
              y la <a href="/privacidad.php" target="_blank" rel="noopener noreferrer">Política de privacidad</a>
              de <?= htmlspecialchars($webConfig['titulo_web'] ?? 'Elon', ENT_QUOTES, 'UTF-8') ?>.
            </label>
          </div>

          <div id="register-captcha-wrap" class="register-captcha-wrap" style="display: <?= $showCaptchaInitially ? 'block' : 'none' ?>;">
            <label for="captcha">Código de seguridad</label>
            <div class="register-captcha-row">
              <img src="includes/captcha.php" alt="" id="captcha-img" width="120" height="40">
              <button type="button" id="btn-refresh-captcha" title="Otro código"><i class="fas fa-sync-alt"></i></button>
              <input type="text" id="captcha" name="captcha" placeholder="Código" <?= $showCaptchaInitially ? 'required' : '' ?> maxlength="12" autocomplete="off">
            </div>
          </div>

          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
          <button type="submit" class="btn-continue-custom" id="btn-submit-register">Registrarme</button>
        </form>

        <div class="login-footer-links">
          ¿Ya tienes cuenta? <a href="/login/">Inicia sesión</a>
        </div>
      </div>
    </div>

    <div class="incorporacion-visual">
      <img src="<?= htmlspecialchars($imgRegistro, ENT_QUOTES, 'UTF-8') ?>" alt="Banner registro">
    </div>
  </div>
</main>

<script src="<?= autoVer('js/registro.js') ?>" defer></script>

<?php include 'themes/' . THEME_NAME . '/footer.php'; ?>

<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/security_helper.php';
security_session_start();

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if (!empty($_SESSION['usuario'])) {
    header('Location: /');
    exit;
}

$token = trim((string) ($_GET['token'] ?? ''));
$error = isset($_GET['error']) ? (string) $_GET['error'] : '0';
$currentPage = 'recuperar';
$bodyPageClass = 'page-auth';
require_once 'core/config_load.php';
require_once __DIR__ . '/includes/usuario_password_reset_helper.php';
$metaRobots = 'noindex, nofollow';

$imgRecover = 'img/default_login.png';
try {
    $stmtBanner = $pdo->prepare("SELECT url_imagen FROM banner WHERE estado = 'activo' AND ubicacion = 'login' LIMIT 1");
    $stmtBanner->execute();
    $resBanner = $stmtBanner->fetch(PDO::FETCH_ASSOC);
    if ($resBanner) {
        $imgRecover = $resBanner['url_imagen'];
    }
} catch (Exception $e) {
    error_log('Error cargando banner recuperar nueva: ' . $e->getMessage());
}

$absAsset = static function (string $url): string {
    $url = trim($url);
    if ($url === '' || preg_match('/^https?:\/\//i', $url)) {
        return $url;
    }
    return '/' . ltrim($url, '/');
};
$logoRecover = $absAsset((string) ($webConfig['url_logo'] ?? ''));
$imgRecover = $absAsset((string) $imgRecover);

$tokenOk = false;
$tokenMsg = '';
if (in_array($error, ['invalid', 'expired'], true)) {
    $tokenMsg = $error === 'expired'
        ? 'El enlace ha caducado. Solicita uno nuevo.'
        : 'El enlace no es válido o ya fue utilizado.';
} elseif ($token === '') {
    $tokenMsg = 'Falta el enlace de recuperación. Solicita uno desde Recuperar contraseña.';
} else {
    $valid = usuario_password_reset_validar_token($pdo, $token);
    if ($valid['ok']) {
        $tokenOk = true;
    } else {
        $tokenMsg = $valid['msg'];
    }
}

$errorMsg = match ($error) {
    '2' => 'Las contraseñas no coinciden.',
    '3' => 'Ocurrió un error interno. Inténtalo de nuevo.',
    'weak' => 'La nueva contraseña debe tener al menos 8 caracteres con letras y números.',
    'ratelimit' => 'Demasiados intentos desde tu conexión. Vuelve a intentarlo más tarde.',
    'security' => 'Alerta de seguridad: la sesión ha expirado. Por favor, intenta de nuevo.',
    'invalid', 'expired' => '',
    default => '',
};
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

  .incorporacion-form-side .recover-label {
    display: block;
    text-align: left;
    font-size: 0.8rem;
    color: #ffffffb0;
    margin-bottom: 4px;
  }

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
    font-size: 1rem;
  }

  .incorporacion-form-side .input-login-custom::placeholder {
    color: #6b7280;
  }

  .incorporacion-form-side .input-login-custom:focus {
    border-color: #fff;
    box-shadow: 0 0 0 2px rgba(255, 255, 255, 0.35);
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
    text-decoration: none;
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
    text-decoration-color: #fff;
  }

  .login-footer-links p {
    margin: 8px 0;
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
          <?php if ($logoRecover !== ''): ?>
          <img src="<?= htmlspecialchars($logoRecover, ENT_QUOTES, 'UTF-8') ?>" alt="Logo" style="width: 140px; margin-bottom: 12px;">
          <?php endif; ?>
          <h2 style="color:#fff; margin: 0; font-size: 1.75rem; font-weight: 700;">Nueva <span style="color:var(--color-surface, #fff); text-decoration: underline; text-decoration-color: rgba(255,255,255,0.5);">contraseña</span></h2>
          <p style="color: #ffffffb0; font-size: 0.95rem; margin: 4px 0 0;">Elige una clave segura para tu cuenta.</p>
        </div>

        <?php if ($tokenMsg !== ''): ?>
          <div style="background:#ff000030; padding:10px; border-radius:8px; margin-bottom:15px; font-size:0.85rem; text-align:left;">
            <?= htmlspecialchars($tokenMsg, ENT_QUOTES, 'UTF-8') ?>
          </div>
          <a href="/recuperar_clave/" class="btn-continue-custom">Solicitar nuevo enlace</a>
        <?php else: ?>
          <?php if ($errorMsg !== ''): ?>
            <div style="background:#ff000030; padding:10px; border-radius:8px; margin-bottom:15px; font-size:0.85rem; text-align:left;">
              <?= htmlspecialchars($errorMsg, ENT_QUOTES, 'UTF-8') ?>
            </div>
          <?php endif; ?>

          <?php if ($tokenOk): ?>
          <form id="form-recuperar-clave-nueva" action="/models/recuperar_clave_nueva_model.php" method="post" autocomplete="off">
            <label class="recover-label" for="new_password">Nueva contraseña</label>
            <div class="register-pass-field" id="recover-pass-field">
              <input type="password" name="new_password" id="new_password" class="input-login-custom" placeholder="Mínimo 8 caracteres (letras y números)" required minlength="8" pattern="(?=.*[A-Za-z])(?=.*\d).{8,}" title="Al menos 8 caracteres, con letras y números" autocomplete="new-password" aria-describedby="recover-pass-bubble">
              <div class="register-pass-bubble" id="recover-pass-bubble" role="status" aria-live="polite" hidden>
                <p class="register-pass-bubble__title">La contraseña debe cumplir:</p>
                <ul class="register-pass-bubble__list">
                  <li id="recover-pass-req-len" data-req="len"><i class="fas fa-circle" aria-hidden="true"></i> Mínimo 8 caracteres</li>
                  <li id="recover-pass-req-letter" data-req="letter"><i class="fas fa-circle" aria-hidden="true"></i> Al menos una letra</li>
                  <li id="recover-pass-req-digit" data-req="digit"><i class="fas fa-circle" aria-hidden="true"></i> Al menos un número</li>
                </ul>
              </div>
            </div>

            <button type="button" id="btn-generar-clave-recover" class="btn-generar-clave-registro">
              <i class="fas fa-dice" aria-hidden="true"></i> Generar clave segura
            </button>
            <small id="recover-pass-generada-hint" class="register-pass-generada-hint" hidden></small>

            <label class="recover-label" for="new_password2">Repetir nueva contraseña</label>
            <input type="password" name="new_password2" id="new_password2" class="input-login-custom" placeholder="Confirma tu contraseña" required minlength="8" autocomplete="new-password">

            <input type="hidden" name="token" value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
            <button type="submit" class="btn-continue-custom" id="btn-submit-recover-pass">Guardar contraseña</button>
          </form>
          <?php endif; ?>
        <?php endif; ?>

        <div class="login-footer-links">
          <p><a href="/login/">Volver al inicio de sesión</a></p>
        </div>
      </div>
    </div>

    <div class="incorporacion-visual">
      <img src="<?= htmlspecialchars($imgRecover, ENT_QUOTES, 'UTF-8') ?>" alt="Banner">
    </div>
  </div>
</main>

<?php if ($tokenOk): ?>
<script src="<?= autoVer('js/recuperar_clave_nueva.js') ?>" defer></script>
<?php endif; ?>

<?php include 'themes/' . THEME_NAME . '/footer.php'; ?>

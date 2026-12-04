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

$error = isset($_GET['error']) ? (string) $_GET['error'] : '0';
$sent = isset($_GET['sent']) && (string) $_GET['sent'] === '1';
$currentPage = 'recuperar';
$bodyPageClass = 'page-auth page-recuperar';
require_once 'core/config_load.php';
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
    error_log('Error cargando banner recuperar: ' . $e->getMessage());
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

$errorMsg = match ($error) {
    '3' => 'Ocurrió un error interno. Inténtalo de nuevo.',
    'email' => 'Indica un correo electrónico válido.',
    'captcha' => 'El código de seguridad es incorrecto o ha caducado. Inténtalo otra vez.',
    'ratelimit' => 'Demasiados intentos desde tu conexión. Vuelve a intentarlo más tarde.',
    'security' => 'Alerta de seguridad: la sesión ha expirado. Por favor, intenta de nuevo.',
    'mail' => 'El servicio de correo no está disponible temporalmente. Inténtalo más tarde.',
    default => '',
};

$successMsg = $sent
    ? 'Si el correo está registrado, te enviamos un enlace para restablecer tu contraseña. Revisa tu bandeja de entrada y spam. El enlace caduca en 1 hora.'
    : '';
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

  .recover-captcha-wrap {
    background: #ffffff10;
    padding: 12px;
    border-radius: 12px;
    margin-bottom: 15px;
    text-align: left;
  }

  .recover-captcha-row {
    display: flex;
    gap: 10px;
    align-items: center;
    flex-wrap: wrap;
    margin-bottom: 10px;
  }

  .recover-captcha-row img {
    border-radius: 6px;
    height: 40px;
    border: 1px solid #ffffff30;
  }

  .recover-captcha-row button {
    background: none;
    border: none;
    color: var(--color-surface, #fff);
    cursor: pointer;
    font-size: 1.1rem;
    padding: 4px;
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
          <h2 style="color:#fff; margin: 0; font-size: 1.75rem; font-weight: 700;">Recuperar Contraseña</h2>
          <p style="color: #ffffffb0; font-size: 0.95rem; margin: 4px 0 0;">Ingresa el correo con el que te registraste. Te enviaremos un enlace seguro para crear una nueva clave.</p>
        </div>

        <?php if ($errorMsg !== ''): ?>
          <div style="background:#ff000030; padding:10px; border-radius:8px; margin-bottom:15px; font-size:0.85rem; text-align:left;">
            <?= htmlspecialchars($errorMsg, ENT_QUOTES, 'UTF-8') ?>
          </div>
        <?php endif; ?>

        <?php if ($successMsg !== ''): ?>
          <div style="background:#00a00030; padding:10px; border-radius:8px; margin-bottom:15px; font-size:0.85rem; text-align:left; color:#fff;">
            <?= htmlspecialchars($successMsg, ENT_QUOTES, 'UTF-8') ?>
          </div>
        <?php endif; ?>

        <?php if (!$sent): ?>
        <form action="/models/recuperar_clave_model.php" method="post" autocomplete="off">
          <label class="recover-label" for="email">Correo electrónico</label>
          <input type="email" name="email" id="email" class="input-login-custom" placeholder="tucorreo@ejemplo.com" required autocomplete="email">

          <div class="recover-captcha-wrap">
            <label class="recover-label" for="captcha" style="margin-bottom:8px;">Código de seguridad</label>
            <div class="recover-captcha-row">
              <img src="/includes/captcha.php" id="img-cap-recover" alt="Captcha">
              <button type="button" data-captcha-refresh="img-cap-recover" title="Generar otro código"><i class="fas fa-sync-alt"></i></button>
            </div>
            <input type="text" name="captcha" id="captcha" class="input-login-custom" style="margin-bottom:0;" placeholder="Código de la imagen" required autocomplete="off">
          </div>

          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
          <button type="submit" class="btn-continue-custom">Enviar enlace</button>
        </form>
        <?php else: ?>
          <a href="/recuperar_clave/" class="btn-continue-custom" style="text-decoration:none;">Solicitar otro enlace</a>
        <?php endif; ?>

        <div class="login-footer-links">
          <p>¿Ya la recordaste? <a href="/login/">Inicia sesión</a></p>
          <p>¿No tienes cuenta? <a href="/registro/">Regístrate aquí</a></p>
        </div>
      </div>
    </div>

    <div class="incorporacion-visual">
      <img src="<?= htmlspecialchars($imgRecover, ENT_QUOTES, 'UTF-8') ?>" alt="Banner">
    </div>
  </div>
</main>

<?php include 'themes/' . THEME_NAME . '/footer.php'; ?>

<?php
  declare(strict_types=1);
  require_once __DIR__ . '/includes/security_helper.php';
  require_once __DIR__ . '/includes/url_helper.php';
  // login.php
  security_session_start();

  // Generar token CSRF si no existe para el formulario de login
  if (empty($_SESSION['csrf_token'])) {
      $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
  }

  if (!empty($_SESSION['usuario'])) {
      require_once __DIR__ . '/core/db.php';
      require_once __DIR__ . '/includes/usuario_perfil_helper.php';
      $idLogin = (int) ($_SESSION['usuario']['id'] ?? 0);
      if ($idLogin > 0 && !usuario_perfil_registro_completo($pdo, $idLogin)) {
          $redirPend = isset($_GET['redir']) ? trim($_GET['redir']) : '';
          if ($redirPend !== '') {
              $partsPend = parse_url($redirPend);
              $isInternalPend = !isset($partsPend['scheme']) && !isset($partsPend['host']) && !str_starts_with($redirPend, '//');
              if ($isInternalPend) {
                  $_SESSION['post_login_redir'] = str_starts_with($redirPend, '/') ? $redirPend : ('/' . ltrim($redirPend, '/'));
              }
          }
          header('Location: ' . usuario_perfil_ruta_completar_registro());
          exit;
      }

      $redir = isset($_GET['redir']) ? trim($_GET['redir']) : '';
      if ($redir !== '') {
          $parts = parse_url($redir);
          $isInternal = !isset($parts['scheme']) && !isset($parts['host']) && !str_starts_with($redir, '//');
          if ($isInternal) {
              header('Location: ' . $redir);
          } else {
              header('Location: ' . site_url_cuenta());
          }
      } else {
          header('Location: ' . site_url_cuenta());
      }
      exit;
  }

  $error   = isset($_GET['error']) ? $_GET['error'] : 0;
  $success = isset($_GET['success']) ? (int)$_GET['success'] : 0;
  $cuentaMsg = isset($_GET['cuenta']) ? trim((string) $_GET['cuenta']) : '';
  $emailVerificadoOk = isset($_GET['email_verificado']) && (string) $_GET['email_verificado'] === '1';
  $showLoginCaptcha = security_login_requires_captcha(
      'login_public_fail',
      (int) ($_SESSION['login_attempts'] ?? 0),
      3
  );

  $saved_email = '';
  if (isset($_COOKIE['remember_email'])) {
      $saved_email = $_COOKIE['remember_email'];
  }

  $currentPage = 'login';
  $bodyPageClass = 'page-auth page-login';
  require_once 'core/config_load.php';
  $seoMetaTitle = 'Ingresar | ' . ($webConfig['titulo_web'] ?? 'Chincha.pe');
  $seoMetaDescription = 'Inicia sesión en tu cuenta de ' . ($webConfig['titulo_web'] ?? 'Chincha.pe') . '.';
  $metaRobots = 'noindex, nofollow';
  
  $imgLogin = 'img/default_login.png'; 
  try {
      $stmtBanner = $pdo->prepare("SELECT url_imagen FROM banner WHERE estado = 'activo' AND ubicacion = 'login' LIMIT 1");
      $stmtBanner->execute();
      $resBanner = $stmtBanner->fetch(PDO::FETCH_ASSOC);
      if ($resBanner) {
          $imgLogin = $resBanner['url_imagen'];
      }
  } catch (Exception $e) {
      error_log("Error cargando banner login: " . $e->getMessage());
  }

  $loginAbsAsset = static function (string $url): string {
      $url = trim($url);
      if ($url === '' || preg_match('/^https?:\/\//i', $url)) {
          return $url;
      }
      return '/' . ltrim($url, '/');
  };
  $logoLogin = $loginAbsAsset((string) ($webConfig['url_logo'] ?? ''));
  $imgLogin = $loginAbsAsset((string) $imgLogin);
?>

<?php include 'themes/'.THEME_NAME.'/header.php'; ?>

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
    max-width: 350px;
    text-align: center;
    transform: translateY(-10px);
  }

  .btn-google-custom {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    padding: 14px;
    background: #fff;
    border: 1px solid transparent;
    border-radius: 50px;
    text-decoration: none;
    color: #333;
    font-weight: 600;
    font-size: 1rem;
    line-height: 1.2;
    margin-bottom: 12px;
    width: 100%;
    box-sizing: border-box;
  }

  .btn-facebook-custom {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    padding: 14px;
    background: #1877f2;
    border: 1px solid transparent;
    border-radius: 50px;
    text-decoration: none;
    color: #fff;
    font-weight: 600;
    font-size: 1rem;
    line-height: 1.2;
    margin-bottom: 12px;
    width: 100%;
    box-sizing: border-box;
  }

  .btn-facebook-custom:hover {
    filter: brightness(1.05);
    color: #fff;
  }

  .btn-options-custom {
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 14px;
    background: transparent;
    border: 1px solid #ffffff60;
    border-radius: 50px;
    text-decoration: none;
    color: #fff;
    font-weight: 400;
    font-size: 1rem;
    line-height: 1.2;
    margin-bottom: 20px;
    width: 100%;
    box-sizing: border-box;
  }

  .divider-text-custom {
    text-align: center;
    margin: 25px 0;
    position: relative;
    border-top: 1px solid #ffffff30;
  }

  .divider-text-custom span {
    position: absolute;
    top: -12px;
    background: var(--color-brand-gold, #B9984B);
    padding: 0 10px;
    left: 50%;
    transform: translateX(-50%);
    color: #fff;
    font-size: 0.9rem;
  }

  .input-login-custom {
    width: 100%;
    padding: 14px;
    background: rgba(255, 255, 255, 0.06);
    border: 1px solid rgba(255, 255, 255, 0.19);
    border-radius: 12px;
    color: #fff;
    -webkit-text-fill-color: #fff;
    caret-color: #fff;
    margin-bottom: 15px;
    box-sizing: border-box;
  }

  .input-login-custom::placeholder {
    color: rgba(255, 255, 255, 0.55);
    opacity: 1;
  }

  .input-login-custom:-webkit-autofill,
  .input-login-custom:-webkit-autofill:hover,
  .input-login-custom:-webkit-autofill:focus,
  .input-login-custom:-webkit-autofill:active {
    -webkit-text-fill-color: #fff !important;
    caret-color: #fff;
    transition: background-color 99999s ease-out 0s;
    box-shadow: 0 0 0 1000px rgba(255, 255, 255, 0.06) inset !important;
    border: 1px solid rgba(255, 255, 255, 0.19) !important;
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
    margin-bottom: 20px;
    box-sizing: border-box;
  }

  .btn-continue-custom:hover {
    background: var(--color-brand-primary, #B20F0F);
    color: #fff;
  }

  /* NUEVOS ESTILOS PARA LOS ENLACES DE TEXTO[cite: 29, 30] */
  .login-footer-links {
    margin-top: 15px;
    font-size: 0.9rem;
    color: #ffffffb0;
  }

  .login-footer-links a {
    color: var(--color-surface, #fff);
    text-decoration: none;
    font-weight: 600;
  }

  .login-footer-links a:hover {
    text-decoration: underline;
  }

  .recovery-link {
    display: block;
    margin-top: 10px;
    font-size: 0.85rem;
    color: var(--color-surface, #fff) !important;
    font-weight: 700 !important;
  }

  @media (max-width: 1024px) {
    .incorporacion-wrapper {
      flex-wrap: wrap;
    }
    .incorporacion-form-side, .incorporacion-visual {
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
                <?php if ($logoLogin !== ''): ?>
                <img src="<?= htmlspecialchars($logoLogin, ENT_QUOTES, 'UTF-8') ?>" alt="Logo" style="width: 140px; margin-bottom: 12px;">
                <?php endif; ?>
                <h2 style="color:#fff; margin: 0; font-size: 1.8rem; font-weight: 700;">Bienvenido de Nuevo</h2>
                <p style="color: #ffffffb0; font-size: 0.95rem; margin: 4px 0 0;">Inicia sesión para continuar</p>
            </div>

            <?php if ($error == '1'): ?>
              <div style="background:#ff000030; padding:10px; border-radius:8px; margin-bottom:15px; font-size:0.85rem;">Correo o contraseña incorrectos.</div>
            <?php endif; ?>

            <?php if ($error === '3'): ?>
              <div style="background:#ff000030; padding:10px; border-radius:8px; margin-bottom:15px; font-size:0.85rem;">El código de seguridad es incorrecto. Inténtalo de nuevo.</div>
            <?php endif; ?>

            <?php if ($error === 'security'): ?>
              <div style="background:#ff000030; padding:10px; border-radius:8px; margin-bottom:15px; font-size:0.85rem;">La sesión ha expirado. Vuelve a intentar.</div>
            <?php endif; ?>

            <?php if ($error === 'rate'): ?>
              <div style="background:#ff000030; padding:10px; border-radius:8px; margin-bottom:15px; font-size:0.85rem;">Demasiados intentos. Espera unos minutos e inténtalo de nuevo.</div>
            <?php endif; ?>

            <?php if ($error === 'auth'): ?>
              <div style="background:#ff000030; padding:10px; border-radius:8px; margin-bottom:15px; font-size:0.85rem;">No se pudo iniciar sesión con la red social. Inténtalo de nuevo.</div>
            <?php endif; ?>

            <?php if ($error === 'cuenta_inactiva'): ?>
              <div style="background:#ff000030; padding:10px; border-radius:8px; margin-bottom:15px; font-size:0.85rem;">Tu cuenta está inactiva. Si necesitas ayuda, contacta con soporte.</div>
            <?php endif; ?>

            <?php if ($cuentaMsg === 'desactivada'): ?>
              <div style="background:#00a00030; padding:10px; border-radius:8px; margin-bottom:15px; font-size:0.85rem; color:#fff;">Tu cuenta fue desactivada correctamente.</div>
            <?php endif; ?>

            <?php if (!empty($emailVerificadoOk)): ?>
              <div style="background:#00a00030; padding:10px; border-radius:8px; margin-bottom:15px; font-size:0.85rem; color:#fff;">Tu correo fue verificado. Ya puedes iniciar sesión.</div>
            <?php endif; ?>

            <?php if ($success === 2): ?>
              <div style="background:#00a00030; padding:10px; border-radius:8px; margin-bottom:15px; font-size:0.85rem; color:#fff;">Tu contraseña fue actualizada. Ya puedes iniciar sesión.</div>
            <?php endif; ?>

            <a href="/includes/auth_google.php" class="btn-google-custom">
                <img src="https://www.google.com/favicon.ico" width="18" alt=""> Continuar con Google
            </a>

            <div class="divider-text-custom">
                <span>o</span>
            </div>

            <form action="/models/login_model.php" method="post">
                <input
                  type="email"
                  name="email"
                  required
                  placeholder="Introduce tu dirección de correo electrónico"
                  class="input-login-custom"
                  value="<?= htmlspecialchars($saved_email, ENT_QUOTES, 'UTF-8') ?>"
                >

                <input
                  type="password"
                  name="clave"
                  required
                  placeholder="Introduce tu contraseña"
                  class="input-login-custom"
                >

                <?php if ($showLoginCaptcha): ?>
                <div style="background:#ffffff10; padding:10px; border-radius:12px; margin-bottom:15px; text-align:left;">
                    <img src="/includes/captcha.php" id="img-cap" style="border-radius:4px; vertical-align:middle;">
                    <button type="button" data-captcha-refresh="img-cap" style="background:none; border:none; color:var(--color-surface, #fff); cursor:pointer; margin-left:5px;"><i class="fas fa-sync-alt"></i></button>
                    <input type="text" name="captcha" placeholder="Código" required style="width:70px; background:none; border:1px solid #ffffff40; color:#fff; padding:5px; margin-left:10px; border-radius:5px;">
                </div>
                <?php endif; ?>

                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                <?php
                $loginRedirPost = isset($_GET['redir']) ? trim((string) $_GET['redir']) : '';
                if ($loginRedirPost !== '') {
                    $partsRedir = parse_url($loginRedirPost);
                    $isInternalRedir = !isset($partsRedir['scheme']) && !isset($partsRedir['host']) && !str_starts_with($loginRedirPost, '//');
                    if ($isInternalRedir) {
                        echo '<input type="hidden" name="redir" value="' . htmlspecialchars($loginRedirPost, ENT_QUOTES, 'UTF-8') . '">';
                    }
                }
                ?>
                <button type="submit" class="btn-continue-custom">Continuar</button>
            </form>

            <!-- SECCIÓN DE ENLACES DE REGISTRO Y RECUPERACIÓN[cite: 29, 30] -->
            <div class="login-footer-links">
                ¿No tienes cuenta? <a href="/registro/">Regístrate aquí</a>
                <a href="/recuperar_clave/" class="recovery-link">¿Olvidaste tu contraseña?</a>
            </div>

            <p class="login-legal-note" style="font-size: 0.7rem; color: #ffffff70; margin-top: 25px; line-height: 1.4;">
                Al continuar, aceptas los <a href="/terminos.php" style="color: #fff; text-decoration: underline;">Términos de servicio</a> y la <a href="/privacidad.php" style="color: #fff; text-decoration: underline;">Política de privacidad</a> de <?= htmlspecialchars($webConfig['titulo_web'] ?? 'Elon') ?>.
            </p>
        </div>
    </div>

    <div class="incorporacion-visual">
        <img src="<?= htmlspecialchars($imgLogin, ENT_QUOTES, 'UTF-8') ?>" alt="Banner Login">
    </div>

  </div>
</main>

<?php include 'themes/' . THEME_NAME . '/footer.php'; ?>

<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/security_helper.php';
require_once __DIR__ . '/includes/usuario_email_verificacion_helper.php';
require_once __DIR__ . '/includes/url_helper.php';
security_session_start();
require_once __DIR__ . '/core/config_load.php';

$token = trim((string) ($_GET['token'] ?? ''));
$resultado = ['ok' => false, 'msg' => 'Falta el enlace de verificación.'];

if ($token !== '') {
    $resultado = usuario_email_confirmar_token($pdo, $token);
}

if (!empty($resultado['ok']) && !empty($_SESSION['usuario'])) {
    $_SESSION['usuario']['email_verificado'] = 1;
}

$ok = !empty($resultado['ok']);
$msg = (string) ($resultado['msg'] ?? '');
$logueado = !empty($_SESSION['usuario']);

if ($ok) {
    if ($logueado) {
        header('Location: ' . site_url_cuenta('mi_panel') . '?email_verificado=1');
        exit;
    }
    header('Location: ' . site_url('login', ['email_verificado' => '1']));
    exit;
}

$currentPage = 'verificar_correo';
$bodyPageClass = 'page-auth';
$tituloWeb = htmlspecialchars((string) ($webConfig['titulo_web'] ?? 'Chincha.pe'), ENT_QUOTES, 'UTF-8');
$msgEsc = htmlspecialchars($msg, ENT_QUOTES, 'UTF-8');
$loginUrl = htmlspecialchars(site_url('login'), ENT_QUOTES, 'UTF-8');
$cuentaUrl = htmlspecialchars(site_url_cuenta('mi_panel'), ENT_QUOTES, 'UTF-8');
?>
<?php include 'themes/' . THEME_NAME . '/header.php'; ?>

<style>
  .verif-box {
    max-width: 480px;
    margin: 48px auto;
    padding: 28px 24px;
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    text-align: center;
  }
  .verif-box h1 { margin: 0 0 12px; font-size: 1.35rem; color: #0f172a; }
  .verif-box p { margin: 0 0 18px; color: #475569; line-height: 1.5; }
  .verif-box .btn {
    display: inline-block;
    background: var(--color-brand-gold, #B9984B);
    color: #fff;
    text-decoration: none;
    font-weight: 700;
    border-radius: 999px;
    padding: 10px 18px;
  }
</style>

<div class="verif-box" role="alert">
  <h1><i class="fas fa-triangle-exclamation" aria-hidden="true"></i> No se pudo verificar</h1>
  <p><?= $msgEsc !== '' ? $msgEsc : 'El enlace no es válido o ha caducado.' ?></p>
  <?php if ($logueado): ?>
    <a class="btn" href="<?= $cuentaUrl ?>">Ir a mi cuenta y reenviar</a>
  <?php else: ?>
    <a class="btn" href="<?= $loginUrl ?>">Iniciar sesión</a>
  <?php endif; ?>
</div>

<?php include 'themes/' . THEME_NAME . '/footer.php'; ?>

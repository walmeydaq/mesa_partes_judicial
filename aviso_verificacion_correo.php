<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/security_helper.php';
require_once __DIR__ . '/includes/usuario_perfil_helper.php';
require_once __DIR__ . '/includes/usuario_email_verificacion_helper.php';
security_session_start();

if (!isset($_SESSION['usuario'])) {
    header('Location: /login/');
    exit;
}

require_once __DIR__ . '/core/config_load.php';

$idUsuario = (int) ($_SESSION['usuario']['id'] ?? 0);
$emailUsuario = trim((string) ($_SESSION['usuario']['email'] ?? ''));
$emailVerificado = false;

if ($idUsuario > 0) {
    $st = $pdo->prepare('SELECT email, email_verificado FROM usuario WHERE id_usuario = ? LIMIT 1');
    $st->execute([$idUsuario]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    if ($row) {
        $emailUsuario = trim((string) ($row['email'] ?? $emailUsuario));
        $emailVerificado = usuario_email_esta_verificado($row);
        $_SESSION['usuario']['email'] = $emailUsuario;
        $_SESSION['usuario']['email_verificado'] = $emailVerificado ? 1 : 0;
    }
}

if ($emailVerificado) {
    if (usuario_perfil_registro_completo($pdo, $idUsuario)) {
        header('Location: /cuenta/mi_panel');
    } else {
        header('Location: ' . usuario_perfil_ruta_completar_registro());
    }
    exit;
}

$continuarUrl = usuario_perfil_registro_completo($pdo, $idUsuario)
    ? '/cuenta/'
    : usuario_perfil_ruta_completar_registro();

security_csrf_token();

$imgVisual = 'img/default_completar.png';
try {
    $stmtBanner = $pdo->prepare("SELECT url_imagen FROM banner WHERE estado = 'activo' AND ubicacion = 'login' LIMIT 1");
    $stmtBanner->execute();
    $resBanner = $stmtBanner->fetch(PDO::FETCH_ASSOC);
    if ($resBanner) {
        $imgVisual = $resBanner['url_imagen'];
    }
} catch (Exception $e) {
    error_log($e->getMessage());
}

$currentPage = 'aviso_verificacion_correo';
$bodyPageClass = 'page-auth';
$tituloWeb = htmlspecialchars((string) ($webConfig['titulo_web'] ?? 'Chincha.pe'), ENT_QUOTES, 'UTF-8');
$emailEsc = htmlspecialchars($emailUsuario, ENT_QUOTES, 'UTF-8');
$csrfEsc = htmlspecialchars((string) ($_SESSION['csrf_token'] ?? ''), ENT_QUOTES, 'UTF-8');
?>
<?php include 'themes/' . THEME_NAME . '/header.php'; ?>

<style>
  .wrapper-datos {
    display: flex;
    width: 100%;
    min-height: calc(100vh - var(--site-header-offset, 120px));
    flex-wrap: nowrap;
    margin: 0;
  }
  .side-form {
    flex: 0 0 40%;
    background: var(--color-brand-gold, #B9984B);
    color: #fff;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 40px;
  }
  .side-visual { flex: 0 0 60%; display: flex; align-items: stretch; background: #f4f4f4; overflow: hidden; }
  .side-visual img { width: 100%; height: 100%; object-fit: cover; display: block; }
  .container-form { width: 100%; max-width: 400px; text-align: center; }
  .wrapper-datos .side-form .container-form h2 {
    color: #ffffff !important;
    margin: 0 0 12px;
    font-size: 1.5rem;
  }
  .aviso-verif-text { color: #ffffffe6; font-size: 0.95rem; line-height: 1.5; margin: 0 0 18px; }
  .aviso-verif-email {
    display: inline-block;
    background: #00000026;
    border-radius: 8px;
    padding: 8px 12px;
    margin: 0 0 18px;
    font-weight: 700;
    word-break: break-all;
  }
  .aviso-verif-actions { display: flex; flex-direction: column; gap: 10px; margin-top: 8px; }
  .aviso-verif-actions .btn-auth {
    display: inline-block;
    width: 100%;
    border: 0;
    border-radius: 999px;
    padding: 12px 18px;
    font-weight: 700;
    cursor: pointer;
    text-decoration: none;
    box-sizing: border-box;
  }
  .btn-auth-primary { background: #fff; color: #8a6d2f; }
  .btn-auth-primary:hover { background: #f8fafc; }
  .btn-auth-ghost {
    background: transparent;
    color: #fff;
    border: 1px solid #ffffff99 !important;
  }
  .btn-auth-ghost:hover { background: #ffffff1f; }
  #aviso-verif-msg {
    display: none;
    margin: 0 0 14px;
    padding: 10px 12px;
    border-radius: 8px;
    font-size: 0.88rem;
    text-align: left;
  }
  #aviso-verif-msg.ok { display: block; background: #ecfdf5; color: #065f46; }
  #aviso-verif-msg.err { display: block; background: #fef2f2; color: #991b1b; }
  @media (max-width: 900px) {
    .wrapper-datos { flex-direction: column; }
    .side-form, .side-visual { flex: 1 1 auto; width: 100%; }
    .side-visual { min-height: 220px; }
  }
</style>

<div class="wrapper-datos">
  <div class="side-form">
    <div class="container-form">
      <h2><i class="fas fa-envelope-open-text" aria-hidden="true"></i> Verifica tu correo</h2>
      <p class="aviso-verif-text">
        Te enviamos un enlace de verificación a tu correo. Revisa la bandeja de entrada y la carpeta de spam.
        Puedes omitir este paso y continuar; podrás verificar más tarde desde tu cuenta.
      </p>
      <?php if ($emailEsc !== ''): ?>
        <div class="aviso-verif-email"><?= $emailEsc ?></div>
      <?php endif; ?>
      <div id="aviso-verif-msg" role="status"></div>
      <div class="aviso-verif-actions">
        <button type="button" class="btn-auth btn-auth-primary" id="btn-reenviar-verif">
          <i class="fas fa-paper-plane" aria-hidden="true"></i> Reenviar correo
        </button>
        <a class="btn-auth btn-auth-ghost" href="<?= htmlspecialchars($continuarUrl, ENT_QUOTES, 'UTF-8') ?>">
          Omitir y continuar
        </a>
      </div>
    </div>
  </div>
  <div class="side-visual">
    <img src="/<?= htmlspecialchars(ltrim((string) $imgVisual, '/'), ENT_QUOTES, 'UTF-8') ?>" alt="<?= $tituloWeb ?>">
  </div>
</div>

<script>
(function () {
  const btn = document.getElementById('btn-reenviar-verif');
  const msg = document.getElementById('aviso-verif-msg');
  const csrf = <?= json_encode((string) ($_SESSION['csrf_token'] ?? ''), JSON_UNESCAPED_UNICODE) ?>;

  function showMsg(ok, text) {
    if (!msg) return;
    msg.className = ok ? 'ok' : 'err';
    msg.textContent = text || '';
  }

  btn?.addEventListener('click', async function () {
    const original = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin" aria-hidden="true"></i> Enviando…';
    try {
      const fd = new FormData();
      fd.append('csrf_token', csrf);
      const res = await fetch('/models/email_verificacion_model.php', { method: 'POST', body: fd });
      const data = await res.json();
      showMsg(!!data.ok, data.msg || (data.ok ? 'Correo enviado.' : 'No se pudo enviar.'));
    } catch (e) {
      showMsg(false, 'Error de conexión.');
    } finally {
      btn.disabled = false;
      btn.innerHTML = original;
    }
  });
})();
</script>

<?php include 'themes/' . THEME_NAME . '/footer.php'; ?>

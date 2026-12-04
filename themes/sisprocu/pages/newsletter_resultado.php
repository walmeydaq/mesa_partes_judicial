<?php
/**
 * Resultado confirmación / baja newsletter.
 */
if (!defined('THEME_NAME')) {
    http_response_code(403);
    exit('Acceso denegado.');
}

$res = is_array($newsletterResultado ?? null) ? $newsletterResultado : null;
$pending = is_array($newsletterPending ?? null) ? $newsletterPending : null;
$ok = $res ? !empty($res['ok']) : false;
$msg = $res ? (string) ($res['msg'] ?? '') : '';
$csrf = htmlspecialchars((string) ($_SESSION['csrf_token'] ?? ''), ENT_QUOTES, 'UTF-8');
$e = static function ($v): string {
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
};
?>
<nav class="dir-breadcrumb" aria-label="Breadcrumb">
  <div class="dir-container">
    <a href="/">Inicio</a><span class="dir-breadcrumb__sep">•</span>
    <span class="dir-breadcrumb__current">Newsletter</span>
  </div>
</nav>

<main class="module-static-page">
  <div class="dir-container">
    <article class="register-card module-content-panel legal-page-panel">
      <div class="legal-page-panel__header">
        <a href="/" class="btn-back-page"><i class="fas fa-arrow-left" aria-hidden="true"></i> Regresar</a>
        <h1>Newsletter</h1>
      </div>

      <?php if ($pending): ?>
        <p class="legal-page-panel__intro">
          ¿Deseas dar de baja <strong><?= $e($pending['email']) ?></strong> del newsletter de promociones y ofertas?
        </p>
        <form method="post" action="<?= $e(site_url('newsletter_baja')) ?>" class="libro-form" style="max-width:420px;">
          <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
          <?php if (!empty($pending['token'])): ?>
          <input type="hidden" name="t" value="<?= $e($pending['token']) ?>">
          <?php else: ?>
          <input type="hidden" name="id" value="<?= $e((string) ($pending['id'] ?? '')) ?>">
          <input type="hidden" name="s" value="<?= $e((string) ($pending['sig'] ?? '')) ?>">
          <?php endif; ?>
          <button type="submit" class="btn btn-danger">Confirmar baja</button>
          <a href="/" class="btn" style="margin-left:8px;">Cancelar</a>
        </form>
      <?php elseif ($res): ?>
        <div class="alert <?= $ok ? 'ok' : 'err' ?>" role="status" style="display:block;margin:0 0 1rem;">
          <?= $e($msg) ?>
        </div>
        <p><a href="/" class="btn">Ir al inicio</a></p>
      <?php else: ?>
        <p class="legal-page-panel__intro">Enlace incompleto.</p>
      <?php endif; ?>
    </article>
  </div>
</main>

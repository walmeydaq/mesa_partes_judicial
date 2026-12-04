<?php
declare(strict_types=1);

require_once __DIR__ . '/../../../includes/security_helper.php';
security_session_start();

require_once __DIR__ . '/../../includes/admin_assets.php';

if (!isset($_SESSION['usuario']) || ($_SESSION['usuario']['rol'] ?? '') !== 'admin') {
    header('Location: ../../index.php');
    exit;
}

$idAfiliado = (int) ($_GET['id'] ?? 0);
if ($idAfiliado <= 0) {
    header('Location: ' . admin_url('catalogo_afiliados'));
    exit;
}

require_once __DIR__ . '/../../../core/db.php';
require_once __DIR__ . '/../../../includes/directorio_catalogo_helper.php';

$st = $pdo->prepare(
    "SELECT nombre_comercial, slug FROM directorio_afiliados WHERE id_afiliado = ? LIMIT 1"
);
$st->execute([$idAfiliado]);
$af = $st->fetch(PDO::FETCH_ASSOC);
if (!$af) {
    header('Location: ' . admin_url('catalogo_afiliados'));
    exit;
}

require_once __DIR__ . '/../../../core/config_load.php';
include '../../includes/head_setup.php';
security_session_start();
$csrf = security_csrf_token();
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Catálogo — <?= htmlspecialchars((string) $af['nombre_comercial'], ENT_QUOTES) ?></title>
  <link rel="stylesheet" href="<?= autoVer('../../../themes/' . THEME_NAME . '/styles/panel_afiliado_catalogo.css') ?>">
</head>
<body>
<div class="admin-layout">
  <?php $currentPage = 'catalogo_afiliados'; include '../../includes/sidebar.php'; ?>
  <main class="admin-main">
    <header class="admin-header">
      <h1>Catálogo: <?= htmlspecialchars((string) $af['nombre_comercial'], ENT_QUOTES) ?></h1>
      <p class="admin-subtitle">
        <a href="<?= htmlspecialchars(admin_url('catalogo_afiliados'), ENT_QUOTES) ?>">← Volver al listado</a>
        <?php if (!empty($af['slug'])): ?>
        · <a href="<?= htmlspecialchars(directorio_catalogo_url((string) $af['slug']), ENT_QUOTES) ?>" target="_blank" rel="noopener">Ver público</a>
        <?php endif; ?>
      </p>
    </header>
    <section class="admin-content">
      <?php
        $afCatBtnPrimary = 'btn primary';
        $afCatBtnSecondary = 'btn secondary';
        $afCatBtnPrimarySm = 'btn primary small';
        $afCatBtnSecondarySm = 'btn secondary small';
        include __DIR__ . '/../../../modules/afiliado/catalogo_view.php';
      ?>
    </section>
  </main>
</div>
<script>
  window.CSRF_TOKEN = <?= json_encode($csrf, JSON_UNESCAPED_UNICODE) ?>;
  window.AF_CAT_ID_AFILIADO = <?= (int) $idAfiliado ?>;
  window.AF_CAT_BTN_PRIMARY = 'btn primary';
  window.AF_CAT_BTN_SECONDARY = 'btn secondary';
  window.AF_CAT_BTN_PRIMARY_SM = 'btn primary small';
  window.AF_CAT_BTN_SECONDARY_SM = 'btn secondary small';
</script>
<script src="<?= autoVer('../../../modules/afiliado/js/afiliado_catalogo_admin.js') ?>" defer></script>
</body>
</html>

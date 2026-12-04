<?php
    require_once __DIR__ . '/../../includes/security_helper.php';
    require_once __DIR__ . '/admin_assets.php';
    if (session_status() === PHP_SESSION_NONE) {
        security_session_start();
    } else {
        security_csrf_token();
    }
    security_send_headers(true);
    if (!isset($webConfig)) {
        require_once __DIR__ . '/../../core/config_load.php';
    }
    require_once __DIR__ . '/../../includes/favicon_helper.php';
    $faviconMeta = favicon_resolve($webConfig, dirname(__DIR__, 2));
?>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="csrf-token" content="<?= htmlspecialchars(security_csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
<script>window.ADMIN_CSRF = <?= json_encode(security_csrf_token(), JSON_UNESCAPED_UNICODE) ?>;</script>
<script>window.ADMIN_MODULE_BASE = <?= json_encode(admin_module_base_url(), JSON_UNESCAPED_UNICODE) ?>;</script>

<link rel="icon" href="<?= htmlspecialchars($faviconMeta['href'], ENT_QUOTES, 'UTF-8') ?>" type="<?= htmlspecialchars($faviconMeta['type'], ENT_QUOTES, 'UTF-8') ?>">

<link rel="stylesheet" href="<?php echo autoVer('../../styles/admin.css'); ?>">
<link rel="stylesheet" href="<?php echo autoVer('../../includes/pagination_admin.css'); ?>">
<link rel="stylesheet" href="<?php echo autoVer('../../styles/menus.css'); ?>">
<link rel="stylesheet" href="<?php echo autoVer('../../styles/medic.css'); ?>">
<link rel="stylesheet" href="<?php echo autoVer('../../styles/responsive.css'); ?>">
<link rel="stylesheet" href="<?php echo autoVer('../../styles/mobile_menu.css'); ?>">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<script src="<?= autoVer('../../js/admin_fetch.js') ?>"></script>
<script src="<?= autoVer('../../js/admin_escape.js') ?>"></script>
<script src="<?= autoVer('../../js/admin_media_tile.js') ?>"></script>
<script src="<?= autoVer('../../js/admin_dom.js') ?>"></script>
<script src="<?= autoVer('../../includes/pagination_admin.js') ?>" defer></script>
<script src="<?= autoVer('../../js/admin_empty.js') ?>" defer></script>
<script src="<?= autoVer('../../js/admin_filters.js') ?>" defer></script>

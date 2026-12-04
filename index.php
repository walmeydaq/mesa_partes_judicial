<?php 
  $currentPage = 'inicio';
  require_once 'core/config_load.php';
require_once __DIR__ . '/includes/preload_helper.php';
require_once __DIR__ . '/includes/portal_assets.php';
require_once __DIR__ . '/models/banner_portada_model.php';

$bannersPortada = getBannersPortadaPrincipal($pdo);
$pagePreloads = portal_portada_preload_items($webConfig, $bannersPortada);

portal_prepare_page_assets(
    portal_merge_scripts(
        portal_scripts_carousel(),
        [
            portal_asset_ver('js/home_header_scroll.js'),
        ]
    ),
    portal_merge_styles(
        portal_styles_carousel(),
        [
            'themes/' . THEME_NAME . '/styles/directorio-home.css',
        ]
    )
);
?>
<?php include 'themes/'.THEME_NAME.'/header.php'; ?>
<?php include 'themes/'.THEME_NAME.'/content.php'; ?>
<?php include 'themes/'.THEME_NAME.'/footer.php'; ?>

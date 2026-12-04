<?php
declare(strict_types=1);
$currentPage = 'contacto';
require_once 'core/config_load.php';
require_once __DIR__ . '/includes/security_helper.php';
require_once __DIR__ . '/includes/maps_helper.php';
security_csrf_token();

$contactoAsuntoPrefill = trim((string) ($_GET['asunto'] ?? ''));
if ($contactoAsuntoPrefill !== '' && mb_strlen($contactoAsuntoPrefill, 'UTF-8') > 200) {
    $contactoAsuntoPrefill = mb_substr($contactoAsuntoPrefill, 0, 200, 'UTF-8');
}

$metaRobots = 'index, follow';
$seoMetaTitle = 'Contacto | ' . ($webConfig['titulo_web'] ?? 'Chincha.pe');
$seoMetaDescription = 'Escríbenos o encuentra cómo contactar con ' . ($webConfig['titulo_web'] ?? 'Chincha.pe') . '.';
$googleMapsKey = google_maps_api_key();
include 'themes/' . THEME_NAME . '/header.php';
include 'themes/' . THEME_NAME . '/pages/contacto.php';
?>
<script>
window.initContactoGoogleMap = function () {
  window.__contactoGoogleMapsReady = true;
  if (typeof window._onContactoGoogleMapsReady === 'function') {
    window._onContactoGoogleMapsReady();
  }
};
</script>
<?php google_maps_enqueue('initContactoGoogleMap'); ?>
<?php include 'themes/' . THEME_NAME . '/footer.php';

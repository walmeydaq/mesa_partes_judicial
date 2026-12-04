<?php
declare(strict_types=1);
$currentPage = 'terminos';
require_once 'core/config_load.php';
$metaRobots = 'index, follow';
$seoMetaTitle = 'Términos de servicio | ' . ($webConfig['titulo_web'] ?? 'Chincha.pe');
$seoMetaDescription = 'Términos de servicio de ' . ($webConfig['titulo_web'] ?? 'Chincha.pe') . '.';
include 'themes/' . THEME_NAME . '/header.php';
include 'themes/' . THEME_NAME . '/pages/terminos.php';
include 'themes/' . THEME_NAME . '/footer.php';
?>
